<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class scm extends admin_base {

	public function __construct() {
		parent::__construct();
		$this->load->model('scmmodel');
		$this->load->helper('scm');
		$this->load->helper('readurl');
		if	(!$this->cfg_scm)		$this->cfg_scm		= config_load('scm');
		if	(!$this->cfg_exchange)	$this->cfg_exchange	= config_load('exchange');

		$this->template->assign(array('service_code' => $this->config_system['service']['code']));
	}

	// 로케이션에 연결된 상품 검색
	public function get_location_goods(){

		// 상품목록
		unset($sc);
		$sc['page']				= ($_GET['page'])		? intval($_GET['page'])		: '1';
		$sc['perpage']			= ($_GET['perpage'])	? intval($_GET['perpage'])	: '10';
		$sc['sc_wh_seq']		= $_GET['src_wh_seq'];
		$sc['sc_location_code']	= $_GET['src_location_code'];
		$sc['sc_goods_name']	= $_GET['src_goods_name'];
		if	($_GET['src_wh_seq'] > 0){
			$sc['orderby']			= 'location_position';
			$sc['sort']				= 'asc';
		}
		$loop					= $this->scmmodel->get_goods_list($sc);
		if	($loop['record']) foreach($loop['record'] as $k => $data){
			// noimage 처리
			if	(!preg_match('/^http/', $data['goods_image'])){
				if	(!file_exists(ROOTPATH . $data['goods_image'])){
					$data['goods_image']	= '';
				}
			}
			$goods[]					= $data;
		}
		$return['data']			= $goods;
		$return['page']			= $loop['page'];

		echo json_encode($return);
	}

	// 로케이션에 연결된 상품 옵션 검색
	public function get_location_goods_option(){
		$return['status']				= false;
		if	($_GET['goods_seq']){
			$return['status']			= true;
			$result						= $this->scmmodel->get_location_goods_for_option($_GET, 'option');
			$return['division_title']	= explode(',', $result[0]['option_title']);
			if	($result) foreach($result as $k => $data){
				if	(!$return['data'][$data['option_seq']])
					$return['data'][$data['option_seq']]				= $data;

				$return['data'][$data['option_seq']]['locdata'][]		= $data;
			}
		}

		echo json_encode($return);
	}

	// 상품명 검색
	public function getGoodsListData(){
		$this->load->model('goodsmodel');

		$sc['limit']				= 10;
		if	(!$_GET['wh_seq'] && $_GET['out_wh_seq'])	$_GET['wh_seq']	= $_GET['out_wh_seq'];
		$sc['src_auto_goods_name']	= trim(addslashes($_GET['keyword']));
		if	($_GET['wh_seq'])		$sc['wh_seq']			= $_GET['wh_seq'];
		if	($_GET['sorder_seq'])	$sc['sorder_seq']		= $_GET['sorder_seq'];
		$result						= $this->scmmodel->search_goods_name($sc);
		if	($result) foreach($result as $k => $data){
			$images					= $this->goodsmodel->get_goods_image($data['goods_seq']);
			$imgData				= ($images[1]) ? $images[1] : $images[2];
			$result[$k]['image']	= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];
			$goods_name_list[]	= $data['goods_name'];
		}

		echo json_encode(array('goods_name_list' => $goods_name_list, 'data' => $result));
	}

	// 옵션명 검색
	public function getOptionListData(){
		if	($_GET['goods_seq']){
			if	(!$_GET['wh_seq'] && $_GET['out_wh_seq'])	$_GET['wh_seq']	= $_GET['out_wh_seq'];
			$sc['limit']			= 10;
			$sc['goods_seq']		= trim($_GET['goods_seq']);
			if	($_GET['wh_seq'])		$sc['wh_seq']			= $_GET['wh_seq'];
			if	($_GET['sorder_seq'])	$sc['sorder_seq']		= $_GET['sorder_seq'];
			if	($_GET['sorder_seq'])	$sc['src_option_name']	= trim(addslashes($_GET['keyword']));
			$result					= $this->scmmodel->search_option_name($sc);
			if	($result) foreach($result as $k => $data){
				if	($data['option_type'] == 'option' && !$data['option_name'])	$data['option_name']	= '기본옵션';

				$this->getLocationInfoToWhSeq($data);
				if	($_GET['trader_seq'] > 0){
					$data['default_sorder_info']	= $this->scmmodel->get_default_sorder_info($data['goods_seq'], $data['option_seq'], $data['option_type']);
				}

				$option_name_list[]		= $data['option_name'];
				$result[$k]				= $data;
			}
		}

		echo json_encode(array('option_name_list' => $option_name_list, 'data' => $result));
	}

	// 재고이동 상품 목록 추출
	public function getMoveGoodsData(){
		$this->load->model('goodsmodel');

		$sc['move_seq']			= trim($_GET['smno']);
		$sc['page']				= trim($_GET['page']);
		$sc['perpage']			= trim($_GET['perpage']);
		$goodsData				= $this->scmmodel->get_stock_move_goods($sc);
		if	($goodsData['record']) foreach($goodsData['record'] as $k => $data){
			$images				= $this->goodsmodel->get_goods_image($data['goods_seq']);
			$imgData			= ($images[1]) ? $images[1] : $images[2];
			$data['image']		= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];
			$goodsResult[]		= $data;
		}

		echo json_encode($goodsResult);
	}

	// 해당 창고의 location 정보 추출
	public function getLocationList(){
		$sc['wh_seq']				= trim($_GET['wh_seq']);
		if	(!trim($_GET['wh_seq']) && trim($_GET['in_wh_seq']))
			$sc['wh_seq']			= trim($_GET['in_wh_seq']);
		$sc['goods_seq']			= trim($_GET['goods_seq']);
		$sc['option_type']			= trim($_GET['option_type']);
		$sc['option_seq']			= trim($_GET['option_seq']);
		$locationData				= $this->scmmodel->get_location_goods($sc);
		if	($locationData[0]['location_position']){
			$code_list[]		= $locationData[0]['location_code'];
			$position_list[]	= $locationData[0]['location_position'];
		}else{
			$sc['list_type']			= true;
			$sc['location_keyword']		= trim($_GET['keyword']);
			$sc['limit']				= 10;
			$location					= $this->scmmodel->get_location($sc);
			if	($location) foreach($location as $k => $data){
				$code_list[]				= $data['location_code'];
				$position_list[]			= $data['location_position'];
			}
		}

		echo json_encode(array('code_list' => $code_list, 'data' => $position_list));
	}

	// 발주서 상품 목록 추출
	public function getSorderGoodsData(){
		$this->load->model('goodsmodel');

		$sc['sorder_seq']		= trim($_GET['sono']);
		$sc['page']				= trim($_GET['page']);
		$sc['perpage']			= trim($_GET['perpage']);
		$goodsData				= $this->scmmodel->get_sorder_goods($sc);
		if	($sc['page'] > 0 && $sc['perpage'] > 0)	$result	= $goodsData['record'];
		else										$result	= $goodsData;

		if	($result) foreach($result as $k => $data){
			$images				= $this->goodsmodel->get_goods_image($data['goods_seq']);
			$imgData			= ($images[1]) ? $images[1] : $images[2];
			$data['image']		= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];

			$this->getLocationInfoToWhSeq($data);
			$goodsResult[]		= $data;
		}
		echo json_encode($goodsResult);
	}

	public function getLocationInfoToWhSeq( &$data ){
		if		($_GET['out_wh_seq']){
			$outLocation					= $this->scmmodel->get_goods_location_data($data['goods_seq'], $data['option_type'], $data['option_seq'], $_GET['out_wh_seq']);
			$data['out_location_ea']		= $outLocation[0]['ea'];
			$data['out_location_badea']		= $outLocation[0]['bad_ea'];
			$data['out_location_code']		= $outLocation[0]['location_code'];
			$data['out_location_position']	= $outLocation[0]['location_position'];
		}
		if	($_GET['in_wh_seq']){
			$inLocation						= $this->scmmodel->get_goods_location_data($data['goods_seq'], $data['option_type'], $data['option_seq'], $_GET['in_wh_seq']);
			$data['in_location_ea']			= $inLocation[0]['ea'];
			$data['in_location_badea']		= $inLocation[0]['bad_ea'];
			$data['in_location_code']		= $inLocation[0]['location_code'];
			$data['in_location_position']	= $inLocation[0]['location_position'];
		}

		// 수량은 out에서 우선
		if		($_GET['out_wh_seq']){
			$data['location_ea']			= $outLocation[0]['ea'];
			$data['location_badea']			= $outLocation[0]['bad_ea'];
		}elseif	($_GET['in_wh_seq']){
			$data['location_ea']			= $inLocation[0]['ea'];
			$data['location_badea']			= $inLocation[0]['bad_ea'];
		}
		// 로케이션은 in에서 우선
		if		($_GET['in_wh_seq']){
			$data['location_code']			= $inLocation[0]['location_code'];
			$data['location_position']		= $inLocation[0]['location_position'];
		}elseif	($_GET['out_wh_seq']){
			$data['location_code']			= $outLocation[0]['location_code'];
			$data['location_position']		= $outLocation[0]['location_position'];
		}
	}

	// 발주목록 조회
	public function getAjaxSorderList($sorder_seq = ''){
		//2016.07.20 페이징 기능 추가 pjw (페이징 변수 추가)
		$sc						= array();
		$sc['page']				= (!empty($_GET['page'])) ?		intval($_GET['page']):'1';
		$sc['perpage']			= $_GET['perpage'] ? $_GET['perpage'] : 10;
		$sc['pagingType']		= 'script';
		$sc['script']			= 'searchSorderList';

		$result			= array('status' => false);
		$sc['sc_sorder_status']	= '1';
		$sc['remain_whs']		= 'Y';
		if	($sorder_seq > 0){
			$sc['sorder_seq']	= $sorder_seq;
		}else{
			$sc['sc_sorder_code']	= trim($_GET['scode']);
			$sc['sc_trader_seq']	= trim($_GET['trader_seq']);
		}
		$sorder		= $this->scmmodel->get_sorder_list($sc);
		//2016.07.20 페이징 기능 추가 pjw (결과 값 record 배열 안으로 리턴)
		if	($sorder['record']){
			foreach($sorder['record'] as $k => $data){
				unset($ord);
				$ord = $data;

				unset($sc);
				$sc['sorder_seq']	= $data['sorder_seq'];
				$sc['get_type']		= 'summary';
				$sc['remain_whs']	= 'Y';

				// 입고 대기 중인 데이터 존재 여부
				$warehousing		= $this->scmmodel->get_warehousing_list($sc);
				$ord['whs_seq'] = $warehousing[0]['whs_seq'] > 0 ? $warehousing[0]['whs_seq'] : 0;

				$goods				= $this->scmmodel->get_sorder_goods($sc);
				$goods				= $goods[0];

				$ord['goods_name']	= $goods['goods_name'];
				if	($goods['cnt'] > 1)
					$ord['goods_name']	.= '외 ' . number_format($goods['cnt'] - 1) . '종';
				$ord['goods_name']	.= ' : ' . number_format($goods['tea']) . '개';

				$ord['ea']					= $goods['tea'];
				$ord['whs_ea']				= $goods['wtea'];
				$ord['remain_ea']			= $goods['tea'] - $goods['wtea'];

				//거래처명 검색
				unset($sc);
				$sc['trader_seq']			= $data['trader_seq'];
				$trader_name				= $this->scmmodel->get_trader($sc);
				$ord['trader_name']			= $trader_name[0]['trader_name'];
				$ord['trader_currency']		= $trader_name[0]['currency_unit'];

				if($ord['remain_ea'] > 0) $sorderData[] = $ord;
			}

			$result['status']	= true;
			$result['data']		= $sorderData;
			//2016.07.20 페이징 기능 추가 pjw (페이징 정보 추가)
			$result['page']		= $sorder['page'];
		}

		echo json_encode($result);
	}

	// 2016.07.21 발주목록 팝업 추가 pjw
	public function sorder_list_popup($sorder_seq = ''){
		//2016.07.20 페이징 기능 추가 pjw (페이징 변수 추가)
		$sc						= $_GET;
		$sc['page']				= (!empty($_GET['page'])) ?		intval($_GET['page']):'1';
		$sc['perpage']			= $_GET['perpage'] ? $_GET['perpage'] : 10;

		$result			= array('status' => false);
		$sc['sc_sorder_status']	= '1';
		$sc['remain_whs']		= 'Y';
		if	($sorder_seq > 0){
			$sc['sorder_seq']	= $sorder_seq;
		}else{
			$sc['sc_sorder_code']	= trim($_GET['scode']);
			$sc['sc_trader_seq']	= trim($_GET['trader_seq']);
		}

		$sorder		= $this->scmmodel->get_sorder_list($sc);
		//2016.07.20 페이징 기능 추가 pjw (결과 값 record 배열 안으로 리턴)
		if	($sorder['record']){
			foreach($sorder['record'] as $k => $data){
				if	($data['cnt'] > 1)
					$data['goods_name']	.= '외 ' . number_format($data['cnt'] - 1) . '종';
				$data['goods_name']		.= ' : ' . number_format($data['oea']) . '개';
				$data['remain_ea']		= $data['oea'] - $data['wea'];

				// 입고 대기 중인 데이터 존재 여부
				unset($sc);
				$sc['sorder_seq']	= $data['sorder_seq'];
				$sc['get_type']		= 'summary';
				$sc['remain_whs']	= 'Y';
				$warehousing		= $this->scmmodel->get_warehousing_list($sc);
				$data['whs_seq']	= $warehousing[0]['whs_seq'] > 0 ? $warehousing[0]['whs_seq'] : 0;

				//거래처명 검색
				unset($sc);
				$sc['trader_seq']			= $data['trader_seq'];
				$trader_name				= $this->scmmodel->get_trader($sc);
				$data['trader_name']		= $trader_name[0]['trader_name'];

				// 구분 값
				if($data['sorder_type'] == 'A')			$data['sorder_type_text']	= '정규';
				else if($data['sorder_type'] == 'M')	$data['sorder_type_text']	= '비정규';
				else if($data['sorder_type'] == 'T')	$data['sorder_type_text']	= '비정규(임)';
				else									$data['sorder_type_text']	= '비정규';

				$data['sorder_status_text']	= $data['sorder_status'] == '1' ? '완료' : '대기';

				if($data['remain_ea'] > 0) $sorderData[] = $data;
			}

			$result['status']	= true;
			$result['data']		= $sorderData;
			//2016.07.20 페이징 기능 추가 pjw (페이징 정보 추가)
			$result['page']		= $sorder['page'];
		}

		// 매입처 목록
		$traders				= $this->scmmodel->get_trader(array());
		// 거래처 그룹
		if($whs['trader_seq'] > 0){
			$_GET['trader_seq']			= $whs['trader_seq'];
			$tmp_trader					= $this->scmmodel->get_trader(array('trader_seq' => $whs['trader_seq']));
			$_GET['sc_trader_group']	= $tmp_trader[0]['trader_group'];
		}

		$tradersGroup				= $this->scmmodel->get_trader_group();
		$tmp_group['trader_group']	= $_GET['sc_trader_group'] ? $_GET['sc_trader_group'] : $tradersGroup[0];
		$tmp_traders				= $this->scmmodel->get_trader($tmp_group);
		foreach($tmp_traders as $data){
			$target_trader['trader_seq']	= $data['trader_seq'];
			$target_trader['trader_name']	= $data['trader_name'];
			$traders[]						= $target_trader;
		}

		$this->template->assign(array(
			'tradersGroup'	=> $tradersGroup,
			'traders'		=> $traders,
			'list'			=> $result['data'],
			'page'			=> $result['page']
		));

		$this->tempate_modules();
		$filePath = $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 입고 상품 목록 추출
	public function getWarehousingGoodsData(){
		$sc['whs_seq']		= trim($_GET['whsno']);
		$sc['page']			= trim($_GET['page']);
		$sc['perpage']		= trim($_GET['perpage']);
		$goodsData			= $this->scmmodel->get_warehousing_goods($sc);
		if	($sc['page'] > 0 && $sc['perpage'] > 0)	$result	= $goodsData['record'];
		else										$result	= $goodsData;

		echo json_encode($result);
	}

	// 발주서 이메일/SMS 수동발송
	public function get_sorder_draft_form(){

		$this->load->model('membermodel');

		$master						= config_load('master');
		$master['mail_count']		= master_mail_count();

		$sorder_draft_info_arr		= $this->scmmodel->get_sorder_draft_info($_GET['sono']);
		$sorder_draft_info			= $sorder_draft_info_arr[0];
		$return						= array();
		$draft_prefix					= 'sorder';
		if		($sorder_draft_info['sorder_status'] == '2'){
			$draft_prefix				= 'sorder_cancel';
		}elseif	($sorder_draft_info['modified_num'] > 0){
			$draft_prefix				= 'sorder_modify';
		}

		if($_GET['mode'] == 'sms'){
			include_once $_SERVER['DOCUMENT_ROOT']."/app/libraries/sms.class.php";
			$sms						= config_load('sms');
			$sms_id						= $this->config_system['service']['sms_id'];

			$sms_api_key				= $master['sms_auth'];
			$gabiaSmsApi				= new gabiaSmsApi($sms_id,$sms_api_key);

			$return['sms_count']		= $gabiaSmsApi->getSmsCount();
			$return['sms_count_text']	= number_format($return['sms_count']);
			$return['to_cellphone']		= $sorder_draft_info['trader']['manager']['cellphone_number'];
			$return['replace_text']		= $sms['sorder_draft_user'];
		}else{
			if	($sorder_draft_info['currency'] == 'KRW')	$draft_type		= $draft_prefix . '_draft';
			else											$draft_type		= $draft_prefix . '_edraft';

			$file_path	= '../../data/email/' . get_lang(true) . '/' . $draft_type . '.html';
			$this->template->assign($sorder_draft_info);

			$email						= config_load('email');
			$return['replace_text']		= $email[$draft_type . '_title'];

			$this->template->compile_dir	= ROOTPATH."data/email/".get_lang(true)."/";
			$this->template->define(array('tpl'=>$file_path));

			$return['email_count']		= $master['mail_count'];
			$return['sender_email']		= $sorder_draft_info['basic']['companyEmail'];
			$return['sender_name']		= $sorder_draft_info['basic']['shopName'];
			$return['to_email']			= $sorder_draft_info['trader']['manager']['email'];

			$return['email_count_text']	= number_format($master['mail_count']);
			$return['email_body']		= $this->template->fetch("tpl");
			$return['recent_email']		= array();

			$query		= $this->db->query("select * from fm_log_email where memo = '" . $draft_type . "' order by seq desc limit 10");
			$emailData	= $query->result_array();

			foreach((array)$emailData as $val){
				$now_recent_info	= array();
				$now_recent_info['mail_seq']	= $val['seq'];
				$now_recent_info['subject']		= $val['subject'];

				$return['recent_email'][]		= $now_recent_info;
			}

		}

		$replace_codes	= $this->membermodel->get_replacetext_other($draft_prefix . '_draft');

		foreach($replace_codes AS $key => $val){
			$return['replace_text']	= str_replace($key, $sorder_draft_info['replace_values'][$val['key']], $return['replace_text']);
		}

		echo json_encode($return);
	}

	public function get_recent_email(){
		$mail_idx	= (int)$_GET['mail_idx'];
		$return		= array();
		if($mail_idx > 0){
			$query		= $this->db->query("select * from fm_log_email where seq=?", array($mail_idx));
			$emailData	= $query->result_array();
			echo json_encode($emailData);
		}else{
			echo json_encode(false);
		}
	}


	// 발주서 인쇄화면
	public function sorder_prints(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		if	(!$this->cfg_exchange)	$this->cfg_exchange	= config_load('exchange');
		$currency_list	= $this->cfg_exchange['currency_list'];

		$sorder	= $this->scmmodel->get_sorder_draft_info($_GET['sono']);
		if ($sorder){
			foreach($sorder as $k => $data){
				if ($data['sorder_status'] == '2'){
					$data['sorder_code']	= preg_replace('/C$/', '', $data['sorder_code']);
				}
				$sorder[$k]		= $data;
			}
		}
		$this->template->assign('sorder', $sorder);
		$this->template->define(array(
			'tpl'		=> $filePath,
			'EORDER'	=> str_replace('sorder_prints.html', 'sorder_eprints.html', $filePath),
		));
		$this->template->print_("tpl");
	}

	// 재고조정 상품 목록 추출
	public function getRevisionGoodsData(){

		$this->load->model('goodsmodel');

		$sc['revision_seq']		= trim($_GET['rno']);
		$sc['wh_seq']			= trim($_GET['wh_seq']);
		$sc['page']				= trim($_GET['page']);
		$sc['perpage']			= trim($_GET['perpage']);
		$goodsData				= $this->scmmodel->get_revision_goods($sc);
		if	($goodsData['record']) foreach($goodsData['record'] as $k => $goods){
			$images			= $this->goodsmodel->get_goods_image($goods['goods_seq']);
			$imgData		= ($images[1]) ? $images[1] : $images[2];
			$goods['image']	= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];

			$goodsResult[]	= $goods;
		}

		echo json_encode($goodsResult);
	}

	// 발주서 상품 목록 추출
	public function getCarryingoutGoodsData(){
		$this->load->model('goodsmodel');
/*
		$sc['cro_seq']		= trim($_GET['crno']);
		$sc['page']				= trim($_GET['page']);
		$sc['perpage']			= trim($_GET['perpage']);
		$goodsData				= $this->scmmodel->get_sorder_goods($sc);
		if	($sc['page'] > 0 && $sc['perpage'] > 0)	$result	= $goodsData['record'];
		else										$result	= $goodsData;

		if	($result) foreach($result as $k => $data){
			$images				= $this->goodsmodel->get_goods_image($data['goods_seq']);
			$imgData			= ($images[1]) ? $images[1] : $images[2];
			$data['image']		= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];
			$goodsResult[]		= $data;
		}
*/
		echo json_encode($goodsResult);
	}

	// 중요표시 처리
	public function chk_favorite(){
		$this->scmmodel->chk_favorite($_POST);
	}

	// 상품 검색 팝업
	public function select_goods_popup(){

		$this->load->model('goodsmodel');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath								= $this->template_path();

		$curpage			= trim($_GET['curpage']);
		$revisionType		= trim($_GET['revisionType']);
		$wh_seq				= trim($_GET['wh_seq']);		// 출고창고 ( 상품 제한용 )
		$out_wh_seq			= trim($_GET['out_wh_seq']);	// 출고창고 ( 상품 제한용 )
		$in_wh_seq			= trim($_GET['in_wh_seq']);		// 입고창고 ( 정보 추출용 )
		$trader_seq			= trim($_GET['trader_seq']);
		$pagedisplay		= trim($_GET['pagedisplay']);
		$moveUserFunc		= trim($_GET['moveUserFunc']);
		$selectUserFunc		= trim($_GET['selectUserFunc']);
		$userParam1			= trim($_GET['userParam1']);
		$userParam2			= trim($_GET['userParam2']);
		if	(!$pagedisplay || !$moveUserFunc)	$pagedisplay	= 'page';

		// 상품목록
		unset($sc);
		$sc['page']				= ($_GET['page'])		? intval($_GET['page'])		: '1';
		$sc['perpage']			= ($_GET['perpage'])	? intval($_GET['perpage'])	: '10';
		$sc['sc_goods_s']		= trim($_GET['src_popup_goods_s']);
		$sc['sc_goods_e']		= trim($_GET['src_popup_goods_e']);
		$sc['sc_location_code']	= trim($_GET['sc_scm_location']);
		$sc['orderby']			= 'goods_seq';
		$sc['sort']				= 'desc';
		$sc['scm_type']			= $userParam1;
		if		($wh_seq)		$sc['sc_wh_seq']	= $wh_seq;
		elseif	($out_wh_seq)	$sc['sc_wh_seq']	= $out_wh_seq;

		// 출고창고가 없이 입고창고만 있는 경우 로케이션 검색 시에만 입고창고 조건 추가
		if	(!$sc['sc_wh_seq'] && $in_wh_seq && trim($_GET['sc_scm_location'])){
			$sc['sc_wh_seq']		= $in_wh_seq;
		}

		//카테고리 검색
		$sc['scm_category']				= $_GET['sc_scm_category'] ? $_GET['sc_scm_category'] : null;
		foreach($sc['scm_category'] as $val){
			if($val != '') $category[]	= $val;
		}

		$loop									= $this->scmmodel->get_goods_list($sc);
		if	($loop['record']) foreach($loop['record'] as $k => $record){
			$images							= $this->goodsmodel->get_goods_image($record['goods_seq']);
			$imgData						= ($images[1]) ? $images[1] : $images[2];
			$record['image']				= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];
			$record['use_tax']				= 'Y';
			$record['supply_price_type']	= $record['supply_price_type'] ? $record['supply_price_type'] : 'KRW';
			$record['supply_price']			= $record['supply_price'] ? $record['supply_price'] : '0';
			$scm_category_name				= $this->scmmodel->getScmCategoryName($record['scm_category']);
			$record['scm_category_name']	= implode(' > ', $scm_category_name);

			if	($wh_seq){
				$location	= $this->scmmodel->get_goods_location_data($record['goods_seq'], $record['option_type'], $record['option_seq'], $wh_seq);
				$record['location_ea']			= $location[0]['ea'];
				$record['location_badea']		= $location[0]['bad_ea'];
				$record['location_code']		= $location[0]['location_code'];
				$record['location_position']	= $location[0]['location_position'];
			}else{
				$this->getLocationInfoToWhSeq($record);
			}
			if	($trader_seq > 0){
				$record['default_sorder_info']	= $this->scmmodel->get_default_sorder_info($record['goods_seq'], $record['option_seq'], $record['option_type'], $trader_seq);
			}

			if	(!$record['option_name'])	$record['option_name']	= '기본옵션';
			$record['goods_name']		= strip_tags($record['goods_name']);
			$record['jsonData']			= json_encode($record);
			$goods[]							= $record;
		}

		// 카테고리 추가
		unset($sc);
		$sc['depth']							= 1;
		$categoryinfo[1]						= $this->scmmodel->getScmCategory($sc);
		if	($category){
			$codeArr							= $this->scmmodel->getCodeArray($category[count($category)-1]);
			if	($codeArr){
				foreach ($codeArr as $depth => $code){
					$depth						= $depth + 1;
					unset($sc);
					$sc['depth']				= $depth;
					$sc['sc_category_code']		= $codeArr[1];
					$categoryinfo[$depth]		= $this->scmmodel->getScmCategory($sc);
				}
			}
		}
		switch ($curpage){
			case 'revision':		// 재고조정
				if		($revisionType == 'in'){
					$src_location_title	= '입고조정 창고';
				}elseif	($revisionType == 'out'){
					$src_location_title	= '출고조정 창고';
				}elseif	($revisionType == 'bad'){
					$src_location_title	= '불량폐기 창고';
				}
			break;
			case 'stockmove':		// 재고이동
				$src_location_title	= '재고이동 출고 창고';
			break;
			case 'warehousing':		// 입고
				$src_location_title	= '입고 창고';
			break;
			case 'carryingout':		// 반출
				$src_location_title	= '반출 창고';
			break;
		}

		// 창고 정보 추출
		unset($sc);
		if		($wh_seq)		$sc['wh_seq']	= $wh_seq;
		elseif	($out_wh_seq)	$sc['wh_seq']	= $out_wh_seq;
		elseif	($in_wh_seq)	$sc['wh_seq']	= $in_wh_seq;
		$warehouse					= $this->scmmodel->get_warehouse($sc);

		$this->template->assign(array(
			'curpage'				=> $curpage,
			'revisionType'			=> $revisionType,
			'src_location_title'	=> $src_location_title,
			'wh_seq'				=> trim($_GET['wh_seq']),
			'src_popup_goods_s'		=> trim($_GET['src_popup_goods_s']),
			'src_popup_goods_e'		=> trim($_GET['src_popup_goods_e']),
			'sc_scm_location'		=> trim($_GET['sc_scm_location']),
			'trader_seq'			=> $trader_seq,
			'out_wh_seq'			=> $out_wh_seq,
			'in_wh_seq'				=> $in_wh_seq,
			'pagedisplay'			=> $pagedisplay,
			'moveUserFunc'			=> $moveUserFunc,
			'selectUserFunc'		=> $selectUserFunc,
			'userParam1'			=> $userParam1,
			'userParam2'			=> $userParam2,
			'goods'					=> $goods,
			'pages'					=> $loop['page'],
			'category'				=> $category,
			'categoryinfo'			=> $categoryinfo,
			'warehouse'				=> $warehouse[0],
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 창고 하위의 location 목록 추출
	public function getWarehouseLocationList(){
		$result				= array();
		$sc['wh_seq']		= trim($_GET['wh_seq']);
		$sc['list_type']	= '1';
		if	($sc['wh_seq'] > 0){
			$result			= $this->scmmodel->get_location($sc);
		}

		echo json_encode($result);
	}

	// 분류관리
	public function category(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// jtree용 처리 파일
	public function tree(){

		$db_config = array(
			"servername"=> $this->db->hostname,
			"username"	=> $this->db->username,
			"password"	=> $this->db->password,
			"database"	=> $this->db->database
		);

		require_once(APPPATH."/javascript/plugin/jstree/_tree/_inc/class._database.php");
		require_once(APPPATH."/javascript/plugin/jstree/_tree/_inc/class.scm_tree.php");

		$jstree						= new json_tree('fm_scm_category');
		$jstree->jstreedb			= new _database($db_config);

		if(isset($_GET["reconstruct"])) {
			$jstree->_reconstruct();
			die();
		}
		if(isset($_GET["analyze"])) {
			echo $jstree->_analyze();
			die();
		}

		if(isset($_POST['operation'])){
			$_REQUEST = $_POST;
		}else if(isset($_GET['operation'])){
			$_REQUEST = $_GET;
		}

		if( isset($_REQUEST['operation']) && strpos($_REQUEST['operation'], "_") !== 0 && method_exists($jstree, $_REQUEST['operation']) ) {
			header("HTTP/1.0 200 OK");
			header('Content-type: application/json; charset=utf-8');
			header("Cache-Control: no-cache, must-revalidate");
			header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
			header("Pragma: no-cache");

			echo $jstree->{$_REQUEST['operation']}($_REQUEST);
			die();
		}
		header("HTTP/1.0 404 Not Found");
	}

	// 물류관리용 분류 선택
	public function scm_category(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		$category		= trim($_GET['category']);
		$return_func	= trim($_GET['return_func']);
		$return_id		= trim($_GET['return_id']);
		$codeArr		= array();

		unset($sc);
		$sc['depth']		= 1;
		$categoryinfo[1]	= $this->scmmodel->getScmCategory($sc);
		if	($category){
			$codeArr	= $this->scmmodel->getCodeArray($category);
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

		$this->template->assign(array(
			'return_func'	=> $return_func,
			'return_id'		=> $return_id,
			'code'			=> $codeArr,
			'categoryinfo'	=> $categoryinfo,
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 물류관리용 분류 1개만 추출
	public function get_scm_category(){
		$id						= trim($_GET['id']);
		$category				= trim($_GET['category']);

		if	($id)			$sc['id']				= $id;
		if	($category)		$sc['category_code']	= $category;
		$categoryinfo			= $this->scmmodel->getScmCategory($sc);
		$categoryinfo			= $categoryinfo[0];
		if	($categoryinfo){
			$result['status']	= true;
			$result['category']	= $categoryinfo;
		}else{
			$result['status']	= false;
			$result['category']	= array();
		}

		echo json_encode($result);
	}

	// 물류관리용 분류 선택
	public function scm_child_category(){
		$category				= trim($_GET['category']);
		$depth					= (strlen($category) / 4) + 1;

		$sc['depth']			= $depth;
		$sc['sc_category_code']	= $category;
		$categoryinfo			= $this->scmmodel->getScmCategory($sc);
		if	($categoryinfo){
			$result['status']	= true;
			$result['category']	= $categoryinfo;
		}else{
			$result['status']	= false;
			$result['category']	= array();
		}

		echo json_encode($result);
	}

	// 1개의 상품에 대해 창고별 재고 현황
	public function scm_warehouse_stock(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath			= $this->template_path();
		$targetID			= trim($_GET['targetID']);
		$returnFunc			= trim($_GET['returnFunc']);
		$goods_seq			= trim($_GET['goods_seq']);
		$option_type		= trim($_GET['option_type']);
		$option_seq			= trim($_GET['option_seq']);
		$option_info_arr	= $goods_seq . $option_type . $option_seq;

		if	($goods_seq > 0){
			// 창고 목록 추출
			unset($sc);
			$sc['inclusion_move']	= 'Y';
			$warehouses				= $this->scmmodel->get_warehouse($sc);
			if	($warehouses) foreach($warehouses as $w => $data){
				$whinfo[$data['wh_seq']]	= $data;
			}
			unset($sc);
			if	($option_type && $option_seq)	$sc['option_info_arr']	= $option_info_arr;
			else								$sc['goods_seq']		= $goods_seq;
			$goods	= $this->scmmodel->get_location_goods_for_option($sc);
			if	($goods) foreach($goods as $k => $g){
				$goods_name					= $g['goods_name'];
				$optionKey					= $g['goods_seq'] . $g['option_type'] . $g['option_seq'];
				if	(!$reGoods[$optionKey]){
					if	($g['option_type'] == 'option'){
						$option_use						= $g['option_use'];
						$division_option_title			= explode(',', $g['option_title']);
						$option_title_count				= count($division_option_title);

						if	($option_use == 1 && $option_title_count > 0){
							$g['division_option_title']	= $division_option_title;
							for	($o = 1; $o <= 5; $o++){
								if	($g['option' . $o])	$g['opt'][]		= $g['option' . $o];
							}
						}else{
							$g['opt'][]				= '기본';
						}
					}else{
						$g['opt'][]					= $g['option1'];
					}
					$g['wh']					= $whinfo;
					$reGoods[$optionKey]		= $g;
				}

				if	($g['wh_seq'] > 0){
					if	(!($g['ea'] > 0))	$g['wh_supply_price']	= 0;
					$reGoods[$optionKey]['wh'][$g['wh_seq']]['exsists']				= true;
					$reGoods[$optionKey]['wh'][$g['wh_seq']]['location_position']	= $g['location_position'];
					$reGoods[$optionKey]['wh'][$g['wh_seq']]['location_code']		= $g['location_code'];
					$reGoods[$optionKey]['wh'][$g['wh_seq']]['ea']					= $g['ea'];
					$reGoods[$optionKey]['wh'][$g['wh_seq']]['bad_ea']				= $g['bad_ea'];
					$reGoods[$optionKey]['wh'][$g['wh_seq']]['wh_supply_price']		= $g['wh_supply_price'];
					// fm_scm_location_link 에 통화 구분값이 없고, 매입가액이 원화로 들어가 있어 값 고정
					$reGoods[$optionKey]['wh'][$g['wh_seq']]['supply_price_type']	= 'KRW';
				}

				$reGoods[$optionKey]['total']['ea']								+= $g['ea'];
				$reGoods[$optionKey]['total']['bad_ea']							+= $g['bad_ea'];
			}
		}

		// 가로 스크롤 처리를 위해 width를 계산함.
		$layoutWidth['optTit']	= 100;
		$layoutWidth['optType']	= 100;
		$layoutWidth['wh']		= 100;
		$layoutWidth['sum']		= 150;
		$layoutWidth['total']	= $layoutWidth['optType'] + $layoutWidth['sum'];
		if	($option_use == 1 && $option_title_count > 0){
			$layoutWidth['total']	+= ($option_title_count * $layoutWidth['optTit']);
		}else{
			$layoutWidth['total']	+= $layoutWidth['optTit'];
		}
		$layoutWidth['total']	+= (count($whinfo) * $layoutWidth['wh']);

		$this->template->assign(array(
			'layoutWidth'			=> $layoutWidth,
			'whinfo'				=> $whinfo,
			'option_use'			=> $option_use,
			'optTit'				=> $division_option_title,
			'optTitCnt'				=> $option_title_count,
			'goods'					=> $reGoods,
			'goods_name'			=> $goods_name,
			'targetID'				=> $targetID,
			'returnFunc'			=> $returnFunc,
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 매장별 안전재고 및 판매정보
	public function scm_stores_sale_info(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath			= $this->template_path();
		$goods_seq			= trim($_GET['goods_seq']);
		$option_type		= trim($_GET['option_type']);
		$option_seq			= trim($_GET['option_seq']);
		$option_info_arr	= $goods_seq . $option_type . $option_seq;

		// 매장정보
		$store				= $this->scmmodel->get_store(array());
		if	($store) foreach ( $store as $k => $data){
			unset($params, $goods, $url, $sc);
			$sc['admin_env_seq']		= $data['admin_env_seq'];
			$data['store_warehouse']	= $this->scmmodel->get_store_warehouse($sc);
			if	(!$data['currency'])	$data['currency']	= 'KRW';
			unset($sc);
			if	($option_type && $option_seq)	$sc['option_info_arr']	= $option_info_arr;
			else								$sc['goods_seq']		= $goods_seq;
			$goods					= $this->scmmodel->get_location_goods_for_option($sc);

			// 상품정보와 매장정보 merge
			if	($goods) foreach($goods as $j => $g){
				$optKey					= $g['goods_seq'] . $g['option_type'] . $g['option_seq'];
				$goods_name				= $g['goods_name'];
				$option_use				= $g['option_use'];
				$division_option_title	= explode(',', $g['option_title']);
				$option_title_count		= count($division_option_title);
				if	($option_use == 1 && $option_title_count > 0){
					$g['division_option_title']	= $division_option_title;
					for	($o = 1; $o <= 5; $o++){
						if	($g['option' . $o])	$g['opt'][]		= $g['option' . $o];
					}
				}else{
					$g['opt'][]				= '기본';
				}

				$reGoods[$optKey]['option_type']			= $g['option_type'];
				$reGoods[$optKey]['goods_seq']				= $g['goods_seq'];
				$reGoods[$optKey]['goods_name']				= $g['goods_name'];
				$reGoods[$optKey]['option_use']				= $g['option_use'];
				$reGoods[$optKey]['goods_code']				= $g['goods_code'];
				$reGoods[$optKey]['package_yn']				= $g['package_yn'];
				$reGoods[$optKey]['option_seq']				= $g['option_seq'];
				$reGoods[$optKey]['option_title']			= $g['option_title'];
				$reGoods[$optKey]['division_option_title']	= $g['division_option_title'];
				$reGoods[$optKey]['option1']				= $g['option1'];
				$reGoods[$optKey]['option2']				= $g['option2'];
				$reGoods[$optKey]['option3']				= $g['option3'];
				$reGoods[$optKey]['option4']				= $g['option4'];
				$reGoods[$optKey]['option5']				= $g['option5'];
				$reGoods[$optKey]['opt']					= $g['opt'];
				$reGoods[$optKey]['total_supply_price']		= $g['total_supply_price'];
				$reGoods[$optKey]['total_stock']			= $g['total_stock'];
				$reGoods[$optKey]['total_badstock']			= $g['total_badstock'];

				// 정가, 판매가 부가세 제외 금액
				$consumer_price	= round($g['consumer_price'] / 1.1);
				$price			= round($g['price'] / 1.1);

				$reGoods[$optKey]['store'][$data['admin_env_seq']]['admin_env_seq']				= $data['admin_env_seq'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['store_type']				= $data['store_type'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['admin_env_name']			= $data['admin_env_name'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['store_location']			= $data['store_location'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['consumer_price']			= $g['consumer_price'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['price']						= $g['price'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['notax_consumer_price']		= $consumer_price;
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['notax_price']				= $price;
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['org_consumer']				= $g['consumer_price'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['org_price']					= $g['price'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['supply_price']				= $g['supply_price'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['supply_price_type']			= $g['supply_price_type'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['stock']						= $g['stock'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['badstock']					= $g['badstock'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['safe_stock']				= $g['safe_stock'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['reservation15']				= $g['reservation15'];
				$reGoods[$optKey]['store'][$data['admin_env_seq']]['reservation25']				= $g['reservation25'];
			}

			$store[$k]		= $data;
		}

		// 가로 스크롤 처리를 위해 width를 계산함.
		$layoutWidth['optTit']	= 100;
		$layoutWidth['optType']	= 100;
		$layoutWidth['store']	= 100;
		$layoutWidth['total']	= $layoutWidth['optType'];
		if	($option_use == 1 && $option_title_count > 0){
			$layoutWidth['total']	+= ($option_title_count * $layoutWidth['optTit']);
		}else{
			$layoutWidth['total']	+= $layoutWidth['optTit'];
		}
		$layoutWidth['total']	+= (count($store) * $layoutWidth['store']);

		$this->template->assign(array(
			'layoutWidth'			=> $layoutWidth,
			'store'					=> $store,
			'option_use'			=> $option_use,
			'optTit'				=> $division_option_title,
			'optTitCnt'				=> $option_title_count,
			'goods'					=> $reGoods,
			'goods_name'			=> $goods_name,
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 최근 발주/입고/상품관리 정보 목록
	public function get_lastdata(){
		$this->tempate_modules();
		$filePath			= $this->template_path();

		$list_type			= trim($_GET['list_type']);
		$goods_seq			= trim($_GET['goods_seq']);
		$option_seq			= trim($_GET['option_seq']);
		$trader_group		= trim($_GET['trader_group']);
		$trader_seq			= trim($_GET['trader_seq']);
		$currency			= trim($_GET['currency']);
		$limit				= trim($_GET['limit']);
		if	(!$list_type) $list_type	= 'warehousing';

		unset($sc);
		$sc['goods_seq']	= $goods_seq;
		$sc['option_seq']	= $option_seq;
		$sc['trader_group']	= $trader_group;
		$sc['trader_seq']	= $trader_seq;
		$sc['limit']		= $limit;
		$latestFunc			= 'get_latest_' . $list_type;
		$result				= $this->scmmodel->$latestFunc($sc);

		// 노출용 상품명 및 상품코드
		$goods				= $this->scmmodel->get_goods($goods_seq);
		$options			= $this->scmmodel->get_option($goods_seq, $option_seq);
		$goods_name			= trim($goods['goods_name']);
		$goods_code			= trim($goods['goods_code']);
		if	(trim($options['option1']))		$goods_name	.= trim($options['option1']);
		if	(trim($options['option2']))		$goods_name	.= trim($options['option2']);
		if	(trim($options['option3']))		$goods_name	.= trim($options['option3']);
		if	(trim($options['option4']))		$goods_name	.= trim($options['option4']);
		if	(trim($options['option5']))		$goods_name	.= trim($options['option5']);
		if	(trim($options['optioncode1']))	$goods_code	.= trim($options['optioncode1']);
		if	(trim($options['optioncode2']))	$goods_code	.= trim($options['optioncode2']);
		if	(trim($options['optioncode3']))	$goods_code	.= trim($options['optioncode3']);
		if	(trim($options['optioncode4']))	$goods_code	.= trim($options['optioncode4']);
		if	(trim($options['optioncode5']))	$goods_code	.= trim($options['optioncode5']);

		// 거래처 그룹
		unset($sc);
		$tradersGroup				= $this->scmmodel->get_trader_group();
		if	($trader_group)	$sc['trader_group']	= $trader_group;
		$tmp_traders				= $this->scmmodel->get_trader($sc);
		foreach($tmp_traders as $data){
			$target_trader['trader_seq']	= $data['trader_seq'];
			$target_trader['trader_name']	= $data['trader_name'];
			$target_trader['currency']		= $data['currency_unit'];
			$traders[]						= $target_trader;
		}

		$this->template->assign(array(
			'traders'			=> $traders,
			'tradersGroup'		=> $tradersGroup,
			'goods_name'		=> $goods_name,
			'goods_code'		=> $goods_code,
			'list_type'			=> $list_type,
			'trader_group'		=> $trader_group,
			'trader_seq'		=> $trader_seq,
			'goods_seq'			=> $goods_seq,
			'option_type'		=> $option_type,
			'option_seq'		=> $option_seq,
			'currency'			=> $currency,
			'loop'				=> $result,
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 최근 입고 목록
	public function get_lastwarehousing(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath			= $this->template_path();
		$goods_seq			= trim($_GET['goods_seq']);
		$option_type		= trim($_GET['option_type']);
		$option_seq			= trim($_GET['option_seq']);
		$limit				= trim($_GET['limit']);
		$returnFunc			= trim($_GET['returnFunc']);
		$targetID			= trim($_GET['targetID']);
		$optioninfo			= $goods_seq . $option_type . $option_seq;

		unset($sc);
		$sc['src_goods_seq']= $goods_seq;
		$goods				= $this->scmmodel->search_goods_name($sc);
		$goods				= $goods[0];

		unset($sc);
		$sc['limit']		= $limit;
		$sc['optioninfo']	= $optioninfo;
		$lastwarehousing	= $this->scmmodel->get_last_warehousing($sc);

		$this->template->assign(array(
			'targetID'			=> $targetID,
			'returnFunc'		=> $returnFunc,
			'goods_seq'			=> $goods_seq,
			'option_type'		=> $option_type,
			'option_seq'		=> $option_seq,
			'goods'				=> $goods,
			'lastwarehousing'	=> $lastwarehousing,
		));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 입고 출력
	public function warehousing_prints(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		if	(!$this->cfg_exchange)	$this->cfg_exchange	= config_load('exchange');
		$currency_list	= $this->cfg_exchange['currency_list'];

		$whno			= $_GET['whno'];
		if	($whno){
			$sc['sc_summery']		= true;
			$sc['sc_whs_seq_list']	= $whno;
			$whs					= $this->scmmodel->get_warehousing_list($sc);
			foreach($whs as $key=>$val){
				unset($sc);
				$sc['whs_seq'] = $val['whs_seq'];
				$goodsData					= $this->scmmodel->get_warehousing_goods($sc);
				$whs[$key]['goods_list']	= $goodsData;
			}
		}

		$this->template->assign('whs', $whs);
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

	// 반출 명세서 출력화면
	public function carryingout_prints(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();
		if	(!$this->cfg_exchange)	$this->cfg_exchange	= config_load('exchange');
		$currency_list	= $this->cfg_exchange['currency_list'];
		$carrying_draft = $this->scmmodel->get_carryingout_draft_info($_GET['crono']);

		$this->template->assign('carrying_draft', $carrying_draft);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	//바코드 스캔
	public function get_goods_data_barcode(){
		$this->load->model('goodsmodel');

		$barcode_reader		= trim($_GET['barcode_reader']);
		$wh_seq				= trim($_GET['wh_seq']);
		$out_wh_seq			= trim($_GET['out_wh_seq']);
		$in_wh_seq			= trim($_GET['in_wh_seq']);
		$trader_seq			= trim($_GET['trader_seq']);
		$pagedisplay		= trim($_GET['pagedisplay']);
		$moveUserFunc		= trim($_GET['moveUserFunc']);
		$selectUserFunc		= trim($_GET['selectUserFunc']);
		$userParam1			= trim($_GET['userParam1']);
		if	(!$out_wh_seq && $wh_seq){
			$_GET['out_wh_seq']	= $wh_seq;
			$out_wh_seq			= $wh_seq;
		}
		if	(!$pagedisplay || !$moveUserFunc)	$pagedisplay	= 'page';

		// 상품목록
		unset($sc);
		$sc['sc_wh_seq']		= $out_wh_seq;
		$sc['orderby']			= 'goods_seq';
		$sc['sort']				= 'asc';
		$sc['scm_type']			= $userParam1;
		$sc['sc_goods_barcode']	= $barcode_reader;

		$loop					= $this->scmmodel->get_goods_list($sc);
		//debug($loop);
		if	($loop) foreach($loop as $k => $record){
			$images							= $this->goodsmodel->get_goods_image($record['goods_seq']);
			$imgData						= ($images[1]) ? $images[1] : $images[2];
			$record['image']				= ($imgData['thumbCart']['image']) ? $imgData['thumbCart']['image'] : $imgData['thumbView']['image'];
			$record['location_ea']			= $record['ea'];
			$record['ea']					= 0;
			$record['use_tax']				= '과세';
			$record['supply_price_type']	= $record['supply_price_type'] ? $record['supply_price_type'] : 'KRW';
			$record['supply_price']			= $record['supply_price'] ? $record['supply_price'] : '0';
			$scm_category_name				= $this->scmmodel->getScmCategoryName($record['scm_category']);
			$record['scm_category_name']	= implode(' > ', $scm_category_name);

			$this->getLocationInfoToWhSeq($record);

			if	($trader_seq > 0){
				$record['default_sorder_info']	= $this->scmmodel->get_default_sorder_info($record['goods_seq'], $record['option_seq'], $record['option_type']);
			}

			if	(!$record['option_name'])	$record['option_name']	= '기본옵션';
			$goods[]			= json_encode($record);
		}

		echo json_encode($goods);
	}

	// 거래처 정보 추출
	public function getTraderData(){

		$keyword_type					= array('sc_trader_id'		=> '아이디',
												'sc_trader_seq'		=> '거래처코드',
												'sc_trader_name'	=> '거래처명',
												'sc_regist_number'	=> '사업자등록번호',
												'sc_company_owner'	=> '대표자');
		$current_list					= $this->scmmodel->get_currency_list();
		$exchanges						= $this->scmmodel->get_exchange_config();

		$sc['page']						= ($_GET['page'])		? $_GET['page']		: 1;
		$sc['perpage']					= ($_GET['perpage'])	? $_GET['perpage']	: 10;
		$sc['trader_use']				= $_GET['sc_trader_use'];
		$sc['trader_group']				= $_GET['sc_trader_group'];
		$sc['trader_type']				= $_GET['sc_trader_type'];
		$sc['trader_location']			= $_GET['sc_trader_location'];
		$sc['favorite_chk']				= $_GET['favorite_chk'];
		if	($_GET['orderby']){
			if	(preg_match('/^asc\_/', $_GET['orderby']))
				$sc['orderby']			= preg_replace('/^asc\_/', '', $_GET['orderby']) . ' asc';
			else
				$sc['orderby']			= preg_replace('/^desc\_/', '', $_GET['orderby']) . ' desc';
		}else{
			$sc['orderby']				= 'trader_name asc ';
		}
		$sType							= array_search(trim($_GET['keyword_sType']), $keyword_type);
		if	($sType){
			$sc[$sType]					= trim($_GET['keyword']);
			$sc['keyword']				= '';
		}else{
			$sc['keyword']				= trim($_GET['keyword']);
		}
		$loop							= $this->scmmodel->get_trader($sc);
		if	($loop['record']) foreach($loop['record'] as $k => $trd){

			// 담당자명 추출
			$sc['parent_seq']			= $trd['trader_seq'];
			$manager					= $this->scmmodel->get_manager($sc);
			if	($manager[0]['manager_name'])	$trd['manager_name']	= $manager[0]['manager_name'];

			if	($trd['trader_type'] == 'sales')		$trd['trader_type_str']		= '매출';
			else										$trd['trader_type_str']		= '매입';
			if	($trd['trader_use'] == 'N')				$trd['trader_use_str']		= '거래종료';
			else										$trd['trader_use_str']		= '거래 중';
			$trd['currency_title']		= $current_list[$trd['currency_unit']]['name'];
			$trd['currency_name']		= $current_list[$trd['currency_unit']]['currency_name'];
			$trd['currency_code']		= $current_list[$trd['currency_unit']]['currency_code'];
			$trd['currency_exchange']	= $exchanges[$trd['currency_unit']]['currency_exchange'];

			unset($sc);
			$sc['sc_trader']			= $trd['trader_seq'];
			$sc['orderby']				= 'acdt_seq desc';
			$sc['limit']				= 1;
			$account					= $this->scmmodel->get_traderaccount_detail($sc);
			$trd['account']				= $account[0]['act_balance'];

			$loop['record'][$k]			= $trd;
		}

		echo json_encode($loop);
	}

	// 기초설정의 절사 및 환율 설정의 기본값
	public function default_exchange_set(){
		echo readurl("http://interface.firstmall.kr/firstmall_plus/default_exchange_set.php");
	}

	// 원가배분 팝업
	public function cost_application_popup(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();

		$this->template->assign(array('currency' => $_GET['currency']));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 수입안내 팝업
	public function import_information(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();

		$this->template->define(array('ACCOUNT_INFORMATION'=>str_replace('import_information.html', 'account_information.html', $filePath)));
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 정산안내 팝업
	public function account_information(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath		= $this->template_path();

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 창고의 해당 상품 정보 추출
	public function get_warehouse_stock_info(){
		unset($sc);
		$result['status']			= false;
		if	(is_array($_GET['optioninfo']) && count($_GET['optioninfo'])){
			unset($sc);
			if	($_GET['wh_seq'])	$sc['wh_seq']	= $_GET['wh_seq'];
			$sc['concat_goods']		= $_GET['optioninfo'];
			$result['data']			= $this->scmmodel->get_location_stock($sc);
			if	(count($result['data']) > 0){
				$result['status']	= true;
			}
		}

		echo json_encode($result);
	}
}

/* End of file scm.php */
/* Location: ./app/controllers/admin/scm.php */