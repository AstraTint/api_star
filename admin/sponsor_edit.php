<?php
require_once 'function.php';
checkLogin();

// AJAX检查QQ是否已注册
if (isset($_GET['check_qq'])) {
    header('Content-Type: application/json');
    $qq = trim($_GET['check_qq']);
    $stmt = mysqli_prepare($conn, "SELECT nickname FROM user WHERE qq = ? AND status = 1");
    mysqli_stmt_bind_param($stmt, 's', $qq);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    echo json_encode(['registered' => !!$user, 'nickname' => $user['nickname'] ?? '']);
    exit;
}

$is_edit = false;
$sponsor_info = [];
$qq_registered = false;
$qq_nickname = '';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM sponsor WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $sponsor_info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$sponsor_info) {
        header('Location: sponsor_manage.php?error=赞助者不存在');
        exit;
    }

    // 编辑时检查该QQ是否已注册
    if (!empty($sponsor_info['qq'])) {
        $check_stmt = mysqli_prepare($conn, "SELECT nickname FROM user WHERE qq = ? AND status = 1");
        mysqli_stmt_bind_param($check_stmt, 's', $sponsor_info['qq']);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $check_user = mysqli_fetch_assoc($check_result);
        if ($check_user) {
            $qq_registered = true;
            $qq_nickname = $check_user['nickname'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qq = trim($_POST['qq'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $money = floatval(trim($_POST['money'] ?? '0.01'));
    $sort = intval($_POST['sort'] ?? 0);
    $status = intval($_POST['status'] ?? 1);
    $create_time = trim($_POST['create_time'] ?? '');

    // 转换 datetime-local 格式到 MySQL 格式
    if (!empty($create_time)) {
        $create_time = str_replace('T', ' ', $create_time) . ':00';
    }

    // 校验QQ号
    if (empty($qq)) {
        $error = '请输入QQ号';
    } elseif (!preg_match('/^[1-9][0-9]{4,14}$/', $qq)) {
        $error = 'QQ号格式不正确';
    } else {
        // 检查QQ号是否已被其他赞助者使用（编辑时排除自己）
        if ($is_edit) {
            $check_stmt = mysqli_prepare($conn, "SELECT id FROM sponsor WHERE qq = ? AND id != ?");
            mysqli_stmt_bind_param($check_stmt, 'si', $qq, $id);
        } else {
            $check_stmt = mysqli_prepare($conn, "SELECT id FROM sponsor WHERE qq = ?");
            mysqli_stmt_bind_param($check_stmt, 's', $qq);
        }
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error = '该QQ号已存在于赞助者列表中';
        } else {
            // 检查用户表中是否已有该QQ
            $user_stmt = mysqli_prepare($conn, "SELECT id, nickname FROM user WHERE qq = ? AND status = 1");
            mysqli_stmt_bind_param($user_stmt, 's', $qq);
            mysqli_stmt_execute($user_stmt);
            $user_result = mysqli_stmt_get_result($user_stmt);
            $user = mysqli_fetch_assoc($user_result);

            if ($user) {
                // 已注册用户，直接使用用户表昵称
                $name = $user['nickname'];
                // 更新用户表的赞助状态和累计赞助金额
                $update_user = mysqli_prepare($conn, "UPDATE user SET is_sponsor = 1, sponsor_amount = sponsor_amount + ? WHERE id = ?");
                mysqli_stmt_bind_param($update_user, 'di', $money, $user['id']);
                mysqli_stmt_execute($update_user);
            } else {
                // QQ号未注册，需要昵称
                if (empty($name)) {
                    $error = '该QQ号未注册，请手动输入昵称';
                }
            }

            if (!isset($error)) {
                if ($is_edit) {
                    if (!empty($create_time)) {
                        $stmt = mysqli_prepare($conn, "UPDATE sponsor SET qq=?, name=?, money=?, sort=?, status=?, create_time=? WHERE id=?");
                        mysqli_stmt_bind_param($stmt, 'sssdisi', $qq, $name, $money, $sort, $status, $create_time, $id);
                    } else {
                        $stmt = mysqli_prepare($conn, "UPDATE sponsor SET qq=?, name=?, money=?, sort=?, status=? WHERE id=?");
                        mysqli_stmt_bind_param($stmt, 'sssdi', $qq, $name, $money, $sort, $status, $id);
                    }
                    $success = mysqli_stmt_execute($stmt);
                    $msg = '赞助者编辑成功';
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO sponsor (qq, name, money, sort, status) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, 'sssdi', $qq, $name, $money, $sort, $status);
                    $success = mysqli_stmt_execute($stmt);
                    $msg = '赞助者添加成功';
                }

                if ($success) {
                    $_SESSION['admin_success_msg'] = $msg;
                    header('Location: sponsor_manage.php');
                    exit;
                } else {
                    $error = '操作失败，请稍后重试';
                }
            }
        }
    }
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);"><?php echo $is_edit ? '编辑赞助者' : '添加赞助者'; ?></h1>
        <p style="color: var(--text-secondary);">输入QQ号即可自动获取头像，已注册用户自动关联账号并使用其昵称</p>
    </div>

    <?php if (isset($error)): ?>
    <div class="glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid #ef4444;">
        <i class="fas fa-exclamation-circle mr-3" style="color: #ef4444;"></i>
        <span style="color: var(--text-primary);"><?php echo xssFilter($error); ?></span>
    </div>
    <?php endif; ?>

    <form method="post" class="space-y-6" id="sponsorForm">
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);">赞助者信息</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">QQ号 <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="qq" id="qq" value="<?php echo $is_edit ? xssFilter($sponsor_info['qq']) : ''; ?>"
                        class="form-input" placeholder="请输入QQ号" required
                        onblur="fetchQQInfo()">
                    <p class="text-xs mt-2" style="color: var(--text-secondary);">输入QQ号后会自动获取头像，已注册用户自动关联账号</p>
                </div>
                <div id="nameField" style="<?php echo ($is_edit && $qq_registered) ? 'display:none;' : ''; ?>">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">昵称</label>
                    <input type="text" name="name" id="name" value="<?php echo $is_edit ? xssFilter($sponsor_info['name']) : ''; ?>"
                        class="form-input" placeholder="请输入昵称">
                    <p class="text-xs mt-2" style="color: var(--text-secondary);" id="nameHint">未注册用户需要手动输入昵称</p>
                </div>
                <div id="registeredNameField" style="<?php echo ($is_edit && $qq_registered) ? '' : 'display:none;'; ?>">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">昵称（已注册，自动获取）</label>
                    <div class="form-input" style="background: var(--bg-secondary);" id="registeredName">
                        <?php echo $is_edit && $qq_registered ? xssFilter($qq_nickname) : ''; ?>
                    </div>
                    <p class="text-xs mt-2" style="color: var(--text-secondary);">该QQ已注册，自动使用用户表昵称</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">赞助金额</label>
                    <input type="number" name="money" value="<?php echo $is_edit ? xssFilter($sponsor_info['money']) : '0.01'; ?>"
                        class="form-input" placeholder="0.01" step="0.01" min="0">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">排序</label>
                    <input type="number" name="sort" value="<?php echo $is_edit ? xssFilter($sponsor_info['sort']) : '0'; ?>"
                        class="form-input" placeholder="数字越小越靠前">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">状态</label>
                    <select name="status" class="form-input">
                        <option value="1" <?php echo $is_edit && $sponsor_info['status'] == 1 ? 'selected' : ''; ?>>启用</option>
                        <option value="0" <?php echo $is_edit && $sponsor_info['status'] == 0 ? 'selected' : ''; ?>>禁用</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">赞助时间</label>
                    <input type="datetime-local" name="create_time"
                           value="<?php echo $is_edit && !empty($sponsor_info['create_time']) ? date('Y-m-d\TH:i', strtotime($sponsor_info['create_time'])) : ''; ?>"
                           class="form-input">
                    <p class="text-xs mt-2" style="color: var(--text-secondary);">添加时留空将使用当前时间</p>
                </div>
            </div>

            <!-- QQ头像预览 -->
            <div class="mt-6 pt-6" style="border-top: 1px solid var(--border-color);">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">头像预览</label>
                <div id="avatarPreview" class="flex items-center gap-4">
                    <?php if ($is_edit && !empty($sponsor_info['qq'])): ?>
                        <img src="https://q1.qlogo.cn/g?b=qq&nk=<?php echo xssFilter($sponsor_info['qq']); ?>&s=640"
                            class="w-16 h-16 rounded-full object-cover" style="border: 1px solid var(--border-color);" alt="头像">
                    <?php else: ?>
                        <div class="w-16 h-16 rounded-full flex items-center justify-center" style="background: var(--bg-secondary); color: var(--text-secondary);">
                            <i class="fas fa-user text-2xl"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="btn btn-primary px-6 py-3">
                <i class="fas fa-save mr-2"></i> <?php echo $is_edit ? '保存修改' : '添加赞助者'; ?>
            </button>
            <a href="sponsor_manage.php" class="btn btn-secondary px-6 py-3">
                取消
            </a>
        </div>
    </form>
</div>

<script>
let nameRequired = <?php echo ($is_edit && $qq_registered) ? 'false' : 'true'; ?>;

function fetchQQInfo() {
    const qq = document.getElementById('qq').value.trim();
    if (qq && /^[1-9][0-9]{4,14}$/.test(qq)) {
        // 更新头像预览
        const preview = document.getElementById('avatarPreview');
        preview.innerHTML = `<img src="https://q1.qlogo.cn/g?b=qq&nk=${qq}&s=640" class="w-16 h-16 rounded-full object-cover" style="border: 1px solid var(--border-color);" alt="头像" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="w-16 h-16 rounded-full flex items-center justify-center hidden" style="background: var(--bg-secondary); color: var(--text-secondary);"><i class="fas fa-user text-2xl"></i></div>`;

        // 检查QQ是否已注册
        fetch('?check_qq=' + encodeURIComponent(qq))
            .then(r => r.json())
            .then(data => {
                const nameField = document.getElementById('nameField');
                const registeredNameField = document.getElementById('registeredNameField');
                const nameInput = document.getElementById('name');

                if (data.registered) {
                    nameField.style.display = 'none';
                    registeredNameField.style.display = '';
                    document.getElementById('registeredName').textContent = data.nickname;
                    nameInput.value = data.nickname;
                    nameRequired = false;
                } else {
                    nameField.style.display = '';
                    registeredNameField.style.display = 'none';
                    nameInput.value = '';
                    nameRequired = true;
                }
            });
    }
}

// 表单提交前验证
document.getElementById('sponsorForm').addEventListener('submit', function(e) {
    if (nameRequired) {
        const name = document.getElementById('name').value.trim();
        if (!name) {
            e.preventDefault();
            alert('该QQ号未注册，请输入昵称');
        }
    }
});
</script>

<?php include 'footer.php'; ?>
