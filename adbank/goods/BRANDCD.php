<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");

$con = connect_mysql();

$sql = "SELECT * FROM fm_goods WHERE BRANDCD IS NULL";
$res = mysqli_query($con,$sql) or die (mysqli_error($con));
WHILE($row=mysqli_fetch_array($res)){
	$SSPMASTDATA = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM SSPMAST WHERE SPCODE='".$row['goods_code']."' AND JUMCD='30'"));

	$query = "UPDATE fm_goods SET 
														JUMCD = '30',
														BRANDCD = '".$SSPMASTDATA['BRANDCD']."',
														ref_no = '".$SSPMASTDATA['REF_NO']."'
												WHERE goods_seq='".$row['goods_seq']."'
	";
	mysqli_query($con,$query) or die (mysqli_error($con));
}
?>