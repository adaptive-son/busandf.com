<?php
/*
* kcp 크로스 브라우징 결제 모듈
* 2017-05-30 jhs create
* 수정될때 아래에 이력을 남겨주세요 (no. 날짜 이니셜 (내용))
* 1. 2017-06-19 jhs (상세 클래스 구현)
*/

if ( ! defined('BASEPATH')) exit('No direct script access allowed');
require_once(APPPATH ."controllers/base/front_base".EXT);

class kcp extends front_base {

	private $pg_param;

	public function __construct() {
		parent::__construct();
		$this->load->helper('order');
		$this->load->helper('shipping');

		$this->load->model('cartmodel');
		$this->load->model('ordermodel');
		$this->load->model('membermodel');
		$this->load->model('couponmodel');
		$this->load->model('goodsmodel');
		$this->load->model('promotionmodel');
		$this->load->model('paymentlog');
	}

	 /*
	 * [결제 인증요청 페이지(STEP2-1)]
	 *
	 */
	public function request()
	{
		session_start();
		//app/order.php function pay에서 전달 해준 데이터
		$this->pg_param = json_decode(base64_decode($_POST["jsonParam"]),true);
		
		$pg = config_load($this->config_system['pgCompany']);
		
		if( $pg['nonInterestTerms'] == 'manual' &&  isset($pg['pcCardCompanyCode']) ){
			foreach($pg['pcCardCompanyCode'] as $key => $code){
				$arr = explode(',',$pg['pcCardCompanyTerms'][$key]);
				$terms = array();
				foreach($arr as $term){
					$terms[] = sprintf('%02d',$term);
				}
				$codes[] = $code . '-' . implode(':',$terms);
			}
			$pg_param['kcp_noint_quota'] = implode(',',$codes);
		}
		$pg_param['quotaopt']  = $pg['interestTerms'];
		/* bin 디렉토리 전까지의 경로를 입력,절대경로 입력 */
		$pg_param['g_conf_home_dir']  = $_SERVER["DOCUMENT_ROOT"]."/pg/kcp/";
		$pg_param['g_conf_log_dir']   = $_SERVER["DOCUMENT_ROOT"]."/pg/kcp/log";          // log 절대경로 입력
		/* 테스트  : testpaygw.kcp.co.kr
		 * 실결제  : paygw.kcp.co.kr */
		$pg_param['g_conf_gw_url']    = $pg['mallCode']=='T0007' ? "testpaygw.kcp.co.kr" : "paygw.kcp.co.kr";
		/* 테스트  : https://pay.kcp.co.kr/plugin/payplus_test.js
		 * 실결제  : https://pay.kcp.co.kr/plugin/payplus.js */
		$pg_param['g_conf_js_url']	  = $pg['mallCode']=='T0007' ? "https://testpay.kcp.co.kr/plugin/payplus_web.jsp" : "https://pay.kcp.co.kr/plugin/payplus_web.jsp";
		/* 테스트 T0000 */
		$pg_param['g_conf_site_cd']   = $pg['mallCode'];
		/* 테스트 3grptw1.zW0GSo4PQdaGvsF__ */
		$pg_param['g_conf_site_key']  = $pg['merchantKey'];
		$pg_param['g_conf_site_name'] = $this->config_basic['shopName'];
		$pg_param['g_conf_log_level'] = "3";           // 변경불가
		$pg_param['g_conf_gw_port']   = "8090";        // 포트번호(변경불가)
		$pg_param['g_wsdl']			  = $pg['mallCode']=='T0007' ? "real_KCPPaymentService.wsdl" : "KCPPaymentService.wsdl";
		
		###
		$pg_param['kcp_logo_type']		= $pg['kcp_logo_type'];
		$pg_param['kcp_skin_color']		= $pg['kcp_skin_color'];
		if		($pg_param['kcp_logo_type'] == 'img' && !is_null($pg['kcp_logo_val_img'])){
			$pg_param['kcp_logo_val_img']	= $pg['kcp_logo_val_img'];
			$pg_param['kcp_logo_img']		= 'http://'.$_SERVER['HTTP_HOST'].str_replace(ROOTPATH, '/', $pg['kcp_logo_val_img']);
		}elseif	($pg_param['kcp_logo_type'] == 'text' && !is_null($pg['kcp_logo_val_text'])){
			$pg_param['g_conf_site_name']	= $pg['kcp_logo_val_text'];
		}
		$pg_param = array_merge($pg_param,$this->pg_param);
		
		###
		$pg_param['comm_free_mny']	= $pg_param['freeprice'];
		$pg_param['comm_tax_mny']	= $pg_param['comm_tax_mny'];
		$pg_param['comm_vat_mny']	= $pg_param['comm_vat_mny'];
		
		$pg_param['goods_name'] = str_replace(array("(",")","<",">","[","]","{","}","-","'","\""), "", $pg_param['goods_name']);
		$pg_param['goods_name'] = preg_replace("/[ #\&\+\-%@=\/\\\:;,\.'\"\^`~\_|\!\?\*$#<>()\[\]\{\}]/i", "", $pg_param['goods_name']);
		
		$orders = $this->ordermodel->get_order($this->pg_param['order_seq']);
		
		## 장바구니 상품정보
		$pg_param['good_info'] = "seq=1" . chr(31) . "ordr_numb=0001".chr(31)."good_name=".$pg_param['goods_name'].chr(31)."good_cntx=1".chr(31)."good_amtx=".$orders['settleprice'];
		
		$payment = str_replace('escrow_','',$pg_param['payment']);
		if($payment != $pg_param['payment']){
			$pg_param['escorw'] = 1;
			$pg_param['payment'] = $payment;
		}
		
		// 주문 무효일자 추출 :: 2015-08-10 lwh
		$order_cfg = ($this->cfg_order) ? $this->cfg_order : config_load('order');
		if($order_cfg['autocancel'] == 'y'){
			$cancelDuration = $order_cfg['cancelDuration'];
		}
		
		// 모바일 일경우 모바일 결제창
		if( $this->_is_mobile_agent)
		{
			if($this->pg_param['mobilenew'] == 'y') $this->pg_open_script();
			echo("<form name='kcp_settle_form' method='post' target='tar_opener' action='../kcp_mobile/auth'>");
			echo("<input type='hidden' name='order_seq' value='".$this->pg_param['order_seq']."' />");
			echo("<input type='hidden' name='goods_name' value='".$this->pg_param['goods_name']."' />");
			echo("<input type='hidden' name='goods_seq' value='".$this->pg_param['goods_seq']."' />");
			echo("<input type='hidden' name='payment' value='".$this->pg_param['payment']."' />");
			echo("<input type='hidden' name='mobilenew' value='".$this->pg_param['mobilenew']."' />");
			echo("<input type='hidden' name='goods_info' value='".$this->pg_param['goods_info']."' />");
			echo("</form>");
			echo("<script>document.kcp_settle_form.submit();</script>");
			exit;
		}
		
		$this->template->assign('cancelDuration',$cancelDuration);
		$this->template->assign($pg_param);
		$this->template->assign(array('data_order'=>$orders));
		$this->template->template_dir = BASEPATH."../order";
		$this->template->compile_dir	= BASEPATH."../_compile/";
		$this->template->define(array('tpl'=>'_kcp_nax.html'));
		$this->template->print_('tpl');

	}

	 /*
	 * [최종결제요청 페이지(STEP2-2)]
	 *
	 */
	public function receive()
	{
		/* ============================================================================== */
		/* =   PAGE : 지불 요청 및 결과 처리 PAGE									   = */
		/* = -------------------------------------------------------------------------- = */
		/* =   연동시 오류가 발생하는 경우 아래의 주소로 접속하셔서 확인하시기 바랍니다.= */
		/* =   접속 주소 : http://testpay.kcp.co.kr/pgsample/FAQ/search_error.jsp	   = */
		/* = -------------------------------------------------------------------------- = */
		/* =   Copyright (c)  2010.02   KCP Inc.   All Rights Reserved.				 = */
		/* ============================================================================== */
		
		
		/* ============================================================================== */
		/* =   환경 설정 파일 Include												   = */
		/* = -------------------------------------------------------------------------- = */
		/* =   ※ 필수																  = */
		/* =   테스트 및 실결제 연동시 site_conf_inc.php파일을 수정하시기 바랍니다.	 = */
		/* = -------------------------------------------------------------------------- = */
		
		$pg = config_load($this->config_system['pgCompany']);
		
		/* bin 디렉토리 전까지의 경로를 입력,절대경로 입력 */
		$g_conf_home_dir  = dirname(__FILE__)."/../../pg/kcp/";
		/* 테스트  : testpaygw.kcp.co.kr
		 * 실결제  : paygw.kcp.co.kr */
		$g_conf_gw_url	= $pg['mallCode']=='T0007' ? "testpaygw.kcp.co.kr" : "paygw.kcp.co.kr";
		/* 테스트  : https://pay.kcp.co.kr/plugin/payplus_test.js
		 * 실결제  : https://pay.kcp.co.kr/plugin/payplus.js */
		$g_conf_js_url	  = $pg['mallCode']=='T0007' ? "https://testpay.kcp.co.kr/plugin/payplus_web.jsp" : "https://pay.kcp.co.kr/plugin/payplus_web.jsp";
		/* 테스트 T0000 */
		$g_conf_site_cd   = $pg['mallCode'];
		/* 테스트 3grptw1.zW0GSo4PQdaGvsF__ */
		$g_conf_site_key  = $pg['merchantKey'];
		$g_conf_site_name = $this->config_basic['shopName'];
		$g_conf_log_level = "3";		   // 변경불가
		$g_conf_gw_port   = "8090";		// 포트번호(변경불가)
		
		require dirname(__FILE__)."/../../pg/kcp/sample/pp_ax_hub_lib.php"; // library [수정불가]
		
		/* = -------------------------------------------------------------------------- = */
		/* =   환경 설정 파일 Include END											   = */
		/* ============================================================================== */
		
		/* ============================================================================== */
		/* =   01. 지불 요청 정보 설정												  = */
		/* = -------------------------------------------------------------------------- = */
		$req_tx		 = $_POST[ "req_tx"		 ]; // 요청 종류
		$tran_cd		= $_POST[ "tran_cd"		]; // 처리 종류
		/* = -------------------------------------------------------------------------- = */
		$cust_ip		= getenv( "REMOTE_ADDR"	); // 요청 IP
		$ordr_idxx	  = $_POST[ "ordr_idxx"	  ]; // 쇼핑몰 주문번호
		$good_name	  = $_POST[ "good_name"	  ]; // 상품명
		$good_mny	   = $_POST[ "good_mny"	   ]; // 결제 총금액
		/* = -------------------------------------------------------------------------- = */
		$tax_flag			= "TG03"; // 복합과세
		$comm_tax_mny		= $_POST[ "comm_tax_mny"	]; // 과세 승인금액
		$comm_free_mny		= $_POST[ "comm_free_mny"	]; // 비과세 승인금액
		$comm_vat_mny		= $_POST[ "comm_vat_mny"	]; // 부가가치세
		/* = -------------------------------------------------------------------------- = */
		$res_cd		 = "";						 // 응답코드
		$res_msg		= "";						 // 응답메시지
		$res_en_msg	 = "";						 // 응답 영문 메세지
		$tno			= $_POST[ "tno"			]; // KCP 거래 고유 번호
		$vcnt_yn		= $_POST[ "vcnt_yn"		]; // 가상계좌 에스크로 사용 유무
		/* = -------------------------------------------------------------------------- = */
		$buyr_name	  = $_POST[ "buyr_name"	  ]; // 주문자명
		$buyr_tel1	  = $_POST[ "buyr_tel1"	  ]; // 주문자 전화번호
		$buyr_tel2	  = $_POST[ "buyr_tel2"	  ]; // 주문자 핸드폰 번호
		$buyr_mail	  = $_POST[ "buyr_mail"	  ]; // 주문자 E-mail 주소
		/* = -------------------------------------------------------------------------- = */
		$mod_type	   = $_POST[ "mod_type"	   ]; // 변경TYPE VALUE 승인취소시 필요
		$mod_desc	   = $_POST[ "mod_desc"	   ]; // 변경사유
		/* = -------------------------------------------------------------------------- = */
		$use_pay_method = $_POST[ "use_pay_method" ]; // 결제 방법
		$bSucc		  = "";						 // 업체 DB 처리 성공 여부
		/* = -------------------------------------------------------------------------- = */
		$app_time	   = "";						 // 승인시간 (모든 결제 수단 공통)
		$total_amount   = 0;						  // 복합결제시 총 거래금액
		$amount		 = "";						 // KCP 실제 거래 금액
		/* = -------------------------------------------------------------------------- = */
		$card_cd		= "";						 // 신용카드 코드
		$card_name	  = "";						 // 신용카드 명
		$app_no		 = "";						 // 신용카드 승인번호
		$noinf		  = "";						 // 신용카드 무이자 여부
		$quota		  = "";						 // 신용카드 할부개월
		/* = -------------------------------------------------------------------------- = */
		$bank_name	  = "";						 // 은행명
		$bank_code	  = "";						  // 은행코드
		/* = -------------------------------------------------------------------------- = */
		$bankname	   = "";						 // 입금할 은행명
		$depositor	  = "";						 // 입금할 계좌 예금주 성명
		$account		= "";						 // 입금할 계좌 번호
		$va_date		= "";						  // 가상계좌 입금마감시간
		/* = -------------------------------------------------------------------------- = */
		$pnt_issue	  = "";						  // 결제 포인트사 코드
		$pt_idno		= "";						 // 결제 및 인증 아이디
		$pnt_amount	 = "";						 // 마일리지액 or 사용금액
		$pnt_app_time   = "";						 // 승인시간
		$pnt_app_no	 = "";						 // 승인번호
		$add_pnt		= "";						 // 발생 포인트
		$use_pnt		= "";						 // 사용가능 포인트
		$rsv_pnt		= "";						 // 총 누적 포인트
		/* = -------------------------------------------------------------------------- = */
		$commid		 = "";						 // 통신사 코드
		$mobile_no	  = "";						 // 휴대폰 코드
		/* = -------------------------------------------------------------------------- = */
		$tk_shop_id		= $_POST[ "tk_shop_id"	 ]; // 가맹점 고객 아이디
		$tk_van_code	= "";						 // 발급사 코드
		$tk_app_no	  = "";						 // 상품권 승인 번호
		/* = -------------------------------------------------------------------------- = */
		$cash_yn		= $_POST[ "cash_yn"		]; // 현금영수증 등록 여부
		$cash_authno	= "";						 // 현금 영수증 승인 번호
		$cash_tr_code   = $_POST[ "cash_tr_code"   ]; // 현금 영수증 발행 구분
		$cash_id_info   = $_POST[ "cash_id_info"   ]; // 현금 영수증 등록 번호
		/* ============================================================================== */
		/* =   01-1. 에스크로 지불 요청 정보 설정									   = */
		/* = -------------------------------------------------------------------------- = */
		$escw_used	  = $_POST[  "escw_used"	 ]; // 에스크로 사용 여부
		$pay_mod		= $_POST[  "pay_mod"	   ]; // 에스크로 결제처리 모드
		$deli_term	  = $_POST[  "deli_term"	 ]; // 배송 소요일
		$bask_cntx	  = $_POST[  "bask_cntx"	 ]; // 장바구니 상품 개수
		$good_info	  = $_POST[  "good_info"	 ]; // 장바구니 상품 상세 정보
		$rcvr_name	  = $_POST[  "rcvr_name"	 ]; // 수취인 이름
		$rcvr_tel1	  = $_POST[  "rcvr_tel1"	 ]; // 수취인 전화번호
		$rcvr_tel2	  = $_POST[  "rcvr_tel2"	 ]; // 수취인 휴대폰번호
		$rcvr_mail	  = $_POST[  "rcvr_mail"	 ]; // 수취인 E-Mail
		$rcvr_zipx	  = $_POST[  "rcvr_zipx"	 ]; // 수취인 우편번호
		$rcvr_add1	  = $_POST[  "rcvr_add1"	 ]; // 수취인 주소
		$rcvr_add2	  = $_POST[  "rcvr_add2"	 ]; // 수취인 상세주소
		$escw_yn		= "";						  // 에스크로 여부
		/* = -------------------------------------------------------------------------- = */
		/* =   01. 지불 요청 정보 설정 END											  = */
		/* ============================================================================== */
		
		/* ============================================================================== */
		/* =   02. 인스턴스 생성 및 초기화(변경 불가)								   = */
		/* = -------------------------------------------------------------------------- = */
		/* =	   결제에 필요한 인스턴스를 생성하고 초기화 합니다.					 = */
		/* = -------------------------------------------------------------------------- = */
		$c_PayPlus = new C_PP_CLI;
		
		$c_PayPlus->mf_clear();
		/* ------------------------------------------------------------------------------ */
		/* =   02. 인스턴스 생성 및 초기화 END											= */
		/* ============================================================================== */
		
		
		/* ============================================================================== */
		/* =   03. 처리 요청 정보 설정												  = */
		/* = -------------------------------------------------------------------------- = */
		/* = -------------------------------------------------------------------------- = */
		/* =   03-1. 승인 요청 정보 설정												= */
		/* = -------------------------------------------------------------------------- = */
		
		if ( $req_tx == "pay" )
		{
			/* 1004원은 실제로 업체에서 결제하셔야 될 원 금액을 넣어주셔야 합니다. 결제금액 유효성 검증 */
			/* $c_PayPlus->mf_set_ordr_data( "ordr_mony",  "1004" );									*/
			
			$c_PayPlus->mf_set_encx_data( $_POST[ "enc_data" ], $_POST[ "enc_info" ] );
		}
		
		/* = -------------------------------------------------------------------------- = */
		/* =   03-2. 취소/매입 요청													 = */
		/* = -------------------------------------------------------------------------- = */
		else if ( $req_tx == "mod" )
		{
			$tran_cd = "00200000";
			
			$c_PayPlus->mf_set_modx_data( "tno",	  $tno	  ); // KCP 원거래 거래번호
			$c_PayPlus->mf_set_modx_data( "mod_type", $mod_type ); // 원거래 변경 요청 종류
			$c_PayPlus->mf_set_modx_data( "mod_ip",   $cust_ip  ); // 변경 요청자 IP
			$c_PayPlus->mf_set_modx_data( "mod_desc", $mod_desc ); // 변경 사유
		}
		/* = -------------------------------------------------------------------------- = */
		/* =   03-3. 에스크로 상태변경 요청											 = */
		/* = -------------------------------------------------------------------------- = */
		else if ($req_tx = "mod_escrow")
		{
			$tran_cd = "00200000";
			
			$c_PayPlus->mf_set_modx_data( "tno",	  $tno	  );						// KCP 원거래 거래번호
			$c_PayPlus->mf_set_modx_data( "mod_type", $mod_type );						// 원거래 변경 요청 종류
			$c_PayPlus->mf_set_modx_data( "mod_ip",   $cust_ip  );						// 변경 요청자 IP
			$c_PayPlus->mf_set_modx_data( "mod_desc", $mod_desc );						// 변경 사유
			
			if ($mod_type == "STE1")													// 상태변경 타입이 [배송요청]인 경우
			{
				$c_PayPlus->mf_set_modx_data( "deli_numb",   $_POST[ "deli_numb" ] );   // 운송장 번호
				$c_PayPlus->mf_set_modx_data( "deli_corp",   $_POST[ "deli_corp" ] );   // 택배 업체명
			}
			else if ($mod_type == "STE2" || $mod_type == "STE4") // 상태변경 타입이 [즉시취소] 또는 [취소]인 계좌이체, 가상계좌의 경우
			{
				if ($vcnt_yn == "Y")
				{
					$c_PayPlus->mf_set_modx_data( "refund_account",   $_POST[ "refund_account" ] );	  // 환불수취계좌번호
					$c_PayPlus->mf_set_modx_data( "refund_nm",		$_POST[ "refund_nm"	  ] );	  // 환불수취계좌주명
					$c_PayPlus->mf_set_modx_data( "bank_code",		$_POST[ "bank_code"	  ] );	  // 환불수취은행코드
				}
			}
		}
		/* = -------------------------------------------------------------------------- = */
		/* =   03-3. 에스크로 상태변경 요청 END										 = */
		/* = -------------------------------------------------------------------------- = */
		
		/* ------------------------------------------------------------------------------ */
		/* =   03.  처리 요청 정보 설정 END  											= */
		/* ============================================================================== */
		
		/* ============================================================================== */
		/* =   04. 실행																 = */
		/* = -------------------------------------------------------------------------- = */
		if ( $tran_cd != "" )
		{
			$c_PayPlus->mf_do_tx( $trace_no, $g_conf_home_dir, $g_conf_site_cd, $g_conf_site_key, $tran_cd, "",
					$g_conf_gw_url, $g_conf_gw_port, "payplus_cli_slib", $ordr_idxx,
					$cust_ip, "3" , 0, 0, $g_conf_key_dir, $g_conf_log_dir);
			
			$res_cd  = $c_PayPlus->m_res_cd;  // 결과 코드
			$res_msg = $c_PayPlus->m_res_msg; // 결과 메시지
			/* $res_en_msg = $c_PayPlus->mf_get_res_data( "res_en_msg" );  // 결과 영문 메세지 */
		}
		else
		{
			$c_PayPlus->m_res_cd  = "9562";
			$c_PayPlus->m_res_msg = "연동 오류|Payplus Plugin이 설치되지 않았거나 tran_cd값이 설정되지 않았습니다.";
		}
		
		/* = -------------------------------------------------------------------------- = */
		/* =   04. 실행 END															 = */
		/* ============================================================================== */
		
		
		/* ============================================================================== */
		/* =   05. 승인 결과 값 추출													= */
		/* = -------------------------------------------------------------------------- = */
		/* =   수정하지 마시기 바랍니다.												= */
		/* = -------------------------------------------------------------------------- = */
		if ( $req_tx == "pay" )
		{
			if( $res_cd == "0000" )
			{
				$tno	   = $c_PayPlus->mf_get_res_data( "tno"	   ); // KCP 거래 고유 번호
				$amount	= $c_PayPlus->mf_get_res_data( "amount"	); // KCP 실제 거래 금액
				$pnt_issue = $c_PayPlus->mf_get_res_data( "pnt_issue" ); // 결제 포인트사 코드
				
				/* = -------------------------------------------------------------------------- = */
				/* =   05-1. 신용카드 승인 결과 처리											= */
				/* = -------------------------------------------------------------------------- = */
				if ( $use_pay_method == "100000000000" )
				{
					$card_cd   = $c_PayPlus->mf_get_res_data( "card_cd"   ); // 카드사 코드
					$card_name = $c_PayPlus->mf_get_res_data( "card_name" ); // 카드사 명
					$app_time  = $c_PayPlus->mf_get_res_data( "app_time"  ); // 승인시간
					$app_no	= $c_PayPlus->mf_get_res_data( "app_no"	); // 승인번호
					$noinf	 = $c_PayPlus->mf_get_res_data( "noinf"	 ); // 무이자 여부
					$quota	 = $c_PayPlus->mf_get_res_data( "quota"	 ); // 할부 개월 수
					
					/* = -------------------------------------------------------------- = */
					/* =   05-1.1. 복합결제(포인트+신용카드) 승인 결과 처리			 = */
					/* = -------------------------------------------------------------- = */
					if ( $pnt_issue == "SCSK" || $pnt_issue == "SCWB" )
					{
						$pt_idno	  = $c_PayPlus->mf_get_res_data ( "pt_idno"	  ); // 결제 및 인증 아이디
						$pnt_amount   = $c_PayPlus->mf_get_res_data ( "pnt_amount"   ); // 마일리지액 or 사용금액
						$pnt_app_time = $c_PayPlus->mf_get_res_data ( "pnt_app_time" ); // 승인시간
						$pnt_app_no   = $c_PayPlus->mf_get_res_data ( "pnt_app_no"   ); // 승인번호
						$add_pnt	  = $c_PayPlus->mf_get_res_data ( "add_pnt"	  ); // 발생 포인트
						$use_pnt	  = $c_PayPlus->mf_get_res_data ( "use_pnt"	  ); // 사용가능 포인트
						$rsv_pnt	  = $c_PayPlus->mf_get_res_data ( "rsv_pnt"	  ); // 총 누적 포인트
						$total_amount = $amount + $pnt_amount;						  // 복합결제시 총 거래금액
					}
				}
				
				/* = -------------------------------------------------------------------------- = */
				/* =   05-2. 계좌이체 승인 결과 처리											= */
				/* = -------------------------------------------------------------------------- = */
				if ( $use_pay_method == "010000000000" )
				{
					$app_time  = $c_PayPlus->mf_get_res_data( "app_time"   );  // 승인 시간
					$bank_name = $c_PayPlus->mf_get_res_data( "bank_name"  );  // 은행명
					$bank_code = $c_PayPlus->mf_get_res_data( "bank_code"  );  // 은행코드
				}
				
				/* = -------------------------------------------------------------------------- = */
				/* =   05-3. 가상계좌 승인 결과 처리											= */
				/* = -------------------------------------------------------------------------- = */
				if ( $use_pay_method == "001000000000" )
				{
					$bankname  = $c_PayPlus->mf_get_res_data( "bankname"  ); // 입금할 은행 이름
					$depositor = $c_PayPlus->mf_get_res_data( "depositor" ); // 입금할 계좌 예금주
					$account   = $c_PayPlus->mf_get_res_data( "account"   ); // 입금할 계좌 번호
					$va_date   = $c_PayPlus->mf_get_res_data( "va_date"   ); // 가상계좌 입금마감시간
				}
				
				/* = -------------------------------------------------------------------------- = */
				/* =   05-4. 포인트 승인 결과 처리											  = */
				/* = -------------------------------------------------------------------------- = */
				if ( $use_pay_method == "000100000000" )
				{
					$pt_idno	  = $c_PayPlus->mf_get_res_data( "pt_idno"	  ); // 결제 및 인증 아이디
					$pnt_amount   = $c_PayPlus->mf_get_res_data( "pnt_amount"   ); // 마일리지액 or 사용금액
					$pnt_app_time = $c_PayPlus->mf_get_res_data( "pnt_app_time" ); // 승인시간
					$pnt_app_no   = $c_PayPlus->mf_get_res_data( "pnt_app_no"   ); // 승인번호
					$add_pnt	  = $c_PayPlus->mf_get_res_data( "add_pnt"	  ); // 발생 포인트
					$use_pnt	  = $c_PayPlus->mf_get_res_data( "use_pnt"	  ); // 사용가능 포인트
					$rsv_pnt	  = $c_PayPlus->mf_get_res_data( "rsv_pnt"	  ); // 총 누적 포인트
				}
				
				/* = -------------------------------------------------------------------------- = */
				/* =   05-5. 휴대폰 승인 결과 처리											  = */
				/* = -------------------------------------------------------------------------- = */
				if ( $use_pay_method == "000010000000" )
				{
					$app_time  = $c_PayPlus->mf_get_res_data( "hp_app_time"  ); // 승인 시간
					$commid	= $c_PayPlus->mf_get_res_data( "commid"		 ); // 통신사 코드
					$mobile_no = $c_PayPlus->mf_get_res_data( "mobile_no"	 ); // 휴대폰 번호
				}
				
				/* = -------------------------------------------------------------------------- = */
				/* =   05-6. 상품권 승인 결과 처리											  = */
				/* = -------------------------------------------------------------------------- = */
				if ( $use_pay_method == "000000001000" )
				{
					$app_time	= $c_PayPlus->mf_get_res_data( "tk_app_time"  ); // 승인 시간
					$tk_van_code = $c_PayPlus->mf_get_res_data( "tk_van_code"  ); // 발급사 코드
					$tk_app_no   = $c_PayPlus->mf_get_res_data( "tk_app_no"	); // 승인 번호
				}
				
				/* = -------------------------------------------------------------------------- = */
				/* =   05-7. 현금영수증 결과 처리											   = */
				/* = -------------------------------------------------------------------------- = */
				$cash_authno  = $c_PayPlus->mf_get_res_data( "cash_authno"  ); // 현금 영수증 승인 번호
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   05-8. 에스크로 여부 결과 처리											= */
			/* = -------------------------------------------------------------------------- = */
			$escw_yn = $c_PayPlus->mf_get_res_data( "escw_yn"  ); // 에스크로 여부
			
			
		}
		
		// 주문 결제수단 업데이트
		$r_use_pay_method = array(
				'100000000000'=>'card',
				'010000000000'=>'account',
				'001000000000'=>'virtual',
				'000010000000'=>'cellphone'
		);
		if($use_pay_method) $order_payment = $r_use_pay_method[$use_pay_method];
		if($escw_yn == 'Y' && $order_payment) $order_payment = 'escrow_'.$order_payment;
		if($order_payment){
			$query = "update fm_order set payment=? where order_seq=?";
			$this->db->query($query,array($order_payment,$ordr_idxx));
		}
		
		/* = -------------------------------------------------------------------------- = */
		/* =   05. 승인 결과 처리 END												   = */
		/* ============================================================================== */
		
		/* ============================================================================== */
		/* =   06. 승인 및 실패 결과 DB처리											 = */
		/* = -------------------------------------------------------------------------- = */
		/* =	   결과를 업체 자체적으로 DB처리 작업하시는 부분입니다.				 = */
		/* = -------------------------------------------------------------------------- = */
		
		## 주문서 정보
		$orders	= $this->ordermodel->get_order($ordr_idxx);
		## 가격 검증
		if($orders['settleprice'] != $good_mny)
		{
			$bSucc = "false"; //자동취소
		}
		
		if ( $req_tx == "pay" && $bSucc != "false" )
		{
			
			/* = -------------------------------------------------------------------------- = */
			/* =   06-1. 승인 결과 DB 처리(res_cd == "0000")								= */
			/* = -------------------------------------------------------------------------- = */
			/* =		각 결제수단을 구분하시어 DB 처리를 하시기 바랍니다.				 = */
			/* = -------------------------------------------------------------------------- = */
			if( $res_cd == "0000" )
			{
				// 주문 상품 재고 체크
				$runout				= false;
				$cfg['order']		= config_load('order');
				$data_shipping		= $this->ordermodel->get_order_shipping($ordr_idxx);
				$data_item_option	= $this->ordermodel->get_item_option($ordr_idxx);
				$result_option		= $data_item_option;
				$result_suboption	= $this->ordermodel->get_item_suboption($ordr_idxx);
				
				// 주문 처리
				if($runout == false):
				
				
				// 회원 마일리지 차감
				if( $orders['emoney']>0 && $orders['member_seq'] && $orders['emoney_use']=='none')
				{
					$params = array(
							'gb'		=> 'minus',
							'type'		=> 'order',
							'emoney'	=> $orders['emoney'],
							'ordno'		=> $ordr_idxx,
							'memo'		=> "[차감]주문 ({$ordr_idxx})에 의한 마일리지 차감",
							'memo_lang'	=> $this->membermodel->make_json_for_getAlert("mp260",$ordr_idxx),   // [차감]주문 (%s)에 의한 마일리지 차감
					);
					$this->membermodel->emoney_insert($params, $orders['member_seq']);
					$this->ordermodel->set_emoney_use($ordr_idxx,'use');
				}
				
				
				// 회원 예치금 차감
				if( $orders['cash']>0 && $orders['member_seq'] && $orders['cash_use']=='none')
				{
					$params = array(
							'gb'		=> 'minus',
							'type'		=> 'order',
							'cash'		=> $orders['cash'],
							'ordno'		=> $ordr_idxx,
							'memo'		=> "[차감]주문 ({$ordr_idxx})에 의한 예치금 차감",
							'memo_lang'	=> $this->membermodel->make_json_for_getAlert("mp261",$ordr_idxx),   // [차감]주문 (%s)에 의한 예치금 차감
					);
					$this->membermodel->cash_insert($params, $orders['member_seq']);
					$this->ordermodel->set_cash_use($ordr_idxx,'use');
				}
				
				//상품쿠폰사용
				if($data_item_option) foreach($data_item_option as $item_option){
					if($item_option['download_seq']) $this->couponmodel->set_download_use_status($item_option['download_seq'],'used');
				}
				//배송비쿠폰사용
				if($data_shipping) foreach($data_shipping as $shipping){
					if($shipping['shipping_coupon_down_seq']) $this->couponmodel->set_download_use_status($shipping['shipping_coupon_down_seq'],'used');
				}
				//배송비쿠폰사용(사용안함)
				if($orders['download_seq']) $this->couponmodel->set_download_use_status($orders['download_seq'],'used');
				
				//프로모션코드 상품/배송비 할인 사용처리
				$this->promotionmodel->setPromotionpayment($orders);
				
				
				// 장바구니 비우기
				if( $orders['mode'] ){
					$this->cartmodel->delete_mode($orders['mode']);
				}
				
				// 06-1-3. 가상계좌
				if ( $use_pay_method == "001000000000" )
				{
					$virtual_account = $bankname . " " . $account . " " . $depositor;
					$virtual_account = mb_convert_encoding($virtual_account, "UTF-8", "EUC-KR");
					if($cash_authno){//현금영수증발급
						$data = array(
								'typereceipt'=>2,
								'cash_receipts_no' => $cash_authno,
								'virtual_account' => $virtual_account,
								'virtual_date' => $va_date,
								'pg_transaction_number' => $tno,
								'pg_approval_number' => $app_no
						);
					}else{
						$data = array(
								'virtual_account' => $virtual_account,
								'virtual_date' => $va_date,
								'pg_transaction_number' => $tno,
								'pg_approval_number' => $app_no
						);
					}
					
					$this->ordermodel->set_step($ordr_idxx,15,$data);
					
					$add_log = "";
					$etc_log = "";
					if($orders['orign_order_seq']) $add_log = "[재주문]";
					if($orders['admin_order']) $add_log = "[관리자주문]";
					if($orders['person_seq']) $add_log = "[개인결제]";
					$log_title =  $add_log."주문접수"."(".$orders['mpayment'].")".$etc_log;
					
					$log = "KCP 가상계좌 주문접수". chr(10)."[" .$res_cd . $res_msg . "]" . chr(10). implode(chr(10),$data);
					$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);
					
				}
				else
				{
					if($cash_authno){//PG모듈에서 현금영수증발급시
						$data = array(
								'typereceipt'=>2,
								'cash_receipts_no' => $cash_authno,
								'pg_transaction_number' => $tno,
								'pg_approval_number' => $app_no
						);
					}else{
						$data = array(
								'pg_transaction_number' => $tno,
								'pg_approval_number' => $app_no
						);
					}
						$this->coupon_reciver_sms = array();
						$this->coupon_order_sms = array();
						$order_count = 0;

					$this->ordermodel->set_step($ordr_idxx,25,$data);
					
					$add_log = "";
					if($orders['orign_order_seq']) $add_log = "[재주문]";
					if($orders['admin_order']) $add_log = "[관리자주문]";
					if($orders['person_seq']) $add_log = "[개인결제]";
					$log_title =  $add_log."결제확인"."(".$orders['mpayment'].")";
					
					$log = "KCP 결제 확인". chr(10)."[" .$res_cd . $res_msg . "]" . chr(10). implode(chr(10),$data);
					$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);
					
					// 계좌이체 결제의 경우 현금영수증
					if( preg_match('/account/',$orders['payment']) ){
						$result = typereceipt_setting($orders['order_seq']);
					}

					//티켓상품 자동 출고처리구문 순차진행을 위해 분리함 @2017-08-16
					ticket_payexport_ck($orders['order_seq']);

						// 결제확인 sms발송
						$commonSmsData = array();

						//받는 사람 티켓상품 SMS 데이터
						if(count($this->coupon_reciver_sms['order_cellphone']) > 0){
							$order_count = 0;
							foreach($this->coupon_reciver_sms['order_cellphone'] as $key=>$value){
								$coupon_arr_params[$order_count]		= $this->coupon_reciver_sms['params'][$key];
								$coupon_order_no[$order_count]			= $this->coupon_reciver_sms['order_no'][$key];
								$coupon_order_cellphones[$order_count] = $this->coupon_reciver_sms['order_cellphone'][$key];
								$order_count					=$order_count+1;
							}

							$commonSmsData['coupon_released']['phone'] = $coupon_order_cellphones;;
							$commonSmsData['coupon_released']['params'] = $coupon_arr_params;
							$commonSmsData['coupon_released']['order_no'] = $coupon_order_no;

						}

						//주문자 티켓상품 SMS 데이터
						if(count($this->coupon_order_sms['order_cellphone']) > 0){
							$order_count = 0;
							foreach($this->coupon_order_sms['order_cellphone'] as $key=>$value){
								$reciver_arr_params[$order_count]		= $this->coupon_order_sms['params'][$key];
								$reciver_order_no[$order_count]			= $this->coupon_order_sms['order_no'][$key];
								$reciver_order_cellphones[$order_count] = $this->coupon_order_sms['order_cellphone'][$key];
								$order_count					=$order_count+1;
							}

							$commonSmsData['coupon_released2']['phone'] = $reciver_order_cellphones;;
							$commonSmsData['coupon_released2']['params'] = $reciver_arr_params;
							$commonSmsData['coupon_released2']['order_no'] = $reciver_order_no;

						}
						
						if(count($commonSmsData) > 0){
							commonSendSMS($commonSmsData);
						}

				}
				
				// 출고량 업데이트를 위한 변수선언
				$r_reservation_goods_seq = array();
				
				// 해당 주문 상품의 출고예약량 업데이트
				if($result_option){
					foreach($result_option as $data_option){
						// 출고량 업데이트를 위한 변수정의
						if(!in_array($data_option['goods_seq'],$r_reservation_goods_seq)){
							$r_reservation_goods_seq[] = $data_option['goods_seq'];
						}
					}
				}
				if($result_suboption){
					foreach($result_suboption as $data_suboption){
						// 출고량 업데이트를 위한 변수정의
						if(!in_array($data_suboption['goods_seq'],$r_reservation_goods_seq)){
							$r_reservation_goods_seq[] = $data_suboption['goods_seq'];
						}
					}
				}
				
				// 출고예약량 업데이트
				foreach($r_reservation_goods_seq as $goods_seq){
					$this->goodsmodel->modify_reservation_real($goods_seq);
				}
				
				endif;
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   06.-2 승인 및 실패 결과 DB처리											 = */
			/* ============================================================================== */
			
			else if ( $req_cd != "0000" )
			{
				$res_cd  = $c_PayPlus->m_res_cd;
				/**
				 ** 중복거래요청 코드
				 *   스마트폰 res_cd=8094 res_msg=중복 거래요청, 처음부터 재시도 요망
				 *	신용카드 res_cd=8128 res_msg=신용카드 중복거래 요청 거절
				 *	계좌이체 res_cd=8739 res_msg=계좌이체 승인 불가(주문번호 중복 거래)
				 *	가상계좌 res_cd=8338 res_msg=주문번호 중복 거래
				 * 	페이코   res_cd=QP97 res_msg=주문번호 중복체크
				 **/
				$res_cd_ar = array("8094","8128","8739","8338","QP97");
				if( !in_array($res_cd,$res_cd_ar) ) {//중복거래요청시 예외처리
					$res_msg = iconv("euc-kr","utf-8",$c_PayPlus->m_res_msg);
					$this->ordermodel->set_step($ordr_idxx,99);
					$log = "KCP 결제 실패". chr(10)."[" .$res_cd . $res_msg . "]";
					$log_title	=  '결제실패['.$res_cd.']';
					
					$this->ordermodel->set_log($ordr_idxx,'pay',$orders['order_user_name'],$log_title,$log);
				}
			}
		}
		/* = -------------------------------------------------------------------------- = */
		/* =   06. 승인 및 실패 결과 DB 처리 END										= */
		/* = ========================================================================== = */
		
		
		/* = ========================================================================== = */
		/* =   07. 승인 결과 DB 처리 실패시 : 자동취소								  = */
		/* = -------------------------------------------------------------------------- = */
		/* =	  승인 결과를 DB 작업 하는 과정에서 정상적으로 승인된 건에 대해		 = */
		/* =	  DB 작업을 실패하여 DB update 가 완료되지 않은 경우, 자동으로		  = */
		/* =	  승인 취소 요청을 하는 프로세스가 구성되어 있습니다.				   = */
		/* =																			= */
		/* =	  DB 작업이 실패 한 경우, bSucc 라는 변수(String)의 값을 "false"		= */
		/* =	  로 설정해 주시기 바랍니다. (DB 작업 성공의 경우에는 "false" 이외의	= */
		/* =	  값을 설정하시면 됩니다.)											  = */
		/* = -------------------------------------------------------------------------- = */
		
		// 승인 결과 DB 처리 에러시 bSucc값을 false로 설정하여 거래건을 취소 요청
		
		if ( $req_tx == "pay" )
		{
			if( $res_cd == "0000" )
			{
				if ( $bSucc == "false" )
				{
					$c_PayPlus->mf_clear();
					
					$tran_cd = "00200000";
					
					/* ============================================================================== */
					/* =   07-1.자동취소시 에스크로 거래인 경우									 = */
					/* = -------------------------------------------------------------------------- = */
					// 취소시 사용하는 mod_type
					$bSucc_mod_type = "";
					
					// 에스크로 가상계좌 건의 경우 가상계좌 발급취소(STE5)
					if ( $escw_yn == "Y" && $use_pay_method == "001000000000" )
					{
						$bSucc_mod_type = "STE5";
					}
					// 에스크로 가상계좌 이외 건은 즉시취소(STE2)
					else if ( $escw_yn == "Y" )
					{
						$bSucc_mod_type = "STE2";
					}
					// 에스크로 거래 건이 아닌 경우(일반건)(STSC)
					else
					{
						$bSucc_mod_type = "STSC";
					}
					/* = -------------------------------------------------------------------------- = */
					/* =   07-1. 자동취소시 에스크로 거래인 경우 처리 END						   = */
					/* = ========================================================================== = */
					
					$c_PayPlus->mf_set_modx_data( "tno",	  $tno						 );  // KCP 원거래 거래번호
					$c_PayPlus->mf_set_modx_data( "mod_type", $bSucc_mod_type			  );  // 원거래 변경 요청 종류
					$c_PayPlus->mf_set_modx_data( "mod_ip",   $cust_ip					 );  // 변경 요청자 IP
					$c_PayPlus->mf_set_modx_data( "mod_desc", "가맹점 결과 처리 오류 - 가맹점에서 취소 요청" );  // 변경 사유
					
					$c_PayPlus->mf_do_tx( $tno,  $g_conf_home_dir, $g_conf_site_cd,
							"",  $tran_cd,	"",
							$g_conf_gw_url,  $g_conf_gw_port,  "payplus_cli_slib",
							$ordr_idxx, $cust_ip, "3" ,
							0, 0, $g_conf_key_dir, $g_conf_log_dir);
					
					$res_cd  = $c_PayPlus->m_res_cd;
					$res_msg = $c_PayPlus->m_res_msg;
					
					// 주문취소
					$this->ordermodel->set_step($ordr_idxx,95);
					$log_title	= '결제취소';
					$log			= "KCP 결제 실패". chr(10)."[" .$res_cd . $res_msg . "]";
					$this->ordermodel->set_log($ordr_idxx, 'pay', '시스템', $log_title, $log);
				}
			}
		}
		
		## 로그 저장 변수 세팅
		if(true === mb_check_encoding ( $res_msg, 'euc-kr' ))
			$res_msg			= iconv("euc-kr","utf-8",$res_msg);
			$pg_log['pg']			= $this->config_system['pgCompany'];
			$pg_log['res_cd']		= $res_cd;
			$pg_log['res_msg']		= $res_msg;
			$pg_log['order_seq']	= $ordr_idxx;
			$pg_log['tno']			= $tno;
			$pg_log['amount']		= $amount;
			$pg_log['card_cd'] 		= $card_cd;
			$pg_log['card_name'] 	= $card_name;
			$pg_log['app_no'] 		= $app_no;
			$pg_log['app_time'] 	= $app_time;
			$pg_log['noinf'] 		= $noinf;
			$pg_log['quota'] 		= $quota;
			if ( $use_pay_method == "001000000000" ) {
				$pg_log['bank_code'] 	= $bank_code;
				$pg_log['bank_name']	= $bankname;
			} else {
				$pg_log['bank_code'] 	= $bank_code;
				$pg_log['bank_name']	= $bank_name;
			}
			$pg_log['depositor'] 	= $depositor;
			$pg_log['account'] 		= $account;
			$pg_log['va_date'] 		= $va_date;
			$pg_log['app_time']		= $app_time;
			$pg_log['commid'] 		= $commid;
			$pg_log['mobile_no']	= $mobile_no;
			$pg_log['escw_yn']		= $escw_yn;
			/*foreach($pg_log as $k => $v){
			 $v = trim($v);
			 $pg_log[$k] = mb_convert_encoding($v,"UTF-8", "EUC-KR");
			 }*/
			$pg_log['regist_date'] = date('Y-m-d H:i:s');
			$this->db->insert('fm_order_pg_log', $pg_log);
			
			
			// End of [res_cd = "0000"]
			pageRedirect('../order/complete?no='.$ordr_idxx,'','parent');

	}

	//조회
	public function status()
	{

		$this->send_for_provider = array();
		
		## 주문서 정보 가져오기
		$orders	= $this->ordermodel->get_order($_POST ['order_no']);
		## 가격 검증
		if	($orders['pg_currency'] == 'KRW')
			$orders['settleprice']	= floor($orders['settleprice']);
			if($orders['settleprice'] != $_POST['ipgm_mnyx']){
				$log_title	= '결제실패';
				$log			= "KCP 결제 실패". chr(10)."[입금통보, 금액불일치]";
				$this->ordermodel->set_log($orders['order_seq'], 'pay', '시스템', $log_title, $log);
				echo "<html><body><form><input type=\"hidden\" name=\"result\" value=\"9999\"></form></body></html>";
				exit;
			}
			
			/* ============================================================================== */
			/* =   02. 공통 통보 데이터 받기												= */
			/* = -------------------------------------------------------------------------- = */
			$site_cd	  = $_POST [ "site_cd"  ];				 // 사이트 코드
			$tno		  = $_POST [ "tno"	  ];				 // KCP 거래번호
			$order_no	 = $_POST [ "order_no" ];				 // 주문번호
			$tx_cd		= $_POST [ "tx_cd"	];				 // 업무처리 구분 코드
			$tx_tm		= $_POST [ "tx_tm"	];				 // 업무처리 완료 시간
			/* = -------------------------------------------------------------------------- = */
			$ipgm_name	= "";									// 주문자명
			$remitter	 = "";									// 입금자명
			$ipgm_mnyx	= "";									// 입금 금액
			$bank_code	= "";									// 은행코드
			$account	  = "";									// 가상계좌 입금계좌번호
			$op_cd		= "";									// 처리구분 코드
			$noti_id	  = "";									// 통보 아이디
			/* = -------------------------------------------------------------------------- = */
			$refund_nm	= "";									// 환불계좌주명
			$refund_mny   = "";									// 환불금액
			$bank_code	= "";									// 은행코드
			/* = -------------------------------------------------------------------------- = */
			$st_cd		= "";									// 구매확인 코드
			$can_msg	  = "";									// 구매취소 사유
			/* = -------------------------------------------------------------------------- = */
			$waybill_no   = "";									// 운송장 번호
			$waybill_corp = "";									// 택배 업체명
			/* = -------------------------------------------------------------------------- = */
			$cash_a_no	= "";									// 현금영수증 승인번호
			
			/* = -------------------------------------------------------------------------- = */
			/* =   02-1. 가상계좌 입금 통보 데이터 받기									 = */
			/* = -------------------------------------------------------------------------- = */
			if ( $tx_cd == "TX00" )
			{
				$ipgm_name = $_POST[ "ipgm_name" ];				// 주문자명
				$remitter  = $_POST[ "remitter"  ];				// 입금자명
				$ipgm_mnyx = $_POST[ "ipgm_mnyx" ];				// 입금 금액
				$bank_code = $_POST[ "bank_code" ];				// 은행코드
				$account   = $_POST[ "account"   ];				// 가상계좌 입금계좌번호
				$op_cd	 = $_POST[ "op_cd"	 ];				// 처리구분 코드
				$noti_id   = $_POST[ "noti_id"   ];				// 통보 아이디
				$cash_a_no = $_POST[ "cash_a_no" ];				// 현금영수증 승인번호
			}
			
			/* = -------------------------------------------------------------------------- = */
			/* =   02-2. 가상계좌 환불 통보 데이터 받기									 = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX01" )
			{
				$refund_nm  = $_POST[ "refund_nm"  ];			   // 환불계좌주명
				$refund_mny = $_POST[ "refund_mny" ];			   // 환불금액
				$bank_code  = $_POST[ "bank_code"  ];			   // 은행코드
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   02-3. 구매확인/구매취소 통보 데이터 받기								  = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX02" )
			{
				$st_cd = $_POST[ "st_cd"]; 							// 구매확인 코드
				
				if ( $st_cd = "N"  )								// 구매확인 상태가 구매취소인 경우
				{
					$can_msg = $_POST[ "can_msg"   ];			   // 구매취소 사유
				}
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   02-4. 배송시작 통보 데이터 받기										   = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX03" )
			{
				
				$waybill_no   = $_POST[ "waybill_no"   ];		   // 운송장 번호
				$waybill_corp = $_POST[ "waybill_corp" ];		   // 택배 업체명
			}
			
			/* = -------------------------------------------------------------------------- = */
			/* =   02-5. 모바일안심결제 통보 데이터 받기									= */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX08" )
			{
				$ipgm_mnyx = $_POST[ "ipgm_mnyx" ];				// 입금 금액
				$bank_code = $_POST[ "bank_code" ];				// 은행코드
			}
			/* ============================================================================== */
			
			## 로그 변수 세팅
			$pg_log['pg']		= $this->config_system['pgCompany'];
			$pg_log['tno']			= $tno;
			$pg_log['order_seq'] 	= $order_no;
			$pg_log['depositor']	= $remitter;
			$pg_log['biller']		= $ipgm_name;
			$pg_log['amount']		= $ipgm_mnyx;
			$pg_log['bank_code']	= $bank_code;
			$pg_log['account']	= $account;
			$pg_log['res_cd']	= $tx_cd;
			$pg_log['res_msg']	= $can_msg;
			
			/* KCP PG 관리자에서 공통URL 인코딩 설정을 UTF-8 로 설정해야함.
			 foreach($pg_log as $k => $v){
			 $v = trim($v);
			 $pg_log[$k] = mb_convert_encoding($v,"UTF-8", "EUC-KR");
			 }
			 */
			
			## 로그저장
			$pg_log['regist_date'] = date('Y-m-d H:i:s');
			$this->db->insert('fm_order_pg_log', $pg_log);
			
			
			/* ============================================================================== */
			/* =   03. 공통 통보 결과를 업체 자체적으로 DB 처리 작업하시는 부분입니다.	  = */
			/* = -------------------------------------------------------------------------- = */
			/* =   통보 결과를 DB 작업 하는 과정에서 정상적으로 통보된 건에 대해 DB 작업에  = */
			/* =   실패하여 DB update 가 완료되지 않은 경우, 결과를 재통보 받을 수 있는	 = */
			/* =   프로세스가 구성되어 있습니다.											= */
			/* =																			= */
			/* =   * DB update가 정상적으로 완료된 경우									 = */
			/* =   하단의 [04. result 값 세팅 하기] 에서 result 값의 value값을 0000으로	 = */
			/* =   설정해 주시기 바랍니다.												  = */
			/* =																			= */
			/* =   * DB update가 실패한 경우												= */
			/* =   하단의 [04. result 값 세팅 하기] 에서 result 값의 value값을 0000이외의   = */
			/* =   값으로 설정해 주시기 바랍니다.										   = */
			/* = -------------------------------------------------------------------------- = */
			
			/* = -------------------------------------------------------------------------- = */
			/* =   03-1. 가상계좌 입금 통보 데이터 DB 처리 작업 부분						= */
			/* = -------------------------------------------------------------------------- = */
			if ( $tx_cd == "TX00" )
			{
				if( $cash_a_no ){// 현금영수증 승인번호
					$data = array(
							'typereceipt'=>2,
							'cash_receipts_no' => $cash_a_no
					);
				}
				
				$orders = $this->ordermodel->get_order($order_no);
				
				if($orders['step'] < '25' || $orders['step'] > '85'){ // 결제이후 프로세스 진행 이후에는 결제확인 처리 하지 않음
					//sms 발송을 위한 변수 저장
					$this->coupon_reciver_sms = array();
					$this->coupon_order_sms = array();
					$this->send_for_provider = array();
					$this->ordermodel->set_step($order_no,25,$data);
				}
				
				$log[] = date("Y-m-d H:i:s");
				$log[] = "주문자명:".$ipgm_name;
				$log[] = "입금자명:".$remitter;
				$log[] = "입금금액:".$ipgm_mnyx;
				$log[] = "은행코드:".$bank_code;
				$log[] = "가상계좌 입금계좌번호:".$account;
				$log[] = "주문자명:".$op_cd;
				$log[] = "주문자명:".$noti_id;
				$log[] = "현금영수증 승인번호:".$cash_a_no;
				$log_str = "가상계좌 결제확인" . chr(10) . implode(chr(10),$log);
				$this->ordermodel->set_log($order_no,'pay','자동','결제확인',$log_str);
				
				// 가상계좌 결제의 경우 현금영수증
				if( $orders['step'] < '25' || $orders['step'] > '85' ){
					$result = typereceipt_setting($orders['order_seq']);
				}

				$result_option = $this->ordermodel->get_item_option($order_no);
				$result_suboption = $this->ordermodel->get_item_suboption($order_no);
				
				// 출고량 업데이트를 위한 변수선언
				$r_reservation_goods_seq = array();
				$providerList				= array();
				
				// 해당 주문 상품의 출고예약량 업데이트
				if($result_option){
					foreach($result_option as $data_option){
						if($data_option['provider_seq']) $providerList[$data_option['provider_seq']]	= 1;
						
						// 출고량 업데이트를 위한 변수정의
						if(!in_array($data_option['goods_seq'],$r_reservation_goods_seq)){
							$r_reservation_goods_seq[] = $data_option['goods_seq'];
						}
					}
				}
				if($result_suboption){
					foreach($result_suboption as $data_suboption){
						// 출고량 업데이트를 위한 변수정의
						if(!in_array($data_suboption['goods_seq'],$r_reservation_goods_seq)){
							$r_reservation_goods_seq[] = $data_suboption['goods_seq'];
						}
					}
				}
				
				// 출고예약량 업데이트
				foreach($r_reservation_goods_seq as $goods_seq){
					$this->goodsmodel->modify_reservation_real($goods_seq);
				}
				
				// 결제확인 sms발송
				send_mail_step25($orders['order_seq']);
				if($orders['sms_25_YN'] != 'Y'){
					$params['shopName']		= $this->config_basic['shopName'];
					$params['ordno']		= $orders['order_seq'];
					$params['user_name']	= $orders['order_user_name'];
					if($orders['order_cellphone']){
						$commonSmsData['settle']['phone'][]		= $orders['order_cellphone'];
						$commonSmsData['settle']['params'][]	= $params;
						$commonSmsData['settle']['order_seq'][] = $orders['order_seq'];
					}
					sendSMS_for_provider('settle', $providerList, $params);
					//입점관리자 SMS 데이터
					if(count($this->send_for_provider['order_cellphone']) > 0){
						$provider_count = 0;
						foreach($this->send_for_provider['order_cellphone'] as $key=>$value){
							$provider_msg[$provider_count]				= $this->send_for_provider['msg'][$key];
							$provider_order_cellphones[$provider_count] = $this->send_for_provider['order_cellphone'][$key];
							$provider_count								= $provider_count+1;
						}
						$commonSmsData['provider']['phone']				= $provider_order_cellphones;
						$commonSmsData['provider']['msg']				= $provider_msg;
					}
					$this->db->where('order_seq', $orders['order_seq']);
					$this->db->update('fm_order', array('sms_25_YN'=>'Y'));
				}

				if($orders['step'] < '25' || $orders['step'] > '85'){
					//티켓상품 자동 출고처리구문 순차진행을 위해 분리함 @2017-08-16
					ticket_payexport_ck($orders['order_seq']);

					//받는 사람 티켓상품 SMS 데이터
					if(count($this->coupon_reciver_sms['order_cellphone']) > 0){
						$order_count = 0;
						foreach($this->coupon_reciver_sms['order_cellphone'] as $key=>$value){
							$coupon_arr_params[$order_count]		= $this->coupon_reciver_sms['params'][$key];
							$coupon_order_no[$order_count]			= $this->coupon_reciver_sms['order_no'][$key];
							$coupon_order_cellphones[$order_count] = $this->coupon_reciver_sms['order_cellphone'][$key];
							$order_count					=$order_count+1;
						}

						$commonSmsData['coupon_released']['phone'] = $coupon_order_cellphones;;
						$commonSmsData['coupon_released']['params'] = $coupon_arr_params;
						$commonSmsData['coupon_released']['order_no'] = $coupon_order_no;
					}

					//주문자 티켓상품 SMS 데이터
					if(count($this->coupon_order_sms['order_cellphone']) > 0){
						$order_count = 0;
						foreach($this->coupon_order_sms['order_cellphone'] as $key=>$value){
							$reciver_arr_params[$order_count]		= $this->coupon_order_sms['params'][$key];
							$reciver_order_no[$order_count]			= $this->coupon_order_sms['order_no'][$key];
							$reciver_order_cellphones[$order_count] = $this->coupon_order_sms['order_cellphone'][$key];
							$order_count					=$order_count+1;
						}

						$commonSmsData['coupon_released2']['phone'] = $reciver_order_cellphones;;
						$commonSmsData['coupon_released2']['params'] = $reciver_arr_params;
						$commonSmsData['coupon_released2']['order_no'] = $reciver_order_no;
					}
				}

				if(count($commonSmsData) > 0){
					commonSendSMS($commonSmsData);
				}
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-2. 가상계좌 환불 통보 데이터 DB 처리 작업 부분						= */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX01" )
			{
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-3. 구매확인/구매취소 통보 데이터 DB 처리 작업 부분					= */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX02" )
			{
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-4. 배송시작 통보 데이터 DB 처리 작업 부분							 = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX03" )
			{
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-5. 정산보류 통보 데이터 DB 처리 작업 부분							 = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX04" )
			{
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-6. 즉시취소 통보 데이터 DB 처리 작업 부분							 = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX05" )
			{
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-7. 취소 통보 데이터 DB 처리 작업 부분								 = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX06" )
			{
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-8. 발급계좌해지 통보 데이터 DB 처리 작업 부분						 = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX07" )
			{
			}
			/* = -------------------------------------------------------------------------- = */
			/* =   03-9. 모바일안심결제 통보 데이터 DB 처리 작업 부분					   = */
			/* = -------------------------------------------------------------------------- = */
			else if ( $tx_cd == "TX08" )
			{
			}
			/* ============================================================================== */
			
			
			
			
			/* ============================================================================== */
			/* =   04. result 값 세팅 하기												  = */
			/* ============================================================================== */
			echo "<html><body><form><input type=\"hidden\" name=\"result\" value=\"0000\"></form></body></html>";
	}
	
	public function pg_open_script(){
		echo '<script type="text/javascript">';
		echo '$("#wrap",parent.document).css("display","none");';
		echo '$("#payprocessing",parent.document).css("display","block");';
		echo '</script>';
	}
}