<?php
require_once dirname(__DIR__) . '/function.php';

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['code' => -1, 'msg' => 'Method Not Allowed']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['url'])) {
    http_response_code(400);
    echo json_encode(['code' => -1, 'msg' => 'Invalid request data']);
    exit;
}

$method = strtoupper($data['method'] ?? 'GET');
$url = $data['url'];
$headers = $data['headers'] ?? [];
$body = $data['body'] ?? '';
$timeout = $data['timeout'] ?? 30;

$ch = curl_init($url);

$tempFile = tempnam(sys_get_temp_dir(), 'proxy_resp_');
$fp = fopen($tempFile, 'wb');

curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST => $method,
    CURLOPT_FILE => $fp,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_TIMEOUT => $timeout,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HEADER => false,
    CURLOPT_HEADERFUNCTION => function($curl, $headerLine) use (&$respHeadersRaw) {
        $respHeadersRaw .= $headerLine;
        return strlen($headerLine);
    },
]);

$curlHeaders = [];
foreach ($headers as $key => $value) {
    $curlHeaders[] = "$key: $value";
}
// 透传用户真实IP（让目标API能正确记录调用者IP）
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $clientIp = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
}
$curlHeaders[] = 'X-Forwarded-For: ' . $clientIp;
if (!empty($curlHeaders)) {
    curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
}

if ($method !== 'GET' && !empty($body)) {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    // 如果没有手动设置 Content-Type，自动添加
    $hasContentType = false;
    foreach ($headers as $key => $value) {
        if (strtolower(trim($key)) === 'content-type') {
            $hasContentType = true;
            break;
        }
    }
    if (!$hasContentType) {
        $curlHeaders[] = "Content-Type: application/x-www-form-urlencoded";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
    }
}

$execResult = curl_exec($ch);

if ($execResult === false) {
    $curlError = curl_error($ch);
    $curlErrno = curl_errno($ch);
    curl_close($ch);
    fclose($fp);
    @unlink($tempFile);
    http_response_code(200);
    echo json_encode([
        'code' => -2,
        'msg' => "cURL 错误 ({$curlErrno}): {$curlError}"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$fileSize = filesize($tempFile);

curl_close($ch);
fclose($fp);

$respHeaders = [];
$respHeadersRaw = $respHeadersRaw ?? '';
$lines = explode("\n", $respHeadersRaw);
foreach ($lines as $line) {
    $line = trim($line);
    if (strpos($line, ':') !== false) {
        list($key, $value) = explode(':', $line, 2);
        $respHeaders[trim($key)] = trim($value);
    }
}

$isBinary = false;
if ($contentType) {
    $ctLower = strtolower($contentType);
    if (strpos($ctLower, 'image/') === 0 || strpos($ctLower, 'video/') === 0 || strpos($ctLower, 'audio/') === 0 || strpos($ctLower, 'application/octet-stream') === 0) {
        $isBinary = true;
    }
}

// 记录API调用：仅外部URL，本站接口自己会调用addCount，避免重复
$api_id = intval($data['api_id'] ?? 0);
if ($api_id > 0 && function_exists('addCount')) {
    $urlHost = parse_url($url, PHP_URL_HOST) ?? '';
    $selfHost = $_SERVER['HTTP_HOST'] ?? '';
    if (empty($urlHost) || $urlHost !== $selfHost) {
        $apikey = '';
        $urlParts = parse_url($url);
        if (!empty($urlParts['query'])) {
            parse_str($urlParts['query'], $urlQuery);
            $apikey = trim($urlQuery['apikey'] ?? '');
        }
        addCount($api_id, false, $apikey);
    }
}

if ($isBinary) {
    $bodyData = base64_encode(file_get_contents($tempFile));
    @unlink($tempFile);
    echo json_encode([
        'code' => 0,
        'status' => $httpCode,
        'headers' => $respHeaders,
        'body' => $bodyData,
        'binary' => true
    ], JSON_UNESCAPED_UNICODE);
} else {
    $bodyData = file_get_contents($tempFile);
    @unlink($tempFile);
    echo json_encode([
        'code' => 0,
        'status' => $httpCode,
        'headers' => $respHeaders,
        'body' => $bodyData,
        'binary' => false
    ], JSON_UNESCAPED_UNICODE);
}
?>
