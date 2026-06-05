<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");

$con = connect_mysql();

$sql = "SELECT * FROM fm_goods_supply WHERE option_seq='0'";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){
	$option_seq = mysqli_fetch_array(mysqli_query($con,"SELECT option_seq FROM fm_goods_option WHERE goods_seq='".$row['goods_seq']."'"));

	mysqli_query($con,"UPDATE fm_goods_supply SET option_seq='".$option_seq['option_seq']."' WHERE supply_seq='".$row['supply_seq']."'");

	//print_R("UPDATE fm_goods_supply SET option_seq='".$option_seq['option_seq']."' WHERE supply_seq='".$row['supply_seq']."'");
}
?>