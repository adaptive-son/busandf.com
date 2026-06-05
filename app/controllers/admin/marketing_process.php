<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/admin_base".EXT);

class marketing_process extends admin_base {

	public function __construct()
	{
		parent::__construct();
		$this->load->library('validation');
		$this->load->model('admin/setting');
	}
	### 가입
	public function marketplace()
	{
		/* 관리자 권한 체크 : 시작 */
		$this->load->model('authmodel');
		$auth = $this->authmodel->manager_limit_act('marketplace_act');
		if(!$auth){
			$callback = "";
			openDialogAlert($this->auth_msg,400,140,'parent',$callback);
			exit;
		}
		/* 관리자 권한 체크 : 끝 */

		if( in_array($_POST['navercheckout_use'],array('test','y')) && $_POST['naver_wcs_use']!='y' )
		{
			openDialogAlert("공통인증은 필수 입니다.",400,140,'parent',$callback);
			exit;
		}

		### 네이버 공통인증 설정 저장
		config_save('basic',array('naver_wcs_use'=>$_POST['naver_wcs_use']));

		$config_param['accountId'] = trim($_POST['naver_wcs_accountid']);
		$config_param['checkoutWhitelist'] = array();
		foreach($_POST['checkoutWhitelist'] as $v){
			if(trim($v)){
				$config_param['checkoutWhitelist'][] = $v;
			}
		}
		config_save('naver_wcs',$config_param);

		### 네이버 체크아웃 설정 저장
		$config_param = array();
		$config_param['version'] 	= trim($_POST['navercheckout_ver']);
		$config_param['use'] 		= trim($_POST['navercheckout_use']);
		$config_param['shop_id'] 	= trim($_POST['navercheckout_shop_id']);
		$config_param['certi_key'] 	= trim($_POST['navercheckout_certi_key']);
		$config_param['button_key'] = trim($_POST['navercheckout_button_key']);
		$config_param['except_category_code'] = array();
		foreach($_POST['except_category_code'] as $value){
			$config_param['except_category_code'][] = array('category_code'=>$value);
		}
		$config_param['except_goods'] = array();
		foreach($_POST['except_goods'] as $value){
			$config_param['except_goods'][] = array('goods_seq'=>$value);
		}
		if( $config_param['use'] == 'y' || $config_param['use'] == 'test'){
			if( !$config_param['shop_id'] ){
				openDialogAlert("상점 ID 필수 입니다.",400,140,'parent',$callback);
				exit;
			}
			if( !$config_param['certi_key'] ){
				openDialogAlert("상점 인증키 필수 입니다.",400,140,'parent',$callback);
				exit;
			}
			if( !$config_param['button_key'] ){
				openDialogAlert("버튼키는 필수 입니다.",400,140,'parent',$callback);
				exit;
			}
		}

		# Npay 2.1 사용 설정(상품연동 2.1 / 주문연동 5.0)
		if($_POST['navercheckout_ver'] == "2.1"){

			# Npay 현재 사용 버전
			$old_navercheckout = config_load('navercheckout');
			if(!$old_navercheckout['version'] && in_array($old_navercheckout['use'],array("y","test"))){
				$old_navercheckout_version = "1.0";
			}else{
				$old_navercheckout_version = $old_navercheckout['version'];
			}

			if(in_array($_POST['navercheckout_use'],array("y","test"))){

				# Npay에서 사용될 함수 체크
				$func_chk = function_exists('hash_hmac') ;
				if(!$func_chk){
					return array("result"=>"ERROR","message"=>"<span style=\'color:red;\'>Npay 사용이 불가한 환경입니다.<br />퍼스트몰에 문의해 주세요.</span>");
					exit;
				}

				# 중계서버에 가맹점 세팅 정보 확인
				$npay_chk = $this->npay_use_chk('npay_shop_upgrade',$old_navercheckout_version);

				if($npay_chk['result'] == "ERROR"){
					openDialogAlert($npay_chk['message'],350,160,'parent');
					exit;
				}
				if(!$old_navercheckout['npay_btn_pc_goods']) $config_param['npay_btn_pc_goods']		= 'A-1-2-236×88';
				if(!$old_navercheckout['npay_btn_mobile_goods']) $config_param['npay_btn_mobile_goods']	= 'MA-1-2-290×85';

			}

			# Npay 2.1 사용여부 중계서버에 업데이트
			if($old_navercheckout_version == "2.1" && $_POST['navercheckout_use'] != $old_navercheckout['use']){
				$old_navercheckout['new_useyn'] = $_POST['navercheckout_use'];
				$this->npay_use_chk('npay_status_update',$old_navercheckout_version);
				# firstmall 관리 서버로 전송
				$this->naverpay_firstmall_apply("useyn",$old_navercheckout);
			}

		}

		config_save('navercheckout',$config_param);

		# Npay 2.1 사용 설정 시 네이버페이 전용 문의게시판 생성
		if($_POST['navercheckout_ver'] == "2.1" && $_POST['navercheckout_use'] == "y"){
			$this->load->model("Boardmanager");
			$qna_res	= $this->Boardmanager->set_npay_board_create('naverpay_qna','네이버페이문의');
		}

		# npay 필드 네이버마일리지 설정에서 제외
		$config_param['use']								= "";
		$config_param['version']							= "";
		$config_param['npay_btn_pc_goods']		= "";
		$config_param['npay_btn_mobile_goods']	= "";

		$config_param['naver_mileage_yn']		= $_POST['naver_mileage_yn'];
		$config_param['naver_mileage_api_id'] = $_POST['naver_mileage_api_id'];
		$config_param['naver_mileage_secret']	= $_POST['naver_mileage_secret'];
		if( $_POST['naver_mileage_test']) $config_param['naver_mileage_test']	= $_POST['naver_mileage_test'];

		if( $config_param['naver_mileage_yn'] == 'y' ){
			if( !$_POST['naver_mileage_api_id'] || !$_POST['naver_mileage_secret'] ){
				openDialogAlert("외부인증아이디와 인증키는 필수 입니다.",400,140,'parent',$callback);
				exit;
			}
		}

		### 설정저장
		config_save('naver_mileage',$config_param);

		### 마케팅 네이버 및 다음 파일 생성 사용 여부 저장 :: 2015-12-03 lwh
		$_POST['naver_use'] && config_save('basic',array('naver_use'=>$_POST['naver_use']));
		$_POST['naver_third_use'] && config_save('basic',array('naver_third_use'=>$_POST['naver_third_use']));
		config_save('basic',array('daum_use'=>$_POST['daum_use']));

		### 미사용시 기존 파일삭제 :: 2015-12-09 lwh
		if($_POST['naver_use']=='N'){ # EP 2.0
			$naver_file_path	= ROOTPATH."/ep/naver_all.txt";
			if(is_file($naver_file_path)==true)	unlink($naver_file_path);
			config_save('partner',array('naver_file_time'=>null, 'naver_file_size'=>null));
			config_save('partner',array('naver_update'=>null));
		}
		if($_POST['naver_third_use']=='N'){ # EP 3.0
			$naver_file_path	= ROOTPATH."/ep/naver_third_all.tsv";
			if(is_file($naver_file_path)==true)	unlink($naver_file_path);
			config_save('partner',array('naver_third_file_time'=>null, 'naver_third_file_size'=>null));
			config_save('partner',array('naver_third_update'=>null));
		}
		if($_POST['daum_use']=='N'){
			$daum_file_path	= ROOTPATH."/ep/daum_all.txt";
			if(is_file($daum_file_path)==true)	unlink($daum_file_path);
			config_save('partner',array('daum_file_time'=>null, 'daum_file_size'=>null));
			config_save('partner',array('daum_update'=>null));

			$review_file_path	= ROOTPATH."/ep/review_all.txt";
			if(is_file($review_file_path)==true)unlink($review_file_path);
			config_save('partner',array('daum_review_file_time'=>null, 'daum_review_file_size'=>null));
			config_save('partner',array('daum_review_update'=>null));
		}

		### 전달이미지 설정 lwh 2014-02-28
		$config_image['daumImage']	= $_POST['daumImage'];
		$config_image['naverImage']	= $_POST['naverImage'];
		config_save('marketing_image',$config_image);

		### 입점마케팅 전달 데이터 통합 설정 - 입점마케팅 상품명,카드무이자할부 leewh 2015-01-29
		### 배송데이터 추가 :: 2017-02-22 lwh
		$config_feed = array();
		$config_feed['goods_name'] = ($_POST['feed_goods_name'])? $_POST['feed_goods_name'] : '';
		$config_feed['cfg_card_free']	= ($_POST['cfg_card_free'])? $_POST['cfg_card_free'] : '';
		$config_feed['brand_kind']		= ($_POST['feed_brand_kind'])? $_POST['feed_brand_kind'] : 'brand';
		$config_feed['feed_pay_type']	= ($_POST['feed_pay_type'])	? $_POST['feed_pay_type']	: '';
		$config_feed['feed_std_fixed']	= ($_POST['feed_std_fixed'])? $_POST['feed_std_fixed']	: '';
		$config_feed['feed_add_txt']	= ($_POST['feed_add_txt'])	? $_POST['feed_add_txt']	: '';
		config_save('marketing_feed',$config_feed);

		### 입점마케팅 상품 추가할인
		$config_sale = array();
		$config_sale['member'] = ($_POST['marketing_sale_member']=="Y") ? "Y" : "N";
		$config_sale['referer'] = ($_POST['marketing_sale_referer']=="Y") ? "Y" : "N";
		$config_sale['coupon'] = ($_POST['marketing_sale_coupon']=="Y") ? "Y" : "N";
		$config_sale['mobile'] = ($_POST['marketing_sale_mobile']=="Y") ? "Y" : "N";
		$config_sale['member_sale_type'] = ($_POST['member_sale_type']=="1") ? "1" : "0";
		config_save('marketing_sale',$config_sale);

		###
		$callback = "parent.document.location.reload();";
		openDialogAlert("설정이 저장 되었습니다.",400,140,'parent',$callback);
	}

	public function login()
	{

		$this->load->model('marketingAdminModel');

		$vcode  = $_POST['vcode'];
		$id  = $_POST['id'];
		$pw  = $_POST['pw'];

		$out = $this->marketingAdminModel->get_id_pw();
		$md5_str = md5($id.$pw);
		if($out != $md5_str){
			openDialogAlert("로그인 실패",400,140,'parent');
			exit;
		}

		$this->marketingAdminModel->set_session_login($vcode);

		if($vcode == 'navercheckout'){
			pageRedirect("/main/index", "", "parent");
		}else{
			pageRedirect("/admin/marketing/marketplace_url", "", "parent");
		}
	}


	### 다음쇼핑하우 입점신청
	public function marketplace_daumshopping_process(){

		$this->load->helper('readurl');

		// 로고 업로드
		list($daumshopping_logo1,$daumshopping_logo2) = $this->setting->upload_daumshopping_logo();
		config_save('system',array('daumshopping_logo1'=>$daumshopping_logo1));
		config_save('system',array('daumshopping_logo2'=>$daumshopping_logo2));

		$params = $_POST;
		$params['regip']					= $_SERVER['REMOTE_ADDR'];
		$params['url']						= "http://".$this->config_system['domain'];
		$params['shopSno']					= $this->config_system['shopSno'];
		$params['logoimg1']	= "http://".$this->config_system['domain'].$daumshopping_logo1;
		$params['logoimg2']	= "http://".$this->config_system['domain'].$daumshopping_logo2;

		unset($_FILES);		// _FILES 목록도 넘겨서 unset 2018-05-31
		$result = readurl("http://interface.firstmall.kr/firstmall_plus/request.php?cmd=daumshopping_apply_process",$params);
		$result = unserialize($result);

		if($result['code']=='succ'){
			$callback = "parent.document.location.replace('/admin/marketing/marketplace_url')";
			openDialogAlert($result['msg'],400,140,'parent',$callback);
			exit;
		}else{
			if($result['msg']){
				openDialogAlert($result['msg'],400,140,'parent',$result['callbackScript']);
				exit;
			}else{
				openDialogAlert("알수없는 통신 장애입니다.<br />가비아 퍼스트몰 고객센터로 문의해주세요",400,150,'parent',$result['callbackScript']);
				exit;
			}
		}

	}

	## 네이버페이 버튼 노출 설정 저장 @2016-01-29
	public function npay_btn_style(){

		if($_POST['style_code']){

			### 네이버 공통인증 설정 저장
			$code		= explode("-",$_POST['style_code']);
			$style_text = $code[0]."-".$code[1]."-".$code[2]."타입 (사이즈: ".$code[3].")";
			$size		= explode("×",$code[3]);

			$npay_btn["npay_btn_".$_POST['mode']]	= $_POST['style_code'];

			config_save('navercheckout',$npay_btn);

			$callback = 'parent.lay_npay_close("'.$_POST['mode'].'","'.$style_text.'","'.$size[1].'");';
			openDialogAlert("저장 되었습니다.",400,150,'parent',$callback);
			exit;

		}else{

			openDialogAlert("선택된 버튼 스타일이 없습니다.",150,130,'parent');
			exit;

		}

	}

	# 중계서버에 설정된 가맹점 정보 체크 및 사용여부 업데이트
	public function npay_use_chk($mode,$old_navercheckout_version){

		$targetUrl	= "https://npayapi.firstmall.kr/npay/npay_status_check.php";

		$mallid		= ($_POST['naverpay_mall_id'])? $_POST['naverpay_mall_id'] : $_POST['navercheckout_shop_id'];

		$params		= array("mode"		=> $mode,
						"shopSno"		=> $this->config_system['shopSno'],
						"mallid"		=> $mallid,
						"npay_status"	=> $_POST['navercheckout_use']);

		if($mode == "npay_shop_upgrade"){

			# 현재 사용중인 버전이 1.0 이면 업그레이드 신청
			if($old_navercheckout_version == "1.0"){
				$gubun		= "upgrade";
				$status		= "apply";
			# 현재 사용중인 버전이 없다면. 신규 등록
			}elseif(!trim($old_navercheckout_version)){
				$gubun		= "new";
				$status		= "complete";
			}


			$config_basic	= config_load("basic");
			$params_sub		= array("mode"		=> $mode,
								"userid"		=> $this->config_system['service']['cid'],
								"domain"		=> $this->config_system['domain'],
								"subDomain"		=> $this->config_system['subDomain'],
								"companyname"	=> $config_basic['shopName'],
								"applyid"		=> $this->managerInfo['manager_id'],
								"applyname"		=> $this->managerInfo['mname'],
								"gubun"			=> $gubun,
								"status"		=> $status,
								"server_ip"		=> $_SERVER['SERVER_ADDR']
							);
			$params = array_merge($params,$params_sub);
		}

		$ci = curl_init();
		curl_setopt($ci, CURLOPT_SSL_VERIFYPEER, FALSE);
		curl_setopt($ci, CURLOPT_SSL_VERIFYHOST, FALSE);
		curl_setopt($ci, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($ci, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
		curl_setopt($ci, CURLOPT_URL, $targetUrl);
		curl_setopt($ci, CURLOPT_POST, TRUE);
		curl_setopt($ci, CURLOPT_TIMEOUT, 10);
		curl_setopt($ci, CURLOPT_POSTFIELDS, $params);

		// 주문 등록 후 결과값 확인
		$response = curl_exec($ci);

		if($response == false){
			$err = 'Curl error '. curl_error($ci);
			return $err;
			exit;
		}
		curl_close($ci);

		if($response == "E0001"){

			$result		= "ERROR";
			$message	= "Npay 사용 가능한 상태가 아닙니다.<br />퍼스트몰에 문의해 주세요.";

		}elseif($response == "E0002"){

			$result		= "ERROR";
			$message	= "동일한 가맹점 ID가 이미 존재 합니다.<br />퍼스트몰에 문의해 주세요.";

		}else{

			if($gubun == "new"){
				# firstmall 관리 서버로 전송
				$params['status']			= "9";
				$params['naverpay_mall_id'] = $params['mallid'];
				$this->naverpay_firstmall_apply('new',$params);
			}

			$result		= "SUCCESS";
			$message	= "";
		}

		return array("result"=>$result,"message"=>$message);

	}

	# 네이버페이 2.0 업그레이드 신청
	public function naverpay_upgrade(){

		# Npay에서 사용될 함수 체크
		$func_chk = function_exists('hash_hmac') ;
		if(!$func_chk){
			openDialogAlert("<span style=\'color:red;\'>Npay 사용이 불가한 환경입니다.<br />퍼스트몰에 문의 주세요.</span>",350,160,'parent');
			exit;
		}

		if(!trim($_POST['naverpay_mall_id'])){
			openDialogAlert("페이가맹점ID를 입력해 주세요.",350,150,'parent');
			exit;
		}
		if(!trim($_POST['naverpay_email'][0]) | !trim($_POST['naverpay_email'][1])){
			openDialogAlert("이메일주소를 입력해 주세요.",350,150,'parent');
			exit;
		}
		if(!trim($_POST['naverpay_user_phone'])){
			openDialogAlert("휴대폰번호를 입력해 주세요.",350,150,'parent');
			exit;
		}

		$config_basic							= config_load("basic");
		$navercheckout_tmp = $navercheckout = array();

		$navercheckout['naverpay_mall_id']		= $_POST['naverpay_mall_id'];
		$navercheckout['naverpay_user_email']	= implode("@",$_POST['naverpay_email']);
		$navercheckout['naverpay_user_phone']	= $_POST['naverpay_user_phone'];

		$navercheckout_tmp						= $navercheckout;
		config_save('navercheckout_tmp',$navercheckout_tmp);	//위치변경하지말것

		config_save('navercheckout',array("use"=>"test"));	//업그레이드 신청시 현재 사용여부는 "테스트"로 

		$navercheckout['userid']				= $this->config_system['service']['cid'];
		$navercheckout['shopSno']				= $this->config_system['shopSno'];
		$navercheckout['domain']				= $this->config_system['domain'];
		$navercheckout['subDomain']				= $this->config_system['subDomain'];
		$navercheckout['gubun']					= "upgrade";
		$navercheckout['companyname']			= $config_basic['shopName'];
		$navercheckout['applyid']				= $this->managerInfo['manager_id'];
		$navercheckout['applyname']				= $this->managerInfo['manager_id'];
		$navercheckout['npay_status']			= "n";
		$navercheckout['returnUrl']				= $_SERVER['HTTP_HOST'];

		# firstmall 관리 서버로 전송
		$this->naverpay_firstmall_apply("upgrade",$navercheckout);

		# 중계서버로 전송
		$this->npay_use_chk("npay_shop_upgrade","1.0");

	}

	# firstmall 관리 서버로 전송
	public function naverpay_firstmall_apply($mode,$navercheckout){

		$target_url = "https://firstmall.kr/naverAPI/npay_apply.php";
		
		if($mode == "new"){
			echo "<iframe name='actionframe2' ></iframe>";
			echo "<form name='upgrade' method='post' target='actionframe2' action='".$target_url."'>";
		}else{
			echo "<form name='upgrade' method='post' action='".$target_url."'>";
		}
		echo "<input type='hidden' name='mode' value='".$mode."'>";

		foreach($navercheckout as $key=>$val){
			echo "<input type='hidden' name='".$key."' value='".$val."'>";
		}
		echo "</form>";
		echo "<script type='text/javascript'>";
		echo " upgrade.submit(); ";
		echo "</script>";
	}

	# 네이버페이 2.0 업그레이드 신청 결과(firstmall에서 신청처리 후 호출됨)
	public function naverpay_upgrade_result(){

		$callback = '';

		# 임시저장한 네이버페이 업그레이드 신청 정보 불러오기
		$navercheckout_tmp = config_load('navercheckout_tmp');
		foreach($navercheckout_tmp as $key=>$val){
			$navercheckout[$key]		= $val;
			$navercheckout_tmp[$key]	= "";
		}
		if($_GET['res_code']){

			if($_GET['res_code'] == "E0000"){

				# 네이버페이 업그레이드 신청 정보 저장
				$navercheckout['version']				= '2.1';
				$navercheckout['use']					= 'test';
				$navercheckout['npay_btn_pc_goods']		= 'A-1-2-236×88';
				$navercheckout['npay_btn_mobile_goods']	= 'MA-1-2-290×85';
				config_save('navercheckout',$navercheckout);

				$msg		= "네이버페이 업그레이드 신청 되었습니다.";
				$callback	= 'parent.location.reload()';

			}elseif($_GET['res_code'] == "E0001"){

				$navercheckout['version']				= '2.1';
				$navercheckout['use']					= 'test';
				$navercheckout['npay_btn_pc_goods']		= 'A-1-2-236×88';
				$navercheckout['npay_btn_mobile_goods']	= 'MA-1-2-290×85';
				# 네이버페이 업그레이드 신청 정보 저장
				config_save('navercheckout',$navercheckout);

				$msg		= "이미 네이버페이 업그레이드 신청되었습니다.";
				$callback	= 'parent.location.reload()';

			}elseif($_GET['res_code'] == "E0002"){

				$msg		= "네이버페이 업그레이드 신청서 저장 오류";
			}

		}else{

			$msg = "일시적 장애입니다. 신청버튼을 다시 눌러주세요";

		}

		# 임시저장한 네이버페이 업그레이드 신청 정보 삭제
		config_save('navercheckout_tmp',$navercheckout_tmp);

		openDialogAlert($msg,400,150,'parent',$callback);
	}

}