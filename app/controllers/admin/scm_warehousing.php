<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class scm_warehousing extends admin_base {

	public function __construct() {
		parent::__construct();
		$this->load->model('scmmodel');
		if	(!$this->scm_cfg){
			if	($this->scmmodel->scm_cfg)		$this->scm_cfg			= $this->scmmodel->scm_cfg;
			else								$this->scm_cfg			= config_load('scm');
		}
		$this->template->assign(array('service_code' => $this->config_system['service']['code']));
	}

	public function index(){
		redirect("autoorder");
	}

	########## ↑↑ START ↑↑ ##### ↓↓ 발주 ↓↓ ##########

	// 발주 목록
	public function sorder(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$currency_list	= $this->scmmodel->get_currency_list();
		$keyword_type	= array('sc_sorder_code'	=> '발주번호', 
								'sc_goods_seq'		=> '상품번호', 
								'sc_goods_code'		=> '상품코드', 
								'sc_goods_name'		=> '상품명');

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
        if( count($_GET) == 0 ){
            $this->load->model('searchdefaultconfigmodel');
            $data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_warehousing/sorder', '');
            if($data_search_default_str['search_info']){
                parse_str($data_search_default_str['search_info'], $data_search_default);
                $search_date = $this->searchdefaultconfigmodel->get_search_format_date($data_search_default['default_period']);
                $_GET['sc_sdate']    = $search_date['start_date'];
                $_GET['sc_edate']    = $search_date['end_date'];
                foreach($data_search_default as $key => $val){
                    $key = str_replace("default_","",$key);
                    $_GET[$key]        = $val;
                }
            }
        }

		// 기본 검색 조건
		if	(!$_GET['sc_date_fld'])	$_GET['sc_date_fld']	= 'regist';
		if	(!$_GET['sc_sdate'])	$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])	$_GET['sc_edate']		= date('Y-m-d');

		// 발주 목록
		$sc					= $_GET;
		$sc['page']			= ($_GET['page'] > 0) ? $_GET['page'] : '1';
		$sc['perpage']		= '10';
		$sType							= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]		= trim($_GET['keyword']);
			$sc['keyword']	= '';
		}else{
			$sc['keyword']	= trim($_GET['keyword']);
		}
		$listData			= $this->scmmodel->get_sorder_list($sc);
		if	($listData['record']) foreach($listData['record'] as $k => $data){

			// 상품정보
			unset($sc);
			$sc['remain_whs']		= $_GET['remain_whs'];
			$sc['get_type']			= 'summary';
			$sc['sorder_seq']		= $data['sorder_seq'];
			$goodsData				= $this->scmmodel->get_sorder_goods($sc);
			$goodsData				= $goodsData[0];
			$goodsName				= $goodsData['goods_name'];
			if	($goodsData['option_name'])	$goodsName	.= ' / ' . $goodsData['option_name'];
			if	($goodsData['cnt'] > 1)		$goodsName	.= '외 ' . number_format($goodsData['cnt'] - 1) . '종';
			if	($goodsData['tea'] > 0)		$goodsName	.= ' : ' . number_format($goodsData['tea']) . '개';

			// 매입처정보
			unset($trader);
			if	($data['trader_seq'] > 0)
				$trader		= $this->scmmodel->get_trader(array('trader_seq' => $data['trader_seq']));

			$data['sorder_goods_name']		= $goodsName;
			$data['in_total_ea']			= $goodsData['wtea'];
			$data['trader_name']			= $trader[0]['trader_name'];
			$data['currency']				= $currency_list[$data['supply_price_type']];

			$listData['record'][$k]			= $data;
		}

		// 거래처 그룹
		unset($sc);
		$tradersGroup					= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']					= 'trader_name asc ';
		$traders						= $this->scmmodel->get_trader($sc);

		$this->template->assign(array(
			'keyword_title'	=> implode(', ', $keyword_type), 
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders,
			'sorder'		=> $listData['record'], 
			'page'			=> $listData['page'], 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 발주서 등록
	public function sorder_regist(){

		$this->load->model('goodsmodel');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();

		$sorder['sorder_type']		= 'M';
		$sono						= trim($_GET['sono']);
		$sorder['currency']			= 'KRW';
		$sorder['trade_terms']		= 'CIF';
		$sorder['goods_exchange']	= '0';
		$sorder['fi_exchange']		= '0';

		if		($sono > 0){
			$sc['sorder_seq']	= $sono;
			$sorder				= $this->scmmodel->get_sorder_list($sc);
			$sorder				= $sorder[0];
			$goodsData			= $this->scmmodel->get_sorder_goods($sc);
			if	($goodsData) foreach($goodsData as $k => $goods){
				$supply			= $this->scmmodel->get_supply($goods['goods_seq'], $goods['option_type'], $goods['option_seq']);
				$images			= $this->goodsmodel->get_goods_image($goods['goods_seq']);
				$imgData		= ($images[1]) ? $images[1] : $images[2];
				$image			= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];

				// 자동 발주 상품 번호
				if	($goods['aoo_seq'])	$aooSeq	= unserialize(base64_decode($goods['aoo_seq']));
				$goodsData[$k]['aooSeq']				= $aooSeq;
				$goodsData[$k]['aooSeqCnt']				= count($aooSeq);
				$goodsData[$k]['image']					= $image;
				$goodsData[$k]['average_supply_price']	= $supply['supply_price'];
				$goodsData[$k]['stock']					= $supply['stock'];
				$goodsData[$k]['bad_stock']				= $supply['badstock'];
				$goodsData[$k]['safe_stock']			= $supply['safe_stock'];
				$goodsData[$k]['not_stock']				= $goods['ea'] - $goods['whs_ea'] > 0 ? $goods['ea'] - $goods['whs_ea'] : '-';
			}
		}

		// 외환 종류별 설정값 재배열
		$exchanges							= $this->scmmodel->get_exchange_config();

		// 거래처 그룹
		$tradersGroup						= $this->scmmodel->get_trader_group();
		if($sorder['trader_seq'] > 0){
			$_GET['sc_trader']				= $sorder['trader_seq'];
			$tmp_trader						= $this->scmmodel->get_trader(array('trader_seq' => $sorder['trader_seq']));
			$sorder['trader_name']			= $tmp_trader[0]['trader_name'];
			$_GET['sc_trader_group']		= $tmp_trader[0]['trader_group'];
		}
		unset($sc);
		$sc['trader_use']					= 'Y';
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']						= 'trader_name asc ';
		$traders							= $this->scmmodel->get_trader($sc);

		// 창고목록
		unset($sc);
		$sc['orderby']	= 'wh_name asc';
		$warehouses		= $this->scmmodel->get_warehouse($sc);
		if	($warehouses && $sorder['sorder_status'] > 0 && $sorder['in_wh_seq'] > 0){
			foreach($warehouses as $k => $wdata){
				if	($wdata['wh_seq'] == $sorder['in_wh_seq']){
					$sorder['in_wh_name']	= $wdata['wh_name'];
				}
			}
		}

		$this->template->assign(array(
			'sorder'		=> $sorder, 
			'goodsData'		=> $goodsData, 
			'aooSeqArr'		=> $aooSeqArr, 
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders,
			'warehouses'	=> $warehouses, 
			'exchanges'		=> $exchanges, 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 자동 발주 상품 목록
	public function autoorder(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$keyword_type	= array('sc_goods_name'			=> '상품명', 
								'sc_goods_code'			=> '상품코드', 
								'sc_supply_goods_name'	=> '매입상품명');

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
        if( count($_GET) == 0 ){
            $this->load->model('searchdefaultconfigmodel');
            $data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_warehousing/autoorder');
            if($data_search_default_str['search_info']){
                parse_str($data_search_default_str['search_info'], $data_search_default);
                $search_date = $this->searchdefaultconfigmodel->get_search_format_date($data_search_default['default_period']);
                $_GET['sc_sdate']    = $search_date['start_date'];
                $_GET['sc_edate']    = $search_date['end_date'];
                foreach($data_search_default as $key => $val){
                    $key = str_replace("default_","",$key);
                    $_GET[$key]        = $val;
                }
            }
        }

		// 기준일 기본값 세팅
		if	(!$_GET['sc_sdate'])	$_GET['sc_sdate']	= date('Y-m-d');
		if	(!$_GET['sc_edate'])	$_GET['sc_edate']	= date('Y-m-d');

		// 상품 목록
		$sc					= $_GET;
		$sc['page']			= ($_GET['page'] > 0) ? $_GET['page'] : '1';
		$sc['perpage']		= '3000';
		$sType				= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]		= trim($_GET['keyword']);
			$sc['keyword']	= '';
		}else{
			$sc['keyword']	= trim($_GET['keyword']);
		}
		$list				= $this->scmmodel->get_auto_order_goods($sc);
		if	($list['record']) foreach($list['record'] as $l => $data){

			// 주문번호 건수 체크
			$data['order_cnt']		= '0';
			if	(trim($data['order_list'])){
				$orderList			= array_unique(explode(',', trim($data['order_list'])));
				$data['order_cnt']	= count($orderList);
			}

			// 현재 상품 정보 추출
			if	($data['option_type'] == 'suboption')
				$option	= $this->scmmodel->get_suboption($data['goods_seq'], $data['option_seq']);
			else
				$option	= $this->scmmodel->get_option($data['goods_seq'], $data['option_seq']);
			$supply		= $this->scmmodel->get_supply($data['goods_seq'], $data['option_type'], $data['option_seq']);

			$data['sum_supply_price']		= $data['supply_price'] * $data['sum_ea'];
			$data['supply_tax']				= '0';
			if	($data['currency_unit'] == 'KRW' && $data['use_tax'] == 'Y')
				$data['supply_tax']			= $this->scmmodel->calculate_tax_price('KRW', $data['sum_supply_price']);

			// 추가정보 merge
			$data['consumer_price']			= $option['consumer_price'];
			$data['price']					= $option['price'];
			$data['stock']					= $supply['stock'];
			$data['badstock']				= $supply['badstock'];
			$data['safe_stock']				= $supply['safe_stock'];
			$data['total_stock']			= $supply['total_stock'];
			$data['total_badstock']			= $supply['total_badstock'];
			$data['order_link']				= '';
			if	($data['order_cnt'] > 0){
				$data['order_link']			= '<a href="/admin/order/catalog?keyword=' . $data['goods_seq'] . '&date_field=deposit_date&regist_date%5B%5D=' . $_GET['sc_sdate'] . '&regist_date%5B%5D=' . $_GET['sc_edate'] . '" target="order_detail"  style="color: #06c">주문(' . number_format($data['order_cnt']) . ')</a>';
			}
			
			$autoOrder[]					= $data;
		}

		// 창고목록
		unset($sc);
		$sc['orderby']						= 'wh_name asc';
		$warehouses							= $this->scmmodel->get_warehouse($sc);

		// 환율정보 추출
		$exchanges							= $this->scmmodel->get_exchange_config();

		// 거래처 그룹
		unset($sc);
		$tradersGroup						= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']						= 'trader_name asc ';
		$traders							= $this->scmmodel->get_trader($sc);

		//자동 발주 조건
		if	(!$this->scm_cfg)		$this->scm_cfg		= config_load('scm');
		$auto_order_condition = $this->scm_cfg['auto_order_condition'] ? $this->scm_cfg['auto_order_condition'] : 0;

		$this->template->assign(array(
			'autoOrder'				=> $autoOrder, 
			'warehouses'			=> $warehouses,
			'exchanges'				=> $exchanges,
			'keyword_title'			=> implode(', ', $keyword_type), 
			'tradersGroup'			=> $tradersGroup, 
			'traders'				=> $traders, 
			'auto_order_condition'  => $auto_order_condition
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 발주목록 조회
	public function getSorderList($sorder_seq = ''){
		$result			= array('status' => false);
		$sc['sc_sorder_status']	= '1';
		if	($sorder_seq > 0){
			$sc['sorder_seq']	= $sorder_seq;
		}else{
			$sc['remain_whs']		= 'Y';
			$sc['sc_sorder_code']	= trim($_GET['scode']);
			$sc['sc_trader_seq']	= trim($_GET['trader_seq']);
		}
		$sorder		= $this->scmmodel->get_sorder_list($sc);
		if	($sorder){
			foreach($sorder as $k => $data){
				$ord['sorder_seq']	= $data['sorder_seq'];
				$ord['sorder_code']	= $data['sorder_code'];
				$ord['sorder_date']	= $data['sorder_date'];
				$ord['supply_type']	= $data['supply_price_type'];

				unset($sc);
				$sc['sorder_seq']	= $data['sorder_seq'];
				$sc['get_type']		= 'summary';
				$goods				= $this->scmmodel->get_sorder_goods($sc);
				$goods				= $goods[0];
				$ord['goods_name']	= $goods['goods_name'];
				if	($goods['cnt'] > 1)
					$ord['goods_name']	.= '외 ' . number_format($goods['cnt'] - 1) . '종';
				$ord['goods_name']	.= ' : ' . number_format($goods['tea']) . '개';

				$sorderData[]		= $ord;
			}

			$result['status']	= true;
			$result['data']		= $sorderData;
		}

		return $result;
	}

	// 수정발주 등록
	public function sorder_modify(){
		
		$this->load->model('goodsmodel');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		$sono		= trim($_GET['sono']);
		$sorder		= array();
		if ($sono > 0){
			$sc		= array('sorder_seq' => $sono);
			$sorder	= $this->scmmodel->get_sorder_list($sc);
			$sorder	= $sorder[0];
			$goodsData			= $this->scmmodel->get_sorder_goods($sc);
			if	($goodsData) foreach($goodsData as $k => $goods){
				$supply			= $this->scmmodel->get_supply($goods['goods_seq'], $goods['option_type'], $goods['option_seq']);
				$images			= $this->goodsmodel->get_goods_image($goods['goods_seq']);
				$imgData		= ($images[1]) ? $images[1] : $images[2];
				$image			= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];

				// 자동 발주 상품 번호
				if	($goods['aoo_seq'])	$aooSeq	= unserialize(base64_decode($goods['aoo_seq']));
				$goodsData[$k]['aooSeq']				= $aooSeq;
				$goodsData[$k]['aooSeqCnt']				= count($aooSeq);
				$goodsData[$k]['image']					= $image;
				$goodsData[$k]['average_supply_price']	= $supply['supply_price'];
				$goodsData[$k]['stock']					= $supply['stock'];
				$goodsData[$k]['bad_stock']				= $supply['badstock'];
				$goodsData[$k]['safe_stock']			= $supply['safe_stock'];
				$goodsData[$k]['not_stock']				= $goods['ea'] - $goods['whs_ea'] > 0 ? $goods['ea'] - $goods['whs_ea'] : '-';

				$sorder['in_total_ea']					+= $goods['whs_ea'];
			}
		}

		// 외환 종류별 설정값 재배열
		$exchanges							= $this->scmmodel->get_exchange_config();

		// 거래처 그룹
		$tradersGroup						= $this->scmmodel->get_trader_group();
		if($sorder['trader_seq'] > 0){
			$_GET['sc_trader']				= $sorder['trader_seq'];
			$tmp_trader						= $this->scmmodel->get_trader(array('trader_seq' => $sorder['trader_seq']));
			$sorder['trader_name']			= $tmp_trader[0]['trader_name'];
			$_GET['sc_trader_group']		= $tmp_trader[0]['trader_group'];
		}
		unset($sc);
		$sc['trader_use']					= 'Y';
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']						= 'trader_name asc ';
		$traders							= $this->scmmodel->get_trader($sc);

		// 창고목록
		unset($sc);
		$sc['orderby']	= 'wh_name asc';
		$warehouses		= $this->scmmodel->get_warehouse($sc);
		if	($warehouses && $sorder['sorder_status'] > 0 && $sorder['in_wh_seq'] > 0){
			foreach($warehouses as $k => $wdata){
				if	($wdata['wh_seq'] == $sorder['in_wh_seq']){
					$sorder['in_wh_name']	= $wdata['wh_name'];
				}
			}
		}

		$this->template->assign(array(
			'sorder'		=> $sorder, 
			'goodsData'		=> $goodsData, 
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders,
			'warehouses'	=> $warehouses, 
			'exchanges'		=> $exchanges, 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 발주 ↑↑ ##### ↓↓ 입고 ↓↓ ##########

	// 입고 목록
	public function warehousing(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$currency_list	= $this->scmmodel->get_currency_list();
		$keyword_type	= array('sc_whs_seq'		=> '입고번호', 
								'sc_whs_code'		=> '입고코드', 
								'sc_goods_seq'		=> '상품번호', 
								'sc_goods_code'		=> '상품코드', 
								'sc_goods_name'		=> '상품명');

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
        if( count($_GET) == 0 ){
            $this->load->model('searchdefaultconfigmodel');
            $data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_warehousing/warehousing');
            if($data_search_default_str['search_info']){
                parse_str($data_search_default_str['search_info'], $data_search_default);
                $search_date = $this->searchdefaultconfigmodel->get_search_format_date($data_search_default['default_period']);
                $_GET['sc_sdate']    = $search_date['start_date'];
                $_GET['sc_edate']    = $search_date['end_date'];
                foreach($data_search_default as $key => $val){
                    $key = str_replace("default_","",$key);
                    $_GET[$key]        = $val;
                }
            }
        }

		// 기준일 기본값 세팅
		if	(!$_GET['sc_date_fld'])	$_GET['sc_date_fld']	= 'regist';
		if	(!$_GET['sc_sdate'])	$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])	$_GET['sc_edate']		= date('Y-m-d');

		// 입고 목록
		$sc					= $_GET;
		if	($sc['sc_date_fld'] == 'complete'){
			$sc['sc_comp_sdate']	= $sc['sc_sdate'];
			$sc['sc_comp_edate']	= $sc['sc_edate'];
			unset($sc['sc_sdate'], $sc['sc_edate']);
		}
		$sc['page']			= ($_GET['page'] > 0) ? $_GET['page'] : '1';
		$sc['perpage']		= '10';
		$sType				= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]		= trim($_GET['keyword']);
			$sc['keyword']	= '';
		}else{
			$sc['keyword']	= trim($_GET['keyword']);
		}
		$listData			= $this->scmmodel->get_warehousing_list($sc);
		if	($listData['record']) foreach($listData['record'] as $k => $data){

			// 상품정보
			unset($sc);
			$sc['whs_seq']			= $data['whs_seq'];
			$goodsData				= $this->scmmodel->get_warehousing_goods($sc);
			$goodsDataFirst			= $goodsData[0];
			$goodsName				= $goodsDataFirst['goods_name'];
			if	($goodsDataFirst['option_name'])	$goodsName	.= ' / ' . $goodsDataFirst['option_name'];
			if	(count($goodsData) > 1)		$goodsName	.= ' 외 ' . number_format(count($goodsData) - 1) . '종';

			// 매입처정보
			unset($trader);
			if	($data['trader_seq'] > 0)
				$trader		= $this->scmmodel->get_trader(array('trader_seq' => $data['trader_seq']));
			// 창고정보
			unset($warehouse);
			if	($data['wh_seq'] > 0)
				$warehouse	= $this->scmmodel->get_warehouse(array('wh_seq' => $data['wh_seq']));

			$data['whs_goods_name']	= $goodsName;
			$data['trader_name']	= $trader[0]['trader_name'];
			$data['wh_name']		= $warehouse[0]['wh_name'];
			$data['currency']		= $currency_list[$data['supply_price_type']];

			$listData['record'][$k]	= $data;
		}

		// 창고목록
		unset($sc);
		$sc['orderby']				= 'wh_name asc';
		$warehouses					= $this->scmmodel->get_warehouse($sc);

		// 거래처 그룹
		unset($sc);
		$tradersGroup				= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']				= 'trader_name asc ';
		$traders					= $this->scmmodel->get_trader($sc);

		$this->template->assign(array(
			'keyword_title'	=> implode(', ', $keyword_type), 
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders,
			'whs'			=> $listData['record'], 
			'warehouse'		=> $warehouse,
			'page'			=> $listData['page']
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 입고 등록
	public function warehousing_regist(){

		$this->load->model('goodsmodel');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		// 외환 종류별 설정값 재배열
		$currency_list	= $this->scmmodel->get_currency_list();

		if	($_GET['except'])	$whs['whs_type']	= 'E';
		else					$whs['whs_type']	= 'M';
		$whsno										= trim($_GET['whsno']);
		$whs['currency']							= 'KRW';
		$whs['trade_terms']							= 'CIF';
		$whs['goods_exchange']						= '0';
		$whs['fi_exchange']							= '0';
		if	($whsno > 0){
			unset($sc);
			$sc['whs_seq']					= $whsno;
			$whs							= $this->scmmodel->get_warehousing_list($sc);
			$whs							= $whs[0];
			$goodsDataRecord				= $this->scmmodel->get_warehousing_goods($sc);
			if	($goodsDataRecord) foreach($goodsDataRecord as $k => $goods){
				// 현재 재고 정보 추출
				unset($sc);
				$sc['wh_seq']				= $whs['wh_seq'];
				$sc['goods_seq']			= $goods['goods_seq'];
				$sc['option_type']			= $goods['option_type'];
				$sc['option_seq']			= $goods['option_seq'];
				$org_whinfo					= $this->scmmodel->get_location_stock($sc);
				$goods['location_ea']		= $org_whinfo[0]['ea'];
				$goods['location_badea']	= $org_whinfo[0]['bad_ea'];

				if	($whs['sorder_seq'] > 0){
					unset($sc);
					$sc['sorder_seq']		= $whs['sorder_seq'];
					$sc['goods_seq']		= $goods['goods_seq'];
					$sc['option_type']		= $goods['option_type'];
					$sc['option_seq']		= $goods['option_seq'];
					$sorder_goods			= $this->scmmodel->get_sorder_goods($sc);
					$goods['whs_ea']		= $sorder_goods[0]['whs_ea'];
				}
				$images						= $this->goodsmodel->get_goods_image($goods['goods_seq']);
				$imgData					= ($images[1]) ? $images[1] : $images[2];
				$goods['image']				= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];

				$goodsData[]				= $goods;
			}
		}

		// 외환 종류별 설정값 재배열
		$exchanges							= $this->scmmodel->get_exchange_config();

		// 거래처 그룹
		$tradersGroup						= $this->scmmodel->get_trader_group();
		if($whs['trader_seq'] > 0){
			$_GET['sc_trader']				= $whs['trader_seq'];
			$tmp_trader						= $this->scmmodel->get_trader(array('trader_seq' => $whs['trader_seq']));
			$whs['trader_name']				= $tmp_trader[0]['trader_name'];
			$_GET['sc_trader_group']		= $tmp_trader[0]['trader_group'];
		}
		unset($sc);
		$sc['trader_use']					= 'Y';
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']						= 'trader_name asc ';
		$traders							= $this->scmmodel->get_trader($sc);

		// 창고목록
		unset($sc);
		$sc['orderby']	= 'wh_name asc';
		$warehouses		= $this->scmmodel->get_warehouse($sc);
		if	($warehouses && $whs['whs_status'] > 0 && $whs['wh_seq'] > 0){
			foreach($warehouses as $k => $wdata){
				if	($wdata['wh_seq'] == $whs['wh_seq']){
					$whs['wh_name']	= $wdata['wh_name'];
				}
			}
		}

		$this->template->assign(array(
			'whs'			=> $whs, 
			'goodsData'		=> $goodsData, 
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders,
			'warehouses'	=> $warehouses, 
			'exchanges'		=> $exchanges, 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	########## ↑↑ 입고 ↑↑ ##### ↓↓ 반출 ↓↓ ##########

	// 반출 목록
	public function carryingout(){
		
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$currency_list	= $this->scmmodel->get_currency_list();
		$keyword_type	= array('sc_cro_code'		=> '반출번호', 
								'sc_goods_seq'		=> '상품번호', 
								'sc_goods_code'		=> '상품코드', 
								'sc_goods_name'		=> '상품명');

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
        if( count($_GET) == 0 ){
            $this->load->model('searchdefaultconfigmodel');
            $data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_warehousing/carryingout');
            if($data_search_default_str['search_info']){
                parse_str($data_search_default_str['search_info'], $data_search_default);
                $search_date = $this->searchdefaultconfigmodel->get_search_format_date($data_search_default['default_period']);
                $_GET['sc_sdate']    = $search_date['start_date'];
                $_GET['sc_edate']    = $search_date['end_date'];
                foreach($data_search_default as $key => $val){
                    $key = str_replace("default_","",$key);
                    $_GET[$key]        = $val;
                }
            }
        }

		// 기준일 기본값 세팅
		if	(!$_GET['sc_date_fld'])	$_GET['sc_date_fld']	= 'regist';
		if	(!$_GET['sc_sdate'])	$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])	$_GET['sc_edate']		= date('Y-m-d');

		// 반출 목록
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
		$listData			= $this->scmmodel->get_carryingout_list($sc);
		if	($listData['record']) foreach($listData['record'] as $k => $data){

			// 상품정보
			unset($sc);
			$sc['get_type']			= 'summary';
			$sc['cro_seq']			= $data['cro_seq'];
			$goodsData				= $this->scmmodel->get_carryingout_goods($sc);
			$goodsData				= $goodsData[0];
			$goodsName				= $goodsData['goods_name'];
			if	($goodsData['option_name'])	$goodsName	.= ' / ' . $goodsData['option_name'];
			if	($goodsData['cnt'] > 1)		$goodsName	.= '외 ' . number_format($goodsData['cnt'] - 1) . '종';

			// 매입처정보
			unset($trader);
			if	($data['trader_seq'] > 0)
				$trader		= $this->scmmodel->get_trader(array('trader_seq' => $data['trader_seq']));
			// 창고정보
			unset($warehouse);
			if	($data['wh_seq'] > 0)
				$warehouse	= $this->scmmodel->get_warehouse(array('wh_seq' => $data['wh_seq']));

			$data['cro_goods_name']		= $goodsName;
			$data['trader_name']		= $trader[0]['trader_name'];
			$data['wh_name']			= $warehouse[0]['wh_name'];
			$data['currency']			= $currency_list[$data['supply_price_type']];
			$tmp_date					= date_create($data['complete_date']);
			$data['complete_date_str']	= date_format($tmp_date, 'Y-m-d');

			$listData['record'][$k]	= $data;
		}

		// 창고목록
		unset($sc);
		$sc['orderby']					= 'wh_name asc';
		$warehouses						= $this->scmmodel->get_warehouse($sc);

		// 거래처 그룹
		unset($sc);
		$tradersGroup				= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']				= 'trader_name asc ';
		$traders					= $this->scmmodel->get_trader($sc);

		$this->template->assign(array(
			'keyword_title'	=> implode(', ', $keyword_type), 
			'tradersGroup'	=> $tradersGroup, 
			'traders'		=> $traders, 
			'warehouses'	=> $warehouses, 
			'cro'			=> $listData['record'], 
			'page'			=> $listData['page'], 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 반출 상세
	public function carryingout_regist(){

		$this->load->model('goodsmodel');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$exchanges		= $this->scmmodel->get_exchange_config();
		$currency_list	= $this->scmmodel->get_currency_list();

		$crono						= trim($_GET['crono']);
		$cro['currency']			= 'KRW';
		$cro['trade_terms']			= 'CIF';
		$cro['goods_exchange']		= '0';
		$cro['fi_exchange']			= '0';

		if	($crono > 0){
			unset($sc);
			$sc['cro_seq']		= $crono;
			$cro				= $this->scmmodel->get_carryingout_list($sc);
			$cro				= $cro[0];
			$goodsData			= $this->scmmodel->get_carryingout_goods($sc);
			if	($goodsData) foreach($goodsData as $k => $goods){
				// 현재 재고 정보 추출
				unset($sc);
				$sc['wh_seq']				= $cro['wh_seq'];
				$sc['goods_seq']			= $goods['goods_seq'];
				$sc['option_type']			= $goods['option_type'];
				$sc['option_seq']			= $goods['option_seq'];
				$org_whinfo					= $this->scmmodel->get_location_stock($sc);
				$goods['location_ea']		= $org_whinfo[0]['ea'];
				$goods['location_badea']	= $org_whinfo[0]['bad_ea'];

				$images				= $this->goodsmodel->get_goods_image($goods['goods_seq']);
				$imgData			= ($images[1]) ? $images[1] : $images[2];
				$goods['image']		= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];

				$croGoods[]			= $goods;
			}
		}

		// 외환 종류별 설정값 재배열
		$exchanges							= $this->scmmodel->get_exchange_config();

		// 거래처 그룹
		$tradersGroup						= $this->scmmodel->get_trader_group();
		if($cro['trader_seq'] > 0){
			$_GET['sc_trader']				= $cro['trader_seq'];
			$tmp_trader						= $this->scmmodel->get_trader(array('trader_seq' => $cro['trader_seq']));
			$cro['trader_name']				= $tmp_trader[0]['trader_name'];
			$_GET['sc_trader_group']		= $tmp_trader[0]['trader_group'];
		}
		unset($sc);
		$sc['trader_use']					= 'Y';
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']						= 'trader_name asc ';
		$traders							= $this->scmmodel->get_trader($sc);

		// 창고목록
		unset($sc);
		$sc['orderby']	= 'wh_name asc';
		$warehouses		= $this->scmmodel->get_warehouse($sc);

		$this->template->assign(array(
			'cro'			=> $cro, 
			'goodsData'		=> $croGoods, 
			'tradersGroup'	=> $tradersGroup, 
			'traders'		=> $traders, 
			'warehouses'	=> $warehouses, 
			'exchanges'		=> $exchanges, 
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}


	########## ↑↑ 반출 ↑↑ ##### ↓↓ 발주입고현황 ↓↓ ##########

	// 발주입고현황
	public function sordwhs(){
		$this->admin_menu();
		$this->tempate_modules();

		$currency_list	= $this->scmmodel->get_currency_list();
		$keyword_type		= array(	'goods_name'	=> '상품명',
										'goods_code'	=> '상품코드',
										'goods_seq'		=> '상품번호',
										'option_name'	=> '옵션명'		);
		if	(!$_GET['sc_month'])	$_GET['sc_month']		= date('n');
		if	(!$_GET['sc_currency'])	$_GET['sc_currency']	= 'KRW';

		$sc					= $_GET;
		$sc['page']			= ($_GET['page'])		? $_GET['page']		: 1;
		$sc['perpage']		= ($_GET['perpage'])	? $_GET['perpage']	: 10;
		$sType				= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if($sType){
			$sc['src_key']	= $sType;
			$sc['keyword']	= trim($_GET['keyword']);
		}else{
			$sc['keyword']	= trim($_GET['keyword']);
		}

		// 전체 소계 추출
		$sc['sql_type']		= 'total';
		$total		= $this->scmmodel->get_sorder($sc);

		// 발주 내역 추출
		$sc['sql_type']		= 'order';
		$res		= $this->scmmodel->get_sorder($sc);

		// 입고 조정 및 입고 추출
		if	($res['page']['totalcount'] > 0){
			$sc['sql_type']			= 'whs';
			foreach($res['record'] as $data){
				$sc['goods_seq']	= $data['goods_seq'];
				$sc['option_type']	= $data['option_type'];
				$sc['option_seq']	= $data['option_seq'];
				$whsRes				= $this->scmmodel->get_sorder($sc);
				$data['whs']		= $whsRes[0];

				$loop[]				= $data;
			}
		}

		$this->template->assign(array(
			'currency_list'	=> $currency_list, 
			'keyword_title'	=> implode(', ', $keyword_type),
			'loop'			=> $loop,
			'total'			=> $total,
			'page'			=> $res['page']

		));
		$filePath = $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 발주입고현황 페이징
	public function sordwhs_pagin(){
		$this->admin_menu();
		$this->tempate_modules();

		parse_str($_POST['queryString']);

		$keyword_type		= array(	'goods_name'	=> '상품명',
										'goods_code'	=> '상품코드',
										'goods_seq'		=> '상품번호',
										'option_name'	=> '옵션명'		);
		if	(!$_POST['sc_year'])		$_POST['sc_year']		= date('Y');
		if	(!$_POST['sc_month'])		$_POST['sc_month']		= date('n');
		if	(!$_POST['sc_currency'])	$_GET['sc_currency']	= 'KRW';

		$sc['page']			= ($_POST['npage'])		? $_POST['npage']	: 1;
		$sc['perpage']		= ($_POST['nnum'])		? $_POST['nnum']	: 10;
		$sc['sc_year']		= $_POST['sc_year'];
		$sc['sc_month']		= $_POST['sc_month'];
		$sType				= array_search(trim($keyword_sType), $keyword_type);
		if($sType){
			$sc['src_key']	= $sType;
			$sc['keyword']	= trim($keyword);
		}else{
			$sc['keyword']	= trim($keyword);
		}

		// 발주 내역 추출
		$sc['sql_type']		= 'order';
		$res		= $this->scmmodel->get_sorder($sc);

		// 입고 조정 및 입고 추출
		if	($res['page']['totalcount'] > 0){
			$sc['sql_type']			= 'whs';
			foreach($res['record'] as $data){
				$sc['goods_seq']	= $data['goods_seq'];
				$sc['option_type']	= $data['option_type'];
				$sc['option_seq']	= $data['option_seq'];
				$whsRes				= $this->scmmodel->get_sorder($sc);
				$data['whs']		= $whsRes[0];

				$loop[]				= $data;
			}
		}

		$this->template->assign(array('loop' => $loop));
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	########## ↑↑ 발주입고현황 ↑↑ ##### ↓↓ 발주대비입고 ↓↓ ##########

	// 발주대비 입고현황
	public function sordforwhs(){
		$this->admin_menu();
		$this->tempate_modules();

		$currency_list	= $this->scmmodel->get_currency_list();

		// Default Setting
		if	(!$_GET['sc_year'])		$_GET['sc_year']		= date('Y');
		if	(!$_GET['sc_month'])	$_GET['sc_month']		= date('n');
		if	(!$_GET['sc_currency'])	$_GET['sc_currency']	= 'KRW';

		$sc						= $_GET;
		$sc['page']				= ($_GET['npage'])			? $_GET['npage']		: 1;
		$sc['perpage']			= ($_GET['nnum'])			? $_GET['nnum']			: 20;
		$sc['whs_type']			= ($_GET['whs_type'])		? $_GET['whs_type']		: 'Y';

		// 발주 내역 추출
		$sc['sql_type']			= 'order';
		$sorder					= $this->scmmodel->get_sorder_statgoods($sc);

		// 입고 추출
		if($sorder['page']['totalcount']>0){
			$pre_sorder_seq = array();
			foreach($sorder['record'] as $data){
				// 입고 정보 추출
				unset($sc);
				$sc['sc_year']											= $_GET['sc_year'];
				$sc['sc_month']											= $_GET['sc_month'];
				$sc['sc_currency']										= $_GET['sc_currency'];
				$sc['whs_type']											= $_GET['whs_type'];
				$sc['sorder_seq']										= $data['sorder_seq'];
				$sc['goods_seq']										= $data['goods_seq'];
				$sc['option_type']										= $data['option_type'];
				$sc['option_seq']										= $data['option_seq'];
				$whs													= $this->scmmodel->get_sorder_goods_whs($sc);
				$whs													= $whs[0];
				$data['whs']											= $whs;

				$loop[$data['sorder_seq']]['data'][]					= $data;

				// 발주별 소계
				$loop[$data['sorder_seq']]['order']['ea']				+= $data['ea'];
				$loop[$data['sorder_seq']]['order']['supply_price']		+= $data['supply_price'];
				$loop[$data['sorder_seq']]['order']['goods_price']		+= $data['goods_price'];
				$loop[$data['sorder_seq']]['order']['freight_price']	+= $data['freight_price'];
				$loop[$data['sorder_seq']]['order']['insurance_price']	+= $data['insurance_price'];
				$loop[$data['sorder_seq']]['order']['cif_price']		+= $data['cif_price'];
				$loop[$data['sorder_seq']]['order']['duty_price']		+= $data['duty_price'];
				$loop[$data['sorder_seq']]['order']['accessorial_price']+= $data['accessorial_price'];
				$loop[$data['sorder_seq']]['order']['krw_supply_price']	+= $data['krw_supply_price'];
				$loop[$data['sorder_seq']]['order']['supply_tax']		+= $data['supply_tax'];
				$loop[$data['sorder_seq']]['whs']['ea']					+= $whs['ea'];
				$loop[$data['sorder_seq']]['whs']['supply_price']		+= $whs['supply_price'];
				$loop[$data['sorder_seq']]['whs']['goods_price']		+= $whs['goods_price'];
				$loop[$data['sorder_seq']]['whs']['freight_price']		+= $whs['freight_price'];
				$loop[$data['sorder_seq']]['whs']['insurance_price']	+= $whs['insurance_price'];
				$loop[$data['sorder_seq']]['whs']['cif_price']			+= $whs['cif_price'];
				$loop[$data['sorder_seq']]['whs']['duty_price']			+= $whs['duty_price'];
				$loop[$data['sorder_seq']]['whs']['accessorial_price']	+= $whs['accessorial_price'];
				$loop[$data['sorder_seq']]['whs']['krw_supply_price']	+= $whs['krw_supply_price'];
				$loop[$data['sorder_seq']]['whs']['supply_tax']			+= $whs['supply_tax'];
			}
		}

		// 거래처 그룹
		unset($sc);
		$tradersGroup				= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']				= 'trader_name asc ';
		$traders					= $this->scmmodel->get_trader($sc);

		$this->template->assign(array(
			'loop'			=> $loop,
			'page'			=> $res['page'], 
			'tradersGroup'	=> $tradersGroup, 
			'traders'		=> $traders, 
			'currency_list'	=> $currency_list, 
		));
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	// 발주대비 입고현황 페이징
	public function sordforwhs_pagin(){
		$this->admin_menu();
		$this->tempate_modules();

		// Default Setting
		$queryString	= explode('&', trim($_POST['queryString']));
		foreach($queryString as $val){
			$params				= explode('=', $val);
			$_POST[$params[0]] = $params[1];
		}
		if	(!$_POST['npage'])			$_POST['npage']			= '1';
		if	(!$_POST['nnum'])			$_POST['nnum']			= '20';
		if	(!$_POST['whs_type'])		$_POST['whs_type']		= 'Y';
		if	(!$_POST['sc_year'])		$_POST['sc_year']		= date('Y');
		if	(!$_POST['sc_month'])		$_POST['sc_month']		= date('n');
		if	(!$_POST['sc_currency'])	$_POST['sc_currency']	= 'KRW';

		$sc						= $_POST;
		$sc['page']				= $_POST['npage'];
		$sc['perpage']			= $_POST['nnum'];
		$sc['sc_year']			= $_POST['sc_year'];
		$sc['sc_month']			= $_POST['sc_month'];
		$sc['sc_currency']		= $_POST['sc_currency'];
		$sc['whs_type']			= $_POST['whs_type'];
		$sc['trader_type']		= $_POST['trader_type'];

		// 발주 내역 추출
		$sc['sql_type']			= 'order';
		$sorder					= $this->scmmodel->get_sorder_statgoods($sc);

		// 입고 추출
		if($sorder['page']['totalcount']>0){
			$pre_sorder_seq = array();
			foreach($sorder['record'] as $data){
				// 입고 정보 추출
				unset($sc);
				$sc['sc_year']											= $_GET['sc_year'];
				$sc['sc_month']											= $_GET['sc_month'];
				$sc['sc_currency']										= $_GET['sc_currency'];
				$sc['whs_type']											= $_GET['whs_type'];
				$sc['sorder_seq']										= $data['sorder_seq'];
				$sc['goods_seq']										= $data['goods_seq'];
				$sc['option_type']										= $data['option_type'];
				$sc['option_seq']										= $data['option_seq'];
				$whs													= $this->scmmodel->get_sorder_goods_whs($sc);
				$whs													= $whs[0];
				$data['whs']											= $whs;

				$loop[$data['sorder_seq']]['data'][]					= $data;

				// 발주별 소계
				$loop[$data['sorder_seq']]['order']['ea']				+= $data['ea'];
				$loop[$data['sorder_seq']]['order']['supply_price']		+= $data['supply_price'];
				$loop[$data['sorder_seq']]['order']['goods_price']		+= $data['goods_price'];
				$loop[$data['sorder_seq']]['order']['freight_price']	+= $data['freight_price'];
				$loop[$data['sorder_seq']]['order']['insurance_price']	+= $data['insurance_price'];
				$loop[$data['sorder_seq']]['order']['cif_price']		+= $data['cif_price'];
				$loop[$data['sorder_seq']]['order']['duty_price']		+= $data['duty_price'];
				$loop[$data['sorder_seq']]['order']['accessorial_price']+= $data['accessorial_price'];
				$loop[$data['sorder_seq']]['order']['krw_supply_price']	+= $data['krw_supply_price'];
				$loop[$data['sorder_seq']]['order']['supply_tax']		+= $data['supply_tax'];
				$loop[$data['sorder_seq']]['whs']['ea']					+= $whs['ea'];
				$loop[$data['sorder_seq']]['whs']['supply_price']		+= $whs['supply_price'];
				$loop[$data['sorder_seq']]['whs']['goods_price']		+= $whs['goods_price'];
				$loop[$data['sorder_seq']]['whs']['freight_price']		+= $whs['freight_price'];
				$loop[$data['sorder_seq']]['whs']['insurance_price']	+= $whs['insurance_price'];
				$loop[$data['sorder_seq']]['whs']['cif_price']			+= $whs['cif_price'];
				$loop[$data['sorder_seq']]['whs']['duty_price']			+= $whs['duty_price'];
				$loop[$data['sorder_seq']]['whs']['accessorial_price']	+= $whs['accessorial_price'];
				$loop[$data['sorder_seq']]['whs']['krw_supply_price']	+= $whs['krw_supply_price'];
				$loop[$data['sorder_seq']]['whs']['supply_tax']			+= $whs['supply_tax'];
			}
		}

		$this->template->assign(array(
			'loop'	=> $loop,
			'page'	=> $res['page']
		));

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	########## ↑↑ 발주대비입고 ↑↑ ##### ↓↓ 거래처별 정산 ↓↓ ##########

	// 거래처별 정산 목록
	public function traderaccount(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path				= $this->template_path();

		// 검색조건이 없을 경우 기본 세팅 검색조건을 가져옵니다.
        if( count($_GET) == 0 ){
            $this->load->model('searchdefaultconfigmodel');
            $data_search_default_str = $this->searchdefaultconfigmodel->get_search_default_config('admin/scm_warehousing/traderaccount');
            if($data_search_default_str['search_info']){
                parse_str($data_search_default_str['search_info'], $data_search_default);
                $search_date = $this->searchdefaultconfigmodel->get_search_format_date($data_search_default['default_period']);
                $_GET['sc_sdate']    = $search_date['start_date'];
                $_GET['sc_edate']    = $search_date['end_date'];
                foreach($data_search_default as $key => $val){
                    $key = str_replace("default_","",$key);
                    $_GET[$key]        = $val;
                }
            }
        }

		if	(!$_GET['date_selected'])	$_GET['date_selected']	= 'today';
		if	(!$_GET['sc_sdate'])		$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])		$_GET['sc_edate']		= date('Y-m-d');
		if	(!$_GET['orderby'])			$_GET['orderby']		= 'trader_name';

		unset($sc);
		$sc['sc_sdate']				= $_GET['sc_sdate'];
		$sc['sc_edate']				= $_GET['sc_edate'];
		$sc['sc_trader']			= $_GET['sc_trader'];
		$sc['groupby']				= 'sta.trader_seq';
		$sc['orderby']				= $_GET['orderby'];
		$account					= $this->scmmodel->get_traderaccount_list($sc);
		if	($account) foreach($account as $k => $act){
			$total[$act['currency_unit']]['carriedover']	+= $act['carriedover'];
			$total[$act['currency_unit']]['in_price']		+= $act['act_in_price'];
			$total[$act['currency_unit']]['out_price']		+= $act['act_out_price'];
			$total[$act['currency_unit']]['balance']		+= $act['balance'];
		}

		// 거래처 그룹
		$tradersGroup					= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader'] > 0){
			// 선택된 거래처정보 추출
			unset($sc);
			$sc['trader_seq']			= $_GET['sc_trader'];
			$trader						= $this->scmmodel->get_trader($sc);
			$_GET['sc_trader_group']	= $trader[0]['trader_group'];
		}
		// 그룹하위의 거래처 추출
		unset($sc);
		$sc['trader_group']				= $_GET['sc_trader_group'];
		$childTrader					= $this->scmmodel->get_trader($sc);

		$this->template->assign(array(
			'account'		=> $account,
			'tradersGroup'	=> $tradersGroup,
			'total'			=> $total, 
			'childTrader'	=> $childTrader, 
		));
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	// 거래명세서 인쇄
	public function traderaccount_print(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path				= $this->template_path();
		if	(!$_GET['list_type'])		$_GET['list_type']		= 'all';
		if	(!$_GET['date_selected'])	$_GET['date_selected']	= 'today';
		if	(!$_GET['sc_sdate'])		$_GET['sc_sdate']		= date('Y-m-d');
		if	(!$_GET['sc_edate'])		$_GET['sc_edate']		= date('Y-m-d');
		if	(!$_GET['orderby'])			$_GET['orderby']		= 'trader_name';

		if	(!$this->cfg_basic)	$this->cfg_basic	= config_load('basic');

		// 외환 종류별 설정값 재배열
		$exchanges				= $this->scmmodel->get_exchange_config();
		$currency_list			= $this->scmmodel->get_currency_list();

		unset($sc);
		$sc['sc_sdate']			= $_GET['sc_sdate'];
		$sc['sc_edate']			= $_GET['sc_edate'];
		$sc['trader_seq']		= $_GET['sc_trader_seq'] ? $_GET['sc_trader_seq'] : $_GET['sc_trader'];
		$sc['groupby']			= 'sta.trader_seq';
		$sc['orderby']			= $_GET['orderby'];
		$traderList				= $this->scmmodel->get_traderaccount_list($sc);
		if	($traderList) foreach($traderList as $k => $trader){
			unset($sc, $actList);
			$sc['sc_sdate']			= $_GET['sc_sdate'];
			$sc['sc_edate']			= $_GET['sc_edate'];
			$sc['sc_trader']		= $trader['trader_seq'];
			$actList				= $this->scmmodel->get_traderaccount_detail($sc);
			// 하위 상품 정보를 추출
			if	($_GET['list_type'] == 'all'){
				if	($actList) foreach($actList as $a => $act){
					unset($sc, $goodsData);
					if		($act['act_type'] == 'warehousing'){
						$sc['whs_seq']				= $act['act_fkey'];
						$whs						= $this->scmmodel->get_warehousing_list($sc);
						$goodsData					= $this->scmmodel->get_warehousing_goods($sc);
						$actList[$a]['trade_terms']	= $whs[0]['trade_terms'];
					}elseif	($act['act_type'] == 'carryingout'){
						$sc['cro_seq']				= $act['act_fkey'];
						$cro						= $this->scmmodel->get_carryingout_list($sc);
						$goodsData					= $this->scmmodel->get_carryingout_goods($sc);
						$actList[$a]['trade_terms']	= $cro[0]['trade_terms'];
					}
					$actList[$a]['goodsData']		= $goodsData;
				}
			}
			$traderList[$k]['actList']	= $actList;
		}

		// 거래처 그룹
		unset($sc);
		$tradersGroup				= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']				= 'trader_name asc ';
		$traders					= $this->scmmodel->get_trader($sc);

		$this->template->assign(array(
			'traderList'	=> $traderList,
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders, 
			'cfg_basic'		=> $this->cfg_basic,
			'exchanges'		=> $exchanges, 
			'currency_list'	=> $currency_list, 
		));
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	// 지급 등록
	public function traderaccount_add(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path				= $this->template_path();

		// 외환 종류별 설정값 재배열
		$exchanges				= $this->scmmodel->get_exchange_config();
		$currency_list			= $this->scmmodel->get_currency_list();

		// 거래처 그룹
		unset($sc);
		$tradersGroup				= $this->scmmodel->get_trader_group();
		if	($_GET['sc_trader_group'])	$sc['trader_group']	= $_GET['sc_trader_group'];
		$sc['orderby']				= 'trader_name asc ';
		$tmp_traders				= $this->scmmodel->get_trader($sc);
		foreach($tmp_traders as $data){
			unset($sc);
			$sc['sc_trader']		= $data['trader_seq'];
			$sc['orderby']			= 'acdt_seq desc';
			$sc['limit']			= 1;
			$account				= $this->scmmodel->get_traderaccount_detail($sc);
			$data['account']		= $account[0]['act_balance'];

			$traders[]				= $data;
		}

		$this->template->assign(array(
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders, 
			'exchanges'		=> $exchanges, 
			'currency_list'	=> $currency_list, 
		));
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	########## ↑↑ 거래처별 정산 ↑↑ ##### ↓↓ END ↓↓ ##########
}

/* End of file scm_warehousing.php */
/* Location: ./app/controllers/admin/scm_warehousing.php */