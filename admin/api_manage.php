<?php
require_once 'function.php';
checkLogin();
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);

// 获取所有API（全量加载，前端筛选）
$list = [];
if (!defined('DB_CONNECT_ERROR') || !DB_CONNECT_ERROR) {
    $sql = "SELECT * FROM api_list ORDER BY id DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats = getApiStats($row['id']);
        $row['total_call'] = $stats['total'];
        $row['today_call'] = $stats['today'];
        $list[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                    <i class="fas fa-th-list text-xl" style="color: var(--primary);"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold" style="color: var(--text-primary);"><?php echo htmlspecialchars($config['site_name']); ?>-接口管理</h1>
                    <p style="color: var(--text-secondary);">管理所有API接口</p>
                </div>
            </div>
            <a href="api_edit.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                添加接口
            </a>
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
                    <input type="text" id="apiSearchInput" placeholder="输入关键词搜索..." oninput="filterApiList()" class="form-input text-sm" style="padding-left: 32px;">
                </div>
            </div>
            <div class="sm:col-span-5">
                <button onclick="resetApiFilter()" class="btn btn-secondary text-sm py-2 w-full">
                    <i class="fas fa-rotate-left mr-1.5 text-xs"></i> 重置
                </button>
            </div>
        </div>
        <p id="apiFilterResult" class="mt-3 text-xs hidden" style="color: var(--text-secondary);">找到 <span id="apiFilterCount" class="font-medium" style="color: var(--primary);">0</span> 条记录</p>
    </div>

    <div id="message-container" class="mb-6"></div>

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

    <!-- API列表 -->
    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($list)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-inbox text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无API接口，点击右上角添加</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-list-ol mr-2" style="color: var(--primary);"></i>
                                    序号
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-link mr-2" style="color: var(--primary);"></i>
                                    名称
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-exchange-alt mr-2" style="color: var(--primary);"></i>
                                    方式
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-chart-line mr-2" style="color: var(--primary);"></i>
                                    总调
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-day mr-2" style="color: var(--primary);"></i>
                                    今调
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-toggle-on mr-2" style="color: var(--primary);"></i>
                                    状态
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-ellipsis-v mr-2" style="color: var(--primary);"></i>
                                    操作
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $index = count($list); foreach ($list as $item): 
                            $method = $item['method'];
                            switch ($method) {
                                case 'GET':
                                    $method_color = 'badge-success';
                                    break;
                                case 'POST':
                                    $method_color = 'badge-info';
                                    break;
                                case 'PUT':
                                    $method_color = 'badge-warning';
                                    break;
                                case 'DELETE':
                                    $method_color = 'badge-danger';
                                    break;
                                default:
                                    $method_color = 'badge-secondary';
                                    break;
                            }

                            // 状态文字与颜色
                            if ($item['status'] == 1) {
                                $status_text = '免费';
                                $status_label_class = 'badge-success';
                                $next_status = 2;
                                $next_status_text = '设为需APIKey';
                            } elseif ($item['status'] == 2) {
                                $status_text = '需要APIKey';
                                $status_label_class = 'badge-warning';
                                $next_status = 3;
                                $next_status_text = '设为赞助专属';
                            } elseif ($item['status'] == 3) {
                                $status_text = '赞助专属';
                                $status_label_class = 'badge-purple';
                                $next_status = 0;
                                $next_status_text = '设为已下架';
                            } else {
                                $status_text = '已下架';
                                $status_label_class = 'badge-danger';
                                $next_status = 1;
                                $next_status_text = '设为免费';
                            }
                        ?>
                        <tr class="api-item" data-keyword="<?php echo mb_strtolower(xssFilter($item['name']) . ' ' . xssFilter($item['description'] ?: '')); ?>">
                            <td class="whitespace-nowrap font-medium"><?php echo $index--; ?></td>
                            <td>
                                <span class="badge badge-info">
                                    <i class="fas fa-link mr-1"></i>
                                    <?php echo xssFilter($item['name']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo $method_color; ?> whitespace-nowrap">
                                    <i class="fas fa-exchange-alt mr-1"></i>
                                    <?php echo $item['method']; ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-success">
                                    <i class="fas fa-chart-line mr-1"></i>
                                    <?php echo $item['total_call']; ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-warning">
                                    <i class="fas fa-calendar-day mr-1"></i>
                                    <?php echo $item['today_call']; ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <button onclick="changeApiStatus(<?php echo $item['id']; ?>, <?php echo $next_status; ?>)"
                                   class="badge <?php echo $status_label_class; ?> cursor-pointer hover:opacity-80 transition-opacity whitespace-nowrap">
                                    <i class="fas fa-toggle-on mr-1"></i>
                                    <?php echo $status_text; ?>
                                </button>
                            </td>
                            <td>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <a href="api_edit.php?id=<?php echo $item['id']; ?>" 
                                       class="btn btn-secondary text-xs py-1.5 px-3">
                                        <i class="fas fa-edit mr-1"></i>
                                        编辑
                                    </a>
                                    <a href="../detail.php?id=<?php echo $item['id']; ?>" target="_blank"
                                       class="btn btn-primary text-xs py-1.5 px-3">
                                        <i class="fas fa-eye mr-1"></i>
                                        查看
                                    </a>
                                    <button onclick="deleteApi(<?php echo $item['id']; ?>)" 
                                       class="btn btn-danger text-xs py-1.5 px-3">
                                        <i class="fas fa-trash-alt mr-1"></i>
                                        删除
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function filterApiList() {
    const text = document.getElementById('apiSearchInput').value.toLowerCase().trim();
    const items = document.querySelectorAll('.api-item');
    let count = 0;
    items.forEach(item => {
        const keyword = (item.getAttribute('data-keyword') || '').toLowerCase();
        if (!text || keyword.indexOf(text) !== -1) {
            item.style.display = '';
            count++;
        } else {
            item.style.display = 'none';
        }
    });
    const resultEl = document.getElementById('apiFilterResult');
    const countEl = document.getElementById('apiFilterCount');
    if (text) {
        countEl.textContent = count;
        resultEl.classList.remove('hidden');
    } else {
        resultEl.classList.add('hidden');
    }
}

function resetApiFilter() {
    document.getElementById('apiSearchInput').value = '';
    filterApiList();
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
    
    // 3秒后自动隐藏
    setTimeout(() => {
        messageContainer.innerHTML = '';
    }, 3000);
}

function changeApiStatus(id, status) {
    const formData = new FormData();
    formData.append('action', 'status');
    formData.append('id', id);
    formData.append('status', status);
    
    fetch('api/api_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            // 刷新页面以更新状态
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showMessage(data.message, 'danger');
        }
    })
    .catch(error => {
        showMessage('网络错误，请稍后再试', 'danger');
    });
}

function deleteApi(id) {
    if (!confirm('确定要删除这个接口吗？删除后无法恢复！')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);
    
    fetch('api/api_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            // 刷新页面以更新列表
            setTimeout(() => {
                location.reload();
            }, 1000);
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
