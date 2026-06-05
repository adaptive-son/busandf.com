<?php
header("Content-Type:text/html; charset=euc-kr;");
	
$TID 				= $_REQUEST["TID"];
$MID 				= $_REQUEST["MID"];
$cancelAmt 			= $_REQUEST["CancelAmt"];
$cancelMsg			= $_REQUEST["CancelMsg"];
$cancelPwd			= $_REQUEST["CancelPwd"];
$partialCancelCode	= $_REQUEST["PartialCancelCode"];

// Make message
$message = "TID=".$TID."&MID=".$MID."&CancelAmt=".$cancelAmt."&CancelMsg=".$cancelMsg."&CancelPwd=".$cancelPwd."&PartialCancelCode=".$partialCancelCode;
		
// Make url
$realUrl = "http://web.nicepay.co.kr";
$path = "/lite/cancelProcess.jsp";

// Cancel API
$returnMsg = sendPost($realUrl.$path, $message);

$resultHashMap	= parseNameValueString($returnMsg); // 결과 메시지 파싱

// Cancel result
$TID			= $resultHashMap["TID"];			// TID
$resultCode		= $resultHashMap["ResultCode"];		// 결과코드
$resultMsg		= $resultHashMap["ResultMsg"];		// 결과메시지
$cancelDate		= $resultHashMap["CancelDate"];		// 취소일
$cancelTime		= $resultHashMap["CancelTime"];		// 취소시간
$cancelAmt		= $resultHashMap["CancelAmt"];   	// 취소금액

?>
<?php

/*
 *******************************************************
 * <HTTP POST request>
 * 아래의 함수는 이해를 돕기 위한 샘플로
 * 대 용량 처리의 성능을 보장 하지 않습니다.
 * 가맹점에 맞게 처리 하시기 바랍니다.!!
 *******************************************************
 */
function sendPost($url, $send_data) {
	$result = "";
	
	$url = parse_url($url);

	$ssl = "";
	$host = $url['host'];
	$path = $url['path'];
	
	if ($url['scheme'] == "https") {
		$ssl = "ssl://";
		$port = "443";
	} else {
		$port = "80";
	}
	
	// Socket connection.
	
	if (!$fp = fsockopen($ssl.$host, $port, $errno, $errstr, 5)) {
		echo "Can not connect host : errno=[".$errno."], errstr={".$errstr."}";
		exit;
	}
	
	// Send post data.

	fputs($fp, "POST ".$path." HTTP/1.1\r\n");
	fputs($fp, "Host: ".$host."\r\n");
	fputs($fp, "Content-type: application/x-www-form-urlencoded\r\n");
	fputs($fp, "Content-length: ".strlen($send_data)."\r\n");
	fputs($fp, "Connection:close" . "\r\n\r\n");
	fputs($fp, $send_data);
	
	// Receive data.

	$buffer = '';
	while(!feof($fp)) {
		$buffer .= fgets($fp, 128);
	}
	fclose($fp);
	
	//헤더와 컨텐츠(웹페이지에 표시되는 내용) 구분
	$result = explode("\r\n\r\n", $buffer, 2);
	
	$header = isset($result[0]) ? $result[0] : "";
	$content = isset($result[1]) ? $result[1] : "";
	
	return $content;
}

function parseNameValueString($plainText) {
	$exploded = explode('|', $plainText);
	foreach ($exploded as &$value) {
		list($key, $val) = explode('=', $value);
		$rtnArray[$key] = $val;
	}
	return $rtnArray;
}

?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=euc-kr" />
<title>NICEPAY :: ALIPAY 취소 결과</title>
<link rel="stylesheet" href="css/basic.css" type="text/css" />
<link rel="stylesheet" href="css/style.css" type="text/css" />
</head>
<body>
<table width="632" border="0" cellspacing="0" cellpadding="0" align="center">
  <tr>
  	<td >
  	  <table width="632" border="0" cellspacing="0" cellpadding="0" class="title">
        <tr>
          <td width="35">&nbsp;</td>
          <td>ALIPAY 취소 결과</td>
          <td>&nbsp;</td>
        </tr>
      </table>
    </td>
  </tr>
  <tr>
    <td align="left" valign="top" background="images/bodyMiddle.gif"><table width="632" border="0" cellspacing="0" cellpadding="0">
      <tr>
        <td width="35" height="10">&nbsp;</td> <!--상단여백 높이 10px -->
        <td width="562">&nbsp;</td>
        <td width="35">&nbsp;</td>
      </tr>
      <tr>
        <td height="30">&nbsp;</td>
        <td>취소 요청이 완료되었습니다.
        </td> 
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="15">&nbsp;</td> <!--컨텐츠와 컨텐츠 사이 간격 15px-->
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30">&nbsp;</td> 
        <td class="bold"><img src="images/bullet.gif" /> 취소내역을 확인하세요.</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td >&nbsp;</td>
        <td ><table width="562" border="0" cellspacing="0" cellpadding="0" class="talbeBorder" >
          <tr>
            <!-- 테이블 일반의 높이는 30px // 홀수행셀의 경우 class="thead01" 사용 -->
            <td width="100" height="30" id="borderBottom" class="thead01">거래 아이디</td> 
            <td id="borderBottom" >&nbsp;<?=$TID ?></td>
          </tr>
          <tr>
            <!-- 테이블 일반의 높이는 30px // 짝수행셀의 경우 class="thead01" 사용 -->
            <td width="100" height="30" id="borderBottom" class="thead01">결과 내용</td> 
            <td id="borderBottom" >&nbsp;[<?=$resultCode?>] <?=$resultMsg?></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">취소 금액</td> 
            <td id="borderBottom" >&nbsp;<?=$cancelAmt ?></td>
          </tr> 
	      <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">취소일</td> 
            <td id="borderBottom" >&nbsp;<?=$cancelDate ?></td>
          </tr>  	
	      <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">취소시간</td> 
            <td id="borderBottom" >&nbsp;<?=$cancelTime ?></td>
          </tr>  		  
        </table></td>
        <td height="15">&nbsp;</td>
      </tr>
      <tr>
        <td height="15"></td>  <!--컨텐츠와 컨텐츠 사이 간격 15px-->
        <td >&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td></td>
        <td class="comment">취소가 성공한 경우에는 다시 승인상태로 복구 할 수 없습니다..        
        </td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="10"></td>  <!--하단여백 높이 10px -->
        <td >&nbsp;</td>
        <td>&nbsp;</td>
      </tr>  
    </table></td>
  </tr>
  <tr>
    <td><img src="images/bodyBottom.gif" /></td>
  </tr>
</table>
</body>
</html>
