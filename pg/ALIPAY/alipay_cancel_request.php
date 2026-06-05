<?php
header("Content-Type:text/html; charset=euc-kr;");
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=euc-kr" />
<title>NICEPAY :: ALIPAY 취소 요청</title>
<link rel="stylesheet" href="css/basic.css" type="text/css" />
<link rel="stylesheet" href="css/style.css" type="text/css" />
<script type="text/javascript">

/**
nicepay
*/
function nicepay() {
	
	document.charset = "euc-kr";
	document.ccForm.action = "alipay_cancel_result.php";
	document.ccForm.submit();
}
</script>
</head>
<body>
<form name="ccForm" method="post">
<table width="632" border="0" cellspacing="0" cellpadding="0" align="center">
  <tr>
  	<td >
  	  <table width="632" border="0" cellspacing="0" cellpadding="0" class="title">
        <tr>
          <td width="35">&nbsp;</td>
          <td>ALIPAY 취소 요청</td>
          <td>&nbsp;</td>
        </tr>
      </table>
    </td>
  </tr>
  <tr>
    <td align="left" valign="top" background="images/bodyMiddle.gif">
    <table width="632" border="0" cellspacing="0" cellpadding="0">
      <tr>
        <td width="35" height="10">&nbsp;</td> 
        <td width="562">&nbsp;</td>
        <td width="35">&nbsp;</td>
      </tr>
      <tr>
        <td height="30">&nbsp;</td>
        <td> <br> </td> 
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="15">&nbsp;</td> 
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td height="30">&nbsp;</td> 
        <td class="bold"><img src="images/bullet.gif" /> 정보를 기입하신 후 확인버튼을 눌러주십시오.</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td >&nbsp;</td>
        <td ><table width="562" border="0" cellspacing="0" cellpadding="0" class="talbeBorder" >
		  <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* MID</td> 
            <td id="borderBottom" ><input name="MID" type="text" value="YST000029m"/></td>
          </tr>
		  <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* 거래번호(TID)</td> 
            <td id="borderBottom" ><input name="TID" type="text" size="40" value=""/></td>
          </tr>
		  <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 취소금액</td> 
            <td id="borderBottom" ><input name="CancelAmt" type="text" value="100"/></td>
          </tr>
		  <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* 취소사유</td> 
            <td id="borderBottom" ><input name="CancelMsg" type="text" value="고객 요청"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 취소비밀번호</td> 
            <td id="borderBottom" ><input name="CancelPwd" type="password" value=""/></td>
          </tr>
		  <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">부분취소여부</td> 
            <td id="borderBottom" ><input name="PartialCancelCode" type="text" value="0"/> (0: 전체 취소)</td>
          </tr>		 
        </table></td>
        <td height="15">&nbsp;</td>
      </tr>
      <tr>
      	<td height="60"></td>
        <td class="btnCenter"><input type="button" value="요청하기" onClick="nicepay();" /></td> <!-- 하단에 버튼이 있는경우 버튼포함 여백 높이 30px -->
      	<td>&nbsp;</td>
      </tr>
      <tr>
        <td height="15"></td>  
        <td >&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td></td>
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
    <td><img src="images/bodyBottom.gif" /></td>
  </tr>
</table>
</form>
</body>
</html>