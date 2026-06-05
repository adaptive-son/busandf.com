<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class scm_manage extends admin_base {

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
		redirect("goods");
	}

	########## ↑↑ START ↑↑ ##### ↓↓ 상품관리 ↓↓ ##########

	// 상품관리 목록
	public function goods(){

		$this->admin_menu();
		$this->tempate_modules();
		$filePath					= $this->template_path();
		$keyword_type				= array('sc_goods_name'	=> '상품명',		'sc_goods_seq'	=> '상품번호',
											'sc_goods_code'	=> '상품코드');
		$sType						= array_search(trim($_GET['keyword_sType']), $keyword_type);

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
		if( count($_GET) == 0 ){
			$this->load->model('searchdefaultconfigmodel');
			$data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_manage/goods');
			if($data_search_default_str['search_info']){
				parse_str($data_search_default_str['search_info'], $data_search_default);
				foreach($data_search_default as $key => $val){
					$key = str_replace("default_","",$key);
					$_GET[$key]		= $val;
				}
			}
		}

		// 상품 목록 추출
		unset($sc);
		$sc							= $_GET;
		$sc['page']					= ($_GET['page'])		? intval($_GET['page'])		: '1';
		$sc['perpage']				= ($_GET['perpage'])	? intval($_GET['perpage'])	: '10';
		$sc['sc_wh_seq']			= $_GET['sc_wh_seq'];
		$sc['sc_location']			= $_GET['sc_location'];
		$sc['sc_traderGroup']		= $_GET['sc_trader_group'] ? $_GET['sc_trader_group'] : null;
		$sc['sc_trader']			= $_GET['sc_trader'] ? $_GET['sc_trader'] : null;
		$sc['wh_seq']				= $_GET['sc_stock_warehouse'] ? $_GET['sc_stock_warehouse'] : null;
		$sc['scm_category']			= $_GET['sc_scm_category'] ? $_GET['sc_scm_category'] : null;
		foreach($sc['scm_category'] as $val){
			if($val != '') $category[] = $val;
		}
		$sc['orderby']				= $_GET['orderby'];
		if		($sType)			$sc[$sType]		= $_GET['keyword'];
		elseif	($_GET['keyword'])	$sc['keyword']	= $_GET['keyword'];
		$loop						= $this->scmmodel->get_goods_default_order_data($sc);
		if	($loop['record']) foreach($loop['record'] as $k => $data){
			$data['goods_name']							= strip_tags($data['goods_name']);
			$data['supply_goods_name']					= strip_tags($data['supply_goods_name']);
			$data['goods_code']							= $data['goods_code'] . $data['option_code'];

			// 카테고리 정보
			if	($data['scm_category']){
				$data['category_name']					= $this->scmmodel->getScmCategoryName($data['scm_category']);
			}

			// 부가세 계산
			$data['supply_tax']							= '0';
			if	($data['currency_unit'] == 'KRW' && $data['use_supply_tax'] == 'Y'){
				$data['supply_tax']						= $this->scmmodel->calculate_tax_price('KRW', $data['supply_price']);
			}

			// 이미지 정보 추출
			$tmpGoods									= $this->scmmodel->get_goods($data['goods_seq'], 'list1');
			$data['goods_image']						= $tmpGoods['images'][0]['image'];
			// noimage 처리
			if	(!preg_match('/^http/', $data['goods_image'])){
				if	(!file_exists(ROOTPATH . $data['goods_image'])){
					$data['goods_image']				= '';
				}
			}

			$goods[]									= $data;
		}
//print_R($goods);
		// 물류관리용 분류
		unset($sc);
		$sc['depth']		= 1;
		$categoryinfo[1]	= $this->scmmodel->getScmCategory($sc);

		if	($category){
			$codeArr	= $this->scmmodel->getCodeArray($category[count($category)-1]);
			if	($codeArr){
				foreach ($codeArr as $depth => $code){
					$depth					= $depth + 1;
					unset($sc);
					$sc['depth']			= $depth;
					$sc['sc_category_code']	= $codeArr[1];
					$categoryinfo[$depth]	= $this->scmmodel->getScmCategory($sc);
				}
			}
		}

		// 거래처 그룹
		unset($sc);
		$tradersGroup				= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']				= 'trader_name asc ';
		$traders					= $this->scmmodel->get_trader($sc);

		// 창고목록
		unset($sc);
		$sc['orderby']	= 'wh_name asc';
		$warehouses		= $this->scmmodel->get_warehouse($sc);

		unset($sc);
		$stores			= $this->scmmodel->get_store($sc);
		$default_store	= $stores[0];
		if	($stores) foreach($stores as $k => $data){
			if	($_GET['sc_admin_env_seq'] == $data['admin_env_seq']){
				$default_store	= $data;
			}
		}
		if	(!$default_store['currency'])	$default_store['currency']	= 'KRW';

		$this->template->assign(array(
			'goods'				=> $goods,
			'pages'				=> $loop['page'],
			'scm_cfg'			=> $this->scm_cfg, 
			'keyword_title'		=> implode(', ', $keyword_type),
			'warehouses'		=> $warehouses,
			'stores'			=> $stores,
			'tradersGroup'		=> $tradersGroup,
			'traders'			=> $traders,
			'category'			=> $category,
			'categoryinfo'		=> $categoryinfo,
			'default_store'		=> $default_store, 
		));

		$this->template->define(array('SCM_CATEGORY'	=> $this->skin.'/scm/category.html'));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 상품관리 상세
	public function goods_set(){

		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$goods_seq		= trim($_GET['no']);
		if	(!$goods_seq){
			alert('잘못된 접근입니다.');
			pageRedirect('goods','','self');
			exit;
		}

		if	(!$this->config_system)			$this->config_system	= config_load('system');
		if	(!$this->scm_cfg){
			if	($this->scmmodel->scm_cfg)	$this->scm_cfg			= $this->scmmodel->scm_cfg;
			else							$this->scm_cfg			= config_load('scm');
		}

		// 거래처 검색
		$keyword_type		= array('sc_trader_id'		=> '아이디',
									'sc_trader_seq'		=> '거래처코드',
									'sc_trader_name'	=> '거래처명',
									'sc_regist_number'	=> '사업자등록번호',
									'sc_company_owner'	=> '대표자');

		// 상품정보
		$goods				= $this->scmmodel->get_goods($goods_seq, 'list1');
		$goods['goods_name_title']	= strip_tags($goods['goods_name']);
		$goods['goods_name']			= strip_tags($goods['goods_name']); //htmlspecialchars에서 strip_tags로 전체 통일 20170428

		if	($goods['scm_category']){
			$scm_category_name			= $this->scmmodel->getScmCategoryName($goods['scm_category']);
			$goods['scm_category_name']	= implode(' > ', $scm_category_name);
		}

		// 필수옵션 정보
		unset($sc);
		$sc['goods_seq']	= $goods_seq;
		$sc['option_type']	= 'option';
		$tmp_options		= $this->scmmodel->get_goods_default_order_data($sc);
		// 추가옵션 정보
		unset($sc);
		$sc['goods_seq']	= $goods_seq;
		$sc['option_type']	= 'suboption';
		$tmp_suboptions		= $this->scmmodel->get_goods_default_order_data($sc);

		// 환율 계산 및 추가 정보
		$_rno				= count($tmp_options) + count($tmp_suboptions) + 1;
		for	( $ot = 0; $ot < 2; $ot++){
			$option_type	= ($ot == 1) ? 'suboption' : 'option';
			if	(${'tmp_' . $option_type . 's'}) foreach(${'tmp_' . $option_type . 's'} as $k => $opt){
				$_rno							= $_rno - 1;
				$opt['_rno']					= $_rno;
				// 현재 상품의 정보 기준
				if	($option_type == 'option'){
					if	(!$opt['option_use'] && !$opt['option_name'])	$opt['option_name']	= '기본옵션';
				}
				$opt['product_code']			= $opt['goods_code'] . $opt['option_code'];
				$opt['supply_tax']				= '0';
				if	($opt['currency_unit'] == 'KRW' && $opt['use_supply_tax'] == 'Y'){
					$opt['supply_tax']			= $this->scmmodel->calculate_tax_price('KRW', $opt['supply_price']);
				}

				// 분류명 추출
				if	($opt['scm_category']){
					$opt['scm_category_name']	= $this->scmmodel->getScmCategoryName($opt['scm_category']);
				}

				// 옵션별 발주목록
				unset($sc);
				$sc['option_info_arr']			= $opt['goods_seq'] . $option_type . $opt['option_seq'];
				$opt['defaultinfo']				= $this->scmmodel->get_order_defaultinfo($sc);
				$opt['goods_name_title']		= strip_tags($opt['goods_name']);
				$opt['goods_name']				= htmlspecialchars($opt['goods_name']);

				$options[]						= $opt;
			}
		}

		// 관리자 메모 및 로그 정보 추출
		$loginfo				= $this->scmmodel->get_defaultinfo_log($goods_seq);

		// 환율정보 추출
		$exchanges				= $this->scmmodel->get_exchange_config();

		// 창고목록
		unset($sc);
		$sc['orderby']			= 'wh_name asc';
		$warehouses				= $this->scmmodel->get_warehouse($sc);

		unset($sc);
		$stores					= $this->scmmodel->get_store($sc);
		if	($stores) foreach($stores as $k => $data){
			if	($data['shopSno'] > 0 && $data['shopSno'] == $this->config_system['shopSno']){
				$default_store	= $data;
			}
		}
		if	(!$default_store)	$default_store['currency']	= 'KRW';

		$this->template->assign(array(
			'goods'					=> $goods,
			'options'				=> $options,
			'loginfo'				=> $loginfo,
			'scm_cfg'				=> $this->scm_cfg, 
			'warehouses'			=> $warehouses, 
			'stores'				=> $stores, 
			'default_store'			=> $default_store, 
			'keyword_title'			=> implode(', ', $keyword_type),
			'exchanges'				=> $exchanges,
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 매입정보 엑셀 일괄 업데이트
	public function goods_excel(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath				= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 상품재고/매입정보 ↑↑ ##### ↓↓ 재고조정 ↓↓ ##########

	// 재고조정
	public function revision(){
		$this->admin_menu();
		$this->tempate_modules();

		$filePath		= $this->template_path();
		$keyword_type	= array('sc_revision_code'	=> '조정번호',
								'sc_goods_seq'		=> '상품번호',
								'sc_goods_code'		=> '상품코드',
								'sc_goods_name'		=> '상품명');

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
        if( count($_GET) == 0 ){
            $this->load->model('searchdefaultconfigmodel');
            $data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_manage/revision');
            if($data_search_default_str['search_info']){
                parse_str($data_search_default_str['search_info'], $data_search_default);
				$search_date = $this->searchdefaultconfigmodel->get_search_format_date($data_search_default['default_period']);
				$_GET['sc_sdate']	= $search_date['start_date'];
				$_GET['sc_edate']	= $search_date['end_date'];
                foreach($data_search_default as $key => $val){
                    $key = str_replace("default_","",$key);
                    $_GET[$key]        = $val;
                }
            }
        }

		if	(!$_GET['sc_date_fld'])	$_GET['sc_date_fld']	= 'regist';
		if	(!$_GET['sc_sdate'])	$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])	$_GET['sc_edate']		= date('Y-m-d');

		// 재고조정 목록
		$sc					= $_GET;
		$sc['page']			= ($_GET['page'] > 0) ? $_GET['page'] : '1';
		$sc['perpage']		= '10';
		$sType				= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]		= trim($_GET['keyword']);
			$sc['keyword']	= '';
		}else{
			$sc['keyword']	= trim($_GET['keyword']);
		}
		$listData			  = $this->scmmodel->get_revision_list($sc);
		if	($listData['record']) foreach($listData['record'] as $k => $data){

			// 상품정보
			unset($sc);
			$sc['get_type']			= 'summary';
			$sc['revision_seq']		= $data['revision_seq'];
			$goodsData				= $this->scmmodel->get_revision_goods($sc);
			$goodsData				= $goodsData[0];
			$goodsName				= $goodsData['goods_name'];
			if	($goodsData['option_name'])	$goodsName	.= ' / ' . $goodsData['option_name'];
			if	($goodsData['cnt'] > 1)		$goodsName	.= '외 ' . number_format($goodsData['cnt'] - 1) . '종';
			$goodsName	.= ' : ' . number_format($data['total_ea']) . '개';

			// 창고정보
			unset($warehouse);
			if	($data['wh_seq'] > 0)
				$warehouse	= $this->scmmodel->get_warehouse(array('wh_seq' => $data['wh_seq']));

			$data['revision_goods_name']		= $goodsName;
			$data['wh_name']					= $warehouse[0]['wh_name'];
			
			$listData['record'][$k]				= $data;
		}

		// 창고목록
		unset($sc);
		$sc['orderby']			= 'wh_name asc';
		$warehouses				= $this->scmmodel->get_warehouse($sc);

		$this->template->assign(array(
			'keyword_title'	=> implode(', ', $keyword_type),
			'warehouse'		=> $warehouses,
			'revision'		=> $listData['record'],
			'pages'			=> $listData['page'],
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 재고조정 등록
	public function revision_regist(){

		$this->load->model('goodsmodel');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath					= $this->template_path();
		$exchanges					= $this->scmmodel->get_exchange_config();
		$currency_list				= $this->scmmodel->get_currency_list();
		$rno						= trim($_GET['rno']);
		if	($rno > 0){
			unset($sc);
			$sc['revision_seq']		= $rno;
			$revision				= $this->scmmodel->get_revision_list($sc);
			$revision				= $revision[0];
			$sc['wh_seq']			= $revision['wh_seq'];
			$goodsData				= $this->scmmodel->get_revision_goods($sc);
			if	($goodsData) foreach($goodsData as $k => $goods){
				$images				= $this->goodsmodel->get_goods_image($goods['goods_seq']);
				$imgData			= ($images[1]) ? $images[1] : $images[2];
				$goods['image']		= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];
				$goodsResult[]		= $goods;
			}
		}

		// 창고정보 추출
		unset($sc);
		$sc['orderby']			= 'wh_name asc';
		$warehouses				= $this->scmmodel->get_warehouse($sc);

		$this->template->assign(array(
				'revision'		=> $revision,
				'goodsData'		=> $goodsResult,
				'warehouses'	=> $warehouses, 
				'exchanges'		=> $exchanges, 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 재고조정 ↑↑ ##### ↓↓ 재고이동 ↓↓ ##########

	// 재고이동 목록
	public function stockmove(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$keyword_type	= array('sc_goods_seq'		=> '상품번호',
								'sc_goods_code'		=> '상품코드',
								'sc_goods_name'		=> '상품명');

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
        if( count($_GET) == 0 ){
            $this->load->model('searchdefaultconfigmodel');
            $data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_manage/stockmove');
            if($data_search_default_str['search_info']){
                parse_str($data_search_default_str['search_info'], $data_search_default);
				$search_date = $this->searchdefaultconfigmodel->get_search_format_date($data_search_default['default_period']);
				$_GET['sc_sdate']	= $search_date['start_date'];
				$_GET['sc_edate']	= $search_date['end_date'];
                foreach($data_search_default as $key => $val){
                    $key = str_replace("default_","",$key);
                    $_GET[$key]        = $val;
                }
            }
        }

		if	(!$_GET['sc_date_fld'])	$_GET['sc_date_fld']	= 'regist';
		if	(!$_GET['sc_sdate'])	$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])	$_GET['sc_edate']		= date('Y-m-d');

		// 이동목록 추출
		$sc					= $_GET;
		$sc['page']			= ($_GET['page']) ? $_GET['page'] : '1';
		$sc['perpage']		= 10;
		$sType				= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]		= trim($_GET['keyword']);
			$sc['keyword']	= '';
		}else{
			$sc['keyword']	= trim($_GET['keyword']);
		}
		if	($_GET['sc_date_fld'] == 'move_date'){
			$sc['sc_move_sdate']	= $sc['sc_sdate'];
			$sc['sc_move_edate']	= $sc['sc_edate'];
			unset($sc['sc_sdate'], $sc['sc_edate']);
		}
		$stockmove		= $this->scmmodel->get_stock_move($sc);
		if	($stockmove['record']) foreach($stockmove['record'] as $k => $data){

			// 상품정보
			unset($sc);
			$sc['get_type']			= 'summary';
			$sc['move_seq']		= $data['move_seq'];
			$goodsData				= $this->scmmodel->get_stock_move_goods($sc);
			$goodsData				= $goodsData[0];
			$goodsName				= $goodsData['goods_name'];
			if	($goodsData['option_name'])	$goodsName	.= ' / ' . $goodsData['option_name'];
			if	($goodsData['cnt'] > 1)		$goodsName	.= '외 ' . number_format($goodsData['cnt'] - 1) . '종';
			if	($goodsData['tea'] > 0)		$goodsName	.= ' : ' . number_format($goodsData['tea']) . '개';

			// 출고 창고정보
			unset($out_wh);
			if	($data['out_wh_seq'] > 0)
				$out_wh		= $this->scmmodel->get_warehouse(array('wh_seq' => $data['out_wh_seq']));
			// 입고 창고정보
			unset($in_wh);
			if	($data['in_wh_seq'] > 0)
				$in_wh		= $this->scmmodel->get_warehouse(array('wh_seq' => $data['in_wh_seq']));

			$data['move_goods_name']			= $goodsName;
			$data['out_wh_name']				= $out_wh[0]['wh_name'];
			$data['in_wh_name']					= $in_wh[0]['wh_name'];			

			$stockmove['record'][$k]				= $data;
		}


		// 창고목록
		unset($sc);
		$sc['orderby']			= 'wh_name asc';
		$warehouses				= $this->scmmodel->get_warehouse($sc);

		$this->template->assign(array(
			'keyword_title'	=> implode(', ', $keyword_type),
			'warehouses'	=> $warehouses,
			'stockmove'		=> $stockmove['record'],
			'pages'			=> $stockmove['page'],
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 재고이동 상세
	public function stockmove_regist(){

		$this->load->model('goodsmodel');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();

		// 재고이동 상세
		$smno			= trim($_GET['smno']);
		$perpage		= 20;
		if	($smno > 0){
			$sc['move_seq']		= $smno;
			$stockmove			= $this->scmmodel->get_stock_move($sc);
			$stockmove			= $stockmove[0];

			$sc['page']			= 1;
			$sc['perpage']		= $perpage;
			$sc['scm_move']		= '1';
			$sc['out_whs_seq']	= $stockmove['out_wh_seq'];
			$goodsData			= $this->scmmodel->get_stock_move_goods($sc);
			if	($goodsData['record']) foreach($goodsData['record'] as $k => $data){
				$images					= $this->goodsmodel->get_goods_image($data['goods_seq']);
				$imgData				= ($images[1]) ? $images[1] : $images[2];
				$data['move_status']	= $stockmove['move_status'];
				$data['image']			= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];
				$data['location_ea']	= $data['location_ea'];
				$data['location_badea']	= $data['location_badea'];
				$goods[]				= $data;
			}
		}

		// 환율정보
		$exchanges				= $this->scmmodel->get_exchange_config();

		// 창고목록
		unset($sc);
		$sc['orderby']			= 'wh_name asc';
		$warehouses				= $this->scmmodel->get_warehouse($sc);

		$this->template->assign(array(
			'totalCount'	=> $goodsData['page']['totalcount'],
			'stockmove'		=> $stockmove,
			'perpage'		=> $perpage,
			'warehouses'	=> $warehouses,
			'goodsData'		=> $goods,
			'exchanges'		=> $exchanges
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 재고이동 ↑↑ ##### ↓↓ 재고자산명세서 ↓↓ ##########

	// 재고자산명세서
	public function inven(){
		$this->admin_menu();
		$this->tempate_modules();

		$pageParam['page']		= ($_GET['page'])		? $_GET['page']		: '1';
		$pageParam['perpage']	= ($_GET['perpage'])	? $_GET['perpage']	: '20';
		$assign					= $this->scmmodel->ledger_controllers('inven', $pageParam);

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->assign($assign);
		$this->template->print_("tpl");
	}

	// 재고자산명세서 페이징
	public function inven_pagin(){
		$this->admin_menu();
		$this->tempate_modules();

		parse_str($_POST['queryString'], $_GET);

		$pageParam['page']		= ($_POST['npage'])		? $_POST['npage']	: '1';
		$pageParam['perpage']	= ($_POST['nnum'])		? $_POST['nnum']	: '20';
		$assign					= $this->scmmodel->ledger_controllers('inven', $pageParam);

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->assign($assign);
		$this->template->print_("tpl");
	}

	########## ↑↑ 재고자산명세서 ↑↑ ##### ↓↓ 재고수불부 ↓↓ ##########

	// 재고수불부
	public function ledger(){
		$this->admin_menu();
		$this->tempate_modules();

		$assign		= $this->scmmodel->ledger_controllers();

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->assign($assign);
		$this->template->print_("tpl");
	}

	// 재고수불부 인쇄
	public function ledger_print(){
		$this->admin_menu();
		$this->tempate_modules();

		$assign		= $this->scmmodel->ledger_controllers();

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->assign($assign);
		$this->template->print_("tpl");
	}

	// 재고 수불부 상세
	public function ledger_detail(){
		$this->admin_menu();
		$this->tempate_modules();

		// 데이터 추출 컬럼명 정의 ( 창고 검색 시 창고의 데이터 추출 )
		$pre_ea_fld				= 'pre_ea';
		$cur_ea_fld				= 'cur_ea';
		$pre_supply_price_fld	= 'pre_supply_price';
		$cur_supply_price_fld	= 'cur_supply_price';
		if	($_GET['sc_wh_seq'] > 0){
			$pre_ea_fld				= 'wh_pre_ea';
			$cur_ea_fld				= 'wh_cur_ea';
			$pre_supply_price_fld	= 'wh_pre_supply_price';
			$cur_supply_price_fld	= 'wh_cur_supply_price';

			unset($sc);
			$sc['wh_seq']			= $_GET['sc_wh_seq'];
			$warehouseinfo			= $this->scmmodel->get_warehouse($sc);
			$warehouseinfo			= $warehouseinfo[0];
		}
		$actArray	= array('revision'		=> array('in'	=> '입고조정',		'out'	=> '출고조정'), 
							'revision_bad'	=> array('in'	=> '',				'out'	=> '불량폐기'), 
							'stockmove'		=> array('in'	=> '창고간 이동',	'out'	=> '창고간 이동'), 
							'warehousing'	=> array('in'	=> '입고',			'out'	=> ''), 
							'carryingout'	=> array('in'	=> '(입고)반출',	'out'	=> ''), 
							'export'		=> array('in'	=> '',				'out'	=> '출고'), 
							'return'		=> array('in'	=> '',				'out'	=> '(출고)반입') );

		if	(!$_GET['sc_date_type'])	$_GET['sc_date_type']	= 'month';
		if	(!$_GET['sc_month_type'])	$_GET['sc_month_type']	= 'month';
		if	(!$_GET['sc_year'])			$_GET['sc_year']		= date('Y');
		if	(!$_GET['sc_month'])		$_GET['sc_month']		= date('n') - 1;
		if	(!$_GET['sc_quater'])		$_GET['sc_quater']		= ceil(date('n') / 3) - 1;
		if	(!$_GET['sc_sdate'])		$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])		$_GET['sc_edate']		= date('Y-m-d');

		// 월별 검색에 대해 날짜 검색으로 변경
		if	($_GET['sc_date_type'] == 'month'){
			$_GET['sc_sdate']	= $_GET['sc_year'];
			$_GET['sc_edate']	= $_GET['sc_year'];
			if	($_GET['sc_month_type'] == 'quater'){
				if		($_GET['sc_quater'] == 'year'){
					$_GET['sc_sdate']	.= '-01-01';
					$_GET['sc_edate']	.= '-12-31';
				}elseif	($_GET['sc_quater'] == 'first_half'){
					$_GET['sc_sdate']	.= '-01-01';
					$_GET['sc_edate']	.= '-06-31';
				}elseif	($_GET['sc_quater'] == 'second_half'){
					$_GET['sc_sdate']	.= '-06-01';
					$_GET['sc_edate']	.= '-12-31';
				}else{
					$sMonth	= 1 + (3 * ($_GET['sc_quater'] - 1));
					$eMonth	= 3 + (3 * ($_GET['sc_quater'] - 1));
					$_GET['sc_sdate']	.= '-' . str_pad($sMonth, 2, '0', STR_PAD_LEFT) . '-01';
					$_GET['sc_edate']	.= '-' . str_pad($eMonth, 2, '0', STR_PAD_LEFT) . '-31';
				}
			}else{
				$_GET['sc_sdate']	.= '-' . str_pad($_GET['sc_month'], 2, '0', STR_PAD_LEFT) . '-01';
				$_GET['sc_edate']	.= '-' . str_pad($_GET['sc_month'], 2, '0', STR_PAD_LEFT) . '-31';
			}
		}

		$fix_out_supply_price	= $_GET['out_supply_price'];
		$sc_all_goods			= $_GET['sc_all_goods'];
		unset($_GET['sc_all_goods']);

		if	($_GET['goods_seq'] && $_GET['option_type'] && $_GET['option_seq']){

			// 재고수불부
			unset($sc);
			$sc				= $_GET;
			$ledger_detail	= $this->scmmodel->get_ledger_detail($sc);
			if	(!$ledger_detail && $sc_all_goods){
				$noLedger			= true;				
				$sc['sc_all_goods']	= $sc_all_goods;
				$ledger_detail		= $this->scmmodel->get_ledger_detail($sc);
				$pre_ea				= $ledger_detail[0][$cur_ea_fld];
				$pre_price			= $ledger_detail[0][$cur_supply_price_fld] * $pre_ea;
				$total_in_ea		= '0';
				$total_in_price		= '0';
				$total_out_ea		= '0';
			}else{
				foreach($ledger_detail as $key => $detail){
					// 거래처명 추가
					if	($detail['trader_seq'] > 0){
						unset($sc);
						$sc['trader_seq']		= $detail['trader_seq'];
						$traderData				= $this->scmmodel->get_trader($sc);
						$traderData				= $traderData[0];
						$detail['trader_name']	= $traderData['trader_name'];
					}
					if	($detail['change_kind'] == 'stockmove' && $detail['change_seq'] > 0){
						unset($sc);
						$sc['move_seq']			= $detail['change_seq'];
						$moveData				= $this->scmmodel->get_stock_move($sc);
						$moveData				= $moveData[0];
						if	($_GET['sc_wh_seq'] > 0){
							unset($sc);
							$sc['wh_seq']		= $moveData['out_wh_seq'];
							$outWhData			= $this->scmmodel->get_warehouse($sc);
							$outWhData			= $outWhData[0];
							$outWhName			= $outWhData['wh_name'];
							unset($sc);
							$sc['wh_seq']		= $moveData['in_wh_seq'];
							$inWhData			= $this->scmmodel->get_warehouse($sc);
							$inWhData			= $inWhData[0];
							$inWhName			= $inWhData['wh_name'];

							if		($moveData['move_status'] == '2'){
								$detail['add_change_kind']		= ' (' . $outWhName
																. ' → ' . $inWhName . ')';
							}else{
								// 출고창고 기준
								if		($detail['change_type'] == 'out'){
									$detail['add_change_kind']	= ' (<span class="red">' . $outWhName
																. ' → 이동중</span> → ' . $inWhName . ')';
								}
								// 입고창고 기준
								if		($detail['change_type'] == 'in'){
									$detail['add_change_kind']	= ' (' . $outWhName . ' → '
																. '<span class="red">이동중 → '
																. $inWhName . '</span>)';
								}
							}
						}else{
							if		($moveData['move_status'] == '1'){
								$detail['add_change_kind']	= ' 中';
							}
						}
					}

					$detail['goods_name_title']		= strip_tags($detail['goods_name']);
					$detail['goods_name']			= strip_tags($detail['goods_name']); //htmlspecialchars에서 strip_tags로 전체 통일 20170428
					$detail['in_ea']				= '0';
					$detail['out_ea']				= '0';
					$detail['in_price']				= '0';
					$detail['out_price']			= '0';
					if	($detail['change_type'] == 'out')
						$detail['krw_supply_price']	= $fix_out_supply_price;
					else
						$detail['krw_supply_price']	= $detail['krw_supply_price'];

					$detail[$detail['change_type'] . '_ea']		= $detail['ea'];
					if	($detail['ea'] > 0)
						$detail[$detail['change_type'] . '_price']	= $detail['krw_supply_price'] * $detail['ea'];
					else
						$detail[$detail['change_type'] . '_price']	= $detail['krw_supply_price'] * ($detail['ea'] * -1);

					unset($params);
					$params								= $detail;
					if	( $key == 0 ){
						$goods_name						= $detail['goods_name'];
						$option_name					= $detail['option_name'];
						$goods_code						= $detail['goods_code'];
						$pre_ea							= $detail[$pre_ea_fld];
						$pre_supply_price				= $detail[$pre_supply_price_fld];
						if	($pre_ea > 0)	$pre_price	= $pre_supply_price * $pre_ea;
						else				$pre_price	= $pre_supply_price * ($pre_ea * -1);
						$params['pre_ea']				= $pre_ea;
						$params['pre_supply_price']		= $pre_supply_price;
						$params['pre_price']			= $pre_price;
					}else{
						$params['pre_ea']				= $cur_ea;
						$params['pre_supply_price']		= $cur_supply_price;
						$params['pre_price']			= $cur_price;
					}
					$params['in_price']				= ($detail['in_price']) ? $detail['in_price'] : 0;
					$cal_data						= $this->scmmodel->get_calculate_ledger($params, true);
					$detail['in_ea']				= $cal_data['in_ea'];
					$detail['in_supply_price']		= $cal_data['in_supply_price'];
					$detail['in_price']				= $cal_data['in_price'];
					$detail['out_ea']				= $cal_data['out_ea'];
					$detail['out_supply_price']		= $cal_data['out_supply_price'];
					$detail['out_price']			= $cal_data['out_price'];
					$detail['cur_ea']				= $cal_data['cur_ea'];
					$detail['cur_supply_price']		= $cal_data['cur_supply_price'];
					$detail['cur_price']			= $cal_data['cur_price'];
					$ledger_detail[$key]			= $detail;

					$cur_ea							= $detail['cur_ea'];
					$cur_supply_price				= $detail['cur_supply_price'];
					$cur_price						= $detail['cur_price'];
					$total_in_ea					+= $detail['in_ea'];
					$total_in_price					+= $detail['in_price'];
					$total_out_ea					+= $detail['out_ea'];
					$total_out_price				+= $detail['out_price'];
				}
			}
		}

		unset($params);
		$params['pre_ea']				= $pre_ea;
		$params['pre_price']			= $pre_price;
		$params['in_ea']				= $total_in_ea;
		$params['in_price']				= $total_in_price;
		$params['out_ea']				= $total_out_ea;
		$params['out_price']			= $total_out_price;
		$cal_data						= $this->scmmodel->get_calculate_ledger($params, true);
		$total['pre_ea']				= $cal_data['pre_ea'];
		$total['pre_supply_price']		= $cal_data['pre_supply_price'];
		$total['pre_price']				= $cal_data['pre_price'];
		$total['in_ea']					= $cal_data['in_ea'];
		$total['in_supply_price']		= $cal_data['in_supply_price'];
		$total['in_price']				= $cal_data['in_price'];
		$total['out_ea']				= $cal_data['out_ea'];
		$total['out_supply_price']		= $cal_data['out_supply_price'];
		$total['out_price']				= $cal_data['out_price'];
		$total['cur_ea']				= $cal_data['cur_ea'];
		$total['cur_supply_price']		= $cal_data['cur_supply_price'];
		$total['cur_price']				= $cal_data['cur_price'];

		$vdate	= array(
			'sc_sdate'=>date('Y/m/d',strtotime($sc['sc_sdate'])),
			'sc_edate'=>date('Y/m/d',strtotime($sc['sc_edate']))
		);
		$this->template->assign(array(
			'warehouseinfo'	=> $warehouseinfo, 
			'actArray'		=> $actArray, 
			'date'			=> $vdate,
			'goods_name'	=> $goods_name,
			'option_name'	=> $option_name,
			'goods_code'	=> $goods_code, 
			'goods_seq'		=> $_GET['goods_seq'],
			'option_type'	=> $_GET['option_type'],
			'option_seq'	=> $_GET['option_seq'],
			'loop'			=> $ledger_detail,
			'total'			=> $total
		));

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}
	########## ↑↑ 재고수불부 ↑↑ ##### ↓↓ END ↓↓ ##########
}

/* End of file scm_manage.php */
/* Location: ./app/controllers/admin/scm_manage.php */