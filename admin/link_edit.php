<?php
require_once 'function.php';
checkLogin();

$is_edit = false;
$link_info = [];

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM friend_links WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $link_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$link_info) {
        header('Location: link_manage.php?error=友链不存在');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $avatar = trim($_POST['avatar'] ?? '');
    $sort = intval($_POST['sort'] ?? 0);
    $status = intval($_POST['status'] ?? 1);

    if ($is_edit) {
        $stmt = mysqli_prepare($conn, "UPDATE friend_links SET name=?, url=?, description=?, avatar=?, sort=?, status=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'ssssiii', $name, $url, $description, $avatar, $sort, $status, $id);
        $success = mysqli_stmt_execute($stmt);
        $msg = '友链编辑成功';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO friend_links (name, url, description, avatar, sort, status) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssssii', $name, $url, $description, $avatar, $sort, $status);
        $success = mysqli_stmt_execute($stmt);
        $msg = '友链添加成功';
    }

    if ($success) {
        $_SESSION['admin_success_msg'] = $msg;
        header('Location: link_manage.php');
        exit;
    } else {
        $error = '操作失败：' . mysqli_error($conn);
    }
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-link text-xl" style="color: var(--primary);"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold" style="color: var(--text-primary);"><?php echo $is_edit ? '编辑友链' : '添加友链'; ?></h1>
                <p class="text-sm" style="color: var(--text-secondary);">友情链接信息管理</p>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
    <div class="glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid #ef4444;">
        <i class="fas fa-exclamation-circle mr-3" style="color: #ef4444;"></i>
        <span style="color: var(--text-primary);"><?php echo $error; ?></span>
    </div>
    <?php endif; ?>

    <form method="post" class="space-y-6">
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);">友链信息</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">网站名称 <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="name" value="<?php echo $is_edit ? xssFilter($link_info['name']) : ''; ?>" 
                        class="form-input" placeholder="请输入网站名称" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">网站地址 <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="url" value="<?php echo $is_edit ? xssFilter($link_info['url']) : ''; ?>" 
                        class="form-input" placeholder="https://" required>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">友链描述</label>
                    <textarea name="description" rows="3" class="form-input resize-none" placeholder="请输入友链描述，用于前台展示"><?php echo $is_edit ? xssFilter($link_info['description']) : ''; ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">网站头像 <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="avatar" value="<?php echo $is_edit ? xssFilter($link_info['avatar']) : ''; ?>" 
                        class="form-input" placeholder="请输入网站头像URL" required>
                    <p class="text-xs mt-1.5" style="color: var(--text-secondary);">
                        建议使用正方形图片，尺寸100x100px
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">排序</label>
                    <input type="number" name="sort" value="<?php echo $is_edit ? xssFilter($link_info['sort']) : '0'; ?>" 
                        class="form-input" placeholder="数字越小越靠前">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">状态</label>
                    <select name="status" class="form-input">
                        <option value="1" <?php echo $is_edit && $link_info['status'] == 1 ? 'selected' : ''; ?>>启用</option>
                        <option value="0" <?php echo $is_edit && $link_info['status'] == 0 ? 'selected' : ''; ?>>禁用</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="btn btn-primary px-6 py-3"><?php echo $is_edit ? '保存修改' : '添加友链'; ?></button>
            <a href="link_manage.php" class="btn btn-secondary px-6 py-3">取消</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>
