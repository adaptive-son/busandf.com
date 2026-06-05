<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set('memory_limit','512M');

$brand = "0207";

//DB연동
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);


$dir = "/home/waykiki/data/editor/goods/1/2019/04/0425/";

$handle = opendir($dir);
WHILE(false !== ($filename=readdir($handle))){
 
    // 파일인 경우만 목록에 추가한다.
    if(is_file($dir . "/" . $filename)){
        $files[] = $filename;
    }
}
 
// 핸들 해제 
closedir($handle);

// 정렬, 역순으로 정렬하려면 rsort 사용
sort($files);
 
// 파일명을 출력한다.
foreach ($files as $f) {
	//해당 제품 만큼 
	$file_array = explode(".",$f);
	$goods_code_array = explode("_",$file_array[0]);
	$goods_code = $goods_code_array[0];
	$goods_code = str_replace("-","",$goods_code);
	$goods_code = substr($goods_code,0,13);

	$sql = "INSERT INTO view_image SET goods_code='".$goods_code."', file_name='".$f."'";
	mysqli_query($con,$sql);
} 

?>