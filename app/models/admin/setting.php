<?php
class Setting extends CI_Model {

	/* pg사 선택정보 저장 */
	public function set_pg_company(){
		config_save('system',array('pgCompany'=>$_POST['pgCompany']));

		/* 주요행위 기록 */
		$this->load->model('managermodel');
		$this->managermodel->insert_action_history($this->managerInfo['manager_seq'],'pg_setting');
	}

	/* pg사 에스크로마크 업로드 */
	public function upload_escrow_mark(){
		$pgCompany = $_POST['pgCompany'];

		$escrowMarkPath = ROOTPATH."data/icon/escrow_mark/";

		if($_POST['newEscrowMark']){
			$filePath = ROOTPATH.$_POST['newEscrowMark'];

			if(file_exists($filePath)){
				$tmp = explode('.',$_POST['newEscrowMark']);
				$fileExt = $tmp[count($tmp)-1];
				$fileName = $pgCompany.".".$fileExt;
				if(copy($filePath,$escrowMarkPath.$fileName)){
					@chmod($escrowMarkPath.$fileName,0777);
					config_save($pgCompany,array('escrowMark'=>$fileName));
				}
			}
		}

		if($_POST['newEscrowMarkMobile']){
			$filePath = ROOTPATH.$_POST['newEscrowMarkMobile'];

			if(file_exists($filePath)){
				$tmp = explode('.',$_POST['newEscrowMarkMobile']);
				$fileExt = $tmp[count($tmp)-1];
				$fileName = $pgCompany."_mobile.".$fileExt;
				if(copy($filePath,$escrowMarkPath.$fileName)){
					@chmod($escrowMarkPath.$fileName,0777);
					config_save($pgCompany,array('escrowMarkMobile'=>$fileName));
				}
			}
		}

	}

	/* 파비콘 파일 저장 */
	public function upload_favicon()
	{
		if($_FILES['faviconFile']['tmp_name']){
			$this->load->model('usedmodel');
			$data_used = $this->usedmodel->used_limit_check();
			if( $data_used['type'] ){
				if($favicon){
					@unlink($_SERVER['DOCUMENT_ROOT'].$favicon);
					$favicon = "";
				}
				$config['upload_path'] = './data/icon/favicon';
				$config['max_size']	= $this->config_system['uploadLimit'];
				$config['file_name'] = 'favicon'.time().".ico";
				$config['allowed_types'] = 'ico';
				$this->load->library('upload', $config);
				if ( ! $this->upload->do_upload('faviconFile'))
				{
					$error = $this->upload->display_errors();
					openDialogAlert($error,400,140,'parent');
					exit;
				}
				$uploadData = $this->upload->data();
				$favicon = str_replace($_SERVER['DOCUMENT_ROOT'],'',$uploadData['file_path']).$uploadData['raw_name'].".ico";
			}else{
				openDialogAlert($data_used['msg'],400,140,'parent','');
			}
		}
		return $favicon;
	}

	/* 아이콘 저장 :: 2016-01-04 lwh */
	public function upload_book_icon($iconType='iphoneicon')
	{
		/* 기존 정보 호출 */
		$this->load->model('usedmodel');
		$data_used = $this->usedmodel->used_limit_check();
		$data	= config_load('system', $iconType);
		$icon	= ($data[$iconType]) ? $data[$iconType] : '';
		if($_FILES[$iconType]['tmp_name']){
			$tmp_file		= explode('.',$_FILES[$iconType]['name']);
			$ori_filename	= $tmp_file[0];
			$ori_fileext	= $tmp_file[1];
			if( $data_used['type'] ){
				if($icon){
					@unlink($_SERVER['DOCUMENT_ROOT'].$icon);
					$icon = "";
				}
				$config['upload_path'] = './data/icon/favicon';
				$config['max_size']	= $this->config_system['uploadLimit'];
				$config['file_name'] = 'm_icon'.time().'.'.$ori_fileext;
				$config['allowed_types'] = "jpeg|jpg|gif|png|ico";
				$this->load->library('upload', $config);
				if ( ! $this->upload->do_upload($iconType))
				{
					$error = $this->upload->display_errors();
					openDialogAlert($error,400,140,'parent');
					exit;
				}
				$uploadData = $this->upload->data();
				$icon = str_replace($_SERVER['DOCUMENT_ROOT'],'',$uploadData['file_path']).$uploadData['raw_name'].'.'.$ori_fileext;
			}else{
				openDialogAlert($data_used['msg'],400,140,'parent','');
				exit;
			}
		}
		return $icon;
	}

	/* snslogo 파일 저장 */
	public function upload_snslogo()
	{
		/* 기존 설정정보 로드*/
		$data = config_load('system', 'snslogo');
		$snslogo = $data['snslogo'];
		if($_FILES['snslogoFile']['tmp_name']){
			$this->load->model('usedmodel');
			$data_used = $this->usedmodel->used_limit_check();
			if( $data_used['type'] ){
				if($snslogo){
					unlink($_SERVER['DOCUMENT_ROOT'].$snslogo);
					$snslogo = "";
				}
				$config['upload_path'] = './data/icon/favicon';
				$config['max_size']	= $this->config_system['uploadLimit'];
				$tmp = getimagesize($_FILES['snslogoFile']['tmp_name']);
				if( $tmp[0] < 200 && $tmp[1] < 200 ){
					$msg = '가로 또는 세로 사이즈가 200 이상이어야 합니다.';
					openDialogAlert($msg,400,140,'parent');
					exit;
				}
				$_FILES['snslogoFile']['type'] = $tmp['mime'];

				$file_ext		= end(explode('.', $_FILES['snslogoFile']['name']));//확장자추출
				$file_name	= 'snslogo.'.$file_ext;//'.str_replace(" ", "", (substr(microtime(), 2, 6))).'
				$file_name	= str_replace("\'", "", $file_name); 	// ' " 제거
				$file_name	= str_replace("\"", "", $file_name); 	// ' " 제거
				$config['file_name'] = $file_name;
				$config['allowed_types'] = '*';
				$this->load->library('upload', $config);
				if ( ! $this->upload->do_upload('snslogoFile'))
				{
					$error = $this->upload->display_errors();
					openDialogAlert($error,400,100,'parent');
					exit;
				}
				$uploadData = $this->upload->data();
				$snslogo = str_replace($_SERVER['DOCUMENT_ROOT'],'',$uploadData['file_path']).$uploadData['raw_name'].$uploadData['file_ext'];
			}else{
				openDialogAlert($data_used['msg'],400,140,'parent','');
			}
		}
		return $snslogo;
	}

	/* kcp 결제창 로고 체크 */
	public function chk_kcp_paylog(){
		if($_POST['kcp_logo_val_img']){
			$filePath	= ROOTPATH.$_POST['kcp_logo_val_img'];
			$size		= getImageSize($filePath);
			if		($size[0] > 150){
				return 'width_over';
			}elseif	($size[1] > 50){
				return 'height_over';
			}
		}

		return null;
	}

	/* kcp 결제창 로고 업로드 */
	public function upload_kcp_logo(){
		$pgCompany = $_POST['pgCompany'];

		$kcp_logo_path = ROOTPATH."data/icon/manager/";

		if($_POST['kcp_logo_val_img']){
			$filePath	= ROOTPATH.$_POST['kcp_logo_val_img'];
			if(file_exists($filePath)){
				$tmp = explode('.',$_POST['kcp_logo_val_img']);
				$fileExt = $tmp[count($tmp)-1];
				$fileName = $pgCompany."_paylogo_".date('YmdHis').".".$fileExt;
				if(copy($filePath,$kcp_logo_path.$fileName)){
					@chmod($kcp_logo_path.$fileName,0777);
					config_save('kcp',array('kcp_logo_val_img'=>$kcp_logo_path.$fileName));
					config_save('kcp',array('kcp_logo_img_filename'=>$_POST['kcp_logo_img_filename']));
				}
			}
		}
	}

	/*기본설정 저장*/
	public function basic($icon){
		foreach($_POST as $k => $data){
			if( ! is_array($data) ){
				$_POST[$k] = str_replace(array("'","\""),array("&apos;","&quot;"),$data);;
			}
		}
		$_POST['shopBranch'] = serialize($_POST['shopBranch']);
		$_POST['businessLicense'] = implode('-',$_POST['businessLicense']);

		if( isset($_POST['companyPhone']))$_POST['companyPhone'] = implode('-',$_POST['companyPhone']) != '--' ? implode('-',$_POST['companyPhone']) : '';
		if($_POST['area_number']) {
			$_POST['companyPhone'] = $_POST['area_number'].'-'.$_POST['companyPhone'];
		}
		if( isset($_POST['companyFax'])) $_POST['companyFax'] = implode('-',$_POST['companyFax']) != '--' ? implode('-',$_POST['companyFax']) : '';

		$_POST['companyZipcode'] = implode('-',$_POST['companyZipcode']);
		if($icon['favicon'])	config_save('system',array('favicon'=>$icon['favicon']));
		if($icon['iphoneicon']) config_save('system',array('iphoneicon'=>$icon['iphoneicon']));
		if($icon['androidicon'])config_save('system',array('androidicon'=>$icon['androidicon']));
		if($icon['signatureicon'])config_save('system',array('signatureicon'=>$icon['signatureicon']));
		config_save('system',array('domain'=>$_POST['domain']));
		config_save('basic',array('shopName'=>$_POST['shopName']));
		config_save('basic',array('shopBranch'=> $_POST['shopBranch'] ));
		config_save('basic',array('shopTitleTag'=>$_POST['shopTitleTag']));
		config_save('basic',array('shopGoodsTitleTag'=>$_POST['shopGoodsTitleTag']));
		config_save('basic',array('shopCategoryTitleTag'=>$_POST['shopCategoryTitleTag']));
		config_save('basic',array('metaTagUse'=>$_POST['metaTagUse']));
		config_save('basic',array('companyName'=>$_POST['companyName']));
		config_save('basic',array('businessConditions'=>$_POST['businessConditions']));
		config_save('basic',array('businessLine'=>$_POST['businessLine']));
		config_save('basic',array('businessLicense'=>$_POST['businessLicense']));
		config_save('basic',array('mailsellingLicense'=>$_POST['mailsellingLicense']));
		config_save('basic',array('ceo'=>$_POST['ceo']));
		config_save('basic',array('companyPhone'=>$_POST['companyPhone']));
		config_save('basic',array('companyFax'=>$_POST['companyFax']));
		config_save('basic',array('companyEmail'=>$_POST['companyEmail']));
		config_save('basic',array('partnershipEmail'=>$_POST['partnershipEmail']));
		config_save('basic',array('companyZipcode'=>$_POST['companyZipcode']));
		config_save('basic',array('companyAddress_type'=>$_POST['companyAddress_type']));
		config_save('basic',array('companyAddress'=>$_POST['companyAddress']));
		config_save('basic',array('companyAddress_street'=>$_POST['companyAddress_street']));
		config_save('basic',array('companyAddressDetail'=>$_POST['companyAddressDetail']));

		//개인정보 관련 문구추가 @2016-09-06 ysm
		config_save('basic',array('member_info_manager'=>$_POST['member_info_manager']));
		config_save('basic',array('member_info_part'=>$_POST['member_info_part']));
		config_save('basic',array('member_info_rank'=>$_POST['member_info_rank']));
		config_save('basic',array('member_info_tel'=>$_POST['member_info_tel']));
		config_save('basic',array('member_info_email'=>$_POST['member_info_email']));

		config_save('basic',array('useestimate'=>$_POST['useestimate']));
		config_save('basic',array('usetradeinfo'=>$_POST['usetradeinfo']));
		//2016-05-03 jhr 네이버맵키 API변경
		if($_POST['naverMapKey']) config_save('basic',array('naverMapKey'=>$_POST['naverMapKey']));
		config_save('basic',array('map_client_zoom'=>$_POST['map_client_zoom']));
		if	($_POST['naverMapKey'] == 'API')
			config_save('basic',array('mapKey'=>$_POST['mapKey']));
		else{
			config_save('basic',array('map_client_id'=>$_POST['map_client_id']));
			config_save('basic',array('map_client_secret'=>$_POST['map_client_secret']));
		}
	}

	/* SNS마케팅 저장*/
	public function snsconf($snslogo){
		config_save('system',array('snslogo'=>$snslogo));
	}

	/*
	 * PG.결제사 미사용 설정 저장
	 */
	public function notPg(){
		config_save('system',array('not_use_pg'=>'y'));
	}

	/* kcp설정 저장 */
	public function kcp(){
		if( $_POST['not_use_pg'] == 'y' ) config_save('system',array('not_use_pg'=>'y'));
		else config_save('system',array('not_use_pg'=>'n'));

		config_save('kcp',array('mallCode'=>$_POST['mallCode']));
		config_save('kcp',array('merchantKey'=>$_POST['merchantKey']));
		config_save('kcp',array('payment'=>$_POST['payment']));
		config_save('kcp',array('interestTerms'=>$_POST['interestTerms']));
		config_save('kcp',array('nonInterestTerms'=>$_POST['nonInterestTerms']));
		config_save('kcp',array('pcCardCompanyCode'=>$_POST['pcCardCompanyCode']));
		config_save('kcp',array('pcCardCompanyTerms'=>$_POST['pcCardCompanyTerms']));
		config_save('kcp',array('escrow'=>$_POST['escrow']));
		config_save('kcp',array('escrowAccountLimit'=>$_POST['escrowAccountLimit']));
		config_save('kcp',array('escrowVirtualLimit'=>$_POST['escrowVirtualLimit']));
		config_save('kcp',array('cashReceipts'=>$_POST['cashReceipts']));
		config_save('kcp',array('mobilePayment'=>$_POST['mobilePayment']));
		config_save('kcp',array('mobileInterestTerms'=>$_POST['mobileInterestTerms']));
		config_save('kcp',array('mobileNonInterestTerms'=>$_POST['mobileNonInterestTerms']));
		config_save('kcp',array('mobileCardCompanyCode'=>$_POST['mobileCardCompanyCode']));
		config_save('kcp',array('mobileCardCompanyTerms'=>$_POST['mobileCardCompanyTerms']));
		config_save('kcp',array('mobileEscrow'=>$_POST['mobileEscrow']));
		config_save('kcp',array('mobileEscrowAccountLimit'=>$_POST['mobileEscrowAccountLimit']));
		config_save('kcp',array('mobileEscrowVirtualLimit'=>$_POST['mobileEscrowVirtualLimit']));
		config_save('kcp',array('mobileCashReceipts'=>$_POST['mobileCashReceipts']));
		config_save('kcp',array('kcp_skin_color'=>$_POST['kcp_skin_color']));
		config_save('kcp',array('kcp_logo_type'=>$_POST['kcp_logo_type']));
		config_save('kcp',array('kcp_logo_val_text'=>$_POST['kcp_logo_val_text']));
		config_save('kcp',array('nonActiveXUse'=>$_POST['nonActiveXUse'])); //2017-05-24 jhs 크로스 브라우징 결제 모듈 추가
	}

	/* lg설정 저장 */
	public function lg(){
		if( $_POST['not_use_pg'] == 'y' ) config_save('system',array('not_use_pg'=>'y'));
		else config_save('system',array('not_use_pg'=>'n'));

		config_save('lg',array('mallCode'=>$_POST['mallCode']));
		config_save('lg',array('merchantKey'=>$_POST['merchantKey']));
		config_save('lg',array('payment'=>$_POST['payment']));
		config_save('lg',array('interestTerms'=>$_POST['interestTerms']));
		config_save('lg',array('nonInterestTerms'=>$_POST['nonInterestTerms']));
		config_save('lg',array('pcCardCompanyCode'=>$_POST['pcCardCompanyCode']));
		config_save('lg',array('pcCardCompanyTerms'=>$_POST['pcCardCompanyTerms']));
		config_save('lg',array('escrow'=>$_POST['escrow']));
		config_save('lg',array('escrowAccountLimit'=>$_POST['escrowAccountLimit']));
		config_save('lg',array('escrowVirtualLimit'=>$_POST['escrowVirtualLimit']));
		config_save('lg',array('cashReceipts'=>$_POST['cashReceipts']));
		config_save('lg',array('mobilePayment'=>$_POST['mobilePayment']));
		config_save('lg',array('mobileInterestTerms'=>$_POST['mobileInterestTerms']));
		config_save('lg',array('mobileNonInterestTerms'=>$_POST['mobileNonInterestTerms']));
		config_save('lg',array('mobileCardCompanyCode'=>$_POST['mobileCardCompanyCode']));
		config_save('lg',array('mobileCardCompanyTerms'=>$_POST['mobileCardCompanyTerms']));
		config_save('lg',array('mobileEscrow'=>$_POST['mobileEscrow']));
		config_save('lg',array('mobileEscrowAccountLimit'=>$_POST['mobileEscrowAccountLimit']));
		config_save('lg',array('mobileEscrowVirtualLimit'=>$_POST['mobileEscrowVirtualLimit']));
		config_save('lg',array('mobileCashReceipts'=>$_POST['mobileCashReceipts']));
		config_save('lg',array('nonActiveXUse'=>$_POST['nonActiveXUse'])); //2017-05-24 jhs 크로스 브라우징 결제 모듈 추가

		$this->load->helper('file');
		$mallConfPath = ROOTPATH."pg/lgdacom/conf/mall.conf";
		$mallConfContents = read_file($mallConfPath);
		$mallConfContents = preg_replace("/\n[\t\s]*[a-z0-9_\-]{2,}[\t\s]*=[\t\s]*[0-9a-z]{32}/i","",$mallConfContents);
		if($_POST['mallCode'] && $_POST['merchantKey']){
			$mallConfContents .= "\r\n{$_POST['mallCode']} = {$_POST['merchantKey']}";
		}
		write_file($mallConfPath,$mallConfContents);

	}

	/* kspay설정 저장 */
	public function kspay(){
		if( $_POST['not_use_pg'] == 'y' ) config_save('system',array('not_use_pg'=>'y'));
		else config_save('system',array('not_use_pg'=>'n'));

		config_save('kspay',array('mallId'=>$_POST['mallId']));
		config_save('kspay',array('mallPass'=>$_POST['mallPass']));
		config_save('kspay',array('payment'=>$_POST['payment']));
		config_save('kspay',array('interestTerms'=>$_POST['interestTerms']));
		config_save('kspay',array('nonInterestTerms'=>$_POST['nonInterestTerms']));
		config_save('kspay',array('pcCardCompanyCode'=>$_POST['pcCardCompanyCode']));
		config_save('kspay',array('pcCardCompanyTerms'=>$_POST['pcCardCompanyTerms']));
		config_save('kspay',array('escrow'=>$_POST['escrow']));
		config_save('kspay',array('escrowAccountLimit'=>$_POST['escrowAccountLimit']));
		config_save('kspay',array('escrowVirtualLimit'=>$_POST['escrowVirtualLimit']));
		config_save('kspay',array('cashReceipts'=>$_POST['cashReceipts']));
		config_save('kspay',array('mobilePayment'=>$_POST['mobilePayment']));
		config_save('kspay',array('mobileInterestTerms'=>$_POST['mobileInterestTerms']));
		config_save('kspay',array('mobileNonInterestTerms'=>$_POST['mobileNonInterestTerms']));
		config_save('kspay',array('mobileCardCompanyCode'=>$_POST['mobileCardCompanyCode']));
		config_save('kspay',array('mobileCardCompanyTerms'=>$_POST['mobileCardCompanyTerms']));
		config_save('kspay',array('mobileEscrow'=>$_POST['mobileEscrow']));
		config_save('kspay',array('mobileEscrowAccountLimit'=>$_POST['mobileEscrowAccountLimit']));
		config_save('kspay',array('mobileEscrowVirtualLimit'=>$_POST['mobileEscrowVirtualLimit']));
		config_save('kspay',array('mobileCashReceipts'=>$_POST['mobileCashReceipts']));
	}

	/* 이니시스 키파일 저장 */
	public function upload_inicis_keyfile(){
		/* 키파일 업로드 */
		for($i=0;$i<=1;$i++){
			$arrFile = array('keypass.enc','mcert.pem','mpriv.pem');
			if($i == 0){
				$mollCodeName = "mallCode";
				$arrFileTag = array('keypass','mcert','mpriv');
			}else{
				$mollCodeName = "escrowMallCode";
				$arrFileTag = array('escrowKeypass','escrowMcert','escrowMpriv');
			}
			if(!$_POST[$mollCodeName]) continue;
			$keyUrl = './inicis/key/'.$_POST[$mollCodeName];
			@mkdir($keyUrl);
			@chmod($keyUrl,0707);
			foreach($arrFileTag as $key => $filename){
				if(!$_FILES[$filename]['tmp_name']) continue;
				$destination = $keyUrl .'/'. $arrFile[$key];
				move_uploaded_file($_FILES[$filename]['tmp_name'],$destination );
				config_save('inicis',array($filename=>$destination));
			}
		}
	}

	/* inicis 저장 */
	public function inicis(){
		if( $_POST['not_use_pg'] == 'y' ) config_save('system',array('not_use_pg'=>'y'));
		else config_save('system',array('not_use_pg'=>'n'));

		config_save('inicis',array('mallCode'=>$_POST['mallCode']));
		config_save('inicis',array('merchantKey'=>$_POST['merchantKey']));
		config_save('inicis',array('payment'=>$_POST['payment']));
		config_save('inicis',array('interestTerms'=>$_POST['interestTerms']));
		config_save('inicis',array('nonInterestTerms'=>$_POST['nonInterestTerms']));
		config_save('inicis',array('pcCardCompanyCode'=>$_POST['pcCardCompanyCode']));
		config_save('inicis',array('pcCardCompanyTerms'=>$_POST['pcCardCompanyTerms']));
		config_save('inicis',array('escrowMallCode'=>$_POST['escrowMallCode']));
		config_save('inicis',array('escrowMerchantKey'=>$_POST['escrowMerchantKey']));
		config_save('inicis',array('escrow'=>$_POST['escrow']));
		config_save('inicis',array('escrowAccountLimit'=>$_POST['escrowAccountLimit']));
		config_save('inicis',array('escrowVirtualLimit'=>$_POST['escrowVirtualLimit']));
		config_save('inicis',array('cashReceipts'=>$_POST['cashReceipts']));
		config_save('inicis',array('mobilePayment'=>$_POST['mobilePayment']));
		config_save('inicis',array('mobileInterestTerms'=>$_POST['mobileInterestTerms']));
		config_save('inicis',array('mobileNonInterestTerms'=>$_POST['mobileNonInterestTerms']));
		config_save('inicis',array('mobileCardCompanyCode'=>$_POST['mobileCardCompanyCode']));
		config_save('inicis',array('mobileCardCompanyTerms'=>$_POST['mobileCardCompanyTerms']));
		config_save('inicis',array('mobileEscrow'=>$_POST['mobileEscrow']));
		config_save('inicis',array('mobileEscrowAccountLimit'=>$_POST['mobileEscrowAccountLimit']));
		config_save('inicis',array('mobileEscrowVirtualLimit'=>$_POST['mobileEscrowVirtualLimit']));
		config_save('inicis',array('mobileCashReceipts'=>$_POST['mobileCashReceipts']));
		config_save('inicis',array('nonActiveXUse'=>$_POST['nonActiveXUse'])); //2017-05-24 jhs 크로스 브라우징 결제 모듈 추가
		config_save('inicis',array('signKey'=>$_POST['signKey'])); //2017-08-23 jhs 이니시스 상점키 이중화에 따른 추가 코드 생성
		config_save('inicis',array('escrowSignKey'=>$_POST['escrowSignKey'])); //2017-08-23 jhs 이니시스 상점키 이중화에 따른 추가 코드 생성
	}

	/* allat 저장 */
	public function allat(){
		if( $_POST['not_use_pg'] == 'y' ) config_save('system',array('not_use_pg'=>'y'));
		else config_save('system',array('not_use_pg'=>'n'));

		config_save('allat',array('mallCode'=>$_POST['mallCode']));
		config_save('allat',array('merchantKey'=>$_POST['merchantKey']));
		config_save('allat',array('payment'=>$_POST['payment']));
		config_save('allat',array('nonInterestYn'=>$_POST['nonInterestYn']));
		config_save('allat',array('interestTerms'=>$_POST['interestTerms']));
		config_save('allat',array('escrow'=>$_POST['escrow']));
		config_save('allat',array('escrowAccountLimit'=>$_POST['escrowAccountLimit']));
		config_save('allat',array('escrowVirtualLimit'=>$_POST['escrowVirtualLimit']));
		config_save('allat',array('cashReceipts'=>$_POST['cashReceipts']));
		config_save('allat',array('mobilePayment'=>$_POST['mobilePayment']));
		config_save('allat',array('mobileNonInterestYn'=>$_POST['mobileNonInterestYn']));
		config_save('allat',array('mobileInterestTerms'=>$_POST['mobileInterestTerms']));
		config_save('allat',array('mobileEscrow'=>$_POST['mobileEscrow']));
		config_save('allat',array('mobileEscrowAccountLimit'=>$_POST['mobileEscrowAccountLimit']));
		config_save('allat',array('mobileEscrowVirtualLimit'=>$_POST['mobileEscrowVirtualLimit']));
		config_save('allat',array('mobileCashReceipts'=>$_POST['mobileCashReceipts']));
		config_save('allat',array('nonActiveXUse'=>$_POST['nonActiveXUse'])); //2017-05-24 jhs 크로스 브라우징 결제 모듈 추가
	}

	/* 카카오페이 설정 저장 :: 2015-02-10 lwh */
	public function kakaopay(){

		if( $_POST['not_use_kakao'] == 'y' )
				config_save('system',array('not_use_kakao'=>'y'));
		else	config_save('system',array('not_use_kakao'=>'n'));

		config_save('payment',array('kakaopay'=>'카카오페이'));
		config_save('kakaopay',array('mid'=>$_POST['kakao_mid']));
		config_save('kakaopay',array('merchantEncKey'=>$_POST['kakao_merchantEncKey']));
		config_save('kakaopay',array('merchantHashKey'=>$_POST['kakao_merchantHashKey']));
		config_save('kakaopay',array('merchantKey'=>$_POST['kakao_merchantKey']));
		config_save('kakaopay',array('cancelPwd'=>$_POST['kakao_cancelPwd']));
		config_save('kakaopay',array('payment'=>$_POST['kakaopay_payment']));
		config_save('kakaopay',array('interestTerms'=>$_POST['kakaopay_interestTerms']));
		config_save('kakaopay',array('nonInterestTerms'=>$_POST['kakaopay_nonInterestTerms']));
		config_save('kakaopay',array('CardCompanyCode'=>$_POST['kakaoCardCompanyCode']));
		config_save('kakaopay',array('CardCompanyTerms'=>$_POST['kakaoCardCompanyTerms']));
	}

	/* 다음카카오페이 설정 저장 :: 2017-12-08 lwh */
	public function daumkakaopay(){

		if( $_POST['not_use_daumkakaopay'] == 'y' )
				config_save('system',array('not_use_daumkakaopay'=>'y'));
		else	config_save('system',array('not_use_daumkakaopay'=>'n'));

		config_save('payment',array('daumkakaopay'=>'카카오페이'));
		config_save('daumkakaopay',array('cid'=>$_POST['kakao_cid']));
		config_save('daumkakaopay',array('nonActiveXUse'=>'Y'));
		config_save('daumkakaopay',array('payment_opt'=>$_POST['payment_opt']));
		config_save('daumkakaopay',array('interestTerms'=>$_POST['interestTerms']));
	}

	/* 페이코(payco) 설정저장 2016-07-26 pjm */
	public function payco(){
		if( $_POST['not_use_payco'] == 'y' )
				config_save('system',array('not_use_payco'=>'y'));
		else	config_save('system',array('not_use_payco'=>'n'));

		$params = array(
						'payco_username'		=>$_POST['payco_username'],
						'payco_currency'		=>$_POST['payco_currency'],
						'payco_payment'			=>$_POST['payco_payment'],
						'payco_mobilePayment'	=>$_POST['payco_mobilePayment'],
					);
		config_save('payment',array('payco'=>'페이코'));
		config_save('payco',$params);
	}

	/* 페이팔(paypal) 설정저장 2016-07-26 pjm */
	public function paypal(){
		if( $_POST['not_use_paypal'] == 'y' )
				config_save('system',array('not_use_paypal'=>'y'));
		else	config_save('system',array('not_use_paypal'=>'n'));

		$params = array(
						'paypal_currency'=>$_POST['paypal_currency'],
						'paypal_username'=>$_POST['paypal_username'],
						'paypal_userpasswd'=>$_POST['paypal_userpasswd'],
						'paypal_signature'=>$_POST['paypal_signature'],
					);
		config_save('payment',array('paypal'=>'페이팔'));
		config_save('paypal',$params);
	}

	/* 엑심베이(eximbay) 설정저장 2016-07-26 pjm */
	public function eximbay(){
		if( $_POST['not_use_eximbay'] == 'y' )
				config_save('system',array('not_use_eximbay'=>'y'));
		else	config_save('system',array('not_use_eximbay'=>'n'));

		$params = array(
						'eximbay_mid'						=>$_POST['eximbay_mid'],
						'eximbay_secretkey'					=>$_POST['eximbay_secretkey'],
						'eximbay_payment'					=>$_POST['eximbay_payment'],
						'eximbay_cur'						=>$_POST['eximbay_cur']
					);
		config_save('eximbay',array('eximbay'=>'엑심베이'));
		config_save('eximbay',$params);
	}

	/*
	 * 네이버 페이 설정 저장 2017-06-12 jhs
	 */
	public function naverpay(){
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

	/* bank 저장 */
	public function bank(){
		/* 설정 초기화 */
		config_delete("bank");
		config_save('order',array('bank' => 'n'));

		/* 설정저장 */
		foreach($_POST['bank'] as $key => $bank){
			if(!$_POST['bankUser'][$key]||!$_POST['account'][$key]) continue;
			$account = $_POST['account'][$key];
			$tmp = array(
					'bank'=>$bank,
					'bankUser'=>$_POST['bankUser'][$key],
					'account'=>$account,
					'accountUse'=>$_POST['accountUse'][$key]
			);
			if($key == 0) config_save('order',array('bank' => 'y'));
			config_save('bank',array($key => $tmp));
		}

		/* 주요행위 기록 */
		$this->load->model('managermodel');
		$this->managermodel->insert_action_history($this->managerInfo['manager_seq'],'bank_setting');
	}

	/* bank2 저장 */
	public function bank2(){
		/* 설정 초기화 */
		config_delete("bank_return");

		/* 설정저장 */
		foreach($_POST['bankReturn'] as $key => $bank){
			if(!$_POST['bankUserReturn'][$key]||!$_POST['accountReturn'][$key]) continue;
			$account = $_POST['accountReturn'][$key];
			$tmp = array(
					'bankReturn'=>$bank,
					'bankUserReturn'=>$_POST['bankUserReturn'][$key],
					'accountReturn'=>$account,
					'accountUseReturn'=>$_POST['accountUseReturn'][$key]
			);
			config_save('bank_return',array($key => $tmp));
		}
	}

	/* 보안설정 저장 */
	public function protect(){
		$this->load->model('ssl');

		$setSystemConfig = array();

		switch($_POST['ssl']){
			case "pay":
				$setSystemConfig['ssl_use'] = 1;
				$setSystemConfig['ssl_pay'] = 1;
				$setSystemConfig['ssl_external'] = $_POST['ssl_external']?1:0;
				$setSystemConfig['ssl_ex_domain'] = trim($_POST['ssl_ex_domain']);
				$setSystemConfig['ssl_ex_port'] = trim($_POST['ssl_ex_port']);
			break;
			case "free":
				$setSystemConfig['ssl_use'] = 1;
				$setSystemConfig['ssl_pay'] = 0;
			break;
			default:
				$setSystemConfig['ssl_use'] = 0;
				$setSystemConfig['ssl_pay'] = 0;
			break;
		}
		/*
		테스트용 설정
		$setSystemConfig['ssl_kind'] = "Thawte SSL 128bit";
		$setSystemConfig['ssl_status'] = 1;
		$setSystemConfig['ssl_period_start'] = "2012-05-23";
		$setSystemConfig['ssl_period_expire'] = "2012-12-24";
		$setSystemConfig['ssl_port'] = "80";
		$setSystemConfig['ssl_domain'] = "www.lks.firstmall.kr";
		*/
		$setSystemConfig['protectIp'] = implode("\n",$_POST['protectIp']);
		$setSystemConfig['protectMouseRight'] = $_POST['protectMouseRight'];
		$setSystemConfig['protectMouseDragcopy'] = $_POST['protectMouseDragcopy'];

		config_save('system',$setSystemConfig);

	}

	/* 다음쇼핑하우 로고1,2 업로드 */
	public function upload_daumshopping_logo(){

		$data = config_load('system');
		$daumshopping_logo1 = $data['daumshopping_logo1'];
		$daumshopping_logo2 = $data['daumshopping_logo2'];

		$this->load->model('usedmodel');
		$data_used = $this->usedmodel->used_limit_check();
		if( $data_used['type'] ){

			$upload_path = './data/icon/daumshopping';
			if(!is_dir($upload_path)){
				@mkdir($upload_path);
				@chmod($upload_path,0707);
			}

			if($_FILES['logoimg1']['tmp_name']){
				if($daumshopping_logo1){
					@unlink($_SERVER['DOCUMENT_ROOT'].$daumshopping_logo1);
					$daumshopping_logo1 = "";
				}
				$file_ext = end(explode('.', $_FILES['logoimg1']['name']));//확장자추출
				$config['upload_path'] = $upload_path;
				$config['max_size']	= $this->config_system['uploadLimit'];
				$config['file_name'] = 'daumshopping_logo1_'.time().".".$file_ext;
				$config['allowed_types'] = 'gif|jpg|png';
				$this->load->library('upload', $config);
				if ( ! $this->upload->do_upload('logoimg1'))
				{
					$error = $this->upload->display_errors();
					openDialogAlert($error,400,100,'parent');
					exit;
				}
				$uploadData = $this->upload->data();
				$daumshopping_logo1 = str_replace($_SERVER['DOCUMENT_ROOT'],'',$uploadData['file_path']).$uploadData['raw_name'].$uploadData['file_ext'];
			}

			if($_FILES['logoimg2']['tmp_name']){
				if($daumshopping_logo2){
					@unlink($_SERVER['DOCUMENT_ROOT'].$daumshopping_logo2);
					$daumshopping_logo2 = "";
				}
				$file_ext = end(explode('.', $_FILES['logoimg2']['name']));//확장자추출
				$config['upload_path'] = $upload_path;
				$config['max_size']	= $this->config_system['uploadLimit'];
				$config['file_name'] = 'daumshopping_logo2_'.time().".".$file_ext;
				$config['allowed_types'] = 'gif|jpg|png';
				$this->load->library('upload', $config);
				if ( ! $this->upload->do_upload('logoimg2'))
				{
					$error = $this->upload->display_errors();
					openDialogAlert($error,400,100,'parent');
					exit;
				}
				$uploadData = $this->upload->data();
				$daumshopping_logo2 = str_replace($_SERVER['DOCUMENT_ROOT'],'',$uploadData['file_path']).$uploadData['raw_name'].$uploadData['file_ext'];
			}

		}else{
			openDialogAlert($data_used['msg'],400,140,'parent','');
		}

		return array($daumshopping_logo1,$daumshopping_logo2);

	}
	## 기본정보저장
	public function multi_basic_info($icon,$isplusfreenot){
		$this->load->model('adminenvmodel');
		$this->load->model('currencymodel');
		$domain = str_replace('http://','',$_POST['domain']);
		$domain = str_replace('https://','',$domain);
		$domain = str_replace('www.','',$domain);
		$update_params = array(
			'admin_env_name'	=> $_POST['admin_env_name'],
			'domain'					=> $domain,
			'language'				=> $_POST['language'],
			'compare_currency'=> $_POST['compare_currency']
		);

		if( $_POST['basic_currency'] ){
			$update_params['currency'] = $_POST['basic_currency'];
		}

		if($icon['favicon']){
			$update_params['favicon']	= $icon['favicon'];
		}
		$where_params	= array(
			'admin_env_seq'		=> $_POST['admin_env_seq']
		);
		$this->adminenvmodel->update($update_params,$where_params);
		list($arr_currency_amout) = code_load('currency_amout',$_POST['basic_currency']);
		$codes_currency_amout =  $arr_currency_amout['value'];

		foreach($_POST['currency_seq'] as $key => $currency_seq){
			$currency_kind	= $_POST['currency_kind'][$key];
			$currency_amout = 1 / $codes_currency_amout;
			$update_params = array(
				'currency'					=> $currency_kind,
				'currency_amout'			=> $currency_amout,
				'cutting_price'				=> $_POST['cutting_price'][$key],
				'cutting_action'			=> $_POST['cutting_action'][$key],
				'currency_symbol'			=> $_POST['currency_symbol'][$key],
				'currency_symbol_position'	=> $_POST['currency_symbol_position'][$key]
			);
			$where_params	= array(
				'currency_seq'		=> $currency_seq
			);
			$this->currencymodel->update($update_params,$where_params);
		}

		foreach($_POST['currency_exchange_seq'] as $key => $currency_seq){
			$update_params = array(
					'currency_exchange'				=> $_POST['currency_exchange'][$key]
			);
			$where_params	= array(
					'currency_seq'		=> $currency_seq
			);
			$this->currencymodel->update($update_params,$where_params);
		}
	}
	## 추가정보저장
	public function multi_add_info($icon,$isplusfreenot){
		$this->load->model('configsalemodel');
		foreach($_POST as $k => $data){
			if( ! is_array($data) ){
				$_POST[$k] = str_replace(array("'","\""),array("&apos;","&quot;"),$data);;
			}
		}
		$_POST['shopBranch']		= serialize($_POST['shopBranch']);

		## 모바일 혜택 저장
		$this->db->delete('fm_config_sale', array('type' => 'mobile'));
		$mobilesize = count($_POST['mobile_price1']);
		if($mobilesize) {
			for($i=0;$i<$mobilesize;$i++) {
				$price1					= $_POST['mobile_price1'][$i];
				$price2					= $_POST['mobile_price2'][$i];
				$sale_price				= (int) $_POST['mobile_sale_price'][$i];
				$sale_emoney			= (int) $_POST['mobile_sale_emoney'][$i];
				$sale_point				=  (int)  $_POST['mobile_sale_point'][$i];
				$params['type']				= 'mobile';
				$params['price1']			= $price1;
				$params['price2']			= $price2;
				$params['sale_price']		= $sale_price;
				$params['sale_emoney']		= $sale_emoney;

				if($_POST['mobile_reserve_select'][$i]=='year'){
					$reserve_limit = date("Y-m-d", mktime(0,0,0,12, 31, date("Y")+$_POST['mobile_reserve_year'][$i]));//$_POST['mobile_reserve_year'][$i]."-12-31";
				}else if($_POST['mobile_reserve_select'][$i]=='direct'){
					$reserve_limit = date("Y-m-d", mktime(0,0,0,date("m")+$_POST['mobile_reserve_direct'][$i], date("d"), date("Y")));
				}else{
					$reserve_limit = "";
				}
				if($_POST['mobile_point_select'][$i]=='year'){
					$point_limit = date("Y-m-d", mktime(0,0,0,12, 31, date("Y")+$_POST['mobile_point_year'][$i]));//$_POST['mobile_point_year'][$i]."-12-31";
				}else if($_POST['mobile_point_select'][$i]=='direct'){
					$point_limit = date("Y-m-d", mktime(0,0,0,date("m")+$_POST['mobile_point_direct'][$i], date("d"), date("Y")));
				}else{
					$point_limit = "";
				}
				$params['reserve_limit']		= $reserve_limit;
				$params['reserve_select']		= $_POST['mobile_reserve_select'][$i];
				$params['reserve_year']			= $_POST['mobile_reserve_year'][$i];
				$params['reserve_direct']		= $_POST['mobile_reserve_direct'][$i];

				if( $isplusfreenot ) { //무료몰이아닌경우에만 적용
					if($_POST['mobile_point_select'][$i]=='year'){
						$point_limit = date("Y-m-d", mktime(0,0,0,12, 31, date("Y")+$_POST['mobile_point_year'][$i]));//$_POST['mobile_point_year'][$i]."-12-31";
					}else if($_POST['mobile_point_select'][$i]=='direct'){
						$point_limit = date("Y-m-d", mktime(0,0,0,date("m")+$_POST['mobile_point_direct'][$i], date("d"), date("Y")));
					}else{
						$point_limit = "";
					}
					$params['sale_point']		= $sale_point;
					$params['point_limit']		= $point_limit;
					$params['point_select']		= ($_POST['mobile_point_select'][$i])?$_POST['mobile_point_select'][$i]:'';
					$params['point_year']		= ($_POST['mobile_point_year'][$i])?$_POST['mobile_point_year'][$i]:'';
					$params['point_direct']		= ($_POST['mobile_point_direct'][$i])?$_POST['mobile_point_direct'][$i]:'';
				}else{
					$params['sale_point']		= 0;
					$params['point_limit']		= '';
					$params['point_select']		= '';
					$params['point_year']		= '';
					$params['point_direct']		= '';
				}

				$params['regist_date']	= date("Y-m-d H:i:s");
				$params['add']	= "";
				$this->configsalemodel->confsale_write($params);//
			}
		}

		if($icon['iphoneicon']){
			config_save('system',array('iphoneicon'=>$icon['iphoneicon']));
		}
		if($icon['androidicon']){
			config_save('system',array('androidicon'=>$icon['androidicon']));
		}
		config_save('basic',array('shopBranch'=> $_POST['shopBranch'] ));
		config_save('basic',array('metaTagUse'=>$_POST['metaTagUse']));
		## 즐겨찾기 혜택 저장
		config_save("reserve",array('default_reserve_bookmark'=>$_POST['default_reserve_bookmark']));
		config_save("reserve",array('book_reserve_select'=>$_POST['book_reserve_select']));
		config_save("reserve",array('book_reserve_year'=>$_POST['book_reserve_year']));
		config_save("reserve",array('book_reserve_direct'=>$_POST['book_reserve_direct']));
		if( $isplusfreenot ) { //무료몰이아닌경우에만 적용 @2013-01-14
			config_save("reserve",array('default_point_bookmark'=>$_POST['default_point_bookmark']));
			config_save("reserve",array('book_point_select'=>$_POST['book_point_select']));
			config_save("reserve",array('book_point_year'=>$_POST['book_point_year']));
			config_save("reserve",array('book_point_direct'=>$_POST['book_point_direct']));
		}
	}
	## 사업자정보저장
	public function multi_bussiness_info($icon,$isplusfreenot){
		foreach($_POST as $k => $data){
			if( ! is_array($data) ){
				$_POST[$k]	= str_replace(array("'","\""),array("&apos;","&quot;"),$data);;
			}
		}
		$_POST['businessLicense']	= implode('-',$_POST['businessLicense']);
		if( isset($_POST['companyPhone'])){
			$_POST['companyPhone']	= implode('-',$_POST['companyPhone']) != '--' ? implode('-',$_POST['companyPhone']) : '';
		}
		if($_POST['area_number']) {
			$_POST['companyPhone']	= $_POST['area_number'].'-'.$_POST['companyPhone'];
		}
		if( isset($_POST['companyFax'])){
			$_POST['companyFax']	= implode('-',$_POST['companyFax']) != '--' ? implode('-',$_POST['companyFax']) : '';
		}
		if( $_POST['companyZipcode'] ){
			$companyZipcode = implode('-',$_POST['companyZipcode']);
		}
		config_save('basic',array('companyName'=>$_POST['companyName']));
		config_save('basic',array('businessConditions'=>$_POST['businessConditions']));
		config_save('basic',array('businessLine'=>$_POST['businessLine']));
		config_save('basic',array('businessLicense'=>$_POST['businessLicense']));
		config_save('basic',array('mailsellingLicense'=>$_POST['mailsellingLicense']));
		config_save('basic',array('ceo'=>$_POST['ceo']));
		config_save('basic',array('companyPhone'=>$_POST['companyPhone']));
		config_save('basic',array('companyFax'=>$_POST['companyFax']));
		config_save('basic',array('companyEmail'=>$_POST['companyEmail']));
		config_save('basic',array('partnershipEmail'=>$_POST['partnershipEmail']));
		config_save('basic',array('companyZipcode'=>$companyZipcode));
		config_save('basic',array('companyAddress_type'=>$_POST['companyAddress_type']));
		config_save('basic',array('companyAddress'=>$_POST['companyAddress']));
		config_save('basic',array('companyAddress_street'=>$_POST['companyAddress_street']));
		config_save('basic',array('companyAddressDetail'=>$_POST['companyAddressDetail']));

		//개인정보 관련 문구추가 @2016-09-06 ysm
		config_save('basic',array('member_info_manager'=>$_POST['member_info_manager']));
		config_save('basic',array('member_info_part'=>$_POST['member_info_part']));
		config_save('basic',array('member_info_rank'=>$_POST['member_info_rank']));
		config_save('basic',array('member_info_tel'=>$_POST['member_info_tel']));
		config_save('basic',array('member_info_email'=>$_POST['member_info_email']));

		config_save('basic',array('useestimate'=>$_POST['useestimate']));
		config_save('basic',array('usetradeinfo'=>$_POST['usetradeinfo']));
		if($icon['signatureicon']) {
			config_save('system',array('signatureicon'=>$icon['signatureicon']));
		}

		## 본사 미니샵이미지적용
		$this->load->model('providermodel');
		if	($_POST['main_visual']){
			$_POST['main_visual']	= $this->providermodel->upload_minishop_image('base', $_POST['main_visual'], $_POST['org_main_visual']);
		}else{
			if	($_POST['del_main_visual'] == 'y'){
				$this->providermodel->delete_minishop_image($_POST['org_main_visual']);
				$_POST['org_main_visual']	= '';
			}
			$_POST['main_visual']	= $_POST['org_main_visual'];
		}
		$providerinfodata['main_visual']	= $_POST['main_visual'];
		$this->db->update('fm_provider', $providerinfodata, array('provider_seq'=>1));

		## 네이버맵키 API변경
		if($_POST['naverMapKey']) config_save('basic',array('naverMapKey'=>$_POST['naverMapKey']));
		config_save('basic',array('map_client_zoom'=>$_POST['map_client_zoom']));
		if	($_POST['naverMapKey'] == 'API')
			config_save('basic',array('mapKey'=>$_POST['mapKey']));
		else{
			config_save('basic',array('map_client_id'=>$_POST['map_client_id']));
			config_save('basic',array('map_client_secret'=>$_POST['map_client_secret']));
		}
	}
}
?>
