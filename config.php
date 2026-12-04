<?php
/**
 * 站点配置管理
 * 配置存储在数据库 site_config 表，不再使用本地文件
 */

// 配置表名
define('CONFIG_TABLE', 'site_config');

/**
 * 默认配置
 * 首次安装或缺失字段时使用
 */
function getDefaultConfig() {
    return [
        'site_name'              => '繁星API',
        'site_desc'              => '免费，稳定，好用的api',
        'site_description'       => '',
        'site_keywords'          => '',
        'site_icp'               => '',
        'site_copyright'         => '',
        'notice'                 => '',
        'admin_qq'               => '',
        'qq_online_time'         => '',
        'qun'                    => '',
        'admin_email'            => '',
        'email_reply_time'       => '',
        'wx_pay_qr'              => '',
        'qq_pay_qr'              => '',
        'alipay_pay_qr'          => '',
        'api_key_required'       => 0,
        'api_key_free_calls'     => 100,
        'api_rate_limit'         => 60,
        'api_rate_limit_window'  => 60,
        'sponsor_enabled'        => 0,
        'seo_robots'             => 'index, follow',
        'seo_og_title'           => '',
        'seo_og_desc'            => '',
        'seo_og_image'           => '',
        'seo_custom_head'        => '',
        'anti_crawler_enabled'   => 0,
        'anti_crawler_rate'      => 30,
        'anti_crawler_daily_limit' => 0,
        'anti_crawler_whitelist' => '',
    ];
}

/**
 * 确保配置表存在
 */
function ensureConfigTable() {
    global $conn;
    if (!$conn) return false;

    $sql = "CREATE TABLE IF NOT EXISTS `" . CONFIG_TABLE . "` (
        `key` VARCHAR(64) NOT NULL PRIMARY KEY,
        `value` LONGTEXT,
        `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    return mysqli_query($conn, $sql) !== false;
}

/**
 * 从数据库读取全部配置
 * @return array
 */
function loadConfigFromDb() {
    global $conn;
    $result = [];

    if (!$conn) return $result;

    $res = mysqli_query($conn, "SELECT `key`, `value` FROM `" . CONFIG_TABLE . "`");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $result[$row['key']] = $row['value'];
        }
        mysqli_free_result($res);
    }

    return $result;
}

/**
 * 把配置写入数据库
 * @param array $data 要保存的配置项
 * @return bool
 */
function saveConfigToDb($data) {
    global $conn;
    if (!$conn || !is_array($data) || empty($data)) return false;

    $sql = "INSERT INTO `" . CONFIG_TABLE . "` (`key`, `value`) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;

    $ok = true;
    foreach ($data as $k => $v) {
        // 数组/对象转 JSON，布尔转 0/1
        if (is_array($v) || is_object($v)) {
            $v = json_encode($v, JSON_UNESCAPED_UNICODE);
        } elseif (is_bool($v)) {
            $v = $v ? '1' : '0';
        } else {
            $v = (string)$v;
        }
        mysqli_stmt_bind_param($stmt, 'ss', $k, $v);
        if (!mysqli_stmt_execute($stmt)) {
            $ok = false;
        }
    }
    mysqli_stmt_close($stmt);

    return $ok;
}

/**
 * 读取配置（主入口）
 * 结果会缓存在 $GLOBALS['config'] 中
 */
function getConfig() {
    global $config;

    // 已经加载过就直接返回
    if (isset($GLOBALS['__config_loaded']) && $GLOBALS['__config_loaded']) {
        return $config;
    }

    ensureConfigTable();

    $defaults = getDefaultConfig();
    $stored   = loadConfigFromDb();

    // 合并：数据库值覆盖默认值
    $config = array_merge($defaults, $stored);

    // 类型转换（数据库里都是字符串）
    $intKeys = [
        'api_key_required', 'api_key_free_calls', 'api_rate_limit',
        'api_rate_limit_window', 'sponsor_enabled', 'anti_crawler_enabled',
        'anti_crawler_rate', 'anti_crawler_daily_limit'
    ];
    foreach ($intKeys as $k) {
        if (isset($config[$k])) {
            $config[$k] = (int)$config[$k];
        }
    }

    // 首次运行：把默认配置写进数据库
    if (empty($stored)) {
        saveConfigToDb($defaults);
    }

    $GLOBALS['__config_loaded'] = true;
    return $config;
}

/**
 * 保存配置
 * @param array $data 要更新的配置项（只更新传入的键）
 * @return bool
 */
function saveConfig($data) {
    global $config;

    if (!is_array($data) || empty($data)) return false;

    $ok = saveConfigToDb($data);

    if ($ok) {
        // 同步更新内存中的配置
        if (!is_array($config)) $config = [];
        $config = array_merge($config, $data);
    }

    return $ok;
}

/**
 * 读取单个配置项
 * @param string $key
 * @param mixed  $default
 * @return mixed
 */
function getConfigItem($key, $default = null) {
    $cfg = getConfig();
    return $cfg[$key] ?? $default;
}

// 初始化
getConfig();
?>
