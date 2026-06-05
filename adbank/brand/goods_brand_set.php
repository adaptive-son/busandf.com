<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

ini_set('memory_limit','512M');

//DB¿¬µ¿
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);
mysqli_set_charset($con,"utf8");
$sql = "SELECT g.goods_seq,s.use_yn,s.BRANDCD,s.REF_NO FROM fm_goods g LEFT JOIN SSPMAST s on g.goods_code=s.SPCODE ORDER BY g.goods_seq ASC";
$res = mysqli_query($con,$sql);
$i =1;
WHILE($row=mysqli_fetch_array($res)){
	$goods_view="";
	if($row['use_yn']=="Y"){
		$goods_view="look";
	}else{
		$goods_view="notLook";
	}

	$query = "UPDATE fm_goods SET goods_view='".$goods_view."', BRANDCD='".$row['BRANDCD']."',ref_no='".$row['REF_NO']."' WHERE goods_seq='".$row['goods_seq']."'";
	mysqli_query($con,$query);
}
?>