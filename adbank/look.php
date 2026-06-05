<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');
//DB연동
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f!";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$sql = "SELECT * FROM fm_goods WHERE goods_seq='26074'";
$res = mysqli_query($con,$sql);
WHILE($row=mysqli_fetch_array($res)){
	//데이터 체크
	$check_data = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods_image WHERE goods_seq='".$row['goods_seq']."' AND image_type='large'"));

	if(!$check_data['image_seq']){
		$look_data = 'notlook';
	}else{
		$look_data = 'look';
	}
	$query = "UPDATE fm_goods SET goods_view='".$look_data."' WHERE goods_seq='".$row['goods_seq']."'";
	mysqli_query($con,$query) or die(mysqli_error($query));
}