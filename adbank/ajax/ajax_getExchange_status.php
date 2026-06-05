<?php
	error_reporting(E_ALL);
	ini_set("display_errors", 1);

	include("../lib.php");
	$exchangeNo = $_GET['exchangeNo'];

	$con = connect_mysql();
	$sql = "UPDATE fm_order_print SET print_yn='Y' WHERE exchNo='".$exchangeNo."'";
	mysqli_query($con,$sql);

	mysqli_query($con, "update fm_order set step = '35' where order_seq='$_GET[order_seq]'");
	mysqli_query($con, "update fm_order_item_option set step = '35' where order_seq='$_GET[order_seq]'");
?>