<?php
// 配置文件路径（仅作迁移过渡用，迁移完成后可删除）
define('CONFIG_FILE', __DIR__ . '/Cache/config.json');

// 自动创建目录（过渡期保留）
if (!is_dir(__DIR__ . '/Cache')) {
    mkdir(__DIR__ . '/Cache', 0777, true);
}

/**
 * 创建网站配置表
 */
function initSiteConfigTable() {
    global $conn;
    if (!$conn) return false;
    @mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS `site_config` (
            `config_key` VARCHAR(100) NOT NULL COMMENT '配置键名',
            `config_value` TEXT COMMENT '配置值',
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`config_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='网站配置表';
    ");
    return true;
}

/**
 * 从数据库读取配置
 */
function getConfigFromDB() {
    global $conn;
    if (!$conn) return null;
    $result = mysqli_query($conn, "SELECT config_key, config_value FROM site_config");
    if (!$result) return null;
    $config = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $config[$row['config_key']] = $row['config_value'];
    }
    return $config;
}

/**
 * 从文件读取配置（过渡用）
 */
function getConfigFromFile() {
    if (!file_exists(CONFIG_FILE)) {
        return [
            'site_name' => '繁星API管理系统',
            'site_desc' => '免费，稳定，好用的api',
            'notice'    => '',
            'qq'        => '',
            'qun'       => ''
        ];
    }
    $data = json_decode(file_get_contents(CONFIG_FILE), true);
    return is_array($data) ? $data : [];
}

/**
 * 读取配置（优先数据库，其次文件）
 */
function getConfig() {
    global $config, $conn;
    
    // 先从文件读取作为基础
    $config = getConfigFromFile();
    
    // 如果数据库可用，从数据库读取并覆盖
    if ($conn) {
        initSiteConfigTable();
        $db_config = getConfigFromDB();
        if ($db_config && count($db_config) > 0) {
            // 数据库配置覆盖文件配置
            $config = array_merge($config, $db_config);
        } else {
            // 数据库为空，尝试从文件迁移
            migrateConfigToDB($config);
        }
    }
}

/**
 * 将文件配置迁移到数据库（只执行一次）
 */
function migrateConfigToDB($file_config) {
    global $conn;
    if (!$conn || empty($file_config)) return false;
    
    foreach ($file_config as $key => $value) {
        $stmt = mysqli_prepare($conn, "INSERT INTO site_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)");
        if ($stmt) {
            $value_str = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : strval($value);
            mysqli_stmt_bind_param($stmt, 'ss', $key, $value_str);
            mysqli_stmt_execute($stmt);
        }
    }
    return true;
}

/**
 * 保存配置（优先数据库，其次文件）
 */
function saveConfig($data) {
    global $conn;
    
    // 优先保存到数据库
    if ($conn) {
        initSiteConfigTable();
        $success = true;
        foreach ($data as $key => $value) {
            $stmt = mysqli_prepare($conn, "INSERT INTO site_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)");
            if ($stmt) {
                $value_str = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : strval($value);
                mysqli_stmt_bind_param($stmt, 'ss', $key, $value_str);
                if (!mysqli_stmt_execute($stmt)) {
                    $success = false;
                }
            } else {
                $success = false;
            }
        }
        // 同时更新内存中的 $config
        global $config;
        $config = array_merge($config, $data);
        return $success;
    }
    
    // 数据库不可用时，回退到文件
    if (!file_exists(CONFIG_FILE)) {
        return false;
    }
    $old = json_decode(file_get_contents(CONFIG_FILE), true);
    if (!is_array($old)) {
        $old = [];
    }
    $new = array_merge($old, $data);
    $result = file_put_contents(CONFIG_FILE, json_encode($new, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    return $result !== false;
}

// 注意：getConfig() 在 function.php 中数据库连接后调用
?>
