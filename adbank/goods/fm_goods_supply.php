<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");

$con = connect_mysql();

$sql = "SELECT * FROM fm_goods WHERE goods_code='2150119002095' or goods_code='2150119002149' or goods_code='2150119002225' or goods_code='2150119002227' or goods_code='2150119002246'";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){
	//등록된 상품이 등록이 되어 있는지 확인 한다.
	$fm_goods_supply_sql = "SELECT * FROM fm_goods_supply WHERE goods_seq ='".$row['goods_seq']."'";
	$fm_goods_supply_res = mysqli_query($con,$fm_goods_supply_sql);
	$fm_goods_supply_rows = mysqli_num_rows($fm_goods_supply_res);

	$goods_option_sql = "SELECT option_seq FROM fm_goods_option WHERE goods_seq = '".$row['goods_seq']."'";
	$goods_option_res = mysqli_query($con,$goods_option_sql);
	$goods_option = mysqli_fetch_array($goods_option_res);
	
	$check_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods_supply WHERE goods_seq='$row[goods_seq]'"));

	if(!$check_data['goods_seq']){
		if($fm_goods_supply_rows==0){
			$query = "INSERT INTO fm_goods_supply SET
												goods_seq = '".$row['goods_seq']."',
												option_seq = '".$goods_option['option_seq']."',
												suboption_seq = NULL,
												supply_price = '0.00',
												supply_price_krw = '0',
												exchange_rate = '0.00',
												stock = '1',
												badstock = '0',
												reservation15='0',
												reservation25='0',
												ablestock15 = NULL,
												safe_stock = '0',
												total_supply_price = '0.00',
												total_stock = '1',
												total_badstock = '0'
			";
			mysqli_query($con,$query);
		}
	}
}
?>