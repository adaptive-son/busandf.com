<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

ini_set('memory_limit','512M');

//DB연동
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f!";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$handle = fopen("brand_per.csv", "r"); 
while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) { 

	$use_emoney = str_replace("%","",$data[4]);
	$brand_cd = $data[0];
	$sql = "UPDATE fm_goods SET
							fm_use_emoney = '".$use_emoney."'
					WHERE BRANDCD = '".$brand_cd."'
	";
//print_R($sql);exit;
	//mysqli_query($con,$sql);
/*
	$sql2 = "UPDATE fm_goods_option SET 
									consumer_price = '".$consumer_price."',
									price = '".$price."'
							WHERE goods_seq = '".$goods_seq."'
	";
	//mysqli_query($con,$sql2);

	$sql3 = "UPDATE fm_goods_supply SET
									supply_price = '".$supply_price."',
									stock = '".$stock."'
								WHERE goods_seq = '".$goods_seq."'
	";

	//mysqli_query($con,$sql3);
		//mysqli_query($con,$sql) or die(mysqli_error());
		//exit;
	
*/
 } 
 fclose($handle); 
?>