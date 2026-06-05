<?php
include("../lib.php");

$con = connect_mysql();

$fm_category_sql = "SELECT * FROM fm_category WHERE category_code='00120007'";

$fm_category_res = mysqli_query($con,$fm_category_sql);
WHILE($fm_category = mysqli_fetch_array($fm_category_res)){
	$category_code=$fm_category['category_code'];
	$sql = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_category_link fbl LEFT JOIN fm_goods fg ON fbl.goods_seq=fg.goods_seq WHERE fbl.category_code='".$category_code."' AND fg.goods_view='look'"));

	$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_count WHERE kind='category' AND code='".$category_code."'"));

	if($check['cnt']==0){
		$query = "INSERT INTO fm_count SET
																		kind = 'category',
																		code = '".$category_code."',
																		totalcount = '".$sql['cnt']."'
		";

	}else{

		$query = "UPDATE fm_count SET
																		totalcount = '".$sql['cnt']."'
															WHERE kind = 'category' AND
																		code = '".$category_code."'
		";
	}
	mysqli_query($con,$query) or die (mysqli_error($con));
}
?>