<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class returns_process extends admin_base {

	public function __construct()
	{
		parent::__construct();
		$this->load->library('validation');
		$this->load->model('returnmodel');
		$this->load->model('goodsmodel');
		$this->load->model('ordermodel');
		$this->load->model('orderpackagemodel');
		
		$auth = $this->authmodel->manager_limit_act('refund_act');
		if(!$auth){
			pageBack("관리자 권한이 없습니다.");
			exit;
		}
	}

	# npay 반품요청승인, 교환수거완료 처리
	public function npay_approve_return($return_type,$itemdata,$data_return,$npay_return_released)
	{
		$npay_product_order_id	= $itemdata['npay_product_order_id'];
		$opt_type				= $itemdata['opt_type'];

		$npay_hold_reason	= $this->naverpaylib->get_npay_code("return_hold");	//npay 반품 보류 코드
		$message			= "실패";

		if($return_type == "return"){
			$title			= "반품";
			$npay_flag_new	= "ApproveReturnApplication";
		}else{
			$title			= "교환";
			$npay_flag_new	= "ApproveCollectedExchange";
		}

		$npay_data = array("npay_product_order_id"=>$npay_product_order_id,
							"order_seq"=>$data_return['order_seq'],
							"return_code"=>$data_return['return_code'],
							"return_type"=>$return_type,
						);
		//반품보류 해제\
		$npay_flag = strtoupper($data_return['npay_flag']);

		if($npay_return_released == 'y' && array_key_exists($npay_flag,$npay_hold_reason)){

			$npay_res = $this->naverpaymodel->approve_return_hold($npay_data);
			if($npay_res['result'] != "SUCCESS"){
				openDialogAlert("네이버페이 ".$title."보류 해제 실패<br /><font color=red>".$npay_res['message']."</font>",500,160,'parent','');
				exit;
			}else{
				if($data_return['npay_claim_deliveryfee_ids']){
					$npay_claim_deliveryfee_ids = explode(",",$data_return['npay_claim_deliveryfee_ids']);
					foreach($npay_claim_deliveryfee_ids as $ids){
						//보류해제에 대한 flag update 
						$ids = trim($ids);
						if($ids == $npay_product_order_id){
							$upt_npay_flag = "";
						}else{
							$upt_npay_flag = $return_type."_request";
						}
						$query = $this->db->query("select return_code from fm_order_return_item where npay_product_order_id=?",$ids);
						$return_tmp = $query->row_array();
						$this->db->query("update fm_order_return set npay_flag=? where order_seq=? and return_code=?",array($upt_npay_flag,$data_return['order_seq'],$return_tmp['return_code']));
					}
				}
			}
		}

		if($return_type == "return"){
			//반품 승인
			$npay_res = $this->naverpaymodel->approve_return($npay_data);
			//$return_title	= "반품요청승인";
			$return_msg		= "네이버페이 반품 요청 승인";

		}elseif($return_type == "exchange"){
			
			$npay_res		= $this->naverpaymodel->approve_exchange($npay_data);
			//$return_title	= "교환수거완료";
			$return_msg		= "네이버페이 교환 수거 완료";
		}
		if($npay_res['result'] == "SUCCESS"){
			$message = "성공";
			//반품요청승인에 대한 flag update
			$this->db->query("update fm_order_return set npay_flag=? where return_code=?",array($npay_flag_new,$data_return['return_code']));
		}

		$return_msg		.= " ".$message;

		if($npay_res['result'] != "SUCCESS"){
			openDialogAlert($return_msg."<br /><font color=red>".$npay_res['message']."</font>",500,160,'parent','');
			exit;
		}

		return true;
	}

	public function modify()
	{
		$this->load->helper('order');

		$return_code		= $_POST['return_code'];
		$order_seq			= $_POST['order_seq'];
		$data_return		= $this->returnmodel->get_return($return_code);
		$data_return_item	= $this->returnmodel->get_return_item($return_code);
		$data_origin_order	= $this->ordermodel->get_order($order_seq);

		// 임시로 부담 선택 안할 시 튕기게 처리 (오픈마켓 이슈) 추후 수정 필요 :: 2018-07-19 pjw
//		if($_POST['refund_ship_duty'] == ''){
//			$callback = "parent.document.location.reload();";
//			openDialogAlert('반품 배송비 책임부담을 선택해주세요.',400,140,'parent',$callback);
//			exit;
//		}

		// 반품완료 시 구매자부담에 실결제가격이 반품배송비보다 적은경우 처리안되게함 :: 2018-07-16 pjw
		// 실 결제금액 + 캐시 - 반품배송비
		$total_payment_amount = $data_origin_order['settleprice'] + $data_origin_order['cash'] - $data_origin_order['shipping_cost'] - $_POST['return_shipping_price'];	
		if($_POST['status'] == 'complete' && $_POST['refund_ship_type'] == 'M' && $_POST['refund_ship_duty'] == 'buyer' && $total_payment_amount < 0){
			$callback = "parent.document.location.reload();";
			openDialogAlert(getAlert('mo154'),400,140,'parent',$callback);
			exit;
		}

		//반품배송비 입점사가 받았을 경우. 입력한 금액 초기화(정산반영) @2015-06-23 pjm
		// 판매자 부담 시 반품 배송비는 무조건 0 원 처리 추가 :: 2018-05-24 lwh
		if(($_POST['return_shipping_gubun'] == "provider" && $_POST['refund_ship_type'] != 'M') || $_POST['refund_ship_duty'] == 'seller')
			$_POST['return_shipping_price'] = 0; 

		$npay_use		= npay_useck();
		$update_param	= array();
		$return_update	= true;		//반품 상태,재고 업데이트 여부(npay 때문에 생성)

		if($npay_use && $data_return['npay_order_id']){
			$npay_order = true;
		}else{
			$npay_order = false;
		}

		/* 완료상태일때는 메모만 수정*/
		if($data_return['status']=='complete'){
			$this->db->where('return_code',$_POST['return_code']);
			$update_param = array('admin_memo'=>$_POST['admin_memo']);
			if(isset($_POST['return_shipping_price'])){
				$update_param['return_shipping_gubun'] = $_POST['return_shipping_gubun'];
				$update_param['return_shipping_price'] = $_POST['return_shipping_price'];
			}
			$this->db->update('fm_order_return',$update_param);
			$callback = "parent.document.location.reload();";
			openDialogAlert("반품 관리 메모가 수정 되었습니다.",400,140,'parent',$callback);
			exit;
		}

		if(!$npay_order){
			//$this->validation->set_rules('phone[]', '연락처','trim|required|numeric|max_length[4]|xss_clean');
			$this->validation->set_rules('cellphone[]', '휴대폰','trim|required|numeric|max_length[4]|xss_clean');
			if($_POST['return_method'] == 'shop'){
				$this->validation->set_rules('senderZipcode[]', '우편번호','trim|required|numeric|max_length[7]|xss_clean');
				$this->validation->set_rules('senderAddress', '주소','trim|required|xss_clean');
				$this->validation->set_rules('senderAddressDetail', '상세주소','trim|required|xss_clean');
			}
	
			if($this->validation->exec()===false){
				$err = $this->validation->error_array;
				$callback = "if(parent.document.getElementsByName('{$err['key']}')[0]) parent.document.getElementsByName('{$err['key']}')[0].focus();";
				openDialogAlert($err['value'],400,140,'parent',$callback);
				exit;
			}

			
			if($_POST['status'] == 'complete' && $_POST['return_type'] == 'return'){

				$this->load->library('Connector');
				$claimService		= $this->connector::getInstance('claim');
				$checkMarketClaim	= $claimService->marketClaimConfirm($_POST['return_code'], 'RTN');

				if ($checkMarketClaim['success'] != 'Y') {
					if (isset($checkMarketClaim['message']))
						openDialogAlert("[반품실패] {$checkMarketClaim['message']}",400,140,'parent',$callback);
					else
						openDialogAlert("[반품실패] 마켓 반품 상태를 확인해 주세요",400,140,'parent',$callback);
					exit;
				}
			}

			// 물류관리 사용 시 불량재고 입력값 체크
			if	(!$this->scm_cfg)	$this->scm_cfg	= config_load('scm');
			if	($this->scm_cfg['use'] == 'Y'){
				if	($_POST['scm_wh'] > 0){
					// 물류관리 사용 시 창고번호 저장
					$update_param['wh_seq']		= $_POST['scm_wh'];
					if	($_POST['stock_return_ea']) foreach($_POST['stock_return_ea'] as $idx => $ea){
						if	($_POST['optioninfo'][$idx]){
							if	($_POST['return_badea'][$idx] > $ea){
								$callback	= 'if(parent.document.getElementsByName(\'return_badea[' . $idx . ']\')[0]) parent.document.getElementsByName(\'return_badea[' . $idx . ']\')[0].focus();';
								openDialogAlert('현재 입력하신 불량수량은 반품수량 보다 많습니다.',400,140,'parent',$callback);
								exit;
							}
							if	(!$_POST['location_position'][$idx]){
								openDialogAlert('로케이션을 선택해 주세요.', 400, 140, 'parent', $callback);
								exit;
							}
						}
					}
				}else if(array_key_exists('scm_wh', $_POST)){
					$callback	= 'if(parent.document.getElementsByName(\'scm_wh\')[0]) parent.document.getElementsByName(\'scm_wh\')[0].focus();';
					openDialogAlert('반품창고를 선택해 주세요.',400,140,'parent',$callback);
					exit;
				}
			}
	
			$zipcode = "";
			if($_POST['phone'][1] && $_POST['phone'][2]) $phone = implode('-',$_POST['phone']);
			if($_POST['cellphone'][1] && $_POST['cellphone'][2]) $cellphone = implode('-',$_POST['cellphone']);
			if($_POST['senderZipcode']) $zipcode = implode('-',$_POST['senderZipcode']);
	
			$update_param['cellphone'] 				= $cellphone;
			$update_param['phone'] 					= $phone;
			$update_param['sender_zipcode']			= $zipcode;
			// $update_param['sender_post_number']		= $_POST['senderPost_number'];
			$update_param['sender_address_type']	= ($_POST['senderAddress_type'])?$_POST['senderAddress_type']:"zibun";
			$update_param['sender_address']			= $_POST['senderAddress'];
			$update_param['sender_address_street']	= $_POST['senderAddress_street'];
			$update_param['sender_address_detail']	= $_POST['senderAddressDetail'];
			$update_param['return_reason'] 			= $_POST['return_reason'];
			$update_param['admin_memo'] 			= $_POST['admin_memo'];
			$update_param['return_method']			= $_POST['return_method'];
			$update_param['manager_seq']			= $this->managerInfo['manager_seq'];
			$update_param['return_shipping_price']	= $_POST['return_shipping_price'];
			$update_param['return_shipping_gubun']	= $_POST['return_shipping_gubun'];

			// 반품 관련 수정처리 추가 :: 2018-05-24 lwh
			$update_param['refund_ship_duty']		= $_POST['refund_ship_duty']; // 반품 배송비 책임
			$update_param['refund_ship_type']		= $_POST['refund_ship_type']; // 반품 배송비 지불 타입
		}

		$update_param['return_type']	= $data_return['return_type'];
		if($_POST['admin_memo']) $update_param['admin_memo']		= $_POST['admin_memo'];

		if($data_return['status'] != "complete"){
			$update_param['status'] 		= $_POST['status'];
		}

		##--------------------------------------------------------------------------------------------------
		# npay 반품요청 승인 처리 > 처리가능작업 : 
		#	- 반품신청 -> 반품완료(O)
		#	- 반품신청 -> 반품처리중(X)
		#	- 반품처리중 -> 반품완료(X) 
		#	- 반품처리중 -> 반품신청(X) 
		if($npay_order){
			$this->load->model("naverpaymodel");
			$this->load->library('naverpaylib');

			if($_POST['status'] == "request"){
				openDialogAlert("이 반품건은 네이버페이 반품건으로 반품신청으로 되돌리기 불가합니다.",500,160,'parent','');
				exit;
			} 
			if($_POST['status'] == "ing"){
				openDialogAlert("이 반품건은 네이버페이 반품건으로 반품처리중 처리가 불가합니다.",500,160,'parent','');
				exit;
			}
			if($data_return['status'] == "ing" && $_POST['status'] == "complete"){
				openDialogAlert("이 반품건은 네이버페이 반품건으로 반품완료 처리가 불가합니다.",500,160,'parent','');
				exit;
			}
		}
		##--------------------------------------------------------------------------------------------------
		if($_POST['status'] == 'complete'){
			if($data_return['status']!="complete"){
				
				$update_param['return_date'] = date('Y-m-d H:i:s');
				// 재고 더하기
				foreach($data_return_item as $item){

					$return_item_seq = $item['return_item_seq'];

					if( $item['goods_kind'] == 'coupon' ) {//티켓상품 마일리지/포인트, 재고, 할인쿠폰 반환없음
						$retuns_goods_coupon_ea++;
						continue;
					}
					##--------------------------------------------------------------------------------------------------
					## npay 반품요청승인, 교환수거완료 API
					if($npay_order){
						# npay 주문 반품완료 처리 안함.(반품요청승인, 교환요청승인 처리까지만)
						# npay 변경된 주문 수집시 반품/교환완료 처리
						$itemdata = array("npay_product_order_id"=>$item['npay_product_order_id']
										,"opt_type"=>$item["opt_type"]);
						$npay_res = $this->npay_approve_return($update_param['return_type'],$itemdata,$data_return,$_POST['npay_return_released']);
						if($npay_res) $exchange_reorder = true; else $exchange_reorder = false;
					}else{
						$exchange_reorder = true;
					}
					##--------------------------------------------------------------------------------------------------
					//선택한 재고증가 수량만큼 증감 2015-03-31 pjm
					if(!$npay_order){

						$stock_return_ea	= $_POST['stock_return_ea'][$return_item_seq];

						// 반품으로 인한 재고증가
						$goodsData = $this->returnmodel->return_stock_ea($stock_return_ea,$return_item_seq,$item,$goodsData);
					
					}

				}
			}

			// 재주문 넣기(맞교환),( npay주문 교환수거완료일때 )
			if($update_param['return_type'] == 'exchange' && $exchange_reorder){
				$this->ordermodel->reorder($data_return['order_seq'],$return_code);
			}
		}

		# 반품정보 업데이트
		if(!$npay_order){
			$this->db->where('return_code',$return_code);
			$this->db->update('fm_order_return',$update_param);
		}

		# 재고차감할 반품수량
		$return_ea_arr = $_POST['stock_return_ea'];
		foreach($_POST['reason'] as $return_item_seq=>$reason_code)
		{
			unset($update_param);
			if(!$npay_order){
					$update_param['reason_code'] = $reason_code;
					if (!empty($_POST['reason_desc'][$return_item_seq])) {
						$update_param['reason_desc']	= $_POST['reason_desc'][$return_item_seq];
					}
			}
			$stock_return_ea = $_POST['stock_return_ea'][$return_item_seq];
			$return_badea = $_POST['return_badea'][$return_item_seq];
			
			if( !is_array($stock_return_ea) ){
				$update_param['stock_return_ea']	= $stock_return_ea;
				$update_param['return_badea']		= $return_badea;
			}else{
				$update_param['package_stock_return_ea']= serialize($stock_return_ea);
				$update_param['package_return_badea']	= serialize($return_badea);
			}
			if(is_array($_POST['location_position'][$return_item_seq])){
				$location_position	= serialize($_POST['location_position'][$return_item_seq]);
				$location_code		= serialize($_POST['location_code'][$return_item_seq]);
			}else{
				$location_position	= $_POST['location_position'][$return_item_seq];
				$location_code		= $_POST['location_code'][$return_item_seq];
			}

			$update_param['location_position']	= $location_position;
			$update_param['location_code']		= $location_code;

			$this->db->where('return_item_seq',$return_item_seq);
			$this->db->update('fm_order_return_item',$update_param);
		}
		
		// 품절체크를 위한 변수선언
		$r_runout_goods_seq = array();

		/* 재고조정 히스토리 저장 */
		if(!$npay_order && $_POST['status'] == 'complete'){
			if($data_return['status']!="complete"){
				
				$this->returnmodel->return_stock_history($return_code,$retuns_goods_coupon_ea,$data_return_item,$return_ea_arr,$update_param['return_date']);

				/* 로그저장 */
				$logTitle	= "반품완료(".$return_code.")";
				$logDetail = "관리자가 반품완료처리를 하였습니다.";
				$logParams	= array('return_code' => $return_code);
				$this->load->model('ordermodel');
				$this->ordermodel->set_log($data_return['order_seq'],'process',$this->managerInfo['mname'],$logTitle,$logDetail,$logParams);

				// 물류관리 재고 적용 및 매장 재고 전송
				if	($this->scm_cfg['use'] == 'Y'){
					$this->load->model('scmmodel');
					$this->scmmodel->apply_return_wh($_POST['scm_wh'], $return_code, $goodsData);
					if	($this->scmmodel->tmp_scm['wh_seq'] > 0){
						$sendResult		= $this->scmmodel->change_store_stock($this->scmmodel->tmp_scm['goods'], array($this->scmmodel->tmp_scm['wh_seq']), '', '반품처리가 완료 되었습니다.', 'reload');
					}
				}

				/**
				* 2-2 반품배송비 관련 통합정산테이블 생성 시작
				* @
				**/
				if($_POST['return_shipping_gubun'] == 'company' && $_POST['return_shipping_price']) {
					$this->load->helper('accountall');
					if(!$this->accountallmodel)	$this->load->model('accountallmodel');
					if(!$this->providermodel)	$this->load->model('providermodel');
					if(!$this->refundmodel)		$this->load->model('refundmodel');
					if(!$this->returnmodel)		$this->load->model('returnmodel');

					//step2 통합정산 생성(미정산매출 환불건수 업데이트)
					$this->accountallmodel->insert_calculate_sales_order_returnshipping($data_return['order_seq'],$return_code);
					//debug_var($this->db->queries);
					//debug_var($this->db->query_times);
				}
				/**
				* 2-2 반품배송비 관련 통합정산테이블 생성 끝
				* @
				**/

				if	(!$sendResult['status']){
					$callback = "parent.document.location.reload();";
					openDialogAlert("반품처리가 완료 되었습니다.",400,140,'parent',$callback);
					exit;
				}
			}
		}
			
		$callback = "parent.document.location.reload();";
		if($npay_order){
			if($data_return['return_type'] == "return"){
				$title = "반품승인신청";
			}else{
				$title = "교환수거";
			}
			openDialogAlert($title." 완료 되었습니다.",400,140,'parent',$callback);
		}else{
			openDialogAlert("반품정보가 수정 되었습니다.",400,140,'parent',$callback);
		}
	}

	public function batch_reverse_return(){
		$result = array();
		foreach($_POST['code'] as $return_code){
			$result[]= $this->exec_reverse_return($return_code);
		}
		echo implode("<br />",$result);
	}

	public function exec_reverse_return($return_code,$mode='',$npay_data=array()){

		$this->load->model('goodsmodel');
		$this->load->model('ordermodel');
		$this->load->model('refundmodel');
		$this->load->model('returnmodel');
		$this->load->model('exportmodel');
		$this->load->helper('order');

		$data_return 		= $this->returnmodel->get_return($return_code);
		$data_return_item 	= $this->returnmodel->get_return_item($return_code);
		$data_order			= $this->ordermodel->get_order($data_return['order_seq']);

		if($data_return['return_type']=='return'){
			$title = "반품";
		}else{
			$title = "교환";
		}

		# npay 반품건 삭제 불가
		$npay_use = npay_useck();
		if($npay_use && $mode != 'npay' && $data_order['pg'] == "npay"){
			return $return_code." - Npay ".$title." 건은 삭제하실 수 없습니다.";
			exit;
		}

		if($data_return['status'] == 'complete'){
			return "{$return_code} - 반품 완료된 건은 삭제하실 수 없습니다.";
		}

		if($data_return['return_type']=='return' && $data_return['refund_code']){
			$data_refund 		= $this->refundmodel->get_refund($data_return['refund_code']);
			$data_refund_item 	= $this->refundmodel->get_refund_item($data_return['refund_code']);

			if($data_refund['status'] == 'complete'){
				return "{$return_code} - 환불 완료된 건은 삭제하실 수 없습니다.";
			}

			if($npay_use && $data_order['pg'] == "npay"){
				$refund_items = array();
				foreach($data_refund_item as $refund){
					$refund_items[$refund['npay_product_order_id']] = $refund['refund_item_seq'];
				}
			}
		}


		$cfg_order = config_load('order');

		$this->db->trans_begin();
		$rollback = false;

		//구매확정기간 종료 후 반품삭제시 : 구매확정 가능 기간 pjm
		$save_edate				= date('Y-m-d',strtotime("-".$cfg_order['save_term']." day"));
		$export_items_reserve	= array();
		$exports				= array();
		$export_items			= array();
		$reject_item			= array();

		if($cfg_order['save_type'] == 'exist') $reserve_mode = "destroy";
		else $reserve_mode = "buyconfirm";

		foreach($data_return_item as $return_item){

			$reject_use = true;
			if($npay_use && $data_order['pg'] == "npay"){
				if(in_array($return_item['npay_product_order_id'],$npay_data)){
					$reject_item['return'][] = $return_item['return_item_seq'];
					foreach($refund_items as $npay_product_order_id=>$refund_item_seq){
						if($npay_product_order_id == $return_item['npay_product_order_id']){
							$reject_item['refund'][] = $refund_item_seq;
						}
					}
				}else{
					$reject_use = false;
				}
			}

			if($reject_use){

				$reject_product[] = $return_item['return_item_seq'];

				if($return_item['opt_type']=='opt'){
					$option_seq = $return_item['option_seq'];
	
					$query = "select * from fm_order_item_option where item_option_seq=?";
					$query = $this->db->query($query,array($option_seq));
					$optionData = $query->row_array();
	
					if($data_return['return_type']=='return' && $optionData['refund_ea']>=$return_item['ea']){
						$this->db->set('refund_ea','refund_ea-'.$return_item['ea'],false);
						$this->db->where('item_option_seq',$option_seq);
						$this->db->update('fm_order_item_option');
					}
				}else if($return_item['opt_type']=='sub'){
					$option_seq = $return_item['option_seq'];
	
					$query = "select * from fm_order_item_suboption where item_suboption_seq=?";
					$query = $this->db->query($query,array($option_seq));
					$optionData = $query->row_array();
	
					if($data_return['return_type']=='return' && $optionData['refund_ea']>=$return_item['ea']){
						$this->db->set('refund_ea','refund_ea-'.$return_item['ea'],false);
						$this->db->where('item_suboption_seq',$option_seq);
						$this->db->update('fm_order_item_suboption');
					}
				}

				##----------------------------------------------------------------------------------
				//구매확정기간 종료 후 반품삭제시 : 자동구매확정처리를 위한 데이터 정리 pjm
				if($cfg_order['buy_confirm_use']){
	
					$export_code		= $return_item['export_code'];
	
					if(!in_array($export_code,$export_code_loop)){
						$exports[$export_code]	= $this->exportmodel->get_export($export_code);
						$export_code_loop[]		= $export_code;
					}
	
	
					$chk					= array();
					$chk['export_code']		= $export_code;
					$chk['item_seq']		= $return_item['item_seq'];
					if($return_item['opt_type']=='opt'){
						$chk['option_seq'] 		= $option_seq;
					}else if($return_item['opt_type']=='sub'){
						$chk['suboption_seq']	= $option_seq;
					}
					$items_tmp				= $this->exportmodel->get_export_item_by_item_seq('',$chk);		//1건만
	
					if($exports[$export_code]['complete_date'] < $save_edate){
						$auto_buyconfirms					= true;
					}else{
						$auto_buyconfirms					= false;
					}
					$items_tmp['opt_type']			= $return_item['opt_type'];
					$items_tmp['return_item_ea']	= $return_item['ea'];				//반품취소수량
					$items_tmp['give_reserve_ea']	= $return_item['give_reserve_ea'];	//회수마일리지(지급된)수량
					$items_tmp['auto_buyconfirms']	= $auto_buyconfirms;				//자동구매확정여부
	
					$exports[$export_code]['items'][]	= $items_tmp;
				}

				$reject_cnt++;

				if($npay_use && $data_order['pg'] == "npay"){
					$logTitle	= "반품철회({$return_code})";
					$logDetail	= $return_item['npay_product_order_id']."(npay상품주문번호)를 반품철회 했습니다.";
					$this->ordermodel->set_log($data_order['order_seq'],'process',"Npay",$logTitle,$logDetail,'','','npay');
				}
			}
			##----------------------------------------------------------------------------------
		}

		if($reject_cnt == count($data_return_item)){

			if($mode == "npay"){
				$actor = "Npay";
			}else{
				$actor = $this->managerInfo['mname'];
			}

			if($data_return['return_type'] == "return"){
				$logTitle	= "반품삭제({$return_code})";
			}else{
				$logTitle	= "반품(맞교환)삭제({$return_code})";
			}
			$logDetail	= "{$return_code} 반품건을 삭제처리했습니다.";
			$this->ordermodel->set_log($data_order['order_seq'],'process',$actor,$logTitle,$logDetail,'','','',$mode);
		}
		##----------------------------------------------------------------------------------
		## 구매확정기간 종료 후 반품삭제시 : 지급예정반품수량 저장. 마일리지예정수량-반품수량 2015-03-27 pjm

		if($cfg_order['buy_confirm_use']){
			$this->load->model('membermodel');
			$this->load->model('buyconfirmmodel');
		}

		foreach($exports as $export_code=>$data_export){

			$data_order			= $this->ordermodel->get_order($data_export['order_seq']);
			$reserve_mode		= "";	//자동구매확정 로그>마일리지 실 지급 여부

			$tot_reserve		= 0;
			$tot_point			= 0;
			$tot_confirm_ea		= 0;
			$auto_buyconfirms	= false;
			$export_items_reserve = array();
			foreach($data_export['items'] as $export_items){

				$tmp						= array();
				$tmp['export_item_seq']		= $export_items['export_item_seq'];
				$tmp['export_code']			= $export_items['export_code'];

				$reserve_update				= false;

				## 마일리지 지급관련 반품취소 수량 ★
				$return_ea					= $export_items['return_item_ea']-$export_items['give_reserve_ea'];

				## 구매확정기간이 종료된 출고건
				if($export_items['auto_buyconfirms'] && $cfg_order['buy_confirm_use']){

					$auto_buyconfirms	= true;
					$reserve_update		= true;

					//지급예정수량 : 지급예정수량 + 반품취소수량
					$confirm_ea		= $export_items['reserve_ea'] + $export_items['return_item_ea'];
					$tot_confirm_ea += $confirm_ea;

					if($cfg_order['save_type'] == 'give'){

						$reserve_mode				= "buyconfirm";
						$tmp['reserve_ea']			= 0;
						//지급예정 반품수량 : 기존 지급예정반품수량-반품취소수량
						$tmp['reserve_return_ea']	= $export_items['reserve_return_ea'] - $return_ea;
						//구매확정수량 : 기존구매확정수량+지급예정수량+반품취소수량
						$tmp['reserve_buyconfirm_ea'] = $export_items['reserve_ea'] + $return_ea + $export_items['reserve_buyconfirm_ea'];

						$reserve		= 0;
						$point			= 0;
						if($export_items['opt_type'] == "opt"){
							$reserve	= $this->ordermodel->get_option_reserve($export_items['option_seq']);
							$point		= $this->ordermodel->get_option_reserve($export_items['option_seq'],'point');
						}else if($export_items['opt_type']=='sub'){
							$reserve	= $this->ordermodel->get_suboption_reserve($export_items['suboption_seq']);
							$point		= $this->ordermodel->get_suboption_reserve($export_items['suboption_seq'],'point');
						}
						$tot_reserve	+= $reserve * $confirm_ea;
						$tot_point		+= $point * $confirm_ea;

					## 지급예정 수량 소멸 처리
					}elseif($cfg_order['save_type'] == 'exist'){

						$reserve_mode					= "destroy";
						#지급예정수량 : 0, 소멸수량 : 기존수량+지급예정수량+반품수량
						$tmp['reserve_ea']				= 0;
						$tmp['reserve_destroy_ea']		= $export_items['reserve_ea']+$export_items['reserve_destroy_ea']+$return_ea;
						$tmp['reserve_return_ea']		= $export_items['reserve_return_ea'] - $return_ea;
					}

				}else{
				## 일반 반품취소
					if($export_items['reserve_return_ea'] > 0){
						$reserve_update				= true;
						//지급예정수량 = 지급예정수량 + 반품수량(회수마일리지(지급된)수량 제외)
						$tmp['reserve_ea']			= $export_items['reserve_ea'] + $return_ea;
						//지급예정반품수량 = 지급예정반품수량 - 반품수량(회수마일리지(지급된)수량 제외)
						$tmp['reserve_return_ea']	= $export_items['reserve_return_ea'] - $return_ea;
					}
				}
				if($reserve_update) $export_items_reserve[]	= $tmp;
				
			}

			## 구매확정사용시 : 마일리지지급예정수량,반품수량 조절 2015-03-26 pjm
			if($export_items_reserve) $this->exportmodel->exec_export_reserve_ea($export_items_reserve,'return_cancel');

			//자동구매확정시, 마일리지/포인트 지급 일때
			if( $data_order['member_seq'] && $reserve_mode == "buyconfirm" && $auto_buyconfirms){
				if($tot_reserve){
					$params_reserve['gb']			= "plus";
					$params_reserve['emoney']		= $tot_reserve;
					$params_reserve['memo']			= "[".$export_code."] 구매확정";
					$params_reserve['memo_lang']	= $this->membermodel->make_json_for_getAlert("mp238",$export_code);    // [%s] 구매확정
					$params_reserve['ordno']		= $data_order['order_seq'];
					$params_reserve['type']			= "order";
					$params_reserve['limit_date'] 	= get_emoney_limitdate('order');
					$this->membermodel -> emoney_insert($params_reserve, $data_order['member_seq']);
				}

				if($tot_point){
					$params_point['gb']				= "plus";
					$params_point['point']      	= $tot_point;
					$params_point['memo']           = "[".$export_code."] 구매확정";
					$params_point['memo_lang']		= $this->membermodel->make_json_for_getAlert("mp238",$export_code);    // [%s] 구매확정
					$params_point['ordno']          = $data_order['order_seq'];
					$params_point['type']       	= "order";
					$params_point['limit_date'] 	= get_point_limitdate('order');
					$this->membermodel->point_insert($params_point, $data_order['member_seq']);
				}

				$query = "update fm_goods_export set reserve_save = 'save' where export_code = ?";
				$this->db->query($query,array($export_code));

			}

			if($auto_buyconfirms){
				$data_buy_confirm = array();
				$data_buy_confirm['order_seq']		= $data_export['order_seq'];
				$data_buy_confirm['export_seq']		= $data_export['export_seq'];
				$data_buy_confirm['manager_seq']	= $this->managerInfo['manager_seq'];
				$data_buy_confirm['doer']			= $this->managerInfo['mname'];
				$data_buy_confirm['ea']				= $tot_confirm_ea;
				$data_buy_confirm['emoney_status']	= ($reserve_mode == "buyconfirm")? "pay" : $reserve_mode;
				$data_buy_confirm['actor_id']		= $this->managerInfo['manager_id'];
				$this->buyconfirmmodel -> buy_confirm('admin',$export_code);
				$this->buyconfirmmodel -> log_buy_confirm($data_buy_confirm);

				// 주문로그
				$order_log_title	= '구매확정('.$export_code.':'.$tot_confirm_ea.")";
				$this->ordermodel->set_log($data_export['order_seq'],'buyconfirm',$this->managerInfo['mname'],$order_log_title);
				
				/**
				* 2-1 임시매출데이타를 이용한 미정산데이타 또는 통합정산테이블 시작
				* 정산개선 - 미정산데이타 또는 통합정산데이타 생성
				* @ 
				**/
				if(!$this->accountall)			$this->load->helper('accountall');
				if(!$this->accountallmodel)		$this->load->model('accountallmodel');
				if(!$this->providermodel)		$this->load->model('providermodel');
				//정산대상 수량업데이트
				$this->accountallmodel->update_calculate_sales_ac_ea($order_seq,$export_code);
				//정산확정 처리
				$this->accountallmodel->insert_calculate_sales_buyconfirm($order_seq, $export_code, $tot_confirm_ea);
				//debug_var($this->db->queries);
				//debug_var($this->db->query_times);
				/**
				* 2-1 임시매출데이타를 이용한 미정산데이타 또는 통합정산테이블 끝
				* 정산개선 - 미정산데이타 또는 통합정산데이타 생성
				* @
				**/
			}
		}
		##----------------------------------------------------------------------------------
		if($npay_use && $data_order['pg'] == "npay"){

			if($reject_item['return']){
				$sql = "delete from fm_order_return_item where return_item_seq in(".implode(",",$reject_item['return']).")";
				$this->db->query($sql);

				if(count($reject_item['return']) == count($data_return_item)){
					$sql = "delete from fm_order_return where return_code=?";
					$this->db->query($sql, $return_code);
				}

			}

			if($data_return['return_type']=='return' && $data_return['refund_code']){

				$sql = "delete from fm_order_refund_item where refund_item_seq in(".implode(",",$reject_item['refund']).")";
				$this->db->query($sql);

				if(count($reject_item['refund']) == count($data_refund_item)){
					$sql = "delete from fm_order_refund where refund_code=?";
					$this->db->query($sql, $data_return['refund_code']);
				}
			}elseif($data_return['return_type']=='exchange'){

				# Npay 교환 삭제일 경우 생성된 재주문건 삭제
				$sql = "select order_seq from fm_order where orign_order_seq=?";
				$query = $this->db->query($sql,$data_order['order_seq']);
				$orign_order = $query->row_array();
				if($orign_order['order_seq']){
					$sql = "delete from fm_order where order_seq = ?";
					$this->db->query($sql,$orign_order['order_seq']);
					$sql = "delete from fm_order_item where order_seq = ?";
					$this->db->query($sql,$orign_order['order_seq']);
					$sql = "delete from fm_order_item_option where order_seq = ?";
					$this->db->query($sql,$orign_order['order_seq']);
					$sql = "delete from fm_order_item_suboption where order_seq = ?";
					$this->db->query($sql,$orign_order['order_seq']);
					$sql = "delete from fm_order_shipping where order_seq = ?";
					$this->db->query($sql,$orign_order['order_seq']);
				}
			}

		}else{
			$sql = "delete from fm_order_return where return_code=?";
			$this->db->query($sql, $return_code);
	
			$sql = "delete from fm_order_return_item where return_code=?";
			$this->db->query($sql, $return_code);
	
			if($data_return['return_type']=='return' && $data_return['refund_code']){
				$sql = "delete from fm_order_refund where refund_code=?";
				$this->db->query($sql, $data_return['refund_code']);
	
				$sql = "delete from fm_order_refund_item where refund_code=?";
				$this->db->query($sql, $data_return['refund_code']);
			}
		}

		if ($this->db->trans_status() === FALSE || $rollback == true)
		{
		    $this->db->trans_rollback();
		    echo "반품삭제 처리중 오류가 발생했습니다.";
			exit;
		}
		else
		{
		    $this->db->trans_commit();
		}

		return "{$return_code} - 삭제완료";

	}
}

/* End of file returns_process.php */
/* Location: ./app/controllers/admin/returns_process.php */