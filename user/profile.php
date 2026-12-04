<?php
define('IN_USER', true);
session_start();
require_once '../function.php';

// 检查登录
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];
$user_nickname = $_SESSION['user_nickname'];
$user_qq = $_SESSION['user_qq'];

// 获取当前头像
$current_avatar = '';
$stmt = mysqli_prepare($conn, "SELECT avatar FROM user WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$avatar_res = mysqli_stmt_get_result($stmt);
if ($avatar_res && $avatar_row = mysqli_fetch_assoc($avatar_res)) {
    $current_avatar = $avatar_row['avatar'] ?? '';
}
mysqli_stmt_close($stmt);

// 修改头像
$avatar_success = '';
$avatar_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {
    $new_avatar = trim($_POST['new_avatar'] ?? '');
    if (empty($new_avatar)) {
        $avatar_error = '头像地址不能为空';
    } elseif (!filter_var($new_avatar, FILTER_VALIDATE_URL)) {
        $avatar_error = '请输入正确的URL地址';
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE user SET avatar = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $new_avatar, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['user_avatar'] = $new_avatar;
            $current_avatar = $new_avatar;
            $avatar_success = '头像修改成功';
        } else {
            $avatar_error = '修改失败，请稍后重试';
        }
    }
}

// 修改昵称
$nick_success = '';
$nick_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_nickname'])) {
    $new_nickname = trim($_POST['new_nickname'] ?? '');
    if (empty($new_nickname)) {
        $nick_error = '昵称不能为空';
    } elseif (mb_strlen($new_nickname) > 20) {
        $nick_error = '昵称不能超过20个字符';
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE user SET nickname = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $new_nickname, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['user_nickname'] = $new_nickname;
            $user_nickname = $new_nickname;
            $nick_success = '昵称修改成功';
        } else {
            $nick_error = '修改失败，请稍后重试';
        }
    }
}

// 修改密码
$pwd_success = '';
$pwd_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $old_password = trim($_POST['old_password'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (empty($old_password)) {
        $pwd_error = '请输入原密码';
    } elseif (empty($new_password)) {
        $pwd_error = '请输入新密码';
    } elseif (empty($confirm_password)) {
        $pwd_error = '请确认新密码';
    } elseif ($new_password !== $confirm_password) {
        $pwd_error = '两次输入的密码不一致';
    } elseif (strlen($new_password) < 6) {
        $pwd_error = '密码长度不能少于6位';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT password FROM user WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user_info = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$user_info || !password_verify($old_password, $user_info['password'])) {
            $pwd_error = '原密码不正确';
        } else {
            $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $new_hashed_password, $user_id);
            if (mysqli_stmt_execute($stmt)) {
                $pwd_success = '密码修改成功，请重新登录';
            } else {
                $pwd_error = '修改失败，请稍后重试';
            }
        }
    }
}

require_once 'header.php';

if (!$is_mobile):
?>
<!-- ==================== 电脑端：修改资料 ==================== -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <!-- 左：头像（占 1 列） -->
    <div class="pc-card" style="align-self:start;">
        <div class="pc-card-header">
            <div class="card-icon" style="background:rgba(168,85,247,0.10);color:#a855f7;">
                <i class="fas fa-image"></i>
            </div>
            <h3>头像</h3>
        </div>
        <div class="pc-card-body">
            <?php if ($avatar_success): ?>
            <div class="pc-alert pc-alert-success" style="margin-bottom:16px;">
                <i class="fas fa-check-circle"></i><?php echo $avatar_success; ?>
            </div>
            <?php endif; ?>
            <?php if ($avatar_error): ?>
            <div class="pc-alert pc-alert-error" style="margin-bottom:16px;">
                <i class="fas fa-exclamation-circle"></i><?php echo $avatar_error; ?>
            </div>
            <?php endif; ?>

            <?php
            $preview_avatar = !empty($current_avatar) ? $current_avatar : ($user_qq ? "https://q1.qlogo.cn/g?b=qq&nk=" . $user_qq . "&s=640" : '');
            ?>
            <div style="text-align:center;padding:24px 16px;background:#f8fafc;border-radius:10px;margin-bottom:20px;">
                <?php if ($preview_avatar): ?>
                <img id="avatarPreview" src="<?php echo htmlspecialchars($preview_avatar); ?>" alt="头像预览"
                     style="width:88px;height:88px;border-radius:20px;object-fit:cover;border:2px solid #fff;box-shadow:0 4px 14px -4px rgba(15,23,42,0.18);"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <?php endif; ?>
                <div id="avatarFallback"
                     style="display:none;width:88px;height:88px;border-radius:20px;background:linear-gradient(135deg,#6366f1,#8b5cf6);align-items:center;justify-content:center;color:#fff;margin:0 auto;">
                    <i class="fas fa-user" style="font-size:32px"></i>
                </div>
                <p style="margin-top:12px;font-size:12px;color:#64748b;">当前头像</p>
            </div>

            <form method="post" id="avatarForm">
                <div style="margin-bottom:16px;">
                    <label class="pc-form-label">头像图片地址</label>
                    <input type="url" name="new_avatar" id="avatarInput"
                           value="<?php echo htmlspecialchars($current_avatar); ?>"
                           class="pc-form-input" placeholder="https://..." oninput="previewAvatar()">
                </div>
                <button type="submit" name="update_avatar" class="pc-btn pc-btn-primary" style="width:100%;">
                    <i class="fas fa-save"></i>保存头像
                </button>
            </form>
        </div>
    </div>

    <!-- 右：昵称 + 密码（占 2 列） -->
    <div class="lg:col-span-2 space-y-5">

        <!-- 昵称 -->
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(99,102,241,0.10);color:#6366f1;">
                    <i class="fas fa-user-edit"></i>
                </div>
                <h3>基本资料</h3>
            </div>
            <div class="pc-card-body">
                <?php if ($nick_success): ?>
                <div class="pc-alert pc-alert-success" style="margin-bottom:16px;">
                    <i class="fas fa-check-circle"></i><?php echo $nick_success; ?>
                </div>
                <?php endif; ?>
                <?php if ($nick_error): ?>
                <div class="pc-alert pc-alert-error" style="margin-bottom:16px;">
                    <i class="fas fa-exclamation-circle"></i><?php echo $nick_error; ?>
                </div>
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
                    <div style="padding:14px 16px;background:#f8fafc;border-radius:10px;">
                        <div style="font-size:12px;color:#64748b;margin-bottom:4px;">当前昵称</div>
                        <div style="font-size:14px;font-weight:600;color:#0f172a;">
                            <?php echo htmlspecialchars($user_nickname); ?>
                        </div>
                    </div>
                    <div style="padding:14px 16px;background:#f8fafc;border-radius:10px;">
                        <div style="font-size:12px;color:#64748b;margin-bottom:4px;">QQ 号</div>
                        <div style="font-size:14px;font-weight:600;color:#0f172a;">
                            <?php echo htmlspecialchars($user_qq); ?>
                            <span style="font-size:11px;font-weight:400;color:#94a3b8;margin-left:4px;">不可修改</span>
                        </div>
                    </div>
                </div>

                <form method="post">
                    <div style="margin-bottom:16px;">
                        <label class="pc-form-label">新昵称</label>
                        <input type="text" name="new_nickname"
                               value="<?php echo htmlspecialchars($user_nickname); ?>"
                               class="pc-form-input" placeholder="请输入新昵称" maxlength="20" required>
                    </div>
                    <button type="submit" name="update_nickname" class="pc-btn pc-btn-primary">
                        <i class="fas fa-save"></i>保存修改
                    </button>
                </form>
            </div>
        </div>

        <!-- 密码 -->
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(239,68,68,0.10);color:#ef4444;">
                    <i class="fas fa-lock"></i>
                </div>
                <h3>修改密码</h3>
            </div>
            <div class="pc-card-body">
                <?php if ($pwd_success): ?>
                <div class="pc-alert pc-alert-success" style="margin-bottom:16px;">
                    <i class="fas fa-check-circle"></i><?php echo $pwd_success; ?>
                    <a href="logout.php" style="color:#6366f1;margin-left:8px;text-decoration:none;font-weight:500;">重新登录 →</a>
                </div>
                <?php endif; ?>
                <?php if ($pwd_error): ?>
                <div class="pc-alert pc-alert-error" style="margin-bottom:16px;">
                    <i class="fas fa-exclamation-circle"></i><?php echo $pwd_error; ?>
                </div>
                <?php endif; ?>

                <form method="post">
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:16px;">
                        <div>
                            <label class="pc-form-label">原密码</label>
                            <input type="password" name="old_password" class="pc-form-input"
                                   placeholder="原密码" required>
                        </div>
                        <div>
                            <label class="pc-form-label">新密码</label>
                            <input type="password" name="new_password" class="pc-form-input"
                                   placeholder="至少 6 位" required>
                        </div>
                        <div>
                            <label class="pc-form-label">确认新密码</label>
                            <input type="password" name="confirm_password" class="pc-form-input"
                                   placeholder="再输一次" required>
                        </div>
                    </div>
                    <button type="submit" name="update_password" class="pc-btn pc-btn-primary">
                        <i class="fas fa-key"></i>修改密码
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

<?php else: ?>
<!-- ==================== 手机端：修改资料（匹配新下拉菜单风格） ==================== -->
<main class="mobile-main"><div class="mobile-container">
<div class="space-y-4">
    <!-- 用户信息 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-user text-blue-500 mr-2"></i> 基本信息
        </h3>
        <div class="space-y-2">
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <span class="text-sm text-gray-500">账号（QQ）</span>
                <span class="text-sm font-medium text-gray-800"><?php echo $user_qq; ?> <span class="text-gray-400">(不可修改)</span></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <span class="text-sm text-gray-500">邮箱</span>
                <span class="text-sm font-medium text-gray-800"><?php echo $user_email; ?> <span class="text-gray-400">(不可修改)</span></span>
            </div>
            <div class="flex items-center justify-between py-2">
                <span class="text-sm text-gray-500">昵称</span>
                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($user_nickname); ?></span>
            </div>
        </div>
    </div>

    <!-- 修改头像 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-image text-purple-500 mr-2"></i> 修改头像
        </h3>
        <?php if ($avatar_success): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 rounded-lg p-3 mb-3 text-sm flex items-center"><i class="fas fa-check-circle mr-2"></i> <?php echo $avatar_success; ?></div>
        </div></main>
<?php endif; ?>
        <?php if ($avatar_error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-3 text-sm flex items-center"><i class="fas fa-exclamation-circle mr-2"></i> <?php echo $avatar_error; ?></div>
        <?php endif; ?>
        <div class="flex items-center gap-4 mb-3">
            <?php
            $mobile_preview_avatar = !empty($current_avatar) ? $current_avatar : ($user_qq ? "https://q1.qlogo.cn/g?b=qq&nk=" . $user_qq . "&s=640" : '');
            ?>
            <div class="flex-shrink-0">
                <?php if ($mobile_preview_avatar): ?>
                    <img id="mobileAvatarPreview" src="<?php echo htmlspecialchars($mobile_preview_avatar); ?>" alt="头像预览" class="w-16 h-16 rounded-xl object-cover border-2 border-purple-100" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <?php endif; ?>
                <div id="mobileAvatarFallback" style="display:none;width:64px;height:64px;border-radius:12px;background:linear-gradient(135deg,#6366f1,#8b5cf6);align-items:center;justify-content:center;color:white;">
                    <i class="fas fa-user" style="font-size:22px"></i>
                </div>
            </div>
            <div class="text-xs text-gray-400 flex-1">当前头像预览</div>
        </div>
        <form method="post">
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">头像URL</label>
                <input type="url" name="new_avatar" id="mobileAvatarInput" value="<?php echo htmlspecialchars($current_avatar); ?>"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-500 transition-all"
                    placeholder="请输入头像图片URL">
            </div>
            <button type="submit" name="update_avatar" class="w-full py-2.5 bg-purple-500 text-white rounded-xl text-sm font-semibold hover:bg-purple-600 transition-colors shadow-sm shadow-purple-200">
                保存头像
            </button>
        </form>
    </div>

    <!-- 修改昵称 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-edit text-blue-500 mr-2"></i> 修改昵称
        </h3>
        <?php if ($nick_success): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 rounded-lg p-3 mb-3 text-sm flex items-center"><i class="fas fa-check-circle mr-2"></i> <?php echo $nick_success; ?></div>
        <?php endif; ?>
        <?php if ($nick_error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-3 text-sm flex items-center"><i class="fas fa-exclamation-circle mr-2"></i> <?php echo $nick_error; ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="flex items-center gap-3">
                <input type="text" name="new_nickname" value="<?php echo htmlspecialchars($user_nickname); ?>"
                    class="flex-1 border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                    placeholder="请输入新昵称" maxlength="20" required>
                <button type="submit" name="update_nickname" class="px-5 py-2.5 bg-blue-500 text-white rounded-xl text-sm font-semibold hover:bg-blue-600 transition-colors shadow-sm shadow-blue-200">
                    保存
                </button>
            </div>
        </form>
    </div>

    <!-- 修改密码 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-lock text-blue-500 mr-2"></i> 修改密码
        </h3>
        <?php if ($pwd_success): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 rounded-lg p-3 mb-3 text-sm flex items-center">
                <i class="fas fa-check-circle mr-2"></i> <?php echo $pwd_success; ?>
                <a href="logout.php" class="text-blue-500 ml-2 hover:underline font-medium">重新登录</a>
            </div>
        <?php endif; ?>
        <?php if ($pwd_error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-3 text-sm flex items-center"><i class="fas fa-exclamation-circle mr-2"></i> <?php echo $pwd_error; ?></div>
        <?php endif; ?>
        <form method="post" class="space-y-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">原密码 <span class="text-red-500">*</span></label>
                <input type="password" name="old_password"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                    placeholder="请输入原密码" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">新密码 <span class="text-red-500">*</span></label>
                <input type="password" name="new_password"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                    placeholder="请输入新密码（至少6位）" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">确认密码 <span class="text-red-500">*</span></label>
                <input type="password" name="confirm_password"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                    placeholder="请再次输入新密码" required>
            </div>
            <button type="submit" name="update_password" class="w-full py-2.5 bg-blue-500 text-white rounded-xl text-sm font-semibold hover:bg-blue-600 transition-colors shadow-sm shadow-blue-200">
                修改密码
            </button>
        </form>
    </div>
</div>

<?php endif; ?>
<script>
function previewAvatar() {
    var input = document.getElementById('avatarInput');
    if (input) {
        var url = input.value.trim();
        var preview = document.getElementById('avatarPreview');
        var fallback = document.getElementById('avatarFallback');
        if (url && preview) {
            preview.src = url;
            preview.style.display = 'block';
            if (fallback) fallback.style.display = 'none';
        } else if (preview) {
            preview.style.display = 'none';
            if (fallback) fallback.style.display = 'flex';
        }
    }
}
</script>
<?php require_once 'footer.php'; ?>
