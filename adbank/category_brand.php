<?php
include('./lib.php');

$con = connect_mysql();

$sql = "SELECT * FROM fm_category_link ORDER BY category_link_seq";
$res = mysqli_query($con,$sql);
WHILE($row = mysqli_fetch_array($res)){
	//브랜드 가져오기

	$brand = mysqli_fetch_array(mysqli_query($con,"SELECT category_code FROM fm_brand_link WHERE goods_seq='$row[goods_seq]'"));
	$brand_code = $brand['category_code'];

	$check = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_catgory_brand WHERE category_code='$row[category_code]' AND brand_code='$brand_code'"));

	if($brand_code && $check['brand_code']==""){
		//mysqli_query($con,"INSERT INTO fm_category_brand SET category_code='$row[category_code]',brand_code='$brand_code'");
	}
}
?>