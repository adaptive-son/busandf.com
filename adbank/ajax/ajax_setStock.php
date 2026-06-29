<?php

		include($_SERVER['DOCUMENT_ROOT'].'/adbank/ora11g_conn.php');
		include($_SERVER['DOCUMENT_ROOT'].'/adbank/lib.php');
		$odb = new ora11g();
		$odb->con();

		$con = connect_mysql();
		$goods_seq = (int)$_GET['no'];
		$goods_code = mysqli_fetch_array(mysqli_query($con,"SELECT g.goods_code,gs.safe_stock FROM fm_goods g LEFT JOIN fm_goods_supply gs on g.goods_seq=gs.goods_seq WHERE g.goods_seq='".$goods_seq."'"));
		//echo "SELECT g.goods_code,gs.safe_stock FROM fm_goods g LEFT JOIN fm_goods_supply gs on g.goods_seq=gs.goods_seq WHERE g.goods_seq='".$goods_seq."'";exit;
		//안전재고 가져오기 
		//$safe_stock = mysqli_fetch_array(mysqli_query($con,"SELECT safe_stock FROM fm_goods_supply WHERE goods_seq='".$goods_seq."'"));
		$safe_stock = $goods_code['safe_stock'];

		$thismonth = date('Ym');

		$sql = "SELECT * FROM V_STKREAL WHERE JUMCD='30' AND STOCK='03' AND SPCODE ='".$goods_code['goods_code']."' AND substr(STOCK_DT,0,6) ='".$thismonth."' ORDER BY STOCK_DT DESC ";

		$rows = $odb->querys($sql);
		$stock = 0;

		foreach ( $rows as $num => $row ) {
			$stock = $stock + ($row['JG_QTY']+$row['MP_QTY']-$row['BC_QTY']-$row['MC_QTY']);
		}

		if($_SERVER['REMOTE_ADDR']=="112.217.216.250"){
			echo $stock;echo "/";
		}
		//재고에서 매장 안전재고를 제외한다.
		if($stock > 0){
			$stock = $stock - $safe_stock;
		}

		if($_SERVER['REMOTE_ADDR']=="112.217.216.250"){
			echo $stock;
		}

		$fm_goods_update = mysqli_query($con,"UPDATE fm_goods SET tot_stock='".$stock."' WHERE goods_seq='".$goods_seq."'") or die (mysqli_error($con));
		$fm_goods_supply = mysqli_query($con,"UPDATE fm_goods_supply SET stock='".$stock."' WHERE goods_seq='".$goods_seq."'") or die (mysqli_error($con));

		//품절여부

		if($stock > 0){
			mysqli_query($con,"UPDATE fm_goods SET goods_status='normal' WHERE goods_seq='".$goods_seq."'");
		}else{

			mysqli_query($con,"UPDATE fm_goods SET goods_status='runout' WHERE goods_seq='".$goods_seq."'");
		}
		$odb->discon();
?>