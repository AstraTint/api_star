<?php
/**
 * 检查 API 文件是否存在
 *
 * 2026-12-04 安全修复：
 *   1. 原来没有 checkLogin() —— 公网任何人都能访问（同目录其它 4 个接口都有）
 *   2. 原来返回 'path' => 服务器绝对路径，泄露 /www/wwwroot/... 这类信息
 *      现在只返回相对路径
 */
require_once __DIR__ . '/../function.php';
checkLogin();

header('Content-Type: application/json; charset=utf-8');

/**
 * 验证路径安全性（防止路径遍历攻击）
 */
function validateFilePath($path) {
    $traversalPatterns = ['..', './', '.\\', "\0"];
    foreach ($traversalPatterns as $pattern) {
        if (strpos($path, $pattern) !== false) {
            return ['valid' => false, 'msg' => 'Path traversal detected'];
        }
    }

    if (!preg_match('/^[a-zA-Z0-9_\-.\/]+$/', $path)) {
        return ['valid' => false, 'msg' => 'Invalid path characters'];
    }

    if (trim($path) === '') {
        return ['valid' => false, 'msg' => 'Path cannot be empty'];
    }

    return ['valid' => true, 'msg' => 'OK'];
}

$path = $_GET['path'] ?? '';

$validation = validateFilePath($path);
if (!$validation['valid']) {
    http_response_code(400);
    echo json_encode(['code' => -1, 'exists' => false, 'msg' => $validation['msg']]);
    exit;
}

$root_dir = dirname(dirname(__DIR__));
$allowed_dir = realpath($root_dir . '/API');
$full_path = $allowed_dir . '/' . $path;
$real_path = realpath($full_path);

// 最终路径必须还在 API 目录内
if ($real_path === false || strpos($real_path, $allowed_dir) !== 0) {
    http_response_code(403);
    echo json_encode(['code' => -1, 'exists' => false, 'msg' => 'Access denied']);
    exit;
}

echo json_encode([
    'code'          => 0,
    'exists'        => (file_exists($real_path) && is_file($real_path)),
    'relative_path' => $path,   // 不再返回服务器绝对路径
]);
