<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

/**
 * fm_order 테이블의 기존 평문 데이터를 AES 암호화로 마이그레이션
 * 대상 필드: order_user_name, order_phone, order_cellphone, order_email,
 *            recipient_user_name, recipient_phone, recipient_cellphone, recipient_email,
 *            d_ship, d_area, d_date, d_time, d_minute
 *
 * 실행: 관리자 로그인 후 /batch/migrate_order_encrypt/run 접근
 */
class migrate_order_encrypt extends admin_base {

	public function __construct() {
		parent::__construct();
	}

	public function run() {
		$key        = get_shop_key();
		$batch_size = 500;
		$offset     = 0;
		$total      = 0;
		$updated    = 0;

		$count_query = $this->db->query("SELECT COUNT(*) as cnt FROM fm_order");
		$total = $count_query->row_array()['cnt'];

		echo "<pre>fm_order 암호화 마이그레이션 시작 (총 {$total}건)\n";
		flush();

		$fields = array(
			'order_user_name', 'order_phone', 'order_cellphone', 'order_email',
			'recipient_user_name', 'recipient_phone', 'recipient_cellphone', 'recipient_email',
			'd_ship', 'd_area', 'd_date', 'd_time', 'd_minute',
		);

		while ($offset < $total) {
			$field_list = implode(', ', array_merge(array('order_seq'), $fields));
			$sql = "SELECT {$field_list}
					FROM fm_order
					ORDER BY order_seq ASC
					LIMIT {$batch_size} OFFSET {$offset}";
			$query = $this->db->query($sql);
			$rows  = $query->result_array();

			if (empty($rows)) break;

			foreach ($rows as $row) {
				$set_parts = array();

				foreach ($fields as $field) {
					$val = $row[$field];
					if ($val === '' || $val === null) continue;
					// AES_ENCRYPT → HEX 결과는 반드시 짝수 길이 32자 이상의 hex 문자열
					if (ctype_xdigit($val) && strlen($val) >= 32 && strlen($val) % 2 === 0) continue;
					$escaped     = $this->db->escape_str($val);
					$set_parts[] = "{$field} = HEX(AES_ENCRYPT('{$escaped}', '{$key}'))";
				}

				if (!empty($set_parts)) {
					$update_sql = "UPDATE fm_order SET "
						. implode(', ', $set_parts)
						. " WHERE order_seq = " . (int)$row['order_seq'];
					$this->db->query($update_sql);
					$updated++;
				}
			}

			$offset += $batch_size;
			echo "  처리: {$offset}/{$total}\n";
			flush();
		}

		echo "\n완료: {$updated}건 암호화 처리\n</pre>";
	}
}
