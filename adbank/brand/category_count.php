<?php
include("../lib.php");

$con = connect_mysql();
$brand_code = "000900010005";

$sql = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_brand_link fbl LEFT JOIN fm_goods fg ON fbl.goods_seq=fg.goods_seq WHERE fbl.category_code='".$brand_code."' AND fg.goods_view='look'"));
print_R("SELECT count(*) as cnt FROM fm_brand_link fbl LEFT JOIN fm_goods fg ON fbl.goods_seq=fg.goods_seq WHERE fbl.category_code='".$brand_code."' AND fg.goods_view='look'");exit;
$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_count WHERE kind='category' AND code='".$brand_code."'"));
if($check['cnt']==0){
	$query = "INSERT INTO fm_count SET
																	kind = 'category',
																	code = '".$brand_code."',
																	totalcount = '".$sql['cnt']."'
	";

}else{

	$query = "UPDATE fm_count SET
																	totalcount = '".$sql['cnt']."'
														WHERE kind = 'category' AND
																	code = '".$brand_code."'
	";
}
mysqli_query($con,$query) or die (mysqli_error($con));
?>