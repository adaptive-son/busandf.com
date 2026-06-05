<?php
ini_set('memory_limit','512M');
	include('./lib.php');
	include('./ora11g_conn.php');

	$con = connect_mysql();

	//mysqli_query("DELETE FROM SSPMAST");


	$odb = new ora11g();
	$odb->con();




	$sql = "SELECT SPCODE,SPNM,REF_NO,HSKCODE,PMCODE,BRANDCD,PCCD,SHEETNM,TAGCD,TAGGB,STYLENO,COLOR,SPSIZE,SPHS,YANG,YANG_UNIT,SPYEAR,SEASON,GENDER,IPGO_UNIT,IPSU,OFFERNO,INVOICENO,SUSU_CODE,OLD_SPCODE,OLD_SPCODE2,IMAGE_PASS,EXPIRATION,AGEGBN,SP_ENTR_YN,USE_YN, CREATE_BY, UPDATE_BY, to_char(CREATE_DT, 'YYYY-MM-DD HH24:MI:SS') as CREATE_DT,to_char(UPDATE_DT, 'YYYY-MM-DD HH24:MI:SS') AS UPDATE_DT,DFS_SPCODE,OEM_NATNCD  FROM SCOMSPM
	$where";

	$rows = $odb->querys($sql);

	foreach ( $rows as $num => $row ) {

		$query = "INSERT INTO SCOMSPM SET
									SPCODE		= '".$row['SPCODE']."',
									SPNM		= '".$row['SPNM']."',
									REF_NO		= '".$row['REF_NO']."',
									HSKCODE		= '".$row['HSKCODE']."',
									PMCODE		= '".$row['PMCODE']."',
									BRANDCD		= '".$row['BRANDCD']."',
									PCCD		= '".$row['PCCD']."',
									SHEETNM		= '".$row['SHEETNM']."',
									TAGCD		= '".$row['TAGCD']."',
									TAGGB		= '".$row['TAGGB']."',
									STYLENO		= '".$row['STYLENO']."',
									COLOR	= '".$row['COLOR']."',
									SPSIZE		= '".$row['SPSIZE']."',
									SPHS		= '".$row['SPHS']."',
									YANG		= '".$row['YANG']."',
									YANG_UNIT		= '".$row['YANG_UNIT']."',
									SPYEAR		= '".$row['SPYEAR']."',
									SEASON		= '".$row['SEASON']."',
									GENDER		= '".$row['GENDER']."',
									IPGO_UNIT		= '".$row['IPGO_UNIT']."',
									IPSU		= '".$row['IPSU']."',
									OFFERNO	= '".$row['OFFERNO']."',
									INVOICENO		= '".$row['INVOICENO']."',
									SUSU_CODE		= '".$row['SUSU_CODE']."',
									OLD_SPCODE		= '".$row['OLD_SPCODE']."',
									OLD_SPCODE2	= '".$row['OLD_SPCODE2']."',
									IMAGE_PASS		= '".$row['IMAGE_PASS']."',
									EXPIRATION		= '".$row['EXPIRATION']."',
									AGEGBN		= '".$row['AGEGBN']."',
									SP_ENTR_YN	= '".$row['SP_ENTR_YN']."',
									USE_YN		= '".$row['USE_YN']."',
									CREATE_BY	= '".$row['CREATE_BY']."',
									CREATE_DT	= '".$row['CREATE_DT']."',
									UPDATE_BY	= '".$row['UPDATE_BY']."',
									UPDATE_DT	= '".$row['UPDATE_DT']."',
									DFS_SPCODE	= '".$row['DFS_SPCODE']."',
									OEM_NATNCD	= '".$row['OEM_NATNCD']."'
		";
		mysqli_query($con,$query) or die(mysqli_error());
	}

?>