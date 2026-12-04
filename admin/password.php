<?php
require_once 'function.php';
checkLogin();

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $message = '请填写所有字段';
        $messageType = 'danger';
    } elseif ($new_password !== $confirm_password) {
        $message = '两次输入的新密码不一致';
        $messageType = 'danger';
    } elseif (strlen($new_password) < 6) {
        $message = '新密码长度不能少于6位';
        $messageType = 'danger';
    } else {
        // 验证旧密码
        $stmt = mysqli_prepare($conn, "SELECT password FROM admin WHERE id = 1");
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $admin = mysqli_fetch_assoc($result);
        
        if ($admin && password_verify($old_password, $admin['password'])) {
            // 更新密码
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE id = 1");
            mysqli_stmt_bind_param($update_stmt, "s", $hashed_password);
            
            if (mysqli_stmt_execute($update_stmt)) {
                $message = '密码修改成功';
                $messageType = 'success';
            } else {
                $message = '密码修改失败';
                $messageType = 'danger';
            }
        } else {
            $message = '旧密码错误';
            $messageType = 'danger';
        }
    }
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-lock text-xl" style="color: var(--primary);"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold" style="color: var(--text-primary);">修改密码</h1>
                <p style="color: var(--text-secondary);">修改管理员登录密码</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid <?php echo $messageType === 'success' ? 'var(--primary)' : '#ef4444'; ?>;">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> mr-3" style="color: <?php echo $messageType === 'success' ? 'var(--primary)' : '#ef4444'; ?>;"></i>
        <span style="color: var(--text-primary);"><?php echo $message; ?></span>
    </div>
    <?php endif; ?>

    <div class="glass-card rounded-2xl p-6">
        <form method="post" class="max-w-md">
            <div class="space-y-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">旧密码</label>
                    <input type="password" name="old_password" required class="form-input" placeholder="请输入旧密码">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">新密码</label>
                    <input type="password" name="new_password" required class="form-input" placeholder="请输入新密码（至少6位）">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">确认新密码</label>
                    <input type="password" name="confirm_password" required class="form-input" placeholder="请再次输入新密码">
                </div>
                <div class="flex items-center gap-4">
                    <button type="submit" class="btn btn-primary px-6 py-3">
                        <i class="fas fa-save mr-2"></i> 修改密码
                    </button>
                    <a href="index.php" class="btn btn-secondary px-6 py-3">
                        返回首页
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
