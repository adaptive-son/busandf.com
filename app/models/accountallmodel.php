<?php
/**
 * 정산개선
 * @since 
 */
class accountAllmodel extends CI_Model {
	var $tb_act_tmp				= 'fm_account_tmp';									//1 임시매출 테이블
	var $tb_act_cal_sal			= 'fm_account_calculate_sales';						//2 미정산(전월/보류) 테이블
	var $tb_act_cal_ym			= 'fm_account_calculate_sample';					//3 월별통합정산 테이블
	var $tb_act_fee				= 'fm_account_payment_fee';							//4 결제방식별 정산수수료 테이블
	var $tb_act_log				= 'fm_account_log';									//5 정산처리 로그 테이블
	var $tb_seller_stats		= 'fm_account_seller_stats';						//6 입점사별 정산통계 테이블

	var $tb_market_orders		= 'fm_market_orders';								// 연동 마켓 주문 테이블

	/**
	* 수수료구분
	* 'goods'	=> '상품별 수수료', 'pg'	=> 'PG사별 수수료'
	* PG수수료 방식적용 차후 입점사별 적용시 추가개발 필요
	* @
	**/
	//var $account_fee_ar	 = array('goods'	=> false,'pg'	=> true);
	var $account_fee_ar	 = array('goods'	=> true,'pg'	=> false);

	/**
	* 정산구분 정보
	* 주문/반품한불 정산대상 complete/carryover -> 미정산데이타 처리
	* 결제취소/본사주문/본사위탁주문 정산대상 아니고 매출에만 적용 overdraw -> 미정산데이타 미처리 
	* @
	**/
	var $account_type_ar	 = array('order'	=> '구매확정',
										'refund'	=> '환불완료',
										'return'	=> '반품완료',//반품배송비
										'rollback'	=> '취소완료');	//되돌리기
	//주문구분 정보
	var $order_type_ar		 = array(	'option'	=> '상품',
										'suboption'	=> '상품',
										'shipping'	=> '배송비',
										'returnshipping'	=> '반품배송비');

	// 주문경로 배열 : 'shoplinker' -> 기획 정산제외
	var $order_referer_ar	 = array(	'shop'		=> '내사이트', //무통장
										'pg'		=> 'PG', 
										'kakaopay'	=> '카카오페이', 
										'npay'		=> '네이버페이', 
										'npg'		=> '네이버PG');

	// 주문경로 오픈마켓 배열 : naverstorfarm->naverstorefarm
	var $order_referer_om_ar = array(	'storefarm' => '스마트스토어',
										'open11st'	=> '11번가', 
										'coupang'	=> '쿠팡'
										);//네이버스토어팜->스마트스토어팜 변경

	//검증용 필수항목(UNIQUE KEY)	'deposit_date',
	var $account_tmp_requireds = array('order_seq',
								'item_seq',
								'order_form_seq',
								'shipping_group_seq',
								'order_goods_seq',
								'account_type',
								'order_type',
								'deposit_date',
								'ea');
	var $acc_requireds = array('order_seq',
								'item_seq',
								'order_form_seq',
								'shipping_group_seq',
								'account_type',
								'order_type',
								'refund_code',
								'return_code');

	function __construct() {
		parent::__construct();
		
		//강원마트(sub1) 에서만 적용 그외 입점몰에서는 소스는 동일하나 기능사용안함합니다.@2018-03-02 || $_SERVER['SERVER_ADDR'] !='10.13.24.13' 
		if(!strstr($this->uri->config->config['base_url'],"gwmart-sub1") || !strstr($this->uri->config->config['base_url'],"gwmart.kr") ) {
			return;
		}
		$this->account_table_finish = config_load('account_table_finish');//정산확정버튼추가 @2018-03-15
		//$this->get_table_ym_ck('calculate');//월별 정산테이블 생성
		$this->set_cutting_sale();

	}
	
	## 절사설정
	public function set_cutting_sale(){
		// 절사 설정 저장
		if	($this->ci->config_system)	$cfg	= $this->ci->config_system;
		else							$cfg	= config_load('system');

		if	($cfg['cutting_sale_use'] != 'none'){
			$this->cfg_cutting_sale	= array('action'	=> $cfg['cutting_sale_action'],
											'price'		=> $cfg['cutting_sale_price']);
		}
	}

	## 최종할인 금액 절사 처리
	public function cut_sale_price($price){
		$action		= $this->cfg_cutting_sale['action'];
		$unit		= $this->cfg_cutting_sale['price'];

		if	($action && $unit > 0){
			switch($action){
				case 'dscending':
					$price = floor( (string) ($price / $unit) ) * $unit;
				break;
				case 'rounding':
					$price = round($price / $unit) * $unit;
				break;
				case 'ascending':
					$price = ceil($price / $unit) * $unit;
				break;
			}
		}

		return $price;
	}

	/*
	 * 월별 테이블 생성여부
	 * @param type 정산(cal) 테이블유형
	 * @param tb_act_ym 월별지정으로 당월로 지정
	*/
	public function get_table_ym_ck($type='calculate', $tb_act_ym=null) {
		if(!$tb_act_ym) $tb_act_ym	=	date('Ym');
		
		$this->tb_act_cal_ym_new		= str_replace("sample",$tb_act_ym,$this->tb_act_cal_ym);
		//$this->tb_act_sales_ym_new		= str_replace("sample",$tb_act_ym,$this->tb_act_sales_ym);
		$account_id = 'fm_account_calculate_'.$tb_act_ym;

		//속도를 위해 세션으로 담기1
		$session_account_ym_use = ( $this->session->userdata($account_id) )?$this->session->userdata($account_id):$_SESSION[$account_id];
		if($session_account_ym_use['use']) {
			return $account_id;
		}
		
		//속도를 위해 config 체크2
		$this->account_table_use = config_load('account_table_use');
		$account_ym_use = $this->account_table_use[$account_id];
		if($account_ym_use['use']) {
			$this->session->set_userdata(array($account_id=>'use'));
			return $account_id;
		}
		
		if(!$tb_act_ym_new) $tb_act_ym_new = $this->tb_act_cal_ym_new;

		$query = "CREATE TABLE IF NOT EXISTS `{$tb_act_ym_new}` LIKE `{$this->tb_act_cal_ym}`";
		$result = $this->db->query($query);//debug_var($query);
		if($result) {
			config_save('account_table_use',array($account_id=>'use'));
			$this->session->set_userdata(array($account_id=>'use'));
		}
		return $tb_act_ym_new;
	}

	/*
	 * 테이블 최적화
	 * @param tb_act 미정산(전월/보류)테이블 
	*/
	public function get_table_optimize($tb_act=null) {
		if(!$tb_act) return;
		$sql = "optimize table ".$tb_act;
		$this->db->query($sql);
	}

	/*
	 * 임시매출 주문서 정보 가져오기(필수!!)
	 * @
	*/
	public function get_act_tmp_total($order_seq, $wheres =array()){
		$sql = "select count(*) as cnt
		from {$this->tb_act_tmp}
		where order_seq=?
		";

		$binds[]	= $order_seq;
		if($wheres) {
			foreach($wheres as $k=>$v){
				$sql .= " and {$k}=?";
				$binds[] = $v;
			}
		}

		$query = $this->db->query($sql,$binds);
		if($query) $act_tmp = $query->row_array();
		return $act_tmp['cnt'];
	}

	/*
	 * 기존 주문서 정보 가져오기(필수!!)
	 * @
	*/
	public function get_act_sales_cal_total($tbl, $order_seq, $wheres =array()){
		$sql = "select count(*) as cnt
		from {$tbl}
		where order_seq=?
		";

		$binds[]	= $order_seq;
		if($wheres) {
			foreach($wheres as $k=>$v){
				$sql .= " and {$k}=?";
				$binds[] = $v;
			}
		}

		$query = $this->db->query($sql,$binds);
		if($query) $act_tmp = $query->row_array();
		return $act_tmp['cnt'];
	}

	/*
	 * 정산수수료테이블 저장
	 * 강원마트는 PG사별수수료를 따름
	 * 퍼스트몰에서는 상품별/업체별/PG사별 확장석이 용이하도록 구조개선
	 * @
	*/
	public function insert_payment_fee($params) {
		  $data = filter_keys($params, $this->db->list_fields($this->tb_act_fee));
		  $this->db->insert($this->tb_act_fee, $data);
		  $result = $this->db->insert_id();
		return $result;
	}

	/*
	 * 정산수수료테이블 저장
	 * 강원마트는 PG사별수수료를 따름
	 * 퍼스트몰에서는 상품별/업체별/PG사별 확장석이 용이하도록 구조개선
	 * @
	*/
	public function get_fee_info($pg=null,$params = '') {
		$pg = ($pg)?$pg:'pg';
		$addWhere	=" where fee_type = '{$pg}' ";
		if	($params['payment'])$addWhere	.= ($addWhere)?" and payment = '{$params['payment']}' ":" where payment = '{$params['payment']}' ";

		$unit_arr	= array('P'=>'%', 'W'=>'원');
		$query		= "select * from {$this->tb_act_fee}". $addWhere . " order by seq ";
		$result		= $this->db->query($query);
		if($result){
			$data		= $result->result_array();
			foreach($data as $k => $list){
				$resultdata['data']	= $list;
				$resultdata['text']	= $list['payment_name'].':'.$list['commission_rate'].$unit_arr[$list['commission_rate_unit']];
				if($list['max_commission_rate'] > 0) $resultdata['text']	.= '(최대 '.$list['max_commission_rate']."원)";
			}
		}
		return $resultdata;
	}
	
	
	/**
	* 정산 처리로그
	* @
	**/
	public function set_log($order_seq,$type,$actor,$title='',$detail='',$caccel_arr='',$export_code='',$add_info=''){
		$tmp = array(
			'HTTP_HOST'=>$_SERVER['HTTP_HOST'],
			'REMOTE_ADDR'=>$_SERVER['REMOTE_ADDR'],
			'REQUEST_URI'=>$_SERVER['REQUEST_URI'],
			'HTTP_REFERER'=>$_SERVER['HTTP_REFERER'],
			'GET'=>$_GET,
			'POST'=>$_POST
		);

		$sys_memo = serialize($tmp);
		
		if(!$title) $title = "";

		$uristring = explode('/',$_SERVER['REQUEST_URI']);
		if( defined('__ADMIN__') === true ) {//관리자
			$sMtype	= 'm';//maneger
			$sMseq	= $this->managerInfo['manager_seq'];
		}elseif( defined('__SELLERADMIN__') === true ) {//입점관리자
			$sMtype	= 'p';//provider
			$sMseq	= $this->providerInfo['provider_seq'];
		}elseif( $_SERVER['SHELL'] || $uristring[1]== '_gabia' || $uristring[1]== '_batch' ) {//자동
			$sMtype	= 's';//system
			$sMseq	= '';
		}else{
			if( $this->userInfo['member_seq'] ) {//회원
				$sMtype	= 'u';//user
				$sMseq	= $this->userInfo['member_seq'];
			}else{//비회원
				$sMtype	= 'n';//none
				$sMseq	= '';
			}
		}

		$detail .= chr(10).$sys_memo;
		$data = array();
		$data['order_seq']		= $order_seq;
		$data['type']			= $type;
		$data['actor']			= $actor;
		$data['mtype']			= $sMtype;
		$data['mseq']			= $sMseq;
		$data['title']			= $title;
		$data['detail']			= $detail;
		$data['add_info']		= $add_info;
		$data['regist_date']	= date('Y-m-d H:i:s');
		if($export_code){
			$data['export_code'] = $export_code;
		}
		if($caccel_arr) $data 	= array_merge($data,$caccel_arr);
		$this->db->insert($this->tb_act_log, $data);
	}
	
	/*
	 * 종합 임시매출테이블 추가
	 * @param
	*/
	public function insert_tmp_query($params,$tb_act_tmp) {
		  $data = filter_keys($params, $this->db->list_fields($tb_act_tmp));
		  
		  $this->db->insert($tb_act_tmp, $data);//debug_var($this->db->last_query());
		  $result = $this->db->insert_id();
		return $result;
	}
	
	/*
	 * 종합 미정산 매출테이블 추가
	 * @param
	*/
	public function create_act_cal_query($params) {
		  $data = filter_keys($params, $this->db->list_fields($this->tb_act_cal_sal));
		  //debug_var("accountallmodel->insert_tmp_query() ".__LINE__);debug_var($data);
		  $this->db->insert($this->tb_act_cal_sal, $data);//debug_var($this->db->last_query());
		  $result = $this->db->insert_id();
		return $result;
	}
	
	/*
	 * 구매확정시 임시 매출데이타 삭제
	 * @param order_seq			주문번호
	 * @param seq				고유번호
	*/
	public function del_calculate_sal_tmp($order_seq, $seq=null)
	{
		if(!$order_seq) return false;
		$bind[0] = $order_seq;
		if($seq) $addsqll = " and seq = {$seq}";
		$query = "delete from {$this->tb_act_tmp} where order_seq=? ".$addsqll;
		$this->db->query($query,$bind);
	}

	/*
	 * 되돌리기 또는 구매확정 인한 미정산(전월/보류)테이블 삭제
	 * @param account_type		되돌리기가 아닌 경우 배송그룹별로 제거
	 * @param accountdata		주문정보
	*/
	public function del_calculate_sal_finish($order_seq,$account_type='order', $accountdata=null)
	{
		if(!$order_seq) return false;
		$bind[0] = $order_seq;
		if( $account_type != 'rollback' ) 
		{
			if($accountdata['goods_seq']) $addsqll .= " and order_goods_seq = '{$accountdata[goods_seq]}'";
			if($accountdata['order_form_seq']) $addsqll .= " and order_form_seq = '{$accountdata[order_form_seq]}'";
			$addsqll .= " and item_seq = '{$accountdata[item_seq]}'";
			$addsqll .= " and order_type = '{$accountdata[order_type]}'";
			$addsqll .= " and shipping_group_seq = '{$accountdata[shipping_group_seq]}'";//동일배송그룹 제거
		}

		$selquery = "select seq from {$this->tb_act_cal_sal} where order_seq=? ".$addsqll." limit 1";
		$selquery = $this->db->query($selquery,$bind);//debug_var($this->db->last_query());
		if($selquery) $requireddata = $selquery->row_array();
		if($requireddata['seq']) {
			$query = "delete from {$this->tb_act_cal_sal} where order_seq=? ".$addsqll;
			$this->db->query($query,$bind);
		}
	}

	/*
	 * 되돌리기 또는 구매확정 인한 미정산(전월/보류)테이블 삭제
	 * @param account_type		되돌리기가 아닌 경우 배송그룹별로 제거
	 * @param accountdata		주문정보
	*/
	public function del_calculate_div_sal_finish($order_seq,$account_type='order', $accountdata=null)
	{
		if(!$order_seq) return false;
		$bind[0] = $order_seq;
		if( $account_type != 'rollback' ) 
		{
			if($accountdata['goods_seq']) $addsqll .= " and order_goods_seq = '{$accountdata[goods_seq]}'";
			if($accountdata['order_form_seq']) $addsqll .= " and order_form_seq = '{$accountdata[order_form_seq]}'";
			$addsqll .= " and item_seq = '{$accountdata[item_seq]}'";
			$addsqll .= " and order_type = '{$accountdata[order_type]}'";
			$addsqll .= " and shipping_group_seq = '{$accountdata[shipping_group_seq]}'";//동일배송그룹 제거
			$addsqll .= " and exp_ea = '0'";
		}

		$selquery = "select seq from {$this->tb_act_cal_sal} where order_seq=? ".$addsqll." limit 1";
		$selquery = $this->db->query($selquery,$bind);//debug_var($this->db->last_query());
		if($selquery) $requireddata = $selquery->row_array();
		if($requireddata['seq']) {
			$query = "delete from {$this->tb_act_cal_sal} where order_seq=? ".$addsqll;
			$this->db->query($query,$bind);
		}
	}

	//테스트주문 정산/매출/출고별정산/미정산/임시매출 5개테이블 제거

	public function del_all_test($order_seq)
	{
		$bind[0] = $order_seq;
		
		//1. 임시매출
		$query = "delete from {$this->tb_act_tmp} where order_seq=? ".$addquery;
		//debug_var("del_tb_act_tmp_cal_sal=>".$query);
		$this->db->query($query,$bind);
		
		//2. 미정산
		$query = "delete from {$this->tb_act_cal_sal} where order_seq=? ".$addquery;
		//debug_var("del_tb_act_cal_sal=>".$query);
		$this->db->query($query,$bind);
		
		if(!$tb_act_ym) $tb_act_ym	=	date('Ym');
		if($accountdata['acc_table'] && $accountdata['acc_table']>0) $tb_act_ym	=	$accountdata['acc_table'];
		
		//정산데이타
		$tableck = $this->get_table_ym_ck('calculate',$tb_act_ym);
		//debug_var("tableck->".$tableck);
		$query = "delete from {$tableck} where order_seq=? ".$addquery;
		//debug_var("del_acc_table_cal=>".$query);
		$this->db->query($query,$bind);
	}
	
	/*
	 * 월별정산테이블 데이타추가
	 * @param 
	*/
	public function insert_calculate_ym($accountdata, $tableck) {
		//debug_var("insert_calculate_ym");
		//debug_var($accountdata);
		if(empty($accountdata['order_seq']) || empty($accountdata['shipping_group_seq']) || empty($accountdata['order_form_seq'])) return;
		$data = filter_keys($accountdata, $this->db->list_fields($tableck));
		//debug_var($data);
		//return;//exit;
		$this->db->insert($tableck, $data);
		$result = $this->db->insert_id();//debug_var($result);
		return $result;
	}

	/*
	 * 월별정산테이블 데이타검증
	 * @param
	*/
	public function insert_calculate_ym_check($params, $tb_act_ym=null) {
		//if(empty($params['order_seq']) || empty($params['shipping_seq']) || empty($params['order_form_seq'])) return;
		$accountdata = ins_calculate_ck($params,'cal');//순서변경불가(변수정의)
		if(empty($accountdata['order_seq']) || empty($accountdata['shipping_group_seq']) || empty($accountdata['order_form_seq'])) return;

		if(!$tb_act_ym) $tb_act_ym	=	date('Ym');
		if($accountdata['acc_table']) $tb_act_ym	=	$accountdata['acc_table'];
		$tableck = $this->get_table_ym_ck('calculate',$tb_act_ym);
		//debug_var("insert_calculate_ym_check tableck->".$tableck);//return;exit;
		if($tableck) {
			unset($wherequery,$bind);
			foreach($this->acc_requireds as $val){
				$wherequery[]	= $val."=?";
				$bind[]			= $accountdata[$val];
			}
			$query = "select seq from {$tableck} where ".implode(" AND ",$wherequery)." limit 1";
			$query = $this->db->query($query,$bind);
			$requireddata = $query->row_array();//debug_var($requireddata);//return;//exit;
			if(!$requireddata['seq']) {
				$result = $this->insert_calculate_ym($accountdata,$tableck);
			}
		}
		return $result;
	}

	/*
	 * 월별매출테이블 추가
	 * @param
	*/
	public function insert_sales_ym($accountdata, $tableck) {
		if(empty($accountdata['order_seq']) || empty($accountdata['shipping_group_seq']) || empty($accountdata['order_form_seq'])) return;
		$data = filter_keys($accountdata, $this->db->list_fields($tableck));
		//debug_var($data);
		//return;//exit;
		$this->db->insert($tableck, $data);//debug_var($this->db->last_query());
		$result = $this->db->insert_id();//debug_var($result);
		return $result;
	}

	/*
	 * 임시매츨테이블 데이타검증
	 * @param
	*/
	public function insert_tmp_check($params) {
		$accountdata = ins_calculate_ck($params);//순서변경불가(변수정의)
		
		//임시매출데이타 필요데이타 추가
		$accountdata['commission_type'] = $params['commission_type'];
		$accountdata['commission_rate']	= $params['commission_rate'];
		$accountdata['sale_ratio']		= $params['sale_ratio'];

		if(!$accountdata['refund_code']) $accountdata['refund_code'] = "";
		if(!$accountdata['return_code']) $accountdata['return_code'] = "";
		if(!$accountdata['refund_type']) $accountdata['refund_type'] = "";

		if(empty($accountdata['order_seq']) || empty($accountdata['shipping_group_seq']) || empty($accountdata['order_form_seq'])) return;
		foreach($this->account_tmp_requireds as $val){if($val == 'deposit_date') continue;
			$wherequery[] = $val."=?";
			$bind[] = $accountdata[$val];
		}

		$query = "select seq from {$this->tb_act_tmp} where ".implode(" AND ",$wherequery)." limit 1";
		$query = $this->db->query($query,$bind);
		if($query) $requireddata = $query->row_array();//debug_var($requireddata);//return;//exit;
		if(!$requireddata['seq']) {
			$result = $this->insert_tmp_query($accountdata,$this->tb_act_tmp);
		}
		return $result;
	}

	// 주문서 정보 가져오기
	public function get_accountall_order($order_seq, $wheres =array()){
		$sql = "select * from fm_order where order_seq=? ";

		$binds[]	= $order_seq;
		if($wheres) {
			foreach($wheres as $k=>$v){
				$sql .= " and {$k}=?";
				$binds[] = $v;
			}
		}
		$query = $this->db->query($sql,$binds);
		list($orders) = $query->result_array($query);
		return $orders;
	}

	/*
	 * 임시매출테이블 에누리 변경으로 인한 정산금액 갱신
	*/
	public function calculate_sales_update_tmp_check($params, $seq = null) {
		if(empty($params['order_seq']) || empty($params['order_form_seq'])) return;

		$order_field = array("commission_price","commission_price_rest","commission_text","sales_unit_feeprice","sales_unit_payprice","sales_feeprice_rest");
		foreach($order_field as $field){
			if($params[$field]<0) continue;
			$arr_set_query[]	= $field."=?";
			$bind[]				= $params[$field];
		}
		if( $seq ) {
			$bind[]    = $seq;
			$updateCol = implode(',',$arr_set_query);
			$query = "update {$this->tb_act_tmp} set {$updateCol} where seq=?";
		}else{
			$bind[]    = $data['order_seq'];
			$bind[]    = $data['shipping_group_seq'];
			$bind[]    = $data['account_type'];
			$bind[]    = $data['order_type'];
			$bind[]    = $data['order_form_seq'];
			$updateCol = implode(',',$arr_set_query);
			$query = "update {$this->tb_act_tmp} set {$updateCol} where order_seq=? and shipping_group_seq=? and account_type=? and order_type=? and order_form_seq=?";
		}
		
		$this->db->query($query,$bind);
		//debug_var("accountallmodel->calculate_sales_update_tmp_check() ".__LINE__);
		//debug_var($this->db->last_query());
	}
	//
	
	/**
	* 정산대상 수량업데이트
	* 임시매출테이블/미정산(전월/보류)/월별매출
	*@ tot_confirm_ea 구매확정건수
	*@ social_ticket_goods : 티켓상품 여부
	**/
	public function update_calculate_sales_ac_ea($order_seq, $export_refund_code, $account_type='order', $data_order_item=null, $data_order=null, $data_return=null)
	{
		if($data_order){
			$tb_act_ym	= str_replace("-","",substr($data_order['deposit_date'],0,7));
			$calculatetableck = $this->get_table_ym_ck('calculate', $tb_act_ym);
		}else{
			$calculatetableck = $this->tb_act_cal_sal;
		}
		$data_tmp_order			= $this->get_act_sales_cal_total($calculatetableck, $order_seq);
		if($data_tmp_order<=0) return;
		$data_item		= array();
		if($account_type == 'refund' ){
			if(!$data_order_item) {
				$data_refund_item 	= $this->refundmodel->get_refund_item($export_refund_code);
			}else{
				$data_refund_item 	= $data_order_item;
			}
			foreach($data_refund_item as $k => $item)
			{
				$tmp = array();
				$tmp['goods_seq']			= $item['goods_seq']; 
				$tmp['item_seq']			= $item['item_seq'];
				$tmp['option_seq']			= $item['option_seq'];
				$tmp['shipping_seq']		= $item['shipping_seq'];
				$data_item[]				= $tmp;
			}
		}else{
			$data_export_item		= $this->get_accountall_export_item($export_refund_code);
			foreach($data_export_item as $k => $item)
			{
				$tmp = array();
				$tmp['goods_seq']			= $item['goods_seq']; 
				$tmp['item_seq']			= $item['item_seq'];
				$tmp['option_seq']			= $item['option_seq'];
				$tmp['shipping_seq']		= $item['shipping_seq'];
				$data_item[]				= $tmp;
			}
		}
		////debug_var("accountallmodel -> update_calculate_sales_ac_ea() ".__LINE__);
		//debug_var($data_item);

		foreach($data_item as $k => $item)
		{
			$goods_seq				= $item['goods_seq']; 
			$item_seq				= $item['item_seq'];
			$option_seq				= $item['option_seq'];
			$shipping_seq			= $item['shipping_seq'];

			$que = "
				select sum(ifnull(ea,0)) as ea, sum(ifnull(refund_ea,0)) as refund_ea, sum(ifnull(deliv_ea,0)) as deliv_ea  from 
					(
						(
						select 
							opt.ea,
							opt.refund_ea as refund_ea,
							(opt.step75) as deliv_ea
						from 
							fm_order_item as item, fm_order_item_option as opt 
						where 
							item.item_seq=opt.item_seq and item.order_seq=opt.order_seq
							and opt.item_seq=?
							and opt.item_option_seq=?
							and item.shipping_seq=?
						)
						union all
						(
						select 
							opt.ea,
							opt.refund_ea as refund_ea,
							(opt.step75) as deliv_ea
						from 
							fm_order_item as item, fm_order_item_suboption as opt 
						where 
							item.item_seq=opt.item_seq and item.order_seq=opt.order_seq
							and opt.item_seq=?
							and opt.item_suboption_seq=?
							and item.shipping_seq=?
						)
					) as k
			";//opt.step45+opt.step55+opt.step65+
			$query	= $this->db->query($que, array($item_seq,$option_seq,$shipping_seq,$item_seq,$option_seq,$shipping_seq));
			if($query){
				$rest_ea_data	= $query->row_array();
				## 배송그룹내 남은 상품 수량 - 출고수량 - 취소수량
				$rest_ea = $rest_ea_data['ea'] - $rest_ea_data['deliv_ea'] - $rest_ea_data['refund_ea'];
				//debug_var("rest_ea:".$rest_ea." = ea: ".$rest_ea_data['ea']." - deliv_ea: ".$rest_ea_data['deliv_ea']." - refund_ea: ".$rest_ea_data['refund_ea']);
				$exp_ea = $rest_ea_data['ea'] - $rest_ea_data['refund_ea'];//정산수량=결제취소 차감
				//debug_var("exp_ea:".$exp_ea." = ea: ".$rest_ea_data['ea']." - cancel_ea: ".$rest_ea_data['cancel_ea']);
			}

			$addWhere	= " account_type = 'order' and order_form_seq = '{$option_seq}' ";
			$addWhere	.= " and item_seq = '{$item_seq}' ";
			$addWhere	.= " and shipping_group_seq = '{$shipping_seq}' ";
			
			$addShippingWhere	= " account_type = 'order' and order_form_seq = '{$shipping_seq}' ";
			$addShippingWhere	.= " and item_seq = '{$item_seq}' ";
			$addShippingWhere	.= " and shipping_group_seq = '{$shipping_seq}' ";

			//미정산테이블
			if( $exp_ea>=0 || $rest_ea>=0 ) {
				$tb_act_cal_sal_sql = "update {$this->tb_act_cal_sal} set exp_ea='{$exp_ea}', ac_ea='{$rest_ea}' where {$addWhere}";
				$this->db->query($tb_act_cal_sal_sql);
				if($rest_ea <= 0 && $exp_ea > 0) {
					$tb_act_cal_sal_shipping_sql = "update {$this->tb_act_cal_sal} set exp_ea=ea, ac_ea='{$rest_ea}' where exp_ea > 0 and {$addShippingWhere}";
					$this->db->query($tb_act_cal_sal_shipping_sql);
				}else{
					if($data_return && $data_return['refund_ship_duty'] == "buyer"){
						$tb_act_cal_sal_shipping_sql = "update {$this->tb_act_cal_sal} set exp_ea=ea, ac_ea='{$rest_ea}' where exp_ea > 0 and {$addShippingWhere}";
						$this->db->query($tb_act_cal_sal_shipping_sql);
					}else{
						$tb_act_cal_sal_shipping_sql = "update {$this->tb_act_cal_sal} set exp_ea='{$exp_ea}', ac_ea='{$rest_ea}' where exp_ea > 0 and {$addShippingWhere}";
						$this->db->query($tb_act_cal_sal_shipping_sql);
					}
				}
				if($calculatetableck != $this->tb_act_cal_sal){
					$tb_act_cal_sql = "update {$calculatetableck} set exp_ea='{$exp_ea}', ac_ea='{$rest_ea}' where {$addWhere}";
					$this->db->query($tb_act_cal_sql);
					if($rest_ea <= 0 && $exp_ea > 0) {
						$tb_act_cal_shipping_sql = "update {$calculatetableck} set exp_ea=ea, ac_ea='{$rest_ea}' where exp_ea > 0 and {$addShippingWhere}";
						$this->db->query($tb_act_cal_shipping_sql);
					}else{
						if($data_return && $data_return['refund_ship_duty'] == "buyer"){
							$tb_act_cal_shipping_sql = "update {$calculatetableck} set exp_ea=ea, ac_ea='{$rest_ea}' where exp_ea > 0 and {$addShippingWhere}";
							$this->db->query($tb_act_cal_shipping_sql);
						}else{
							$tb_act_cal_shipping_sql = "update {$calculatetableck} set exp_ea='{$exp_ea}', ac_ea='{$rest_ea}' where exp_ea > 0 and {$addShippingWhere}";
							$this->db->query($tb_act_cal_shipping_sql);
						}
					}
				}
			}
		}//endfor
	}
	
	/**
	* 구매확정시 정산 생성!!
	* 미정산 매출테이블의 정산가능 건수 체크후 정산처리여부
	*@ tot_confirm_ea 구매확정건수
	*@ social_ticket_goods : 티켓상품 여부
	**/
	public function insert_calculate_sales_buyconfirm($order_seq, $export_code, $tot_confirm_ea, $social_ticket_goods=null) {
		$data_tmp_order			= $this->get_act_tmp_total($order_seq);
		if($data_tmp_order<=0) return;

		// 출고상세, 구매확정일 가져오기
		$data_export_item	= $this->get_accountall_export_item($export_code);
		$confirm_date		= ($data_export_item[0]['confirm_date'])?$data_export_item[0]['confirm_date']:date('Y-m-d H:i:s');
		// 주문데이터, 결제일 가져오기 이동 :: 2018-07-09 lkh
		$data_order			= $this->get_accountall_order($order_seq);
		$deposit_date_ck	= str_replace("-","",substr($data_order['deposit_date'],0,7));
		
		// 정산 마감일 가져오기 :: 2018-07-09 lkh
		$settingArr['year'] = date("Y");
		$settingArr['month'] = date("m");
		$accountallConfirmSettingTmp = $this->accountallmodel->get_account_setting("month",$settingArr);
		$accountConfirmDate = $accountallConfirmSettingTmp['accountall_confirm'];
		
		//debug_var("accountallmodel -> insert_calculate_sales_buyconfirm () ".__LINE__);
		//debug_var($data_export_item);
		
		$acloop	= array();
		foreach($data_export_item as $k => $items)
		{
			unset($order_params);
			$order_params['goods_seq']			= $items['goods_seq'];
			$order_params['item_seq']			= $items['item_seq'];
			$order_params['shipping_group_seq']	= $items['shipping_seq'];
			$order_params['account_target']		= 'calculate';//정산대상만
			//$order_params['option_seq']			= $item['option_seq'];
			
			$get_account_all	= $this->get_account_calculate_sales($this->tb_act_cal_sal, $order_seq,$order_params,'order');//미정산데이타의 동일배송그룹 주문데이타
			if($get_account_all) {
				$ac_target = false;
				foreach($get_account_all as $k => $orderdata) {
					
					if( $orderdata['order_type'] == 'shipping' && $orderdata['exp_ea'] > 0 ) {
						$orderdata['target_table_seq']	= $orderdata['seq'];//복사할테이블(미정산 매출테이블)의 고유번호
						$orderdata['acc_date']			= date('Y-m-d');
						$orderdata['regist_date']		= date('Y-m-d H:i:s');
						$orderdata['up_date']			= date('Y-m-d H:i:s');
						if($confirm_date) $orderdata['confirm_date']		= $confirm_date;
						$ship_goods_orderdata[$order_seq] = $orderdata;
						continue;
					}

					$order_total_ea +=$orderdata['ea'];
					$buyconfirm_ea	+=$orderdata['exp_ea'];
					
					if( $orderdata['ac_ea']==0) {
						$order_total_ea_ok	+=$orderdata['ea'];
						$buyconfirm_ea_ok	+=$orderdata['exp_ea'];
					}

					if( ($orderdata['order_form_seq'] == $items['option_seq'] && $orderdata['ac_ea']==0 && $orderdata['exp_ea'] > 0) && ($orderdata['order_type'] == 'option' || $orderdata['order_type'] == 'suboption')) {
						$ac_target = true;
						$orderdata['target_table_seq']	= $orderdata['seq'];//복사할테이블(미정산 매출테이블)의 고유번호
						$orderdata['acc_date']			= date('Y-m-d');
						$orderdata['regist_date']		= date('Y-m-d H:i:s');
						$orderdata['up_date']			= date('Y-m-d H:i:s');
						if($confirm_date) $orderdata['confirm_date']		= $confirm_date;
						if($orderdata) $acloop[] = $orderdata;
					}else{
						continue;
					}
				}
				
				if($buyconfirm_ea == $buyconfirm_ea_ok) {//전체배송그룹 정산대상시 배송시 후정산
					$acloop[] = $ship_goods_orderdata[$order_seq];
				}
			
				//debug_var("accountallmodel -> insert_calculate_sales_buyconfirm () ".__LINE__);
				//debug_var($get_account_all);
				//debug_var($acloop);
				//debug_var($order_total_ea."/".$buyconfirm_ea." , ".$order_total_ea_ok."/".$buyconfirm_ea_ok);
				//debug_var($ship_goods_orderdata[$order_seq]);
				//exit;

				if( $ac_target && $acloop ) {//전체 미정산 매출테이블
					// 정산 마감일이 각각 다른 문제로 추가 지난달 데이터만 :: 2018-07-09 lkh
					if( ($deposit_date_ck == date('Ym',strtotime("-1 month"))) && ($accountConfirmDate > date('d')) ){
						$tb_act_ym	=	$deposit_date_ck;
					}
					if(!$tb_act_ym) $tb_act_ym	=	date('Ym');
					$calculatetableck = $this->get_table_ym_ck('calculate',$tb_act_ym);
					//debug_var("insert_calculate_sales_check tableck->".$calculatetableck);//return;//exit;
					if($calculatetableck) {//동일배송그룹내 적립금지급수량과 전체구매수량이 동일하면 정산처리
						//debug_var("accountallmodel -> insert_calculate_sales_buyconfirm () ".__LINE__);
						//debug_var($get_account_all);
						//debug_var($acloop);
						foreach($acloop as $accountdata) {
							if( $accountdata['account_target'] != 'calculate' ) continue;
							if(!$accountdata['refund_code']) $accountdata['refund_code'] = "";
							if(!$accountdata['return_code']) $accountdata['return_code'] = "";
							if(!$accountdata['refund_type']) $accountdata['refund_type'] = "";
							unset($wherequery,$bind);
							foreach($this->acc_requireds as $val){//if($val == 'deposit_date') continue;
								$acrealdata = ($accountdata[$val]) ? $accountdata[$val]:'';
								$wherequery[]	= $val."=?";
								$bind[]			= $acrealdata;
							}
							$query = "select seq,status,account_target from {$calculatetableck} where ".implode(" AND ",$wherequery)." limit 1";
							$query = $this->db->query($query,$bind);//debug_var($this->db->last_query()); //status ='overdraw' and 
							if($query) $requireddata = $query->row_array();
							// 정산 마감일이 각각 다른 문제로 추가 지난달 데이터만 :: 2018-07-09 lkh
							if( ($deposit_date_ck  == date('Ym',strtotime("-1 month"))) && ($accountConfirmDate > date('d')) ){
								$status = "complete";
							}else{	
								$status = ($deposit_date_ck==date("Ym"))?"complete":"carryover";//확정-당월/확정-전월
							}
							//통합정산데이타 미정산-당월(overdraw)에서 확정-당월(complete) 또는 확정-전월(carryover) 확정으로 처리
							
							if( $accountdata['order_goods_kind'] == 'shipping' && $buyconfirm_ea != $buyconfirm_ea_ok) continue;

							if($requireddata['seq']) {//미정산-당월데이타 검증
								if( $requireddata['account_target'] == 'calculate' && $requireddata['status'] =='overdraw' ) {//미정산-당월 업데이트
									$this->update_calculate_sales_buyconfirm($calculatetableck, $status, $confirm_date, $accountdata);
								}
							}else{//미정산데이타 검증
								//미정산-전월 데이타 정산-전월로 확정처리
								$acresult = $this->create_calculate_sales_account($calculatetableck, $this->tb_act_cal_sal, $order_seq, $status, $accountdata);
							}
							if(!$this->account_fee_ar['pg']){//결제수수료방식에서는 제외
								//$this->del_calculate_sal_tmp($order_seq);		//임시매출 데이타 삭제
								if( $accountdata['order_goods_kind'] == 'shipping' && $buyconfirm_ea == $buyconfirm_ea_ok ) {
									$order_params['order_type']		= $accountdata['order_type'];
									$order_params['order_form_seq']	= $accountdata['order_form_seq'];
								}else{
									$order_params['order_type']		= $accountdata['order_type'];
									$order_params['order_form_seq']	= $accountdata['order_form_seq'];
								}
								$this->del_calculate_sal_finish($order_seq,'order', $order_params);	//미정산매출 데이타 삭제
							}
						}//endforeach
					}
				}//endif
			}else { // 정산해당사항 아닌경우 그냥 구매확정일만 업데이트
				// 정산 마감일이 각각 다른 문제로 추가 지난달 데이터만 :: 2018-07-09 lkh
				if( ($deposit_date_ck == date('Ym',strtotime("-1 month"))) && ($accountConfirmDate > date('d')) ){
					$status = "complete";
					$tb_act_ym	=	$deposit_date_ck;
				}else{
					$status = ($deposit_date_ck==date("Ym"))?"complete":"carryover";//확정-당월/확정-전월
				}

				$calculatetableck = $this->get_table_ym_ck('calculate',$tb_act_ym);

				$sql = "update {$calculatetableck} set status='{$status}', confirm_date='{$confirm_date}' where order_seq='{$order_seq}' and status='overdraw' ";
				$this->db->query($sql);
			}//endif
		}//foreach
	}

	/**
	* 당월 구매확정시 통합매출데이타의 상태도 미정산-당월데이타 업데이트
	 * @param status		정산상태
	 * @param accountdata		주문정보
	*@
	**/
	public function update_calculate_sales_buyconfirm($calculatetableck,  $status, $confirm_date, $accountdata){
		//if($accountdata['target_table_seq']) $target_table_where .= " and seq='{$accountdata[target_table_seq]}' ";
		
		if($accountdata['account_type'])			$target_table_where	.= " and account_type = '{$accountdata['account_type']}' ";
		if($accountdata['order_type'])				$target_table_where	.= " and order_type = '{$accountdata['order_type']}' ";
		if($accountdata['item_seq'])				$target_table_where .= " and item_seq='{$accountdata[item_seq]}' ";
		if($accountdata['order_goods_seq'])			$target_table_where .= " and order_goods_seq='{$accountdata[order_goods_seq]}' ";
		if($accountdata['order_form_seq'])			$target_table_where .= " and order_form_seq='{$accountdata[order_form_seq]}' ";
		//if($accountdata['shipping_provider_seq'])	$target_table_where .= " and shipping_provider_seq='{$accountdata[shipping_provider_seq]}' ";
		//if($accountdata['shipping_group_seq'])		$target_table_where .= " and shipping_group_seq='{$accountdata[shipping_group_seq]}' ";
		
		if($accountdata['ac_ea']>=0)			$target_table_up .= " , ac_ea='{$accountdata[ac_ea]}' ";
		if($accountdata['exp_ea'])				$target_table_up .= " , exp_ea='{$accountdata[exp_ea]}' ";
		if($accountdata['up_date'])				$target_table_up .= " , up_date='{$accountdata[up_date]}' ";

		$sql = "update {$calculatetableck} set status='{$status}', confirm_date='{$confirm_date}' {$target_table_up} where order_seq='{$accountdata[order_seq]}' and status='overdraw' and account_target = 'calculate'  and refund_type = ''  {$target_table_where}";
		$this->db->query($sql);
	}

	/**
	* 환불시 남은 건에 대해서 구매확정이 이미 된경우 구매확정처리 업데이트
	 * @param status		정산상태
	 * @param accountdata		주문정보
	*@
	**/
	public function update_calculate_refund_sales_buyconfirm($order_seq, $refund_code, $data_order){
		$deposit_date_ck 	= $tb_act_ym	= str_replace("-","",substr($data_order['deposit_date'],0,7));
		$calculatetableck	= $this->get_table_ym_ck('calculate', $tb_act_ym);
		$data_tmp_order		= $this->get_act_sales_cal_total($calculatetableck, $order_seq);
		if($data_tmp_order<=0) return;

		// 정산 마감일 가져오기 :: 2018-07-09 lkh
		$settingArr['year'] = date("Y");
		$settingArr['month'] = date("m");
		$accountallConfirmSettingTmp = $this->accountallmodel->get_account_setting("month",$settingArr);
		$accountConfirmDate = $accountallConfirmSettingTmp['accountall_confirm'];

		$data_refund		= $this->refundmodel->get_refund($refund_code);
		$data_refund_item 	= $this->refundmodel->get_refund_item($refund_code);
		$confirm_date		= $data_refund['refund_date'];
		foreach($data_refund_item as $k => $item)
		{
			unset($order_params);
			$refundDeliveryPrice = ($item['refund_delivery_price'] + $item['refund_delivery_emoney'] + $item['refund_delivery_cash']);
			$order_params['goods_seq']			= $item['goods_seq'];
			$order_params['item_seq']			= $item['item_seq'];
			$order_params['shipping_group_seq']	= $item['shipping_seq'];
			$order_params['account_target']		= 'calculate';//정산대상만
			//$order_params['option_seq']			= $item['option_seq'];
			
			$get_account_all	= $this->get_account_calculate_sales($this->tb_act_cal_sal, $order_seq,$order_params,'order');//미정산데이타의 동일배송그룹 주문데이타
			if($get_account_all) {
				$ac_target = false;
				foreach($get_account_all as $k => $orderdata) {
					
					if( !$refundDeliveryPrice && $orderdata['order_type'] == 'shipping' ) {
						$orderdata['target_table_seq']	= $orderdata['seq'];//복사할테이블(미정산 매출테이블)의 고유번호
						$orderdata['acc_date']			= date('Y-m-d');
						$orderdata['regist_date']		= date('Y-m-d H:i:s');
						$orderdata['up_date']			= date('Y-m-d H:i:s');
						if($confirm_date) $orderdata['confirm_date']		= $confirm_date;
						$ship_goods_orderdata[$order_seq] = $orderdata;
						continue;
					}elseif($refundDeliveryPrice){ // 배송비 환불시 정산 예외 처리 :: 2018-07-17 lkh
						$addShippingWhere	= " account_type = 'order' and order_form_seq = '{$item['shipping_seq']}' ";
						$addShippingWhere	.= " and item_seq = '{$item['item_seq']}' ";
						$addShippingWhere	.= " and shipping_group_seq = '{$item['shipping_seq']}' ";
						$tb_act_cal_sal_shipping_sql = "update {$this->tb_act_cal_sal} set exp_ea=0, ac_ea=0 where {$addShippingWhere}";
						$this->db->query($tb_act_cal_sal_shipping_sql);
						$tb_act_cal_shipping_sql = "update {$calculatetableck} set exp_ea=0, ac_ea=0 where {$addShippingWhere}";
						$this->db->query($tb_act_cal_shipping_sql);
					}

					$order_total_ea +=$orderdata['ea'];
					$buyconfirm_ea	+=$orderdata['exp_ea'];
					
					if( $orderdata['ac_ea']==0 && $orderdata['exp_ea'] > 0 ) {
						$order_total_ea_ok	+=$orderdata['ea'];
						$buyconfirm_ea_ok	+=$orderdata['exp_ea'];
					}

					if( ($orderdata['order_form_seq'] == $item['option_seq']  && $orderdata['ac_ea']==0 && $orderdata['exp_ea'] > 0 ) && ($orderdata['order_type'] == 'option' || $orderdata['order_type'] == 'suboption')) {
						$ac_target = true;
						$orderdata['target_table_seq']	= $orderdata['seq'];//복사할테이블(미정산 매출테이블)의 고유번호
						$orderdata['acc_date']			= date('Y-m-d');
						$orderdata['regist_date']		= date('Y-m-d H:i:s');
						$orderdata['up_date']			= date('Y-m-d H:i:s');
						if($confirm_date) $orderdata['confirm_date']		= $confirm_date;
						if($orderdata) $acloop[] = $orderdata;
					}else{
						continue;
					}
				}
				
				if($buyconfirm_ea == $buyconfirm_ea_ok) {//전체배송그룹 정산대상시 배송시 후정산
					if($ship_goods_orderdata && !$ac_target){
						$ac_target = true;
					}
					$acloop[] = $ship_goods_orderdata[$order_seq];
				}

				if( $ac_target && $acloop ) {//전체 미정산 매출테이블
					// 정산 마감일이 각각 다른 문제로 추가 지난달 데이터만 :: 2018-07-09 lkh
					if( ($deposit_date_ck == date('Ym',strtotime("-1 month"))) && ($accountConfirmDate > date('d')) ){
						$tb_act_ym	= $deposit_date_ck;
					}else{
						$tb_act_ym	= date('Ym');
					}
					$calculatetableck = $this->get_table_ym_ck('calculate',$tb_act_ym);
					//debug_var("insert_calculate_sales_check tableck->".$calculatetableck);//return;//exit;
					if($calculatetableck) {//동일배송그룹내 적립금지급수량과 전체구매수량이 동일하면 정산처리
						//debug_var("accountallmodel -> insert_calculate_sales_buyconfirm () ".__LINE__);
						//debug_var($get_account_all);
						//debug_var($acloop);
						foreach($acloop as $accountdata) {
							if( $accountdata['account_target'] != 'calculate' ) continue;
							if(!$accountdata['refund_code']) $accountdata['refund_code'] = "";
							if(!$accountdata['return_code']) $accountdata['return_code'] = "";
							if(!$accountdata['refund_type']) $accountdata['refund_type'] = "";
							unset($wherequery,$bind);
							foreach($this->acc_requireds as $val){//if($val == 'deposit_date') continue;
								$acrealdata = ($accountdata[$val]) ? $accountdata[$val]:'';
								$wherequery[]	= $val."=?";
								$bind[]			= $acrealdata;
							}
							$query = "select seq,status,account_target from {$calculatetableck} where ".implode(" AND ",$wherequery)." limit 1";
							$query = $this->db->query($query,$bind);//debug_var($this->db->last_query()); //status ='overdraw' and 
							if($query) $requireddata = $query->row_array();
							// 정산 마감일이 각각 다른 문제로 추가 지난달 데이터만 :: 2018-07-09 lkh
							if( ($deposit_date_ck  == date('Ym',strtotime("-1 month"))) && ($accountConfirmDate > date('d')) ){
								$status = "complete";
							}else{	
								$status = ($deposit_date_ck==date("Ym"))?"complete":"carryover";//확정-당월/확정-전월
							}
							//통합정산데이타 미정산-당월(overdraw)에서 확정-당월(complete) 또는 확정-전월(carryover) 확정으로 처리
							
							if( $accountdata['order_goods_kind'] == 'shipping' && $buyconfirm_ea != $buyconfirm_ea_ok) continue;

							if($requireddata['seq']) {//미정산-당월데이타 검증
								if( $requireddata['account_target'] == 'calculate' && $requireddata['status'] =='overdraw' ) {//미정산-당월 업데이트
									$this->update_calculate_sales_buyconfirm($calculatetableck, $status, $confirm_date, $accountdata);
								}
							}else{//미정산데이타 검증
								//미정산-전월 데이타 정산-전월로 확정처리
								$acresult = $this->create_calculate_sales_account($calculatetableck, $this->tb_act_cal_sal, $order_seq, $status, $accountdata);
							}
						}//endforeach
					}
				}
			}
		}
	}


	/**
	* 되돌리기시 미정산-당월 매출데이타의 상태도 업데이트
	*@
	**/
	public function update_sales_status_rollback($tableck, $accountdata){
		if($accountdata['target_table_seq']) $target_table_where .= " and  seq='{$accountdata[target_table_seq]}' ";
		
		if($accountdata['account_type'])			$target_table_where	.= " and account_type = '{$account_type}' ";
		if($accountdata['order_type'])				$target_table_where	.= " and order_type = '{$order_type}' ";
		if($accountdata['item_seq'])				$target_table_where .= " and item_seq='{$accountdata[item_seq]}' ";
		if($accountdata['order_form_seq'])			$target_table_where .= " and order_form_seq='{$accountdata[order_form_seq]}' ";
		if($accountdata['shipping_provider_seq'])	$target_table_where .= " and shipping_provider_seq='{$accountdata[shipping_provider_seq]}' ";
		if($accountdata['shipping_group_seq'])		$target_table_where .= " and shipping_group_seq='{$accountdata[shipping_group_seq]}' ";

		$sql = "update {$tableck} set refund_type='{$accountdata[refund_type]}',refund_code='{$accountdata[refund_code]}' where order_seq='{$accountdata[order_seq]}' and status='overdraw' {$target_table_where}";
		$this->db->query($sql);
		//debug_var($this->db->last_query());
	}


	/**
	* 2-1 주문접수 -> 입금확인시 처리
	* PG 결제정보/상태 갱신 후 미정산매출/통합정산 데이타생성
	*@
	**/
	public function insert_calculate_sales_order_deposit($order_seq) {
		$data_tmp_order			= $this->get_act_tmp_total($order_seq);
		if($data_tmp_order<=0) return;

		$data_order				= $this->get_accountall_order($order_seq);

		//임시매출 결제시 관련 정보 업데이트
		$arr_set_query[]	= "step=?";
		$arr_set_query[]	= "deposit_date=?";
		$arr_set_query[]	= "pg=?";
		$arr_set_query[]	= "payment=?";
		$arr_set_query[]	= "pg_ordernum=?";
		$arr_set_query[]	= "pg_ordernum_approval=?";
		$arr_set_query[]	= "order_referer=?";
		$bind[]				= $data_order['step'];
		$bind[]				= $data_order['deposit_date'];//date('Y-m-d H:i:s');
		$bind[]				= ($data_order['pg'])?$data_order['pg']:'';
		$bind[]				= ($data_order['payment'])?$data_order['payment']:'';
		$bind[]				= ($data_order['pg_transaction_number'])?$data_order['pg_transaction_number']:'';
		$bind[]				= ($data_order['pg_approval_number'])?$data_order['pg_approval_number']:'';
		$bind[]				= account_order_referer($data_order['pg'], $data_order);
	
		$bind[]    = $data_order['order_seq'];
		$updateCol = implode(',',$arr_set_query);
		$query = "update {$this->tb_act_tmp} set {$updateCol} where order_seq=?";
		$result = $this->db->query($query,$bind);

		if( $result ) {
			if($data_order['linkage_mall_code'] && $data_order['linkage_mall_order_id']){
				$deposit_date	= str_replace("-","",substr($data_order['deposit_date'],0,7));
				$tb_act_ym		= $deposit_date;
			}
			if(!$tb_act_ym) $tb_act_ym	=	date('Ym');
			$caltableck = $this->get_table_ym_ck('calculate', $tb_act_ym);
			//debug_var("copy_update_calculate_sales_order_check_step2 tableck->".$salestableck);//return;exit;

			if($caltableck) {
				$query = "select seq from {$caltableck}  where order_seq=? and refund_type  = '' limit 1";
				//echo $query;exit;
				$query = $this->db->query($query,array($order_seq));//debug_var($this->db->last_query());
				$requireddata = $query->row_array();
				
				//debug_var($requireddata);//return;//exit;
				if(!$requireddata['seq']) {
					//통합정산데이타
					$status = "overdraw";//미정산-당월
					$this->insert_tmp_calculate_sales_order_copy($caltableck, $this->tb_act_tmp, $order_seq, $status);
				}
				
				$query = "select seq from {$this->tb_act_cal_sal}  where order_seq=? limit 1";
				$query = $this->db->query($query,array($order_seq));//debug_var($this->db->last_query());
				$requireddata = $query->row_array();//debug_var($requireddata);//return;//exit;
				if(!$requireddata['seq']) {
					//미정산매출데이터 생성
					$status = "carryover";
					$whereis = " and account_target ='calculate' ";//해당주문의 정산대상만 미정상데이타 생성
					$this->insert_tmp_calculate_sales_order_copy($this->tb_act_cal_sal, $this->tb_act_tmp, $order_seq, $status, $whereis);
				}
			}
		}
	}

	/*
	* 종합 미정산(전월/보류) 매출테이블 저장
	* 상태 : 입금확인시 처리
	* $copy_table 복사테이블
	* $target_table 원본테이블
	* @ 
	*/
	public function insert_tmp_calculate_sales_order_copy($copy_table, $target_table, $order_seq, $status, $whereis=null) {
		$not_filds = array("seq","sale_ratio");//예외필드(임시매출에만 존재

		$copy_fields = $this->db->list_fields($copy_table);
		$target_fields = $this->db->list_fields($target_table);
		
		unset($target_record,$copy_record);
		foreach($copy_fields as $k=>$copy_field) {
			if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
			foreach($target_fields as $target_field) {
			if( in_array($target_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if ($target_field == $copy_field ) {
					$copy_record[$k]		= $copy_field;
					$target_record[$k]	= $copy_field;
				}else{
					if( $copy_field == "regist_date" || $copy_field == "up_date" ) {
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= date('Y-m-d H:i:s');
					}elseif($copy_field == "status"){
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= $status;
					}
				}
			}
		}

		if( count($copy_record) == count($target_record) ) {
			$sql = "INSERT INTO `{$copy_table}` ";//INSERT  REPLACE
			$copy_bind_sql = implode(", ",$copy_record);
			$sql .= " ({$copy_bind_sql}) ";
			$sql .= " select ";
			foreach($copy_record as $k=>$copy_field) {
				if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if( $copy_field == "regist_date" || $copy_field == "up_date"  || $copy_field == "status" ) {
					$target_bind_sql .= ($target_bind_sql)?", '".$target_record[$k]."'":" '".$target_record[$k]."'";
				}else{
					$target_bind_sql .= ($target_bind_sql)?", ".$target_record[$k]:$target_record[$k];
				}
			}
			$sql .= " {$target_bind_sql} ";
			$sql .= " from {$target_table} where order_seq='{$order_seq}' {$whereis} order by seq asc";
			$this->db->query($sql);
		}
	}


	/**
	* 2-2 결제확인 후 되돌리기
    * 정산개선 - 통합정산데이타 마이너스매출 생성
	* 결제취소와 동일한 효과(월단위 달라지는 경우로 인하여)
	* @ 
	**/
	public function insert_calculate_sales_order_rollback($order_seq, $data_order_old) {
		$data_tmp_order			= $this->get_act_tmp_total($order_seq);
		if($data_tmp_order<=0) return;

		//결제확인 초기화
		$arr_set_query[]	= "step=?";
		$arr_set_query[]	= "deposit_date=?";
		$bind[]				= '15';
		$bind[]				= '';
		$bind[]				= $order_seq;
		$updateCol = implode(',',$arr_set_query);
		$query = "update {$this->tb_act_tmp} set {$updateCol} where order_seq=?";
		$result = $this->db->query($query,$bind);

		if( $result ) {
			if(!$tb_act_ym) $tb_act_ym	=	date('Ym');			
			$caltableck = $this->get_table_ym_ck('calculate', $tb_act_ym);

			if($caltableck) {
				$status = "overdraw";//롤백은 정산대상아님(매출대상)@2018-03-14
				if($tb_act_ym == date('Ym') ) {//당월에 되돌리기시
					$accountall_seq_query = $this->db->query("select max(seq) as maxseq from {$caltableck} order by seq desc");
					$accountall_seq		= $accountall_seq_query->row_array();
					$accountdata['refund_code'] = 'R'.date('ymdHis'). rand(0,9999).($accountall_seq['maxseq']+1);//임의환불코드 생성
					$accountdata['refund_type']	= 'cancel_payment';//결제취소단계(정산없음)
					$accountdata['order_seq']	= $order_seq;
					$this->update_sales_status_rollback($caltableck, $accountdata);
				}

				$tb_act_ym	= str_replace("-","",substr($data_order_old['deposit_date'],0,7));
				$calculatetableck = $this->get_table_ym_ck('calculate', $deposit_date_ck);
				$this->create_tmp_calculate_sales_order_rollback($caltableck, $calculatetableck, $order_seq, $status, $accountdata, 'rollback');//마이너스 환불
			}
			
			$this->del_calculate_sal_finish($order_seq,'rollback');//미정산매출 데이타 삭제
		}
	}

	/*
	* 종합정산(당월/전월)테이블
	* 상태 : 구매확정/전체환불/정산대상 조건 만족 시 생성
	* $copy_table 복사테이블
	* $target_table 원본테이블
	* @ 
	*/
	public function create_calculate_sales_account($copy_table, $target_table, $order_seq, $status, $accountdata, $account_type=null) {
		$not_filds = array("seq");//예외필드

		$copy_fields = $this->db->list_fields($copy_table);
		$target_fields = $this->db->list_fields($target_table);
		
		unset($target_record,$copy_record);
		foreach($copy_fields as $k=>$copy_field) {
			if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
			foreach($target_fields as $target_field) {
			if( in_array($target_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if ($target_field == $copy_field ) {
					$copy_record[$k]		= $copy_field;
					$target_record[$k]		= $copy_field;
				}else{
					if($accountdata['account_type'] == 'refund') {
						if($copy_field == "account_type"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $accountdata[$copy_field];
						}elseif($copy_field == "refund_code"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= ($accountdata[$copy_field])?$accountdata[$copy_field]:'';
						}elseif($copy_field == "return_code"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= ($accountdata[$copy_field])?$accountdata[$copy_field]:'';
						}elseif($copy_field == "refund_type"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= ($accountdata[$copy_field])?$accountdata[$copy_field]:'';
						}elseif( $copy_field == "regist_date"  || $copy_field == "up_date") {
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= date('Y-m-d H:i:s');
						}elseif($copy_field == "status"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $status;
						}elseif( $accountdata[$copy_field] || $accountdata[$copy_field]>=0 ) {
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $accountdata[$copy_field];
						}
					}elseif($accountdata['account_type'] == 'return') {
						if($copy_field == "refund_type"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $accountdata['refund_type'];
						}elseif($copy_field == "refund_code"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= ($accountdata[$copy_field])?$accountdata[$copy_field]:'';
						}elseif($copy_field == "return_code"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= ($accountdata[$copy_field])?$accountdata[$copy_field]:'';
						}elseif($copy_field == "account_type"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $accountdata[$copy_field];
						}elseif( $copy_field == "regist_date"  || $copy_field == "up_date" || $copy_field == "confirm_date" || $copy_field == "acc_date") {
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= date('Y-m-d H:i:s');
						}elseif($copy_field == "status"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $status;
						}elseif( isset($accountdata[$copy_field]) ) {
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $accountdata[$copy_field];
						}
					}else{
						if( $copy_field == "regist_date"  || $copy_field == "up_date" || $copy_field == "confirm_date" || $copy_field == "acc_date" ) 
						{
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= date('Y-m-d H:i:s');
						}elseif($copy_field == "status"){
							$copy_record[$k]	= $copy_field;
							$target_record[$k]	= $status;
						}
					}
				}
			}
		}

		if( count($copy_record) == count($target_record) ) {
			$sql = "INSERT INTO `{$copy_table}` ";//INSERT  REPLACE
			$copy_bind_sql = implode(", ",$copy_record);
			$sql .= " ({$copy_bind_sql}) ";
			$sql .= " select ";
			foreach($copy_record as $k=>$copy_field) {
				if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if( ($accountdata['account_type'] == 'refund' ) && ( ( $accountdata[$copy_field] || $accountdata[$copy_field]>=0 ) || $copy_field == "account_type" || $copy_field == "refund_code" || $copy_field == "return_code" || $copy_field == "refund_type" || $copy_field == "regist_date" || $copy_field == "up_date" || $copy_field == "confirm_date" || $copy_field == "acc_date"  || $copy_field == "status" ) ) {
					$target_bind_sql .= ($target_bind_sql)?", '".$target_record[$k]."'":" '".$target_record[$k]."'";
				}elseif( $accountdata['account_type'] == 'return' && (isset($accountdata[$copy_field]) || $copy_field == "account_type" || $copy_field == "refund_code" || $copy_field == "return_code" || $copy_field == "refund_type" || $copy_field == "regist_date" || $copy_field == "up_date" || $copy_field == "confirm_date" || $copy_field == "acc_date"  || $copy_field == "status" ) ) {
					$target_bind_sql .= ($target_bind_sql)?", '".$target_record[$k]."' ":"'".$target_record[$k]."'";
				}elseif( $copy_field == "regist_date" || $copy_field == "up_date" || $copy_field == "confirm_date" || $copy_field == "acc_date"  || $copy_field == "status" ) {
					$target_bind_sql .= ($target_bind_sql)?", '".$target_record[$k]."'":" '".$target_record[$k]."'";
				}else{
					$target_bind_sql .= ($target_bind_sql)?", ".$target_record[$k]:$target_record[$k];
				}
			}
			$sql .= " {$target_bind_sql} ";
			if($accountdata['target_table_seq']) $target_table_where .= " and  seq='{$accountdata[target_table_seq]}' ";
			$sql .= " from {$target_table}  where order_seq='{$order_seq}' {$target_table_where} order by seq asc";
			$this->db->query($sql);
		}
	}
	
	/*
	 * 결제취소(환불완료) > 미정산매출테이블/통합정산테이블 처리
	 * @param
	 * @
	*/
	public function insert_calculate_sales_order_refund($order_seq, $refund_code, $cancel_type, $data_order, $data_refund=null, $data_refund_item=null)
	{
		$deposit_date	= str_replace("-","",substr($data_order['deposit_date'],0,7));
		$calculatetableck_origin = $this->get_table_ym_ck('calculate', $deposit_date);//입금일기준
		$status = "overdraw";//결제취소/반품환불 모두 미정산-당월처리@2018-03-14

		$data_sales_cal_order			= $this->get_act_sales_cal_total($calculatetableck_origin, $order_seq);
		if($data_sales_cal_order<=0) return;

		if(!$data_refund) $data_refund	= $this->get_accountall_refund($refund_code);
		
		$data_refund['cancel_type'] = $cancel_type;
		$data_refund['return_code'] = '';
		if( $data_refund['refund_type'] == 'return' ) {
			$query = "select return_code from fm_order_return where refund_code=? limit 1";
			$query = $this->db->query($query,array($refund_code));
			list($result) = $query -> result_array();
			$data_refund['return_code'] = $data_return['return_code'];
		}
		if($data_refund){
			/**
			if($cancel_type == 'full'){//전체 환불시
				$get_account_all	= $this->get_account_calculate_sales($calculatetableck_origin, $order_seq, '', 'order');
				if($get_account_all) {
					foreach($get_account_all as $k => $orderdata) {
						if($orderdata['order_type'] == 'shipping') {
							$get_refund_item_data = $this->get_account_refund_item_data($refund_code,$orderdata['item_seq'],$refunddata['shipping_seq'],'shipping');
							$orderdata['order_form_seq'] = $data_refund['refund_seq'];
						}elseif($orderdata['order_type'] == 'suboption') {
							$get_refund_item_data = $this->get_account_refund_item_data($refund_code,$orderdata['item_seq'], $orderdata['order_form_seq'],'suboption_seq');
							$orderdata['order_form_seq'] = $get_refund_item_data['refund_item_seq'];
						}else{
							$get_refund_item_data = $this->get_account_refund_item_data($refund_code,$orderdata['item_seq'], $orderdata['order_form_seq'],'option_seq');
							$orderdata['order_form_seq'] = $get_refund_item_data['refund_item_seq'];
						}
						$orderdata['target_table_seq']	= $orderdata['seq'];//본래 매출정보가져오기
						$orderdata['account_type']		= "refund";
						if($orderdata) $loop[] = $orderdata;
					}
				}
			}else{
			}
			**/
				if(!$data_refund_item)	$data_refund_item 	= $this->refundmodel->get_refund_item($refund_code);
				//debug_var("accountallmodel -> insert_calculate_sales_order_refund () ".__LINE__);
				//debug_var($data_refund);
				//debug_var($data_refund_item);
				unset($provider_all,$comm_all,$feeprice_all,$refund_ea,$total_settleprice);
				foreach($data_refund_item as $refunddata){
					// 배송비 환불 문제로 별도 처리 :: 2018-08-06 lkh
					//if($refunddata['ea']<=0) continue;//환불수량이 있을때에만 적용

					$refund_params['item_seq']				= $refunddata['item_seq'];
					$refund_params['order_form_seq']		= $refunddata['option_seq'];
					$refund_params['shipping_group_seq']	= $refunddata['shipping_seq'];
					if($refund_params['opt_type'] == 'sub') {
						$get_account_goods				= $this->get_account_calculate_sales($calculatetableck_origin, $order_seq, $refund_params, 'order', 'suboption');
					}else{
						$get_account_goods				= $this->get_account_calculate_sales($calculatetableck_origin, $order_seq, $refund_params, 'order', 'option');
					}
					// 배송비 환불 문제로 별도 처리 :: 2018-08-06 lkh
					if($get_account_goods && $refunddata['ea']>0) foreach($get_account_goods as $optk => $optiondata) {
						$optiondata['ea']		= $refunddata['ea'];
						$optiondata['ac_ea']	= $refunddata['ea'];
						$optiondata['exp_ea']	= $refunddata['ea'];
						$optiondata['target_table_seq']		= $optiondata['seq'];
						$optiondata['refund_goods_price']	= $refunddata['refund_goods_price']+$refunddata['refund_cash_sale_unit'];
						$optiondata['emoney_sale_unit']		= $refunddata['refund_emoney_sale_unit'];
						$optiondata['emoney_sale_rest']		= 0;
						$optiondata['cash_sale_unit']		= $refunddata['refund_cash_sale_unit'];
						$optiondata['cash_sale_rest']		= 0;
						$optiondata['enuri_sale_unit']		= 0;
						$optiondata['enuri_sale_rest']		= 0;
						$refund_ea						+= $optiondata['ea'];
						$optiondata_exp_ea				+= $optiondata['exp_ea'];
						$optiondata_ac_ea				+= $optiondata['ac_ea'];
						$refunddataopt = account_ins_refund_ck($refunddata,$optiondata);
						$refunddataopt['option_seq'] = $refunddata['option_seq'];

						/**
						정산계산식 수동처리
						**/
						$provider_all[]		= $refunddataopt['salescost_provider'];
						$feeprice_all[]		= ($refunddataopt['sales_unit_feeprice']*$refunddataopt['ea'])+$refunddataopt['sales_unit_minfee'];//짜투리용
						$comm_all[]			= $refunddataopt['commission_price']*$refunddataopt['ea'];
						$set_ratio_array[] = array(
							'seq'			=> $refunddataopt['seq'],
							'order_type'	=> $refunddataopt['order_type'],
							'order_seq'		=> $refunddataopt['order_seq'],
							'order_form_seq'=> $refunddataopt['order_form_seq'],
							'sale_ratio'	=> ($refunddataopt['price']*$refunddataopt['ea'])
						);

						$loop[] = $refunddataopt;
					}

					//후정산방식으로 정산가능 대상이거나 모두환불완료 일때 정산처리
					//debug_var("accountallmodel -> insert_calculate_sales_order_refund () ".__LINE__);
					//debug_var($refunddata['refund_delivery_price']);
					$refundDeliveryPrice = ($refunddata['refund_delivery_price'] + $refunddata['refund_delivery_emoney'] + $refunddata['refund_delivery_cash']);
					if($refundDeliveryPrice || $cancel_type == 'full' ) {
						$refund_params['order_form_seq']		= $refunddata['shipping_seq'];
						$get_account_shipping					= $this->get_account_calculate_sales($calculatetableck_origin, $order_seq, $refund_params, 'order', 'shipping');
						if($get_account_shipping && $refundDeliveryPrice > 0) foreach($get_account_shipping as $key=>$shipping){
							$shipping['refund_delivery_price']	= $refundDeliveryPrice;
							$shipping['ea']						= $shipping['ea'];
							$shipping['ac_ea']					= $shipping['ea'];
							$shipping['exp_ea']					= $shipping['ea'];

							// 임시처리 시작
							$shipping['emoney_sale_unit']		= $refunddata['refund_delivery_emoney'];
							$shipping['emoney_sale_rest']		= 0;
							$shipping['cash_sale_unit']			= $refunddata['refund_delivery_cash'];
							$shipping['cash_sale_rest']			= 0;
							$shipping['enuri_sale_unit']		= 0;
							$shipping['enuri_sale_rest']		= 0;

							$refundshipping						= account_ins_refundshipping_ck($data_refund,$shipping);
							$refundshipping['target_table_seq']	= $refundshipping['seq'];
							$refundshipping['shipping_seq']		= $refunddata['shipping_seq'];

							/**
							정산계산식 수동처리
							**/
							$provider_all[]		= $refundshipping['salescost_provider'];
							$feeprice_all[]		= ($refundshipping['sales_unit_feeprice'])+$refundshipping['sales_unit_minfee'];//짜투리용
							$comm_all[]			= $refundshipping['commission_price'];

							$set_ratio_array[] = array(
								'seq'			=> $refundshipping['seq'],
								'order_type'	=> $refundshipping['order_type'],
								'order_seq'		=> $refundshipping['order_seq'],
								'order_form_seq'=> $refundshipping['order_form_seq'],
								'sale_ratio'	=> $refundshipping['price']
							);
							$loop[] = $refundshipping;
						}

						$total_settleprice += $refunddata['refund_delivery_price']+$refunddata['refund_goods_price'];
					}else{
						$total_settleprice += $refunddata['refund_goods_price'];
					}
				}
				
				unset($get_account_opt,$get_account_shipping);
			
			@usort($set_ratio_array, 'account_order_sale_desc');//할인금액내림차순
			unset($commission_price_rest,$sales_feeprice_rest);

			//debug_var("accountallmodel -> insert_calculate_sales_order_refund () ".__LINE__);
			//debug_var($loop);//exit;
			/*
			* 결제수수료 > 정산금액 검증 : 수수료 짜투리 검수
			*/
			if($cancel_type != 'full' && $this->account_fee_ar['pg']) {
				$order_referer		= account_order_referer($data_order['pg'], $data_order);
				$charge	= $this->get_fee_info($order_referer, $data_order);
				$paycharge = $charge['data'];

				$chargeprice			= array_sum($feeprice_all);
				$allchargeprice			= acc_string_floor(($total_settleprice * $paycharge['commission_rate']/100), $data_order['pg']) + $paycharge['min_fee'];
				$total_commission		= ($total_settleprice - $allchargeprice ) ;// - array_sum($provider_all)
				$comm_all_sum			= array_sum($comm_all);
				$sales_feeprice_rest	= acc_string_floor($allchargeprice - $chargeprice,$data_order['pg']);
				$sum_settleprice		= ($comm_all_sum + $chargeprice);
				$commission_price_rest	= acc_string_floor($total_commission-$comm_all_sum,$data_order['pg']);
				/**
				//debug_var($total_settleprice."=".$total_commission."+".$allchargeprice." :: ".$sum_settleprice."=".$comm_all_sum."+".$chargeprice);
				//debug_var($total_commission."=".$total_settleprice."-".$allchargeprice." :: ".$sales_feeprice_rest."=".$allchargeprice."-".$chargeprice." :: ".$commission_price_rest."=".$total_commission."-".$comm_all_sum);
				//debug_var("sales_feeprice_rest:".$sales_feeprice_rest."/commission_price_rest:".$commission_price_rest);
				**/
			}

			if( $deposit_date == date('Ym') ) {
				$calculatetableck = $calculatetableck_origin;
			}else{
				$tb_act_ym	=	date('Ym');
				$calculatetableck = $this->get_table_ym_ck('calculate', $tb_act_ym);
			}

			foreach($loop as $accountdata) {
				if(!$accountdata['refund_code']) $accountdata['refund_code'] = $data_refund['refund_code'];
				if(!$accountdata['return_code']) $accountdata['return_code'] = $data_refund['return_code'];
				if(!$accountdata['refund_type']) $accountdata['refund_type'] = $data_refund['refund_type'];

				//짜투리 주문금액이 가장 큰 상품에 처리
				if($cancel_type != 'full'  && $this->account_fee_ar['pg'] && $set_ratio_array[0]['seq'] == $accountdata['order_form_seq'] && $set_ratio_array[0]['order_type'] == $accountdata['order_type'] && ($commission_price_rest || $sales_feeprice_rest) ) {
					$commission_text = " rest: ".$commission_price_rest." = (".$total_settleprice." - ".$allchargeprice." ) - ".$comm_all_sum." ";
					$accountdata['commission_price_rest']	= $commission_price_rest;
					$accountdata['sales_feeprice_rest']		= $sales_feeprice_rest;
					$accountdata['commission_text']			= $accountdata['commission_text']."||".$commission_text;
				}
				
				unset($wherequery,$bind);
				foreach($this->acc_requireds as $val){
					$wherequery[]	= $val."=?";
					$bind[]			= $accountdata[$val];
				}
				$query = "select seq from {$calculatetableck} where ".implode(" AND ",$wherequery)." limit 1";
				$query = $this->db->query($query,$bind);//debug_var($this->db->last_query());
				if($query) $requireddata = $query->row_array();
				if(!$requireddata['seq']) {
						$this->create_calculate_sales_account($calculatetableck, $calculatetableck_origin, $order_seq, $status, $accountdata);
				}
		
				//전체환불시 정산대상이었다면 미정산매출 제거
				if(!$this->account_fee_ar['pg'] && $cancel_type == 'full' && $accountdata['account_target'] == 'calculate' ) {
					if($accountdata['order_goods_kind'] == 'shipping' && $accountdata['shipping_seq']){
						$accountdata['order_form_seq']	= $accountdata['shipping_seq'];
					}else{
						$accountdata['order_form_seq']	= $accountdata['option_seq'];
					}
					$this->del_calculate_sal_finish($order_seq,'order', $accountdata);
				}else{ // exp_ea 갯수가 없을 경우 삭제되도록 처리 :: 2018-08-01 lkh
					if($accountdata['order_goods_kind'] == 'shipping' && $accountdata['shipping_seq']){
						$accountdata['order_form_seq']	= $accountdata['shipping_seq'];
					}else{
						$accountdata['order_form_seq']	= $accountdata['option_seq'];
					}
					$this->del_calculate_div_sal_finish($order_seq,'order', $accountdata);
				}
			}//endfor

			//부분취소 여러건이 모여 실제 전체 취소일 경우 미정산매출제거추가필요
		}//endif
	}

	/*
	 * 2-2 반품시 입점사에게 반품배송비 설정시 > 매출/정산 처리
	 * @param 반품완료시 매출/정산 확정-당월 처리
	 * @ 
	*/
	public function insert_calculate_sales_order_returnshipping($order_seq, $return_code)
	{
		$data_order = $this->get_accountall_order($order_seq);

		$deposit_date	= str_replace("-","",substr($data_order['deposit_date'],0,7));
		$calculatetableck_origin = $this->get_table_ym_ck('calculate', $deposit_date);
		
		$data_sales_cal_order			= $this->get_act_sales_cal_total($calculatetableck_origin, $order_seq);
		if($data_sales_cal_order<=0) return;
		
		$data_return		= $this->returnmodel->get_return($return_code);
		if( $data_return['return_shipping_gubun'] != 'company' || $data_return['return_shipping_price'] <=0) return;
		$data_return_item 	= $this->returnmodel->check_return_item($return_code);
		$params['item_seq'] = $data_return_item[0]['item_seq'];
		$get_account_opt	= $this->get_account_calculate_sales($calculatetableck_origin, $order_seq, $params, 'order','option'); 
		if(!$get_account_opt){
			$get_account_opt	= $this->get_account_calculate_sales($calculatetableck_origin, $order_seq, $params, 'order','suboption');
		}
		if(!$get_account_opt) return;//매출데이타가 없으면 제외
		
		// 입점사 배송그룹일 경우 배송비 수수료, 반품배송비 수수료 추출
		if	($get_account_opt[0]['provider_seq'] > 1){
			$provider	= $this->providermodel->get_provider_one($get_account_opt[0]['provider_seq']);
			$return_shipping_charge	= $provider['return_shipping_charge'];
		}

		//입점사 반품배송비처리
		$data_return['target_table_seq']		= $get_account_opt[0]['seq'];
		$data_return['item_seq']				= $get_account_opt[0]['item_seq'];
		$data_return['shipping_group_seq']		= $get_account_opt[0]['shipping_group_seq'];
		$data_return['order_goods_seq']			= $get_account_opt[0]['order_goods_seq'];
		$data_return['order_member_seq']		= $get_account_opt[0]['order_member_seq'];
		$data_return['order_user_name']			= $get_account_opt[0]['order_user_name'];
		$data_return['order_regist_date']		= $get_account_opt[0]['order_regist_date'];
		$data_return['deposit_date']			= $get_account_opt[0]['deposit_date'];
		$data_return['provider_seq']			= $get_account_opt[0]['provider_seq'];
		$data_return['return_shipping_charge']	= $return_shipping_charge; // 반품배송비 수수료
		$accountdata = account_ins_returnshipping_ck($data_return);
		//$accountdata = ins_calculate_ck($accountdata);

		$accountdata['status']					= 'overdraw';//확정-당월
		$accountdata['account_target']			= 'calculate';//정산대상
		
		if( $deposit_date == date('Ym') ) {
			$calculatetableck = $calculatetableck_origin;
		}else{
			$tb_act_ym	=	date('Ym');
			$calculatetableck = $this->get_table_ym_ck('calculate', $tb_act_ym);
		}
		unset($wherequery,$bind);
		foreach($this->acc_requireds as $val){
			if($val == 'deposit_date') continue;
			$wherequery[] = $val."=?";
			$bind[] = $accountdata[$val];
		}
		$query = "select seq from {$calculatetableck} where ".implode(" AND ",$wherequery)." limit 1";
		$query = $this->db->query($query,$bind);//debug_var($this->db->last_query());
		if($query) $requireddata = $query->row_array();
		if(!$requireddata['seq']) { 
			if(!$accountdata['refund_code']) $accountdata['refund_code'] = "";
			if(!$accountdata['return_code']) $accountdata['return_code'] = "";
			if(!$accountdata['refund_type']) $accountdata['refund_type'] = "";

			$status = "overdraw";//반품배송비는 확정-당월 처리
			$result = $this->create_calculate_sales_account($calculatetableck, $calculatetableck_origin, $order_seq, $status, $accountdata, 'return');//통합정산데이타 생성(당월마이너스)
		}
		return $result;
	}

	/*
	 * 2-2 반품시 입점사에게 반품배송비 설정시 > 매출/정산 처리
	 * @param 반품완료시 매출/정산 확정-당월 처리
	 * @ 
	*/
	public function update_calculate_sales_order_returnshipping($order_seq, $return_code, $complete_date)
	{
		$data_order = $this->get_accountall_order($order_seq);

		$deposit_date	= str_replace("-","",substr($data_order['deposit_date'],0,7));
		$calculatetableck_origin = $this->get_table_ym_ck('calculate', $deposit_date);
		
		$data_sales_cal_order			= $this->get_act_sales_cal_total($calculatetableck_origin, $order_seq);
		if($data_sales_cal_order<=0) return;
		
		$data_return		= $this->returnmodel->get_return($return_code);
		if( $data_return['return_shipping_gubun'] != 'company' || $data_return['return_shipping_price'] <=0) return;
		$data_return_item 	= $this->returnmodel->check_return_item($return_code);

		if( $deposit_date == date('Ym') ) {
			$calculatetableck = $calculatetableck_origin;
		}else{
			$tb_act_ym	=	date('Ym');
			$calculatetableck = $this->get_table_ym_ck('calculate', $tb_act_ym);
		}

		$bind = array($order_seq,$return_code);
		$query = "select seq from {$calculatetableck} where order_seq = ? and return_code = ? limit 1";
		$query = $this->db->query($query,$bind);//debug_var($this->db->last_query());
		if($query) $requireddata = $query->row_array();
		if($requireddata['seq']) { 
			if(!$accountdata['refund_code']) $accountdata['refund_code'] = "";
			if(!$accountdata['return_code']) $accountdata['return_code'] = "";
			if(!$accountdata['refund_type']) $accountdata['refund_type'] = "";

			$status = 'complete';//당월
			$up_bind = array($status, $complete_date, $order_seq, $return_code);
			$up_query = "update	{$calculatetableck} set status = ?, confirm_date = ? where order_seq = ? and return_code = ?";
			$this->db->query($up_query, $up_bind);
		}
	}

	/*
	* 종합 미정산(전월/보류) 매출테이블, 매출테이블 저장
	* $copy_table 복사테이블
	* $target_table 원본테이블
	* 상품고유번호
	* 상품고유번호 필드명 //'option_seq'suboption_seq
	*/
	public function create_tmp_calculate_sales_order_rollback($copy_table, $target_table, $order_seq, $status='complete', $accountdata, $account_type=null) 
	{
		$not_filds = array("seq");//예외필드

		$copy_fields = $this->db->list_fields($copy_table);
		$target_fields = $this->db->list_fields($target_table);

		unset($target_record,$copy_record);
		foreach($copy_fields as $k=>$copy_field) {
			if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크

			foreach($target_fields as $target_field) {
			if( in_array($target_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if ($target_field == $copy_field ) {
					$copy_record[$k]	= $copy_field;
					$target_record[$k]	= $copy_field;
				}else{
					if( $copy_field == "regist_date"  || $copy_field == "up_date" || $copy_field == "confirm_date" || $copy_field == "acc_date" ) 
					{
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= date('Y-m-d H:i:s');
					}elseif($copy_field == "status"){
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= $status;
					}elseif($copy_field == "refund_code"){
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= $accountdata['refund_code'];
					}elseif($copy_field == "refund_type"){
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= $accountdata['refund_type'];
					}elseif($copy_field == "account_type" && $account_type == "rollback" ){
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= "rollback";
					}
				}
			}
		}

		if( count($copy_record) == count($target_record) ) {
			$sql = "INSERT INTO `{$copy_table}` ";//INSERT  REPLACE
			$copy_bind_sql = implode(", ",$copy_record);
			$sql .= " ({$copy_bind_sql}) ";
			$sql .= " select ";
			foreach($copy_record as $k=>$copy_field) {
				if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if( $copy_field == "regist_date" || $copy_field == "up_date"  || $copy_field == "confirm_date" || $copy_field == "acc_date" || $copy_field == "status" || $copy_field == "account_type"   || $copy_field == "refund_code"  || $copy_field == "refund_type" ) {
					$target_bind_sql .= ($target_bind_sql)?", '".$target_record[$k]."'":" '".$target_record[$k]."'";
				}else{
					$target_bind_sql .= ($target_bind_sql)?", ".$target_record[$k]:$target_record[$k];
				}
			}
			$sql .= " {$target_bind_sql} ";
			$sql .= " from {$target_table}  where order_seq='{$order_seq}' {$target_table_where} order by seq asc";
			$this->db->query($sql);
		}
	}

	/*
	 * 최초 주문접수시 > 임시매출 생성
	 * 금액/정산정보 처리
	 * @param $account_ins_opt_tmp/$account_ins_subopt_tmp/$account_ins_shipping_tmp 사용자단의 실주문시에 적용(할인분담금)
	 * @네이버페이/오픈마켓 등에서는 할인항목 처리불가
	 * @
	*/
	public function insert_calculate_sales_order_tmp($order_seq, $set_order_price_ratio, $account_ins_opt_tmp=null, $account_ins_subopt_tmp=null, $account_ins_shipping_tmp=null)
	{
		$data_tmp_order			= $this->get_act_tmp_total($order_seq);
		if($data_tmp_order>0) return;

		$total					= $set_order_price_ratio['total'];
		$set_ratio_array		= $set_order_price_ratio['set_ratio_array'];
		$data_order				= $this->get_accountall_order($order_seq);
		
		$account_ins_opt		= $this->ordermodel->get_item_option($order_seq);
		$account_ins_subopt		= $this->ordermodel->get_item_suboption($order_seq);
		$account_ins_shipping	= $this->ordermodel->get_order_shipping($order_seq);

		//주문 공통정보 정의
		$data_order['order_regist_date']	= $data_order['regist_date'];
		$data_order['order_member_seq']		= $data_order['member_seq'];
		$data_order['order_step']			= $data_order['step'];		
		$data_order['pg']					= (!$data_order['pg'] || $data_order['payment']== 'bank')?'bank':$data_order['pg'];
		if($data_order['npay_order_id'])	{
			$data_order['order_referer_npay'] = acc_npay_referer($data_order);
			$data_order['pg'] = $data_order['order_referer_npay'];
		}
		$data_order['order_referer']		= account_order_referer($data_order['pg'], $data_order);
		$data_order['pg_ordernum']			= $data_order['pg_transaction_number'];//PG고유번호
		$data_order['pg_ordernum_approval']	= $data_order['pg_approval_number'];//PG승인번호
		if($this->account_fee_ar['pg']){//강원마트전용 결제수수료
			$charge	= $this->get_fee_info($data_order['order_referer'], $data_order);
			$paycharge = $charge['data'];
			if( $data_order['npay_point']>0) {
				$npay_point_charge	= $this->get_fee_info('npay', array("payment"=>"point"));
				$this->npay_point_paycharge = $npay_point_charge['data'];
			}
		}

		unset($provider_all,$comm_all,$feeprice_all);
		if($account_ins_opt) foreach($account_ins_opt as $optk => $optdata){
			$optdata			= @array_merge($data_order,$optdata);
			if( $account_ins_opt_tmp && $account_ins_opt_tmp[$optdata['item_option_seq']] ) {
				$optdata			= @array_merge($account_ins_opt_tmp[$optdata['item_option_seq']],$optdata);
			}
			
			if($this->accountallmodel->order_referer_om_ar[$data_order['linkage_mall_code']]){//오픈마켓인 경우
				//판매마켓 주문상품번호 정보 가져오기
				$orderRow['fm_order_seq']			= $order_seq;
				$orderRow['fm_item_seq']			= $optdata['item_seq'];
				$orderRow['fm_item_option_seq']		= $optdata['item_option_seq'];
				$marekt_order_info = $this->get_marekt_order_info($data_order['linkage_mall_code'], $orderRow);
				if($marekt_order_info){
					$optdata['market_order_seq']	= $marekt_order_info['market_order_seq'];
					$optdata['market_option_code']	= $marekt_order_info['market_option_code'];
					
					//"판매자추가할인"			=>"api_pg_support_price",
					//"11번가할인"				=>"api_pg_sale_price"
					if( $marekt_order_info['market_discount_amount'] ){//11번가 제휴사할인
						$optdata['api_pg_sale_price']	= $marekt_order_info['market_discount_amount'];
					}
					if( $marekt_order_info['seller_discount_amount'] ){//마켓할인금액
						$optdata['api_pg_support_price']	= $marekt_order_info['seller_discount_amount'];
					}
				}
			}
			$optdata			= account_ins_option_ck($data_order,$optdata,$paycharge);
			$optdata			= ins_calculate_ck($optdata);//변수 재정의
			$provider_all[]		= $optdata['salescost_provider'];
			$feeprice_all[]		= ($optdata['sales_unit_feeprice']*$optdata['ea'])+$optdata['sales_unit_minfee'];//짜투리용
			$comm_all[]			= $optdata['commission_price']*$optdata['ea'];

			if($account_ins_shipping) foreach($account_ins_shipping as $key=>$shipping){
				if($optdata['shipping_group_seq'] == $shipping['shipping_seq'] || $optdata['shipping_seq'] == $shipping['shipping_seq'] ) {
					$account_ins_shipping[$key]['order_goods_seq']			= $optdata['order_goods_seq'];
					$account_ins_shipping[$key]['goods_code']				= $optdata['goods_code'];
					$account_ins_shipping[$key]['item_seq']					= $optdata['item_seq'];
					$account_ins_shipping[$key]['goods_shipping_cost']		+= $optdata['goods_shipping_cost'];

					$account_ins_shipping[$key]['shipping_provider_seq']	= $shipping['provider_seq'];
					$optdata['shipping_provider_seq']						= $shipping['provider_seq'];
					break;
				}
			}
			$loop[] = $optdata;
		}//end foreach

		if($account_ins_subopt) foreach($account_ins_subopt as $suboptk => $subdata){
			$subdata			= @array_merge($data_order,$subdata);
			if( $account_ins_subopt_tmp && $account_ins_subopt_tmp[$subdata['item_suboption_seq']] ) {
				$subdata			= @array_merge($account_ins_subopt_tmp[$subdata['item_suboption_seq']],$subdata);
			}
			if($this->accountallmodel->order_referer_om_ar[$data_order['linkage_mall_code']]){//오픈마켓인 경우
				//판매마켓 주문상품번호 정보 가져오기
				$orderRow['fm_order_seq']			= $order_seq;
				$orderRow['fm_item_seq']			= $subdata['item_seq'];
				$orderRow['fm_item_option_seq']		= $subdata['item_option_seq'];
				$orderRow['fm_item_suboption_seq']	= $subdata['item_suboption_seq'];
				$marekt_order_info = $this->accountallmodel->get_marekt_order_info($data_order['linkage_mall_code'], $orderRow);
				if($marekt_order_info){
					$subdata['market_order_seq']	= $marekt_order_info['market_order_seq'];
					$subdata['market_option_code']	= $marekt_order_info['market_option_code'];
				}
			}
			$subdata			= account_ins_suboption_ck($data_order,$subdata,$paycharge);
			$subdata			= ins_calculate_ck($subdata);//변수 재정의
			$provider_all[]		= $subdata['salescost_provider'];
			$feeprice_all[]		= ($subdata['sales_unit_feeprice']*$subdata['ea'])+$subdata['sales_unit_minfee'];//짜투리용
			$comm_all[]			= $subdata['commission_price']*$subdata['ea'];
			
			if($account_ins_shipping) foreach($account_ins_shipping as $key=>$shipping){
				if($subdata['shipping_group_seq'] == $shipping['shipping_seq'] || $subdata['shipping_seq'] == $shipping['shipping_seq'] ) {
					$subdata['shipping_provider_seq'] = $shipping['provider_seq'];
					break;
				}
			}
			$loop[] = $subdata;

		}//end foreach

		if($account_ins_shipping) foreach($account_ins_shipping as $key=>$shipping){

			$shipping			= @array_merge($data_order,$shipping);
			if( $account_ins_shipping_tmp && $account_ins_shipping_tmp[$shipping['shipping_seq']] ) {
				$shipping			= @array_merge($account_ins_shipping_tmp[$shipping['shipping_seq']],$shipping);
			}
			$shipping['ea']		= 1;
			$shipping['ac_ea']		= 1;
			$shipping['exp_ea']		= 1;
			$shippingquery		= $this->db->query("select a.*, b.provider_name
											from fm_order_shipping a
											inner join fm_provider b on a.provider_seq = b.provider_seq
											where a.shipping_seq=?",$shipping['shipping_seq']);
			$upshipping		= $shippingquery->row_array();
			$shipping		= @array_merge($shipping,$upshipping);
			$shipping		= account_ins_shipping_ck($data_order,$shipping,$paycharge);
			$shipping		= ins_calculate_ck($shipping);//변수 재정의

			$provider_all[]		= $shipping['salescost_provider'];
			$feeprice_all[]		= ($shipping['sales_unit_feeprice']*$shipping['ea'])+$shipping['sales_unit_minfee'];//짜투리용
			$comm_all[]			= $shipping['commission_price'];
			$shipping['shipping_provider_seq'] = $shipping['provider_seq'];
			if($shipping['sales_price']) $loop[] = $shipping;
		}//end foreach

		unset($account_ins_opt,$account_ins_subopt,$account_ins_shipping);
		
		/*
		* 결제수수료 > 정산금액 검증 : 수수료 짜투리 검수
		* 상품/배송비마다 수수료와 전체 수수료 차액 1~2원차이 발생
		*/
		if($this->account_fee_ar['pg']) {
			//$emoney_cash_npay_total	= $data_order['emoney']+$data_order['cash']+$data_order['enuri']+$data_order['npay_point'];
			$total_settleprice		= $data_order['settleprice']-$data_order['npay_point'];
			$chargeprice			= array_sum($feeprice_all);
			$allchargeprice			= acc_string_floor(($total_settleprice * $paycharge['commission_rate']/100), $data_order['pg']) + $paycharge['min_fee'];
			$total_commission		= ($total_settleprice - $allchargeprice );// - array_sum($provider_all)
			$comm_all_sum			= array_sum($comm_all);
			$sales_feeprice_rest	= acc_string_floor($allchargeprice - $chargeprice,$data_order['pg']);
			$sum_settleprice		= ($comm_all_sum + $chargeprice);
			$commission_price_rest	= acc_string_floor($total_commission-$comm_all_sum,$data_order['pg']);
			
		}
		/**
		//debug_var($total_settleprice."=".$total_commission."+".$allchargeprice." :: ".$sum_settleprice."=".$comm_all_sum."+".$chargeprice);
		//debug_var($total_commission."=".$total_settleprice."-".$allchargeprice." :: ".$sales_feeprice_rest."=".$allchargeprice."-".$chargeprice." :: ".$commission_price_rest."=".$total_commission."-".$comm_all_sum);
		//debug_var("sales_feeprice_rest:".$sales_feeprice_rest."/commission_price_rest:".$commission_price_rest);
		**/

		foreach($loop as $accountdata) {
			if(!$accountdata['refund_code']) $accountdata['refund_code'] = "";
			if(!$accountdata['return_code']) $accountdata['return_code'] = "";
			if(!$accountdata['refund_type']) $accountdata['refund_type'] = "";

			//수수료 짜투리 주문금액이 가장 큰 상품에 처리
			if(($commission_price_rest || $sales_feeprice_rest)  && $set_ratio_array[0]['seq'] == $accountdata['order_form_seq'] && $set_ratio_array[0]['type'] == $accountdata['order_type'] ) {
				$commission_text = " rest: ".$commission_price_rest." = (".($data_order['settleprice'])." - ".$allchargeprice." ) - ".$comm_all_sum." ";//. " -" . array_sum($provider_all)
				$accountdata['commission_price_rest']	= $commission_price_rest;
				$accountdata['sales_feeprice_rest']		= $sales_feeprice_rest;
				$accountdata['commission_text']			= $accountdata['commission_text']."||".$commission_text;
			}
			$this->insert_tmp_check($accountdata);//임시매출 테이블처리
		}
	}

	/*
	 * 임시매출테이블의 정보가져오기
	 * @
	*/
	public function get_account_tmp($order_seq, $params=null, $account_type=null, $order_type=null)
	{
		$addWhere	=" where order_seq = '{$order_seq}' ";
		if	($account_type)						$addWhere	.= " and account_type = '{$account_type}' ";
		if	($order_type)						$addWhere	.= " and order_type = '{$order_type}' ";
		if	($params['goods_seq'])				$addWhere	.= " and order_goods_seq = '{$params['goods_seq']}' ";
		if	($params['item_seq'])				$addWhere	.= " and item_seq = '{$params['item_seq']}' ";
		if	($params['shipping_provider_seq'])	$addWhere	.= " and shipping_provider_seq = '{$params['shipping_provider_seq']}' ";
		if	($params['order_form_seq'])			$addWhere	.= " and order_form_seq = '{$params['order_form_seq']}' ";
		if	($params['shipping_group_seq'])		$addWhere	.= " and shipping_group_seq = '{$params['shipping_group_seq']}' ";
		if	($params['step'])					$addWhere	.= " and step = '{$params['step']}' ";
		$query		= "select * from {$this->tb_act_tmp}". $addWhere. " order by item_seq desc ";
		$query		= $this->db->query($query);
		foreach($query -> result_array() as $data) $result[] = $data;
		return $result;
	}

	/*
	 * 미정산/정산매출테이블의 정보가져오기
	 * @
	*/
	public function get_account_calculate_sales($tableck, $order_seq, $params=null, $account_type=null, $order_type=null)
	{
		$addWhere	=" where order_seq = '{$order_seq}' and refund_type  = ''  ";//환불 또는 되돌리기 건제외
		if	($account_type)						$addWhere	.= " and account_type = '{$account_type}' ";
		if	($order_type)						$addWhere	.= " and order_type = '{$order_type}' ";
		if	($params['account_target'])			$addWhere	.= " and account_target = '{$params['account_target']}' ";
		if	($params['goods_seq'])				$addWhere	.= " and order_goods_seq = '{$params['goods_seq']}' ";
		if	($params['item_seq'])				$addWhere	.= " and item_seq = '{$params['item_seq']}' ";
		if	($params['order_form_seq'])			$addWhere	.= " and order_form_seq = '{$params['order_form_seq']}' ";
		if	($params['shipping_provider_seq'])	$addWhere	.= " and shipping_provider_seq = '{$params['shipping_provider_seq']}' ";
		if	($params['shipping_group_seq'])		$addWhere	.= " and shipping_group_seq = '{$params['shipping_group_seq']}' ";
		if	($params['step'])					$addWhere	.= " and step = '{$params['step']}' ";
		$query		= "select * from {$tableck}". $addWhere;// . "  order by item_seq desc ";{$this->tb_act_cal_sal}
		$query		= $this->db->query($query);
		if($query) foreach($query -> result_array() as $data) $result[] = $data;
		return $result;
	}

	/*
	 * 1-2 에누리 추가로 인한 임시매출데이타 업데이트
	 * @param
	 * @
	*/
	public function enuri_update_calculate_sales_order_tmp($order_seq)
	{
		$data_tmp_order			= $this->get_act_tmp_total($order_seq);
		if($data_tmp_order<=0) return;
		$data_order				= $this->get_accountall_order($order_seq);
		$get_account_opt		= $this->get_account_tmp($order_seq, $params, 'order','option');
		$get_account_subopt		= $this->get_account_tmp($order_seq, $params, 'order','suboption');
		$get_account_shipping	= $this->get_account_tmp($order_seq, $params, 'order','shipping');

		$order_referer		= account_order_referer($data_order['pg'], $data_order);
		if($this->account_fee_ar['pg']){//결제수수료방식에서 수수료율 가져오기
			$charge	= $this->get_fee_info($order_referer, $data_order);
			$paycharge = $charge['data'];
		}
		unset($set_ratio_array, $provider_all, $comm_all,$feeprice_all);
		if($get_account_opt) foreach($get_account_opt as $optk => $optdata) {
			$set_ratio_array[] = array(
				'seq'			=> $optdata['seq'],
				'order_type'	=> $optdata['order_type'],
				'order_seq'		=> $optdata['order_seq'],
				'order_form_seq'=> $optdata['order_form_seq'],
				'sale_ratio'	=> ($optdata['price']*$optdata['ea'])
			);
			if($optdata['multi_sale'] && !$optdata['multi_sale_unit'] )		$optdata['multi_sale_unit']	= $optdata['multi_sale'];
			if($optdata['event_sale'] && !$optdata['event_sale_unit'] )		$optdata['event_sale_unit']	= $optdata['event_sale'];
			if($optdata['member_sale'] && !$optdata['member_sale_unit'] )	$optdata['member_sale_unit']	= $optdata['member_sale'];
/* 이미 계산된 값인데 재계산으로 데이터 누락이 발생하여 삭제 :: 2018-07-13 lkh
			acc_promotion_sales_unit('emoney',	$optdata['emoney_sale_unit'],	$optdata['emoney_sale_provider'],		$optdata);
			acc_promotion_sales_unit('cash',	$optdata['cash_sale_unit'],		$optdata['cash_sale_provider'],			$optdata);
			acc_promotion_sales_unit('enuri',	$optdata['enuri_sale_unit'],	$optdata['enuri_sale_provider'],		$optdata);
			acc_promotion_sales_unit('npay_point',$optdata['npay_point_sale_unit'],$optdata['npay_point_sale_provider'],$optdata);

			acc_promotion_sales_unit('multi',	$optdata['multi_sale_unit'],	$optdata['multi_sale_provider'],	$optdata);
			acc_promotion_sales_unit('event',	$optdata['event_sale_unit'],	$optdata['event_sale_provider'],	$optdata);
			acc_promotion_sales_unit('member',	$optdata['member_sale_unit'],	$optdata['member_sale_provider'],	$optdata);
			acc_promotion_sales_unit('coupon',	$optdata['coupon_sale_unit'],	$optdata['coupon_sale_provider'],	$optdata);
			acc_promotion_sales_unit('fblike',	$optdata['fblike_sale_unit'],	$optdata['fblike_sale_provider'],	$optdata);
			acc_promotion_sales_unit('mobile',	$optdata['mobile_sale_unit'],	$optdata['mobile_sale_provider'],	$optdata);
			acc_promotion_sales_unit('code',	$optdata['code_sale_unit'],		$optdata['code_sale_provider'],		$optdata);
			acc_promotion_sales_unit('referer',	$optdata['referer_sale_unit'],	$optdata['referer_sale_provider'],	$optdata);
*/
			/**
			** 할인부담금 시작
			$optdata['salescost_admin_sales'] = $optdata['salescost_event'] + $optdata['salescost_event_rest']
			   + $optdata['salescost_multi'] + $optdata['salescost_multi_rest']
			   + 
			$optdata['salescost_provider_sales'] =    $optdata['salescost_event_provider'] + $optdata['salescost_event_provider_rest']
			   + $optdata['salescost_multi_provider'] + $optdata['salescost_multi_provider_rest']
			   + 
			$salescost_sales =   $optdata['multi_sale'] + $optdata['multi_sale_rest']
														   + $optdata['event_sale'] + $optdata['event_sale_rest']
														   + 
			**/
			## 본사 부담금
			$optdata['salescost_admin_promotion']	= $optdata['salescost_emoney'] + $optdata['salescost_emoney_rest']
													   + $optdata['salescost_cash'] + $optdata['salescost_cash_rest']
													   + $optdata['salescost_enuri'] + $optdata['salescost_enuri_rest']
													   + $optdata['salescost_npay_point'] + $optdata['salescost_npay_point_rest'];
			$optdata['salescost_admin_sales']		= $optdata['salescost_event'] + $optdata['salescost_event_rest']
													   + $optdata['salescost_multi'] + $optdata['salescost_multi_rest']
													   + $optdata['salescost_member'] + $optdata['salescost_member_rest']
													   + $optdata['salescost_coupon'] + $optdata['salescost_coupon_rest']
													   + $optdata['salescost_fblike'] + $optdata['salescost_fblike_rest']
													   + $optdata['salescost_mobile'] + $optdata['salescost_mobile_rest']
													   + $optdata['salescost_code'] + $optdata['salescost_code_rest']
													   + $optdata['salescost_referer'] + $optdata['salescost_referer_rest'];
			$optdata['salescost_admin']				= $optdata['salescost_admin_promotion'] + $optdata['salescost_admin_sales'];

			//입점사 부담금
			$optdata['salescost_provider_promotion']= $optdata['salescost_emoney_provider'] + $optdata['salescost_emoney_provider_rest']
													   + $optdata['salescost_cash_provider'] + $optdata['salescost_cash_provider_rest']
													   + $optdata['salescost_enuri_provider'] + $optdata['salescost_enuri_provider_rest']
													   + $optdata['salescost_npay_point_provider'] + $optdata['salescost_npay_point_provider_rest'];
			$optdata['salescost_provider_sales']	= $optdata['salescost_event_provider'] + $optdata['salescost_event_provider_rest']
													   + $optdata['salescost_multi_provider'] + $optdata['salescost_multi_provider_rest']
													   + $optdata['salescost_member_provider'] + $optdata['salescost_member_provider_rest']
													   + $optdata['salescost_coupon_provider'] + $optdata['salescost_coupon_provider_rest']
													   + $optdata['salescost_fblike_provider'] + $optdata['salescost_fblike_provider_rest']
													   + $optdata['salescost_mobile_provider'] + $optdata['salescost_mobile_provider_rest']
													   + $optdata['salescost_code_provider'] + $optdata['salescost_code_provider_rest']
													   + $optdata['salescost_referer_provider'] + $optdata['salescost_referer_provider_rest'];
			$optdata['salescost_provider']			= $optdata['salescost_provider_promotion'] + $optdata['salescost_provider_sales'];

			$optdata['acc_promotion_total']			= ($optdata['salescost_admin_promotion']) + ($optdata['salescost_provider_promotion']); 
			$optdata['acc_sale_total']				=  $optdata['salescost_admin_sales'] + $optdata['salescost_provider_sales'];
			$optdata['salescost_total']				= $optdata['acc_promotion_total'] + $optdata['acc_sale_total'];

			/**
			정산계산식 수동처리
			에누리용으로 재계산 되도록 수정 :: 2018-07-13 lkh
			**/
			if( $this->account_fee_ar['goods'] ) {//상품별 수수료 적용시
				$acc_unit_payprice		= (int)$optdata['price'] - $optdata['salescost_total'];//실결제금액(단가)
				$opt_price_tmp			= (int)$optdata['price'] - $optdata['salescost_provider'];//정산대상금액

				$acc_charge_str = "";
				if($optdata['commission_type'] == 'SACO'){
					$opt_price = $opt_price_tmp;
					$acc_charge_str			= $optdata['commission_rate']."%";
					if($optdata['commission_rate']) {
						$commission_price_tmp	= $opt_price*(100-$optdata['commission_rate'])/100;
						$sales_unit_feeprice	= $opt_price*($optdata['commission_rate'])/100;//수수료(단가)
					}else{
						$commission_price_tmp	= $optdata['price'];
						$sales_unit_feeprice	= 0;
					}
					/*$sales_unit_feeprice		= (int)$optdata['sales_unit_feeprice'] - $out_enuri_use;
					$acc_unit_payprice			= $sales_unit_feeprice*(100-$optdata['commission_rate'])/100;*/
				}else{
					$opt_price = $acc_unit_payprice;
					//공급가 방식 정산
					if($optdata['commission_type'] == 'SUPR'){
						$commission_price_tmp	= $optdata['commission_rate'] - $optdata['salescost_provider'];
						$sales_unit_feeprice	= $opt_price - $commission_price_tmp;//수수료단가
					}else{
						$commission_price_tmp	= ((int)$optdata['consumer_price'] * $optdata['commission_rate'] /100) - $optdata['salescost_provider'];
						$sales_unit_feeprice	= $opt_price - $commission_price_tmp;//수수료단가
					}
				}

				$acc_unit_payprice					= floor($acc_unit_payprice);
				$commission_price					= floor($commission_price_tmp);//단품으로 계산
				if($commission_price < 0) $commission_price = 0;
				$optdata['commission_price']		= $commission_price;									//개당 정산금액
				$optdata['sales_unit_feeprice']		= $sales_unit_feeprice;									//정산 수수료금액-개당
				$optdata['sales_unit_payprice']		= $acc_unit_payprice;									//실 결제액 (개당)
			
				$optdata['commission_text']			= $optdata['commission_text']."||".$opt_price.
														"=".$commission_price." ".$acc_charge_str." ";			//정산계산식 상세설명

			}elseif($this->account_fee_ar['pg']){//강원마트전용 결제수수료


				$acc_unit_payprice			= $optdata['price'] - $optdata['salescost_total'];
				$sales_unit_feeprice		= acc_string_floor($acc_unit_payprice * $optdata['commission_rate'] / 100,$optdata['pg']); //■ C 수수료
				//debug_var($sales_unit_feeprice."=acc_unit_payprice:".$optdata['price']."-".$optdata['salescost_total'].")*".$optdata['commission_rate']); sale_ratio
				$tot_commission_unit				= $sales_unit_feeprice + $optdata['sales_unit_minfee'];// + $optdata['salescost_provider'];//개당
				$commission_price					= $acc_unit_payprice - $tot_commission_unit;	//개당 임시정산 - 수수료합계
				$commission_price					= floor($commission_price);// 정산가 소수점 버림 처리
				if($commission_price < 0)			$commission_price = 0;
				$optdata['commission_price']		= $commission_price;							//개당 정산금액
				$optdata['sales_unit_feeprice']		= $sales_unit_feeprice;							//정산 수수료금액-개당
				$optdata['sales_unit_payprice']		= $acc_unit_payprice;							//실 결제액 (개당)
				$optdata['commission_text']			= $optdata['commission_text']."||".$optdata['price']." - ".$optdata['salescost_total'].
														"-".$sales_unit_feeprice.
														"-".$optdata['sales_unit_minfee'].
														"=".$commission_price." ".$acc_charge_str." ";			//정산계산식 상세설명 
														//"-".$optdata['salescost_provider'].
			}

			/**
			정산계산식 수동처리
			**/
			$provider_all[]		= $optdata['salescost_provider'];
			$feeprice_all[]		= ($optdata['sales_unit_feeprice']*$optdata['ea'])+$optdata['sales_unit_minfee'];//짜투리용
			$comm_all[]			= $optdata['commission_price']*$optdata['ea'];
			$loop[] = $optdata;
		}//end foreach
		
		if($get_account_subopt) foreach($get_account_subopt as $suboptk => $subdata){

			$set_ratio_array[] = array(
				'seq'			=> $subdata['seq'],
				'order_type'	=> $subdata['order_type'],
				'order_seq'		=> $subdata['order_seq'],
				'order_form_seq'=> $subdata['order_form_seq'],
				'sale_ratio'	=> ($subdata['price']*$subdata['ea'])
			);

			if($subdata['member_sale'] && !$subdata['member_sale_unit'] )	$subdata['member_sale_unit']	= $subdata['member_sale'];
/* 이미 계산된 값인데 재계산으로 데이터 누락이 발생하여 삭제 :: 2018-07-13 lkh
			acc_promotion_sales_unit('emoney',		$subdata['emoney_sale_unit'],	$subdata['emoney_sale_provider'],		$subdata);
			acc_promotion_sales_unit('cash',		$subdata['cash_sale_unit'],		$subdata['cash_sale_provider'],			$subdata);
			acc_promotion_sales_unit('enuri',		$subdata['enuri_sale_unit'],	$subdata['enuri_sale_provider'],		$subdata);
			acc_promotion_sales_unit('npay_point',$subdata['npay_point_sale_unit'],$subdata['npay_point_sale_provider'],	$subdata);

			acc_promotion_sales_unit('multi',	$subdata['multi_sale_unit'],	$subdata['multi_sale_provider'],	$subdata);
			acc_promotion_sales_unit('event',	$subdata['event_sale_unit'],	$subdata['event_sale_provider'],	$subdata);
			acc_promotion_sales_unit('member',	$subdata['member_sale_unit'],	$subdata['member_sale_provider'],	$subdata);
			acc_promotion_sales_unit('coupon',	$subdata['coupon_sale_unit'],	$subdata['coupon_sale_provider'],	$subdata);
			acc_promotion_sales_unit('fblike',	$subdata['fblike_sale_unit'],	$subdata['fblike_sale_provider'],	$subdata);
			acc_promotion_sales_unit('mobile',	$subdata['mobile_sale_unit'],	$subdata['mobile_sale_provider'],	$subdata);
			acc_promotion_sales_unit('code',	$subdata['code_sale_unit'],		$subdata['code_sale_provider'],		$subdata);
			acc_promotion_sales_unit('referer',	$subdata['referer_sale_unit'],	$subdata['referer_sale_provider'],	$subdata);
*/
			/**
			** 할인부담금 시작
			$subdata['salescost_admin_sales']		= $subdata['salescost_event'] + $subdata['salescost_event_rest']
											   + $subdata['salescost_multi'] + $subdata['salescost_multi_rest']
											   + 
			$subdata['salescost_provider_sales']		= $subdata['salescost_event_provider'] + $subdata['salescost_event_provider_rest']
														   + $subdata['salescost_multi_provider'] + $subdata['salescost_multi_provider_rest']
														   + 
			$salescost_sales		= $subdata['multi_sale'] + $subdata['multi_sale_rest']
															   + $subdata['event_sale'] + $subdata['event_sale_rest']
															   + 
			**/
			## 본사 부담금
			$subdata['salescost_admin_promotion']	= $subdata['salescost_emoney'] + $subdata['salescost_emoney_rest']
													   + $subdata['salescost_cash'] + $subdata['salescost_cash_rest']
													   + $subdata['salescost_enuri'] + $subdata['salescost_enuri_rest']
													   + $subdata['salescost_npay_point'] + $subdata['salescost_npay_point_rest'];
			$subdata['salescost_admin_sales']		= $subdata['salescost_event'] + $subdata['salescost_event_rest']
													   + $subdata['salescost_multi'] + $subdata['salescost_multi_rest']
													   + $subdata['salescost_member'] + $subdata['salescost_member_rest']
													   + $subdata['salescost_coupon'] + $subdata['salescost_coupon_rest']
													   + $subdata['salescost_fblike'] + $subdata['salescost_fblike_rest']
													   + $subdata['salescost_mobile'] + $subdata['salescost_mobile_rest']
													   + $subdata['salescost_code'] + $subdata['salescost_code_rest']
													   + $subdata['salescost_referer'] + $subdata['salescost_referer_rest'];
			$subdata['salescost_admin']				= $subdata['salescost_admin_promotion'] + $subdata['salescost_admin_sales'];

			//입점사 부담금
			$subdata['salescost_provider_promotion']= $subdata['salescost_emoney_provider'] + $subdata['salescost_emoney_provider_rest']
													   + $subdata['salescost_cash_provider'] + $subdata['salescost_cash_provider_rest']
													   + $subdata['salescost_enuri_provider'] + $subdata['salescost_enuri_provider_rest']
													   + $subdata['salescost_npay_point_provider'] + $subdata['salescost_npay_point_provider_rest'];
			$subdata['salescost_provider_sales']	= $subdata['salescost_event_provider'] + $subdata['salescost_event_provider_rest']
													   + $subdata['salescost_multi_provider'] + $subdata['salescost_multi_provider_rest']
													   + $subdata['salescost_member_provider'] + $subdata['salescost_member_provider_rest']
													   + $subdata['salescost_coupon_provider'] + $subdata['salescost_coupon_provider_rest']
													   + $subdata['salescost_fblike_provider'] + $subdata['salescost_fblike_provider_rest']
													   + $subdata['salescost_mobile_provider'] + $subdata['salescost_mobile_provider_rest']
													   + $subdata['salescost_code_provider'] + $subdata['salescost_code_provider_rest']
													   + $subdata['salescost_referer_provider'] + $subdata['salescost_referer_provider_rest'];
			$subdata['salescost_provider']			= $subdata['salescost_provider_promotion'] + $subdata['salescost_provider_sales'];

			$subdata['acc_promotion_total']			= ($subdata['salescost_admin_promotion']) + ($subdata['salescost_provider_promotion']); 
			$subdata['acc_sale_total']				=  $subdata['salescost_admin_sales'] + $subdata['salescost_provider_sales'];
			$subdata['salescost_total']				= $subdata['acc_promotion_total'] + $subdata['acc_sale_total'];
			/**
			** 할인부담금 끝
			**/

			/**
			정산계산식 수동처리
			**/
			if( $this->account_fee_ar['goods'] ) {//상품별 수수료 적용시
				$acc_unit_payprice		= (int)$subdata['price'] - $subdata['salescost_total'];//실결제금액(단가)
				$subopt_price_tmp		= (int)$subdata['price'] - $subdata['salescost_provider'];
				
				$acc_charge_str = "";
				if($subdata['commission_type'] == 'SACO'){
					$sub_price = $subopt_price_tmp;
					$acc_charge_str			= $subdata['commission_rate']."%";
				
					$commission_price_tmp	= $sub_price*(100-$subdata['commission_rate'])/100;
					$sales_unit_feeprice	= $sub_price - $commission_price_tmp;//수수료(단가)
				}else{
					$sub_price = $acc_unit_payprice;
					//공급가 방식 정산
					if($subdata['commission_type'] == 'SUPR'){
						$commission_price_tmp	= $subdata['commission_rate'] - $subdata['salescost_provider'];
						$sales_unit_feeprice	= $sub_price - $commission_price_tmp;//수수료단가
					}else{
						$commission_price_tmp	= ((int)$subdata['consumer_price'] * $subdata['commission_rate'] /100) - $subdata['salescost_provider'];
						$sales_unit_feeprice	= $sub_price - $commission_price_tmp;//수수료단가
					}
				}

				$acc_unit_payprice					= floor($acc_unit_payprice);
				$commission_price					= floor($commission_price_tmp);
				if($commission_price < 0) $commission_price = 0;
				$subdata['commission_price']		= $commission_price;									//개당 정산금액
				$subdata['sales_unit_feeprice']		= $sales_unit_feeprice;									//정산 수수료금액-개당
				$subdata['sales_unit_payprice']		= $acc_unit_payprice;									//실 결제액 (개당)

				$subdata['commission_text']			= $subdata['commission_text']."||".$acc_unit_payprice.
														"=".$commission_price." ".$acc_charge_str." ";			//정산계산식 상세설명

			}elseif($this->account_fee_ar['pg']){//강원마트전용 결제수수료

				$acc_unit_payprice					= $subdata['price'] - $subdata['salescost_total'];
				$sales_unit_feeprice				= acc_string_floor($acc_unit_payprice * $subdata['commission_rate'] / 100,$subdata['pg']); //■ C 수수료

				$tot_commission_unit				= $sales_unit_feeprice + $subdata['sales_unit_minfee'];// + $subdata['salescost_provider'];//개당
				$commission_price					= $acc_unit_payprice - $tot_commission_unit;	//개당 임시정산 - 수수료합계
				$commission_price					= floor($commission_price);// 정산가 소수점 버림 처리
				if($commission_price < 0)			$commission_price = 0;
				$subdata['commission_price']		= $commission_price;							//개당 정산금액
				$subdata['sales_unit_feeprice']		= $sales_unit_feeprice;							//정산 수수료금액-개당
				$subdata['sales_unit_payprice']		= $acc_unit_payprice;							//실 결제액 (개당)

				$subdata['commission_text']			= $subdata['commission_text']."||".$subdata['price']." - ".$subdata['salescost_total'].
														"-".$sales_unit_feeprice.
														"-".$subdata['sales_unit_minfee'].
														"=".$commission_price." ".$acc_charge_str." ";				//정산계산식 상세설명
			}
			/**
			정산계산식 수동처리
			**/
			$provider_all[]		= $subdata['salescost_provider'];
			$feeprice_all[]		= ($subdata['sales_unit_feeprice']*$subdata['ea'])+$subdata['sales_unit_minfee'];//짜투리용
			$comm_all[]			= $subdata['commission_price']*$subdata['ea'];
			$loop[] = $subdata;
		}//end foreach

		if($get_account_shipping) foreach($get_account_shipping as $key=>$shipping){
			
			$set_ratio_array[] = array(
				'seq'			=> $shipping['seq'],
				'order_type'	=> $shipping['order_type'],
				'order_seq'		=> $shipping['order_seq'],
				'order_form_seq'=> $shipping['order_form_seq'],
				'sale_ratio'	=> ($subdata['price'])
			);

			/**
			할인항목별 처리
			**/
/* 이미 계산된 값인데 재계산으로 데이터 누락이 발생하여 삭제 :: 2018-07-13 lkh
			acc_promotion_sales_unit('emoney',		$shipping['emoney_sale_unit'],	$shipping['emoney_sale_provider'],		$shipping);
			acc_promotion_sales_unit('cash',		$shipping['cash_sale_unit'],	$shipping['cash_sale_provider'],		$shipping);
			acc_promotion_sales_unit('enuri',		$shipping['enuri_sale_unit'],	$shipping['enuri_sale_provider'],		$shipping);
			acc_promotion_sales_unit('npay_point',	$shipping['npay_point_sale_unit'],$shipping['npay_point_sale_provider'],$shipping);

			acc_promotion_sales_unit('coupon',		$shipping['shipping_coupon_sale'],			$shipping['coupon_sale_provider'],		$shipping);
			acc_promotion_sales_unit('code',		$shipping['shipping_promotion_code_sale'],	$shipping['code_sale_provider'],		$shipping);
*/
			/**
			할인항목별 처리끝
			**/
			/**
			** 할인부담금 시작
			**/
			## 본사 부담금
			$shipping['salescost_admin_promotion']	= $shipping['salescost_emoney'] + $shipping['salescost_emoney_rest']
													   + $shipping['salescost_cash'] + $shipping['salescost_cash_rest']
													   + $shipping['salescost_enuri'] + $shipping['salescost_enuri_rest'];
			$shipping['salescost_admin_sales']		= $shipping['salescost_coupon'] + $shipping['salescost_coupon_rest']
													   + $shipping['salescost_code'] + $shipping['salescost_code_rest'];
			$shipping['salescost_admin']			= $shipping['salescost_admin_promotion'] + $shipping['salescost_admin_sales'];

			//입점사 부담금
			$shipping['salescost_provider_promotion']	= $shipping['salescost_emoney_provider'] + $shipping['salescost_emoney_provider_rest']
														   + $shipping['salescost_cash_provider'] + $shipping['salescost_cash_provider_rest']
														   + $shipping['salescost_enuri_provider'] + $shipping['salescost_enuri_provider_rest'];
			$shipping['salescost_provider_sales']		= $shipping['salescost_coupon_provider'] + $shipping['salescost_coupon_provider_rest']
														   + $shipping['salescost_code_provider'] + $shipping['salescost_code_provider_rest'];
			$shipping['salescost_provider']				= $shipping['salescost_provider_promotion'] + $shipping['salescost_provider_sales'];
			$shipping['acc_promotion_total']			= ($shipping['salescost_admin_promotion']) + ($shipping['salescost_provider_promotion']);
			$shipping['acc_sale_total']					= $shipping['salescost_admin_sales'] + $shipping['salescost_provider_sales'];
			$shipping['salescost_total']				= $shipping['acc_promotion_total'] + $shipping['acc_sale_total'];
			/**
			** 할인부담금 끝
			**/

			/**
			정산계산식 수동처리
			**/
			if( $this->account_fee_ar['goods'] ) {//상품별 수수료 적용시
				// 배송비 수수료 추가
				$shipping_price_tmp					= (int)$shipping['sales_price'] - $shipping['salescost_provider'];//정산대상금액

				$acc_charge_str						= $shipping['commission_rate']."%";

				$commission_price_tmp				= $shipping_price_tmp*(100-$shipping['commission_rate'])/100;
				$sales_unit_feeprice				= $shipping_price_tmp*($shipping['commission_rate'])/100;//수수료(단가)

				$acc_unit_payprice					= $shipping['sales_price'] - $shipping['salescost_total']; // 실결제금액
				$sales_unit_minfee					= 0;

				$commission_price					= floor($commission_price_tmp);//단품으로 계산 sales_unit_feeprice

				$shipping['commission_price']		= $commission_price;							//개당 정산금액
				$shipping['sales_unit_feeprice']	= $sales_unit_feeprice;							//정산 수수료금액-개당
				$shipping['sales_unit_minfee']		= $sales_unit_minfee;							//정산 추가수수료 개당(+)
				$shipping['sales_unit_payprice']	= $acc_unit_payprice;							//실 결제액 (개당)
				$shipping['commission_text']		= $shipping['sales_price'].
													"-".$shipping['salescost_provider'].
													"-".$sales_unit_minfee.
													"=".$commission_price." ".$acc_charge_str."";			//정산계산식 상세설명

			}elseif($this->account_fee_ar['pg']){//강원마트전용 결제수수료
				$acc_unit_payprice				=  $shipping['price'] - $shipping['salescost_total'];
				//$acc_unit_payprice			= $acc_unit_payprice; //■ B 실 결제액 (개당) 
				$sales_unit_feeprice			= acc_string_floor($acc_unit_payprice * $shipping['commission_rate'] / 100,$data_order['pg']); //■ C 수수료
				$tot_commission_unit			= $sales_unit_feeprice + $shipping['sales_unit_minfee'];// + $shipping['salescost_provider'];//단
				$commission_price				= $acc_unit_payprice - $tot_commission_unit; //개당  임시정산 - 수수료합계
				$commission_price				= floor($commission_price);
				$shipping['commission_price']		= $commission_price;							//개당 정산금액
				$shipping['sales_unit_feeprice']	= $sales_unit_feeprice;							//정산 수수료금액-개당
				$shipping['sales_unit_payprice']	= $acc_unit_payprice;							//실 결제액 (개당)
				$shipping['commission_text']		= $shipping['commission_text']."||".$shipping['sales_price']." - ".$shipping['salescost_total'].
														"-".$sales_unit_feeprice.
														"-".$shipping['sales_unit_minfee'].
														"=".$commission_price."".$acc_charge_str."";			//정산계산식 상세설명
														//"-".$shipping['salescost_provider'].
			}
			/**
			정산계산식 수동처리
			**/
			$provider_all[]		= $shipping['salescost_provider'];
			$feeprice_all[]		= ($shipping['sales_unit_feeprice']*$shipping['ea'])+$shipping['sales_unit_minfee'];//짜투리용
			$comm_all[]			= $shipping['commission_price'];
			$loop[] = $shipping;
		}//end foreach

		@usort($set_ratio_array, 'account_order_sale_desc');//할인금액내림차순
		
		unset($account_ins_opt,$account_ins_subopt,$account_ins_shipping);

		//정산금액 검증 : 수수료 짜투리 검수
		if($this->account_fee_ar['pg']) {//강원바트 PG 수수료방식
			//$emoney_cash_npay_total	= $data_order['emoney']+$data_order['cash']+$data_order['enuri']+$data_order['npay_point'];
			$total_settleprice	= $data_order['settleprice']-$data_order['npay_point'];//실제 총결제금액

			$chargeprice			= array_sum($feeprice_all);//
			$allchargeprice			= acc_string_floor($total_settleprice * $paycharge['commission_rate']/100,$data_order['pg']) + $paycharge['min_fee'];
			$total_commission		= ($total_settleprice - $allchargeprice) ;// - array_sum($provider_all) 
			$comm_all_sum			= array_sum($comm_all);
			$sales_feeprice_rest	= acc_string_floor($allchargeprice - $chargeprice,$data_order['pg']);
			$sum_settleprice		= ($comm_all_sum + $chargeprice);
			$commission_price_rest	= acc_string_floor($total_commission-$comm_all_sum,$data_order['pg']);
			
		}
		foreach($loop as $accountdata) {
			if(($commission_price_rest || $sales_feeprice_rest)  && $set_ratio_array[0]['seq'] == $accountdata['seq'] && $set_ratio_array[0]['order_type'] == $accountdata['order_type'] ) {//짜투리는 주문금액이 가장 큰 상품에 추가
				$commission_text = " rest:".$commission_price_rest." =(".($total_settleprice)." - ".$sales_feeprice_rest." ) - ".$comm_all_sum." ";
				//. " -" . array_sum($provider_all)
				$accountdata['commission_price_rest']	= $commission_price_rest;
				$accountdata['sales_feeprice_rest']		= $sales_feeprice_rest;
				$accountdata['commission_text']			= $accountdata['commission_text']."||".$commission_text;
			}else{
				$accountdata['commission_price_rest']	= 0;
				$accountdata['sales_feeprice_rest']		= 0;
			}
			$this->calculate_sales_update_tmp_check($accountdata, $accountdata['seq']);
		}
	}


	/*
	 * 주문 적립금,에누리,이머니,네이버페이(포인트) 사용액 상품옵션/추가옵션/배송비 비율별로 나눔
	 * @param
	 * @
	*/
	public function update_ratio_emoney_cash_enuri_npoint($order_seq, $set_order_price_ratio, $enurin_paypoint=null)
	{
		$total				= $set_order_price_ratio['total'];
		$set_ratio_array	= $set_order_price_ratio['set_ratio_array'];
		$data_order = $this->get_accountall_order($order_seq);
		
		if( ($enurin_paypoint=='all' || $enurin_paypoint=='enuri') && $data_order['enuri']>=0) {
			$upquery++;
			$set_ratio_array = $this->calculate_promotion_unit($data_order['enuri'],$total,$set_ratio_array,'enuri');
		}
		if( ($enurin_paypoint=='all' || $enurin_paypoint=='npay_point') && $data_order['npay_point']>0) {
			$upquery++;
			$set_ratio_array = $this->calculate_promotion_unit($data_order['npay_point'],$total,$set_ratio_array,'npay_point');
		}
		if( $enurin_paypoint!='enuri' && $enurin_paypoint!='npay_point') {
			if($data_order['emoney']>0){
				$upquery++;
				$set_ratio_array = $this->calculate_promotion_unit($data_order['emoney'],$total,$set_ratio_array,'emoney');
			}

			if($data_order['cash']>0){
				$upquery++;
				$set_ratio_array = $this->calculate_promotion_unit($data_order['cash'],$total,$set_ratio_array,'cash');
			}
		}

		if($upquery) {
			foreach($set_ratio_array as $data){
				$arr_set_query = $bind = array();
				if( $enurin_paypoint!='enuri' && $enurin_paypoint!='npay_point' && $data_order['emoney']>0){
					$arr_set_query[]	= "emoney_sale_unit=?";
					$arr_set_query[]	= "emoney_sale_rest=?";
					$bind[]				= (int)$data['emoney_sale_unit'];
					$bind[]				= (int)$data['emoney_sale_rest'];
				}
				if($enurin_paypoint!='enuri' && $enurin_paypoint!='npay_point' && $data_order['cash']>0){
					$arr_set_query[]	= "cash_sale_unit=?";
					$arr_set_query[]	= "cash_sale_rest=?";
					$bind[]				= (int)$data['cash_sale_unit'];
					$bind[]				= (int)$data['cash_sale_rest'];
				}
				if( ($enurin_paypoint=='all' || $enurin_paypoint=='enuri') && $data_order['enuri']>=0){
					$arr_set_query[]	= "enuri_sale_unit=?";
					$arr_set_query[]	= "enuri_sale_rest=?";
					$bind[]				= (int)$data['enuri_sale_unit'];
					$bind[]				= (int)$data['enuri_sale_rest'];
				}
				if( ($enurin_paypoint=='all' || $enurin_paypoint=='npay_point') && $data_order['npay_point']>0){
					$arr_set_query[]	= "npay_point_sale_unit=?";
					$arr_set_query[]	= "npay_point_sale_rest=?";
					$bind[]				= (int)$data['npay_point_sale_unit'];
					$bind[]				= (int)$data['npay_point_sale_rest'];
				}
				
				$bind[]    = $data['seq'];
				$updateCol = implode(',',$arr_set_query);
				if($data['type']=='option'){
					$query = "update fm_order_item_option set {$updateCol} where item_option_seq=?";
				}else if($data['type']=='suboption'){
					$query = "update fm_order_item_suboption set {$updateCol} where item_suboption_seq=?";
				}else if($data['type']=='shipping'){
					$query = "update fm_order_shipping set {$updateCol} where shipping_seq=?";
				}
				$this->db->query($query,$bind);

				//임시매출데이타 에누리 업데이트
				if( ($enurin_paypoint=='enuri') && $data_order['enuri']>=0){
					$data_tmp_order			= $this->get_act_tmp_total($order_seq);
					if($data_tmp_order) {
						$ac_arr_set_query = $ac_bind = array();
						$ac_arr_set_query[]		= "enuri_sale_unit=?";
						$ac_arr_set_query[]		= "enuri_sale_rest=?";
						$ac_arr_set_query[]		= "salescost_enuri=?";
						$ac_arr_set_query[]		= "salescost_enuri_rest=?";
						$ac_arr_set_query[]		= "salescost_enuri_provider=?";
						$ac_arr_set_query[]		= "salescost_enuri_provider_rest=?";
						$ac_bind[]				= $data['enuri_sale_unit'];
						$ac_bind[]				= $data['enuri_sale_rest'];
						$ac_bind[]				= $data['enuri_sale_unit'];
						$ac_bind[]				= $data['enuri_sale_rest'];
						$ac_bind[]				= 0;
						$ac_bind[]				= 0;
						$ac_bind[]				 = $data['seq'];
						$ac_bind[]				 = $data['type'];
						$ac_bind[]				 = $data['order_seq'];
						$ac_updateCol = implode(',',$ac_arr_set_query);
						$ac_query = "update {$this->tb_act_tmp} set {$ac_updateCol} where order_form_seq=? and order_type=? and order_seq=?";
						$this->db->query($ac_query,$ac_bind);
					}
				}

				if( ($enurin_paypoint=='npay_point') && $data_order['npay_point']>0){
					if(!$data_tmp_order) $data_tmp_order= $this->get_act_tmp_total($order_seq);
					if($data_tmp_order) {
						$ac_arr_set_query = $ac_bind = array();
						$ac_arr_set_query[]		= "npay_point_sale_unit=?";
						$ac_arr_set_query[]		= "npay_point_sale_rest=?";
						$ac_arr_set_query[]		= "salescost_npay_point=?";
						$ac_arr_set_query[]		= "salescost_npay_point_rest=?";
						$ac_arr_set_query[]		= "salescost_npay_point_provider=?";
						$ac_arr_set_query[]		= "salescost_npay_point_provider_rest=?";
						$ac_bind[]				= $data['npay_point_sale_unit'];
						$ac_bind[]				= $data['npay_point_sale_rest'];
						$ac_bind[]				= $data['npay_point_sale_unit'];
						$ac_bind[]				= $data['npay_point_sale_rest'];
						$ac_bind[]				= 0;
						$ac_bind[]				= 0;
						$ac_bind[]				 = $data['seq'];
						$ac_bind[]				 = $data['type'];
						$ac_bind[]				 = $data['order_seq'];
						$ac_updateCol = implode(',',$ac_arr_set_query);
						$ac_query = "update {$this->tb_act_tmp} set {$ac_updateCol} where order_form_seq=? and order_type=? and order_seq=?";
						$this->db->query($ac_query,$ac_bind);
					}
				}

			}
		}

	}

	//주문금액별정의/비율/단가계산 후 정렬
	public function set_order_price_ratio($order_seq, &$account_ins_opt=null, &$account_ins_subopt=null, &$account_ins_shipping=null){
		$total = 0;
		if(!$account_ins_opt)		$account_ins_opt		= $this->get_account_item_option($order_seq);
		if(!$account_ins_subopt)	$account_ins_subopt		= $this->get_account_item_suboption($order_seq);
		if(!$account_ins_shipping)	$account_ins_shipping	= $this->get_account_order_shipping($order_seq);

		// step1-1 필수옵션 영역
		// 세일 된 가격으로 넣어야 정상 비율이 나오므로 수정 :: 2018-07-17 pjw		
		if($account_ins_opt) foreach($account_ins_opt as $k => $data_option){
			$price = $data_option['sale_price'] != '' && $data_option['sale_price'] > 0 ? $data_option['sale_price'] : $data_option['price'];
			$total += $price * (int) $data_option['ea'];
			
			$param[] = array(
				'type'			=> 'option',
				'key'			=> $k,
				'order_seq'		=> $data_option['order_seq'],
				'seq'			=> $data_option['item_option_seq'],
				'unit_price'	=> $price,
				'ea'			=> $data_option['ea']
			);
		}
		
		// step1-2 추가옵션 영역
		// 세일 된 가격으로 넣어야 정상 비율이 나오므로 수정 :: 2018-07-17 pjw		
		if($account_ins_subopt) foreach($account_ins_subopt as $k => $data_suboption){
			$price = $data_suboption['sale_price'] != '' && $data_suboption['sale_price'] > 0 ? $data_suboption['sale_price'] : $data_suboption['price'];
			$total += $price * (int) $data_suboption['ea'];
			$param[] = array(
				'type'			=> 'suboption',
				'key'			=> $k,
				'order_seq'		=> $data_suboption['order_seq'],
				'seq'			=> $data_suboption['item_suboption_seq'],
				'unit_price'	=> $price,
				'ea'			=> $data_suboption['ea']
			);
		}

		//step1-3 배송비 영역추가 (지역/추가/개별)
		if($account_ins_shipping) foreach($account_ins_shipping as $k => $shipping){
			unset($shipping_total,$row_shipping_sum);
			if($shipping['shipping_method']=='delivery'){
				$shipping_total['basic_cost']				= $shipping['delivery_cost'];
				$shipping_total['add_shipping_cost']		= $shipping['add_delivery_cost'];
				//$shipping_total['shipping_cost']			= $shipping['shipping_cost'] + $shipping['add_delivery_cost'];
			}

			if(preg_match( '/each_delivery/',$shipping['shipping_method'])){
				$shipping_total['goods_cost']				= $shipping['delivery_cost'];
				$shipping_total['add_shipping_cost']		= $shipping['add_delivery_cost'];
				//$shipping_total['goods_shipping_cost']	= $shipping['shipping_cost'] + $shipping['add_delivery_cost'];
			}

			// 할인 추가 :: 2018-08-01 pjw
			$shipping_total['shipping_promotion_code_sale'] = $shipping['shipping_promotion_code_sale'] != '' ? $shipping['shipping_promotion_code_sale'] : 0;
			$shipping_total['shipping_coupon_sale']			= $shipping['shipping_coupon_sale'] != '' ? $shipping['shipping_coupon_sale'] : 0;
			$shipping_total['sales_cost']					= $shipping_total['shipping_promotion_code_sale'] + $shipping_total['shipping_coupon_sale'];

			//지역추가배송비
			// 할인 추가 :: 2018-08-01 pjw
			$row_shipping_sum = $shipping_total['basic_cost'] - $shipping_total['sales_cost'] + $shipping_total['goods_cost'] + $shipping_total['add_shipping_cost'];
			if( $row_shipping_sum ) {
				$total += $row_shipping_sum;
				$param[] = array(
					'type'			=> 'shipping',
					'key'			=> $k,
					'order_seq'		=> $shipping['order_seq'],
					'seq'			=> $shipping['shipping_seq'],
					'unit_price'	=> $row_shipping_sum,
					'ea'			=> 1
				);
			}
		}

		foreach($param as $k => $data){
			$tmp_unit_price				= (($data['unit_price'] * $data['ea']) / $total) * 100;
			$data['sale_ratio']			= floor( (string) ($tmp_unit_price*100))/100;
			$data['sale_ratio_unit']	= ($tmp_unit_price / $data['ea']);
			if($data['type'] == 'shipping') {
				$account_ins_shipping[$data['key']]['sale_ratio']		= $data['sale_ratio'];
				$account_ins_shipping[$data['key']]['sale_ratio_unit']	= $data['sale_ratio_unit'];
			}elseif($data['type'] == 'suboption') {
				$account_ins_subopt[$data['key']]['sale_ratio']			= $data['sale_ratio'];
				$account_ins_subopt[$data['key']]['sale_ratio_unit']	= $data['sale_ratio_unit'];
			}else{
				$account_ins_opt[$data['key']]['sale_ratio']			= $data['sale_ratio'];
				$account_ins_opt[$data['key']]['sale_ratio_unit']		= $data['sale_ratio_unit'];
			}
			$param[$k] = $data;
		}
		@usort($param, 'account_order_sale_desc');//할인금액내림차순
		return array('total'=>$total, 'set_ratio_array'=>$param);
	}

	// 에누리,캐쉬,적립금,NpayPoint 사용액 상품별 계산
	public function calculate_promotion_unit($emoney, $total, $set_ratio_array, $field){
		foreach($set_ratio_array as $k => $data){
			$tmp_emoney = (int) (($emoney * $data['sale_ratio_unit']) / 100);
			$tmp_emoney_total += (int) $tmp_emoney*$data['ea'];
			$data[$field.'_sale_unit_real']		= $tmp_emoney;
			$data[$field.'_sale_unit']			= (int) $tmp_emoney;
			$data[$field.'_sale_total']			= (int) $tmp_emoney*$data['ea'];
			$data[$field.'_sale_rest']			= 0;//짜투리
			$set_ratio_array[$k] = $data;
		}

		//step3 짜투리는 첫번째(큰금액)에 몰아주기
		$tmp_emoney_rest =  $emoney-$tmp_emoney_total;//총사용금액-개당합친금액=짜투리
		if($tmp_emoney_rest!=0) $set_ratio_array[0][$field.'_sale_rest']		= $tmp_emoney_rest;
		//debug_var($tmp_emoney_rest."=".$emoney." - ".$tmp_emoney_total);

		return $set_ratio_array;
	}

	/*
	 * 주문환불 적립금,이머니 사용시 상품옵션/추가옵션/배송비 비율별로 나눔
	 * @param
	 * @
	*/
	public function update_ratio_emoney_cash_refund($order_seq, $refund_code, $data_order, $data_refund, $data_refund_item)
	{
		$data_tmp_order			= $this->get_act_tmp_total($order_seq);
		if($data_tmp_order<=0) return;

		/**if(!$data_refund)		$data_refund 		= $this->get_accountall_refund($refund_code);
		if(!$data_refund_item)	$data_refund_item 	= $this->refundmodel->get_refund_item($refund_code);
		if(!$data_order)		$data_order			= $this->get_accountall_order($order_seq);
		**/

		//주문금액별/비율 및 단가 계산
		$total = 0;
		$refund_set_order_price_ratio_ar = $this->refund_set_order_price_ratio($data_order, $data_refund, $data_refund_item);
		//debug_var($refund_set_order_price_ratio_ar);
		$total	= $refund_set_order_price_ratio_ar['total'];
		$set_ratio_array	= $refund_set_order_price_ratio_ar['set_ratio_array'];

		if($data_refund['refund_emoney']>0){
			$set_ratio_array = $this->refund_calculate_promotion_unit($data_refund['refund_emoney'],$total,$set_ratio_array,'emoney');
		}

		if($data_refund['refund_cash']>0){
			$set_ratio_array = $this->refund_calculate_promotion_unit($data_refund['refund_cash'],$total,$set_ratio_array,'cash');
		}
		
		//debug_var($set_ratio_array);

		foreach($set_ratio_array as $data){
			$arr_set_query = $bind = array();
			if($data['type']=='option' || $data['type']=='suboption'){
				if($data_order['emoney']>0){
					$arr_set_query[]	= "emoney_sale_unit=?";
					$arr_set_query[]	= "emoney_sale_rest=?";
					$bind[]				= (int)$data['emoney_sale_unit'];
					$bind[]				= (int)$data['emoney_sale_rest'];
				}
				if($data_order['cash']>0){
					$arr_set_query[]	= "cash_sale_unit=?";
					$arr_set_query[]	= "cash_sale_rest=?";
					$bind[]				= (int)$data['cash_sale_unit'];
					$bind[]				= (int)$data['cash_sale_rest'];
				}
				$bind[]    = $data['seq'];
				$updateCol = implode(',',$arr_set_query);
				if($updateCol) $query = "update `fm_order_refund_item` set {$updateCol} where refund_item_seq=?";
			}else if($data['type']=='shipping'){
				if($data_order['emoney']>0){
					$arr_set_query[]	= "delivery_emoney_sale_unit=?";
					$arr_set_query[]	= "delivery_emoney_sale_rest=?";
					$bind[]				= (int)$data['emoney_sale_unit'];
					$bind[]				= (int)$data['emoney_sale_rest'];
				}
				if($data_order['cash']>0){
					$arr_set_query[]	= "delivery_cash_sale_unit=?";
					$arr_set_query[]	= "delivery_cash_sale_rest=?";
					$bind[]				= (int)$data['cash_sale_unit'];
					$bind[]				= (int)$data['cash_sale_rest'];
				}
				$bind[]    = $data['seq'];
				$updateCol = implode(',',$arr_set_query);
				if($updateCol) $query = "update fm_order_refund set {$updateCol} where refund_seq=?";
			}
			if($query) $this->db->query($query,$bind);
		}
	}

	//주문환불시 주문금액별/비율 및 단가 계산
	public function refund_set_order_price_ratio($data_order, $data_refund, $data_refund_item){
		$total = 0;
		## 하위 주문번호 조회(원주문의 맞교환(재주문)건)
		$all_order_seq = array($data_order['order_seq']);

		if($data_order['top_orign_order_seq']){
			$orign_order_seq			= $data_order['top_orign_order_seq'];
			$new_order_seq				= $data_order['order_seq'];
		}else{
			$orign_order_seq			= $data_order['order_seq'];
			$new_order_seq				= '';
		}

		//step1-1 필수옵/추가옵션 영역
		foreach($data_refund_item as $refund_item){
			$total += (int) $refund_item['refund_goods_price'];
			if($refund_item['opt_type'] == "sub"){
				$param[] = array(
					'type' => 'suboption',
					'order_seq' => $data_order['order_seq'],
					'seq' => $refund_item['refund_item_seq'],
					'unit_price' => $refund_item['refund_goods_price'],
					'ea' => $refund_item['ea']
				);
			}else{
				$param[] = array(
					'type' => 'option',
					'order_seq' => $data_order['order_seq'],
					'seq' => $refund_item['refund_item_seq'],
					'unit_price' => $refund_item['refund_goods_price'],
					'ea' => $refund_item['ea']
				);
			}
		}
		
		$refund_delivery = $data_refund['refund_delivery_price'];
		if($refund_delivery) {
			$total += (int) $refund_delivery;
			$param[] = array(
				'type'			=> 'shipping',
				'order_seq'		=> $data_order['order_seq'],
				'seq'			=> $data_refund['refund_seq'],
				'unit_price'	=> $refund_delivery,
				'ea' => 1
			);
		}

		foreach($param as $k => $data){
			$tmp_unit_price			= (($data['unit_price'] * $data['ea']) / $total) * 100;
			$data['sale_ratio']			= floor( (string) ($tmp_unit_price*100))/100;
			$data['sale_ratio_unit']	= ($tmp_unit_price / $data['ea']);
			$param[$k] = $data;
		}
		@usort($param, 'account_order_sale_desc');//할인금액내림차순

		return array('total'=>$total, 'set_ratio_array'=>$param);
	}


	//주문환불시 캐쉬,적립금 사용액 상품별 계산
	public function refund_calculate_promotion_unit($emoney,$total,$param,$field){
		foreach($param as $k => $data){
			$tmp_emoney = (int) (($emoney * $data['sale_ratio_unit']) / 100);
			$tmp_emoney_total += (int) $tmp_emoney*$data['ea'];
			$data[$field.'_sale_unit_real']		= $tmp_emoney;
			$data[$field.'_sale_unit']			= (int) $tmp_emoney;
			$data[$field.'_sale_total']			= $tmp_emoney*$data['ea'];
			$data[$field.'_sale_rest']		= 0;//짜투리용
			$param[$k] = $data;
		}

		//step3 짜투리는 첫번째(큰금액)에 몰아주기
		$tmp_emoney_rest =  $emoney-$tmp_emoney_total;//총사용금액-개당합친금액=짜투리
		//debug_var($total.":".$emoney."-".$tmp_emoney_total);
		if($tmp_emoney_rest!=0) $param[0][$field.'_sale_rest']		= $tmp_emoney_rest;

		return $param;
	}
	
	
	/**
	**입점사별 전월정산통계테이블 저장
	** cronjob
	**/
	public function account_seller_stats_insert_cronjob($tb_act_ym =null) {
		if(!$tb_act_ym) { // 이전달
			$tb_act_ym	= date("Ym",strtotime('-1 month'));
		}

		// 정산주기별 날짜 기본값 생성 - start
		$accountAllDate = array();
		$accountAllYearMon = substr($tb_act_ym,0,4)."-".substr($tb_act_ym,4,2);
		// 정산주기 1회
		$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
		$accountAllDate['cal1'][0]['start']	= $begin->format('Y-m-d H:i:s');
		$accountAllDate['cal1'][0]['end']	= $begin->format('Y-m-t 23:59:59');
		// 정산주기 2회
		$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
		$accountAllDate['cal2'][0]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+14 day');
		$accountAllDate['cal2'][0]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal2'][1]['start']	= $begin->format('Y-m-d H:i:s');
		$accountAllDate['cal2'][1]['end']	= $begin->format('Y-m-t 23:59:59');
		// 정산주기 4회
		$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
		$accountAllDate['cal4'][0]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+6 day');
		$accountAllDate['cal4'][0]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal4'][1]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+6 day');
		$accountAllDate['cal4'][1]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal4'][2]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+6 day');
		$accountAllDate['cal4'][2]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal4'][3]['start']	= $begin->format('Y-m-d H:i:s');
		$accountAllDate['cal4'][3]['end']	= $begin->format('Y-m-t 23:59:59');
		// 정산주기별 날짜 기본값 생성 - end

		// 입점사 목록, 오름차순정렬
		$providerList = $this->providermodel->provider_list_sort();
		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
		for($i=0;$i < count($providerList);$i++){
			$providerSeq = $providerList[$i]['no'];
			$providerId = $providerList[$i]['provider_id'];
			$providerName = $providerList[$i]['provider_name'];
			$calcuCount = $providerList[$i]['calcu_count'];
			$whereOrder = array();
			$insertItemTmp = array();
			$strWhereOrder = "";
			if($providerSeq){
				$whereOrder[] = "caltb.provider_seq = '".$providerSeq."'";
			}

			if($whereOrder){
				$strWhereOrder .= " AND " . implode(' AND ',$whereOrder) ;
			}

			$CalSelectSql	= "SELECT 
								IFNULL(
									if( caltb.account_type in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.exp_ea)
									,0)
								,0) 
								AS refund_ea,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
									(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
									,0)
								,0)
								AS refund_price,
								IFNULL(
									if( (caltb.account_type in ('refund','rollback')), 
									( 
									 (IFNULL(caltb.salescost_event_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_event_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_multi_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_multi_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_code_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_member_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_provider_rest,0))
									)
									,0)
								,0)
								AS refund_sales_provider_total,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(
											case caltb.order_referer
												when 'storefarm' then IFNULL(((caltb.api_pg_sale_price - caltb.api_pg_support_price) + caltb.api_pg_support_price),0)
												when 'open11st' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
												when 'coupang' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
											else 0
											end
										)
									,0)
								,0)
								AS refund_pg_sale_price,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.cash_sale_unit,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.cash_sale_rest,0))
									,0)
								,0)
								AS refund_cash_use,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
									,0)
								,0)
								AS refund_commission_price,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
									,0)
								,0)
								AS refund_feeprice,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.exp_ea)
									,0)
								,0)
								AS ea,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
									(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
									,0)
								,0)
								AS price,
								IFNULL(
									if( (caltb.account_type not in ('refund','rollback')), 
									( 
									 (IFNULL(caltb.salescost_event_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_event_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_multi_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_multi_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_code_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_member_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_provider_rest,0))
									)
									,0)
								,0)
								AS sales_provider_total,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(
											case caltb.order_referer
												when 'storefarm' then IFNULL(((caltb.api_pg_sale_price - caltb.api_pg_support_price) + caltb.api_pg_support_price),0)
												when 'open11st' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
												when 'coupang' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
											else 0
											end
										)
									,0)
								,0)
								AS pg_sale_price,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(IFNULL(caltb.cash_sale_unit,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.cash_sale_rest,0))
									,0)
								,0)
								AS cash_use,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
									,0)
								,0)
								AS commission_price,
								IFNULL(
									if( caltb.account_type not  in ('refund','rollback'), 
										(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
									,0)
								,0)
								AS feeprice,
								confirm_date
								";
			$CalFromSql		= " FROM  {$caltableck} caltb ";
			$CalWhereSql	= "WHERE caltb.status in ('complete','carryover') and caltb.exp_ea > 0 and (provider_seq!=1 and shipping_provider_seq !=1) ".$strWhereOrder;
			$CalGroupSql	= " ";
			$CalOrderSql	= " ORDER BY caltb.deposit_date asc,caltb.status desc ";

			$CalSql			= $CalSelectSql . $CalFromSql . $CalWhereSql . $CalGroupSql . $CalOrderSql;
			$query = $this->db->query($CalSql);
			if($query && $query->num_rows()) {
				// 초기화
				$insertItemTmp['acount1'][0]['sum_ea']					= 0;
				$insertItemTmp['acount1'][0]['sum_price']				= 0;
				$insertItemTmp['acount1'][0]['sum_commission_price']	= 0;
				$insertItemTmp['acount1'][0]['sum_feeprice']			= 0;
				$insertItemTmp['acount1'][0]['sum_sales_price']		    = 0;

				$insertItemTmp['acount2'][0]['sum_ea']					= 0;
				$insertItemTmp['acount2'][0]['sum_price']				= 0;
				$insertItemTmp['acount2'][0]['sum_commission_price']	= 0;
				$insertItemTmp['acount2'][0]['sum_feeprice']			= 0;
				$insertItemTmp['acount2'][0]['sum_sales_price']		    = 0;
				$insertItemTmp['acount2'][1]['sum_ea']					= 0;
				$insertItemTmp['acount2'][1]['sum_price']				= 0;
				$insertItemTmp['acount2'][1]['sum_commission_price']	= 0;
				$insertItemTmp['acount2'][1]['sum_feeprice']			= 0;
				$insertItemTmp['acount2'][1]['sum_sales_price']		    = 0;

				$insertItemTmp['acount4'][0]['sum_ea']					= 0;
				$insertItemTmp['acount4'][0]['sum_price']				= 0;
				$insertItemTmp['acount4'][0]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][0]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][0]['sum_sales_price']		    = 0;
				$insertItemTmp['acount4'][1]['sum_ea']					= 0;
				$insertItemTmp['acount4'][1]['sum_price']				= 0;
				$insertItemTmp['acount4'][1]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][1]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][1]['sum_sales_price']		    = 0;
				$insertItemTmp['acount4'][2]['sum_ea']					= 0;
				$insertItemTmp['acount4'][2]['sum_price']				= 0;
				$insertItemTmp['acount4'][2]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][2]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][2]['sum_sales_price']		    = 0;
				$insertItemTmp['acount4'][3]['sum_ea']					= 0;
				$insertItemTmp['acount4'][3]['sum_price']				= 0;
				$insertItemTmp['acount4'][3]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][3]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][3]['sum_sales_price']		    = 0;

				foreach($query->result_array() as $data){
					if($data['ea'] == 0 && $data['price'] > 0){
						$data['ea'] = 1;
					}
					if($data['refund_ea'] == 0 && $data['refund_price'] > 0){
						$data['refund_ea'] = 1;
					}

					$data['refund_price']	= $data['refund_price'] - $data['refund_sales_provider_total'] - $data['refund_pg_sale_price'] - $data['refund_cash_use'];
					$data['price']			= $data['price'] - $data['sales_provider_total'] - $data['pg_sale_price'] - $data['cash_use'];

					// 정산 주기별 금액 누적
					switch($calcuCount){
						case 2:
							if( ($data['confirm_date'] >= $accountAllDate['cal2'][0]['start']) && ($data['confirm_date'] <= $accountAllDate['cal2'][0]['end']) ){
								$insertItemTmp['acount2'][0]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount2'][0]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount2'][0]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount2'][0]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount2'][0]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal2'][1]['start']) && ($data['confirm_date'] <= $accountAllDate['cal2'][1]['end']) ){
								$insertItemTmp['acount2'][1]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount2'][1]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount2'][1]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount2'][1]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount2'][1]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}
						break;
						case 4:
							if( ($data['confirm_date'] >= $accountAllDate['cal4'][0]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][0]['end']) ){
								$insertItemTmp['acount4'][0]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][0]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][0]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][0]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][0]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal4'][1]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][1]['end']) ){
								$insertItemTmp['acount4'][1]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][1]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][1]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][1]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][1]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal4'][2]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][2]['end']) ){
								$insertItemTmp['acount4'][2]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][2]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][2]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][2]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][2]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal4'][3]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][3]['end']) ){
								$insertItemTmp['acount4'][3]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][3]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][3]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][3]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][3]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}
						break;
						default:
							$insertItemTmp['acount1'][0]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
							$insertItemTmp['acount1'][0]['sum_price']				+= ($data['price']				- $data['refund_price']);
							$insertItemTmp['acount1'][0]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
							$insertItemTmp['acount1'][0]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
							$insertItemTmp['acount1'][0]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
						break;
					}
				}
				foreach($insertItemTmp['acount'.$calcuCount] as $key => $val){
					$insertItem['provider_seq']			= $providerSeq;
					$insertItem['acc_date']				= $tb_act_ym;
					$insertItem['sum_ea']				= $val['sum_ea'];
					$insertItem['sum_price']			= $val['sum_price'];
					$insertItem['sum_commission_price']	= $val['sum_commission_price'];
					$insertItem['sum_feeprice']			= $val['sum_feeprice'];
					$insertItem['sum_sales_price']		= $val['sum_sales_price'];
					$insertItem['period_type']			= $calcuCount;
					$insertItem['period_count']			= $key;
					$insertItem['regist_date']			= date('Y-m-d H:i:s');
					$result = $this->db->insert($this->tb_seller_stats, $insertItem);
				}
			}
		}
	}
/* 구버전 백업
	public function account_seller_stats_insert_cronjob($tb_act_ym =null) {
		if(!$tb_act_ym) {
			$tb_act_ym	= date("Ym",strtotime('-1 month'));  
		}
		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
		$CalSelectSql	= "SELECT 
							p.provider_seq as provider_seq, p.provider_id as provider_id, p.provider_name as provider_name, 
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.ea)
									,0)
								,0) 
							)
								AS refund_sum_ea,
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
									(IFNULL(caltb.price,0) * IFNULL(caltb.ea,0))
									,0)
								,0)
							) 
								AS refund_sum_price,
							sum( 
								IFNULL(
									if( (caltb.account_type in ('refund','rollback')), 
									( 
									 (IFNULL(caltb.salescost_event,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_event_rest,0))
									 +
									 (IFNULL(caltb.salescost_code,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_code_rest,0))
									 +
									 (IFNULL(caltb.salescost_member,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_member_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_fblike_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_mobile_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_referer_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_enuri_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_emoney_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_cash_rest,0))
									)
									,0)
								,0)
							) 
								AS refund_sum_sales_admin_total,
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.commission_price,0) * IFNULL(caltb.ea,0) + IFNULL(caltb.commission_price_rest,0))
									,0)
								,0)
							)
								AS refund_sum_commission_price,
								
							sum( 
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
									,0)
								,0)
							)
								AS refund_sum_feeprice,
							sum( 
								IFNULL(
									if( caltb.account_type not in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.ea)
									,0)
								,0) 
							)
								AS sum_ea,
							sum( 
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
									(IFNULL(caltb.price,0) * IFNULL(caltb.ea,0))
									,0)
								,0)
							) 
								AS sum_price,
							sum( 
								IFNULL(
									if( (caltb.account_type not in ('refund','rollback')), 
									( 
									 (IFNULL(caltb.salescost_event,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_event_rest,0))
									 +
									 (IFNULL(caltb.salescost_code,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_code_rest,0))
									 +
									 (IFNULL(caltb.salescost_member,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_member_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_fblike_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_mobile_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_referer_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_enuri_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_emoney_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash,0)*IFNULL(caltb.ea,0)+IFNULL(caltb.salescost_cash_rest,0))
									)
									,0)
								,0)
							) 
								AS sum_sales_admin_total,
							sum( 
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(IFNULL(caltb.commission_price,0) * IFNULL(caltb.ea,0) + IFNULL(caltb.commission_price_rest,0))
									,0)
								,0)
							)
								AS sum_commission_price,
							sum( 
								IFNULL(
									if( caltb.account_type not  in ('refund','rollback'), 
										(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
									,0)
								,0)
							)
								AS sum_feeprice
							";
		$CalFromSql		= " FROM  {$caltableck} caltb LEFT JOIN fm_provider as p on caltb.shipping_provider_seq = p.provider_seq ";
		$CalWhereSql	= "WHERE caltb.status in ('complete','carryover') ".$str_where_order;
		$CalGroupSql	= " group by caltb.provider_seq ";
		$CalOrderSql	= " ORDER BY caltb.deposit_date asc,caltb.status desc ";
		
		$CalSql			= $CalSelectSql . $CalFromSql . $CalWhereSql . $CalGroupSql . $CalOrderSql;
		$query = $this->db->query($CalSql);
		if($query) {
			foreach($query->result_array() as $data){
				$insertItem['provider_seq']			= $data['provider_seq'];
				$insertItem['acc_date']				= $tb_act_ym;
				$insertItem['sum_ea']				= ($data['sum_ea']				- $data['refund_sum_ea']);
				$insertItem['sum_price']			= ($data['sum_price']			- $data['refund_sum_price']);
				$insertItem['sum_commission_price']	= ($data['sum_commission_price']+ $data['sum_sales_admin_total']	- $data['refund_sum_commission_price']- $data['refund_sum_sales_admin_total']);
				$insertItem['sum_feeprice']			= ($data['sum_feeprice']			- $data['refund_sum_feeprice']);
				$insertItem['sum_sales_price']		= ($data['sum_sales_price']		- $data['refund_sum_sales_price']);
				$insertItem['period_type']			= 1;
				$insertItem['regist_date']			= date('Y-m-d H:i:s');

				$result = $this->db->insert($this->tb_seller_stats, $insertItem);
			}
		}
	}
*/

	/**
	* 미정산데이타전체
	* 매월 1일 전월통합정산데이타에 미정산-전월 생성
	**/
	public function create_carryover_account_all_cronjob($copy_table, $target_table, $status, $tb_act_y_m) {
		$not_filds	= array("seq");//예외필드

		$copy_fields = $this->db->list_fields($copy_table);
		$target_fields = $this->db->list_fields($target_table);
		
		unset($target_record,$copy_record);
		foreach($copy_fields as $k=>$copy_field) {
			if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
			foreach($target_fields as $target_field) {
			if( in_array($target_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if ($target_field == $copy_field ) {
					$copy_record[$k]		= $copy_field;
					$target_record[$k]		= $copy_field;
				}else{
					if($copy_field == "status"){
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= $status;
					}
				}
			}
		}

		if( count($copy_record) == count($target_record) ) {
			$sql = "INSERT INTO `{$copy_table}` ";//INSERT  REPLACE
			$copy_bind_sql = implode(", ",$copy_record);
			$sql .= " ({$copy_bind_sql}) ";
			$sql .= " select ";
			foreach($copy_record as $k=>$copy_field) {
				if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				
				if( $copy_field == "status" ) {
					$target_bind_sql .= ($target_bind_sql)?", '".$target_record[$k]."'":" '".$target_record[$k]."'";
				}else{
					$target_bind_sql .= ($target_bind_sql)?", ".$target_record[$k]:$target_record[$k];
				}
			}
			$sql .= " {$target_bind_sql} ";
			$sql .= " from {$target_table} where status = 'carryover' and SUBSTRING(deposit_date,1,7) <= '".$tb_act_y_m."'  order by seq asc";//전달은제외(차월노출됨)
			
			$this->db->db_debug = false;//쿼리 구문 오류문제로 처리
			$this->db->query($sql);
		}
	}
	
	/**
	**전월 정산데이타 생성
	* 1. 미정산데이타 정산데이타로 생성 : not-carryover 미정산-전월
	* 2. 매출데이타중 차월데이타를 정산데이타로 생성 : overdraw 미정산-당월
	** cronjob
	**/
	public function account_carryover_overdraw_insert_cronjob($tb_act_ym =null,$tb_act_y_m=null) {
		if(!$tb_act_ym) {
			$tb_act_ym	= date("Ym",strtotime('-1 month'));
		}
		if(!$tb_act_y_m) {
			$tb_act_y_m	= date("Y-m",strtotime('-1 month'));
		}

		//현재 미정산데이타전체를 정산데이타 '미정산-전월' 생성
		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
		$this->create_carryover_account_all_cronjob($caltableck, $this->tb_act_cal_sal, "not-carryover", $tb_act_y_m);

	}
	
	/**
	**전월 정산 미대상 삭제
	* 1. 전월 미정산 데이터 삭제
	** cronjob
	**/
	public function account_migration_sales_del($date) {
		$query = "delete from {$this->tb_act_cal_sal} where regist_date < '{$date}';";
		$this->db->query($query);
	}
	
	/**
	**전월 정산 미대상 삭제
	* 1. 전월 미정산 데이터 삭제
	** cronjob
	**/
	public function account_carryover_del_sales() {
		$query = "delete from {$this->tb_act_cal_sal} where exp_ea = 0 and ac_ea = 0;";
		$this->db->query($query);
	}
	
	/**
	* 판매마켓 주문정보 가져오기
	* coupang market : 
	* open11st market : 
	* naverstorefarm market :  
	**/
	public function get_marekt_order_info($market, $orderRow){

		$countSql	= "
			SELECT	market_order_no,market_delivery_no,market_order_seq,market_product_code,market_option_code,
					market_discount_amount,seller_discount_amount,shipping_cost,other_info
			FROM	{$this->tb_market_orders}
			WHERE	fm_order_seq			= '{$orderRow['fm_order_seq']}'
				AND	fm_item_seq				= '{$orderRow['fm_item_seq']}'
				AND	market					= '{$market}'";
		if($orderRow['fm_item_suboption_seq']){
			$countSql	.= "AND	fm_item_suboption_seq	= '{$orderRow['fm_item_suboption_seq']}'";
		}else{
			$countSql	.= "AND	fm_item_option_seq		= '{$orderRow['fm_item_option_seq']}'";
		}
		$countSql	.= " limit 1";
		$result		= $this->db->query($countSql);
		if($result) $resultdata	= $result->row_array();
		return $resultdata;
	}
	
	// 출고완료 정보 반환
	public function get_items_export_complete_code_group($order_seq,$order_item_seq,$order_item_option_seq='',$order_item_suboption_seq='',$export_code=''){

		if(preg_match('/^B/', $export_code)){
			$join_on = "(a.bundle_export_code=b.bundle_export_code)";
		}else{
			$join_on = "(a.export_code=b.export_code)";
		}
		if($order_item_option_seq) $addwhere = " and b.option_seq={$order_item_option_seq}";
		if($order_item_suboption_seq) $addwhere = " and b.suboption_seq={$order_item_option_seq}";

		$query = $this->db->query("
			select a.*
			from fm_goods_export as a
			inner join fm_goods_export_item b on ".$join_on."
			where a.order_seq=? and b.item_seq=? ".$addwhere."
			group by a.export_code
		",array($order_seq,$order_item_seq));
		$result = $query->result_array();
		return $result;
	}
	
	public function get_account_refund_item_data($refund_code,$item_seq,$item_option_seq, $seq_type='option_seq'){
		$query = "select refund_item_seq from fm_order_refund_item where refund_code=? and item_seq=? and {$seq_type}=?";
		$values = array($refund_code,$item_seq,$item_option_seq);
		$query = $this->db->query($query,$values);
		$result = $query->row_array();

		return $result;
	}

	public function get_accountall_refund($refund_code)
	{
		$query = "select * from fm_order_refund where refund_code=? limit 1";
		$query = $this->db->query($query,array($refund_code));
		list($result) = $query -> result_array();
		return $result;
	}
	
	public function get_accountall_export_item($export_code)
	{

		$export_field	= (preg_match('/^B/', $export_code)) ? 'bundle_export_code' : 'export_code';

			$query1 = "
			SELECT
			exp.confirm_date,
			exp.socialcp_confirm_date,
			expitm.export_code,
			'opt' opt_type,
			opt.item_seq item_seq,
			opt.item_option_seq option_seq,
			opt.item_option_seq item_option_seq,
			item.order_seq,
			item.shipping_seq,
			item.goods_seq
			FROM
			fm_goods_export exp,fm_goods_export_item expitm,fm_order_item_option opt,fm_order_item item
			WHERE
			expitm.option_seq is not null
			AND exp.export_code = expitm.export_code
			AND expitm.option_seq = opt.item_option_seq
			AND opt.item_seq = item.item_seq
			AND expitm.{$export_field} = ?
			";
			$query2 = "
			SELECT
			exp.confirm_date,
			exp.socialcp_confirm_date,
			expitm.export_code,
			'sub' opt_type,
			sub.item_seq item_seq,
			sub.item_suboption_seq option_seq,
			sub.item_option_seq item_option_seq,
			item.order_seq,
			item.shipping_seq,
			item.goods_seq
			FROM
			fm_goods_export exp,fm_goods_export_item expitm,fm_order_item_suboption sub,fm_order_item item
			WHERE
			expitm.suboption_seq is not null
			AND exp.export_code = expitm.export_code
			AND expitm.suboption_seq = sub.item_suboption_seq
			AND sub.item_seq = item.item_seq
			AND expitm.{$export_field} = ?
			";

		$query = "(".$query1.") union (".$query2.") order by export_code, shipping_seq, item_seq asc,item_option_seq,opt_type='opt' desc";

		$query = $this->db->query($query,array($export_code,$export_code));
		foreach($query->result_array() as $data){
			$result[] = $data;
		}
		return $result;
	}

	// 주문 옵션 가져오기
	public function get_account_item_option($order_seq){
		$query = "select o.* from fm_order_item_option o where  o.order_seq=?";
		$query = $this->db->query($query,array($order_seq));
		foreach($query->result_array() as $data){
			$result[] = $data;
		}
		return $result;
	}
	// 주문 서브옵션 가져오기
	public function get_account_item_suboption($order_seq){
		$query = "select o.* from fm_order_item_suboption o where  o.order_seq=?";
		$query = $this->db->query($query,array($order_seq));
		foreach($query->result_array() as $data){
			$result[] = $data;
		}
		return $result;
	}

	/* 입점사별 배송비 가져오기 */
	public function get_account_order_shipping($order_seq,$provider_seq=null,$shipping_seq=null){
		$query = "select s.*  from fm_order_shipping s  where  s.order_seq=?";
		if($provider_seq) $query .= " and s.provider_seq = '{$provider_seq}'";
		if($shipping_seq) $query .= " and s.shipping_seq = '{$shipping_seq}'";
		$query = $this->db->query($query,array($order_seq));
		foreach($query->result_array() as $data){
			$result[$data['shipping_group']] = $data;
		}
		return $result;
	}


	/**
	* 정산리스트 > 매출/정산 한꺼번에 보기 최종화면
	**/
	public function get_account_all_catalog_query( $_PARAM ) {
		if($_PARAM['acc_table']) $tb_act_ym	=	$_PARAM['acc_table'];
		if(!$tb_act_ym) $tb_act_ym	=	date('Ym');

		// 정산 마감일 가져오기 :: 2018-07-09 lkh
		$settingArr['year'] = $_PARAM['s_year'];
		$settingArr['month'] = $_PARAM['s_month'];
		$accountallConfirmSettingTmp = $this->accountallmodel->get_account_setting("month",$settingArr);
		$accountConfirmDate = $accountallConfirmSettingTmp['accountall_confirm'];

		$CalSalestableck= $this->tb_act_cal_sal;

		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
		//debug_var("table ".$caltableck);

		// 주문일
		$date_field = $_PARAM['date_field'] ? $_PARAM['date_field'] : 'regist_date';
		if($_PARAM['regist_date'][0]){
			$where_order[] = " ( (account_type ='order' and ".$date_field." >= '".$_PARAM['regist_date'][0]." 00:00:00') or (account_type !='order'  and regist_date >= '".$_PARAM['regist_date'][0]." 00:00:00') ) ";
		}
		if($_PARAM['regist_date'][1]){
			$where_order[] = " ( (account_type ='order' and ".$date_field." <= '".$_PARAM['regist_date'][1]." 24:00:00') or (account_type !='order'  and regist_date <= '".$_PARAM['regist_date'][1]." 24:00:00') ) ";
		}

		if($_PARAM['search_seq'] && !$_PARAM['ajaxCall']){
			if(strstr($_PARAM['search_seq'],",")){
				$order_seq_ar = explode(",",$_PARAM['search_seq']);
				
				foreach($order_seq_ar as $key => $data){
					$seq_arr[] = " ( order_seq = '".$data."' OR ifnull(linkage_order_id,'') = '" . $data . "' OR ifnull(linkage_mall_order_id,'') = '" . $data . "' OR ifnull(pg_ordernum,'') = '" . $data . "' OR refund_code = '".$data."' )";
				}
				$where_order[] = "(".implode(' OR ',$seq_arr).")";
			}else{
				$where_order[] = " ( order_seq = '".$_PARAM['search_seq']."' OR ifnull(linkage_order_id,'') = '" . $_PARAM['search_seq'] . "'  OR ifnull(linkage_mall_order_id,'') = '" . $_PARAM['search_seq'] . "'  OR ifnull(pg_ordernum,'') = '" . $_PARAM['search_seq'] . "' OR refund_code = '".$_PARAM['search_seq']."' ) ";
			}
		}
		//입점사검색
		if($_PARAM['provider_seq'] && $_PARAM['provider_seq'] != 'all' ){
			$where_order[] = "provider_seq = '".$_PARAM['provider_seq']."'";
		}
		
		//주문구분 
		if($_PARAM['account_type']  && $_PARAM['account_type'] != 'all' ){
			if( $_PARAM['account_type'] == "not_refund"){
				$where_order[] = "account_type != 'refund'";
			}else{
				$where_order[] = "account_type = '".$_PARAM['account_type']."'";
			}
		}

		if($_PARAM['order_referer'] ){
			foreach($_PARAM['order_referer'] as $order_referer){
				if($order_referer == "all") break;
				if($order_referer == "pg"){
					$pgArr = array('inicis','lg','allat','kcp','kspay','paypal','eximbay');
					$where_referer[] = "order_referer in ('".implode("','",$pgArr)."')";
				}else{
					$where_referer[] = "order_referer = '".$order_referer."'";
				}
			}
		}

		//$str_where_order = " WHERE 1=1 ";
		if($where_order){
			$str_where_order .= " WHERE " . implode(' AND ',$where_order) ;
		}
		
		if($where_referer){
			if($str_where_order){
				$str_where_order .= " AND (".implode(' OR ',$where_referer).")";
			}else{
				$str_where_order .= " WHERE (".implode(' OR ',$where_referer).")";
			}
		}

		/**
		 * 동일한 쿼리를 위한 필드정의
		 * 차후 필드추가시 미정산테이블/월별정산테이블 전체테이블 주의 
				
		**/

		/**
		 * 미정산/통합매출테이블 
		 * 당월에만 노출
		**/
		if(!$this->account_fee_ar['pg']){//결제수수료방식에서는 제외
			if( $tb_act_ym >= date('Ym') ) {
				//$CalSalesSelectSql	= "SELECT 'cal_sales' as ac_type, ".str_replace("[tbname].","calsalestb.",$selectfild)." ";
				$CalSalesSelectSql	= "SELECT 'cal_sales' as ac_type, calsalestb.* ";
				$CalSalesFromSql		= "FROM  {$CalSalestableck} calsalestb ";
				$CalSalesWhereSql	= "WHERE substr(deposit_date,1,7) < '".date('Y-m')."' ";//당월데이타는 통합정산데이타 중복
				$CalSalesGroupSql	= "";
				if($_PARAM['orderby']){
					$CalSalesOrderSql	= "ORDER BY calsalestb." . $_PARAM['orderby'] . ' ' .$_PARAM['sort'];
				}else{
					$CalSalesOrderSql	= "ORDER BY calsalestb.deposit_date asc,calsalestb.status desc";
				}
				$CalSalesSql			= $CalSalesSelectSql . $CalSalesFromSql . $CalSalesWhereSql . $CalSalesGroupSql . $CalSalesOrderSql;
			}else{
				//미정산SQL
				//$CalSalesSelectSql	= "SELECT 'cal_sales' as ac_type, ".str_replace("[tbname].","caltb.",$selectfild)." ";
				$CalSalesSelectSql	= "SELECT 'cal_sales' as ac_type, caltb.* ";
				$CalSalesFromSql		= "FROM  {$caltableck} caltb ";
				$CalSalesWhereSql	= "WHERE status ='not-carryover'  ";
				$CalSalesGroupSql	= "";
				if($_PARAM['orderby']){
					$CalSalesOrderSql	= "ORDER BY caltb." . $_PARAM['orderby'] . ' ' .$_PARAM['sort'];
				}else{
					$CalSalesOrderSql	= "ORDER BY caltb.deposit_date asc,caltb.status desc";// limit 20
				}
				$CalSalesSql			= $CalSalesSelectSql . $CalSalesFromSql . $CalSalesWhereSql . $CalSalesGroupSql . $CalSalesOrderSql;
			}
		}

		$sort			= " order by deposit_date asc, seq asc";//order_seq asc, 
		if($this->account_fee_ar['pg']){//결제수수료방식에서는 제외 ({$CalSql}) union all ({$SalesSql})
			$query	= "SELECT if( caltb.status='overdraw', 'sales','cal') as ac_type, caltb.* 
						FROM {$caltableck} caltb
						{$str_where_order} 
						ORDER BY caltb.deposit_date asc,caltb.status desc
					";
		}else{
			if( $tb_act_ym >= date('Ym') && $accountConfirmDate > date('d') ) {
				$query	= "
						SELECT 
							k.*
						from 
						(
							SELECT if( caltb.status='overdraw', 'sales','cal') as ac_type, caltb.* 
							FROM {$caltableck} caltb
							ORDER BY caltb.deposit_date asc,caltb.status desc
						)  as k
						{$str_where_order} 
						{$sort}
						";
			}else{
				$query	= "
						SELECT 
							k.*
						from 
						(
							({$CalSalesSql})
							union all
							(
								SELECT if( caltb.status='overdraw', 'sales','cal') as ac_type, caltb.* 
								FROM {$caltableck} caltb
								ORDER BY caltb.deposit_date asc,caltb.status desc
							)
						)  as k
						{$str_where_order} 
						{$sort}
						";
			}
		}
		$result = $this->db->query($query);
		return $result;
	}

	/**
	* 정산리스트 > 입점사별 총 정산금액 계산
	**/
	public function get_account_all_seller( $_PARAM, $accountAllDate ) {
		if($_PARAM['acc_table']) $tb_act_ym	=	$_PARAM['acc_table'];
		if(!$tb_act_ym) $tb_act_ym	=	date('Ym');

		$accountAllCount = array();
		$accountAllCount['account1'][0] = 0;
		$accountAllCount['account2'][0] = 0;
		$accountAllCount['account2'][1] = 0;
		$accountAllCount['account4'][0] = 0;
		$accountAllCount['account4'][1] = 0;
		$accountAllCount['account4'][2] = 0;
		$accountAllCount['account4'][3] = 0;

		/**
		* 입점사정보 한번만 가져오기
		**/
		if($_PARAM['provider_seq']) {
			$data_provider = $this->providermodel->get_provider_one($_PARAM['provider_seq']);
			if(!$data_provider['calcu_count']) $data_provider['calcu_count'] = 1;
			$accountAllCount[$data_provider['provider_id']]['calcu_count'] = $data_provider['calcu_count'];
		}else{
			return $accountAllCount;
		}

		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
		//debug_var("table ".$caltableck);

		$where_order[] = "status in ('complete','carryover')";
		$where_order[] = "exp_ea > 0";
		//입점사검색
		if($_PARAM['provider_seq'] && $_PARAM['provider_seq'] != 'all' ){
			$where_order[] = "(provider_seq = '".$_PARAM['provider_seq']."' OR shipping_provider_seq = '".$_PARAM['provider_seq']."')";
		}

		//$str_where_order = " WHERE 1=1 ";
		if($where_order){
			$str_where_order .= " WHERE " . implode(' AND ',$where_order) ;
		}

		/**
		 * 동일한 쿼리를 위한 필드정의
		 * 차후 필드추가시 미정산테이블/월별정산테이블 전체테이블 주의 
				
		**/

		$query	= "
				SELECT confirm_date, commission_price, exp_ea, commission_price_rest, order_seq
				FROM {$caltableck}
				{$str_where_order} 
				ORDER BY deposit_date asc, seq asc
				";
		$result = $this->db->query($query);
		if($result) foreach($result->result_array() as $acinsdata){
			$acinsdata['out_commission_price']	= $acinsdata['commission_price']*$acinsdata['exp_ea']+($acinsdata['commission_price_rest']);
			// 정산 주기별 정산금액
			switch($data_provider['calcu_count']){
				case 2:
					if( ($acinsdata['confirm_date'] >= $accountAllDate['cal2'][0]['start']) && ($acinsdata['confirm_date'] <= $accountAllDate['cal2'][0]['end']) ){
						$accountAllCount['account2'][0] += $acinsdata['out_commission_price'];
					}elseif( ($acinsdata['confirm_date'] >= $accountAllDate['cal2'][1]['start']) && ($acinsdata['confirm_date'] <= $accountAllDate['cal2'][1]['end']) ){
						$accountAllCount['account2'][1] += $acinsdata['out_commission_price'];
					}
				break;
				case 4:
					if( ($acinsdata['confirm_date'] >= $accountAllDate['cal4'][0]['start']) && ($acinsdata['confirm_date'] <= $accountAllDate['cal4'][0]['end']) ){
						$accountAllCount['account4'][0] += $acinsdata['out_commission_price'];
					}elseif( ($acinsdata['confirm_date'] >= $accountAllDate['cal4'][1]['start']) && ($acinsdata['confirm_date'] <= $accountAllDate['cal4'][1]['end']) ){
						$accountAllCount['account4'][1] += $acinsdata['out_commission_price'];
					}elseif( ($acinsdata['confirm_date'] >= $accountAllDate['cal4'][2]['start']) && ($acinsdata['confirm_date'] <= $accountAllDate['cal4'][2]['end']) ){
						$accountAllCount['account4'][2] += $acinsdata['out_commission_price'];
					}elseif( ($acinsdata['confirm_date'] >= $accountAllDate['cal4'][3]['start']) && ($acinsdata['confirm_date'] <= $accountAllDate['cal4'][3]['end']) ){
						$accountAllCount['account4'][3] += $acinsdata['out_commission_price'];
					}
				break;
				default:
					$accountAllCount['account1'][0] += $acinsdata['out_commission_price'];
				break;
			}
		}
		return $accountAllCount;
	}


	/**
	* 통계 > 구매 통계 > 매출 > 월별
	**/
	public function get_sales_sales_monthly_stats( $_PARAM ) {
		//매출/정산 테이블 목록 가져오기
		$accountTableUse = config_load('account_table_use');

		$where_order[] = "caltb.status in ('overdraw','complete') ";
		if	($_PARAM['q_type'] == 'order'){
			$where_order[]	= "caltb.account_type not in ('refund','rollback') ";
		}else{
			$where_order[]	= "caltb.account_type in ('refund','rollback') ";
		}
		// 입점사
		if (!empty($_PARAM['provider_seq'])){
			$where_order[]	= "caltb.provider_seq = '".$_PARAM['provider_seq']."' ";
		}
		// 주문 타입
		if (is_array($_PARAM['sitetype']) && count($_PARAM['sitetype']) > 0){
			$where_order[]	= "o.sitetype in ('".implode("','",$_PARAM['sitetype'])."') ";
		}
		//$str_where_order = " WHERE 1=1 ";
		if($where_order){
			$str_where_order .= " WHERE " . implode(' AND ',$where_order) ;
		}
		
		$result = array();
		// 현재 월까지만 데이터 가져오도록 처리
		$nowMonth = date('m');
		for($i = 1; $i <= $nowMonth; $i++){
			$month = sprintf("%02d",$i);
			$tb_act_ym	=	$_PARAM['year'].$month;
			$accountTable = 'fm_account_calculate_'.$tb_act_ym;
			$accountYmUse = $accountTableUse[$accountTable];
			if(!$accountYmUse['use']){
				continue;
			}
			$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);

			/**
			* 매출테이블 
			**/
			if	($_PARAM['q_type'] == 'order'){
				$CalSalesSelectSqlK = "
							YEAR(k.deposit_date)		AS stats_year,
							MONTH(k.deposit_date)		AS stats_month,
							SUM(k.month_settleprice-k.sales_total-k.month_api_pg_sale)	AS month_settleprice_sum,
							SUM(k.month_settleprice)	AS month_month_settleprice_tmp_sum,
							SUM(k.sales_total)			AS month_sales_total_sum,
							SUM(k.month_api_pg_sale)	AS month_api_pg_sale_sum,
							SUM(IF(m_settleprice > 0,(k.m_settleprice-k.sales_total-k.month_api_pg_sale),0))		AS m_settleprice_sum,
							SUM(IF(p_settleprice > 0,(k.p_settleprice-k.sales_total-k.month_api_pg_sale),0))		AS p_settleprice_sum,
							SUM(IF(m_shipping_cost > 0,(k.m_shipping_cost-k.sales_total-k.month_api_pg_sale),0))		AS m_shipping_cost_sum,
							SUM(IF(p_shipping_cost > 0,(k.p_shipping_cost-k.sales_total-k.month_api_pg_sale),0))		AS p_shipping_cost_sum,
							SUM(k.month_enuri)			AS month_enuri_sum,
							SUM(k.m_enuri)				AS m_enuri_sum,
							SUM(k.p_enuri)				AS p_enuri_sum,
							SUM(k.month_emoney_use)		AS month_emoney_use_sum,
							SUM(k.m_emoney)				AS m_emoney_sum,
							SUM(k.p_emoney)				AS p_emoney_sum,
							SUM(k.month_cash_use)		AS month_cash_use_sum,
							SUM(k.m_cash)				AS m_cash_sum,
							SUM(k.p_cash)				AS p_cash_sum,
							SUM(k.month_npay_point_use)	AS month_npay_point_use_sum,
							SUM(k.month_count)			AS month_count_sum,
							SUM(IF(shipping_cost > 0,(k.shipping_cost-k.sales_total-k.month_api_pg_sale),0))		AS shipping_cost_sum,
							SUM(k.goods_shipping_cost)		AS goods_shipping_cost_sum,
							SUM(k.m_goods_shipping_cost)	AS m_goods_shipping_cost_sum,
							SUM(k.p_goods_shipping_cost)	AS p_goods_shipping_cost_sum,
							SUM(k.month_supply_price)		AS month_supply_price_sum,
							SUM(k.month_commission_price)	AS month_commission_price_sum,
							SUM(k.month_commission_price)	AS month_commission_price_sum_krw,
							SUM(IF(month_shipping_cost > 0,(k.month_shipping_cost-k.sales_total-k.month_api_pg_sale),0))			AS month_shipping_cost_sum,
							SUM(k.month_coupon_sale)			AS month_coupon_sale_sum,
							SUM(k.month_promotion_code_sale)	AS month_promotion_code_sale_sum,
							SUM(k.month_fblike_sale)		AS month_fblike_sale_sum,
							SUM(k.month_mobile_sale)		AS month_mobile_sale_sum,
							SUM(k.month_member_sale)		AS month_member_sale_sum,
							SUM(k.month_referer_sale)		AS month_referer_sale_sum,
							SUM(k.month_npay_sale_seller)	AS month_npay_sale_seller_sum,
							SUM(k.month_npay_sale_npay)		AS month_npay_sale_npay_sum,
							SUM(k.month_event_sale)			AS month_event_sale_sum,
							SUM(k.month_multi_sale)			AS month_multi_sale_sum,
							SUM(k.month_api_pg_sale)		AS month_api_pg_sale_sum,
							SUM(IFNULL(k.month_settleprice-k.sales_total-k.month_api_pg_sale,0)-IFNULL(IF(shipping_cost > 0,(k.shipping_cost-k.sales_total-k.month_api_pg_sale),0),0)-IFNULL(k.goods_shipping_cost,0))
													AS month_goods_price_sum
							";
			}else{
				$CalSalesSelectSqlK = "
							YEAR(k.regist_date)			AS stats_year,
							MONTH(k.regist_date)		AS stats_month,
							SUM(k.month_settleprice-k.sales_total-k.month_api_pg_sale) AS refund_price_total_sum,
							SUM(k.month_settleprice-k.sales_total-k.month_api_pg_sale) AS month_refund_price_total_sum,
							SUM(if(k.provider_seq = 1,(k.month_settleprice-k.sales_total-k.month_api_pg_sale),0))		AS month_m_refund_price_total_sum,
							SUM(if(k.provider_seq > 1,(k.month_settleprice-k.sales_total-k.month_api_pg_sale),0))		AS month_p_refund_price_total_sum,
							SUM((k.month_settleprice-k.sales_total-k.month_api_pg_sale))	AS month_refund_settle_sum,
							SUM(k.month_emoney_use)		AS month_refund_emoney_sum,
							SUM(k.month_cash_use)		AS month_refund_cash_sum,

							SUM(IF(k.account_type='refund',(k.month_settleprice-k.sales_total-k.month_api_pg_sale),0))		AS month_refund_price_sum_A,
							SUM(IF(k.account_type='refund',(k.month_settleprice-k.sales_total-k.month_api_pg_sale),0))		AS month_refund_price_sum,
							SUM(IF(k.account_type='refund',(IF(k.m_settleprice > 0,(k.m_settleprice-k.sales_total-k.month_api_pg_sale),0)+IF(k.m_shipping_cost > 0,(k.m_shipping_cost-k.sales_total-k.month_api_pg_sale),0)),0))		AS month_m_refund_price_sum,
							SUM(IF(k.account_type='refund',(IF(k.p_settleprice > 0,(k.p_settleprice-k.sales_total-k.month_api_pg_sale),0)+IF(k.p_shipping_cost > 0,(k.p_shipping_cost-k.sales_total-k.month_api_pg_sale),0)),0))		AS month_p_refund_price_sum,

							SUM(IF(k.account_type='rollback',(k.month_settleprice-k.sales_total-k.month_api_pg_sale),0))	AS month_rollback_price_sum,
							SUM(IF(k.account_type='rollback',(IF(k.m_settleprice > 0,(k.m_settleprice-k.sales_total-k.month_api_pg_sale),0)+IF(k.m_shipping_cost > 0,(k.m_shipping_cost-k.sales_total-k.month_api_pg_sale),0)),0))		AS month_m_rollback_price_sum,
							SUM(IF(k.account_type='rollback',(IF(k.p_settleprice > 0,(k.p_settleprice-k.sales_total-k.month_api_pg_sale),0)+IF(k.p_shipping_cost > 0,(k.p_shipping_cost-k.sales_total-k.month_api_pg_sale),0)),0))		AS month_p_rollback_price_sum,

							SUM(IF(k.account_type='refund',k.month_count,0))	AS month_refund_count_sum,
							SUM(IF(k.account_type='rollback',k.month_count,0))		AS month_rollback_count_sum,

							SUM(IF(k.account_type='refund',IFNULL(k.month_supply_price,0),0))	AS month_refund_supply_price_sum,
							SUM(IF(k.account_type='rollback',IFNULL(k.month_supply_price,0),0))	AS refund_rollback_supply_price_sum,

							SUM(IF(k.account_type='refund',IFNULL(k.month_commission_price,0),0))	AS month_refund_commission_price_sum,
							SUM(IF(k.account_type='refund',IFNULL(k.month_commission_price,0),0))	AS month_refund_commission_price_sum_krw,
							SUM(IF(k.account_type='rollback',IFNULL(k.month_commission_price,0),0))	AS refund_rollback_commission_price_sum,
							SUM(k.month_enuri)					AS month_refund_enuri_sum,
							SUM(k.month_emoney_use)				AS month_refund_emoney_use_sum,
							SUM(k.month_coupon_sale)			AS month_refund_coupon_sale_sum,
							SUM(k.month_promotion_code_sale)	AS month_refund_promotion_code_sale_sum,
							SUM(k.month_fblike_sale)			AS month_refund_fblike_sale_sum,
							SUM(k.month_mobile_sale)			AS month_refund_mobile_sale_sum,
							SUM(k.month_member_sale)			AS month_refund_member_sale_sum,
							SUM(k.month_referer_sale)			AS month_refund_referer_sale_sum,
							SUM(k.month_npay_sale_seller)		AS month_refund_npay_sale_seller_sum,
							SUM(k.month_npay_sale_npay)			AS month_refund_npay_sale_npay_sum,
							SUM(k.month_event_sale)				AS month_refund_event_sale_sum,
							SUM(k.month_multi_sale)				AS month_refund_multi_sale_sum,
							SUM(k.month_api_pg_sale)			AS month_refund_api_pg_sale_sum
							";
			}
			
			$CalSalesSelectSql = "SELECT
									caltb.seq,
									caltb.order_seq,
									caltb.regist_date,
									caltb.deposit_date,
									caltb.account_type,
									(caltb.price*caltb.ea) AS month_settleprice,
									caltb.provider_seq,
									IFNULL(
										(caltb.event_sale_unit*caltb.ea+caltb.event_sale_rest)
										+
										(caltb.multi_sale_unit*caltb.ea+caltb.multi_sale_rest)
										+
										(caltb.code_sale_unit*caltb.ea+caltb.code_sale_rest)
										+
										(caltb.member_sale_unit*caltb.ea+caltb.member_sale_rest)
										+
										(caltb.coupon_sale_unit*caltb.ea+caltb.coupon_sale_rest)
										+
										(caltb.fblike_sale_unit*caltb.ea+caltb.fblike_sale_rest)
										+
										(caltb.mobile_sale_unit*caltb.ea+caltb.mobile_sale_rest)
										+
										(caltb.referer_sale_unit*caltb.ea+caltb.referer_sale_rest)
										+
										(caltb.enuri_sale_unit*caltb.ea+caltb.enuri_sale_rest)
										+
										(caltb.emoney_sale_unit*caltb.ea+caltb.emoney_sale_rest)
									,0)
									AS sales_total,
									CASE caltb.order_referer
										WHEN 'storefarm' THEN ( (caltb.api_pg_sale_price-caltb.api_pg_support_price) + caltb.api_pg_support_price )
										WHEN 'open11st' THEN ( caltb.api_pg_sale_price + caltb.api_pg_support_price )
										WHEN 'coupang' THEN ( caltb.api_pg_sale_price + caltb.api_pg_support_price )
										ELSE 0
									end AS month_api_pg_sale,
									if(caltb.order_type <> 'shipping',if(caltb.provider_seq = 1,(caltb.price*caltb.ea),0),0) AS m_settleprice,
									if(caltb.order_type <> 'shipping',if(caltb.provider_seq > 1,(caltb.price*caltb.ea),0),0) AS p_settleprice,
									if(caltb.order_type = 'shipping',if(caltb.shipping_provider_seq = 1,(caltb.price),0),0) AS m_shipping_cost,
									if(caltb.order_type = 'shipping',if(caltb.shipping_provider_seq > 1,(caltb.price),0),0) AS p_shipping_cost,
									( (caltb.enuri_sale_unit*caltb.ea) + caltb.enuri_sale_rest ) AS month_enuri,
									if(caltb.provider_seq = 1,( (caltb.enuri_sale_unit*caltb.ea) + caltb.enuri_sale_rest ),0) AS m_enuri,
									if(caltb.provider_seq > 1,( (caltb.enuri_sale_unit*caltb.ea) + caltb.enuri_sale_rest ),0) AS p_enuri,
									( (caltb.emoney_sale_unit*caltb.ea) + caltb.emoney_sale_rest ) AS month_emoney_use,
									if(caltb.provider_seq = 1,( (caltb.emoney_sale_unit*caltb.ea) + caltb.emoney_sale_rest ),0) AS m_emoney,
									if(caltb.provider_seq > 1,( (caltb.emoney_sale_unit*caltb.ea) + caltb.emoney_sale_rest ),0) AS p_emoney,
									( (caltb.cash_sale_unit*caltb.ea) + caltb.cash_sale_rest ) AS month_cash_use,
									if(caltb.provider_seq = 1,( (caltb.cash_sale_unit*caltb.ea) + caltb.cash_sale_rest ),0) AS m_cash,
									if(caltb.provider_seq > 1,( (caltb.cash_sale_unit*caltb.ea) + caltb.cash_sale_rest ),0) AS p_cash,
									if(caltb.order_type = 'shipping',0,caltb.ea) AS month_count,
									if(caltb.order_type = 'shipping',caltb.price,0) AS shipping_cost,
									0 AS goods_shipping_cost,
									0 AS m_goods_shipping_cost,
									0 AS p_goods_shipping_cost,
									if(caltb.order_type = 'shipping',caltb.price,0) AS month_shipping_cost,
									( (caltb.coupon_sale_unit*caltb.ea) + caltb.coupon_sale_rest ) AS month_coupon_sale,
									( (caltb.code_sale_unit*caltb.ea) + caltb.code_sale_rest ) AS month_promotion_code_sale,
									( (caltb.fblike_sale_unit*caltb.ea) + caltb.fblike_sale_rest ) AS month_fblike_sale,
									( (caltb.mobile_sale_unit*caltb.ea) + caltb.mobile_sale_rest ) AS month_mobile_sale,
									( (caltb.member_sale_unit*caltb.ea) + caltb.member_sale_rest ) AS month_member_sale,
									( (caltb.referer_sale_unit*caltb.ea) + caltb.referer_sale_rest ) AS month_referer_sale,
									caltb.npay_point		AS month_npay_point_use,
									caltb.npay_sale_seller	AS month_npay_sale_seller,
									caltb.npay_sale_npay	AS month_npay_sale_npay,
									if(caltb.order_type = 'order',0,(caltb.supply_price*caltb.exp_ea)) AS month_supply_price,
									caltb.status,
									if(caltb.status in ('complete','carryover'),((IFNULL(caltb.commission_price,0)*IFNULL(caltb.exp_ea,0)) + IFNULL(caltb.commission_price_rest,0)),0 )	AS month_commission_price,
									( (caltb.event_sale_unit*caltb.ea) + caltb.event_sale_rest ) AS month_event_sale,
									( (caltb.multi_sale_unit*caltb.ea) + caltb.multi_sale_rest ) AS month_multi_sale
								";
			$CalSalesFromSql	= "FROM  {$caltableck} caltb inner join fm_order o on (o.order_seq = caltb.order_seq) ";
			$CalSalesWhereSql	= $str_where_order;
			$CalSalesGroupSql	= " ";
			$CalSalesOrderSql	= "ORDER BY caltb.deposit_date asc,caltb.status desc";// limit 20
			$CalSalesSql			= $CalSalesSelectSql . $CalSalesFromSql . $CalSalesWhereSql . $CalSalesGroupSql . $CalSalesOrderSql;
			$sql	= "
					SELECT 
						{$CalSalesSelectSqlK}
					FROM 
					(
						{$CalSalesSql}
					) AS k
					ORDER BY k.deposit_date asc
					";
//debug($sql);
			$query = $this->db->query($sql);
			$result_array = $query->result_array();
			$result[] = $result_array[0];
		}
		return $result;
	}


	/**
	* 통계 > 구매 통계 > 매출 > 일별
	**/
	public function get_sales_sales_daily_stats( $_PARAM ) {
		//매출/정산 테이블 목록 가져오기
		$accountTableUse = config_load('account_table_use');
		
		if($_PARAM['month']){
			$_PARAM['month'] = sprintf("%02d",$_PARAM['month']);
		}
		if($_PARAM['year'] && $_PARAM['month']) $tb_act_ym	=	$_PARAM['year'].$_PARAM['month'];
		if(!$tb_act_ym) $tb_act_ym	=	date('Ym');

		//매출/정산 테이블이 있는지 확인
		$accountTable = 'fm_account_calculate_'.$tb_act_ym;
		$accountYmUse = $accountTableUse[$accountTable];
		if(!$accountYmUse['use']){
			return false;
		}
		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);

		$where_order[] = "caltb.status in ('overdraw','complete') ";
		if	($_PARAM['q_type'] == 'order'){
			$where_order[]	= "caltb.account_type in ('order','return') ";
		}else{
			$where_order[]	= "caltb.account_type in ('refund','rollback') ";
		}
		// 입점사
		if (!empty($_PARAM['provider_seq'])){
			$where_order[]	= "caltb.provider_seq = '".$_PARAM['provider_seq']."' ";
		}
		// 주문 타입
		if (is_array($_PARAM['sitetype']) && count($_PARAM['sitetype']) > 0){
			$where_order[]	= "o.sitetype in ('".implode("','",$_PARAM['sitetype'])."') ";
		}
		//$str_where_order = " WHERE 1=1 ";
		if($where_order){
			$str_where_order .= " WHERE " . implode(' AND ',$where_order) ;
		}

		/**
		 * 매출테이블 
		**/
		if	($_PARAM['q_type'] == 'order'){
			$CalSalesSelectSqlK = "
						YEAR(k.deposit_date)			AS stats_year,
						MONTH(k.deposit_date)			AS stats_month,
						DAY(k.regist_date)				AS stats_day,
						SUM(k.day_settleprice)			AS day_settleprice_sum,
						SUM(k.day_enuri)				AS day_enuri_sum,
						SUM(k.day_emoney_use)			AS day_emoney_use_sum,
						SUM(k.day_cash_use)				AS day_cash_use_sum,
						SUM(k.day_count)				AS day_count_sum,
						SUM(k.day_shipping_cost)		AS day_shipping_cost_sum,
						SUM(k.day_ori_price)			AS day_ori_price_sum,
						SUM(k.day_supply_price)			AS day_supply_price_sum,
						SUM(k.day_coupon_sale)			AS day_coupon_sale_sum,
						SUM(k.day_promotion_code_sale)	AS day_promotion_code_sale_sum,
						SUM(k.day_fblike_sale)			AS day_fblike_sale_sum,
						SUM(k.day_mobile_sale)			AS day_mobile_sale_sum,
						SUM(k.day_member_sale)			AS day_member_sale_sum,
						SUM(k.day_referer_sale)			AS day_referer_sale_sum,
						SUM(k.day_event_sale)			AS day_event_sale_sum,
						SUM(k.day_multi_sale)			AS day_multi_sale_sum,
						SUM(k.api_pg_sale)				AS day_api_pg_sale_sum
						";
		}else{
			$CalSalesSelectSqlK = "
						YEAR(k.regist_date)		AS stats_year,
						MONTH(k.regist_date)	AS stats_month,
						DAY(k.regist_date)		AS stats_day,
						SUM(k.day_settleprice+k.day_emoney_use+k.day_cash_use)	AS day_refund_price_sum,
						IF(k.account_type='refund',SUM(k.day_count),0)			AS day_refund_count_sum_A,
						IF(k.account_type='rollback',SUM(k.day_count),0)		AS day_refund_count_sum_R,
						SUM(k.day_settleprice) 									AS refund_price_sum,
						SUM(k.day_cash_use)										AS refund_cash_sum,
						SUM(k.day_emoney_use)									AS refund_emoney_sum,
						SUM(IFNULL(k.day_supply_price,0))						AS day_refund_supply_price_sum,
						SUM(k.day_settleprice+k.day_emoney_use+k.day_cash_use)	AS day_refund_price_sum_total,
						IF(k.account_type='rollback',SUM(k.day_settleprice+k.day_emoney_use+k.day_cash_use),0)	AS day_rollback_price_sum,
						SUM(k.day_enuri)				AS day_refund_enuri_sum,
						SUM(k.day_emoney_use)			AS day_refund_emoney_use_sum,
						SUM(k.day_cash_use)				AS day_refund_cash_use_sum,
						SUM(k.day_coupon_sale)			AS day_refund_coupon_sale_sum,
						SUM(k.day_promotion_code_sale)	AS day_refund_promotion_code_sale_sum,
						SUM(k.day_fblike_sale)			AS day_refund_fblike_sale_sum,
						SUM(k.day_mobile_sale)			AS day_refund_mobile_sale_sum,
						SUM(k.day_member_sale)			AS day_refund_member_sale_sum,
						SUM(k.day_referer_sale)			AS day_refund_referer_sale_sum,
						SUM(k.day_event_sale)			AS day_refund_event_sale_sum,
						SUM(k.day_multi_sale)			AS day_refund_multi_sale_sum,
						SUM(k.api_pg_sale)				AS day_refund_api_pg_sale_sum
						";
		}
		
		$CalSalesSelectSql = "SELECT
								caltb.seq,
								caltb.order_seq,
								caltb.regist_date,
								caltb.deposit_date,
								caltb.account_type,
								(caltb.sales_unit_payprice*caltb.ea) AS day_settleprice,
								( (caltb.enuri_sale_unit*caltb.ea) + caltb.enuri_sale_rest ) AS day_enuri,
								( (caltb.emoney_sale_unit*caltb.ea) + caltb.emoney_sale_rest ) AS day_emoney_use,
								( (caltb.cash_sale_unit*caltb.ea) + caltb.cash_sale_rest ) AS day_cash_use,
								if(caltb.order_type = 'shipping',0,caltb.ea) AS day_count,
								if(caltb.order_type = 'shipping',caltb.price,0) AS day_shipping_cost,
								if(caltb.order_type = 'shipping',0,caltb.price) AS day_ori_price,
								(caltb.supply_price*caltb.ea) AS day_supply_price,
								( (caltb.coupon_sale_unit*caltb.ea) + caltb.coupon_sale_rest ) AS day_coupon_sale,
								( (caltb.code_sale_unit*caltb.ea) + caltb.code_sale_rest ) AS day_promotion_code_sale,
								( (caltb.fblike_sale_unit*caltb.ea) + caltb.fblike_sale_rest ) AS day_fblike_sale,
								( (caltb.mobile_sale_unit*caltb.ea) + caltb.mobile_sale_rest ) AS day_mobile_sale,
								( (caltb.member_sale_unit*caltb.ea) + caltb.member_sale_rest ) AS day_member_sale,
								( (caltb.referer_sale_unit*caltb.ea) + caltb.referer_sale_rest ) AS day_referer_sale,
								( (caltb.event_sale_unit*caltb.ea) + caltb.event_sale_rest ) AS day_event_sale,
								( (caltb.multi_sale_unit*caltb.ea) + caltb.multi_sale_rest ) AS day_multi_sale,
								CASE caltb.order_referer
									WHEN 'storefarm' THEN ( (api_pg_sale_price-api_pg_support_price) + api_pg_support_price )
									WHEN 'open11st' THEN ( api_pg_sale_price + api_pg_support_price )
									WHEN 'coupang' THEN ( api_pg_sale_price + api_pg_support_price )
									ELSE 0
								end AS api_pg_sale
							";
		$CalSalesFromSql	= "FROM  {$caltableck} caltb inner join fm_order o on (o.order_seq = caltb.order_seq) ";
		$CalSalesWhereSql	= $str_where_order;
		$CalSalesGroupSql	= " ";
		$CalSalesOrderSql	= "ORDER BY caltb.deposit_date asc,caltb.status desc";// limit 20
		$CalSalesSql			= $CalSalesSelectSql . $CalSalesFromSql . $CalSalesWhereSql . $CalSalesGroupSql . $CalSalesOrderSql;
		$query	= "
				SELECT 
					{$CalSalesSelectSqlK}
				FROM 
				(
					{$CalSalesSql}
				) AS k
				GROUP BY stats_day
				ORDER BY k.deposit_date asc
				";
		$result = $this->db->query($query);
		return $result;
	}

	/**
	* 통계 > 구매 통계 > 매출 > 시간별
	* 입점사 페이지
	**/
	public function get_goods_sales_hour_stats($params){
		if($params) foreach($params as $k => $v){$$k	= $v;	}
		$wheres = array();
		$wheres[] = "a.deposit_yn='y'";
		$wheres[] = "year(a.deposit_date)='".$year."'";
		if(!empty($month)) $wheres[] = "month(a.deposit_date)='".$month."'";
		if(is_array($sitetype) && count($sitetype) > 0) $wheres[] = "a.sitetype in ('".implode("','",$sitetype)."')";
		if(!empty($provider_seq)) $wheres[] = "c.provider_seq = '".$provider_seq."'";
		$query = "
			select
				a.order_seq as order_seq
				,year(a.deposit_date) as stats_year
				,month(a.deposit_date) as stats_month
				,hour(a.deposit_date) as stats_hour
				,day(a.deposit_date) as stats_day
				,sum(a.settleprice) as month_settleprice_sum
				,count(*) as month_count_sum
			from fm_order as a
			left join fm_order_item as c on a.order_seq = c.order_seq
			where ".implode(" and ", $wheres)."
			group by stats_hour
		";
		return $this->db->query($query);
	}

		
	//정산리스트 - 업체별 리스트 
	public function get_seller_stats_query( $_PARAM ) {
		if($_PARAM['acc_table']) $tb_act_ym	=	$_PARAM['acc_table'];
		if(!$tb_act_ym) $tb_act_ym	=	date('Ym');

		$data = array();
		//통합정산SQL
		if( $tb_act_ym >= date('Ym') ) {//당일이면 통합정산 당월데이타 기준으로 추출

			// 정산주기별 날짜 기본값 생성 - start
			$accountAllDate = array();
			$accountAllYearMon = substr($tb_act_ym,0,4)."-".substr($tb_act_ym,4,2);
			// 정산주기 1회
			$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
			$accountAllDate['cal1'][0]['start']	= $begin->format('Y-m-d H:i:s');
			$accountAllDate['cal1'][0]['end']	= $begin->format('Y-m-t 23:59:59');
			// 정산주기 2회
			$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
			$accountAllDate['cal2'][0]['start']	= $begin->format('Y-m-d H:i:s');
			$begin->modify('+14 day');
			$accountAllDate['cal2'][0]['end']	= $begin->format('Y-m-d 23:59:59');
			$begin->modify('+1 day');
			$accountAllDate['cal2'][1]['start']	= $begin->format('Y-m-d H:i:s');
			$accountAllDate['cal2'][1]['end']	= $begin->format('Y-m-t 23:59:59');
			// 정산주기 4회
			$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
			$accountAllDate['cal4'][0]['start']	= $begin->format('Y-m-d H:i:s');
			$begin->modify('+6 day');
			$accountAllDate['cal4'][0]['end']	= $begin->format('Y-m-d 23:59:59');
			$begin->modify('+1 day');
			$accountAllDate['cal4'][1]['start']	= $begin->format('Y-m-d H:i:s');
			$begin->modify('+6 day');
			$accountAllDate['cal4'][1]['end']	= $begin->format('Y-m-d 23:59:59');
			$begin->modify('+1 day');
			$accountAllDate['cal4'][2]['start']	= $begin->format('Y-m-d H:i:s');
			$begin->modify('+6 day');
			$accountAllDate['cal4'][2]['end']	= $begin->format('Y-m-d 23:59:59');
			$begin->modify('+1 day');
			$accountAllDate['cal4'][3]['start']	= $begin->format('Y-m-d H:i:s');
			$accountAllDate['cal4'][3]['end']	= $begin->format('Y-m-t 23:59:59');
			// 정산주기별 날짜 기본값 생성 - end

			$providerList = $this->providermodel->provider_list_sort($_PARAM);
			$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
			for($i=0;$i < count($providerList);$i++){
				$providerSeq = $providerList[$i]['no'];
				$providerId = $providerList[$i]['provider_id'];
				$providerName = $providerList[$i]['provider_name'];
				$calcuCount = $providerList[$i]['calcu_count'];
				$whereOrder = array();
				$returnItemTmp = array();
				$strWhereOrder = "";
				if($providerSeq){
					$whereOrder[] = "caltb.provider_seq = '".$providerSeq."'";
				}
	
				if($whereOrder){
					$strWhereOrder .= " AND " . implode(' AND ',$whereOrder) ;
				}
				$CalSelectSql	= acc_seller_stats_query_str();//PG수수료구문과 소스분리
				$CalFromSql		= " FROM {$caltableck} caltb ";
				$CalWhereSql	= "WHERE caltb.status in ('complete','carryover') and (caltb.provider_seq!=1 and caltb.shipping_provider_seq !=1 ) ".$strWhereOrder;
									//기본입점사별 통계 확정-전월(carryover)/확정-당월(complete)만 수집
									// or (caltb.provider_seq !=1 and  shipping_provider_seq = 1) 본사추가시사용하세요
				$CalGroupSql	= " ";
				$CalOrderSql	= "ORDER BY caltb.deposit_date asc,caltb.status desc";
				$CalSql			= $CalSelectSql . $CalFromSql . $CalWhereSql . $CalGroupSql . $CalOrderSql;

				$query = $this->db->query($CalSql);
				if($query && $query->num_rows()) {
					// 초기화
					switch($calcuCount){
						case 2:
							$returnItemTmp['acount2'][0]['sum_ea']					= 0;
							$returnItemTmp['acount2'][0]['sum_price']				= 0;
							$returnItemTmp['acount2'][0]['sum_commission_price']	= 0;
							$returnItemTmp['acount2'][0]['sum_feeprice']			= 0;
							$returnItemTmp['acount2'][0]['sum_sales_price']		    = 0;
							$returnItemTmp['acount2'][1]['sum_ea']					= 0;
							$returnItemTmp['acount2'][1]['sum_price']				= 0;
							$returnItemTmp['acount2'][1]['sum_commission_price']	= 0;
							$returnItemTmp['acount2'][1]['sum_feeprice']			= 0;
							$returnItemTmp['acount2'][1]['sum_sales_price']		    = 0;
						break;
						case 4:
							$returnItemTmp['acount4'][0]['sum_ea']					= 0;
							$returnItemTmp['acount4'][0]['sum_price']				= 0;
							$returnItemTmp['acount4'][0]['sum_commission_price']	= 0;
							$returnItemTmp['acount4'][0]['sum_feeprice']			= 0;
							$returnItemTmp['acount4'][0]['sum_sales_price']		    = 0;
							$returnItemTmp['acount4'][1]['sum_ea']					= 0;
							$returnItemTmp['acount4'][1]['sum_price']				= 0;
							$returnItemTmp['acount4'][1]['sum_commission_price']	= 0;
							$returnItemTmp['acount4'][1]['sum_feeprice']			= 0;
							$returnItemTmp['acount4'][1]['sum_sales_price']		    = 0;
							$returnItemTmp['acount4'][2]['sum_ea']					= 0;
							$returnItemTmp['acount4'][2]['sum_price']				= 0;
							$returnItemTmp['acount4'][2]['sum_commission_price']	= 0;
							$returnItemTmp['acount4'][2]['sum_feeprice']			= 0;
							$returnItemTmp['acount4'][2]['sum_sales_price']		    = 0;
							$returnItemTmp['acount4'][3]['sum_ea']					= 0;
							$returnItemTmp['acount4'][3]['sum_price']				= 0;
							$returnItemTmp['acount4'][3]['sum_commission_price']	= 0;
							$returnItemTmp['acount4'][3]['sum_feeprice']			= 0;
							$returnItemTmp['acount4'][3]['sum_sales_price']		    = 0;
						break;
						default:
							$returnItemTmp['acount1'][0]['sum_ea']					= 0;
							$returnItemTmp['acount1'][0]['sum_price']				= 0;
							$returnItemTmp['acount1'][0]['sum_commission_price']	= 0;
							$returnItemTmp['acount1'][0]['sum_feeprice']			= 0;
							$returnItemTmp['acount1'][0]['sum_sales_price']		    = 0;
						break;
					}
					foreach($query->result_array() as $resData){
						if($resData['ea'] == 0 && $resData['price'] > 0){
							$resData['ea'] = 1;
						}
						if($resData['refund_ea'] == 0 && $resData['refund_price'] > 0){
							$resData['refund_ea'] = 1;
						}

						$resData['refund_price'] = $resData['refund_price'] - $resData['refund_sales_provider_total'] - $resData['refund_pg_sale_price'] - $resData['refund_cash_use'];
						$resData['price'] = $resData['price'] - $resData['sales_provider_total'] - $resData['pg_sale_price'] - $resData['cash_use'];

						// 정산 주기별 금액 누적
						switch($calcuCount){
							case 2:
								if( ($resData['confirm_date'] >= $accountAllDate['cal2'][0]['start']) && ($resData['confirm_date'] <= $accountAllDate['cal2'][0]['end']) ){
									$returnItemTmp['acount2'][0]['sum_ea']					+= ($resData['ea']					- $resData['refund_ea']);
									$returnItemTmp['acount2'][0]['sum_price']				+= ($resData['price']				- $resData['refund_price']);
									$returnItemTmp['acount2'][0]['sum_commission_price']	+= ($resData['commission_price']	- $resData['refund_commission_price']);
									$returnItemTmp['acount2'][0]['sum_feeprice']			+= ($resData['feeprice']			- $resData['refund_feeprice']);
									$returnItemTmp['acount2'][0]['sum_sales_price']			+= ($resData['sales_price']			- $resData['refund_sales_price']);
								}elseif( ($resData['confirm_date'] >= $accountAllDate['cal2'][1]['start']) && ($resData['confirm_date'] <= $accountAllDate['cal2'][1]['end']) ){
									$returnItemTmp['acount2'][1]['sum_ea']					+= ($resData['ea']					- $resData['refund_ea']);
									$returnItemTmp['acount2'][1]['sum_price']				+= ($resData['price']				- $resData['refund_price']);
									$returnItemTmp['acount2'][1]['sum_commission_price']	+= ($resData['commission_price']	- $resData['refund_commission_price']);
									$returnItemTmp['acount2'][1]['sum_feeprice']			+= ($resData['feeprice']			- $resData['refund_feeprice']);
									$returnItemTmp['acount2'][1]['sum_sales_price']			+= ($resData['sales_price']			- $resData['refund_sales_price']);
								}
							break;
							case 4:
								if( ($resData['confirm_date'] >= $accountAllDate['cal4'][0]['start']) && ($resData['confirm_date'] <= $accountAllDate['cal4'][0]['end']) ){
									$returnItemTmp['acount4'][0]['sum_ea']					+= ($resData['ea']					- $resData['refund_ea']);
									$returnItemTmp['acount4'][0]['sum_price']				+= ($resData['price']				- $resData['refund_price']);
									$returnItemTmp['acount4'][0]['sum_commission_price']	+= ($resData['commission_price']	- $resData['refund_commission_price']);
									$returnItemTmp['acount4'][0]['sum_feeprice']			+= ($resData['feeprice']			- $resData['refund_feeprice']);
									$returnItemTmp['acount4'][0]['sum_sales_price']			+= ($resData['sales_price']			- $resData['refund_sales_price']);
								}elseif( ($resData['confirm_date'] >= $accountAllDate['cal4'][1]['start']) && ($resData['confirm_date'] <= $accountAllDate['cal4'][1]['end']) ){
									$returnItemTmp['acount4'][1]['sum_ea']					+= ($resData['ea']					- $resData['refund_ea']);
									$returnItemTmp['acount4'][1]['sum_price']				+= ($resData['price']				- $resData['refund_price']);
									$returnItemTmp['acount4'][1]['sum_commission_price']	+= ($resData['commission_price']	- $resData['refund_commission_price']);
									$returnItemTmp['acount4'][1]['sum_feeprice']			+= ($resData['feeprice']			- $resData['refund_feeprice']);
									$returnItemTmp['acount4'][1]['sum_sales_price']			+= ($resData['sales_price']			- $resData['refund_sales_price']);
								}elseif( ($resData['confirm_date'] >= $accountAllDate['cal4'][2]['start']) && ($resData['confirm_date'] <= $accountAllDate['cal4'][2]['end']) ){
									$returnItemTmp['acount4'][2]['sum_ea']					+= ($resData['ea']					- $resData['refund_ea']);
									$returnItemTmp['acount4'][2]['sum_price']				+= ($resData['price']				- $resData['refund_price']);
									$returnItemTmp['acount4'][2]['sum_commission_price']	+= ($resData['commission_price']	- $resData['refund_commission_price']);
									$returnItemTmp['acount4'][2]['sum_feeprice']			+= ($resData['feeprice']			- $resData['refund_feeprice']);
									$returnItemTmp['acount4'][2]['sum_sales_price']			+= ($resData['sales_price']			- $resData['refund_sales_price']);
								}elseif( ($resData['confirm_date'] >= $accountAllDate['cal4'][3]['start']) && ($resData['confirm_date'] <= $accountAllDate['cal4'][3]['end']) ){
									$returnItemTmp['acount4'][3]['sum_ea']					+= ($resData['ea']					- $resData['refund_ea']);
									$returnItemTmp['acount4'][3]['sum_price']				+= ($resData['price']				- $resData['refund_price']);
									$returnItemTmp['acount4'][3]['sum_commission_price']	+= ($resData['commission_price']	- $resData['refund_commission_price']);
									$returnItemTmp['acount4'][3]['sum_feeprice']			+= ($resData['feeprice']			- $resData['refund_feeprice']);
									$returnItemTmp['acount4'][3]['sum_sales_price']			+= ($resData['sales_price']			- $resData['refund_sales_price']);
								}
							break;
							default:
								$returnItemTmp['acount1'][0]['sum_ea']					+= ($resData['ea']					- $resData['refund_ea']);
								$returnItemTmp['acount1'][0]['sum_price']				+= ($resData['price']				- $resData['refund_price']);
								$returnItemTmp['acount1'][0]['sum_commission_price']	+= ($resData['commission_price']	- $resData['refund_commission_price']);
								$returnItemTmp['acount1'][0]['sum_feeprice']			+= ($resData['feeprice']			- $resData['refund_feeprice']);
								$returnItemTmp['acount1'][0]['sum_sales_price']			+= ($resData['sales_price']			- $resData['refund_sales_price']);
							break;
						}
					}
					$dataTmp['provider_seq']	= $providerSeq;
					$dataTmp['provider_id']		= $providerId;
					$dataTmp['provider_name']	= $providerName;
					$dataTmp['period_type']		= $calcuCount;
					foreach($returnItemTmp['acount'.$calcuCount] as $key => $val){
						$dataTmp['period_count']		= $key;
						$dataTmp['sum_ea']				= $val['sum_ea'];
						$dataTmp['sum_price']			= $val['sum_price'];
						$dataTmp['sum_commission_price']= $val['sum_commission_price'];
						$dataTmp['sum_feeprice']		= $val['sum_feeprice'];
						$dataTmp['sum_sales_price']		= $val['sum_sales_price'];
						$data[] = $dataTmp;
					}
				}
			}
		}else{//이전달이면 해당통계정산데이타 기준으로 처리
			if($_PARAM['provider_seq'] && $_PARAM['provider_seq']!='all' ){
				$where_order[] = "caltb.provider_seq = '".$_PARAM['provider_seq']."'";
			}
	
			if($_PARAM['pay_period'] && $_PARAM['pay_period']!='all'){
				$where_order[] = "p.calcu_count = '".$_PARAM['pay_period']."'";
			}
	
			if($where_order){
				$str_where_order .= " AND " . implode(' AND ',$where_order) ;
			}
	
			if($where){
				$str_where_order .= " AND " .implode(' AND ',$where);
			}
			$CalSelectSql	= "SELECT
								p.provider_seq,
								p.provider_id,
								p.provider_name,
								caltb.seq,
								caltb.acc_date,
								caltb.acc_tax_type,
								caltb.acc_tax_date,
								caltb.acc_pay_type,
								caltb.acc_pay_date,
								caltb.sum_ea,
								caltb.sum_price,
								caltb.sum_feeprice,
								caltb.sum_sales_price,
								caltb.sum_commission_price,
								caltb.period_type,
								caltb.period_count,
								caltb.regist_date,
								caltb.up_date
								";
			$CalFromSql		= " FROM {$this->tb_seller_stats} caltb LEFT JOIN fm_provider as p on caltb.provider_seq = p.provider_seq ";
			$CalWhereSql	= " WHERE caltb.provider_seq!=1 and caltb.acc_date = '{$tb_act_ym}' ".$str_where_order;
			$CalGroupSql	= "";
			$CalOrderSql	= " ORDER BY caltb.provider_seq asc, period_count asc ";
	
			$CalSql			= $CalSelectSql . $CalFromSql . $CalWhereSql . $CalGroupSql . $CalOrderSql;
			$result = $this->db->query($CalSql);
			if($result) $data	= $result->result_array();
		}
		return $data;
	}
	
	/**
	* 결제수수료 임시용 실시간 정산데이타
	**/
	public function get_order_catalog_query( $_PARAM = array('list') ){

		$page		= (trim($_PARAM['page'])) ? trim($_PARAM['page']) : 1;
		$nperpage	= (trim($_PARAM['nperpage'])) ? trim($_PARAM['nperpage']) : 20;
		$limit_s	= ($page - 1) * $nperpage;
		$limit_e	= $nperpage;

		$record = "";

		//유입매체
		$sitemarketplaceloop = sitemarketplace($_PARAM['sitemarketplace'], 'image', 'array');

		if($_PARAM['header_search_keyword']) {
			$_PARAM['keyword'] = $_PARAM['header_search_keyword'];
			/*
			$_PARAM['regist_date'][0] = date('Y-m-d',strtotime("-1 month"));
			$_PARAM['regist_date'][1] = date('Y-m-d');
			*/
		}

		### 2012-08-10
		if($_PARAM['mode']=='bank'){
			$_PARAM['regist_date'][0] = date("Y-m-d", mktime(0,0,0,date("m")-1, date("d"), date("Y")));
			$_PARAM['regist_date'][1] = date('Y-m-d');
			$_PARAM['chk_step'][15] = 1;
			$where_order[] = " ord.settleprice >= '".$_PARAM['sprice']."' ";
			$where_order[] = " ord.settleprice <= '".$_PARAM['eprice']."' ";
		}
		
		if( $_PARAM['conf_regist_date'] ){
			if($_PARAM['conf_regist_date'][0]){
				$where_order[] = " exp.confirm_date >= '".$_PARAM['conf_regist_date'][0]." 00:00:00'";
			}
			if($_PARAM['conf_regist_date'][1]){
				$where_order[] = " exp.confirm_date <= '".$_PARAM['conf_regist_date'][1]." 23:59:59'";
			}
			$confirmjoin = " LEFT JOIN fm_goods_export exp ON exp.order_seq=ord.order_seq
							LEFT JOIN fm_goods_export_item item on exp.export_code = item.export_code
							";
			$confirmselect = " if(exp.bundle_export_code REGEXP '^B', exp.bundle_export_code, exp.export_code) as group_export_code,";
			$confirmgroupby = " group by group_export_code";
		}

		// 검색어
		if( $_PARAM['keyword'] ){
			if($_PARAM['body_order_search_type']) $_PARAM['keyword_type'] = $_PARAM['body_order_search_type'];
			$keyword_type = preg_replace("/[^a-z_]/i","",trim($_PARAM['keyword_type']));
			$keyword = str_replace("'","\'",trim($_PARAM['keyword']));
			if	($keyword_type == 'all')	$keyword_type	= '';

			if($keyword_type){
				$arr_field = array(
					'order_seq' => 'ord.order_seq',
					'npay_order_id' => 'ord.npay_order_id',
					'order_user_name' => 'ord.order_user_name',
					'depositor' => 'ord.depositor',
					'userid' => 'mem.userid',
					'order_cellphone' => 'ord.order_cellphone',
					'order_email' => 'ord.order_email'
				);

				if($keyword_type == 'recipient_user_name'){
					$where[] = "
						EXISTS (
							SELECT order_seq FROM fm_order_shipping WHERE order_seq = ord.order_seq and (recipient_user_name LIKE '%" . $keyword . "%')
						)					
					";
				}else{
					$where[] = $arr_field[$keyword_type]." = '" . $keyword . "'";
				}
			// 검색어가 주문번호 일 경우
			}/*else if( preg_match('/^([0-9]{13,19})$/',$keyword)  && (strlen($keyword) == 19 || strlen($keyword) == 13)  ){
				$where[] = "ord.order_seq = '" . $keyword . "'";

			// 검색어가 출고번호 일 경우
			}*/else if(preg_match('/^D([0-9]{14})$/',$keyword)){
				$where[] = "ord.order_seq = (SELECT order_seq FROM fm_goods_export WHERE export_code = '" . $keyword . "')";
			// 검색어가 반품번호 일 경우
			}else if(preg_match('/^R([0-9]{12})$/',$keyword)){
				$where[] = "ord.order_seq = (SELECT order_seq FROM fm_order_return WHERE return_code = '" . $keyword . "')";
			// 검색어가 환불번호 일 경우
			}else if(preg_match('/^C([0-9]{12})$/',$keyword)){
				$where[] = "ord.order_seq = (SELECT order_seq FROM fm_order_refund WHERE refund_code = '" . $keyword . "')";
			}else{

				if(preg_match('/^([0-9]+)$/',$keyword)){
					$add_goodsseq_where = " OR goods_seq = '" . $keyword . "' ";
				}else{
					$add_goodsseq_where = "";
				}

				$where[] = "
				(
					ord.order_seq = '" . $keyword . "' OR
					ord.npay_order_id like '%" . $keyword . "%' OR
					mem.user_name like '%" . $keyword . "%' OR
					bus.bname like '%" . $keyword . "%' OR
					order_user_name  like '%" . $keyword . "%' OR
					depositor like '%" . $keyword . "%' OR
					order_email like '%" . $keyword . "%' OR
					order_phone like '%" . $keyword . "%' OR
					order_cellphone like '%" . $keyword . "%' OR
					userid like '%" . $keyword . "%' OR
					recipient_phone LIKE '%" . $keyword . "%' OR
					recipient_cellphone LIKE '%" . $keyword . "%' OR
					recipient_user_name LIKE '%" . $keyword . "%' OR
					ifnull(linkage_mall_order_id,'') LIKE '%" . $keyword . "%' OR
					ifnull(npay_order_id,'') LIKE '%" . $keyword . "%' OR
					EXISTS (
						SELECT
							order_seq
						FROM fm_order_item WHERE order_seq = ord.order_seq and (
							goods_name LIKE '%" . $keyword . "%' OR
							goods_code LIKE '%" . $keyword . "%'
							" . $add_goodsseq_where . "
							)
					) OR
					EXISTS (
						SELECT order_seq FROM fm_goods_export WHERE order_seq = ord.order_seq and (
							delivery_number LIKE '%" . $keyword . "%' OR
							international_delivery_no LIKE '%" . $keyword . "%' OR
							recipient_user_name LIKE '%" . $keyword . "%')
					)
				)
				";
			}

		}


		// 주문일 
		$date_field = $_PARAM['date_field'] ? $_PARAM['date_field'] : 'regist_date';
		if( $date_field == 'confirm_date' ) {//구매확정
			if($_PARAM['regist_date'][0]){
				$where_order[] = "exp.confirm_date >= '".$_PARAM['regist_date'][0]." 00:00:00'";
			}
			if($_PARAM['regist_date'][1]){
				$where_order[] = "exp.confirm_date <= '".$_PARAM['regist_date'][1]." 24:00:00'";
			}
		}else{
			if($_PARAM['regist_date'][0]){
				$where_order[] = "ord.".$date_field." >= '".$_PARAM['regist_date'][0]." 00:00:00'";
			}
			if($_PARAM['regist_date'][1]){
				$where_order[] = "ord.".$date_field." <= '".$_PARAM['regist_date'][1]." 24:00:00'";
			}
		}

		// 주문상태
		if( defined('__SELLERADMIN__') === true ){//입점사
			
			// 주문일
			if($_PARAM['regist_date'][0]){
				$addFroms_where_ands = " and opt.order_seq >= '".str_replace("-","",$_PARAM['regist_date'][0])."00000000000'";
			}
			if($_PARAM['regist_date'][1]){
				$addFroms_where_ande = " and opt.order_seq <= '".str_replace("-","",$_PARAM['regist_date'][1])."24000000000'";
			}
			$addFroms			= "(
					SELECT
						IF( opt.step > 35 &&
							 opt.step < 85 &&
							 opt.step <> sub.step
							 ,opt.step - 5
							 ,opt.step
						) as step,
						opt.order_seq	AS order_seq,
						opt.item_seq	AS item_seq 
					FROM
						fm_order_item_option opt
					LEFT JOIN
						 fm_order_item_suboption sub
					ON
						opt.item_option_seq = sub.item_option_seq and sub.step > 15
					WHERE
						opt.step > 15 AND opt.provider_seq = '{$this->session->userdata['provider']['provider_seq']}'
					GROUP BY
						opt.order_seq, opt.step
				) as sord, ";

			$addSelects			= " sord.step as step, ";
			$where_order[]		= " sord.order_seq = ord.order_seq ";
			$where_order[]		= " ord.step >= 25 ";
			$where_order[]		= " ord.step <= 85 ";
			if( $_PARAM['chk_step'] ){
				$step_arr		= array_keys($_PARAM['chk_step']);
				$step_arr_join = implode("', '", $step_arr);

				// $where_order[]		= " ( sord.step in ('".$step_arr_join."') OR sord.item_seq in (select item_seq from fm_order_item_suboption where step in ('".$step_arr_join."') and order_seq = ord.order_seq ) )";

				// $where_order[]	= "( ord.order_seq in (select order_seq from fm_order_item_option where provider_seq = '".$this->session->userdata['provider']['provider_seq']."' and step in ('".$step_arr_join."') ) OR ord.order_seq in (select order_seq from fm_order_item_suboption where step in ('".$step_arr_join."') ) )";

				$where_order[]	= "
				(
					ord.order_seq in
					(
						select order_seq from fm_order_item_option where step in ('".implode("', '", $step_arr)."') and item_seq in (select item_seq from fm_order_item where provider_seq = '".$this->session->userdata['provider']['provider_seq']."')
					)
					OR ord.order_seq in
					(
						select order_seq from fm_order_item_suboption where step in ('".implode("', '", $step_arr)."')
						 and item_seq in (select item_seq from fm_order_item where provider_seq = '".$this->session->userdata['provider']['provider_seq']."')
					)
				)";
			}
		}else{
			if( $_PARAM['chk_step'] ){
				unset($arr);
				foreach($_PARAM['chk_step'] as $key => $data){
					$arr[] = "ord.step = '".$key."'";
					if( $key == 25 ) $settle_yn = 'y';
					//if( $key == 99 ) $arr[] = "ord.step = '0'";
				}
				$where_order[] = "(".implode(' OR ',$arr).")";
			}
		}

		if($_PARAM['member_seq']){
			$where_order[] = "ord.member_seq = '".$_PARAM['member_seq']."'";
		}


		if($_PARAM['order_seq'] && !$_PARAM['ajaxCall']){
			if(strstr($_PARAM['order_seq'],",")){
				$order_seq_ar = explode(",",$_PARAM['order_seq']);
				$order_seq_ar = @array_unique($order_seq_ar);
				
				foreach($order_seq_ar as $key => $data){
					$seq_arr[] = " ( ord.order_seq = '".$data."' OR ifnull(ord.linkage_mall_order_id,'') LIKE '%" . $data . "%' OR ifnull(ord.npay_order_id,'') LIKE '%" . $data . "%' OR ifnull(ord.pg_transaction_number,'') LIKE '%" . $data . "%' )";
				}
				$where_order[] = "(".implode(' OR ',$seq_arr).")";
			}else{
				$where_order[] = " ( ord.order_seq = '".$_PARAM['order_seq']."' OR ifnull(ord.linkage_mall_order_id,'') LIKE '%" . $_PARAM['order_seq'] . "%' OR ifnull(ord.npay_order_id,'') LIKE '%" . $_PARAM['order_seq'] . "%'  OR ifnull(ord.pg_transaction_number,'') LIKE '%" . $_PARAM['order_seq'] . "%' ) ";
			}
		}

		//상품에서 조회
		if($_PARAM['goods_seq']){
			$goods_seq = str_replace("'","\'",$_PARAM['goods_seq']);
			$_PARAM['regist_date'][0] = date('Y-m-d',strtotime("-1 month"));
			$_PARAM['regist_date'][1] = date('Y-m-d');
			$_PARAM['chk_step'][75] = 1;
			$arr[] = "ord.step = '75'";
			$where_order[] = "(".implode(' OR ',$arr).")";
			$goods_seq_field = "";
			$goodsviewjoin = " LEFT JOIN fm_order_item orditm ON orditm.order_seq=ord.order_seq ";
			$where_order[]  = " orditm.goods_seq = '".$goods_seq."' ";

		}else{
			$goodsviewjoin = "";
			$goods_seq_field = "";
		}

		// 결제수단
		if( $_PARAM['payment'] ){
			unset($arr);
			foreach($_PARAM['payment'] as $key => $data){

				if(strstr($key,"npay")){
					$payment_tmp	= explode("_",$key);
					$key			= $payment_tmp[1];
					$arr[] = "(ord.pg = 'npay' and ord.payment = '".$key."')";
				}elseif( strstr($key,"naverstorefarm") || strstr($key,"open11st") || strstr($key,"coupang") ){
					$payment_tmp	= explode("_",$key);
					$linkage_mall_code	= $payment_tmp[0];
					$key				= $payment_tmp[1];
					$arr[] = "(ord.linkage_mall_code like '%".$linkage_mall_code."%')";// and ord.payment = '".$key."'
				}else{
					// 카카오페이 검색방식 변경 :: 2015-02-26 lwh
					if( $key == 'naverstorefarm' || $key == 'open11st' || $key == 'coupang' ){
						$arr[] = "ord.linkage_mall_code like '%".$key."%'";
					}elseif( $key == 'kakaopay' ){
						$arr[] = "ord.pg = '".$key."'";
					} else if ( $key == 'card' ){	//카카오 카드결제와 구분
						$arr[] = "(ord.payment = '".$key."' and ord.pg is NULL)";
					} else{
						$arr[] = "(ord.pg is NULL && ord.payment = '".$key."')";
					}
					if( in_array($key,array('virtual','account')) ){
						$arr[] = "(ord.pg is NULL && ord.payment = 'escrow_".$key."')";
					}
				}

			}

			$where_order[] = "(".implode(' OR ',$arr).")";

		}

		// 주문유형
		if( $_PARAM['ordertype'] ){
			unset($arr);
			foreach($_PARAM['ordertype'] as $key => $data){

				if($key == "personal"){
					$arr[] = " (person_seq is not null and person_seq <> '') ";
				}
				if($key == "admin"){
					$arr[] = " (admin_order is not null and admin_order <> '') ";
				}
				if($key == "change"){
					$arr[] = " (orign_order_seq is not null and orign_order_seq <> '') ";
				}
			}
			$where[] = "(".implode(' OR ',$arr).")";
		}

		// 주문상품
		if( $_PARAM['goodstype'] ){
			unset($arr);
			foreach($_PARAM['goodstype'] as $key => $data){
				if($key == "gift"){
					$arr[] = " EXISTS (select 'o' from fm_order_item where order_seq = ord.order_seq and goods_type = 'gift' limit 1) ";
				}

				if($key == "package"){
					$arr[] = " (EXISTS (select 'o' from fm_order_item_option where order_seq = ord.order_seq and package_yn = 'y' limit 1) OR EXISTS (select 'o' from fm_order_item_suboption where order_seq = ord.order_seq and package_yn = 'y' limit 1)) ";
				}

				if($key == "international_shipping"){
					$arr[] = " EXISTS (select 'o' from fm_order_item where order_seq = ord.order_seq and option_international_shipping_status = 'y' limit 1) ";
				}
			}
			$where[] = "(".implode(' OR ',$arr).")";
		}

		// 배송방법
		if( $_PARAM['search_shipping_method'] ){
			unset($arr);
			foreach($_PARAM['search_shipping_method'] as $key => $data){
				if( defined('__SELLERADMIN__') === true ){//입점사
					if($key == "delivery"){
						$arr[] = " EXISTS (select os.shipping_seq from fm_order_shipping os,fm_order_item oi where os.shipping_seq=oi.shipping_seq and os.order_seq = ord.order_seq and oi.provider_seq = '".$this->session->userdata['provider']['provider_seq']."' and os.shipping_method in ('delivery','each_delivery')) ";
					}
					if($key == "postpaid"){
						$arr[] = " EXISTS (select os.shipping_seq from fm_order_shipping os,fm_order_item oi where os.shipping_seq=oi.shipping_seq and os.order_seq = ord.order_seq and oi.provider_seq = '".$this->session->userdata['provider']['provider_seq']."' and os.shipping_method in ('postpaid','each_postpaid')) ";
					}
					if($key == "quick"){
						$arr[] = " EXISTS (select os.shipping_seq from fm_order_shipping os,fm_order_item oi where os.shipping_seq=oi.shipping_seq and os.order_seq = ord.order_seq and oi.provider_seq = '".$this->session->userdata['provider']['provider_seq']."' and os.shipping_method = 'quick') ";
					}
					if($key == "direct"){
						$arr[] = " EXISTS (select os.shipping_seq from fm_order_shipping os,fm_order_item oi where os.shipping_seq=oi.shipping_seq and os.order_seq = ord.order_seq and oi.provider_seq = '".$this->session->userdata['provider']['provider_seq']."' and os.shipping_method = 'direct') ";
					}
				}else{
					if($key == "delivery"){
						$arr[] = " EXISTS (select shipping_seq from fm_order_shipping where order_seq = ord.order_seq and shipping_method in ('delivery','each_delivery')) ";
					}
					if($key == "postpaid"){
						$arr[] = " EXISTS (select shipping_seq from fm_order_shipping where order_seq = ord.order_seq and shipping_method in ('postpaid','each_postpaid')) ";
					}
					if($key == "quick"){
						$arr[] = " EXISTS (select shipping_seq from fm_order_shipping where order_seq = ord.order_seq and shipping_method='quick') ";
					}
					if($key == "direct"){
						$arr[] = " EXISTS (select shipping_seq from fm_order_shipping where order_seq = ord.order_seq and shipping_method='direct') ";
					}

				}
			}
			$where[] = "(".implode(' OR ',$arr).")";
		}

		###
		$where[] = "hidden = 'N'";

		// 검색시간 검색 후 들어온 데이터를 무시 :: 2015-08-05 lwh
		if( $_PARAM['searchTime'] ){
			$where[] = "ord.regist_date <= '" . $_PARAM['searchTime'] . "'";
		}

		// 판매환경
		if( $_PARAM['sitetype'] ){
			unset($arr);
			foreach($_PARAM['sitetype'] as $key => $data){
				$arr[] = "ord.sitetype = '".$key."'";
			}
			$where_order[] = "(".implode(' OR ',$arr).")";
		}

		// 유입매체
		if( $_PARAM['marketplace'] ){
			unset($arr);
			foreach($_PARAM['marketplace'] as $key => $data){
				if($key == 'etc'){
					foreach($sitemarketplaceloop as $marketplace => $tmp){
						if($marketplace != 'etc') $where_marketplace[] = "ord.marketplace != '$marketplace'";
					}
					if($where_marketplace){
						$arr[] = "(".implode(' AND ',$where_marketplace).")";
					}
					$arr[] = "ord.marketplace is null";
				}else{
					$arr[] = "ord.marketplace = '".$key."'";
				}
			}
			$where_order[] = "(".implode(' OR ',$arr).")";
		}

		// 오더함
		if( $_PARAM['search_ordered'] ){
			$where_order[] = "(order_seq in (select order_seq from fm_order_item_option where ordered=1) OR order_seq in (select order_seq from fm_order_item_suboption where ordered=1))";
		}

		// 품절
		if( $_PARAM['search_runout'] ){
			$where_order[] = "(order_seq in (select order_seq from fm_order_item_option where runout=1) OR order_seq in (select order_seq from fm_order_item_suboption where runout=1))";
		}

		// 맞교환
		if( $_PARAM['search_change'] ){
			$where_order[] = "orign_order_seq !=''";
		}

		### referer
		if	($_PARAM['referer']){
			if($_PARAM['referer'] == "네이버페이"){
			$where_order[]	= " (IF(rg.referer_group_no>0, rg.referer_group_name, IF(LENGTH(ord.referer)>0,'기타','직접입력'))) in('네이버페이','체크아웃') ";
			}else{
			$where_order[]	= " (IF(rg.referer_group_no>0, rg.referer_group_name, IF(LENGTH(ord.referer)>0,'기타','직접입력'))) = '" . $_PARAM['referer'] . "' ";
			}
		}

		if( defined('__SELLERADMIN__') === true ){
			$_PARAM['provider_seq']	= $this->providerInfo['provider_seq'];
		}

		### 입점사 검색
		if( !empty($_PARAM['provider_seq']) ){
			if( $_PARAM['provider_seq'] == 999999999999 ){
				$where_provider[]	= "EXISTS (select provider_seq from fm_order_item where order_seq=ord.order_seq and provider_seq!='1')";
			}else{
				$where_provider[]	= "EXISTS (select provider_seq from fm_order_item where order_seq=ord.order_seq and provider_seq='".$_PARAM['provider_seq']."')";
			}
		}

		### 본사상품 주문
		if( !empty($_PARAM['base_inclusion']) ){
			$where_provider[] = "EXISTS (select provider_seq from fm_order_item where order_seq=ord.order_seq and provider_seq='1')";
		}

		### 공급사 검색
		if($where_provider){
			$where[] = "(".implode(" OR ",$where_provider).")";
		}

		### 2014-05-29
		if($_PARAM['linkage_mall_code'] || $_PARAM['not_linkage_order'] || $_PARAM['etc_linkage_order']){
			$arr = array();

			if($_PARAM['not_linkage_order']){
				$arr[] = "(linkage_mall_code is null or linkage_mall_code = '')";
			}
			if($_PARAM['linkage_mall_code']){
				$arr[] = "linkage_mall_code in ('".implode("','",$_PARAM['linkage_mall_code'])."')";
			}
			if($_PARAM['etc_linkage_order']){
				$this->load->model('openmarketmodel');
				$linkage_malldata		= $this->openmarketmodel->get_linkage_mall();
				$linkage_malldata		= $this->openmarketmodel->sort_linkage_mall($linkage_malldata);
				$search_mall_code = array();
				foreach($linkage_malldata as $k => $data){
					if	($data['default_yn'] == 'Y'){
						$search_mall_code[] = $data['mall_code'];
					}
				}
				for($i=0;$i<count($search_mall_code);$i++){
					if($i<10) unset($search_mall_code[$i]);
				}
				$arr[] = "linkage_mall_code in ('".implode("','",$search_mall_code)."')";
			}

			$where_order[] = "(".implode(' OR ',$arr).")";
		}
		if($_PARAM['linkage_mall_order_id']){
			$where[] = "linkage_mall_order_id in ('".implode("','",$_PARAM['linkage_mall_order_id'])."')";
		}

		if($_PARAM['chk_bundle_yn']){
			$where[] = "bundle_yn = 'y'";
		}

		if($where_order){
			$str_where_order = " WHERE " . implode(' AND ',$where_order) ;
		}
		
		//무통장 구매확정엑셀다운 $_PARAM['date_field'] == 'deposit_date' || $_GET['account_excel'] == 'buy_confirm'
		if( $_GET['account_excel'] == 'buy_confirm' ){
			$in_where_buy_confirm[] = " ord.payment = 'bank' ";
			$in_where_buy_confirm[] = " ord.npay_order_id is null ";
			$in_where_buy_confirm[] = " ord.linkage_id is null ";
			//$in_where_buy_confirm[] = " left(exp.confirm_date,7) = left(ord.deposit_date,7) ";

			if($in_where_buy_confirm){
				$where[] = "(".implode(' and ',$in_where_buy_confirm).")";
			}
		}

		if($where){
			$str_where_order = ($str_where_order)?$str_where_order." and ":" WHERE ";
			$str_where_order .= " " .implode(' AND ',$where);
		}
		
		if( $_PARAM['query_type'] == 'summary' ){
			$str_where_order = ($str_where_order)?$str_where_order." and ":" WHERE ";
			$str_where_order .= (defined('__SELLERADMIN__') === true)?" sord.step={$_PARAM['end_step']}":" ord.step={$_PARAM['end_step']} ";
		}

		if( $_GET['account_excel'] == 'account_deposit_excel' ) {//결제확인엑셀용
			//결제일 -> npay 결제일 오류
			if( $_PARAM['date_field'] == 'deposit_date' && $_GET['account_excel'] != 'buy_confirm') {
				$confirmgroupby .= " or ( ord.npay_order_id != '' ";
				$confirmgroupby .= " and ord.npay_order_pay_date >= '".$_PARAM['regist_date'][0]." 00:00:00'";
				$confirmgroupby .= " and ord.npay_order_pay_date <= '".$_PARAM['regist_date'][1]." 24:00:00'";
				$confirmgroupby .= " ) ";
			}
			$confirmgroupby .= " group by order_seq";
		}elseif( $_GET['account_excel'] == 'buy_confirm' ) {//결제확인엑셀용
			$confirmgroupby .= " group by order_seq";
		}

		// 입점사일 경우(lgs수정)
		if( defined('__SELLERADMIN__') === true )	$sort = "ORDER BY sord.step ASC, ord.regist_date DESC";
		else										$sort = "ORDER BY ord.step ASC, ord.regist_date DESC";

		// 엑셀다운용...-->
	  if	($_PARAM['nolimit'] != 'y')
			$addLimit	= " LIMIT {$limit_s}, {$limit_e} ";

		if	($_PARAM['byOption'] == 'y'){
			$joinOption	= " INNER JOIN fm_order_item ord_item ON ord.order_seq = ord_item.order_seq"
						. " INNER JOIN fm_order_item_option ord_option ON ord_item.item_seq = ord_option.item_seq ";
			$sort .= ", order_seq ";
		}
		//결제확인일 검색
		if($_GET['account_excel'] == 'buy_confirm' || $date_field == 'confirm_date' ){
			$goodsviewjoin	.= " LEFT JOIN fm_order_item ord_item ON ord.order_seq = ord_item.order_seq"
						. " LEFT JOIN fm_goods_export exp ON ord_item.order_seq = exp.order_seq ";
			$confirmselect .= "left(exp.confirm_date,7) as confirm_date_as,
				left(ord.deposit_date,7) as deposit_date_as,";
		}

		// <--- 엑셀다운용...

		if( $where_order || $where ){
			$key = get_shop_key();
 
			if	($_PARAM['query_type'] == 'summary'){
				$query	= "
				SELECT
				count(*) as cnt,
				sum(ord.settleprice) as total_settleprice
				FROM
				fm_order ord
				".$goodsviewjoin."
				LEFT JOIN fm_member mem ON mem.member_seq=ord.member_seq
				LEFT JOIN fm_member_business bus ON bus.member_seq=mem.member_seq
				LEFT JOIN fm_referer_group rg ON ord.referer_domain = rg.referer_group_url
				{$str_where_order}
				";
			}elseif	($_PARAM['query_type'] == 'total_record'){
				$query	= "
				SELECT
				count(*) as cnt,
				sum(ord.settleprice) as total_settleprice
				FROM
				fm_order ord
				".$goodsviewjoin."
				LEFT JOIN fm_member mem ON mem.member_seq=ord.member_seq
				LEFT JOIN fm_member_business bus ON bus.member_seq=mem.member_seq
				LEFT JOIN fm_referer_group rg ON ord.referer_domain = rg.referer_group_url
				{$str_where_order}
				";
			}else{
				$sort = "ORDER BY newstep ASC, ord.regist_date DESC";
				$query	= "
				SELECT
				ord.*,
				ord.recipient_user_name shipping_recipient_user_name,
				if(ord.step = 0 , 991, ord.step) as newstep,
				(select count(item_seq) from fm_order_item where order_seq = ord.order_seq and goods_type = 'gift') gift_cnt,
				(SELECT goods_name FROM fm_order_item WHERE order_seq=ord.order_seq ORDER BY item_seq LIMIT 1) goods_name,
				(SELECT count(item_seq) FROM fm_order_item WHERE order_seq=ord.order_seq) item_cnt,
				(SELECT sum(ea) FROM fm_order_item_option WHERE order_seq=ord.order_seq) opt_ea,
				(SELECT sum(ea) FROM fm_order_item_suboption WHERE order_seq=ord.order_seq) sub_ea,
				(
					SELECT userid FROM fm_member WHERE member_seq=ord.member_seq
				) userid,
				(
					SELECT AES_DECRYPT(UNHEX(email), '{$key}') as email FROM fm_member WHERE member_seq=ord.member_seq
				) mbinfo_email,
				(
					SELECT group_name FROM fm_member m,fm_member_group g WHERE m.group_seq=g.group_seq and m.member_seq=ord.member_seq
				) group_name,
				mem.rute as mbinfo_rute,
				mem.user_name as mbinfo_user_name,
				mem.blacklist as blacklist,
				ord.blacklist as ordblacklist,
				bus.business_seq as mbinfo_business_seq,
				bus.bname as mbinfo_bname,
				ord.referer, ord.referer_domain,
				IF(rg.referer_group_no>0, rg.referer_group_name, IF(LENGTH(ord.referer)>0,'기타','직접입력')) as referer_name,
				(SELECT count(package_yn) FROM fm_order_item_option WHERE order_seq=ord.order_seq and package_yn = 'y') package_yn,
				".$confirmselect."
				(SELECT count(package_yn) FROM fm_order_item_suboption WHERE order_seq=ord.order_seq and package_yn = 'y') sub_package_yn
				FROM
				fm_order ord 
				".$goodsviewjoin."
				".$confirmjoin."
				LEFT JOIN fm_member mem ON mem.member_seq=ord.member_seq
				LEFT JOIN fm_member_business bus ON bus.member_seq=mem.member_seq
				LEFT JOIN fm_referer_group rg ON (ord.referer_domain != '' and ord.referer_domain = rg.referer_group_url)
				{$str_where_order}
				".$confirmgroupby."
				{$sort}".$addLimit;
			}
			/**
			
				(
					select count(file_path) as cnt from fm_order_addfile where order_seq = ord.order_seq
				) multi_deli,
				**/ 

			return $this->db->query($query,$bind);

		}
	}

	/**
	* 정산마감일 가져오기
	* fm_account_setting
	**/
	public function get_account_setting($type='last',$sc=array()) {
		if( $type == 'last' ){
			$month	= date("Y-m-d H:i:s");
		}elseif( $type == 'pre' ){
			$month = date("Y-m-d H:i:s", mktime(0, 0, 0, intval(date('m')), 1, intval(date('Y'))) );
		}elseif( $type == 'cron' ){
			$month = date("Y-m-d H:i:s", mktime(0, 0, 0, intval(date("m",strtotime('-1 month'))), 1, intval(date('Y'))) );
		}elseif( $type == 'month' ){
			$month = date("Y-m-d H:i:s", mktime(0, 0, 0, intval($sc['month']), 1, intval($sc['year'])) );
		}
		$sql = "select * from fm_account_setting where regist_date < '{$month}' order by seq desc limit 1";
		$result = $this->db->query($sql);
		if($result) $data	= $result->result_array();
		return $data[0];
	}

	/**
	* 정산마감일 변경이력
	* fm_account_setting_list
	**/
	public function get_account_setting_list($sc=array()) {
		$sqlSelectClause	= "select seq, manager_seq, accountall_confirm, regist_date ";
		$sqlFromClause		= "from fm_account_setting ";
		$sqlWhereClause		= "";
		$sqlOrderClause		="order by seq ";
		if	($sc['orderby'] && $sc['sort']){
			$sqlOrderClause		="order by {$sc['orderby']} {$sc['sort']} ";
		}

		if	($sc['nolimit'] != 'y')
			$limit ="limit {$sc['page']}, {$sc['perpage']}";

		$sql = "
			{$sqlSelectClause}
			{$sqlFromClause}
			{$sqlWhereClause}
			{$sqlOrderClause}
		";

		$result = $this->db->query($sql.$limit);
		$data['result']	= $result->result_array();
		
		$cnt_query = 'select count(*) as cnt '. $sqlFromClause . $sqlWhereClause;
		$cntquery = $this->db->query($cnt_query);
		$cntrow = $cntquery->result_array();
		$data['count'] = $cntrow[0]['cnt'];
		return $data;
	}

	/**
	* 정산마감일 저장
	* fm_account_setting
	**/
	public function insert_account_setting($manager_seq,$accountall_confirm){
		if(!$manager_seq || !$accountall_confirm){
			return false;
		}
		$regist_date = date("Y-m-d H:i:s");
		/*
		manager_seq	관리자번호
		accountall_confirm	정산마감일
		*/
		$bind = array(
			$manager_seq,
			$accountall_confirm,
			$regist_date
		);
		$sql = "insert into fm_account_setting set
		manager_seq = ?,
		accountall_confirm = ?,
		regist_date = ?
		";
		return $this->db->query($sql,$bind);
	}

	/**
	* 정산크론 실행일자 가져오기
	* fm_account_confirm
	**/
	public function get_account_confirm($cofirmYearMonth){
		$sql = "select * from fm_account_confirm where confirm_year_month=? order by seq desc limit 1";

		$query = $this->db->query($sql,array($cofirmYearMonth));
		$result = $query->result_array($query);
		return $result[0];
	}

	/**
	* 정산크론 실행일자 저장
	* fm_account_confirm
	**/
	public function insert_account_confirm($confirmArr){
		if(!$confirmArr){
			return false;
		}
		/*
		confirm_year_month	정산대상월
		confirm_day			정산확정일
		confirm_start_date	정산확정시작
		confirm_end_date	정산확정끝
		*/
		$bind = array(
			$confirmArr['confirm_year_month'],
			$confirmArr['confirm_day'],
			$confirmArr['confirm_start_date'],
			$confirmArr['confirm_end_date']
		);
		$sql = "insert into fm_account_confirm set
		confirm_year_month = ?,
		confirm_day = ?,
		confirm_start_date = ?,
		confirm_end_date = ?,
		regist_date = now()
		";;
		return $this->db->query($sql,$bind);
	}

	/**
	* 입점사 정산주기 체크
	* fm_provider
	**/
	public function get_provider_calcu_cnt() {
		$cnt = 0;
		$result = $this->providermodel->provider_goods_list_sort();
		foreach($result as $data){
			if($data['calcu_count'] > 1) $cnt++;
		}
		return $cnt;
	}
	

	/** 테스트용 lkh
	**입점사별 전월정산통계테이블 저장
	** cronjob
	**/
	public function account_seller_stats_insert_cronjob_test($tb_act_ym =null) {
		if(!$tb_act_ym) {	
			$tb_act_ym	= date("Ym",strtotime('-1 month'));  
		}

		// 정산주기별 날짜 기본값 생성 - start
		$accountAllDate = array();
		$accountAllYearMon = substr($tb_act_ym,0,4)."-".substr($tb_act_ym,4,2);
		// 정산주기 1회
		$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
		$accountAllDate['cal1'][0]['start']	= $begin->format('Y-m-d H:i:s');
		$accountAllDate['cal1'][0]['end']	= $begin->format('Y-m-t 23:59:59');
		// 정산주기 2회
		$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
		$accountAllDate['cal2'][0]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+14 day');
		$accountAllDate['cal2'][0]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal2'][1]['start']	= $begin->format('Y-m-d H:i:s');
		$accountAllDate['cal2'][1]['end']	= $begin->format('Y-m-t 23:59:59');
		// 정산주기 4회
		$begin = new DateTime($accountAllYearMon.'-01 00:00:00');
		$accountAllDate['cal4'][0]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+6 day');
		$accountAllDate['cal4'][0]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal4'][1]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+6 day');
		$accountAllDate['cal4'][1]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal4'][2]['start']	= $begin->format('Y-m-d H:i:s');
		$begin->modify('+6 day');
		$accountAllDate['cal4'][2]['end']	= $begin->format('Y-m-d 23:59:59');
		$begin->modify('+1 day');
		$accountAllDate['cal4'][3]['start']	= $begin->format('Y-m-d H:i:s');
		$accountAllDate['cal4'][3]['end']	= $begin->format('Y-m-t 23:59:59');
		// 정산주기별 날짜 기본값 생성 - end

		// 입점사 목록, 오름차순정렬
		$providerList = $this->providermodel->provider_list_sort();
		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
		for($i=0;$i < count($providerList);$i++){
			$providerSeq = $providerList[$i]['no'];
			$providerId = $providerList[$i]['provider_id'];
			$providerName = $providerList[$i]['provider_name'];
			$calcuCount = $providerList[$i]['calcu_count'];
			$whereOrder = array();
			$insertItemTmp = array();
			$strWhereOrder = "";
			if($providerSeq){
				$whereOrder[] = "caltb.provider_seq = '".$providerSeq."'";
			}

			if($whereOrder){
				$strWhereOrder .= " AND " . implode(' AND ',$whereOrder) ;
			}

			$CalSelectSql	= "SELECT 
								IFNULL(
									if( caltb.account_type in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.exp_ea)
									,0)
								,0) 
								AS refund_ea,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
									(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
									,0)
								,0)
								AS refund_price,
								IFNULL(
									if( (caltb.account_type in ('refund','rollback')), 
									( 
									 (IFNULL(caltb.salescost_event_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_event_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_multi_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_multi_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_code_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_member_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_provider_rest,0))
									)
									,0)
								,0)
								AS refund_sales_provider_total,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(
											case caltb.order_referer
												when 'storefarm' then IFNULL(((caltb.api_pg_sale_price - caltb.api_pg_support_price) + caltb.api_pg_support_price),0)
												when 'open11st' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
												when 'coupang' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
											else 0
											end
										)
									,0)
								,0)
								AS refund_pg_sale_price,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.cash_sale_unit,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.cash_sale_rest,0))
									,0)
								,0)
								AS refund_cash_use,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
									,0)
								,0)
								AS refund_commission_price,
								IFNULL(
									if( caltb.account_type in ('refund','rollback'), 
										(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
									,0)
								,0)
								AS refund_feeprice,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback') and caltb.order_goods_kind!='shipping',
										(caltb.exp_ea)
									,0)
								,0)
								AS ea,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
									(IFNULL(caltb.price,0) * IFNULL(caltb.exp_ea,0))
									,0)
								,0)
								AS price,
								IFNULL(
									if( (caltb.account_type not in ('refund','rollback')), 
									( 
									 (IFNULL(caltb.salescost_event_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_event_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_multi_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_multi_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_code_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_code_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_member_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_member_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_fblike_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_fblike_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_mobile_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_mobile_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_referer_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_referer_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_enuri_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_enuri_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_emoney_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_emoney_provider_rest,0))
									 +
									 (IFNULL(caltb.salescost_cash_provider,0)*IFNULL(caltb.exp_ea,0)+IFNULL(caltb.salescost_cash_provider_rest,0))
									)
									,0)
								,0)
								AS sales_provider_total,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(
											case caltb.order_referer
												when 'storefarm' then IFNULL(((caltb.api_pg_sale_price - caltb.api_pg_support_price) + caltb.api_pg_support_price),0)
												when 'open11st' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
												when 'coupang' then IFNULL((caltb.api_pg_sale_price + caltb.api_pg_support_price),0)
											else 0
											end
										)
									,0)
								,0)
								AS pg_sale_price,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(IFNULL(caltb.cash_sale_unit,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.cash_sale_rest,0))
									,0)
								,0)
								AS cash_use,
								IFNULL(
									if( caltb.account_type not in ('refund','rollback'), 
										(IFNULL(caltb.commission_price,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.commission_price_rest,0))
									,0)
								,0)
								AS commission_price,
								IFNULL(
									if( caltb.account_type not  in ('refund','rollback'), 
										(IFNULL(caltb.sales_unit_feeprice,0) * IFNULL(caltb.exp_ea,0) + IFNULL(caltb.sales_feeprice_rest,0))
									,0)
								,0)
								AS feeprice,
								confirm_date
								";
			$CalFromSql		= " FROM  {$caltableck} caltb ";
			$CalWhereSql	= "WHERE caltb.status in ('complete','carryover') and (provider_seq!=1 and shipping_provider_seq !=1) ".$strWhereOrder;
			$CalGroupSql	= " ";
			$CalOrderSql	= " ORDER BY caltb.deposit_date asc,caltb.status desc ";

			$CalSql			= $CalSelectSql . $CalFromSql . $CalWhereSql . $CalGroupSql . $CalOrderSql;

			$query = $this->db->query($CalSql);
			if($query && $query->num_rows()) {
				// 초기화
				$insertItemTmp['acount1'][0]['sum_ea']					= 0;
				$insertItemTmp['acount1'][0]['sum_price']				= 0;
				$insertItemTmp['acount1'][0]['sum_commission_price']	= 0;
				$insertItemTmp['acount1'][0]['sum_feeprice']			= 0;
				$insertItemTmp['acount1'][0]['sum_sales_price']		    = 0;

				$insertItemTmp['acount2'][0]['sum_ea']					= 0;
				$insertItemTmp['acount2'][0]['sum_price']				= 0;
				$insertItemTmp['acount2'][0]['sum_commission_price']	= 0;
				$insertItemTmp['acount2'][0]['sum_feeprice']			= 0;
				$insertItemTmp['acount2'][0]['sum_sales_price']		    = 0;
				$insertItemTmp['acount2'][1]['sum_ea']					= 0;
				$insertItemTmp['acount2'][1]['sum_price']				= 0;
				$insertItemTmp['acount2'][1]['sum_commission_price']	= 0;
				$insertItemTmp['acount2'][1]['sum_feeprice']			= 0;
				$insertItemTmp['acount2'][1]['sum_sales_price']		    = 0;

				$insertItemTmp['acount4'][0]['sum_ea']					= 0;
				$insertItemTmp['acount4'][0]['sum_price']				= 0;
				$insertItemTmp['acount4'][0]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][0]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][0]['sum_sales_price']		    = 0;
				$insertItemTmp['acount4'][1]['sum_ea']					= 0;
				$insertItemTmp['acount4'][1]['sum_price']				= 0;
				$insertItemTmp['acount4'][1]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][1]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][1]['sum_sales_price']		    = 0;
				$insertItemTmp['acount4'][2]['sum_ea']					= 0;
				$insertItemTmp['acount4'][2]['sum_price']				= 0;
				$insertItemTmp['acount4'][2]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][2]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][2]['sum_sales_price']		    = 0;
				$insertItemTmp['acount4'][3]['sum_ea']					= 0;
				$insertItemTmp['acount4'][3]['sum_price']				= 0;
				$insertItemTmp['acount4'][3]['sum_commission_price']	= 0;
				$insertItemTmp['acount4'][3]['sum_feeprice']			= 0;
				$insertItemTmp['acount4'][3]['sum_sales_price']		    = 0;

				foreach($query->result_array() as $data){
					if($data['ea'] == 0 && $data['price'] > 0){
						$data['ea'] = 1;
					}
					if($data['refund_ea'] == 0 && $data['refund_price'] > 0){
						$data['refund_ea'] = 1;
					}

					$data['refund_price']	= $data['refund_price'] - $data['refund_sales_provider_total'] - $data['refund_pg_sale_price'] - $data['refund_cash_use'];
					$data['price']			= $data['price'] - $data['sales_provider_total'] - $data['pg_sale_price'] - $data['cash_use'];

					// 정산 주기별 금액 누적
					switch($calcuCount){
						case 2:
							if( ($data['confirm_date'] >= $accountAllDate['cal2'][0]['start']) && ($data['confirm_date'] <= $accountAllDate['cal2'][0]['end']) ){
								$insertItemTmp['acount2'][0]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount2'][0]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount2'][0]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount2'][0]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount2'][0]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal2'][1]['start']) && ($data['confirm_date'] <= $accountAllDate['cal2'][1]['end']) ){
								$insertItemTmp['acount2'][1]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount2'][1]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount2'][1]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount2'][1]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount2'][1]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}
						break;
						case 4:
							if( ($data['confirm_date'] >= $accountAllDate['cal4'][0]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][0]['end']) ){
								$insertItemTmp['acount4'][0]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][0]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][0]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][0]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][0]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal4'][1]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][1]['end']) ){
								$insertItemTmp['acount4'][1]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][1]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][1]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][1]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][1]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal4'][2]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][2]['end']) ){
								$insertItemTmp['acount4'][2]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][2]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][2]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][2]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][2]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}elseif( ($data['confirm_date'] >= $accountAllDate['cal4'][3]['start']) && ($data['confirm_date'] <= $accountAllDate['cal4'][3]['end']) ){
								$insertItemTmp['acount4'][3]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
								$insertItemTmp['acount4'][3]['sum_price']				+= ($data['price']				- $data['refund_price']);
								$insertItemTmp['acount4'][3]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
								$insertItemTmp['acount4'][3]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
								$insertItemTmp['acount4'][3]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
							}
						break;
						default:
							$insertItemTmp['acount1'][0]['sum_ea']					+= ($data['ea']					- $data['refund_ea']);
							$insertItemTmp['acount1'][0]['sum_price']				+= ($data['price']				- $data['refund_price']);
							$insertItemTmp['acount1'][0]['sum_commission_price']	+= ($data['commission_price']	- $data['refund_commission_price']);
							$insertItemTmp['acount1'][0]['sum_feeprice']			+= ($data['feeprice']			- $data['refund_feeprice']);
							$insertItemTmp['acount1'][0]['sum_sales_price']			+= ($data['sales_price']		- $data['refund_sales_price']);
						break;
					}
				}
				foreach($insertItemTmp['acount'.$calcuCount] as $key => $val){
					$insertItem['provider_seq']			= $providerSeq;
					$insertItem['acc_date']				= $tb_act_ym;
					$insertItem['sum_ea']				= $val['sum_ea'];
					$insertItem['sum_price']			= $val['sum_price'];
					$insertItem['sum_commission_price']	= $val['sum_commission_price'];
					$insertItem['sum_feeprice']			= $val['sum_feeprice'];
					$insertItem['sum_sales_price']		= $val['sum_sales_price'];
					$insertItem['period_type']			= $calcuCount;
					$insertItem['period_count']			= $key;
					$insertItem['regist_date']			= date('Y-m-d H:i:s');
					//debug($insertItem);
					$result = $this->db->insert($this->tb_seller_stats, $insertItem);
				}
			}
		}
	}
	
	/**
	** 테스트용 lkh
	**전월 정산데이타 생성
	* 1. 미정산데이타 정산데이타로 생성 : not-carryover 미정산-전월
	* 2. 매출데이타중 차월데이타를 정산데이타로 생성 : overdraw 미정산-당월
	** cronjob
	**/
	public function account_carryover_overdraw_insert_cronjob_test($tb_act_ym =null,$tb_act_y_m=null) {
		if(!$tb_act_ym) {
			$tb_act_ym	= date("Ym",strtotime('-1 month'));
		}
		if(!$tb_act_y_m) {
			$tb_act_y_m	= date("Y-m",strtotime('-1 month'));
		}

		//현재 미정산데이타전체를 정산데이타 '미정산-전월' 생성
		$caltableck		= $this->get_table_ym_ck('calculate',$tb_act_ym);
		$this->create_carryover_account_all_cronjob_test($caltableck, $this->tb_act_cal_sal, "not-carryover", $tb_act_y_m);

	}

	/**
	* 테스트용 lkh
	* 미정산데이타전체
	* 매월 1일 전월통합정산데이타에 미정산-전월 생성
	**/
	public function create_carryover_account_all_cronjob_test($copy_table, $target_table, $status, $tb_act_y_m) {
		$not_filds	= array("seq");//예외필드

		$copy_fields = $this->db->list_fields($copy_table);
		$target_fields = $this->db->list_fields($target_table);
		
		unset($target_record,$copy_record);
		foreach($copy_fields as $k=>$copy_field) {
			if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
			foreach($target_fields as $target_field) {
			if( in_array($target_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				if ($target_field == $copy_field ) {
					$copy_record[$k]		= $copy_field;
					$target_record[$k]		= $copy_field;
				}else{
					if($copy_field == "status"){
						$copy_record[$k]	= $copy_field;
						$target_record[$k]	= $status;
					}
				}
			}
		}

		if( count($copy_record) == count($target_record) ) {
			$sql = "INSERT INTO `{$copy_table}` ";//INSERT  REPLACE
			$copy_bind_sql = implode(", ",$copy_record);
			$sql .= " ({$copy_bind_sql}) ";
			$sql .= " select ";
			foreach($copy_record as $k=>$copy_field) {
				if( in_array($copy_field,$not_filds) ) continue;//복사 예외 또는 필드체크
				
				if( $copy_field == "status" ) {
					$target_bind_sql .= ($target_bind_sql)?", '".$target_record[$k]."'":" '".$target_record[$k]."'";
				}else{
					$target_bind_sql .= ($target_bind_sql)?", ".$target_record[$k]:$target_record[$k];
				}
			}
			$sql .= " {$target_bind_sql} ";
			$sql .= " from {$target_table} where status = 'carryover' and SUBSTRING(deposit_date,1,7) <= '".$tb_act_y_m."'  order by seq asc";//전달은제외(차월노출됨)
			
			$this->db->db_debug = false;//쿼리 구문 오류문제로 처리
			//$this->db->query($sql);
		}
	}
	
}

/* End of file accountallmodel.php */
/* Location: ./app/models/accountallmodel.php */
