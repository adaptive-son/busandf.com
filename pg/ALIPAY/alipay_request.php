<?php
header("Content-Type:text/html; charset=euc-kr;");

$MID          = "bsdf19001m"; // 상점 MID
$hashKey      = "ypMjUggx+wp+1PM5njO3WYXpa2hjz+WZ55N5y2p8etUrZL/B+MD6wk6n2JJTsZu1o52ijm8Azmwv/A0lqOusIw=="; // 상점서명키 (꼭 해당 상점키로 바꿔주세요)

$Currency     = "KRW"; //통화
$amt          = "10000"; // 상품 가격 (1.00 USD)
$AftExchAmt   = "1100"; //환율변환금액(USD일경우만 설정)
$Moid         = "mnoid".date("YmdHis"); // 상품주문번호

// 가맹점 승인 결과 수신 URL (페이지 전환)
$returnURL    = "http://www.busandf.com/pg/ALIPAY/alipay_return.php";

// 가맹점 승인통보 수신 URL
// *주의:Public망에서 접근 가능한 URL 설정 (Server To Server로 응답)
$retryURL     = "http://www.busandf.com/pg/ALIPAY/alipay_retry.php";

$CharSet      = ""; //가맹점 서버의 CharSet
$MallReserved = "";
$ediDate      = date("YmdHis");

/*
*******************************************************
* <해쉬암호화> (수정하지 마세요)
    * HMAC SHA-256 해쉬암호화는 거래 위변조를 막기위한 방법입니다.
    *******************************************************
    */

    $rawData = $ediDate.$MID.$amt;
    $hash_String = hash_hmac('sha256', $rawData, $hashKey);

    /*
    *******************************************************
    * <서버 IP값>
        *******************************************************
        */
        $uip = $_SERVER['REMOTE_ADDR'];
        $sip = $_SERVER['SERVER_ADDR'];
        ?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=euc-kr" />
<title>NICEPAY :: ALIPAY 결제 요청</title>
<link rel="stylesheet" href="./css/basic.css" type="text/css" />
<link rel="stylesheet" href="./css/style.css" type="text/css" />
<script type="text/javascript">
function goPayPc(){	
	var payForm = document.payForm;
	payForm.action = "https://web.nicepay.co.kr/lite/alipay/alipay_auth.jsp";
	payForm.target = "_self";
	payForm.submit();
}

</script>
</head>
<body>
<!-- 결제를 위한 Form Data -->
<!-- <form name="payForm" method="post" action="" accept-charset="utf-8"> -->
<form name="payForm" method="post" action="" >
<table style="width:632px;">
  <tr>
  	<td>
  	  <table class="title" style="width:632px;">
        <tr>
          <td width="35">&nbsp;</td>
          <td>ALIPAY 결제 요청</td>
          <td>&nbsp;</td>
        </tr>
      </table>
    </td>
  </tr>
  <tr>
    <td align="left" valign="top" background="/pg/ALIPAY/images/bodyMiddle.gif">
    <table style="width:632px;">
      <tr>
        <td width="35" height="10">&nbsp;</td> 
        <td width="562">&nbsp;</td>
        <td width="35">&nbsp;</td>
      </tr>
      <tr>
        <td height="30">&nbsp;</td>
        <td>
        	<table style="width:100%;">
        		<tr>
        			<td>결제 요청페이지 샘플입니다.</td>
        		</tr>
        	</table>
        </td> 
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="15">&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30">&nbsp;</td> 
        <td class="bold"><img src="/pg/ALIPAY/images/bullet.gif" /> 정보를 기입하신 후 확인버튼을 눌러주십시오.</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td >&nbsp;</td>
        <td>
        	<table class="talbeBorder" style="width:562px;">
	          <tr>
	            <td id="borderBottom" class="thead01 th">* 상점아이디</td> 
	            <td id="borderBottom" ><input name="MID" type="text" value="<?=$MID?>" /></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th">* 결제금액</td> 
	            <td id="borderBottom" ><input name="Amt" type="text" value="<?=$amt?>" /></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th">* 통화</td> 
	            <td id="borderBottom" ><input name="Currency" type="text" value="<?=$Currency?>" /> (USD, KRW)</td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead01 th">* 환율변환금액</td> 
	            <td id="borderBottom" ><input name="AftExchAmt" type="text" value="<?=$AftExchAmt?>" /> (USD일경우만 설정)</td>
	          </tr>
			  <tr>
	            <td id="borderBottom" class="thead01 th">* 상품명</td> 
	            <td id="borderBottom" ><input name="GoodsName" type="text" value="alipayGoods"/></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th">* 구매자명</td> 
	            <td id="borderBottom" ><input name="BuyerName" type="text" value="alipayBuyer"/></td>
	          </tr> 
	          <tr>
	            <td id="borderBottom" class="thead01 th">* 구매자 전화번호</td> 
	            <td id="borderBottom" ><input name="BuyerTel" type="text" value="12345678"/></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th"> 구매자 이메일</td> 
	            <td id="borderBottom" ><input name="BuyerEmail" type="text" value="test@abc.com"/></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead01 th">* 주문번호</td> 
	            <td id="borderBottom" ><input name="Moid" type="text" value="<?=$Moid?>" /></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead01 th"> 가맹점 CharSet</td> 
	            <td id="borderBottom" ><input name="CharSet" type="text" value="<?=$CharSet?>" /></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead01 th"> MallReserved </td> 
	            <td id="borderBottom" ><input name="MallReserved" type="text" value="<?=$MallReserved?>" /></td>
	          </tr>
	        </table>
        </td>
        <td height="15">&nbsp;</td>
      </tr>
      <tr>
      	<td height="60"></td>
        <td class="btnCenter" id="btnArea">
        	<input type="button" value="요청하기" onclick="javascript:goPayPc();">
        </td> 
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="15"></td>  
        <td >&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td></td>
        <td class="comment">* 표 항목은 반드시 기입해주시기 바랍니다.<br><br/>
        <span class="bold"> 운영 배포시 테스트아이디가 적용되지 않도록 각별한 주의를 부탁드립니다.</span><br/>
        </td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="10"></td>  
        <td >&nbsp;</td>
        <td>&nbsp;</td>
      </tr>  
    </table></td>
  </tr>
  <tr>
    <td><img src="/pg/ALIPAY/images/bodyBottom.gif" /></td>
  </tr>
</table>

<!-- Mall Parameters --> 
<input type="hidden" name="EdiDate" value="<?=$ediDate?>"/>
<input type="hidden" name="EncryptData" value="<?=$hash_String?>"/>
<input type="hidden" name="ReturnURL" value="<?=$returnURL?>" />
<input type="hidden" name="RetryURL" value="<?=$retryURL?>"/>

<input type="hidden" name="PayMethod" value="ALIPAY" /><!-- 결제수단 --> 
<input type="hidden" name="GoodsCnt" value="1" /> <!-- 상품 갯수 -->

<input type="hidden" name="UserIP" value="<?=$uip?>" />
<input type="hidden" name="MallIP" value="<?=$sip?>" />

</form>
</body>
</html>
