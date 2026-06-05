<?php
ini_set('memory_limit','512M');
	include('./lib.php');
	include('./ora11g_conn.php');

	$con = connect_mysql();

	//mysqli_query("DELETE FROM SSPMAST");


	$odb = new ora11g();
	$odb->con();




	$sql = "SELECT JUMCD,SPCODE,AGECODE,REF_NO,HSKCODE,SPNM,SHEETNM,PMCODE,BRANDCD,DPBRAND,CUSTCD,CATEGORY,SPMCGB,LIQUID,TAGCD,TAGGB,STYLENO,COLOR,SPSIZE,SPHS,YANG,YANG_UNIT,SPYEAR,SEASON,GENDER,JS_MAEGA_D,HSCD,STRYMD,STPYMD,HS_MAEGA_D,HS_DCRATE,POSCODE,USE_YN,CTJ_FLAG, CREATE_BY, UPDATE_BY, to_char(CREATE_DT, 'YYYY-MM-DD HH24:MI:SS') as CREATE_DT,to_char(UPDATE_DT, 'YYYY-MM-DD HH24:MI:SS') AS UPDATE_DT  FROM SSPMAST
	WHERE (SPCODE='2150119002095' OR SPCODE='2150119002149' OR SPCODE='2150119002225' OR SPCODE='2150119002227' OR SPCODE='2150119002246')  AND JUMCD='30'";

	$rows = $odb->querys($sql);

	foreach ( $rows as $num => $row ) {

		$query = "INSERT INTO SSPMAST SET
									JUMCD		= '".$row['JUMCD']."',
									SPCODE		= '".$row['SPCODE']."',
									AGECODE		= '".$row['AGECODE']."',
									REF_NO		= '".$row['REF_NO']."',
									HSKCODE		= '".$row['HSKCODE']."',
									SPNM		= '".$row['SPNM']."',
									SHEETNM		= '".$row['SHEETNM']."',
									PMCODE		= '".$row['PMCODE']."',
									BRANDCD		= '".$row['BRANDCD']."',
									DPBRAND		= '".$row['DPBRAND']."',
									CUSTCD		= '".$row['CUSTCD']."',
									CATEGORY	= '".$row['CATEGORY']."',
									SPMCGB		= '".$row['SPMCGB']."',
									LIQUID		= '".$row['LIQUID']."',
									TAGCD		= '".$row['TAGCD']."',
									TAGGB		= '".$row['TAGGB']."',
									STYLENO		= '".$row['STYLENO']."',
									COLOR		= '".$row['COLOR']."',
									SPSIZE		= '".$row['SPSIZE']."',
									SPHS		= '".$row['SPHS']."',
									YANG		= '".$row['YANG']."',
									YANG_UNIT	= '".$row['YANG_UNIT']."',
									SPYEAR		= '".$row['SPYEAR']."',
									SEASON		= '".$row['SEASON']."',
									GENDER		= '".$row['GENDER']."',
									JS_MAEGA_D	= '".$row['JS_MAEGA_D']."',
									HSCD		= '".$row['HSCD']."',
									STRYMD		= '".$row['STRYMD']."',
									STPYMD		= '".$row['STPYMD']."',
									HS_MAEGA_D	= '".$row['HS_MAEGA_D']."',
									HS_DCRATE	= '".$row['HS_DCRATE']."',
									POSCODE		= '".$row['POSCODE']."',
									USE_YN		= '".$row['USE_YN']."',
									CTJ_FLAG	= '".$row['CTJ_FLAG']."',
									CREATE_BY	= '".$row['CREATE_BY']."',
									CREATE_DT	= '".$row['CREATE_DT']."',
									UPDATE_BY	= '".$row['UPDATE_BY']."',
									UPDATE_DT	= '".$row['UPDATE_DT']."'
		";
		mysqli_query($con,$query) or die(mysqli_error());
	}

?>