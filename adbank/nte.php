<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

//DB¿¬µ¿
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);
mysqli_set_charset($con,"utf8");

$sql = "SELECT * FROM fm_goods WHERE sale_seq='18'";
$res = mysqli_query($con,$sql) or die(mysqli_error($con));
WHILE($row = mysqli_fetch_array($res)){
	$tot_stock = $row['tot_stock'];
	//echo $tot_stock;exit;
	$safe_stock = $tot_stock + 1;
	$query = "UPDATE fm_goods_supply SET safe_stock='{$safe_stock}' WHERE goods_seq='{$row['goods_seq']}' ";
	//print_r($query);echo '<br />';
	mysqli_query($con,$query);
}
?>