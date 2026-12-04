<?php
session_start();
// 清空session
session_unset();
session_destroy();
// 跳转到登录页
header('Location: login.php');
exit;
?>
