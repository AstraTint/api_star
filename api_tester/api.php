<?php
/**
 * 接口测试代理（重写版 2026-12-04）
 *
 * 修复的问题（均实测复现过）：
 *   1. gzip 响应 → json_encode 失败 → 返回空 → 前端报 "Unexpected end of JSON input"
 *      原因：没设 CURLOPT_ENCODING，curl 不自动解压
 *   2. GBK/GB2312 页面 → 同样是空响应
 *      原因：json_encode 遇到非 UTF-8 返回 false，echo false 就是空
 *   3. 重定向时响应头被污染：Location、Content-Length 来自中间跳转，
 *      和最终 body 对不上
 *   4. SSRF：可以访问 127.0.0.1 / 内网地址（实测 127.0.0.1:6099 返回 200）
 *   5. timeout 无上限，可传 99999
 *   6. X-Forwarded-For 重复叠加
 *   7. headers 传成数组时静默失效
 *   8. display_errors 开着，任何 warning 都会污染 JSON 输出
 *   9. 二进制响应没有体积上限，大文件 base64 会撑爆内存
 */
require_once dirname(__DIR__) . '/function.php';

// 任何 PHP 警告都不能混进 JSON 响应，否则前端 res.json() 直接抛错
@ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/** 统一输出，保证一定是合法 JSON */
function api_out($arr, $httpCode = 200) {
    http_response_code($httpCode);
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR;
    $json = json_encode($arr, $flags);
    if ($json === false) {
        // 兜底：连 JSON_PARTIAL_OUTPUT_ON_ERROR 都失败时，把 body 转成 base64 再编
        if (isset($arr['body']) && is_string($arr['body'])) {
            $arr['body'] = base64_encode($arr['body']);
            $arr['binary'] = true;
            $arr['note'] = '响应含非 UTF-8 字节，已按 base64 返回';
        }
        $json = json_encode($arr, $flags);
    }
    if ($json === false) {
        $json = '{"code":-9,"msg":"响应无法序列化为 JSON"}';
    }
    echo $json;
    exit;
}

/**
 * URL 规范化：把 path / query 里的非 ASCII 与空格做百分号编码
 *
 * 为什么需要：curl 不会自动编码 URL 中的非 ASCII 字节。
 * 用户粘贴 ?folder=豆包 时，UTF-8 原始字节会被直接写进请求行，
 * 严格一点的服务器（如 httpbin）会直接返回 400。
 *
 * 注意：
 *   - 只处理 scheme://host 之后的部分，host 若被编码会解析失败
 *   - 已有的 %XX 保持原样，不重复编码
 */
function api_normalize_url($url) {
    // 拆成「scheme://host」和「其余部分」
    if (!preg_match('~^(https?://[^/?\#]*)(.*)$~is', $url, $m)) {
        return $url;
    }
    $head = $m[1];
    $tail = $m[2];

    // 单个非法 % 转义 → %25；非 ASCII 字节、空格、URL 里的保留符号 → 编码
    $tail = preg_replace_callback(
        '/%(?![0-9A-Fa-f]{2})|[^\x21-\x7E]|[\s"<>\\^\x60{|}]/',
        function ($mm) {
            if ($mm[0] === '%') return '%25';
            return rawurlencode($mm[0]);
        },
        $tail
    );

    return $head . $tail;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_out(['code' => -1, 'msg' => 'Method Not Allowed，本接口只接受 POST'], 405);
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!is_array($data) || empty($data['url'])) {
    api_out(['code' => -1, 'msg' => '请求数据无效：缺少 url 字段'], 400);
}

$method  = strtoupper(trim((string)($data['method'] ?? 'GET')));
$url     = trim((string)$data['url']);
$headers = $data['headers'] ?? [];
$body    = (string)($data['body'] ?? '');
$timeout = (int)($data['timeout'] ?? 30);

// ---------- 参数校验 ----------
$allowedMethods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'HEAD', 'OPTIONS'];
if (!in_array($method, $allowedMethods, true)) {
    api_out(['code' => -1, 'msg' => '不支持的请求方法：' . $method]);
}

// timeout 夹在 1~60 秒，防止一个请求挂死 PHP 进程
if ($timeout < 1)  $timeout = 1;
if ($timeout > 60) $timeout = 60;

// 只允许 http/https
$scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
if (!in_array($scheme, ['http', 'https'], true)) {
    api_out(['code' => -1, 'msg' => '只支持 http/https 协议，当前为：' . ($scheme ?: '(空)')]);
}
$host = (string)parse_url($url, PHP_URL_HOST);
if ($host === '') {
    api_out(['code' => -1, 'msg' => 'URL 格式不正确，缺少主机名']);
}

// 中文等非 ASCII 字符转百分号编码（curl 不会自动处理）
$url = api_normalize_url($url);

/**
 * 防 SSRF：禁止访问内网 / 回环 / 保留地址
 *
 * 之前没有任何限制，实测可以通过本工具访问 127.0.0.1:6099 等内网服务，
 * 等于给公网开了一个内网扫描/探测入口。
 *
 * 本站自己的域名（$_SERVER['HTTP_HOST'] → 公网 IP）不受影响。
 */
function api_is_public_host($host) {
    $ips = [];

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips[] = $host;
    } else {
        // 用两个解析器，避免单一解析失败
        $v4 = @gethostbynamel($host);
        if (is_array($v4)) $ips = array_merge($ips, $v4);
        $v6 = @dns_get_record($host, DNS_AAAA);
        if (is_array($v6)) {
            foreach ($v6 as $r) {
                if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
            }
        }
    }

    if (empty($ips)) return [false, '无法解析主机名'];

    foreach ($ips as $ip) {
        // 必须带 NO_PRIV_RANGE 和 NO_RES_RANGE
        if (!filter_var($ip, FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return [false, '目标解析到内网/保留地址：' . $ip];
        }
    }
    return [true, ''];
}

list($hostOk, $hostErr) = api_is_public_host($host);
if (!$hostOk) {
    api_out(['code' => -1, 'msg' => '出于安全考虑已拦截：' . $hostErr]);
}

// ---------- 请求头处理 ----------
$curlHeaders = [];
$hasCustomXFF = false;
$hasContentType = false;

/**
 * headers 既支持 {"k":"v"}，也支持 [{"key":"k","value":"v"}, ...]
 * 之前传数组时 foreach 得到的是 $key=0 / $value=array，会拼出 "0: Array" 这种废头。
 */
if (is_array($headers)) {
    foreach ($headers as $k => $v) {
        if (is_array($v)) {
            $hk = trim((string)($v['key'] ?? $v['name'] ?? ''));
            $hv = (string)($v['value'] ?? '');
        } else {
            $hk = trim((string)$k);
            $hv = (string)$v;
        }
        if ($hk === '') continue;
        // 头名不能带换行，防止 header 注入
        if (preg_match('/[\r\n]/', $hk) || preg_match('/[\r\n]/', $hv)) continue;
        $curlHeaders[] = $hk . ': ' . $hv;
        if (strtolower($hk) === 'content-type')    $hasContentType = true;
        if (strtolower($hk) === 'x-forwarded-for') $hasCustomXFF = true;
    }
}

// 透传调用者 IP（用户自己设了就不重复加）
if (!$hasCustomXFF) {
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $clientIp = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    }
    $curlHeaders[] = 'X-Forwarded-For: ' . $clientIp;
}

// 非 GET/HEAD 且有 body 时，没指定 Content-Type 就补一个
if ($body !== '' && !in_array($method, ['GET', 'HEAD'], true) && !$hasContentType) {
    // 看起来像 JSON 就按 JSON 发，否则按表单
    $looksJson = (substr(ltrim($body), 0, 1) === '{' || substr(ltrim($body), 0, 1) === '[');
    $curlHeaders[] = 'Content-Type: ' . ($looksJson ? 'application/json' : 'application/x-www-form-urlencoded');
}

// ---------- 发请求 ----------
$tempFile = tempnam(sys_get_temp_dir(), 'proxyr_');
$fp = fopen($tempFile, 'wb');

$respHeadersRaw = '';
$respHeaders = [];          // 只保留最终响应
$curHeaders = [];           // 当前这一跳
$redirectCount = 0;

$ch = curl_init($url);
$opts = [
    CURLOPT_CUSTOMREQUEST  => $method,
    CURLOPT_FILE           => $fp,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 5,
    CURLOPT_TIMEOUT        => $timeout,
    CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HEADER         => false,
    // 关键：让 curl 自动解压 gzip/deflate/br。
    // 之前没设这个，遇到压缩响应时 body 是无法解析的二进制，
    // json_encode 失败 → 返回空 → 前端完全拿不到结果。
    CURLOPT_ENCODING       => '',
    CURLOPT_NOSIGNAL       => true,
    CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$curHeaders, &$respHeaders, &$redirectCount) {
        $trim = trim($line);
        if ($trim === '') return strlen($line);

        // 每遇到一个新的状态行，说明上一跳结束了：把上一跳的头并入结果，
        // 然后清空，这样最终留下来的就是最后一跳的响应头。
        if (stripos($trim, 'HTTP/') === 0) {
            if (!empty($curHeaders)) {
                $redirectCount++;
                $respHeaders = $curHeaders;   // 覆盖：只保留最近一跳
                $curHeaders = [];
            }
            return strlen($line);
        }

        $pos = strpos($trim, ':');
        if ($pos !== false) {
            $k = trim(substr($trim, 0, $pos));
            $v = trim(substr($trim, $pos + 1));
            if ($k !== '') $curHeaders[$k] = $v;
        }
        return strlen($line);
    },
];
curl_setopt_array($ch, $opts);

if (!empty($curlHeaders)) {
    curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
}

if ($body !== '' && !in_array($method, ['GET', 'HEAD'], true)) {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
}

$execResult = curl_exec($ch);

if ($execResult === false) {
    $err   = curl_error($ch);
    $errno = curl_errno($ch);
    curl_close($ch);
    fclose($fp);
    @unlink($tempFile);
    api_out([
        'code'     => -2,
        'msg'      => "cURL 错误 ({$errno}): {$err}",
        'curl_errno' => $errno,
    ]);
}

$httpCode    = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
$effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
curl_close($ch);
fclose($fp);

// 把最后一跳的头并入（没有重定向时走这里）
if (!empty($curHeaders)) {
    $respHeaders = $curHeaders;
}

$raw = (string)@file_get_contents($tempFile);
@unlink($tempFile);

// ---------- 编码处理 ----------
/**
 * 从 Content-Type 里取 charset
 */
function api_charset_of($contentType) {
    if (preg_match('/charset\s*=\s*"?([\w\-]+)"?/i', $contentType, $m)) {
        return strtoupper($m[1]);
    }
    return '';
}

/** 是否为 UTF-8 */
function api_is_utf8($s) {
    return ($s === '' || preg_match('//u', $s) === 1);
}

$charset = api_charset_of($contentType);
$contentLen = strlen($raw);

// 判断二进制
$ctLower = strtolower($contentType);
$looksBinary = false;
foreach (['image/', 'video/', 'audio/', 'application/octet-stream',
          'application/pdf', 'application/zip', 'font/'] as $p) {
    if (strpos($ctLower, $p) === 0) { $looksBinary = true; break; }
}

$converted = false;   // 是否做过编码转换

if (!$looksBinary && $raw !== '') {
    if ($charset !== '' && $charset !== 'UTF-8' && $charset !== 'UTF8') {
        // GBK / GB2312 / BIG5 等：转成 UTF-8
        $to = 'UTF-8';
        $src = ($charset === 'GB2312') ? 'GBK' : $charset;
        $out = false;
        if (function_exists('mb_convert_encoding')) {
            $out = @mb_convert_encoding($raw, $to, $src);
        } elseif (function_exists('iconv')) {
            $out = @iconv($src, $to . '//IGNORE', $raw);
        }
        if (is_string($out) && $out !== '' && api_is_utf8($out)) {
            $raw = $out;
            $converted = true;
        }
    }

    // 没声明 charset 但内容不是 UTF-8：猜一下
    if (!$converted && !api_is_utf8($raw)) {
        $out = false;
        if (function_exists('mb_convert_encoding')) {
            $out = @mb_convert_encoding($raw, 'UTF-8', 'GBK,GB18030,BIG5,UTF-8');
        } elseif (function_exists('iconv')) {
            $out = @iconv('GBK', 'UTF-8//IGNORE', $raw);
        }
        if (is_string($out) && $out !== '' && api_is_utf8($out)) {
            $raw = $out;
            $converted = true;
        } else {
            // 转不了就当二进制，用 base64 返回，绝不能返回空
            $looksBinary = true;
        }
    }
}

// 二进制体积上限：base64 后膨胀 33%，8MB 原文约 11MB JSON，安全
$binaryLimit = 8 * 1024 * 1024;
$truncated = false;
$finalRaw = $raw;
if ($looksBinary && $contentLen > $binaryLimit) {
    $finalRaw = substr($raw, 0, $binaryLimit);
    $truncated = true;
}

// ---------- 统计调用次数 ----------
$api_id = (int)($data['api_id'] ?? 0);
if ($api_id > 0 && function_exists('addCount')) {
    $targetHost = (string)parse_url($url, PHP_URL_HOST);
    $selfHost   = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($targetHost === '' || $targetHost !== $selfHost) {
        $apikey = '';
        $q = parse_url($url, PHP_URL_QUERY);
        if (!empty($q)) {
            parse_str($q, $qs);
            $apikey = trim((string)($qs['apikey'] ?? ''));
        }
        @addCount($api_id, false, $apikey);
    }
}

// ---------- 输出 ----------
// 额外给一份小写的头，前端查 Content-Type 不用再猜大小写
$headersLower = [];
foreach ($respHeaders as $k => $v) {
    $headersLower[strtolower($k)] = $v;
}

$payload = [
    'code'        => 0,
    'status'      => $httpCode,
    'headers'     => $respHeaders,
    'headers_lower' => $headersLower,
    'content_type' => $contentType,
    'charset'     => $charset,
    'converted'   => $converted,
    'size'        => $contentLen,
    'redirects'   => $redirectCount,
    'effective_url' => $effectiveUrl,
    'binary'      => $looksBinary,
];

if ($looksBinary) {
    $payload['body'] = base64_encode($finalRaw);
    if ($truncated) $payload['truncated'] = true;
} else {
    $payload['body'] = $finalRaw;
    if (!api_is_utf8($finalRaw)) {
        // 兜底：走到这里说明上面的转换全失败，仍要保证能返回
        $payload['body'] = base64_encode($finalRaw);
        $payload['binary'] = true;
        $payload['note'] = '响应含非 UTF-8 字节，已按 base64 返回';
    }
}

api_out($payload);
