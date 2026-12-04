<?php
require_once 'function.php';
checkLogin();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: black.php');
    exit;
}

$id = (int)$_GET['id'];
$item = null;

// 获取当前记录
$res = mysqli_query($conn, "SELECT * FROM ip_blacklist WHERE id = $id LIMIT 1");
if (mysqli_num_rows($res) > 0) {
    $item = mysqli_fetch_assoc($res);
} else {
    header('Location: black.php?error=记录不存在');
    exit;
}

// 提交修改
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip     = trim($_POST['ip']);
    $reason = trim($_POST['reason']);
    $expire = (int)$_POST['expire'];

    $now = time();
    $expire_at = $expire > 0 ? $now + $expire : null;

    $stmt = mysqli_prepare($conn, "
        UPDATE ip_blacklist 
        SET ip=?, reason=?, expire_at=? 
        WHERE id=?
    ");
    mysqli_stmt_bind_param($stmt, "ssii", $ip, $reason, $expire_at, $id);
    mysqli_stmt_execute($stmt);

    $_SESSION['admin_success_msg'] = '修改成功';
    header('Location: black.php');
    exit;
}
?>

<?php include 'header.php'; ?>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-gray-800 mb-2">修改 IP 黑名单</h1>
    <p class="text-gray-500">编辑拉黑信息</p>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-lg mx-auto">
    <form method="post">
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">IP 地址</label>
            <input 
                type="text" 
                name="ip" 
                required 
                value="<?php echo xssFilter($item['ip']); ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2"
            >
        </div>

        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">拉黑原因</label>
            <input 
                type="text" 
                name="reason" 
                value="<?php echo xssFilter($item['reason']); ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2"
            >
        </div>

        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-1">过期时间（秒）0=永久</label>
            <input 
                type="number" 
                name="expire" 
                value="<?php echo $item['expire_at'] ? max(0, $item['expire_at'] - time()) : 0; ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2"
            >
            <div class="text-xs text-gray-500 mt-1">3600=1小时，86400=1天，0=永久</div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="black.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">取消</a>
            <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90">保存修改</button>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>
