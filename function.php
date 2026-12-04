<?php
error_reporting(0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

@ini_set('log_errors', 0);

require_once "functions.php";
// 注意：config.php 必须在数据库连接之后加载（它依赖 $conn 读取配置）

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Cookie");

// 数据库配置
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'api_site');
define('DB_USER', 'api_site');
define('DB_PASS', '');  // 安装时填写
define('DB_CHARSET', 'utf8mb4');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) {
    error_log('数据库连接失败: ' . mysqli_connect_error());
    define('DB_CONNECT_ERROR', true);
    // 连接失败时也加载配置（会使用默认值）
    require_once __DIR__ . '/config.php';
} else {
    mysqli_set_charset($conn, DB_CHARSET);
    define('DB_CONNECT_ERROR', false);

    // 数据库已连接，现在加载配置
    require_once __DIR__ . '/config.php';
    
    $create_log_table_sql = "CREATE TABLE IF NOT EXISTS `admin_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `admin_id` int(11) NOT NULL COMMENT '管理员ID',
        `admin_name` varchar(50) NOT NULL COMMENT '管理员名称',
        `action` varchar(100) NOT NULL COMMENT '操作类型',
        `target` varchar(255) DEFAULT '' COMMENT '操作目标',
        `ip` varchar(50) NOT NULL COMMENT '操作IP',
        `user_agent` text COMMENT '用户代理',
        `result` tinyint(1) DEFAULT '1' COMMENT '操作结果: 1成功 0失败',
        `error_msg` varchar(500) DEFAULT '' COMMENT '错误信息',
        `created_at` datetime NOT NULL COMMENT '操作时间',
        PRIMARY KEY (`id`),
        KEY `idx_admin_id` (`admin_id`),
        KEY `idx_action` (`action`),
        KEY `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员操作日志表';";
    mysqli_query($conn, $create_log_table_sql);
}

define('JSON_OPTIONS', JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

function ipLock() {
    global $conn;
    
    if (DB_CONNECT_ERROR || !$conn) {
        return;
    }
    
    // 配置
    $max_attempts = 10;    // 最大允许失败次数
    $lock_minutes  = 15;   // 锁定分钟
    $clean_minutes = 60;   // 自动清理过期记录
    
    $ip = getClientIp();
    $now = time();

    mysqli_query($conn, "DELETE FROM ip_blacklist WHERE expire_at IS NOT NULL AND expire_at < $now");

    $stmt = mysqli_prepare($conn, "SELECT * FROM ip_blacklist WHERE ip = ?");
    if (!$stmt) return; // 预处理失败时直接返回
    
    mysqli_stmt_bind_param($stmt, "s", $ip);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) return; // 查询失败时直接返回
    
    $black = mysqli_fetch_assoc($result);
    if ($black) {
        $msg = '你的 IP 已被禁止访问';
        if ($black['reason']) $msg .= '：' . $black['reason'];
        if ($black['expire_at']) {
            $left = round(($black['expire_at'] - $now) / 60);
            $msg .= "，将在 $left 分钟后解除";
        }
        http_response_code(403);
        echo_json([
            'code' => -1,
            'msg'  => $msg
        ]);
    }

    $lock_expire = $now - ($lock_minutes * 60);
    $clean_expire = $now - ($clean_minutes * 60);
    mysqli_query($conn, "DELETE FROM ip_lock WHERE attempt_time < $clean_expire");

    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM ip_lock WHERE ip = ? AND attempt_time > ?");
    if (!$stmt) return; // 预处理失败时直接返回
    
    mysqli_stmt_bind_param($stmt, "si", $ip, $lock_expire);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if (!$res) return; // 查询失败时直接返回
    
    $row = mysqli_fetch_assoc($res);
    $attempts = (int)$row['cnt'];

    if ($attempts >= $max_attempts) {
        echo_json([
            'code' => -1,
            'msg'  => "请求频繁，请 $lock_minutes 分钟后再试"
        ]);
    }
}

function addIpFail() {
    global $conn;
    $ip = getClientIp();
    $now = time();
    mysqli_query($conn, "INSERT INTO ip_lock (ip, attempt_time) VALUES ('$ip', $now)");
}

// @param string $ip IP地址
// @param string $reason 原因
// @param int $expire 过期时间（秒），0为永久
function addToBlacklist($ip, $reason = '', $expire = 0) {
    global $conn;
    
    if (DB_CONNECT_ERROR || !$conn) {
        return false;
    }
    
    $now = time();
    $expire_at = $expire > 0 ? $now + $expire : null;
    
    $stmt = mysqli_prepare($conn, "REPLACE INTO ip_blacklist (ip, reason, created_at, expire_at) VALUES (?, ?, ?, ?)");
    if (!$stmt) return false;
    
    if ($expire_at === null) {
        mysqli_stmt_bind_param($stmt, "ssis", $ip, $reason, $now, $expire_at);
    } else {
        mysqli_stmt_bind_param($stmt, "ssii", $ip, $reason, $now, $expire_at);
    }
    
    return mysqli_stmt_execute($stmt);
}

function removeFromBlacklist($ip) {
    global $conn;
    $stmt = mysqli_prepare($conn, "DELETE FROM ip_blacklist WHERE ip = ?");
    mysqli_stmt_bind_param($stmt, "s", $ip);
    return mysqli_stmt_execute($stmt);
}

require_once __DIR__ . '/inc/oplog.php';

function getClientIp() {
    if (function_exists('oplog_client_ip')) {
        $__i = oplog_client_ip();
        return $__i['real_ip'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        foreach ($ips as $ip) {
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    
    $keys = [
        'HTTP_X_REAL_IP',
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED'
    ];
    foreach ($keys as $k) {
        if (!empty($_SERVER[$k])) {
            $ips = explode(',', $_SERVER[$k]);
            foreach ($ips as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
    }
    
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    
    return '0.0.0.0';
}

function checkAntiCrawler() {
    global $config;

    if (empty($config['anti_crawler_enabled'])) return;

    $ip = getClientIp();

    $whitelist = trim($config['anti_crawler_whitelist'] ?? '');
    if (!empty($whitelist)) {
        $whitelist_ips = array_filter(array_map('trim', explode("\n", $whitelist)));
        if (in_array($ip, $whitelist_ips)) return;
    }

    $cache_dir = __DIR__ . '/cache';
    if (!is_dir($cache_dir)) @mkdir($cache_dir, 0755, true);

    $daily_limit = intval($config['anti_crawler_daily_limit'] ?? 0);
    if ($daily_limit > 0) {
        $today = date('Y-m-d');
        $global_file = $cache_dir . '/global_' . $today . '.txt';
        $global_count = 0;
        if (file_exists($global_file)) {
            $global_count = intval(file_get_contents($global_file));
        }
        $global_count++;
        @file_put_contents($global_file, strval($global_count));
        if ($global_count > $daily_limit) {
            header('HTTP/1.1 503 Service Unavailable');
            echo json_encode(['code' => -97, 'msg' => '今日调用额度已用完，请明日再试']);
            exit;
        }
    }

    $rate = max(1, intval($config['anti_crawler_rate'] ?? 30));
    $rate_file = $cache_dir . '/rate_' . md5($ip) . '.txt';

    if (file_exists($rate_file)) {
        $data = json_decode(file_get_contents($rate_file), true);
        if ($data && $data['time'] == time()) {
            $data['count']++;
            if ($data['count'] > $rate) {
                header('HTTP/1.1 429 Too Many Requests');
                echo json_encode(['code' => -98, 'msg' => '请求过于频繁，请稍后再试']);
                exit;
            }
        } else {
            $data = ['time' => time(), 'count' => 1];
        }
    } else {
        $data = ['time' => time(), 'count' => 1];
    }
    @file_put_contents($rate_file, json_encode($data));
}

function addCount($api_id, $tf = true, $apikey = '') {
    global $conn;

    if ($tf) {
        checkApiStatus($api_id);
    }

    if (empty($apikey)) {
        $apikey = trim($_GET["apikey"] ?? "");
    }

    if (DB_CONNECT_ERROR || !$conn) return false;
    $api_id = intval($api_id);

    $ip = getClientIp();
    $dedupKey = md5($ip . '_' . $api_id . '_' . time());
    $dedupFile = sys_get_temp_dir() . '/api_dedup_' . $dedupKey . '.lock';
    if (file_exists($dedupFile)) {
        return false; // 同一秒内已记录过，跳过
    }
    @file_put_contents($dedupFile, '1');
    @touch($dedupFile, time() + 2); // 2秒后过期

    $today = date('Y-m-d');

    $stmt = mysqli_prepare($conn, "SELECT id FROM api_count WHERE api_id = ? AND call_date = ?");
    mysqli_stmt_bind_param($stmt, 'is', $api_id, $today);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $update_stmt = mysqli_prepare($conn, "UPDATE api_count SET call_count = call_count + 1 WHERE api_id = ? AND call_date = ?");
        mysqli_stmt_bind_param($update_stmt, 'is', $api_id, $today);
        mysqli_stmt_execute($update_stmt);
    } else {
        $insert_stmt = mysqli_prepare($conn, "INSERT INTO api_count (api_id, call_date, call_count) VALUES (?, ?, 1)");
        mysqli_stmt_bind_param($insert_stmt, 'is', $api_id, $today);
        mysqli_stmt_execute($insert_stmt);
    }
    
    $ip = getClientIp();
    $log_qq = '';
    $log_uid = null;
    $log_apikey = substr(trim($apikey), 0, 32);
    if (!empty($log_apikey) && strlen($log_apikey) === 32) {
        $key_stmt = mysqli_prepare($conn, "SELECT qq, user_id FROM api_key WHERE api_key = ? AND status = 1");
        mysqli_stmt_bind_param($key_stmt, 's', $log_apikey);
        mysqli_stmt_execute($key_stmt);
        $key_res = mysqli_stmt_get_result($key_stmt);
        if ($key_row = mysqli_fetch_assoc($key_res)) {
            $log_qq = $key_row['qq'];
            $log_uid = $key_row['user_id'];
        }
        mysqli_stmt_close($key_stmt);
    }
    $insert_log_stmt = mysqli_prepare($conn, "INSERT INTO api_call_log (api_id, ip, call_time, apikey, user_id, qq) VALUES (?, ?, NOW(), ?, ?, ?)");
    mysqli_stmt_bind_param($insert_log_stmt, 'issis', $api_id, $ip, $log_apikey, $log_uid, $log_qq);
    mysqli_stmt_execute($insert_log_stmt);
    
    return true;
}

function getApiInfo($api_id) {
    global $conn;
    if (DB_CONNECT_ERROR || !$conn) {
        return null;
    }
    $api_id = intval($api_id);
    $stmt = mysqli_prepare($conn, "SELECT * FROM api_list WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $api_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $info = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt); // 防资源泄漏
    return $info ?: null;
}

function getEnabledApi() {
    global $conn;
    $result = mysqli_query($conn, "SELECT * FROM api_list WHERE status = 1 ORDER BY id DESC");
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = $row;
    }
    return $list;
}

function getAllApi() {
    global $conn;
    $result = mysqli_query($conn, "SELECT * FROM api_list ORDER BY id DESC");
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = $row;
    }
    return $list;
}

function getApiStats($api_id) {
    global $conn;
    $api_id = intval($api_id);
    
    $total_stmt = mysqli_prepare($conn, "SELECT SUM(call_count) AS total FROM api_count WHERE api_id = ?");
    mysqli_stmt_bind_param($total_stmt, 'i', $api_id);
    mysqli_stmt_execute($total_stmt);
    $total = mysqli_fetch_assoc(mysqli_stmt_get_result($total_stmt))['total'] ?? 0;
    
    $today = date('Y-m-d');
    $today_stmt = mysqli_prepare($conn, "SELECT call_count AS today FROM api_count WHERE api_id = ? AND call_date = ?");
    mysqli_stmt_bind_param($today_stmt, 'is', $api_id, $today);
    mysqli_stmt_execute($today_stmt);
    $today_count = mysqli_fetch_assoc(mysqli_stmt_get_result($today_stmt))['today'] ?? 0;
    
    return [
        'total' => $total,
        'today' => $today_count
    ];
}

function getFriendLinks() {
    global $conn;
    $result = mysqli_query($conn, "SELECT * FROM friend_links WHERE status = 1 ORDER BY sort ASC, id DESC");
    $links = [];
    while ($row = mysqli_fetch_assoc($result)) {
        if (!empty($row['url']) && !preg_match('/^https?:\/\//i', $row['url'])) {
            $row['url'] = 'https://' . $row['url'];
        }
        $links[] = $row;
    }
    return $links;
}

function setCache($api_id, $cache_key, $cache_content, $expire = 3600) {
    global $conn;
    $api_id = intval($api_id);
    $cache_key = mysqli_real_escape_string($conn, $cache_key);
    $cache_content = mysqli_real_escape_string($conn, $cache_content);
    $expire_time = time() + $expire;
    
    $stmt = mysqli_prepare($conn, "REPLACE INTO api_cache (api_id, cache_key, cache_content, expire_time) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'issi', $api_id, $cache_key, $cache_content, $expire_time);
    return mysqli_stmt_execute($stmt);
}

function getCache($api_id, $cache_key) {
    global $conn;
    $api_id = intval($api_id);
    $cache_key = mysqli_real_escape_string($conn, $cache_key);
    
    $stmt = mysqli_prepare($conn, "SELECT cache_content, expire_time FROM api_cache WHERE api_id = ? AND cache_key = ?");
    mysqli_stmt_bind_param($stmt, 'is', $api_id, $cache_key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    if (!$row || $row['expire_time'] < time()) {
        if ($row) {
            $delete_stmt = mysqli_prepare($conn, "DELETE FROM api_cache WHERE api_id = ? AND cache_key = ?");
            mysqli_stmt_bind_param($delete_stmt, 'is', $api_id, $cache_key);
            mysqli_stmt_execute($delete_stmt);
        }
        return false;
    }
    return $row['cache_content'];
}

function deleteCache($api_id, $cache_key) {
    global $conn;
    $api_id = intval($api_id);
    $cache_key = mysqli_real_escape_string($conn, $cache_key);
    $stmt = mysqli_prepare($conn, "DELETE FROM api_cache WHERE api_id = ? AND cache_key = ?");
    mysqli_stmt_bind_param($stmt, 'is', $api_id, $cache_key);
    return mysqli_stmt_execute($stmt);
}

function apiResponse($code, $msg, $data = [], $extra = [])
{
    $response = array_merge([
        'code' => $code,
        'msg'  => $msg,
        'data' => $data
    ], $extra);
    echo json_encode($response, JSON_OPTIONS);
    exit;
}

function curl($url, $method, $headers, $params){
    if (is_array($params)) {
        $requestString = http_build_query($params);
    } else {
        $requestString = $params ? : '';
    }
    if (empty($headers)) {
        $headers = array('Content-type: text/json'); 
    } elseif (!is_array($headers)) {
        parse_str($headers,$headers);
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_VERBOSE, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    switch ($method){  
        case "GET" : curl_setopt($ch, CURLOPT_HTTPGET, 1);break;  
        case "POST": curl_setopt($ch, CURLOPT_POST, 1);
                     curl_setopt($ch, CURLOPT_POSTFIELDS, $requestString);break;  
        case "PUT" : curl_setopt ($ch, CURLOPT_CUSTOMREQUEST, "PUT");   
                     curl_setopt($ch, CURLOPT_POSTFIELDS, $requestString);break;  
        case "DELETE":  curl_setopt ($ch, CURLOPT_CUSTOMREQUEST, "DELETE");   
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $requestString);break;  
    }
    $response = curl_exec($ch);
    
    curl_close($ch);
    
    if (stristr($response, 'HTTP 404') || $response == '') {
        return array('Error' => '请求错误');
    }
    return $response;
} 
function echo_json($data, $options = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    $jsonStr = json_encode($data, $options);
    echo $jsonStr;
    exit;
}

function redirectTo($targetUrl){
$method = $_SERVER['REQUEST_METHOD'];
$headers = getallheaders();
$body = file_get_contents('php://input');
$queryString = $_SERVER['QUERY_STRING'];
$requestUrl = $targetUrl;
if (!empty($queryString)) {
    $requestUrl .= '?' . $queryString;
}
$ch = curl_init($requestUrl);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
$curlHeaders = [];
foreach ($headers as $key => $value) {
    if (strcasecmp($key, 'Host') == 0) continue;
    if (strcasecmp($key, 'Content-Length') == 0) continue;
    if (strcasecmp($key, 'Content-Encoding') == 0) continue;//curl_setopt($ch, CURLOPT_ENCODING, '');

    $curlHeaders[] = "$key: $value";
}
curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
curl_setopt($ch, CURLOPT_ENCODING, '');

if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
}
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
   return [$response,$httpCode];
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone($phone) {
    return preg_match('/^1[3-9]\d{9}$/', $phone) === 1;
}

function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function isValidIp($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP) !== false;
}

function xssFilter($str) {
    if (is_array($str)) {
        return array_map('xssFilter', $str);
    }
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function generatePasswordHash($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPasswordHash($password, $hash) {
    return password_verify($password, $hash);
}

function generateRandomString($length = 16, $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789') {
    $charsLength = strlen($chars);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $chars[rand(0, $charsLength - 1)];
    }
    return $randomString;
}

function formatDateTime($timestamp = null, $format = 'Y-m-d H:i:s') {
    if ($timestamp === null) {
        $timestamp = time();
    } elseif (!is_numeric($timestamp)) {
        $timestamp = strtotime($timestamp);
    }
    return date($format, $timestamp);
}

function getTimeDiff($startTime, $endTime = null) {
    if ($endTime === null) {
        $endTime = time();
    } elseif (!is_numeric($endTime)) {
        $endTime = strtotime($endTime);
    }
    if (!is_numeric($startTime)) {
        $startTime = strtotime($startTime);
    }
    
    $diff = abs($endTime - $startTime);
    
    return [
        'seconds' => $diff,
        'minutes' => floor($diff / 60),
        'hours' => floor($diff / 3600),
        'days' => floor($diff / 86400),
        'weeks' => floor($diff / 604800),
        'months' => floor($diff / 2592000),
        'years' => floor($diff / 31536000)
    ];
}

function arrayDeepCopy($array) {
    return json_decode(json_encode($array), true);
}

function arrayFlatten($array) {
    $result = [];
    foreach ($array as $item) {
        if (is_array($item)) {
            $result = array_merge($result, arrayFlatten($item));
        } else {
            $result[] = $item;
        }
    }
    return $result;
}

function arrayUniqueAssoc($array) {
    $seen = [];
    $result = [];
    foreach ($array as $key => $value) {
        $valueHash = is_array($value) ? serialize($value) : $value;
        if (!in_array($valueHash, $seen)) {
            $seen[] = $valueHash;
            $result[$key] = $value;
        }
    }
    return $result;
}

function formatFileSize($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $size = abs($bytes);
    $unitIndex = 0;
    
    while ($size >= 1024 && $unitIndex < count($units) - 1) {
        $size /= 1024;
        $unitIndex++;
    }
    
    return round($size, $precision) . ' ' . $units[$unitIndex];
}

function validateFileUpload($file, $allowedTypes = [], $maxSize = 2097152) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => '文件超过服务器限制',
            UPLOAD_ERR_FORM_SIZE => '文件超过表单限制',
            UPLOAD_ERR_PARTIAL => '文件上传不完整',
            UPLOAD_ERR_NO_FILE => '未选择文件',
            UPLOAD_ERR_NO_TMP_DIR => '临时目录不存在',
            UPLOAD_ERR_CANT_WRITE => '文件写入失败',
            UPLOAD_ERR_EXTENSION => '文件被扩展程序拒绝'
        ];
        return [
            'success' => false,
            'message' => $errorMessages[$file['error']] ?? '上传失败'
        ];
    }
    
    if ($file['size'] > $maxSize) {
        return [
            'success' => false,
            'message' => '文件大小超过限制'
        ];
    }
    
    if (!empty($allowedTypes)) {
        $fileType = mime_content_type($file['tmp_name']);
        if (!in_array($fileType, $allowedTypes)) {
            return [
                'success' => false,
                'message' => '文件类型不允许'
            ];
        }
    }
    
    return [
        'success' => true,
        'message' => '上传成功',
        'file' => $file
    ];
}

function parseUrlParams($url) {
    $params = [];
    $urlParts = parse_url($url);
    if (isset($urlParts['query'])) {
        parse_str($urlParts['query'], $params);
    }
    return $params;
}

function truncateString($str, $length = 100, $suffix = '...') {
    if (mb_strlen($str, 'UTF-8') <= $length) {
        return $str;
    }
    return mb_substr($str, 0, $length, 'UTF-8') . $suffix;
}

function generateFriendlyFileName($originalName) {
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $name = pathinfo($originalName, PATHINFO_FILENAME);
    $name = preg_replace('/[^a-zA-Z0-9_\x{4e00}-\x{9fa5}]/u', '_', $name);
    $name = trim($name, '_');
    $timestamp = time();
    $random = substr(md5(uniqid()), 0, 6);
    
    if ($ext) {
        return "{$name}_{$timestamp}_{$random}.{$ext}";
    }
    return "{$name}_{$timestamp}_{$random}";
}

/**
 * 使用 AES-256-GCM 加密字符串
 * @param string $str 要加密的字符串
 * @param string $key 256-bit 密钥（64位十六进制字符串），可选，默认使用配置中的密钥
 * @return string 加密后的字符串（base64编码，包含IV和Tag）
 */
function simpleEncrypt($str, $key = null) {
    global $config;
    
    if ($key === null) {
        $key = $config['encryption_key'] ?? bin2hex(random_bytes(32));
    }
    
    $key = hex2bin($key);
    $iv = random_bytes(openssl_cipher_iv_length('aes-256-gcm'));
    $tag = '';
    
    $encrypted = openssl_encrypt(
        $str,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );
    
    return base64_encode($iv . $tag . $encrypted);
}

/**
 * 使用 AES-256-GCM 解密字符串
 * @param string $str 加密后的字符串（base64编码）
 * @param string $key 256-bit 密钥（64位十六进制字符串），可选，默认使用配置中的密钥
 * @return string|false 解密后的字符串，失败返回false
 */
function simpleDecrypt($str, $key = null) {
    global $config;
    
    if ($key === null) {
        $key = $config['encryption_key'] ?? '';
    }
    
    $key = hex2bin($key);
    
    if ($key === false) {
        return false;
    }
    
    $data = base64_decode($str);
    
    if ($data === false) {
        return false;
    }
    
    $iv_len = openssl_cipher_iv_length('aes-256-gcm');
    $tag_len = 16;
    
    if (strlen($data) < $iv_len + $tag_len) {
        return false;
    }
    
    $iv = substr($data, 0, $iv_len);
    $tag = substr($data, $iv_len, $tag_len);
    $encrypted = substr($data, $iv_len + $tag_len);
    
    return openssl_decrypt(
        $encrypted,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );
}

function searchEnabledApi($keyword) {
    global $conn;
    $keyword = mysqli_real_escape_string($conn, $keyword);
    $likeKeyword = "%{$keyword}%";
    
    $stmt = mysqli_prepare($conn, "
        SELECT * FROM api_list 
        WHERE status = 1 
        AND (name LIKE ? OR description LIKE ? OR url LIKE ?) 
        ORDER BY id DESC
    ");
    mysqli_stmt_bind_param($stmt, 'sss', $likeKeyword, $likeKeyword, $likeKeyword);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = $row;
    }
    return $list;
}

function searchApi($keyword) {
    global $conn;
    $keyword = mysqli_real_escape_string($conn, $keyword);
    $likeKeyword = "%{$keyword}%";
    
    $stmt = mysqli_prepare($conn, "
        SELECT * FROM api_list 
        WHERE (name LIKE ? OR description LIKE ? OR url LIKE ?) 
        ORDER BY id DESC
    ");
    mysqli_stmt_bind_param($stmt, 'sss', $likeKeyword, $likeKeyword, $likeKeyword);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $list = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $list[] = $row;
    }
    return $list;
}

function checkApiStatus($api_id) {
    global $conn;
    
    if (DB_CONNECT_ERROR || !$conn) {
        return true;
    }

    $api_id = (int)$api_id;
    $stmt = mysqli_prepare($conn, "SELECT status, sponsor_min_amount, sponsor_level_mode, sponsor_level_id FROM api_list WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $api_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $api = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    
    if (!$api) {
        header('Content-Type: application/json; charset=utf-8');
        echo_json([
            'code' => -1,
            'msg'  => '接口不存在，可以联系站长添加'
        ]);
    } 
    
    if ($api['status'] === 0) {
        header('Content-Type: application/json; charset=utf-8');
        echo_json([
            'code' => -2,
            'msg'  => '接口已下架，有问题请联系站长'
        ]);
    }
    
    if ($api['status'] === 2) {
        $apikey = trim($_GET["apikey"] ?? "");
        if (!empty($apikey) && checkApiKey($apikey)) {
            return true;
        }
        header('Content-Type: application/json; charset=utf-8');
        echo_json([
            'code' => -2,
            'msg'  => '接口需要apikey才能调用，有需要请联系站长'
        ]);
        return false;
    }
    
    if ($api['status'] === 3) {
        $apikey = trim($_GET["apikey"] ?? "");
        if (empty($apikey)) {
            header('Content-Type: application/json; charset=utf-8');
            echo_json([
                'code' => -3,
                'msg'  => '此接口为赞助专属，需要apikey才能调用'
            ]);
            return false;
        }
        
        $sponsor_info = getUserSponsorStatus($apikey);
        if (!$sponsor_info['is_sponsor']) {
            header('Content-Type: application/json; charset=utf-8');
            echo_json([
                'code' => -3,
                'msg'  => '此接口为赞助专属，您还不是赞助者'
            ]);
            return false;
        }
        
        $level_mode = intval($api['sponsor_level_mode'] ?? 0);
        $levels_enabled = (getSponsorLevelsFromDB() && count(getSponsorLevelsFromDB()) > 0);
        
        if ($level_mode === 1 && $levels_enabled) {
            $required_level_id = intval($api['sponsor_level_id'] ?? 0);
            if ($required_level_id > 0) {
                $user_level = getUserSponsorLevelByAmount($sponsor_info['sponsor_amount']);
                $required_level = null;
                $all_levels = getSponsorLevelsFromDB();
                foreach ($all_levels as $lv) {
                    if ($lv['id'] == $required_level_id) {
                        $required_level = $lv;
                        break;
                    }
                }
                if ($required_level) {
                    if ($sponsor_info['sponsor_amount'] < floatval($required_level['min_amount'])) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo_json([
                            'code' => -3,
                            'msg'  => '此接口需要"' . $required_level['name'] . '"（最低赞助 ¥' . floatval($required_level['min_amount']) . '），您当前赞助金额为 ¥' . $sponsor_info['sponsor_amount']
                        ]);
                        return false;
                    }
                }
            }
        } else {
            $min_amount = floatval($api['sponsor_min_amount'] ?? 0);
            if ($min_amount > 0 && $sponsor_info['sponsor_amount'] < $min_amount) {
                header('Content-Type: application/json; charset=utf-8');
                echo_json([
                    'code' => -3,
                    'msg'  => '此接口最低赞助金额为 ¥' . $min_amount . '，您当前赞助金额为 ¥' . $sponsor_info['sponsor_amount']
                ]);
                return false;
            }
        }
        
        return true;
    }

    return true;
}

function getUserSponsorStatus($apikey) {
    global $conn;
    if (!$conn || strlen($apikey) != 32) {
        return ['is_sponsor' => false, 'sponsor_amount' => 0, 'sponsor_level' => ''];
    }

    $stmt = mysqli_prepare($conn, "SELECT qq, user_id FROM api_key WHERE api_key = ? AND status = 1");
    mysqli_stmt_bind_param($stmt, 's', $apikey);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $api_key_info = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$api_key_info || empty($api_key_info['qq'])) {
        return ['is_sponsor' => false, 'sponsor_amount' => 0, 'sponsor_level' => ''];
    }

    $qq = $api_key_info['qq'];
    $user_id = $api_key_info['user_id'];

    $stmt = mysqli_prepare($conn, "SELECT is_sponsor, sponsor_amount, sponsor_level FROM user WHERE qq = ? OR id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $qq, $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user_info = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($user_info) {
        $amount = floatval($user_info['sponsor_amount'] ?? 0);
        if ($amount <= 0) {
            $stmt2 = mysqli_prepare($conn, "SELECT IFNULL(SUM(money), 0) as total FROM sponsor WHERE qq = ?");
            mysqli_stmt_bind_param($stmt2, 's', $qq);
            mysqli_stmt_execute($stmt2);
            $res2 = mysqli_stmt_get_result($stmt2);
            $sp = mysqli_fetch_assoc($res2);
            mysqli_stmt_close($stmt2);
            if ($sp) $amount = floatval($sp['total']);
        }
        return [
            'is_sponsor' => $amount > 0,
            'sponsor_amount' => $amount,
            'sponsor_level' => $user_info['sponsor_level'] ?? ''
        ];
    }

    return ['is_sponsor' => false, 'sponsor_amount' => 0, 'sponsor_level' => ''];
}

function getUserSponsorStatusByQQ($qq) {
    global $conn;
    if (!$conn || empty($qq)) {
        return ['is_sponsor' => false, 'sponsor_amount' => 0, 'sponsor_level' => ''];
    }
    
    $stmt = mysqli_prepare($conn, "SELECT money FROM sponsor WHERE qq = ?");
    mysqli_stmt_bind_param($stmt, 's', $qq);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $sponsor_info = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    
    if ($sponsor_info) {
        $money = floatval($sponsor_info['money'] ?? 0);
        if ($money >= 0) {
            return [
                'is_sponsor' => $money > 0,
                'sponsor_amount' => $money,
                'sponsor_level' => ''
            ];
        }
    }
    
    $stmt = mysqli_prepare($conn, "SELECT is_sponsor, sponsor_amount, sponsor_level FROM user WHERE qq = ?");
    mysqli_stmt_bind_param($stmt, 's', $qq);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user_info = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
    
    if ($user_info && $user_info['is_sponsor'] == 1) {
        return [
            'is_sponsor' => true,
            'sponsor_amount' => floatval($user_info['sponsor_amount'] ?? 0),
            'sponsor_level' => $user_info['sponsor_level'] ?? ''
        ];
    }
    
    return ['is_sponsor' => false, 'sponsor_amount' => 0, 'sponsor_level' => ''];
}

function generateCaptcha($length = 4) {
    $chars = '0123456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $captcha = '';
    for ($i = 0; $i < $length; $i++) {
        $captcha .= $chars[mt_rand(0, strlen($chars) - 1)];
    }
    return $captcha;
}

function createCaptchaImage($captcha) {
    $width = 120;
    $height = 40;
    
    $image = imagecreatetruecolor($width, $height);
    
    $bgColor = imagecolorallocate($image, 245, 245, 245);
    imagefill($image, 0, 0, $bgColor);
    
    $textColor = imagecolorallocate($image, 0, 51, 102);
    
    for ($i = 0; $i < 4; $i++) {
        $lineColor = imagecolorallocate($image, mt_rand(150, 200), mt_rand(150, 200), mt_rand(150, 200));
        imageline($image, mt_rand(0, $width), mt_rand(0, $height), mt_rand(0, $width), mt_rand(0, $height), $lineColor);
    }
    
    for ($i = 0; $i < 30; $i++) {
        $pointColor = imagecolorallocate($image, mt_rand(100, 200), mt_rand(100, 200), mt_rand(100, 200));
        imagesetpixel($image, mt_rand(0, $width), mt_rand(0, $height), $pointColor);
    }
    
    $fontSize = 18;
    $fontWidth = imagefontwidth($fontSize);
    $charWidth = ($width - 20) / strlen($captcha);
    
    for ($i = 0; $i < strlen($captcha); $i++) {
        $angle = mt_rand(-15, 15);
        $x = 10 + $i * $charWidth + mt_rand(-3, 3);
        $y = $height / 2 + $fontSize / 2 + mt_rand(-3, 3);
        imagestring($image, $fontSize, $x, $y - $fontSize, $captcha[$i], $textColor);
    }
    
    header('Content-Type: image/png');
    imagepng($image);
    imagedestroy($image);
}

function validateCaptcha($input, $tokenName = 'captcha') {
    if (empty($input) || empty($_SESSION[$tokenName])) {
        return false;
    }
    return strtoupper(trim($input)) === strtoupper($_SESSION[$tokenName]);
}

function clearCaptcha($tokenName = 'captcha') {
    unset($_SESSION[$tokenName]);
}

function initUserTable() {
    global $conn;
    if(!$conn) return false;
    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS `user` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `nickname` VARCHAR(50) NOT NULL,
            `qq` VARCHAR(20) NOT NULL UNIQUE,
            `is_sponsor` TINYINT DEFAULT 0 COMMENT '是否赞助者：0否 1是',
            `sponsor_level` VARCHAR(50) DEFAULT NULL COMMENT '赞助等级',
            `sponsor_amount` DECIMAL(10,2) DEFAULT 0 COMMENT '赞助金额',
            `is_blacklist` TINYINT DEFAULT 0 COMMENT '是否黑名单：0否 1是',
            `status` TINYINT DEFAULT 1 COMMENT '状态：1正常 0禁用',
            `create_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
            `last_login_time` TIMESTAMP NULL COMMENT '最后登录时间',
            `last_login_ip` VARCHAR(50) DEFAULT NULL COMMENT '最后登录IP'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

function tableColumnExists($table, $column) {
    global $conn;
    if(!$conn) return false;
    $stmt = mysqli_prepare($conn, "SHOW COLUMNS FROM `$table` LIKE ?");
    mysqli_stmt_bind_param($stmt, "s", $column);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $exists = mysqli_num_rows($result) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}

function updateUserTable() {
    global $conn;
    if(!$conn) return false;

    if (!tableColumnExists('user', 'is_sponsor')) {
        @mysqli_query($conn, "ALTER TABLE user ADD `is_sponsor` TINYINT DEFAULT 0 COMMENT '是否赞助者：0否 1是'");
    }
    if (!tableColumnExists('user', 'sponsor_level')) {
        @mysqli_query($conn, "ALTER TABLE user ADD `sponsor_level` VARCHAR(50) DEFAULT NULL COMMENT '赞助等级'");
    }
    if (!tableColumnExists('user', 'sponsor_amount')) {
        @mysqli_query($conn, "ALTER TABLE user ADD `sponsor_amount` DECIMAL(10,2) DEFAULT 0 COMMENT '赞助金额'");
    }
    if (!tableColumnExists('user', 'is_blacklist')) {
        @mysqli_query($conn, "ALTER TABLE user ADD `is_blacklist` TINYINT DEFAULT 0 COMMENT '是否黑名单：0否 1是'");
    }
}

function initApiKeyTable() {
    global $conn;
    if(!$conn) return false;
    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS `api_key` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `api_key` CHAR(32) NOT NULL UNIQUE,
            `qq` VARCHAR(20) NOT NULL,
            `user_id` INT,
            `email` VARCHAR(100),
            `reason` TEXT,
            `status` TINYINT DEFAULT 1,
            `apply_time` TIMESTAMP NULL,
            `call_count` INT DEFAULT 0,
            `last_used_time` TIMESTAMP NULL,
            `create_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

function fixUserTable() {
    global $conn;
    if(!$conn) return false;
    mysqli_query($conn, "ALTER TABLE user MODIFY COLUMN create_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
    mysqli_query($conn, "ALTER TABLE user MODIFY COLUMN last_login_time TIMESTAMP NULL");
    $col1 = mysqli_query($conn, "SHOW COLUMNS FROM user LIKE 'is_sponsor'");
    if (mysqli_num_rows($col1) == 0) {
        mysqli_query($conn, "ALTER TABLE user ADD COLUMN `is_sponsor` TINYINT DEFAULT 0 COMMENT '是否赞助者：0否 1是'");
    }
    $col2 = mysqli_query($conn, "SHOW COLUMNS FROM user LIKE 'sponsor_amount'");
    if (mysqli_num_rows($col2) == 0) {
        mysqli_query($conn, "ALTER TABLE user ADD COLUMN `sponsor_amount` DECIMAL(10,2) DEFAULT 0 COMMENT '赞助金额'");
    }
    $col3 = mysqli_query($conn, "SHOW COLUMNS FROM user LIKE 'avatar'");
    if (mysqli_num_rows($col3) == 0) {
        mysqli_query($conn, "ALTER TABLE user ADD COLUMN `avatar` VARCHAR(500) DEFAULT NULL COMMENT '用户头像URL'");
    }
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `ticket` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `qq` VARCHAR(20) NOT NULL COMMENT '用户QQ号',
        `nickname` VARCHAR(50) DEFAULT '' COMMENT '用户昵称',
        `title` VARCHAR(200) NOT NULL COMMENT '工单标题',
        `status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '状态：0待处理 1处理中 2已关闭',
        `last_reply_time` TIMESTAMP NULL DEFAULT NULL COMMENT '最后回复时间',
        `last_reply_type` TINYINT(1) DEFAULT 0 COMMENT '最后回复者类型：0用户 1管理员',
        `create_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
        PRIMARY KEY (`id`),
        KEY `idx_qq` (`qq`),
        KEY `idx_status` (`status`),
        KEY `idx_last_reply_time` (`last_reply_time`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='工单表'");

    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `ticket_message` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `ticket_id` INT(11) NOT NULL COMMENT '关联工单ID',
        `type` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '发送者类型：0用户 1管理员',
        `sender_name` VARCHAR(50) DEFAULT '' COMMENT '发送者名称',
        `content` TEXT NOT NULL COMMENT '消息内容',
        `create_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '发送时间',
        PRIMARY KEY (`id`),
        KEY `idx_ticket_id` (`ticket_id`),
        KEY `idx_create_time` (`create_time`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='工单消息表'");
}

function fixApiKeyTable() {
    global $conn;
    if(!$conn) return false;
    mysqli_query($conn, "ALTER TABLE api_key MODIFY COLUMN apply_time TIMESTAMP NULL");
    mysqli_query($conn, "ALTER TABLE api_key MODIFY COLUMN last_used_time TIMESTAMP NULL");
    mysqli_query($conn, "ALTER TABLE api_key MODIFY COLUMN create_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}

function fixApiListTable() {
    global $conn;
    if(!$conn) return false;
    $col = mysqli_query($conn, "SHOW COLUMNS FROM api_list LIKE 'sponsor_min_amount'");
    if (mysqli_num_rows($col) == 0) {
        mysqli_query($conn, "ALTER TABLE api_list ADD COLUMN `sponsor_min_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '最低赞助金额（状态3时生效）' AFTER `status`");
    }
    if (!tableColumnExists('api_list', 'sponsor_level_mode')) {
        @mysqli_query($conn, "ALTER TABLE api_list ADD COLUMN `sponsor_level_mode` TINYINT NOT NULL DEFAULT 0 COMMENT '0=按金额 1=按等级' AFTER `sponsor_min_amount`");
    }
    if (!tableColumnExists('api_list', 'sponsor_level_id')) {
        @mysqli_query($conn, "ALTER TABLE api_list ADD COLUMN `sponsor_level_id` INT(11) DEFAULT NULL COMMENT '所需等级ID（mode=1时生效）' AFTER `sponsor_level_mode`");
    }

    if (!tableColumnExists('api_call_log', 'apikey')) {
        @mysqli_query($conn, "ALTER TABLE api_call_log ADD COLUMN `apikey` VARCHAR(32) DEFAULT '' COMMENT '调用使用的apikey' AFTER `call_time`");
    }
    if (!tableColumnExists('api_call_log', 'user_id')) {
        @mysqli_query($conn, "ALTER TABLE api_call_log ADD COLUMN `user_id` INT(11) DEFAULT NULL COMMENT '调用用户ID' AFTER `apikey`");
    }
    if (!tableColumnExists('api_call_log', 'qq')) {
        @mysqli_query($conn, "ALTER TABLE api_call_log ADD COLUMN `qq` VARCHAR(20) DEFAULT '' COMMENT '调用用户QQ' AFTER `user_id`");
    }
}

function updateSponsorTable() {
    global $conn;
    if(!$conn) return false;

    if (!tableColumnExists('sponsor', 'qq')) {
        @mysqli_query($conn, "ALTER TABLE sponsor ADD `qq` VARCHAR(20) NOT NULL COMMENT 'QQ号' AFTER `id`");
    }
    if (tableColumnExists('sponsor', 'avatar')) {
        @mysqli_query($conn, "ALTER TABLE sponsor DROP COLUMN `avatar`");
    }
}

function updateApiKeyTable() {
    global $conn;
    if(!$conn) return false;

    if (!tableColumnExists('api_key', 'user_id')) {
        @mysqli_query($conn, "ALTER TABLE api_key ADD `user_id` INT");
    }
    if (!tableColumnExists('api_key', 'status')) {
        @mysqli_query($conn, "ALTER TABLE api_key ADD `status` TINYINT DEFAULT 1");
    }
    if (!tableColumnExists('api_key', 'email')) {
        @mysqli_query($conn, "ALTER TABLE api_key ADD `email` VARCHAR(100)");
    }
    if (!tableColumnExists('api_key', 'reason')) {
        @mysqli_query($conn, "ALTER TABLE api_key ADD `reason` TEXT");
    }
    if (!tableColumnExists('api_key', 'apply_time')) {
        @mysqli_query($conn, "ALTER TABLE api_key ADD `apply_time` DATETIME");
    }
    if (!tableColumnExists('api_key', 'call_count')) {
        @mysqli_query($conn, "ALTER TABLE api_key ADD `call_count` INT DEFAULT 0");
    }
    if (!tableColumnExists('api_key', 'last_used_time')) {
        @mysqli_query($conn, "ALTER TABLE api_key ADD `last_used_time` DATETIME");
    }
}

function updateApiListTable() {
    global $conn;
    if(!$conn) return false;

    if (!tableColumnExists('api_list', 'sponsor_min_amount')) {
        @mysqli_query($conn, "ALTER TABLE api_list ADD `sponsor_min_amount` DECIMAL(10,2) DEFAULT 0 COMMENT '最低赞助金额'");
    }
}

function initFeedbackReplyTable() {
    global $conn;
    if(!$conn) return false;
    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS `feedback_reply` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `feedback_id` INT(11) NOT NULL COMMENT '关联反馈ID',
            `type` TINYINT(1) NOT NULL DEFAULT '0' COMMENT '回复者类型：0用户 1管理员',
            `content` TEXT NOT NULL COMMENT '回复内容',
            `reply_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '回复时间',
            PRIMARY KEY (`id`),
            KEY `idx_feedback_id` (`feedback_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='反馈回复记录表';
    ");
}

// 自动创建邮箱配置表
function initMailConfigTable() {
    global $conn;
    if(!$conn) return false;
    @mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS `mail_config` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `smtp_host` VARCHAR(255) DEFAULT '' COMMENT 'SMTP服务器地址',
            `smtp_port` INT(11) DEFAULT 465 COMMENT 'SMTP端口',
            `smtp_user` VARCHAR(255) DEFAULT '' COMMENT 'SMTP用户名(邮箱地址)',
            `smtp_pass` VARCHAR(255) DEFAULT '' COMMENT 'SMTP授权码',
            `smtp_from` VARCHAR(255) DEFAULT '' COMMENT '发件人邮箱',
            `smtp_from_name` VARCHAR(100) DEFAULT '' COMMENT '发件人名称',
            `admin_email` VARCHAR(255) DEFAULT '' COMMENT '管理员接收邮箱',
            `email_reply_time` VARCHAR(100) DEFAULT '' COMMENT '邮箱回复时间',
            `update_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮箱配置表';
    ");
    $check = @mysqli_query($conn, "SELECT id FROM mail_config WHERE id = 1");
    if ($check && mysqli_num_rows($check) == 0) {
        @mysqli_query($conn, "INSERT INTO mail_config (id) VALUES (1)");
    }
}

// 自动创建赞助等级配置表
function initSponsorLevelsTable() {
    global $conn;
    if(!$conn) return false;
    @mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS `sponsor_levels` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(50) NOT NULL COMMENT '等级名称',
            `min_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '最低金额',
            `color` VARCHAR(20) DEFAULT '' COMMENT '主题色',
            `icon` VARCHAR(50) DEFAULT '' COMMENT '图标CSS类名',
            `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT '排序（越小越前）',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='赞助等级配置表';
    ");
    $check = @mysqli_query($conn, "SELECT COUNT(*) as cnt FROM sponsor_levels");
    if ($check) {
        $row = mysqli_fetch_assoc($check);
        if ($row['cnt'] == 0) {
            @mysqli_query($conn, "INSERT INTO sponsor_levels (name, min_amount, color, icon, sort_order) VALUES
                ('铜牌赞助', 0.01, '#ea580c', 'fas fa-star', 1),
                ('银牌赞助', 10.00, '#6b7280', 'fas fa-award', 2),
                ('金牌赞助', 50.00, '#f59e0b', 'fas fa-medal', 3),
                ('钻石赞助', 100.00, '#8b5cf6', 'fas fa-gem', 4)");
        }
    }
}

function getSponsorLevelsFromDB() {
    global $conn;
    if(!$conn) return [];
    $result = mysqli_query($conn, "SELECT * FROM sponsor_levels ORDER BY sort_order ASC, id ASC");
    $levels = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $levels[] = $row;
    }
    return $levels;
}

function getUserSponsorLevelByAmount($amount) {
    $levels = getSponsorLevelsFromDB();
    $current = null;
    foreach ($levels as $lv) {
        if ($amount >= floatval($lv['min_amount'])) {
            $current = $lv;
        } else {
            break;
        }
    }
    if ($current) {
        $current['bg'] = 'linear-gradient(135deg, ' . $current['color'] . ', ' . adjustColor($current['color'], -20) . ')';
    }
    return $current;
}

function getNextSponsorLevel($amount) {
    $levels = getSponsorLevelsFromDB();
    foreach ($levels as $lv) {
        if ($amount < floatval($lv['min_amount'])) {
            return $lv;
        }
    }
    return null;
}

function adjustColor($hex, $amount) {
    $hex = str_replace('#', '', $hex);
    $r = max(0, min(255, hexdec(substr($hex, 0, 2)) + $amount));
    $g = max(0, min(255, hexdec(substr($hex, 2, 2)) + $amount));
    $b = max(0, min(255, hexdec(substr($hex, 4, 2)) + $amount));
    return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT) . str_pad(dechex($g), 2, '0', STR_PAD_LEFT) . str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
}

function saveSponsorLevels($levels) {
    global $conn;
    if(!$conn) return false;
    mysqli_query($conn, "TRUNCATE TABLE sponsor_levels");
    foreach ($levels as $i => $lv) {
        $stmt = mysqli_prepare($conn, "INSERT INTO sponsor_levels (name, min_amount, color, icon, sort_order) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sdssi',
            $lv['name'],
            $lv['min_amount'],
            $lv['color'],
            $lv['icon'],
            $lv['sort_order']
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return true;
}

// 从数据库读取邮箱配置
function getMailConfig() {
    global $conn;
    if(!$conn) return null;
    $result = mysqli_query($conn, "SELECT * FROM mail_config WHERE id = 1 LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

// 保存邮箱配置到数据库
function saveMailConfig($data) {
    global $conn;
    if(!$conn) return false;
    $stmt = mysqli_prepare($conn, "
        UPDATE mail_config SET
            smtp_host = ?,
            smtp_port = ?,
            smtp_user = ?,
            smtp_pass = ?,
            smtp_from = ?,
            smtp_from_name = ?,
            admin_email = ?,
            email_reply_time = ?
        WHERE id = 1
    ");
    mysqli_stmt_bind_param($stmt, 'sissssss',
        $data['smtp_host'],
        $data['smtp_port'],
        $data['smtp_user'],
        $data['smtp_pass'],
        $data['smtp_from'],
        $data['smtp_from_name'],
        $data['admin_email'],
        $data['email_reply_time']
    );
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

function createApiKey($qq, $reason = '') {
    global $conn;
    initApiKeyTable();
    if(!$conn) return false;

    $rand = uniqid() . mt_rand(10000000,99999999);
    $key = strtolower(md5($qq . '|' . $rand));

    if (empty($reason)) {
        $reason = '站长授予，用于开发';
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO api_key (api_key,qq,status,reason) VALUES (?,?,1,?)");
    mysqli_stmt_bind_param($stmt,"sss",$key,$qq,$reason);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $key;
}

function getUserDataByApiKey($apikey) {
    global $conn;
    if (!$conn || strlen($apikey) != 32) return null;

    $stmt = mysqli_prepare($conn, "SELECT qq, user_id FROM api_key WHERE api_key = ? AND status = 1");
    mysqli_stmt_bind_param($stmt, 's', $apikey);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $key_info = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$key_info) return null;

    $stmt2 = mysqli_prepare($conn, "SELECT id, email, nickname, qq, is_sponsor, sponsor_level, sponsor_amount, avatar, create_time FROM user WHERE qq = ? OR id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt2, 'si', $key_info['qq'], $key_info['user_id']);
    mysqli_stmt_execute($stmt2);
    $res2 = mysqli_stmt_get_result($stmt2);
    $user = mysqli_fetch_assoc($res2);
    mysqli_stmt_close($stmt2);

    if (!$user) return null;

    $level = getUserSponsorLevelByAmount(floatval($user['sponsor_amount'] ?? 0));
    $user['sponsor_level_name'] = $level ? $level['name'] : '';
    $user['sponsor_level_color'] = $level ? $level['color'] : '';
    $user['sponsor_level_icon'] = $level ? $level['icon'] : '';

    return $user;
}

function checkApiKey($key) {
    global $conn;
    if(!$conn || strlen($key)!=32) return false;

    $stmt = mysqli_prepare($conn,"SELECT 1 FROM api_key WHERE api_key=? AND status=1");
    mysqli_stmt_bind_param($stmt,"s",$key);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $ok = mysqli_num_rows($res) > 0;
    mysqli_stmt_close($stmt);
    return $ok;
}

function sendEmail($to, $subject, $content) {
    global $config, $conn;
    
    // 优先从数据库读取邮箱配置
    $mail_cfg = null;
    if ($conn) {
        $result = mysqli_query($conn, "SELECT * FROM mail_config WHERE id = 1 LIMIT 1");
        if ($result && mysqli_num_rows($result) > 0) {
            $mail_cfg = mysqli_fetch_assoc($result);
        }
    }
    
    // 从数据库或 config.json 获取配置（数据库优先）
    $smtp_host = '';
    $smtp_port = 465;
    $smtp_user = '';
    $smtp_pass = '';
    $smtp_from = '';
    
    if ($mail_cfg && !empty($mail_cfg['smtp_host'])) {
        $smtp_host = $mail_cfg['smtp_host'];
        $smtp_port = intval($mail_cfg['smtp_port']);
        $smtp_user = $mail_cfg['smtp_user'];
        $smtp_pass = $mail_cfg['smtp_pass'];
        $smtp_from = !empty($mail_cfg['smtp_from']) ? $mail_cfg['smtp_from'] : $smtp_user;
    } else {
        // 兼容旧配置（config.json）
        $smtp_host = !empty($config['smtp_host']) ? $config['smtp_host'] : '';
        $smtp_port = !empty($config['smtp_port']) ? intval($config['smtp_port']) : 465;
        $smtp_user = !empty($config['smtp_user']) ? $config['smtp_user'] : '';
        $smtp_pass = !empty($config['smtp_pass']) ? $config['smtp_pass'] : '';
        $smtp_from = !empty($config['smtp_from']) ? $config['smtp_from'] : $smtp_user;
    }
    
    error_log("邮件发送调试: Host=$smtp_host, Port=$smtp_port, User=$smtp_user, To=$to");
    
    // 如果没有配置SMTP，返回错误
    if (empty($smtp_host) || empty($smtp_user) || empty($smtp_pass)) {
        error_log("SMTP未配置");
        return ['success' => false, 'message' => 'SMTP未配置'];
    }
    
    return sendEmailBySMTP($smtp_host, $smtp_port, $smtp_user, $smtp_pass, $smtp_from, $to, $subject, $content);
}

function sendEmailBySMTP($host, $port, $user, $pass, $from, $to, $subject, $content) {
    $errno = 0;
    $errstr = '';
    
    if ($port == 465) {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ]);
        $socket = @stream_socket_client(
            'ssl://' . $host . ':' . $port,
            $errno,
            $errstr,
            30,
            STREAM_CLIENT_CONNECT,
            $context
        );
    } else {
        $socket = @stream_socket_client(
            $host . ':' . $port,
            $errno,
            $errstr,
            30
        );
    }
    
    if (!$socket) {
        return ['success' => false, 'message' => "连接SMTP失败: $errstr ($errno)"];
    }
    
    stream_set_timeout($socket, 30);
    
    $response = fgets($socket, 1024);
    if (substr($response, 0, 3) != '220') {
        fclose($socket);
        return ['success' => false, 'message' => 'SMTP欢迎消息错误: ' . trim($response)];
    }
    
    fwrite($socket, "EHLO localhost\r\n");
    while ($line = fgets($socket, 1024)) {
        if (substr($line, 3, 1) == ' ') break;
    }
    
    fwrite($socket, "AUTH LOGIN\r\n");
    $response = fgets($socket, 1024);
    if (substr($response, 0, 3) != '334') {
        fclose($socket);
        return ['success' => false, 'message' => 'AUTH失败: ' . trim($response)];
    }
    
    fwrite($socket, base64_encode($user) . "\r\n");
    $response = fgets($socket, 1024);
    if (substr($response, 0, 3) != '334') {
        fclose($socket);
        return ['success' => false, 'message' => '用户名错误: ' . trim($response)];
    }
    
    fwrite($socket, base64_encode($pass) . "\r\n");
    $response = fgets($socket, 1024);
    if (substr($response, 0, 3) != '235') {
        fclose($socket);
        return ['success' => false, 'message' => '认证失败: ' . trim($response)];
    }
    
    fwrite($socket, "MAIL FROM:<" . $from . ">\r\n");
    $response = fgets($socket, 1024);
    
    fwrite($socket, "RCPT TO:<" . $to . ">\r\n");
    $response = fgets($socket, 1024);
    
    fwrite($socket, "DATA\r\n");
    $response = fgets($socket, 1024);
    
    $boundary = md5(uniqid(time()));
    $from_name = !empty($config['smtp_from_name']) ? $config['smtp_from_name'] : ($config['site_name'] ?? 'API系统');
    $headers = "From: " . $from_name . " <" . $from . ">\r\n";
    $headers .= "To: " . $to . "\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: base64\r\n";
    $headers .= "\r\n";

    $body = base64_encode($content);
    
    fwrite($socket, $headers . $body . "\r\n.\r\n");
    $response = fgets($socket, 1024);
    
    fwrite($socket, "QUIT\r\n");
    fclose($socket);
    
    if (substr($response, 0, 3) == '250') {
        return ['success' => true, 'message' => '发送成功'];
    } else {
        return ['success' => false, 'message' => '发送失败: ' . trim($response)];
    }
}

function getAllApiKeys() {
    global $conn;
    initApiKeyTable();
    $list = [];
    $stmt = mysqli_prepare($conn, "SELECT * FROM api_key ORDER BY id DESC");
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($res)) $list[] = $row;
    return $list;
}

function deleteApiKey($key) {
    global $conn;
    if(!$conn) return false;
    $stmt = mysqli_prepare($conn,"DELETE FROM api_key WHERE api_key=?");
    mysqli_stmt_bind_param($stmt,"s",$key);
    mysqli_stmt_execute($stmt);
    return mysqli_affected_rows($conn) > 0;
}

function generateCsrfToken($tokenName = 'csrf_token') {
    if (isset($_SESSION[$tokenName])) {
        return $_SESSION[$tokenName];
    }
    
    $token = bin2hex(random_bytes(16));
    $_SESSION[$tokenName] = $token;
    return $token;
}

function validateCsrfToken($tokenName = 'csrf_token') {
    $requestToken = $_POST[$tokenName] ?? $_GET[$tokenName] ?? '';
    
    $sessionToken = $_SESSION[$tokenName] ?? '';
    
    if (empty($requestToken) || empty($sessionToken)) {
        return false;
    }
    
    if (hash_equals($sessionToken, $requestToken)) {
        unset($_SESSION[$tokenName]);
        return true;
    }
    
    return false;
}

function checkCsrfToken($tokenName = 'csrf_token') {
    if (!validateCsrfToken($tokenName)) {
        http_response_code(403);
        echo json_encode([
            'code' => -1,
            'msg' => 'CSRF验证失败，请刷新页面重试'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function csrfField($tokenName = 'csrf_token') {
    $token = generateCsrfToken($tokenName);
    return '<input type="hidden" name="' . htmlspecialchars($tokenName, ENT_QUOTES) . '" value="' . htmlspecialchars($token, ENT_QUOTES) . '">';
}

/**
 * 输出CSRF Token元标签（用于AJAX请求）
 * @param string $tokenName Token名称，默认 'csrf_token'
 * @return string HTML元标签
 */
function csrfMeta($tokenName = 'csrf_token') {
    $token = generateCsrfToken($tokenName);
    return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES) . '">';
}

function createAdminLogsTable() {
    global $conn;
    
    if (!$conn) {
        error_log('createAdminLogsTable: 数据库连接失败');
        return false;
    }
    
    $create_sql = "CREATE TABLE IF NOT EXISTS `admin_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `admin_id` int(11) NOT NULL COMMENT '管理员ID',
        `admin_name` varchar(50) NOT NULL COMMENT '管理员名称',
        `action` varchar(100) NOT NULL COMMENT '操作类型',
        `target` varchar(255) DEFAULT '' COMMENT '操作目标',
        `ip` varchar(50) NOT NULL COMMENT '操作IP',
        `user_agent` text COMMENT '用户代理',
        `result` tinyint(1) DEFAULT '1' COMMENT '操作结果: 1成功 0失败',
        `error_msg` varchar(500) DEFAULT '' COMMENT '错误信息',
        `created_at` datetime NOT NULL COMMENT '操作时间',
        PRIMARY KEY (`id`),
        KEY `idx_admin_id` (`admin_id`),
        KEY `idx_action` (`action`),
        KEY `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员操作日志表';";
    
    if (mysqli_query($conn, $create_sql)) {
        return true;
    } else {
        error_log('createAdminLogsTable: 创建表失败 - ' . mysqli_error($conn));
        return false;
    }
}

function writeAdminLog($action, $target = '', $result = 1, $errorMsg = '') {
    global $conn;
    
    $admin_id = $_SESSION['admin_id'] ?? 0;
    $admin_name = $_SESSION['admin_username'] ?? '未知';
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $created_at = date('Y-m-d H:i:s');
    
    if (!$conn) {
        error_log('writeAdminLog: 数据库连接失败');
        return false;
    }
    
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'admin_logs'");
    if (mysqli_num_rows($table_check) == 0) {
        if (!createAdminLogsTable()) {
            error_log('writeAdminLog: 无法创建 admin_logs 表');
            return false;
        }
    }
    
    $stmt = mysqli_prepare($conn, "INSERT INTO admin_logs 
        (admin_id, admin_name, action, target, ip, user_agent, result, error_msg, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "iissssiss", 
            $admin_id, $admin_name, $action, $target, $ip, $user_agent, $result, $errorMsg, $created_at);
        $execute_result = mysqli_stmt_execute($stmt);
        if (!$execute_result) {
            error_log('writeAdminLog: 执行失败 - ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        return $execute_result;
    } else {
        error_log('writeAdminLog: 预处理失败 - ' . mysqli_error($conn));
        return false;
    }
}

function getAdminLogs($page = 1, $limit = 20, $action = '', $admin_name = '', $extra_where = '') {
    global $conn;
    
    $offset = ($page - 1) * $limit;
    $where = [];
    $params = [];
    
    if (!empty($action)) {
        $where[] = "action = ?";
        $params[] = $action;
    }
    
    if (!empty($admin_name)) {
        $where[] = "admin_name LIKE ?";
        $params[] = "%{$admin_name}%";
    }
    
    $sql = "SELECT * FROM admin_logs";
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where) . $extra_where;
    } else {
        $sql .= " WHERE 1=1" . $extra_where;
    }
    $sql .= " ORDER BY created_at DESC LIMIT ?, ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    $params[] = $offset;
    $params[] = $limit;
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, str_repeat('s', count($params) - 2) . 'ii', ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $logs = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $logs[] = $row;
        }
        mysqli_stmt_close($stmt);
        return $logs;
    }
    
    return [];
}

function getAdminLogsCount($action = '', $admin_name = '', $extra_where = '') {
    global $conn;
    
    $where = [];
    $params = [];
    
    if (!empty($action)) {
        $where[] = "action = ?";
        $params[] = $action;
    }
    
    if (!empty($admin_name)) {
        $where[] = "admin_name LIKE ?";
        $params[] = "%{$admin_name}%";
    }
    
    $sql = "SELECT COUNT(*) as count FROM admin_logs";
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where) . $extra_where;
    } else {
        $sql .= " WHERE 1=1" . $extra_where;
    }
    
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, str_repeat('s', count($params)), ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        return $row['count'] ?? 0;
    }
    
    return 0;
}

initUserTable();
initApiKeyTable();
@fixUserTable();
@fixApiKeyTable();
@fixApiListTable();
@updateUserTable();
@updateSponsorTable();
@updateApiKeyTable();
@updateApiListTable();
@initFeedbackReplyTable();
@initMailConfigTable();
@initSponsorLevelsTable();

ipLock();

if (!defined('IN_ADMIN') && !defined('IN_INSTALL') && !empty($config['anti_crawler_enabled'])) {
    checkAntiCrawler();
}

if (!defined('IN_SYSTEM')) {
    define('IN_SYSTEM', true);
}

?>
