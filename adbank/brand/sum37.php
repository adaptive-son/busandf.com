<?php
include("../lib.php");

$con = connect_mysql();

$goods_array = array(
"2150117000591",
"2150117000592",
"2150117000600",
"2150117000571",
"2150117000572",
"2150117000573",
"2150117000574",
"2150117000575",
"2150117000576",
"2150117000578",
"2150117000579",
"2150117000580",
"2150117000581",
"2150117000582",
"2150117000583",
"2150117000584",
"2150117000585",
"2150117000586",
"2150117000587",
"2150117000593",
"2150117000594",
"2150117000595",
"2150118000804",
"2150118000805",
"2150317000392",
"2150317000393",
"2150317000394"
);

$brand_code = "0613";

foreach($goods_array as $goods){
	$goodsData = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods WHERE goods_code='".$goods."'"));

	$check = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_brand_link WHERE goods_seq='".$goodsData['goods_seq']."' AND category_code='".$brand_code."'"));

	if(!$check['category_link_seq']){
		$query = "INSERT INTO fm_brand_link SET
																			goods_seq = '".$goodsData['goods_seq']."',
																			link = '1',
																			category_code='".$brand_code."',
																			regist_date=now()
		";
		mysqli_query($con,$query);
	}
}
?>