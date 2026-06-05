<?php
header("Content-Type:text/html; charset=euc-kr;");

/*
* 결제 응답 페이지 (RetryURL) - 결제 처리 페이지
*/

$ResultCode	= $_REQUEST["ResultCode"];
$ResultMsg	= $_REQUEST["ResultMsg"];
$TID		= $_REQUEST["TID"];
$MID		= $_REQUEST["MID"];

/** 위의 응답 데이터 외에도 전문 Header와 개별부 데이터 Get 가능 */
if ($ResultCode == "0000") {
   // 결제 성공시 DB처리 하세요.
	$Amt			= $_REQUEST["Amt"];
	$AuthCode		= $_REQUEST["AuthCode"];
	$AuthDate		= $_REQUEST["AuthDate"];
	$BuyerName		= $_REQUEST["BuyerName"];
	$GoodsName		= $_REQUEST["GoodsName"];
	$Moid			= $_REQUEST["Moid"];
	$Currency		= $_REQUEST["Currency"];
	$MallReserved	= $_REQUEST["MallReserved"];
	echo "OK";
} else {
	echo "fail";
   // 결제 실패시 DB처리 하세요.
}

?>
