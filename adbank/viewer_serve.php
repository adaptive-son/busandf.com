<?php
/**
 * 파일 보안 서빙 엔드포인트
 * viewer.php에서 내부적으로 호출됨
 */
define('VIEWER_BASEDIR', realpath(dirname(__DIR__)));

$MIME_MAP = [
    'pdf'  => 'application/pdf',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
    'bmp'  => 'image/bmp',
    'txt'  => 'text/plain; charset=utf-8',
    'html' => 'text/html; charset=utf-8',
    'htm'  => 'text/html; charset=utf-8',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt'  => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
];

// 경로 검증
$file_param = str_replace("\0", '', trim($_GET['file'] ?? ''));
if ($file_param === '') {
    http_response_code(400); exit('잘못된 요청');
}

$abs_path = realpath(VIEWER_BASEDIR . DIRECTORY_SEPARATOR . ltrim($file_param, '/\\'));
if ($abs_path === false || strpos($abs_path, VIEWER_BASEDIR . DIRECTORY_SEPARATOR) !== 0) {
    http_response_code(403); exit('접근 거부');
}
if (!is_file($abs_path)) {
    http_response_code(404); exit('파일 없음');
}

$ext = strtolower(pathinfo($abs_path, PATHINFO_EXTENSION));
if (!isset($MIME_MAP[$ext])) {
    http_response_code(400); exit('지원하지 않는 형식');
}

$is_download = !empty($_GET['download']);
$file_name   = basename($abs_path);
$file_size   = filesize($abs_path);
$mime        = $MIME_MAP[$ext];

// 다운로드 vs 인라인 표시
$disposition = $is_download ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($file_name) . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

readfile($abs_path);
exit;
