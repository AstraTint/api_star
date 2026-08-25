<?php
// 增强Session安全配置
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}
session_set_cookie_params([
    'lifetime' => 86400,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Strict'
]);

// 开启session，保存登录状态
session_start();
// 后台安全常量
define('IN_ADMIN', true);
// 引入前台数据库配置，保持统一
require_once '../function.php';

/**
 * 登录验证：未登录自动跳转到登录页
 */
function checkLogin() {
    if (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_username'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * 密码加密
 * @param string $password 明文密码
 * @return string 加密后的密码
 */
function passwordEncrypt($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * 密码验证
 * @param string $password 明文密码
 * @param string $hash 加密后的密码
 * @return bool
 */
function passwordVerify($password, $hash) {
    return password_verify($password, $hash);
}

?>
