<?php
require_once 'function.php';
checkLogin();
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);

// ====== AJAX 内嵌接口：处理审核/拒绝/删除 ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['ajax_action'];
    $id = intval($_POST['id'] ?? 0);

    if (empty($id)) {
        echo json_encode(['success' => false, 'message' => '参数错误']);
        exit;
    }

    switch ($action) {
        case 'review':
            $status = intval($_POST['status'] ?? 0);
            $stmt = mysqli_prepare($conn, "UPDATE friend_links SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $status, $id);
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => $status === 1 ? '已通过该友链申请' : '已拒绝该友链申请', 'status' => $status]);
            } else {
                echo json_encode(['success' => false, 'message' => '审核操作失败']);
            }
            break;
        case 'delete':
            $stmt = mysqli_prepare($conn, "DELETE FROM friend_links WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => '删除成功']);
            } else {
                echo json_encode(['success' => false, 'message' => '删除失败']);
            }
            break;
        default:
            echo json_encode(['success' => false, 'message' => '无效操作']);
    }
    exit;
}

$message = '';
$messageType = '';

// 获取所有友链（全量加载，前端筛选）
$list = [];
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;

if (!defined('DB_CONNECT_ERROR') || !DB_CONNECT_ERROR) {
    // 获取各状态数量
    $count_result = mysqli_query($conn, "SELECT status, COUNT(*) as cnt FROM friend_links GROUP BY status");
    while ($row = mysqli_fetch_assoc($count_result)) {
        if ($row['status'] == 0) $pending_count = $row['cnt'];
        elseif ($row['status'] == 1) $approved_count = $row['cnt'];
        elseif ($row['status'] == 2) $rejected_count = $row['cnt'];
    }
    
    // 加载所有友链
    $result = mysqli_query($conn, "SELECT * FROM friend_links ORDER BY 
        CASE status 
            WHEN 0 THEN 0 
            WHEN 1 THEN 1 
            WHEN 2 THEN 2 
        END, 
        create_time DESC");
    while ($row = mysqli_fetch_assoc($result)) {
        // 自动补全URL协议头
        if (!empty($row['url']) && !preg_match('/^https?:\/\//i', $row['url'])) {
            $row['url'] = 'https://' . $row['url'];
        }
        $list[] = $row;
    }
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                    <i class="fas fa-link text-xl" style="color: var(--primary);"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold" style="color: var(--text-primary);">友情链接管理</h1>
                    <p style="color: var(--text-secondary);">管理和审核友链申请</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="../link_apply.php" target="_blank" class="btn btn-secondary">
                    <i class="fas fa-external-link-alt"></i>
                    查看申请页
                </a>
                <a href="link_edit.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    添加友链
                </a>
            </div>
        </div>
    </div>

    <div id="message-container"></div>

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

    <!-- 统计卡片 -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card glass-card-hover rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">待审核</p>
                    <p class="text-2xl font-bold mt-1" style="color: #f59e0b;"><?php echo $pending_count; ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(245,158,11,0.1);">
                    <i class="fas fa-clock text-xl" style="color: #f59e0b;"></i>
                </div>
            </div>
        </div>
        <div class="glass-card glass-card-hover rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">已通过</p>
                    <p class="text-2xl font-bold mt-1" style="color: #10b981;"><?php echo $approved_count; ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(16,185,129,0.1);">
                    <i class="fas fa-check text-xl" style="color: #10b981;"></i>
                </div>
            </div>
        </div>
        <div class="glass-card glass-card-hover rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">已拒绝</p>
                    <p class="text-2xl font-bold mt-1" style="color: var(--text-secondary);"><?php echo $rejected_count; ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--bg-secondary);">
                    <i class="fas fa-times text-xl" style="color: var(--text-secondary);"></i>
                </div>
            </div>
        </div>
        <div class="glass-card glass-card-hover rounded-2xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">总计</p>
                    <p class="text-2xl font-bold mt-1" style="color: var(--primary);"><?php echo count($list); ?></p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                    <i class="fas fa-link text-xl" style="color: var(--primary);"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- 筛选记录 -->
    <div class="glass-card rounded-2xl p-4 sm:p-6">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-filter text-sm" style="color: var(--primary);"></i>
            </div>
            <h3 class="text-sm font-semibold" style="color: var(--text-primary);">筛选记录</h3>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-7">
                <label class="block text-xs font-medium mb-1.5" style="color: var(--text-secondary);">关键词</label>
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color: var(--text-secondary);"></i>
                    <input type="text" id="linkSearchInput" placeholder="输入关键词搜索..." oninput="filterLinkList()" class="form-input text-sm" style="padding-left: 32px;">
                </div>
            </div>
            <div class="sm:col-span-5">
                <button onclick="resetLinkFilter()" class="btn btn-secondary text-sm py-2 w-full">
                    <i class="fas fa-rotate-left mr-1.5 text-xs"></i> 重置
                </button>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 mt-3 pt-3" style="border-top: 1px solid var(--border-color);">
            <span class="text-xs font-medium" style="color: var(--text-secondary);">状态：</span>
            <button onclick="filterLinkStatus(-1)" class="link-filter-btn btn btn-primary text-xs py-1.5 px-3" data-status-filter="-1">全部</button>
            <button onclick="filterLinkStatus(0)" class="link-filter-btn btn btn-secondary text-xs py-1.5 px-3" data-status-filter="0">待审核</button>
            <button onclick="filterLinkStatus(1)" class="link-filter-btn btn btn-secondary text-xs py-1.5 px-3" data-status-filter="1">已通过</button>
            <button onclick="filterLinkStatus(2)" class="link-filter-btn btn btn-secondary text-xs py-1.5 px-3" data-status-filter="2">已拒绝</button>
        </div>
        <p id="linkFilterResult" class="mt-3 text-xs hidden" style="color: var(--text-secondary);">找到 <span id="linkFilterCount" class="font-medium" style="color: var(--primary);">0</span> 条记录</p>
    </div>

    <!-- 友链列表 -->
    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($list)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-link text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无友链数据</p>
                <a href="link_edit.php" class="mt-4 inline-flex btn btn-primary">
                    <i class="fas fa-plus mr-2"></i> 添加友链
                </a>
            </div>
        <?php else: ?>
            <!-- 桌面端表格 -->
            <div class="hidden md:block overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-hashtag" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                    序号
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-image" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                    头像
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-signature" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                    友链名称
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-globe" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                    友链地址
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-envelope" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                    联系邮箱
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-info-circle" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                    状态
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-cog" style="color: var(--text-secondary); opacity: 0.6;"></i>
                                    操作
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $index = 1; foreach ($list as $item): 
                            $status_class = '';
                            $status_text = '';
                            if ($item['status'] == 0) {
                                $status_class = 'badge-warning';
                                $status_text = '待审核';
                            } elseif ($item['status'] == 1) {
                                $status_class = 'badge-success';
                                $status_text = '已通过';
                            } else {
                                $status_class = 'badge-secondary';
                                $status_text = '已拒绝';
                            }
                        ?>
                        <tr class="link-item" data-keyword="<?php echo mb_strtolower(xssFilter($item['name']) . ' ' . xssFilter($item['url'])); ?>" data-status="<?php echo $item['status']; ?>" data-link-row-id="<?php echo $item['id']; ?>" data-link-url="<?php echo xssFilter($item['url']); ?>">
                            <td class="whitespace-nowrap font-medium"><?php echo $index++; ?></td>
                            <td class="whitespace-nowrap">
                                <img src="<?php echo xssFilter($item['avatar'] ?: 'https://api.dicebear.com/8.x/initials/svg?seed=' . urlencode($item['name'])); ?>" alt="<?php echo xssFilter($item['name']); ?>" class="w-10 h-10 rounded-full object-cover" style="border: 1px solid var(--border-color);">
                            </td>
                            <td class="font-medium whitespace-nowrap" style="color: var(--text-primary);"><?php echo xssFilter($item['name']); ?></td>
                            <td class="whitespace-nowrap" title="<?php echo xssFilter($item['url']); ?>">
                                <a href="<?php echo xssFilter($item['url']); ?>" target="_blank" class="flex items-center gap-1 hover:opacity-80 transition-opacity" style="color: var(--primary);">
                                    <i class="fas fa-external-link-alt text-xs"></i>
                                    <span class="truncate max-w-[250px] inline-block"><?php echo xssFilter($item['url']); ?></span>
                                </a>
                            </td>
                            <td class="whitespace-nowrap" style="color: var(--text-secondary);"><?php echo xssFilter($item['email'] ?: '-'); ?></td>
                            <td class="whitespace-nowrap" data-link-status-id="<?php echo $item['id']; ?>">
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td data-link-actions-id="<?php echo $item['id']; ?>">
                                <div class="flex flex-wrap gap-2">
                                    <?php if ($item['status'] == 0): ?>
                                        <button onclick="reviewLink(<?php echo $item['id']; ?>, 1)" class="btn btn-success text-xs py-1.5 px-3">
                                            <i class="fas fa-check mr-1"></i>
                                            通过
                                        </button>
                                        <button onclick="reviewLink(<?php echo $item['id']; ?>, 2)" class="btn btn-secondary text-xs py-1.5 px-3">
                                            <i class="fas fa-times mr-1"></i>
                                            拒绝
                                        </button>
                                    <?php endif; ?>
                                    <a href="link_edit.php?id=<?php echo $item['id']; ?>" class="btn btn-secondary text-xs py-1.5 px-3">
                                        <i class="fas fa-edit mr-1"></i>
                                        编辑
                                    </a>
                                    <a href="<?php echo xssFilter($item['url']); ?>" target="_blank" class="btn btn-primary text-xs py-1.5 px-3">
                                        <i class="fas fa-external-link-alt mr-1"></i>
                                        访问
                                    </a>
                                    <button onclick="deleteLink(<?php echo $item['id']; ?>)" class="btn btn-danger text-xs py-1.5 px-3">
                                        <i class="fas fa-trash mr-1"></i>
                                        删除
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- 移动端卡片式布局 -->
            <div class="md:hidden divide-y" style="border-color: var(--border-color);">
                <?php $index = 1; foreach ($list as $item): 
                    $status_class = '';
                    $status_text = '';
                    if ($item['status'] == 0) {
                        $status_class = 'badge-warning';
                        $status_text = '待审核';
                    } elseif ($item['status'] == 1) {
                        $status_class = 'badge-success';
                        $status_text = '已通过';
                    } else {
                        $status_class = 'badge-secondary';
                        $status_text = '已拒绝';
                    }
                ?>
                <div class="p-4 link-item" data-keyword="<?php echo mb_strtolower(xssFilter($item['name']) . ' ' . xssFilter($item['url'])); ?>" data-status="<?php echo $item['status']; ?>" data-link-row-id="<?php echo $item['id']; ?>" data-link-url="<?php echo xssFilter($item['url']); ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex items-center gap-3">
                            <img src="<?php echo xssFilter($item['avatar'] ?: 'https://api.dicebear.com/8.x/initials/svg?seed=' . urlencode($item['name'])); ?>" alt="<?php echo xssFilter($item['name']); ?>" class="w-10 h-10 rounded-full object-cover" style="border: 1px solid var(--border-color);">
                            <div>
                                <h3 class="font-medium text-sm sm:text-base" style="color: var(--text-primary);"><?php echo xssFilter($item['name']); ?></h3>
                                <span class="badge <?php echo $status_class; ?> mt-1" data-link-status-id="<?php echo $item['id']; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </div>
                        </div>
                        <span class="text-xs font-medium" style="color: var(--text-secondary);">#<?php echo $index++; ?></span>
                    </div>
                    <div class="grid grid-cols-1 gap-2 mb-3">
                        <div>
                            <p class="text-xs mb-1" style="color: var(--text-secondary);">友链地址</p>
                            <a href="<?php echo xssFilter($item['url']); ?>" target="_blank" class="flex items-center gap-1 text-sm break-all hover:opacity-80 transition-opacity" style="color: var(--primary);">
                                <i class="fas fa-external-link-alt text-xs"></i>
                                <span><?php echo xssFilter($item['url']); ?></span>
                            </a>
                        </div>
                        <div>
                            <p class="text-xs mb-1" style="color: var(--text-secondary);">联系邮箱</p>
                            <p class="text-sm" style="color: var(--text-primary);"><?php echo xssFilter($item['email'] ?: '-'); ?></p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2" data-link-actions-id="<?php echo $item['id']; ?>">
                        <?php if ($item['status'] == 0): ?>
                            <button onclick="reviewLink(<?php echo $item['id']; ?>, 1)" class="btn btn-success text-xs py-1.5 px-3">
                                <i class="fas fa-check mr-1"></i>
                                通过
                            </button>
                            <button onclick="reviewLink(<?php echo $item['id']; ?>, 2)" class="btn btn-secondary text-xs py-1.5 px-3">
                                <i class="fas fa-times mr-1"></i>
                                拒绝
                            </button>
                        <?php endif; ?>
                        <a href="link_edit.php?id=<?php echo $item['id']; ?>" class="btn btn-secondary text-xs py-1.5 px-3">
                            <i class="fas fa-edit mr-1"></i>
                            编辑
                        </a>
                        <a href="<?php echo xssFilter($item['url']); ?>" target="_blank" class="btn btn-primary text-xs py-1.5 px-3">
                            <i class="fas fa-external-link-alt mr-1"></i>
                            访问
                        </a>
                        <button onclick="deleteLink(<?php echo $item['id']; ?>)" class="btn btn-danger text-xs py-1.5 px-3">
                            <i class="fas fa-trash mr-1"></i>
                            删除
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// 当前状态筛选值
let currentLinkStatus = -1;

// 关键词+状态联合筛选
function filterLinkList() {
    const text = document.getElementById('linkSearchInput').value.toLowerCase().trim();
    const items = document.querySelectorAll('.link-item');
    let count = 0;
    items.forEach(item => {
        const keyword = (item.getAttribute('data-keyword') || '').toLowerCase();
        const status = item.getAttribute('data-status');
        const keywordMatch = !text || keyword.indexOf(text) !== -1;
        const statusMatch = currentLinkStatus == -1 || status == currentLinkStatus;
        if (keywordMatch && statusMatch) {
            item.style.display = '';
            count++;
        } else {
            item.style.display = 'none';
        }
    });
    const resultEl = document.getElementById('linkFilterResult');
    const countEl = document.getElementById('linkFilterCount');
    if (text) {
        countEl.textContent = count;
        resultEl.classList.remove('hidden');
    } else {
        resultEl.classList.add('hidden');
    }
}

function resetLinkFilter() {
    document.getElementById('linkSearchInput').value = '';
    currentLinkStatus = -1;
    // 重置状态按钮样式
    const buttons = document.querySelectorAll('.link-filter-btn');
    buttons.forEach(btn => {
        const filterVal = btn.getAttribute('data-status-filter');
        if (filterVal == -1) {
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
        } else {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-secondary');
        }
    });
    filterLinkList();
}

// 状态筛选
function filterLinkStatus(status) {
    currentLinkStatus = status;
    const items = document.querySelectorAll('.link-item');
    items.forEach(item => {
        if (status == -1) {
            item.style.display = '';
        } else {
            item.style.display = item.getAttribute('data-status') == status ? '' : 'none';
        }
    });

    // 更新按钮样式
    const buttons = document.querySelectorAll('.link-filter-btn');
    buttons.forEach(btn => {
        const filterVal = btn.getAttribute('data-status-filter');
        if (filterVal == status) {
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
        } else {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-secondary');
        }
    });

    // 同时应用关键词筛选
    filterLinkList();
}

function showMessage(message, type = 'success') {
    const messageContainer = document.getElementById('message-container');
    const colorMap = {
        success: 'var(--primary)',
        danger: '#ef4444'
    };
    const iconMap = {
        success: 'check-circle',
        danger: 'exclamation-circle'
    };
    messageContainer.innerHTML = `
        <div class="glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid ${colorMap[type]};">
            <i class="fas fa-${iconMap[type]} mr-3" style="color: ${colorMap[type]};"></i>
            <span style="color: var(--text-primary);">${message}</span>
        </div>
    `;
    
    setTimeout(() => {
        messageContainer.innerHTML = '';
    }, 3000);
}

function reviewLink(id, status) {
    const actionText = status === 1 ? '通过' : '拒绝';
    if (!confirm(`确定要${actionText}这个友链申请吗？`)) return;

    const formData = new FormData();
    formData.append('ajax_action', 'review');
    formData.append('id', id);
    formData.append('status', status);

    fetch('link_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            // 更新状态标签
            const statusBadges = document.querySelectorAll(`[data-link-status-id="${id}"]`);
            const statusHtml = status === 1
                ? '<span class="badge badge-success"><i class="fas fa-check mr-1"></i>已通过</span>'
                : '<span class="badge badge-secondary"><i class="fas fa-times mr-1"></i>已拒绝</span>';
            statusBadges.forEach(el => el.innerHTML = statusHtml);
            // 隐藏审核按钮，保留编辑/访问/删除
            const actionBtns = document.querySelectorAll(`[data-link-actions-id="${id}"]`);
            const row = document.querySelector(`[data-link-row-id="${id}"]`);
            const linkUrl = row ? row.getAttribute('data-link-url') : '#';
            const newActionsHtml = `
                <a href="link_edit.php?id=${id}" class="btn btn-secondary text-xs py-1.5 px-3"><i class="fas fa-edit mr-1"></i>编辑</a>
                <a href="${linkUrl}" target="_blank" class="btn btn-primary text-xs py-1.5 px-3"><i class="fas fa-external-link-alt mr-1"></i>访问</a>
                <button onclick="deleteLink(${id})" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-trash mr-1"></i>删除</button>
            `;
            actionBtns.forEach(el => el.innerHTML = newActionsHtml);
            // 更新 data-status 用于筛选
            const rows = document.querySelectorAll(`[data-link-row-id="${id}"]`);
            rows.forEach(el => el.setAttribute('data-status', status));
        } else {
            showMessage(data.message, 'danger');
        }
    })
    .catch(error => {
        showMessage('网络错误，请稍后再试', 'danger');
    });
}

function deleteLink(id) {
    if (!confirm('确定要删除这个友链吗？删除后无法恢复！')) return;

    const formData = new FormData();
    formData.append('ajax_action', 'delete');
    formData.append('id', id);

    fetch('link_manage.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            const rows = document.querySelectorAll(`[data-link-row-id="${id}"]`);
            rows.forEach(el => el.remove());
        } else {
            showMessage(data.message, 'danger');
        }
    })
    .catch(error => {
        showMessage('网络错误，请稍后再试', 'danger');
    });
}
</script>

<?php include 'footer.php'; ?>
