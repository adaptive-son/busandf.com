<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");

$con = connect_mysql();

$sql = "SELECT * FROM fm_goods_supply";
$res = mysqli_query($con,$sql);
$i=1;
WHILE($row=mysqli_fetch_array($res)){
	//해당 상품이 있는지 확인한다.
	$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_goods WHERE goods_seq='".$row['goods_seq']."'"));

	if($check['cnt']==0){
		//print_R("DELETE FROM fm_goods_supply WHERE supply_seq='".$row['supply_seq']."'");echo "<br />";
		//mysqli_query($con,"DELETE FROM fm_goods_supply WHERE supply_seq='".$row['supply_seq']."'");
		$i++;
	}
	
}
echo $i;
?>