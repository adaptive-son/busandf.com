<?php
include("../lib.php");

$con = connect_mysql();


$brand_code = "0167";
$sql = "SELECT * FROM fm_goods WHERE BRANDCD='300040'";
$res = mysqli_query($con,$sql);
WHILE($goods=mysqli_fetch_array($res)){

	$check = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_brand_link WHERE goods_seq='".$goods['goods_seq']."' AND category_code='".$brand_code."'"));

	if(!$check['category_link_seq']){
		$query = "INSERT INTO fm_brand_link SET
																			goods_seq = '".$goods['goods_seq']."',
																			link = '1',
																			category_code='".$brand_code."',
																			regist_date=now()
		";
		mysqli_query($con,$query);
	}
} 
?>