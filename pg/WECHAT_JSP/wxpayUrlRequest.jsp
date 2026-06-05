<%@ page contentType="text/html; charset=euc-kr" %>
<%@ page language="java" import="java.net.InetAddress" %>
<%@ page language="java" import="java.text.SimpleDateFormat" %>
<%@ page language="java" import="java.util.Date" %>

<% request.setCharacterEncoding("euc-kr"); %>
<% response.setContentType("text/html; charset=euc-kr"); %>

<% 

InetAddress inet = InetAddress.getLocalHost();
String MID = "YST000028m";
String tid = genTID(MID, "20", "01");
String RedirectURL =  "";
String AMT = "10";
%>
<%!
/* 일자+시간은 현재 Date(mills) 값으로 셋팅. 맨 뒤 4자리 값은 나노초(소수점 이하 4자리)값으로 셋팅 */
	public  String genTID(String mid, String svcCd, String svcPrdtCd) {

		SimpleDateFormat sdfyyMMddHHmmss = new SimpleDateFormat("yyMMddHHmmss");

		long mills = System.currentTimeMillis();
		long nano = System.nanoTime();

		String aa = String.valueOf(nano);
		int len = aa.length();

		StringBuffer sb = new StringBuffer();
		sb.append(mid);
		sb.append(svcCd);
		sb.append(svcPrdtCd);
		sb.append(sdfyyMMddHHmmss.format(new Date(mills)));
		sb.append(aa.substring(len - 9, len - 9 + 4));
		return sb.toString();
	}
	
%>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=euc-kr" />
<title>상점 wx_code 요청</title>
<link rel="stylesheet" href="https://staging.nicepay.co.kr/css/basic.css" type="text/css" />
<link rel="stylesheet" href="https://staging.nicepay.co.kr/css/style.css" type="text/css" />

<script language="javascript">

/**
nicepay
*/  
function nicepay() {
    
    var realUrl = "https://web.nicepay.co.kr/lite/tenpay/wxcodeRequest.jsp";
	document.payForm.action = realUrl ;
    document.payForm.submit();
}
</script>
</head>
<body>
<br>
<br>
<form name="payForm" method="post">
<table width="632" border="0" cellspacing="0" cellpadding="0" align="center">
  <tr>
  	<td >
  	  <table width="632" border="0" cellspacing="0" cellpadding="0" class="title">
        <tr>
          <td width="35">&nbsp;</td>
          <td>[위챗 공중계정] WX Code 요청 </td>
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
        <td class="bold"><img src="images/bullet.gif" /> 가맹점측 WX Code 요청
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td >&nbsp;</td>
        <td ><table width="562" border="0" cellspacing="0" cellpadding="0" class="talbeBorder" >
		  <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* TID</td> 
            <td id="borderBottom" ><input name="TID" type="text" value="<%=tid%>"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* MID</td> 
            <td id="borderBottom" ><input name="MID" type="text" value="<%=MID%>"/></td>
          </tr> 
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* AMT</td> 
            <td id="borderBottom" ><input name="AMT" type="text" value="<%=AMT%>"/></td>
          </tr>  
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* RedirectURL</td> 
            <td id="borderBottom" ><input name="RedirectURL" type="text" value="<%=RedirectURL%>"/></td>
          </tr> 
        </table></td>
        <td height="15">&nbsp;</td>
      </tr>
      <tr>
      	<td height="60"></td>
        <td class="btnCenter"><input type="button" value="요청하기" onClick="nicepay();"></td> <!-- 하단에 버튼이 있는경우 버튼포함 여백 높이 30px -->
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


<input type="hidden" name = "OnOffCl" value = "0" /> <!-- 온/오프 구분 '0' 고정 -->
<input type="hidden" name = "TransCl" value = "2" /> <!-- 거래 구분 '2' 고정 -->

</form>
</body>
</html>
