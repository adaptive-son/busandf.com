<?php
	include('../lib.php');
	include('../ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

	$sql = "SELECT * FROM SSPMAST WHERE JUMCD='30' AND (SPCODE='2150119002095' OR SPCODE='2150119002149' OR SPCODE='2150119002225' OR SPCODE='2150119002227' OR SPCODE='2150119002246')";
	$rows = $odb->querys($sql);

	$con = connect_mysql();

	foreach ( $rows as $num => $row ) {
	 //제품정보를 가지고 온다.
		$check_goods_code=mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods WHERE goods_code='$row[SPCODE]'"));
			
		if(!$check_goods_code['goods_seq']){

			$spcode = $row['SPCODE'];
			$spnm = $row['SPNM'];
			$sql = "INSERT INTO fm_goods SET
																		provider_seq = '1',
																		view_layout = 'basic',
																		BRANDCD = '$row[BRANDCD]',
																		ref_no = '$row[REF_NO]',
																		goods_type = 'goods',
																		goods_status = 'runout',
																		goods_view = 'notlook',
																		safe_stock_status = 'n',
																		favorite_chk = 'none',
																		goods_code = '$spcode',
																		goods_name = '$spnm',
																		default_consumer_price='$row[JS_MAEGA]',
																		default_price='$row[JS_MAEGA]',
																		regist_date = now()
			";

			mysqli_query($con,$sql) or die(mysqli_error());
		}
	}
?>