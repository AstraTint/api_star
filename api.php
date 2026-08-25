<?php
// 统一 API 调用入口：自动记录调用次数和日志，用法 api.php?api_id=1&param1=xxx&apikey=xxx
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'function.php';

$api_id = intval($_GET['api_id'] ?? 0);
if ($api_id <= 0) {
    http_response_code(400);
    echo json_encode(['code' => -1, 'msg' => '缺少 api_id 参数']);
    exit;
}

$api_info = getApiInfo($api_id);
if (!$api_info) {
    http_response_code(404);
    echo json_encode(['code' => -1, 'msg' => '接口不存在']);
    exit;
}

$status = intval($api_info['status'] ?? 1);
if ($status === 0) {
    http_response_code(403);
    echo json_encode(['code' => -2, 'msg' => '接口已下架']);
    exit;
}

// 记录调用（在转发之前记录，确保无论目标是否成功都统计）
if (function_exists('addCount')) {
    addCount($api_id);
}

$targetUrl = $api_info['url'] ?? '';
if (empty($targetUrl)) {
    http_response_code(500);
    echo json_encode(['code' => -1, 'msg' => '接口地址未配置']);
    exit;
}

$queryParams = $_GET;
unset($queryParams['api_id']);
// apikey 保留，因为目标接口可能需要它

$separator = (strpos($targetUrl, '?') !== false) ? '&' : '?';
$forwardUrl = $targetUrl;
if (!empty($queryParams)) {
    $forwardUrl .= $separator . http_build_query($queryParams);
}

$method = $_SERVER['REQUEST_METHOD'];
$ch = curl_init($forwardUrl);

$curlOpts = [
    CURLOPT_CUSTOMREQUEST => $method,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HEADER => true,
];

$forwardHeaders = [];
foreach (getallheaders() as $key => $value) {
    // 跳过 Host 头，因为目标不同
    if (strtolower($key) === 'host') continue;
    $forwardHeaders[] = "$key: $value";
}
$clientIp = getClientIp();
$forwardHeaders[] = 'X-Forwarded-For: ' . $clientIp;
$forwardHeaders[] = 'X-Real-IP: ' . $clientIp;
$curlOpts[CURLOPT_HTTPHEADER] = $forwardHeaders;

if ($method === 'POST' && !empty($_POST)) {
    $curlOpts[CURLOPT_POSTFIELDS] = http_build_query($_POST);
} elseif ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $curlOpts[CURLOPT_POSTFIELDS] = $rawInput;
    }
}

curl_setopt_array($ch, $curlOpts);

$response = curl_exec($ch);

if ($response === false) {
    $error = curl_error($ch);
    curl_close($ch);
    http_response_code(502);
    echo json_encode(['code' => -1, 'msg' => '转发失败: ' . $error]);
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
curl_close($ch);

$responseHeaders = substr($response, 0, $headerSize);
$responseBody = substr($response, $headerSize);

if ($contentType) {
    header('Content-Type: ' . $contentType);
}

http_response_code($httpCode);
echo $responseBody;
