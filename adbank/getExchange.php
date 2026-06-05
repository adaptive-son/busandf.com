<?php
/**
** 환율정보 업데이트
**/
	include('./lib.php');
	include('./ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

	$today = date("Ymd");

	$sql = "SELECT * FROM SEXCHNG WHERE EXCH_DT ='".$today."'";
	$rows = $odb->querys($sql);

	$con = connect_mysql();

	foreach ( $rows as $num => $row ) {
		if($row['CURCD']!="KRW"){
			if($row['CURCD']=="USD"){
				$row['CURCD'] = 'KRW';
				$currency_change = $row['WJUMRATE'];
			}else{
				$currency_change = $row['DCONVRATE'];
				
			}
			$query = "UPDATE fm_currency SET
										currency_exchange='".$currency_change."'
									WHERE currency = '".$row['CURCD']."'
			";
			//print_R($query);exit;
			mysqli_query($con,$query) or die (mysqli_error($con));
		}
	}
?>