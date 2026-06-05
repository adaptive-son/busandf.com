<?php
include("../lib.php");

$con = connect_mysql();

$member_seq = $_GET['member_seq'];
$d_ship = $_GET['d_ship'];
$departure_area = $_GET['departure_area'];
$departure_date = $_GET['departure_date'];
$departure_time = $_GET['departure_time'];
$departure_minute = $_GET['departure_minute'];

$totalprice = $_GET['totalprice'];

//해당 날짜로 구매한 내역을 가지고 온다.
$sql = "SELECT * FROM fm_order WHERE member_seq='".$member_seq."' AND d_ship='".$d_ship."' AND d_area='".$departure_area."' AND d_date='".$departure_date."' AND d_time='".$departure_time."' AND d_minute='".$departure_minute."'";

$res = mysqli_query($con,$sql) or die (mysqli_error($con));
WHILE($row = mysqli_fetch_array($res)){
	$totalPriceD = $totalPriceD + $row['settleprice'];
}

//회원 국가 정보를 가지고 온다.
$memberData = mysqli_fetch_array(mysqli_query($con,"SELECT nationality FROM fm_member WHERE member_seq='".$member_seq."'"));

$totalAmount = $totalPriceD + $totalprice;
$str = "Y";

if($memberData['nationality']=="KOR"){
	if($totalAmount>5000){$str = "N";}
}
echo $str;
?>