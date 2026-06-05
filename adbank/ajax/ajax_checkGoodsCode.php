<?php
/**
** DB에서 출국 편명 정보를 가지고 온다.
**/

## DB 연동
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f!";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

## 변수 설정
$goodsCode = $_POST['goodsCode'];

$sql = "SELECT count(*) as cnt FROM SSPMAST WHERE SPCODE='".$goodsCode."'";
$res = mysqli_query($con,$sql);
$row = mysqli_fetch_array($res);

$cnt = $row['cnt'];
echo $cnt;
?>