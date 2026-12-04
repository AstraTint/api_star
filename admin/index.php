<?php
require_once 'function.php';
checkLogin(); // 登录验证

// 检查数据库连接
if (defined('DB_CONNECT_ERROR') && DB_CONNECT_ERROR) {
    $api_total = 0;
    $api_enable = 0;
    $link_total = 0;
    $call_total = 0;
    $call_today = 0;
    $call_chart = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} day"));
        $call_chart[] = [
            'date' => date('m-d', strtotime($date)),
            'count' => 0
        ];
    }
    $feedback_total = 0;
    $feedback_pending = 0;
    $user_total = 0;
    $recent_calls = [];
    $top_apis = [];
    $recent_feedback = [];
} else {
    // 统计数据
    $api_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS num FROM api_list"))['num'] ?? 0;
    $api_enable = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS num FROM api_list WHERE status IN (1, 3)"))['num'] ?? 0;
    $link_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS num FROM friend_links"))['num'] ?? 0;
    $user_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS num FROM user"))['num'] ?? 0;

    // 统计数据（不自动插入测试数据）
    $call_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(call_count) AS num FROM api_count"))['num'] ?? 0;
    $call_today = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(call_count) AS num FROM api_count WHERE call_date = CURDATE()"))['num'] ?? 0;

    // 最近7天调用数据
    $call_chart = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} day"));
        $count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(call_count) AS num FROM api_count WHERE call_date = '{$date}'"))['num'] ?? 0;
        $call_chart[] = [
            'date' => date('m-d', strtotime($date)),
            'count' => $count
        ];
    }

    // 最近API调用日志
    $recent_calls_result = mysqli_query($conn, "SELECT l.*, a.name as api_name FROM api_call_log l INNER JOIN api_list a ON l.api_id = a.id ORDER BY l.call_time DESC LIMIT 5");
    $recent_calls = [];
    while ($row = mysqli_fetch_assoc($recent_calls_result)) {
        $recent_calls[] = $row;
    }

    // Top APIs
    $top_apis_result = mysqli_query($conn, "SELECT a.id, a.name, SUM(c.call_count) as total_calls FROM api_count c INNER JOIN api_list a ON c.api_id = a.id WHERE a.id IS NOT NULL GROUP BY c.api_id ORDER BY total_calls DESC LIMIT 5");
    $top_apis = [];
    while ($row = mysqli_fetch_assoc($top_apis_result)) {
        $top_apis[] = $row;
    }

    // 反馈统计
    $feedback_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS num FROM feedback"))['num'] ?? 0;
    $feedback_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS num FROM feedback WHERE status = 0"))['num'] ?? 0;

    // 最近反馈
    $recent_feedback_result = mysqli_query($conn, "SELECT f.*, u.nickname as name, u.is_sponsor FROM feedback f LEFT JOIN user u ON f.qq = u.qq ORDER BY f.create_time DESC LIMIT 5");
    $recent_feedback = [];
    while ($row = mysqli_fetch_assoc($recent_feedback_result)) {
        $recent_feedback[] = $row;
    }

    // 最近用户登录动态（2026-12-04 改为读 user_login_log，含 IP / 结果 / 设备）
    $recent_logins = [];
    $__tbl = mysqli_query($conn, "SHOW TABLES LIKE 'user_login_log'");
    if ($__tbl && mysqli_num_rows($__tbl) > 0) {
        $__sql = "SELECT l.qq, l.nickname, l.real_ip, l.ip, l.ip_source, l.cdn_name,
                         l.user_agent, l.result, l.fail_reason, l.created_at,
                         u.nickname AS cur_nickname, u.avatar, u.status
                  FROM user_login_log l
                  LEFT JOIN user u ON u.qq = l.qq
                  ORDER BY l.id DESC LIMIT 8";
        $recent_logins_result = mysqli_query($conn, $__sql);
        while ($recent_logins_result && $row = mysqli_fetch_assoc($recent_logins_result)) {
            // 兼容旧模板字段
            $row['last_login_time'] = $row['created_at'];
            $row['last_login_ip']   = $row['real_ip'] ?: $row['ip'];
            $row['nickname']        = $row['cur_nickname'] ?: ($row['nickname'] ?: $row['qq']);
            $recent_logins[] = $row;
        }
    }
    // 表不存在或没有记录时，退回原来的 user 表快照
    if (empty($recent_logins)) {
        $recent_logins_result = mysqli_query($conn, "SELECT u.nickname, u.qq, u.last_login_time, u.last_login_ip FROM user u WHERE u.last_login_time IS NOT NULL ORDER BY u.last_login_time DESC LIMIT 8");
        while ($recent_logins_result && $row = mysqli_fetch_assoc($recent_logins_result)) {
            $row['result'] = 1;
            $recent_logins[] = $row;
        }
    }
}

// 服务器信息
$php_version = PHP_VERSION;
$server_software = $_SERVER['SERVER_SOFTWARE'] ?? '未知';
$os = PHP_OS_FAMILY;
$run_mode = php_sapi_name();
$memory_limit = ini_get('memory_limit');

// 计算趋势
function trendCalc($chart, $key) {
    if (count($chart) < 2) return ['direction' => 'flat', 'value' => 0, 'percent' => 0];
    $current = $chart[count($chart) - 1][$key] ?? 0;
    $prev = $chart[count($chart) - 2][$key] ?? 0;
    if ($prev == 0) return ['direction' => $current > 0 ? 'up' : 'flat', 'value' => $current, 'percent' => $current > 0 ? 100 : 0];
    $diff = $current - $prev;
    $percent = round(($diff / $prev) * 100);
    return [
        'direction' => $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'flat'),
        'value' => abs($diff),
        'percent' => abs($percent)
    ];
}

$call_trend = trendCalc($call_chart, 'count');
?>
<?php include 'header.php'; ?>

<style>
.stat-card {
    position: relative;
    overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    opacity: 0.04;
    transform: translate(30%, -30%);
}
.stat-card.api::before { background: var(--primary); }
.stat-card.calls::before { background: #10b981; }
.stat-card.users::before { background: #f59e0b; }
.stat-card.feedback::before { background: #ef4444; }

.sparkline {
    width: 80px;
    height: 32px;
}

.server-status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.chart-gradient-line {
    stroke-dasharray: 2000;
    stroke-dashoffset: 2000;
    animation: drawLine 1.5s ease forwards;
}
@keyframes drawLine {
    to { stroke-dashoffset: 0; }
}

.chart-area {
    opacity: 0;
    animation: fadeInArea 1s ease 0.5s forwards;
}
@keyframes fadeInArea {
    to { opacity: 1; }
}

.trend-up { color: #10b981; }
.trend-down { color: #ef4444; }
.trend-flat { color: var(--text-secondary); }
</style>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- Hero Section -->
    <div class="glass-card rounded-2xl p-6 lg:p-8 animate-fade-in">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold" style="color: var(--text-primary);">
                    欢迎回来，<?php echo $_SESSION['admin_username']; ?>
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    今天是 <?php echo date('Y年m月d日'); ?>，<?php echo ['日','一','二','三','四','五','六'][date('w')]; ?>曜日
                </p>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-right hidden sm:block">
                    <p class="text-2xl font-bold font-mono" id="clock" style="color: var(--primary);">--:--:--</p>
                    <p class="text-xs" style="color: var(--text-secondary);">实时时间</p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                    <i class="fas fa-clock text-xl" style="color: var(--primary);"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
        <!-- Total APIs -->
        <div class="glass-card glass-card-hover stat-card api rounded-xl p-5 animate-fade-in" style="animation-delay: 0.05s;">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium" style="color: var(--text-secondary);">接口总数</p>
                    <p class="text-3xl font-bold mt-1" style="color: var(--text-primary);"><?php echo number_format($api_total); ?></p>
                    <div class="flex items-center gap-1 mt-2 text-xs">
                        <span class="badge badge-success"><?php echo $api_enable; ?> 个启用</span>
                        <?php
                        $api_sponsor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS num FROM api_list WHERE status = 3"))['num'] ?? 0;
                        if ($api_sponsor > 0):
                        ?>
                        <span class="badge badge-purple"><?php echo $api_sponsor; ?> 个赞助专属</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(99,102,241,0.1);">
                    <i class="fas fa-th-list text-lg" style="color: var(--primary);"></i>
                </div>
            </div>
        </div>

        <!-- Total Calls -->
        <div class="glass-card glass-card-hover stat-card calls rounded-xl p-5 animate-fade-in" style="animation-delay: 0.1s;">
            <div class="flex items-start justify-between">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium" style="color: var(--text-secondary);">累计调用</p>
                    <p class="text-3xl font-bold mt-1" style="color: var(--text-primary);"><?php echo number_format($call_total); ?></p>
                    <div class="flex items-center gap-2 mt-2 text-xs">
                        <?php if ($call_trend['direction'] == 'up'): ?>
                        <span class="trend-up flex items-center gap-1"><i class="fas fa-arrow-up"></i> <?php echo $call_trend['percent']; ?>%</span>
                        <?php elseif ($call_trend['direction'] == 'down'): ?>
                        <span class="trend-down flex items-center gap-1"><i class="fas fa-arrow-down"></i> <?php echo $call_trend['percent']; ?>%</span>
                        <?php else: ?>
                        <span class="trend-flat flex items-center gap-1"><i class="fas fa-minus"></i> 0%</span>
                        <?php endif; ?>
                        <span style="color: var(--text-secondary);">较昨日</span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(16,185,129,0.1);">
                        <i class="fas fa-play-circle text-lg" style="color: #10b981;"></i>
                    </div>
                    <!-- Mini Sparkline SVG -->
                    <svg class="sparkline" viewBox="0 0 80 32" preserveAspectRatio="none">
                        <?php
                        $spark_values = array_column($call_chart, 'count');
                        $max_spark = max($spark_values ?: [1]);
                        $points_spark = [];
                        foreach ($spark_values as $i => $v) {
                            $x = ($i / (count($spark_values) - 1 ?: 1)) * 80;
                            $y = 32 - (($v / $max_spark) * 28) - 2;
                            $points_spark[] = "$x,$y";
                        }
                        $polyline = implode(' ', $points_spark);
                        ?>
                        <polyline fill="none" stroke="#10b981" stroke-width="2" points="<?php echo $polyline; ?>" opacity="0.6"/>
                        <polyline fill="none" stroke="#10b981" stroke-width="2" points="<?php echo $polyline; ?>" class="chart-gradient-line"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Active Users -->
        <div class="glass-card glass-card-hover stat-card users rounded-xl p-5 animate-fade-in" style="animation-delay: 0.15s;">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium" style="color: var(--text-secondary);">注册用户</p>
                    <p class="text-3xl font-bold mt-1" style="color: var(--text-primary);"><?php echo number_format($user_total); ?></p>
                    <div class="flex items-center gap-1 mt-2 text-xs">
                        <span class="badge badge-info">今日活跃</span>
                    </div>
                </div>
                <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(245,158,11,0.1);">
                    <i class="fas fa-users text-lg" style="color: #f59e0b;"></i>
                </div>
            </div>
        </div>

        <!-- Pending Feedback -->
        <div class="glass-card glass-card-hover stat-card feedback rounded-xl p-5 animate-fade-in" style="animation-delay: 0.2s;">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium" style="color: var(--text-secondary);">待处理反馈</p>
                    <p class="text-3xl font-bold mt-1" style="color: var(--text-primary);"><?php echo number_format($feedback_pending); ?></p>
                    <div class="flex items-center gap-1 mt-2 text-xs">
                        <span style="color: var(--text-secondary);">共 <?php echo $feedback_total; ?> 条反馈</span>
                    </div>
                </div>
                <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0" style="background: rgba(239,68,68,0.1);">
                    <i class="fas fa-comment-dots text-lg" style="color: #ef4444;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Chart + Side Info -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6">
        <!-- Chart -->
        <div class="lg:col-span-2 glass-card rounded-xl p-5 lg:p-6 animate-fade-in" style="animation-delay: 0.25s;">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                        <i class="fas fa-chart-line" style="color: var(--primary);"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold" style="color: var(--text-primary);">7日调用趋势</h2>
                        <p class="text-xs" style="color: var(--text-secondary);">最近一周的API调用量统计</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="badge badge-info">今日 <?php echo number_format($call_today); ?></span>
                </div>
            </div>
            <div class="relative h-64 lg:h-72">
                <canvas id="callChart" class="w-full h-full"></canvas>
            </div>
        </div>

        <!-- Server Status -->
        <div class="glass-card rounded-xl p-5 lg:p-6 animate-fade-in" style="animation-delay: 0.3s;">
            <div class="flex items-center gap-3 mb-5">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background: rgba(16,185,129,0.1);">
                    <i class="fas fa-server" style="color: #10b981;"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold" style="color: var(--text-primary);">服务器状态</h2>
                    <p class="text-xs" style="color: var(--text-secondary);">运行环境信息</p>
                </div>
            </div>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="flex items-center gap-3">
                        <div class="server-status-dot" style="background: #10b981;"></div>
                        <span class="text-sm" style="color: var(--text-secondary);">PHP 版本</span>
                    </div>
                    <span class="text-sm font-medium font-mono" style="color: var(--text-primary);"><?php echo $php_version; ?></span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="flex items-center gap-3">
                        <div class="server-status-dot" style="background: #3b82f6;"></div>
                        <span class="text-sm" style="color: var(--text-secondary);">服务器</span>
                    </div>
                    <span class="text-sm font-medium truncate max-w-[120px]" style="color: var(--text-primary);"><?php echo $server_software; ?></span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="flex items-center gap-3">
                        <div class="server-status-dot" style="background: #f59e0b;"></div>
                        <span class="text-sm" style="color: var(--text-secondary);">操作系统</span>
                    </div>
                    <span class="text-sm font-medium" style="color: var(--text-primary);"><?php echo $os; ?></span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="flex items-center gap-3">
                        <div class="server-status-dot" style="background: #8b5cf6;"></div>
                        <span class="text-sm" style="color: var(--text-secondary);">运行模式</span>
                    </div>
                    <span class="text-sm font-medium" style="color: var(--text-primary);"><?php echo $run_mode; ?></span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="flex items-center gap-3">
                        <div class="server-status-dot" style="background: #ec4899;"></div>
                        <span class="text-sm" style="color: var(--text-secondary);">内存限制</span>
                    </div>
                    <span class="text-sm font-medium" style="color: var(--text-primary);"><?php echo $memory_limit; ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row: Recent Activity + Top APIs + Recent Feedback -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6">
        <!-- Recent API Calls -->
        <div class="glass-card rounded-xl p-5 lg:p-6 animate-fade-in" style="animation-delay: 0.35s;">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background: var(--primary-light);">
                        <i class="fas fa-history text-sm" style="color: var(--primary);"></i>
                    </div>
                    <h3 class="font-semibold" style="color: var(--text-primary);">最近调用</h3>
                </div>
                <a href="api_call_log.php" class="text-xs hover:underline" style="color: var(--primary);">查看全部</a>
            </div>
            <?php if (empty($recent_calls)): ?>
            <div class="text-center py-8">
                <i class="fas fa-inbox text-3xl mb-2" style="color: var(--text-secondary); opacity: 0.5;"></i>
                <p class="text-sm" style="color: var(--text-secondary);">暂无调用记录</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recent_calls as $call): ?>
                <div class="flex items-center justify-between p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="min-w-0">
                        <p class="text-sm font-medium truncate" style="color: var(--text-primary);"><?php echo htmlspecialchars($call['api_name'] ?? '未知接口'); ?></p>
                        <p class="text-xs font-mono truncate" style="color: var(--text-secondary);"><?php echo $call['ip']; ?></p>
                    </div>
                    <span class="text-xs flex-shrink-0 ml-2" style="color: var(--text-secondary);"><?php echo date('m-d H:i', strtotime($call['call_time'])); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Top APIs -->
        <div class="glass-card rounded-xl p-5 lg:p-6 animate-fade-in" style="animation-delay: 0.4s;">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background: rgba(245,158,11,0.1);">
                        <i class="fas fa-trophy text-sm" style="color: #f59e0b;"></i>
                    </div>
                    <h3 class="font-semibold" style="color: var(--text-primary);">热门接口</h3>
                </div>
                <a href="api_manage.php" class="text-xs hover:underline" style="color: var(--primary);">管理</a>
            </div>
            <?php if (empty($top_apis)): ?>
            <div class="text-center py-8">
                <i class="fas fa-inbox text-3xl mb-2" style="color: var(--text-secondary); opacity: 0.5;"></i>
                <p class="text-sm" style="color: var(--text-secondary);">暂无统计数据</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($top_apis as $index => $api): ?>
                <div class="flex items-center gap-3 p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
                         style="background: <?php echo $index < 3 ? 'var(--primary)' : 'var(--bg-primary)'; ?>;
                                color: <?php echo $index < 3 ? '#fff' : 'var(--text-secondary)'; ?>;">
                        <?php echo $index + 1; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium truncate" style="color: var(--text-primary);"><?php echo htmlspecialchars($api['name'] ?? '未知接口'); ?></p>
                    </div>
                    <span class="text-xs font-mono flex-shrink-0" style="color: var(--primary);"><?php echo number_format($api['total_calls'] ?? 0); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Feedback -->
        <div class="glass-card rounded-xl p-5 lg:p-6 animate-fade-in" style="animation-delay: 0.45s;">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background: rgba(239,68,68,0.1);">
                        <i class="fas fa-comment-dots text-sm" style="color: #ef4444;"></i>
                    </div>
                    <h3 class="font-semibold" style="color: var(--text-primary);">最新反馈</h3>
                </div>
                <a href="feedback_manage.php" class="text-xs hover:underline" style="color: var(--primary);">查看全部</a>
            </div>
            <?php if (empty($recent_feedback)): ?>
            <div class="text-center py-8">
                <i class="fas fa-inbox text-3xl mb-2" style="color: var(--text-secondary); opacity: 0.5;"></i>
                <p class="text-sm" style="color: var(--text-secondary);">暂无反馈</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recent_feedback as $fb): ?>
                <div class="p-3 rounded-lg" style="background: var(--bg-secondary);">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm font-medium" style="color: var(--text-primary);"><?php echo htmlspecialchars($fb['name'] ?? '匿名用户'); ?></span>
                        <?php if (!empty($fb['is_sponsor'])): ?>
                        <span style="display:inline-flex;align-items:center;gap:3px;font-size:10px;padding:1px 6px;border-radius:8px;font-weight:500;background:linear-gradient(135deg,rgba(245,158,11,0.15),rgba(217,119,6,0.1));color:#d97706;margin-left:6px;">
                            <i class="fas fa-crown" style="font-size:8px;"></i>赞助
                        </span>
                        <?php endif; ?>
                        <?php if ($fb['status'] == 0): ?>
                        <span class="badge badge-warning">待处理</span>
                        <?php else: ?>
                        <span class="badge badge-success">已处理</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs truncate" style="color: var(--text-secondary);"><?php echo htmlspecialchars($fb['content'] ?? ''); ?></p>
                    <p class="text-xs mt-1" style="color: var(--text-secondary); opacity: 0.7;"><?php echo date('m-d H:i', strtotime($fb['create_time'])); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 用户登录监控 -->
    <div class="glass-card rounded-xl p-5 lg:p-6 animate-fade-in" style="animation-delay: 0.5s;">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background: rgba(16,185,129,0.1);">
                    <i class="fas fa-user-shield text-sm" style="color: #10b981;"></i>
                </div>
                <h3 class="font-semibold" style="color: var(--text-primary);">用户登录动态</h3>
            </div>
            <span class="text-xs" style="color: var(--text-secondary);">实时监控</span>
        </div>
        <?php if (empty($recent_logins)): ?>
        <div class="text-center py-6">
            <i class="fas fa-inbox text-3xl mb-2" style="color: var(--text-secondary); opacity: 0.5;"></i>
            <p class="text-sm" style="color: var(--text-secondary);">暂无登录记录</p>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <?php foreach ($recent_logins as $login):
                $ok    = ((int)($login['result'] ?? 1)) === 1;
                $nick  = $login['nickname'] ?? ($login['qq'] ?? '未知用户');
                $ip    = $login['last_login_ip'] ?? '';
                $sts   = (int)($login['status'] ?? 1);
                $ts    = !empty($login['last_login_time']) ? strtotime($login['last_login_time']) : 0;
                // 相对时间
                if ($ts > 0) {
                    $diff = time() - $ts;
                    if ($diff < 60)          $rel = '刚刚';
                    elseif ($diff < 3600)    $rel = floor($diff / 60) . ' 分钟前';
                    elseif ($diff < 86400)   $rel = floor($diff / 3600) . ' 小时前';
                    elseif ($diff < 2592000) $rel = floor($diff / 86400) . ' 天前';
                    else                     $rel = date('Y-m-d', $ts);
                } else {
                    $rel = '-';
                }
            ?>
            <div class="p-3 rounded-xl" style="background: var(--bg-secondary);">
                <div class="flex items-start gap-2.5">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                         style="background: <?php echo $ok ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)'; ?>;">
                        <i class="fas <?php echo $ok ? 'fa-sign-in-alt' : 'fa-user-slash'; ?> text-xs"
                           style="color: <?php echo $ok ? '#10b981' : '#ef4444'; ?>;"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5">
                            <p class="text-sm font-medium truncate" style="color: var(--text-primary);">
                                <?php echo htmlspecialchars($nick); ?>
                            </p>
                            <?php if ($sts !== 1): ?>
                                <span class="badge badge-danger" style="font-size:10px;">封禁</span>
                            <?php elseif ($ok): ?>
                                <span class="badge badge-success" style="font-size:10px;">成功</span>
                            <?php else: ?>
                                <span class="badge badge-danger" style="font-size:10px;">失败</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($login['qq'])): ?>
                        <p class="text-[11px] truncate" style="color: var(--text-secondary);">
                            QQ <?php echo htmlspecialchars($login['qq']); ?>
                        </p>
                        <?php endif; ?>
                        <p class="text-[11px] font-mono truncate" style="color: var(--text-secondary);" title="<?php echo htmlspecialchars($ip); ?>">
                            <i class="fas fa-location-dot mr-0.5" style="opacity:.5"></i><?php echo htmlspecialchars($ip ?: '未知IP'); ?>
                            <?php if (!empty($login['cdn_name'])): ?>
                                <span class="opacity-60">· <?php echo htmlspecialchars($login['cdn_name']); ?></span>
                            <?php endif; ?>
                        </p>
                        <p class="text-[11px] mt-0.5" style="color: var(--text-secondary); opacity:.75;"
                           title="<?php echo htmlspecialchars((string)($login['last_login_time'] ?? '')); ?>">
                            <?php echo $rel; ?>
                            <?php if (!$ok && !empty($login['fail_reason'])): ?>
                                · <?php echo htmlspecialchars($login['fail_reason']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-3 text-right">
            <a href="login_activity.php" class="text-xs" style="color: var(--primary);">
                查看全部登录动态 <i class="fas fa-arrow-right ml-0.5"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Clock
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    const el = document.getElementById('clock');
    if (el) el.textContent = h + ':' + m + ':' + s;
}
setInterval(updateClock, 1000);
updateClock();

// Chart
const chartData = {
    labels: <?php echo json_encode(array_column($call_chart, 'date')); ?>,
    values: <?php echo json_encode(array_column($call_chart, 'count')); ?>
};

const canvas = document.getElementById('callChart');
if (canvas) {
    const ctx = canvas.getContext('2d');
    let points = [];
    let animationProgress = 0;
    const animationDuration = 1200;
    let animationId = null;

    // 固定日间配色（后台不再支持深色模式）
    function getColors() {
        return {
            primary: '#6366f1',
            primaryLight: 'rgba(99,102,241,0.15)',
            grid: 'rgba(0,0,0,0.05)',
            text: '#64748b',
            textDark: '#334155',
        };
    }

    function resizeCanvas() {
        const rect = canvas.parentElement.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        canvas.width = rect.width * dpr;
        canvas.height = rect.height * dpr;
        ctx.scale(dpr, dpr);
        canvas.style.width = rect.width + 'px';
        canvas.style.height = rect.height + 'px';
        animationProgress = 0;
        if (animationId) cancelAnimationFrame(animationId);
        animateChart();
    }

    function drawChart(progress = 1) {
        const colors = getColors();
        const { labels, values } = chartData;
        const maxValue = Math.max(...values, 1);
        const width = canvas.width / (window.devicePixelRatio || 1);
        const height = canvas.height / (window.devicePixelRatio || 1);
        const isMobile = width < 480;
        const padding = isMobile ? 24 : 40;
        const chartWidth = width - 2 * padding;
        const chartHeight = height - 2 * padding;
        const stepX = chartWidth / (labels.length - 1 || 1);
        const stepY = chartHeight / maxValue;

        ctx.clearRect(0, 0, width, height);

        // Grid
        ctx.strokeStyle = colors.grid;
        ctx.lineWidth = 1;
        ctx.setLineDash([4, 4]);
        for (let i = 0; i <= 4; i++) {
            const y = padding + (chartHeight / 4) * i;
            ctx.beginPath();
            ctx.moveTo(padding, y);
            ctx.lineTo(width - padding, y);
            ctx.stroke();
        }
        ctx.setLineDash([]);

        // Points
        points = values.map((val, i) => ({
            x: padding + i * stepX,
            y: height - padding - val * stepY * progress,
            value: val
        }));

        // Fill area
        if (points.length > 1) {
            const gradient = ctx.createLinearGradient(0, padding, 0, height - padding);
            gradient.addColorStop(0, colors.primaryLight);
            gradient.addColorStop(1, 'rgba(99,102,241,0.01)');
            ctx.fillStyle = gradient;
            ctx.beginPath();
            ctx.moveTo(points[0].x, height - padding);
            points.forEach(p => ctx.lineTo(p.x, p.y));
            ctx.lineTo(points[points.length - 1].x, height - padding);
            ctx.closePath();
            ctx.fill();
        }

        // Line
        ctx.strokeStyle = colors.primary;
        ctx.lineWidth = isMobile ? 2 : 3;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        if (points.length > 1) {
            ctx.beginPath();
            ctx.moveTo(points[0].x, points[0].y);
            for (let i = 1; i < points.length; i++) {
                const prev = points[i - 1];
                const curr = points[i];
                const cp1x = prev.x + (curr.x - prev.x) * 0.4;
                const cp1y = prev.y;
                const cp2x = prev.x + (curr.x - prev.x) * 0.6;
                const cp2y = curr.y;
                ctx.bezierCurveTo(cp1x, cp1y, cp2x, cp2y, curr.x, curr.y);
            }
            ctx.stroke();
        }

        // Points
        const r = isMobile ? 4 : 5;
        points.forEach((p, i) => {
            ctx.beginPath();
            ctx.arc(p.x, p.y, r + 2, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(99,102,241,0.15)';
            ctx.fill();
            ctx.beginPath();
            ctx.arc(p.x, p.y, r, 0, Math.PI * 2);
            ctx.fillStyle = colors.primary;
            ctx.fill();
            ctx.beginPath();
            ctx.arc(p.x, p.y, r - 2, 0, Math.PI * 2);
            ctx.fillStyle = '#ffffff';   // 固定日间配色
            ctx.fill();
        });

        // Labels X
        ctx.fillStyle = colors.text;
        ctx.font = (isMobile ? '11px' : '12px') + " Inter, sans-serif";
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        labels.forEach((label, i) => {
            const x = padding + i * stepX;
            ctx.fillText(label, x, height - padding + (isMobile ? 10 : 16));
        });

        // Labels Y
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        for (let i = 0; i <= 4; i++) {
            const val = Math.round((maxValue / 4) * i);
            const y = height - padding - (chartHeight / 4) * i;
            ctx.fillText(String(val), padding - (isMobile ? 6 : 10), y);
        }
    }

    function animateChart() {
        animationProgress += 16 / animationDuration;
        if (animationProgress > 1) animationProgress = 1;
        drawChart(animationProgress);
        if (animationProgress < 1) {
            animationId = requestAnimationFrame(animateChart);
        }
    }

    // Tooltip interaction
    let hoveredPoint = null;
    canvas.addEventListener('mousemove', (e) => {
        const rect = canvas.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        const mouseX = (e.clientX - rect.left) * dpr;
        const mouseY = (e.clientY - rect.top) * dpr;
        let newHover = null;
        points.forEach((p, i) => {
            const dist = Math.sqrt(Math.pow(mouseX - p.x, 2) + Math.pow(mouseY - p.y, 2));
            if (dist <= 20) newHover = { index: i, point: p, data: { date: chartData.labels[i], value: chartData.values[i] } };
        });
        if (JSON.stringify(newHover) !== JSON.stringify(hoveredPoint)) {
            hoveredPoint = newHover;
            drawChart(1);
            if (hoveredPoint) drawTooltip(hoveredPoint.point, hoveredPoint.data);
        }
    });
    canvas.addEventListener('mouseleave', () => { hoveredPoint = null; drawChart(1); });

    function drawTooltip(point, data) {
        if (!point) return;
        const colors = getColors();
        const tw = 130;
        const th = 60;
        const pad = 12;
        let tx = point.x - tw / 2;
        let ty = point.y - th - 18;
        const w = canvas.width / (window.devicePixelRatio || 1);
        if (tx < 10) tx = 10;
        if (tx + tw > w - 10) tx = w - tw - 10;
        if (ty < 10) ty = point.y + 18;

        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.2)';
        ctx.shadowBlur = 16;
        ctx.shadowOffsetY = 4;
        ctx.fillStyle = 'rgba(255,255,255,0.95)';   // 固定日间配色
        ctx.strokeStyle = colors.primary;
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.roundRect(tx, ty, tw, th, 8);
        ctx.fill();
        ctx.stroke();
        ctx.shadowColor = 'transparent';

        ctx.fillStyle = colors.textDark;
        ctx.font = '500 12px Inter, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        ctx.fillText(data.date, tx + tw / 2, ty + pad);

        ctx.fillStyle = colors.primary;
        ctx.font = '700 16px Inter, sans-serif';
        ctx.fillText(String(data.value), tx + tw / 2, ty + pad + 22);

        ctx.fillStyle = colors.text;
        ctx.font = '400 10px Inter, sans-serif';
        ctx.fillText('调用量', tx + tw / 2, ty + pad + 42);
        ctx.restore();
    }

    window.addEventListener('resize', resizeCanvas);
    resizeCanvas();
}
</script>

<?php include 'footer.php'; ?>
