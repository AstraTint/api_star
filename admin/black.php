<?php
require_once 'function.php';
checkLogin();
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);

// 处理删除（解封）
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM ip_blacklist WHERE id = {$id}");
    $_SESSION['admin_success_msg'] = '解封成功';
    header('Location: black.php');
    exit;
}

// 处理添加拉黑
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ip'])) {
    $ip = trim($_POST['ip']);
    $reason = trim($_POST['reason']);
    $expire = intval($_POST['expire']); // 0=永久

    $now = time();
    $expire_at = $expire > 0 ? $now + $expire : null;

    $stmt = mysqli_prepare($conn, "REPLACE INTO ip_blacklist (ip, reason, created_at, expire_at) VALUES (?,?,?,?)");
    mysqli_stmt_bind_param($stmt, "ssii", $ip, $reason, $now, $expire_at);
    mysqli_stmt_execute($stmt);

    $_SESSION['admin_success_msg'] = '拉黑成功';
    header('Location: black.php');
    exit;
}

// 获取黑名单列表
$keyword = trim($_GET['keyword'] ?? '');
$where = '';
if ($keyword) {
    $k = mysqli_real_escape_string($conn, $keyword);
    $where = " WHERE ip LIKE '%$k%' OR reason LIKE '%$k%'";
}

$list = [];
$result = mysqli_query($conn, "SELECT * FROM ip_blacklist" . $where . " ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($result)) {
    $list[] = $row;
}
?>

<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);">IP 黑名单管理</h1>
                <p style="color: var(--text-secondary);">把他们关进小黑屋！</p>
            </div>
            <div class="flex gap-2">
                <?php if ($keyword): ?>
                    <span class="badge badge-info text-sm">
                        <i class="fas fa-search mr-1"></i> 搜索结果: <?php echo xssFilter($keyword); ?>
                    </span>
                <?php endif; ?>
                <button onclick="document.getElementById('addModal').classList.remove('hidden')"
                    class="btn btn-danger whitespace-nowrap">
                    <i class="fas fa-ban mr-1"></i> 拉黑 IP
                </button>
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

    <!-- 黑名单列表 -->
    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($list)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-shield-alt text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无拉黑 IP</p>
            </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>IP 地址</th>
                        <th>拉黑原因</th>
                        <th>拉黑时间</th>
                        <th>过期时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $index = 1; foreach ($list as $item): ?>
                    <tr>
                        <td class="whitespace-nowrap"><?php echo $index++; ?></td>
                        <td class="font-medium whitespace-nowrap" style="color: var(--text-primary);"><?php echo xssFilter($item['ip']); ?></td>
                        <td class="whitespace-nowrap" style="color: var(--text-secondary);"><?php echo xssFilter($item['reason'] ?: '无'); ?></td>
                        <td class="whitespace-nowrap" style="color: var(--text-secondary);"><?php echo date('Y-m-d H:i:s', $item['created_at']); ?></td>
                        <td class="whitespace-nowrap">
                            <?php if ($item['expire_at']): ?>
                                <span style="color: var(--text-secondary);"><?php echo date('Y-m-d H:i:s', $item['expire_at']); ?></span>
                            <?php else: ?>
                                <span style="color: #ef4444;">永久</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="flex flex-col gap-2 text-sm">
                                <a href="black_edit.php?id=<?php echo $item['id']; ?>" class="hover:opacity-80 transition-opacity" style="color: var(--primary);">修改</a>
                                <a href="?delete=<?php echo $item['id']; ?>"
                                   onclick="return confirm('确定要解封该 IP 吗？')"
                                   class="hover:opacity-80 transition-opacity"
                                   style="color: #ef4444;">
                                    解封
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

<!-- 添加拉黑弹窗 -->
<div id="addModal" class="fixed inset-0 bg-black/40 z-50 hidden flex items-center justify-center">
    <div class="glass-card rounded-2xl w-full max-w-lg p-6 mx-4">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold" style="color: var(--text-primary);">拉黑 IP</h3>
            <button onclick="document.getElementById('addModal').classList.add('hidden')" style="color: var(--text-secondary);">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="post">
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">IP 地址</label>
                <input type="text" name="ip" required placeholder="例如：192.168.1.100"
                       class="form-input">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">拉黑原因</label>
                <input type="text" name="reason" placeholder="选填"
                       class="form-input">
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">过期时间（秒）0=永久</label>
                <input type="number" name="expire" value="0"
                       class="form-input">
                <div class="text-xs mt-2" style="color: var(--text-secondary);">3600=1小时，86400=1天，0=永久</div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn btn-danger">确认拉黑</button>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
