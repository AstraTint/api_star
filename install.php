<?php
define('IN_SYSTEM', true);

// 严格检查 PHP 版本：必须是 7.3 系列
if (version_compare(PHP_VERSION, '7.3.0', '<') || version_compare(PHP_VERSION, '7.4.0', '>=')) {
    die('<div style="max-width:600px;margin:50px auto;padding:20px;background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
        <h1 style="color:#e53e3e;">PHP 版本不匹配</h1>
        <p>系统仅支持 PHP 7.3.x，当前版本：' . PHP_VERSION . '</p>
        <p>请切换到 PHP 7.3 后再安装。</p>
    </div>');
}

require_once 'function.php';

// 检查数据库连接
if (!$conn) {
    die('<div style="max-width:600px;margin:50px auto;padding:20px;background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
        <h1 style="color:#e53e3e;">数据库连接失败！</h1>
        <p>请检查 function.php 中的数据库配置是否正确。</p>
    </div>');
}

// 检查是否已安装
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'api_list'");
if (mysqli_num_rows($check_table) > 0) {
    die('
    <div style="max-width:600px;margin:50px auto;padding:20px;background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);">
        <h1 style="color:#e53e3e;">系统已安装</h1>
        <p>如需重新安装，请先删除数据库中相关表。</p>
        <p style="color:red;font-weight:bold;">安装完成后请务必删除本文件 install.php</p>
    </div>');
}

// 开始创建数据表
mysqli_query($conn, "SET SQL_MODE = ''");

// 开始创建数据表
$sql_list = [];

// 1. API接口列表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `api_list` (
    `id` INT PRIMARY KEY AUTO_INCREMENT COMMENT '接口唯一ID',
    `name` VARCHAR(255) NOT NULL COMMENT '接口名称',
    `url` VARCHAR(500) NOT NULL COMMENT '接口地址',
    `method` VARCHAR(10) NOT NULL DEFAULT 'GET' COMMENT '请求方式',
    `content_type` VARCHAR(100) NOT NULL DEFAULT 'application/json' COMMENT '返回Content-Type',
    `params` TEXT COMMENT '参数说明（JSON格式）',
    `return_code` TEXT COMMENT '返回码说明（JSON格式）',
    `description` TEXT COMMENT '接口简介',
    `status` TINYINT NOT NULL DEFAULT 1 COMMENT '状态：1启用 0禁用',
    `create_time` TIMESTAMP NULL,
    `update_time` TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API接口列表';";

// 2. API调用统计表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `api_count` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `api_id` INT NOT NULL COMMENT '接口ID',
    `call_date` DATE NOT NULL COMMENT '调用日期',
    `call_count` INT NOT NULL DEFAULT 0 COMMENT '当日调用次数',
    UNIQUE KEY `api_date` (`api_id`,`call_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API调用统计表';";

// 3. API缓存表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `api_cache` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `api_id` INT NOT NULL COMMENT '接口ID',
    `cache_key` VARCHAR(191) NOT NULL COMMENT '缓存键',
    `cache_content` LONGTEXT COMMENT '缓存内容',
    `expire_time` INT NOT NULL COMMENT '过期时间戳',
    UNIQUE KEY `api_key` (`api_id`,`cache_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API缓存表';";

// 4. 友链表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `friend_links` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL COMMENT '友链名称',
    `url` VARCHAR(500) NOT NULL COMMENT '友链地址',
    `description` TEXT COMMENT '友链描述',
    `email` VARCHAR(255) DEFAULT NULL COMMENT '联系邮箱',
    `avatar` VARCHAR(500) DEFAULT NULL COMMENT '网站头像',
    `ip` VARCHAR(46) DEFAULT NULL COMMENT '申请IP',
    `sort` INT NOT NULL DEFAULT 0 COMMENT '排序（越小越靠前）',
    `status` TINYINT NOT NULL DEFAULT 0 COMMENT '状态：0待审核 1已通过 2已拒绝',
    `create_time` TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='友链表';";

// 5. 管理员表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `admin` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `username` VARCHAR(64) NOT NULL UNIQUE COMMENT '用户名',
    `password` VARCHAR(255) NOT NULL COMMENT '密码',
    `login_time` TIMESTAMP NULL,
    `login_ip` VARCHAR(46) NULL,
    `create_time` TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员表';";

// 6. IP失败次数锁表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `ip_lock` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `ip` VARCHAR(46) NOT NULL,
    `attempt_time` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `ip` (`ip`),
    KEY `attempt_time` (`attempt_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='IP访问次数锁';";

// 7. IP黑名单表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `ip_blacklist` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `ip` VARCHAR(46) NOT NULL,
    `reason` VARCHAR(255) DEFAULT NULL,
    `created_at` INT NOT NULL,
    `expire_at` INT DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `ip` (`ip`),
    KEY `expire_at` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='IP黑名单';";

// 8. 赞助者表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `sponsor` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `avatar` varchar(255) DEFAULT '' COMMENT '头像URL',
  `name` varchar(100) NOT NULL COMMENT '昵称',
  `money` decimal(10,2) DEFAULT '0.00' COMMENT '金额',
  `sort` int(11) DEFAULT 0 COMMENT '排序',
  `status` tinyint(1) DEFAULT 1 COMMENT '1显示 0隐藏',
  `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='赞助者表';";

// 9. API Key表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `api_key` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `api_key` CHAR(32) NOT NULL,
    `qq` VARCHAR(20) NOT NULL,
    `create_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `api_key` (`api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API密钥表';
";

// 10. 用户表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `user` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `email` VARCHAR(100) NOT NULL UNIQUE COMMENT '邮箱',
    `password` VARCHAR(255) NOT NULL COMMENT '密码',
    `nickname` VARCHAR(50) NOT NULL COMMENT '昵称',
    `qq` VARCHAR(20) NOT NULL UNIQUE COMMENT 'QQ号',
    `is_sponsor` TINYINT DEFAULT 0 COMMENT '是否赞助者：0否 1是',
    `sponsor_level` VARCHAR(50) DEFAULT NULL COMMENT '赞助等级',
    `sponsor_amount` DECIMAL(10,2) DEFAULT 0 COMMENT '赞助金额',
    `is_blacklist` TINYINT DEFAULT 0 COMMENT '是否黑名单：0否 1是',
    `status` TINYINT DEFAULT 1 COMMENT '状态：1正常 0禁用',
    `create_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `last_login_time` TIMESTAMP NULL COMMENT '最后登录时间',
    `last_login_ip` VARCHAR(50) DEFAULT NULL COMMENT '最后登录IP',
    `avatar` VARCHAR(500) DEFAULT NULL COMMENT '用户头像URL',
    KEY `idx_email` (`email`),
    KEY `idx_qq` (`qq`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';
";

// 11. 问题反馈表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `feedback` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `qq` VARCHAR(20) NOT NULL COMMENT '提交者QQ号',
    `content` TEXT NOT NULL COMMENT '反馈内容',
    `status` TINYINT(1) NOT NULL DEFAULT '0' COMMENT '状态：0待处理 1已处理 2已关闭',
    `reply` TEXT COMMENT '管理员回复内容',
    `reply_time` TIMESTAMP NULL DEFAULT NULL,
    `create_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ip` VARCHAR(46) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `status` (`status`),
    KEY `create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='问题反馈表';";

// 12. 反馈回复记录表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `feedback_reply` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `feedback_id` INT(11) NOT NULL COMMENT '关联反馈ID',
    `type` TINYINT(1) NOT NULL DEFAULT '0' COMMENT '回复者类型：0用户 1管理员',
    `content` TEXT NOT NULL COMMENT '回复内容',
    `reply_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '回复时间',
    PRIMARY KEY (`id`),
    KEY `idx_feedback_id` (`feedback_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='反馈回复记录表';";

// 13. API调用记录表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `api_call_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `api_id` INT(11) NOT NULL COMMENT '接口ID',
    `ip` VARCHAR(46) NOT NULL COMMENT '调用IP',
    `call_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '调用时间',
    `apikey` VARCHAR(32) DEFAULT '' COMMENT '调用使用的apikey',
    `user_id` INT(11) DEFAULT NULL COMMENT '调用用户ID',
    `qq` VARCHAR(20) DEFAULT '' COMMENT '调用用户QQ',
    PRIMARY KEY (`id`),
    KEY `api_id` (`api_id`),
    KEY `ip` (`ip`),
    KEY `call_time` (`call_time`),
    KEY `qq` (`qq`),
    KEY `apikey` (`apikey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API调用记录表';";

// 14. 工单表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `ticket` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='工单表';";

// 15. 工单消息表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `ticket_message` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `ticket_id` INT(11) NOT NULL COMMENT '关联工单ID',
    `type` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '发送者类型：0用户 1管理员',
    `sender_name` VARCHAR(50) DEFAULT '' COMMENT '发送者名称',
    `content` TEXT NOT NULL COMMENT '消息内容',
    `create_time` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '发送时间',
    PRIMARY KEY (`id`),
    KEY `idx_ticket_id` (`ticket_id`),
    KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='工单消息表';";

// 16. 邮箱配置表
$sql_list[] = "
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮箱配置表';";

// 插入默认空记录
$sql_list[] = "INSERT IGNORE INTO `mail_config` (`id`) VALUES (1);";

// 17. 站点配置表（key-value 结构，替代 Cache/config.json）
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `site_config` (
    `key` VARCHAR(64) NOT NULL PRIMARY KEY COMMENT '配置项名称',
    `value` LONGTEXT COMMENT '配置值',
    `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='站点配置表';";

// 17. 赞助等级配置表
$sql_list[] = "
CREATE TABLE IF NOT EXISTS `sponsor_levels` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) NOT NULL COMMENT '等级名称',
    `min_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '最低金额',
    `color` VARCHAR(20) DEFAULT '' COMMENT '主题色',
    `icon` VARCHAR(50) DEFAULT '' COMMENT '图标CSS类名',
    `sort_order` INT(11) NOT NULL DEFAULT 0 COMMENT '排序（越小越前）',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='赞助等级配置表';";

// 插入默认四个等级
$sql_list[] = "INSERT IGNORE INTO `sponsor_levels` (`id`, `name`, `min_amount`, `color`, `icon`, `sort_order`) VALUES
(1, '铜牌赞助', 0.01, '#ea580c', 'fas fa-star', 1),
(2, '银牌赞助', 10.00, '#6b7280', 'fas fa-award', 2),
(3, '金牌赞助', 50.00, '#f59e0b', 'fas fa-medal', 3),
(4, '钻石赞助', 100.00, '#8b5cf6', 'fas fa-gem', 4);";


// 执行所有SQL
$success = true;
foreach ($sql_list as $sql) {
    if (!mysqli_query($conn, $sql)) {
        $success = false;
        echo '<p style="color:red;">执行失败：' . mysqli_error($conn) . '</p>';
    }
}

// 插入默认管理员：admin / fanxing_123456
if ($success) {
    $username = 'admin';
    $password = password_hash('fanxing_123456', PASSWORD_DEFAULT);
    mysqli_query($conn, "INSERT INTO `admin` (`username`, `password`) VALUES ('$username', '$password')");
    file_put_contents('install.lock', date('Y-m-d H:i:s'));
}

// 自动创建Cache目录存放配置
if (!is_dir(__DIR__ . '/Cache')) {
    mkdir(__DIR__ . '/Cache', 0777, true);
}
$default_config = [
    'site_name' => '繁星API',
    'site_desc' => '免费、稳定、高效的API接口',
    'notice' => '本系统作者QQ: \n作者官群: '
];
file_put_contents(__DIR__ . '/Cache/config.json', json_encode($default_config, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>系统安装</title>
    <style>
        body {background: #f8fafc; font-family: "Microsoft YaHei", sans-serif;}
        .box {max-width: 600px; margin: 80px auto; padding: 30px; background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08);}
        h1 {color: #22c55e; text-align: center;}
        p {font-size: 15px; line-height: 1.6;}
        .tip {color: #ef4444; font-weight: bold; background: #fef2f2; padding: 10px; border-radius: 6px; margin: 15px 0;}
        .btn {display: inline-block; padding: 10px 20px; background: #3b82f6; color: #fff; border-radius: 6px; text-decoration: none; margin-top: 10px;}
    </style>
</head>
<body>
<div class="box">
    <?php if ($success): ?>
        <h1>✅ 安装成功！</h1>
        <p>数据库表已全部创建完成。</p>
        <p>默认管理员：<strong>admin</strong> / <strong>fanxing_123456</strong></p>
        <div class="tip">
            ⚠️ 请立即删除 install.php 文件或者改成 install.php.bak，防止被恶意访问！
        </div>
        <a href="index.php" class="btn">进入首页</a>
        <a href="admin/login.php" class="btn" style="margin-left:10px;">进入后台</a>
    <?php else: ?>
        <h1 style="color:red;">❌ 安装失败</h1>
        <p>请检查数据库权限或表结构。</p>
    <?php endif; ?>
</div>
</body>
</html>
