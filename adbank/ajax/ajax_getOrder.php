<?php
	include('../lib.php');
	header("Content-Type:application/json");
	
	$con = connect_mysql();

	$sql = "SELECT * FROM fm_order_print WHERE print_yn='N'";
	$res = mysqli_query($con,$sql);
	$i=0;
	WHILE($row = mysqli_fetch_array($res)){
		$threadData['threadData'][$i]['order_seq'] = $row['order_seq'];
		$threadData['threadData'][$i]['item_seq'] = $row['item_seq'];
		$i++;
	}
	
	
	echo json_encode($threadData);
?>