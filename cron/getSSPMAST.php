<?php
/**
** 마스트 상품 업데이트
**/
	include('/home/waykiki/adbank/lib.php');
	include('/home/waykiki/adbank/ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

	$today = date("Ymd");

	$sql = "SELECT JUMCD,SPCODE,AGECODE,REF_NO,HSKCODE,SPNM,SHEETNM,PMCODE,BRANDCD,DPBRAND,CUSTCD,CATEGORY,SPMCGB,LIQUID,TAGCD,TAGGB,STYLENO,COLOR,SPSIZE,SPHS,YANG,YANG_UNIT,SPYEAR,SEASON,GENDER,JS_MAEGA_D,HSCD,STRYMD,STPYMD,HS_MAEGA_D,HS_DCRATE,POSCODE,USE_YN CREATE_BY, UPDATE_BY, to_char(CREATE_DT, 'YYYY-MM-DD HH24:MI:SS') as CREATE_DT,to_char(UPDATE_DT, 'YYYY-MM-DD HH24:MI:SS') AS UPDATE_DT FROM SSPMAST ";
	$rows = $odb->querys($sql);

	$con = connect_mysql();

	foreach ( $rows as $num => $row ) {
		$check_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM SSPMAST WHERE JUMCD='$row[JUMCD]' AND SPCODE='$row[SPCODE]' AND AGECODE='$row[AGECODE]'"));
		if(!$check_data["SPCODE"]){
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
			mysqli_query($con,$query) or die(mysqli_error($con));
		}
	}