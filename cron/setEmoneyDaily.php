<?php
/**
** 지나간 이머니 삭제 처리
**/

error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include('/home/waykiki/adbank/lib.php');
$today = time();
$con = connect_mysql();
$sql = "SELECT * FROM fm_emoney WHERE UNIX_TIMESTAMP(limit_date) < '".$today."' AND limit_date is NOT NULL";
$res = mysqli_query($con,$sql);
WHILE($row = mysqli_fetch_array($res)){
	$query = "UPDATE fm_emoney SET remain='0' WHERE emoney_seq='".$row['emoney_seq']."'";
	mysqli_query($con,$query);
}
?>