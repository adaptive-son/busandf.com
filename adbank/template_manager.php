<?php
header('Content-Type: text/html; charset=UTF-8');
include('./lib.php');
$con = connect_mysql();
mysqli_set_charset($con, 'utf8');

$msg      = '';
$msg_type = 'ok';

// ── POST: 저장 ────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $types = ['specification', 'exchange'];
    $err   = false;
    foreach ($types as $t) {
        $co = mysqli_real_escape_string($con, trim($_POST[$t.'_company'] ?? ''));
        $ti = mysqli_real_escape_string($con, trim($_POST[$t.'_title']   ?? ''));
        $ft = mysqli_real_escape_string($con, trim($_POST[$t.'_footer']  ?? ''));
        $pw = max(100, min(1200, (int)($_POST[$t.'_width'] ?? 378)));
        $bc = isset($_POST[$t.'_barcode']) ? 1 : 0;

        $chk = @mysqli_query($con, "SELECT tmpl_seq FROM fm_doc_template WHERE tmpl_type='$t' LIMIT 1");
        if ($chk && mysqli_num_rows($chk) > 0) {
            $ok = @mysqli_query($con, "UPDATE fm_doc_template SET
                company_name='$co', doc_title='$ti', footer_text='$ft',
                paper_width=$pw, show_barcode=$bc
                WHERE tmpl_type='$t'");
        } else {
            $ok = @mysqli_query($con, "INSERT INTO fm_doc_template
                (tmpl_type,tmpl_name,company_name,doc_title,footer_text,paper_width,show_barcode)
                VALUES ('$t','$t','$co','$ti','$ft',$pw,$bc)");
        }
        if (!$ok) $err = true;
    }
    $msg      = $err ? '저장 중 오류가 발생했습니다.' : '템플릿 설정이 저장되었습니다.';
    $msg_type = $err ? 'err' : 'ok';
}

// ── 현재 설정 로드 ─────────────────────────────────────────────────────────────
$defaults = [
    'specification' => ['company_name'=>'부산면세점', 'doc_title'=>'면세품 명세표',
                        'footer_text'=>'', 'paper_width'=>378, 'show_barcode'=>1],
    'exchange'      => ['company_name'=>'부산면세점', 'doc_title'=>'교환권 / 交換券 / BILL OF EXCHANGE',
                        'footer_text'=>'', 'paper_width'=>800, 'show_barcode'=>1],
];
$tmpls = $defaults;
$tres  = @mysqli_query($con, "SELECT * FROM fm_doc_template");
if ($tres) {
    while ($r = mysqli_fetch_assoc($tres)) {
        if (isset($tmpls[$r['tmpl_type']])) $tmpls[$r['tmpl_type']] = $r;
    }
}
$table_ok = ($tres !== false);

$sections = [
    'specification' => '명세표 (print_specification.php)',
    'exchange'      => '교환권 (print_admin_exchange.php)',
];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>문서 템플릿 관리</title>
<link rel="stylesheet" type="text/css" href="./style.css?v=<?php echo time()?>">
<script src="/app/javascript/jquery/jquery-2.2.4.min.js"></script>
<style>
body { font-family: dotum, sans-serif; font-size: 12px; margin: 0; padding: 15px; background: #f5f5f5; }
.page-wrap { max-width: 860px; margin: 0 auto; background: #fff; padding: 24px; border: 1px solid #ddd; }
h2 { font-size: 16px; margin: 0 0 16px; padding-bottom: 8px; border-bottom: 2px solid #4a6fa5; color: #333; }
.btn-back { display: inline-block; margin-bottom: 14px; padding: 4px 12px;
            background: #555; color: #fff; text-decoration: none; font-size: 12px; border-radius: 2px; }
.msg { padding: 8px 12px; margin-bottom: 14px; border-radius: 3px; font-size: 12px; }
.msg.ok  { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.msg.err { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
.alert-box { color: #c00; padding: 10px; background: #fee; border: 1px solid #fcc; margin-bottom: 14px; }
.section { border: 1px solid #ddd; padding: 18px; margin-bottom: 22px; border-radius: 3px; }
.section h3 { font-size: 13px; color: #4a6fa5; margin: 0 0 14px; padding-bottom: 7px;
              border-bottom: 1px solid #e8e8e8; font-weight: bold; }
.form-row { display: flex; align-items: flex-start; margin-bottom: 11px; }
.form-row label.lbl { width: 80px; text-align: right; padding-right: 12px; padding-top: 4px;
                      font-size: 12px; color: #555; flex-shrink: 0; }
.form-row input[type=text], .form-row input[type=number] {
    border: 1px solid #ccc; padding: 4px 7px; font-size: 12px;
    font-family: dotum, sans-serif; color: #333; }
.form-row input[type=text]   { width: 340px; }
.form-row input[type=number] { width: 80px; }
.form-row textarea { border: 1px solid #ccc; padding: 4px 7px; font-size: 12px;
                     font-family: dotum, sans-serif; width: 340px; height: 52px; resize: vertical; }
.form-row .note { font-size: 11px; color: #999; margin-left: 8px; padding-top: 5px; }
.form-row .chk-label { font-size: 12px; padding-top: 3px; }
.btn-save { padding: 7px 28px; background: #4a6fa5; color: #fff; border: none;
            font-size: 13px; cursor: pointer; border-radius: 3px; }
.btn-save:hover { background: #3a5f95; }
</style>
</head>
<body>
<div class="page-wrap">

<a class="btn-back" href="/adbank/admin_exchange.php">← 교환권 관리</a>
<h2>문서 템플릿 관리</h2>

<?php if (!$table_ok): ?>
<div class="alert-box">
  fm_doc_template 테이블이 없습니다.
  <a href="/adbank/db_setup.php" target="_blank">db_setup.php</a>를 먼저 실행해 주세요.
</div>
<?php else: ?>

<?php if ($msg): ?>
<div class="msg <?php echo $msg_type?>"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')?></div>
<?php endif; ?>

<form method="post">
<?php foreach ($sections as $type => $label):
    $t = $tmpls[$type];
?>
<div class="section">
  <h3><?php echo htmlspecialchars($label)?></h3>

  <div class="form-row">
    <label class="lbl">회사명</label>
    <input type="text" name="<?php echo $type?>_company"
           value="<?php echo htmlspecialchars($t['company_name'] ?? '', ENT_QUOTES, 'UTF-8')?>">
  </div>
  <div class="form-row">
    <label class="lbl">문서 제목</label>
    <input type="text" name="<?php echo $type?>_title"
           value="<?php echo htmlspecialchars($t['doc_title'] ?? '', ENT_QUOTES, 'UTF-8')?>">
  </div>
  <div class="form-row">
    <label class="lbl">하단 문구</label>
    <textarea name="<?php echo $type?>_footer"><?php echo htmlspecialchars($t['footer_text'] ?? '', ENT_QUOTES, 'UTF-8')?></textarea>
  </div>
  <div class="form-row">
    <label class="lbl">용지 폭</label>
    <input type="number" name="<?php echo $type?>_width"
           value="<?php echo (int)($t['paper_width'] ?? 378)?>" min="100" max="1200">
    <span class="note">px &nbsp;(명세표 기본 378 / 교환권 기본 800)</span>
  </div>
  <div class="form-row">
    <label class="lbl">바코드</label>
    <label class="chk-label">
      <input type="checkbox" name="<?php echo $type?>_barcode" value="1"
             <?php echo ($t['show_barcode'] ?? 1) ? 'checked' : ''?>>
      바코드 영역 표시
    </label>
  </div>
</div>
<?php endforeach; ?>

<div style="text-align:center;margin-top:6px">
  <button type="submit" class="btn-save">저장</button>
</div>
</form>

<?php endif; ?>
</div>
</body>
</html>
