<?php
header("Content-Type:text/html; charset=euc-kr;");

$ResultCode		= $_REQUEST["ResultCode"];
$ResultMsg		= $_REQUEST["ResultMsg"];
$TID			= $_REQUEST["TID"];
$MID			= $_REQUEST["MID"];
$GoodsName		= $_REQUEST["GoodsName"];
$BuyerName		= $_REQUEST["BuyerName"];
$Moid			= $_REQUEST["Moid"];
$Amt			= $_REQUEST["Amt"];
$Currency		= $_REQUEST["Currency"];
$MallReserved	= $_REQUEST["MallReserved"];

?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=euc-kr" />
<title>NICEPAY :: ALIPAY 결제 요청 결과 (RETURN URL)</title>
<link rel="stylesheet" href="./css/basic.css" type="text/css" />
<link rel="stylesheet" href="./css/style.css" type="text/css" />
</head>
<body>
<form name="payForm" method="post" action="" >
<table style="width:632px;">
  <tr>
  	<td>
  	  <table class="title" style="width:632px;">
        <tr>
          <td width="35">&nbsp;</td>
          <td>ALIPAY 결제 요청 결과</td>
          <td>&nbsp;</td>
        </tr>
      </table>
    </td>
  </tr>
  <tr>
    <td align="left" valign="top" background="images/bodyMiddle.gif">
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
        			<td>결제 요청 결과페이지(ReturnURL) 샘플입니다.</td>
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
        <td class="bold"><img src="images/bullet.gif" /> ALIPAY 결제 요청 결과</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td >&nbsp;</td>
        <td>
        	<table class="talbeBorder" style="width:562px;">
	          <tr>
	            <td id="borderBottom" class="thead01 th"> 결과 코드</td> 
	            <td id="borderBottom" ><input name="ResultCode" type="text" value="<?=$ResultCode?>" /></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th"> 결과 메시지</td> 
	            <td id="borderBottom" ><input name="ResultMsg" type="text" value="<?=$ResultMsg?>" /></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th"> TID</td> 
	            <td id="borderBottom" ><input name="TID" type="text" size="40" value="<?=$TID?>" /></td>
	          </tr>
	           <tr>
	            <td id="borderBottom" class="thead01 th"> MID</td> 
	            <td id="borderBottom" ><input name="MID" type="text" value="<?=$MID?>" /></td>
	          </tr>
			  <tr>
	            <td id="borderBottom" class="thead01 th"> 상품명</td> 
	            <td id="borderBottom" ><input name="GoodsName" type="text" value="<?=$GoodsName?>"/></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th"> 구매자명</td> 
	            <td id="borderBottom" ><input name="BuyerName" type="text" value="<?=$BuyerName?>"/></td>
	          </tr> 
	          <tr>
	            <td id="borderBottom" class="thead01 th"> 주문번호</td> 
	            <td id="borderBottom" ><input name="Moid" type="text" value="<?=$Moid?>"/></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead02 th"> 금액</td> 
	            <td id="borderBottom" ><input name="Amt" type="text" value="<?=$Amt?>"/></td>
	          </tr>
	          <tr>
	            <td id="borderBottom" class="thead01 th"> 통화(KRW/USD)</td> 
	            <td id="borderBottom" ><input name="Currency" type="text" value="<?=$Currency?>" /></td>
	          </tr>
	           <tr>
	            <td id="borderBottom" class="thead01 th"> MallReserved</td> 
	            <td id="borderBottom" ><input name="MallReserved" type="text" value="<?=$MallReserved?>" /></td>
	          </tr>
	        </table>  
        </td>
        <td height="15">&nbsp;</td>
      </tr>
      <tr>
        <td height="15"></td>  
        <td >&nbsp;</td>
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td></td>
        <td class="comment" style="color: red;">실제 결제가 완료 된 상태가 아닙니다.<br><br/>
        <span class="bold" style="color: red;">RetryURL의 결과값으로 결제 처리를 해주시기 바랍니다.</span><br/>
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
    <td><img src="images/bodyBottom.gif" /></td>
  </tr>
</table>

</form>
</body>
</html>