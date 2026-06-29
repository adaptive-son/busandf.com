<?php
/**
 * 문서 뷰어
 *   파일 모드: /adbank/viewer.php?file=data/report.pdf&title=제목
 *   URL  모드: /adbank/viewer.php?url=/exchange/print_admin_exchange.php?exchNo=xxx&title=제목
 */
define('VIEWER_BASEDIR', realpath(dirname(__DIR__)));
define('SITE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST']);

$ALLOWED_EXT = [
    'pdf'  => 'pdf',
    'jpg'  => 'image', 'jpeg' => 'image', 'png' => 'image',
    'gif'  => 'image', 'webp' => 'image', 'bmp' => 'image',
    'txt'  => 'text',
    'html' => 'html', 'htm' => 'html',
    'doc'  => 'office', 'docx' => 'office',
    'xls'  => 'office', 'xlsx' => 'office',
    'ppt'  => 'office', 'pptx' => 'office',
];

// ── 공통 입력 ────────────────────────────────────────────────────────────────
$title     = htmlspecialchars($_GET['title'] ?? '', ENT_QUOTES, 'UTF-8');
$url_param = str_replace("\0", '', trim($_GET['url']  ?? ''));
$file_param= str_replace("\0", '', trim($_GET['file'] ?? ''));

// ── 모드 판별 ─────────────────────────────────────────────────────────────────

// ▶ URL 모드 (동적 PHP 페이지 등)
if ($url_param !== '') {
    // 같은 서버의 상대 경로만 허용 (외부 URL · 프로토콜 차단)
    if (!preg_match('/^\/[a-zA-Z0-9\/_\-\.?=&%+]+$/', $url_param)) {
        http_response_code(400);
        exit('<p style="font-family:sans-serif;padding:40px">잘못된 URL입니다.</p>');
    }
    $mode         = 'url';
    $type         = 'page';
    $frame_url    = htmlspecialchars($url_param, ENT_QUOTES, 'UTF-8');
    $title        = $title ?: '문서 뷰어';
    $ext          = 'PAGE';
    $serve_url    = '';
    $file_size    = '';
    $text_content = '';
    $office_embed = '';

// ▶ 파일 모드
} elseif ($file_param !== '') {
    $mode = 'file';

    // 경로 검증 (경로 탈출 차단)
    $abs_path = realpath(VIEWER_BASEDIR . DIRECTORY_SEPARATOR . ltrim($file_param, '/\\'));
    if ($abs_path === false
        || strpos($abs_path, VIEWER_BASEDIR . DIRECTORY_SEPARATOR) !== 0
        || !is_file($abs_path)) {
        http_response_code(404);
        exit('<p style="font-family:sans-serif;padding:40px">파일을 찾을 수 없습니다.</p>');
    }

    $ext = strtolower(pathinfo($abs_path, PATHINFO_EXTENSION));
    if (!isset($ALLOWED_EXT[$ext])) {
        http_response_code(400);
        exit('<p style="font-family:sans-serif;padding:40px">지원하지 않는 파일 형식: .' . htmlspecialchars($ext) . '</p>');
    }

    $type      = $ALLOWED_EXT[$ext];
    $ext       = strtoupper($ext);
    $serve_url = htmlspecialchars('viewer_serve.php?file=' . urlencode($file_param), ENT_QUOTES, 'UTF-8');
    $file_size = round(filesize($abs_path) / 1024, 1) . ' KB';
    $title     = $title ?: htmlspecialchars(basename($abs_path), ENT_QUOTES, 'UTF-8');
    $frame_url = '';

    // Office Online URL
    $public_file_url = SITE_URL . '/' . ltrim(str_replace(VIEWER_BASEDIR, '', $abs_path), '/\\');
    $office_embed    = htmlspecialchars(
        'https://view.officeapps.live.com/op/embed.aspx?src=' . urlencode($public_file_url),
        ENT_QUOTES, 'UTF-8'
    );

    // 텍스트 파일 내용 읽기
    $text_content = '';
    if ($type === 'text') {
        $raw = file_get_contents($abs_path);
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'EUC-KR');
        }
        $text_content = htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');
    }

} else {
    http_response_code(400);
    exit('<p style="font-family:sans-serif;padding:40px">file 또는 url 파라미터가 필요합니다.</p>');
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title><?php echo $title?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: "돋움", Dotum, sans-serif; background: #f0f0f0; display: flex; flex-direction: column; height: 100vh; }

#toolbar {
    background: #2c3e50; color: #fff;
    padding: 8px 14px; display: flex; align-items: center; gap: 10px;
    flex-shrink: 0; font-size: 13px;
}
#toolbar .filename { flex: 1; font-weight: bold; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
#toolbar .filesize { color: #aaa; font-size: 11px; }
#toolbar .badge {
    background: #3498db; color: #fff; padding: 2px 8px;
    border-radius: 10px; font-size: 11px;
}
.btn-tool {
    background: rgba(255,255,255,0.15); border: none; color: #fff;
    padding: 5px 12px; border-radius: 3px; cursor: pointer; font-size: 12px; text-decoration: none;
}
.btn-tool:hover { background: rgba(255,255,255,0.3); }

#viewer { flex: 1; overflow: hidden; position: relative; }
#viewer iframe, #viewer embed { width: 100%; height: 100%; border: none; display: block; }

/* 이미지 */
#img-container {
    width: 100%; height: 100%; overflow: auto; background: #888;
    display: flex; align-items: center; justify-content: center; cursor: zoom-in;
}
#img-container img {
    max-width: 100%; max-height: 100%;
    transform-origin: center center; transition: transform 0.1s; user-select: none;
}
#img-controls {
    position: absolute; bottom: 16px; left: 50%; transform: translateX(-50%);
    background: rgba(0,0,0,0.6); color: #fff; border-radius: 20px;
    padding: 5px 14px; display: flex; gap: 8px; align-items: center; font-size: 13px;
}
#img-controls button {
    background: none; border: 1px solid rgba(255,255,255,0.5);
    color: #fff; padding: 2px 10px; border-radius: 10px; cursor: pointer;
}

/* 텍스트 */
#text-container { width: 100%; height: 100%; overflow: auto; background: #fff; padding: 24px 32px; }
#text-container pre { font-family: "Courier New", monospace; font-size: 13px; line-height: 1.6; white-space: pre-wrap; word-break: break-all; }

/* Office 안내 */
#office-notice {
    position: absolute; bottom: 0; left: 0; right: 0;
    background: rgba(0,0,0,0.7); color: #fff;
    padding: 8px 14px; font-size: 12px; text-align: center;
}
#office-notice a { color: #87ceeb; }
</style>
</head>
<body>

<!-- 툴바 -->
<div id="toolbar">
    <span class="badge"><?php echo $ext?></span>
    <span class="filename"><?php echo $title?></span>
    <?php if ($file_size): ?><span class="filesize"><?php echo $file_size?></span><?php endif; ?>
    <?php if ($serve_url): ?><a href="<?php echo $serve_url?>&download=1" class="btn-tool">다운로드</a><?php endif; ?>
    <?php if ($type === 'image'): ?>
        <button class="btn-tool" onclick="zoomIn()">+</button>
        <button class="btn-tool" onclick="zoomOut()">-</button>
        <button class="btn-tool" onclick="zoomReset()">원본</button>
    <?php endif; ?>
    <button class="btn-tool" onclick="doPrint()">인쇄</button>
    <?php if ($type === 'page'): ?>
    <button class="btn-tool" id="btn-pdf" onclick="doPdf(this)">PDF 저장</button>
    <?php endif; ?>
    <button class="btn-tool" onclick="self.close()">닫기</button>
</div>

<!-- 뷰어 본체 -->
<div id="viewer">

<?php if ($type === 'page'): ?>
    <iframe id="page-frame" src="<?php echo $frame_url?>"></iframe>

<?php elseif ($type === 'pdf'): ?>
    <embed src="<?php echo $serve_url?>" type="application/pdf">

<?php elseif ($type === 'image'): ?>
    <div id="img-container">
        <img id="doc-img" src="<?php echo $serve_url?>" alt="<?php echo $title?>">
    </div>
    <div id="img-controls">
        <button onclick="zoomOut()">−</button>
        <span id="zoom-label">100%</span>
        <button onclick="zoomIn()">+</button>
        <button onclick="zoomReset()">초기화</button>
    </div>

<?php elseif ($type === 'text'): ?>
    <div id="text-container"><pre><?php echo $text_content?></pre></div>

<?php elseif ($type === 'html'): ?>
    <iframe src="<?php echo $serve_url?>" sandbox="allow-same-origin allow-scripts"></iframe>

<?php elseif ($type === 'office'): ?>
    <iframe src="<?php echo $office_embed?>" allowfullscreen></iframe>
    <div id="office-notice">
        Microsoft Office Online으로 표시됩니다.
        &nbsp;|&nbsp;
        <a href="<?php echo $serve_url?>&download=1">직접 다운로드</a>
    </div>
<?php endif; ?>

</div>

<?php if ($type === 'page'): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" defer></script>
<?php endif; ?>
<script>
// 인쇄: URL 모드이면 iframe 내부를 인쇄 (info_print 있으면 상태 업데이트 포함 호출)
function doPrint() {
    <?php if ($type === 'page'): ?>
    var f = document.getElementById('page-frame');
    var fnType = typeof f.contentWindow.info_print;
    console.log('[viewer] doPrint called | iframe src:', f.src);
    console.log('[viewer] info_print type:', fnType);
    if (fnType === 'function') {
        console.log('[viewer] → f.contentWindow.info_print() 호출');
        f.contentWindow.info_print();
    } else {
        console.warn('[viewer] → info_print 없음, 단순 window.print() 호출 (AJAX 없음)');
        f.contentWindow.focus();
        f.contentWindow.print();
    }
    <?php else: ?>
    window.print();
    <?php endif; ?>
}

<?php if ($type === 'page'): ?>
function doPdf(btn) {
    var f = document.getElementById('page-frame');
    var el = f.contentDocument.getElementById('content')
          || f.contentDocument.getElementById('wrap')
          || f.contentDocument.body;

    var fname = 'document';
    try {
        var m = f.src.match(/exchNo=([^&]+)/);
        if (m) fname = decodeURIComponent(m[1]);
    } catch(e) {}

    btn.textContent = '생성중...';
    btn.disabled = true;

    html2canvas(el, { scale: 2, useCORS: true, allowTaint: true, logging: false })
    .then(function(canvas) {
        var { jsPDF } = window.jspdf;
        var w = canvas.width  / 2;
        var h = canvas.height / 2;
        var pdf = new jsPDF({
            orientation: w > h ? 'l' : 'p',
            unit: 'pt',
            format: [w * 0.75, h * 0.75]
        });
        pdf.addImage(canvas.toDataURL('image/jpeg', 0.95), 'JPEG', 0, 0, w * 0.75, h * 0.75);
        pdf.save(fname + '.pdf');
        btn.textContent = 'PDF 저장';
        btn.disabled = false;
    }).catch(function(err) {
        alert('PDF 생성 실패: ' + err.message);
        btn.textContent = 'PDF 저장';
        btn.disabled = false;
    });
}
<?php endif; ?>

<?php if ($type === 'image'): ?>
var scale = 1;
var img   = document.getElementById('doc-img');
var label = document.getElementById('zoom-label');
function applyZoom() { img.style.transform = 'scale('+scale+')'; label.textContent = Math.round(scale*100)+'%'; }
function zoomIn()    { scale = Math.min(scale+0.25, 5);    applyZoom(); }
function zoomOut()   { scale = Math.max(scale-0.25, 0.25); applyZoom(); }
function zoomReset() { scale = 1; applyZoom(); }
document.getElementById('img-container').addEventListener('wheel', function(e) {
    e.preventDefault();
    e.deltaY < 0 ? zoomIn() : zoomOut();
}, { passive: false });
<?php endif; ?>
</script>
</body>
</html>
