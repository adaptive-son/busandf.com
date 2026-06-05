<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");

$con = connect_mysql();

$sql = "SELECT * FROM fm_goods WHERE goods_code='2150119002095' or goods_code='2150119002149' or goods_code='2150119002225' or goods_code='2150119002227' or goods_code='2150119002246'";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){
	$check = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods_option WHERE goods_seq='$row[goods_seq]'"));

	if(!$check['goods_code']){
		$query = "INSERT INTO fm_goods_option SET
																					goods_seq = '$row[goods_seq]'
		";
		mysqli_query($con,$query);
	}
}
?>