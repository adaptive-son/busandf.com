<?php
ob_start();
if (!defined('DB_HOST')) require_once dirname(__DIR__) . '/../db_config.php';
include("../lib.php");

$member_seq = (int)($_POST['member_seq'] ?? 0);
$birthday   = trim($_POST['birthday'] ?? '');

if ($member_seq > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) && (int)substr($birthday, 0, 4) >= 1900) {
    $con  = connect_mysql();
    $stmt = $con->prepare("UPDATE fm_member SET birthday = ? WHERE member_seq = ?");
    $stmt->bind_param("si", $birthday, $member_seq);
    $stmt->execute();
    $stmt->close();
}

ob_end_clean();
header('Content-Type: text/plain; charset=utf-8');
echo 'ok';
