<?php
require_once 'function.php';
checkLogin();

$page = intval($_GET['page'] ?? 1);
$limit = 20;
$action_filter = trim($_GET['action'] ?? '');
$admin_filter = trim($_GET['admin'] ?? '');
$time_filter = trim($_GET['time'] ?? '');

$time_where = '';
if ($time_filter == 'today') {
    $time_where = " AND DATE(created_at) = CURDATE()";
} elseif ($time_filter == 'week') {
    $time_where = " AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($time_filter == 'month') {
    $time_where = " AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())";
}

$total = getAdminLogsCount($action_filter, $admin_filter, $time_where);
$logs = getAdminLogs($page, $limit, $action_filter, $admin_filter, $time_where);
$total_pages = max(1, ceil($total / $limit));

$today_count = getAdminLogsCount('', '', " AND DATE(created_at) = CURDATE()");
$success_count = getAdminLogsCount($action_filter, $admin_filter, " AND result = 1" . $time_where);
$fail_count = getAdminLogsCount($action_filter, $admin_filter, " AND result = 0" . $time_where);
$success_rate = $total > 0 ? min(100, round(($success_count / $total) * 100, 1)) : 0;

$action_types = [
    'login' => '登录',
    'logout' => '退出',
    'add' => '添加',
    'edit' => '编辑',
    'delete' => '删除',
    'update' => '更新',
    'query' => '查询',
    'export' => '导出',
    'config' => '配置',
    'test' => '测试'
];
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);">操作日志</h1>
                <p style="color: var(--text-secondary);">记录管理员的所有操作行为</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="glass-card rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">今日操作</p>
                    <p class="text-2xl font-bold mt-1" style="color: var(--text-primary);"><?php echo $today_count; ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(59,130,246,0.15);">
                    <i class="fas fa-calendar-day text-xl" style="color: #3b82f6;"></i>
                </div>
            </div>
        </div>
        <div class="glass-card rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">成功操作</p>
                    <p class="text-2xl font-bold mt-1" style="color: #10b981;"><?php echo $success_count; ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(16,185,129,0.15);">
                    <i class="fas fa-check-circle text-xl" style="color: #10b981;"></i>
                </div>
            </div>
        </div>
        <div class="glass-card rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">失败操作</p>
                    <p class="text-2xl font-bold mt-1" style="color: #ef4444;"><?php echo $fail_count; ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(239,68,68,0.15);">
                    <i class="fas fa-times-circle text-xl" style="color: #ef4444;"></i>
                </div>
            </div>
        </div>
        <div class="glass-card rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">成功率</p>
                    <p class="text-2xl font-bold mt-1" style="color: #3b82f6;"><?php echo $success_rate; ?>%</p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(59,130,246,0.15);">
                    <i class="fas fa-chart-line text-xl" style="color: #3b82f6;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="glass-card rounded-2xl p-6">
        <form method="get" action="logs.php" class="space-y-4">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-sm font-medium" style="color: var(--text-primary);">时间范围:</span>
                <div class="flex gap-2">
                    <button type="submit" name="time" value="today"
                            class="btn <?php echo $time_filter == 'today' ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
                        今日
                    </button>
                    <button type="submit" name="time" value="week"
                            class="btn <?php echo $time_filter == 'week' ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
                        本周
                    </button>
                    <button type="submit" name="time" value="month"
                            class="btn <?php echo $time_filter == 'month' ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
                        本月
                    </button>
                    <button type="submit" name="time" value=""
                            class="btn <?php echo empty($time_filter) ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
                        全部
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap gap-4">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">操作类型</label>
                    <select name="action" class="form-input">
                        <option value="">全部</option>
                        <?php foreach ($action_types as $key => $name): ?>
                            <option value="<?php echo htmlspecialchars($key); ?>" <?php echo $action_filter == $key ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">管理员</label>
                    <input type="text" name="admin" value="<?php echo htmlspecialchars($admin_filter); ?>" placeholder="请输入管理员名称" class="form-input">
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search mr-1"></i> 筛选
                    </button>
                    <a href="logs.php" class="btn btn-secondary">
                        <i class="fas fa-undo mr-1"></i> 重置
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($logs)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-inbox text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无操作日志</p>
            </div>
        <?php else: ?>
            <div class="hidden md:block overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><div class="flex items-center"><i class="fas fa-list-ol mr-2" style="color: var(--primary);"></i>ID</div></th>
                            <th><div class="flex items-center"><i class="fas fa-user mr-2" style="color: var(--primary);"></i>管理员</div></th>
                            <th><div class="flex items-center"><i class="fas fa-tag mr-2" style="color: var(--primary);"></i>操作类型</div></th>
                            <th><div class="flex items-center"><i class="fas fa-bullseye mr-2" style="color: var(--primary);"></i>操作目标</div></th>
                            <th><div class="flex items-center"><i class="fas fa-globe mr-2" style="color: var(--primary);"></i>IP地址</div></th>
                            <th><div class="flex items-center"><i class="fas fa-info-circle mr-2" style="color: var(--primary);"></i>结果</div></th>
                            <th><div class="flex items-center"><i class="fas fa-clock mr-2" style="color: var(--primary);"></i>时间</div></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="whitespace-nowrap font-medium"><?php echo $log['id']; ?></td>
                                <td class="whitespace-nowrap">
                                    <span class="badge badge-info"><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($log['admin_name']); ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-success">
                                        <?php echo htmlspecialchars($action_types[$log['action']] ?? $log['action']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($log['target'])): ?>
                                        <span style="color: var(--text-primary); font-size: 13px;"><?php echo htmlspecialchars($log['target']); ?></span>
                                    <?php else: ?>
                                        <span style="color: var(--text-secondary); opacity: 0.5; font-size: 13px;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="font-mono text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars($log['ip']); ?></span>
                                </td>
                                <td>
                                    <?php if ($log['result'] == 1): ?>
                                        <span class="badge badge-success"><i class="fas fa-check mr-1"></i>成功</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>失败</span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center">
                                        <i class="far fa-clock mr-2" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                        <span style="color: var(--text-secondary); font-size: 13px;"><?php echo $log['created_at']; ?></span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y" style="border-color: var(--border-color);">
                <?php foreach ($logs as $log): ?>
                <div class="p-4">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex items-center gap-2">
                            <span class="badge badge-info"><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($log['admin_name']); ?></span>
                            <span class="badge badge-success">
                                <?php echo htmlspecialchars($action_types[$log['action']] ?? $log['action']); ?>
                            </span>
                        </div>
                        <?php if ($log['result'] == 1): ?>
                            <span class="badge badge-success"><i class="fas fa-check mr-1"></i>成功</span>
                        <?php else: ?>
                            <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>失败</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($log['target'])): ?>
                    <div class="mb-2">
                        <p class="text-xs mb-1" style="color: var(--text-secondary);">操作目标</p>
                        <p class="text-sm" style="color: var(--text-primary);"><?php echo htmlspecialchars($log['target']); ?></p>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between items-center">
                        <span class="font-mono text-xs" style="color: var(--text-secondary);"><?php echo htmlspecialchars($log['ip']); ?></span>
                        <span class="text-xs" style="color: var(--text-secondary);"><?php echo $log['created_at']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($total > $limit): ?>
            <div class="px-6 py-4 flex items-center justify-between" style="border-top: 1px solid var(--border-color);">
                <p class="text-sm" style="color: var(--text-secondary);">共 <?php echo $total; ?> 条记录</p>
                <div class="flex items-center gap-2">
                    <?php if ($page > 1): ?>
                        <a href="logs.php?page=<?php echo $page - 1; ?>&action=<?php echo urlencode($action_filter); ?>&admin=<?php echo urlencode($admin_filter); ?>&time=<?php echo urlencode($time_filter); ?>"
                           class="btn btn-secondary text-xs py-1.5 px-3">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="btn btn-primary text-xs py-1.5 px-3"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="logs.php?page=<?php echo $i; ?>&action=<?php echo urlencode($action_filter); ?>&admin=<?php echo urlencode($admin_filter); ?>&time=<?php echo urlencode($time_filter); ?>"
                               class="btn btn-secondary text-xs py-1.5 px-3">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                        <a href="logs.php?page=<?php echo $page + 1; ?>&action=<?php echo urlencode($action_filter); ?>&admin=<?php echo urlencode($admin_filter); ?>&time=<?php echo urlencode($time_filter); ?>"
                           class="btn btn-secondary text-xs py-1.5 px-3">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
