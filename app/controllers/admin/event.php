<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class event extends admin_base {

	public function __construct() {
		parent::__construct();
	}

	public function index()
	{
		redirect("/admin/promotion/catalog");
	}

	public function catalog()
	{
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model('eventmodel');

		$event	= $this->eventmodel->get_event_list();
		$result	= $event['result'];
		$count	= $event['count'];
		$sc		= $event['sc'];

		/* 상품명 getstrcut 자르기 오류로 title 태그 내용 삭제 처리 leewh 2014-12-09 */
		foreach ($result['record'] as $key => $row) {
			if (!empty($row['goods_name'])) {
				$result['record'][$key]['goods_name'] = trim(preg_replace("/<title[^>]*>(.*?)<\/title>/is", "", $row['goods_name']));
			}
		}

		$this->template->assign(array('list'=>$result['record']));
		$this->template->assign($result);
		$this->template->assign(array(
			'count'=>$count,
			'sc'=>$sc
		));

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function event_view(){
		$this->admin_menu();
		$this->tempate_modules();
		$assign_list			= config_load('event');
		$assign_list['mode']	= ($_GET['mode'] == 'gift_event') ? 'gift_event' : 'sale_event' ;

		$assign_list['display']['end_icon']		= ($assign_list['display']['end_icon']) ? $assign_list['display']['end_icon'] : '/data/icon/event/event_icon02.png';
		$assign_list['display']['close_icon']	= ($assign_list['display']['close_icon']) ? $assign_list['display']['close_icon'] : '/data/icon/event/event_icon01.png';
		$assign_list['display']['m_end_icon']	= ($assign_list['display']['m_end_icon']) ? $assign_list['display']['m_end_icon'] : '/data/icon/event/m_event_icon02.png';
		$assign_list['display']['m_close_icon']	= ($assign_list['display']['m_close_icon']) ? $assign_list['display']['m_close_icon'] : '/data/icon/event/m_event_icon01.png';

		$this->template->assign($assign_list);
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function regist(){
		$this->load->model('categorymodel');
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model('goodsdisplay');
		$this->load->model('eventmodel');
		$this->load->model('providermodel');

		$event_seq = $_GET['event_seq'];

		$query = $this->db->query("select * ,
		if(CURRENT_TIMESTAMP() between start_date and end_date,'진행 중',if(end_date < CURRENT_TIMESTAMP(),'종료','시작 전')) as status
		from fm_event where event_seq=?",$event_seq);
		$data = $query->row_array();
		$data['start_time']			= strtotime($data['start_date']);
		$data['end_time']			= strtotime($data['end_date']);
		$data['app_start_hour']		= substr($data['app_start_time'], 0, 2);
		$data['app_start_minute']	= substr($data['app_start_time'], 2, 2);
		$data['app_end_hour']		= substr($data['app_end_time'], 0, 2);
		$data['app_end_minute']		= substr($data['app_end_time'], 2, 2);
		$data['tpl_path']			= str_replace('etc/','',$data['tpl_path']);

		$query = "select * from fm_event_benefits where event_seq=? order by event_benefits_seq asc";
		$query = $this->db->query($query,$event_seq);
		foreach($query->result_array() as $row){			
			$query2 = "select c.*,g.goods_name,
			(select image from fm_goods_image where goods_seq=c.goods_seq and image_type='thumbCart' order by cut_number limit 1) image,
			(select price from fm_goods_option where goods_seq=c.goods_seq and default_option='y' limit 1) price from
			fm_event_choice c left join fm_goods g on c.goods_seq and g.goods_seq = c.goods_seq where event_benefits_seq=?
			order by event_choice_seq asc";
			$query2 = $this->db->query($query2,$row['event_benefits_seq']);
			foreach($query2->result_array() as $row2){
				if($row2['category_code']){
					$row2['category_name'] = $this->categorymodel->get_category_name($row2['category_code']);
				}
				$row[$row2['choice_type']][] = $row2;
			}

			// 리뉴얼된 정산 판매 수수료 전체 적용 :: 2016-11-09 lwh
			if(!$row['rate_type_saco'] && !$row['rate_type_suco'] && !$row['rate_type_supr'] && $row['saller_rate_type']){
				if		($row['saller_rate_type'] == '1'){
					$row['rate_type_saco']	= 'ignore';
					$row['rate_type_suco']	= 'ignore';
					$row['rate_type_supr']	= 'equal';
					$row['saco_value']		= $row['saller_rate'];
					$row['suco_value']		= $row['saller_rate'];
				}else if($row['saller_rate_type'] == '2'){
					$saller_rate = $row['saller_rate'];
					if ($row['saller_rate'] < 0){
						$saller_rate = str_replace("-","",$saller_rate);
													$rate_type = 'minus';
					}else							$rate_type = 'plus';
					$row['rate_type_saco']	= $rate_type;
					$row['rate_type_suco']	= $rate_type;
					$row['rate_type_supr']	= 'equal';
					$row['saco_value']		= $saller_rate;
					$row['suco_value']		= $saller_rate;
				}
			}
			$data['rate_type_saco']		= $row['rate_type_saco'];
			$data['rate_type_suco']		= $row['rate_type_suco'];
			$data['rate_type_supr']		= $row['rate_type_supr'];
			$data['saco_value']			= $row['saco_value'];
			$data['suco_value']			= $row['suco_value'];
			$data['supr_value']			= $row['supr_value'];

			// 이벤트 할인 분담금 추가 :: 2018-05-03 lwh
			$data['salescost_admin']	= $row['salescost_admin'];
			$data['salescost_provider']	= $row['salescost_provider'];
			$data['provider_list']		= $row['provider_list'];

			if	($row['provider_list']){
				$sc['orderby']	= 'provider_name';
				$sc['sort']		= 'asc';
				$sc['page']		= 0;
				$sc['perpage']	= 9999;
				$provider		= $this->providermodel->provider_list($sc);
				$provider_seq	= array();

				if	($provider){
					foreach($provider['result'] as $k => $v){
						$provider_seq[$v['provider_seq']]	= $v;
					}
				}

				$provider_list	= substr(substr($row['provider_list'], 1), 0, -1);
				$provider_arr	= explode('|', $provider_list);
				if	(count($provider_arr) > 0){
					$provider_select_list	= $this->providermodel->get_provider_range($provider_arr);
					if	($provider_select_list){
						foreach($provider_select_list as $k => $v){
							if	($k > 0)	$provider_name_list	.= '<br />';
							$add_commission_text	= ($provider_seq[$v['provider_seq']] == 'SACO' || $provider_seq[$v['provider_seq']] == '') ? '("수수료"정산)' : '("공급가"정산)';
							$provider_name_list	.= $v['provider_name'].$add_commission_text;
						}
					}
				}

				$data['provider_name_list']	= $provider_name_list;
			}


			/* 이벤트 상품의 입점사 수수료 조정 추가 leewh 2014-06-13 */
			if (isset($row['saller_rate_type'])) {
				if ($row['saller_rate_type']==2) {
					if ($row['saller_rate'] < 0) {
						$row['saller_rate'] = str_replace("-","",$row['saller_rate']);
						$data['saller_rate_num'] = "1";
					}
				}

				$data['saller_rate_type']	= $row['saller_rate_type'];
				$data['saller_rate']	= $row['saller_rate'];
			}

			$data['data_choice'][] = $row;
		}

		/* 샘플 상품 정보 */
		$sampleGoodsInfo = array(
			'goods_name' => '샘플 상품',
			'price' => '19800',
			'consumer_price' => '24800',
		);

		$styles = array();
		foreach($this->goodsdisplay->styles as $k=>$v)
		{
			if(in_array($k,array('lattice_a','lattice_b','list'))){
				$styles[$k]=$v;
			}
		}

		/* 리스트 이미지 꾸미기 값 파싱 */
		$list_image_decorations = $this->goodsdisplay->decode_image_decorations($data['list_image_decorations']);

		if	($event_seq){
			$stats	= $this->eventmodel->get_event_order_result($event_seq);
		}

		$this->template->assign(array(
			'stats'							=> $stats,
			'styles'						=> $styles,
			'orders'						=> $this->goodsdisplay->orders,
			'goodsImageSizes'				=> config_load('goodsImageSize'),
			'list_image_decorations'		=> $list_image_decorations,
			'sampleGoodsInfo'				=> $sampleGoodsInfo
		));

		$this->template->assign("event",$data);
		$this->template->assign(array('snsevent' => 'event'));

		$reserves = ($this->reserves)?$this->reserves:config_load('reserve');
		switch($reserves['reserve_select']){
			case "year":
				$reserves['reservetitle'] = date("Y년 m월 d일", mktime(0,0,0,12, 31, date("Y")+$reserves['reserve_year']));
				break;
			case "direct":
				$reserves['reservetitle'] = $reserves['reserve_direct'].'개월';
				break;
			default:
				$reserves['reservetitle'] = '제한하지 않음';
				break;
		}

		switch($reserves['point_select']){
			case "year":
				$reserves['pointtitle'] = date("Y년 m월 d일", mktime(0,0,0,12, 31, date("Y")+$reserves['point_year']));
				break;
			case "direct":
				$reserves['pointtitle'] = $reserves['point_direct'].'개월';
				break;
			default:
				$reserves['pointtitle'] = '제한하지 않음';
				break;
		}
		$this->template->assign($reserves);
		$this->template->assign('query_string',$_GET['query_string']); //########### 16.10.27 : 이전 검색 리스트로 돌아가도록 처리

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}



	public function gift_catalog()
	{
		serviceLimit('H_FR','process');

		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model("providermodel");
		$this->load->model('shippingmodel');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('gift_view');
		if(!$auth){
			pageBack("권한이 없습니다.");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$sc=array();
		$sc['sort']				= $_GET['sort'] ? $_GET['sort'] : 'evt.gift_seq desc';
		$sc['page']				= (!empty($_GET['page'])) ?		intval($_GET['page']):'1';
		$sc['keyword']			= $_GET['keyword'];
		$sc['perpage']			= $_GET['perpage'] ? $_GET['perpage'] : 10;

		if( count($_GET) == 0 ){
			$_GET['event_status'] = array('before','ing','end');
		}

		$where = array();

		// 검색어
		if( $_GET['keyword'] ){
			$where[] = "
				CONCAT(
					title
				) LIKE '%" . addslashes($_GET['keyword']) . "%'
			";
		}

		// 입점사 검색
		if( $_GET['provider_seq'] ){
			$where[] = " provider_seq = '".$_GET['provider_seq']."' ";
		}

		// 배송그룹 검색
		if( $_GET['ship_grp'] ){
			$where[] = " shipping_group_seq = '".$_GET['ship_grp']."' ";
		}

		// 일자검색
		if( $_GET['date'] ){
			$date_field = $_GET['date'];
			if($_GET['sdate'] && $_GET['edate']) $where[] = "date_format({$date_field},'%Y-%m-%d') between '{$_GET['sdate']}' and '{$_GET['edate']}'";
			else if($_GET['sdate']) $where[] = "'{$_GET['sdate']}' < date_format({$date_field},'%Y-%m-%d')";
			else if($_GET['edate']) $where[] = "date_format({$date_field},'%Y-%m-%d') < '{$_GET['edate']}'";
		}

		// 종류 검색
		if( $_GET['gift_gb'] ){
			$arr2 = array();
			foreach($_GET['gift_gb'] as $key => $data){

				switch($data){
					case "order":
						$arr2[] = "gift_gb = 'order'";
					break;
					case "buy":
						$arr2[] = "gift_gb = 'buy'";
					break;
				}
			}
			if($arr2) $where[] = "(".implode(' OR ',$arr2).")";
		}

		// 이벤트진행상태
		if( $_GET['event_status'] ){
			$arr = array();
			foreach($_GET['event_status'] as $key => $data){

				switch($data){
					case "before":
						$arr[] = "start_date > current_date()";
					break;
					case "ing":
						$arr[] = "current_date() between start_date and end_date";
					break;
					case "end":
						$arr[] = "end_date < current_date()";
					break;
					case "noship":
						$arr[] = "shipping_group_seq is Null";
					break;
				}
			}
			if($arr) $where[] = "(".implode(' OR ',$arr).")";
		}

		// 이벤트 페이지 검색
		if(count($_GET['display']) == 1){
			$where[]	= ($_GET['display'][0] == 'n') ? "evt.display = 'n'" : "evt.display = 'y'";
		}

		// 전체이벤트페이지 검색
		if(count($_GET['event_view']) == 1){
			$where[]	= ($_GET['event_view'][0] == 'n') ? "evt.event_view = 'n'" : "evt.event_view = 'y'";
		}

		$sqlWhereClause = $where ? " where ".implode(' AND ',$where) : "";

		$query = "SELECT SQL_CALC_FOUND_ROWS *,
		if(current_date() between start_date and end_date,'진행 중',if(end_date < current_date(),'종료','시작 전')) as status
		FROM fm_gift as evt
		{$sqlWhereClause}
		ORDER BY {$sc['sort']}";

		$result = select_page($sc['perpage'],$sc['page'],10,$query,array());

		foreach($result['record'] as $k=>$v){

			// 배송그룹 미지정인 경우 (교환조건) / 데이터 오류인경우 -> 자동 본사 연결
			if	( !$v['shipping_group_seq'] ){
				if(!$v['provider_seq']) $v['provider_seq'] = '1';
				$ship_info = $this->shippingmodel->get_shipping_base($v['provider_seq']);
				$v['shipping_group_seq']	= $ship_info['shipping_group_seq'];
				$v['shipping_group_name']	= $ship_info['shipping_group_name'];

				$setParam['provider_seq']			= $v['provider_seq'];
				$setParam['shipping_group_seq']		= $v['shipping_group_seq'];

				$this->db->where("gift_seq",$v['gift_seq']);
				$this->db->update("fm_gift",$setParam);
			}

			// 입점사 명 추출
			if	( !$v['provider_name'] ){
				if	($v['provider_seq'] == 1)	$v['provider_name']	= '본사';
				else{
					$provider = $this->providermodel->get_provider($v['provider_seq']);
					$v['provider_name']		= $provider['provider_name'];
				}
			}

			// 배송 그룹명 추출
			if	( !$v['shipping_group_name'] ){
				$ship_info = $this->shippingmodel->get_shipping_group($v['shipping_group_seq']);
				$v['shipping_group_name']	= $ship_info['shipping_group_name'];
			}

			$result['record'][$k] = $v;
		}

		$count['total']	 = get_rows('fm_gift');

		$today = date("Y-m-d");
		$sql = "SELECT count(gift_seq) as cnt FROM fm_gift WHERE start_date <= '{$today}' AND end_date >= '{$today}'";
		$query = $this->db->query($sql);
		$temp = $query->row_array();
		$count['ing'] = $temp['cnt'];
		$sql = "SELECT count(gift_seq) as cnt FROM fm_gift WHERE end_date < '{$today}'";
		$query = $this->db->query($sql);
		$temp = $query->row_array();
		$count['end'] = $temp['cnt'];

		$this->template->assign($result);
		$this->template->assign(array(
			'count'=>$count,
			'sc'=>$sc
		));

		$this->load->model('providermodel');
		$provider			= $this->providermodel->provider_goods_list();
		$this->template->assign('provider',$provider);

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function gift_regist(){
		$this->load->model('categorymodel');
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model('goodsdisplay');
		$this->load->model('providermodel');

		if( defined('__SELLERADMIN__') === true ){
			$provider_info['provider_seq']	= $this->providerInfo['provider_seq'];
			$provider_info['provider_name']	= $this->providerInfo['provider_name'];
		}else{
			$provider = $this->providermodel->provider_goods_list_sort();
			if(!$provider || serviceLimit('H_NAD')){
				$provider_info['provider_seq']	= 1;
				$provider_info['provider_name']	= '본사';
			}
		}

		$event_seq = $_GET['event_seq'];
		$query = $this->db->query("select * ,
		if(current_date() between start_date and end_date,'진행 중',if(end_date < current_date(),'종료','시작 전')) as status
		from fm_gift where gift_seq=?",$event_seq);
		$data				= $query->row_array();
		$data['tpl_path']	= str_replace('etc/','',$data['tpl_path']);

		$gift_gb = $_GET['gb'];
		if($data['gift_gb']){
			$gift_gb = $data['gift_gb'];
		}
		$this->template->assign("gift_gb", $gift_gb);


		if($data['goods_rule']=='goods'){
			$sql = "SELECT
						distinct A.*, B.*
					FROM
						fm_gift_choice A
						LEFT JOIN
						(SELECT
							g.goods_seq, g.goods_name, o.price
						FROM
							fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y') B ON A.goods_seq = B.goods_seq
					WHERE
						A.gift_seq = '{$data['gift_seq']}'";
			$query = $this->db->query($sql);
			foreach ($query->result_array() as $row){
				$limit_goods[] = $row;
			}
			if($limit_goods) $this->template->assign('issuegoods',$limit_goods);
		}else if($data['goods_rule']=='category'){
			###
			$this->load->model('categorymodel');
			$this->db->where('gift_seq', $data['gift_seq']);
			$query = $this->db->get('fm_gift_choice');
			foreach ($query->result_array() as $row){
				$row['title'] =  $this->categorymodel->get_category_name($row['category_code']);
				$limit_cate[] = $row;
			}
			if($limit_cate) $this->template->assign('issuecategorys',$limit_cate);
		}


		###
		$sql = "select * from fm_gift_benefit where gift_seq = '{$data['gift_seq']}'";
		$query = $this->db->query($sql);
		if($data['gift_rule']=='default'){
			$temp = $query->result_array();
			$this->template->assign('default',$temp[0]);
			$search = str_replace("|", ",", $temp[0]['gift_goods_seq']);
			if($search == ""){
				$search = "''";
			}
			$sql = "SELECT
						g.goods_seq, g.goods_name, o.price
					FROM
						fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y'
					WHERE
						g.goods_seq in ($search)";
			$query = $this->db->query($sql);
			foreach ($query->result_array() as $row){
				$defaultGifts[] = $row;
			}
			if($defaultGifts) $this->template->assign('defaultGifts',$defaultGifts);
		}else if($data['gift_rule']=='price'){
			$cnt = 1;
			foreach ($query->result_array() as $v){
				$search = str_replace("|", ",", $v['gift_goods_seq']);
				if($search == ""){
					$search = "''";
				}
				$sql = "SELECT
							g.goods_seq, g.goods_name, o.price
						FROM
							fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y'
						WHERE
							g.goods_seq in ($search)";
				$query = $this->db->query($sql);
				unset($temps);
				foreach ($query->result_array() as $row){
					$temps[] = $row;
				}
				$v['gifts']		= $temps;
				$v['num']		= $cnt;
				$priceLoop[]	= $v;
				$cnt++;
			}
			$this->template->assign('priceLoop',$priceLoop);
		}else if($data['gift_rule']=='quantity'){
			foreach ($query->result_array() as $v){
				$gift_goods_seq = $v['gift_goods_seq'];
				$qtyLoop[] = $v;
			}
			$this->template->assign('qtyLoop',$qtyLoop);

			$search = str_replace("|", ",", $gift_goods_seq);
			if($search == ""){
				$search = "''";
			}

			$sql = "SELECT
						g.goods_seq, g.goods_name, o.price
					FROM
						fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y'
					WHERE
						g.goods_seq in ($search)";
			$query = $this->db->query($sql);
			foreach ($query->result_array() as $row){
				$qtyGifts[] = $row;
			}
			if($qtyGifts) $this->template->assign('qtyGifts',$qtyGifts);
		}else if($data['gift_rule']=='lot'){
			foreach ($query->result_array() as $v){
				$gift_goods_seq = $v['gift_goods_seq'];
				$lotLoop[] = $v;
			}
			$this->template->assign('lotLoop',$lotLoop);

			$search = str_replace("|", ",", $gift_goods_seq);
			if($search == ""){
				$search = "''";
			}

			$sql = "SELECT
						g.goods_seq, g.goods_name, o.price
					FROM
						fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y'
					WHERE
						g.goods_seq in ($search)";
			$query = $this->db->query($sql);
			foreach ($query->result_array() as $row){
				$lotGifts[] = $row;
			}
			if($lotGifts) $this->template->assign('lotGifts',$lotGifts);
		}


		/* 샘플 상품 정보 */
		$sampleGoodsInfo = array(
			'goods_name' => '샘플 상품',
			'price' => '19800',
			'consumer_price' => '24800',
		);

		$styles = array();
		foreach($this->goodsdisplay->styles as $k=>$v)
		{
			if(in_array($k,array('lattice_a','lattice_b','list'))){
				$styles[$k]=$v;
			}
		}

		/* 리스트 이미지 꾸미기 값 파싱 */
		$list_image_decorations = $this->goodsdisplay->decode_image_decorations($data['list_image_decorations']);

		// 수정인 경우 배송그룹 조회 :: 2016-11-08 lwh
		if($data['shipping_group_seq']){
			$this->load->model('shippingmodel');
			$ship_grp_list = $this->shippingmodel->get_shipping_group_simple($data['provider_seq']);
			$this->template->assign("ship_grp_list",$ship_grp_list);
		}else if($provider_info['provider_seq']){
			$this->load->model('shippingmodel');
			$ship_grp_list = $this->shippingmodel->get_shipping_group_simple($provider_info['provider_seq']);
			$this->template->assign("ship_grp_list",$ship_grp_list);
		}

		$this->template->assign(array(
			'styles'						=> $styles,
			'orders'						=> $this->goodsdisplay->orders,
			'goodsImageSizes'				=> config_load('goodsImageSize'),
			'list_image_decorations'		=> $list_image_decorations,
			'sampleGoodsInfo'				=> $sampleGoodsInfo
		));
		if($provider_info){
			$this->template->assign("provider_info",$provider_info);
		}else{
			$this->template->assign("provider",$provider);
		}

		$this->template->assign("event",$data);
		$this->template->assign(array('snsevent' => 'event'));

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function soloregist(){
		serviceLimit('H_FR','process');

		$this->load->model('categorymodel');
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model('goodsdisplay');
		$this->load->model('eventmodel');
		$this->load->model('providermodel');

		$event_seq = $_GET['event_seq'];

		$query = $this->db->query("select * ,
		if(CURRENT_TIMESTAMP() between start_date and end_date,'진행 중',if(end_date < CURRENT_TIMESTAMP(),'종료','시작 전')) as status
		from fm_event where event_seq=?",$event_seq);
		$data = $query->row_array();

		if($data['start_date'] != '0000-00-00 00:00:00' && $data['end_date'] != '0000-00-00 00:00:00'){
			$data['start_time']			= strtotime($data['start_date']);
			$data['end_time']			= strtotime($data['end_date']);
			$data['app_start_hour']		= substr($data['app_start_time'], 0, 2);
			$data['app_start_minute']	= substr($data['app_start_time'], 2, 2);
			$data['app_end_hour']		= substr($data['app_end_time'], 0, 2);
			$data['app_end_minute']		= substr($data['app_end_time'], 2, 2);
		}

		$query = "select * from fm_event_benefits where event_seq=? order by event_benefits_seq asc";
		$query = $this->db->query($query,$event_seq);
		foreach($query->result_array() as $row){
			$query2 = "select c.*,g.goods_name,
			(select image from fm_goods_image where goods_seq=c.goods_seq and image_type='thumbCart' order by cut_number limit 1) image,
			(select price from fm_goods_option where goods_seq=c.goods_seq and default_option='y' limit 1) price from
			fm_event_choice c left join fm_goods g on c.goods_seq and g.goods_seq = c.goods_seq where event_benefits_seq=?
			order by event_choice_seq asc";
			$query2 = $this->db->query($query2,$row['event_benefits_seq']);
			foreach($query2->result_array() as $row2){
				if($row2['category_code']){
					$row2['category_name'] = $this->categorymodel->get_category_name($row2['category_code']);
				}
				$row[$row2['choice_type']][] = $row2;
			}

			// 리뉴얼된 정산 판매 수수료 전체 적용 :: 2016-11-09 lwh
			if(!$row['rate_type_saco'] && !$row['rate_type_suco'] && !$row['rate_type_supr'] && $row['saller_rate_type']){
				if		($row['saller_rate_type'] == '1'){
					$row['rate_type_saco']	= 'ignore';
					$row['rate_type_suco']	= 'ignore';
					$row['rate_type_supr']	= 'equal';
					$row['saco_value']		= $row['saller_rate'];
					$row['suco_value']		= $row['saller_rate'];
				}else if($row['saller_rate_type'] == '2'){
					$saller_rate = $row['saller_rate'];
					if ($row['saller_rate'] < 0){
						$saller_rate = str_replace("-","",$saller_rate);
													$rate_type = 'minus';
					}else							$rate_type = 'plus';
					$row['rate_type_saco']	= $rate_type;
					$row['rate_type_suco']	= $rate_type;
					$row['rate_type_supr']	= 'equal';
					$row['saco_value']		= $saller_rate;
					$row['suco_value']		= $saller_rate;
				}
			}
			$data['rate_type_saco'] = $row['rate_type_saco'];
			$data['rate_type_suco'] = $row['rate_type_suco'];
			$data['rate_type_supr'] = $row['rate_type_supr'];
			$data['saco_value']		= $row['saco_value'];
			$data['suco_value']		= $row['suco_value'];
			$data['supr_value']		= $row['supr_value'];
			
			// 이벤트 할인 분담금 추가 :: 2018-05-03 lwh
			$data['salescost_admin']	= $row['salescost_admin'];
			$data['salescost_provider']	= $row['salescost_provider'];
			$data['provider_list']		= $row['provider_list'];

			if	($row['provider_list']){
				$sc['orderby']	= 'provider_name';
				$sc['sort']		= 'asc';
				$sc['page']		= 0;
				$sc['perpage']	= 9999;
				$provider		= $this->providermodel->provider_list($sc);
				$provider_seq	= array();

				if	($provider){
					foreach($provider['result'] as $k => $v){
						$provider_seq[$v['provider_seq']]	= $v;
					}
				}

				$provider_list	= substr(substr($row['provider_list'], 1), 0, -1);
				$provider_arr	= explode('|', $provider_list);
				if	(count($provider_arr) > 0){
					$provider_select_list	= $this->providermodel->get_provider_range($provider_arr);
					if	($provider_select_list){
						foreach($provider_select_list as $k => $v){
							if	($k > 0)	$provider_name_list	.= '<br />';
							$add_commission_text	= ($provider_seq[$v['provider_seq']] == 'SACO' || $provider_seq[$v['provider_seq']] == '') ? '("수수료"정산)' : '("공급가"정산)';
							$provider_name_list	.= $v['provider_name'].$add_commission_text;
						}
					}
				}

				$data['provider_name_list']	= $provider_name_list;
			}

			/* 이벤트 상품의 입점사 수수료 조정 추가 leewh 2014-06-13 */
			if (isset($row['saller_rate_type'])) {
				if ($row['saller_rate_type']==2) {
					if ($row['saller_rate'] < 0) {
						$row['saller_rate'] = str_replace("-","",$row['saller_rate']);
						$data['saller_rate_num'] = "1";
					}
				}

				$data['saller_rate_type']	= $row['saller_rate_type'];
				$data['saller_rate']	= $row['saller_rate'];
			}

			/* 이벤트 상품의 입점사 수수료 조정 추가 leewh 2014-06-13 */
			if($row['saller_rate_type']==2){
				if ($row['saller_rate'] < 0) {
					$row['saller_rate'] = str_replace("-","",$row['saller_rate']);
					$row['saller_rate_num'] = "1";
				}
			}

			$data['data_choice'][] = $row;
		}
		if	(!$data['data_choice'])	$data['data_choice'][0]	= array();

		/* 샘플 상품 정보 */
		$sampleGoodsInfo = array(
			'goods_name' => '샘플 상품',
			'price' => '19800',
			'consumer_price' => '24800',
		);

		$styles = array();
		foreach($this->goodsdisplay->styles as $k=>$v)
		{
			if(in_array($k,array('lattice_a','lattice_b','list'))){
				$styles[$k]=$v;
			}
		}

		/* 리스트 이미지 꾸미기 값 파싱 */
		$list_image_decorations = $this->goodsdisplay->decode_image_decorations($data['list_image_decorations']);

		if	($event_seq){
			//$stats	= $this->eventmodel->get_event_order_result($event_seq);
		}


		$this->template->assign(array(
			'stats'							=> $stats,
			'styles'						=> $styles,
			'orders'						=> $this->goodsdisplay->orders,
			'goodsImageSizes'				=> config_load('goodsImageSize'),
			'list_image_decorations'		=> $list_image_decorations,
			'sampleGoodsInfo'				=> $sampleGoodsInfo
		));

		$this->template->assign("event",$data);
		$this->template->assign(array('snsevent' => 'event'));

		$reserves = ($this->reserves)?$this->reserves:config_load('reserve');
		switch($reserves['reserve_select']){
			case "year":
				$reserves['reservetitle'] = date("Y년 m월 d일", mktime(0,0,0,12, 31, date("Y")+$reserves['reserve_year']));
				break;
			case "direct":
				$reserves['reservetitle'] = $reserves['reserve_direct'].'개월';
				break;
			default:
				$reserves['reservetitle'] = '제한하지 않음';
				break;
		}

		switch($reserves['point_select']){
			case "year":
				$reserves['pointtitle'] = date("Y년 m월 d일", mktime(0,0,0,12, 31, date("Y")+$reserves['point_year']));
				break;
			case "direct":
				$reserves['pointtitle'] = $reserves['point_direct'].'개월';
				break;
			default:
				$reserves['pointtitle'] = '제한하지 않음';
				break;
		}
		$this->template->assign($reserves);
		$this->template->assign('query_string',$_GET['query_string']); //########### 16.10.27 : 이전 검색 리스트로 돌아가도록 처리

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function test(){
		$this->load->model('goodssummarymodel');
		$this->goodssummarymodel->set_event_price();
	}

	## 사은품 지급 상세 로그  2015-05-14 pjm
	public function gift_use_log(){

		$this->load->model('giftmodel');

		$giftlog = $this->giftmodel->get_gift_order_log($_POST['order_seq'],$_POST['item_seq']);

		$this->template->assign(array('giftlog'	=> $giftlog[0]));

		$file_path = dirname($this->template_path()).'/../event/gift_use_log.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");

	}

	// 배송그룹 검색하기 :: 2016-11-08 lwh
	public function ship_grp_ajax(){
		if($_GET['provider_seq']){
			$this->load->model('shippingmodel');
			$grp_list = $this->shippingmodel->get_shipping_group_simple($_GET['provider_seq']);
			$res_arr = array();
			foreach($grp_list as $key => $val){
				$res['shipping_group_seq']	= $val['shipping_group_seq'];
				$res['shipping_group_name']	= $val['shipping_group_name'];

				$res_arr[$key] = $res;
			}

			echo json_encode($res_arr);
		}else{
			return false;
		}
	}
}

/* End of file event.php */
/* Location: ./app/controllers/admin/event.php */