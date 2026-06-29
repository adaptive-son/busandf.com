<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class admin_exchange extends CI_Controller {

	private $con;
	private $key;

	public function __construct()
	{
		parent::__construct();

		require_once(FCPATH . 'adbank/lib.php');
		require_once(FCPATH . 'adbank/auth_check.php');

		$this->con = connect_mysql();
		mysqli_set_charset($this->con, 'utf8');
		$this->key = DB_AES_KEY;
	}

	public function index()
	{
		header('Content-Type: text/html; charset=UTF-8');

		$pg_raw       = $this->input->get('pg');
		$pg           = $pg_raw === null || $pg_raw === '' ? 1 : (int)$pg_raw;
		$pg           = $pg > 0 ? $pg : 1;
		$search_type  = $this->input->get('search_type') ?: 'exch';
		$search_type  = $search_type === 'buyer' ? 'buyer' : 'exch';
		$search_value = trim((string)$this->input->get('search_value'));
		$is_dev       = in_array($_SERVER['REMOTE_ADDR'], array('112.217.216.250', '218.48.120.2'));

		$data = array(
			'pg'           => $pg,
			'has_pg'       => $pg_raw !== null && $pg_raw !== '',
			'search_type'  => $search_type,
			'search_value' => $search_value,
			'cm_nCount'    => 10,
		);

		$cancel = $this->get_cancel_exchange_data($is_dev);
		$main   = $this->get_main_exchange_data($is_dev, $search_type, $search_value, $pg, $data['cm_nCount']);

		$data = array_merge($data, $cancel, $main);
		$this->load->view('adbank/admin_exchange', $data);
	}

	private function get_cancel_exchange_data($is_dev)
	{
		$key          = $this->key;
		$threedaysago = '30' . date('ymd', strtotime('-2 day'));

		$sql = "
			SELECT p.*,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_date),   '$key'), o.d_date)   AS d_date,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_area),   '$key'), o.d_area)   AS d_area,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_time),   '$key'), o.d_time)   AS d_time,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_minute), '$key'), o.d_minute) AS d_minute,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_ship),   '$key'), o.d_ship)   AS d_ship,
			       o.step, o.member_seq,
			       COALESCE(AES_DECRYPT(UNHEX(m.user_name),  '$key'), m.user_name)  AS user_name,
			       COALESCE(AES_DECRYPT(UNHEX(m.engName),    '$key'), m.engName)    AS engName,
			       COALESCE(AES_DECRYPT(UNHEX(m.passportNo), '$key'), m.passportNo) AS passportNo
			FROM fm_order_print p
			JOIN fm_order  o ON o.order_seq  = p.order_seq
			JOIN fm_member m ON m.member_seq = o.member_seq
			WHERE p.cancel_yn = 'y'";

		if (!$is_dev) {
			$sql .= " AND p.showYN = 'Y'";
		}

		$sql .= "
			  AND p.exchNo IN (
			      SELECT exchangeNo FROM fm_order_item
			      WHERE LEFT(canExchangeNo, 8) >= $threedaysago
			      GROUP BY exchangeNo
			  )
			ORDER BY p.exchNo DESC";

		$rows = $this->fetch_all($sql);
		$related = $this->get_related_exchange_data($this->extract_exchange_numbers($rows));

		return array(
			'cancel_rows'   => $rows,
			'cancel_status' => $related['status'],
			'cancel_items'  => $related['items'],
		);
	}

	private function get_main_exchange_data($is_dev, $search_type, $search_value, $pg, $limit)
	{
		$key          = $this->key;
		$showYN_cond  = $is_dev ? '' : "p.showYN = 'Y' AND ";
		$search_conds = $this->get_search_condition($search_type, $search_value);

		$sql_count = "
			SELECT COUNT(*)
			FROM fm_order_print p
			JOIN fm_order  o ON o.order_seq  = p.order_seq
			JOIN fm_member m ON m.member_seq = o.member_seq
			LEFT JOIN fm_order_item oi_can
			       ON oi_can.canExchangeNo = p.exchNo AND oi_can.canExchangeNo != ''
			WHERE {$showYN_cond}oi_can.canExchangeNo IS NULL{$search_conds}";
		$count_row   = $this->fetch_row($sql_count);
		$total_count = (int)$count_row[0];
		$page_count  = (int)ceil($total_count / $limit);
		$offset      = ($pg - 1) * $limit;

		$sql = "
			SELECT p.*,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_date),   '$key'), o.d_date)   AS d_date,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_area),   '$key'), o.d_area)   AS d_area,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_time),   '$key'), o.d_time)   AS d_time,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_minute), '$key'), o.d_minute) AS d_minute,
			       COALESCE(AES_DECRYPT(UNHEX(o.d_ship),   '$key'), o.d_ship)   AS d_ship,
			       o.step, o.member_seq,
			       COALESCE(AES_DECRYPT(UNHEX(m.user_name),  '$key'), m.user_name)  AS user_name,
			       COALESCE(AES_DECRYPT(UNHEX(m.engName),    '$key'), m.engName)    AS engName,
			       COALESCE(AES_DECRYPT(UNHEX(m.passportNo), '$key'), m.passportNo) AS passportNo
			FROM fm_order_print p
			JOIN fm_order  o ON o.order_seq  = p.order_seq
			JOIN fm_member m ON m.member_seq = o.member_seq
			LEFT JOIN fm_order_item oi_can
			       ON oi_can.canExchangeNo = p.exchNo AND oi_can.canExchangeNo != ''
			WHERE {$showYN_cond}oi_can.canExchangeNo IS NULL{$search_conds}
			ORDER BY p.print_seq DESC
			LIMIT $offset, $limit";

		$rows = $this->fetch_all($sql);
		$related = $this->get_related_exchange_data($this->extract_exchange_numbers($rows));

		return array(
			'main_rows'    => $rows,
			'main_status'  => $related['status'],
			'main_items'   => $related['items'],
			'nTotalCount'  => $total_count,
			'nPage'        => $page_count,
		);
	}

	private function get_search_condition($search_type, $search_value)
	{
		if ($search_value === '') {
			return '';
		}

		$key = $this->key;
		$v   = mysqli_real_escape_string($this->con, $search_value);

		if ($search_type === 'buyer') {
			return " AND (AES_DECRYPT(UNHEX(m.user_name), '$key') LIKE '%$v%' OR AES_DECRYPT(UNHEX(m.engName), '$key') LIKE '%$v%')";
		}

		return " AND p.exchNo LIKE '%$v%'";
	}

	private function get_related_exchange_data($exchange_numbers)
	{
		$status = array();
		$items  = array();

		if (!$exchange_numbers) {
			return array('status' => $status, 'items' => $items);
		}

		$in = implode(',', $exchange_numbers);

		$status_rows = $this->fetch_all("
			SELECT exchangeNo, MAX(canExchangeNo) AS cancelExchangeNo
			FROM fm_order_item
			WHERE exchangeNo IN ($in) AND canExchangeNo != ''
			GROUP BY exchangeNo");
		foreach ($status_rows as $row) {
			$status[$row['exchangeNo']] = $row['cancelExchangeNo'];
		}

		$item_rows = $this->fetch_all("
			SELECT A.exchangeNo, A.goods_name, A.goods_code, B.ea, C.ref_no
			FROM fm_order_item A
			LEFT JOIN fm_order_item_option B ON A.item_seq = B.item_seq
			LEFT JOIN fm_goods C ON A.goods_seq = C.goods_seq
			WHERE A.exchangeNo IN ($in)");
		foreach ($item_rows as $row) {
			$items[$row['exchangeNo']][] = $row;
		}

		return array('status' => $status, 'items' => $items);
	}

	private function extract_exchange_numbers($rows)
	{
		$numbers = array();
		foreach ($rows as $row) {
			$numbers[] = "'" . mysqli_real_escape_string($this->con, $row['exchNo']) . "'";
		}
		return $numbers;
	}

	private function fetch_all($sql)
	{
		$result = mysqli_query($this->con, $sql);
		$rows = array();
		if (!$result) {
			return $rows;
		}
		while ($row = mysqli_fetch_assoc($result)) {
			$rows[] = $row;
		}
		return $rows;
	}

	private function fetch_row($sql)
	{
		$result = mysqli_query($this->con, $sql);
		if (!$result) {
			return array(0);
		}
		return mysqli_fetch_row($result);
	}
}
