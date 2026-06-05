<?php
class searchdefaultconfigmodel extends CI_Model {
	// 관리자 리스트 페이지별 기본검색설정 조회
	public function get_search_default_config($search_page,$mode=''){

		$provider_seq = 1;
		if (defined('__SELLERADMIN__') === true) {
			$provider_seq = $this->providerInfo['provider_seq'];
		}
		$manager_seq = (int)$this->managerInfo['manager_seq'];
		$now = date("Y-m-d H:i:s");

		$query = $this->db->query("SELECT * FROM fm_search_default_config WHERE manager_seq=? AND provider_seq=? AND search_page=?",array($manager_seq, $provider_seq, $search_page));
		$result = $query->row_array();

		// 초기값이 없을 경우
		if( !$result['seq'] ){

			//쿠키로 저장된 값이 있으면 마이그레이션
			if($mode != "chk" && $_COOKIE['order_list_search']){
				$search_info = $this->get_search_default_cookie($search_page);
			}

			switch($search_page){
				case "admin/export/batch_status" :
					$search_info = "export_default_date_field=regist_date&export_default_period=-1 mon&export_default_status[0]=55&export_detail_view=close";
					break;
				case "admin/order/order_export_popup" :
					$search_info = "order_default_date_field=deposit_date&order_default_period=-1 mon&order_default_step[0]=25&order_default_step[1]=35&order_detail_view=open";
					break;
			}
			if( $search_info ){
				$result['manager_seq']	= $manager_seq;
				$result['provider_seq']	= $provider_seq;
				$result['search_info']	= $search_info;
				$result['search_page']	= $search_page;
				$result['regist_date']	= $now;
				$result['update_date']	= $now;
			}
		}

		return $result;
	}

	public function set_search_default($param){

		$search_page = $param['search_page'];
		unset($param['search_page']);

		foreach($param as $key => $data){
			if(!is_array($data) && $data){
				if(substr($key,0,2)=='s_') $key = str_replace("s_","",$key);
				$cookie_arr[] = $key."=".$data;
				unset($param[$key]);
			}
		}

		$cookie_arr[] = http_build_query(array_filter($param));
		
		$cookie_str = implode('&',$cookie_arr);

		$provider_seq = 1;
		if (defined('__SELLERADMIN__') === true) {
			$provider_seq = $this->providerInfo['provider_seq'];
		}
		$manager_seq = (int)$this->managerInfo['manager_seq'];

		$data = array(
			'manager_seq' => $manager_seq,
			'provider_seq' => $provider_seq,
			'search_info' => $cookie_str,
			'search_page' => $search_page
		);

		$result = $this->get_search_default_config($search_page,"chk");
		if ($result['seq']) {
			$data['update_date'] = date('Y-m-d H:i:s');
			$this->db->where(array('manager_seq'=>$manager_seq,'provider_seq'=>$provider_seq,'search_page'=>$search_page));
			$this->db->update('fm_search_default_config',$data);
		} else {
			$data['regist_date'] = date('Y-m-d H:i:s');
			$this->db->insert('fm_search_default_config',$data);
		}
	}

	public function get_search_format_date($default_period){

		switch ( $default_period)  {
			case "today" :
				$start_date = date('Y-m-d');
				$end_date	= date('Y-m-d');
				break;
			case "yesterday" :
				$start_date	= date('Y-m-d',strtotime('-1 day'));
				$end_date	= date('Y-m-d',strtotime('-1 day'));
				break;
			case "3day" :
				$start_date = date('Y-m-d',strtotime('-3 day'));
				$end_date	= date('Y-m-d');
				break;
			case "1week" :
			case "work_thisweek" :
				$start_date = date('Y-m-d',strtotime('-1 week'));
				$end_date	= date('Y-m-d');
				break;
			case "work_lastweek" :
				$start_date	= date('Y-m-d',strtotime('-2 week'));
				$end_date	= date('Y-m-d',strtotime('-1 week'));
				break;
			case "1month" :
			case "thismonth" :
				$start_date = date('Y-m-d',strtotime('-1 month'));
				$end_date	= date('Y-m-d');
				break;
			case "lastmonth" :
				$start_date	= date('Y-m-d',strtotime('-2 month'));
				$end_date	= date('Y-m-d',strtotime('-1 month'));
				break;
			case "3month" :
				$start_date = date('Y-m-d',strtotime('-3 month'));
				$end_date	= date('Y-m-d');
				break;
			case "all" :
				$start_date = "";
				$end_date	= "";
				break;
			default :
				$start_date = date('Y-m-d',strtotime('-1 week'));
				$end_date	= date('Y-m-d');
				break;
		}

		return array('start_date'=>$start_date,'end_date'=>$end_date);
	}

	# cookie 값 마이그레이션
	public function get_search_default_cookie($search_page){

			$arr = explode('&',$_COOKIE['order_list_search']);
			$tmp = array();
			if($arr){
				foreach($arr as $data){
					$arr2 = explode("=",$data);
					if(in_array($arr2[0],array("regist_date","deposit_date"))){
						$tmp['default_date_field']	= $arr2[0];

						if($arr2[1] == "7day"){
							$arr2[1] = "1week";
						}elseif($arr2[1] == "1mon"){
							$arr2[1] = "1month";
						}elseif($arr2[1] == "3mon"){
							$arr2[1] = "3month";
						}
						$tmp['default_period']		= $arr2[1];
					}else{
					$key = explode('[',$arr2[0]);
					$key2 = "default_".$key[0];
					$tmp[$key2][ str_replace(']','',$key[1]) ] = $arr2[1];
					}
				}
				$tmp['search_page'] = $search_page;
				$this->set_search_default($tmp);

			return $_COOKIE['order_list_search'];
		}

	}

}
?>