<?php
include('../lib.php');
$con = connect_mysql();

$goodsCode = $_POST['goodsCode'] ?? '';

$stmt = $con->prepare("SELECT count(*) as cnt FROM SSPMAST WHERE SPCODE=?");
$stmt->bind_param("s", $goodsCode);
$stmt->execute();
$row = $stmt->get_result()->fetch_array();
$stmt->close();

echo (int)$row['cnt'];
?>
