<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include('/home/waykiki/adbank/lib.php');
include('/home/waykiki/adbank/ora11g_conn.php');

$odb = new ora11g();
$odb->con();

$con = connect_mysql();

$sql = "SELECT * FROM fm_goods";
$res = mysqli_query($con,$sql);

WHILE($row=mysqli_fetch_array($res)){
	$stock=0;
	$goods_code = $row['goods_code'];
	$no = $row['goods_seq'];
	$thismonth = date("Ym");

	$sql = "SELECT * FROM V_STKREAL WHERE JUMCD='30' AND STOCK='03' AND SPCODE ='".$goods_code."' AND substr(STOCK_DT,0,6) =".$thismonth."  ORDER BY STOCK_DT DESC ";
	$rows = $odb->querys($sql);

	//안전재고 가져오기 
	$safe_stock = mysqli_fetch_array(mysqli_query($con,"SELECT safe_stock FROM fm_goods_supply WHERE goods_seq='".$no."'"));
	$safe_stock = $safe_stock['safe_stock'];

	if(count($rows)>0){
		foreach($rows as $data){
			$stock = $stock + ($data['JG_QTY']+$data['MP_QTY']-$data['BC_QTY']-$data['MC_QTY']);
		}
	}else{
		$stock=0;
	}

	if($stock > 0){
		$stock = $stock - $safe_stock;
	}

	$fm_goods_update = mysqli_query($con,"UPDATE fm_goods SET tot_stock='".$stock."' WHERE goods_seq='".$row['goods_seq']."'") or die (mysql_error($con));
	$fm_goods_supply = mysqli_query($con,"UPDATE fm_goods_supply SET stock='".$stock."' WHERE goods_seq='".$row['goods_seq']."'") or die (mysql_error($con));

	//품절여부

	if($stock>0){
		mysqli_query($con,"UPDATE fm_goods SET goods_status='normal' WHERE goods_seq='".$row['goods_seq']."'");
	}else{
		mysqli_query($con,"UPDATE fm_goods SET goods_status='runout' WHERE goods_seq='".$row['goods_seq']."'");
	}
	
}

?>