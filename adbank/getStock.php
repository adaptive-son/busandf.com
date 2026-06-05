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

	$sql = "SELECT * FROM V_STKREAL WHERE JUMCD='30' AND STOCK='03' AND SPCODE ='".$goods_code."' AND substr(STOCK_DT,0,6) =".$thismonth."  ORDER BY STOCK_DT DESC ";

	$rows = $odb->querys($sql);
	//print_R("SELECT safe_stock FROM fm_goods_supply WHERE goods_seq='".$no."'");exit;
	//안전재고 가져오기 
	$safe_stock = mysqli_fetch_array(mysqli_query($con,"SELECT safe_stock FROM fm_goods_supply WHERE goods_seq='".$no."'"));
	$safe_stock = $safe_stock['safe_stock'];

	if(count($rows)>0){
		foreach($rows as $data){
			$JG_QTY = $data['JG_QTY'] ? $data['JG_QTY'] : "0";
			$MP_QTY = $data['MP_QTY'] ? $data['MP_QTY'] : "0";
			$BC_QTY = $data['BC_QTY'] ? $data['BC_QTY'] : "0";
			$MC_QTY = $data['MC_QTY'] ? $data['MC_QTY'] : "0";

			$stock = $stock + ($JG_QTY+$MP_QTY-$BC_QTY-$MC_QTY);
			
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