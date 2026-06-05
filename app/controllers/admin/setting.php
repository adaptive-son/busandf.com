<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class setting extends admin_base {

	public function __construct() {
		parent::__construct();

		$this->load->model('authmodel');

		$this->template->assign('APP_USE',	$this->__APP_USE__);
		$this->template->assign('APP_ID',	$this->__APP_ID__);
		$this->template->assign('APP_SECRET',	$this->__APP_SECRET__);
		$this->template->assign('APP_PAGE',	$this->__APP_PAGE__);

		$this->template->define(array('require_info'=>$this->skin."/setting/_require_info.html"));
		$this->template->define(array('setting_menu'=>$this->_setting_menu_template_path()));

		$setting_menu = $this->uri->rsegments[count($this->uri->rsegments)];
		if($setting_menu=='manager_reg') $setting_menu = 'manager';
		if($setting_menu=='provider_reg') $setting_menu = 'provider';
		if($setting_menu=='multi_basic') $setting_menu = 'multi';
		if($setting_menu=='shipping_group_regist') $setting_menu = 'shipping_group';

		$this->template->assign(array('selected_setting_menu'=>$setting_menu));

	}

	public function index()
	{
		redirect('admin/setting/multi');
	}

	private function _setting_menu_template_path(){
		return $this->skin."/setting/_setting_menu.html";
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

	/* 판매환경 설정 */
	public function config()
	{
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		## sns 로그인&가입 관련
		$this->joinform_sns();

		$this->load->model('configsalemodel');

		$sc['type'] = 'mobile';
		$systemmobiles = $this->configsalemodel->lists($sc);
		$this->template->assign('systemmobiles',$systemmobiles['result']);

		$goodssql = "select goods_seq,goods_name  from fm_goods order by goods_seq desc limit 0,1";
		$goodsquery = $this->db->query($goodssql);
		$goodsdata = $goodsquery->row_array();
		$this->template->assign('goods_seq',$goodsdata['goods_seq']);
		$this->template->assign('goods_name',$goodsdata['goods_name']);

		$arrSystem			= ($this->config_system)?$this->config_system:config_load('system');
		$page_id_f_ar		= explode(",",$this->arrSns['page_id_f']);
		$page_name_ar		= explode(",",$this->arrSns['page_name_f']);
		$page_url_ar		= explode(",",$this->arrSns['page_url_f']);
		$page_app_link_f_ar	= explode(",",$this->arrSns['page_app_link_f']);
		foreach($page_id_f_ar as $pagen=>$v) {
			if(intval(str_replace("[","",str_replace("]","",$page_id_f_ar[$pagen])))){
				$pageloop['page_id_f']			= str_replace("[","",str_replace("]","",$page_id_f_ar[$pagen]));
				$pageloop['page_name_f']		= str_replace("[","",str_replace("]","",$page_name_ar[$pagen]));
				$pageloop['page_url_f']			= str_replace("[","",str_replace("]","",$page_url_ar[$pagen]));
				$pageloop['page_app_link_f'] = str_replace("[","",str_replace("]","",$page_app_link_f_ar[$pagen]));
				$this->arrSns['pageloop'][] = $pageloop;
			}
		}
		//pagelist session 삭제
		$unsetuserdata = array('access_token' => '', 'fbuser' => '');
		 $this->session->unset_userdata($unsetuserdata);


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

		$this->template->assign('redirect_uri_new','http://'.$_SERVER['HTTP_HOST'].'/admin/sns/config_facebook');

		$this->template->assign($this->arrSns);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign($arrSystem);
		$this->template->print_("tpl");
	}

	/* 일반 설정 */
	public function basic()
	{
		redirect('admin/setting/multi');
	}


	/* SEO 설정 */
	public function seo(){

		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_seo_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		$cfg_goods = config_load("goods");
		$arrSeoInfo	= ($this->seo)?$this->reserves:config_load('seo');

		if(is_file("{$_SERVER['DOCUMENT_ROOT']}/robots.txt")){
			$arrSEO['robots'];
			$fp		= fopen("{$_SERVER['DOCUMENT_ROOT']}/robots.txt", "r");
			$fstat	= fstat($fp);
			fclose($fp);

			$arrSeoInfo['robots']['size']	= $fstat['size'];
			$arrSeoInfo['robots']['time']	= date('Y-m-d H:i:s',$fstat['ctime']);
		}else{
			$arrSeoInfo['robots']['size']	= 'none';
			$arrSeoInfo['robots']['time']	= 'none';
		}

		if(is_file("{$_SERVER['DOCUMENT_ROOT']}/sitemap.xml")){
			$arrSEO['robots'];
			$fp		= fopen("{$_SERVER['DOCUMENT_ROOT']}/sitemap.xml", "r");
			$fstat	= fstat($fp);
			fclose($fp);

			$arrSeoInfo['sitemap']['size']	= $fstat['size'];
			$arrSeoInfo['sitemap']['time']	= date('Y-m-d H:i:s',$fstat['ctime']);
		}else{
			$arrSeoInfo['sitemap']['size']	= 'none';
			$arrSeoInfo['sitemap']['time']	= 'none';
		}


		$arrBasic = ($this->config_basic)?$this->config_basic:config_load('basic');

		if(isset($arrBasic['businessLicense']))$arrBasic['businessLicense'] = explode('-',$arrBasic['businessLicense']);
		if(isset($arrBasic['companyPhone']))$arrBasic['companyPhone'] = explode('-',$arrBasic['companyPhone']);
		if(isset($arrBasic['companyFax']))$arrBasic['companyFax'] = explode('-',$arrBasic['companyFax']);
		if(isset($arrBasic['companyZipcode']))$arrBasic['companyZipcode'] = explode('-',$arrBasic['companyZipcode']);
		if(isset($arrBasic['companyEmail']))$arrBasic['companyEmail'] = explode('@',$arrBasic['companyEmail']);
		if(isset($arrBasic['partnershipEmail']))$arrBasic['partnershipEmail'] = explode('@',$arrBasic['partnershipEmail']);
		if(count($arrBasic['companyPhone']) < 3){
			$arrBasic['companyPhone'][2] = $arrBasic['companyPhone'][1];
			$arrBasic['companyPhone'][1] = $arrBasic['companyPhone'][0];
			$arrBasic['companyPhone'][0] = '';
		}
		if(isset($arrBasic['shopBranch'])){
			if(is_array($arrBasic['shopBranch']))foreach($arrBasic['shopBranch'] as $codecd2){
				$codecd1 = substr($codecd2,0,3);
				list($groupcd1) = code_load('shopBranch',$codecd1);
				list($groupcd2) = code_load('shopBranch'.$codecd1,$codecd2);
				$ret[] = array(
					'groupcd1'=>$groupcd1['value'],
					'groupcd2'=>$groupcd2['value'],
					'codecd'=>$codecd2
				);
			}
			$arrBasic['shopBranch'] = $ret;
		}



		$reserve = ($this->reserves)?$this->reserves:config_load('reserve');
		$this->template->assign('reserve',$reserve);




		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign($arrBasic);
		$this->template->assign($arrSeoInfo);
		$this->template->print_("tpl");
	}

	/* 마케팅설정 */
	public function admin_marketing_conf()
	{
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();
		$marketing = ($this->marketing)?$this->marketing:config_load('marketing');

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign('marketing',$marketing);
		$this->template->print_("tpl");
	}

	/* SNS마케팅 설정 */
	public function snsconf()
	{
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_snsconf_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		$this->load->helper('admin');
		$facebookapi_popup = getGabiaPannel('facebookapi_popup');
		$this->template->assign(facebookapi_popup,$facebookapi_popup);

		$this->template->assign('snsgoods', 'goods');
		$this->template->assign('snsevent', 'event');
		$this->template->assign('snsboard', 'board');
		$arrBasic = ($this->config_basic)?$this->config_basic:config_load('basic');

		## 페이스북 좋아요 설정 2014.07.18
		$sc['type'] = 'fblike';
		$this->load->model('configsalemodel');
		$systemfblike = $this->configsalemodel->lists($sc);
		$this->template->assign('systemfblike',$systemfblike['result']);

		$this->template->define(array('tpl'=>$filePath,'sns_setting'=>$this->skin."/setting/joinform_sns.html"));

		## 좋아요 설정값
		$orders = config_load('order');
		$this->template->assign('fblike_ordertype',$orders['fblike_ordertype']);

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

		## sns 로그인&가입 관련
		$this->joinform_sns();

		/* 짧은 url 설정에 따른 안내 문구 추가 leewh 2014-12-04 */
		$set_url = true;
		$set_string = "";
		if (empty($this->arrSns['shorturl_app_id']) && empty($this->arrSns['shorturl_app_key'])) {
			$set_url = false;
			$set_string = "설정이 필요";
		}

		$shorturl_test = 'http://'.$this->config_system['subDomain'].'/goods/view?no=1';
		$shorturl		= get_shortURL($shorturl_test);

		if (in_array($shorturl, array("INVALID_LOGIN","INVALID_APIKEY"))) {
			$shorturl = "http://bit.ly/xxxxxxxx";
			if ($set_url) {
				$set_string = "제대로 설정되지 않았습니다. ‘설정’ 을 확인해 주세요";
			}
		}

		$snslogo = $this->config_system['snslogo'];
		$snslogo_exists = 0;
		if($snslogo && file_exists('.'.$snslogo) )
			$snslogo_exists = 1;		
		
		$this->template->assign('redirect_uri_new','http://'.$_SERVER['HTTP_HOST'].'/admin/sns/config_facebook');
		$this->template->assign('shorturl_test',$shorturl_test);
		$this->template->assign('shorturl',$shorturl);
		$this->template->assign('set_url',$set_url);
		$this->template->assign('set_string',$set_string);
		$this->template->assign('snslogo_exists',$snslogo_exists);
		$this->template->assign('aInstargramThumb', config_load('instargramThumb'));
		$this->template->define(array('shorturl_setting'=>$this->skin."/setting/snsconf_shorturl_setting.html"));

		$this->template->assign($arrBasic);
		$this->template->print_("tpl");
	}

	## SNS 및 외부 연동 기능 안내 : 자세히 팝업
	public function snsconf_detail(){

		$this->load->helper('admin');
		if($_GET['mode']) $snsconf_detail		= getGabiaPannel('snsconf_'.$_GET['mode']);
		echo $snsconf_detail;
	}

	/* 운영 설정 */
	public function operating(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_operating_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('operating');
		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}

		$realname = config_load('realname');
		$realname['adult_chk'] = "N";
		if( $realname['useRealname'] == 'Y' && $realname['realnameId'] && $realname['realnamePwd']) $realname['adult_chk'] = "Y";
		if( $realname['useRealnamephone'] == 'Y' && $realname['realnamephoneSikey'] && $realname['realnamePhoneSipwd']) $realname['adult_chk'] = "Y";
		if( $realname['useIpin'] == 'Y' && $realname['ipinSikey'] && $realname['ipinKeyString']) $realname['adult_chk'] = "Y";

		$this->template->assign('realname',$realname);

		$arrBasic = ($this->config_basic)?$this->config_basic:config_load('basic');
		$this->template->assign($arrBasic);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}
	/* PG 설정 */
	public function pg(){

		$this->admin_menu();
		$this->tempate_modules();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_pg_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		$arrBanner[0] = "pg_banner_inicis.jpg";
		$arrBanner[1] = "pg_banner_kcp.jpg";
		$arrBanner[2] = "pg_banner_lg.jpg";

		$rand = rand(0, 2);

		$banner = $arrBanner[$rand];
		
		$navercheckout = config_load('navercheckout');

		$this->template->assign(array('banner'=>$banner));
		$this->template->assign(array('rand'=>$rand));
		$this->template->assign('navercheckout',$navercheckout);

		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");


		$result = checkPgEnvironment($this->config_system['pgCompany']);
		if(!$result[0]){
			echo "<script type='text/javascript'>$.get('../../_firstmallplus/env_pg_interface', function(data){});</script>";
		}
	}
	
	/**
	 * PG사 정보 출력
	 */
	public function pgInfo(){
		$pgCompany = $_GET["pgCompany"];
		$filePath	= $this->template_path();
		$tmp = config_load($pgCompany);
		
		//추가 설정 부분
		switch($pgCompany){
			case "kakaopay" : //카카오 페이
				$tmp['arrKakaoCardCompany'] = code_load('kakaoCardCompanyCode');
				
				// 카카오 페이 추가로 인한 임시 코드값 삽입 :: 추후 삭제 요망
				if(!$tmp['arrKakaoCardCompany']){
					$arrKakaoCode['01'] = '비씨';
					$arrKakaoCode['07'] = '현대';
					$arrKakaoCode['13'] = '수협';
					$arrKakaoCode['21'] = '광주';
					$arrKakaoCode['27'] = '해외다이너스';
					$arrKakaoCode['02'] = '국민';
					$arrKakaoCode['08'] = '롯데자사';
					$arrKakaoCode['15'] = '우리';
					$arrKakaoCode['22'] = '전북';
					$arrKakaoCode['28'] = '해외AMX';
					$arrKakaoCode['03'] = '외환';
					$arrKakaoCode['11'] = '씨티';
					$arrKakaoCode['16'] = '하나SK';
					$arrKakaoCode['23'] = '제주';
					$arrKakaoCode['29'] = '해외JCB';
					$arrKakaoCode['04'] = '삼성';
					$arrKakaoCode['11'] = '한미';
					$arrKakaoCode['18'] = '주택';
					$arrKakaoCode['25'] = '해외비자';
					$arrKakaoCode['30'] = '해외디스커버';
					$arrKakaoCode['06'] = '신한';
					$arrKakaoCode['12'] = 'NH채움';
					$arrKakaoCode['19'] = '조흥(강원';
					$arrKakaoCode['26'] = '해외마스터';
					$arrKakaoCode['34'] = '은련';
					$arrKakaoCode['06'] = '신한(구LG)';
					code_save('kakaoCardCompanyCode',$arrKakaoCode);
					
					$tmp['arrKakaoCardCompany'] = code_load('kakaoCardCompanyCode');
				}
				
				foreach($tmp['arrKakaoCardCompany'] as $k=>$v){
					$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
				}
				
				$tmp["interestTerms"] = (int)$tmp["interestTerms"];
				break;
			case "daumkakaopay" : //다음카카오 페이
				$payment_opt_arr = array('CARD'=>'카드','MONEY'=>'카카오머니');
				foreach($tmp['payment_opt'] as $k => $opt){
					$tmp['payment_opt_str'][] = $payment_opt_arr[$opt];
				}
				$tmp['payment_opt_str'] = implode(' / ', $tmp['payment_opt_str']);
				
				if($tmp["interestTerms"] == 'auto'){
					$tmp["interestTerms"] = '자동';
				}else if($tmp["interestTerms"] == '01'){
					$tmp["interestTerms"] = '일시불 고정';
				}else{
					$tmp["interestTerms"] = (int)$tmp["interestTerms"] . ' 개월 고정';
				}
				break;
				
			case "paypal" : //페이팔
				if(!$tmp['paypal_currency']) $tmp['paypal_currency'] = "USD";
				break;
				
			case "kcp" : //KCP
				$tmp['arrKcpCardCompany'] = code_load('kcpCardCompanyCode');
				foreach($tmp['arrKcpCardCompany'] as $k=>$v){
					$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
				}
				if	($tmp['kcp_logo_val_img'])
					$tmp['kcp_logo_val_img_url']	= 'http://'.$_SERVER['HTTP_HOST'].str_replace(ROOTPATH, '/', $tmp['kcp_logo_val_img']);
					$tmp['shopName']	= $this->config_basic['shopName'];
					if($tmp) {
						if($this->isdemo['isdemo']){
							$tmp['mallCode'] = getstrcut($tmp['mallCode'],0,'*********');
							$tmp['merchantKey'] = getstrcut($tmp['merchantKey'],0,'******************');
						}
						$this->template->assign($tmp);
					}
				break;
				
			case "lg" : //lg유플러스
				$tmp['arrLgCardCompany'] = code_load('lgCardCompanyCode');
				foreach($tmp['arrLgCardCompany'] as $k=>$v){
					$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
				}
				break;
				
			case "inicis" : //이니시스
				$tmp['arrInicisCardCompany'] = code_load('inicisCardCompanyCode');
				
				$key_dir = './pg/inicis/key/'.$tmp['mallCode'];
				$arr = array(
						'keypass'=>'keypass.enc',
						'mcert'=>'mcert.pem',
						'mpriv'=>'mpriv.pem'
				);
				foreach($arr as $keyword => $keyfile){
					if(!file_exists($key_dir.'/'.$keyfile)){
						unset($arr[$keyword]);
					}
				}
				$this->template->assign($arr);
				
				$key_dir = './pg/inicis/key/'.$tmp['escrowMallCode'];
				$arr = array(
						'escrowKeypass'=>'keypass.enc',
						'escrowMcert'=>'mcert.pem',
						'escrowMpriv'=>'mpriv.pem'
				);
				foreach($arr as $keyword => $keyfile){
					if(!file_exists($key_dir.'/'.$keyfile)){
						unset($arr[$keyword]);
					}
				}
				$this->template->assign($arr);
				
				
				foreach($tmp['arrInicisCardCompany'] as $k=>$v){
					$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
				}
				break;
				
				
			case "kspay" : //KSNET
				$arrKspayCompany	= array(	'01'=>'비씨카드', '02'=>'국민카드', '03'=>'외환카드',
				'04'=>'삼성카드', '05'=>'신한카드', '08'=>'현대카드',
				'09'=>'롯데카드', '11'=>'한미은행', '12'=>'수협',
				'14'=>'우리은행', '15'=>'농협', '16'=>'제주은행',
				'17'=>'광주은행', '18'=>'전북은행', '19'=>'조흥은행',
				'23'=>'주택은행', '24'=>'하나은행', '26'=>'씨티은행',
				'25'=>'해외카드사', '99'=>'기타'	);
				$params						= config_load('kspay');
				$params['shopName']			= $this->config_basic['shopName'];
				$params['arrKspayCompany']	= $arrKspayCompany;
				
				$this->template->assign($params);
				
				break;
			case "eximbay" : 
				$exCur = code_load('eximbay_cur');
				
				foreach($exCur as $data){
					if($data["codecd"] == $tmp["eximbay_cur"]){
						$eximBayCur = $data["codecd"];
					}
				}
				
				$this->template->assign('eximBayCur',$eximBayCur);
				break;
			case "naverpay" :
				$navercheckout = config_load('navercheckout');
				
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
				$npay_shipping_group_cnt = count($npay_shipping_group);
				
				$this->template->assign('npay_shipping_group_cnt',$npay_shipping_group_cnt);
				$this->template->assign('navercheckout',$navercheckout);
				break;
		}
		
		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->assign('pgCompany',$pgCompany);
		$this->template->print_("tpl");
	}
	
	/* 카카오페이 설정 :: 2015-02-09 lwh */
	public function kakaopay(){
		$filePath	= $this->template_path();
		$tmp = config_load('kakaopay');
		$tmp['arrKakaoCardCompany'] = code_load('kakaoCardCompanyCode');

		// 카카오 페이 추가로 인한 임시 코드값 삽입 :: 추후 삭제 요망
		if(!$tmp['arrKakaoCardCompany']){
			$arrKakaoCode['01'] = '비씨';
			$arrKakaoCode['07'] = '현대';
			$arrKakaoCode['13'] = '수협';
			$arrKakaoCode['21'] = '광주';
			$arrKakaoCode['27'] = '해외다이너스';
			$arrKakaoCode['02'] = '국민';
			$arrKakaoCode['08'] = '롯데자사';
			$arrKakaoCode['15'] = '우리';
			$arrKakaoCode['22'] = '전북';
			$arrKakaoCode['28'] = '해외AMX';
			$arrKakaoCode['03'] = '외환';
			$arrKakaoCode['11'] = '씨티';
			$arrKakaoCode['16'] = '하나SK';
			$arrKakaoCode['23'] = '제주';
			$arrKakaoCode['29'] = '해외JCB';
			$arrKakaoCode['04'] = '삼성';
			$arrKakaoCode['11'] = '한미';
			$arrKakaoCode['18'] = '주택';
			$arrKakaoCode['25'] = '해외비자';
			$arrKakaoCode['30'] = '해외디스커버';
			$arrKakaoCode['06'] = '신한';
			$arrKakaoCode['12'] = 'NH채움';
			$arrKakaoCode['19'] = '조흥(강원';
			$arrKakaoCode['26'] = '해외마스터';
			$arrKakaoCode['34'] = '은련';
			$arrKakaoCode['06'] = '신한(구LG)';
			code_save('kakaoCardCompanyCode',$arrKakaoCode);

			$tmp['arrKakaoCardCompany'] = code_load('kakaoCardCompanyCode');
		}

		foreach($tmp['arrKakaoCardCompany'] as $k=>$v){
			$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
		}

		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}

	/* 다음카카오페이 설정 :: 2017-12-08 lwh */
	public function daumkakaopay(){
		$filePath		= $this->template_path();
		$kakaopay_conf	= config_load('daumkakaopay');
		
		// CID가 없을때 현재 상태 조회 기능 심사완료 이슈로 인해 제거 by hed 2018-05-02
		/*
		// CID가 없을 시 현재 상태 신청 상태 조회
		if(empty($kakaopay_conf['cid'])){
			$this->load->helper('readurl');
			
			$shopSno = $this->config_system['shopSno'];
			$service_code = $this->config_system['service']['code'];

			$firstmall_url = "http://firstmall.kr/ec_hosting/pg_apply/return/kakaopay.php";

			$params = array(
				'shopSno' => $shopSno,
				'service_code' => $service_code,
				'kakaopay_request_type' => "check",
			);

			$return = readurl($firstmall_url,$params);
			$return = json_decode($return);
			$return = get_object_vars($return);
			if(isset($return['cid'])){
				$kakaopay_conf['cid'] = $return['cid'];
			}
		}
		*/

		$this->template->define(array('tpl'=>$filePath));
		if($kakaopay_conf) $this->template->assign($kakaopay_conf);
		$this->template->print_("tpl");
	}

	/* 다음카카오페이 상태 조회 :: 2018-03-02 hed */
	public function daumkakaopayGetCorporation(){

		$this->load->helper('readurl');
		
		$shopSno = $this->config_system['shopSno'];
		$service_code = $this->config_system['service']['code'];

		$firstmall_url = "http://firstmall.kr/ec_hosting/pg_apply/return/kakaopay.php";
		$params = array(
			'shopSno' => $shopSno,
			'service_code' => $service_code,
			'kakaopay_request_type' => "get",
		);

		$return = readurl($firstmall_url,$params);
		$json_return = json_decode($return);
		$json_return = get_object_vars($json_return);
		if(empty($return) || empty($json_return['kakaopay_status'])){
			$return = array(
				'kakaopay_status' => 'NOTYET'
			);
			$return = json_encode($return);
		}
		echo $return;
		exit;
	}


	/* 페이코(Payco) 설정 :: 2016-07-26 pjm */
	public function payco(){
		$filePath	= $this->template_path();
		$tmp		= config_load('payco');

		if(!$tmp['payco_currency']) $tmp['payco_currency'] = "KRW";
		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}

	/* 페이팔(Paypal) 설정 :: 2016-07-26 pjm */
	public function paypal(){
		$filePath	= $this->template_path();
		$tmp		= config_load('paypal');
		if(!$tmp['paypal_currency']) $tmp['paypal_currency'] = "USD";
		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}

	/* 엑심베이(eximbay) 설정 :: 2016-07-26 pjm */
	public function eximbay(){

		$filePath	= $this->template_path();
		$tmp		= config_load('eximbay');
		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");

	}

	/* KCP 설정 */
	public function kcp(){
		$filePath	= $this->template_path();
		$tmp = config_load('kcp');
		$tmp['arrKcpCardCompany'] = code_load('kcpCardCompanyCode');
		foreach($tmp['arrKcpCardCompany'] as $k=>$v){
			$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
		}
		if	($tmp['kcp_logo_val_img'])
			$tmp['kcp_logo_val_img_url']	= 'http://'.$_SERVER['HTTP_HOST'].str_replace(ROOTPATH, '/', $tmp['kcp_logo_val_img']);
		$tmp['shopName']	= $this->config_basic['shopName'];
		$this->template->define(array('tpl'=>$filePath));

		if($tmp) {
			if($this->isdemo['isdemo']){
				$tmp['mallCode'] = getstrcut($tmp['mallCode'],0,'*********');
				$tmp['merchantKey'] = getstrcut($tmp['merchantKey'],0,'******************');
			}
			$this->template->assign($tmp);
		}
		$this->template->print_("tpl");
	}
	/* LG유플러스 설정 */
	public function lg(){
		$filePath	= $this->template_path();
		$tmp = config_load('lg');
		$tmp['arrLgCardCompany'] = code_load('lgCardCompanyCode');
		foreach($tmp['arrLgCardCompany'] as $k=>$v){
			$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
		}
		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}
	/* 이니시스 설정 */
	public function inicis(){
		$filePath	= $this->template_path();
		$tmp = config_load('inicis');
		$tmp['arrInicisCardCompany'] = code_load('inicisCardCompanyCode');

		$key_dir = './pg/inicis/key/'.$tmp['mallCode'];
		$arr = array(
			'keypass'=>'keypass.enc',
			'mcert'=>'mcert.pem',
			'mpriv'=>'mpriv.pem'
		);
		foreach($arr as $keyword => $keyfile){
			if(!file_exists($key_dir.'/'.$keyfile)){
				unset($arr[$keyword]);
			}
		}
		$this->template->assign($arr);

		$key_dir = './pg/inicis/key/'.$tmp['escrowMallCode'];
		$arr = array(
			'escrowKeypass'=>'keypass.enc',
			'escrowMcert'=>'mcert.pem',
			'escrowMpriv'=>'mpriv.pem'
		);
		foreach($arr as $keyword => $keyfile){
			if(!file_exists($key_dir.'/'.$keyfile)){
				unset($arr[$keyword]);
			}
		}
		$this->template->assign($arr);


		foreach($tmp['arrInicisCardCompany'] as $k=>$v){
			$tmp['arrCardCompany'][$v['codecd']]=$v['value'];
		}

		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}

	/* 올엣페이 설정 */
	public function allat(){
		$filePath	= $this->template_path();
		$tmp = config_load('allat');

		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}

	/* KSPAY 설정 */
	public function kspay(){
		$arrKspayCompany	= array(	'01'=>'비씨카드', '02'=>'국민카드', '03'=>'외환카드',
										'04'=>'삼성카드', '05'=>'신한카드', '08'=>'현대카드',
										'09'=>'롯데카드', '11'=>'한미은행', '12'=>'수협',
										'14'=>'우리은행', '15'=>'농협', '16'=>'제주은행',
										'17'=>'광주은행', '18'=>'전북은행', '19'=>'조흥은행',
										'23'=>'주택은행', '24'=>'하나은행', '26'=>'씨티은행',
										'25'=>'해외카드사', '99'=>'기타'	);
		$params						= config_load('kspay');
		$params['shopName']			= $this->config_basic['shopName'];
		$params['arrKspayCompany']	= $arrKspayCompany;

		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign($params);
		$this->template->print_("tpl");
	}
	
	//네이버 페이 설정 2017-06-09
	public function naverpay(){
		/* 관리자 권한 체크 : 시작 */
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
		
		$this->load->model('categorymodel');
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
		
		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	/* 무통장설정 */
	public function bank(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_bank_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		###
		$this->load->model('usedmodel');
		$banks = $this->usedmodel->autodeposit_check();
		$this->template->assign(array('bankChk'=>$banks['chk'],'bankCount'=>$banks['count']));

		/* 계좌설정 정보 */
		$loop = config_load('bank');
		if(!$loop)$loop[0]['account'] = '';

		/* 반품배송비 입금계좌설정 정보 */
		$loop2 = config_load('bank_return');
		if(!$loop2)$loop2[0]['account'] = '';

		/* 무통장 입금확인 서비스 신청정보 :: 2015-10-19 lwh */
		$auto_status	= $this->config_system['autodeposit_status'];
		if($auto_status == '0' || $auto_status == '1' || $auto_status == '8')
				$autodeposit_status = 'S';
		else	$autodeposit_status = 'F';
		$this->template->assign(array('autodeposit_status' => $autodeposit_status, 'status_code' => $auto_status));

		$cid = $this->usedmodel->getEncodeBankda();
		$this->template->assign(array('cid' => $cid));

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign('loop',$loop);
		$this->template->assign('loop2',$loop2);
		$this->template->print_("tpl");
	}

	public function bank_payment(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}
		$sms_call = "req_domain=".$domain."&req_mallid=".$mall_id."&req_type=BANK&req_url=/myhg/mylist/spec/firstmall/bank/index.php";
		$sms_call = makeEncriptParam($sms_call);

		$this->template->assign('param',$sms_call);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function bank_history(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}
		$sms_call = "req_domain=".$domain."&req_mallid=".$mall_id."&req_type=BANK&req_url=/myhg/mylist/spec/firstmall/bank/index.php";
		$sms_call = makeEncriptParam($sms_call);

		$this->template->assign('param',$sms_call);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 회원설정 */
	public function member(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_member_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}
		// setting_member_act

		if(isset($_GET['grade']) && $_GET['grade']=='modify'){
			$this->template->assign('grade',$_GET['grade']);
			$this->template->assign('seq',$_GET['seq']);
		}

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}
	### 회원설정 - 실명확인
	public function realname(){
		$filePath	= $this->template_path();
		$realname = config_load('realname');

		$status = $realname['useIpin'] == "Y" ? "아이핀 사용" : "아이핀 미사용";

		if($status) $status .= ",";
		$status .= $realname['useRealnamephone'] == "Y" ? "휴대폰본인인증 사용" : "휴대폰본인인증 미사용";

		$arrBasic = ($this->config_basic)?$this->config_basic:config_load('basic');

		switch ($arrBasic['operating']){
			case 'general'	:	$operating_str = '일반';		break;
			case 'member'	:	$operating_str = '회원전용';	break;
			case 'adult'	:	$operating_str = '성인전용';	 break;
		}

		$member_config = config_load('member');
		$this->template->assign('dormancy',$member_config['dormancy']);

		$this->template->assign('operating',$arrBasic['operating']);
		$this->template->assign('operating_str',$operating_str);

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign('status',$status);

		if($realname) {
			if($this->isdemo['isdemo']) {
				$realname['ipinSikey'] = getstrcut($realname['ipinSikey'],0,'*********');
				$realname['realnameId'] = getstrcut($realname['realnameId'],0,'*********');
				$realname['ipinKeyString'] = getstrcut($realname['ipinKeyString'],0,'*********');
				$realname['realnamePwd'] = getstrcut($realname['realnamePwd'],0,'*********');
			}
			$this->template->assign($realname);
		}
		$this->template->print_("tpl");
	}

	### 회원설정 - 이용약관
	public function agreement(){
		$filePath	= $this->template_path();
		$member = config_load('member');

		$this->template->define(array('tpl'=>$filePath));
		if($member) $this->template->assign($member);
		$this->template->print_("tpl");
	}
	### 회원설정 - 개인정보처리
	public function privacy(){

		$filePath	= $this->template_path();
		$member = config_load('member');
		if(!$member['policy_third_party'] || $member['policy_third_party'] == '<p><br></p>'){
			$default_third_party = '<table cellpadding="0" cellspacing="0" width="100%"><tbody><tr><td style="background-color:#ECECEC;line-height:25px;padding-left:5px;border-left:1px solid #AAAAAA;border-top:1px solid #AAAAAA;" width="70px">제공받는자</td><td style="line-height:25px;padding-left:5px;border-left:1px solid #AAAAAA;border-top:1px solid #AAAAAA;border-right:1px solid #AAAAAA;">{sellerName}</td></tr><tr><td style="background-color:#ECECEC;line-height:25px;padding-left:5px;border-left:1px solid #AAAAAA;border-top:1px solid #AAAAAA;">목적</td><td style="line-height:25px;padding-left:5px;border-left:1px solid #AAAAAA;border-top:1px solid #AAAAAA;border-right:1px solid #AAAAAA;">상품 및 경품(서비스) 배송(전송), 제품 설치, 반품, 환불, 고객상담 등 정보통신서비스제공계약 및 전자상거래(통신판매)계약의 이행을 위해 필요한 업무의 처리</td></tr><tr><td style="background-color:#ECECEC;line-height:25px;padding-left:5px;border-left:1px solid #AAAAAA;border-top:1px solid #AAAAAA;">항목</td><td style="line-height:25px;padding-left:5px;border-left:1px solid #AAAAAA;border-top:1px solid #AAAAAA;border-right:1px solid #AAAAAA;">성명, 전화번호, 휴대폰번호, 배송지 주소, 이메일주소, 통관고유부호(선택시)</td></tr><tr><td style="background-color: rgb(236, 236, 236); line-height: 25px; padding-left: 5px; border-left: 1px solid rgb(170, 170, 170); border-top: 1px solid rgb(170, 170, 170); border-bottom: 1px solid rgb(170, 170, 170); height: 27px;">보유기간</td><td style="line-height: 25px; padding-left: 5px; border-width: 1px; border-style: solid; border-color: rgb(170, 170, 170); height: 27px;">서비스 이용기간 동안 보관</td></tr></tbody></table>';
			
			$sql = "
				INSERT INTO `fm_config` (`groupcd`, `codecd`, `value`, `regist_date`) VALUES ('member', 'policy_third_party', '".$default_third_party."', now())
				ON DUPLICATE KEY
				UPDATE `value` = '".$default_third_party."', `regist_date` = now()
			";
			$this->db->query($sql);
			
			$member['policy_third_party'] = $default_third_party;
		}

		$url = "http://".$_SERVER['HTTP_HOST'];

		$this->template->assign(array('member_url'=>$url."/mypage/myinfo",'privacy_url'=>$url."/service/"));
		$this->template->define(array('tpl'=>$filePath));
		if($member) $this->template->assign($member);
		$this->template->print_("tpl");
	}
	### 회원설정 - 개인정보처리 - 개인정보 3자제공동의
	public function privacy_third_party(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		$member = config_load('member');
		if($member) $this->template->assign($member);

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}
	### 회원설정 - 개인정보처리 - 개인정보 3자제공동의 ajax
	public function ajax_third_party(){
		$member_config = config_load('member','policy_third_party');
		echo $member_config['policy_third_party'];
	}
	### 회원설정 - 가입
	public function joinform(){
		$filePath	= $this->template_path();

		$this->typeNames = array(
		'text'		=> '텍스트박스',
		'select'   	=> '셀렉트박스',
		'radio'		=> '여러개 중 택1',
		'checkbox'	=> '체크박스',
		'textarea'	=> '에디트박스'
		);

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('member');
		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}

		$surveyFilePath = dirname($filePath)."/_survey.htm";
		$this->template->define(array('surveyForm'=>$surveyFilePath));

		$tmp = config_load('joinform');

		//추가 조건 있는지 확인
		$qry = "select count(*) as cnt, max(joinform_seq) as maxid from fm_joinform";
		$query = $this->db->query($qry);
		$sub_row = $query -> row_array();
		$this->template->assign('sub_cnt',$sub_row);

		//일반가입 정보
		$qry = "select * from fm_joinform where join_type = 'user' order by sort_seq";
		$query = $this->db->query($qry);
		$user_arr = $query -> result_array();
		foreach ($user_arr as $datarow){
			$datarow['label_ctype'] = $this->typeNames[$datarow['label_type']];
			$user_sub[] = $datarow;
		}
		$this->template->assign('user_sub', $user_sub);

		//사업자가입 정보
		$qry = "select * from fm_joinform where join_type = 'order' order by sort_seq";
		$query = $this->db->query($qry);
		$order_arr = $query -> result_array();
		foreach ($order_arr as $datarow){
			$datarow['label_ctype'] = $this->typeNames[$datarow['label_type']];
			$order_sub[] = $datarow;
		}
		$this->template->assign('order_sub',$order_sub);

		$snsinfo = array();
		$snsinfo['페이스북']= array("email"=>2,"name"=>1,"sex"=>1,"birthday"=>1,"nickname"=>0);
		$snsinfo['트위터'] = array("email"=>0,"name"=>0,"sex"=>0,"birthday"=>0,"nickname"=>0);
		$snsinfo['네이버']	= array("email"=>2,"name"=>2,"sex"=>2,"birthday"=>2,"nickname"=>2);
		$snsinfo['카카오']	= array("email"=>0,"name"=>0,"sex"=>0,"birthday"=>0,"nickname"=>1);
		$snsinfo['다음']	= array("email"=>0,"name"=>0,"sex"=>0,"birthday"=>0,"nickname"=>1);
		$snsinfo['인스타그램']	= array("email"=>0,"name"=>0,"sex"=>0,"birthday"=>0,"nickname"=>1);

		## sns 로그인&가입 관련
		$this->joinform_sns();

		$this->template->assign(array('snsinfo'=>$snsinfo));

		if( (str_replace("-","",$this->config_system['service']['setting_date']) < '20121009') ){
			$this->template->assign('service_setting_date_ck', true);
		}

		$find_idpass = config_load('find_idpass');
		$this->template->assign($find_idpass);

		$this->template->define(array('tpl'=>$filePath,'sns_setting'=>$this->skin."/setting/joinform_sns.html"));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}


	public function joinform_sns(){

		$fquery = $this->db->query("select count(A.member_seq) as total from fm_membersns A LEFT JOIN fm_member B ON A.member_seq = B.member_seq WHERE A.rute = 'facebook' and B.status = 'done' ");
		$snsftotal = $fquery->row_array();

		$tquery = $this->db->query("select count(A.member_seq) as total from fm_membersns A LEFT JOIN fm_member B ON A.member_seq = B.member_seq WHERE A.rute = 'twitter' and B.status = 'done' ");
		$snsttotal = $tquery->row_array();

		$nquery = $this->db->query("select count(A.member_seq) as total from fm_membersns A LEFT JOIN fm_member B ON A.member_seq = B.member_seq WHERE A.rute = 'naver'  and B.status = 'done' ");
		$snsntotal = $nquery->row_array();

		$kquery = $this->db->query("select count(A.member_seq) as total from fm_membersns A LEFT JOIN fm_member B ON A.member_seq = B.member_seq WHERE A.rute = 'kakao'  and B.status = 'done' ");
		$snsktotal = $kquery->row_array();

		$dquery = $this->db->query("select count(A.member_seq) as total from fm_membersns A LEFT JOIN fm_member B ON A.member_seq = B.member_seq WHERE B.rute = 'daum'  and B.status = 'done' ");
		$snsdtotal = $dquery->row_array();

		$iquery = $this->db->query("select count(A.member_seq) as total from fm_membersns A LEFT JOIN fm_member B ON A.member_seq = B.member_seq WHERE A.rute = 'instagram'  and B.status = 'done' ");
		$snsitotal = $iquery->row_array();

		$this->arrSns['total_f']  = ($snsftotal['total']);
		$this->arrSns['total_t']  = ($snsttotal['total']);
		$this->arrSns['total_c']  = ($snsctotal['total']);
		$this->arrSns['total_n']  = ($snsntotal['total']);		//네이버 가입회원
		$this->arrSns['total_k']  = ($snsktotal['total']);		//카카오 로그인
		$this->arrSns['total_d']  = ($snsdtotal['total']);		//다음 로그인
		$this->arrSns['total_i']  = ($snsitotal['total']);		//인스타그램 로그인

		if($this->isdemo['isdemo']) {
			$this->arrSns['key_m'] = getstrcut($this->arrSns['key_m'],0,'*********');
			$this->arrSns['key_c'] = getstrcut($this->arrSns['key_c'],0,'*********');
			$this->arrSns['secret_c'] = getstrcut($this->arrSns['secret_c'],0,'*********');
		}

		# 네아로 클라이언트ID 또는 Secret Key 값이 없을때 서비스 저장정보 초기화.
		if(!$this->arrSns['nid_client_id'] || !$this->arrSns['nid_client_secret']){
			$this->arrSns['nid_client_id']		= '';
			$this->arrSns['nid_client_secret']	= '';
			$this->arrSns['nid_client_url']		= '';
			$this->arrSns['nid_service_name']	= '';
			$this->arrSns['nid_client_name']	= '';
			$this->arrSns['nid_icon_url']		= '';
		}
		if($this->arrSns['nid_client_id'] || $this->arrSns['nid_client_secret']){
			$this->arrSns['key_n']		= '';
			$this->arrSns['secret_n']	= '';
		}else{
			$this->arrSns['nid_client_id']		= $this->arrSns['key_n'];
			$this->arrSns['nid_client_secret']	= $this->arrSns['secret_n'];
		}

		$this->arrSns['nid_icon_noimg'] = "/data/icon/common/nid_noimg.gif";

		if(strstr($this->arrSns['nid_icon_url'],"nid_noimg")){
				$this->arrSns['nid_icon_url'] = "";
		}

		if($this->arrSns['nid_client_url']){
			$nid_client_url = json_decode($this->arrSns['nid_client_url']);
			if(is_object($nid_client_url)){
				$nid_client_url = (array)$nid_client_url;
				if(is_array($nid_client_url['pcweb'])){
					$nid_client_url_pcweb = $nid_client_url['pcweb'][0];
				}else{
					$nid_client_url_pcweb = $nid_client_url['pcweb'];
				}
				if(is_array($nid_client_url['mobileweb'])){
					$nid_client_url_mobileweb = $nid_client_url['mobileweb'][0];
				}else{
					$nid_client_url_mobileweb = $nid_client_url['mobileweb'];
				}
				$this->arrSns['nid_client_url_web']		= str_replace("http://","",str_replace("https://","",$nid_client_url_pcweb));
				$this->arrSns['nid_client_url_mobile']	= str_replace("http://","",str_replace("https://","",$nid_client_url_mobileweb));
			}
		}

		# SNS별 가입및 로그인 선택 레이어창 타이틀 아이콘
		$this->arrSns['facebook_logo']	= "<img src='/admin/skin/default/images/sns/sns_f0.gif' alt='facebook' align='absmiddle' />";
		$this->arrSns['nid_logo']		= "<img src='/admin/skin/default/images/sns/sns_n0.gif' alt='naver' align='absmiddle' />";
		$this->arrSns['kakao_logo']		= "<img src='/admin/skin/default/images/sns/sns_k0.gif' alt='kakao' align='absmiddle' />";
		$this->arrSns['daum_logo']		= "<img src='/admin/skin/default/images/sns/sns_d0.gif' alt='daum' align='absmiddle' />";
		$this->arrSns['twitter_logo']	= "<img src='/admin/skin/default/images/sns/sns_t0.gif' alt='twitter' align='absmiddle'/>";
		$this->arrSns['instagram_logo']	= "<img src='/admin/skin/default/images/sns/sns_i0.gif' alt='instagram' align='absmiddle'/>";

		$this->template->assign(array('sns'=>$this->arrSns));

	}


	### 회원설정 - 승인/혜택
	public function approval(){
		$filePath	= $this->template_path();
		$tmp = config_load('member');

		$this->template->assign(array('sns'=>$this->arrSns));

		$this->template->define(array('tpl'=>$filePath));
		if($tmp) $this->template->assign($tmp);
		$this->template->print_("tpl");
	}

	public function split_date($date)
	{
		return substr($date,0,4)."년 ".substr($date,5,2)."월 ".substr($date,8,2)."일";
	}

	public function calculate_date($start_month,$chg_day,$chg_term,$chk_term,$keep_term){

		$this->load->model('membermodel');
		$data = $this->membermodel->calculate_date($start_month,$chg_day,$chg_term,$chk_term,$keep_term,'setting');

		$tmp_date = array();
		foreach($data['chg_text'] as $date)
			$tmp_date[] = $this->split_date($date);
		$result['chg_text'] = implode("<br/>",$tmp_date);

		$tmp_date = array();
		foreach($data['chk_text_start'] as $k=> $date)
			$tmp_date[] = $this->split_date($date)." ~ ".$this->split_date($data['chk_text_end'][$k]);
		$result['chk_text'] = implode("<br/>",$tmp_date);

		$tmp_date = array();
		foreach($data['keep_text_start'] as $k=> $date)
			$tmp_date[] = $this->split_date($date)." ~ ".$this->split_date($data['keep_text_end'][$k]);
		$result['keep_text'] = implode("<br/>",$tmp_date);

		$result['next_grade_date'] = $this->split_date($data['next_grade_date']);

		return $result;
	}

	public function grade_ajax()
	{
		$start_month = $_GET['start_month'];
		$chg_day = $_GET['chg_day'];
		$chg_term = $_GET['chg_term'];
		$chk_term = $_GET['chk_term'];
		$keep_term = $_GET['keep_term'];

		$result = $this-> calculate_date($start_month,$chg_day,$chg_term,$chk_term,$keep_term);
		echo json_encode($result);
	}

	### 회원설정 - 등급
	public function grade(){

		$filePath	= $this->template_path();

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('grade');
		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}

		$this->load->model('membermodel');
		$list = $this->membermodel->find_group_cnt_list();
		$totalcount	 = get_rows('fm_member',array('status !='=>'withdrawal'));

		$grade_clone = config_load('grade_clone');

		$grade_clone['chg_text'] = "";
		$grade_clone['chk_text'] = "";
		$grade_clone['keep_text'] = "";
		$next_grade_date = "";
		$month = $grade_clone['start_month'] ? $grade_clone['start_month'] : '1';

		if($grade_clone['chg_day']){
			$result = $this->calculate_date($month,$grade_clone['chg_day'],$grade_clone['chg_term'],$grade_clone['chk_term'],$grade_clone['keep_term']);
		}

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign('result',$result);
		$this->template->assign('clone',$grade_clone);
		$this->template->assign('tot',$totalcount);
		if($list) $this->template->assign(array('loop'=>$list,'gcount'=>count($list)));
		$this->template->print_("tpl");
	}
	public function calcu_month($case, $month, $alpha, $prv=0){
		switch($case){
			case "add":
				$month = $month + $alpha;
				$month = $month - 1;
				break;
			case "chk":
				$month = $month - $alpha - 1;
				$month = $month + $prv;
				if($month<1) $month = 36 + ($month);
				break;
			case "calcu":
				$month += $alpha;
				break;
		}
		$month = $month % 12;
		if($month == 0) $month  = 12;
		return $month;
	}

	public function grade_write(){
		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}
	public function grade_modify(){
		$filePath	= $this->template_path();

		### SERVICE CHECK
		if(!$_GET['group_seq']){
			$this->load->model('usedmodel');
			$result = $this->usedmodel->used_service_check('grade');
			if(!$result['type']){
				$this->load->model('membermodel');
				$list = $this->membermodel->find_group_list();
				if(count($list)>3){
					$callback = "parent.formMove('grade',4);";
					openDialogAlert("더 이상 생성하실 수 없습니다.",400,150,'parent',$callback);
					exit;
				}
			}
		}

		$icons = find_icons();

		###
		$this->db->where('group_seq', $_GET['group_seq']);
		$query = $this->db->get('fm_member_group');
		foreach ($query->result_array() as $row){
			if(preg_match('/a:/',$row['order_sum_use'])) $row['order_sum_arr'] = unserialize($row['order_sum_use']);
			$returnArr[] = $row;
		}

		$sql = "SELECT
						distinct A.*, B.*
					FROM
						fm_member_group_issuegoods A
						LEFT JOIN
						(SELECT
							g.goods_seq, g.goods_name, o.price
						FROM
							fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y') B ON A.goods_seq = B.goods_seq
					WHERE
						A.group_seq = '{$returnArr[0]['group_seq']}'";
		$query = $this->db->query($sql);
		foreach ($query->result_array() as $row){
			$limit_goods[] = $row;
		}
		if($limit_goods) $this->template->assign('issuegoods',$limit_goods);

		###
		$this->load->model('categorymodel');
		$this->db->where('group_seq', $returnArr[0]['group_seq']);
		$query = $this->db->get('fm_member_group_issuecategory');
		foreach ($query->result_array() as $row){
			$row['title'] =  $this->categorymodel->get_category_name($row['category_code']);
			$limit_cate[] = $row;
		}
		if($limit_cate) $this->template->assign('issuecategorys',$limit_cate);
		//print_r($limit_cate);

		$this->template->define(array('tpl'=>$filePath));
		if($icons) $this->template->assign('icons',$icons);
		if($returnArr) $this->template->assign('data',$returnArr[0]);
		$this->template->print_("tpl");
	}
	### 회원설정 - 로그아웃/탈퇴/재가입
	public function withdraw(){
		$filePath	= $this->template_path();
		$tmp = config_load('member');
		$realname = config_load('realname');
		if(!$tmp['modifyPW']) $tmp['modifyPW']= "N";
		if(!$tmp['modifyPWMin']) $tmp['modifyPWMin']= "180";

		$auth = config_load('master','sms_auth'); // 보안키
		$sms_api_key = $auth['sms_auth'];
		$send_phone = getSmsSendInfo(); // 발신번호인증
		// 보안키 및 발신번호 미인증시 처리
		if($sms_api_key && $send_phone){
			$sms_st = 'Y';
		}else{
			if(!$send_phone)	$sms_st = '2';
			if(!$sms_api_key)	$sms_st = '1';
		}

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign('sms_st',$sms_st);
		if($tmp) $this->template->assign($tmp);
		if($realname) $this->template->assign($realname);
		$this->template->print_("tpl");
	}

	/* 주문설정 */
	public function order(){
		$this->admin_menu();
		$this->tempate_modules();
		$orders = config_load('order');

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_order_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('buy_confirm');
		if(!$result['type']){
			$this->template->assign('buy_confirm_service_limit','Y');
			$orders['buy_confirm_use'] = 0;
		}
		$result = $this->usedmodel->used_service_check('multi_shipping');
		if(!$result['type']){
			$this->template->assign('multi_shipping_service_limit','Y');
		}

		###
		$domain = str_replace("www.","",$_SERVER["SERVER_NAME"]);
		$pattern = array(".com",".net",".org",".biz",".info",".name",".kr",".co.kr",".or.kr",".pe.kr",".asia",".me",".cc",".cn",".tv",".in",".tw",".mobi");
		preg_match('/[a-z\d\-]+('.implode("|",$pattern).')/i',$domain, $match);
		$resDomain = $match[0];
		$this->template->assign('domain',$resDomain);

		if($this->config_system['hiworks_request']=="Y"){
			if(isset($this->config_system['webmail_admin_id']) && isset($this->config_system['webmail_domain'])){
				$this->template->assign('webmail_admin_id', $this->config_system['webmail_admin_id']);
				$this->template->assign('webmail_domain', $this->config_system['webmail_domain']);
			}else{
				$this->load->helper("environment");
				callSetEnvironment(false);
			}
		}

		$qry = "select * from fm_return_reason where return_type='coupon' order by idx asc";
		$query = $this->db->query($qry);
		$reasoncouponLoop = $query -> result_array();
		$this->template->assign('reasoncouponLoop',$reasoncouponLoop);

		$qry = "select * from fm_return_reason where return_type!='coupon' order by idx asc";
		$query = $this->db->query($qry);
		$reasonLoop = $query -> result_array();
		$this->template->assign('reasonLoop',$reasonLoop);

		if	(!$this->scm_cfg)	$this->scm_cfg	= config_load('scm');
		$this->template->assign(array('scm_cfg' => $this->scm_cfg));

		$this->template->define(array('order_process'=>$this->skin."/setting/_order_process.html"));
		$this->template->assign('hiworks_request', $this->config_system['hiworks_request']);
		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign($orders);
		$this->template->print_("tpl");
	}

	/* 주문설정 */
	public function sale(){
		$this->admin_menu();
		$this->tempate_modules();
		$orders = config_load('order');

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_sale_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		###
		$domain = str_replace("www.","",$_SERVER["SERVER_NAME"]);
		$pattern = array(".com",".net",".org",".biz",".info",".name",".kr",".co.kr",".or.kr",".pe.kr",".asia",".me",".cc",".cn",".tv",".in",".tw",".mobi");
		preg_match('/[a-z\d\-]+('.implode("|",$pattern).')/i',$domain, $match);
		$resDomain = $match[0];
		$this->template->assign('domain',$resDomain);

		if($this->isdemo['isdemo']){
			$this->config_system['webmail_domain'] = getstrcut($this->config_system['webmail_domain'],0,'*********');
			$this->config_system['webmail_admin_id'] = getstrcut($this->config_system['webmail_admin_id'],0,'*********');
			$this->config_system['webmail_key'] = getstrcut($this->config_system['webmail_key'],0,'*********');
		}

		$this->template->assign('webmail_admin_id', $this->config_system['webmail_admin_id']);
		$this->template->assign('webmail_domain', $this->config_system['webmail_domain']);
		$this->template->assign('webmail_key', $this->config_system['webmail_key']);

		$this->template->assign('hiworks_request', $this->config_system['hiworks_request']);
		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));

		$this->template->assign($orders);
		$this->template->print_("tpl");
	}

	/* 주문설정 */
	public function reserve(){
		$this->admin_menu();
		$this->tempate_modules();
		$reserves = ($this->reserves)?$this->reserves:config_load('reserve');
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_reserve_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		if(!$reserves['point_use']) $reserves['point_use'] = "N";
		if(!$reserves['cash_use']) $reserves['cash_use'] = "N";
		if(!$reserves['default_point_type']) $reserves['default_point_type'] = "per";
		if($reserves['reserve_year']=='') $reserves['reserve_year'] = 0;
		if($reserves['point_year']=='') $reserves['point_year'] = 0;
		if(!$reserves['reserve_direct']) $reserves['reserve_direct'] = "24";
		if(!$reserves['point_direct']) $reserves['point_direct'] = "24";

		$orders = config_load('order');

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign($reserves);
		$this->template->assign($orders);
		$this->template->print_("tpl");
	}

	/* 배송그룹 리스트 :: 2016-05-20 lwh */
	public function shipping_group(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath = $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_shipping_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		# default-setting
		$search_page = uri_string();
		$this->load->model('goodsmodel');
		$result = $this->goodsmodel->get_search_default_config($search_page);
		if( count($_GET) == 0 ){
			if($result['search_info']){
				parse_str($result['search_info'], $arr);
				if(is_array($arr)) $_GET = $arr;
			}
		}

		if (defined('__SELLERADMIN__') === true) {
			$provider_seq	= $this->providerInfo['provider_seq'];
		}else{
			$provider_seq	= $_GET['provider_seq'];
			if(!$provider_seq)
				$provider_seq = 1;
		}

		$sc = $_GET;
		$sc['provider_seq'] = $provider_seq;
		if(!$sc['page']) $sc['page'] = 1;

		// 배송그룹리스트
		$this->load->model('shippingmodel');
		$grp_list = $this->shippingmodel->shipping_group_list($sc);

		// 기본 배송그룹 생성
		if(count($grp_list['record']) == 0 && !$_GET){
			$this->shippingmodel->set_base_shipping_group($provider_seq);
			$this->shippingmodel->set_base_shipping_group($provider_seq,'coupon');
			echo "<script>alert('기본그룹을 생성했습니다.\\n화면을 새로고침 합니다.');location.reload();</script>";
			exit;
		}

		if($provider_seq > 1){
			$viewParam['provider_seq']	= $_GET['provider_seq'];
			$viewParam['provider_name']	= $_GET['provider_name'];
			$this->template->assign('view',$viewParam);
		}

		// 상품검색폼
		$this->template->define(array('shipping_search_form' => $this->skin.'/setting/shipping_search_form.html'));

		// 기본검색설정폼 분리 2017-03-20
		$this->template->define(array('set_search_default' => $this->skin.'/setting/_set_search_default_shipping.html'));
		$this->template->assign(array('search_page'=>uri_string()));

		$this->template->assign("grp_list",$grp_list['record']);
		$this->template->assign("grp_pagin",$grp_list['page']);
		$this->template->assign("provider_seq",$provider_seq);
		$this->template->assign("sc",$sc);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	// 기본 검색 설정 저장 :: 2017-03-21 lwh
	public function set_search_default(){
		$this->load->model('searchdefaultconfigmodel');
		$param = $_POST;
		$this->searchdefaultconfigmodel->set_search_default($param);
		$search_page = $_POST['search_page'];

		$callback = "parent.closeDialog('search_detail_dialog');parent.location.replace('/{$search_page}');";
		openDialogAlert("설정이 저장 되었습니다.",400,150,'parent',$callback);
	}

	// 기본 검색 설정 호출 :: 2017-03-21 lwh
	public function get_search_default(){
		$this->load->model('goodsmodel');
		if (isset($_GET['search_page'])) {
			$res = $this->goodsmodel->get_search_default_config($_GET['search_page']);
		}

		$arr = $result = array();
		if ($res['search_info']) {
			parse_str($res['search_info'], $arr);

			if(is_array($arr)) {
				foreach($arr as $k=>$v) {
					$result[] = array($k, $v);
				}
			}
		}

		echo json_encode($result);
	}

	/* 배송그룹 등록/수정 :: 2016-05-20 lwh */
	public function shipping_group_regist(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath = $this->template_path();

		$this->load->model('shippingmodel');

		// 검색 params
		$sc = $_GET;

		
		if(defined('__ADMIN__') === true)	$provider_seq = 1;
		if($_GET['provider_seq'])			$provider_seq = $_GET['provider_seq'];

		if(!$provider_seq){
			echo "<script type='text/javascript'>alert('잘못된 접근입니다.');history.back(-1);</script>";
			exit;
		}

		// 수정시
		if($_GET['shipping_group_seq']){
			// 배송그룹 호출
			$grp_info = $this->shippingmodel->get_shipping_group($_GET['shipping_group_seq']);

			// 요약정보 추출
			$grp_summary = $this->shippingmodel->get_shipping_group_summary($grp_info['shipping_group_seq']);
			$this->template->assign("grp_summary",$grp_summary);

			// 다른 입점사 상품 수정 제한
			if($grp_info['shipping_provider_seq'] != $provider_seq ){
				$sc['provider_seq']		= $grp_info['shipping_provider_seq'];
			}

			// 임점사명 추출
			if($sc['provider_seq']){
				$this->load->model('providermodel');
				$provider = $this->providermodel->get_provider_one($sc['provider_seq']);
				$sc['provider_name'] = $provider['provider_name'];
			}
			unset($sc['shipping_group_seq']);

			$this->template->assign("reg_type",'modify');
		}else{ // 등록시
			// 기본배송그룹 여부 판단
			$base_grp = $this->shippingmodel->get_shipping_base($provider_seq);
			if(!$base_grp['shipping_group_seq']){
				$grp_info['default_yn'] = 'Y';
			}
		}

		// 반송지 추출
		$grp_info['refund_address'] = $this->shippingmodel->get_default_address($provider_seq);

		// 언어 설정 추출 :: 2017-02-16 lwh
		$code_language = code_load('language',$this->config_system['language']);
		$language = $code_language[0];

		// 배송그룹 원본 문구 추출 :: 2017-02-20 lwh
		$this->load->model('alertmodel');
		$params = array('code'=>'dv');
		$msg_list = $this->alertmodel->alert_list($params);
		foreach($msg_list as $k => $msg){
			$info_msg[$msg['code']]['code']		= $msg['code'];
			$info_msg[$msg['code']]['msg']		= $msg[$language['codecd'].'_ORI'];
			$info_msg[$msg['code']]['cus_msg']	= $msg[$language['codecd']];
		}

		// 네이버페이 이용시 안내 추가 :: 2017-02-16 lwh
		$this->template->define(array('naverpay_desc'=>$this->skin."/marketing/naverpay_desc.html"));

		// 자동안내설명 스킨
		$this->template->define(array('delivery_desc' => $this->skin.'/setting/add_national_delivery_desc.html'));

		$this->template->assign("info_msg",$info_msg);
		$this->template->assign("language",$language);
		$this->template->assign("ship_grp",$grp_info);
		$this->template->assign("provider_seq",$provider_seq);
		$this->template->assign("sc",$sc);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	/* 배송그룹 가능 국가 추가 팝업 :: 2016-05-24 lwh */
	public function add_national_pop(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath = $this->template_path();

		$this->load->model('shippingmodel');
		$ship_set_code = $this->shippingmodel->ship_set_code; // 배송설정코드

		// 배송비계산기준 표시용
		if($_GET['calcul_type'] == 'bundle'){
			$calcul_type_tit = '묶음계산-묶음배송';
		}else if($_GET['calcul_type'] == 'each'){
			$calcul_type_tit = '개별계산-개별배송';
		}else if($_GET['calcul_type'] == 'free'){
			$calcul_type_tit = '무료계산-묶음배송';
		}

		// 수정시 data 변경
		if($_POST['mode'] == 'modify'){
			$post_data = $_POST;
			$key = $_POST['idx'] - 1;
			foreach($post_data as $col => $pdata){
				if(is_array($pdata[$_POST['nation']]) === true){
					$params[$col] = $pdata[$_POST['nation']][$key];
				}else{
					$params[$col] = $pdata;
				}
			}
			// 희망배송 week 배열 재가공
			if($params['hopeday_limit_week']){
				for($i=0;$i<strlen($params['hopeday_limit_week']);$i++){
					$params['hopeday_limit_week_arr'][$i] = substr($params['hopeday_limit_week'],$i,1);
				}
			}
			// 희망배송 선택불가일 재가공
			if($params['limit_day_serialize']){
				$tmp_arr = unserialize($params['limit_day_serialize']);
				foreach($tmp_arr as $year => $days){
					$params['hopeday_limit_day_arr'][$year] = implode(', ',$days);
				}
			}
			// 설정명 커스텀 확인
			if($params['shipping_set_name'] == $ship_set_code[$params['shipping_set_code']]){
				$params['custom_set_use'] = 'N';
			}else{
				$params['custom_set_use'] = 'Y';
			}
			// 창고 배열 재가공
			if($params['store_use'] == 'Y'){
				foreach($params['store_address_seq'] as $i => $seq){
					$params['store_list_arr'][$i]['shipping_address_seq'] = $params['store_address_seq'][$i];
					$params['store_list_arr'][$i]['shipping_address_category'] = $params['shipping_address_category'][$i];
					$params['store_list_arr'][$i]['shipping_address_nation'] = $params['shipping_address_nation'][$i];
					$params['store_list_arr'][$i]['shipping_store_name'] = $params['shipping_store_name'][$i];
					$params['store_list_arr'][$i]['shipping_address_full'] = $params['shipping_address_full'][$i];
					$params['store_list_arr'][$i]['store_phone'] = $params['store_phone'][$i];
					$params['store_list_arr'][$i]['store_supply_set'] = $params['store_supply_set'][$i];
					$params['store_list_arr'][$i]['store_supply_set_view'] = $params['store_supply_set_view'][$i];
					$params['store_list_arr'][$i]['store_supply_set_order'] = $params['store_supply_set_order'][$i];
					$params['store_list_arr'][$i]['store_scm_type'] = $params['store_scm_type'][$i];
					$params['store_list_arr'][$i]['store_scm_use'] = $params['store_scm_use'][$i];
				}
			}

			if	($this->shippingmodel->shipping_type_arr){
				foreach ($this->shippingmodel->shipping_type_arr as $opt_type => $opt_name){
					if	($params[$opt_type . '_use'] == 'Y'){
						${$opt_type . 'Data'}['opt_type']		= $opt_type;
						${$opt_type . 'Data'}['use']			= $params[$opt_type . '_use'];
						${$opt_type . 'Data'}['area_name']		= $params['shipping_area_name'][$opt_type];
						${$opt_type . 'Data'}['section_st']		= $params['section_st'][$opt_type];
						${$opt_type . 'Data'}['section_ed']		= $params['section_ed'][$opt_type];
						${$opt_type . 'Data'}['shipping_cost']	= $params['shipping_cost'][$opt_type];
						${$opt_type . 'Data'}['today_yn']		= $params['shipping_today_yn'][$opt_type];
						${$opt_type . 'Data'}['today_cost']		= $params['shipping_cost_today'][$opt_type];
						${$opt_type . 'Data'}['street']			= $params['sel_address_street'][$opt_type];
						${$opt_type . 'Data'}['zibun']			= $params['sel_address_zibun'][$opt_type];
						${$opt_type . 'Data'}['join']			= $params['sel_address_join'][$opt_type];
						${$opt_type . 'Data'}['txt']			= $params['sel_address_txt'][$opt_type];

						$optTypeArr[$opt_type]					= ${$opt_type . 'Data'};
					}
				}
			}
		}else{ // 기본 처리
			$params['section_st']['std'][0] = 0;
			$params['section_st']['add'][0] = 0;
			$params['section_st']['hop'][0] = 0;
			$params['section_ed']['std'][0] = 0;
			$params['section_ed']['add'][0] = 0;
			$params['section_ed']['hop'][0] = 0;
		}

		// 자동안내설명 스킨
		$this->template->define(array('delivery_desc' => $this->skin.'/setting/add_national_delivery_desc.html'));

		if	(!$this->scm_cfg)	$this->scm_cfg	= config_load('scm');
		$this->template->assign("scm_cfg",$this->scm_cfg);
		$this->template->assign("optTypeArr",$optTypeArr);
		$this->template->assign("params",$params);
		$this->template->assign("punit",$this->config_system['basic_currency']);
		$this->template->assign("calcul_type_tit",$calcul_type_tit);
		$this->template->assign("ship_set_code",$ship_set_code);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	/* 배송설정 :: 기존 구버전 배송설정 삭제예정 */
	public function shipping(){

		$provider_seq = isset($_GET['provider_seq'])?$_GET['provider_seq']:1;

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('shipping');
		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}

		## 현태택배업무자동화서비스 세팅값 :: 2015-07-10
		$this->load->model('invoiceapimodel');
		$config_invoice = $this->invoiceapimodel->get_invoice_setting($provider_seq);
		$this->template->assign("config_invoice",$config_invoice);

		## 우체국택배업무자동화서비스 세팅값 :: 2016-03-29 lwh
		$this->load->model('epostmodel');
		$config_epost = $this->epostmodel->get_epost_setting($provider_seq);
		if(!$config_epost){ // 정보가 없으면 기본적으로 사업자 정보를 넣어줌.
			if($provider_seq == 1){
				if($this->config_basic['companyAddress_type'] == 'street'){
					$address = $this->config_basic['companyAddress_street'] . ' ' . $this->config_basic['companyAddressDetail'];
				}else{
					$address = $this->config_basic['companyAddress'] . ' ' . $this->config_basic['companyAddressDetail'];
				}
				$config_epost['biz_name']		= $this->config_basic['companyName'];
				$config_epost['biz_ceo']		= $this->config_basic['ceo'];
				$config_epost['biz_no']			= $this->config_basic['businessLicense'];
				$config_epost['biz_zipcode']	= $this->config_basic['companyZipcode'];
				$config_epost['biz_address']	= $address;
				$config_epost['biz_phone']		= $this->config_basic['companyPhone'];
				$config_epost['biz_email']		= $this->config_basic['companyEmail'];
			}else{
				$this->load->model('providermodel');
				$provider_info = $this->providermodel->get_provider($provider_seq);

				if($provider_info['info_address1_type'] == 'street'){
					$address = $provider_info['info_address1_street'] . ' ' . $provider_info['info_address2'];
				}else{
					$address = $provider_info['info_address1'] . ' ' . $provider_info['info_address2'];
				}
				$config_epost['biz_name']		= $provider_info['info_name'];
				$config_epost['biz_ceo']		= $provider_info['info_ceo'];
				$config_epost['biz_no']			= $provider_info['info_num'];
				$config_epost['biz_zipcode']	= $provider_info['info_zipcode'];
				$config_epost['biz_address']	= $address;
				$config_epost['biz_phone']		= $provider_info['info_phone'];
				$config_epost['biz_email']		= $provider_info['info_email'];
			}
		}
		$this->template->assign("config_epost",$config_epost);
		## 우체국택배업무자동화서비스 END :: 2016-03-29 lwh

		## 굿스플로 입점사 이용유무 없을경우 기본값 지정 :: 2015-07-17 lwh
		if($this->config_system['goodsflow_use']==''){
			config_save('system',array('goodsflow_use'=>'1'));
		}

		## 굿스플로 서비스 세팅값 및 결과체크 :: 2015-06-12 lwh
		$this->load->model('goodsflowmodel');
		$this->config_goodsflow = config_load('goodsflow');
		$this->config_goodsflow['setting'] = $this->goodsflowmodel->get_goodsflow_setting($provider_seq);
		$service_cnt	= $this->goodsflowmodel->get_service_info('view');
		// 연동 신청중일때 신청결과 재 확인
		if($this->config_goodsflow['setting']['goodsflow_step']=='2'){
			$apiParam['requestKey'] = $this->config_goodsflow['setting']['requestKey'];
			$apiRespon	= $this->goodsflowmodel->apiSender('getServiceResult',$apiParam);
			if($apiRespon['result']){ // 결과가 변동되어 재 호출
				$step_param['goodsflow_step']	= $apiRespon['goodsflow_step'];
				$step_param['goodsflow_msg']	= $apiRespon['goodsflow_msg'];
				$step_param['goodsflow_err']	= $apiRespon['goodsflow_err'];
				$this->goodsflowmodel->set_goodsflow_step($provider_seq,$step_param);
				$this->config_goodsflow['setting'] = $this->goodsflowmodel->get_goodsflow_setting($provider_seq);
			}
		}else{
			$goodsflow_deli = $this->goodsflowmodel->delivery_set();
			config_save('goodsflow',array('terms'=>$goodsflow_deli));
			$this->config_goodsflow['terms'] = config_load('goodsflow','terms');
		}

		//5자리 우편번호 양식(6자리 우편번호도 "-"  없음)
		$this->config_goodsflow['setting']['goodsflowNewZipcode']	= implode('', (array)$this->config_goodsflow['setting']['goodsflowZipcode']);

		$this->template->assign("config_goodsflow",$this->config_goodsflow);
		$this->template->assign("service_cnt",$service_cnt);

		$this->load->model('providershipping');
		if($provider_seq) $data_providershipping = $this->providershipping->get_provider_shipping($provider_seq);

		$this->template->assign("data_providershipping",$data_providershipping);

		$filePath	= $this->template_path();
		$setting_shipping_act = 0;
		if( !isset($_GET['provider_seq']) ){
			$this->admin_menu();
			$this->tempate_modules();

		}else{
			$filePath = str_replace('setting/shipping.html','provider/provider_shipping.html',$filePath);
			if(strpos($this->managerInfo['manager_auth'],'setting_shipping_act=N')) $setting_shipping_act = 1;
		}

		$addDeliveryType = config_load('adddelivery', 'addDeliveryType');
		$this->template->assign("addDeliveryType",$addDeliveryType['addDeliveryType']);

		$this->template->assign("setting_shipping_act",$setting_shipping_act);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign("provider_seq",$provider_seq);
		$this->template->assign("loop",$loop);
		$this->template->print_("tpl");
	}
	// 국내 배송 수정
	public function shipping_modify(){


		$this->load->model('categorymodel');
		$this->load->model('brandmodel');
		$this->load->model('goodsmodel');
		$this->load->helper('shipping');

		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));

		$this->load->model("providerModel");
		$this->load->model("providershipping");

		$addDeliveryType = config_load('adddelivery', 'addDeliveryType');
		$this->template->assign("addDeliveryType",$addDeliveryType['addDeliveryType']);

		$provider_seq = $_GET['provider_seq']?$_GET['provider_seq']:1;

		$data = $this->providershipping->get_provider_shipping($provider_seq);

		if( isset($_GET['code']) ){
			if($_GET['code']=='quick'){
				$data['use_yn'] = $data['quick_use_yn'];
				$data['summary'] = $data['quick_summary'];
			}

			if($_GET['code']=='direct'){
				$data['use_yn'] = $data['direct_use_yn'];
				$data['summary'] = $data['direct_summary'];
			}

		 	if( isset($data['deliveryCompanyCode']) ){
				foreach( $data['deliveryCompanyCode'] as $deliveryCompanyCode ){
					$tmp = config_load('delivery_url',$deliveryCompanyCode);
					$data['deliveryCompany'][$deliveryCompanyCode] = $tmp[$deliveryCompanyCode]['company'];
				}
			}
		}

		foreach(get_invoice_company() as $k=>$data_auto){
			$data['deliveryCompany'][$k] = $data_auto['company'];
		}

		if(isset($data)){
			$this->template->assign($data);
		}
		$this->template->print_("tpl");
	}
	/* 해외 배송 추가/수정 */
	public function international_shipping(){

		$this->load->model('categorymodel');
		$code = $_GET['code'];
		$filePath	= $this->template_path();
		if($code != 'regist'){
			$data = config_load('internationalShipping'.$code);
			$rownum = count($data['region']);
			$rp = 0;
			foreach($data['deliveryCost'] as $k => $deliveryCost){
				$num = $k + 1;
				$data['arrDeliveryCost'][$rp][] = $deliveryCost;
				if($num%$rownum == 0) $rp += 1;
			}
			if($data['exceptCategory']){
				foreach($data['exceptCategory'] as $k => $exceptCategory){
					$data['exceptCategoryName'][] = $this->categorymodel->get_category_name($exceptCategory);
				}
			}
		}
		if(isset($data)){
			$this->template->assign($data);
		}

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	/* 보안 설정 */
	public function protect(){
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->model('ssl');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('setting_protect_view');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$protectIp = !empty($this->config_system['protectIp']) ? $this->config_system['protectIp'] : "";
		$protectIp = $protectIp ? explode("\n",$protectIp) : array();

		$cfg_system	= ($this->config_system) ? $this->config_system : config_load('system');

		$this->template->assign(array(
			'cfg_system'	=> $cfg_system,
			'protectIp'		=> $protectIp,
			'ssl'			=> $this->ssl
		));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}
	
	/* 캐시 설정 */
	public function cache(){
	    $this->admin_menu();
	    $this->tempate_modules();
	    $this->load->model('ssl');
	    $this->load->model('goodsdisplay');
	    
	    /* 관리자 권한 체크 : 시작 */
	    $auth = $this->authmodel->manager_limit_act('setting_protect_view');
	    if(!$auth){
	        $callback = "history.go(-1);";
	        $this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
	        $this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
	        $this->template->print_("denined");
	        exit;
	    }
	    /* 관리자 권한 체크 : 끝 */
	    
	    $page               = $this->input->get('page');
	    $cache_area         = $this->input->get('cache_area');
	    $platform           = $this->input->get('platform');
	    $keyword            = $this->input->get('keyword');
	    $auto_generation    = $this->input->get('auto_generation');
	    $cache_use          = $this->input->get('cache_use');
	    $search_favorite    = $this->input->get('search_favorite');
	    if(!$page ) $page = 1;
	    
	    
	    $this->template->assign(
	        array(
	            'page'              => $page,
	            'cache_area'        => $cache_area,
	            'platform'          => $platform,
	            'keyword'           => $keyword,
	            'auto_generation'   => $auto_generation,
	            'cache_use'         => $cache_use,
	            'search_favorite'   => $search_favorite
	        )
	        );
	    $this->template->define(array('tpl'             => $this->template_path()));
	    $this->template->print_("tpl");
	}
	
	/* 캐시 설정 */
	public function cacheMainAjax(){
	    /* 관리자 권한 체크 : 시작 */
	    $auth = $this->authmodel->manager_limit_act('setting_protect_view');
	    if(!$auth){
	        exit;
	    }
	    /* 관리자 권한 체크 : 끝 */
	    
	    if(!$this->config_system['skinCache'])          $this->config_system['skinCache']           = "n";
	    if(!$this->config_system['mobileSkinCache'])    $this->config_system['mobileSkinCache']     = "n";
	    if(!$this->config_system['fammerceSkinCache'])  $this->config_system['fammerceSkinCache']   = "n";
	    
	    $this->load->library('cachemain');
	    $sTemplateDir = str_replace(array('//','admin'), array('/','data'), $this->template->template_dir);
	    
	    $sSkinPath  = 'main/cache_main.html';
	    $this->cachemain->cache_file_path = $sTemplateDir."/".$this->config_system['skin'].'/';
	    $this->cachemain->set_cache_file($sSkinPath);
	    $filetime = $this->cachemain->check_cache_filetime();
	    $aMainDisplay[] = array(
	        'platform'      => 'pc',
	        'skin_name'     => $this->config_system['skin'],
	        'skin_cache'    => $this->config_system['skinCache'],
	        'file_time'      => $filetime,
	        'cache_able'    => 1
	    );
	    $this->cachemain->cache_file_path = $sTemplateDir."/".$this->config_system['mobileSkin'].'/';
	    $this->cachemain->set_cache_file($sSkinPath);
	    $filetime   = $this->cachemain->check_cache_filetime();
	    $aMainDisplay[] = array(
	        'platform'   => 'mobile',
	        'skin_name'  => $this->config_system['mobileSkin'],
	        'skin_cache' => $this->config_system['mobileSkinCache'],
	        'file_time'  => $filetime,
	        'cache_able'  => 1
	    );
	    $this->cachemain->cache_file_path = $sTemplateDir."/".$this->config_system['fammerceSkin'].'/';
	    $this->cachemain->set_cache_file($sSkinPath);
	    $filetime   = $this->cachemain->check_cache_filetime();
	    $aMainDisplay[] = array(
	        'platform'   => 'fammerce',
	        'skin_name'  => $this->config_system['fammerceSkin'],
	        'skin_cache' => $this->config_system['fammerceSkinCache'],
	        'file_time' => $filetime,
	        'cache_able' => $this->arrSns['use_f']
	    );
	    $this->template->assign(array('main_display_list'    => $aMainDisplay));
	    $this->template->define(array('tpl'             => $this->template_path()));
	    $this->template->print_("tpl");
	}
	
	/* 캐시 설정 */
	public function cacheDisplayAjax(){
	    $this->admin_menu();
	    $this->tempate_modules();
	    $this->load->model('ssl');
	    $this->load->model('goodsdisplay');
	    
	    /* 관리자 권한 체크 : 시작 */
	    $auth = $this->authmodel->manager_limit_act('setting_protect_view');
	    if(!$auth){
	        exit;
	    }
	    /* 관리자 권한 체크 : 끝 */
	    
	    ## 상품 디스플레이 목록
	    $perpage	= 100;
	    $page               = $this->input->get('page');
	    $platform           = $this->input->get('platform');
	    $keyword            = $this->input->get('keyword');
	    $auto_generation    = $this->input->get('auto_generation');
	    $cache_use          = $this->input->get('cache_use');
	    $search_favorite    = $this->input->get('search_favorite');
	    
	    $aParams = $aSearchParams  = '';
	    if( $platform )         $aParams['dd.platform']           = $platform;
	    if( $auto_generation )  $aParams['ddt.auto_generation']   = $auto_generation;
	    if( $cache_use )        $aParams['ddt.cache_use']         = $cache_use;
	    if( $search_favorite )  $aParams['ddt.favorite']          = $search_favorite;
	    if( $keyword ){
	        $aSearchParams['dd.admin_comment']      = $keyword;
	        $aSearchParams['dd.display_seq']        = $keyword;
	    }
	    $sql    = $this->goodsdisplay->get_display_tab_list_sql($aParams, $aSearchParams);
	    $display_list = select_script_page($perpage, $page, 10, $sql, array(), 'goCachePage');
	    $this->userInfo['group_seq']    = 0;
	    foreach($display_list['record'] as $sKey => $aData){
	        // 모바일전용 ver3 이상
	        if($this->realMobileSkinVersion >  2 && $aData['platform']=='mobile' && ($aData['style']=='newswipe' || $aData['style']=='sizeswipe')){
	            $aData['count_w'] = $aData['count_w_swipe'];
	            $aData['count_h'] = $aData['count_h_swipe'];
	        }
	        // 모바일전용 스와이프형 일때 ver2 이하
	        if($this->realMobileSkinVersion < 3 && $aData['platform']=='mobile' && $aData['style']=='newswipe'){
	            $aData['count_w'] = $aData['count_w_swipe'];
	            $aData['count_h'] = $aData['count_h_swipe'];
	        }
	        $sPerPage   = $aData['count_w'] * $aData['count_h'];
	        $sCacheFile = $this->goodsdisplay->checkDesignDisplayCach($aData['display_seq'], $aData['display_tab_index'], $sPerPage, $aData['kind'], 'date');
	        $display_list['record'][$sKey]['perpage']       = $sPerPage;
	        $display_list['record'][$sKey]['cache_file']    = $sCacheFile;
	    }
	    $this->template->assign(array('display_list'    => $display_list));
	    $this->template->define(array('tpl'             => $this->template_path()));
	    $this->template->print_("tpl");
	}

	/* 관리자 */
	public function manager(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		# reset
		$manager_seqs = array();

		if($this->managerInfo['manager_yn'] != 'Y'){
			pageBack("권한이 없습니다.");
			exit;
		}

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('manager');
		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}
		$this->load->model('membermodel');

		### SEARCH
		$sc = $_GET;
		$sc['orderby']			= (isset($_GET['orderby'])) ?	$_GET['orderby']:'manager_seq';
		$sc['sort']				= (isset($_GET['sort'])) ?		$_GET['sort']:'desc';
		$sc['page']				= (isset($_GET['page'])) ?		intval($_GET['page']):'0';
		$sc['perpage']			= (isset($_GET['perpage'])) ?	intval($_GET['perpage']):'10';
		$data = $this->membermodel->admin_manager_list($sc);

		### PAGE & DATA
		$sc['searchcount']	 = $data['count'];
		$sc['total_page']	 = ceil($sc['searchcount']	 / $sc['perpage']);
		$sc['totalcount']	 = get_rows('fm_manager');
		$idx = 0;
		foreach($data['result'] as $datarow){
			$idx++;
			$manager_seq = $datarow['manager_seq'];
			$datarow['type']	= $datarow['business_seq'] ? '기업' : '개인';
			$datarow['number']	= $sc['searchcount']	 - ( ($sc['page'] -1 ) * 1 + $idx + 1) + 1;
			if ($datarow['lastlogin_date']=="0000-00-00 00:00:00") {
				$datarow['lastlogin_date'] = "";
			}
			$dataloop[$manager_seq] = $datarow;
		}

		# 권한추가
		$wheres['shopSno']		= $this->config_system['shopSno'];
		$wheres['manager_seq']	= array_keys($dataloop);
		$wheres['codecd not like'] = '%_priod_%';
		$orderbys['idx'] 		= 'asc';
		$query_auth	= $this->authmodel->select('*',$wheres,$orderbys);
		foreach($query_auth->result_array() as $data_auth){
			$manager_seq = $data_auth['manager_seq'];
			$auth_codecd = $data_auth['codecd'];
			$auth_value = $data_auth['value'];

			array_key_exists($manager_seq, $dataloop) && $dataloop[$manager_seq]['auth'][$auth_codecd] = $auth_value;
		}

		if(isset($data)) $this->template->assign('loop',$dataloop);
		$paginlay = pagingtag($sc['searchcount'],$sc['perpage'],$this->membermodel->admin_member_url($file_path).'?', getLinkFilter('',array_keys($sc)) );

		if(empty($paginlay))$paginlay = '<p><a class="on red">1</a><p>';
		$this->template->assign('pagin',$paginlay);
		$this->template->assign('group_arr',$group_arr);
		$this->template->assign('perpage',$sc['perpage']);
		$this->template->assign('sc',$sc);

		$auth = $this->authmodel->manager_limit_act('setting_manager_act');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		$auto_logout = config_load('autoLogout');
		$this->template->assign($auto_logout);

		$this->template->assign('use_manager_cnt',$data['count']);

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	public function manager_reg(){
		$this->load->model('authmodel');
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		$num_menu_count = 0;
		$rowspan_menu_count = 0;
		if	(!$this->scm_cfg)	$this->scm_cfg	= config_load('scm');
		if( $this->scm_cfg['use'] == 'Y' ){ // 올인원일 경우
			$num_menu_count++;
		}
		if	(serviceLimit('H_AD')){ // 입점몰일 경우
			$num_menu_count++;
			$is_provider_solution = true;
		}
		if( $num_menu_count == 1 ){
			$colspan_menu_count = 3;
		}
		$this->template->assign('num_menu_count',$num_menu_count);
		$this->template->assign('colspan_menu_count',$colspan_menu_count);
		$this->template->assign('is_provider_solution',$is_provider_solution);

		if( $_GET['manager_seq'] ){
			$wheres['shopSno']		= $this->config_system['shopSno'];
			$wheres['manager_seq']	= $_GET['manager_seq'];
			$orderbys['idx'] 		= 'asc';
			$wheres['codecd like'] = '%_priod_%';
			$query_auth	= $this->authmodel->select('*',$wheres,$orderbys);
			foreach($query_auth->result_array() as $data){
				$codecd = str_replace('noti_count_priod_','',$data['codecd']);
				$noti_acount_priod[$codecd]	= $data['value'];
			}
		}
		if(!$noti_acount_priod['order']) $noti_acount_priod['order'] = "6개월";
		if(!$noti_acount_priod['board']) $noti_acount_priod['board'] = "6개월";
		if(!$noti_acount_priod['account']) $noti_acount_priod['account'] = "6개월";
		if(!$noti_acount_priod['warehousing']) $noti_acount_priod['warehousing'] = "6개월";

		if($this->config_system['admin_limit_ip']){
			$limit_row = explode("|", $this->config_system['admin_limit_ip']);
			$count = count($limit_row)-1;
			for($i=0; $i<$count; $i++){
				$arr = explode(".", $limit_row[$i]);
				$admin_limit_ip[] = $arr;
				if( count($arr) == 3){
					$admin_limit_ip_msg[] = $limit_row[$i].".1 ~ ".$limit_row[$i].".255";
				}else{
					$admin_limit_ip_msg[] = $limit_row[$i];
				}
			}
		}
		$this->template->assign('admin_limit_ip',$admin_limit_ip);
		$this->template->assign('admin_limit_ip_msg',$admin_limit_ip_msg);


		$icons = find_icons('manager');

		if(isset($_GET['manager_seq'])){
			$this->db->where('manager_seq', $_GET['manager_seq']);
			$query = $this->db->get('fm_manager');
			$data = $query->result_array();

			if($data[0]['limit_ip']){
				$limit_row = explode("|", $data[0]['limit_ip']);
				$count = count($limit_row)-1;
				for($i=0; $i<$count; $i++){
					$limit_ip[] = explode(".", $limit_row[$i]);
				}
				$data[0]['limit_ip'] = $limit_ip;
			}

			if ($data['0']['lastlogin_date'] == "0000-00-00 00:00:00") {
				$data['0']['lastlogin_date'] = "";
			}

			unset($wheres);
			$wheres['shopSno']		= $this->config_system['shopSno'];
			$wheres['manager_seq']	= $_GET['manager_seq'];
			$wheres['codecd not like'] = '%_priod_%';
			$orderbys['idx'] 		= 'asc';
			$query_auth	= $this->authmodel->select('*',$wheres,$orderbys);
			foreach($query_auth->result_array() as $data_auth){
				$auth[$data_auth['codecd']]	= $data_auth['value'];
			}

			if($auth['manager_yn']=="Y"){		
				$this->managerInfo = $this->session->userdata('manager');			
				$this->managerInfo["mphoto"] = $data[0]['mphoto'];
				$this->managerInfo["mname"] = $data[0]['mname'];			
				$this->session->set_userdata("manager", $this->managerInfo);
				$this->template->assign(array('managerInfo' => $this->managerInfo));
			}

			$this->template->assign('auth',$auth);
			$this->template->assign($data[0]);

			###
			$wheres['shopSno']		= $this->config_system['shopSno'];
			$wheres['manager_seq']	= $this->managerInfo['manager_seq'];
			$orderbys['idx'] 		= 'asc';
			$query_auth	= $this->authmodel->select('*',$wheres,$orderbys);
			foreach($query_auth->result_array() as $data_auth){
				$loop[$data_auth['codecd']]	= $data_auth['value'];
			}
			$this->template->assign('auth_loop',$loop);

			// 확인코드 추출
			$this->load->model('providermodel');
			$param['provider_seq']	= '1';
			$param['manager_id']	= $data[0]['manager_id'];
			$certify	= $this->providermodel->get_certify_manager($param);
			$this->template->assign('certify',$certify);

			$sql = "select a.*,b.mname,b.manager_id from fm_manager_action_history a
			left join fm_manager b on a.manager_seq=b.manager_seq where a.manager_seq=? order by history_seq desc";
			$query = $this->db->query($sql,$data[0]['manager_seq']);
			$action_history_data = $query->result_array();
			$this->template->assign('action_history_data',$action_history_data);
		}

		$auth = config_load('master','sms_auth'); // 보안키
		$sms_api_key = $auth['sms_auth'];
		$send_phone = getSmsSendInfo(); // 발신번호인증
		// 보안키 및 발신번호 미인증시 처리
		if($sms_api_key && $send_phone){
			$sms_st = 'Y';
		}else{
			if(!$send_phone)	$sms_st = '2';
			if(!$sms_api_key)	$sms_st = '1';
		}

		$this->template->assign('sms_st',$sms_st);

		###
		$auth_limit = $this->authmodel->manager_limit_act('setting_manager_act');
		$this->template->assign('auth_limit',$auth_limit);

		### board
		$this->load->helper(array('board'));
		$this->load->model('Boardmanager');
		$this->load->model('membermodel');
		$this->load->model('boardadmin');
		boardalllist($bsc);//게시판전체리스트

		if($icons) $this->template->assign('icons',$icons);
		$this->template->assign(array('scm_cfg'=>$this->scm_cfg));
		$this->template->assign('ip',$_SERVER['REMOTE_ADDR']);
		$this->template->assign('noti_acount_priod',$noti_acount_priod);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	/* 관리자 계정 추가 신청 */
	public function manager_payment(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}

		$req_type = 'MANAGER';
		$param = "req_domain=".$domain."&req_mallid=".$mall_id."&req_type=".$req_type."&req_url=/myshop";
		$param = makeEncriptParam($param);

		$this->template->assign('param',$param);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function hiworks_request(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}
		$sms_call = "req_domain=".$domain."&req_mallid=".$mall_id."&req_type=HIWORKS&req_url=/myhg/mylist/spec/firstmall/hiworks/index.php";
		$sms_call = makeEncriptParam($sms_call);

		$this->template->assign('param',$sms_call);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 상품 설정 */
	public function goods(){
		serviceLimit('H_FR','process');

		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		$auth = $this->authmodel->manager_limit_act('setting_goodscd_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		$cfg_goods = config_load("goods");

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('stock_history');
		if(!$result['type']){
			$this->template->assign('stock_history_limit','Y');

			if($cfg_goods['stock_history_use']){
				$cfg_goods['stock_history_use'] = 0;
				config_save('goods',array('stock_history_use'=>0));
			}
		}

		$this->template->assign('optcoloraddruse','1');//색상/주소 사용여부

		$surveyFilePath = dirname($this->template_path())."/_survey.htm";
		$this->template->define(array('surveyForm'=>$surveyFilePath));

		//상품추가양식 정보
		$this->load->helper("goods");
		$gdtypearray = array("goodsaddinfo","goodsoption","goodssuboption","goodscolor");
		$goodscodesettingview='';
		foreach($gdtypearray as $gdtype){
			unset($goodscode);
			$qry = "select * from fm_goods_code_form  where label_type ='".$gdtype."'  order by sort_seq";
			$query = $this->db->query($qry);
			$user_arr = $query -> result_array();

			foreach ($user_arr as $datarow){
				$datarow['label_title'] = str_replace('고유값','번호',$datarow['label_title']);
				$datarow['label_view'] = get_labelitem_type($datarow,'','setting');
				if($datarow['codesetting']==1){
					$goodscodesettingview .= $datarow['label_title'].' + ';
					$datarow['label_codesetting'] = ' checked ';
				}else{
					$datarow['label_codesetting'] = '';
				}
				$goodscode[] = $datarow;
			}
			$this->template->assign($gdtype.'loop', $goodscode);
		}
		$this->template->assign('goodscodesettingview',substr($goodscodesettingview,0,strlen($goodscodesettingview)-3));
		$qry = "select codeform_seq as maxseq from fm_goods_code_form order by codeform_seq desc limit 1";
		$query = $this->db->query($qry);
		$maxseq = $query -> result_array();
		$this->template->assign('maxseq',$maxseq[0]['maxseq']);

		### PAGE & DATA
		$gdquery = "select count(*) cnt from fm_goods where goods_type = 'goods' ";
		$gdquery = $this->db->query($gdquery);
		$gddata = $gdquery->row_array();
		$this->template->assign('totalcount',$gddata['cnt']);
		$this->template->assign('totalpage',@ceil($gddata['cnt']/500));

		$this->template->assign('cfg_goods',$cfg_goods);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}


	/* 동영상 설정 */
	public function video(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		$cfg_goods = config_load("goods");

		if($this->isdemo['isdemo']) {
			$cfg_goods['ucc_id'] = getstrcut($cfg_goods['ucc_id'],0,'*********');
			$cfg_goods['ucc_domain'] = getstrcut($cfg_goods['ucc_domain'],0,'*********');
			$cfg_goods['ucc_key'] = getstrcut($cfg_goods['ucc_key'],0,'*********');
		}

		$real_config = config_load('realpacking');
		$real_config['service_info'] = get_object_vars(json_decode($real_config['service_info']));

		$this->template->assign("real_config",$real_config);
		$this->template->assign('cfg_goods',$cfg_goods);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	/* 입점사 */
	public function provider(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		$this->load->model('membermodel');
		$this->load->model('providermodel');

		### SEARCH
		$sc = $_GET;
		$sc['orderby']			= (isset($_GET['orderby'])) ?	$_GET['orderby']:'A.regdate';
		if($sc['orderby']=='A.regdate'){
			$sc['sort']= 'desc';
		}else{
			$sc['sort']				= (isset($_GET['sort'])) ?		$_GET['sort']:'asc';
		}
		$sc['page']				= (isset($_GET['page'])) ?		intval($_GET['page']):'0';
		$sc['perpage']			= (isset($_GET['perpage'])) ?	intval($_GET['perpage']):'10';

		###
		$data = $this->providermodel->provider_list($sc);
		### PAGE & DATA
		$sc['searchcount']	 = $data['count'];
		$sc['total_page']	 = ceil($sc['searchcount']	 / $sc['perpage']);
		$sc['totalcount']	 = get_rows('fm_provider');
		$idx = 0;
		foreach($data['result'] as $datarow){
			$idx++;
			$datarow['number']	= $sc['searchcount']	 - ( ($sc['page'] -1 ) * 1 + $idx + 1) + 1;
			$datarow['provider_status'] = $datarow['provider_status']=="Y" ? "<span style='color:blue;'>정상</sapn>" : "<span style='color:red;'>종료</span>";
			$datarow['provider_gb'] = $datarow['provider_gb']=="company" ? "입점(본사)" : "입점(업체)";
			$datarow['deli_group'] = $datarow['deli_group']=="company" ? "본사 배송" : "입점사 배송";
			$dataloop[] = $datarow;
		}
		###
		if(isset($data)) $this->template->assign('loop',$dataloop);
		$paginlay = pagingtag($sc['searchcount'],$sc['perpage'],$this->membermodel->admin_member_url($file_path).'?', getLinkFilter('',array_keys($sc)) );

		if(empty($paginlay))$paginlay = '<p><a class="on red">1</a><p>';
		$this->template->assign('pagin',$paginlay);
		$this->template->assign('group_arr',$group_arr);
		$this->template->assign('perpage',$sc['perpage']);
		$this->template->assign('sc',$sc);

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	public function provider_reg(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### BRAND
		$sql = "select * from fm_brand where length(category_code)=4 and parent_id = 2 order by `left` asc";
		$query = $this->db->query($sql);
		foreach ($query->result_array() as $row){
			$brand[] = $row;
		}
		$this->template->assign('brand',$brand);
		$this->template->assign('brand_cnt',count($brand));

		### MODIFY
		if(isset($_GET['no'])){
			$sql = "select * from fm_provider A left join fm_provider_charge B on A.provider_seq = B.provider_seq and B.link = 1 where A.provider_seq = '{$_GET['no']}'";
			$query = $this->db->query($sql);
			$data = $query->result_array();
			$data[0]['deli_zipcode'] = explode("-",$data[0]['deli_zipcode']);
			$data[0]['info_zipcode'] = explode("-",$data[0]['info_zipcode']);
			$data[0]['main_visual_name']	= basename($data[0]['main_visual']);
			$this->template->assign($data[0]);

			### CHARGE
			$sql = "select * from fm_provider_charge where provider_seq = '{$_GET['no']}' and link =0";
			$query = $this->db->query($sql);
			foreach ($query->result_array() as $row){
				$charge[] = $row;
			}
			$this->template->assign('charge_loop',$charge);

			### SHIPPING
			$sql = "select * from fm_provider_shipping where provider_seq = '{$_GET['no']}'";
			$query = $this->db->query($sql);
			$shipping = $query->result_array();

			$deli_text = "";
			if($shipping[0]['delivery_type']=='free'){
				$deli_text = "비용 : 무료";
			}else if($shipping[0]['delivery_type']=='pay'){
				$deli_text = "비용 : (선불) 유료 ".number_format($shipping[0]['delivery_price'])."원";
				if($shipping[0]['post_yn']=='Y') $deli_text .= ", (후불) 유료 ".number_format($shipping[0]['post_price'])."원";
			}else if($shipping[0]['delivery_type']=='ifpay'){
				$deli_text = "비용 : ".number_format($shipping[0]['if_free_price'])."원 이상 구매 시 무료, (선불) 유료 ".number_format($shipping[0]['delivery_price'])."원";
				if($shipping[0]['post_yn']=='Y') $deli_text .= ", (후불) 유료 ".number_format($shipping[0]['post_price'])."원";
			}
			$shipping[0]['deli_text'] = $deli_text;

			###
			$international = unserialize($shipping[0]['international']);
			$shipping[0]['weight']	= $international['defaultGoodsWeight'];
			$this->template->assign('int',$international);

			//$temp_arr = explode("|",$shipping['company_code']);
			$this->template->assign('shipping',$shipping[0]);

			### PERSON
			$person = array('cs', 'calcu', 'md', 'wcalcu');
			foreach($person as $k){
				unset($temp);
				$query = $this->db->query("select * from fm_provider_person where provider_seq = '{$_GET['no']}' and gb = '{$k}'");
				$temp = $query->result_array();
				$this->template->assign($k, $temp[0]);
			}


		}

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	public function provider_shipping(){
		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));

		if( $_GET['reg']=='Y' ){
			$arr = explode("|",$_GET['company_code']);
			$cnt = 0;
			foreach($arr as $k){
				$tmp = config_load('delivery_url',$k);
				$data['deliveryCompany'][$k]		= $tmp[$k]['company'];
				$data['deliveryCompanyCode'][$cnt]	= $k;
				$cnt++;
			}
			if(!$_GET['company_code']) unset($data['deliveryCompanyCode']);
			###
			$data['summary']				= $_GET['summary'];
			$data['useYn']					= $_GET['use_yn'];
			$data['deliveryCostPolicy']		= $_GET['delivery_type'];
			if($_GET['delivery_type']=='pay'){
				$data['payDeliveryCost']		= $_GET['delivery_price'];
				$data['postpaidDeliveryCost']	= $_GET['post_price'];
				if($_GET['post_price']>0) $data['postpaidDeliveryCostYn'] = 'y';
			}else if($_GET['delivery_type']=='ifpay'){
				$data['ifpayFreePrice']			= $_GET['if_free_price'];
				$data['ifpayDeliveryCost']		= $_GET['delivery_price'];
				$data['ifpostpaidDeliveryCost']	= $_GET['post_price'];
				if($_GET['post_price']>0) $data['ifpostpaidDeliveryCostYn'] = 'y';
			}

			$arr2 = explode("|",$_GET['add_delivery_cost']);
			$cnt = 0;
			foreach($arr2 as $k){
				$tmps = explode(":", $k);
				$data['sigungu'][$cnt]			= $tmps[0];
				$data['addDeliveryCost'][$cnt]	= $tmps[1];
				$cnt++;
			}
			/*
			echo "<pre>";
			print_r($data);
			*/
			$this->template->assign($data);
		}

		if( isset($_GET['seq']) && $_GET['seq']!="" ){
			$sql = "select * from fm_provider_shipping where provider_seq = '{$_GET['seq']}'";
			$query = $this->db->query($sql);
			$temp = $query->result_array();
			$data = $temp[0];

			$arr = explode("|",$temp[0]['company_code']);
			$cnt = 0;
			foreach($arr as $k){
				$tmp = config_load('delivery_url',$k);
				$data['deliveryCompany'][$k]		= $tmp[$k]['company'];
				$data['deliveryCompanyCode'][$cnt]	= $k;
				$cnt++;
			}
			###
			$data['useYn']					= $data['use_yn'];
			$data['deliveryCostPolicy']		= $data['delivery_type'];
			if($data['delivery_type']=='pay'){
				$data['payDeliveryCost']		= $data['delivery_price'];
				$data['postpaidDeliveryCost']	= $data['post_price'];
				if($data['post_price']>0) $data['postpaidDeliveryCostYn'] = 'y';
			}else if($data['delivery_type']=='ifpay'){
				$data['ifpayFreePrice']			= $data['if_free_price'];
				$data['ifpayDeliveryCost']		= $data['delivery_price'];
				$data['ifpostpaidDeliveryCost']	= $data['post_price'];
				if($data['post_price']>0) $data['ifpostpaidDeliveryCostYn'] = 'y';
			}

			$arr2 = explode("|",$temp[0]['add_delivery_cost']);
			$cnt = 0;
			foreach($arr2 as $k){
				$tmps = explode(":", $k);
				$data['sigungu'][$cnt]			= $tmps[0];
				$data['addDeliveryCost'][$cnt]	= $tmps[1];
				$cnt++;
			}
			/*
			echo "<pre>";
			print_r($data);
			*/
			$this->template->assign($data);
		}

		$this->template->print_("tpl");
	}


	public function shipping_international(){

		if( isset($_GET['seq']) ){
			$sql = "select * from fm_provider_shipping where provider_seq = '{$_GET['seq']}'";
			$query = $this->db->query($sql);
			$temp = $query->result_array();
			$international = unserialize($temp[0]['international']);

			if($international['deliveryCost']) $international['deliveryCost'] = explode("|",$international['deliveryCost']);
			if($international['exceptCategory']) $international['exceptCategory'] = explode("|",$international['exceptCategory']);
			if($international['goodsWeight']) $international['goodsWeight'] = explode("|",$international['goodsWeight']);
			if($international['region']) $international['region'] = explode("|",$international['region']);
			if($international['regionSummary']) $international['regionSummary'] = explode("|",$international['regionSummary']);
			if($international['arrDeliveryCost']) $international['arrDeliveryCost'] = explode("|",$international['arrDeliveryCost']);
			$data = $international;
			if($data['exceptCategory']){
				$this->load->model('categorymodel');
				foreach($data['exceptCategory'] as $k => $exceptCategory){
					$data['exceptCategoryName'][] = $this->categorymodel->get_category_name($exceptCategory);
				}
			}
			$this->template->assign($data);
		}

		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	public function popup_image(){
		$file_path	= $this->template_path();
		$this->template->assign('goodsImageSize',config_load('goodsImageSize'));
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function mshop_popup_image(){
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->assign('browser_info',getBrowser());
		$this->template->print_("tpl");
	}


	/* 등급별 할인율 설정 */
	public function member_sale(){

		$this->load->model('membermodel');
		$list = $this->membermodel->member_sale_group_list();

		$sc = $_GET;
		$sc['orderby']			= (isset($_GET['orderby'])) ?	$_GET['orderby']:'sale_seq';
		$sc['sort']				= (isset($_GET['sort'])) ?		$_GET['sort']:'asc';
		$sc['page']				= (isset($_GET['page'])) ?		intval($_GET['page']):'1';
		$sc['perpage']			= '10';


		//할인율 MASTER 정보
		$qry = "select * from fm_member_group_sale";
		$qry .=" order by {$sc['orderby']} {$sc['sort']}";
		$sale_list = select_page($sc['perpage'],$sc['page'],10,$qry,'');

		$this->template->assign('page',$sale_list['page']);

		foreach ($sale_list["record"] as $datarow){

			foreach($list as $group){

				$qry = "select * from fm_member_group_sale_detail where sale_seq = '".$datarow["sale_seq"]."' and group_seq = '".$group["group_seq"]."'";
				$query = $this->db->query($qry);
				$detail_list = $query -> result_array();

				foreach($detail_list as $subdatarow){
					if($subdatarow["sale_use"] == "Y"){
						$subdata[$group["group_seq"]]["sale_use"]				= get_currency_price($subdatarow["sale_limit_price"],2)." 이상 구매";
					}else{
						$subdata[$group["group_seq"]]["sale_use"]				= "조건없음";
					}

					$subdata[$group["group_seq"]]["sale_price"]				= get_currency_price($subdatarow["sale_price"]);

					if($subdatarow["sale_price_type"] == "PER"){
						$subdata[$group["group_seq"]]["sale_price_type"]	= "% 할인";
					}else{
						$subdata[$group["group_seq"]]["sale_price_type"]	= $this->config_system['basic_currency']." 할인";
					}

					$subdata[$group["group_seq"]]["sale_option_price"] 		= get_currency_price($subdatarow["sale_option_price"]);

					if($subdatarow["sale_option_price_type"] == "PER"){
						$subdata[$group["group_seq"]]["sale_option_price_type"]		= "% 할인";
					}else{
						$subdata[$group["group_seq"]]["sale_option_price_type"]	= $this->config_system['basic_currency']." 할인";
					}

					$subdata[$group["group_seq"]]["point_use"]				= $subdatarow["point_use"];

					if($subdatarow["point_use"] == "Y"){
						$subdata[$group["group_seq"]]["point_use"]				= $subdatarow["point_limit_price"]."원 이상 구매";
					}else{
						$subdata[$group["group_seq"]]["point_use"]				= "조건없음";
					}

					$subdata[$group["group_seq"]]["point_price"]			= $subdatarow["point_price"];

					if($subdatarow["point_price_type"] == "PER"){
						$subdata[$group["group_seq"]]["point_price_type"]		= "% 적립";
					}else{
						$subdata[$group["group_seq"]]["point_price_type"]		= $this->config_system['basic_currency']." 적립";
					}


					$subdata[$group["group_seq"]]["reserve_price"]			= $subdatarow["reserve_price"];

					if($subdatarow["reserve_price_type"] == "PER"){
						$subdata[$group["group_seq"]]["reserve_price_type"]		= "% 적립";
					}else{
						$subdata[$group["group_seq"]]["reserve_price_type"]		=  $this->config_system['basic_currency']." 적립";
					}

					$subdata[$group["group_seq"]]["reserve_select"]			= $subdatarow["reserve_select"];
					$subdata[$group["group_seq"]]["reserve_year"]			= $subdatarow["reserve_year"];
					$subdata[$group["group_seq"]]["reserve_direct"]			= $subdatarow["reserve_direct"];
					$subdata[$group["group_seq"]]["point_select"]			= $subdatarow["point_select"];
					$subdata[$group["group_seq"]]["point_year"]				= $subdatarow["point_year"];
					$subdata[$group["group_seq"]]["point_direct"]			= $subdatarow["point_direct"];
				}


			}

			$data[$datarow["sale_seq"]] = $subdata;
			$data[$datarow["sale_seq"]]["sale_seq"] = $datarow["sale_seq"];
			$data[$datarow["sale_seq"]]["sale_title"] = $datarow["sale_title"];
			$data[$datarow["sale_seq"]]["_no"] = $datarow["_no"];
			$data[$datarow["sale_seq"]]["totalcount"] = $sale_list['page']['totalcount'];
			$data[$datarow["sale_seq"]]["loop"] = $list;
			$data[$datarow["sale_seq"]]["gcount"] = count($list);
			unset($limit_goods);
			unset($limit_cate);
			###
			$sql = "SELECT
							distinct A.*, B.*
						FROM
							fm_member_group_issuegoods A
							LEFT JOIN
							(SELECT
								g.goods_seq, g.goods_name, o.price
							FROM
								fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y') B ON A.goods_seq = B.goods_seq
						WHERE
							A.sale_seq = '{$datarow["sale_seq"]}'";
			$query = $this->db->query($sql);
			foreach ($query->result_array() as $row){
				$limit_goods[] = $row;
			}

			$data[$datarow["sale_seq"]]["issuegoods"] = $limit_goods;


			###
			$this->load->model('categorymodel');
			$this->db->where('sale_seq', $datarow["sale_seq"]);
			$query = $this->db->get('fm_member_group_issuecategory');
			foreach ($query->result_array() as $row){
				$row['title'] =  $this->categorymodel->get_category_name($row['category_code']);
				$limit_cate[] = $row;
			}

			$data[$datarow["sale_seq"]]["issuecategorys"] = $limit_cate;


			### 브랜드 제외
			$this->load->model('brandmodel');
			$this->db->where('sale_seq', $datarow["sale_seq"]);
			$query = $this->db->get('fm_member_group_issuebrand');
			foreach ($query->result_array() as $row){
				$row['title'] =  $this->brandmodel->get_brand_name($row['category_code']);
				$limit_brand[] = $row;
			}

			$data[$datarow["sale_seq"]]["issuebrands"] = $limit_brand;


		}

		$service_code = $this->config_system['service']['code'];

		if		(serviceLimit('H_EXAD')){
			$default_member_sale_cnt = 5;
		}else if(serviceLimit('H_PRST')){
			$default_member_sale_cnt = 3;
		}else{
			$default_member_sale_cnt = 1;
		}

		$this->config_system['service']['max_member_sale_cnt'] += $default_member_sale_cnt;

		$this->template->assign(array('use_member_sale_cnt'=>0)); //등급별 혜택 세트 추가 관련
		//$this->template->assign(array('use_member_sale_cnt'=>$sale_list['page']['totalcount']));
		$this->template->assign(array('service_code'=>$service_code));
		$this->template->assign(array('config_system'=>$this->config_system));
		$this->template->assign(array('default_member_sale_cnt'=>$default_member_sale_cnt));
		$this->template->assign(array('data'=>$data));
		$this->template->assign(array('loop'=>$list,'gcount'=>count($list)));

		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}


	public function member_sale_write(){

		$this->load->model('membermodel');
		$list = $this->membermodel->member_sale_group_list();


		if($_GET["sale_seq"]){
			//일반가입 정보
			$qry = "select * from fm_member_group_sale where sale_seq = '".$_GET["sale_seq"]."'";
			$query = $this->db->query($qry);
			$sale_list = $query -> result_array();
			$this->template->assign(array('sale_title'=>$sale_list[0]["sale_title"]));
			$this->template->assign(array('defualt_yn'=>$sale_list[0]["defualt_yn"]));

			foreach ($sale_list as $datarow){

				foreach($list as $group){

					$qry = "select * from fm_member_group_sale_detail where sale_seq = '".$datarow["sale_seq"]."' and group_seq = '".$group["group_seq"]."'";
					$query = $this->db->query($qry);
					$detail_list = $query -> result_array();

					foreach($detail_list as $subdatarow){

						$subdata[$group["group_seq"]]["sale_use"]				= $subdatarow["sale_use"];
						$subdata[$group["group_seq"]]["sale_limit_price"]		= $subdatarow["sale_limit_price"];
						$subdata[$group["group_seq"]]["sale_price"]				= $subdatarow["sale_price"];

						$subdata[$group["group_seq"]]["sale_price_type"]		= $subdatarow["sale_price_type"];
						$subdata[$group["group_seq"]]["sale_option_price"] 		= $subdatarow["sale_option_price"];

						$subdata[$group["group_seq"]]["sale_option_price_type"]	= $subdatarow["sale_option_price_type"];
						$subdata[$group["group_seq"]]["point_use"]				= $subdatarow["point_use"];

						$subdata[$group["group_seq"]]["point_use"]				= $subdatarow["point_use"];
						$subdata[$group["group_seq"]]["point_limit_price"]		= $subdatarow["point_limit_price"];
						$subdata[$group["group_seq"]]["point_price"]			= $subdatarow["point_price"];

						$subdata[$group["group_seq"]]["point_price_type"]		= $subdatarow["point_price_type"];

						$subdata[$group["group_seq"]]["reserve_price"]			= $subdatarow["reserve_price"];

						$subdata[$group["group_seq"]]["reserve_price_type"]		= $subdatarow["reserve_price_type"];
						$subdata[$group["group_seq"]]["reserve_select"]			= $subdatarow["reserve_select"];
						$subdata[$group["group_seq"]]["reserve_year"]			= $subdatarow["reserve_year"];
						$subdata[$group["group_seq"]]["reserve_direct"]			= $subdatarow["reserve_direct"];
						$subdata[$group["group_seq"]]["point_select"]			= $subdatarow["point_select"];
						$subdata[$group["group_seq"]]["point_year"]				= $subdatarow["point_year"];
						$subdata[$group["group_seq"]]["point_direct"]			= $subdatarow["point_direct"];
					}


				}

				$data[$datarow["sale_seq"]] = $subdata;
				$data[$datarow["sale_seq"]]["sale_seq"] = $datarow["sale_seq"];
				$data[$datarow["sale_seq"]]["sale_title"] = $datarow["sale_title"];
				$data[$datarow["sale_seq"]]["loop"] = $list;
				$data[$datarow["sale_seq"]]["gcount"] = count($list);
				unset($limit_goods);
				unset($limit_cate);
				###
				$sql = "SELECT
								distinct A.*, B.*
							FROM
								fm_member_group_issuegoods A
								LEFT JOIN
								(SELECT
									g.goods_seq, g.goods_name, o.price
								FROM
									fm_goods g LEFT JOIN fm_goods_option o ON g.goods_seq = o.goods_seq AND o.default_option = 'y') B ON A.goods_seq = B.goods_seq
							WHERE
								A.sale_seq = '{$datarow["sale_seq"]}'";
				$query = $this->db->query($sql);
				foreach ($query->result_array() as $row){
					$limit_goods[] = $row;
				}

				$data[$datarow["sale_seq"]]["issuegoods"] = $limit_goods;


				###
				$this->load->model('categorymodel');
				$this->db->where('sale_seq', $datarow["sale_seq"]);
				$query = $this->db->get('fm_member_group_issuecategory');
				foreach ($query->result_array() as $row){

					$row['title'] =  $this->categorymodel->get_category_name($row['category_code']);
					$limit_cate[] = $row;
				}


				$data[$datarow["sale_seq"]]["issuecategorys"] = $limit_cate;


				### 예외 브랜드 추가 by jhko 2019-02-18
				$this->load->model('brandmodel');
				$this->db->where('sale_seq', $datarow["sale_seq"]);
				$query = $this->db->get('fm_member_group_issuebrand');
				foreach ($query->result_array() as $row){
					$row['title'] =  $this->brandmodel->get_brand_name($row['category_code']);
					$limit_brand[] = $row;
				}

				$data[$datarow["sale_seq"]]["issuebrands"] = $limit_brand;

			}

		}
		$this->template->assign(array('data'=>$data));
		$this->template->assign(array('loop'=>$list,'gcount'=>count($list)));

		$reserve = config_load('reserve');
		$this->template->assign(array('reserve'=>$reserve));




		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}


	function member_sale_delete(){

		$this->tempate_modules();
		$filePath	= $this->template_path();

		$this->load->model('membermodel');

		$where_str = "sale_seq <> '".$_GET["sale_seq"]."'";
		$sale_list = $this->membermodel->get_member_sale($where_str);

		$where_str = "sale_seq = '".$_GET["sale_seq"]."'";
		$sale_title = $this->membermodel->get_member_sale($where_str, "sale_title");

		$this->template->assign(array('list'=>$sale_list));
		$this->template->assign(array('sale_title'=>$sale_title[0]["sale_title"]));

		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");

	}

	function search(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_address_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}

		$cfg_tmp = config_load("search");

		$cfg_search['popular_search'] = $cfg_tmp['popular_search']?$cfg_tmp['popular_search']:'n';
		$cfg_search['popular_search_limit_day'] = $cfg_tmp['popular_search_limit_day']?$cfg_tmp['popular_search_limit_day']:30;
		$cfg_search['popular_search_recomm_limit_day'] = $cfg_tmp['popular_search_recomm_limit_day']?$cfg_tmp['popular_search_recomm_limit_day']:30;

		$cfg_search['auto_search'] = $cfg_tmp['auto_search']?$cfg_tmp['auto_search']:'n';
		$cfg_search['auto_search_limit_day'] = $cfg_tmp['auto_search_limit_day']?$cfg_tmp['auto_search_limit_day']:30;
		$cfg_search['auto_search_recomm_limit_day'] = $cfg_tmp['auto_search_recomm_limit_day']?$cfg_tmp['auto_search_recomm_limit_day']:30;

		$cfg_search_word['main'] = "메인 페이지 및 그 외 페이지";
		$cfg_search_word['good_view'] = "상품상세 페이지";
		$cfg_search_word['goods_search'] = "검색결과 페이지";
		$cfg_search_word['category'] = "카테고리 페이지";
		$cfg_search_word['brand'] = "브랜드 페이지";
		$cfg_search_word['location'] = "지역 페이지";
		$cfg_search_word['board'] = "게시판 페이지";
		$cfg_search_word['mypage'] = "MY 페이지";
		$cfg_search_word['event'] = "이벤트(사은품) 페이지";

		// 입점사버전 일 경우
		if(serviceLimit('H_AD')){
			$cfg_search_word['mshop'] = "미니샵 페이지";
		}


		$query = "select * from fm_search_word";
		$query = $this->db->query($query);
		foreach($query->result_array() as $data){
			$result[$data['page']][] = $data;
		}

		// 우편번호 설정
		$cfg_zipcode = config_load("zipcode");

		$this->template->assign('cfg_zipcode',$cfg_zipcode);

		$this->template->assign('cfg_search',$cfg_search);
		$this->template->assign('cfg_search_word',$cfg_search_word);
		$this->template->assign('result',$result);
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}


	/* 등급별 구매혜택 세트 추가 신청 */
	public function member_payment(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}

		$req_type = 'MEMBER_SALE';
		$param = "req_domain=".$domain."&req_mallid=".$mall_id."&req_type=".$req_type."&req_url=/myshop&payment_type=".$_GET['type']."&totalCnt=".$_GET['totalCnt'];
		$param = makeEncriptParam($param);

		$this->template->assign('param',$param);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}



	/* 등급별 구매혜택 결제 로그 */
	public function member_account_log(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}

		$req_type = 'MEMBER_SALE_ACCOUNT';
		$param = "req_domain=".$domain."&req_mallid=".$mall_id."&req_type=".$req_type."&req_url=/myshop";
		$param = makeEncriptParam($param);

		$this->template->assign('param',$param);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}


	public function default_add_delivery(){

		$query = "select * from fm_default_addshipping";

		$query = $this->db->query($query);
		$result = $query->result_array();

		$this->template->assign('loop',$result);
		$filePath	= $this->template_path();
		$this->template->define(array('tpl'=>$filePath));
		$this->template->print_("tpl");
	}

	public function pop_manager_member_log(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function manager_member_downloadlist() {
		### SEARCH
		$sc						= $_POST;
		$sc['search_text']		= ($sc['search_text'] == '관리자 아이디') ? '':$sc['search_text'];
		$sc['perpage']		= (!empty($_POST['perpage'])) ?	intval($_POST['perpage']):10;
		$sc['page']			= (!empty($_POST['page'])) ?		intval(($_POST['page'] - 1) * $sc['perpage']):0;

		$data = array();
		$dataloop = array();

		$sqlWhereClause = "";
		if (!empty($sc['sdate']) && !empty($sc['edate'])) {
			$start_date = $sc['sdate'].' 00:00:00';
			$end_date = $sc['edate'].' 23:59:59';
			$sqlWhereClause.=" AND A.reg_date BETWEEN '{$start_date}' AND '{$end_date}' ";
		}

		if (!empty($sc['search_text'])) {
			$sqlWhereClause .= " AND A.manager_id LIKE '".$sc['search_text']."%'";
		}

		$sql = "SELECT
				A.*
			FROM
				fm_log_member_download A
			WHERE 1 ".$sqlWhereClause;

		$sql .=" ORDER BY A.seq desc";
		$limit =" limit {$sc['page']}, {$sc['perpage']} ";

		$query = $this->db->query($sql.$limit);
		$data['result'] = $query->result_array();

		$query = $this->db->query($sql);
		$data['count'] = $query->num_rows();
		$data['html'] = "";

		$sc['searchcount']	 = $data['count'];
		$sc['total_page']	 = ceil($sc['searchcount']	 / $sc['perpage']);

		if ($data['result']) {
			foreach($data['result'] as $datarow){
				$str_down_count = "";
				if ($datarow['down_count']) {
					$str_down_count = sprintf("(%s명)",number_format($datarow['down_count']));
				}
				$datarow['content'] = sprintf("회원정보%s를 다운로드 하였습니다. (%s) %s", $str_down_count, $datarow['ip'], $datarow['file_name']);
				$data['html'] .= sprintf("<tr><td class='its-td-align center'>%s(%s)</td><td class='its-td-align center'>%s</td><td class='its-td-align center'>%s</td></tr>", get_manager_name($datarow['manager_seq']), $datarow['manager_id'], $datarow['content'], $datarow['reg_date']);
			}
		} else {
			$data['html'] .= sprintf("<tr><td class='its-td-align center' colspan='3'>%s</td></tr>","로그 내역이 없습니다.");
		}

		// 페이징 처리 위한 변수 셋팅
		$page =  get_current_page($sc);
		$pagecount = get_page_count($sc, $data['count']);

		### PAGE & DATA
		$sc['searchcount']	 = $data['count'];
		$sc['total_page']		= @ceil($sc['searchcount']/ $sc['perpage']);
		$sc['totalcount']	 = get_rows('fm_log_member_download');

		$result = array( 'content'=>$data['html'], 'searchcount'=>$sc['searchcount'], 'totalcount'=>$sc['totalcount'], 'nowpage'=>(($sc['page']/$sc['perpage'])+1), 'total_page'=>$sc['total_page'], 'page'=>$page, 'pagecount'=>(int)$pagecount);

		echo json_encode($result);
		exit;
	}

	public function setting_editor_popup(){
		$config_setting_editor = config_load('goods_contents_editor');

		$file_path	= $this->template_path();
		$this->template->assign(array('config_setting_editor'=>$config_setting_editor));
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function watermark_setting(){
		serviceLimit('H_FR','process');

		$config_watermark = config_load('watermark');

		if($config_watermark['watermark_position']!=''){
			$config_watermark['watermark_position'] = explode('|',$config_watermark['watermark_position']);
		}

		$file_path	= $this->template_path();
		$this->template->assign(array('config_watermark'=>$config_watermark));
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	// 굿스플로 결제 :: 2015-06-25 lwh
	public function goodsflow_payment(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$shopSno	= isset($shopSno) ? $shopSno : $this->config_system['shopSno'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}

		$gf_param = "req_domain=".$domain."&req_mallid=".$mall_id."&shop_sno=".$shopSno."&req_type=GOODSFLOW&req_url=/myshop";
		$gf_param = makeEncriptParam($gf_param);

		$this->template->assign('param',$gf_param);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	// 굿스플로 사용현황 :: 2015-06-29 lwh
	public function goodsflow_log(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();

		$gf_config['terms']	= config_load('goodsflow');
		$this->load->model('goodsflowmodel');
		$this->load->model('providermodel');

		$sc	= $_GET;
		if ($_GET['no'])
		{
			$sc['provider_seq'] = $_GET['no'];
		}
		$log_list	= $this->goodsflowmodel->goodsflow_log_list($sc);
		$provider	= $this->providermodel->provider_goods_list_sort();

		$this->template->assign('provider',$provider);
		$this->template->assign('gf_config',$gf_config['terms']);
		$this->template->assign('pagin',$log_list['paginlay']);
		$this->template->assign('log_list',$log_list['list']);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function popup_print_setting(){

		$this->tempate_modules();

		if	(!$this->scm_cfg)	$this->scm_cfg	= config_load('scm');

		$provider_seq	= 1;
		$query			= $this->db->query("select * from fm_setting_print where provider_seq=?",$provider_seq);
		$data			= $query->row_array();

		$shopName		= $this->config_basic['shopName'];
		$domain			= $this->config_system['domain'];

		if(! $shopName ) $shopName = "○○○몰";
		if(! $domain ) $domain = "www.○○○○○.com";

		if( !$data['order_centerinfo_message'] ){
			$data['order_centerinfo_message'] = "<table width='100%' style='border-collapse:collapse;border-top:1px solid #aaa;border-right:1px solid #dadada;' cellpadding='0' cellspacing='0'>
			<tr>
				<td style='border-left:1px solid #dadada;border-bottom:1px solid #dadada;padding:5px;'>
					".$shopName." (".$domain.")
				</td>
				<td style='border-left:1px solid #dadada;border-bottom:1px solid #dadada;padding:5px;'>
					<ul>
					<li>고객만족센터 : 0000-0000 (운영시간 평일 10시~18시, 주말/공휴일 휴무)</li>
					<li>취소 : 해당 상품의 결제취소 수량입니다.</li>
					</ul>
				</td>
			</tr>
			</table>";
		}

		if( !$data['export_centerinfo_message'] ){
			$data['export_centerinfo_message'] = "<table width='100%' style='border-collapse:collapse;border-top:1px solid #aaa;border-right:1px solid #dadada;' cellpadding='0' cellspacing='0'>
			<tr>
				<td style='border-left:1px solid #dadada;border-bottom:1px solid #dadada;padding:5px;'>
					".$shopName." (".$domain.")
				</td>
				<td style='border-left:1px solid #dadada;border-bottom:1px solid #dadada;padding:5px;'>
					<ul>
					<li>고객만족센터 : 0000-0000 (운영시간 평일 10시~18시, 주말/공휴일 휴무)</li>
					<li>취소 : 해당 상품의 결제취소 수량입니다.</li>
					<li>발송 : 본 발송(출고)내역서로 배송해 드리는 해당 상품의 발송수량입니다.</li>
					</ul>
				</td>
			</tr>
			</table>";
		}



		//2016.04.20 바코드 설정 불러오기 추가 pjw
		$this->load->model('barcodemodel');
		$barcode_info		= $this->barcodemodel->get_barcode_info();
		$this->template->assign(array('use_code'			=>$barcode_info[$barcode_info['use_code']]));
		$this->template->assign(array('use_code_order'		=>$barcode_info[$barcode_info['use_code_order']]));

		$this->template->assign(array('scm_cfg' => $this->scm_cfg));
		$this->template->assign($data);
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}


	## 네아로(네이버아이디로로그인) API 연동 창 불러오기. @2015-12-17 pjm
	function sns_nid_api(){

		$this->tempate_modules();

		## sns 로그인&가입 관련
		$this->joinform_sns();

		if($_SERVER['HTTPS']) $shop_protocol = 'https'; else $shop_protocol = 'http';

		$this->template->assign(array(
								'ceo'=>$this->config_basic['ceo']
								,'shopName'=>$this->config_basic['shopName']
								,'shopcode'=>$this->config_system['shopSno']
								,'apicallurl'=>"https://firstmall.kr/naverAPI/nid_apply.php"
								,'shop_callbackurl'=>$_SERVER['HTTP_HOST']
								,'shop_protocol'=>$shop_protocol
								));

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	## SNS 설정방법 인터페이스에서 가져오기. @2016-05-09 jhr
	public function get_sns_guide_ajax(){
		$this->load->helper('admin');
		$mode = $_GET['mode'];
		if($mode) $snsconf_detail = getGabiaPannel('snsconf_'.$mode.'_guide');
		echo $snsconf_detail;
	}

	public function multi()
	{

		$this->admin_menu();
		$this->load->model('adminenvmodel');
		$this->load->model('currencymodel');
		$this->tempate_modules();
		$params = array('use_yn'=>'y');
		$query = $this->adminenvmodel->get($params);

		foreach($query->result_array() as $data){
			$data['currency_loop'] = array();
			$params_currency = array('admin_env_seq'=>$data['admin_env_seq']);
			$query_currency = $this->currencymodel->get($params_currency);
			foreach($query_currency->result_array() as $data_currency){
				$data['currency_loop'][] = $data_currency;
			}
			$loop[] = $data;
		}
		foreach(code_load('language') as $data_code){
			$language_codes[$data_code['codecd']] = $data_code['value'];
		}
		foreach(code_load('currency') as $data_code){
			$currency_codes[$data_code['codecd']] = $data_code['value'];
		}
		$this->template->assign(array(
			'loop'				=> $loop,
			'language_codes'	=> $language_codes,
			'currency_codes'	=> $currency_codes
		));
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 일반 설정 */
	public function multi_basic(){

		$this->admin_menu();
		$admin_env_seq = (int) $_GET['no'];
		$this->load->model('adminenvmodel');
		$this->load->model('currencymodel');
		$params = array('use_yn'=>'y','admin_env_seq'=>$admin_env_seq);
		$query = $this->adminenvmodel->get($params);
		list($data) = $query->result_array();
		$data['compare_currencys'] = explode(',',$data['compare_currency']);
		$data['currency_loop'] = array();
		$params_currency = array('admin_env_seq'=>$data['admin_env_seq']);
		$query_currency = $this->currencymodel->get($params_currency);
		foreach($query_currency->result_array() as $data_currency){
			$data['currency_loop'][] = $data_currency;
		}
		$data_admin_env = $data;
		foreach(code_load('language') as $data_code){
			$language_codes[$data_code['codecd']] = $data_code['value'];
		}
		foreach(code_load('currency') as $data_code){
			$currency_codes[$data_code['codecd']] = $data_code['value'];
		}
		$this->template->assign(array(
			'data_admin_env'	=> $data_admin_env,
			'language_codes'	=> $language_codes,
			'currency_codes'	=> $currency_codes
		));
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();
		$arrBasic = ($this->config_basic)?$this->config_basic:config_load('basic');

		$this->load->model('configsalemodel');
		$sc['type'] = 'mobile';
		$systemmobiles = $this->configsalemodel->lists($sc);
		$this->template->assign('systemmobiles',$systemmobiles['result']);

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

		## sns 로그인&가입 관련
		$this->joinform_sns();
		//debug($arrBasic);
		if(isset($arrBasic['businessLicense']))$arrBasic['businessLicense'] = explode('-',$arrBasic['businessLicense']);
		if(isset($arrBasic['companyPhone']))$arrBasic['companyPhone'] = explode('-',$arrBasic['companyPhone']);
		if(isset($arrBasic['companyFax']))$arrBasic['companyFax'] = explode('-',$arrBasic['companyFax']);
		if(isset($arrBasic['companyZipcode']))$arrBasic['companyZipcode'] = $arrBasic['companyZipcode'];
		if(isset($arrBasic['companyZipcode']))$arrBasic['companyZipcode'] = str_replace('-','',$arrBasic['companyZipcode']);
		if(isset($arrBasic['companyEmail']))$arrBasic['companyEmail'] = explode('@',$arrBasic['companyEmail']);
		if(isset($arrBasic['partnershipEmail']))$arrBasic['partnershipEmail'] = explode('@',$arrBasic['partnershipEmail']);
		if(count($arrBasic['companyPhone']) < 3){
			$arrBasic['companyPhone'][2] = $arrBasic['companyPhone'][1];
			$arrBasic['companyPhone'][1] = $arrBasic['companyPhone'][0];
			$arrBasic['companyPhone'][0] = '';
		}
		if(isset($arrBasic['shopBranch'])){
			if(is_array($arrBasic['shopBranch']))foreach($arrBasic['shopBranch'] as $codecd2){
				$codecd1 = substr($codecd2,0,3);
				list($groupcd1) = code_load('shopBranch',$codecd1);
				list($groupcd2) = code_load('shopBranch'.$codecd1,$codecd2);
				$ret[] = array(
					'groupcd1'=>$groupcd1['value'],
					'groupcd2'=>$groupcd2['value'],
					'codecd'=>$codecd2
				);
			}
			$arrBasic['shopBranch'] = $ret;
		}

		//본사 미니샵이미지
		$query = $this->db->query("select * from fm_provider A where A.provider_seq = '1'");
		$providerdata = $query->row_array();
		$providerdata['main_visual_name']	= basename($providerdata['main_visual']);
		$this->template->assign('providerdatainfo',$providerdata);

		$reserve = ($this->reserves)?$this->reserves:config_load('reserve');
		$this->template->assign('reserve',$reserve);

		$this->template->define(array('tpl'=>$filePath));
		$this->template->assign($arrBasic);
		$this->template->print_("tpl");
	}

	## 다국어 경고창 설정 페이지 @2016-06-13 jhr

	public function alert_setting(){
		/* 관리자 권한 체크 : 시작 */
//		$auth = $this->authmodel->manager_limit_act('alert_view');
//		if(!$auth){
//			$callback = "history.go(-1);";
//			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
//			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
//			$this->template->print_("denined");
//			exit;
//		}
		/* 관리자 권한 체크 : 끝 */

		$this->load->model('alertmodel');

		$sc		= $_GET;
		$data	= $this->alertmodel->alert_list($sc);

		$group = 0;
		foreach($data as $k => $v){
			if	($k%100 == 0 && $k > 0)
				$group++;
			$loop[$group][$k] = $v;
		}

		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$this->template->assign('loop',$loop);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	// 택배사 설정 :: 2016-08-17 lwh
	public function delivery_company(){
		$this->admin_menu();
		$this->tempate_modules();
		$filePath	= $this->template_path();

		### SERVICE CHECK
		$auth = $this->authmodel->manager_limit_act('setting_deliverycompany_view');
		if(!$auth){
			pageBack($this->auth_msg);
			exit;
		}
		$auth = $this->authmodel->manager_limit_act('setting_deliverycompany_act');
		if(!$auth){
			$this->template->assign('service_limit','Y');
		}

		if	($_GET['provider_seq'] > 1){
			$provider_seq			= $_GET['provider_seq'];
			$deliveryCompanyCode	= config_load('providerDeliveryCompanyCode', $provider_seq);
			$deliveryCompanyCode	= $deliveryCompanyCode[$provider_seq];
			$this->template->assign("sc",$_GET);

			$viewParam['provider_seq']	= $_GET['provider_seq'];
			$viewParam['provider_name']	= $_GET['provider_name'];
			$this->template->assign('view',$viewParam);
		}else{
			$provider_seq			= 1;
			$deliveryCompanyCode	= config_load('shippingdelivery', 'deliveryCompanyCode');
			$deliveryCompanyCode	= $deliveryCompanyCode['deliveryCompanyCode'];
		}

		$delivery_url			= config_load('delivery_url');
		// 택배 업무 자동화 자동등록 - 서버분리로 인해 임시 적용 :: 2017-01-19 lwh
		if(!$delivery_url['code97'] || !$delivery_url['code98'] || !$delivery_url['code99']){
			config_save('delivery_url',array('code97'=>array('company'=>'롯데택배 업무자동화','url'=>'')));
			config_save('delivery_url',array('code98'=>array('company'=>'굿스플로 업무자동화','url'=>'')));
			config_save('delivery_url',array('code99'=>array('company'=>'우체국택배 업무자동화','url'=>'')));
			$delivery_url			= config_load('delivery_url');
		}
		if	($delivery_url && $deliveryCompanyCode){
			foreach($delivery_url as $code => $data){
				if	(in_array($code, $deliveryCompanyCode)){
					$key = array_search($code, $deliveryCompanyCode);
					$tmpSel[$key][$code]	= $data;
				}else{
					$deliveryCompany[$code]	= $data;
				}
			}
			for($i=0; $i <= count($tmpSel); $i++){
				foreach($tmpSel[$i] as $key => $val)		$selectedCompany[$key] = $val;
			}
		}else{
			$deliveryCompany	= $delivery_url;
		}

		## 현태택배업무자동화서비스 세팅값 :: 2015-07-10
		$this->load->model('invoiceapimodel');
		$config_invoice = $this->invoiceapimodel->get_invoice_setting($provider_seq);
		$this->template->assign("config_invoice",$config_invoice);

		## 우체국택배업무자동화서비스 세팅값 :: 2016-03-29 lwh
		$this->load->model('epostmodel');
		$config_epost = $this->epostmodel->get_epost_setting($provider_seq);
		if(!$config_epost['biz_name']){ // 정보가 없으면 기본적으로 사업자 정보를 넣어줌.
			if($provider_seq == 1){
				if($this->config_basic['companyAddress_type'] == 'street'){
					$address = $this->config_basic['companyAddress_street'] . ' ' . $this->config_basic['companyAddressDetail'];
				}else{
					$address = $this->config_basic['companyAddress'] . ' ' . $this->config_basic['companyAddressDetail'];
				}
				$config_epost['biz_name']		= $this->config_basic['companyName'];
				$config_epost['biz_ceo']		= $this->config_basic['ceo'];
				$config_epost['biz_no']			= $this->config_basic['businessLicense'];
				$config_epost['biz_zipcode']	= $this->config_basic['companyZipcode'];
				$config_epost['biz_address']	= $address;
				$config_epost['biz_phone']		= $this->config_basic['companyPhone'];
				$config_epost['biz_email']		= $this->config_basic['companyEmail'];
			}else{
				$this->load->model('providermodel');
				$provider_info = $this->providermodel->get_provider($provider_seq);

				if($provider_info['info_address1_type'] == 'street'){
					$address = $provider_info['info_address1_street'] . ' ' . $provider_info['info_address2'];
				}else{
					$address = $provider_info['info_address1'] . ' ' . $provider_info['info_address2'];
				}
				$config_epost['biz_name']		= $provider_info['info_name'];
				$config_epost['biz_ceo']		= $provider_info['info_ceo'];
				$config_epost['biz_no']			= $provider_info['info_num'];
				$config_epost['biz_zipcode']	= $provider_info['info_zipcode'];
				$config_epost['biz_address']	= $address;
				$config_epost['biz_phone']		= $provider_info['info_phone'];
				$config_epost['biz_email']		= $provider_info['info_email'];
			}
		}
		$this->template->assign("config_epost",$config_epost);
		## 우체국택배업무자동화서비스 END :: 2016-03-29 lwh

		## 굿스플로 입점사 이용유무 없을경우 기본값 지정 :: 2015-07-17 lwh
		if($this->config_system['goodsflow_use']==''){
			config_save('system',array('goodsflow_use'=>'1'));
		}

		## 굿스플로 서비스 세팅값 및 결과체크 :: 2015-06-12 lwh
		$this->load->model('goodsflowmodel');
		$this->config_goodsflow = config_load('goodsflow');
		$this->config_goodsflow['setting'] = $this->goodsflowmodel->get_goodsflow_setting($provider_seq);
		$service_cnt	= $this->goodsflowmodel->get_service_info('view');
		// 연동 신청중일때 신청결과 재 확인
		if($this->config_goodsflow['setting']['goodsflow_step']=='2'){
			$apiParam['requestKey'] = $this->config_goodsflow['setting']['requestKey'];
			$apiRespon	= $this->goodsflowmodel->apiSender('getServiceResult',$apiParam);
			if($apiRespon['result']){ // 결과가 변동되어 재 호출
				$step_param['goodsflow_step']	= $apiRespon['goodsflow_step'];
				$step_param['goodsflow_msg']	= $apiRespon['goodsflow_msg'];
				$step_param['goodsflow_err']	= $apiRespon['goodsflow_err'];
				$this->goodsflowmodel->set_goodsflow_step($provider_seq,$step_param);
				$this->config_goodsflow['setting'] = $this->goodsflowmodel->get_goodsflow_setting($provider_seq);
			}
		}
		// 설정 필요 시 저장 후 재로드 :: 2017-11-29 lwh
		if(!$this->config_goodsflow['terms']['boxname'] || $this->config_goodsflow['setting']['goodsflow_step'] != 1){
			$goodsflow_deli = $this->goodsflowmodel->delivery_set();
			config_save('goodsflow',array('terms'=>$goodsflow_deli));
			$this->config_goodsflow = config_load('goodsflow');
			$this->config_goodsflow['setting'] = $this->goodsflowmodel->get_goodsflow_setting($provider_seq);
		}

		//5자리 우편번호 양식(6자리 우편번호도 "-"  없음)
		$this->config_goodsflow['setting']['goodsflowNewZipcode']	= implode('', (array)$this->config_goodsflow['setting']['goodsflowZipcode']);

		$this->template->assign("config_goodsflow",$this->config_goodsflow);
		$this->template->assign("service_cnt",$service_cnt);
		$this->template->assign(array(
			'provider_seq'		=> $provider_seq,
			'deliveryCompany'	=> $deliveryCompany,
			'selectedCompany'	=> $selectedCompany,
		));
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");

	}
	
	public function instargram_ajax()
	{
		// sns 설정 출력
		echo json_encode($this->arrSns);
	}
}
/* End of file setting.php */
/* Location: ./app/controllers/admin/setting.php */
