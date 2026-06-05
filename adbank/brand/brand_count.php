<?php
include("../lib.php");

$con = connect_mysql();
$brand_code = "0167";

$sql = "SELECT * FROM fm_brand";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){
	$sql = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_brand_link fbl LEFT JOIN fm_goods fg ON fbl.goods_seq=fg.goods_seq WHERE fbl.category_code='".$row['category_code']."' AND fg.goods_view='look'"));
	$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_count WHERE kind='brand' AND code='".$row['category_code']."'"));

	if($check['cnt']==0){
		$query = "INSERT INTO fm_count SET
																		kind = 'brand',
																		code = '".$row['category_code']."',
																		totalcount = '".$sql['cnt']."'
		";

	}else{

		$query = "UPDATE fm_count SET
																		totalcount = '".$sql['cnt']."'
															WHERE kind = 'brand' AND
																		code = '".$row['category_code']."'
		";
	}
	mysqli_query($con,$query) or die (mysqli_error($con));
}
?>