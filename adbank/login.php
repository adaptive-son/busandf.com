<?php
header('Content-Type: text/html; charset=UTF-8');
include "./lib.php";

$secret = defined('DB_AES_KEY') ? DB_AES_KEY : 'adbank_key_2024';
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = trim($_POST['manager_id'] ?? '');
    $passwd = $_POST['passwd'] ?? '';

    if ($id === '' || $passwd === '') {
        $error = '아이디와 비밀번호를 입력하세요.';
    } else {
        $con = connect_mysql();
        mysqli_set_charset($con, 'utf8');

        $id_esc     = mysqli_real_escape_string($con, $id);
        $md5        = md5($passwd);
        $sha256_md5 = hash('sha256', $md5);

        $row = mysqli_fetch_assoc(mysqli_query($con,
            "SELECT manager_seq, mname FROM fm_manager
             WHERE manager_id = '$id_esc'
               AND (mpasswd = '$md5' OR mpasswd = '$sha256_md5')
             LIMIT 1"
        ));

        if ($row) {
            $expires = time() + 1800;
            $payload = $row['manager_seq'] . '|' . $expires;
            $sig     = hash_hmac('sha256', $payload, $secret);
            setcookie('adbank_auth', $payload . '|' . $sig, $expires, '/adbank/', '', false, true);

            $go = $_GET['redirect'] ?? '/adbank/admin_exchange.php';
            if (!preg_match('#^/#', $go)) $go = '/adbank/admin_exchange.php';
            header('Location: ' . $go);
            exit;
        } else {
            $error = '아이디 또는 비밀번호가 올바르지 않습니다.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>관리자 로그인</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { background: #f0f2f5; display: flex; align-items: center; justify-content: center; height: 100vh; font-family: '돋움', Dotum, sans-serif; }
.login-wrap { background: #fff; border: 1px solid #d0d0d0; width: 360px; padding: 40px 36px; }
.login-wrap h1 { font-size: 20px; color: #2c3e50; margin-bottom: 28px; text-align: center; }
.login-wrap label { display: block; font-size: 13px; color: #555; margin-bottom: 4px; }
.login-wrap input[type=text],
.login-wrap input[type=password] {
    width: 100%; height: 38px; border: 1px solid #ccc; padding: 0 10px;
    font-size: 14px; margin-bottom: 14px;
}
.login-wrap input[type=text]:focus,
.login-wrap input[type=password]:focus { border-color: #4a6fa5; outline: none; }
.login-wrap button {
    width: 100%; height: 40px; background: #4a6fa5; color: #fff;
    border: none; font-size: 15px; cursor: pointer; margin-top: 4px;
}
.login-wrap button:hover { background: #3a5a90; }
.error { color: #c0392b; font-size: 13px; margin-bottom: 12px; text-align: center; }
</style>
</head>
<body>
<div class="login-wrap">
    <h1>관리자 로그인</h1>
    <?php if ($error): ?>
    <p class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post" action="">
        <label for="manager_id">아이디</label>
        <input type="text" id="manager_id" name="manager_id"
               value="<?php echo htmlspecialchars($_POST['manager_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
               autocomplete="username">
        <label for="passwd">비밀번호</label>
        <input type="password" id="passwd" name="passwd" autocomplete="current-password">
        <button type="submit">로그인</button>
    </form>
</div>
</body>
</html>
