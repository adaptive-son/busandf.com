<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

ini_set('memory_limit','512M');

//DB����
$db_host = "localhost";
$db_user = "bsdf";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$sql = "SELECT * FROM fm_category_link ORDER BY category_link_seq ASC";
$res = mysqli_query($con,$sql);

WHILE($row=mysqli_fetch_array($res)){

	$count = mysqli_fetch_array(mysqli_query($con,"SELECT count(*) as cnt FROM fm_category_link WHERE goods_seq='".$row['goods_seq']."' AND category_code='".$row['category_code']."'"));
echo $count['cnt'];echo "<br />";
if($count['cnt'] >1){

	$query = "SELECT * FROM fm_category_link WHERE goods_seq='".$row['goods_seq']."' AND category_code='".$row['category_code']."' AND category_link_seq !='$row[category_link_seq]'";

	$result = mysqli_query($con,$query);
	WHILE($data = mysqli_fetch_array($result)){
		mysqli_query($con,"DELETE FROM fm_category_link WHERE category_link_seq = '$data[category_link_seq]'");
		//print_R("DELETE FROM fm_brand_link WHERE category_link_seq = '$data[category_link_seq]'");echo "<br />";
	}
}
//	$i++;
}
?>