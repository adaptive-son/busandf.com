<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

//DB연동
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f!";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$sql = "SELECT * FROM fm_goods a LEFT JOIN fm_brand_link b on a.goods_seq=b.goods_seq WHERE b.category_code='0617'";

$res = mysqli_query($con,$sql);
WHILE($row = mysqli_fetch_array($res)){
	$query = "UPDATE fm_goods SET sale_seq='3' WHERE goods_seq='$row[goods_seq]'";

	mysqli_query($con,$query);
}

?>