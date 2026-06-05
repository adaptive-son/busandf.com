<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class marketing extends admin_base {

	public function __construct() {
		parent::__construct();
	}

	public function index()
	{
		redirect("/admin/marketing/marketplace");
	}

	public function login(){
		$this->load->model('marketingAdminModel');

		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$this->template->assign(array('vendor'=>$vendor));
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function logout(){
		$this->load->model('marketingAdminModel');

		$vcode = $this->session->userdata('marketing');
		$this->marketingAdminModel->set_session_logout();

		pageRedirect("/admin/marketing/login?v=".$vcode, "", "top");
	}

	public function marketplace()
	{
		$params = array();
		$this->load->helper('readurl');
		$gabiaPageUrl = "http://interface.firstmall.kr/firstmall_plus/marketing.html";
		$html = readurl($gabiaPageUrl);
		$this->template->assign(array('gabiaPage'=>$html));
		$this->admin_menu();
		$this->tempate_modules();
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 입점마케팅 전체 행 갯수 */
	function file_rows(){
		$this->load->model('goodsmodel');
		$markets	= array('all','summary');
		foreach($markets AS $val){
			$last_update_date = '';
			if($mode == 'summary'){
				$tmp = config_load('partner','naver_update');
				if($tmp['naver_update']) $last_update_date = $tmp['naver_update'];
			}
			$query		= $this->goodsmodel->get_goods_all_partner_count($last_update_date,'view',true);
			$result		= mysqli_query($this->db->conn_id,$query);
			$data		= mysqli_fetch_array($result);
			$rows[$val]	= $data['cnt'];
		}


		return $rows;
	}

	public function marketplace_url()
	{
		/* 관리자 권한 체크 : 시작 */
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('marketplace_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model('categorymodel');

		if( !$this->managerInfo['manager_id']){
			$vendor = $this->session->userdata('marketing');
			if($vendor) $visible[$vendor] = true;
		}else{
			$visible['daum'] = true;
			$visible['ebay'] = true;
			$visible['nbp'] = true;
		}

		$navercheckout = config_load('navercheckout');

		if(!$navercheckout['naverpay_mall_id']){
			$navercheckout['naverpay_mall_id'] = $navercheckout['shop_id'];
		}
		if(!$navercheckout['naverpay_user_phone']){
			$navercheckout['naverpay_user_phone'] = $this->config_basic['companyPhone'];
		}
		if(!$navercheckout['naverpay_email']){
			$navercheckout['naverpay_email'] = $this->config_basic['companyEmail'];
		}
		if($navercheckout['naverpay_email']){
			$npay_email							= explode("@",$navercheckout['naverpay_email']);
			$navercheckout['naverpay_email_id']		= $npay_email[0];
			$navercheckout['naverpay_email_host']	= $npay_email[1];
		}

		foreach((array)$navercheckout['except_category_code'] as $k=>$row){
			$navercheckout['except_category_code'][$k]['category_name']  = $this->categorymodel->get_category_name($row['category_code']);
		}

		foreach((array)$navercheckout['except_goods'] as $k=>$row){
			$sql = "select g.goods_name,
			(select image from fm_goods_image where goods_seq=g.goods_seq and image_type='thumbCart' order by cut_number limit 1) image,
			(select price from fm_goods_option where goods_seq=g.goods_seq and default_option='y') price from
			fm_goods g where goods_seq=?";
			$query = $this->db->query($sql,$row['goods_seq']);
			$goods = $query->row_array();

			$navercheckout['except_goods'][$k]['goods_name'] = $goods['goods_name'];
			$navercheckout['except_goods'][$k]['image'] = $goods['image'];
			$navercheckout['except_goods'][$k]['price'] = $goods['price'];
		}

		$naver_wcs		= config_load('naver_wcs');
		$naver_mileage	= config_load('naver_mileage');
		$arrmarket		= config_load('marketing');

		// 마케팅 네이버 및 다음 파일 생성 사용 여부 호출 :: 2015-12-03 lwh
		$daum_use			= $this->config_basic['daum_use'];
		$naver_use			= $this->config_basic['naver_use']; # EP 2.0
		$naver_third_use		= $this->config_basic['naver_third_use']; # EP 3.0
		$partner_info			= config_load('partner');

		// 전달 이미지 설정 호출 lwh 2014-02-28
		$marketing_image = config_load('marketing_image');

		// 입점마케팅 전달 데이터 통합 설정 - 입점마케팅 상품명,카드무이자할부 leewh 2015-01-29
		$marketing_feed = config_load('marketing_feed');

		// 입점마케팅 상품 추가할인
		$marketing_sale = config_load('marketing_sale');

		// 팝업 불러오기
//		$this->load->helper('readurl');
//		$url = 'http://firstmall.kr/ec_hosting/marketing/marketplace_url_pop.php';
//		$contants = readurl($url);
//		$contants = iconv('euc-kr','utf-8',$contants);

		# ----------------------------------------------------------------------------------------------------------
		# 네이버페이 배송가능 그룹 조회
		$this->load->model("shippingmodel");
		$this->load->model("providermodel");
		$shipping_group_list = $this->shippingmodel->get_shipping_group_list(null,array('order_by'=>'shipping_provider_seq'));
		$npay_shipping_group = array();
		foreach($shipping_group_list as $group_data){

			$shipping_set_list	= $this->shippingmodel->load_shipping_set_list($group_data['shipping_group_seq']);

			$shipping_group_tmp = array();
			$set_data_tmp		= array();
			$set_shipping_add	= "";
			foreach($shipping_set_list as $shipping_set_seq => $set_data){

				// 네이버페이에서 사용가능한 배송정책인지 확인.
				if($set_data['npay_order_possible'] == "Y") $set_data_tmp[]	=$set_data['shipping_set_name'];

				//지역별 추가 배송비 - 이게 왜 들어가는지 모르겠음. 주석처리 :: 2017-02-16 lwh
				/*
				if($set_data['default_yn'] == "Y" && $set_data['add_use'] == "Y" && $set_data['shipping_opt_type']['add'] == "fixed"){
					$set_shipping_add = "지역별 추가배송비 ".number_format($set_data['shipping_cost']['add'][0])."원";
				}
				*/
			}

			if(count($set_data_tmp) > 0){

				$provider_data = $this->providermodel->get_provider_one($group_data['shipping_provider_seq']);

				if($set_shipping_add) $set_data_tmp[] = $set_shipping_add;

				if(serviceLimit('H_AD')){
					if($group_data['shipping_provider_seq'] > 1){
						$provider_info = $provider_data['provider_name'];
					}else{
						$provider_info = "[본사]";
					}
				}

				// 연결상품 통계 구하기 :: 2017-02-16 lwh
				$goods_cnt['goods']		= $group_data['target_goods_cnt'];
				$goods_cnt['package']	= $group_data['target_package_cnt'];
				$shipping_group_tmp['rel_goods_cnt']		= $goods_cnt;
				$shipping_group_tmp['shipping_group_seq']	= $group_data['shipping_group_seq'];
				$shipping_group_tmp['provider_shipping_use']= $group_data['provider_shipping_use'];
				$shipping_group_tmp['shipping_provider_seq']= $group_data['shipping_provider_seq'];
				$shipping_group_tmp['provider_info']		= $provider_info;
				$shipping_group_tmp['shipping_group_name']	= $group_data['shipping_group_name'];
				$shipping_group_tmp['shipping_set']			= $set_data_tmp;
			}

			if($shipping_group_tmp){
				$npay_shipping_group[$group_data['shipping_provider_seq']][] = $shipping_group_tmp;
			}
		}
		# ----------------------------------------------------------------------------------------------------------

		$target_count	= $this->file_rows();

		//npay 2.1 버튼설정
		$sel_npay_arr = array("pc_goods","mobile_goods");
		foreach($sel_npay_arr as $npay_style){
			if($navercheckout['npay_btn_'.$npay_style]){
				$code		= explode("-",$navercheckout['npay_btn_'.$npay_style]);
				$style_text = $code[0]."-".$code[1]."-".$code[2]."타입 (사이즈: ".$code[3].")";
				$size		= explode("×",$code[3]);
				$h			= $size[1];
			}else{
				$style_text = "";
				$$h			= "88";
			}
			$sel_npay_btn_text[$npay_style."_h"]	= $h;
			$sel_npay_btn_text[$npay_style]  = $style_text;
		}

		$this->template->assign(array(
			"visible"				=>$visible,
			"navercheckout"			=>$navercheckout,
			"sel_npay_btn_text"		=>$sel_npay_btn_text,
			"naver_wcs"				=>$naver_wcs,
			"naver_mileage"			=>$naver_mileage,
			"arrmarket"				=>$arrmarket,
			"marketing_image"		=>$marketing_image,
			"marketing_feed"		=>$marketing_feed,
			"marketing_sale"		=>$marketing_sale,
			"target_count"			=>$target_count,
			"daum_use"				=>$daum_use,
			"naver_use"				=>$naver_use, # EP 2.0
			"naver_third_use"		=>$naver_third_use, # EP 3.0
			"partner_info"			=>$partner_info,
			"pop_contants"			=>$contants,
			"npay_shipping"			=>$npay_shipping_group
		));

		$this->template->define(array('naverpay_desc'=>$this->skin."/marketing/naverpay_desc.html"));
		$this->template->define(array('npay_style_inc'=>$this->skin."/marketing/npay_btn_style.html"));

		if($this->session->userdata('marketing')){
			$this->load->model('marketingAdminModel');
			$vendor = $this->marketingAdminModel->vendors[$this->session->userdata('marketing')];
			$this->template->assign(array('vendor'=>$vendor));
		}

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	public function keyword()
	{
		$params = array();

		$gabiaPageUrl = "http://firstmall.kr/ec_hosting/marketing/keyword.php";

		$params['firstmall'] = urlencode(iconv('utf-8','euc-kr','yes'));
		$params['shopSno'] = urlencode(iconv('utf-8','euc-kr',$this->config_system['shopSno']));
		$params['domain'] = urlencode(iconv('utf-8','euc-kr',$_SERVER['HTTP_HOST']));
		$params['type'] = urlencode(iconv('utf-8','euc-kr',$this->config_system['service']['code']));

		/* 마케팅서비스 신청을 위한 파라미터 */
		$params['shopDomain'] = urlencode(iconv('utf-8','euc-kr',$this->config_system['domain']));
		$params['shopName'] = urlencode(iconv('utf-8','euc-kr',str_replace(' ','',$this->config_basic['shopName'])));
		$params['tel'] = urlencode(iconv('utf-8','euc-kr',$this->config_basic['companyPhone']));
		$params['email'] = urlencode(iconv('utf-8','euc-kr',$this->config_basic['companyEmail']));
		$params['name'] = urlencode(iconv('utf-8','euc-kr',$this->config_basic['ceo']));

		$paramsStrings = array();
		foreach($params as $k=>$v) $paramsStrings[] = $k."=".$v;

		$gabiaPageUrl .= "?" . implode('&',$paramsStrings);

		$this->template->assign(array('gabiaPageUrl'=>$gabiaPageUrl));

		$this->admin_menu();
		$this->tempate_modules();
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	### 다음쇼핑하우 입점신청
	public function marketplace_daumshopping_apply(){
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->helper('readurl');

		$url = "http://interface.firstmall.kr/firstmall_plus/request.php?cmd=daumshopping_apply&shopSno={$this->config_system['shopSno']}";
		$formHtml = readurl($url);
		$this->template->assign(array('formHtml'=>$formHtml));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	public function npay_btn_style_iframe(){

		$this->admin_menu();
		$this->tempate_modules();

		$navercheckout = config_load('navercheckout');


		$mode = $_GET['mode'];

		$code = explode("-",$navercheckout['npay_btn_'.$mode]);
		$sel_npay_btn['type']	= $code[0];
		$sel_npay_btn['color']	= $code[1];
		$sel_npay_btn['count']	= $code[2];

		$this->template->assign(array('mode'=>$mode,'sel_npay_btn'=>$sel_npay_btn,'navercheckout'=>$navercheckout));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");

	}

	# 네이버페이 버튼 스타일 선택 레이어 @2016-01-19 pjm
	public function npay_btn_style(){

		$this->admin_menu();
		$this->tempate_modules();
		$this->template->define(array("HTML_HEADER"=>$this->skin."/_modules/common/html_header.html"));

		$npay_btn = array();
		if($_GET['mode'] == "pc_goods"){
			$npay_btn[] = array('style'=>'A','color'=>1,'count'=>1,'size'=>'236×88');
			$npay_btn[] = array('style'=>'A','color'=>1,'count'=>2,'size'=>'285×88');
			$npay_btn[] = array('style'=>'B','color'=>1,'count'=>1,'size'=>'214×83');
			$npay_btn[] = array('style'=>'B','color'=>1,'count'=>2,'size'=>'261×83');
			$npay_btn[] = array('style'=>'C','color'=>1,'count'=>1,'size'=>'225×88');
			$npay_btn[] = array('style'=>'C','color'=>1,'count'=>2,'size'=>'272×88');
			$npay_btn[] = array('style'=>'C','color'=>2,'count'=>1,'size'=>'225×88');
			$npay_btn[] = array('style'=>'C','color'=>2,'count'=>2,'size'=>'227×88');
			$npay_btn[] = array('style'=>'C','color'=>3,'count'=>1,'size'=>'225×92');
			$npay_btn[] = array('style'=>'C','color'=>3,'count'=>2,'size'=>'272×92');
			$npay_btn[] = array('style'=>'D','color'=>1,'count'=>1,'size'=>'210×83');
			$npay_btn[] = array('style'=>'D','color'=>1,'count'=>2,'size'=>'251×83');
			$npay_btn[] = array('style'=>'D','color'=>2,'count'=>1,'size'=>'210×83');
			$npay_btn[] = array('style'=>'D','color'=>2,'count'=>2,'size'=>'251×83');
			$npay_btn[] = array('style'=>'D','color'=>3,'count'=>1,'size'=>'210×87');
			$npay_btn[] = array('style'=>'D','color'=>3,'count'=>2,'size'=>'251×87');
			$npay_btn[] = array('style'=>'E','color'=>1,'count'=>1,'size'=>'124×135');
			$npay_btn[] = array('style'=>'E','color'=>1,'count'=>2,'size'=>'124×135');
			$npay_btn[] = array('style'=>'E','color'=>2,'count'=>1,'size'=>'124×135');
			$npay_btn[] = array('style'=>'E','color'=>2,'count'=>2,'size'=>'124×135');
			$npay_btn[] = array('style'=>'E','color'=>3,'count'=>1,'size'=>'124×139');
			$npay_btn[] = array('style'=>'E','color'=>3,'count'=>2,'size'=>'124×139');
		}elseif($_GET['mode'] == "mobile_goods"){
			$npay_btn[] = array('style'=>'MA','color'=>1,'count'=>1,'size'=>'290×85');
			$npay_btn[] = array('style'=>'MA','color'=>1,'count'=>2,'size'=>'290×85');
			$npay_btn[] = array('style'=>'MB','color'=>1,'count'=>1,'size'=>'320×100');
			$npay_btn[] = array('style'=>'MB','color'=>1,'count'=>2,'size'=>'320×100');
		}

		$navercheckout = config_load('navercheckout');

		if($navercheckout['npay_btn_'.$_GET['mode']]){
			$npay_style = explode("-",$navercheckout['npay_btn_'.$_GET['mode']]);
		}

		$this->template->assign(array('mode'=>$_GET['mode']));
		$this->template->assign(array('sel_npay_style'=>$npay_style));
		$this->template->assign(array('npay_btn'=>$npay_btn));
		$this->template->assign(array('navercheckout'=>$navercheckout));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");


	}

	public function banner()
	{
		$params = array();

		$gabiaPageUrl = "http://firstmall.kr/ec_hosting/marketing/banner.php";

		$params['firstmall'] = urlencode(iconv('utf-8','euc-kr','yes'));
		$params['shopSno'] = urlencode(iconv('utf-8','euc-kr',$this->config_system['shopSno']));
		$params['domain'] = urlencode(iconv('utf-8','euc-kr',$_SERVER['HTTP_HOST']));
		$params['type'] = urlencode(iconv('utf-8','euc-kr',$this->config_system['service']['code']));

		/* 마케팅서비스 신청을 위한 파라미터 */
		$params['shopDomain'] = urlencode(iconv('utf-8','euc-kr',$this->config_system['domain']));
		$params['shopName'] = urlencode(iconv('utf-8','euc-kr',str_replace(' ','',$this->config_basic['shopName'])));
		$params['tel'] = urlencode(iconv('utf-8','euc-kr',$this->config_basic['companyPhone']));
		$params['email'] = urlencode(iconv('utf-8','euc-kr',$this->config_basic['companyEmail']));
		$params['name'] = urlencode(iconv('utf-8','euc-kr',$this->config_basic['ceo']));

		if($_GET["setpage"] != ""){
			$params['p'] = urlencode(iconv('utf-8','euc-kr',$_GET["setpage"]));
		}

		$paramsStrings = array();
		foreach($params as $k=>$v) $paramsStrings[] = $k."=".$v;

		$gabiaPageUrl .= "?" . implode('&',$paramsStrings);

		$this->template->assign(array('gabiaPageUrl'=>$gabiaPageUrl));

		$this->admin_menu();
		$this->tempate_modules();
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}
}

/* End of file marketing.php */
/* Location: ./app/controllers/admin/marketing.php */