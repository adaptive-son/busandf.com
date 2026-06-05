<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

ini_set('memory_limit','512M');

//DB연동
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$handle = fopen("goods_data.csv", "r"); 
while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) { 

	$goods_code = str_replace("-","",$data[3]);
	$consumer_price = $data[6];
	$price = $data[6];
	$stock = $data[7];
	$supply_price = $data[5];

	$goods_seq = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$goods_code."'"));

	$goods_seq = $goods_seq['goods_seq'];

	$sql = "UPDATE fm_goods SET
							tot_stock = '".$stock."',
							default_consumer_price = '".$consumer_price."',
							default_price = '".$price."'
					WHERE goods_code = '".$goods_code."'
	";

	//mysqli_query($con,$sql);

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
	

 } 
 fclose($handle); 
?>