<?php
	ini_set('memory_limit','512M');

	include('/home/waykiki/adbank/lib.php');
	include('/home/waykiki/adbank/ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

	$sql = "SELECT * FROM SSPMAST WHERE JUMCD='30'";
	$rows = $odb->querys($sql);
	$con = connect_mysql();

	foreach ( $rows as $num => $row ) {

		$goods_seq = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$row['SPCODE']."'"));
		$goods_seq = $goods_seq['goods_seq'];
		$default_consumer_price = 0;
		$default_price = 0;

		$default_consumer_price = $row['JS_MAEGA_D'];
		if($row['HS_MAEGA_D'] > 0){
			//$default_price = $row['HS_MAEGA_D'];
			$default_price = $default_consumer_price;
		}else{
			$default_price = $default_consumer_price;
		}

		$query = "UPDATE fm_goods SET default_consumer_price='".$default_consumer_price."',default_price='".$default_price."' WHERE goods_code='".$row['SPCODE']."'";
		//print_R($query);exit;
		//mysqli_query($con,$query) or die(mysqli_error($con));

		$query1 = "UPDATE fm_goods_option SET consumer_price='".$default_consumer_price."',price='".$default_price."' WHERE goods_seq='".$goods_seq."'";
		//mysqli_query($con,$query1) or die(mysqli_error($con));
	}
	$odb->discon();
?>