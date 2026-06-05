<?php
	error_reporting(E_ALL);

	ini_set("display_errors", 1);
	ini_set('memory_limit','512M');

	include('../lib.php');
	include('../ora11g_conn.php');
	$con = connect_mysql();

	$odb = new ora11g();
	$odb->con();

	$sql = "SELECT goods_seq,goods_code FROM fm_goods";
	$res = mysqli_query($con,$sql);
	WHILE($row= mysqli_fetch_array($res)){
		//해당 제품의 이름 가져오기

		$SPNM = $odb->querys("SELECT SPNM,BRANDCD FROM SSPMAST WHERE JUMCD='30' AND SPCODE='".$row['goods_code']."'");
		$BRANDCD = $SPNM[0]['BRANDCD'];
		$SPNM = $SPNM[0]['SPNM'];
		
		if($SPNM){

			$BRAND = $odb->querys("SELECT BRANDNM FROM SJUMBRD WHERE BRANDCD='".$BRANDCD."'");
			$BRAND = $BRAND[0]['BRANDNM'];
			
			if(preg_match('/^'.$BRAND.'/',$SPNM)){
				$goods_name = $SPNM;
			}else{
				$goods_name = $BRAND." ".$SPNM;
			}
			mysqli_query($con,"UPDATE fm_goods SET goods_name='".$goods_name."' WHERE goods_seq='".$row['goods_seq']."'");
		}
	}
?>