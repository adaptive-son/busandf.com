<?php
header("Content-Type:text/html; charset=UTF-8;");
require_once $_SERVER['DOCUMENT_ROOT'].'/pg/nicepay_mobile/lib/nicepay/web/NicePayWEB.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/pg/nicepay_mobile/lib/nicepay/core/Constants.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/pg/nicepay_mobile/lib/nicepay/web/NicePayHttpServletRequestWrapper.php';

include($_SERVER['DOCUMENT_ROOT'].'/adbank/lib.php');
$con = connect_mysql();
/*
*******************************************************
* <인증 결과>
*******************************************************
*/
$authResultCode          = $_REQUEST['AuthResultCode'];             // 인증결과 : 0000(성공)
$authResultMsg           = $_REQUEST['AuthResultMsg'];              // 인증결과 메시지
echo $authResultCode;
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
    $merchantKey      = "ypMjUggx+wp+1PM5njO3WYXpa2hjz+WZ55N5y2p8etUrZL/B+MD6wk6n2JJTsZu1o52ijm8Azmwv/A0lqOusIw==";   // 상점키

    $nicepayWEB->setParam("NICEPAY_LOG_HOME",$_SERVER['DOCUMENT_ROOT']."/pg/lja_pay/log");             // 로그 디렉토리 설정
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

    $nice[ResultCode]     = iconv("utf8","euckr",$responseDTO->getParameter("ResultCode"));     // 결과코드 (정상 결과코드:3001)
    $nice[ResultMsg]      = iconv("utf8","euckr",$responseDTO->getParameterUTF("ResultMsg"));   // 결과메시지
    $nice[AuthDate]       = iconv("utf8","euckr",$responseDTO->getParameter("AuthDate"));       // 승인일시 (YYMMDDHH24mmss)
    $nice[AuthCode]       = iconv("utf8","euckr",$responseDTO->getParameter("AuthCode"));       // 승인번호
    $nice[MallUserID]     = iconv("utf8","euckr",$responseDTO->getParameter("MallUserID"));     // 회원사고객ID
    $nice[TID]            = iconv("utf8","euckr",$responseDTO->getParameter("TID"));            // 거래ID
    $nice[Amt]            = iconv("utf8","euckr",$responseDTO->getParameter("Amt"));            // 금액
		$nice[buyerName]      = iconv("utf8","euckr",$responseDTO->getParameterUTF("BuyerName"));   // 구매자명
		$nice[goodsName]      = iconv("utf8","euckr",$responseDTO->getParameterUTF("GoodsName"));   // 상품명
		$nice[Moid]           = iconv("utf8","euckr",$responseDTO->getParameter("Moid"));           // 주문번호
    $nice[CardQuota]      = iconv("utf8","euckr",$responseDTO->getParameter("CardQuota"));      // 카드 할부개월 (00:일시불,02:2개월)
    $nice[CardCode]       = iconv("utf8","euckr",$responseDTO->getParameter("CardCode"));       // 결제카드사코드
    $nice[CardName]       = iconv("utf8","euckr",$responseDTO->getParameterUTF("CardName"));    // 결제카드사명
		$nice[CardNo]					= iconv("utf8","euckr",$responseDTO->getParameterUTF("CardNo"));		   // 결제카드번호
    $nice[BankCode]       = iconv("utf8","euckr",$responseDTO->getParameter("BankCode"));       // 은행코드
    $nice[BankName]       = iconv("utf8","euckr",$responseDTO->getParameterUTF("BankName"));    // 은행명
    $nice[RcptType]       = iconv("utf8","euckr",$responseDTO->getParameter("RcptType"));       // 현금 영수증 타입 (0:발행되지않음,1:소득공제,2:지출증빙)
    $nice[RcptAuthCode]   = iconv("utf8","euckr",$responseDTO->getParameter("RcptAuthCode"));   // 현금영수증 승인번호
    $nice[Carrier]        = iconv("utf8","euckr",$responseDTO->getParameter("Carrier"));        // 이통사구분
    $nice[DstAddr]        = iconv("utf8","euckr",$responseDTO->getParameter("DstAddr"));        // 휴대폰번호
    $nice[VbankBankCode]  = iconv("utf8","euckr",$responseDTO->getParameter("VbankBankCode"));  // 가상계좌은행코드
    $nice[VbankBankName]  = iconv("utf8","euckr",$responseDTO->getParameterUTF("VbankBankName"));  // 가상계좌은행명
    $nice[VbankNum]       = iconv("utf8","euckr",$responseDTO->getParameter("VbankNum"));       // 가상계좌번호
    $nice[VbankExpDate]   = iconv("utf8","euckr",$responseDTO->getParameter("VbankExpDate"));   // 가상계좌입금예정일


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


	//저장
	$sql = "INSERT INTO fm_add_pay SET 
																		order_seq = '".$nice['Moid']."',
																		goods_name = '".$nice['goodsName']."',
																		price = '".$nice['Amt']."',
																		buyer_name = '".$nice['buyerName']."',
																		user_id = '".$nice['MallUserID']."',
																		buyer_tel = '".$nice['DstAddr']."',
																		AuthDate = '".$nice['AuthDate']."',
																		AuthCode = '".$nice['AuthCode']."',
																		TID = '".$nice['TID']."',
																		CardQuota = '".$nice['CardQuota']."',
																		CardCode = '".$nice['CardCode']."',
																		CardName = '".$nice['CardName']."',
																		CardNo = '".$nice['CardNo']."',
																		BankCode = '".$nice['BankCode']."',
																		regdt = now()
	";
	$res = mysqli_query($con,$sql);
}else{
    $resultCode = $authResultCode;
    $resultMsg = $authResultMsg;

}



?>
<!DOCTYPE html>
<html>
<head>
<title>NICEPAY PAY RESULT(UTF-8)</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=yes, target-densitydpi=medium-dpi" />
<script type="text/javascript" src="/app/javascript/jquery/jquery.min.js" ></script>
<script>

	<?php if($authResultCode == '0000'){?>
	alert('결제되었습니다.');
	location.href='/'
	<?php }else{ ?>
		location.href='./payRequest_utf.php'
		<?php } ?>
</script>
</head>
<body> 



</body>
</html>