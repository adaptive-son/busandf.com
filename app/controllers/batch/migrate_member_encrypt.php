<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

/**
 * fm_member 테이블의 기존 평문 데이터를 AES 암호화로 마이그레이션
 * 대상 필드: birthday, passportNo, passportExpire, engName,
 *            d_area, d_date, d_time, d_minute, d_ship, d_ship_no, nationality
 *
 * 실행: 관리자 로그인 후 /batch/migrate_member_encrypt/run 접근
 */
class migrate_member_encrypt extends admin_base {

	public function __construct() {
		parent::__construct();
	}

	public function run() {
		$key        = get_shop_key();
		$batch_size = 500;
		$offset     = 0;
		$total      = 0;
		$updated    = 0;

		$count_query = $this->db->query("SELECT COUNT(*) as cnt FROM fm_member");
		$total = $count_query->row_array()['cnt'];

		echo "<pre>fm_member 암호화 마이그레이션 시작 (총 {$total}건)\n";
		flush();

		while ($offset < $total) {
			$sql = "SELECT member_seq, email, phone, cellphone,
						birthday, passportNo, passportExpire, engName,
						d_area, d_date, d_time, d_minute, d_ship, d_ship_no, nationality
					FROM fm_member
					ORDER BY member_seq ASC
					LIMIT {$batch_size} OFFSET {$offset}";
			$query  = $this->db->query($sql);
			$rows   = $query->result_array();

			if (empty($rows)) break;

			foreach ($rows as $row) {
				$set_parts = array();

				$fields = array(
					'email', 'phone', 'cellphone',
					'passportNo', 'passportExpire', 'engName',
					'd_area', 'd_date', 'd_time', 'd_minute',
					'd_ship', 'd_ship_no', 'nationality'
				);

				foreach ($fields as $field) {
					$val = $row[$field];
					if ($val === '' || $val === null) continue;
					// AES_ENCRYPT → HEX 결과는 반드시 짝수 길이 32자 이상의 hex 문자열
					// 이 조건을 모두 만족하면 이미 암호화된 값으로 간주하고 건너뜀
					if (ctype_xdigit($val) && strlen($val) >= 32 && strlen($val) % 2 === 0) continue;
					$escaped     = $this->db->escape_str($val);
					$set_parts[] = "{$field} = HEX(AES_ENCRYPT('{$escaped}', '{$key}'))";
				}

				if (!empty($set_parts)) {
					$update_sql = "UPDATE fm_member SET "
						. implode(', ', $set_parts)
						. " WHERE member_seq = " . (int)$row['member_seq'];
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
