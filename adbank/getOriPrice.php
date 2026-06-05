<?php
ini_set('memory_limit','512M');
include($_SERVER['DOCUMENT_ROOT'].'/adbank/ora11g_conn.php');
include($_SERVER['DOCUMENT_ROOT'].'/adbank/lib.php');
$odb = new ora11g();
$odb->con();

$con = connect_mysql();

$sql = "SELECT * FROM fm_goods";
$res = mysqli_query($con,$sql);

WHILE($row=mysqli_fetch_array($res)){
	$stock =0;
	$goods_code = $row['goods_code'];
	$no = $row['goods_seq'];

	$thismonth = date("Ym");

	$sql = "SELECT * FROM SPRCHIS WHERE JUMCD='30' AND SPCODE='$goods_code'";
	$rows = $odb->querys($sql);
	
	$supply_price = $rows[0]['JS_WONGA_D'];

	$query = "UPDATE fm_goods_supply SET supply_price='{$supply_price}' WHERE goods_seq='{$no}'";

	//mysqli_query($con,$query) or die(mysqli_error($con));
}

?>