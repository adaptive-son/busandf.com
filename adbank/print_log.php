<?php
header('Content-Type: text/html; charset=UTF-8');
include('./lib.php');
$con = connect_mysql();
mysqli_set_charset($con, 'utf8');

$page   = max(1, (int)($_GET['pg']    ?? 1));
$pCnt   = 30;
$offset = ($page - 1) * $pCnt;
$fType  = $_GET['type']  ?? '';
$fDate  = $_GET['date']  ?? '';
$fExch  = trim($_GET['exchNo'] ?? '');

$where = '1=1';
if ($fType) $where .= " AND print_type='" . mysqli_real_escape_string($con, $fType) . "'";
if ($fDate) $where .= " AND DATE(printed_at)='" . mysqli_real_escape_string($con, $fDate) . "'";
if ($fExch) $where .= " AND exchNo LIKE '%" . mysqli_real_escape_string($con, $fExch) . "%'";

$tr    = @mysqli_fetch_row(@mysqli_query($con, "SELECT COUNT(*) FROM fm_print_log WHERE $where"));
$total = $tr ? (int)$tr[0] : 0;
$tpage = max(1, ceil($total / $pCnt));
$res   = @mysqli_query($con, "SELECT * FROM fm_print_log WHERE $where ORDER BY log_seq DESC LIMIT $offset, $pCnt");
$table_ok = ($res !== false);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>출력 이력 관리</title>
<link rel="stylesheet" type="text/css" href="./style.css?v=<?php echo time()?>">
<script src="/app/javascript/jquery/jquery-2.2.4.min.js"></script>
<style>
body { font-family: dotum, sans-serif; font-size: 12px; margin: 0; padding: 15px; background: #f5f5f5; }
.page-wrap { max-width: 1100px; margin: 0 auto; background: #fff; padding: 20px; border: 1px solid #ddd; }
h2 { font-size: 16px; margin: 0 0 14px; padding-bottom: 8px; border-bottom: 2px solid #4a6fa5; color: #333; }
.filter-box { background: #f9f9f9; border: 1px solid #e0e0e0; padding: 10px 14px; margin-bottom: 14px;
              display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.filter-box label { font-size: 12px; color: #555; }
.filter-box input, .filter-box select { height: 26px; border: 1px solid #ccc; padding: 0 6px; font-size: 12px; }
.filter-box button { height: 26px; padding: 0 12px; font-size: 12px; cursor: pointer; border: 1px solid #aaa; background: #fff; }
.btn-reset { height: 26px; padding: 0 12px; font-size: 12px; cursor: pointer; border: 1px solid #aaa;
             background: #fff; color: #333; text-decoration: none; line-height: 24px; display: inline-block; }
.btn-back { display: inline-block; margin-bottom: 12px; padding: 4px 12px; background: #555; color: #fff;
            text-decoration: none; font-size: 12px; border-radius: 2px; }
.summary { font-size: 12px; color: #666; margin-bottom: 8px; }
table { width: 100%; border-collapse: collapse; }
th, td { border: 1px solid #ddd; padding: 5px 8px; text-align: center; font-size: 12px; height: 28px; }
th { background: #4a6fa5; color: #fff; font-weight: bold; }
tr:nth-child(even) td { background: #f9f9ff; }
.badge { padding: 1px 8px; border-radius: 9px; font-size: 11px; color: #fff; white-space: nowrap; }
.badge-s { background: #3498db; }
.badge-e { background: #e74c3c; }
.empty { color: #999; padding: 20px; }
.alert-box { color: #c00; padding: 10px; background: #fee; border: 1px solid #fcc; margin-bottom: 12px; }
</style>
</head>
<body>
<div class="page-wrap">

<a class="btn-back" href="/adbank/admin_exchange.php">← 교환권 관리</a>
<h2>출력 이력 관리</h2>

<?php if (!$table_ok): ?>
<div class="alert-box">
  fm_print_log 테이블이 없습니다.
  <a href="/adbank/db_setup.php" target="_blank">db_setup.php</a>를 먼저 실행해 주세요.
</div>
<?php else: ?>

<div class="filter-box">
  <form method="get" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <label>날짜
      <input type="date" name="date" value="<?php echo htmlspecialchars($fDate, ENT_QUOTES, 'UTF-8')?>">
    </label>
    <label>유형
      <select name="type">
        <option value="">전체</option>
        <option value="specification" <?php echo $fType==='specification'?'selected':''?>>명세표</option>
        <option value="exchange"      <?php echo $fType==='exchange'     ?'selected':''?>>교환권</option>
      </select>
    </label>
    <label>교환번호
      <input type="text" name="exchNo" value="<?php echo htmlspecialchars($fExch, ENT_QUOTES, 'UTF-8')?>"
             style="width:180px" placeholder="교환번호 검색">
    </label>
    <button type="submit">검색</button>
    <a href="print_log.php" class="btn-reset">초기화</a>
  </form>
</div>

<div class="summary">총 <b><?php echo number_format($total)?>건</b></div>

<table>
  <thead>
    <tr>
      <th width="60">번호</th>
      <th width="80">유형</th>
      <th>교환번호</th>
      <th width="110">주문번호</th>
      <th width="120">출력 IP</th>
      <th width="155">출력 일시</th>
    </tr>
  </thead>
  <tbody>
  <?php if ($total === 0): ?>
    <tr><td colspan="6" class="empty">출력 이력이 없습니다.</td></tr>
  <?php else:
    while ($r = mysqli_fetch_assoc($res)):
      $badge = $r['print_type'] === 'specification'
             ? '<span class="badge badge-s">명세표</span>'
             : '<span class="badge badge-e">교환권</span>';
  ?>
    <tr>
      <td><?php echo $r['log_seq']?></td>
      <td><?php echo $badge?></td>
      <td><?php echo htmlspecialchars($r['exchNo']    ?? '', ENT_QUOTES, 'UTF-8')?></td>
      <td><?php echo htmlspecialchars($r['order_seq'] ?? '-', ENT_QUOTES, 'UTF-8')?></td>
      <td><?php echo htmlspecialchars($r['ip_addr']   ?? '', ENT_QUOTES, 'UTF-8')?></td>
      <td><?php echo $r['printed_at']?></td>
    </tr>
  <?php endwhile; endif; ?>
  </tbody>
</table>

<?php if ($tpage > 1):
    $qs = '?type=' . urlencode($fType)
        . '&date=' . urlencode($fDate)
        . '&exchNo=' . urlencode($fExch)
        . '&pg=';
    echo '<div style="margin-top:12px">' . pagelisting($page, $tpage, 10, $qs) . '</div>';
endif; ?>

<?php endif; ?>
</div>
</body>
</html>
