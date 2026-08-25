<?php
//自用的函数可以丢在这里，公用函数库
define("fenglin_api","https://api.yuafeng.cn/");
define("fengyu_api","https://api-v2.yuafeng.cn/");
define('apikey', '');
define('Server_IP', "");

function yuencode($str) {
    $seq_ = "Vg21WQ5KdRt0yNpcr9m4O3PoHaZvsLeCY8FjSwiTkUbuEBIJlAG7fqXM6xDnzh-;";
    
    if (!$str || strlen($str) <= 0) {
        return '';
    }
    
    $b64chars = $seq_;
    $s64_list = array();
    $index_ = 0;
    
    while (strlen($str) >= $index_ + 1) {
        $bytes_num = 0;
        $buf = 0;
        
        for ($i = 0; $i < 3; $i++) {
            $buf = ($buf * 256);
            if (strlen($str) >= $index_ + 1) {
                $buf = $buf + ord(substr($str, $index_, 1));
                $bytes_num = $bytes_num + 1;
                $index_ = $index_ + 1;
            }
        }
        
        for ($i = 0; $i < $bytes_num + 1; $i++) {
            $b64char = (int)(fmod(floor($buf / 262144), 64)) + 1;
            $s64_list[] = substr($b64chars, $b64char - 1, 1);
            $buf = $buf * 64;
        }
        
        for ($i = 0; $i < 3 - $bytes_num; $i++) {
            $s64_list[] = '';
        }
    }
    
    return implode("", $s64_list);
}

function yudecode($encodedStr) {
    $seq_ = "Vg21WQ5KdRt0yNpcr9m4O3PoHaZvsLeCY8FjSwiTkUbuEBIJlAG7fqXM6xDnzh-;";
    
    if (!$encodedStr || strlen($encodedStr) <= 0) {
        return '';
    }
    
    $b64chars = $seq_;
    $charToValue = array();
    for ($i = 0; $i < strlen($b64chars); $i++) {
        $charToValue[substr($b64chars, $i, 1)] = $i + 1;
    }
    
    $decodedBytes = array();
    $index = 0;
    $buf = 0;
    $bits = 0;
    
    for ($i = 0; $i < strlen($encodedStr); $i++) {
        $char = substr($encodedStr, $i, 1);
        if (!isset($charToValue[$char])) {
            continue;
        }
        
        $value = $charToValue[$char] - 1;
        $buf = ($buf * 64) + $value;
        $bits += 6;
        
        if ($bits >= 8) {
            $bits -= 8;
            $byte = ($buf >> $bits) & 0xFF;
            $decodedBytes[] = chr($byte);
            $buf = $buf & ((1 << $bits) - 1);
        }
    }
    
    return implode("", $decodedBytes);
}

// 违禁词检测
function checkBannedMsg($text){
    // 防止 wjc 词库目录缺失时引发致命错误
    if (!is_dir(__DIR__ . '/wjc') || !file_exists(__DIR__ . '/wjc/WordFilter.php') || !file_exists(__DIR__ . '/wjc/banned_words.txt')) {
        return false;
    }
    require __DIR__ . '/wjc/WordFilter.php';
    $base64Lines = file(__DIR__ . '/wjc/banned_words.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $wordFilter = new WordFilter($base64Lines);
    $tf = $wordFilter->containsBannedWords($text);
    if($tf){
        return $wordFilter->filterText($text);
    }else{
        return false;
    }
}

// 模拟 Java 的 String.substring 截取，结束索引可选
function substring(string $str,int $beginIndex,?int $endIndex = null): string {
    $length = mb_strlen($str,'UTF-8');
    if ($beginIndex < 0 || $beginIndex > $length) {
        throw new Exception("String index out of range: $beginIndex");
    }
    if ($endIndex === null) {
        return mb_substr($str,$beginIndex,null,'UTF-8');
    }
    if ($endIndex < $beginIndex || $endIndex > $length) {
        throw new Exception("String index out of range: $endIndex");
    }
    $subLength = $endIndex - $beginIndex;
    return mb_substr($str,$beginIndex,$subLength,'UTF-8');
}

// 判断字符串是否完全匹配给定正则（类似 Java 的 String.matches()）
function matches($text,$pattern) {
    $fullPattern = '/^' . $pattern . '$/';
    return preg_match($fullPattern,$text) === 1;
}
// 完全匹配正则并返回所有捕获组数组，失败返回 false
function matchesWithGroups($text,$pattern) {
    $fullPattern = '/^' . $pattern . '$/';
    $matches = array();
    if (preg_match($fullPattern,$text,$matches)) {
        return $matches;
    }
    return false;
}
// 检查字符串是否包含指定子字符串（空子串视为包含）
function contains($haystack,$needle) {
    if ($needle === '') {
        return true;
        
 
    }
    return strpos($haystack,$needle) !== false;
}
// 检查字符串是否以指定前缀开头，可指定起始偏移
function startsWith($str,$prefix,$offset = 0) {
    if (!is_string($str) || !is_string($prefix)) {
        return false;
    }
    $strLength = strlen($str);
    if ($offset < 0 || $offset > $strLength) {
        $offset = 0;
    }
    return substr_compare($str,$prefix,$offset,strlen($prefix)) === 0;
}


// 模拟 Java String.format()，支持 %s/%d/%f/%b/%x/%p/%% 占位符
function str_format(string $format, ...$args): string {
    $argIndex = 0;
    $totalArgs = count($args);

    $formatted = preg_replace_callback('/%([0-9]*\.?[0-9]*)([sdfbpx%])/', function($matches) use (&$argIndex, $totalArgs, $args) {
        $formatSpec = $matches[1];
        $type = $matches[2];
        if ($type === '%') {
            return '%';
        }
        
        if ($argIndex >= $totalArgs) {
            return $matches[0];
        }
        
        $value = $args[$argIndex++];
        switch ($type) {
            case 's':
                $str = (string)$value;
                return $formatSpec ? sprintf("%{$formatSpec}s", $str) : $str;
            case 'd':
                $num = is_numeric($value) ? (int)$value : 0;
                return $formatSpec ? sprintf("%{$formatSpec}d", $num) : (string)$num;
            case 'f':
                $num = is_numeric($value) ? (float)$value : 0.0;
                $format = $formatSpec ? "%{$formatSpec}f" : "%.6f";
                return sprintf($format, $num);
            case 'b':
                $bool = (bool)$value;
                return strpos($formatSpec, 'U') !== false ? ($bool ? 'TRUE' : 'FALSE') : ($bool ? '1' : '0');
            case 'x':
                $num = is_numeric($value) ? (int)$value : 0;
                $case = strpos($formatSpec, 'X') !== false ? 'X' : 'x';
                return $formatSpec ? sprintf("%{$formatSpec}{$case}", $num) : dechex($num);
            case 'p':
                $num = is_numeric($value) ? (float)$value : 0.0;
                $format = $formatSpec ? "%{$formatSpec}f%%" : "%.2f%%";
                return sprintf($format, $num * 100);
            default:
                return $matches[0];
        }
    }, $format);
    
    return $formatted;
}

// 多字节安全字符串填充（左/右/两侧对齐）
function str_pad_ex(string $str, int $length, string $padStr = ' ', int $padType = STR_PAD_RIGHT): string {
    $strLen = mb_strlen($str, 'UTF-8');
    if ($strLen >= $length) {
        return $str;
    }
    $padLen = $length - $strLen;
    $padStr = mb_substr($padStr, 0, 1, 'UTF-8');
    
    switch ($padType) {
        case STR_PAD_LEFT:
            return str_repeat($padStr, $padLen) . $str;
        case STR_PAD_BOTH:
            $leftPad = floor($padLen / 2);
            $rightPad = ceil($padLen / 2);
            return str_repeat($padStr, $leftPad) . $str . str_repeat($padStr, $rightPad);
        default:
            return $str . str_repeat($padStr, $padLen);
    }
}

// 去除字符串首尾空白（含全角空格等）
function str_trim_ex(string $str): string {
    $pattern = '/^[\s　\t\n\r\0\x0B]+|[\s　\t\n\r\0\x0B]+$/u';
    return preg_replace($pattern, '', $str);
}

// 数组批量替换：key=查找值，value=替换值
function str_replace_ex(array $search, string $str): string {
    foreach ($search as $find => $replace) {
        $str = str_replace($find, $replace, $str);
    }
    return $str;
}

// UTF-8 安全截取字符串，超长追加省略号后缀
function str_cut(string $str, int $length, string $suffix = '...'): string {
    $strLen = mb_strlen($str, 'UTF-8');
    if ($strLen <= $length) {
        return $str;
    }
    return mb_substr($str, 0, $length, 'UTF-8') . $suffix;
}

// 大小写转换：1=首字母大写，2=全大写，3=全小写
function str_case(string $str, int $mode = 1): string {
    switch ($mode) {
        case 2:
            return mb_strtoupper($str, 'UTF-8');
        case 3:
            return mb_strtolower($str, 'UTF-8');
        default:
            return mb_convert_case($str, MB_CASE_TITLE, 'UTF-8');
    }
}

// 统一处理换行符：<br>、\r\n 等转换为 \n 并压缩多余空行
function lineWrap($text) {
    if (empty($text)) {
        return $text;
    }
    
    $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);
    
    return trim($text);
}


// 生成随机 IPv4 地址
function generateRandomIP(): string
{
    return mt_rand(1, 255) . '.' . 
           mt_rand(0, 255) . '.' . 
           mt_rand(0, 255) . '.' . 
           mt_rand(1, 255);
}

// 移除文本中的换行与空白字符
function cleanText(string $text): string
{
    return str_replace(["\n", " ", "\r", "\t"], '', $text);
}