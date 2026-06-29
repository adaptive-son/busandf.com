<?php
setcookie('adbank_auth', '', time() - 3600, '/adbank/', '', false, true);
header('Location: /adbank/login.php');
exit;
