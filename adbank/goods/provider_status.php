<?php
	error_reporting(E_ALL);

	ini_set("display_errors", 1);
	ini_set('memory_limit','512M');

	include('../lib.php');
	include('../ora11g_conn.php');
	$con = connect_mysql();

	$odb = new ora11g();
	$odb->con();
	$sql = "SELECT SPCODE FROM SSPMAST WHERE JUMCD='30' AND SPCODE='2150119002215'";
	$rows = $odb->querys($sql);

	foreach($rows as $row){
		$query = "UPDATE fm_goods SET provider_status='1' WHERE goods_code='".$row['SPCODE']."'";
		mysqli_query($con,$query) or die(mysqli_eorror($query));
	}
	?>