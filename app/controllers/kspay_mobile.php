<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/front_base".EXT);
class kspay_mobile extends front_base {
	public function __construct(){
		parent::__construct();
		$this->load->helper('order');
		$this->load->helper('shipping');
	}

	public function kspay_wh_result()
	{
		require dirname(__FILE__)."/../../pg/kspay/KSPayWebHost_mobile.inc"; // library [수정불가]

		$this->load->model('cartmodel');
		$this->load->model('ordermodel');
		$this->load->model('membermodel');
		$this->load->model('couponmodel');
		$this->load->model('promotionmodel');
		$this->load->model('goodsmodel');

		$pg				= config_load($this->config_system['pgCompany']);
		$rcid			= $_POST["reCommConId"];
		$rctype			= $_POST["reCommType"];
		$rhash			= $_POST["reHash"];

		$orders	= $this->ordermodel->get_order($_POST['sndOrdernumber']);
		## 가격 검증
		if	($orders['pg_currency'] == 'KRW')
			$orders['settleprice']	= floor($orders['settleprice']);
		if($orders['settleprice'] != $_POST['sndAmount']){
			$log_title	= '결제실패';
			$log			= "KSPAY 모바일 결제 실패". chr(10)."[금액불일치]";
			$this->ordermodel->set_log($orders['order_seq'], 'pay', '시스템', $log_title, $log);
			pageBack('결제 실패하였습니다.');
			exit;
		}

		// rcid 없으면 결제를 끝까지 진행하지 않고 중간에 결제취소 
		$ipg			= new KSPayWebHost($rcid, null);

		$authyn			= '';
		$trno			= '';
		$trddt			= '';
		$trdtm			= '';
		$amt			= '';
		$authno			= '';
		$msg1			= '';
		$msg2			= '';
		$ordno			= '';
		$isscd			= '';
		$aqucd			= '';
		$temp_v			= '';
		$kspay_result	= '';
		$resultcd		= '';

		//업체에서 추가하신 인자값을 받는 부분입니다
		$a				=  $_POST['a'];
		$b				=  $_POST['b'];
		$c				=  $_POST['c'];
		$d				=  $_POST['d'];

		if ($ipg->send_msg("1"))
		{
			$authyn		= $ipg->getValue("authyn");		//승인상태
			$trno		= $ipg->getValue("trno"  );		//거래번호
			$trddt		= $ipg->getValue("trddt" );		//거래일자
			$trdtm		= $ipg->getValue("trdtm" );		//거래시간
			$amt		= $ipg->getValue("amt"   );		//금액
			$authno		= $ipg->getValue("authno");		//승인번호
			$msg1		= $ipg->getValue("msg1"  );		//메세지1(휴대폰결제시 응답메세지)
			$msg2		= $ipg->getValue("msg2"  );		//메세지2(휴대폰결제시 휴대폰번호)
			$ordno		= $ipg->getValue("ordno" );		//주문번호
			$isscd		= $ipg->getValue("isscd" );		//발급사코드(가상계좌결제시 가상계좌번호)
			$aqucd		= $ipg->getValue("aqucd" );		//매입사코드
			//$temp_v	 = $ipg->getValue("temp_v");
			$kspay_result	= $ipg->getValue("result");		//결제수단

			if (!empty($authyn) && 1 == strlen($authyn))
			{
				if ($authyn == "O")
				{
					$resultcd = "0000";
				}else
				{
					$resultcd = trim($authno);
				}
				$ipg->send_msg("3");
			}

			if (!empty($msg1)) $msg1	= iconv('EUC-KR','UTF-8', $msg1);
			if (!empty($msg2)) $msg2	= iconv('EUC-KR','UTF-8', $msg2);

			$ordr_idxx = $ordno;

			// 주문서 정보 가져오기 재정의 @2017-03-29
			if(!$orders['order_seq']) $orders	= $this->ordermodel->get_order($ordr_idxx);

			if(!$orders['order_user_name']) $orders['order_user_name'] = "주문자";

			if (!empty($authyn) && 1 == strlen($authyn) && ($orders['step'] < 25 || $orders['step'] > 85) ){
				if ($authyn == 'O'){
					/* = -------------------------------------------------------------------------- = */
					/* =   06-1. 승인 결과 DB 처리(res_cd == '0000')                                = */
					/* = -------------------------------------------------------------------------- = */
					/* =        각 결제수단을 구분하시어 DB 처리를 하시기 바랍니다.                 = */
					/* = -------------------------------------------------------------------------- = */
					// 주문 상품 재고 체크
					$runout				= false;
					$cfg['order']		= config_load('order');
					$result				= $this->ordermodel->get_item_option($ordr_idxx);
					$data_item_option	= $result;
					$result_option		= $result;
					$result				= $this->ordermodel->get_item_suboption($ordr_idxx);
					$result_suboption	= $result;
					$data_shipping		= $this->ordermodel->get_order_shipping($ordr_idxx);

					// 회원 마일리지 차감
					if( $orders['emoney']>0 && $orders['member_seq'] && $orders['emoney_use']=='none')
					{
						$params	= array(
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
						if($item_option['download_seq'])
							$this->couponmodel->set_download_use_status($item_option['download_seq'],'used');
					}
					//배송비쿠폰사용 @2015-06-22 pjm
					if($data_shipping) foreach($data_shipping as $shipping){
						if($shipping['shipping_coupon_down_seq']) $this->couponmodel->set_download_use_status($shipping['shipping_coupon_down_seq'],'used');
					} 

					//배송비쿠폰사용(사용안함)
					if($orders['download_seq'])
						$this->couponmodel->set_download_use_status($orders['download_seq'],'used');

					//프로모션코드 상품/배송비 할인 사용처리 @2017-01-23
					$this->promotionmodel->setPromotionpayment($orders);

					// 장바구니 비우기
					if( $orders['mode'] )
						$this->cartmodel->delete_mode($orders['mode']);

					// 06-1-3. 가상계좌
					if ( $kspay_result == "6" || $kspay_result == "6001" ){
						switch($authno){
							case "04":	$bank_name = "국민은행";		break;
							case "11":	$bank_name = "농협중앙회";	break;
							case "26":	$bank_name = "신한은행";		break;
							case "20":	$bank_name = "우리은행";		break;
							case "23":	$bank_name = "SC제일은행";	break;
							case "03":	$bank_name = "기업은행";		break;
							case "71":	$bank_name = "우체국";		break;
							case "27":	$bank_name = "시티은행";		break;
							case "32":	$bank_name = "부산은행";		break;
							case "39":	$bank_name = "경남은행";		break;
							case "37":	$bank_name = "전북은행";		break;
							case "34":	$bank_name = "광주은행";		break;
							case "31":	$bank_name = "대구은행";		break;
							case "05":	$bank_name = "외환은행";		break;
							case "E0":	$bank_name = "삼성증권";		break;
						}
						$virtual_account	= $bank_name . " " . $isscd . " " . $depositor;

						//현금영수증발급
						if($cash_authno){
							$data	= array(	'typereceipt'			=> 2,
												'cash_receipts_no'		=> $cash_authno,
												'virtual_account'		=> $virtual_account,
												'virtual_date'			=> $va_date,
												'pg_transaction_number'	=> $trno,
												'pg_approval_number'	=> $authno);
						}else{
							$data	= array(	'virtual_account'		=> $virtual_account,
												'virtual_date'			=> $va_date,
												'pg_transaction_number'	=> $trno,
												'pg_approval_number'	=> $authno);
						}
						$this->ordermodel->set_step($ordr_idxx, 15, $data);

						// 주문 로그저장
						$log	= "KSNET 가상계좌 주문접수". chr(10)."[" .$res_cd . $res_msg . "]" . chr(10). implode(chr(10),$data);
						$add_log = "";
						if($orders['orign_order_seq']) $add_log = "[재주문]";
						if($orders['admin_order']) $add_log = "[관리자주문]";
						if($orders['person_seq']) $add_log = "[개인결제]";
						$log_title =  $add_log."주문접수"."(".$orders['mpayment'].")";
						$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);

					}else{

						//PG모듈에서 현금영수증발급시
						if($cash_authno){
							$data	= array(	'typereceipt'			=> 2,
												'cash_receipts_no'		=> $cash_authno,
												'pg_transaction_number'	=> $trno,
												'pg_approval_number'	=> $authno);
						}else{
							$data	= array(	'pg_transaction_number'	=> $trno,
												'pg_approval_number'	=> $authno);
						}
						$this->coupon_reciver_sms = array();
						$this->coupon_order_sms = array();
						$order_count = 0;

						$this->ordermodel->set_step($ordr_idxx,25,$data);

						$card_tmp	= code_load('kspayCardCode',$isscd);
						$card_name = $card_tmp[0]['value'];

						// 결제 로그저장
						$log	= "KSNET 결제 확인". chr(10)."[" .$res_cd . $res_msg . "]" . chr(10). implode(chr(10),$data);
						$add_log = "";
						if($orders['orign_order_seq']) $add_log = "[재주문]";
						if($orders['admin_order']) $add_log = "[관리자주문]";
						if($orders['person_seq']) $add_log = "[개인결제]";
						$log_title =  $add_log."결제확인"."(".$orders['mpayment'].")";
						$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);

						// 계좌이체 결제의 경우 현금영수증
						if( preg_match('/account/',$orders['payment']) ){
							typereceipt_setting($orders['order_seq']);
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

				}else{

					/* = -------------------------------------------------------------------------- = */
					/* =   06.-2 승인 및 실패 결과 DB처리                                             = */
					/* ============================================================================== */

						# 실패코드중 중복거래요청 코드 예외처리.
						if($res_cd != "P10H"){

							$this->ordermodel->set_step($ordr_idxx,99);
							// 결제 실패 로그 저장
							$log_title =  '결제실패['.$resultcd.']';
							$log = "KSPAY 결제 실패". chr(10)."[" .$resultcd . $msg1 . "]";
							$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);

						}
					/* = -------------------------------------------------------------------------- = */
					/* =   06. 승인 및 실패 결과 DB 처리 END                                        = */
					/* = ========================================================================== = */
				}

				## 로그 저장 변수 세팅
				$pg_log['pg']	= $this->config_system['pgCompany'];
				$pg_log['res_cd']		= $res_cd;
				$pg_log['res_msg']		= $res_msg;
				$pg_log['order_seq']	= $ordr_idxx;
				$pg_log['tno']			= $trno;
				$pg_log['amount']		= $amt;
				$pg_log['card_cd'] 		= $isscd;
				$pg_log['card_name'] 	= $card_name;
				$pg_log['app_no'] 		= $authno;
				$pg_log['app_time'] 	= $trdtm;
				$pg_log['noinf'] 		= $noinf;
				$pg_log['quota'] 		= $quota;
				$pg_log['bank_code'] 	= $authno;
				$pg_log['bank_name']	= $bank_name;
				$pg_log['depositor'] 	= $depositor;
				$pg_log['account'] 		= $isscd;
				$pg_log['va_date'] 		= $va_date;
				$pg_log['commid'] 		= $commid;
				$pg_log['mobile_no']	= $mobile_no;
				$pg_log['escw_yn']		= $escw_yn;
				foreach($pg_log as $k => $v){
					$v = trim($v);
					if(!in_array($k,array("bank_name","card_name"))) $pg_log[$k] = mb_convert_encoding($v,"UTF-8", "EUC-KR");
				}
				$pg_log['regist_date'] = date('Y-m-d H:i:s');
				$this->db->insert('fm_order_pg_log', $pg_log);

				// End of [res_cd = "0000"]
				pageRedirect('../order/complete?no='.$ordr_idxx,'','top');

				//$ipg->kspay_send_msg("3"); // 정상처리가 완료되었을 경우 호출합니다.(이 과정이 없으면 일시적으로 kspay_send_msg("1")을 호출하여 거래내역 조회가 가능합니다.)
			}
		}else{
			pageRedirect('../order/complete?no='.$ordr_idxx.'&res_cd=3001','','top');
		}
	}



}