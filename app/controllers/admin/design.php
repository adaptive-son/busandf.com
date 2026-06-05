<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class design extends admin_base {

	var $realSkin;
	var $workingSkin;

	var $realMobileSkin;
	var $workingMobileSkin;

	var $realFammerceSkin;
	var $workingFammerceSkin;

	var $designWorkingSkin;
	var $folders;

	public function __construct() {
		parent::__construct();
		$this->load->helper('design');
		$this->load->model('layout');
		$this->load->helper('text');
		$this->load->model('designmodel');

		$this->template->assign(array('realSkin'=>$this->realSkin));
		$this->template->assign(array('workingSkin'=>$this->workingSkin));

		$this->template->assign(array('realMobileSkin'=>$this->realMobileSkin));
		$this->template->assign(array('workingMobileSkin'=>$this->workingMobileSkin));

		$this->template->assign(array('realFammerceSkin'=>$this->realFammerceSkin));
		$this->template->assign(array('workingFammerceSkin'=>$this->workingFammerceSkin));

		$this->template->assign(array('designWorkingSkin'=>$this->designWorkingSkin));

		$this->template->assign(array('mobileMode'=>$this->mobileMode));
		$this->template->assign(array('arrSns'=>$this->arrSns));

		// 스킨의 영역별 폴더 구분
		$this->folders = $this->layout->get_folders_in_skin();

		// 웹FTP 템플릿 define
		$this->template->define(array('webftp'=>$this->skin.'/webftp/_webftp.html'));
		$this->template->define(array('mini_webftp'=>$this->skin.'/webftp/_mini_webftp.html'));

		// 페이지목록에서 숨길 파일 리스트
		$this->hidden_page_list = array(
			'goods/contents.html',
			'goods/user_select_list.html',
			'goods/zoom.html',
			'goods/user_select.html',
			'order/optional.html',
			'order/consumer_cart.html',
			'order/consumer_settle.html',
			'member/auth_chk.html',
			'member/join_gate.html',
			'member/register_form.html',
			'mypage/order_exchange.html',
			'mypage/order_refund.html',
			'mypage/order_return.html',
			'mypage/taxwrite.html',
			'goods/autocomplete.html',
			'goods/brand_list.html',
			'goods/coupon_location_ajax.html',
			'goods/personal.html',
			'goods/qna_view_layer.html',
			'goods/review_view_layer.html',
			'goods/restock_notify_apply.html',
			'order/goods_select.html',
			'order/order_admin_option.html',
			'member/popup_change_pass.html',
			'member/recommend.html',
			'member/register_sns_form.html',
			'mypage/buy_gift.html',
			'mypage/coupon_use.html',
			'mypage/coupon_view.html',
			'mypage/export_list_coupon.html',
			'mypage/export_list_goods.html',
			'mypage/gift_use_log.html',
			'mypage/mygdqna_view_layer.html',
			'mypage/mygdreview_view_layer.html',
			'mypage/order_return_coupon.html',
			'mypage/order_view_summary.html',
			'popup/issue_list.html',
			'goods/view_location.html',
			'goods/view_review.html',
			'mypage/catalog_top.html',
			'mypage/export_view.html',
			'mypage/individual.html',
			'mypage/my_coupon_detail.html',
			'mypage/my_coupon_use.html',
			'mypage/myfbrecommend.html',
			'mypage/mygdqna_view_ajax.html',
			'mypage/mygdreview_view_ajax.html',
			'mypage/myqna_view_ajax.html',
			'mypage/buy_confirm.html',
			'mypage/export_list.html',
			'order/individual_settle.html',
			'popup/minishop_reg.html',
		);

	}

	public function index()
	{
		redirect("/admin/design/skin");
	}

	/* 스킨설정 */
	public function skin(){
		$this->admin_menu();
		$this->tempate_modules();

		$cfg_system	= ($this->config_system) ? $this->config_system : config_load('system');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('skin');

		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}

		/* 모바일스킨 프리픽스 */
		$skinPrefix = !empty($_GET['prefix']) ? $_GET['prefix'] : '';
		$this->template->assign(array('skinPrefix'=>$skinPrefix));

		/* 스킨박스 사이즈 assign */
		$this->template->assign(array(
			"skin_apply_box_width"	=>	206,
			"skin_apply_box_height"	=>	260,
		));

		/* 실적용스킨,작업용스킨 configuration assign */
		if($skinPrefix=='mobile'){
			$this->template->assign(array('realSkinConfiguration'=>skin_configuration($this->realMobileSkin)));
			$this->template->assign(array('workingSkinConfiguration'=>skin_configuration($this->workingMobileSkin)));
		}elseif($skinPrefix=='fammerce'){
			$this->template->assign(array('realSkinConfiguration'=>skin_configuration($this->realFammerceSkin)));
			$this->template->assign(array('workingSkinConfiguration'=>skin_configuration($this->workingFammerceSkin)));
		}else{
			$this->template->assign(array('realSkinConfiguration'=>skin_configuration($this->realSkin)));
			$this->template->assign(array('workingSkinConfiguration'=>skin_configuration($this->workingSkin)));
		}

		$this->template->assign(array('cfg_system'	=> $cfg_system));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 스킨추가 */
	public function skin_add(){
		$this->admin_menu();
		$this->tempate_modules();
		$this->load->helper('readurl');

		$cfg_system	= ($this->config_system) ? $this->config_system : config_load('system');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('skin');

		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}

		/* 실적용스킨,작업용스킨 configuration assign */
		if($skinPrefix=='mobile'){
			$this->template->assign(array('realSkinConfiguration'=>skin_configuration($this->realMobileSkin)));
			$this->template->assign(array('workingSkinConfiguration'=>skin_configuration($this->workingMobileSkin)));
		}elseif($skinPrefix=='fammerce'){
			$this->template->assign(array('realSkinConfiguration'=>skin_configuration($this->realFammerceSkin)));
			$this->template->assign(array('workingSkinConfiguration'=>skin_configuration($this->workingFammerceSkin)));
		}else{
			$this->template->assign(array('realSkinConfiguration'=>skin_configuration($this->realSkin)));
			$this->template->assign(array('workingSkinConfiguration'=>skin_configuration($this->workingSkin)));
		}

		$search_url = "http://design.firstmall.kr/design/skin_add";
		if($_SERVER['QUERY_STRING'])	$search_url .= "?".$_SERVER['QUERY_STRING'];
		if( serviceLimit('H_FR')  ){
			if($_SERVER['QUERY_STRING']) $search_url .= "&service=FREE";
			else  $search_url .= "?service=FREE";
		}
		$search_html = readurl($search_url);

		$this->template->assign(
			array(
				'cfg_system'	=> $cfg_system,
				'search_html'	=> $search_html,
			)
		);
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 디자인환경 안내 */
	public function main(){
		if($_GET['setMode'] == 'fammerce'){
			serviceLimit('H_FR','process');
		}

		$this->admin_menu();
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		switch($_GET['setMode']){
			case "pc"		: $frontUrl = "http://{$this->pcDomain}/?setDesignMode=on&setMode=pc"; break;
			case "mobile"	: $frontUrl = "http://{$this->mobileDomain}/?setDesignMode=on&setMode=mobile"; break;
			case "fammerce"	: $frontUrl = "http://{$this->pcDomain}/?setDesignMode=on&setMode=fammerce"; break;
			default			: $frontUrl = "http://{$this->pcDomain}/?setDesignMode=on&setMode=pc"; break;
		}

		$this->template->assign('frontUrl',urlencode($frontUrl));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 디자인모드 세팅 후 프론트로 이동 */
	public function front_action(){
		pageRedirect($_GET['frontUrl']);
	}

	/* 디자인관리 패널 HTML 출력 */
	public function get_panel_html()
	{
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth) return;

		$template_path = $_GET['template_path'];
		// 작업스킨 경로
		$working_skin_path = ROOTPATH."data/skin/".$this->designWorkingSkin;

		$tpls = array();
		foreach($this->folders as $key=>$value){
			$titleimgdir = './admin/skin/'.$this->config_system['adminSkin'].'/images/design/icon_'.$key.'.gif';
			$tpls[$key] = array('name'=>$value, 'titleimg'=>$titleimgdir, 'childs'=>array($key));
		}

		if($template_path=='member/agreement.html'){
			$location = parse_url($_GET['location']);
			if(!preg_match("/join_type=/",$location['query'])){
				$template_path='member/join_gate.html';
			}
		}

		$layout_config = layout_config_load($this->designWorkingSkin);
		$skin_configuration = skin_configuration($this->designWorkingSkin);

		// 스킨파일목록
		foreach($tpls as $i=>$directory){
			$tpls[$i]['files'] = array();
			foreach($tpls[$i]['childs'] as $child){
				$map = directory_map($working_skin_path."/".$child,true,false);
				sort($map);

				foreach((array)$map as $file){

					$tpl_path = $child."/".$file;
					$file_path = $working_skin_path."/".$tpl_path;
					if(!preg_match("/\.html$/",$file)) continue;
					if(is_file($file_path)) {

						$file_type = 'normal';
						$file_type_msg = '';

						$tpl_desc = !empty($layout_config[$child."/".$file]['tpl_desc']) ? $layout_config[$child."/".$file]['tpl_desc'] : $file;
						$tpl_page = !empty($layout_config[$child."/".$file]['tpl_page']) ? true : false;

						if(in_array($child,array('layout_header','layout_footer','layout_side','layout_scroll')))
						{
							$url = "#";
							$file_type = 'layout';
							$file_type_msg = '별도의 미리보기 화면이 필요 없는 특별한 레이아웃 영역입니다<br />상단/하단/측면/스크롤의 영역은 해당 영역이 보이는 페이지에서 바로 EYE-DESIGN하세요.';
						} elseif($tpl_path=='goods/view.html'){
							$this->load->model('goodsmodel');
							$query = $this->db->query("select goods_seq from fm_goods order by goods_seq desc limit 1");
							$goods_seq = $query->row_array();
							$goods_seq = $goods_seq['goods_seq'];
							if(!empty($goods_seq)){
								$url = "../goods/view?no={$goods_seq}&designMode=1";
							}else{
								$url = "#";
								$file_type = 'goods_view';
								$file_type_msg = '상품상세페이지를 정확하게 디자인하기 위해서 최소 1개의 상품을 등록해 주세요.<br />이제, 상품등록하고 상품상세페이지를 보면서 바로 EYE-DESIGN 하세요!';
							}
						} elseif($tpl_path=='order/settle.html'){
							$url = "#";
							$file_type = 'settle';
							$file_type_msg = '주문하기페이지를 정확하게 디자인하기 위해서는 테스트로 주문을 하면서 디자인 하는 것이 가장 좋습니다.<br />왜냐하면, 주문할 때는 회원,비회원,쿠폰,마일리지,배송비 등 매우 복잡한 경우를 모두 분석해서 주문이 이뤄지기 때문입니다.<br />이제, 주문페이지도 주문을 하면서 바로 EYE-DESIGN 하세요!';
						} elseif($tpl_path=='member/join_gate.html'){
							$url = "/member/agreement";
							$file_type = '';
							$file_type_msg = '화면을 미리 확인할 수 없는 페이지입니다.';
						} elseif($tpl_path=='member/agreement.html'){
							$url = "/member/agreement?join_type=member";
							$file_type = '';
							$file_type_msg = '화면을 미리 확인할 수 없는 페이지입니다.';
						} elseif(!$tpl_page && preg_match("/view\.html$/",$tpl_path)){
							$url = "#";
							$file_type = 'noview';
							$file_type_msg = '화면을 미리 확인할 수 없는 페이지입니다.';
						} elseif($child=='joincheck'){
							$url = "#";
							$file_type = 'noview';
							$file_type_msg = '화면을 미리 확인할 수 없는 페이지입니다.<br /><br />관리자환경 > 프로모션/쿠폰 > 출석체크 > 페이지꾸미기 버튼을 통해 접근해주세요.';
						} elseif(in_array($child,array('layout_TopBar','layout_MainTopBar'))){
							$url = "http://manual.firstmall.kr/manual/view?category=00110018";
							$file_type = '_blank';
							$file_type_msg = '';
						} else {
							$url = $tpl_page ? $this->layout->get_tpl_page_url($tpl_path) : "/".substr($tpl_path,0,strpos($tpl_path,'.'))."?designMode=1";

							if(preg_match("/tab_[0-9]*.html/",$file)){
								$url = $url = "../topbar/?no={$file}&designMode=1";
							}
						}

						if(in_array($child,array('popup')))
						{
							//$is_popup = true;
						}

						# 언더바로 시작하는 파일 미표시
						if(preg_match("/^_/",basename($file_path))){
							//$url = "#";
							//$is_include_file = true;
							continue;
						}

						# 미표시파일 목록 처리
						if(in_array($tpl_path,$this->hidden_page_list)) continue;

						$tpls[$i]['files'][] = array(
							'path'		=>	$tpl_path,
							'desc'		=>	$tpl_desc,
							'url'		=>	$url,
							'file_type'	=>	$file_type,
							'file_type_msg' => $file_type_msg,
						);
					}
				}
			}
		}

		// 게시판 목록
		$this->db->select('seq,id,name,skin');
		$query = $this->db->get('fm_boardmanager');
		$boards = $query->result_array();
		foreach($boards as $i=>$row){
			$child = "board/".$row['id']."/".$row['skin'];
			$board_skin_dir = $working_skin_path."/".$child;
			$map = directory_map($board_skin_dir,true,false);

			foreach((array)$map as $file){

				if(!preg_match("/\.html$/",$file)) continue;

				$file_type = 'normal';
				$file_type_msg = '';

				if($file=='write.html'){
					$url = "/board/write?id=".$row['id'];
					$file_type = 'noview';
					$file_type_msg = '화면을 미리 확인할 수 없는 페이지입니다.';
				} elseif(preg_match("/view\.html$/",$file)){
					$url = "/board/write?id=".$row['id'];
					$file_type = 'board_view';
					$file_type_msg = '게시물 보기페이지를 정확하게 디자인하기 위해서 글을 올리시고 디자인 하는 것이 가장 좋습니다.<br />이제, 게시물 보기페이지도 글을 보면서 바로 EYE-DESIGN 하세요!';
				} else {
					$url = "/board/?id=".$row['id'];
				}

				$tpl_path = $child."/".$file;
				$file_path = $working_skin_path."/".$tpl_path;

				if(is_file($file_path)) {
					$tpl_desc = !empty($layout_config[$child."/".$file]['tpl_desc']) ? $layout_config[$child."/".$file]['tpl_desc'] : $file;

					$is_layout = false;

					$boards[$i]['files'][] =  array(
						'path'		=>	$tpl_path,
						'desc'		=>	$tpl_desc,
						'url'		=>	$url,
						'file_type' => $file_type,
						'file_type_msg' => $file_type_msg,
					);
				}
			}


		}

		$this->template->assign(array(
			"folders"=>$tpls,
			"boards"=>$boards,
			"skin_configuration"=>$skin_configuration,
		));
		/*아이디자인에서 유저로그인시 로그인 로그아웃 css id관련 추가*/
		$design_userlogin = ($this->session->userdata['user']) ? "Y" : "N";
		$this->template->assign('design_userlogin',$design_userlogin);
		/*end*/

		$this->template->assign('template_path',$template_path);
		$this->template->assign('css_path','css/common.css');
		$file_path	= $this->skin.'/design/_panel.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");

	}

	/* 전체 페이지 보기 */
	public function all_pages()
	{
		/* tpl_path assign */
		$tpl_path = $_GET['tpl_path']?$_GET['tpl_path']:null;
		$this->template->assign(array('skin'=>$this->designWorkingSkin,'tpl_path'=>$tpl_path));

		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$working_skin_path = ROOTPATH."data/skin/".$this->designWorkingSkin;

		$layout_config = layout_config_load($this->designWorkingSkin);

		$tpls = array();
		$tpls[] = array('name'=>'상단,하단,좌우',	'childs'=>array('layout_header','layout_footer','layout_side','layout_scroll'), 'is_layout_file'=>true, 'icon'=>'layout');
		foreach($this->folders as $key=>$value){
			if(!in_array($key,array('layout_header','layout_footer','layout_side','layout_scroll'))){
				$tpls[] = array('name'=>$value, 'childs'=>array($key) , 'icon'=>$key);
			}
		}

		foreach($tpls as $i=>$directory){
			$tpls[$i]['files'] = array();
			foreach($tpls[$i]['childs'] as $child){
				$map = directory_map($working_skin_path."/".$child,true,false);
				foreach((array)$map as $file){
					$tpl_path = $child."/".$file;
					$file_path = $working_skin_path."/".$tpl_path;
					if(is_file($file_path)) {
						$tpl_desc = !empty($layout_config[$child."/".$file]['tpl_desc']) ? $layout_config[$child."/".$file]['tpl_desc'] : $file;
						$tpl_page = !empty($layout_config[$child."/".$file]['tpl_page']) ? true : false;

						$file_type = 'normal';
						$file_type_msg = '';

						if(in_array($child,array('layout_header','layout_footer','layout_side','layout_scroll','layout_TopBar')))
						{
							$url = "#";
							$file_type = 'layout';
							$file_type_msg = '별도의 미리보기 화면이 필요 없는 특별한 레이아웃 영역입니다<br />상단/하단/측면/스크롤의 영역은 해당 영역이 보이는 페이지에서 바로 EYE-DESIGN하세요.';
						} elseif($tpl_path=='goods/view.html'){
							$this->load->model('goodsmodel');
							$query = $this->db->query("select goods_seq from fm_goods order by goods_seq desc limit 1");
							$goods_seq = $query->row_array();
							$goods_seq = $goods_seq['goods_seq'];
							if(!empty($goods_seq)){
								$url = "../goods/view?no={$goods_seq}&designMode=1";
							}else{
								$url = "#";
								$file_type = 'goods_view';
								$file_type_msg = '상품상세페이지를 정확하게 디자인하기 위해서 최소 1개의 상품을 등록해 주세요.<br />이제, 상품등록하고 상품상세페이지를 보면서 바로 EYE-DESIGN 하세요!';
							}
						} elseif($tpl_path=='order/settle.html'){
							$url = "#";
							$file_type = 'settle';
							$file_type_msg = '주문하기페이지를 정확하게 디자인하기 위해서는 테스트로 주문을 하면서 디자인 하는 것이 가장 좋습니다.<br />왜냐하면, 주문할 때는 회원,비회원,쿠폰,마일리지,배송비 등 매우 복잡한 경우를 모두 분석해서 주문이 이뤄지기 때문입니다.<br />이제, 주문페이지도 주문을 하면서 바로 EYE-DESIGN 하세요!';
						} elseif(!$tpl_page && preg_match("/view\.html$/",$tpl_path)){
							$url = "#";
							$file_type = 'noview';
							$file_type_msg = '화면을 미리 확인할 수 없는 페이지입니다.';
						} else {
							if($tpl_page){
								$url = "/link/".$tpl_path;
							}else{
								$url = "/".substr($tpl_path,0,strpos($tpl_path,'.'))."?designMode=1";
							}
						}

						if(in_array($child,array('popup')))
						{
							//$is_popup = true;
						}

						# 언더바로 시작하는 파일 미표시
						if(preg_match("/^_/",basename($file_path))){
							//$url = "#";
							//$is_include_file = true;
							continue;
						}

						# 미표시파일 목록 처리
						if(in_array($tpl_path,$this->hidden_page_list)) continue;

						$tpls[$i]['files'][] = array(
							'path'		=>	$tpl_path,
							'desc'		=>	$tpl_desc,
							'url'		=>	$url,
							'tpl_page'	=>	$tpl_page,
							'file_type' => $file_type,
							'file_type_msg' => $file_type_msg,
						);
					}
				}
			}
		}

		// 게시판 목록
		$this->db->select('seq,id,name,skin');
		$query = $this->db->get('fm_boardmanager');
		$boards = $query->result_array();
		foreach($boards as $i=>$row){
			$child = "board/".$row['id']."/".$row['skin'];
			$board_skin_dir = $working_skin_path."/".$child;
			$map = directory_map($board_skin_dir,true,false);

			foreach((array)$map as $file){

				if(!preg_match("/\.html$/",$file)) continue;

				$file_type = 'normal';
				$file_type_msg = '';

				if($file=='write.html'){
					$url = "/board/write?id=".$row['id'];
					$file_type = 'noview';
					$file_type_msg = '화면을 미리 확인할 수 없는 페이지입니다.';
				} elseif(preg_match("/view\.html$/",$file)){
					$url = "/board/write?id=".$row['id'];
					$file_type = 'board_view';
					$file_type_msg = '게시물 보기페이지를 정확하게 디자인하기 위해서 글을 올리시고 디자인 하는 것이 가장 좋습니다.<br />이제, 게시물 보기페이지도 글을 보면서 바로 EYE-DESIGN 하세요!';
				} else {
					$url = "/board/?id=".$row['id'];
				}

				if(in_array($child,array('popup')))
				{
					//$is_popup = true;
				}

				# 언더바로 시작하는 파일 미표시
				if(preg_match("/^_/",basename($file_path))){
					//$url = "#";
					//$is_include_file = true;
					continue;
				}

				# 미표시파일 목록 처리
				if(in_array($tpl_path,$this->hidden_page_list)) continue;



				$tpl_path = $child."/".$file;
				$file_path = $working_skin_path."/".$tpl_path;

				if(is_file($file_path)) {
					$tpl_desc = !empty($layout_config[$child."/".$file]['tpl_desc']) ? $layout_config[$child."/".$file]['tpl_desc'] : $file;

					$is_layout = false;

					$boards[$i]['files'][] =  array(
						'path'		=>	$tpl_path,
						'desc'		=>	$tpl_desc,
						'url'		=>	$url,
						'file_type' => $file_type,
						'file_type_msg' => $file_type_msg,
					);
				}
			}

		}

		$this->template->assign(array(
			"folders_count"=>count($tpls),
			"folders"=>$tpls,
			"boards"=>$boards
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 레이아웃 설정 화면 */
	public function layout()
	{
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$mode = isset($_GET['mode']) ? $_GET['mode'] : null;

		switch($mode){
			case "create" :
				$title = "새 페이지 만들기";
				$this->template->assign(array('title'=>$title,'mode'=>$mode));

				/* tpl_path assign */
				$tpl_path = 'basic';
				$this->template->assign(array(
					'designWorkingSkin'=>$this->designWorkingSkin,
					'tpl_path'=>$tpl_path,
					'folders'=>$this->folders
				));

			break;
			case "edit" :
				$title = "레이아웃/폰트/배경색 설정";
				$this->template->assign(array('title'=>$title,'mode'=>$mode));

				/* tpl_path assign */
				$tpl_path = $_GET['tpl_path']?$_GET['tpl_path']:null;
				$this->template->assign(array('designWorkingSkin'=>$this->designWorkingSkin,'tpl_path'=>$tpl_path));

			break;
			default:
				exit;
			break;
		}

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_autoload($this->designWorkingSkin,$tpl_path);

		/* 레이아웃 영역별 설정 assign */
		$layout_header_config	= layout_config_folder_load($this->designWorkingSkin,'layout_header');
		$layout_TopBar_config	= layout_config_folder_load($this->designWorkingSkin,'layout_TopBar');
		$layout_footer_config	= layout_config_folder_load($this->designWorkingSkin,'layout_footer');
		$layout_side_config		= layout_config_folder_load($this->designWorkingSkin,'layout_side');
		$layout_scroll_config	= layout_config_folder_load($this->designWorkingSkin,'layout_scroll');

		$this->template->assign(array(
			"skin"					=> $this->designWorkingSkin,
			"layout_header_config"	=>	$layout_header_config,
			"layout_TopBar_config"	=>	$layout_TopBar_config,
			"layout_footer_config"	=>	$layout_footer_config,
			"layout_side_config"	=>	$layout_side_config,
			"layout_scroll_config"	=>	$layout_scroll_config,
		));

		/* 측면영역 강제 숨김처리 */
		/*
		if($this->layout->is_fullsize_absolutly($tpl_path)){
			$this->template->assign(array('is_fullsize_absolutly'=>true));
		}
		*/

		// 유료 폰트 사용시 불러오기
		$today = date('Y-m-d',time());
		$this->load->helper('readurl');
		$requestUrl = "http://font.firstmall.kr/engine/font_list.php";
		$font_out = readurl($requestUrl,array('shop_no' => $this->config_system['shopSno']));
		if($font_out){
			$r_font_obj = json_decode($font_out);
		}
		foreach($r_font_obj as $obj){
			$result_font[] = array(
				'service_seq'=>$obj->service_seq,
				'font_seq'=>$obj->font_seq,
				'font_face'=>$obj->font_face,
				'basic_font_yn'=>$obj->basic_font_yn,
				'font_name'=>$obj->font_name
			);
		}
		$this->template->assign(array('loop_font'=>$result_font));
		$this->template->assign($layout_config[$tpl_path]);

		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 스킨 설정 화면 > 디자인작업용스킨 목록 부분 ajax */
	public function get_skin_list_html()
	{
		$this->tempate_modules();

		$skinPrefix = !empty($_GET['skinPrefix']) ? $_GET['skinPrefix'] : '';
		$this->template->assign(array('skinPrefix'=>$skinPrefix));

		/* 보유한 스킨 목록 가져오기 */
		$my_skin_list = $this->designmodel->get_skin_list($skinPrefix);

		$this->template->assign(array('my_skin_list'=>$my_skin_list));

		/* 스킨 현재상태 아이콘 */
		$my_skin_list_icon = array();
		foreach($my_skin_list as $k=>$v){
			$my_skin_list_icon[$k] = array();
			if		($skinPrefix=='mobile'){
				if($this->realMobileSkin == $v['skin']) $my_skin_list_icon[$k][] = "실제적용";
				if($this->workingMobileSkin == $v['skin']) $my_skin_list_icon[$k][] = "디자인작업용";
			}elseif	($skinPrefix=='fammerce'){
				if($this->realFammerceSkin == $v['skin']) $my_skin_list_icon[$k][] = "실제적용";
				if($this->workingFammerceSkin == $v['skin']) $my_skin_list_icon[$k][] = "디자인작업용";
			}else	{
				if($this->realSkin == $v['skin']) $my_skin_list_icon[$k][] = "실제적용";
				if($this->workingSkin == $v['skin']) $my_skin_list_icon[$k][] = "디자인작업용";
			}
		}
		$this->template->assign(array('my_skin_list_icon'=>$my_skin_list_icon));
		$this->template->assign(array('skinPrefix'=>$skinPrefix));

		/* 초기 선택 스킨 */
		if		($skinPrefix=='mobile'){
			if(!$_GET['checkedSkin']) $_GET['checkedSkin'] = $this->realMobileSkin;
		}elseif	($skinPrefix=='fammerce'){
			if(!$_GET['checkedSkin']) $_GET['checkedSkin'] = $this->realFammerceSkin;
		}else	{
			if(!$_GET['checkedSkin']) $_GET['checkedSkin'] = $this->realSkin;
		}

		$file_path	= $this->skin.'/design/_skinlist.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");

	}

	/* 소스 편집화면 */
	public function sourceeditor(){
		$this->tempate_modules();
		$this->load->helper('file');
		$this->load->helper('directory');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		/* tpl_path assign */
		$skin = $this->designWorkingSkin;
		$skinPath = ROOTPATH."data/skin/";
		$tpl_path = $_GET['tpl_path']?$_GET['tpl_path']:null;
		$tpl_realpath = $skinPath.$skin."/".$tpl_path;
		$tpl_fileName = basename($tpl_realpath);
		$tpl_source = read_file($tpl_realpath);
		$searchKeyword = isset($_GET['searchKeyword']) ? $_GET['searchKeyword'] : '';

		/* CSS폴더 파일목록 */
		if(preg_match("/^css\/(.*).css$/",$tpl_path)){
			$css_files = array();
			$css_map = (array)directory_map(dirname($tpl_realpath),true);
			rsort($css_map);
			foreach($css_map as $k=>$v){
				if(preg_match("/(.*).css$/",$v)){
					$desc = "사용자 정의 CSS";
					if($v=='common.css') $desc = "스킨 공통 CSS";
					if($v=='buttons.css') $desc = "버튼 스타일 CSS";
					if($v=='board.css') $desc = "일반 게시판 CSS";
					if($v=='mypage_board.css') $desc = "마이페이지 게시판 CSS";
					if($v=='goods_board.css') $desc = "상품후기,상품문의 게시판 CSS";

					$css_files[] = array(
						'desc'		=> $desc,
						'filename'	=> $v,
						'path'		=> 'css/'.$v,
						'current'	=> $tpl_fileName==$v ? 1 : 0
					);
				}
			}
			$this->template->assign(array('css_files'=>$css_files));
		}

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$tpl_path);
		$this->template->assign(array('layout_config'=>$layout_config[$tpl_path]));

		/* 백업파일 */
		$backup_files = array();
		$skinBackupPath = "data/skin_backup"."/".$skin."/".$tpl_path.date('.YmdHis');
		$skinBackupFileName = basename($skinBackupPath);
		$skinBackupDir = dirname($skinBackupPath);
		$tpl_fileNameForReg = str_replace('.','\.',$tpl_fileName);
		$map = (array)directory_map(ROOTPATH.$skinBackupDir,true);
		rsort($map);
		foreach($map as $k=>$v){
			if(is_file(ROOTPATH.$skinBackupDir.'/'.$v) && preg_match("/{$tpl_fileNameForReg}\.[0-9]{14}/",$v)){
				$backup_files[] = array(
					'path' => $skinBackupDir.'/'.$v,
					'time' => filemtime(ROOTPATH.$skinBackupDir.'/'.$v)
				);

			}
		}

		if(preg_match("/\.css$/",$tpl_fileName)){
			$code_mode = "css";
		}else{
			$code_mode = "htmlmixed";
		}

		if(preg_match("/^board\/([^\/]*)/",$tpl_path,$matches)){
			$source_url = "/board/?id=".$matches[1];
		}else{
			$source_url = $layout_config[$tpl_path]['tpl_page'] ? $this->layout->get_tpl_page_url($tpl_path) : "/".substr($tpl_path,0,strpos($tpl_path,'.'));
		}

		$this->template->assign(array(
			'skin'			=> $skin,
			'tpl_path'		=> $tpl_path,
			'tpl_source'	=> $tpl_source,
			'backup_files'	=> $backup_files,
			'searchKeyword'	=> $searchKeyword,
			'code_mode'		=> $code_mode,
			'source_url'	=> $source_url
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 원본소스 보기 */
	public function source_view_popup(){
		$this->tempate_modules();
		$this->load->helper('file');
		$this->load->helper('readurl');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		/* tpl_path assign */
		$mode = $_GET['mode'];
		$tpl_path = $_GET['tpl_path']?$_GET['tpl_path']:null;
		$skin = !empty($_GET['skin']) ? $_GET['skin'] : $this->designWorkingSkin;
		$skinPath = ROOTPATH."data/skin/";

		switch($mode){
			case "original":
				/* 중계서버에서 원본스킨 소스 가져오기 */
				$skin_configuration = skin_configuration($skin);
				$originalSkin = $skin_configuration['originalSkin'];

				if	(in_array($originalSkin, array('default', 'mobile_ver3_default')))
					$originalSkin = $originalSkin.'_gl';

				$param = array(
					'cmd'			=>	'skinFileSource',
					'skin'			=>	$originalSkin,
					'tpl_path'		=>	$tpl_path,
					'service_code'	=> SERVICE_CODE,
					'hosting_code'	=> $this->config_system['service']['hosting_code'],
					'subDomain'		=> $this->config_system['subDomain'],
					'domain'		=> $this->config_system['domain'],
					'hostDomain'	=> $_SERVER['HTTP_HOST'],
					'shopSno'		=> $this->config_system['shopSno'],
					'multi'			=> 1
				);
				$url = "http://interface.firstmall.kr/firstmall_plus/request.php";
				$tpl_source = readurl($url,$param);

				$this->template->assign(array('skin' => $skin));
			break;
			case "backup":
				$filePath = ROOTPATH.$tpl_path;
				$tpl_source = read_file($filePath);
			break;
			case "category":
				$tpl_source = readurl("http://".$_SERVER['HTTP_HOST'].'/common/category_navigation_html?tpl_path='.urlencode($tpl_path));
			break;
			case "brand":
				$tpl_source = readurl("http://".$_SERVER['HTTP_HOST'].'/common/brand_navigation_html?tpl_path='.urlencode($tpl_path));
			break;
			case "location":
				$tpl_source = readurl("http://".$_SERVER['HTTP_HOST'].'/common/location_navigation_html?tpl_path='.urlencode($tpl_path));
			break;
		}

		if(preg_match("/\.css$/",$tpl_path)){
			$code_mode = "css";
		}else{
			$code_mode = "htmlmixed";
		}

		$this->template->assign(array(
			'tpl_path'		=> $tpl_path,
			'tpl_source'	=> $tpl_source,
			'code_mode'		=> $code_mode
		));

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$tpl_path);
		$this->template->assign(array('layout_config'=>$layout_config[$tpl_path]));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 원본소스 보기 */
	public function file_view_popup(){
		$this->tempate_modules();
		$this->load->helper('file');
		$this->load->helper('readurl');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		/* tpl_path assign */
		$mode = $_GET['mode'];
		$tpl_path = $_GET['tpl_path']?$_GET['tpl_path']:null;

		$filePath = ROOTPATH.$tpl_path;
		$tpl_source = read_file($filePath);

		if(preg_match("/\.css$/",$tpl_path)){
			$code_mode = "css";
		}else{
			$code_mode = "htmlmixed";
		}

		$this->template->assign(array(
			'tpl_path'		=> $tpl_path,
			'tpl_source'	=> $tpl_source,
			'code_mode'		=> $code_mode
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 이미지 변경 화면 */
	public function image_edit(){
		$this->tempate_modules();
		$this->load->model('layout');

		$link = isset($_GET['link']) ? urldecode($_GET['link']) : null;
		$target = isset($_GET['target']) ? $_GET['target'] : null;
		$elementType = isset($_GET['elementType']) ? $_GET['elementType'] : null;

		$designTplPath = base64_decode($_GET['designTplPath']);
		$designImgSrc = base64_decode($_GET['designImgSrc']);
		$designImgSrcOri = base64_decode($_GET['designImgSrcOri']);
		$designImageLabel = $_GET['designImageLabel'];
		$designImgPath = preg_replace("/^\//","",$designImgSrc);

		if(preg_match("/\{(.*)\}/",$designImgSrc) && $_GET['viewSrc']){
			//openDialogAlert("치환코드로 출력되는 이미지는 변경할 수 없습니다.",400,140,'parent',"parent.DM_window_close();");
			//exit;
			$designImgSrc = $_GET['viewSrc'];
			$designImgPath = preg_replace("/^\//","",$_GET['viewSrc']);
			$isReplacedCode = true;
		}

		$tmp = explode('/',$designTplPath);
		array_shift($tmp);
		$tplPath = implode('/',$tmp);


		/* 이미지가로세로 크기 */
		@list($designImgWidth, $designImgHeight) = @getimagesize($designImgPath);

		/* 이미지 용량 */
		$designImgSize = @filesize($designImgPath);

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$tplPath);
		$this->template->assign(array('layout_config'=>$layout_config[$tplPath]));

		$this->template->assign(array(
			'link'				=> $link,
			'target'			=> $target,
			'elementType'		=> $elementType,
			'designTplPath'		=> $designTplPath,
			'designImgSrc'		=> $designImgSrc,
			'designImgSrcOri'	=> $designImgSrcOri,
			'designImageLabel'	=> $designImageLabel,
			'designImgPath'		=> $designImgPath,
			'designImgScale'	=> "{$designImgWidth} x {$designImgHeight}",
			'designImgSize'		=> $designImgSize,
			'tplPath'			=> $tplPath,
			'frequentUrls' => $this->layout->get_frequent_url(),
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 이미지 넣기 화면 */
	public function image_insert(){
		$this->tempate_modules();
		$this->load->model('layout');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$tplPath = $_GET['designTplPath'];
		$folder = dirname($tplPath);

		switch($folder){
			case "layout_header":
				$up_image_name = "img_layout_header_up";
				$down_image_name = "img_layout_header_down";
			break;
			case "layout_footer":
				$up_image_name = "img_layout_footer_up";
				$down_image_name = "img_layout_footer_down";
			break;
			case "layout_side":
				$up_image_name = "img_layout_side_up";
				$down_image_name = "img_layout_side_down";
			break;
			case "layout_scroll":
				if($tplPath=='layout_scroll/left.html'){
					$up_image_name = "img_layout_scroll_l_up";
					$down_image_name = "img_layout_scroll_l_down";
				}else{
					$up_image_name = "img_layout_scroll_up";
					$down_image_name = "img_layout_scroll_down";
				}
			break;
			default:
				$up_image_name = "img_layout_up";
				$down_image_name = "img_layout_down";
			break;
		}
		$this->template->assign(array('up_image_name'=>$up_image_name,'down_image_name'=>$down_image_name));

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$tplPath);
		$this->template->assign(array('layout_config'=>$layout_config[$tplPath]));

		$this->template->assign(array(
			'tplPath' => $tplPath,
			'frequentUrls' => $this->layout->get_frequent_url()
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 플래시 넣기 화면 */
	public function flash_insert(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 플래시 생성 화면 */
	public function flash_create(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$template_path = $_GET['template_path'];

		$return_url = "http://".$_SERVER['HTTP_HOST']."/admin/design/flash_insert?template_path=".urlencode($template_path);

		$this->template->assign(array('template_path' => $template_path,'return_url' => $return_url));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 플래시 수정 화면 */
	public function flash_edit(){

		$this->load->library('SofeeXmlParser');

		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$flash_seq = $_GET['flash_seq'];
		$template_path = $_GET['template_path'];

		$query = $this->db->query("select a.*,b.url xmlurl from fm_design_flash a,fm_design_flash_file b where a.flash_seq=? and a.flash_seq=b.flash_seq and b.type='xml' and url like '%data.xml' limit 1",$flash_seq);
		$flash_data = $query->row_array();

		if(!file_exists(ROOTPATH.$flash_data['xmlurl'])){
			echo "XML 파일이 존재하지 않습니다.";
			exit;
		}

		$xmlParser = new SofeeXmlParser();
		$xml_url = "http://".$_SERVER['HTTP_HOST'].$flash_data['xmlurl'];

		$xmlParser->parseFile($xml_url);
		$tree = $xmlParser->getTree();

		if($tree['data']['option'])
		{
			$options = $tree['data']['option'];
		} else {
			$options = $tree['data'];
			$this->template->assign(array('productExpendViewer'=>true));
		}

		if($tree['data']['item']){
			$items[0] = $tree['data']['item'];
			if(is_numeric(key($tree['data']['item'])) ){
				$items = $tree['data']['item'];
			}
		} else {
			$items[0] = $tree['data'];
			if(is_numeric(key($tree['data'])) ){
				$items = $tree['data'];
			}
		}

		$flashmagicxmldir = "/data/flash/xml/";

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array(
			'data'=>$flash_data,
			'template_path' => $template_path,
			'flash_seq'=>$flash_seq,
			'options'=>$options,
			'items'=>$items,
			'first_item'=>$items[0]
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 플래시 목록부분 ajax */
	public function get_flash_list_html(){
		$this->tempate_modules();

		/* 플래시 목록 가져오기 */
		$sql = 'select SQL_CALC_FOUND_ROWS *,(select url from fm_design_flash_file where flash_seq=a.flash_seq and type="img" and (url like "%flash_%" or url like "%thumb%"  ) limit 1) url from fm_design_flash a order by flash_seq desc';
		$query = $this->db->query($sql);
		$flash_list = $query->result_array();

		$this->template->assign(array('flash_list'=>$flash_list));

		$file_path	= $this->skin.'/design/flash_list_inc.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}


	/* 동영상 넣기 화면 */
	public function video_insert(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */


		$cfg_goods = config_load("goods");
		if( $cfg_goods['ucc_domain'] && $cfg_goods['ucc_key'] ){
			$cfg_goods['video_use']=  'Y';
		}
		$this->template->assign('cfg_goods',$cfg_goods);

		$this->template->assign(array('setMode' => $this->session->userdata('setMode')));
		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}


	/* 동영상 넣기 >> 수정 화면 */
	public function video_edit(){
		$this->load->model('videofiles');
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */
		$videoSeq = ($_POST['videoSeq'])?$_POST['videoSeq']:$_GET['videoSeq'];
		$sc['seq'] = $videoSeq;
		$videodata = $this->videofiles->get_data($sc);
		$this->template->assign($videodata);


		$this->template->assign(array('setMode' => $this->session->userdata('setMode')));
		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->assign(array('realwidth' => $_GET['realwidth']));
		$this->template->assign(array('realheight' => $_GET['realheight']));
		$this->template->assign(array('setMode' => $this->session->userdata('setMode')));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 동영상 생성 화면 */
	public function video_create(){
		$this->load->model('videofiles');
		$this->load->helper('readurl');

		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */
		$this->template->assign(array('setMode' => $this->session->userdata('setMode')));
		if($_POST['file_key_W']) {
			$file_key_w = $_POST['file_key_W'];//웹 인코딩 코드
		}
		if($_POST['file_key_I']) {
			$file_key_i = $_POST['file_key_I'];//스마트폰 인코딩 코드
		}

		/* 파라미터 검증*/
		if($file_key_w || $file_key_i) {
			$videofiles['upkind']					= 'design';
			$videofiles['mbseq']					= $this->managerInfo['manager_seq'];//
			$videofiles['r_date']					= date("Y-m-d H:i:s");
			$videofiles['file_key']				= $_POST['file_key'];//
			$videofiles['file_key_w']			= $file_key_w;//웹 인코딩 코드
			$videofiles['file_key_i']				= $file_key_i;//웹 인코딩 코드

			$videoinforesult = readurl(uccdomain('fileinfo',$file_key_w));
			if($videoinforesult){
				$videoinfoarr = xml2array($videoinforesult);
				$videofiles['playtime']		 = ($videoinfoarr['class']['playtime'])?$videoinfoarr['class']['playtime']:'';
				$playtime = $videofiles['playtime'];
			}
			$videofiles['memo']				= $_POST['memo'];//
			$videofiles['encoding_speed']	= ($_POST['encoding_speed'])?$_POST['encoding_speed']:400;
			$videofiles['encoding_screen'] = (is_array($_POST['encoding_screen'])) ? @implode("X",($_POST['encoding_screen'])):'400X300';

			$videoseq = $this->videofiles->videofiles_write($videofiles);
		}

		if( $_POST['file_key_W'] || $_POST['file_key_I'] ) {
			if($playtime){
				$this->template->assign("playtime",$playtime.'초');
			}
			$this->template->assign("r_date",date("Y-m-d H:i:s"));
			$this->template->assign("thumbnailsrc",uccdomain('thumbnail',$file_key_w));
			$this->template->assign("videoseq",$videoseq);
			if( $this->_is_mobile_agent ){
				$this->template->assign("ismobileagent",true);
				if($file_key_i){
					$uccdomainembedsrc = uccdomain('fileurl',$file_key_i);
				}else{
					$uccdomainembedsrc = uccdomain('fileurl',$file_key_w);
				}
			}else{
				if($file_key_i){
					$uccdomainembedsrc = uccdomain('fileswf',$file_key_i);
				}else{
					$uccdomainembedsrc = uccdomain('fileswf',$file_key_w);
				}
			}

			$this->template->assign("uccdomainembedsrc",$uccdomainembedsrc);
			$this->template->assign("file_key_w",$file_key_w);
			$this->template->assign("file_key_i",$file_key_i);
			$this->template->assign("encoding_screen",$_POST['encoding_screen']);
			$this->template->assign("encoding_speed",$_POST['encoding_speed']);


			$this->template->assign("videook",true);
		}else{
			$this->template->assign("videook",false);
		}
		//동영상연결(기본 파일찾기)
		$this->template->assign("uccdomain",uccdomain());
		if( $_POST['error']) {
			$this->template->assign("videoerror",true);
			$this->template->assign("error",$_POST['error']);
		}else{
			$this->template->assign("videoerror",false);
		}

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 동영상 URL 화면 */
	public function video_url(){
		$this->template->assign("realvideourl",$_GET['realvideourl']);
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 동영상 목록부분 ajax */
	public function get_video_list_html(){
		$this->tempate_modules();

		/* 동영상 목록 가져오기 */
		$this->load->model('videofiles');
		$this->load->helper('readurl');


		/**
		 * list setting
		**/
		$videosc['orderby']	= (!empty($_GET['orderby'])) ?	$_GET['orderby']:' seq desc, sort asc ';
		$videosc['sort']		= (!empty($_GET['sort'])) ?			$_GET['sort']:'';
		$videosc['page']		= (!empty($_GET['page'])) ?		intval($_GET['page']):0;
		$videosc['perpage']	= (!empty($_GET['perpage'])) ?	intval($_GET['perpage']):20;

		$videosc['upkind']	= 'design';
		$video_list = $this->videofiles->videofiles_list($videosc);//debug_var($video_list);

		$videosc['searchcount']	= $video_list['count'];
		$videosc['total_page']		= ceil($videosc['searchcount']	 / $videosc['perpage']);
		$videosc['totalcount']		= $this->videofiles->get_item_total_count($videosc);

		if($video_list['result']) $this->template->assign('video_list',$video_list['result']);

		$returnurl = "./video_insert?template_path=".$_GET['template_path'];
		$paginlay =  pagingtag($videosc['searchcount']	,$videosc['perpage'],$returnurl, getLinkFilter('',array_keys($videosc)),'page','" ' );

		if($videosc['searchcount'] > 0) {
			$paginlay = (!empty($paginlay)) ? $paginlay:'<p><a class="on red">1</a><p>';
		}
		$this->template->assign('videopagin',$paginlay);


		$file_path	= $this->skin.'/design/video_list_inc.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 팝업 생성,수정 화면 */
	public function popup_edit(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$popup_seq = $_GET['popup_seq'];
		$template_path = $_GET['template_path'];

		/* 팝업 목록 가져오기 */
		$query = $this->db->query("select * from fm_design_popup where popup_seq = ?",$popup_seq);
		$popup_data = $query->row_array();

		if(!$popup_data['bar_background_color']){
			$popup_data['bar_background_color'] = '#eeeeee';
		}

		if(!is_object(json_decode($popup_data['bar_msg_today_decoration']))){
			$popup_data['bar_msg_today_decoration'] = json_encode(array('color'=>'#000000'));
		}

		if(!is_object(json_decode($popup_data['bar_msg_close_decoration']))){
			$popup_data['bar_msg_close_decoration'] = json_encode(array('color'=>'#000000'));
		}

		if($popup_data['contents']===null){
			$popup_data['width'] = 380;
			$popup_data['height'] = 350;
			$popup_data['contents'] = file_get_contents(ROOTPATH.'admin/skin/'.$this->skin.'/design/_popup_default_source.html');
		}

		// 팝업 노출 조건 추가 2015-10-01 jhr
		if($popup_data['popup_condition']){
			$popup_data['popup_condition'] = unserialize($popup_data['popup_condition']);
		}else{//최초 등록시
			$popup_condition = array();
			$popup_condition['view'] = 'all';
			$popup_condition['brand'] = 'all';
			$popup_condition['category'] = 'all';
			$popup_condition['location'] = 'all';
			$popup_data['popup_condition'] = $popup_condition;
		}

		# 팝업 본문 스타일 선택값 없을 시 ie9 error @2015-12-16 pjm
		if(!$popup_data['contents_type']) $popup_data['contents_type'] = "image";

		// 팝업 스타일
		$popup_styles = $this->designmodel->get_popup_styles();
		$this->template->assign(array('popup_styles'=>$popup_styles));

		// 배너 스타일
		$banner_styles = $this->designmodel->get_banner_styles();

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('data'=>$popup_data, 'template_path' => $template_path, 'popup_seq'=>$popup_seq,'banner_styles'=>$banner_styles));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 팝업 띄우기 화면 */
	public function popup_insert(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 팝업 목록부분 ajax */
	public function get_popup_list_html(){
		$this->tempate_modules();

		// 팝업 스타일
		$popup_styles = $this->designmodel->get_popup_styles();
		$this->template->assign(array('popup_styles'=>$popup_styles));

		/* 팝업 목록 가져오기 */
		$query = $this->db->query("select * from fm_design_popup order by popup_seq desc");
		$popup_list = $query->result_array();

		$now_time = time();
		foreach($popup_list as $k=>$v){
			switch($v['status']){
				case 'show':
					$popup_list[$k]['status_msg'] = "진행";
				break;
				case 'period':
					if($now_time < strtotime($v['period_s'])){
						$popup_list[$k]['status_msg'] = "대기";
					}elseif($now_time < strtotime($v['period_e'])){
						$popup_list[$k]['status_msg'] = "진행";
					}elseif($now_time >= strtotime($v['period_e'])){
						$popup_list[$k]['status_msg'] = "종료";
					}
				break;
				case 'stop':
					$popup_list[$k]['status_msg'] = "중지";
				break;
			}
		}

		$this->template->assign(array('popup_list'=>$popup_list));

		$file_path	= $this->skin.'/design/popup_list_inc.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 상품디스플레이 생성,수정 화면 */
	public function display_edit(){
		$this->tempate_modules();
		$this->load->model('goodsmodel');
		$this->load->model('goodsdisplay');
		$this->load->model('eventmodel');
		$this->load->helper('text');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$display_seq			= $_GET['display_seq'];
		$kind					= $_GET['kind'];
		$sub_kind				= $_GET['sub_kind'];
		$displaykind			= $_GET['displaykind'];
		$direct					= $_GET['direct'];
		$perpage				= $_GET['perpage'];
		$popup					= $_GET['popup'];
		$category_code			= $_GET['category_code'];
		$display_data			= array();
		$m_display_data			= array();
		$mobile_display_flag	= false;	//모바일페이지 사용여부
		$display_tab_flag		= false;	//탭 추가 사용여부
		$display_condition_flag	= false;	//상품 조건지정 사용여부
		$display_select_flag	= false;	//상품노출, 인기순, 상품페이징 사용 여부
		$category_flag			= false;	//카테고리,브랜드,지역 상품영역
		$recommend_flag			= false;	//카테고리,브랜드,지역 추천상품영역
		$relation_flag			= false;	//추천상품1,추천상품2,판매자추천상품
		$batch_flag				= false;	//한꺼번에 꾸미기
		$mobile_skin_chk		= 'n';		//pc디스플레이를 모바일스킨에 넣었을때 경고창
		$orders					= $this->goodsdisplay->orders;	//기본정렬값
		$template_path			= $_GET['template_path'];
		$image_decorations		= array();
		$cfg_system				= ($this->config_system) ? $this->config_system : config_load('system');
		$sampleGoodsInfo		= array(	// 샘플 상품 정보
			'goods_seq' => '',
			'goods_name' => '샘플 상품',
			'sale_per' => 0,
			'price' => '19800',
			'consumer_price' => '24800',
			'image_cnt' => 2,
			'image2' => '/admin/skin/default/images/design/img_effect_sample2.gif',
		);
		$mobile_styles			= $this->goodsdisplay->get_mobilestyles();	//모바일용 스타일
		$mobilestyles_list		= $this->goodsdisplay->mobilestyles_list;	//카테고리용 모바일 스타일리스트
		$currency_symbol_list	= get_currency_symbol_list();				//노출심벌 통화단위
		$cfg_goods				= config_load("goods");
		$goodsImageSize			= config_load('goodsImageSize');
		@asort($goodsImageSize);

		if( $cfg_goods['ucc_domain'] && $cfg_goods['ucc_key'] ) $cfg_goods['video_use']=  'Y';

		if	(!$kind)
			$kind					= 'design';

		if	(in_array($kind,array('category','brand','location')))
			$category_flag			= true;

		if	(in_array($kind,array('category_recommend','brand_recommend','location_recommend')))
			$recommend_flag			= true;

		if	(in_array($kind,array('relation','relation_seller','bigdata')))
			$relation_flag			= true;

		if	($category_flag || $recommend_flag || $relation_flag)
			$mobile_display_flag	= true;

		if	($sub_kind == 'batch')
			$batch_flag				= true;

		if	(($kind == 'category' && $sub_kind == 'batch') || !$batch_flag) {
			switch($kind){
				case 'category':
					if	($category_code) {
						$this->load->model('categorymodel');
						$category_data	= $this->categorymodel->get_category_data($category_code);
						$display_data	= $this->change_display_params($category_data, 'pc');
						$m_display_data = $this->change_display_params($category_data, 'mobile');
					}
					$display_select_flag = true;
					break;
				case 'brand':
					if	($category_code) {
						$this->load->model('brandmodel');
						$brand_data		= $this->brandmodel->get_brand_data($category_code);
						$display_data	= $this->change_display_params($brand_data, 'pc');
						$m_display_data = $this->change_display_params($brand_data, 'mobile');
					}
					$display_select_flag = true;
					break;
				case 'location':
					if	($category_code) {
						$this->load->model('locationmodel');
						$location_data	= $this->locationmodel->get_location_data($category_code);
						$display_data	= $this->change_display_params($location_data, 'pc');
						$m_display_data = $this->change_display_params($location_data, 'mobile');
					}
					$display_select_flag = true;
					break;
				case 'category_recommend':
					$this->load->model('categorymodel');
					$display_seq_arr = $this->categorymodel->get_category_recommend_display_seq($category_code);
					$display_seq = $display_seq_arr['recommend_display_seq'];
					$m_display_seq = $display_seq_arr['m_recommend_display_seq'];
					break;
				case 'brand_recommend':
					$this->load->model('brandmodel');
					$display_seq_arr = $this->brandmodel->get_brand_recommend_display_seq($category_code);
					$display_seq = $display_seq_arr['recommend_display_seq'];
					$m_display_seq = $display_seq_arr['m_recommend_display_seq'];
					break;
				case 'location_recommend':
					$this->load->model('locationmodel');
					$display_seq_arr = $this->locationmodel->get_location_recommend_display_seq($category_code);
					$display_seq = $display_seq_arr['recommend_display_seq'];
					$m_display_seq = $display_seq_arr['m_recommend_display_seq'];
					break;
				case 'relation':
					$display_seq_arr = $this->goodsmodel->get_goods_relation_display_seq();
					$display_seq = $display_seq_arr['display_seq'];
					$m_display_seq = $display_seq_arr['m_display_seq'];
					break;
				case 'relation_seller':
					$display_seq_arr = $this->goodsmodel->get_goods_relation_seller_display_seq();
					$display_seq = $display_seq_arr['display_seq'];
					$m_display_seq = $display_seq_arr['m_display_seq'];
					break;
				case 'bigdata':
					$display_seq_arr = $this->goodsmodel->get_goods_bigdata_display_seq();
					$display_seq	= $display_seq_arr['display_seq'];
					$m_display_seq	= $display_seq_arr['m_display_seq'];
					break;
				case 'search':			//검색 디스플레이 노출 설정 2018-02-14
					$display_seq_arr = $this->goodsmodel->get_goods_display_insert($_GET['platform'],'','search');
					$display_seq	= $display_seq_arr['display_seq'];
					$display_select_flag = true;
					break;
			}
		}

		if	(!$category_flag && !$batch_flag) {
			/* 상품디스플레이 정보 가져오기 */
			$display_data = $this->goodsdisplay->get_display($display_seq,true);
			$display_tabs = $this->goodsdisplay->get_display_tab($display_seq);

			//관련상품 상품상세에서 수정시 kind 가 없기 때문에 DB에서 가져온 데이터로 판단한다
			if($display_data['kind'] == 'relation' || $display_data['kind'] == 'relation_mobile'){
				$display_seq_arr = $this->goodsmodel->get_goods_relation_display_seq();
				$display_seq = $display_seq_arr['display_seq'];
				$m_display_seq = $display_seq_arr['m_display_seq'];
				if($display_data['kind'] == 'relation_mobile'){
					$display_data = $this->goodsdisplay->get_display($display_seq,true);
					$display_tabs = $this->goodsdisplay->get_display_tab($display_seq);
				}
				$mobile_display_flag = true;
			}

			//빅데이터는 모바일일 경우엔 PC 버전 디스플레이 설정도 갖고온다
			if($display_data['kind'] == 'bigdata' || $display_data['kind'] == 'bigdata_mobile'){
				$this->load->model('bigdatamodel');
				if($display_data['kind'] == 'bigdata_mobile'){
					$display_seq = $this->bigdatamodel->get_kind_display_seq();
					$display_data = $this->goodsdisplay->get_display($display_seq,true);
					$display_tabs = $this->goodsdisplay->get_display_tab($display_seq);
				}
				$this->load->model('bigdatamodel');
				$m_display_seq = $this->bigdatamodel->get_kind_display_seq('bigdata_mobile');
				$mobile_display_flag = true;
			}

			//판매자 추천상품은 모바일일 경우엔 PC 버전 디스플레이 설정도 갖고온다
			if($display_data['kind'] == 'relation_seller' || $display_data['kind'] == 'relation_seller_mobile'){
				$display_seq_arr = $this->goodsmodel->get_goods_relation_seller_display_seq();
				$display_seq = $display_seq_arr['display_seq'];
				$m_display_seq = $display_seq_arr['m_display_seq'];
				if($display_data['kind'] == 'relation_seller_mobile'){
					$display_data = $this->goodsdisplay->get_display($display_seq,true);
					$display_tabs = $this->goodsdisplay->get_display_tab($display_seq);
				}
				$mobile_display_flag = true;
			}

			//검색 디스플레이 노출 설정 2018-02-14
			if($display_data['kind'] == 'search') {
				$cfg_search = config_load("search");
				$display_data['goods_status'] = explode("|",$cfg_search[$display_data['platform'].'_list_goods_status']);
				$display_data['default_sort'] = $cfg_search[$display_data['platform'].'_list_default_sort'];
			}

			if($mobile_display_flag){
				$m_display_data = $this->goodsdisplay->get_display($m_display_seq,true);
				$m_display_tabs = $this->goodsdisplay->get_display_tab($m_display_seq);
			}
		}

		$platform = $display_data['platform'] ? $display_data['platform'] : $_GET['platform'];
		$platform = $platform ? $platform : 'pc';
		$this->template->assign(array('platform'=>$platform));

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		/* 이벤트페이지에 상품디스플레이 넣을경우 체크 */
		if($this->eventmodel->is_event_template_file($template_path))
			$this->template->assign(array('eventpage'=>1));

		/* 구매조건 페이지에 상품디스플레이 넣을경우 체크 */
		if($this->eventmodel->is_gift_template_file($template_path))
			$this->template->assign(array('giftpage'=>1));

		/* 디스플레이 상품 목록 */
		if($display_seq){
			foreach($display_tabs as $k=>$v){
				$display_tabs[$k]['items'] = $this->goodsdisplay->get_display_item($display_seq,$k);
			}

			if($m_display_seq && $mobile_display_flag){
				foreach($m_display_tabs as $k=>$v){
					$m_display_tabs[$k]['items'] = $this->goodsdisplay->get_display_item($m_display_seq,$k);
				}
			}
		}

		/* 이미지 꾸미기 값 파싱 */
		if	($display_data['image_decorations'])
			$image_decorations = $this->goodsdisplay->decode_image_decorations($display_data['image_decorations']);
		if	($m_display_data['image_decorations'])
			$m_image_decorations = $this->goodsdisplay->decode_image_decorations($m_display_data['image_decorations']);

		if	( $displaykind == 'designvideo' || $display_data['kind'] == 'designvideo' ) {
			$styles = $this->goodsdisplay->get_videostyles();
		}else{
			$styles = $this->goodsdisplay->get_styles();
			$custom_style = array();

			if	($relation_flag) {
				unset($styles['lattice_b']);
				unset($styles['list']);
				unset($styles['rolling_v']);
			}

			if	($recommend_flag)
				unset($styles['rolling_v']);

			if	($category_flag) {
				unset($styles['rolling_h']);
				unset($styles['rolling_v']);
			}

			foreach($styles as $key => $val){
				if	($val['custom'] == 1) {
					$custom_style[] = $val;
					unset($styles[$key]);
				}else{
					$styles[$key]['image'] = $goodsImageSize;
					if	($key == 'lattice_a')
						$styles[$key]['image_selected'] = $display_data['image_size'];
					else
						$styles[$key]['image_selected'] = $display_data['image_size_'.$key];

					if	($key == 'lattice_a') {
						$styles[$key]['image_opt'] = $display_data['img_opt_'.$key];
						$styles[$key]['image_padding'] = $display_data['img_padding_'.$key];
					}
				}
			}

			//카테고리쪽에선 사용하지 않는다
			if	(!$category_flag) {
				$style_cnt = count($styles);
				$style_add = array();
				$style_row = '';
				$cnt = ceil(count($custom_style)/$style_cnt);
				if	($cnt > 0) {
					for($i=0; $i<$cnt; $i++){
						$style_row = 'arr'.$i;
						for	($x=0; $x<$style_cnt; $x++) {
							$r_idx = $x+($i*$style_cnt);
							$style_add[$style_row][$r_idx] = $custom_style[$r_idx] ? $custom_style[$r_idx] : '';
						}
					}
				}
				$this->template->assign('custom_style',$style_add);
			}
		}

		//꾸미기 즐겨찾기 값들
		$image_favorite		= $this->designmodel->get_favorite_decorations('image_decoration', $platform);
		$m_image_favorite	= $this->designmodel->get_favorite_decorations('image_decoration', 'mobile');

		$goods_favorite		= $this->designmodel->get_favorite_decorations('goods_decoration', $platform);
		$m_goods_favorite	= $this->designmodel->get_favorite_decorations('goods_decoration', 'mobile');

		if	($display_data['info_settings']) {
			$display_data['info_settings'] = str_replace("\\\"","\"",$display_data['info_settings']);
			$display_data['info_settings'] = str_replace("\"{","{",$display_data['info_settings']);
			$display_data['info_settings'] = str_replace("}\"","}",$display_data['info_settings']);
		}

		if	($goods_favorite) {
			foreach($goods_favorite as $key => $val){
				$val['decoration'] = str_replace("\\\"","\"",$val['decoration']);
				$val['decoration'] = str_replace("\"{","{",$val['decoration']);
				$val['decoration'] = str_replace("}\"","}",$val['decoration']);
				$goods_favorite[$key] = $val;
			}
		}

		if	($m_goods_favorite) {
			foreach($m_goods_favorite as $key => $val){
				$val['decoration'] = str_replace("\\\"","\"",$val['decoration']);
				$val['decoration'] = str_replace("\"{","{",$val['decoration']);
				$val['decoration'] = str_replace("}\"","}",$val['decoration']);
				$m_goods_favorite[$key] = $val;
			}
		}

		if	($this->mobileMode && $platform == 'pc' && ($kind == 'design' || $display_data['kind'] == 'design'))
			$mobile_skin_chk				= 'y';

		if	(($kind == 'design' || $recommend_flag) && $display_data['kind'] != 'search' && !$relation_flag && !$category_flag)
			$display_tab_flag				= true;

		if	(($kind == 'design' || $recommend_flag || $display_data['kind'] == 'design') && !$category_flag)
			$display_condition_flag			= true;

		if	($platform=='mobile' && !$relation_flag)
			$display_edit_style				= '/design/_display_edit_style_m.html';
		else
			$display_edit_style				= '/design/_display_edit_style.html';

		if	($displaykind == 'designvideo' || $display_data['kind']=='designvideo') {
			$display_edit_decoration		= '/design/_display_edit_movie.html';
		}else{
			if	($platform=='mobile')
				$display_edit_decoration	= '/design/_display_edit_decoration_m.html';
			else
				$display_edit_decoration	= '/design/_display_edit_decoration.html';
		}

		$this->template->define(array(
			'display_edit_style'		=> $this->skin.$display_edit_style,                    //스타일
			'display_edit_decoration'	=> $this->skin.$display_edit_decoration,               //꾸미기
			'display_edit_goods_info'	=> $this->skin.'/design/_display_edit_goods_info.html',//상품정보
			'display_edit_tab'			=> $this->skin.'/design/_display_edit_tab.html',       //탭 추가
			'display_edit_condition'	=> $this->skin.'/design/_display_edit_condition.html', //상품 조건지정
			'display_edit_mobile'		=> $this->skin.'/design/_display_edit_mobile.html',    //모바일 전용페이지
			'display_footer_popup'		=> $this->skin.'/design/_display_edit_popup.html',     //하단 팝업
			'display_edit_select'		=> $this->skin.'/design/_display_edit_select.html',    //상품노출,인기순정렬
			'display_edit_select_m'		=> $this->skin.'/design/_display_edit_select_m.html',  //상품노출,인기순정렬
			'tpl'						=> $this->template_path()
		));

		$this->template->assign(array(
			'template_path'				=> $template_path,
			'data'						=> $display_data,
			'm_data'					=> $m_display_data,
			'imageIcons'				=> $this->goodsdisplay->get_image_icons(),
			'goodsImageSizes'			=> $goodsImageSize,
			'displaykind'				=> $displaykind,
			'kind'						=> $kind,
			'sub_kind'					=> $sub_kind,
			'direct'					=> $direct,
			'perpage'					=> $perpage,
			'popup'						=> $popup,
			'orders'					=> $orders,
			'cfg_goods'					=> $cfg_goods,
			'display_seq'				=> $display_seq,
			'display_tabs'				=> $display_tabs,
			'image_decorations'			=> $image_decorations,
			'm_display_seq'				=> $m_display_seq,
			'm_display_tabs'			=> $m_display_tabs,
			'm_image_decorations'		=> $m_image_decorations,
			'sampleGoodsInfo'			=> $sampleGoodsInfo,
			'skinVersion'				=> $this->workingMobileSkinVersion,
			'mobile_skin_chk'			=> $mobile_skin_chk,
			'auto_select_upgrade'		=> $cfg_system['auto_select_upgrade'],
			'image_favorite'			=> $image_favorite,
			'm_image_favorite'			=> $m_image_favorite,
			'goods_favorite'			=> $goods_favorite,
			'm_goods_favorite'			=> $m_goods_favorite,
			'styles'					=> $styles,
			'mobile_styles'				=> $mobile_styles,
			'currency_symbol_list'		=> $currency_symbol_list,
			'category_code'				=> $category_code,
			'mobilestyles_list'			=> $mobilestyles_list,
			'mobile_display_flag'		=> $mobile_display_flag,
			'display_tab_flag'			=> $display_tab_flag,
			'display_condition_flag'	=> $display_condition_flag,
			'display_select_flag'		=> $display_select_flag,
			'category_flag'				=> $category_flag,
			'recommend_flag'			=> $recommend_flag,
			'relation_flag'				=> $relation_flag
		));

		$this->template->print_("tpl");
	}

	public function display_image_icon(){
		$this->load->model('goodsdisplay');
		$icon = $this->goodsdisplay->get_image_icons();
		echo json_encode( $icon );
	}

	public function display_image_icon_background(){
		$this->load->model('goodsdisplay');
		$icon = $this->goodsdisplay->get_image_icons('background');
		echo json_encode( $icon );
	}

	public function display_image_send(){
		$this->load->model('goodsdisplay');
		$icon = $this->goodsdisplay->get_image_icons('send');
		echo json_encode( $icon );
	}

	public function display_image_zzim(){
		$this->load->model('goodsdisplay');
		$icon = $this->goodsdisplay->get_image_icons('zzim');
		echo json_encode( $icon );
	}

	public function display_image_zzim_on(){
		$this->load->model('goodsdisplay');
		$icon = $this->goodsdisplay->get_image_icons('zzim_on');
		echo json_encode( $icon );
	}

	public function display_image_slide(){
		$this->load->model('goodsdisplay');
		$icon = $this->goodsdisplay->get_image_icons('slide');
		echo json_encode( $icon );
	}

	/* 상품디스플레이 띄우기 화면 */
	public function display_insert(){
		$this->tempate_modules();
		$this->load->model('goodsdisplay');

		if(!$_GET['platform']) $_GET['platform'] = 'pc';

		/* 기본 상품 디스플레이 생성 */
		for($i=1;$i<=10;$i++){
			$res = $this->goodsdisplay->get_display($i);
			if(!$res){
				$data = array(
					'display_seq' => $i,
					'admin_comment' => '기본 상품 디스플레이 '.$i,
					'regdate' => date('Y-m-d H:i:s')
				);
				$query = $this->db->insert_string('fm_design_display', $data);
				$this->db->query($query);
			}
		}

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));
		$this->template->assign(array('skinVersion' => $this->workingMobileSkinVersion));
		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 상품디스플레이 목록부분 ajax */
	public function get_display_list_html(){
		$this->tempate_modules();
		$this->load->model('goodsdisplay');
		/* 상품디스플레이 목록 가져오기 */
		if( $_GET['displaykind'] == 'designvideo'){
			$kindsql = 'designvideo';
			$platformsql = 'pc';
		}else{
			$kindsql = 'design';
			$platformsql = $_GET['platform'] ? $_GET['platform'] : 'pc';
		}

		// 페이징 추가 :: 2015-07-31 lwh
		$perpage	= 10;
		$page		= $_GET['page'] ? $_GET['page'] : 1;
		$limit		= "limit " . $page . " , ".$perpage;

		// 전체 갯수
		$cnt_sql	= "select count(*) as cnt from fm_design_display where kind='{$kindsql}' and platform='{$platformsql}'";
		$cnt_query	= $this->db->query($cnt_sql);
		$cnt_res	= $cnt_query->row_array();
		$total_cnt	= $cnt_res['cnt'];

		$sql	= "
			select *,
				(select count(*) from fm_design_display_tab_item as b where a.display_seq = b.display_seq) as goodsCnt
			from fm_design_display as a
			where kind='{$kindsql}' and platform='{$platformsql}'
			order by display_seq desc
		";
		$result			= select_page($perpage,$page,10,$sql,array());
		// 페이징 추가 :: 2015-07-31 lwh
		if($result['page']['totalpage'] > 0){
			$paginlay = pagingtagjs($page, $result['page']['page'], $result['page']['totalpage'], 'load_display_list([:PAGE:])');
		}
		$this->template->assign('pagin',$paginlay);
		$this->template->assign(array('display_list'=>$result));

		$styles = $this->goodsdisplay->get_styles($platformsql);
		$this->template->assign(array('styles'=>$styles));

		$file_path	= $this->skin.'/design/display_list_inc.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 게시판 넣기 화면 */
	public function lastest_insert(){
		$this->tempate_modules();
		$this->load->model('layout');
		$this->load->model('Boardmanager');
		$this->load->model('membermodel');
		$this->load->model('boardadmin');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$template_path = $_GET['template_path'];

		$query = $this->db->query("select * from fm_boardmanager where id not in ('gs_seller_qna','gs_seller_notice','bulkorder') ");
		$boardList = $query->result_array();
		$this->template->assign(array('boardList'=>$boardList));

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array(
			'styles'			=> $this->Boardmanager->styles
		));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 게시판 넣기 변경 화면 */
	public function lastest_edit(){
		$this->tempate_modules();
		$this->load->model('layout');

		$link = isset($_GET['link']) ? $_GET['link'] : null;
		$target = isset($_GET['target']) ? $_GET['target'] : null;
		$elementType = isset($_GET['elementType']) ? $_GET['elementType'] : null;

		$designTplPath = base64_decode($_GET['designTplPath']);
		$designLastestId = $_GET['designLastestId'];

		$tmp = explode('/',$designTplPath);
		array_shift($tmp);
		$tplPath = implode('/',$tmp);

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$tplPath);
		$this->template->assign(array('layout_config'=>$layout_config[$tplPath]));

		$this->template->assign(array(
			'tplPath'		=> $designTplPath,
			'designLastestId'	=> $designLastestId
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}


	/* 가비아 웹FTP */
	public function gabia_webftp(){
		header("location:http://firstmall.kr/popup/webftp/index_firstmall.php?s={$_SERVER['HTTP_HOST']}");
	}

	/* PC 상단바 디자인 설정 JHR */
	public function topBar_design(){


		$this->tempate_modules();

		$template_path = isset($_GET['template_path']) ? $_GET['template_path'] : '';
		$location = dirname($template_path);

		$category_config = skin_configuration($this->designWorkingSkin);
		if(!isset($category_config['topbar'])) $category_config['topbar'] = '';
		$direction = substr($category_config['topbar'],0,1);
		$topbar = explode("|",$category_config['topbar']);
		$this->template->assign(array(
			'allcategory'		=>$topbar[1],
			'category'			=>$topbar[2],
			'brand'				=>$topbar[3],
			'location'			=>$topbar[4],
			'template_path'		=>'_modules/category/category_topBar.html'
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");

	}

	/* 모바일 상단바 디자인 설정 JHR */
	public function mainTopBar_design(){
		$this->tempate_modules();
		$query = $this->db->query("select * from fm_topbar_style  left join fm_topbar_file  on  tab_index = style_index where skin = ? order by tab_seq",$this->designWorkingSkin);
		$data = $query->result_array();
		if(sizeOf($data) == 0){
			$query = $this->db->query("select * from fm_topbar_style  left join fm_topbar_file  on  tab_index = style_index where skin is null or skin = '' order by tab_seq");
			$data = $query->result_array();
		}

		$list["tab_index"] = $data[0]["tab_index"];
		$list["tab_type"] = $data[0]["tab_type"];
		$list["skin"] = $data[0]["skin"];
		$list["tab_styleName"] = $data[0]["tab_style"] != "" ? substr($data[0]["tab_style"],0,strlen($data[0]["tab_style"])-1) : "tabGrey";
		$list["tab_style"] = $data[0]["tab_style"];
		$list["tab_cursor"] = $data[0]["tab_cursor"];
		$list["tab_img_prev"] = $data[0]["tab_img_prev"];
		$list["tab_img_next"] = $data[0]["tab_img_next"];

		$working_skin_path = ROOTPATH."data/skin/".$this->designWorkingSkin."/main";
		$map = directory_map($working_skin_path,true,false);

		foreach	($map as $k => $file_name) if	($file_name == 'guide.html') unset($map[$k]);
		foreach ($data as $row) $tabs[] = $row;

		$tabsArr = array(
			'folders' => $map,
			'tabs' => $tabs
		);

		$template_path = "_modules/common/topbar.html";

		$this->template->assign(array(
			'data'=>$list,
			'tabsData'=>$tabsArr,
			'working_skin'=>$this->designWorkingSkin,
			'template_path'=>$template_path
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 카테고리 네비게이션 디자인 설정 */
	public function category_navigation_design(){


		$this->tempate_modules();

		$template_path = isset($_GET['template_path']) ? $_GET['template_path'] : '';
		$location = dirname($template_path);

		$category_config = skin_configuration($this->designWorkingSkin);
		if(!isset($category_config['category_type'])) $category_config['category_type'] = '';
		$direction = substr($category_config['category_type'],0,1);

		$this->template->assign(array(
			'template_path'		=> $template_path,
			'location'			=> $location,
			'direction'			=>$direction,
			'category_type'		=>$category_config['category_type']
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");

	}

	/* 브랜드 네비게이션 디자인 설정 */
	public function brand_navigation_design(){

		$this->tempate_modules();

		$template_path = isset($_GET['template_path']) ? $_GET['template_path'] : '';
		$location = dirname($template_path);

		$category_config = skin_configuration($this->workingSkin);
		if(!isset($category_config['brand_type'])) $category_config['brand_type'] = '';
		$direction = substr($category_config['brand_type'],0,1);

		$this->template->assign(array(
			'template_path'		=> $template_path,
			'location'			=> $location,
			'direction'			=>$direction,
			'brand_type'		=>$category_config['brand_type']
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");

	}

	/* 지역 네비게이션 디자인 설정 */
	public function location_navigation_design(){

		$this->tempate_modules();

		$template_path = isset($_GET['template_path']) ? $_GET['template_path'] : '';
		$location = dirname($template_path);

		$category_config = skin_configuration($this->workingSkin);
		if(!isset($category_config['location_type'])) $category_config['location_type'] = '';
		$direction = substr($category_config['location_type'],0,1);

		$this->template->assign(array(
			'template_path'		=> $template_path,
			'location'			=> $location,
			'direction'			=>$direction,
			'location_type'		=>$category_config['location_type']
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");

	}

	/* 아이에디터 */
	public function eye_editor(){

		$this->tempate_modules();

		$this->load->helper('file');
		$this->load->helper('directory');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		### SERVICE CHECK
		/*
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('eyeeditor');

		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}
		*/

		$searchKeyword = isset($_GET['searchKeyword']) ? $_GET['searchKeyword'] : '';

		$this->template->define(array('eyeeditor_webftp'=>$this->skin.'/webftp/_eyeeditor_webftp.html'));

		$this->template->assign(array('EYE_EDITOR'=>true));
		$this->template->assign(array('searchKeyword'=>$searchKeyword));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 아이에디터 탭 컨텐츠 반환 */
	public function eye_editor_tabcontents(){
		$this->tempate_modules();

		$this->load->helper('file');
		$this->load->helper('directory');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$tabIdx = $_GET['tabIdx'];
		$tplPath = $_GET['tplPath']?$_GET['tplPath']:null;

		/* tpl_path assign */
		$tpl_realpath = ROOTPATH.$tplPath;
		$tpl_fileName = basename($tpl_realpath);
		$tpl_source = read_file($tpl_realpath);
		$searchKeyword = isset($_GET['searchKeyword']) ? $_GET['searchKeyword'] : '';

		/* 백업파일 */
		$backup_files = array();
		$backupPath = "data/file_backup/".$tplPath.date('.YmdHis');
		$backupDir = dirname($backupPath);
		$tpl_fileNameForReg = str_replace('.','\.',$tpl_fileName);
		$map = (array)directory_map(ROOTPATH.$backupDir,true);
		rsort($map);
		foreach($map as $k=>$v){
			if(is_file(ROOTPATH.$backupDir.'/'.$v) && preg_match("/{$tpl_fileNameForReg}\.[0-9]{14}/",$v)){
				$backup_files[] = array(
					'path' => $backupDir.'/'.$v,
					'time' => filemtime(ROOTPATH.$backupDir.'/'.$v)
				);

			}
		}

		if(preg_match("/\.css$/",$tplPath)){
			$code_mode = "css";
		}else{
			$code_mode = "htmlmixed";
		}

		$filemtime = filemtime($tpl_realpath);
		/* 레이아웃 설정 assign */
		if(preg_match("/^data\/skin\/([^\/]+)\/(.*)/",$tplPath,$matches)){
			$skin = $matches[1];
			$skinTplPath = $matches[2];

			$layout_config = layout_config_load($skin,$skinTplPath);

			$tpl_name = $layout_config[$skinTplPath]['tpl_desc'];

			if(preg_match("/\.html$/",$tplPath)){

				$tpl_url = $layout_config[$skinTplPath]['tpl_page'] ? $this->layout->get_tpl_page_url($skinTplPath) : "/".substr($skinTplPath,0,strpos($skinTplPath,'.'));

				if($skin!=$this->designWorkingSkin){
					$tpl_url .= "&previewSkin=" . $skin;
				}
			}else{
				$tpl_url = "/".$tplPath;
			}


		}else{
			$skin = null;
			$skinTplPath = null;
			$tpl_name = null;
			$tpl_url = "/".$tplPath;
		}

		$this->template->assign(array(
			'tpl_source'	=> $tpl_source,
			'backup_files'	=> $backup_files,
			'code_mode'		=> $code_mode,
			'filemtime'		=> $filemtime,
			'tpl_name'		=> $tpl_name,
			'tpl_url'		=> $tpl_url,
			'skin'			=> $skin,
			'skinTplPath'	=> $skinTplPath,
		));

		$this->template->assign($_GET);
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 플래시매직 결제창 */
	public function flash_payment(){
		$this->admin_menu();
		$this->tempate_modules();
		$file_path	= $this->template_path();
		$mall_id	= isset($mall_id) ? $mall_id : $this->config_system['service']['cid'];
		$domain		= isset($this->config_system['subDomain']) ? $this->config_system['subDomain'] : $_SERVER['SERVER_NAME'];
		$arr_domain	= explode(".", $domain);
		if ($arr_domain[0]=="www") {
			$domain = substr($domain, 4);
		}
		$param = "req_domain=".$domain."&req_mallid=".$mall_id."&req_type=MAGIC_FLASH";
		$param = makeEncriptParam($param);

		$this->template->assign('param',$param);
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	function editorinsertmenu(){
		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$cfg_goods = config_load("goods");
		if( $cfg_goods['ucc_domain'] && $cfg_goods['ucc_key'] ){
			$cfg_goods['video_use']=  'Y';
		}
		$this->template->assign('cfg_goods',$cfg_goods);


		$this->template->define(array('editor_menu'=>$this->skin."/design/_editor_menu.html"));
		$editor_menu = $this->uri->rsegments[count($this->uri->rsegments)];
		$this->template->assign(array('selected_editor_menu'=>$editor_menu));
	}

	/* 에딧터 > 플래시 넣기 화면 */
	public function flash_editor_insert(){
		$this->tempate_modules();
		$this->editorinsertmenu();

		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}


	/* 에딧터 > 플래시 목록부분 ajax */
	public function get_flash_editor_list_html(){
		$this->tempate_modules();

		/**
		 * list setting
		**/
		$_GET['page']	 = ($_GET['page']) ? intval($_GET['page']):1;
		$_GET['perpage'] = ($_GET['perpage']) ? intval($_GET['perpage']):15;

		/* 플래시 목록 가져오기 */
		$sql = 'select SQL_CALC_FOUND_ROWS *,(select url from fm_design_flash_file where flash_seq=a.flash_seq and type="img" and (url like "%flash_%" or url like "%thumb%"  ) limit 1) url from fm_design_flash a order by flash_seq desc';

		$result = select_page($_GET['perpage'],$_GET['page'],10,$sql,'');
		$result['page']['querystring'] = get_args_list();
		$this->template->assign(array('flash_list'=>$result['record']));
		$this->template->assign('page',$result['page']);

		$file_path	= $this->skin.'/design/flash_editor_list_inc.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}




	/* 에딧터 > 동영상 삽입 화면 */
	public function video_editor_insert(){

		$this->tempate_modules();
		$this->editorinsertmenu();

		$cfg_goods = config_load("goods");
		if( $cfg_goods['ucc_domain'] && $cfg_goods['ucc_key'] ){
			$cfg_goods['video_use']=  'Y';
		}
		$this->template->assign('cfg_goods',$cfg_goods);

		$this->template->assign(array('setMode' => $this->session->userdata('setMode')));
		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 에딧터 > 동영상 목록부분 ajax */
	public function get_video_editor_list_html(){
		$this->tempate_modules();

		/* 동영상 목록 가져오기 */
		$this->load->model('videofiles');

		/**
		 * list setting
		**/
		$videosc['orderby']	= (!empty($_GET['orderby'])) ?	$_GET['orderby']:' seq desc, sort asc ';
		$videosc['sort']		= (!empty($_GET['sort'])) ?			$_GET['sort']:'';
		$videosc['page']		= (!empty($_GET['page'])) ?		intval($_GET['page']):0;
		$videosc['perpage']	= (!empty($_GET['perpage'])) ?	intval($_GET['perpage']):5;

		if( !empty($_GET['upkind']) ) $videosc['upkind']	= $_GET['upkind'];
		$video_list = $this->videofiles->videofiles_list($videosc);

		$videosc['searchcount']	= $video_list['count'];
		$videosc['total_page']		= ceil($videosc['searchcount']	 / $videosc['perpage']);
		$videosc['totalcount']		= $this->videofiles->get_item_total_count($videosc);

		if($video_list['result']) $this->template->assign('video_list',$video_list['result']);

		$returnurl = "./video_editor_insert?";
		$paginlay =  pagingtag($videosc['searchcount']	,$videosc['perpage'],$returnurl, getLinkFilter('',array_keys($videosc)),'page','" ' );

		if($videosc['searchcount'] > 0) {
			$paginlay = (!empty($paginlay)) ? $paginlay:'<p><a class="on red">1</a><p>';
		}
		$this->template->assign('videopagin',$paginlay);

		$file_path	= $this->skin.'/design/video_editor_list_inc.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	public function display_desc_layer(){
		$this->admin_menu();
		$this->tempate_modules();
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 스킨설정 */
	public function font(){
		#### AUTH
		$this->admin_menu();
		$this->tempate_modules();

		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	public function myfont(){
		$this->admin_menu();
		$this->tempate_modules();
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	public function mobile_quick_design(){
		$this->tempate_modules();

		$themes = $this->designmodel->get_mobile_themes();
		$this->template->assign('themes',$themes);

		$cssPath = $this->designmodel->get_mobile_buttons_css_path();
		$this->template->assign('cssPath',$cssPath);

		if( serviceLimit('H_ST')) {
			$skin = $this->workingStoremobileSkin;
		}else{
			$skin = $this->workingMobileSkin;
		}

		$skin_configuration = skin_configuration($skin);
		$this->template->assign($skin_configuration);

		if($skin_configuration['mobile_version']=='2'){
			$this->template->define(array('tpl'=>'default/design/mobile_quick_design.html'));
		}
		if($skin_configuration['mobile_version']=='3'){
			$this->template->define(array('tpl'=>'default/design/mobile_quick_design_ver3.html'));
		}
		$this->template->print_("tpl");
	}

	public function pc_quick_design(){
		if(preg_match("/^mobile_/i",$this->designWorkingSkin) || preg_match("/^storemobile_/i",$this->designWorkingSkin)){
			echo "<span class='red'>Mobile 디자인환경에서는 PC 버튼 설정이 불가능합니다.<br />디자인환경을 변경해주세요.</span>";
			exit;
		}

		$this->tempate_modules();

		$buttonDirectoryPath = "/data/skin/".$this->designWorkingSkin."/images/buttons/";
		$iconDirectoryPath = "/data/icon/goods_status/";
		$buttonImages = array();

		$buttonImages['goods_view']['title'] = '상품상세 페이지용 버튼';
		$buttonImages['goods_view']['buttons'][] = array('code'=>'btn_buy','name'=>'바로구매','filename'=>'btn_buy.gif');
		$buttonImages['goods_view']['buttons'][] = array('code'=>'btn_cart','name'=>'장바구니','filename'=>'btn_cart.gif');
		$buttonImages['goods_view']['buttons'][] = array('code'=>'btn_wish','name'=>'위시리스트','filename'=>'btn_wish.gif');
		$buttonImages['goods_view']['buttons'][] = array('code'=>'btn_runout','name'=>'품절','filename'=>'btn_runout.gif');
		$buttonImages['goods_view']['buttons'][] = array('code'=>'btn_purchasing','name'=>'재고 확보 중','filename'=>'btn_purchasing.gif');
		$buttonImages['goods_view']['buttons'][] = array('code'=>'btn_restock_notify','name'=>'재입고 알림','filename'=>'btn_restock_notify.gif');
		$buttonImages['goods_view']['buttons'][] = array('code'=>'btn_unsold','name'=>'판매중지','filename'=>'btn_unsold.gif');

		$buttonImages['cart']['title'] = '장바구니용 버튼';
		$buttonImages['cart']['buttons'][] = array('code'=>'btn_order_all','name'=>'전체상품 주문하기','filename'=>'btn_order_all.gif');
		$buttonImages['cart']['buttons'][] = array('code'=>'btn_order_selected','name'=>'선택상품 주문하기','filename'=>'btn_order_selected.gif');
		$buttonImages['cart']['buttons'][] = array('code'=>'btn_shopping_continue','name'=>'계속 쇼핑하기','filename'=>'btn_shopping_continue.gif');

		$buttonImages['settle']['title'] = '주문하기 페이지용 버튼';
		$buttonImages['settle']['buttons'][] = array('code'=>'btn_order','name'=>' 주문하기','filename'=>'btn_order.gif');
		$buttonImages['settle']['buttons'][] = array('code'=>'btn_pay','name'=>'결제하기','filename'=>'btn_pay.gif');
		$buttonImages['settle']['buttons'][] = array('code'=>'btn_order_cart','name'=>'장바구니로','filename'=>'btn_order_cart.gif');
		$buttonImages['settle']['buttons'][] = array('code'=>'btn_shopping_continue_s','name'=>'쇼핑 계속하기','filename'=>'btn_shopping_continue_s.gif');

		$buttonImages['login']['title'] = '로그인 페이지용 버튼';
		$buttonImages['login']['buttons'][] = array('code'=>'btn_login','name'=>'로그인','filename'=>'btn_login.gif');
		$buttonImages['login']['buttons'][] = array('code'=>'btn_login_join','name'=>'회원가입','filename'=>'btn_login_join.gif');
		$buttonImages['login']['buttons'][] = array('code'=>'btn_login_idpw','name'=>'아이디/비밀번호 찾기','filename'=>'btn_login_idpw.gif');
		$buttonImages['login']['buttons'][] = array('code'=>'btn_order_nonmem','name'=>'비회원으로 구매하기','filename'=>'btn_order_nonmem.gif');

		$buttonImages['join']['title'] = '회원가입 페이지용 버튼';
		$buttonImages['join']['buttons'][] = array('code'=>'btn_join','name'=>'회원가입','filename'=>'btn_join.gif');
		$buttonImages['join']['buttons'][] = array('code'=>'btn_myinfo','name'=>'회원정보수정','filename'=>'btn_myinfo.gif');
		$buttonImages['join']['buttons'][] = array('code'=>'btn_go_login','name'=>'로그인','filename'=>'btn_go_login.gif');
		$buttonImages['join']['buttons'][] = array('code'=>'btn_shopping','name'=>'쇼핑하러가기','filename'=>'btn_shopping.gif');

		$buttonImages['etc']['title'] = '회원가입 페이지용 버튼';
		$buttonImages['etc']['buttons'][] = array('code'=>'btn_list','name'=>'주문목록 돌아가기','filename'=>'btn_list.gif');
		$buttonImages['etc']['buttons'][] = array('code'=>'btn_list_return','name'=>'반품목록 돌아가기','filename'=>'btn_list_return.gif');
		$buttonImages['etc']['buttons'][] = array('code'=>'btn_list_refund','name'=>'환불목록 돌아가기','filename'=>'btn_list_refund.gif');
		$buttonImages['etc']['buttons'][] = array('code'=>'btn_ok','name'=>'확인','filename'=>'btn_ok.gif');
		$buttonImages['etc']['buttons'][] = array('code'=>'btn_cancel','name'=>'취소','filename'=>'btn_cancel.gif');

		$buttonImages['icon']['title'] = '리스트 페이지용 아이콘 (아래의 아이콘은 모든 스킨에 공통 사용됩니다)';
		$buttonImages['icon']['buttons'][] = array('code'=>'icon_list_soldout','name'=>'품절','filename'=>'icon_list_soldout.gif');
		$buttonImages['icon']['buttons'][] = array('code'=>'icon_list_warehousing','name'=>'재고 확보 중','filename'=>'icon_list_warehousing.gif');
		$buttonImages['icon']['buttons'][] = array('code'=>'icon_list_stop','name'=>'판매 중지','filename'=>'icon_list_stop.gif');
		$buttonImages['icon']['buttons'][] = array('code'=>'icon_list_cpn','name'=>'쿠폰','filename'=>'icon_list_cpn.gif');
		$buttonImages['icon']['buttons'][] = array('code'=>'icon_list_freedlv','name'=>'무료배송','filename'=>'icon_list_freedlv.gif');
		$buttonImages['icon']['buttons'][] = array('code'=>'icon_list_video','name'=>'동영상','filename'=>'icon_list_video.gif');

		foreach($buttonImages as $k=>$v){
			if($k=='login') $buttonImages[$k]['cols'] = 4;
			else $buttonImages[$k]['cols'] = 7;
		}

		$this->template->assign(array(
			'buttonImages' => $buttonImages,
			'buttonDirectoryPath' => $buttonDirectoryPath,
			'iconDirectoryPath' => $iconDirectoryPath,
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	public function codes(){
		$this->admin_menu();
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		### SERVICE CHECK
		$this->load->model('usedmodel');
		$result = $this->usedmodel->used_service_check('skin');

		if(!$result['type']){
			$this->template->assign('service_limit','Y');
		}

		$query = $this->db->query("select code_page from fm_design_codes group by code_page order by code_page");
		$arr_code_page = $query->result_array();
		$this->template->assign(array('arr_code_page'=>$arr_code_page));

		/**
		 * list setting
		**/
		$_GET['page']	 = ($_GET['page']) ? intval($_GET['page']):1;
		$_GET['perpage'] = ($_GET['perpage']) ? intval($_GET['perpage']):15;

		$sql = "select * from fm_design_codes order by code_seq desc";

		$result = select_page($_GET['perpage'],$_GET['page'],10,$sql,'');
		$result['page']['querystring'] = get_args_list();
		$this->template->assign($result);

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 우측 추천상품 생성,수정 화면 */
	public function recomm_goods_edit(){
		$this->tempate_modules();
		$this->load->model('goodsmodel');
		$this->load->model('goodsdisplay');
		$this->load->model('eventmodel');
		$this->load->helper('text');

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$tmp_data = layout_config_autoload($this->designWorkingSkin,$this->skin);
		$use_layout_right = $tmp_data[$this->skin]['layoutScrollRight'];

		/* 현재 사용중인 우측스크롤 페이지 지정*/
		//$template_path = $_GET['template_path'];
		$template_path = $use_layout_right;
		$image_decorations = array();

		/* 우측 추천상품 정보 가져오기 */
		$this->load->model('goodsmodel');
		$arr_data_seq = $this->goodsmodel->get_recommend_goods_list(1,5,'admin');

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		/* 디스플레이 상품 목록 */
		$display_item = $this->goodsmodel->get_recommend_item($arr_data_seq);
		$this->template->assign(array(
			'template_path'		=> $template_path,
			'display_item'		=> $display_item
		));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 배너 넣기 화면 */
	public function banner_insert(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$template_path = $_GET['template_path'];

		/* 레이아웃 설정 assign */
		$layout_config = layout_config_load($this->designWorkingSkin,$template_path);
		$this->template->assign(array('layout_config'=>$layout_config[$template_path]));

		$this->template->assign(array('template_path' => $template_path));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 배너 생성 화면 */
	public function banner_create(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$template_path = $_GET['template_path'];

		$styles = $this->designmodel->get_banner_styles();

		$return_url = "http://".$_SERVER['HTTP_HOST']."/admin/design/banner_insert?template_path=".urlencode($template_path);

		$this->template->assign(array('template_path' => $template_path,'return_url' => $return_url,'styles'=>$styles));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 배너 수정 화면 */
	public function banner_edit(){

		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$banner_styles = $this->designmodel->get_banner_styles();

		$banner_seq = $_GET['banner_seq'];
		$template_path = $_GET['template_path'];

		$this->template->assign(array(
			'template_path'=>$template_path,
			'banner_styles'=>$banner_styles,
			'banner_seq'=>$banner_seq
		));

		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 배너 목록부분 ajax */
	public function get_banner_list_html(){
		$this->tempate_modules();

		$styles = $this->designmodel->get_banner_styles();

		/* 플래시 목록 가져오기 */
		$sql = 'select SQL_CALC_FOUND_ROWS * from fm_design_banner where skin=? order by banner_seq desc';
		$query = $this->db->query($sql,$this->designWorkingSkin);
		$banner_list = $query->result_array();

		$this->template->assign(array('banner_list'=>$banner_list,'styles'=>$styles));

		$file_path	= $this->skin.'/design/banner_list_inc.html';
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 배너 설정 로딩 ajax */
	public function banner_setting_load(){
		if($_GET['banner_seq']){

			// 불러오기
			$query = $this->db->query("select * from fm_design_banner where skin=? and banner_seq=?",array($this->designWorkingSkin,$_GET['banner_seq']));
			$result = $query->row_array();

			// 스타일 설정 불러와서 병합
			$styles = $this->designmodel->get_banner_styles();
			$result = array_merge($styles[$result['style']],$result);

			$query = $this->db->query("select * from fm_design_banner_item where skin=? and banner_seq=?",array($this->designWorkingSkin,$_GET['banner_seq']));
			$result_item = $query->result_array();

			foreach($result_item as $k=>$item){
				if($item['image']){
					list($item['image_width'], $item['image_height']) = @getimagesize(ROOTPATH."data/skin/".$this->designWorkingSkin."/".$item['image']);
				}
				$result_item[$k] = $item;
			}

			$result['images'] = $result_item;

			echo json_encode($result);

		}else if($_GET['style']){

			// 스타일 설정, 샘플 병합
			$styles = $this->designmodel->get_banner_styles();
			$sample = $this->designmodel->get_banner_sample($_GET['style']);

			$result = array_merge($styles[$_GET['style']],$sample);
			$result['style'] = $_GET['style'];
			$result['skin'] = $this->designWorkingSkin;

			foreach($result['images'] as $k=>$item){
				if($item['image']){
					list($item['image_width'], $item['image_height']) = @getimagesize(ROOTPATH.$item['image']);
				}
				$result['images'][$k] = $item;
			}

			echo json_encode($result);
		}
	}

	/* 배너 스크립트 반환 */
	public function banner_html_ajax(){
		$this->template->include_('showDesignBanner');
		echo showDesignBanner($_GET['banner_seq'],true);
	}

	// 팝업 노출 조건 추가 2015-10-01 jhr
	public function popup_condition(){
		$this->tempate_modules();

		/* 관리자 권한 체크 : 시작 */
		$auth = $this->authmodel->manager_limit_act('design_act');
		if(!$auth){
			$callback = "history.go(-1);";
			$this->template->assign(array('auth_msg'=>$this->auth_msg,'callback'=>$callback));
			$this->template->define(array('denined'=>$this->skin.'/common/denined.html'));
			$this->template->print_("denined");
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		$popup_seq = $_GET['popup_seq'];
		if($popup_seq){
			$query = $this->db->query("select `popup_condition` from fm_design_popup where popup_seq = ?",$popup_seq);
			$popup_data = $query->row_array();
		}else{
			$popup_data = array();
		}

		$popup_condition = array();

		if($popup_data['popup_condition']){
			$popup_condition = unserialize($popup_data['popup_condition']);
			$this->load->model('goodsmodel');
			$this->load->model('categorymodel');
			$this->load->model('brandmodel');
			$this->load->model('locationmodel');

			switch($popup_condition['view']){
				case "category":
					$issuecategorysView = array();
					if($popup_condition['issueCategoryViewCode']){
						foreach($popup_condition['issueCategoryViewCode'] as $key =>$data){
							$issuecategorysView[$key]['code'] = $data;
							$issuecategorysView[$key]['category'] = $this->categorymodel->get_category_name($data);
						}
					}
					$this->template->assign(array('issuecategorysView'=>$issuecategorysView));
					break;
				case "brand":
					$issueBrandView = array();
					if($popup_condition['issueBrandViewCode']){
						foreach($popup_condition['issueBrandViewCode'] as $key =>$data){
							$issueBrandView[$key]['code'] = $data;
							$issueBrandView[$key]['brand'] = $this->brandmodel->get_brand_name($data);
						}
					}
					$this->template->assign(array('issueBrandView'=>$issueBrandView));
					break;
				case "goods":
					$issueGoods = array();
						if($popup_condition['issueGoods']){
						foreach($popup_condition['issueGoods'] as $key => $tmp) $arrGoodsSeq[] =  $tmp;
						$goods = $this->goodsmodel->get_goods_list($arrGoodsSeq,'thumbView');
						foreach($popup_condition['issueGoods'] as $key => $data) $issueGoods[$key] = $goods[$data];
					}
					$this->template->assign(array('issueGoods'=>$issueGoods));
					break;
			}

			if($popup_condition['category'] != 'all'){
				$issuecategorys = array();
				if($popup_condition['issueCategoryCode']){
					foreach($popup_condition['issueCategoryCode'] as $key =>$data){
						$issuecategorys[$key]['code'] = $data;
						$issuecategorys[$key]['category'] = $this->categorymodel->get_category_name($data);
					}
				}
				$this->template->assign(array('issuecategorys'=>$issuecategorys));
			}

			if($popup_condition['brand'] != 'all'){
				$issueBrand = array();
				if($popup_condition['issueBrandCode']){
					foreach($popup_condition['issueBrandCode'] as $key =>$data){
						$issueBrand[$key]['code'] = $data;
						$issueBrand[$key]['brand'] = $this->brandmodel->get_brand_name($data);
					}
				}
				$this->template->assign(array('issueBrand'=>$issueBrand));
			}

			if($popup_condition['location'] != 'all'){
				$issueLocation = array();
				if($popup_condition['issueLocationCode']){
					foreach($popup_condition['issueLocationCode'] as $key =>$data){
						$issueLocation[$key]['code'] = $data;
						$issueLocation[$key]['location'] = $this->locationmodel->get_location_name($data);
					}
				}
				$this->template->assign(array('issueLocation'=>$issueLocation));
			}
		}else{//최초 등록시
			$popup_condition['view'] = 'all';
			$popup_condition['brand'] = 'all';
			$popup_condition['category'] = 'all';
			$popup_condition['location'] = 'all';
		}

		$this->template->assign(array('popup_condition' => $popup_condition));
		$this->template->define(array('tpl'=>$this->template_path()));
		$this->template->print_("tpl");
	}

	/* 팝업 배너 설정 로딩 ajax */
	public function popup_banner_setting_load(){
		if($_GET['banner_seq']){

			// 불러오기
			$query = $this->db->query("select * from fm_design_popup_banner where banner_seq=?",array($_GET['banner_seq']));
			$result = $query->row_array();

			// 스타일 설정 불러와서 병합
			$styles = $this->designmodel->get_banner_styles();
			$result = array_merge($styles[$result['style']],$result);

			$query = $this->db->query("select * from fm_design_popup_banner_item where  banner_seq=?",array($_GET['banner_seq']));
			$result_item = $query->result_array();

			foreach($result_item as $k=>$item){
				if($item['image']){
					list($item['image_width'], $item['image_height']) = @getimagesize(ROOTPATH."data/popup/".$item['image']);
				}
				$result_item[$k] = $item;
			}

			$result['images'] = $result_item;

			echo json_encode($result);

		}else if($_GET['style']){

			// 스타일 설정, 샘플 병합
			$styles = $this->designmodel->get_popup_banner_styles();
			$sample = $this->designmodel->get_popup_banner_sample($_GET['style']);

			$result = array_merge($styles[$_GET['style']],$sample);
			$result['style'] = $_GET['style'];
			$result['skin'] = $this->designWorkingSkin;

			foreach($result['images'] as $k=>$item){
				if($item['image']){
					list($item['image_width'], $item['image_height']) = @getimagesize(ROOTPATH.$item['image']);
				}
				$result['images'][$k] = $item;
			}

			echo json_encode($result);
		}
	}

	public function image_upload(){
		$file_path	= $this->template_path();
		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");
	}

	/* 이미지 업로드 */
	public function upload_file(){
		$error		= array('status' => 0,'msg' => '업로드 실패하였습니다.','desc' => '업로드 실패');
		$folder		= "data/tmp/";
		$imgtype	= $_POST['imgtype'];
		$idx		= $_POST['idx'];
		$division	= $_POST['division'];
		$selector	= $_POST['selector'];

		$filename	= 'temp_'.time();//새로운이름으로
		$tmp						= getimagesize($_FILES['Filedata']['tmp_name']);
		$_FILES['Filedata']['type']	= $tmp['mime'];
		$config['upload_path']		= $folder;
		$config['allowed_types']	= 'jpeg|jpg|png|gif';
		$config['file_name']		= $filename;
		if($imgtype == 'file')		$config['allowed_types'] = '*';
		$this->load->library('upload', $config);
		if ( ! $this->upload->do_upload('Filedata')){
			$result		= array('status' => '0','error' => $this->upload->display_errors());
		}else{
			$fileinfo	= $this->upload->data();
			$result		= array('status'	=> '1',
								'division'	=> $division,
								'imgtype'	=> $imgtype,
								'selector'	=> $selector,
								'tmpFile'	=> $folder.$filename.$fileinfo['file_ext'],
								'idx'		=> $idx,
								'width'		=> $tmp[0],
								'height'	=> $tmp[1]);
		}

		echo "[".json_encode($result)."]";
	}

	### 디스플레이 정보 추출 Ajax :: 2015-12-21 lwh
	public function display_info(){
		$display_seq = $_GET['display_seq'];
		if($display_seq){
			$this->load->model('goodsdisplay');
			$res = $this->goodsdisplay->get_display_tab($display_seq);
			$limit_func = check_display_version($res[0]['platform'],array($res[0]['style']=>''));
			$limit_func = json_decode(base64_decode($limit_func[$res[0]['style']]['limit_func']));
			$result = array('cnt'=>count($res),'limit_func'=>$limit_func);
		}else{
			$result = array('cnt'=>0);
		}

		echo json_encode($result);
	}

	/*아이디자인 test로그인 시 레이어창*/
	public function t_id_list(){

		$file_path	= $this->template_path();

		$this->load->model('designmodel');
		$mall_t_list = $this->designmodel->mall_t_id_list();

		if($mall_t_list != '') {
			$p_test = array();
			foreach($mall_t_list as $row) {
				$row['status'] = ($row['status'] == 'hold') ? '미승인' : '승인';
				$row['type'] = ($row['business_seq']) ? '기업' : '개인';
				$p_test[] = $row;
			}
			$this->template->assign(array('mall_i_test' => $p_test));
		} else {
			$not_t_list = "설정된 테스트 계정이 없습니다.";
			$this->template->assign('not_t_list', $not_t_list);
		}

		$this->template->define(array('tpl'=>$file_path));
		$this->template->print_("tpl");

	}
	/*아이디자인 test 레이어창 end*/

	// 카테고리의 디스플레이  상품 디스플레이 데이터로 전환
	public function change_display_params($params, $platform){
		$ret = '';
		if	($params) {
			if	($platform == 'pc') {
				$ret['style']							= $params['list_style'];
				$ret['count_w']							= $params['list_count_w'];
				$ret['count_h']							= $params['list_count_h'];
				$ret['paging_use']						= $params['list_paging_use'];
				$ret['image_size']						= $params['list_image_size'];
				$ret['text_align']						= $params['list_text_align'];
				$ret['image_decorations']				= $params['list_image_decorations'];
				$ret['info_settings']					= $params['list_info_settings'];
				$ret['goods_status']					= explode('|',$params['list_goods_status']);
				$ret['default_sort']					= $params['list_default_sort'];
				$ret['count_w_lattice_b']				= $params['list_count_w_lattice_b'];
				$ret['count_h_lattice_b']				= $params['list_count_h_lattice_b'];
				$ret['count_h_list']					= $params['list_count_h_list'];
				$ret['image_size_lattice_b']			= $params['list_image_size_lattice_b'];
				$ret['image_size_list']					= $params['list_image_size_list'];
				$ret['img_opt_lattice_a']				= $params['img_opt_lattice_a'];
				$ret['img_padding_lattice_a']			= $params['img_padding_lattice_a'];
				$ret['image_decoration_type']			= $params['image_decoration_type'];
				$ret['image_decoration_favorite_key']	= $params['image_decoration_favorite_key'];
				$ret['image_decoration_favorite']		= $params['image_decoration_favorite'];
				$ret['goods_decoration_type']			= $params['goods_decoration_type'];
				$ret['goods_decoration_favorite_key']	= $params['goods_decoration_favorite_key'];
				$ret['goods_decoration_favorite']		= $params['goods_decoration_favorite'];
			}else{
				$ret['m_style']							= $params['m_list_style'];
				$ret['m_count_w']						= $params['m_list_count_w'];
				$ret['m_count_h']						= $params['m_list_count_h'];
				$ret['m_count_r']						= $params['m_list_count_r'];
				$ret['m_paging_use']					= $params['m_list_paging_use'];
				$ret['m_image_size']					= $params['m_list_image_size'];
				$ret['text_align']						= $params['m_list_text_align'];
				$ret['image_decorations']				= $params['m_list_image_decorations'];
				$ret['info_settings']					= $params['m_list_info_settings'];
				$ret['m_goods_status']					= explode('|',$params['m_list_goods_status']);
				$ret['m_default_sort']					= $params['m_list_default_sort'];
				$ret['image_decoration_type']			= $params['m_image_decoration_type'];
				$ret['image_decoration_favorite_key']	= $params['m_image_decoration_favorite_key'];
				$ret['image_decoration_favorite']		= $params['m_image_decoration_favorite'];
				$ret['goods_decoration_type']			= $params['m_goods_decoration_type'];
				$ret['goods_decoration_favorite_key']	= $params['m_goods_decoration_favorite_key'];
				$ret['goods_decoration_favorite']		= $params['m_goods_decoration_favorite'];
				$ret['m_list_use']						= $params['m_list_use'];
				$ret['mobile_h']						= $params['m_list_mobile_h'];
			}
		}
		return $ret;
	}

	//상품디스플레이 자주쓰는 꾸미기 정보
	function favorite_decorations_info(){
		$this->load->model('designmodel');
		$key			= $_POST['key'];
		$type			= $_POST['type'];
		$platform		= $_POST['platform'];
		$ret = $this->designmodel->get_favorite_decorations($type, $platform, $key);

		echo json_encode($ret);
	}
}

/* End of file design.php */
/* Location: ./app/controllers/admin/design.php */