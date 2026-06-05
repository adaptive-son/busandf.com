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
$sql = "SELECT * FROM fm_goods_option ";
$res = mysqli_query($con,$sql);
WHILE($row = mysqli_fetch_array($res)){
	//$check = mysqli_fetch_array(mysqli_query($con,"SELECT * FROM fm_goods_option WHERE option_seq != '$row[option_seq]' AND goods_seq='$row[goods_seq]'"));
	//echo $check['option_seq'];echo "<br />";
echo "DELETE FROM fm_goods_option WHERE option_seq != '$row[option_seq]' AND goods_seq='$row[goods_seq]'";exit;
	mysqli_query($con,"DELETE FROM fm_goods_option WHERE option_seq != '$row[option_seq]' AND goods_seq='$row[goods_seq]'");
}
?>