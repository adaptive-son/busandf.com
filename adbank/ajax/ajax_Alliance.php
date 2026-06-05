<?php
	header('Content-Type: text/html; charset=UTF-8');
	include('../lib.php');
	
	$con = connect_mysql();	

	$company = $_GET['company'];

	$sql = "SELECT * FROM fm_alliance WHERE alliance_name LIKE '%".$company."%'";
	$res = mysqli_query($con,$sql);

	$str = "<table class='list_table_style'>";
	$str .= "<colgroup><col width='*'/><col width='15%' /></colgroup>";
	$str .= "<thead><th>회사명</th><th>선택</th></thead>";
	$str .= "<tbody>";
	$i=0;
	WHILE($row = mysqli_fetch_array($res)){
		$alliance_name = iconv("euckr","utf8",$row['alliance_name']);
		$str .= "<tr>";
		$str .= "<td>".$alliance_name."</td>";
		$str .= "<td><span class='btnBc2'><a href='javascript:;' onclick=\"selectcompany('{$alliance_name}','{$row[alliance_seq]}')\">선택</a></span></td>";
		$str .= "</tr>";
		$i++;
	}
	if($i==0){
		$str .= "<tr><td colspan='2' style='text-align:center'>검색된 내용이 없습니다.</td></tr>";
	}
	$str .= "</tbody></table>";
	echo $str;
?>