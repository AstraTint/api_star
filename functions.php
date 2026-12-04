<?php
//自用的函数可以丢在这里，公用函数库
define("fenglin_api","https://api.yuafeng.cn/");// 枫林api
define("fengyu_api","https://api-v2.yuafeng.cn/");// 枫雨api
define('apikey', '');// 枫雨apikey
define('Server_IP', "");// 服务器ip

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

/*
违禁词检测
*/
function checkBannedMsg($text){
    require 'wjc/WordFilter.php';
    $base64Lines = file('wjc/banned_words.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $wordFilter = new WordFilter($base64Lines);
    $tf = $wordFilter->containsBannedWords($text);
    if($tf){
        return $wordFilter->filterText($text);
    }else{
        return false;
    }
}

/**
 * 模拟 Java 的 String.substring 功能
 * 
 * @param string $str 原始字符串
 * @param int $beginIndex 开始索引（包含）
 * @param int|null $endIndex 结束索引（不包含），可选
 * @return string 截取后的子字符串
 * @throws Exception 当索引无效时抛出异常
 */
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

/*
 * 检查字符串是否完全匹配给定的正则表达式（类似 Java 的 String.matches()）
 * @param string $text 要匹配的字符串
 * @param string $pattern 正则表达式
 * @return bool 如果整个字符串匹配模式返回 true，否则返回 false
 */
function matches($text,$pattern) {
    $fullPattern = '/^' . $pattern . '$/';
    return preg_match($fullPattern,$text) === 1;
}
/*
 * 检查字符串是否完全匹配给定的正则表达式，并返回匹配组
 * @param string $text 要匹配的字符串
 * @param string $pattern 正则表达式
 * @return array|bool 匹配成功返回包含所有捕获组的数组，失败返回false
 */
function matchesWithGroups($text,$pattern) {
    $fullPattern = '/^' . $pattern . '$/';
    $matches = array();
    if (preg_match($fullPattern,$text,$matches)) {
        return $matches;
    }
    return false;
}
/*
 * 检查字符串是否包含指定的子字符串（增强版，处理空字符串）
 * @param string $haystack 要搜索的字符串
 * @param string $needle 要查找的子字符串
 * @return bool 如果找到返回 true，否则返回 false
 */
function contains($haystack,$needle) {
    if ($needle === '') {
        return true;
        
 
    }
    return strpos($haystack,$needle) !== false;
}
/**
 * 检查字符串是否以指定的前缀开头
 * @param string $str 要检查的主字符串
 * @param string $prefix 要查找的前缀
 * @param int $offset 可选参数，从主字符串的哪个位置开始查找
 * @return bool 如果字符串以指定的前缀开头则返回true，否则返回false
 */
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


/**
 * 模拟 Java String.format() 格式化函数
 * 支持 %s(字符串)、%d(整数)、%f(浮点数)、%b(布尔)、%x(十六进制)、%%(转义%)
 * @param string $format 格式化模板
 * @param mixed ...$args 可变参数（与模板占位符对应）
 * @return string 格式化后的字符串
 */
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
            case 's': // 字符串（自动转义）
                $str = (string)$value;
                return $formatSpec ? sprintf("%{$formatSpec}s", $str) : $str;
            case 'd': // 整数（非数字转0）
                $num = is_numeric($value) ? (int)$value : 0;
                return $formatSpec ? sprintf("%{$formatSpec}d", $num) : (string)$num;
            case 'f': // 浮点数（默认保留6位小数）
                $num = is_numeric($value) ? (float)$value : 0.0;
                $format = $formatSpec ? "%{$formatSpec}f" : "%.6f";
                return sprintf($format, $num);
            case 'b': // 布尔（true=1，false=0，支持大写）
                $bool = (bool)$value;
                return strpos($formatSpec, 'U') !== false ? ($bool ? 'TRUE' : 'FALSE') : ($bool ? '1' : '0');
            case 'x': // 十六进制（默认小写，大写加X）
                $num = is_numeric($value) ? (int)$value : 0;
                $case = strpos($formatSpec, 'X') !== false ? 'X' : 'x';
                return $formatSpec ? sprintf("%{$formatSpec}{$case}", $num) : dechex($num);
            case 'p': // 百分比（自动乘100加%）
                $num = is_numeric($value) ? (float)$value : 0.0;
                $format = $formatSpec ? "%{$formatSpec}f%%" : "%.2f%%";
                return sprintf($format, $num * 100);
            default:
                return $matches[0];
        }
    }, $format);
    
    return $formatted;
}

/**
 * 字符串填充（左右对齐）
 * @param string $str 原始字符串
 * @param int $length 目标长度
 * @param string $padStr 填充字符（默认空格）
 * @param int $padType 填充类型（STR_PAD_LEFT/STR_PAD_RIGHT/STR_PAD_BOTH）
 * @return string 填充后的字符串
 */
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
        default: // STR_PAD_RIGHT
            return $str . str_repeat($padStr, $padLen);
    }
}

/**
 * 去除字符串首尾空白（含全角空格、制表符等）
 * @param string $str 原始字符串
 * @return string 处理后的字符串
 */
function str_trim_ex(string $str): string {
    $pattern = '/^[\s　\t\n\r\0\x0B]+|[\s　\t\n\r\0\x0B]+$/u';
    return preg_replace($pattern, '', $str);
}

/**
 * 字符串替换（支持数组批量替换，区分大小写）
 * @param array $search 查找数组（key=查找值，value=替换值）
 * @param string $str 原始字符串
 * @return string 替换后的字符串
 */
function str_replace_ex(array $search, string $str): string {
    foreach ($search as $find => $replace) {
        $str = str_replace($find, $replace, $str);
    }
    return $str;
}

/**
 * 截取字符串（支持UTF-8，避免截断中文）
 * @param string $str 原始字符串
 * @param int $length 最大长度
 * @param string $suffix 截断后缀（默认...）
 * @return string 截取后的字符串
 */
function str_cut(string $str, int $length, string $suffix = '...'): string {
    $strLen = mb_strlen($str, 'UTF-8');
    if ($strLen <= $length) {
        return $str;
    }
    return mb_substr($str, 0, $length, 'UTF-8') . $suffix;
}

/**
 * 字符串大小写转换（支持三种模式）
 * @param string $str 原始字符串
 * @param int $mode 模式：1=首字母大写，2=全大写，3=全小写
 * @return string 转换后的字符串
 */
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

/**
 * 统一处理换行符，将\n、\r、</br>转换为正常换行
 * @param string $text 待处理的文本内容
 * @return string 处理后带标准换行的文本
 */
function lineWrap($text) {
    if (empty($text)) {
        return $text;
    }
    
    $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = preg_replace('/\n{3,}/', "\n\n", $text);
    
    return trim($text);
}


/**
 * 生成随机IP地址
 *
 * @return string 随机IP地址
 */
function generateRandomIP(): string
{
    return mt_rand(1, 255) . '.' . 
           mt_rand(0, 255) . '.' . 
           mt_rand(0, 255) . '.' . 
           mt_rand(1, 255);
}

/**
 * 清理文本（移除换行和空格）
 *
 * @param string $text 原始文本
 * @return string 清理后的文本
 */
function cleanText(string $text): string
{
    return str_replace(["\n", " ", "\r", "\t"], '', $text);
}