<?php
	include('./lib.php');
	include('./ora11g_conn.php');

	$odb = new ora11g();
	$odb->con();

	$sql = "SELECT * FROM SPMCODE";
	$rows = $odb->querys($sql);

	$con = connect_mysql();

	foreach ( $rows as $num => $row ) {
		$query = "UPDATE SPMCODE SET
									LIQUID = '".$row['LIQUID']."',
									CREATE_BY	= '".$row['CREATE_BY']."',
									CREATE_DT	= '".$row['CREATE_DT']."',
									UPDATE_BY	= '".$row['UPDATE_BY']."',
									UPDATE_DT	= '".$row['UPDATE_DT']."'
								WHERE PMCODE = '".$row['PMCODE']."'
		";

		mysqli_query($con,$query) or die(mysqli_error());
	}

?>