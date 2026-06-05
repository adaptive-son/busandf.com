<?php
include("./lib.php");

$con = connect_mysql();

$sql = "SELECT A.goods_seq, B.ref_no FROM fm_goods A LEFT JOIN SSPMAST B ON A.goods_code=B.SPCODE";

$res = mysqli_query($con,$sql) or die (mysql_error($con));
WHILE($row = mysqli_fetch_array($res)){
	$ref_no = addslashes($row['ref_no']);
	$query = "UPDATE fm_goods SET ref_no='".$ref_no."' WHERE goods_seq='".$row['goods_seq']."'";
	//echo $query;exit;
	mysqli_query($con,$query);
}