<?php
/**
 * 管理员操作日志（2026-12-04 重写）
 *
 * 原版问题：
 *   - 表里永远是 0 行（没人调用 writeAdminLog）
 *   - 只有 ip，看不到穿透 CDN 后的真实 IP
 *   - 没有 IP / 关键词筛选，没有详情，不能导出
 *
 * 本页：统计 + 多维筛选 + 详情弹窗 + CSV 导出
 */
require_once __DIR__ . '/function.php';
checkLogin();

global $conn;

/* ---------------- 筛选参数 ---------------- */
$page        = max(1, intval($_GET['page'] ?? 1));
$limit       = 20;
$action_f    = trim($_GET['action'] ?? '');
$admin_f     = trim($_GET['admin'] ?? '');
$ip_f        = trim($_GET['ip'] ?? '');
$kw_f        = trim($_GET['kw'] ?? '');
$result_f    = $_GET['result'] ?? '';
$time_f      = trim($_GET['time'] ?? '');

/* ---------------- 构造 WHERE ---------------- */
$where  = [];
$params = [];
$types  = '';

if ($action_f !== '') { $where[] = "`action` = ?";            $params[] = $action_f; $types .= 's'; }
if ($admin_f  !== '') { $where[] = "`admin_name` = ?";        $params[] = $admin_f;  $types .= 's'; }
if ($ip_f     !== '') {
    $where[] = "(`real_ip` LIKE ? OR `ip` LIKE ?)";
    $like = '%' . $ip_f . '%';
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
if ($kw_f !== '') {
    $where[] = "(`target` LIKE ? OR `detail` LIKE ? OR `action` LIKE ? OR `page` LIKE ?)";
    $like = '%' . $kw_f . '%';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}
if ($result_f === '1' || $result_f === '0') {
    $where[] = "`result` = ?"; $params[] = intval($result_f); $types .= 'i';
}
if ($time_f === 'today')      $where[] = "DATE(`created_at`) = CURDATE()";
elseif ($time_f === 'week')   $where[] = "YEARWEEK(`created_at`, 1) = YEARWEEK(CURDATE(), 1)";
elseif ($time_f === 'month')  $where[] = "YEAR(`created_at`) = YEAR(CURDATE()) AND MONTH(`created_at`) = MONTH(CURDATE())";

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

/* ---------------- CSV 导出 ---------------- */
if (($_GET['export'] ?? '') === 'csv') {
    $sql = "SELECT id, created_at, admin_name, action, target, real_ip, ip_source, cdn_name, page, method, result, error_msg, detail
            FROM admin_logs" . $whereSql . " ORDER BY id DESC LIMIT 20000";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt && $types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if ($stmt) mysqli_stmt_execute($stmt);
    $rs = $stmt ? mysqli_stmt_get_result($stmt) : false;

    if (function_exists('oplog')) {
        oplog('导出操作日志', 'CSV', '导出条数上限 20000', 1, '');
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="admin_oplog_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF";   // BOM，Excel 打开不乱码
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', '时间', '管理员', '操作', '目标', '真实IP', 'IP来源', 'CDN', '页面', '方法', '结果', '错误信息', '详情']);
    if ($rs) {
        while ($r = mysqli_fetch_assoc($rs)) {
            fputcsv($out, [
                $r['id'], $r['created_at'], $r['admin_name'],
                function_exists('oplog_action_label') ? oplog_action_label($r['action']) : $r['action'],
                $r['target'],
                $r['real_ip'], $r['ip_source'], $r['cdn_name'], $r['page'], $r['method'],
                $r['result'] ? '成功' : '失败', $r['error_msg'], $r['detail'],
            ]);
        }
    }
    fclose($out);
    exit;
}

/* ---------------- 统计 ---------------- */
function olog_count($conn, $extra = '') {
    $sql = "SELECT COUNT(*) c FROM admin_logs" . ($extra ? " WHERE $extra" : '');
    $r = mysqli_query($conn, $sql);
    return $r ? (int)mysqli_fetch_assoc($r)['c'] : 0;
}
$total_all   = olog_count($conn);
$today_count = olog_count($conn, "DATE(created_at) = CURDATE()");
$ok_count    = olog_count($conn, "result = 1");
$fail_count  = olog_count($conn, "result = 0");
$ip_count    = 0;
$rIp = mysqli_query($conn, "SELECT COUNT(DISTINCT real_ip) c FROM admin_logs WHERE real_ip <> ''");
if ($rIp) $ip_count = (int)mysqli_fetch_assoc($rIp)['c'];

/* ---------------- 分页查询 ---------------- */
$countSql = "SELECT COUNT(*) c FROM admin_logs" . $whereSql;
$stmtC = mysqli_prepare($conn, $countSql);
if ($stmtC && $types !== '') mysqli_stmt_bind_param($stmtC, $types, ...$params);
if ($stmtC) mysqli_stmt_execute($stmtC);
$total = 0;
if ($stmtC) {
    $rc = mysqli_stmt_get_result($stmtC);
    if ($rc) $total = (int)mysqli_fetch_assoc($rc)['c'];
    mysqli_stmt_close($stmtC);
}
$total_pages = max(1, (int)ceil($total / $limit));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $limit;

$listSql = "SELECT * FROM admin_logs" . $whereSql . " ORDER BY id DESC LIMIT ? OFFSET ?";
$stmtL = mysqli_prepare($conn, $listSql);
if ($stmtL) {
    $t2 = $types . 'ii';
    $p2 = array_merge($params, [$limit, $offset]);
    mysqli_stmt_bind_param($stmtL, $t2, ...$p2);
    mysqli_stmt_execute($stmtL);
    $rs = mysqli_stmt_get_result($stmtL);
    $logs = [];
    while ($rs && $row = mysqli_fetch_assoc($rs)) $logs[] = $row;
    mysqli_stmt_close($stmtL);
} else {
    $logs = [];
}

/* 管理员下拉 */
$admins = [];
$ra = mysqli_query($conn, "SELECT DISTINCT admin_name FROM admin_logs WHERE admin_name <> '' ORDER BY admin_name");
while ($ra && $x = mysqli_fetch_assoc($ra)) $admins[] = $x['admin_name'];

/* 操作类型下拉 */
$actions = [];
$rb = mysqli_query($conn, "SELECT action, COUNT(*) c FROM admin_logs GROUP BY action ORDER BY c DESC LIMIT 40");
while ($rb && $x = mysqli_fetch_assoc($rb)) $actions[] = $x;

function olog_qs($overrides = []) {
    $base = [
        'action' => $_GET['action'] ?? '',
        'admin'  => $_GET['admin'] ?? '',
        'ip'     => $_GET['ip'] ?? '',
        'kw'     => $_GET['kw'] ?? '',
        'result' => $_GET['result'] ?? '',
        'time'   => $_GET['time'] ?? '',
        'page'   => $_GET['page'] ?? '',
    ];
    $q = array_merge($base, $overrides);
    $q = array_filter($q, function ($v) { return $v !== '' && $v !== null; });
    return http_build_query($q);
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- 标题 -->
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);">
                    <i class="fas fa-clipboard-list mr-2" style="color: var(--primary);"></i>操作日志
                </h1>
                <p style="color: var(--text-secondary);">后台每一次改动都会留痕</p>
                <div class="mt-3 text-xs leading-relaxed" style="color: var(--text-secondary); opacity:.85;">
                    <span class="inline-block mr-3">时间＝什么时候操作的</span>
                    <span class="inline-block mr-3">管理员＝谁操作的</span>
                    <span class="inline-block mr-3">操作＝做了什么</span><br>
                    <span class="inline-block mr-3">目标＝动的是哪一条数据</span>
                    <span class="inline-block mr-3">真实 IP＝访客的真实地址（走 CDN 时也能看到真身）</span>
                    <span class="inline-block">结果＝成功还是失败</span>
                </div>
            </div>
            <div class="flex gap-2">
                <a href="logs.php?<?php echo olog_qs(['export' => 'csv', 'page' => '']); ?>"
                   class="btn btn-secondary text-sm py-2 px-4">
                    <i class="fas fa-file-csv mr-1"></i> 导出 CSV
                </a>
                <a href="logs.php" class="btn btn-secondary text-sm py-2 px-4">
                    <i class="fas fa-redo mr-1"></i> 重置筛选
                </a>
            </div>
        </div>
    </div>

    <!-- 统计 -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <?php
        $cards = [
            ['总记录', $total_all,   '#3b82f6', 'fa-database'],
            ['今日操作', $today_count, '#8b5cf6', 'fa-calendar-day'],
            ['成功',    $ok_count,    '#10b981', 'fa-check-circle'],
            ['失败',    $fail_count,  '#ef4444', 'fa-times-circle'],
            ['独立 IP', $ip_count,    '#f59e0b', 'fa-network-wired'],
        ];
        foreach ($cards as $c): ?>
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

    <!-- 筛选 -->
    <div class="glass-card rounded-2xl p-6">
        <form method="get" action="logs.php" class="space-y-4">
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

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">管理员</label>
                    <select name="admin" class="form-input text-sm w-full">
                        <option value="">全部</option>
                        <?php foreach ($admins as $a): ?>
                        <option value="<?php echo htmlspecialchars($a); ?>" <?php echo $admin_f === $a ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($a); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">操作类型</label>
                    <select name="action" class="form-input text-sm w-full">
                        <option value="">全部</option>
                        <?php foreach ($actions as $a): ?>
                        <option value="<?php echo htmlspecialchars($a['action']); ?>" <?php echo $action_f === $a['action'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(function_exists('oplog_action_label') ? oplog_action_label($a['action']) : $a['action']); ?> (<?php echo $a['c']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">IP（真实/直连）</label>
                    <input type="text" name="ip" value="<?php echo htmlspecialchars($ip_f); ?>"
                           class="form-input text-sm w-full" placeholder="如 114.114.114.114">
                </div>
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">关键词</label>
                    <input type="text" name="kw" value="<?php echo htmlspecialchars($kw_f); ?>"
                           class="form-input text-sm w-full" placeholder="目标 / 参数 / 动作">
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary text-sm py-2 px-5">
                    <i class="fas fa-search mr-1"></i> 筛选
                </button>
                <a href="logs.php" class="btn btn-secondary text-sm py-2 px-4">清空条件</a>
                <span class="text-sm self-center" style="color: var(--text-secondary);">共 <?php echo $total; ?> 条</span>
            </div>
        </form>
    </div>

    <!-- 列表 -->
    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($logs)): ?>
            <div class="text-center py-16">
                <i class="fas fa-inbox text-5xl mb-4" style="color: var(--text-secondary); opacity: .35;"></i>
                <p style="color: var(--text-secondary);">暂无操作日志</p>
                <p class="text-xs mt-2" style="color: var(--text-secondary); opacity:.7;">
                    在后台做任意修改操作后会自动记录
                </p>
            </div>
        <?php else: ?>
            <!-- 桌面表格 -->
            <div class="hidden md:block overflow-x-auto">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>时间</th>
                            <th>管理员</th>
                            <th>操作</th>
                            <th>目标</th>
                            <th>真实 IP</th>
                            <th>页面</th>
                            <th>结果</th>
                            <th class="text-right">详情</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $i => $log): ?>
                        <tr>
                            <td class="whitespace-nowrap text-xs" style="color: var(--text-secondary);">
                                <?php echo htmlspecialchars($log['created_at']); ?>
                            </td>
                            <td>
                                <span class="badge badge-info">
                                    <i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($log['admin_name']); ?>
                                </span>
                            </td>
                            <td class="text-sm" title="原始记录：<?php echo htmlspecialchars($log['action']); ?>">
                                <?php echo htmlspecialchars(function_exists('oplog_action_label') ? oplog_action_label($log['action']) : $log['action']); ?>
                            </td>
                            <td class="text-xs font-mono" style="color: var(--text-secondary); max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                <?php echo htmlspecialchars($log['target'] ?: '-'); ?>
                            </td>
                            <td class="text-xs font-mono">
                                <?php echo htmlspecialchars($log['real_ip'] ?: $log['ip']); ?>
                                <?php if (!empty($log['cdn_name'])): ?>
                                    <span class="badge badge-warning ml-1" title="来源: <?php echo htmlspecialchars($log['ip_source']); ?>">
                                        <?php echo htmlspecialchars($log['cdn_name']); ?>
                                    </span>
                                <?php elseif (!empty($log['ip_source']) && $log['ip_source'] !== 'REMOTE_ADDR'): ?>
                                    <span class="badge badge-info ml-1"><?php echo htmlspecialchars($log['ip_source']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-xs" style="color: var(--text-secondary);">
                                <?php echo htmlspecialchars($log['page'] ?: '-'); ?>
                                <?php if (!empty($log['method'])): ?>
                                    <span class="text-[10px] opacity-60"><?php echo htmlspecialchars($log['method']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$log['result'] === 1): ?>
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>成功</span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>失败</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <button type="button" onclick="showDetail(<?php echo $i; ?>)"
                                        class="btn btn-secondary text-xs py-1 px-2">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- 移动端卡片 -->
            <div class="md:hidden divide-y" style="border-color: var(--border-color);">
                <?php foreach ($logs as $i => $log): ?>
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium truncate" style="color: var(--text-primary);">
                                <?php echo htmlspecialchars(function_exists('oplog_action_label') ? oplog_action_label($log['action']) : $log['action']); ?>
                            </p>
                            <p class="text-xs mt-0.5" style="color: var(--text-secondary);">
                                <?php echo htmlspecialchars($log['admin_name']); ?> ·
                                <?php echo htmlspecialchars($log['created_at']); ?>
                            </p>
                        </div>
                        <?php if ((int)$log['result'] === 1): ?>
                            <span class="badge badge-success flex-shrink-0">成功</span>
                        <?php else: ?>
                            <span class="badge badge-danger flex-shrink-0">失败</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs font-mono truncate" style="color: var(--text-secondary);">
                        IP: <?php echo htmlspecialchars($log['real_ip'] ?: $log['ip']); ?>
                        <?php echo $log['cdn_name'] ? ' · ' . htmlspecialchars($log['cdn_name']) : ''; ?>
                    </p>
                    <button type="button" onclick="showDetail(<?php echo $i; ?>)"
                            class="mt-2 text-xs" style="color: var(--primary);">查看详情 →</button>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- 分页 -->
            <?php if ($total_pages > 1): ?>
            <div class="px-6 py-4 flex items-center justify-between flex-wrap gap-3" style="border-top: 1px solid var(--border-color);">
                <p class="text-sm" style="color: var(--text-secondary);">
                    第 <?php echo $page; ?> / <?php echo $total_pages; ?> 页，共 <?php echo $total; ?> 条
                </p>
                <div class="flex items-center gap-1">
                    <?php if ($page > 1): ?>
                    <a href="logs.php?<?php echo olog_qs(['page' => $page - 1]); ?>" class="btn btn-secondary text-xs py-1.5 px-3">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    <?php
                    $start = max(1, $page - 3);
                    $end   = min($total_pages, $page + 3);
                    if ($start > 1) echo '<span class="px-2 text-xs" style="color:var(--text-secondary)">…</span>';
                    for ($i = $start; $i <= $end; $i++):
                        if ($i == $page): ?>
                        <span class="btn btn-primary text-xs py-1.5 px-3"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="logs.php?<?php echo olog_qs(['page' => $i]); ?>" class="btn btn-secondary text-xs py-1.5 px-3"><?php echo $i; ?></a>
                    <?php endif; endfor;
                    if ($end < $total_pages) echo '<span class="px-2 text-xs" style="color:var(--text-secondary)">…</span>';
                    ?>
                    <?php if ($page < $total_pages): ?>
                    <a href="logs.php?<?php echo olog_qs(['page' => $page + 1]); ?>" class="btn btn-secondary text-xs py-1.5 px-3">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- 详情弹窗 -->
<div id="detailModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" style="background: rgba(0,0,0,.5);">
    <div class="rounded-2xl w-full max-w-2xl max-h-[85vh] overflow-y-auto" style="background: var(--bg-primary);">
        <div class="flex items-center justify-between px-5 py-4 sticky top-0" style="border-bottom:1px solid var(--border-color); background: var(--bg-primary);">
            <h3 class="font-semibold" style="color: var(--text-primary);">操作详情</h3>
            <button onclick="closeDetail()" class="w-8 h-8 rounded-lg hover:bg-black/5" style="color: var(--text-secondary);">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="detailBody" class="p-5 space-y-3 text-sm"></div>
    </div>
</div>

<script>
var OLOGS = <?php echo json_encode(array_map(function ($l) {
    return [
        'time'     => $l['created_at'],
        'admin'    => $l['admin_name'],
        'action'   => $l['action'],
        'action_label' => function_exists('oplog_action_label') ? oplog_action_label($l['action']) : $l['action'],
        'target'   => $l['target'],
        'ip'       => $l['ip'],
        'real_ip'  => $l['real_ip'],
        'source'   => $l['ip_source'],
        'cdn'      => $l['cdn_name'],
        'page'     => $l['page'],
        'method'   => $l['method'],
        'result'   => (int)$l['result'],
        'err'      => $l['error_msg'],
        'detail'   => $l['detail'],
        'ua'       => $l['user_agent'],
    ];
}, $logs), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function esc(s) {
    return String(s == null ? '' : s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function row(label, value) {
    if (value == null || value === '') return '';
    return '<div class="flex gap-3"><span class="w-24 flex-shrink-0 text-xs" style="color:var(--text-secondary)">'
         + label + '</span><span class="flex-1 break-all font-mono text-xs" style="color:var(--text-primary)">'
         + esc(value) + '</span></div>';
}

function showDetail(i) {
    var d = OLOGS[i];
    if (!d) return;
    var html = '';
    html += row('时间', d.time);
    html += row('管理员', d.admin);
    html += row('操作', d.action_label + (d.action_label !== d.action ? '（原始记录：' + d.action + '）' : ''));
    html += row('目标', d.target);
    html += row('真实 IP', d.real_ip);
    html += row('直连 IP', d.ip);
    html += row('IP 来源', d.source + (d.cdn ? ' (' + d.cdn + ')' : ''));
    html += row('页面', d.page);
    html += row('方法', d.method);
    html += row('结果', d.result === 1 ? '成功' : '失败');
    if (d.err) html += row('错误', d.err);
    if (d.ua) html += row('User-Agent', d.ua);

    if (d.detail) {
        var pretty = d.detail;
        try { pretty = JSON.stringify(JSON.parse(d.detail), null, 2); } catch (e) {}
        html += '<div class="pt-2"><p class="text-xs mb-1" style="color:var(--text-secondary)">请求参数（已脱敏）</p>'
             + '<pre class="text-xs p-3 rounded-lg overflow-x-auto" style="background: var(--bg-secondary); color: var(--text-primary); max-height:320px">'
             + esc(pretty) + '</pre></div>';
    }
    document.getElementById('detailBody').innerHTML = html || '<p style="color:var(--text-secondary)">无</p>';
    var m = document.getElementById('detailModal');
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function closeDetail() {
    var m = document.getElementById('detailModal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}

document.getElementById('detailModal').addEventListener('click', function (e) {
    if (e.target === this) closeDetail();
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeDetail();
});
</script>

<?php include 'footer.php'; ?>
