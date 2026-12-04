<?php
/**
 * 用户登录动态（2026-12-04 新增）
 *
 * 首页原来只能看到 user 表的"最后一次登录"，没有历史。
 * 本页展示 user_login_log 的完整记录：每一次登录成功/失败都有 IP、来源、设备、原因。
 */
require_once __DIR__ . '/function.php';
checkLogin();

global $conn;

$page     = max(1, intval($_GET['page'] ?? 1));
$limit    = 30;
$kw       = trim($_GET['kw'] ?? '');
$ip_f     = trim($_GET['ip'] ?? '');
$result_f = $_GET['result'] ?? '';
$time_f   = trim($_GET['time'] ?? '');

$where  = [];
$params = [];
$types  = '';

if ($kw !== '') {
    $where[] = "(qq LIKE ? OR nickname LIKE ?)";
    $like = '%' . $kw . '%';
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
if ($ip_f !== '') {
    $where[] = "(real_ip LIKE ? OR ip LIKE ?)";
    $like = '%' . $ip_f . '%';
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
if ($result_f === '1' || $result_f === '0') {
    $where[] = "result = ?"; $params[] = intval($result_f); $types .= 'i';
}
if ($time_f === 'today')     $where[] = "DATE(created_at) = CURDATE()";
elseif ($time_f === 'week')  $where[] = "YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)";
elseif ($time_f === 'month') $where[] = "YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())";

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

/* 导出 */
if (($_GET['export'] ?? '') === 'csv') {
    $sql = "SELECT * FROM user_login_log" . $whereSql . " ORDER BY id DESC LIMIT 20000";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt && $types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    if ($stmt) mysqli_stmt_execute($stmt);
    $rs = $stmt ? mysqli_stmt_get_result($stmt) : false;

    if (function_exists('oplog')) oplog('导出用户登录动态', 'CSV', '', 1, '');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="user_login_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', '时间', 'QQ', '昵称', '真实IP', '直连IP', 'IP来源', 'CDN', '结果', '失败原因', 'User-Agent']);
    while ($rs && $r = mysqli_fetch_assoc($rs)) {
        fputcsv($out, [
            $r['id'], $r['created_at'], $r['qq'], $r['nickname'], $r['real_ip'], $r['ip'],
            $r['ip_source'], $r['cdn_name'], $r['result'] ? '成功' : '失败',
            $r['fail_reason'], $r['user_agent'],
        ]);
    }
    fclose($out);
    exit;
}

/* 统计 */
function ulog_count($conn, $w = '') {
    $q = "SELECT COUNT(*) c FROM user_login_log" . ($w ? " WHERE $w" : '');
    $r = mysqli_query($conn, $q);
    return $r ? (int)mysqli_fetch_assoc($r)['c'] : 0;
}
$total_all  = ulog_count($conn);
$today      = ulog_count($conn, "DATE(created_at) = CURDATE()");
$ok_cnt     = ulog_count($conn, "result = 1");
$fail_cnt   = ulog_count($conn, "result = 0");
$uniq_user  = ulog_count($conn, "result = 1 AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$r = mysqli_query($conn, "SELECT COUNT(DISTINCT real_ip) c FROM user_login_log WHERE real_ip <> ''");
$uniq_ip = $r ? (int)mysqli_fetch_assoc($r)['c'] : 0;

/* 分页 */
$cs = mysqli_prepare($conn, "SELECT COUNT(*) c FROM user_login_log" . $whereSql);
if ($cs && $types !== '') mysqli_stmt_bind_param($cs, $types, ...$params);
if ($cs) mysqli_stmt_execute($cs);
$total = 0;
if ($cs) { $rc = mysqli_stmt_get_result($cs); if ($rc) $total = (int)mysqli_fetch_assoc($rc)['c']; mysqli_stmt_close($cs); }
$total_pages = max(1, (int)ceil($total / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

$ls = mysqli_prepare($conn, "SELECT * FROM user_login_log" . $whereSql . " ORDER BY id DESC LIMIT ? OFFSET ?");
$logs = [];
if ($ls) {
    $t2 = $types . 'ii';
    $p2 = array_merge($params, [$limit, $offset]);
    mysqli_stmt_bind_param($ls, $t2, ...$p2);
    mysqli_stmt_execute($ls);
    $rs = mysqli_stmt_get_result($ls);
    while ($rs && $row = mysqli_fetch_assoc($rs)) $logs[] = $row;
    mysqli_stmt_close($ls);
}

function uq($ov = []) {
    $b = ['kw' => $_GET['kw'] ?? '', 'ip' => $_GET['ip'] ?? '', 'result' => $_GET['result'] ?? '', 'time' => $_GET['time'] ?? '', 'page' => $_GET['page'] ?? ''];
    $q = array_filter(array_merge($b, $ov), function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($q);
}

/** 简化 UA */
function ua_summary($ua) {
    $ua = (string)$ua;
    $os = '未知系统';
    if (stripos($ua, 'Windows NT 10') !== false) $os = 'Windows 10/11';
    elseif (stripos($ua, 'Windows') !== false)   $os = 'Windows';
    elseif (stripos($ua, 'Android') !== false)   $os = 'Android';
    elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) $os = 'iOS';
    elseif (stripos($ua, 'Mac OS X') !== false)  $os = 'macOS';
    elseif (stripos($ua, 'Linux') !== false)     $os = 'Linux';

    // 浏览器识别：顺序很重要！
    // Chrome/Edge 的 UA 里也含 "Safari"，Safari 的 UA 里也含 "Chrome" 以外的关键词，
    // 所以必须从最具体的开始判断，否则全被判成 Chrome。
    $br = '未知浏览器';
    if (stripos($ua, 'MicroMessenger') !== false)      $br = '微信';
    elseif (stripos($ua, 'QQBrowser') !== false)       $br = 'QQ浏览器';
    elseif (stripos($ua, 'MQQBrowser') !== false)      $br = 'QQ浏览器';
    elseif (stripos($ua, 'UCBrowser') !== false)       $br = 'UC浏览器';
    elseif (stripos($ua, 'Quark') !== false)           $br = '夸克';
    elseif (stripos($ua, 'HuaweiBrowser') !== false)   $br = '华为浏览器';
    elseif (stripos($ua, 'MiuiBrowser') !== false)     $br = '小米浏览器';
    elseif (stripos($ua, 'VivoBrowser') !== false)     $br = 'vivo浏览器';
    elseif (stripos($ua, 'HeyTapBrowser') !== false)   $br = 'OPPO浏览器';
    elseif (stripos($ua, 'SamsungBrowser') !== false)  $br = '三星浏览器';
    elseif (stripos($ua, 'Firefox') !== false)         $br = 'Firefox';
    elseif (stripos($ua, 'Edg') !== false)             $br = 'Edge';
    elseif (stripos($ua, 'OPR') !== false ||
            stripos($ua, 'Opera') !== false)           $br = 'Opera';
    elseif (stripos($ua, 'Brave') !== false)           $br = 'Brave';
    elseif (stripos($ua, 'Vivaldi') !== false)         $br = 'Vivaldi';
    // Safari：必须排除 Chrome/Chromium（它们的 UA 里都有 Safari）
    elseif (stripos($ua, 'Safari') !== false &&
            stripos($ua, 'Chrome') === false &&
            stripos($ua, 'Chromium') === false)        $br = 'Safari';
    elseif (stripos($ua, 'Chrome') !== false)          $br = 'Chrome';
    elseif (stripos($ua, 'Chromium') !== false)        $br = 'Chromium';
    elseif (stripos($ua, 'curl') !== false)            $br = 'curl';
    elseif (stripos($ua, 'python') !== false)          $br = 'Python';
    elseif (stripos($ua, 'okhttp') !== false)          $br = 'okhttp';
    elseif (stripos($ua, 'Go-http') !== false)         $br = 'Go';

    if ($ua === '') return '无 UA';
    return $os . ' · ' . $br;
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);">
                    <i class="fas fa-sign-in-alt mr-2" style="color: var(--primary);"></i>用户登录动态
                </h1>
                <p style="color: var(--text-secondary);">每一次前台登录都会留痕：真实 IP、来源、设备、成功或失败</p>
            </div>
            <div class="flex gap-2">
                <a href="login_activity.php?<?php echo uq(['export' => 'csv', 'page' => '']); ?>" class="btn btn-secondary text-sm py-2 px-4">
                    <i class="fas fa-file-csv mr-1"></i> 导出 CSV
                </a>
                <a href="login_activity.php" class="btn btn-secondary text-sm py-2 px-4">
                    <i class="fas fa-redo mr-1"></i> 重置
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <?php foreach ([
            ['总登录记录', $total_all, '#3b82f6', 'fa-list'],
            ['今日登录',   $today,     '#8b5cf6', 'fa-calendar-day'],
            ['成功',       $ok_cnt,    '#10b981', 'fa-check-circle'],
            ['失败',       $fail_cnt,  '#ef4444', 'fa-times-circle'],
            ['独立 IP',    $uniq_ip,   '#f59e0b', 'fa-network-wired'],
        ] as $c): ?>
        <div class="glass-card rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);"><?php echo $c[0]; ?></p>
                    <p class="text-2xl font-bold mt-1" style="color: <?php echo $c[2]; ?>;"><?php echo $c[1]; ?></p>
                </div>
                <div class="w-11 h-11 rounded-xl flex items-center justify-center" style="background: rgba(0,0,0,0.04);">
                    <i class="fas <?php echo $c[3]; ?>" style="color: <?php echo $c[2]; ?>;"></i>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="glass-card rounded-2xl p-6">
        <form method="get" action="login_activity.php" class="space-y-4">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-sm font-medium" style="color: var(--text-primary);">时间：</span>
                <?php foreach ([['','全部'],['today','今日'],['week','本周'],['month','本月']] as $t): ?>
                <button type="submit" name="time" value="<?php echo $t[0]; ?>"
                        class="btn <?php echo $time_f === $t[0] ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3"><?php echo $t[1]; ?></button>
                <?php endforeach; ?>
                <span class="text-sm font-medium ml-2" style="color: var(--text-primary);">结果：</span>
                <?php foreach ([['','全部'],['1','成功'],['0','失败']] as $t): ?>
                <button type="submit" name="result" value="<?php echo $t[0]; ?>"
                        class="btn <?php echo $result_f === $t[0] ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3"><?php echo $t[1]; ?></button>
                <?php endforeach; ?>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">QQ / 昵称</label>
                    <input type="text" name="kw" value="<?php echo htmlspecialchars($kw); ?>" class="form-input text-sm w-full" placeholder="QQ 号或昵称">
                </div>
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">IP</label>
                    <input type="text" name="ip" value="<?php echo htmlspecialchars($ip_f); ?>" class="form-input text-sm w-full" placeholder="真实 IP 或部分">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn btn-primary text-sm py-2 px-5"><i class="fas fa-search mr-1"></i> 筛选</button>
                    <a href="login_activity.php" class="btn btn-secondary text-sm py-2 px-4">清空</a>
                </div>
            </div>
        </form>
    </div>

    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($logs)): ?>
            <div class="text-center py-16">
                <i class="fas fa-user-clock text-5xl mb-4" style="color: var(--text-secondary); opacity:.35;"></i>
                <p style="color: var(--text-secondary);">暂无登录记录</p>
                <p class="text-xs mt-2" style="color: var(--text-secondary); opacity:.7;">用户登录一次后这里就会有数据</p>
            </div>
        <?php else: ?>
            <div class="hidden md:block overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>时间</th>
                            <th>用户</th>
                            <th>真实 IP</th>
                            <th>来源</th>
                            <th>设备</th>
                            <th>结果</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="whitespace-nowrap text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars($log['created_at']); ?></td>
                            <td>
                                <p class="text-sm" style="color: var(--text-primary);"><?php echo htmlspecialchars($log['nickname'] ?: '未注册'); ?></p>
                                <p class="text-[11px] font-mono" style="color: var(--text-secondary);"><?php echo htmlspecialchars($log['qq']); ?></p>
                            </td>
                            <td class="text-xs font-mono">
                                <?php echo htmlspecialchars($log['real_ip'] ?: $log['ip']); ?>
                                <?php if (!empty($log['cdn_name'])): ?>
                                    <span class="badge badge-warning ml-1"><?php echo htmlspecialchars($log['cdn_name']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars($log['ip_source'] ?: '-'); ?></td>
                            <td class="text-xs" style="color: var(--text-secondary);" title="<?php echo htmlspecialchars($log['user_agent']); ?>">
                                <?php echo htmlspecialchars(ua_summary($log['user_agent'])); ?>
                            </td>
                            <td>
                                <?php if ((int)$log['result'] === 1): ?>
                                    <span class="badge badge-success">成功</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">失败</span>
                                    <?php if (!empty($log['fail_reason'])): ?>
                                        <span class="text-[11px] ml-1" style="color: var(--text-secondary);"><?php echo htmlspecialchars($log['fail_reason']); ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y" style="border-color: var(--border-color);">
                <?php foreach ($logs as $log): ?>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium truncate" style="color: var(--text-primary);">
                                <?php echo htmlspecialchars($log['nickname'] ?: $log['qq']); ?>
                            </p>
                            <p class="text-[11px] font-mono" style="color: var(--text-secondary);">
                                QQ <?php echo htmlspecialchars($log['qq']); ?> · <?php echo htmlspecialchars($log['created_at']); ?>
                            </p>
                            <p class="text-[11px] font-mono mt-1" style="color: var(--text-secondary);">
                                <?php echo htmlspecialchars($log['real_ip'] ?: $log['ip']); ?>
                                <?php echo $log['cdn_name'] ? ' · ' . htmlspecialchars($log['cdn_name']) : ''; ?>
                            </p>
                            <p class="text-[11px]" style="color: var(--text-secondary);"><?php echo htmlspecialchars(ua_summary($log['user_agent'])); ?></p>
                        </div>
                        <?php if ((int)$log['result'] === 1): ?>
                            <span class="badge badge-success flex-shrink-0">成功</span>
                        <?php else: ?>
                            <span class="badge badge-danger flex-shrink-0">失败</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="px-6 py-4 flex items-center justify-between flex-wrap gap-3" style="border-top:1px solid var(--border-color);">
                <p class="text-sm" style="color: var(--text-secondary);">第 <?php echo $page; ?> / <?php echo $total_pages; ?> 页，共 <?php echo $total; ?> 条</p>
                <div class="flex items-center gap-1">
                    <?php if ($page > 1): ?>
                    <a href="login_activity.php?<?php echo uq(['page' => $page - 1]); ?>" class="btn btn-secondary text-xs py-1.5 px-3"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    <?php for ($i = max(1, $page - 3); $i <= min($total_pages, $page + 3); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="btn btn-primary text-xs py-1.5 px-3"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="login_activity.php?<?php echo uq(['page' => $i]); ?>" class="btn btn-secondary text-xs py-1.5 px-3"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                    <a href="login_activity.php?<?php echo uq(['page' => $page + 1]); ?>" class="btn btn-secondary text-xs py-1.5 px-3"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
