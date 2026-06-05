<?php
if($_SERVER['REMOTE_ADDR']=="112.217.216.250"){
	//echo 1111;exit;
}
header("Content-Type:text/html; charset=UTF-8;");
require_once $_SERVER['DOCUMENT_ROOT'].'/pg/nicepay_mobile/lib/nicepay/web/NicePayWEB.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/pg/nicepay_mobile/lib/nicepay/core/Constants.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/pg/nicepay_mobile/lib/nicepay/web/NicePayHttpServletRequestWrapper.php';

/*
*******************************************************
* <인증 결과>
*******************************************************
*/
$authResultCode          = $_REQUEST['AuthResultCode'];             // 인증결과 : 0000(성공)
$authResultMsg           = $_REQUEST['AuthResultMsg'];              // 인증결과 메시지



if($authResultCode == '0000'){
    /*
    *******************************************************
    * <결제 결과 설정>
    * 사용전 결과 옵션을 사용자 환경에 맞도록 변경하세요.
    * 로그 디렉토리는 꼭 변경하세요.
    *******************************************************
    */   
    $nicepayWEB         = new NicePayWEB();
		
    $httpRequestWrapper = new NicePayHttpServletRequestWrapper($_REQUEST);
    $_REQUEST           = $httpRequestWrapper->getHttpRequestMap();
    $payMethod          = $_REQUEST['PayMethod'];
    $merchantKey        = "ypMjUggx+wp+1PM5njO3WYXpa2hjz+WZ55N5y2p8etUrZL/B+MD6wk6n2JJTsZu1o52ijm8Azmwv/A0lqOusIw==";

    $nicepayWEB->setParam("NICEPAY_LOG_HOME",$_SERVER['DOCUMENT_ROOT']."/pg/nicepay_mobile/log");             // 로그 디렉토리 설정
    $nicepayWEB->setParam("APP_LOG","1");                           // 어플리케이션로그 모드 설정(0: DISABLE, 1: ENABLE)
    $nicepayWEB->setParam("EVENT_LOG","1");                         // 이벤트로그 모드 설정(0: DISABLE, 1: ENABLE)
    $nicepayWEB->setParam("EncFlag","S");                           // 암호화플래그 설정(N: 평문, S:암호화)
    $nicepayWEB->setParam("SERVICE_MODE", "PY0");                   // 서비스모드 설정(결제 서비스 : PY0 , 취소 서비스 : CL0)
    $nicepayWEB->setParam("Currency", "KRW");                       // 통화 설정(현재 KRW(원화) 가능)
    $nicepayWEB->setParam("PayMethod",$payMethod);                  // 결제방법
    $nicepayWEB->setParam("LicenseKey",$merchantKey);               // 상점키
    $nicepayWEB->setParam("CHARSET", "UTF8");                       // 인코딩


    /*
    *******************************************************
    * <결제 결과 필드>
    * 아래 응답 데이터 외에도 전문 Header와 개별부 데이터 Get 가능
    *******************************************************
    */

		


    $responseDTO    = $nicepayWEB->doService($_REQUEST);

    $nice[ResultCode]     = $responseDTO->getParameter("ResultCode");     // 결과코드 (정상 결과코드:3001)
    $nice[ResultMsg]      = $responseDTO->getParameterUTF("ResultMsg");   // 결과메시지
    $nice[AuthDate]       = $responseDTO->getParameter("AuthDate");       // 승인일시 (YYMMDDHH24mmss)
    $nice[AuthCode]       = $responseDTO->getParameter("AuthCode");       // 승인번호
    $nice[MallUserID]     = $responseDTO->getParameter("MallUserID");     // 회원사고객ID
    $nice[TID]            = $responseDTO->getParameter("TID");            // 거래ID
    $nice[Amt]            = $responseDTO->getParameter("Amt");            // 금액
    $nice[CardQuota]      = $responseDTO->getParameter("CardQuota");      // 카드 할부개월 (00:일시불,02:2개월)
    $nice[CardCode]       = $responseDTO->getParameter("CardCode");       // 결제카드사코드
    $nice[CardName]       = $responseDTO->getParameterUTF("CardName");    // 결제카드사명
	$nice[CardNo]					= $responseDTO->getParameterUTF("CardNo");		   // 결제카드번호
    $nice[BankCode]       = $responseDTO->getParameter("BankCode");       // 은행코드
    $nice[BankName]       = $responseDTO->getParameterUTF("BankName");    // 은행명
    $nice[RcptType]       = $responseDTO->getParameter("RcptType");       // 현금 영수증 타입 (0:발행되지않음,1:소득공제,2:지출증빙)
    $nice[RcptAuthCode]   = $responseDTO->getParameter("RcptAuthCode");   // 현금영수증 승인번호
    $nice[Carrier]        = $responseDTO->getParameter("Carrier");        // 이통사구분
    $nice[DstAddr]        = $responseDTO->getParameter("DstAddr");        // 휴대폰번호
    $nice[VbankBankCode]  = $responseDTO->getParameter("VbankBankCode");  // 가상계좌은행코드
    $nice[VbankBankName]  = $responseDTO->getParameterUTF("VbankBankName");  // 가상계좌은행명
    $nice[VbankNum]       = $responseDTO->getParameter("VbankNum");       // 가상계좌번호
    $nice[VbankExpDate]   = $responseDTO->getParameter("VbankExpDate");   // 가상계좌입금예정일
	$nice[Moid]   = $responseDTO->getParameter("Moid");   // 가상계좌입금예정일
	


    /*
    *******************************************************
    * <결제 성공 여부 확인>
    *******************************************************
    */
    $paySuccess = false;
    if($payMethod == "CARD"){
        if($resultCode == "3001") $paySuccess = true;               // 신용카드(정상 결과코드:3001)
    }else if($payMethod == "BANK"){
        if($resultCode == "4000") $paySuccess = true;               // 계좌이체(정상 결과코드:4000)
    }else if($payMethod == "CELLPHONE"){
        if($resultCode == "A000") $paySuccess = true;               // 휴대폰(정상 결과코드:A000)
    }else if($payMethod == "VBANK"){
        if($resultCode == "4100") $paySuccess = true;               // 가상계좌(정상 결과코드:4100)
    }else if($payMethod == "SSG_BANK"){
		if($resultCode == "0000") $paySuccess = true;               // SSG은행계좌(정상 결과코드:0000)
	}

}else{
    $resultCode = $authResultCode;
    $resultMsg = $authResultMsg;

}

if($nice[ResultCode] != "3001"){

	$nice_resultMsg = preg_replace('/\r\n|\r|\n/','',$nice[ResultMsg]);
	$nice_resultMsg = str_replace(array("<br />","<br/>","<br>","\n","\r\n"),"",$nice_resultMsg);
	$nice_resultMsg = strip_tags($nice_resultMsg);
	
	echo "<script>alert('".$nice_resultMsg."');parent.document.location.reload();</script>";exit;
	//echo "<script>alert('".$nice_resultMsg."');opener.parent.document.location.reload();self.close();</script>";exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>부산면세점</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=yes, target-densitydpi=medium-dpi" />
<script type="text/javascript" src="/app/javascript/jquery/jquery.min.js" ></script>
<script>
	<?php 
	foreach($nice as $key=>$val){
		$val=trim($val);
		if($val!=""){
	?>
	opener.parent.orderFrm.<?php echo $key?>.value = "<?php echo $val?>";
	<?php
		}
	}
	?>
	<?php if($nice[ResultCode] == "3001"){?>
		opener.parent.nicepaySubmit();
		self.close();
	<?php }else{ ?>
		alert('오류가 발생하였습니다.');
		opener.parent.document.location.reload();
		self.close();
	<?php } ?>
</script>
</head>
<body> 



</body>
</html>