<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");
$con=connect_mysql();

$sql = "SELECT * FROM fm_goods WHERE sale_seq='18'";
$res = mysqli_query($con,$sql);

while ($row = mysqli_fetch_array($res)) {
	$query = "UPDATE fm_goods_supply SET safe_stock='1' WHERE goods_seq='{$row['goods_seq']}'";
	mysqli_query($con,$query);
}