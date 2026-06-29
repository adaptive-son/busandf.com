<?php
error_reporting(E_ALL);

ini_set("display_errors", 1);
ini_set('memory_limit','512M');
//DB����
$db_host = "localhost";
$db_user = "bsdf";
$db_password = "bsdf!!~";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

for($i='550000013753'; $i <= '550000015752'; $i++){
	$query = "INSERT INTO fm_alliance SET 
							alliance_name='�����Ƿ����',
							alliance_code = '$i'
	";
//echo $query;echo ";";echo "<br />";
	//mysqli_query($con,$query);
}