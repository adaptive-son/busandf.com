<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");
$con = connect_mysql();
$sql = "SELECT * FROM fm_goods_list_summary A LEFT JOIN fm_brand_link B ON A.goods_seq=B.goods_seq WHERE brand_title=''";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){

	$brand = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_brand WHERE category_code='$row[category_code]'"));

	$query = "UPDATE fm_goods_list_summary SET brand_title='$brand[title]' WHERE goods_seq='$row[goods_seq]' AND platform='$row[platform]'";
mysqli_query($con,$query) or die(mysqli_error());
}