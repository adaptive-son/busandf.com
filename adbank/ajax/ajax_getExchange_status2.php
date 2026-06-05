<?php
	error_reporting(E_ALL);
	ini_set("display_errors", 1);

	include("../lib.php");
	$exchangeNo = $_GET['exchangeNo'];

	$con = connect_mysql();
	$sql = "UPDATE fm_order_print SET print1_yn='Y' WHERE exchNo='".$exchangeNo."'";
	mysqli_query($con,$sql);
?>