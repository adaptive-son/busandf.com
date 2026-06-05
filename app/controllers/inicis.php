<?php
/*
* inicis 크로스 브라우징 결제 모듈
* 2017-05-30 jhs create
* 수정될때 아래에 이력을 남겨주세요 (no. 날짜 이니셜 (내용))
* 1. 2017-06-14 jhs (상세 클래스 구현)
*/

if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/front_base".EXT);

class inicis extends front_base {

	private $pg_param;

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
		session_start();
		//app/order.php function pay에서 전달 해준 데이터
		$this->pg_param = json_decode(base64_decode($_POST["jsonParam"]),true);
		
		$pg_param = array();
		
		global $pg;
		$pg = config_load($this->config_system['pgCompany']);

		
		
		if( $pg['nonInterestTerms'] == 'manual' &&  isset($pg['pcCardCompanyCode']) ){
			foreach($pg['pcCardCompanyCode'] as $key => $code){
				$arr = explode(',',$pg['pcCardCompanyTerms'][$key]);
				$terms = array();
				foreach($arr as $term){
					$terms[] = sprintf('%02d',$term);
				}
				$codes[] = $code . '-' . implode(':',$terms);
			}
			$pg_param['inicis_noint_quota'] = implode(',',$codes);
		}
		
		$pg_param = array_merge($pg_param,$this->pg_param);

		//과세, 부가세 추가 :: 2018-01-02 lkh
		$pg_param['comm_free_mny']	= $pg_param['freeprice'];
		$pg_param['comm_tax_mny']	= $pg_param['comm_tax_mny'];
		$pg_param['comm_vat_mny']	= $pg_param['comm_vat_mny'];

		$orders = $this->ordermodel -> get_order($pg_param['order_seq']);
		$param['buyername'] = $orders['order_user_name'];
		$param['buyeremail'] = $orders['order_email'];
		$param['buyertel'] = $orders['order_cellphone'];
		$pg_param['quotaopt']  = $pg['interestTerms'];
		
		//결제수단 입력
		//입력가능한 코드 :
		//Card,DirectBank,HPP,Vbank,kpay,Swallet,Paypin,EasyPay,PhoneBill
		//GiftCard,EWallet,onlypoint,onlyocb,onyocbplus,onlygspt,onlygsptplus,onlyupnt,onlyupntplus
		$payment = str_replace('escrow_','',$pg_param['payment']);
		switch($payment){
			case "card" : $gopaymethod= "Card"; break;
			case "account" : $gopaymethod= "DirectBank"; break;
			case "virtual" : $gopaymethod= "Vbank"; break;
			case "cellphone" : $gopaymethod= "HPP"; break;
		}
		/* ################ 16.12.29 gcs 장다혜 : 가상계좌 사용시 입금기한 고정 s */
		$order_config = config_load('order');
		if($order_config['autocancel'] == 'y')
			$vcard_date = date('Ymd',strtotime("+".$order_config['cancelDuration']." day", time()));
			/* ################ 16.12.29 gcs 장다혜 : 가상계좌 사용시 입금기한 고정 e */
			if ($vcard_date) {
				$acceptmethod			= "SKIN(ORIGINAL):HPP(2):no_receipt:Vbank({$vcard_date})";
			}else{
				$acceptmethod			= "SKIN(ORIGINAL):HPP(2):no_receipt";
			}
			if($payment != $pg_param['payment']){
				$pg_param['escorw']		= 1;
				$pg_param['payment']	= $payment;
				$pg['mallCode']			= $pg['escrowMallCode'];
				$pg['signKey']		=  $pg['escrowSignKey'];
				$acceptmethod .= ":useescrow";
			}
			
			if($pg['mallCode'] == "GBFINIpayTest") $pg['mallCode'] = "INIpayTest";
			if($pg['mallCode'] == "GBF_INIpayTest") $pg['mallCode'] = "INIpayTest";
			
			$param['mallCode'] = $pg['mallCode'];
			
			$quotabase	= "";
			$cardNoInterestQuota = "";
			
			//할부개월 생성
			if($pg['interestTerms']){
				for($inter_i=2;$inter_i <= $pg['interestTerms'];$inter_i++){
					$arr_terms[] = $inter_i;
				}
				$quotabase= implode(':',$arr_terms);
			}
			
			//무이자 할부개월 생성
			if($pg['nonInterestTerms'] == 'manual'){
				if($pg['pcCardCompanyCode']){
					foreach($pg['pcCardCompanyCode'] as $k_cardCompanyCode => $data_cardCompanyCode){
						if($data_cardCompanyCode && $pg['pcCardCompanyTerms'][$k_cardCompanyCode]){
							$r_cardCompanyCode[] = $data_cardCompanyCode."-".str_replace(",",":",$pg['pcCardCompanyTerms'][$k_cardCompanyCode]);
						}
					}
					if($r_cardCompanyCode){
						$cardNoInterestQuota .= implode(',',$r_cardCompanyCode);
					}
				}
			}
			
			
			require_once(dirname(__FILE__).'/../../pg/inicis/libs/INIStdPayUtil.php');
			$SignatureUtil = new INIStdPayUtil();
		
		
		//############################################
		// 1.전문 필드 값 설정(***가맹점 개발수정***)
		//############################################
		// 여기에 설정된 값은 Form 필드에 동일한 값으로 설정
		$mid 			= $pg['mallCode'];  							// 가맹점 ID(가맹점 수정후 고정)
		if( $mid== 'GBF_INIpayTest' )	$mid= "INIpayTest";				//gabia test
		if( $mid== 'GBFINIpayTest' )	$mid= "INIpayTest";				//gabia test
		
		//인증
		$signKey 		= $pg['signKey']; 							// 가맹점에 제공된 키(이니라이트키) (가맹점 수정후 고정) !!!절대!! 전문 데이터로 설정금지
		$timestamp 		= $SignatureUtil->getTimestamp();   			// util에 의해서 자동생성
		$orderNumber 	= $pg_param['order_seq']; 						// 가맹점 주문번호(가맹점에서 직접 설정)
		$price 			= $pg_param['settle_price'];        			// 상품가격(특수기호 제외, 가맹점에서 직접 설정)
		
		//
		//###################################
		// 2. 가맹점 확인을 위한 signKey를 해시값으로 변경 (SHA-256방식 사용)
		//###################################
		$mKey 					= $SignatureUtil->makeHash($signKey, "sha256");
		
		/*
		 **** 위변조 방지체크를 signature 생성 ***
		 * oid, price, timestamp 3개의 키와 값을
		 * key=value 형식으로 하여 '&'로 연결한 하여 SHA-256 Hash로 생성 된값
		 * ex) oid=INIpayTest_1432813606995&price=819000&timestamp=2012-02-01 09:19:04.004
		 * key기준 알파벳 정렬
		 * timestamp는 반드시 signature생성에 사용한 timestamp 값을 timestamp input에 그데로 사용하여야함
		 */
		$params = array(
				"oid" => $orderNumber,
				"price" => $price,
				"timestamp" => $timestamp
		);
		
		$sign		= $SignatureUtil->makeSignature($params);
		
		$http_host 	= $_SERVER['HTTP_HOST'];
		$http_protocol = $_SERVER['HTTPS'] ? 'https' : 'http';

		/* 기타 */
		$siteDomain = $http_protocol."://".$http_host."/inicis"; //가맹점 도메인 입력
		
		// 페이지 URL에서 고정된 부분을 적는다.
		// Ex) returnURL이 http://localhost:8082/demo/INIpayStdSample/INIStdPayReturn.jsp 라면
		//                 http://localhost:8082/demo/INIpayStdSample 까지만 기입한다.
		
		/*Payment 변수 설정*/
		$param["mid"] 			= $mid;
		$param["oid"] 			= $orderNumber;
		$param["price"] 		= $price;
		$param["timestamp"] 	= $timestamp;
		$param["signature"] 	= $sign;
		$param["returnUrl"] 	= $siteDomain."/receive";
		$param["mKey"] 			= $mKey;
		$param["closeUrl"] 		= $siteDomain."/payClose";
		$param["popupUrl"] 		= $siteDomain."/payPopup";
		$param["version"] 		= "1.0";
		$param["goodname"] 		= $pg_param['goods_name'];
		$param["currency"] 		= "WON";
		$param["buyername"] 	= $orders['order_user_name'];
		$param["buyertel"] 		= $orders['order_cellphone'];
		$param["buyeremail"] 	= $orders['order_email'];
		$param["timestamp"] 	= $timestamp;
		$param["gopaymethod"] 	= $gopaymethod;
		$param["nointerest"] 	= $cardNoInterestQuota;
		$param["quotabase"] 	= $quotabase;
		$param["acceptmethod"] 	= $acceptmethod;
		//과세, 부가세 추가 :: 2018-01-02 lkh
		$param['taxfree']		= $pg_param['freeprice']; // 비과세
		//$param['comm_tax_mny']= $pg_param['comm_tax_mny']; // 과세
		$param['tax']			= $pg_param['comm_vat_mny']; // 부가세
		/*Payment 변수 설정*/
		// 모바일 일경우 모바일 결제창
		if( $this->_is_mobile_agent)
		{
			//if($this->pg_param['mobilenew'] == 'y') $this->pg_open_script();
			echo("<form name='mobile_settle_form' method='post' action='../inicis_mobile/inicis'>");
			echo("<input type='hidden' name='order_seq' value='".$this->pg_param['order_seq']."' />");
			echo("<input type='hidden' name='goods_name' value='".$this->pg_param['goods_name']."' />");
			echo("<input type='hidden' name='goods_seq' value='".$this->pg_param['goods_seq']."' />");
			//echo("<input type='hidden' name='mobilenew' value='".$this->pg_param['mobilenew']."' />");
			echo("</form>");
			echo("<script>document.mobile_settle_form.submit();</script>");
			exit;
		}
		
		$this->template->assign('param',$param);
		$this->template->template_dir = BASEPATH."../order";
		$this->template->compile_dir = BASEPATH."../_compile/";
		$this->template->define(array('tpl'=>'_inicis_nax.html'));
		$this->template->print_('tpl');
	}
	
	
	/**
	 * 결제창 클로징
	 */
	public function payClose(){
		$this->template->template_dir = BASEPATH."../order";
		$this->template->compile_dir = BASEPATH."../_compile/";
		$this->template->define(array('tpl'=>'_inicis_close.html'));
		$this->template->print_('tpl');
	}
	
	/**
	 * popup 결제창 용 함수
	 */
	public function payPopup(){
		$this->template->template_dir = BASEPATH."../order";
		$this->template->compile_dir = BASEPATH."../_compile/";
		$this->template->define(array('tpl'=>'_inicis_popup.html'));
		$this->template->print_('tpl');
	}

	 /*
	 * [최종결제요청 페이지(STEP2)]
	 *
	 */
	public function receive()
	{
		session_start();
		require_once(dirname(__FILE__).'/../../pg/inicis/libs/INIStdPayUtil.php');
		require_once(dirname(__FILE__).'/../../pg/inicis/libs/HttpClient.php');
		
		global $pg;
		$pg = config_load($this->config_system['pgCompany']);
		
		$param = array();
		$util = new INIStdPayUtil();
		
		try {
			
			//#############################
			// 인증결과 파라미터 일괄 수신
			//#############################
			$param = $_REQUEST;
			
			//#####################
			// 인증이 성공일 경우만
			//#####################
			if (strcmp("0000", $_REQUEST["resultCode"]) == 0) {
				
				//############################################
				// 1.전문 필드 값 설정(***가맹점 개발수정***)
				//############################################;
				
				$mid 			= $_REQUEST["mid"];     					// 가맹점 ID 수신 받은 데이터로 설정
				if ($mid == $pg['escrowMallCode']){
					$signKey 		= $pg['escrowSignKey']; 				// 가맹점에 제공된 키(이니라이트키) (가맹점 수정후 고정) !!!절대!! 전문 데이터로 설정금지
				}else{
					$signKey 		= $pg['signKey']; 						// 가맹점에 제공된 키(이니라이트키) (가맹점 수정후 고정) !!!절대!! 전문 데이터로 설정금지
				}
				$timestamp 		= $util->getTimestamp();   					// util에 의해서 자동생성
				$charset 		= "UTF-8";        							// 리턴형식[UTF-8,EUC-KR](가맹점 수정후 고정)
				$format 		= "JSON";        							// 리턴형식[XML,JSON,NVP](가맹점 수정후 고정)
				
				$authToken 		= $_REQUEST["authToken"];   				// 취소 요청 tid에 따라서 유동적(가맹점 수정후 고정)
				$authUrl 		= $_REQUEST["authUrl"];    					// 승인요청 API url(수신 받은 값으로 설정, 임의 세팅 금지)
				$netCancel 		= $_REQUEST["netCancelUrl"];   				// 망취소 API url(수신 받은f값으로 설정, 임의 세팅 금지)
				
				$mKey 			= hash("sha256", $signKey);					// 가맹점 확인을 위한 signKey를 해시값으로 변경 (SHA-256방식 사용)
				
				//#####################
				// 2.signature 생성
				//#####################
				$signParam["authToken"] 	= $authToken;  	// 필수
				$signParam["timestamp"] 	= $timestamp;  	// 필수
				// signature 데이터 생성 (모듈에서 자동으로 signParam을 알파벳 순으로 정렬후 NVP 방식으로 나열해 hash)
				$signature = $util->makeSignature($signParam);
				
				
				//#####################
				// 3.API 요청 전문 생성
				//#####################
				$authMap["mid"] 			= $mid;   		// 필수
				$authMap["authToken"] 		= $authToken; 	// 필수
				$authMap["signature"] 		= $signature; 	// 필수
				$authMap["timestamp"] 		= $timestamp; 	// 필수
				$authMap["charset"] 		= $charset;  	// default=UTF-8
				$authMap["format"] 			= $format;  	// default=XML
				
				
				try {
					
					$httpUtil = new HttpClient();
					
					//#####################
					// 4.API 통신 시작
					//#####################
					
					$authResultString = "";
					
					if ($httpUtil->processHTTP($authUrl, $authMap)) {
						$authResultString = $httpUtil->body;
					} else {						
						throw new Exception("Http Connect Error");
						//'결제 실패하였습니다.'
						pageBack(getAlert('os217').$s);
					}
					
					//############################################################
					//5.API 통신결과 처리(***가맹점 개발수정***)
					//############################################################
					$resultMap = json_decode($authResultString, true);
					
					/*************************  결제보안 추가 2016-05-18 START ****************************/
					$secureMap["mid"]		= $mid;							//mid
					$secureMap["tstamp"]	= $timestamp;					//timestemp
					$secureMap["MOID"]		= $resultMap["MOID"];			//MOID
					$secureMap["TotPrice"]	= $resultMap["TotPrice"];		//TotPrice
					
					// signature 데이터 생성
					$secureSignature = $util->makeSignatureAuth($secureMap);
					/*************************  결제보안 추가 2016-05-18 END ****************************/
					
					if ((strcmp("0000", $resultMap["resultCode"]) == 0) && (strcmp($secureSignature, $resultMap["authSignature"]) == 0) ){	//결제보안 추가 2016-05-18\
						
						$tno			= $resultMap['tid'];
						$res_cd			= $resultMap['resultCode'];
						$res_msg		= $resultMap['resultMsg'];
						$pay_method		= $resultMap['payMethod'];
						$ordr_idxx		= $resultMap['MOID'];
						$settleprice	= $resultMap['TotPrice'];
						$app_time		= $resultMap['applDate'] . " " . $resultMap['applTime'];
						$app_no			= $resultMap['applNum'];
						$noinf			= $resultMap['CARD_Interest'];
						$card_cd		= $resultMap['CARD_Code'];
						$account		= $resultMap['VACT_Num'];
						$bank_code		= $resultMap['VACT_BankCode'];
						$va_date		= $resultMap['VACT_Date']. " " . $resultMap['VACT_Time'];
						$depositor		= $resultMap['VACT_Name'];
						$biller			= $resultMap['VACT_InputName'];
						$mobile_no		= $resultMap['HPP_Num'];
						$quota			= $resultMap['CARD_Quota'];
						
						## 주문서 정보 가져오기
						$orders = $this->ordermodel->get_order($ordr_idxx);
						
						
						// 주문 결제수단 업데이트
						$escw_yn = 'N';
						if( preg_match('/escrow/',$orders['payment']) ) $escw_yn = 'Y';
						$use_pay_method = $pay_method;
						$order_seq 		= $ordr_idxx;
						$r_use_pay_method = array(
								'VCard'=>'card',
								'Card'=>'card',
								'DirectBank'=>'account',
								'VBank'=>'virtual',
								'HPP'=>'cellphone'
						);
						if($use_pay_method) $order_payment = $r_use_pay_method[$use_pay_method];
						if($escw_yn == 'Y' && $order_payment) $order_payment = 'escrow_'.$order_payment;
						if($order_payment){
							$query = "update fm_order set payment=? where order_seq=?";
							$this->db->query($query,array($order_payment,$order_seq));
						}
						
						if ( $pay_method == "VBank") {
							$arr = code_load('inicisBankCode',$bank_code);
							$bank_name = $arr[0]['value'];
						}
						// 로그 저장
						$pg_log['pg']			= $this->config_system['pgCompany'];
						$pg_log['tno'] 			= $tno;
						$pg_log['order_seq'] 	= $ordr_idxx;
						$pg_log['amount'] 		= $settleprice;
						$pg_log['app_time'] 	= $app_time;
						$pg_log['app_no'] 		= $app_no;
						$pg_log['card_cd'] 		= $card_cd;
						//$pg_log['card_name'] 	= $CARD_NM;
						$pg_log['noinf'] 		= $noinf;
						$pg_log['quota'] 		= $quota;
						$pg_log['bank_name'] 	= $bank_name;
						$pg_log['bank_code'] 	= $bank_code;
						$pg_log['depositor'] 	= $depositor;
						$pg_log['account'] 		= $account;
						$pg_log['biller']		= $biller;
						$pg_log['commid'] 		= $mobile_no;
						$pg_log['va_date'] 		= $va_date;
						$pg_log['res_cd'] 		= $res_cd;
						$pg_log['res_msg'] 		= $res_msg;
						/**foreach($pg_log as $k => $v){
						 $v = trim($v);
						 if($k == 'bank_name') break;
						 $pg_log[$k] = mb_convert_encoding($v,"UTF-8", "EUC-KR");
						 }**/
						$pg_log['regist_date'] = date('Y-m-d H:i:s');
						$this->db->insert('fm_order_pg_log', $pg_log);
						
						$pg = config_load($this->config_system['pgCompany']);
						
						// 주문 상품 재고 체크
						$runout = false;
						$cfg['order'] = config_load('order');
						$result = $this->ordermodel->get_item_option($ordr_idxx);
						$data_item_option = $result;
						$result_option = $result;
						$result = $this->ordermodel->get_item_suboption($ordr_idxx);
						$result_suboption = $result;
						
						// 주문 처리
						if($runout == false && $res_cd == "00" ):
						// 주문서 정보 가져오기
						$data_shipping	= $this->ordermodel->get_order_shipping($ordr_idxx);
						
						// 회원 마일리지 차감
						if( $orders['emoney']>0 && $orders['member_seq'] && $orders['emoney_use']=='none')
						{
							$params = array(
									'gb'		=> 'minus',
									'type'		=> 'order',
									'emoney'	=> $orders['emoney'],
									'ordno'		=> $ordr_idxx,
									'memo'		=> "[차감]주문 ({$ordr_idxx})에 의한 마일리지 차감",
									'memo_lang'	=> $this->membermodel->make_json_for_getAlert("mp260",$ordr_idxx),   // [차감]주문 (%s)에 의한 마일리지 차감
							);
							$this->membermodel->emoney_insert($params, $orders['member_seq']);
							$this->ordermodel->set_emoney_use($ordr_idxx,'use');
						}
						
						// 회원 예치금 차감
						if( $orders['cash']>0 && $orders['member_seq'] && $orders['cash_use']=='none')
						{
							$params = array(
									'gb'		=> 'minus',
									'type'		=> 'order',
									'cash'		=> $orders['cash'],
									'ordno'		=> $ordr_idxx,
									'memo'		=> "[차감]주문 ({$ordr_idxx})에 의한 예치금 차감",
									'memo_lang'	=> $this->membermodel->make_json_for_getAlert("mp261",$ordr_idxx),   // [차감]주문 (%s)에 의한 예치금 차감
							);
							$this->membermodel->cash_insert($params, $orders['member_seq']);
							$this->ordermodel->set_cash_use($ordr_idxx,'use');
						}
						
						//상품쿠폰사용
						if($data_item_option) foreach($data_item_option as $item_option){
							if($item_option['download_seq']) $this->couponmodel->set_download_use_status($item_option['download_seq'],'used');
						}
						//배송비쿠폰사용 @2015-06-22 pjm
						if($data_shipping) foreach($data_shipping as $shipping){
							if($shipping['shipping_coupon_down_seq']) $this->couponmodel->set_download_use_status($shipping['shipping_coupon_down_seq'],'used');
						}
						//배송비쿠폰사용(사용안함)
						if($orders['download_seq']) $this->couponmodel->set_download_use_status($orders['download_seq'],'used');
						
						//프로모션코드 상품/배송비 할인 사용처리
						$this->promotionmodel->setPromotionpayment($orders);
						
						// 장바구니 비우기
						if( $orders['mode'] ){
							$this->cartmodel->delete_mode($orders['mode']);
						}
						
						if ( $pay_method == "VBank")
						{
							$virtual_account =  $bank_name." ".$account.' '.$biller;
							
							$data = array(
									'virtual_account' => $virtual_account,
									'virtual_date' => $va_date,
									'pg_transaction_number' => $tno
							);
							
							$this->ordermodel->set_step($ordr_idxx,15,$data);
							$log = "이니시스 가상계좌 주문접수". chr(10)."[" .$res_cd . $res_msg . "]" . chr(10). implode(chr(10),$data);
							
							$add_log = "";
							$etc_log = "";
							if($orders['orign_order_seq']) $add_log = "[재주문]";
							if($orders['admin_order']) $add_log = "[관리자주문]";
							if($orders['person_seq']) $add_log = "[개인결제]";
							$log_title =  $add_log."주문접수"."(".$orders['mpayment'].")".$etc_log;
							$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);
							
							$mail_step = 15;
						}
						else
						{
							$data = array(
									'pg_transaction_number' => $tno,
									'pg_approval_number' => $app_no
							);
							
							$this->coupon_reciver_sms = array();
							$this->coupon_order_sms = array();
							$order_count = 0;
							$this->ordermodel->set_step($ordr_idxx,25,$data);
							$log = "이니시스 결제 확인". chr(10)."[" .$res_cd . $res_msg . "]" . chr(10). implode(chr(10),$data);
							$add_log = "";
							if($orders['orign_order_seq']) $add_log = "[재주문]";
							if($orders['admin_order']) $add_log = "[관리자주문]";
							if($orders['person_seq']) $add_log = "[개인결제]";
							$log_title =  $add_log."결제확인"."(".$orders['mpayment'].")";
							$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);
						
							// 계좌이체 결제의 경우 현금영수증
							if( preg_match('/account/',$orders['payment']) ){
								$result = typereceipt_setting($orders['order_seq']);
							}

							$mail_step = 25;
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

						if($mail_step  == '25') {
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
						
						endif;
						
						/*******************************************************************
						 * 7. DB연동 실패 시 강제취소									  *
						 *																 *
						 * 지불 결과를 DB 등에 저장하거나 기타 작업을 수행하다가 실패하는  *
						 * 경우, 아래의 코드를 참조하여 이미 지불된 거래를 취소하는 코드를 *
						 * 작성합니다.													 *
						 *******************************************************************/
						$cancelFlag = "false";
						if($runout == true && $res_cd == "00"):
						// 주문취소
						$this->ordermodel->set_step($ordr_idxx,95);
						$log = "[" .$res_cd . $res_msg . "] 재고부족  결제취소";
						$this->ordermodel->set_log($ordr_idxx,'pay','주문자','결제취소',$log);
						$cancelFlag = "true";
						endif;
						if($res_cd != "00"):
						/**
						 ** 중복거래요청시 예외처리
						 ** 400631|거래 중복 오류 (Timestamp 중복)
						 **/
						if(!$orders['order_user_name']) $orders['order_user_name'] = "주문자";
						if ( $res_cd != "400631" && strpos($res_msg, "400631") === false ) :
						$this->ordermodel->set_step($ordr_idxx,99);
						$log = "이니시스 결제 실패". chr(10)."[" .$res_cd . $res_msg . "]";
						$log_title =  '결제실패['.$res_cd.']';
						$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);
						
						$cancelFlag = "true";
						endif;
						endif;
						
						// $cancelFlag를 "ture"로 변경하는 condition 판단은 개별적으로
						// 수행하여 주십시오.
						if($cancelFlag == "true")
						{
							$TID = $tid;
							$inipay->SetField("type", "cancel"); // 고정
							$inipay->SetField("tid", $TID); // 고정
							$inipay->SetField("cancelmsg", "DB FAIL"); // 취소사유
							$inipay->startAction();
							if($res_cd == "00")
							{
								$inipay->MakeTXErrMsg(MERCHANT_DB_ERR,"Merchant DB FAIL");
							}
						}
						
						if($orders['order_seq']){
							pageRedirect('../order/complete?no='.$orders['order_seq'],'','parent');
						}else{
							//'결제 실패하였습니다.'
							pageBack(getAlert('os217'));
						}
					}
				}catch (Exception $e) {
					//####################################
					// 실패시 처리(***가맹점 개발수정***)
					//####################################
					//---- db 저장 실패시 등 예외처리----//
					$s = $e->getMessage() . ' (오류코드:' . $e->getCode() . ')';
					//'결제 실패하였습니다.'
					pageBack(getAlert('os217').$s);
					
				}
			} else {
				//'결제 실패하였습니다.'
				pageBack(getAlert('os217')."####인증실패####");
			}
		}catch (Exception $e) {
			$s = $e->getMessage() . ' (오류코드:' . $e->getCode() . ')';
			//'결제 실패하였습니다.'
			pageBack(getAlert('os217').$s);
		}

	}

	//조회
	public function status()
	{


	}
}