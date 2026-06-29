<?php
/**
 * 문서 뷰어 시스템 DB 초기화
 * 최초 1회 실행 후 삭제 또는 보관
 */
header('Content-Type: text/plain; charset=UTF-8');
include('./lib.php');
$con = connect_mysql();
mysqli_set_charset($con, 'utf8');

$sqls = [];

// ── 출력 이력 테이블 ───────────────────────────────────────────────────────────
$sqls[] = "
CREATE TABLE IF NOT EXISTS `fm_print_log` (
    `log_seq`    INT          NOT NULL AUTO_INCREMENT,
    `order_seq`  VARCHAR(30)  DEFAULT NULL,
    `exchNo`     VARCHAR(40)  DEFAULT NULL,
    `print_type` ENUM('specification','exchange') NOT NULL,
    `ip_addr`    VARCHAR(45)  DEFAULT NULL,
    `printed_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`log_seq`),
    KEY `idx_order_seq` (`order_seq`),
    KEY `idx_exchNo`    (`exchNo`),
    KEY `idx_printed_at`(`printed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8
";

// ── 문서 템플릿 테이블 ─────────────────────────────────────────────────────────
$sqls[] = "
CREATE TABLE IF NOT EXISTS `fm_doc_template` (
    `tmpl_seq`     INT          NOT NULL AUTO_INCREMENT,
    `tmpl_type`    ENUM('specification','exchange') NOT NULL,
    `tmpl_name`    VARCHAR(100) NOT NULL,
    `company_name` VARCHAR(100) DEFAULT '부산면세점',
    `doc_title`    VARCHAR(200) DEFAULT NULL,
    `footer_text`  TEXT,
    `paper_width`  INT          DEFAULT 378,
    `show_barcode` TINYINT(1)   DEFAULT 1,
    `is_active`    TINYINT(1)   DEFAULT 1,
    `updated_at`   DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`tmpl_seq`),
    UNIQUE KEY `uq_tmpl_type` (`tmpl_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8
";

// ── 기본 템플릿 데이터 ─────────────────────────────────────────────────────────
$sqls[] = "
INSERT IGNORE INTO `fm_doc_template`
    (`tmpl_seq`, `tmpl_type`, `tmpl_name`, `company_name`, `doc_title`, `paper_width`, `show_barcode`)
VALUES
    (1, 'specification', '명세표',  '부산면세점', '면세품 명세표',                          378, 1),
    (2, 'exchange',      '교환권',  '부산면세점', '교환권 / 交換券 / BILL OF EXCHANGE',     800, 1)
";

// ── 실행 ──────────────────────────────────────────────────────────────────────
foreach ($sqls as $i => $sql) {
    $ok  = mysqli_query($con, $sql);
    $err = mysqli_error($con);
    $label = preg_match('/CREATE TABLE.*?`(\w+)`/s', $sql, $m)
           ? 'CREATE ' . $m[1]
           : (preg_match('/INSERT.*?`(\w+)`/s', $sql, $m) ? 'INSERT ' . $m[1] : "SQL#$i");
    echo ($ok ? '[OK]   ' : '[FAIL] ') . $label . ($err ? " — $err" : '') . "\n";
}

echo "\n완료. 이 파일은 실행 후 삭제하거나 접근 제한하세요.\n";
