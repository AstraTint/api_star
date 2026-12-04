<?php
define('IN_USER', true);
session_start();
require_once '../function.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];
$user_nickname = $_SESSION['user_nickname'];
$user_qq = $_SESSION['user_qq'];

$msg = '';
$msg_type = '';

// 申请新APIKey
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply') {
    $reason = trim($_POST['reason'] ?? '');
    if (empty($reason)) {
        $msg = '请填写申请原因';
        $msg_type = 'error';
    } elseif (mb_strlen($reason) > 200) {
        $msg = '申请原因不能超过200个字符';
        $msg_type = 'error';
    } else {
        $check_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM api_key WHERE user_id = ? AND status = 0");
        mysqli_stmt_bind_param($check_stmt, 'i', $user_id);
        mysqli_stmt_execute($check_stmt);
        $check_row = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt));
        if ($check_row['cnt'] >= 3) {
            $msg = '您已有3个待审核的申请，请等待审核通过后再申请';
            $msg_type = 'error';
        } else {
            $rand = uniqid() . mt_rand(10000000, 99999999);
            $api_key = strtolower(md5($user_qq . '|' . $rand));
            $stmt = mysqli_prepare($conn, "INSERT INTO api_key (api_key, qq, user_id, email, reason, status) VALUES (?, ?, ?, ?, ?, 0)");
            mysqli_stmt_bind_param($stmt, 'ssiss', $api_key, $user_qq, $user_id, $user_email, $reason);
            if (mysqli_stmt_execute($stmt)) {
                $msg = '申请已提交，请等待管理员审核';
                $msg_type = 'success';
            } else {
                $msg = '申请失败，请稍后重试';
                $msg_type = 'error';
            }
        }
    }
}

// 处理删除申请
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['key_id'])) {
    $delete_key_val = $_GET['key_id'];
    
    // 用 api_key 值来查找
    $check = mysqli_prepare($conn, "SELECT * FROM api_key WHERE api_key = ? AND qq = ?");
    mysqli_stmt_bind_param($check, 'ss', $delete_key_val, $user_qq);
    mysqli_stmt_execute($check);
    $check_result = mysqli_stmt_get_result($check);
    $row = mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check);
    
    if (!$row) {
        $check2 = mysqli_prepare($conn, "SELECT * FROM api_key WHERE api_key = ?");
        mysqli_stmt_bind_param($check2, 's', $delete_key_val);
        mysqli_stmt_execute($check2);
        $row2 = mysqli_fetch_assoc(mysqli_stmt_get_result($check2));
        mysqli_stmt_close($check2);
        if ($row2) {
            $msg = 'QQ不匹配！您的QQ: ' . $user_qq . '，记录QQ: ' . $row2['qq'];
        } else {
            $msg = '该APIKey不存在';
        }
        $msg_type = 'error';
    } elseif ($row['status'] == 4) {
        $msg = '该APIKey已在删除审核中，请等待管理员处理';
        $msg_type = 'error';
    } elseif ($row['status'] == 0) {
        $msg = '该APIKey正在申请审核中，暂时无法删除';
        $msg_type = 'error';
    } else {
        // 只更新 status，不操作 remark（表里没有这个字段）
        $safe_key = mysqli_real_escape_string($conn, $delete_key_val);
        $safe_qq = mysqli_real_escape_string($conn, $user_qq);
        $sql = "UPDATE api_key SET status = 4 WHERE api_key = '$safe_key' AND qq = '$safe_qq'";
        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_affected_rows($conn) > 0) {
            $msg = '删除申请已提交，等待管理员审核';
            $msg_type = 'success';
        } else {
            $msg = '删除申请失败: ' . mysqli_error($conn);
            $msg_type = 'error';
        }
    }
}

// 处理取消删除
if (isset($_GET['action']) && $_GET['action'] === 'cancel_delete' && isset($_GET['key_id'])) {
    $cancel_key_val = $_GET['key_id'];
    // 取消删除：把 status=4 改回 status=1（已启用）
    $safe_key = mysqli_real_escape_string($conn, $cancel_key_val);
    $safe_qq = mysqli_real_escape_string($conn, $user_qq);
    $sql = "UPDATE api_key SET status = 1 WHERE api_key = '$safe_key' AND qq = '$safe_qq' AND status = 4";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_affected_rows($conn) > 0) {
        $msg = '已取消删除申请';
        $msg_type = 'success';
    }
}

// 获取APIKey列表
$stmt = mysqli_prepare($conn, "SELECT * FROM api_key WHERE qq = ? ORDER BY create_time DESC");
mysqli_stmt_bind_param($stmt, 's', $user_qq);
mysqli_stmt_execute($stmt);
$api_keys = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// 统计
$total_keys = count($api_keys);
$pending_count = 0;
$active_count = 0;
$rejected_count = 0;
$deleting_count = 0;
foreach ($api_keys as $key) {
    if ($key['status'] == 0) $pending_count++;
    elseif ($key['status'] == 1) $active_count++;
    elseif ($key['status'] == 2) $rejected_count++;
    elseif ($key['status'] == 4) $deleting_count++;
}

require_once 'header.php';

if (!$is_mobile):
?>
<!-- ==================== 电脑端 ==================== -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(99,102,241,0.1);color:#6366f1;"><i class="fas fa-key"></i></div>
        <div><div class="pc-stat-value"><?php echo $total_keys; ?></div><div class="pc-stat-label">总密钥数</div></div>
    </div>
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fas fa-check"></i></div>
        <div><div class="pc-stat-value"><?php echo $active_count; ?></div><div class="pc-stat-label">已启用</div></div>
    </div>
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="fas fa-clock"></i></div>
        <div><div class="pc-stat-value"><?php echo $pending_count; ?></div><div class="pc-stat-label">待审核</div></div>
    </div>
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(239,68,68,0.1);color:#ef4444;"><i class="fas fa-trash-alt"></i></div>
        <div><div class="pc-stat-value"><?php echo $deleting_count; ?></div><div class="pc-stat-label">删除审核中</div></div>
    </div>
</div>

<?php if ($msg): ?>
<div class="pc-alert pc-alert-<?php echo $msg_type === 'success' ? 'success' : 'error'; ?>">
    <i class="fas fa-<?php echo $msg_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
    <?php echo $msg; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2">
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(99,102,241,0.1);color:#6366f1;"><i class="fas fa-plus-circle"></i></div>
                <h3>申请新密钥</h3>
            </div>
            <div class="pc-card-body">
                <form method="post">
                    <input type="hidden" name="action" value="apply">
                    <div class="mb-4">
                        <label class="pc-form-label">申请原因 <span style="color:#ef4444">*</span></label>
                        <textarea name="reason" rows="4" class="pc-form-input" placeholder="请说明您的使用场景和用途" required maxlength="200"></textarea>
                    </div>
                    <button type="submit" class="pc-btn pc-btn-primary" style="width:100%;padding:12px;">
                        <i class="fas fa-paper-plane"></i>提交申请
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="lg:col-span-1">
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fas fa-key"></i></div>
                <h3>我的密钥</h3>
            </div>
            <div class="pc-card-body" style="padding:0">
                <?php if (empty($api_keys)): ?>
                <div class="pc-empty-state">
                    <div class="pc-empty-state-icon"><i class="fas fa-key"></i></div>
                    <p style="font-size:14px;color:var(--text-secondary);">暂无APIKey</p>
                </div>
                <?php else: ?>
                <?php foreach ($api_keys as $key): ?>
                <?php
                // 不显示 remark（表里没有这个字段）
                ?>
                <div style="padding:16px 24px;border-bottom:1px solid var(--border-color);">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-3">
                            <code style="font-size:13px;color:#6366f1;background:rgba(99,102,241,0.06);padding:4px 10px;border-radius:6px;font-family:monospace;"><?php echo htmlspecialchars($key['api_key']); ?></code>
                            <?php if ($key['status'] == 1): ?><span class="pc-tag pc-tag-green">已启用</span>
                            <?php elseif ($key['status'] == 2): ?><span class="pc-tag pc-tag-red">已拒绝</span>
                            <?php elseif ($key['status'] == 3): ?><span class="pc-tag pc-tag-gray">已封禁</span>
                            <?php elseif ($key['status'] == 4): ?><span class="pc-tag pc-tag-orange"><i class="fas fa-clock mr-1"></i>删除审核中</span>
                            <?php else: ?><span class="pc-tag pc-tag-yellow">待审核</span>
                            <?php endif; ?>
                        </div>
                        <button onclick="navigator.clipboard.writeText('<?php echo $key['api_key']; ?>').then(function(){alert('已复制')})" class="pc-btn" style="padding:6px 10px;background:var(--bg-main);color:var(--text-secondary);"><i class="fas fa-copy"></i></button>
                    </div>
                    <div style="font-size:12px;color:var(--text-secondary);margin-bottom:8px;">
                        <i class="far fa-calendar-alt mr-1"></i><?php echo $key['create_time']; ?>
                    </div>
                    <?php if ($key['status'] == 1 || $key['status'] == 2 || $key['status'] == 3): ?>
                    <form method="get" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="key_id" value="<?php echo htmlspecialchars($key['api_key']); ?>">
                        <button type="submit" class="pc-btn pc-btn-danger"><i class="fas fa-trash-alt"></i>申请删除</button>
                    </form>
                    <?php elseif ($key['status'] == 4): ?>
                    <form method="get" style="display:inline;">
                        <input type="hidden" name="action" value="cancel_delete">
                        <input type="hidden" name="key_id" value="<?php echo htmlspecialchars($key['api_key']); ?>">
                        <button type="submit" class="pc-btn pc-btn-success"><i class="fas fa-undo"></i>撤回删除申请</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ==================== 手机端 ==================== -->
<main class="mobile-main"><div class="mobile-container">
<div class="mb-5">
    <h1 class="text-xl font-bold text-gray-800">API密钥管理</h1>
    <p class="text-gray-500 text-sm mt-1">申请和管理您的API访问密钥</p>
</div>

<div class="grid grid-cols-2 gap-3 mb-5">
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center"><i class="fas fa-key text-blue-500"></i></div>
            <div><div class="text-lg font-bold text-gray-800"><?php echo $total_keys; ?></div><div class="text-xs text-gray-500">总密钥数</div></div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center"><i class="fas fa-check text-green-500"></i></div>
            <div><div class="text-lg font-bold text-gray-800"><?php echo $active_count; ?></div><div class="text-xs text-gray-500">已启用</div></div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-yellow-50 flex items-center justify-center"><i class="fas fa-clock text-yellow-500"></i></div>
            <div><div class="text-lg font-bold text-gray-800"><?php echo $pending_count; ?></div><div class="text-xs text-gray-500">待审核</div></div>
        </div>
    </div>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-red-50 flex items-center justify-center"><i class="fas fa-trash-alt text-red-500"></i></div>
            <div><div class="text-lg font-bold text-gray-800"><?php echo $deleting_count; ?></div><div class="text-xs text-gray-500">删除审核中</div></div>
        </div>
    </div>
</div>

<?php if ($msg): ?>
<div class="rounded-xl p-3 mb-4 text-sm flex items-center <?php echo $msg_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700'; ?>">
    <i class="fas fa-<?php echo $msg_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?> mr-2"></i>
    <?php echo $msg; ?>
</div>
</div></main>
<?php endif; ?>

<!-- 申请表单 -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-5 overflow-hidden">
    <div class="px-4 py-3 bg-gray-50 border-b border-gray-100">
        <h3 class="font-semibold text-gray-800 flex items-center text-sm"><i class="fas fa-plus-circle text-blue-500 mr-2"></i>申请新密钥</h3>
    </div>
    <div class="p-4">
        <form method="post">
            <input type="hidden" name="action" value="apply">
            <div class="mb-3">
                <label class="block text-sm font-medium text-gray-700 mb-1.5">申请原因 <span class="text-red-500">*</span></label>
                <textarea name="reason" rows="3" class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 resize-none" placeholder="请说明您的使用场景和用途" required maxlength="200"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 bg-blue-500 text-white rounded-xl text-sm font-semibold hover:bg-blue-600">提交申请</button>
        </form>
    </div>
</div>

<!-- 密钥列表 -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
        <h3 class="font-semibold text-gray-800 flex items-center text-sm"><i class="fas fa-key text-blue-500 mr-2"></i>我的密钥</h3>
        <span class="text-xs text-gray-400 bg-white px-2 py-0.5 rounded-full border border-gray-100"><?php echo count($api_keys); ?> 个</span>
    </div>
    <div class="p-4">
        <?php if (empty($api_keys)): ?>
            <div class="text-center py-10">
                <i class="fas fa-key text-gray-300 text-4xl mb-3"></i>
                <p class="text-gray-500 text-sm">暂无APIKey</p>
            </div>
        <?php else: ?>
            <?php foreach ($api_keys as $key): ?>
            <?php
                // 不显示 remark（表里没有这个字段）
                ?>
            <div class="bg-gray-50 rounded-xl p-3.5 border border-gray-100 mb-3">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <code class="text-blue-600 font-mono text-xs bg-blue-50 px-2 py-1 rounded-lg break-all"><?php echo htmlspecialchars($key['api_key']); ?></code>
                        <?php if ($key['status'] == 1): ?>
                            <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-lg font-medium">已启用</span>
                        <?php elseif ($key['status'] == 2): ?>
                            <span class="px-2 py-0.5 bg-red-100 text-red-700 text-xs rounded-lg font-medium">已拒绝</span>
                        <?php elseif ($key['status'] == 3): ?>
                            <span class="px-2 py-0.5 bg-gray-200 text-gray-600 text-xs rounded-lg font-medium">已封禁</span>
                        <?php elseif ($key['status'] == 4): ?>
                            <span class="px-2 py-0.5 bg-orange-100 text-orange-600 text-xs rounded-lg font-medium">删除审核中</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 bg-blue-100 text-blue-700 text-xs rounded-lg font-medium">待审核</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="text-xs text-gray-500 mb-3">
                    <i class="far fa-calendar-alt mr-1"></i><?php echo $key['create_time']; ?>
                </div>
                <?php if ($key['status'] == 1 || $key['status'] == 2 || $key['status'] == 3): ?>
                <div class="pt-2 border-t border-gray-200">
                    <form method="get" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="key_id" value="<?php echo htmlspecialchars($key['api_key']); ?>">
                        <button type="submit" style="border:none;background:none;color:#ef4444;font-size:12px;font-weight:600;cursor:pointer;padding:4px 0;">
                            <i class="fas fa-trash-alt"></i> 申请删除
                        </button>
                    </form>
                </div>
                <?php elseif ($key['status'] == 4): ?>
                <div class="pt-2 border-t border-gray-200">
                    <form method="get" style="display:inline;">
                        <input type="hidden" name="action" value="cancel_delete">
                        <input type="hidden" name="key_id" value="<?php echo htmlspecialchars($key['api_key']); ?>">
                        <button type="submit" style="border:none;background:none;color:#10b981;font-size:12px;font-weight:600;cursor:pointer;padding:4px 0;">
                            <i class="fas fa-undo"></i> 撤回删除申请
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>
<?php require_once 'footer.php'; ?>
