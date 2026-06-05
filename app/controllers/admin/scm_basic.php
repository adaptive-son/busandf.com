<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class scm_basic extends admin_base {

	public function __construct() {
		parent::__construct();
		$this->load->model('scmmodel');
		if	(!$this->scm_cfg){
			if	($this->scmmodel->scm_cfg)		$this->scm_cfg			= $this->scmmodel->scm_cfg;
			else								$this->scm_cfg			= config_load('scm');
		}
		if	(!$this->exchange_cfg){
			if	($this->scmmodel->exchange_cfg)	$this->exchange_cfg		= $this->scmmodel->exchange_cfg;
			else								$this->exchange_cfg	= config_load('exchange');
		}
		$this->template->assign(array('service_code' => $this->config_system['service']['code']));
	}

	public function index(){
		redirect("config");
	}

	########## ↑↑ START ↑↑ ##### ↓↓ 기본설정 ↓↓ ##########

	// 물류관리 기본설정
	public function config(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath				= $this->template_path();
		$currency_list			= $this->scmmodel->get_currency_list();
		$exchanges				= $this->scmmodel->get_exchange_config();

		if	($this->scm_cfg['set_default_date']){
			$set_default_date		= config_load('scm', 'set_default_date', true);
		}
		if	($this->scm_cfg['set_account_date']){
			$set_account_date		= config_load('scm', 'set_account_date', true);
		}
		$this->template->assign(array(
				'currency_list'			=> $currency_list, 
				'exchanges'				=> $exchanges, 
				'set_default_date'		=> $set_default_date, 
				'set_account_date'		=> $set_account_date, 
		));
		$this->template->define(array('tpl'				=> $filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 기본설정 ↑↑ ##### ↓↓ 거래처 ↓↓ ##########

	// 거래처 리스트
	public function trader(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$currency_list	= $this->scmmodel->get_currency_list();
		$keyword_type	= array('sc_trader_id'		=> '아이디',		
									'sc_trader_seq'		=> '거래처코드', 
									'sc_trader_name'	=> '거래처명',
									'sc_regist_number'	=> '사업자등록번호',
									'sc_company_owner'	=> '대표자');

		$sc['page']						= ($_GET['page'])		? $_GET['page']		: 1;
		$sc['perpage']					= ($_GET['perpage'])	? $_GET['perpage']	: 10;
		$sc['trader_use']				= $_GET['sc_trader_use'];
		$sc['trader_group']				= $_GET['sc_trader_group'];
		$sc['trader_type']				= $_GET['sc_trader_type'];
		$sc['currency_unit']			= $_GET['sc_current_unit'];
		$sc['trader_location']			= $_GET['sc_trader_location'];
		$sc['favorite_chk']				= $_GET['favorite_chk'];
		if	($_GET['orderby']){
			if	(preg_match('/^asc\_/', $_GET['orderby']))
				$sc['orderby']	= preg_replace('/^asc\_/', '', $_GET['orderby']) . ' asc';
			else
				$sc['orderby']	= preg_replace('/^desc\_/', '', $_GET['orderby']) . ' desc';
		}else{
			$sc['orderby']	= 'trader_seq desc';
		}
		$sType							= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]		= trim($_GET['keyword']);
			$sc['keyword']	= '';
		}else{
			$sc['keyword']	= trim($_GET['keyword']);
		}
		$loop			= $this->scmmodel->get_trader($sc);
		if	($loop['record']) foreach($loop['record'] as $k => $trd){

			// 마지막 정산 데이터 추출
			unset($sc, $lst_act);
			$sc['trader_seq']	= $trd['trader_seq'];
			$sc['orderby']		= 'act_seq desc';
			$sc['limit']		= 1;
			$lst_act			= $this->scmmodel->get_traderaccount($sc);
			if	($lst_act[0])	$trd['act_balance']	= $lst_act[0]['act_balance'];
			else				$trd['act_balance']	= '0';

			// 담당자명 추출
			unset($sc);
			$sc['parent_table']	= 'trader';
			$sc['parent_seq']	= $trd['trader_seq'];
			$manager			= $this->scmmodel->get_manager($sc);
			if	($manager[0]['manager_name'])	$trd['manager_name']	= $manager[0]['manager_name'];

			if	($trd['trader_type'] == 'sales')		$trd['trader_type_str']		= '매출';
			else										$trd['trader_type_str']		= '매입';
			if	($trd['trader_location'] == 'Y')		$trd['trader_location_str']	= '해외';
			else										$trd['trader_location_str']	= '국내';
			if	($trd['trader_use'] == 'N')				$trd['trader_use_str']		= '거래종료';
			else										$trd['trader_use_str']		= '거래 중';

			$traders[$k]	= $trd;
		}

		$tradersGroup	= $this->scmmodel->get_trader_group();

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign(array(
			'currency_list'	=> $currency_list, 
			'keyword_title'	=> implode(', ', $keyword_type), 
			'traders'		=> $traders, 
			'tradersGroup'	=> $tradersGroup, 
			'page'			=> $loop['page'], 
		));
		$this->template->print_("tpl");
	}

	// 거래처 등록
	public function trader_regist(){
		if	(!$this->exchange_cfg)	$this->exchange_cfg	= config_load('exchange');
		$bankList				= code_load('bankCode');
		$currency_list			= $this->scmmodel->get_currency_list();
		$exchanges				= $this->scmmodel->get_exchange_config();

		$no			= trim($_GET['no']);
		if	($no){
			$sc['trader_seq']	= $no;
			$trader				= $this->scmmodel->get_trader($sc);
			unset($sc);
			$sc['parent_table']	= 'trader';
			$sc['parent_seq']	= $no;
			$manager			= $this->scmmodel->get_manager($sc);

			// 거래처 정산
			unset($sc);
			$sc['sc_sdate']			= date('Y-m-01');
			$sc['sc_edate']			= date('Y-m-d');
			$sc['trader_seq']		= $no;
			$sc['groupby']			= 'sta.trader_seq';
			$account				= $this->scmmodel->get_traderaccount_list($sc);
			$account				= $account[0];
		}
		$tradersGroup	= $this->scmmodel->get_trader_group();

		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();
		$this->template->assign(array(
			'currency_list'	=> $currency_list, 
			'trader'		=> $trader[0], 
			'manager'		=> $manager[0], 
			'tradersGroup'	=> $tradersGroup, 
			'bankList'		=> $bankList,
			'account'		=> $account, 
			'scm_cfg'		=> $this->scm_cfg, 
			'exchanges'		=> $exchanges 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 거래처 엑셀 일괄 업데이트
	public function trader_excel(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath				= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 거래처 ↑↑ ##### ↓↓ 창고 ↓↓ ##########

	// 창고 리스트
	public function warehouse(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath				= $this->template_path();
		$keyword_type			= array('sc_wh_name'	=> '창고명',		
										'sc_wh_code'	=> '창고코드');

		$sc['page']				= ($_GET['page'])		? $_GET['page']		: 1;
		$sc['perpage']			= ($_GET['perpage'])	? $_GET['perpage']	: 10;
		$sc['wh_group']			= $_GET['sc_wh_group'];
		$sc['regist_sdate']		= $_GET['sdate'];
		$sc['regist_edate']		= $_GET['edate'];
		$sc['favorite_chk']		= $_GET['favorite_chk'];
		$sType					= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]			= trim($_GET['keyword']);
			$sc['keyword']		= '';
		}else{
			$sc['keyword']		= trim($_GET['keyword']);
		}
		$sc['get_totalStock']	= '1';
		$loop					= $this->scmmodel->get_warehouse($sc);

		$sc['parent_table']		= 'warehouse';
		if	($loop['record']) foreach($loop['record'] as $k => $wh){
			// 담당자 정보 추출
			$sc['parent_seq']	= $wh['wh_seq'];
			$manager			= $this->scmmodel->get_manager($sc);
			if	($manager[0]['manager_name'])		$wh['manager_name']	= $manager[0]['manager_name'];
			if	($manager[0]['cellphone_number'])	$wh['manager_cellphone']	= $manager[0]['cellphone_number'];

			$warehouse[$k]	= $wh;
		}

		$whGroup		= $this->scmmodel->get_warehouse_group();

		$this->template->assign(array(
			'keyword_title'	=> implode(', ', $keyword_type), 
			'warehouse'		=> $warehouse, 
			'whGroup'		=> $whGroup, 
			'page'			=> $loop['page'], 

		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 창고 등록
	public function warehouse_regist(){

		$location_type_arr	= array('1' => '123', 'a' => 'abc', 'A' => 'ABC');

		$no					= trim($_GET['no']);
		if	($no){
			$sc['wh_seq']			= $no;
			$warehouse				= $this->scmmodel->get_warehouse($sc);
			$sc['grid_type']		= '1';
			$location				= $this->scmmodel->get_location($sc);

			unset($sc);
			$sc['parent_table']	= 'warehouse';
			$sc['parent_seq']	= $no;
			$manager			= $this->scmmodel->get_manager($sc);
		}
		$whGroup				= $this->scmmodel->get_warehouse_group();

		// 창고 전체 목록
		$whList					= $this->scmmodel->get_warehouse(array());

		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();
		$this->template->assign(array(
			'location_type_arr'	=> $location_type_arr, 
			'warehouse'			=> $warehouse[0], 
			'manager'			=> $manager[0], 
			'location'			=> $location,
			'whGroup'			=> $whGroup, 
			'whList'			=> $whList 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 창고 ↑↑ ##### ↓↓ 매장 ↓↓ ##########

	// 매장 목록
	public function store(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$keyword_type	= array('sc_admin_env_name'			=> '쇼핑몰명');

		$sc['page']			= (trim($_GET['page']) > 0) ? trim($_GET['page']) : '1';
		$sc['store_type']	= trim($_GET['sc_store_type']);
		$sc['perpage']		= 10;
		$stores				= $this->scmmodel->get_store($sc);
		if	($stores['record']) foreach($stores['record'] as $k => $data){
			if	($data['admin_env_seq'] > 0){
				unset($sc, $wh_name_list, $wh_export, $wh_return);
				$sc['admin_env_seq']		= $data['admin_env_seq'];
				$use_warehouse				= $this->scmmodel->get_store_warehouse($sc);
				if	($use_warehouse) foreach($use_warehouse as $j => $wh){
					$wh_name_list[]			= $wh['wh_name'];
					if	($wh['export_wh'])	$wh_export	= $wh['wh_name'];
					if	($wh['return_wh'])	$wh_return	= $wh['wh_name'];
				}
				$data['wh_list']	= $wh_name_list;
				$data['wh_export']	= $wh_export;
				$data['wh_return']	= $wh_return;

				$store_list[]			= $data;
			}
		}

		$currency_codes		= $this->scmmodel->get_currency_list('shop');
		foreach(code_load('language') as $data_code){
			$language_codes[$data_code['codecd']] = $data_code['value'];
		}

		$this->template->assign(array(
			'keyword_title'		=> implode(', ', $keyword_type), 
			'stores'			=> $store_list, 
			'pages'				=> $stores['page'], 
			'currency_codes'	=> $currency_codes, 
			'language_codes'	=> $language_codes, 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 매장 등록/수정
	public function store_regist(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();

		if	(!$this->scm_cfg)		$this->scm_cfg		= config_load('scm');
		$nationStr		= $this->scm_cfg['nation'];
		$tmp1			= explode('^', $nationStr);
		if	($tmp1) foreach($tmp1 as $k => $ntVal){
			$tmp2		= explode('|', $ntVal);
			$nation[$tmp2[0]]	= $tmp2[1];
		}

		// 창고 목록
		$warehouses		= $this->scmmodel->get_warehouse(array('orderby'=>'wh_name'));

		// 매장 정보 추출
		if	($_GET['sno'] > 0){
			unset($sc);
			$sc['admin_env_seq']	= $_GET['sno'];
			$store					= $this->scmmodel->get_store($sc);
			$store					= $store[0];
			$sc['only_warehouse']	= 'y';
			$store_warehouse		= $this->scmmodel->get_store_warehouse($sc);
			if	(is_array($warehouses) && count($warehouses) > 0 && 
				is_array($store_warehouse) && count($store_warehouse) > 0){
				foreach($warehouses as $k => $whdata){
					foreach($store_warehouse as $j => $swdata){
						if	($whdata['wh_seq'] == $swdata['wh_seq']){
							$whdata['mine']	= 'y';
							if	($swdata['export_wh']){
								$whdata['export_wh']	= 'y';
							}
							if	($swdata['return_wh']){
								$whdata['return_wh']	= 'y';
							}
						}
					}
					$tmp_warehouses[]	= $whdata;
				}
				$warehouses			= $tmp_warehouses;
			}

			$sc['parent_table']		= 'store';
			$sc['parent_seq']		= $store['admin_env_seq'];
			$manager				= $this->scmmodel->get_manager($sc);
			$manager				= $manager[0];
		}

		$currency_codes		= $this->scmmodel->get_currency_list('shop');
		foreach(code_load('language') as $data_code){
			$language_codes[$data_code['codecd']] = $data_code['value'];
		}

		$this->template->assign(array(
			'nation'			=> $nation, 
			'store'				=> $store, 
			'warehouses'		=> $warehouses, 
			'manager'			=> $manager, 
			'currency_codes'	=> $currency_codes, 
			'language_codes'	=> $language_codes, 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}
	########## ↑↑ 매장 ↑↑ ##### ↓↓ END ↓↓ ##########
}

/* End of file scm_basic.php */
/* Location: ./app/controllers/admin/scm_basic.php */