<?php
/**
 * 管理员操作日志 —— 核心模块
 *
 * 背景：项目里本来就有 admin_logs 表、writeAdminLog()、getAdminLogs() 和 logs.php 页面，
 * 但**全站没有任何地方调用 writeAdminLog()**，所以表里 0 行、日志页永远空白。
 *
 * 本文件负责三件事：
 *   1. 解析真实客户端 IP（穿透 Cloudflare / 腾讯 EdgeOne / 阿里云 CDN / 通用反代）
 *   2. 提供参数脱敏、动作命名
 *   3. 注册 shutdown 钩子，自动记录每一次「会改数据」的后台操作
 */

if (!defined('OPLOG_LOADED')) {
    define('OPLOG_LOADED', true);
} else {
    return;
}

/**
 * 判断一个 IP 是否可信的客户端公网 IP
 * （CDN 头部可被伪造，内网/保留地址一律不接受）
 */
function oplog_ip_is_public($ip) {
    if (!is_string($ip) || $ip === '') return false;
    $ip = trim($ip);
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) return false;
    return filter_var($ip, FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * 解析真实客户端 IP
 *
 * @return array [
 *   'ip'      => 直连对端 IP（REMOTE_ADDR，CDN 场景下是 CDN 节点）
 *   'real_ip' => 穿透 CDN 后的真实用户 IP
 *   'source'  => 用了哪个头（便于排查）
 *   'cdn'     => 识别到的 CDN 名称
 * ]
 */
function oplog_client_ip() {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $real   = '';
    $source = 'REMOTE_ADDR';
    $cdn    = '';

    // 按可靠性从高到低依次尝试
    $rules = [
        // Cloudflare
        ['HTTP_CF_CONNECTING_IP', 'CF-Connecting-IP', 'Cloudflare'],
        ['HTTP_CF_PSEUDO_IPV4',   'CF-Pseudo-IPv4',   'Cloudflare'],
        // 腾讯 EdgeOne
        ['HTTP_EO_CONNECTING_IP', 'EO-Connecting-IP', 'EdgeOne'],
        // Akamai
        ['HTTP_TRUE_CLIENT_IP',   'True-Client-IP',   'Akamai/Cloudflare'],
        // 阿里云 CDN / 全站加速
        ['HTTP_ALI_CDN_REAL_IP',  'Ali-Cdn-Real-Ip',  '阿里云CDN'],
        // 又拍云
        ['HTTP_HTTP_X_UP_CACHE',  'X-Up-Cache',       ''],
        // 通用反向代理
        ['HTTP_X_REAL_IP',        'X-Real-IP',        '反向代理'],
        ['HTTP_X_CLIENT_IP',      'X-Client-IP',      '反向代理'],
    ];

    foreach ($rules as $r) {
        if (!empty($_SERVER[$r[0]])) {
            $v = trim((string)$_SERVER[$r[0]]);
            if (oplog_ip_is_public($v)) {
                $real = $v;
                $source = $r[1];
                $cdn = $r[2];
                break;
            }
        }
    }

    // 兜底：X-Forwarded-For（最左边是真实客户端）
    if ($real === '' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $xff = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
        foreach ($xff as $cand) {
            $cand = trim($cand);
            if (oplog_ip_is_public($cand)) {
                $real = $cand;
                $source = 'X-Forwarded-For';
                $cdn = '反向代理';
                break;
            }
        }
    }

    // 没有任何代理头：直连
    if ($real === '') {
        $real = $remote;
        $source = 'REMOTE_ADDR';
        $cdn = '';
    }

    return [
        'ip'      => $remote !== '' ? $remote : 'unknown',
        'real_ip' => $real !== '' ? $real : 'unknown',
        'source'  => $source,
        'cdn'     => $cdn,
    ];
}

/**
 * 参数脱敏 + 序列化
 * 密码、密钥类一律打码，避免日志本身变成泄露源
 */
function oplog_sanitize($data, $depth = 0) {
    if ($depth > 3) return '…';
    if (!is_array($data)) {
        $s = (string)$data;
        return (strlen($s) > 300) ? mb_substr($s, 0, 300, 'UTF-8') . '…' : $s;
    }
    $out = [];
    foreach ($data as $k => $v) {
        $lk = strtolower((string)$k);
        if (preg_match('/pass|pwd|secret|token|apikey|api_key|old_password|new_password|captcha/', $lk)) {
            $out[$k] = '******';
            continue;
        }
        // GET/POST 里的 action 单独处理，这里保留
        $out[$k] = oplog_sanitize($v, $depth + 1);
    }
    return $out;
}

/**
 * 页面 → 可读动作名
 */
function oplog_page_action($script) {
    $base = basename($script);
    $map = [
        'setting.php'         => '修改系统设置',
        'api_edit.php'        => '编辑API接口',
        'api_manage.php'      => 'API接口管理',
        'user_manage.php'     => '用户管理',
        'key_manage.php'      => 'API KEY管理',
        'link_manage.php'     => '友链管理',
        'link_edit.php'       => '编辑友链',
        'sponsor_manage.php'  => '赞助管理',
        'sponsor_edit.php'    => '编辑赞助',
        'feedback_manage.php' => '反馈管理',
        'black.php'           => 'IP黑名单管理',
        'black_edit.php'      => '编辑黑名单',
        'ticket_manage.php'   => '工单管理',
        'password.php'        => '修改登录密码',
        'logout.php'          => '退出登录',
        'login.php'           => '登录后台',
        'logs.php'            => '查看操作日志',
        'oplog.php'           => '查看操作日志',
        'api_call_log.php'    => '查看调用记录',
        'user_api_log.php'    => '查看用户调用记录',
        // admin/api 下的 AJAX 接口
        'api_action.php'      => 'API接口操作',
        'key_action.php'      => 'API KEY操作',
        'link_action.php'     => '友链操作',
        'feedback_action.php' => '反馈操作',
        'check_file.php'      => '检查文件是否存在',
    ];
    return $map[$base] ?? ('后台操作(' . $base . ')');
}

/**
 * 从请求里挑出「操作目标」，方便一眼看出改的是哪条数据
 */
function oplog_target() {
    $cands = [
        'id', 'api_id', 'key_id', 'user_id', 'link_id', 'feedback_id',
        'target_id', 'qq', 'name', 'username', 'api_key', 'key',
    ];
    $src = array_merge($_GET, $_POST);
    foreach ($cands as $k) {
        if (isset($src[$k]) && $src[$k] !== '' && !is_array($src[$k])) {
            $v = (string)$src[$k];
            if (strlen($v) > 120) $v = substr($v, 0, 120) . '…';
            return $k . '=' . $v;
        }
    }
    return '';
}

/**
 * 建表 / 加字段（幂等，只跑一次）
 */
function oplog_install($conn) {
    if (!$conn) return false;

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `admin_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `admin_id` int(11) NOT NULL DEFAULT 0,
        `admin_name` varchar(50) NOT NULL DEFAULT '',
        `action` varchar(100) NOT NULL DEFAULT '',
        `target` varchar(255) DEFAULT '',
        `ip` varchar(50) NOT NULL DEFAULT '',
        `user_agent` text,
        `result` tinyint(1) DEFAULT 1,
        `error_msg` varchar(500) DEFAULT '',
        `created_at` datetime NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_admin_id` (`admin_id`),
        KEY `idx_action` (`action`),
        KEY `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // 新增字段（存在则忽略）
    $adds = [
        'real_ip'    => "varchar(50) NOT NULL DEFAULT '' COMMENT '穿透CDN后的真实IP' AFTER `ip`",
        'ip_source'  => "varchar(30) NOT NULL DEFAULT '' COMMENT 'IP来源请求头' AFTER `real_ip`",
        'cdn_name'   => "varchar(30) NOT NULL DEFAULT '' COMMENT '识别到的CDN' AFTER `ip_source`",
        'page'       => "varchar(100) NOT NULL DEFAULT '' COMMENT '来源页面' AFTER `target`",
        'method'     => "varchar(10) NOT NULL DEFAULT '' COMMENT '请求方法' AFTER `created_at`",
        'detail'     => "text COMMENT '操作详情(已脱敏)'",
    ];
    foreach ($adds as $col => $def) {
        $r = mysqli_query($conn, "SHOW COLUMNS FROM `admin_logs` LIKE '$col'");
        if ($r && mysqli_num_rows($r) == 0) {
            mysqli_query($conn, "ALTER TABLE `admin_logs` ADD COLUMN `$col` $def");
        }
    }
    return true;
}

/**
 * 写入一条日志（用项目原有的 writeAdminLog 太简单，这里单独写以支持新字段）
 */
function oplog_write($conn, $action, $target = '', $detail = '', $result = 1, $errorMsg = '') {
    if (!$conn) return false;

    $info = oplog_client_ip();
    $admin_id   = (int)($_SESSION['admin_id'] ?? 0);
    $admin_name = (string)($_SESSION['admin_username'] ?? '未登录/访客');
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (strlen($ua) > 500) $ua = substr($ua, 0, 500);
    $page   = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
    $now    = date('Y-m-d H:i:s');

    if (is_array($detail)) $detail = json_encode($detail, JSON_UNESCAPED_UNICODE);
    $detail = (string)$detail;
    if (strlen($detail) > 4000) $detail = substr($detail, 0, 4000) . '…';
    if (strlen($errorMsg) > 500) $errorMsg = substr($errorMsg, 0, 500);

    $sql = "INSERT INTO `admin_logs`
        (admin_id, admin_name, action, target, ip, real_ip, ip_source, cdn_name,
         page, user_agent, result, error_msg, detail, method, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;

    mysqli_stmt_bind_param(
        $stmt, 'isssssssssissss',
        $admin_id, $admin_name, $action, $target,
        $info['ip'], $info['real_ip'], $info['source'], $info['cdn'],
        $page, $ua, $result, $errorMsg, $detail, $method, $now
    );
    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) error_log('oplog_write 失败: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    return $ok;
}

/**
 * 手动记一条（供页面在想精确记录结果时调用）
 */
function oplog($action, $target = '', $detail = '', $result = 1, $errorMsg = '') {
    global $conn;
    if (!isset($GLOBALS['__oplog_done'])) $GLOBALS['__oplog_done'] = [];
    $GLOBALS['__oplog_done'][] = $action;
    return oplog_write($conn, $action, $target, $detail, $result, $errorMsg);
}

/**
 * 启动自动记录
 *
 * 只记录「会改数据」的请求：POST，或带 action 参数的 GET。
 * 纯浏览（GET 无 action）不记，避免刷屏。
 */
function oplog_boot() {
    global $conn;

    // 确保表结构就绪（每个请求 SHOW COLUMNS 6 次开销可接受，
    // 用静态标记保证同一请求只检查一次）
    static $installed = false;
    if (!$installed) {
        @oplog_install($conn);
        $installed = true;
    }

    register_shutdown_function(function () use ($conn) {
        // 未登录不记（登录/退出由各页面自己调用 oplog()）
        if (!isset($_SESSION['admin_id'])) return;

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $hasAction = isset($_REQUEST['action']) && $_REQUEST['action'] !== '';
        if ($method !== 'POST' && !$hasAction) return;

        $page = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));

        // 日志页自身的筛选不记
        if (in_array($page, ['logs.php', 'oplog.php'], true)) return;

        // 已经手动记过就不重复
        if (!empty($GLOBALS['__oplog_done'])) return;

        $action = oplog_page_action($page);
        if ($hasAction) {
            $a = is_array($_REQUEST['action']) ? '' : (string)$_REQUEST['action'];
            if ($a !== '') $action .= ':' . substr($a, 0, 40);
        }

        $params = [];
        if (!empty($_POST)) $params['POST'] = oplog_sanitize($_POST);
        if (!empty($_GET))  $params['GET']  = oplog_sanitize($_GET);

        // 结果判断：页面若设置了错误标记则记失败
        $result = 1;
        $errMsg = '';
        if (!empty($_SESSION['admin_error_msg'])) {
            $result = 0;
            $errMsg = (string)$_SESSION['admin_error_msg'];
            unset($_SESSION['admin_error_msg']);
        }

        oplog_write($conn, $action, oplog_target(), $params, $result, $errMsg);
    });
}

/**
 * 记录一次前台用户登录（2026-12-04）
 *
 * @param mysqli $conn
 * @param array  $user    user 表的一行（可为空数组表示账号不存在）
 * @param int    $result  1 成功 / 0 失败
 * @param string $reason  失败原因
 */
function ulog_login($conn, $user, $result = 1, $reason = '') {
    if (!$conn) return false;

    $info = oplog_client_ip();
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (strlen($ua) > 500) $ua = substr($ua, 0, 500);

    $user_id  = (int)($user['id'] ?? 0);
    $qq       = (string)($user['qq'] ?? ($_POST['qq'] ?? ''));
    $nickname = (string)($user['nickname'] ?? '');
    if (strlen($qq) > 20) $qq = substr($qq, 0, 20);
    if (strlen($nickname) > 50) $nickname = substr($nickname, 0, 50);
    if (strlen($reason) > 200) $reason = substr($reason, 0, 200);

    $sql = "INSERT INTO `user_login_log`
        (user_id, qq, nickname, ip, real_ip, ip_source, cdn_name, user_agent, result, fail_reason, created_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return false;

    $now = date('Y-m-d H:i:s');
    mysqli_stmt_bind_param(
        $stmt, 'isssssssiss',
        $user_id, $qq, $nickname,
        $info['ip'], $info['real_ip'], $info['source'], $info['cdn'],
        $ua, $result, $reason, $now
    );
    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) error_log('ulog_login 失败: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    return $ok;
}

/**
 * 把日志里的原始动作翻译成人话
 *
 *   "IP黑名单管理:delete"          → "删除 IP 黑名单"
 *   "API KEY操作:approve"          → "审核通过 API 密钥"
 *   "修改系统设置"                  → "保存 系统设置"
 *   "后台操作(key_action.php):delete" → "删除 API 密钥"
 */
function oplog_action_label($action) {
    $raw = trim((string)$action);
    if ($raw === '') return '未知操作';

    // 英文动词 → 中文
    $verbMap = [
        'delete' => '删除', 'del' => '删除', 'remove' => '删除', 'destroy' => '删除',
        'add' => '新增', 'create' => '新增', 'insert' => '新增', 'new' => '新增',
        'edit' => '修改', 'update' => '修改', 'modify' => '修改', 'save' => '保存',
        'approve' => '审核通过', 'pass' => '审核通过', 'agree' => '审核通过',
        'reject' => '驳回', 'refuse' => '驳回', 'deny' => '驳回',
        'cancel' => '取消', 'close' => '关闭', 'open' => '开启',
        'enable' => '启用', 'disable' => '停用',
        'set' => '保存', 'config' => '保存', 'export' => '导出', 'import' => '导入',
        'test' => '测试', 'reset' => '重置', 'clear' => '清空',
        'status' => '改变状态', 'reply' => '回复', 'submit' => '提交',
        'ban' => '封禁', 'unban' => '解封', 'login' => '登录', 'logout' => '退出',
        'restore' => '恢复', 'copy' => '复制', 'move' => '移动',
    ];

    // 页面动作 → 直白的名词
    $nounMap = [
        '修改系统设置'        => '系统设置',
        'API接口管理'         => 'API 接口',
        'API接口操作'         => 'API 接口',
        '编辑API接口'         => 'API 接口',
        'API KEY管理'         => 'API 密钥',
        'API KEY操作'         => 'API 密钥',
        '用户管理'            => '用户',
        '友链管理'            => '友情链接',
        '友链操作'            => '友情链接',
        '编辑友链'            => '友情链接',
        '赞助管理'            => '赞助记录',
        '编辑赞助'            => '赞助记录',
        '反馈管理'            => '用户反馈',
        '反馈操作'            => '用户反馈',
        'IP黑名单管理'        => 'IP 黑名单',
        '编辑黑名单'          => 'IP 黑名单',
        '工单管理'            => '工单',
        '修改登录密码'        => '登录密码',
        '登录后台'            => '后台账号',
        '退出登录'            => '后台账号',
        '查看操作日志'        => '操作日志',
        '导出操作日志'        => '操作日志',
        '查看用户登录记录'    => '用户登录记录',
        '导出用户登录动态'    => '用户登录动态',
        '查看登录动态'        => '用户登录动态',
        '查看调用记录'        => 'API 调用记录',
        '查看用户调用记录'    => '用户调用记录',
        '检查文件是否存在'    => '接口文件',
    ];

    // 形如 "对象:动词"
    if (strpos($raw, ':') !== false) {
        list($base, $verb) = explode(':', $raw, 2);
        $base = trim($base);
        $verb = strtolower(trim($verb));

        // 处理 "后台操作(xxx.php)" 这种兜底命名
        if (preg_match('/^后台操作\((.+?)\)$/', $base, $mm)) {
            $fileMap = [
                'api_action.php'      => 'API 接口',
                'key_action.php'      => 'API 密钥',
                'link_action.php'     => '友情链接',
                'feedback_action.php' => '用户反馈',
                'check_file.php'      => '接口文件',
            ];
            $base = $fileMap[$mm[1]] ?? '后台数据';
        }

        $noun = $nounMap[$base] ?? $base;
        $v = $verbMap[$verb] ?? trim($verb);
        return $v . ' ' . $noun;
    }

    if (isset($nounMap[$raw])) {
        $noun = $nounMap[$raw];
        if (strpos($raw, '修改') === 0)  return '保存 ' . $noun;
        if (strpos($raw, '编辑') === 0)  return '修改 ' . $noun;
        if (strpos($raw, '查看') === 0)  return '查看 ' . $noun;
        if (strpos($raw, '导出') === 0)  return '导出 ' . $noun;
        if (strpos($raw, '登录') === 0)  return '登录 ' . $noun;
        if (strpos($raw, '退出') === 0)  return '退出 ' . $noun;
        if (strpos($raw, '检查') === 0)  return '检查 ' . $noun;
        // 「用户管理」「工单管理」这类，补一个「管理」动词
        if (function_exists('mb_substr')) {
            if (mb_substr($raw, -2, null, 'UTF-8') === '管理') return '管理 ' . $noun;
        } elseif (substr($raw, -6) === '管理') {
            return '管理 ' . $noun;
        }
        return $noun;
    }

    return $raw;
}
