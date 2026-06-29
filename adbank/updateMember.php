<?php
header('Content-Type: text/html; charset=UTF-8');
include("./auth_check.php");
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

$key = DB_AES_KEY;

//fm_member table 업데이트
$stmt = $con->prepare("UPDATE fm_member SET user_name=HEX(AES_ENCRYPT(?, ?)), engName=? WHERE member_seq=?");
$stmt->bind_param("ssss", $user_name, $key, $engName, $member_seq);
$stmt->execute();
$stmt->close();

//fm_order table 업데이트
$stmt = $con->prepare("UPDATE fm_order SET d_area=HEX(AES_ENCRYPT(?, ?)), d_date=HEX(AES_ENCRYPT(?, ?)), d_time=HEX(AES_ENCRYPT(?, ?)), d_minute=HEX(AES_ENCRYPT(?, ?)), d_ship=HEX(AES_ENCRYPT(?, ?)) WHERE order_seq=?");
$stmt->bind_param("sssssssssss", $d_area, $key, $d_date, $key, $d_time, $key, $d_minute, $key, $d_ship, $key, $order_seq);
$stmt->execute();
$stmt->close();

$location = "/adbank/admin_exchange.php?pg=".(int)$pg;
echo "<script>alert('수정되었습니다.');location.href='".htmlspecialchars($location, ENT_QUOTES, 'UTF-8')."'</script>";