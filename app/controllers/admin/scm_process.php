<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class scm_process extends admin_base {

	public function __construct(){
		parent::__construct();
		$this->load->model('scmmodel');
		$this->load->helper('scm');
		if	(!$this->scm_cfg){
			if	($this->scmmodel->scm_cfg)		$this->scm_cfg			= $this->scmmodel->scm_cfg;
			else								$this->scm_cfg			= config_load('scm');
		}
		if	(!$this->exchange_cfg){
			if	($this->scmmodel->exchange_cfg)	$this->exchange_cfg		= $this->scmmodel->exchange_cfg;
			else								$this->exchange_cfg	= config_load('exchange');
		}
	}

	########## ↑↑ START ↑↑ ##### ↓↓ 기본설정 ↓↓ ##########

	// 기본설정 저장
	public function save_config(){
		// 기초재고 기초일자 저장
		if	($_POST['use_scm_setting_default_date'] == 'Y'){
			if	($_POST['scm_setting_default_date']){
				if	(strtotime($_POST['scm_setting_default_date']) < strtotime(date('Y-m-d'))){
					config_save('scm', array('set_default_date' => $_POST['scm_setting_default_date']));
				}else{
					openDialogAlert('기초재고 기준일자를<br/>오늘(' . date('Y-m-d') . ') 이전날짜로 입력해 주세요.', 400, 150, 'parent', '');
					exit;
				}
			}else{
				openDialogAlert('기초재고 기준일자를 입력해 주세요.', 400, 150, 'parent', '');
				exit;
			}
		}
		// 기초정산 기초일자 저장
		if	($_POST['use_scm_setting_account_date'] == 'Y'){
			if	($_POST['scm_setting_account_date']){
				if	(strtotime($_POST['scm_setting_account_date']) < strtotime(date('Y-m-d'))){
					config_save('scm', array('set_account_date' => $_POST['scm_setting_account_date']));
				}else{
					openDialogAlert('미지급잔액 기준일자를<br/>오늘(' . date('Y-m-d') . ') 이전날짜로 입력해 주세요.', 400, 150, 'parent', '');
					exit;
				}
			}else{
				openDialogAlert('미지급잔액 기준일자를 입력해 주세요.', 400, 150, 'parent', '');
				exit;
			}
		}

		$current_type	= $_POST['current_type'];
		$current_cnt	= count($current_type);
		if	($current_cnt > 0){
			for	($i = 0; $i < $current_cnt; $i++){
				$current	= $current_type[$i];
				if	($current == 'jpy'){
					$_POST['exchange'][$current . '_currency_exchange']	= $_POST['exchange'][$current . '_currency_exchange'] / 100;
				}
			}
		}
		config_save('current_type', $_POST['current_type']);
		config_save('exchange', $_POST['exchange']);

		$callback	= 'parent.location.reload();';
		openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		exit;
	}

	########## ↑↑ 기본설정 ↑↑ ##### ↓↓ 매장 ↓↓ ##########

	// 매장 저장
	public function save_store(){

		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmstore_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$data			= $this->scmmodel->chk_store_params($_POST);
		$admin_env_seq	= $data['admin_env_seq'];
		if	($data['store']){
			$this->scmmodel->save_store($data['store'], $admin_env_seq);	// insert는 불가!!
		}
		if	($admin_env_seq > 0){
			$use_warehouse	= $this->scmmodel->save_store_warehouse($admin_env_seq, $data['warehouse'], $data['export_wh'], $data['return_wh']);
			$this->scmmodel->save_manager('store', $admin_env_seq, $data['manager']);

			// config에 저장할 매장 정보
			$cfg_arr		= array('admin_env_seq'		=> $admin_env_seq, 
									'admin_env_name'	=> $data['store']['admin_env_name'], 
									'use_warehouse'		=> $use_warehouse, 
									'export_wh'			=> $data['export_wh'], 
									'return_wh'			=> $data['return_wh']);

			// 출고창고 Update
			if	(!$this->config_system)	$this->config_system	= config_load('system');
			if	($this->config_system['shopSno'] == $_POST['admin_shop_no']){
				config_save('scm', $cfg_arr);
			}else{
				$this->load->model('multishopmodel');
				$this->multishopmodel->config_save('scm',$cfg_arr, $_POST['admin_shop_no']);
			}

			// 매장 재고 Update
			if	($data['change_warehouse']){
				$this->scmmodel->change_store_stock(array(), array(), $admin_env_seq);
				$callback	= 'parent.location.reload();';
				openDialogAlert('쇼핑몰 정보가 저장되었습니다', 400, 150, 'parent', $callback);
				exit;
			}else{
				$callback	.= 'parent.location.href="../scm_basic/store_regist?sno=' . $admin_env_seq . '";';
				openDialogAlert('쇼핑몰별 창고 정보가 저장되었습니다.', 400, 150, 'parent', $callback);
			}
			exit;
		}

		openDialogAlert('쇼핑몰별 창고 정보 저장에 실패하였습니다.', 400, 150, 'parent', '');
		exit;
	}

	########## ↑↑ 매장 ↑↑ ##### ↓↓ 거래처 ↓↓ ##########
	
	// 거래처 아이디 중복체크
	public function chk_duplication_trader_id(){
		$sc['trader_id']	= trim($_POST['trader_id']);
		$trader				= $this->scmmodel->get_trader($sc);
		if	($trader[0]['trader_id']){
			echo 0;
			return false;
		}else{
			echo 1;
			return true;
		}
	}

	// 거래처 저장
	public function save_trader(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmtrader_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}
		$trader_seq		= trim($_POST['trader_seq']);
		$_POST['mode']	= 'regist';
		if	($trader_seq > 0)	$_POST['mode']	= 'modify';
		if	($_POST['mode'] != 'modify' && $_POST['use_trader_account'] == 'Y'){
			if	(!$this->scm_cfg['set_account_date']){
				openDialogAlert('먼저 기초잔액 기초일자를 설정하세요.', 400, 170, 'parent', '');
				exit;
			}
		}

		$data			= $this->scmmodel->chk_trader_params($_POST);
		$trader_seq		= $this->scmmodel->save_trader($data['trader'], $trader_seq);
		if	($trader_seq > 0){
			$this->scmmodel->save_manager('trader', $trader_seq, $data['manager']);

			// 기초정산 추가
			if	($_POST['mode'] != 'modify' && $_POST['use_trader_account'] == 'Y'){
				unset($params);
				$params['act_type']			= 'def';
				$params['trader_seq']		= $trader_seq;
				$params['currency']			= $_POST['currency_unit'];
				$params['act_price']		= $_POST['act_price'];
				$params['act_carriedover']	= '0';
				$params['act_memo']			= '기초정산 추가';
				$params['act_date']			= $this->scm_cfg['set_account_date'];
				$this->scmmodel->save_traderaccount($params);
			}
		}

		$callback	= 'parent.location.href="../scm_basic/trader";';
		if	($_POST['mode'] == 'modify')	$callback	= 'parent.location.reload();';

		openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		exit;
	}

	// 거래처 엑셀 다운로드
	public function trader_excel_download(){
		$this->load->model('scmexcel');

		$keyword_type	= array(	'sc_trader_id'		=> '아이디',		
									'sc_trader_seq'		=> '거래처코드', 
									'sc_trader_name'	=> '거래처명',
									'sc_regist_number'	=> '사업자등록번호',
									'sc_company_owner'	=> '대표자');
		if	($_POST['orderby']){
			if	(preg_match('/^asc\_/', $_POST['orderby']))
				$_POST['orderby']	= preg_replace('/^asc\_/', '', $_POST['orderby']) . ' asc';
			else
				$_POST['orderby']	= preg_replace('/^desc\_/', '', $_POST['orderby']) . ' desc';
		}
		$sType						= array_search(trim($_POST['keyword_sType']), $keyword_type);
		if	($sType){
			$_POST[$sType]			= trim($_POST['keyword']);
			$_POST['keyword']		= '';
		}else{
			$_POST['keyword']		= trim($_POST['keyword']);
		}

		// 선택 다운로드 시 선택된 값 체크
		if	($_POST['excel_type'] == 'select' && !$_POST['trader_seq_arr']){
			openDialogAlert('선택된 거래처가 없습니다.', 400, 150, 'parent', '');
			exit;
		}

		$params['type']			= 'trader';
		$params['process']		= 'DOWNLOAD';
		$params['manager_id']	= $this->managerInfo['manager_id'];
		$this->scmexcel->set_init($params);
		if	($_GET['excel_page'] > 0)	$this->scmexcel->download_excel($_GET);
		else							$this->scmexcel->download_excel($_POST);
	}

	// 거래처 엑셀 일괄 업데이트
	public function trader_excel_upload(){
		if(!preg_match("/^F_SH_/",$this->config_system['service']['hosting_code'])){
			$this->load->model('usedmodel');
			$use_per	= $this->usedmodel->get_used_space_percent();
			if($use_per > 100){
				$callback					= "";
				$popOptions['btn_title']	= '용량추가';
				$popOptions['btn_class']	= 'btn large cyanblue';
				$popOptions['btn_action']	= "window.open('http://firstmall.kr/myshop','_blank')";
				openDialogAlert("용량이 초과되어 상품을 등록 또는 수정할 수 없습니다.<br/>용량 추가를 하시길 바랍니다.",400,175,'parent',$callback,$popOptions);
				exit;
			}
		}

		$this->load->model('scmexcel');
		$params['type']			= 'trader';
		$params['process']		= 'UPDATE';
		$params['manager_id']	= $this->managerInfo['manager_id'];
		$this->scmexcel->set_init($params);

		$result		= $this->scmexcel->excel_upload('excel_file', $_FILES);
		$callback	= "parent.location.reload();";
		openDialogAlert($result['msg'], 400, 180, 'parent', $callback);
		exit;
	}

	// 거래처 삭제
	public function remove_trader(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmtrader_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$trader_seq_arr	= $_POST['trader_seq_arr'];
		$trader_seq_cnt	= count($trader_seq_arr);
		if	($trader_seq_cnt > 0){
			for	( $t = 0; $t < $trader_seq_cnt; $t++){
				$trader_seq		= $trader_seq_arr[$t];
				$chk			= $this->scmmodel->chk_remove_trader($trader_seq);
				$trader_name	= $chk['trader_name'];
				if	($chk['status'] === true){
					$remove_success[]	= $trader_name;
					$this->scmmodel->remove_trader($trader_seq);
				}else{
					$remove_fails[]		= $chk['msg'];
				}
			}

			if		(count($remove_success) > 0 && count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails) . '<br/>'
						. count($remove_success) . '건 삭제되었습니다.';
				openDialogAlert($msg . $msg, 400, 250, 'parent', '');
				exit;
			}elseif	(count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails);
				openDialogAlert('<div>삭제에 실패하였습니다.</div>' . $msg, 400, 250, 'parent', '');
				exit;
			}else{
				openDialogAlert('삭제되었습니다.', 400, 180, 'parent', 'parent.location.reload();');
				exit;
			}
		}else{
			openDialogAlert('삭제할 대상을 선택해 주세요.', 400, 180, 'parent', '');
			exit;
		}
	}

	########## ↑↑ 거래처 ↑↑ ##### ↓↓ 창고 ↓↓ ##########

	// 창고 저장
	public function save_warehouse(){

		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmwarehouse_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$data		= $this->scmmodel->chk_warehouse_params($_POST);
		$wh_seq		= $this->scmmodel->save_warehouse($data['warehouse'], $_POST['wh_seq']);
		if	($wh_seq > 0){
			if	($data['location'])	$this->scmmodel->save_location($data['location'], $wh_seq);
			if	($data['manager'])	$this->scmmodel->save_manager('warehouse', $wh_seq, $data['manager']);
		}

		$callback	= 'parent.location.href="../scm_basic/warehouse";';
		if	($_POST['wh_seq'] > 0)	$callback	= 'parent.location.reload();';
		openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		exit;
	}

	// 창고 삭제
	public function remove_warehouse(){

		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmwarehouse_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$whSeqArr		= $_POST['wh_seq'];
		$whCnt			= count($whSeqArr);
		if	($whCnt > 0){
			for	($w = 0; $w < $whCnt; $w++){
				$wh_seq			= $whSeqArr[$w];
				$chk			= $this->scmmodel->chk_remove_warehouse($wh_seq);
				$wh_name		= $chk['wh_name'];
				if	($chk['status'] === true){
					$remove_success[]	= $wh_name;
					$this->scmmodel->remove_warehouse($wh_seq);
				}else{
					$remove_fails[]		= $chk['msg'];
				}
			}

			if		(count($remove_success) > 0 && count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails) . '<br/>'
						. count($remove_success) . '건 삭제되었습니다.';
				openDialogAlert($msg . $msg, 400, 250, 'parent', '');
				exit;
			}elseif	(count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails);
				openDialogAlert('<div>삭제에 실패하였습니다.</div>' . $msg, 400, 250, 'parent', '');
				exit;
			}else{
				openDialogAlert('삭제되었습니다.', 400, 180, 'parent', 'parent.location.reload();');
				exit;
			}
		}else{
			openDialogAlert('삭제할 창고가 없습니다.', 400, 150);
			exit;
		}
	}

	########## ↑↑ 창고 ↑↑ ##### ↓↓ 상품관리 ↓↓ ##########

	// 상품관리 저장
	public function save_order_defaultinfo(){

		$this->load->model('authmodel');
		$auth		= $this->authmodel->manager_limit_act('scmgoods_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$result			= $this->scmmodel->chk_order_defaultinfo($_POST);
		$this->scmmodel->delete_defaultinfo($result['goods_seq'], $result['delDefaultSeq']);
		$default_seq	= $this->scmmodel->save_defaultinfo($result['defaultinfo']);
		$this->scmmodel->save_defaultinfo_log($_POST);

		$this->scmmodel->save_scm_auto_warehousing($result['goods_seq'], $result['scm_auto_warehousing']);
		$this->scmmodel->save_scm_category($result['goods_seq'], $_POST['scm_category']);

		$callback	= 'parent.location.reload();';
		openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		exit;
	}

	// 상품관리 엑셀 다운로드
	public function defaultinfo_excel_download(){
		$this->load->model('scmexcel');

		$keyword_type	= array('sc_goods_name'	=> '상품명',		'sc_goods_seq'	=> '상품번호', 
								'sc_goods_code'	=> '상품코드');
		$sType			= array_search(trim($_POST['keyword_sType']), $keyword_type);
		if	($_POST['orderby']){
			if		(preg_match('/^asc\_/', $_POST['orderby']))
				$_POST['orderby']	= preg_replace('/^asc\_/', '', $_POST['orderby']) . ' asc';
			else if	(preg_match('/^desc\_/', $_POST['orderby']))
				$_POST['orderby']	= preg_replace('/^desc\_/', '', $_POST['orderby']) . ' desc';
		}else{
			$orderby = 'goods_seq';
			$sort	 = 'desc';

			$_POST['orderby'] = $sort.'_'.$orderby;
		}

		if	($sType){
			$_POST[$sType]			= trim($_POST['keyword']);
			$_POST['keyword']		= '';
		}else{
			$_POST['keyword']		= trim($_POST['keyword']);
		}
		// 선택 다운로드 시 선택된 값 체크
		if	($_POST['excel_type'] == 'select' && !$_POST['option_info_arr']){
			openDialogAlert('선택된 상품이 없습니다.', 400, 150, 'parent', '');
			exit;
		}

		$params['type']			= 'default_' . $_POST['excel_form'];
		$params['process']		= 'DOWNLOAD';
		$params['manager_id']	= $this->managerInfo['manager_id'];
		$this->scmexcel->set_init($params);
		if	($_GET['excel_page'] > 0){
			$this->scmexcel->download_excel($_GET);
		}else{
			$result	= $this->scmexcel->download_excel($_POST);
			if	(!$result['status']){
				openDialogAlert($result['err_msg'], 400, 160);
				openDialogAlert($result['err_msg'], 400, 160, 'parent', '');
				exit;
			}
		}
	}

	// 상품관리 엑셀 일괄 업데이트
	public function goods_excel_upload(){
		$this->load->model('authmodel');
		$auth		= $this->authmodel->manager_limit_act('scmgoods_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		if(!preg_match("/^F_SH_/",$this->config_system['service']['hosting_code'])){
			$this->load->model('usedmodel');
			$use_per	= $this->usedmodel->get_used_space_percent();
			if($use_per > 100){
				$callback					= "";
				$popOptions['btn_title']	= '용량추가';
				$popOptions['btn_class']	= 'btn large cyanblue';
				$popOptions['btn_action']	= "window.open('http://firstmall.kr/myshop','_blank')";
				openDialogAlert("용량이 초과되어 상품을 등록 또는 수정할 수 없습니다.<br/>용량 추가를 하시길 바랍니다.",400,175,'parent',$callback,$popOptions);
				exit;
			}
		}

		$this->load->model('scmexcel');
		$params['type']			= 'default_'.$_POST['excel_form'];
		$params['process']		= 'UPDATE';
		$params['manager_id']	= $this->managerInfo['manager_id'];
		$this->scmexcel->set_init($params);

		$result		= $this->scmexcel->excel_upload('excel_file', $_FILES);
		$callback	= "parent.location.reload();";
		openDialogAlert($result['msg'], 400, 180, 'parent', $callback);
		exit;
	}

	// 자동발주상품 수동 추가
	public function add_auto_order_goods(){
		$optioninfo_list	= trim($_POST['optioninfo_list']);
		$add_ea_type		= trim($_POST['add_ea_type']);
		$direct_ea			= trim($_POST['direct_ea']);
		$admin_env_seq		= trim($_POST['admin_env_seq']);
		$warehouse_seq		= trim($_POST['warehouse_seq']);
		$add_count			= 0;

		// 자동발주 대상 상품 배열화
		$optioninfo			= explode(',', $optioninfo_list);
		$optioninfo_cnt		= count($optioninfo);
		if	($optioninfo_cnt > 0){
			for	($o = 0; $o < $optioninfo_cnt; $o++){
				if	(preg_match('/suboption/', $optioninfo[$o])){
					$tmp			= explode('suboption', $optioninfo[$o]);
					$goods_seq		= $tmp[0];
					$option_type	= 'suboption';
					$option_seq		= $tmp[1];
				}else{
					$tmp			= explode('option', $optioninfo[$o]);
					$goods_seq		= $tmp[0];
					$option_type	= 'option';
					$option_seq		= $tmp[1];
				}
				if	($goods_seq > 0 && $option_seq > 0){
					$supply			= $this->scmmodel->get_supply($goods_seq, $option_type, $option_seq);
					$safe_stock		= $supply['safe_stock'];
					$badstock		= $supply['badstock'];
					$stock			= $supply['total_stock'];
					$reservation25	= $supply['reservation25'];
					if		($add_ea_type == 'direct' && $direct_ea > 0){
						$order_ea		= $direct_ea;
					}elseif	($add_ea_type == 'auto' && $admin_env_seq > 0){
						if	($warehouse_seq > 0){
							unset($sc);
							$sc['goods_seq']	= $goods_seq;
							$sc['option_type']	= $option_type;
							$sc['option_seq']	= $option_seq;
							$sc['wh_seq']		= $warehouse_seq;
							$whinfo				= $this->scmmodel->get_location_stock($sc);
							$stock				= $whinfo['ea'];
							$badstock			= $whinfo['bad_ea'];
						}
						$order_ea				= $safe_stock - $stock;
					}

					// 자동발주상품 정보 추가
					if	($order_ea > 0){
						$orderoption['order_seq']	= '0';
						$orderoption['order_ea']	= $order_ea;
						$goodsinfo					= $this->scmmodel->get_goods($goods_seq);
						$optionFunc					= 'get_option';
						if	($option_type == 'suboption')	$optionFunc	= 'get_suboption';
						$goodsoption	= $this->scmmodel->$optionFunc($goods_seq, $option_seq);
						$goodsoption['option_type']		= $option_type;
						$goodsoption['stock']			= $stock;
						$goodsoption['badstock']		= $badstock;
						$goodsoption['safe_stock']		= $safe_stock;
						$goodsoption['reservation25']	= $reservation25;
						$this->scmmodel->save_autosorder_goods($goodsinfo, $orderoption, $goodsoption, true);

						$add_count++;
					}
				}
			}
		}

		if	($add_count > 0){
			$msg			= '총 ' . count($add_count) . '개의 상품이 자동발주상품에 등록되었습니다.<br/>'
							. '자동발주상품 화면에서 손쉽게 발주서를 작성할 수 있습니다.<br/>'
							. '지금 확인하시겠습니까?';
			$yescallback	= 'parent.location.href	= "../scm_warehousing/autoorder";';
			$nocallback		= 'parent.location.reload();';
			openDialogConfirm($msg, 500, 250, 'parent', $yescallback, $nocallback);
		}else{
			$callback		= 'parent.location.reload();';
			openDialogAlert('등록된 자동발주상품이 없습니다.', 400, 150, 'parent', $callback);
		}
	}

	########## ↑↑ 상품관리 ↑↑ ##### ↓↓ 재고조정 ↓↓ ##########

	// 재고조정 내역 저장
	public function save_revision(){

		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmrevision_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$data			= $this->scmmodel->chk_revision_params($_POST);
		$exec			= $data['exec'];
		$saveData		= $this->scmmodel->save_stock_revision($data['revision'], $data['revision_seq']);
		$data['revision']['revision_seq']	= $saveData['revision_seq'];
		$result			= $this->scmmodel->save_stock_revision_goods($data['revision'], $data['revisionGoods'], $exec);

		if	($exec){
			$this->scmmodel->change_store_stock($result['target'], $result['wh'], '');
			$callback	= 'parent.location.replace("revision_regist?rno=' . $data['revision']['revision_seq'] . '");';
			openDialogAlert('조정이 완료되었습니다', 400, 150, 'parent', $callback);
		}else{
			$callback	= 'parent.location.replace("revision_regist?rno=' . $data['revision']['revision_seq'] . '");';
			openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		}
		exit;
	}

	// 재고조정 삭제
	public function remove_revision(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmrevision_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$revision_seq_arr	= $_POST['revision_seq_arr'];
		$revision_seq_cnt	= count($revision_seq_arr);
		if	($revision_seq_cnt > 0){
			for	( $r = 0; $r < $revision_seq_cnt; $r++){
				$revision_seq	= $revision_seq_arr[$r];
				$chk			= $this->scmmodel->chk_remove_revision($revision_seq);
				$revision_code	= $chk['revision_code'];
				if	($chk['status'] === true){
					$remove_success[]	= $revision_code;
					$this->scmmodel->remove_revision($revision_seq);
				}else{
					$remove_fails[]		= $chk['msg'];
				}
			}

			if		(count($remove_success) > 0 && count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails) . '<br/>'
						. count($remove_success) . '건 삭제되었습니다.';
				openDialogAlert($msg . $msg, 400, 250, 'parent', '');
				exit;
			}elseif	(count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails);
				openDialogAlert('<div>삭제에 실패하였습니다.</div>' . $msg, 400, 250, 'parent', '');
				exit;
			}else{
				openDialogAlert('삭제되었습니다.', 400, 180, 'parent', 'parent.location.reload();');
				exit;
			}
		}else{
			openDialogAlert('삭제할 대상을 선택해 주세요.', 400, 180, 'parent', '');
			exit;
		}
	}

	// 임시 조정 정보 추가
	public function add_tmp_revision_data(){
		$tmp_seq		= trim($_GET['tmp_seq']);
		$goods_seq		= trim($_GET['goods_seq']);
		$option_seq		= trim($_GET['option_seq']);
		$return_func	= trim($_GET['return_func']);

		$params['wh_seq']				= 'none';
		$params['location_position']	= 'none';
		$revision		= $this->scmmodel->create_tmp_revision($tmp_seq, $goods_seq, $option_seq, $params);
		if	($revision['wh_seq'] > 0){
			$locationData	= $this->scmmodel->get_location(array('wh_seq' => $revision['wh_seq']));
		}
		if	($locationData)	$location				= $locationData;
		else				$location[1][1][1]	= '1-1-1';
		if	(!$revision['location_position'])	$revision['location_position']	= '1-1-1';
		$revision['position_arr']	= explode('-', $revision['location_position']);
		$revision['code_arr']		= explode('-', $revision['location_code']);
		$revision['location']		= $location;

		$warehouse					= $this->scmmodel->get_warehouse(array('orderby' => 'wh_name asc'));

		// scm controller로 그려야 하나 이미 데이터를 모두 가지고 있어서 process에서 그냥 그림
		$filePath		= 'default/scm/_quick_regist_warehouseskin.html';
		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign(array(
			'tmp_seq'			=> $tmp_seq, 
			'goods_seq'			=> $goods_seq, 
			'option_seq'		=> $option_seq, 
			'revision'			=> $revision, 
			'warehouse'			=> $warehouse, 
		));
		$this->template->print_("tpl");
	}

	// 임시 조정 정보 추가
	public function remove_tmp_revision_data(){
		$tmp_seq		= trim($_GET['tmp_seq']);
		$goods_seq		= trim($_GET['goods_seq']);
		$option_seq		= trim($_GET['option_seq']);
		$revision_seq	= trim($_GET['revision_seq']);

		$this->scmmodel->delete_tmp_revision($tmp_seq, $goods_seq, $option_seq, $revision_seq);
	}

	########## ↑↑ 재고조정 ↑↑ ##### ↓↓ 재고이동 ↓↓ ##########

	// 재고이동 저장
	public function save_stockmove(){

		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmstockmove_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$data		= $this->scmmodel->chk_stockmove_param($_POST);
		$move_seq	= $this->scmmodel->save_stockmove($data['stockmove'], $data['move_seq']);
		$result		= $this->scmmodel->save_stockmove_goods($move_seq, $data['stockmove'], $data['goodsData'], $data['exec']);

		if		($data['exec'] == '2' || $data['exec'] == '3'){
			$this->scmmodel->change_store_stock($result['target'], $result['wh'], '');
			$callback	= 'parent.location.replace("stockmove_regist?smno=' . $move_seq . '");';
			openDialogAlert('재고이동이 완료되었습니다', 400, 150, 'parent', $callback);
		}elseif	($data['exec'] == '1'){
			$this->scmmodel->change_store_stock($result['target'], $result['wh'], '');
			$callback	= 'parent.location.replace("stockmove_regist?smno=' . $move_seq . '");';
			openDialogAlert('재고가 이동중입니다', 400, 150, 'parent', $callback);
		}else{
			$callback	= 'parent.location.replace("stockmove_regist?smno=' . $move_seq . '");';
			openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		}
		exit;
	}

	// 재고이동 삭제
	public function remove_stockmove(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmstockmove_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$move_seq_arr	= $_POST['move_seq_arr'];
		$move_seq_cnt	= count($move_seq_arr);
		if	($move_seq_cnt > 0){
			for	( $t = 0; $t < $move_seq_cnt; $t++){
				$move_seq		= $move_seq_arr[$t];
				$chk			= $this->scmmodel->chk_remove_stockmove($move_seq);
				$move_code		= $chk['move_code'];
				if	($chk['status'] === true){
					$remove_success[]	= $move_code;
					$this->scmmodel->remove_stockmove($move_seq);
				}else{
					$remove_fails[]		= $chk['msg'];
				}
			}

			if		(count($remove_success) > 0 && count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails) . '<br/>'
						. count($remove_success) . '건 삭제되었습니다.';
				openDialogAlert($msg . $msg, 400, 250, 'parent', '');
				exit;
			}elseif	(count($remove_fails) > 0){
				$msg	= implode('<br/>', $remove_fails);
				openDialogAlert('<div>삭제에 실패하였습니다.</div>' . $msg, 400, 250, 'parent', '');
				exit;
			}else{
				openDialogAlert('삭제되었습니다.', 400, 180, 'parent', 'parent.location.reload();');
				exit;
			}
		}else{
			openDialogAlert('삭제할 대상을 선택해 주세요.', 400, 180, 'parent', '');
			exit;
		}
	}

	########## ↑↑ 재고이동 ↑↑ ##### ↓↓ 발주 ↓↓ ##########

	// 발주 저장
	public function save_sorder(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmsorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}
		$data		= $this->scmmodel->chk_sorder_param($_POST);
		$sorder_seq	= $this->scmmodel->save_sorder($data['sorder'], $data['sorder_seq']);
		if	(is_array($data['goodsData']) && count($data['goodsData']) > 0){
			$this->scmmodel->save_sorder_goods($sorder_seq, $data['goodsData']);
		}

		if($data['sorder']['sorder_status'] == 1){
			sorder_draft_sender($sorder_seq, 'sms');
			sorder_draft_sender($sorder_seq, 'email');
		}

		$callback	= 'parent.location.replace("sorder_regist?sono=' . $sorder_seq . '");';
		openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		exit;
	}

	// 발주 복사
	public function copy_sorder(){

		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmsorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		if	($_POST['sorder_seq'] > 0){
			$this->scmmodel->copy_sorder($_POST['sorder_seq']);
			$callback			= 'parent.location.reload();';
			openDialogAlert('발주가 복사되었습니다.', 400, 150, 'parent', $callback);
			exit;
		}else{
			$callback	= 'parent.location.reload();';
			openDialogAlert('복사할 발주가 없습니다.', 400, 150, 'parent', $callback);
			exit;
		}
	}

	// 자동 발주 조건 등록
	public function save_auto_order_condition(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmautoorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}
		
		$auto_condition = $_POST['auto_condition'];
		if($auto_condition == ''){
			openDialogAlert('자동발주조건이 누락되었습니다.', 400, 150, 'parent', '');
		}else{
			config_save('scm', array( 'auto_order_condition' => $auto_condition));

			openDialogAlert('자동발주조건이 저장되었습니다.<br/>앞으로는 저장 된 자동발주조건으로 자동발주상품이 등록됩니다.', 500, 170, 'parent', 'parent.location.reload();');
		}
	}

	// 자동 발주 거래처 등록 (거래처가 없을 경우)
	public function save_auto_order_trader(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmautoorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$aoo_seq		= $_POST['aoo_seq'];
		$trader_seq		= $_POST['sc_trader'];

		if(!$aoo_seq){
			openDialogAlert('발주번호가 누락되었습니다.', 400, 150, 'parent', '');
		}else if(!$trader_seq){
			openDialogAlert('거래처를 선택해주세요.', 400, 150, 'parent', '');
		}else{
			foreach($aoo_seq as $val){
				$this->db->update('fm_scm_autoorder_order',		array( 'trader_seq' => $trader_seq ) , array( 'aoo_seq' => $val ));
			}
			echo '<script type="text/javascript">';
			echo '	parent.listFrm.submit();';
			echo '</script>';
			//openDialogAlert('.', 400, 150, 'parent', '');
		}
	}	

	// 자동 발주 등록
	public function save_auto_order(){

		$this->load->model('authmodel');
		$this->load->model('goodsmodel');
		$this->load->helper('javascript');
		$auth = $this->authmodel->manager_limit_act('scmautoorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$aooSeqArr				= $_POST['aooSeqArr'];
		$substitute_trader_seq	= trim($_POST['substitute_trader_seq']);
		$exchanges				= $this->scmmodel->get_exchange_config();

		// 자동발주
		if	(is_array($_POST['aooSeqArr']) && count($_POST['aooSeqArr']) > 0){
			foreach($_POST['aooSeqArr'] as $k => $aooSeq){
				$tmp			= explode(',', $aooSeq);
				foreach($tmp as $j => $aoo_seq){
					$aooSeqList[]		= $aoo_seq;
					$re_ea[$aoo_seq]	= $_POST['ea'][$k];
				}
			}

			unset($sc);
			$sc['sc_aoo_seq']	= $aooSeqList;
			$sc['groupby']		= 'options';
			$list				= $this->scmmodel->get_auto_order_goods($sc);
			if	($list) foreach($list as $l => $data){
				$ea				= ($re_ea[$data['aoo_seq']] > 0) ? $re_ea[$data['aoo_seq']] : trim($data['sum_ea']);
				if	(!$ea || $ea < 1)	continue;
				$trader_seq		= $data['trader_seq'];
				$currency		= $data['currency_unit'];
				$optioninfo		= $data['goods_seq'] . $data['option_type'] . $data['option_seq'];
				if	(!$trader_seq)	$trader_seq	= $substitute_trader_seq;
				if	(!$currency){
					unset($sc);
					$sc['trader_seq']	= $trader_seq;
					$tmpTrader	= $this->scmmodel->get_trader($sc);
					$currency	= $tmpTrader[0]['currency_unit'];
				}
				$orderList						= explode(',', $data['order_list']);

				// 금액 계산
				unset($supplyParams, $supplyInfo);
				$supplyParams['currency']			= $currency;
				$supplyParams['goods_exchange']		= $exchanges[$currency]['currency_exchange'];
				$supplyParams['fi_exchange']		= $exchanges[$currency]['currency_exchange'];
				$supplyParams['ea']					= $ea;
				$supplyParams['supply_price']		= trim($data['supply_price']);
				$supplyParams['freight_price']		= '0';
				$supplyParams['insurance_price']	= '0';
				$supplyParams['duty_price']			= '0';
				$supplyParams['accessorial_price']	= '0';
				$supplyParams['supply_tax']			= '0';
				$supplyParams['use_tax']			= trim($data['use_tax']);
				$supplyInfo							= $this->scmmodel->calculate_supply_info($supplyParams);

				// 발주 상품 정보
				unset($sorderGoods);
				$sorderGoods['goods_seq']			= $data['goods_seq'];
				$sorderGoods['option_type']			= $data['option_type'];
				$sorderGoods['option_seq']			= $data['option_seq'];
				$sorderGoods['goods_code']			= trim($data['goods_code']);
				$sorderGoods['goods_name']			= trim($data['goods_name']);
				$sorderGoods['option_name']			= trim($data['option_name']);
				$sorderGoods['supply_goods_name']	= trim($data['supply_goods_name']);
				$sorderGoods['weight']				= '0';
				$sorderGoods['use_tax']				= $supplyInfo['use_tax'];
				$sorderGoods['ea']					= $supplyInfo['ea'];
				$sorderGoods['supply_price']		= $supplyInfo['supply_price'];
				$sorderGoods['freight_price']		= $supplyInfo['freight_price'];
				$sorderGoods['insurance_price']		= $supplyInfo['insurance_price'];
				$sorderGoods['cif_price']			= $supplyInfo['cif_price'];
				$sorderGoods['duty_price']			= $supplyInfo['duty_price'];
				$sorderGoods['accessorial_price']	= $supplyInfo['accessorial_price'];
				$sorderGoods['krw_supply_price']	= $supplyInfo['krw_supply_price'];
				$sorderGoods['supply_tax']			= $supplyInfo['supply_tax'];
				$sorderGoods['add_reason']			= '자동';
				$sorderGoods['aoo_seq']				= base64_encode(serialize($orderList));

				// 기본정보
				$sorder[$trader_seq]['currency']					= $currency;
				$sorder[$trader_seq]['goods_exchange']				= $supplyInfo['goods_exchange'];
				$sorder[$trader_seq]['fi_exchange']					= $supplyInfo['fi_exchange'];
				$sorder[$trader_seq]['total_ea']					+= $supplyInfo['ea'];
				$sorder[$trader_seq]['total_goods_price']			+= $supplyInfo['goods_price'];
				$sorder[$trader_seq]['total_freight_price']			+= $supplyInfo['freight_price'];
				$sorder[$trader_seq]['total_insurance_price']		+= $supplyInfo['insurance_price'];
				$sorder[$trader_seq]['total_cif_price']				+= $supplyInfo['cif_price'];
				$sorder[$trader_seq]['total_duty_price']			+= $supplyInfo['duty_price'];
				$sorder[$trader_seq]['total_accessorial_price']		+= $supplyInfo['accessorial_price'];
				$sorder[$trader_seq]['krw_total_supply_price']		+= $supplyInfo['krw_supply_price'];
				$sorder[$trader_seq]['krw_total_supply_tax']		+= $supplyInfo['supply_tax'];
				$sorder[$trader_seq]['krw_total_price']				+= $supplyInfo['krw_total_price'];
				if	($sorder[$trader_seq]['goodsData'][$optioninfo]){
					$sorder[$trader_seq]['goodsData'][$optioninfo]['ea']	+= $supplyInfo['ea'];
				}else{
					$sorder[$trader_seq]['goodsData'][$optioninfo]			= $sorderGoods;
				}
			}

			// 기본 창고 검색
			unset($sc);
			$sc['wh_default']	= '1';
			$defaultWh			= $this->scmmodel->get_warehouse($sc);
			$defaultWh			= $defaultWh[0];
			$in_wh_seq			= $defaultWh['wh_seq'];
			$address			= trim($defaultWh['wh_zipcode'] . ' ' . $defaultWh['wh_address']
								 . ' ' . $defaultWh['wh_address_detail']);
			$address_street		= trim($defaultWh['wh_zipcode'] . ' ' . $defaultWh['wh_address_street']
								 . ' ' . $defaultWh['wh_address_detail']);

			// 발주서 추가
			if	($sorder) foreach($sorder as $trader_seq => $data){

				$sorderParams['sorder_type']				= 'A';
				$sorderParams['sorder_status']				= '0';
				$sorderParams['trader_seq']					= $trader_seq;
				$sorderParams['currency']					= $data['currency'];
				$sorderParams['goods_exchange']				= $data['goods_exchange'];
				$sorderParams['fi_exchange']				= $data['fi_exchange'];
				$sorderParams['in_wh_seq']					= $in_wh_seq;
				$sorderParams['wh_address']					= $address;
				$sorderParams['wh_address_street']			= $address_street;
				$sorderParams['trade_terms']				= 'CIF';
				$sorderParams['shipping_date']				= '';
				$sorderParams['payment_date']				= '';
				$sorderParams['total_ea']					= $data['total_ea'];
				$sorderParams['total_goods_price']			= $data['total_goods_price'];
				$sorderParams['total_freight_price']		= $data['total_freight_price'];
				$sorderParams['total_insurance_price']		= $data['total_insurance_price'];
				$sorderParams['total_cif_price']			= $data['total_cif_price'];
				$sorderParams['total_duty_price']			= $data['total_duty_price'];
				$sorderParams['total_accessorial_price']	= $data['total_accessorial_price'];
				$sorderParams['krw_total_supply_price']		= $data['krw_total_supply_price'];
				$sorderParams['krw_total_supply_tax']		= $data['krw_total_supply_tax'];
				$sorderParams['krw_total_price']			= $data['krw_total_price'];
				$sorderParams['regist_date']				= date('Y-m-d H:i:s');
				$sorderParams['complete_date']				= date('Y-m-d H:i:s');
				$sorderParams['admin_memo']					= '';
				$sorderParams['chg_log']					= '<div>' . date('Y-m-d H:i:s') . ' '
															. $this->managerInfo['mname']
															. '(' . $this->managerInfo['manager_id'] . ')'
															. '가 정규발주를 등록하였습니다. '
															. '(' . $_SERVER['REMOTE_ADDR'] . ')</div>';
				$sorder_seq	= $this->scmmodel->save_sorder($sorderParams, '');
				$this->scmmodel->save_sorder_goods($sorder_seq, $data['goodsData']);
			}

			// 자동 발주 상품 삭제
			$this->scmmodel->auto_order_complete($aooSeqList);
			echo js('parent.openAutoOrderSuccess();');
		}else{
			openDialogAlert('발주할 상품이 없습니다.', 400, 150, 'parent', '');
		}
	}
	
	// 자동 발주 삭제
	public function remove_auto_order(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmautoorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$aooSeqArr	= $_POST['aooSeqArr'];
		if(!$aooSeqArr) openDialogAlert('선택 된 자동 발주가 없습니다.', 400, 150, 'parent', $callback);

		// 자동 발주 상품 삭제
		$this->scmmodel->auto_order_complete($aooSeqArr);

		$callback	= 'parent.location.reload();';
		openDialogAlert('자동 발주 상품이 삭제되었습니다.', 400, 150, 'parent', $callback);
	}

	// 발주 SMS 수동발송
	public function sorder_draft_sms_sender(){
		
		$error_msg			=  '';

		$this->load->library('validation');
		$this->validation->set_rules('sms_body', 'SMS내용','trim|required|min_length[3]|xss_clean');
		$this->validation->set_rules('to_cellphone', '받는사람 연락처','trim|required|min_length[10]|max_length[13]|xss_clean');
		if($this->validation->exec()===false){
			$error_msg = $this->validation->error_array['value'];
		}else{
			require_once ROOTPATH."/app/libraries/sms.class.php";
			$auth			= config_load('master');
			$sms_id			= $this->config_system['service']['sms_id'];
			$sms_api_key	= $auth['sms_auth'];
			$gabiaSmsApi	= new gabiaSmsApi($sms_id,$sms_api_key);

			$gabiaSmsApi->sendSMS_Msg($_POST['sms_body'], $_POST['to_cellphone']);

			$resultCode		= $gabiaSmsApi->getResultCode();
			
			if($resultCode != '0000'){
				$error_msg	=  'SMS 전송실패';
			}
		}
		
		$return['success']	= ($error_msg == '') ? true : false;
		$return['message']	= ($return['success'] === true) ? 'SMS 전송완료' : $error_msg;
		echo json_encode($return);
	}


	// 발주 이메일 수동발송
	public function sorder_draft_email_sender(){
		
		$_POST['sender_email']		= filter_var(trim($_POST['sender_email']),FILTER_VALIDATE_EMAIL);
		$_POST['to_email']			= filter_var(trim($_POST['to_email']),FILTER_VALIDATE_EMAIL);
		
		$this->load->library('validation');
		$this->validation->set_rules('email_title', '제목','trim|required|max_length[100]|xss_clean');
		$this->validation->set_rules('sender_email', '보내는사람','trim|required|max_length[50]|valid_email|xss_clean');
		$this->validation->set_rules('to_email', '받는사람','trim|required|max_length[50]|valid_email|xss_clean');
		if($this->validation->exec()===false){
			$err = $this->validation->error_array;
			openDialogAlert($err['value'],400,140,'parent',$callback);
			exit;
		}

		
		unset($params);
		$params['location']			= "sorder_draft";
		$params['subject']			= $_POST['email_title'];
		$params['contents']			= $_POST['email_body'];
		$params['from_name']		= $_POST['sender_name'];
		$params['from_email']		= $_POST['sender_email'];
		$params['to_email']			= $_POST['to_email'];
		$params['division']			= "user";
		$params['regist_date']		= date("Y-m-d H:i:s");
		

		$this->db->insert("fm_email", $params);

		unset($log_params);
		$log_params['regdate']		= $params['regist_date'];
		$log_params['gb']			= 'MANUAL';
		$log_params['total']		= 1;
		$log_params['from_email']	= $params['from_email'];
		$log_params['form_email']	= $params['from_email'];
		$log_params['to_email']		= $params['to_email'];
		$log_params['subject']		= $params['subject'];
		$log_params['contents']		= $params['contents'];
		$log_params['memo']			= 'draft_email';
		$log_params_check			= filter_keys($log_params, $this->db->list_fields('fm_log_email'));
		
		$this->db->insert('fm_log_email', $log_params_check);
		
		
		$callback	= 'parent.closeDialog("sorderDraftEmailForm");';
		openDialogAlert('발주서 이메일이 발송되었습니다.', 400, 150, 'parent', $callback);
	}

	// 발주 데이터 삭제
	public function remove_sorder(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmsorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$this->load->model('goodsmodel');

		$sorder_seq	= $_POST['sorder_seq'];
		$callback	.= 'parent.location.reload();';
		
		if(!$sorder_seq) openDialogAlert('선택 된 발주 건이 없습니다.', 400, 150, 'parent', $callback);

		// 발주 삭제
		$this->scmmodel->sorder_remove_complete($sorder_seq);
		openDialogAlert('완료상태가 아닌 선택된 발주를 삭제하였습니다.', 400, 150, 'parent', $callback);
	}

	// 발주 취소
	public function sorder_cancel(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmsorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}
		$res = $this->scmmodel->sorder_cancel($_POST['sono'], 'cancel');

		sorder_cancel_draft_sender($sorder_seq, 'sms');
		sorder_cancel_draft_sender($sorder_seq, 'email');

		echo json_encode($res);
	}

	// 수정발주 저장
	public function save_sorder_modify(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmsorder_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}
		$data		= $this->scmmodel->chk_modify_sorder_param($_POST);
		$sorder_seq	= $this->scmmodel->save_sorder($data['sorder']);
		if	(is_array($data['goodsData']) && count($data['goodsData']) > 0){
			$this->scmmodel->save_sorder_goods($sorder_seq, $data['goodsData']);
		}
		// 기존 발주서 취소 처리
		$this->scmmodel->sorder_cancel($data['sorder_seq'], 'modify');
		sorder_cancel_draft_sender($data['sorder_seq'], 'sms');
		sorder_cancel_draft_sender($data['sorder_seq'], 'email');

		// 기입고완료 내역의 발주고유번호 일괄변경
		$this->scmmodel->chg_warehousing_target_sorder($data['sorder_seq'], $sorder_seq);

		sorder_modify_draft_sender($sorder_seq, 'sms');
		sorder_modify_draft_sender($sorder_seq, 'email');

		$callback	= 'parent.location.replace("sorder_regist?sono=' . $sorder_seq . '");';
		openDialogAlert('수정발주되었습니다.', 400, 150, 'parent', $callback);
		exit;
	}

	########## ↑↑ 발주 ↑↑ ##### ↓↓ 입고 ↓↓ ##########

	// 입고 데이터 저장
	public function save_warehousing(){

		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmwarehousing_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$data		= $this->scmmodel->chk_warehousing_param($_POST);
		$exec		= $data['exec'];
		// 발주서에 대한 처리 ( 비정규입고 시 발주서 추가, 정규입고일 경우 입고수량 update )
		if	($exec){
			// 비정규입고 시 수동[임의] 발주서 추가
			if	($data['whs']['whs_type'] == 'E'){
				$exResult	= $this->scmmodel->save_except_sorder($data['whs'], $data['goodsData']);
				$data['whs']['sorder_seq']				= $exResult['sorder_seq'];
				$data['whs']['sorder_code']				= $exResult['sorder_code'];
			// 정규입고일 경우 입고수량 update
			}else{
				$this->scmmodel->save_sorder_goods($data['whs']['sorder_seq'], $data['sorderGoods']);
			}
		}
		$saveData	= $this->scmmodel->save_warehousing($data['whs'], $data['whs_seq']);
		$data['whs']['whs_seq']		= $saveData['whs_seq'];
		$data['whs']['whs_code']	= $saveData['whs_code'];
		$result		= $this->scmmodel->save_warehousing_goods($data['whs'], $data['goodsData'], $exec);
		if	($exec){
			$this->scmmodel->change_store_stock($result['target'], $result['wh'], '');
			$callback	= 'parent.location.replace("warehousing_regist?whsno=' . $data['whs']['whs_seq'] . '");';
			openDialogAlert('입고가 완료되었습니다', 400, 150, 'parent', $callback);
		}else{
			$callback	= 'parent.location.replace("warehousing_regist?whsno=' . $data['whs']['whs_seq'] . '");';
			openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		}
		exit;
	}

	// 입고 데이터 삭제
	public function remove_auto_warehounsing(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmwarehousing_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$this->load->model('goodsmodel');

		$whsSeqArr	= $_POST['whsSeqArr'];
		$callback	.= 'parent.location.reload();';
		
		if(!$whsSeqArr) openDialogAlert('선택 된 입고 건이 없습니다.', 400, 150, 'parent', $callback);

		// 입고 삭제
		$this->scmmodel->remove_warehousing($whsSeqArr);
		openDialogAlert('완료상태가 아닌 선택된 입고를 삭제하였습니다.', 400, 150, 'parent', $callback);
	}

	########## ↑↑ 입고 ↑↑ ##### ↓↓ 반출 ↓↓ ##########

	public function save_carryingout(){
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('scmcarryingout_act');
		if(!$auth){
			pageReload('관리자 권한이 없습니다', 'parent');
			exit;
		}

		$data		= $this->scmmodel->chk_carryingout_param($_POST);
		$exec		= $data['exec'];
		$saveData	= $this->scmmodel->save_carryingout($data['cro'], $data['cro_seq']);
		$cro_seq	= $saveData['cro_seq'];
		$data['cro']['cro_code']	= $saveData['cro_code'];
		$result		= $this->scmmodel->save_carryingout_goods($cro_seq, $exec, $data['goodsData'], $data['cro']);

		if	($result['target'] && $result['wh']){
			$sendResult	= $this->scmmodel->change_store_stock($result['target'], array($result['wh']), '');
			$callback	= 'parent.location.replace("carryingout_regist?crono=' . $cro_seq . '");';
			openDialogAlert('반출이 저장되었습니다.', 400, 150, 'parent', $callback);
			exit;
		}else{
			$callback	= 'parent.location.replace("carryingout_regist?crono=' . $cro_seq . '");';
			openDialogAlert('저장되었습니다.', 400, 150, 'parent', $callback);
		}
		exit;
	}

	########## ↑↑ 반출 ↑↑ ##### ↓↓ 거래처정산 ↓↓ ##########

	// 지급내역 저장
	function save_traderaccount(){
		// 다중 등록
		if	(is_array($_POST['tmp_trader_seq']) && count($_POST['tmp_trader_seq']) > 0){
			foreach($_POST['tmp_trader_seq'] as $idx => $seq){
				$params['act_type']			= 'pay';
				$params['trader_seq']		= $_POST['tmp_trader_seq'][$idx];
				$params['currency']			= $_POST['tmp_currency'][$idx];
				$params['act_price']		= $_POST['tmp_act_price'][$idx];
				$params['act_memo']			= $_POST['tmp_act_memo'][$idx];
				$params['pay_date']			= $_POST['tmp_pay_date'][$idx];
				$this->scmmodel->save_traderaccount($params, 'n');
			}
			$this->scmmodel->calculate_traderaccount();
		// 단일 등록
		}else{
			$params['act_type']			= 'pay';
			$params['trader_seq']		= $_POST['trader_seq'];
			$params['currency']			= $_POST['currency'];
			$params['act_price']		= $_POST['act_price'];
			$params['act_memo']			= $_POST['act_memo'];
			$params['pay_date']			= $_POST['pay_date'];
			$this->scmmodel->save_traderaccount($params);
		}

		$callback	= 'parent.location.reload();';
		openDialogAlert('해당 거래처의 지급 내역에 정상적으로 반영되었습니다.', 400, 150, 'parent', $callback);
	}

	public function traderaccount_excel(){
		$this->load->model('scmexcel');

		$params['type']			= 'traderaccount';
		$params['process']		= 'DOWNLOAD';
		$params['manager_id']	= $this->managerInfo['manager_id'];
		$this->scmexcel->set_init($params);
		if	($_GET['excel_page'] > 0)	$this->scmexcel->download_excel($_GET);
		else							$this->scmexcel->download_excel($_POST);
	}

	########## ↑↑ 거래처정산 ↑↑ ##### ↓↓ END ↓↓ ##########
}

/* End of file scm_process.php */
/* Location: ./app/controllers/admin/scm_process.php */