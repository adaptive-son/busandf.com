<?php
ob_start();
if (!defined('DB_HOST')) require_once dirname(__DIR__) . '/../db_config.php';
include("../lib.php");
$con = connect_mysql();

$exchangeNo = $_GET['exchangeNo'] ?? '';
$order_seq  = $_GET['order_seq']  ?? '';

// 명세표 출력 완료 표시
$stmt = $con->prepare("UPDATE fm_order_print SET print_yn='Y' WHERE exchNo=?");
$stmt->bind_param("s", $exchangeNo);
$stmt->execute();
$stmt->close();

// 출력 이력 기록 (fm_print_log 테이블이 없을 수 있으므로 오류 무시)
$ip   = $_SERVER['REMOTE_ADDR'] ?? '';
$stmt = $con->prepare("INSERT INTO fm_print_log (order_seq, exchNo, print_type, ip_addr) VALUES (?, ?, 'specification', ?)");
if ($stmt) {
    $stmt->bind_param("sss", $order_seq, $exchangeNo, $ip);
    $stmt->execute();
    $stmt->close();
}

if ($order_seq !== '') {
    $stmt = $con->prepare("UPDATE fm_order SET step='35' WHERE order_seq=?");
    if ($stmt) { $stmt->bind_param("s", $order_seq); $stmt->execute(); $stmt->close(); }

    $stmt = $con->prepare("UPDATE fm_order_item_option SET step='35' WHERE order_seq=?");
    if ($stmt) { $stmt->bind_param("s", $order_seq); $stmt->execute(); $stmt->close(); }
}

ob_end_clean();
header('Content-Type: text/plain; charset=utf-8');
echo 'ok';
?>
