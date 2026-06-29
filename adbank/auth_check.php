<?php
$_adbank_secret = defined('DB_AES_KEY') ? DB_AES_KEY : 'adbank_key_2024';

function _adbank_valid_auth($secret) {
    $cookie = isset($_COOKIE['adbank_auth']) ? $_COOKIE['adbank_auth'] : '';
    if (!$cookie) return false;
    $parts = explode('|', $cookie, 3);
    if (count($parts) !== 3) return false;
    $manager_seq = $parts[0];
    $expires     = $parts[1];
    $sig         = $parts[2];
    if (time() >= (int)$expires) return false;
    $expected = hash_hmac('sha256', $manager_seq . '|' . $expires, $secret);
    return function_exists('hash_equals') ? hash_equals($expected, $sig) : ($expected === $sig);
}

if (!_adbank_valid_auth($_adbank_secret)) {
    $redirect = urlencode(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/adbank/admin_exchange.php');
    header('Location: /adbank/login.php?redirect=' . $redirect);
    exit;
}
