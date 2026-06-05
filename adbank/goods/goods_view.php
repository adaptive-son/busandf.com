<?php
/**
** 이미지 노출 여부 설정
**/
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

include("../lib.php");
$con = connect_mysql();
$sql = "SELECT * FROM fm_goods";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){
	$check = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) cnt FROM fm_goods_image WHERE goods_seq='".$row['goods_seq']."'"));

	if($check['cnt']=="0"){

		mysqli_query($con,"UPDATE fm_goods SET goods_view='notLook' WHERE goods_seq='".$row['goods_seq']."'") or mysqli_error($con);
	}
}
?>