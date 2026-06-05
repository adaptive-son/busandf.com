<?php
include("../lib.php");

$member_seq = $_GET['member_seq'];
if(!$member_seq) $str = "900";

$con = connect_mysql();
$today = date("Y-m-d");

$sql = "SELECT count(*) as cnt FROM fm_emoney WHERE member_seq='".$member_seq."' AND event_seq='28' AND limit_date='$today'";
$res = mysqli_query($con,$sql) or die(mysqli_error($con));
$row = mysqli_fetch_array($res);
if($row['cnt']>0){ //이미 적립금이 지금 되었을 때
	$str = "100";
}else{
	$query = "INSERT INTO fm_emoney SET
																member_seq = '".$member_seq."',
																type = 'direct',
																gb = 'plus',
																emoney = '3000.00',
																memo = '".$memo."',
																regist_date= now(),
																manager_seq = '1',
																limit_date = '".$today."',
																remain = '3000.00',
																event_seq = '28'
	";
	$result = mysqli_query($con,$query);
	if($result){
		$memo = iconv("utf8","euckr","적립금 $3,000을 드립니다.");
		mysqli_query($con,"UPDATE fm_member SET emoney=emoney+3000 WHERE member_seq='".$member_seq."'");
	
		$str = "0";
	}else{
		$str = "110";
	}
}
echo $str;
?>