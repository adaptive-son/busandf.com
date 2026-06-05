<?php
include("../lib.php");

$con = connect_mysql();
$brand_code = "0508";

$sql = "SELECT * FROM fm_brand_link Where category_code='0508'";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){
	$update_sql = "UPDATE fm_goods SET BRANDCD='0508' WHERE goods_seq='{$row['goods_seq']}'";
	mysqli_query($con,$update_sql);
}
?>