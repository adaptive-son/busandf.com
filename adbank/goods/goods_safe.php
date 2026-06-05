<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");
$con=connect_mysql();

$row = 0; 
$handle = fopen("safe.csv", "r"); 

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
	$goods_code=str_replace("-","",$data[0]);
	if($row>0){
		$goods_seq = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$goods_code."'"));

		$query = "UPDATE fm_goods_supply SET safe_stock='".$data[1]."' WHERE goods_seq='".$goods_seq['goods_seq']."'";
		//print_R($query);exit;
		mysqli_query($con,$query) or die(mysql_error($con));
	}
	$row++;
}