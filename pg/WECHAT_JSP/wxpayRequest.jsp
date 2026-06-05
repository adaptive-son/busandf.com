<%@ page contentType="text/html; charset=euc-kr" %>
<%@ page language="java" import="java.net.InetAddress" %>
<%@ page language="java" import="java.text.SimpleDateFormat" %>
<%@ page language="java" import="java.util.Date" %>

<% request.setCharacterEncoding("euc-kr"); %>
<% response.setContentType("text/html; charset=euc-kr"); %>

<% 

InetAddress inet = InetAddress.getLocalHost();
String mid = "YST000028m";
String licKey = "b9YhMqXplR/JOGXaF7WKPs29rjPadNrKHj8x6HRg1W6IetCkWuLfWK3NDq7VAymqbyqic9pczuUGSWxy6+bj6Q==";


String tid = request.getParameter("TID");
String wx_code = "wx_code="+request.getParameter("wx_code");
String moid = genTID(mid, "20", "01");

String returnURL =  "https://web.nicepay.co.kr/lite/tenpay/wxOfficialAccountRequest.jsp";
String resultURL =	"";
String RedirectURL = "";
String closeURL = "";
String retryURL = "";
String imgURL = "";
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
<title>상점 결제인증 요청</title>
<link rel="stylesheet" href="https://staging.nicepay.co.kr/css/basic.css" type="text/css" />
<link rel="stylesheet" href="https://staging.nicepay.co.kr/css/style.css" type="text/css" />

<script language="javascript">

/**
nicepay
*/  
function nicepay() {
    document.charset = "euc-kr";
    
    var realUrl = "https://web.nicepay.co.kr/lite/tenpay/tenpayProcess.jsp";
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
          <td>위챗 공중계정[가맹점 결제요청 페이지]</td>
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
        <td class="bold"><img src="images/bullet.gif" /> 위챗 공중계정[가맹점측 결제요청 페이지]
        <td>&nbsp;</td>
      </tr>
      <tr>
        <td >&nbsp;</td>
        <td ><table width="562" border="0" cellspacing="0" cellpadding="0" class="talbeBorder" >
        <tr>
            <!-- 테이블 일반의 높이는 30px // 짝수행셀의 경우 class="thead02" 사용 -->
            <td width="100" height="30" id="borderBottom" class="thead01"> CharSet</td> 
			<td id="borderBottom" >
                <select name="CharSet">
                	<option value="utf-8" >utf-8</option>
                    <option value="euc-kr" selected="selected">euc-kr</option>
                </select>
			</td>
		  </tr>
		  <tr>
            <!-- 테이블 일반의 높이는 30px // 짝수행셀의 경우 class="thead02" 사용 -->
            <td width="100" height="30" id="borderBottom" class="thead01"> TEST Flag</td> 
			<td id="borderBottom" >
                <select name="testFlag">
                	<option value="FALSE" selected="selected">FALSE</option>
                    <option value="TRUE">TRUE</option>
                </select>
			</td>
		  </tr>
		  <tr>
            <!-- 테이블 일반의 높이는 30px // 짝수행셀의 경우 class="thead02" 사용 -->
            <td width="100" height="30" id="borderBottom" class="thead01"> 인터페이스 타입</td> 
			<td id="borderBottom" >
                <select name="InterfaceType">
                	<option value="MW">MW</option>
                    <option value="PW">PW</option>
                    <option value="MJ" selected="selected">MJ</option>
                </select>
			</td>
		  </tr>
		  <tr>
            <!-- 테이블 일반의 높이는 30px // 짝수행셀의 경우 class="thead02" 사용 -->
            <td width="100" height="30" id="borderBottom" class="thead02"> 구매자 인증 타입 </td> 
			<td id="borderBottom" >
                <select name="PaygateCode">
					<option value="CNW">WeChatPay</option>
                </select>
			</td>
		  </tr>
		  <tr>
            <!-- 테이블 일반의 높이는 30px // 짝수행셀의 경우 class="thead02" 사용 -->
            <td width="100" height="30" id="borderBottom" class="thead02"> 통화코드 </td> 
			<td id="borderBottom" >
                <select name="Currency">
					<option value="KRW">KRW</option>
					<option value="USD">USD</option>
                </select>
			</td>
		  </tr>
		  <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* TID</td> 
            <td id="borderBottom" ><input name="TID" type="text" value="<%=tid%>"/></td>
          </tr> 
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* 상점아이디</td> 
            <td id="borderBottom" ><input name="MID" type="text" value="<%=mid%>"/></td>
          </tr> 
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 상점키</td> 
            <td id="borderBottom" ><input name="EncodeKey" type="text" value="<%=licKey%>"/></td>
          </tr>
	  <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 상품코드</td> 
            <td id="borderBottom" ><input name="GoodsCode" type="text" value="tp_gd001"/></td>
          </tr>
	  <tr>
	    <td width="100" height="30" id="borderBottom" class="thead02">* 상품카테고리</td>
            <td id="borderBottom" ><input name="GoodsGroup" type="text" value="TOY^1"/></td>	
	  </tr>
	  <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* 상품명</td> 
            <td id="borderBottom" ><input name="GoodsName" type="text" value="Teddy Bear"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 상품가격[USD]</td> 
            <td id="borderBottom" ><input name="Amt" type="text" value="10"/></td>
          </tr>
          <tr>
          	<td width="100" height="30" id="borderBottom" class="thead02">* ExchangeAmt</td> 
          	<td><input name=";Amt" type="text" value="10"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">상품주문번호</td> 
            <td id="borderBottom" ><input name="Moid" type="text" value="<%=moid%>"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 구매자명</td> 
            <td id="borderBottom" ><input name="BuyerName" type="text" value="홍길동"/></td>
          </tr> 
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* 구매자 이메일</td> 
            <td id="borderBottom" ><input name="BuyerEmail" type="text" value="test@abc.com"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 구매자 전화번호</td> 
            <td id="borderBottom" ><input name="BuyerTel" type="text" value="12345678"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* ReturnURL</td> 
            <td id="borderBottom" ><input name="ReturnURL" type="text" value="<%=returnURL%>"/></td>
          </tr> 
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* RetryURL</td> 
            <td id="borderBottom" ><input name="RetryURL" type="text" value="<%=retryURL%>"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* ResultURL</td> 
            <td id="borderBottom" ><input name="ResultURL" type="text" value="<%=resultURL%>"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* RedirectURL</td> 
            <td id="borderBottom" ><input name="RedirectURL" type="text" value="<%=RedirectURL%>"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* closeURL</td> 
            <td id="borderBottom" ><input name="closeURL" type="text" value="<%=closeURL%>"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* imgURL</td> 
            <td id="borderBottom" ><input name="imgURL" type="text" value="<%=imgURL%>"/></td>
          </tr> 
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead02">* 몰 IP</td> 
            <td id="borderBottom" ><input name="MallIP" type="text" value="<%=inet.getHostAddress()%>"/></td>
          </tr> 
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* 유저 IP</td> 
            <td id="borderBottom" ><input name="UserIP" type="text" value="<%=request.getRemoteAddr()%>"/></td>
          </tr>
          <tr>
            <td width="100" height="30" id="borderBottom" class="thead01">* MallReserved</td> 
            <td id="borderBottom" ><input name="MallReserved" type="text" value="<%=wx_code%>"/></td>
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
