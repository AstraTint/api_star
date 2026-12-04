<?php
require_once 'function.php';
checkLogin();
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);

// 自动初始化表（防止报错）
initApiKeyTable();

// ====== AJAX 接口：处理审核/拒绝/删除/筛选 ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['ajax_action'];

    // 筛选接口
    if ($action === 'filter') {
        $status_filter = intval($_POST['status'] ?? -1);
        $keyword = trim($_POST['keyword'] ?? '');
        $where_clauses = [];

        if ($keyword) {
            $k = mysqli_real_escape_string($conn, $keyword);
            $where_clauses[] = "(api_key LIKE '%$k%' OR qq LIKE '%$k%')";
        }
        if ($status_filter >= 0) {
            $where_clauses[] = "status = $status_filter";
        }

        $where = '';
        if (!empty($where_clauses)) {
            $where = " WHERE " . implode(' AND ', $where_clauses);
        }

        $result = mysqli_query($conn, "SELECT * FROM api_key" . $where . " ORDER BY
            CASE status
                WHEN 4 THEN 0
                WHEN 3 THEN 1
                WHEN 0 THEN 2
                WHEN 2 THEN 3
                WHEN 1 THEN 4
            END,
            id DESC");

        $list = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $list[] = $row;
            }
        }

        // 统计数量
        $pending_count = 0;
        $active_count = 0;
        $rejected_count = 0;
        $banned_count = 0;
        $deleting_count = 0;
        $count_result = mysqli_query($conn, "SELECT status, COUNT(*) as cnt FROM api_key GROUP BY status");
        if ($count_result) {
            while ($row = mysqli_fetch_assoc($count_result)) {
                if ($row['status'] == 0) $pending_count = $row['cnt'];
                elseif ($row['status'] == 1) $active_count = $row['cnt'];
                elseif ($row['status'] == 2) $rejected_count = $row['cnt'];
                elseif ($row['status'] == 3) $banned_count = $row['cnt'];
                elseif ($row['status'] == 4) $deleting_count = $row['cnt'];
            }
        }

        echo json_encode([
            'success' => true,
            'list' => $list,
            'counts' => [
                'pending' => $pending_count,
                'active' => $active_count,
                'rejected' => $rejected_count,
                'banned' => $banned_count,
                'deleting' => $deleting_count
            ]
        ]);
        exit;
    }

    // 审核/拒绝/删除/设置状态/确认删除/拒绝删除接口
    $id = intval($_POST['id'] ?? 0);
    if (empty($id) || !in_array($action, ['approve', 'reject', 'delete', 'setstatus', 'confirm_delete', 'reject_delete'])) {
        echo json_encode(['success' => false, 'message' => '参数错误']);
        exit;
    }

    switch ($action) {
        case 'approve':
            $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = 1 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => '审核通过', 'status' => 1]);
            } else {
                echo json_encode(['success' => false, 'message' => '审核失败']);
            }
            break;
        case 'reject':
            $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = 2 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => '已拒绝', 'status' => 2]);
            } else {
                echo json_encode(['success' => false, 'message' => '操作失败']);
            }
            break;
        case 'setstatus':
            $new_status = intval($_POST['new_status'] ?? 0);
            $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $new_status, $id);
            if (mysqli_stmt_execute($stmt)) {
                $status_msgs = [0 => '已设为待审核', 1 => '已启用', 2 => '已拒绝', 3 => '已封禁'];
                echo json_encode(['success' => true, 'message' => $status_msgs[$new_status] ?? '状态已更新', 'status' => $new_status]);
            } else {
                echo json_encode(['success' => false, 'message' => '操作失败']);
            }
            break;
        case 'delete':
            $stmt = mysqli_prepare($conn, "DELETE FROM api_key WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => '删除成功']);
            } else {
                echo json_encode(['success' => false, 'message' => '删除失败']);
            }
            break;
        case 'confirm_delete':
            $stmt = mysqli_prepare($conn, "DELETE FROM api_key WHERE id = ? AND status = 4");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
                echo json_encode(['success' => true, 'message' => '已确认删除', 'status' => -1]);
            } else {
                echo json_encode(['success' => false, 'message' => '删除失败']);
            }
            break;
        case 'reject_delete':
            $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = 1 WHERE id = ? AND status = 4");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
                echo json_encode(['success' => true, 'message' => '已拒绝删除申请，密钥已恢复', 'status' => 1]);
            } else {
                echo json_encode(['success' => false, 'message' => '操作失败']);
            }
            break;
    }
    exit;
}

// 生成操作
$create_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['qq'])) {
    $qq = trim($_POST['qq']);
    $key = createApiKey($qq);
    if ($key) {
        $_SESSION['admin_success_msg'] = '生成成功，密钥：' . $key;
        header('Location: key_manage.php');
        exit;
    } else {
        $create_msg = '<div class="glass-card rounded-xl p-4 flex items-center mb-6" style="border-left: 4px solid #ef4444;"><i class="fas fa-exclamation-circle mr-3" style="color: #ef4444;"></i><span style="color: var(--text-primary);">生成失败，请重试</span></div>';
    }
}

// 获取筛选状态（仅用于默认高亮，实际筛选在前端完成）
$status_filter = isset($_GET['status']) ? intval($_GET['status']) : -1;

// 全量加载列表（无 LIMIT，前端实时搜索筛选）

$list = [];
$pending_count = 0;
$active_count = 0;
$rejected_count = 0;
$banned_count = 0;
$deleting_count = 0;

if (!$conn) {
    $list = [];
} else {
    // 统计各状态数量
    $count_result = mysqli_query($conn, "SELECT status, COUNT(*) as cnt FROM api_key GROUP BY status");
    if ($count_result) {
        while ($row = mysqli_fetch_assoc($count_result)) {
            if ($row['status'] == 0) $pending_count = $row['cnt'];
            elseif ($row['status'] == 1) $active_count = $row['cnt'];
            elseif ($row['status'] == 2) $rejected_count = $row['cnt'];
            elseif ($row['status'] == 3) $banned_count = $row['cnt'];
            elseif ($row['status'] == 4) $deleting_count = $row['cnt'];
        }
    }

    // 查询列表（全量）
    $result = mysqli_query($conn, "SELECT * FROM api_key ORDER BY
        CASE status
            WHEN 4 THEN 0
            WHEN 3 THEN 1
            WHEN 0 THEN 2
            WHEN 2 THEN 3
            WHEN 1 THEN 4
        END,
        id DESC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $list[] = $row;
        }
    }
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);">APIKey 管理</h1>
                <p style="color: var(--text-secondary);">管理用户的访问密钥，支持审核、生成与删除</p>
            </div>
            <div class="flex gap-2">
                <button type="button" class="btn btn-primary whitespace-nowrap" onclick="document.getElementById('generateModal').classList.remove('hidden')">
                    <i class="fas fa-plus mr-1"></i> 生成密钥
                </button>
            </div>
        </div>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <button onclick="filterTable(4)" id="card-4" class="glass-card rounded-2xl p-5 glass-card-hover text-left <?php echo $status_filter === 4 ? 'ring-2 ring-gray-400' : ''; ?>">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(156,163,175,0.15);">
                    <i class="fas fa-trash-alt text-xl" style="color: #9ca3af;"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold" style="color: var(--text-primary);" id="count-4"><?php echo $deleting_count; ?></div>
                    <div class="text-sm" style="color: var(--text-secondary);">删除审核中</div>
                </div>
            </div>
        </button>
        <button onclick="filterTable(0)" id="card-0" class="glass-card rounded-2xl p-5 glass-card-hover text-left <?php echo $status_filter === 0 ? 'ring-2 ring-yellow-400' : ''; ?>">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(245,158,11,0.15);">
                    <i class="fas fa-clock text-xl" style="color: #f59e0b;"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold" style="color: var(--text-primary);" id="count-0"><?php echo $pending_count; ?></div>
                    <div class="text-sm" style="color: var(--text-secondary);">待审核</div>
                </div>
            </div>
        </button>
        <button onclick="filterTable(1)" id="card-1" class="glass-card rounded-2xl p-5 glass-card-hover text-left <?php echo $status_filter === 1 ? 'ring-2 ring-green-400' : ''; ?>">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(16,185,129,0.15);">
                    <i class="fas fa-check text-xl" style="color: #10b981;"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold" style="color: var(--text-primary);" id="count-1"><?php echo $active_count; ?></div>
                    <div class="text-sm" style="color: var(--text-secondary);">已启用</div>
                </div>
            </div>
        </button>
        <button onclick="filterTable(2)" id="card-2" class="glass-card rounded-2xl p-5 glass-card-hover text-left <?php echo $status_filter === 2 ? 'ring-2 ring-red-400' : ''; ?>">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(239,68,68,0.15);">
                    <i class="fas fa-times text-xl" style="color: #ef4444;"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold" style="color: var(--text-primary);" id="count-2"><?php echo $rejected_count; ?></div>
                    <div class="text-sm" style="color: var(--text-secondary);">已拒绝</div>
                </div>
            </div>
        </button>
        <button onclick="filterTable(3)" id="card-3" class="glass-card rounded-2xl p-5 glass-card-hover text-left <?php echo $status_filter === 3 ? 'ring-2 ring-gray-400' : ''; ?>">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(107,114,128,0.15);">
                    <i class="fas fa-ban text-xl" style="color: #6b7280;"></i>
                </div>
                <div>
                    <div class="text-2xl font-bold" style="color: var(--text-primary);" id="count-3"><?php echo $banned_count; ?></div>
                    <div class="text-sm" style="color: var(--text-secondary);">已封禁</div>
                </div>
            </div>
        </button>
    </div>

    <!-- 搜索筛选卡片 -->
    <div class="glass-card rounded-2xl p-4 sm:p-6">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-filter text-sm" style="color: var(--primary);"></i>
            </div>
            <h3 class="text-sm font-semibold" style="color: var(--text-primary);">筛选记录</h3>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label class="block text-xs font-medium mb-1.5" style="color: var(--text-secondary);">关键词搜索</label>
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color: var(--text-secondary);"></i>
                    <input type="text" id="keySearch" placeholder="输入 QQ 或 API Key 搜索..." oninput="applyFilter()" class="form-input text-sm" style="padding-left: 32px;">
                </div>
            </div>
            <div class="sm:col-span-5">
                <label class="block text-xs font-medium mb-1.5" style="color: var(--text-secondary);">状态筛选</label>
                <div class="relative">
                    <i class="fas fa-filter absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color: var(--text-secondary);"></i>
                    <select id="keyStatusFilter" onchange="applyFilter()" class="form-input text-sm" style="padding-left: 32px; padding-right: 32px; appearance: none;">
                        <option value="-1">全部状态</option>
                        <option value="4">删除审核中</option>
                        <option value="0">待审核</option>
                        <option value="1">已启用</option>
                        <option value="2">已拒绝</option>
                        <option value="3">已封禁</option>
                    </select>
                    <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] pointer-events-none" style="color: var(--text-secondary);"></i>
                </div>
            </div>
            <div class="sm:col-span-2">
                <button onclick="resetKeyFilter()" class="btn btn-secondary text-sm py-2 w-full">
                    <i class="fas fa-rotate-left mr-1.5 text-xs"></i> 重置
                </button>
            </div>
        </div>
        <p id="filterResult" class="mt-3 text-xs hidden" style="color: var(--text-secondary);">找到 <span id="filterCount" class="font-medium" style="color: var(--primary);">0</span> 条记录</p>
    </div>

    <!-- 状态筛选标签 -->
    <div class="flex flex-wrap gap-2">
        <button onclick="filterTable(-1)" id="filter-btn--1" class="btn <?php echo $status_filter === -1 ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
            <i class="fas fa-list mr-1"></i> 全部
        </button>
        <button onclick="filterTable(4)" id="filter-btn-4" class="btn <?php echo $status_filter === 4 ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
            <i class="fas fa-trash-alt mr-1"></i> 删除审核中
        </button>
        <button onclick="filterTable(0)" id="filter-btn-0" class="btn <?php echo $status_filter === 0 ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
            <i class="fas fa-clock mr-1"></i> 待审核
        </button>
        <button onclick="filterTable(1)" id="filter-btn-1" class="btn <?php echo $status_filter === 1 ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
            <i class="fas fa-check mr-1"></i> 已启用
        </button>
        <button onclick="filterTable(2)" id="filter-btn-2" class="btn <?php echo $status_filter === 2 ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
            <i class="fas fa-times mr-1"></i> 已拒绝
        </button>
        <button onclick="filterTable(3)" id="filter-btn-3" class="btn <?php echo $status_filter === 3 ? 'btn-primary' : 'btn-secondary'; ?> text-xs py-1.5 px-3">
            <i class="fas fa-ban mr-1"></i> 已封禁
        </button>
    </div>

    <!-- 生成密钥的弹窗 -->
    <div id="generateModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 hidden">
        <div class="glass-card rounded-2xl w-full max-w-md p-6 mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold" style="color: var(--text-primary);">生成新密钥</h3>
                <button onclick="document.getElementById('generateModal').classList.add('hidden')" style="color: var(--text-secondary);">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="post">
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">用户QQ</label>
                    <input type="text" name="qq" placeholder="输入绑定的用户QQ号" required class="form-input">
                </div>
                <div class="flex gap-3">
                    <button type="button" onclick="document.getElementById('generateModal').classList.add('hidden')" class="flex-1 btn btn-secondary">
                        取消
                    </button>
                    <button type="submit" class="flex-1 btn btn-primary">
                        生成并保存
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 消息提示 -->
    <div id="toast" class="hidden glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid var(--primary);">
        <i class="fas fa-check-circle mr-3" style="color: var(--primary);"></i>
        <span id="toastMsg" style="color: var(--text-primary);"></span>
    </div>

    <?php if (!empty($admin_success_msg)): ?>
    <div id="admin_success_toast" class="fixed top-4 right-4 z-50 flex items-center gap-3 px-5 py-3 rounded-xl shadow-lg" style="background: rgba(16,185,129,0.95); backdrop-filter: blur(8px); animation: slideInRight 0.3s ease-out;">
        <i class="fas fa-check-circle text-white"></i>
        <span class="text-white text-sm font-medium"><?php echo htmlspecialchars($admin_success_msg); ?></span>
    </div>
    <script>
    setTimeout(function() {
        var toast = document.getElementById('admin_success_toast');
        if (toast) {
            toast.style.transition = 'opacity 0.5s ease';
            toast.style.opacity = '0';
            setTimeout(function() { toast.remove(); }, 500);
        }
    }, 3000);
    </script>
    <style>
    @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
    </style>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
    <div class="glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid #ef4444;">
        <i class="fas fa-exclamation-circle mr-3" style="color: #ef4444;"></i>
        <span style="color: var(--text-primary);"><?php echo xssFilter($_GET['error']); ?></span>
    </div>
    <?php endif; ?>

    <?php echo $create_msg; ?>

    <!-- 数据表格区域 -->
    <div class="glass-card rounded-2xl overflow-hidden" id="table-container">
        <?php if (empty($list)): ?>
            <div class="p-12 text-center" id="empty-msg">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-key text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无密钥数据</p>
            </div>
        <?php else: ?>
            <!-- 桌面端表格 -->
            <div class="hidden md:block overflow-x-auto" id="desktop-table">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><div class="flex items-center"><i class="fas fa-list-ol mr-2" style="color: var(--primary);"></i>序号</div></th>
                            <th><div class="flex items-center"><i class="fas fa-user mr-2" style="color: var(--primary);"></i>绑定QQ</div></th>
                            <th><div class="flex items-center"><i class="fas fa-key mr-2" style="color: var(--primary);"></i>APIKey</div></th>
                            <th><div class="flex items-center"><i class="fas fa-comment mr-2" style="color: var(--primary);"></i>申请原因</div></th>
                            <th><div class="flex items-center"><i class="fas fa-tag mr-2" style="color: var(--primary);"></i>状态</div></th>
                            <th><div class="flex items-center"><i class="fas fa-clock mr-2" style="color: var(--primary);"></i>创建时间</div></th>
                            <th><div class="flex items-center"><i class="fas fa-ellipsis-v mr-2" style="color: var(--primary);"></i>操作</div></th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                        <?php $index = 1; foreach ($list as $item): ?>
                        <tr id="row-<?php echo $item['id']; ?>" data-keyword="<?php echo strtolower(xssFilter($item['qq']) . ' ' . xssFilter($item['api_key'])); ?>" data-status="<?php echo $item['status']; ?>">
                            <td class="whitespace-nowrap font-medium"><?php echo $index++; ?></td>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-info"><i class="fas fa-user mr-1"></i><?php echo xssFilter($item['qq']); ?></span>
                            </td>
                            <td>
                                <span class="badge badge-success font-mono break-all"><i class="fas fa-lock mr-2"></i><?php echo xssFilter($item['api_key']); ?></span>
                            </td>
                            <td>
                                <?php if (!empty($item['reason'])): ?>
                                    <span style="color: var(--text-secondary); font-size: 13px;"><?php echo xssFilter($item['reason']); ?></span>
                                <?php else: ?>
                                    <span style="color: var(--text-secondary); opacity: 0.5; font-size: 13px;">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap" id="status-<?php echo $item['id']; ?>">
                                <?php if ($item['status'] == 0): ?>
                                    <span class="badge badge-warning"><i class="fas fa-clock mr-1"></i>待审核</span>
                                <?php elseif ($item['status'] == 1): ?>
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>已启用</span>
                                <?php elseif ($item['status'] == 2): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>已拒绝</span>
                                <?php elseif ($item['status'] == 3): ?>
                                    <span class="badge badge-secondary"><i class="fas fa-ban mr-1"></i>已封禁</span>
                                <?php elseif ($item['status'] == 4): ?>
                                    <span class="badge badge-secondary"><i class="fas fa-trash-alt mr-1"></i>删除审核中</span>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center"><i class="far fa-clock mr-2" style="color: var(--text-secondary); opacity: 0.6;"></i><span><?php echo $item['create_time']; ?></span></div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2" id="actions-<?php echo $item['id']; ?>">
                                    <?php if ($item['status'] == 0): ?>
                                        <button onclick="handleAction(<?php echo $item['id']; ?>, 'approve')" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-check mr-1"></i>通过</button>
                                        <button onclick="handleAction(<?php echo $item['id']; ?>, 'reject')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-times mr-1"></i>拒绝</button>
                                    <?php endif; ?>
                                    <?php if ($item['status'] == 3): ?>
                                        <button onclick="handleAction(<?php echo $item['id']; ?>, 'setstatus', 1)" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-unlock mr-1"></i>解封</button>
                                    <?php endif; ?>
                                    <?php if ($item['status'] == 4): ?>
                                        <button onclick="handleAction(<?php echo $item['id']; ?>, 'confirm_delete')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-check mr-1"></i>确认删除</button>
                                        <button onclick="handleAction(<?php echo $item['id']; ?>, 'reject_delete')" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-undo mr-1"></i>拒绝删除</button>
                                    <?php endif; ?>
                                    <?php if ($item['status'] != 0 && $item['status'] != 4): ?>
                                        <select onchange="if(this.value!==''){handleAction(<?php echo $item['id']; ?>, 'setstatus', parseInt(this.value));this.value='';}" class="text-xs py-1.5 px-2 rounded-lg border cursor-pointer" style="border-color: var(--border-color); background: var(--bg-primary); color: var(--text-primary);">
                                            <option value="">修改状态</option>
                                            <?php if ($item['status'] != 0): ?><option value="0">待审核</option><?php endif; ?>
                                            <?php if ($item['status'] != 1): ?><option value="1">已启用</option><?php endif; ?>
                                            <?php if ($item['status'] != 2): ?><option value="2">已拒绝</option><?php endif; ?>
                                            <?php if ($item['status'] != 3): ?><option value="3">已封禁</option><?php endif; ?>
                                        </select>
                                    <?php endif; ?>
                                    <button onclick="handleAction(<?php echo $item['id']; ?>, 'delete')" class="btn btn-danger text-xs py-1.5 px-3" style="background: #7c3aed;"><i class="fas fa-trash-alt mr-1"></i>删除</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- 移动端卡片式布局 -->
            <div class="md:hidden divide-y" style="border-color: var(--border-color);" id="mobile-list">
                <?php $index = 1; foreach ($list as $item): ?>
                <div class="p-4" id="m-row-<?php echo $item['id']; ?>" data-keyword="<?php echo strtolower(xssFilter($item['qq']) . ' ' . xssFilter($item['api_key'])); ?>" data-status="<?php echo $item['status']; ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div><span class="badge badge-info"><i class="fas fa-user mr-1"></i><?php echo xssFilter($item['qq']); ?></span></div>
                        <span class="text-xs font-medium" style="color: var(--text-secondary);">#<?php echo $index++; ?></span>
                    </div>
                    <div class="mb-3">
                        <p class="text-xs mb-1" style="color: var(--text-secondary);">API Key</p>
                        <span class="badge badge-success font-mono break-all"><i class="fas fa-lock mr-2"></i><?php echo xssFilter($item['api_key']); ?></span>
                    </div>
                    <?php if (!empty($item['reason'])): ?>
                    <div class="mb-3">
                        <p class="text-xs mb-1" style="color: var(--text-secondary);">申请原因</p>
                        <p class="text-sm" style="color: var(--text-primary);"><?php echo xssFilter($item['reason']); ?></p>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between items-center mb-3">
                        <div>
                            <p class="text-xs mb-1" style="color: var(--text-secondary);">状态</p>
                            <div id="m-status-<?php echo $item['id']; ?>">
                                <?php if ($item['status'] == 0): ?>
                                    <span class="badge badge-warning"><i class="fas fa-clock mr-1"></i>待审核</span>
                                <?php elseif ($item['status'] == 1): ?>
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>已启用</span>
                                <?php elseif ($item['status'] == 2): ?>
                                    <span class="badge badge-danger"><i class="fas fa-times mr-1"></i>已拒绝</span>
                                <?php elseif ($item['status'] == 3): ?>
                                    <span class="badge badge-secondary"><i class="fas fa-ban mr-1"></i>已封禁</span>
                                <?php elseif ($item['status'] == 4): ?>
                                    <span class="badge badge-secondary"><i class="fas fa-trash-alt mr-1"></i>删除审核中</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-xs mb-1" style="color: var(--text-secondary);">创建时间</p>
                            <p class="text-sm" style="color: var(--text-primary);"><?php echo $item['create_time']; ?></p>
                        </div>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2" id="m-actions-<?php echo $item['id']; ?>">
                        <?php if ($item['status'] == 0): ?>
                            <button onclick="handleAction(<?php echo $item['id']; ?>, 'approve')" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-check mr-1"></i>通过</button>
                            <button onclick="handleAction(<?php echo $item['id']; ?>, 'reject')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-times mr-1"></i>拒绝</button>
                        <?php endif; ?>
                        <?php if ($item['status'] == 3): ?>
                            <button onclick="handleAction(<?php echo $item['id']; ?>, 'setstatus', 1)" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-unlock mr-1"></i>解封</button>
                        <?php endif; ?>
                        <?php if ($item['status'] == 4): ?>
                            <button onclick="handleAction(<?php echo $item['id']; ?>, 'confirm_delete')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-check mr-1"></i>确认删除</button>
                            <button onclick="handleAction(<?php echo $item['id']; ?>, 'reject_delete')" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-undo mr-1"></i>拒绝删除</button>
                        <?php endif; ?>
                        <?php if ($item['status'] != 0 && $item['status'] != 4): ?>
                            <select onchange="if(this.value!==''){handleAction(<?php echo $item['id']; ?>, 'setstatus', parseInt(this.value));this.value='';}" class="text-xs py-1.5 px-2 rounded-lg border cursor-pointer" style="border-color: var(--border-color); background: var(--bg-primary); color: var(--text-primary);">
                                <option value="">修改状态</option>
                                <?php if ($item['status'] != 0): ?><option value="0">待审核</option><?php endif; ?>
                                <?php if ($item['status'] != 1): ?><option value="1">已启用</option><?php endif; ?>
                                <?php if ($item['status'] != 2): ?><option value="2">已拒绝</option><?php endif; ?>
                                <?php if ($item['status'] != 3): ?><option value="3">已封禁</option><?php endif; ?>
                            </select>
                        <?php endif; ?>
                        <button onclick="handleAction(<?php echo $item['id']; ?>, 'delete')" class="btn btn-danger text-xs py-1.5 px-3" style="background: #7c3aed;"><i class="fas fa-trash-alt mr-1"></i>删除</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
let currentFilter = <?php echo $status_filter; ?>;

function showToast(msg, isError) {
    const toast = document.getElementById('toast');
    const toastMsg = document.getElementById('toastMsg');
    toastMsg.textContent = msg;
    toast.style.borderLeftColor = isError ? '#ef4444' : 'var(--primary)';
    toast.querySelector('i').style.color = isError ? '#ef4444' : 'var(--primary)';
    toast.classList.remove('hidden');
    setTimeout(() => toast.classList.add('hidden'), 3000);
}

function updateFilterUI(status) {
    currentFilter = status;

    // 更新统计卡片高亮
    for (let i = 0; i <= 4; i++) {
        const card = document.getElementById('card-' + i);
        if (!card) continue;
        if (status === i) {
            card.classList.add('ring-2');
            if (i === 0) card.classList.add('ring-yellow-400');
            else if (i === 1) card.classList.add('ring-green-400');
            else if (i === 2) card.classList.add('ring-red-400');
            else if (i === 3 || i === 4) card.classList.add('ring-gray-400');
        } else {
            card.classList.remove('ring-2', 'ring-yellow-400', 'ring-green-400', 'ring-red-400', 'ring-gray-400');
        }
    }

    // 更新筛选按钮样式
    for (let i = -1; i <= 4; i++) {
        const btn = document.getElementById('filter-btn-' + i);
        if (!btn) continue;
        if (status === i) {
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
        } else {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-secondary');
        }
    }
}

function renderTable(list) { applyFilter(); }

function xssFilter(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function filterTable(status) {
    updateFilterUI(status);
    // 同步筛选卡片中的状态下拉
    document.getElementById('keyStatusFilter').value = status;
    applyFilter();
}

// 前端实时筛选（搜索关键词 + 状态）
function applyFilter() {
    const searchText = document.getElementById('keySearch').value.toLowerCase().trim();
    const statusVal = document.getElementById('keyStatusFilter').value;

    // 同步状态筛选按钮高亮
    const filterStatus = parseInt(statusVal);
    updateFilterUI(filterStatus);
    currentFilter = filterStatus;

    // 统计桌面端和移动端可见行数
    let visibleCount = 0;

    // 筛选桌面端表格行
    const desktopRows = document.querySelectorAll('#table-body tr[data-keyword]');
    desktopRows.forEach(row => {
        const keyword = row.getAttribute('data-keyword');
        const rowStatus = row.getAttribute('data-status');
        const matchKeyword = !searchText || keyword.indexOf(searchText) !== -1;
        const matchStatus = filterStatus === -1 || rowStatus === String(filterStatus);
        if (matchKeyword && matchStatus) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    // 筛选移动端卡片
    const mobileCards = document.querySelectorAll('#mobile-list > div[data-keyword]');
    mobileCards.forEach(card => {
        const keyword = card.getAttribute('data-keyword');
        const cardStatus = card.getAttribute('data-status');
        const matchKeyword = !searchText || keyword.indexOf(searchText) !== -1;
        const matchStatus = filterStatus === -1 || cardStatus === String(filterStatus);
        if (matchKeyword && matchStatus) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });

    // 更新筛选结果提示
    const resultEl = document.getElementById('filterResult');
    const countEl = document.getElementById('filterCount');
    const isFiltering = searchText !== '' || filterStatus !== -1;
    if (isFiltering) {
        countEl.textContent = visibleCount;
        resultEl.classList.remove('hidden');
    } else {
        resultEl.classList.add('hidden');
    }
}

// 重置筛选
function resetKeyFilter() {
    document.getElementById('keySearch').value = '';
    document.getElementById('keyStatusFilter').value = '-1';
    applyFilter();
}

function handleAction(id, action, newStatus) {
    const confirmMsg = {
        'approve': '确定通过该申请吗？',
        'reject': '确定拒绝该申请吗？',
        'delete': '确定删除该密钥吗？删除后将无法访问！',
        'setstatus': '确定修改该密钥状态吗？',
        'confirm_delete': '确定要删除该密钥吗？删除后将无法恢复！',
        'reject_delete': '确定要拒绝删除申请吗？密钥将恢复为已启用状态。'
    };
    if (!confirm(confirmMsg[action])) return;

    const formData = new FormData();
    formData.append('ajax_action', action);
    formData.append('id', id);
    if (action === 'setstatus' && newStatus !== undefined) {
        formData.append('new_status', newStatus);
    }

    fetch('key_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, false);
            if (action === 'delete' || action === 'confirm_delete') {
                const row = document.getElementById('row-' + id);
                const mRow = document.getElementById('m-row-' + id);
                if (row) row.remove();
                if (mRow) mRow.remove();
                // 重新统计可见数量
                applyFilter();
            } else {
                const statusHtml = {
                    0: '<span class="badge badge-warning"><i class="fas fa-clock mr-1"></i>待审核</span>',
                    1: '<span class="badge badge-success"><i class="fas fa-check mr-1"></i>已启用</span>',
                    2: '<span class="badge badge-danger"><i class="fas fa-times mr-1"></i>已拒绝</span>',
                    3: '<span class="badge badge-secondary"><i class="fas fa-ban mr-1"></i>已封禁</span>',
                    4: '<span class="badge badge-secondary"><i class="fas fa-trash-alt mr-1"></i>删除审核中</span>'
                };
                const statusCell = document.getElementById('status-' + id);
                const mStatusCell = document.getElementById('m-status-' + id);
                if (statusCell) statusCell.innerHTML = statusHtml[data.status] || statusHtml[4];
                if (mStatusCell) mStatusCell.innerHTML = statusHtml[data.status] || statusHtml[4];

                // 更新行的 data-status 属性
                const row = document.getElementById('row-' + id);
                const mRow = document.getElementById('m-row-' + id);
                if (row) row.setAttribute('data-status', data.status);
                if (mRow) mRow.setAttribute('data-status', data.status);

                const actionsCell = document.getElementById('actions-' + id);
                const mActionsCell = document.getElementById('m-actions-' + id);
                let actionBtns = '';
                if (data.status == 0) {
                    actionBtns = '<button onclick="handleAction(' + id + ', \'approve\')" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-check mr-1"></i>通过</button>' +
                                 '<button onclick="handleAction(' + id + ', \'reject\')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-times mr-1"></i>拒绝</button>';
                } else if (data.status == 3) {
                    actionBtns = '<button onclick="handleAction(' + id + ', \'setstatus\', 1)" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-unlock mr-1"></i>解封</button>';
                } else if (data.status == 4) {
                    actionBtns = '<button onclick="handleAction(' + id + ', \'confirm_delete\')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-check mr-1"></i>确认删除</button>' +
                                 '<button onclick="handleAction(' + id + ', \'reject_delete\')" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-undo mr-1"></i>拒绝删除</button>';
                } else {
                    actionBtns = '<select onchange="if(this.value!==\'\'){handleAction(' + id + ', \'setstatus\', parseInt(this.value));this.value=\'\';}" class="text-xs py-1.5 px-2 rounded-lg border cursor-pointer" style="border-color: var(--border-color); background: var(--bg-primary); color: var(--text-primary);">' +
                                 '<option value="">修改状态</option>' +
                                 (data.status != 0 ? '<option value="0">待审核</option>' : '') +
                                 (data.status != 1 ? '<option value="1">已启用</option>' : '') +
                                 (data.status != 2 ? '<option value="2">已拒绝</option>' : '') +
                                 (data.status != 3 ? '<option value="3">已封禁</option>' : '') +
                                 '</select>';
                }
                if (actionsCell) actionsCell.innerHTML = actionBtns;
                if (mActionsCell) mActionsCell.innerHTML = actionBtns;
                // 重新筛选以更新可见数量
                applyFilter();
            }
        } else {
            showToast(data.message, true);
        }
    })
    .catch(() => showToast('网络错误，请重试', true));
}
</script>

<?php include 'footer.php'; ?>
