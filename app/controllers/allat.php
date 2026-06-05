<?php
/*
* allat 유플러스 크로스 브라우징 결제 모듈
* 2017-05-30 jhs create
* 수정될때 아래에 이력을 남겨주세요 (no. 날짜 이니셜 (내용))
* 1. 2017-06-05 jhs (결제 모듈 변경에 따른 클래스 변경)
* 2. 2017-06-26 jhs (결제 취소 액션 추가)
*/

if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/front_base".EXT);

class allat extends front_base {

	private $json_pg_param;

	public function __construct() {
		parent::__construct();
		$this->load->helper('order');
		$this->load->helper('shipping');

		$this->load->model('cartmodel');
		$this->load->model('ordermodel');
		$this->load->model('membermodel');
		$this->load->model('couponmodel');
		$this->load->model('goodsmodel');
		$this->load->model('promotionmodel');
		$this->load->model('paymentlog');
	}

	 /*
	 * [결제 인증요청 페이지(STEP1)]
	 *
	 */
	public function request()
	{
		//공통적으로 세션을 호출을 안하기에 각 클래스 함수별로 호출
		//공통적으로 세션을 호출할시에는 이부분 제거
		session_start();
		
		//app/order.php function pay에서 전달 해준 데이터
		$this->json_pg_param= json_decode(base64_decode($_POST["jsonParam"]),true);
		$pg_param = array();
		$pg = config_load($this->config_system['pgCompany']);
		if( isset($pg['pcCardCompanyCode']) ){
			foreach($pg['pcCardCompanyCode'] as $key => $code){
				$arr = explode(',',$pg['pcCardCompanyTerms'][$key]);
				$terms = array();
				foreach($arr as $term){
					$terms[] = sprintf('%02d',$term);
				}
				$codes[] = $code . '-' . implode(':',$terms);
			}
			$this->json_pg_param['allat_noint_quota'] = implode(',',$codes);
		}
		$this->json_pg_param['quotaopt']  = $pg['interestTerms'];
		$pg_param = array_merge($pg_param,$this->json_pg_param);
		$payment = str_replace('escrow_','',$pg_param['payment']);
		if($payment != $pg_param['payment']){
			$pg_param['escorw'] = 1;
			$pg_param['payment'] = $payment;
		}
		
		$orders = $this->ordermodel -> get_order($pg_param['order_seq']);
		if($pg['mallCode'] == "FM_allat_test01") $pg['mallCode'] = "allat_test01";
		$param['allat_shop_id'] = $pg['mallCode'];
		$param['allat_order_no'] = $pg_param['order_seq'];
		$param['allat_amt'] = $pg_param['settle_price'];
		$param['allat_pmember_id'] = "GUEST";
		if( $this->userInfo['userid'] && strlen($this->userInfo['userid']) < 20 ) $param['allat_pmember_id'] = $this->userInfo['userid'];
		
		$param['allat_product_cd'] = $pg_param['goods_seq'];
		$param['allat_product_nm'] = $pg_param['goods_name'];
		$param['allat_buyer_nm'] = $pg_param['order_user_name'];
		$param['allat_recp_nm'] = $orders['recipient_user_name'];
		
		//non active x 방식 추가 파라미터
		$param['shop_receive_url'] = "http://".$_SERVER['HTTP_HOST']."/allat/auth";
		$param['allat_enc_data'] = "";
		$param['allat_bonus_yn'] = 'N';
		$param['allat_sell_yn'] = 'Y';
		$param['allat_cardes_yn'] = 'N';
		$param['allat_hpes_yn'] = 'N';
		$param['allat_ticketes_yn'] = 'N';
		$param['allat_registry_no'] = '';
		$param['allat_kbcon_point_yn'] = '';
		$param['allat_gender'] = '';
		$param['allat_birth_ymd'] = '';
		$param['allat_encode_type'] = 'U';
		//non active x 방식 추가 파라미터
		
		$param['allat_recp_addr'] = $orders['recipient_address']." ".$orders['recipient_address_detail'];
		
		if(trim($param['allat_recp_addr'])=="") {
			$param['allat_recp_addr']	= $orders['order_user_name'];
		}
		
		$param['allat_card_yn'] = 'N';
		$param['allat_bank_yn'] = 'N';
		$param['allat_vbank_yn'] = 'N';
		$param['allat_hp_yn'] = 'N';
		$param['allat_ticket_yn']  = 'N';
		if($pg_param['payment'] == 'card') $param['allat_card_yn'] = 'Y';
		if($pg_param['payment'] == 'account') $param['allat_bank_yn'] = 'Y';
		if($pg_param['payment'] == 'virtual') $param['allat_vbank_yn'] = 'Y';
		if($pg_param['payment'] == 'cellphone') $param['allat_hp_yn'] = 'Y';
		
		$param['allat_zerofee_yn'] = 'Y';
		$param['allat_cash_yn'] = 'N';
		
		$param['allat_email_addr'] = $orders['order_email'];
		$param['allat_product_img'] = $pg_param['goods_image'];
		$param['allat_real_yn'] = 'Y';
		$param['allat_bankes_yn'] = 'N';
		$param['allat_vbankes_yn'] = 'N';
		if($pg_param['payment'] == 'account' && $pg_param['escorw']) $param['allat_bankes_yn'] = 'Y';
		if($pg_param['payment'] == 'virtual' && $pg_param['escorw']) $param['allat_vbankes_yn'] = 'Y';
		$param['allat_test_yn']  = 'N';
		if( $pg['mallCode'] == 'FM_pgfreete2' ) $param['allat_test_yn']  = 'Y';
		
		###
		$param['comm_free_mny']		= $pg_param['freeprice'];
		$param['comm_tax_mny']		= $pg_param['comm_tax_mny'];
		$param['comm_vat_mny']		= $pg_param['comm_vat_mny'];
		$param['allat_tax_yn']		= $pg_param['comm_tax_mny'] ? 'Y':'N';
		
		// 복합과세 처리
		if($param['comm_tax_mny'] && $param['comm_free_mny']){
			$param['allat_multi_amt'] = $pg_param['comm_tax_mny']."|".$pg_param['comm_vat_mny']."|".(($pg_param['freeprice'])?$pg_param['freeprice']:"0");
		}
			
		// 모바일 일경우 모바일 결제창
		if( $this->_is_mobile_agent)
		{
			if($this->pg_param['mobilenew'] == 'y') $this->pg_open_script();
			echo("<form name='all_settle_form' method='post' target='tar_opener' action='../allat_mobile/allat'>");
			echo("<input type='hidden' name='order_seq' value='".$pg_param['order_seq']."' />");
			echo("<input type='hidden' name='goods_name' value='".$pg_param['goods_name']."' />");
			echo("<input type='hidden' name='goods_seq' value='".$pg_param['goods_seq']."' />");
			echo("<input type='hidden' name='mobilenew' value='".$pg_param['mobilenew']."' />");
			if($param['comm_tax_mny'] && $param['comm_free_mny']){
				echo("<input type='hidden' name='allat_multi_amt' value='".$param['allat_multi_amt']."' />");
			}
			echo("<input type='hidden' name='comm_free_mny' value='".$pg_param['freeprice']."' />");
			echo("<input type='hidden' name='comm_tax_mny' value='".$pg_param['comm_tax_mny']."' />");
			echo("<input type='hidden' name='comm_vat_mny' value='".$pg_param['comm_vat_mny']."' />");
			echo("</form>");
			echo("<script>document.all_settle_form.submit();</script>");
			exit;
		}
		
		$this->template->assign("param",$param);
		$this->template->assign($pg_param);
		$this->template->template_dir = BASEPATH."../order";
		$this->template->compile_dir = BASEPATH."../_compile/";
		$this->template->define(array('tpl'=>'_allat_nax.html'));
		$this->template->print_('tpl');
	}

	
	/*
	*[인증(STEP2)]
	*/
	public function auth(){
		//공통적으로 세션을 호출을 안하기에 각 클래스 함수별로 호출
		//공통적으로 세션을 호출할시에는 이부분 제거
		session_start();
		// 결과값
		$param['result_cd']  = $_POST["allat_result_cd"];
		$param['result_msg'] = $_POST["allat_result_msg"];
		$param['enc_data'] = $_POST["allat_enc_data"];
		
		$this->template->assign("param",$param);
		$this->template->assign($this->pg_param);
		$this->template->template_dir = BASEPATH."../order";
		$this->template->compile_dir = BASEPATH."../_compile/";
		$this->template->define(array('tpl'=>'_allat_nax_auth.html'));
		$this->template->print_('tpl');
	}

	 /*
	 * [최종결제요청 페이지STEP3]
	 *
	 */
	public function receive()
	{
		$pg = config_load($this->config_system['pgCompany']);
		$order_seq = $_POST['allat_order_no'];
		$orders = $this->ordermodel->get_order($order_seq);
		
		## 가격 검증
		if	($orders['pg_currency'] == 'KRW')
			$orders['settleprice']	= floor($orders['settleprice']);
			if($orders['settleprice'] != $_POST['allat_amt']){
				$log_title	= '결제실패';
				$log		= "ALLAT 결제 실패". chr(10)."[금액불일치]";
				$this->ordermodel->set_log($orders['order_seq'], 'pay', '시스템', $log_title, $log);
				//결제 실패하였습니다.
				pageBack(getAlert('os217'));
				pageClose();
				exit;
			}
			
			// 올앳관련 함수 Include
			//----------------------
			include  dirname(__FILE__)."/../../pg/allat/allatutil_utf8.php";
			//Request Value Define
			//----------------------
			
			/********************* Service Code *********************/
			$at_cross_key 	= $pg['merchantKey'];	//설정필요 [사이트 참조 - http://www.allatpay.com/servlet/AllatBiz/support/sp_install_guide_scriptapi.jsp#shop]
			$at_shop_id   	= $pg['mallCode'];	   //설정필요
			if($at_shop_id== "FM_allat_test01") $at_shop_id = "allat_test01";
			$at_amt			= $orders['settleprice'];							 //결제 금액을 다시 계산해서 만들어야 함(해킹방지)
			//( session, DB 사용 )
			/*********************************************************/
			
			// 요청 데이터 설정
			//----------------------
			
			$at_data   = "allat_shop_id=".$at_shop_id.
			"&allat_amt=".$at_amt.
			"&allat_enc_data=".$_POST["allat_enc_data"].
			"&allat_cross_key=".$at_cross_key;
			// 올앳 결제 서버와 통신 : ApprovalReq->통신함수, $at_txt->결과값
			//----------------------------------------------------------------
			$at_txt = ApprovalReq($at_data,"SSL");
			//$at_txt = ApprovalReq($at_data, "NOSSL");  // PHP5 이하버전일 경우
			//$at_txt = mb_convert_encoding($at_txt, "UTF-8", "EUC-KR");
			
			// 이 부분에서 로그를 남기는 것이 좋습니다.
			// (올앳 결제 서버와 통신 후에 로그를 남기면, 통신에러시 빠른 원인파악이 가능합니다.)
			
			
			// 결제 결과 값 확인
			//------------------
			$REPLYCD   =getValue("reply_cd",$at_txt);		//결과코드
			$REPLYMSG  =getValue("reply_msg",$at_txt);	   //결과 메세지
			
			// 결과값 처리
			//--------------------------------------------------------------------------
			// 결과 값이 '0000'이면 정상임. 단, allat_test_yn=Y 일경우 '0001'이 정상임.
			// 실제 결제   : allat_test_yn=N 일 경우 reply_cd=0000 이면 정상
			// 테스트 결제 : allat_test_yn=Y 일 경우 reply_cd=0001 이면 정상
			//--------------------------------------------------------------------------
			if( $pg['mallCode'] == 'FM_pgfreete2' ) $sucess_code = "0001";
			else $sucess_code = "0000";
			
			//$sucess_code = "0000";
			
			if( !strcmp($REPLYCD,$sucess_code) ){
				// reply_cd "0000" 일때만 성공
				// 한글 깨짐으로 인해서 trim, iconv 추가 :: 2018-01-30 lkh
				$ORDER_NO			=trim(getValue("order_no",$at_txt));
				$AMT				=trim(getValue("amt",$at_txt));
				$PAY_TYPE			=trim(getValue("pay_type",$at_txt));
				$APPROVAL_YMDHMS	=trim(getValue("approval_ymdhms",$at_txt));
				$SEQ_NO				=trim(getValue("seq_no",$at_txt));
				$APPROVAL_NO		=trim(getValue("approval_no",$at_txt));
				$CARD_ID			=trim(getValue("card_id",$at_txt));
				$CARD_NM			=trim(iconv("euc-kr","utf-8",getValue("card_nm",$at_txt)));
				$SELL_MM			=trim(getValue("sell_mm",$at_txt));
				$ZEROFEE_YN			=trim(getValue("zerofee_yn",$at_txt));
				$CERT_YN			=trim(getValue("cert_yn",$at_txt));
				$CONTRACT_YN		=trim(getValue("contract_yn",$at_txt));
				$SAVE_AMT			=trim(getValue("save_amt",$at_txt));
				$BANK_ID			=trim(getValue("bank_id",$at_txt));
				$BANK_NM			=trim(iconv("euc-kr","utf-8",getValue("bank_nm",$at_txt)));
				$CASH_BILL_NO		=trim(getValue("cash_bill_no",$at_txt));
				$ESCROW_YN			=trim(getValue("escrow_yn",$at_txt));
				$ACCOUNT_NO			=trim(getValue("account_no",$at_txt));
				$ACCOUNT_NM			=trim(iconv("euc-kr","utf-8",getValue("account_nm",$at_txt)));
				$INCOME_ACC_NM		=trim(iconv("euc-kr","utf-8",getValue("income_account_nm",$at_txt)));
				$INCOME_LIMIT_YMD	=trim(getValue("income_limit_ymd",$at_txt));
				$INCOME_EXPECT_YMD	=trim(getValue("income_expect_ymd",$at_txt));
				$CASH_YN			=trim(getValue("cash_yn",$at_txt));
				$HP_ID				=trim(getValue("hp_id",$at_txt));
				$TICKET_ID			=trim(getValue("ticket_id",$at_txt));
				$TICKET_PAY_TYPE	=trim(getValue("ticket_pay_type",$at_txt));
				$TICKET_NAME		=trim(iconv("euc-kr","utf-8",getValue("ticket_nm",$at_txt)));
				
				// 주문 결제수단 업데이트
				$use_pay_method = $PAY_TYPE;
				$escw_yn 		= $ESCROW_YN;
				$order_seq 		= $ORDER_NO;
				$r_use_pay_method = array(
						'CARD'=>'card',
						'ABANK'=>'account',
						'VBANK'=>'virtual',
						'HP'=>'cellphone'
				);
				if($use_pay_method) $order_payment = $r_use_pay_method[$use_pay_method];
				if($escw_yn == 'Y' && $order_payment) $order_payment = 'escrow_'.$order_payment;
				if($order_payment){
					$query = "update fm_order set payment=? where order_seq=?";
					$this->db->query($query,array($order_payment,$order_seq));
				}
				
				// 로그 저장
				$pg_log['pg']			= $this->config_system['pgCompany'];
				$pg_log['tno'] 			= $SEQ_NO;
				$pg_log['order_seq'] 	= $order_seq;
				$pg_log['amount'] 		= $AMT;
				$pg_log['app_time'] 	= $APPROVAL_YMDHMS;
				$pg_log['app_no'] 		= $APPROVAL_NO;
				$pg_log['card_cd'] 		= $CARD_ID;
				$pg_log['card_name'] 	= $CARD_NM;
				$pg_log['noinf'] 		= $ZEROFEE_YN;
				$pg_log['quota'] 		= $SELL_MM;
				$pg_log['bank_name'] 	= $BANK_NM;
				$pg_log['bank_code'] 	= $BANK_ID;
				$pg_log['depositor'] 	= $ACCOUNT_NM;
				$pg_log['biller'] 		= $INCOME_ACC_NM;
				$pg_log['account'] 		= $ACCOUNT_NO;
				$pg_log['commid'] 		= $HP_ID;
				$pg_log['va_date'] 		= $INCOME_LIMIT_YMD;
				$pg_log['escw_yn'] 		= $ESCROW_YN;
				$pg_log['res_cd'] 		= $REPLYCD;
				$pg_log['res_msg'] 		= $REPLYMSG;
				$pg_log['regist_date'] 	= date('Y-m-d H:i:s');
				$this->db->insert('fm_order_pg_log', $pg_log);
				
				// 주문 상품 재고 체크
				$runout = false;
				$cfg['order'] = config_load('order');
				
				$result				= $this->ordermodel->get_item_option($order_seq);
				$data_item_option	= $result;
				$result_option		= $result;
				
				$result				= $this->ordermodel->get_item_suboption($order_seq);
				$result_suboption	= $result;
				
				if( $runout == false ){
					// 주문서 정보 가져오기
					$orders = $this->ordermodel->get_order($order_seq);
					
					// 회원 마일리지 차감
					if( $orders['emoney']>0 && $orders['member_seq'] && $orders['emoney_use']=='none')
					{
						$params = array(
								'gb'		=> 'minus',
								'type'		=> 'order',
								'emoney'	=> $orders['emoney'],
								'ordno'         => $order_seq,
								'memo'		=> "[차감]주문 ({$order_seq})에 의한 마일리지 차감",
								'memo_lang'	=> $this->membermodel->make_json_for_getAlert("mp260",$order_seq),   // [차감]주문 (%s)에 의한 마일리지 차감
						);
						$this->membermodel->emoney_insert($params, $orders['member_seq']);
						$this->ordermodel->set_emoney_use($order_seq,'use');
					}
					// 회원 예치금 차감
					if( $orders['cash']>0 && $orders['member_seq'] && $orders['cash_use']=='none')
					{
						$params = array(
								'gb'		=> 'minus',
								'type'		=> 'order',
								'cash'          => $orders['cash'],
								'ordno'         => $order_seq,
								'memo'		=> "[차감]주문 ({$order_seq})에 의한 예치금 차감",
								'memo_lang'	=> $this->membermodel->make_json_for_getAlert("mp261",$order_seq),   // [차감]주문 (%s)에 의한 예치금 차감
						);
						$this->membermodel->cash_insert($params, $orders['member_seq']);
						$this->ordermodel->set_cash_use($order_seq,'use');
					}
					
					//상품쿠폰사용
					if($data_item_option) foreach($data_item_option as $item_option){
						if($item_option['download_seq']) $this->couponmodel->set_download_use_status($item_option['download_seq'],'used');
					}
					//배송비쿠폰사용
					if($data_shipping) foreach($data_shipping as $shipping){
						if($shipping['shipping_coupon_down_seq']) $this->couponmodel->set_download_use_status($shipping['shipping_coupon_down_seq'],'used');
					}
					//배송비쿠폰사용(사용안함)
					if($orders['download_seq']) $this->couponmodel->set_download_use_status($orders['download_seq'],'used');
					
					//프로모션코드 상품/배송비 할인 사용처리
					$this->promotionmodel->setPromotionpayment($orders);
					
					// 장바구니 비우기
					if( $orders['mode'] ) $this->cartmodel->delete_mode($orders['mode']);
				}
				
				if( preg_match('/virtual/',$orders['payment'] ) && $runout == false ){
					$data = array(
							'virtual_account'	=> $BANK_NM . " " .$ACCOUNT_NO . " ".$ACCOUNT_NM,
							'virtual_date'		=> $INCOME_LIMIT_YMD,
							'pg_approval_number' => $SEQ_NO,
							'pg_transaction_number' => $APPROVAL_NO
					);
					
					$this->ordermodel->set_step($order_seq,15,$data);
					$log = "올엣 가상계좌 주문접수". chr(10)."[" .$REPLYCD . $REPLYMSG . "]" . chr(10). implode(chr(10),$data);
					
					$add_log = "";
					$etc_log = "";
					if($orders['orign_order_seq']) $add_log = "[재주문]";
					if($orders['admin_order']) $add_log = "[관리자".$this->managerInfo['manager_id']."주문]";
					if($orders['person_seq']) $add_log = "[개인결제]";
					$log_title =  $add_log."주문접수"."(".$orders['mpayment'].")".$etc_log;
					$this->ordermodel->set_log($order_seq,'pay',$orders['order_user_name'],$log_title,$log);
					
					// 출고량 업데이트를 위한 변수선언
					$r_reservation_goods_seq = array();
					
					// 해당 주문 상품의 출고예약량 업데이트
					if($result_option){
						foreach($result_option as $data_option){
							// 출고량 업데이트를 위한 변수정의
							if(!in_array($data_option['goods_seq'],$r_reservation_goods_seq)){
								$r_reservation_goods_seq[] = $data_option['goods_seq'];
							}
						}
					}
					if($result_suboption){
						foreach($result_suboption as $data_suboption){
							// 출고량 업데이트를 위한 변수정의
							if(!in_array($data_suboption['goods_seq'],$r_reservation_goods_seq)){
								$r_reservation_goods_seq[] = $data_suboption['goods_seq'];
							}
						}
					}
					
					// 출고예약량 업데이트
					foreach($r_reservation_goods_seq as $goods_seq){
						$this->goodsmodel->modify_reservation_real($goods_seq);
					}
					
				}
				
				if( $runout == false && !preg_match('/virtual/',$orders['payment'] )){
					$data = array(
							'pg_transaction_number' => $SEQ_NO,
							'pg_approval_number' => $APPROVAL_NO
					);
					
					$this->coupon_reciver_sms = array();
					$this->coupon_order_sms = array();
					$order_count = 0;
					$this->ordermodel->set_step($order_seq,25,$data);
					$log = "올엣 결제 확인". chr(10)."[" .$REPLYCD . $REPLYMSG . "]" . chr(10). implode(chr(10),$data);
					if( $orders['payment'] == 'account' )
					{
						$log .= chr(10) . "계좌이체 은행:" . $BANK_NM . " " .$ACCOUNT_NO;
					}
					
					$add_log = "";
					if($orders['orign_order_seq']) $add_log = "[재주문]";
					if($orders['admin_order']) $add_log = "[관리자".$this->managerInfo['manager_id']."주문]";
					if($orders['person_seq']) $add_log = "[개인결제]";
					$log_title =  $add_log."결제확인"."(".$orders['mpayment'].")";
					$this->ordermodel->set_log($order_seq,'pay',$orders['order_user_name'],$log_title,$log);
					
					// 계좌이체 결제의 경우 현금영수증
					if( preg_match('/account/',$orders['payment']) && ($orders['step'] < '25' || $orders['step'] > '85') ){
						$result = typereceipt_setting($orders['order_seq']);
					}

					// 출고량 업데이트를 위한 변수선언
					$r_reservation_goods_seq = array();
					
					// 해당 주문 상품의 출고예약량 업데이트
					if($result_option){
						foreach($result_option as $data_option){
							// 출고량 업데이트를 위한 변수정의
							if(!in_array($data_option['goods_seq'],$r_reservation_goods_seq)){
								$r_reservation_goods_seq[] = $data_option['goods_seq'];
							}
						}
					}
					if($result_suboption){
						foreach($result_suboption as $data_suboption){
							// 출고량 업데이트를 위한 변수정의
							if(!in_array($data_suboption['goods_seq'],$r_reservation_goods_seq)){
								$r_reservation_goods_seq[] = $data_suboption['goods_seq'];
							}
						}
					}
					
					// 출고예약량 업데이트
					foreach($r_reservation_goods_seq as $goods_seq){
						$this->goodsmodel->modify_reservation_real($goods_seq);
					}

					//티켓상품 자동 출고처리구문 순차진행을 위해 분리함 @2017-08-16
					ticket_payexport_ck($orders['order_seq']);

					//받는 사람 티켓상품 SMS 데이터
					if(count($this->coupon_reciver_sms['order_cellphone']) > 0){
						$order_count = 0;
						foreach($this->coupon_reciver_sms['order_cellphone'] as $key=>$value){
							$coupon_arr_params[$order_count]		= $this->coupon_reciver_sms['params'][$key];
							$coupon_order_no[$order_count]			= $this->coupon_reciver_sms['order_no'][$key];
							$coupon_order_cellphones[$order_count] = $this->coupon_reciver_sms['order_cellphone'][$key];
							$order_count					=$order_count+1;
						}

						$commonSmsData['coupon_released']['phone'] = $coupon_order_cellphones;;
						$commonSmsData['coupon_released']['params'] = $coupon_arr_params;
						$commonSmsData['coupon_released']['order_no'] = $coupon_order_no;

					}

					//주문자 티켓상품 SMS 데이터
					if(count($this->coupon_order_sms['order_cellphone']) > 0){
						$order_count = 0;
						foreach($this->coupon_order_sms['order_cellphone'] as $key=>$value){
							$reciver_arr_params[$order_count]		= $this->coupon_order_sms['params'][$key];
							$reciver_order_no[$order_count]			= $this->coupon_order_sms['order_no'][$key];
							$reciver_order_cellphones[$order_count] = $this->coupon_order_sms['order_cellphone'][$key];
							$order_count					=$order_count+1;
						}

						$commonSmsData['coupon_released2']['phone'] = $reciver_order_cellphones;;
						$commonSmsData['coupon_released2']['params'] = $reciver_arr_params;
						$commonSmsData['coupon_released2']['order_no'] = $reciver_order_no;

					}
					if(count($commonSmsData) > 0){
						commonSendSMS($commonSmsData);
					}
				}
			}else{
				
				$result = $this->ordermodel->get_order($order_seq);
				
				# 중복거래요청 : allat 중복거래요청은 상점에서 전송하는 주문번호로 체크한다고 함.
				# 0431 (카드승인) 주문번호 중복
				# 0606 (계좌승인) 주문번호 중복
				# 0865 (가상계좌) 주문번호 중복
				# 1256 (휴대폰승인) 주문번호 중복
				# 1310 (상품권승인) 주문번호 중복
				# 1355 (정기과금) 주문번호 중복
				$step		= '';
				$except_code = array("0431","0606","0865","1256","1310","1355");
				# 주문번호 중복 오류이면
				if(in_array($REPLYCD,$except_code)){
					# 최초 호출되었을때 정상 결제 완료로 처리되었다는 가정하에
					# 주문번호로 조회하여 결제완료가 아닐때에만 결제 실패
					if($result['step'] != 25) $step = 99;
					
				}else{
					# 주문번호 중복 오류가 아니면 무조건 결제 실패
					$step = 99;
				}
				if($step == 99){
					// reply_cd 가 "0000" 아닐때는 에러 (자세한 내용은 매뉴얼참조)
					// reply_msg 는 실패에 대한 메세지
					$this->ordermodel->set_step($order_seq,99);
					$log_title =  '결제실패['.$REPLYCD.']';
					$log = "올엣 결제 실패". chr(10)."[" .$REPLYCD . $REPLYMSG . "]";
					$this->ordermodel->set_log($order_seq,'pay',$orders['order_user_name'],$log_title,$log);
				}
			}
			
			pageRedirect('../order/complete?no='.$order_seq,'','parent');
			pageClose();
	}

	//조회
	public function status()
	{		
		$this->send_for_provider = array();
		$providerList			= array();
		$pg						= config_load($this->config_system['pgCompany']);
		$at_cross_key 			= $pg['merchantKey'];
		
		$shopid					= $_POST['shop_id']; // 상점ID
		$order_seq				= $_POST['order_no']; // 주문번호
		$tx_seq_no				= $_POST['tx_seq_no']; // 거래일련번호
		$account_no				= $_POST['account_no']; // 가상계좌 계좌번호
		$bank_cd				= $_POST['bank_cd']; // 가상계좌 은행코드
		$common_bank_cd			= $_POST['common_bank_cd']; // 가상계좌 공동은행코드
		$apply_ymdhms			= $_POST['apply_ymdhms']; // 승인요청일
		$approval_ymdhms		= $_POST['approval_ymdhms']; // 가상계좌 채번일
		$income_ymdhms			= $_POST['income_ymdhms']; // 가상계좌 입금일
		$apply_amt				= $_POST['apply_amt']; // 채번금액
		$income_amt				= $_POST['income_amt']; // 입금금액
		$income_account_nm		= mb_convert_encoding($_POST['income_account_nm'],'UTF-8','EUC-KR'); // 입금자명
		$receipt_seq_no			= $_POST['receipt_seq_no']; // 현금영수증 일련번호
		$cash_approval_no		= $_POST['cash_approval_no']; // 현금영수증 승인번호
		$noti_currenttimemillis = $_POST['noti_currenttimemillis']; // 입금통보일
		$hash_value				= $_POST['hash_value']; // 해쉬 Data
		
		## 로그 변수 세팅
		$pg_log['pg']			= $this->config_system['pgCompany'];
		$pg_log['tno']			= $tx_seq_no;
		$pg_log['order_seq'] 	= $order_seq;
		$pg_log['depositor']	= $income_account_nm;
		$pg_log['amount']		= $income_amt;
		$pg_log['bank_code']	= $bank_cd;
		$pg_log['account']	= $account_no;
		foreach($pg_log as $k => $v){
			$v = trim($v);
			$pg_log[$k] = mb_convert_encoding($v,"UTF-8", "EUC-KR");
		}
		
		## 로그저장
		$pg_log['regist_date'] = date('Y-m-d H:i:s');
		$this->db->insert('fm_order_pg_log', $pg_log);
		
		## 주문 정보
		$orders = $this->ordermodel->get_order($order_seq);
		
		## 가격 검증
		if	($orders['pg_currency'] == 'KRW')
			$orders['settleprice']	= floor($orders['settleprice']);
			if($orders['settleprice'] != $income_amt){
				$log_title	= '결제실패';
				$log		= "ALLAT 결제 실패". chr(10)."[입금통보, 금액불일치]";
				$this->ordermodel->set_log($orders['order_seq'], 'pay', '시스템', $log_title, $log);
				echo "9999";
				exit;
			}
			
			// 해쉬데이터 검증
			$hash = md5($shopid . $at_cross_key . $order_seq . $noti_currenttimemillis);
			if($hash != $hash_value)
			{
				echo "9999";
				exit;
			}
			
			// 쇼핑몰 디비 처리
			if( $cash_approval_no ) { // 현금영수증 승인번호
				$data = array(
						'typereceipt'=>2,
						'cash_receipts_no' => $cash_approval_no
				);
			}
			
			if($orders['step'] < '25' || $orders['step'] > '85'){ // 결제이후 프로세스 진행 이후에는 결제확인 처리 하지 않음
				// sms 발송을 위한 변수 저장
				$this->coupon_reciver_sms = array();
				$this->coupon_order_sms = array();
				$this->send_for_provider = array();
				$this->ordermodel->set_step($order_seq,25,$data);
			}
			
			$log[] = date("Y-m-d H:i:s");
			$log[] = "입금자명:".$income_account_nm;
			$log[] = "입금금액:".$income_amt;
			$log[] = "은행코드:".$bank_cd;
			$log[] = "가상계좌 입금계좌번호:".$account_no;
			$log[] = "현금영수증 승인번호:".$cash_approval_no;
			
			$add_log = "";
			if($orders['orign_order_seq']) $add_log = "[재주문]";
			if($orders['admin_order']) $add_log = "[관리자주문]";
			if($orders['person_seq']) $add_log = "[개인결제]";
			$log_title = $add_log."결제확인"."(".$orders['payment'].")";
			$this->ordermodel->set_log($order_seq,'pay','시스템',$log_title,'');
			
			// 가상계좌 결제의 경우 현금영수증
			if( $orders['step'] < '25' || $orders['step'] > '85' ){
				$result = typereceipt_setting($orders['order_seq']);
			}
			
			$result_option = $this->ordermodel->get_item_option($order_seq);
			$result_suboption = $this->ordermodel->get_item_suboption($order_seq);
			
			// 출고량 업데이트를 위한 변수선언
			$r_reservation_goods_seq = array();
			$providerList				= array();
			
			// 해당 주문 상품의 출고예약량 업데이트
			if($result_option){
				foreach($result_option as $data_option){
					if($data_option['provider_seq']) $providerList[$data_option['provider_seq']]	= 1;
					
					// 출고량 업데이트를 위한 변수정의
					if(!in_array($data_option['goods_seq'],$r_reservation_goods_seq)){
						$r_reservation_goods_seq[] = $data_option['goods_seq'];
					}
				}
			}
			if($result_suboption){
				foreach($result_suboption as $data_suboption){
					// 출고량 업데이트를 위한 변수정의
					if(!in_array($data_suboption['goods_seq'],$r_reservation_goods_seq)){
						$r_reservation_goods_seq[] = $data_suboption['goods_seq'];
					}
				}
			}
			
			// 출고예약량 업데이트
			foreach($r_reservation_goods_seq as $goods_seq){
				$this->goodsmodel->modify_reservation_real($goods_seq);
			}
			
			// 결제확인 sms발송
			send_mail_step25($orders['order_seq']);
			if( $orders['sms_25_YN'] != 'Y'){
				$params['shopName']		= $this->config_basic['shopName'];
				$params['ordno']		= $orders['order_seq'];
				$params['user_name']	= $orders['order_user_name'];
				if($orders['order_cellphone']){
					$commonSmsData['settle']['phone'][] = $orders['order_cellphone'];
					$commonSmsData['settle']['params'][] = $params;
					$commonSmsData['settle']['order_seq'][] = $orders['order_seq'];
				}
				sendSMS_for_provider('settle', $providerList, $params);
				//입점관리자 SMS 데이터
				if(count($this->send_for_provider['order_cellphone']) > 0){
					$provider_count = 0;
					foreach($this->send_for_provider['order_cellphone'] as $key=>$value){
						$provider_msg[$provider_count]				= $this->send_for_provider['msg'][$key];
						$provider_order_cellphones[$provider_count] = $this->send_for_provider['order_cellphone'][$key];
						$provider_count								= $provider_count+1;
					}
					$commonSmsData['provider']['phone']				= $provider_order_cellphones;
					$commonSmsData['provider']['msg']				= $provider_msg;
				}
				$this->db->where('order_seq', $orders['order_seq']);
				$this->db->update('fm_order', array('sms_25_YN'=>'Y'));
			}
			
			if($orders['step'] < '25' || $orders['step'] > '85'){
				//티켓상품 자동 출고처리구문 순차진행을 위해 분리함 @2017-08-16
				ticket_payexport_ck($orders['order_seq']);

				//받는 사람 티켓상품 SMS 데이터
				if(count($this->coupon_reciver_sms['order_cellphone']) > 0){
					$order_count = 0;
					foreach($this->coupon_reciver_sms['order_cellphone'] as $key=>$value){
						$coupon_arr_params[$order_count]		= $this->coupon_reciver_sms['params'][$key];
						$coupon_order_no[$order_count]			= $this->coupon_reciver_sms['order_no'][$key];
						$coupon_order_cellphones[$order_count] = $this->coupon_reciver_sms['order_cellphone'][$key];
						$order_count					=$order_count+1;
					}

					$commonSmsData['coupon_released']['phone'] = $coupon_order_cellphones;;
					$commonSmsData['coupon_released']['params'] = $coupon_arr_params;
					$commonSmsData['coupon_released']['order_no'] = $coupon_order_no;
				}

				//주문자 티켓상품 SMS 데이터
				if(count($this->coupon_order_sms['order_cellphone']) > 0){
					$order_count = 0;
					foreach($this->coupon_order_sms['order_cellphone'] as $key=>$value){
						$reciver_arr_params[$order_count]		= $this->coupon_order_sms['params'][$key];
						$reciver_order_no[$order_count]			= $this->coupon_order_sms['order_no'][$key];
						$reciver_order_cellphones[$order_count] = $this->coupon_order_sms['order_cellphone'][$key];
						$order_count					=$order_count+1;
					}

					$commonSmsData['coupon_released2']['phone'] = $reciver_order_cellphones;;
					$commonSmsData['coupon_released2']['params'] = $reciver_arr_params;
					$commonSmsData['coupon_released2']['order_no'] = $reciver_order_no;
				}
			}
			if(count($commonSmsData) > 0){
				commonSendSMS($commonSmsData);
			}

			echo "0000";
	}
}