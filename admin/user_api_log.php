<?php
/**
 * 后台 - 查看指定用户的API调用记录
 * 从 user_manage.php 的"调用记录"按钮跳转，通过 ?user_id= 和 ?qq= 传递用户信息
 */
define('IN_ADMIN', true);
require_once dirname(__FILE__) . '/../function.php';
require_once dirname(__FILE__) . '/../functions.php';

// 管理员验证
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = intval($_GET['user_id'] ?? 0);
$qq = trim($_GET['qq'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$pagesize = 20;
$offset = ($page - 1) * $pagesize;

// 如果没有传 user_id，尝试通过 qq 查
if ($user_id <= 0 && !empty($qq)) {
    $stmt = mysqli_prepare($conn, "SELECT id, nickname FROM user WHERE qq = ?");
    mysqli_stmt_bind_param($stmt, 's', $qq);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $user_id = intval($row['id']);
    }
    mysqli_stmt_close($stmt);
}

if ($user_id <= 0) {
    header('Location: user_manage.php');
    exit;
}

// 获取用户信息
$user_stmt = mysqli_prepare($conn, "SELECT id, qq, nickname, email, sponsor_amount, status, create_time FROM user WHERE id = ?");
mysqli_stmt_bind_param($user_stmt, 'i', $user_id);
mysqli_stmt_execute($user_stmt);
$user_res = mysqli_stmt_get_result($user_stmt);
$user_info = mysqli_fetch_assoc($user_res);
mysqli_stmt_close($user_stmt);

if (!$user_info) {
    header('Location: user_manage.php');
    exit;
}

$user_display = htmlspecialchars(!empty($user_info['nickname']) ? $user_info['nickname'] : $user_info['qq']);

// 搜索条件
$search = trim($_GET['search'] ?? '');
$date_filter = trim($_GET['date'] ?? '');

// 构建查询条件
$where = "cl.user_id = ?";
$params = [$user_id];
$types = 'i';

if (!empty($search)) {
    $where .= " AND al.name LIKE ?";
    $params[] = '%' . $search . '%';
    $types .= 's';
}
if (!empty($date_filter)) {
    $where .= " AND DATE(cl.call_time) = ?";
    $params[] = $date_filter;
    $types .= 's';
}

// 统计
$today = date('Y-m-d');
$month_start = date('Y-m-01');

// 今日调用
$stmt_today = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM api_call_log cl WHERE cl.user_id = ? AND DATE(cl.call_time) = ?");
mysqli_stmt_bind_param($stmt_today, 'is', $user_id, $today);
mysqli_stmt_execute($stmt_today);
$today_count = intval(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_today))['cnt']);
mysqli_stmt_close($stmt_today);

// 本月调用
$stmt_month = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM api_call_log cl WHERE cl.user_id = ? AND cl.call_time >= ?");
mysqli_stmt_bind_param($stmt_month, 'is', $user_id, $month_start);
mysqli_stmt_execute($stmt_month);
$month_count = intval(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_month))['cnt']);
mysqli_stmt_close($stmt_month);

// 累计调用
$stmt_total = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM api_call_log cl WHERE cl.user_id = ?");
mysqli_stmt_bind_param($stmt_total, 'i', $user_id);
mysqli_stmt_execute($stmt_total);
$total_count = intval(mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_total))['cnt']);
mysqli_stmt_close($stmt_total);

// 总数查询（带筛选）
$count_sql = "SELECT COUNT(*) as total FROM api_call_log cl LEFT JOIN api_list al ON cl.api_id = al.id WHERE $where";
$count_stmt = mysqli_prepare($conn, $count_sql);
$bind_names = [];
foreach ($params as $k => $v) {
    $bind_names[] = $types[$k];
}
// 动态绑定
foreach ($params as $k => $v) {
    ${'bv_' . $k} = $v;
}
for ($i = 0; $i < count($params); $i++) {
    mysqli_stmt_bind_param($count_stmt, substr($types, $i, 1), ${'bv_' . $i});
}
// 简化：直接用 eval-free 的方式
$ref = new ReflectionMethod('mysqli_stmt', 'bind_param');
$bind_params = [$count_stmt, $types];
foreach ($params as $k => $v) {
    $bind_params[] = &$params[$k];
}
$ref->invokeArgs($count_stmt, $bind_params);
mysqli_stmt_execute($count_stmt);
$filtered_total = intval(mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt))['total']);
mysqli_stmt_close($count_stmt);

// 列表查询
$list_sql = "SELECT cl.*, al.name as api_name FROM api_call_log cl LEFT JOIN api_list al ON cl.api_id = al.id WHERE $where ORDER BY cl.id DESC LIMIT $offset, $pagesize";
$list_stmt = mysqli_prepare($conn, $list_sql);
$ref2 = new ReflectionMethod('mysqli_stmt', 'bind_param');
$bind_params2 = [$list_stmt, $types];
foreach ($params as $k => $v) {
    $bind_params2[] = &$params[$k];
}
$ref2->invokeArgs($list_stmt, $bind_params2);
mysqli_stmt_execute($list_stmt);
$list = [];
while ($row = mysqli_fetch_assoc($list_stmt)) {
    $ak = $row['apikey'] ?? '';
    if (strlen($ak) >= 12) {
        $row['apikey_masked'] = substr($ak, 0, 8) . '...' . substr($ak, -4);
    } elseif (strlen($ak) > 4) {
        $row['apikey_masked'] = substr($ak, 0, 4) . '...';
    } else {
        $row['apikey_masked'] = $ak ? '****' : '-';
    }
    $row['api_name_display'] = !empty($row['api_name']) ? htmlspecialchars($row['api_name']) : '未知接口';
    $list[] = $row;
}
mysqli_stmt_close($list_stmt);

$total_pages = ceil($filtered_total / $pagesize);

// 构建分页URL参数
$page_params = http_build_query(array_filter([
    'user_id' => $user_id,
    'qq' => $qq,
    'search' => $search,
    'date' => $date_filter
]));
?>
<!DOCTYPE html>
<html lang="zh-CN" style="color-scheme: light;">
<head>
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f8fafc">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户调用记录 - <?php echo $user_display; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #0f172a;
            --bg-card: rgba(30, 41, 59, 0.8);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --primary: #6366f1;
            --primary-hover: #818cf8;
            --border-color: rgba(148, 163, 184, 0.15);
            --hover-bg: rgba(99, 102, 241, 0.08);
            --success: #10b981;
            --danger: #ef4444;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg-page); color: var(--text-primary); min-height: 100vh; }
        .glass-card { background: var(--bg-card); backdrop-filter: blur(20px); border: 1px solid var(--border-color); border-radius: 1rem; }
        .form-input { width: 100%; padding: 0.625rem 0.875rem; border-radius: 0.75rem; border: 1px solid var(--border-color); background: rgba(15, 23, 42, 0.6); color: var(--text-primary); font-size: 0.875rem; outline: none; transition: border-color 0.2s; }
        .form-input:focus { border-color: var(--primary); }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.5rem 1rem; border-radius: 0.75rem; font-size: 0.8125rem; font-weight: 500; cursor: pointer; border: none; transition: all 0.2s; text-decoration: none; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), #4f46e5); color: white; box-shadow: 0 2px 10px rgba(99, 102, 241, 0.3); }
        .btn-primary:hover { box-shadow: 0 4px 15px rgba(99, 102, 241, 0.5); transform: translateY(-1px); }
        .btn-secondary { background: rgba(148, 163, 184, 0.1); color: var(--text-secondary); border: 1px solid var(--border-color); }
        .btn-secondary:hover { background: rgba(148, 163, 184, 0.2); color: var(--text-primary); }
        table { width: 100%; border-collapse: collapse; }
        th { padding: 0.75rem 1rem; text-align: left; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-secondary); border-bottom: 1px solid var(--border-color); }
        td { padding: 0.75rem 1rem; font-size: 0.8125rem; border-bottom: 1px solid var(--border-color); }
        tr:hover td { background: var(--hover-bg); }
        .stat-card { padding: 1.25rem; border-radius: 1rem; background: var(--bg-card); border: 1px solid var(--border-color); }
        .stat-value { font-size: 1.75rem; font-weight: 700; background: linear-gradient(135deg, var(--primary), #818cf8); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .page-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 2rem; height: 2rem; padding: 0 0.5rem; border-radius: 0.5rem; font-size: 0.75rem; cursor: pointer; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-secondary); transition: all 0.2s; text-decoration: none; }
        .page-btn:hover, .page-btn.active { background: var(--primary); color: white; border-color: var(--primary); }
        .page-btn.disabled { opacity: 0.4; pointer-events: none; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--text-secondary); }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; opacity: 0.3; }
        @media (max-width: 768px) {
            .pc-table { display: none; }
            .mobile-cards { display: block !important; }
            td, th { padding: 0.5rem 0.75rem; font-size: 0.75rem; }
        }
        @media (min-width: 769px) {
            .mobile-cards { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="max-w-6xl mx-auto p-4 md:p-6">
        <!-- 顶部导航 -->
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                <a href="user_manage.php" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i>返回</a>
                <div>
                    <h1 class="text-lg font-semibold">用户调用记录</h1>
                    <p class="text-xs" style="color:var(--text-secondary);"><?php echo $user_display; ?> (QQ: <?php echo htmlspecialchars($user_info['qq']); ?>, ID: <?php echo $user_info['id']; ?>)</p>
                </div>
            </div>
        </div>

        <!-- 统计卡片 -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="stat-card">
                <p class="text-xs font-medium mb-1" style="color:var(--text-secondary);">今日调用</p>
                <div class="stat-value"><?php echo number_format($today_count); ?></div>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium mb-1" style="color:var(--text-secondary);">本月调用</p>
                <div class="stat-value"><?php echo number_format($month_count); ?></div>
            </div>
            <div class="stat-card">
                <p class="text-xs font-medium mb-1" style="color:var(--text-secondary);">累计调用</p>
                <div class="stat-value"><?php echo number_format($total_count); ?></div>
            </div>
        </div>

        <!-- 搜索筛选 -->
        <div class="glass-card p-4 mb-6">
            <form method="get" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                <?php if (!empty($qq)): ?><input type="hidden" name="qq" value="<?php echo htmlspecialchars($qq); ?>"><?php endif; ?>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-medium mb-1" style="color:var(--text-secondary);">接口名称</label>
                    <input type="text" name="search" class="form-input" placeholder="搜索接口名称" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="w-[180px]">
                    <label class="block text-xs font-medium mb-1" style="color:var(--text-secondary);">日期</label>
                    <input type="date" name="date" class="form-input" value="<?php echo htmlspecialchars($date_filter); ?>">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i>搜索</button>
                <a href="?user_id=<?php echo $user_id; ?><?php echo !empty($qq) ? '&qq=' . urlencode($qq) : ''; ?>" class="btn btn-secondary">重置</a>
            </form>
        </div>

        <!-- PC端表格 -->
        <div class="glass-card overflow-hidden mb-6 pc-table">
            <table>
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>接口名称</th>
                        <th>API Key</th>
                        <th>调用IP</th>
                        <th>调用时间</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                    <tr><td colspan="5" class="empty-state"><i class="fas fa-inbox block"></i><p>暂无调用记录</p></td></tr>
                    <?php else: ?>
                    <?php foreach ($list as $i => $item): ?>
                    <tr>
                        <td style="color:var(--text-secondary);"><?php echo $offset + $i + 1; ?></td>
                        <td><span class="font-medium"><?php echo $item['api_name_display']; ?></span></td>
                        <td><code class="text-xs px-2 py-1 rounded" style="background:var(--hover-bg);color:var(--text-secondary);"><?php echo $item['apikey_masked']; ?></code></td>
                        <td><?php echo htmlspecialchars($item['ip']); ?></td>
                        <td style="color:var(--text-secondary);font-size:0.75rem;"><?php echo $item['call_time']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- 手机端卡片 -->
        <div class="mobile-cards mb-6" style="display:none;">
            <?php if (empty($list)): ?>
            <div class="empty-state glass-card"><i class="fas fa-inbox block"></i><p>暂无调用记录</p></div>
            <?php else: ?>
            <?php foreach ($list as $i => $item): ?>
            <div class="glass-card p-4 mb-2">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-medium text-sm"><?php echo $item['api_name_display']; ?></span>
                    <span class="text-xs" style="color:var(--text-secondary);">#<?php echo $offset + $i + 1; ?></span>
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs" style="color:var(--text-secondary);">
                    <div><i class="fas fa-key mr-1"></i>Key: <?php echo $item['apikey_masked']; ?></div>
                    <div><i class="fas fa-globe mr-1"></i><?php echo htmlspecialchars($item['ip']); ?></div>
                    <div class="col-span-2"><i class="fas fa-clock mr-1"></i><?php echo $item['call_time']; ?></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- 分页 -->
        <?php if ($total_pages > 1): ?>
        <div class="flex items-center justify-center gap-1.5 flex-wrap">
            <?php if ($page > 1): ?>
            <a href="?<?php echo $page_params; ?>&page=1" class="page-btn">首页</a>
            <a href="?<?php echo $page_params; ?>&page=<?php echo $page - 1; ?>" class="page-btn"><i class="fas fa-chevron-left"></i></a>
            <?php else: ?>
            <span class="page-btn disabled">首页</span>
            <span class="page-btn disabled"><i class="fas fa-chevron-left"></i></span>
            <?php endif; ?>

            <?php
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($p = $start_page; $p <= $end_page; $p++):
            ?>
            <a href="?<?php echo $page_params; ?>&page=<?php echo $p; ?>" class="page-btn <?php echo $p == $page ? 'active' : ''; ?>"><?php echo $p; ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <a href="?<?php echo $page_params; ?>&page=<?php echo $page + 1; ?>" class="page-btn"><i class="fas fa-chevron-right"></i></a>
            <a href="?<?php echo $page_params; ?>&page=<?php echo $total_pages; ?>" class="page-btn">末页</a>
            <?php else: ?>
            <span class="page-btn disabled"><i class="fas fa-chevron-right"></i></span>
            <span class="page-btn disabled">末页</span>
            <?php endif; ?>
        </div>
        <p class="text-center text-xs mt-3" style="color:var(--text-secondary);">共 <?php echo $filtered_total; ?> 条记录，第 <?php echo $page; ?> / <?php echo $total_pages; ?> 页</p>
        <?php endif; ?>
    </div>
</body>
</html>
