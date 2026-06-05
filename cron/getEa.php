<?php
	/**
	** 재고 업데이트
	**/

	include('/home/waykiki/adbank/lib.php');
	include('/home/waykiki/adbank/ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

	$today = date("Ymd");

	$sql = "SELECT * FROM V_STKREAL WHERE STOCK_DT='20190127'";
	$rows = $odb->querys($sql);
	
	$con = connect_mysql();
$i=1;
	foreach ( $rows as $num => $row ) {

		$goods_seq = mysqli_fetch_array(mysqli_query($con,"SELECT goods_seq FROM fm_goods WHERE goods_code='".$row['SPCODE']."'"));

		//채고 업데이트 처리
		$query1 = "UPDATE fm_goods SET tot_stock='".$row['JG_QTY']."' WHERE goods_code='".$row['SPCODE']."'";
		mysqli_query($con,$query1) or die (mysql_error($con));

		$query2 = "UPDATE fm_goods_supply SET stock='".$row['JG_QTY']."' WHERE goods_seq='".$goods_seq['goods_seq']."'";
//print_R($query2);echo "<br />";
		mysqli_query($con,$query2) or die (mysql_error($con));
		$i++;
	}
	//print_R($i);