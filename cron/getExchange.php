<?php
/**
** 환율정보 업데이트
**/
	include('/home/waykiki/adbank/lib.php');
	include('/home/waykiki/adbank/ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

	$today = date("Ymd");

	$sql = "SELECT EXCH_DT, CURCD, CURUNIT, WJUMRATE, WBOOKRATE, WSTDRATE, WSTDRATE, ONEDOLLOR, DCONVRATE, GJ_TOSAN, GJ_SUIP, JUM_FLAG, CREATE_BY, UPDATE_BY, to_char(CREATE_DT, 'YYYY-MM-DD HH24:MI:SS') as CREATE_DT,to_char(UPDATE_DT, 'YYYY-MM-DD HH24:MI:SS') AS UPDATE_DT FROM SEXCHNG WHERE EXCH_DT ='".$today."'";
	$rows = $odb->querys($sql);

	$con = connect_mysql();

	foreach ( $rows as $num => $row ) {
		//SEXCHNG에 등록
		$query2 = "INSERT INTO SEXCHNG SET 
									EXCH_DT = '".$row['EXCH_DT']."',
									CURCD = '".$row['CURCD']."',
									CURUNIT = '".$row['CURUNIT']."',
									WJUMRATE = '".$row['WJUMRATE']."',
									WBANKRATE = '".$row['WBANKRATE']."',
									WBOOKRATE = '".$row['WBOOKRATE']."',
									WSTDRATE = '".$row['WSTDRATE']."',
									ONEDOLLOR = '".$row['ONEDOLLOR']."',
									DCONVRATE = '".$row['DCONVRATE']."',
									GJ_TOSAN = '".$row['GJ_TOSAN']."',
									GJ_SUIP = '".$row['GJ_SUIP']."',
									JUM_FLAG = '".$row['JUM_FLAG']."',
									CREATE_BY = '".$row['CREATE_BY']."',
									CREATE_DT = '".$row['CREATE_DT']."',
									UPDATE_BY = '".$row['UPDATE_BY']."',
									UPDATE_DT = '".$row['UPDATE_DT']."'
		";

	//	mysqli_query($con,$query2) or die (mysqli_error($con));
		if($row['CURCD']!="KRW"){
			if($row['CURCD']=="USD") $row['CURCD'] = 'KRW';
			$query = "UPDATE fm_currency SET
										currency_exchange='".$row['WJUMRATE']."'
									WHERE currency = '".$row['CURCD']."'
			";
			mysqli_query($con,$query) or die (mysqli_error($con));

			if($row['CURCD']=="KRW"){
				$currency_type="basic";
			}else{
				$currency_type="compare";
			}

			$insert_query = "INSERT INTO fm_erp_currency SET
																							admin_env_seq='1',
																							currency_type='".$currency_type."',
																							currency_exchange = '".$row['WJUMRATE']."',
																							currency = '".$row['CURCD']."',
																							currency_date = '".$row['EXCH_DT']."',
																							update_dt = now()
			";

			mysqli_query($con,$insert_query) or die(mysqli_error($con));
		}

		
		
	}
?>