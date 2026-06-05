<?php
header('Content-Type: text/html; charset=UTF-8');
include("./lib.php");

$con = connect_mysql();

$pg = $_POST['pg'];
$order_seq = $_POST['order_seq'];
$member_seq = $_POST['member_seq'];
$user_name = $_POST['user_name'];
$engName = $_POST['engName'];
$d_area = $_POST['d_area'];
$d_date = $_POST['d_date'];
$d_time = $_POST['d_time'];
$d_minute = $_POST['d_minute'];
$d_ship = $_POST['d_ship'];

if($order_seq=="") {
	alert_msg('정상적인 방법으로 이용하세요.');exit;
}
if($member_seq=="") {
	alert_msg('정상적인 방법으로 이용하세요.');exit;
}
if($user_name=="") {
	alert_msg("이름(한글)명은 필수 항목 입니다.");exit;
}
if($engName=="") {
	alert_msg("이름(영문)명은 필수 항목 입니다.");exit;
}
if($d_area=="") {
	alert_msg('출발지는 필수 항목 입니다.');exit;
}
if($d_date=="") {
	alert_msg('출발일은 필수 항목 입니다.');exit;
}
if($d_time=="") {
	alert_msg('출발시간은 필수 항목 입니다.');exit;
}
if($d_minute=="") {
	alert_msg('출발시간은 필수 항목 입니다.');exit;
}
if($d_ship=="") {
	alert_msg('편명은 필수 항목 입니다.');exit;
}

//fm_member table 업데이트
$sql = "update fm_member set 
	user_name='".iconv("utf8","euckr",$user_name)."'
	,engName='".$engName."'
WHERE member_seq = '".$member_seq."'
";
//echo $sql;exit;
$result = mysqli_query($con,$sql);
//fm_order table 업데이트
$sql = "update fm_order set
		d_area = '".$d_area."'
		, d_date = '".$d_date."'
		, d_time = '".$d_time."'
		, d_minute = '".$d_minute."'
		, d_ship = '".$d_ship."'
	WHERE order_seq = '".$order_seq."'
";
$result = mysqli_query($con,$sql);

$location = "/adbank/admin_exchange.php?pg=".$pg;
echo "<script>alert('수정되었습니다.');location.href='".$location."'</script>";