<?php
$db_host = "localhost";
$db_user = "root";
$db_password = "1d24D!24hd@D42f!";
$db_name = "bsdf";

$con = mysqli_connect($db_host,$db_user,$db_password,$db_name);

$sql = "select CONTNT from SL050 WHERE SALE_YMD = '20250604' and STR_CODE = '30' and POS_NO = '8888' and TRXN_NO = '0002' and SEQ='0'";
$res = mysqli_query($con,$sql);
print_R($res);
while($row = mysqli_fetch_array($res)) {
        $xmlString = $row['CONTNT'];

        // SimpleXML로 파싱
        $xml = simplexml_load_string($xmlString);
print_R($xml);
        echo "제목: " . $xml->title . "\n";
        echo "저자: " . $xml->author . "\n";
        echo "가격: " . $xml->price . "원\n";
        echo "-----------------\n";
    }
?>