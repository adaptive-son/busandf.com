<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

//DB¿¬µ¿
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f!";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$sql = "SELECT * FROM fm_goods_190311 ORDER BY goods_seq ASC";
$res = mysqli_query($con,$sql);
WHILE($row = mysqli_fetch_array($res)){
	$query = "UPDATE fm_goods SET contents='".$row['contents']."',mobile_contents='".$row['contents']."' WHERE goods_seq='".$row['goods_seq']."'";
	mysqli_query($con,$query);

}
?>