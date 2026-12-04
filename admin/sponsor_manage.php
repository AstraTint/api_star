<?php
require_once 'function.php';
checkLogin();
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);

// 删除操作
if (isset($_GET['del']) && is_numeric($_GET['del'])) {
    $id = intval($_GET['del']);
    mysqli_query($conn, "DELETE FROM sponsor WHERE id = $id");
    $_SESSION['admin_success_msg'] = '删除成功';
    header('Location: sponsor_manage.php');
    exit;
}

$list = [];
$result = mysqli_query($conn, "SELECT * FROM sponsor ORDER BY sort DESC, id DESC");
while ($row = mysqli_fetch_assoc($result)) {
    $list[] = $row;
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);">赞助者管理</h1>
                <p style="color: var(--text-secondary);">管理前台展示的赞助者列表</p>
            </div>
            <div class="flex gap-2">
                <a href="sponsor_edit.php" class="btn btn-primary whitespace-nowrap">
                    <i class="fas fa-plus mr-1"></i> 添加赞助者
                </a>
            </div>
        </div>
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
                    <input type="text" id="sponsorSearchInput" placeholder="输入关键词搜索..." oninput="filterSponsorList()" class="form-input text-sm" style="padding-left: 32px;">
                </div>
            </div>
            <div class="sm:col-span-5">
                <button onclick="resetSponsorFilter()" class="btn btn-secondary text-sm py-2 w-full">
                    <i class="fas fa-rotate-left mr-1.5 text-xs"></i> 重置
                </button>
            </div>
        </div>
        <p id="sponsorFilterResult" class="mt-3 text-xs hidden" style="color: var(--text-secondary);">找到 <span id="sponsorFilterCount" class="font-medium" style="color: var(--primary);">0</span> 条记录</p>
    </div>

    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($list)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-users text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无赞助者数据</p>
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
                                    <i class="fas fa-image mr-2" style="color: var(--primary);"></i>
                                    头像
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-user mr-2" style="color: var(--primary);"></i>
                                    昵称
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-money-bill-wave mr-2" style="color: var(--primary);"></i>
                                    金额
                                </div>
                            </th>
                            <th>
                                <div class="flex items-center">
                                    <i class="fas fa-sort mr-2" style="color: var(--primary);"></i>
                                    排序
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
                        <?php $index = 1; foreach ($list as $item): ?>
                        <tr class="sponsor-item" data-keyword="<?php echo mb_strtolower(xssFilter($item['name']) . ' ' . xssFilter($item['qq'])); ?>">
                            <td class="whitespace-nowrap font-medium"><?php echo $index++; ?></td>
                            <td>
                                <?php $qq_avatar = !empty($item['qq']) ? 'https://q1.qlogo.cn/g?b=qq&nk=' . $item['qq'] . '&s=100' : ''; ?>
                                <?php if (!empty($item['avatar'])): ?>
                                <img 
                                    src="<?php echo xssFilter($item['avatar']); ?>" 
                                    class="w-10 h-10 rounded-full object-cover"
                                    alt="头像"
                                    style="border: 1px solid var(--border-color);"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                >
                                <span 
                                    class="w-10 h-10 rounded-full flex items-center justify-center text-xs hidden"
                                    style="background: var(--bg-secondary); color: var(--text-secondary);"
                                >
                                    <i class="fas fa-user"></i>
                                </span>
                                <?php elseif ($qq_avatar): ?>
                                <img 
                                    src="<?php echo $qq_avatar; ?>" 
                                    class="w-10 h-10 rounded-full object-cover"
                                    alt="头像"
                                    style="border: 1px solid var(--border-color);"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                >
                                <span 
                                    class="w-10 h-10 rounded-full flex items-center justify-center text-xs hidden"
                                    style="background: var(--bg-secondary); color: var(--text-secondary);"
                                >
                                    <i class="fas fa-user"></i>
                                </span>
                                <?php else: ?>
                                <span class="w-10 h-10 rounded-full flex items-center justify-center text-xs" style="background: var(--bg-secondary); color: var(--text-secondary);">
                                    <i class="fas fa-user"></i>
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-info">
                                    <i class="fas fa-user mr-1"></i>
                                    <?php echo xssFilter($item['name']); ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-success">
                                    <i class="fas fa-money-bill-wave mr-1"></i>
                                    ¥<?php echo $item['money']; ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge" style="background: var(--bg-secondary); color: var(--text-primary);">
                                    <i class="fas fa-sort mr-1"></i>
                                    <?php echo $item['sort']; ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <?php if ($item['status'] == 1): ?>
                                <span class="badge badge-success">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    启用
                                </span>
                                <?php else: ?>
                                <span class="badge" style="background: var(--bg-secondary); color: var(--text-secondary);">
                                    <i class="fas fa-times-circle mr-1"></i>
                                    禁用
                                </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <a href="sponsor_edit.php?id=<?php echo $item['id']; ?>" 
                                       class="btn btn-primary text-xs py-1.5 px-3">
                                        <i class="fas fa-edit mr-1"></i>
                                        编辑
                                    </a>
                                    <a href="?del=<?php echo $item['id']; ?>" 
                                       onclick="return confirm('确定删除？')"
                                       class="btn btn-danger text-xs py-1.5 px-3">
                                        <i class="fas fa-trash-alt mr-1"></i>
                                        删除
                                    </a>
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
function filterSponsorList() {
    const text = document.getElementById('sponsorSearchInput').value.toLowerCase().trim();
    const items = document.querySelectorAll('.sponsor-item');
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
    const resultEl = document.getElementById('sponsorFilterResult');
    const countEl = document.getElementById('sponsorFilterCount');
    if (text) {
        countEl.textContent = count;
        resultEl.classList.remove('hidden');
    } else {
        resultEl.classList.add('hidden');
    }
}

function resetSponsorFilter() {
    document.getElementById('sponsorSearchInput').value = '';
    filterSponsorList();
}
</script>

<?php include 'footer.php'; ?>
