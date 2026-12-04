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

// 处理删除APIKey（改为申请删除，status=4）
if (isset($_GET['delete_key'])) {
    $delete_id = intval($_GET['delete_key']);
    $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = 4 WHERE id = ? AND qq = ? AND status = 1");
    mysqli_stmt_bind_param($stmt, 'is', $delete_id, $user_qq);
    if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($stmt) > 0) {
        $delete_msg = '删除申请已提交，等待管理员审核';
    }
    mysqli_stmt_close($stmt);
}

// 处理取消删除申请（status从4恢复为1）
if (isset($_GET['cancel_delete'])) {
    $cancel_id = intval($_GET['cancel_delete']);
    $stmt = mysqli_prepare($conn, "UPDATE api_key SET status = 1 WHERE id = ? AND qq = ? AND status = 4");
    mysqli_stmt_bind_param($stmt, 'is', $cancel_id, $user_qq);
    if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($stmt) > 0) {
        $cancel_msg = '已取消删除申请';
    }
    mysqli_stmt_close($stmt);
}

// 获取赞助状态
$sponsor_status = getUserSponsorStatusByQQ($user_qq);
$is_sponsor = $sponsor_status['is_sponsor'];
$sponsor_amount = $sponsor_status['sponsor_amount'];

// 获取用户的APIKey列表
$stmt = mysqli_prepare($conn, "SELECT * FROM api_key WHERE qq = ? ORDER BY create_time DESC");
mysqli_stmt_bind_param($stmt, 's', $user_qq);
mysqli_stmt_execute($stmt);
$api_keys = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// 获取用户的注册时间等信息
$user_info = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
if ($user_result && $user_row = mysqli_fetch_assoc($user_result)) {
    $user_info = $user_row;
    $user_status = intval($user_row['status']);
} else {
    $user_status = 1;
}
mysqli_stmt_close($stmt);

// 获取赞助记录
$stmt = mysqli_prepare($conn, "SELECT * FROM sponsor WHERE qq = ? ORDER BY create_time DESC");
mysqli_stmt_bind_param($stmt, 's', $user_qq);
mysqli_stmt_execute($stmt);
$sponsors = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// 统计赞助总额
$total_sponsor = 0;
foreach ($sponsors as $s) {
    $total_sponsor += floatval($s['money']);
}

// 检查是否在黑名单
$ip = getClientIp();
$stmt = mysqli_prepare($conn, "SELECT * FROM ip_blacklist WHERE ip = ?");
mysqli_stmt_bind_param($stmt, 's', $ip);
mysqli_stmt_execute($stmt);
$is_blacklisted = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;

// 获取可用API列表（展示前6个）
$enabled_apis = getEnabledApi();
$display_apis = array_slice($enabled_apis, 0, 6);
$total_apis = count($enabled_apis);

// 获取系统公告
$notice = '';
if (isset($config['notice']) && !empty(trim($config['notice']))) {
    $notice = trim($config['notice']);
}

// 统计各状态的APIKey数量
$pending_keys = 0;
$active_keys = 0;
$rejected_keys = 0;
$deleted_keys = 0;
foreach ($api_keys as $key) {
    switch ($key['status']) {
        case 0: $pending_keys++; break;
        case 1: $active_keys++; break;
        case 2: $rejected_keys++; break;
        case 4: $deleted_keys++; break;
    }
}

// 格式化金额
function formatMoney($amount) {
    if ($amount >= 100000000) {
        return number_format($amount / 100000000, 2) . '亿';
    } elseif ($amount >= 10000) {
        return number_format($amount / 10000, 2) . '万';
    } else {
        return number_format($amount, 2);
    }
}

// 格式化时间（显示相对时间）
function formatRelativeTime($datetime) {
    $now = time();
    $time = strtotime($datetime);
    $diff = $now - $time;
    if ($diff < 60) return '刚刚';
    if ($diff < 3600) return floor($diff / 60) . '分钟前';
    if ($diff < 86400) return floor($diff / 3600) . '小时前';
    if ($diff < 2592000) return floor($diff / 86400) . '天前';
    return $datetime;
}

require_once 'header.php';

if (!$is_mobile):
?>
<!-- ==================== 电脑端：个人详情 ==================== -->
<!-- 欢迎横幅 -->
<!-- 欢迎横幅：白色卡片 + 玻璃质感，与全站统一 -->
<div class="pc-card mb-5" style="overflow:hidden;position:relative;">
    <!-- 顶部一道渐变高光 -->
    <div style="position:absolute;top:0;left:0;right:0;height:3px;
                background:linear-gradient(90deg,#6366f1,#8b5cf6,#06b6d4);"></div>
    <div style="padding:28px 32px;">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center gap-5">
                <div style="width:64px;height:64px;border-radius:16px;overflow:hidden;flex-shrink:0;
                            background:linear-gradient(135deg,#6366f1,#8b5cf6);
                            display:flex;align-items:center;justify-content:center;
                            box-shadow:0 4px 14px -4px rgba(99,102,241,0.4);">
                    <?php if ($user_qq): ?>
                        <img src="https://q1.qlogo.cn/g?b=qq&nk=<?php echo $user_qq; ?>&s=640" alt=""
                             style="width:100%;height:100%;object-fit:cover;"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <i class="fas fa-user" style="display:none;color:#fff;font-size:26px;"></i>
                    <?php else: ?>
                        <i class="fas fa-user" style="color:#fff;font-size:26px;"></i>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 style="color:var(--text-primary);font-size:20px;font-weight:700;margin:0;">
                            <?php echo htmlspecialchars($user_nickname); ?>
                        </h2>
                        <?php if ($is_sponsor): ?>
                        <span style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;
                                     padding:2px 10px;border-radius:20px;font-size:11px;font-weight:600;
                                     display:inline-flex;align-items:center;gap:4px;">
                            <i class="fas fa-crown" style="font-size:9px;"></i>赞助用户
                        </span>
                        <?php endif; ?>
                    </div>
                    <p style="color:var(--text-secondary);font-size:13px;margin:6px 0 0;">
                        <?php echo $is_sponsor ? '<i class="fas fa-gem mr-1"></i>感谢您对繁星API的支持' : '普通用户 · 可申请APIKey调用接口'; ?>
                        <?php if (isset($user_info['create_time'])): ?>
                            <span style="margin-left:12px;opacity:.8;">
                                <i class="far fa-clock mr-1"></i>注册于 <?php echo formatRelativeTime($user_info['create_time']); ?>
                            </span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="flex gap-2 flex-wrap">
                <a href="apply_key.php" class="pc-btn pc-btn-primary">
                    <i class="fas fa-plus"></i>申请密钥
                </a>
                <a href="profile.php" class="pc-btn pc-btn-secondary">
                    <i class="fas fa-edit"></i>修改资料
                </a>
            </div>
        </div>
    </div>
</div>

<?php if ($notice): ?>
<!-- 系统公告 -->
<div class="pc-alert pc-alert-info mb-5">
    <i class="fas fa-bullhorn"></i>
    <div>
        <div style="font-weight:600;margin-bottom:2px;">系统公告</div>
        <div style="opacity:0.85;"><?php echo htmlspecialchars($notice); ?></div>
    </div>
</div>
<?php endif; ?>

<?php if (isset($delete_msg)): ?>
<div class="pc-alert pc-alert-success mb-5"><i class="fas fa-check-circle"></i><?php echo $delete_msg; ?></div>
<?php endif; ?>
<?php if (isset($cancel_msg)): ?>
<div class="pc-alert pc-alert-success mb-5"><i class="fas fa-check-circle"></i><?php echo $cancel_msg; ?></div>
<?php endif; ?>

<!-- 统计卡片 -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(99,102,241,0.1);color:#6366f1;"><i class="fas fa-key"></i></div>
        <div><div class="pc-stat-value"><?php echo count($api_keys); ?></div><div class="pc-stat-label">API密钥</div></div>
    </div>
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fas fa-heart"></i></div>
        <div><div class="pc-stat-value"><?php echo count($sponsors); ?></div><div class="pc-stat-label">赞助次数</div></div>
    </div>
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="fas fa-gem"></i></div>
        <div><div class="pc-stat-value"><?php echo formatMoney($total_sponsor); ?></div><div class="pc-stat-label">累计赞助</div></div>
    </div>
    <div class="pc-stat-card">
        <div class="pc-stat-icon" style="background:rgba(59,130,246,0.1);color:#3b82f6;"><i class="fas fa-shield-alt"></i></div>
        <div><div class="pc-stat-value"><?php echo $is_blacklisted ? '已拉黑' : ($user_status != 1 ? '异常' : '正常'); ?></div><div class="pc-stat-label">账号状态</div></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <!-- 左侧：基本信息 + API密钥 -->
    <div class="lg:col-span-2 space-y-5">
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(99,102,241,0.1);color:#6366f1;"><i class="fas fa-user"></i></div>
                <h3>基本信息</h3>
            </div>
            <div class="pc-card-body">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8">
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="fas fa-hashtag mr-2 text-gray-400"></i>用户ID</span><span class="pc-list-item-value"><?php echo $user_id; ?></span></div>
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="fab fa-qq mr-2 text-gray-400"></i>QQ号</span><span class="pc-list-item-value"><?php echo $user_qq; ?></span></div>
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="fas fa-envelope mr-2 text-gray-400"></i>邮箱</span><span class="pc-list-item-value"><?php echo htmlspecialchars($user_email); ?></span></div>
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="fas fa-id-card mr-2 text-gray-400"></i>昵称</span><span class="pc-list-item-value"><?php echo htmlspecialchars($user_nickname); ?></span></div>
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="fas fa-shield-alt mr-2 text-gray-400"></i>账号状态</span><span class="pc-tag pc-tag-green"><i class="fas fa-check-circle mr-1"></i>正常</span></div>
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="fas fa-crown mr-2 text-gray-400"></i>用户等级</span><?php echo $is_sponsor ? '<span class="pc-tag pc-tag-orange"><i class="fas fa-gem mr-1"></i>赞助用户</span>' : '<span class="pc-tag pc-tag-gray">普通用户</span>'; ?></div>
                    <?php if (isset($user_info['create_time'])): ?>
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="far fa-calendar-alt mr-2 text-gray-400"></i>注册时间</span><span class="pc-list-item-value" style="font-size:13px;"><?php echo $user_info['create_time']; ?></span></div>
                    <div class="pc-list-item"><span class="pc-list-item-label"><i class="fas fa-clock mr-2 text-gray-400"></i>注册天数</span><span class="pc-list-item-value"><?php echo floor((time() - strtotime($user_info['create_time'])) / 86400); ?> 天</span></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- API密钥列表 -->
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fas fa-key"></i></div>
                <h3>API密钥列表</h3>
                <span style="margin-left:auto;font-size:12px;color:var(--text-secondary);"><?php echo count($api_keys); ?> 个密钥</span>
            </div>
            <div class="pc-card-body" style="padding:0">
                <?php if (empty($api_keys)): ?>
                <div class="pc-empty-state">
                    <div class="pc-empty-state-icon"><i class="fas fa-key"></i></div>
                    <p style="font-size:14px;color:var(--text-secondary);">暂无APIKey</p>
                    <p style="font-size:12px;color:#94a3b8;margin-top:4px;">申请APIKey即可调用平台提供的接口</p>
                    <a href="apply_key.php" class="pc-btn pc-btn-primary" style="margin-top:16px;"><i class="fas fa-plus mr-1"></i>申请密钥</a>
                </div>
                <?php else: ?>
                <div style="padding:8px 0;">
                    <?php foreach ($api_keys as $key): ?>
                    <div style="padding:16px 24px;border-bottom:1px solid var(--border-color);">
                        <div class="flex items-center justify-between mb-2">
                            <code style="font-size:13px;color:#6366f1;background:rgba(99,102,241,0.06);padding:4px 10px;border-radius:6px;font-family:monospace;max-width:400px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($key['api_key']); ?></code>
                            <?php if ($key['status'] == 1): ?><span class="pc-tag pc-tag-green">已启用</span>
                            <?php elseif ($key['status'] == 0): ?><span class="pc-tag pc-tag-yellow"><i class="fas fa-clock mr-1"></i>待审核</span>
                            <?php elseif ($key['status'] == 2): ?><span class="pc-tag pc-tag-red">已拒绝</span>
                            <?php elseif ($key['status'] == 3): ?><span class="pc-tag pc-tag-gray">已封禁</span>
                            <?php elseif ($key['status'] == 4): ?><span class="pc-tag pc-tag-orange"><i class="fas fa-clock mr-1"></i>删除审核中</span>
                            <?php else: ?><span class="pc-tag pc-tag-gray">未知</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center justify-between">
                            <div style="font-size:12px;color:var(--text-secondary);">
                                <i class="far fa-calendar-alt mr-1"></i><?php echo $key['create_time']; ?>
                            </div>
                            <?php if ($key['status'] == 1): ?>
                                <a href="?delete_key=<?php echo $key['id']; ?>" onclick="return confirm('确定申请删除该密钥吗？')" class="pc-btn pc-btn-danger" style="padding:4px 10px;font-size:12px;">
                                    <i class="fas fa-trash"></i> 申请删除
                                </a>
                            <?php elseif ($key['status'] == 4): ?>
                                <a href="?cancel_delete=<?php echo $key['id']; ?>" class="pc-btn pc-btn-success" style="padding:4px 10px;font-size:12px;">
                                    <i class="fas fa-undo"></i> 取消删除
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 右侧 -->
    <div class="col-span-1 space-y-6">
        <!-- 快捷操作 -->
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(59,130,246,0.1);color:#3b82f6;"><i class="fas fa-bolt"></i></div>
                <h3>快捷操作</h3>
            </div>
            <div class="pc-card-body" style="padding:16px 24px;">
                <div class="space-y-3">
                    <a href="apply_key.php" class="flex items-center gap-3 p-3 rounded-xl" style="background:rgba(99,102,241,0.04);text-decoration:none;color:var(--text-primary);transition:all 0.2s;" onmouseover="this.style.background='rgba(99,102,241,0.08)'" onmouseout="this.style.background='rgba(99,102,241,0.04)'">
                        <div style="width:40px;height:40px;border-radius:12px;background:rgba(99,102,241,0.1);display:flex;align-items:center;justify-content:center;color:#6366f1;font-size:16px;flex-shrink:0;">
                            <i class="fas fa-plus-circle"></i>
                        </div>
                        <div>
                            <div style="font-size:14px;font-weight:600;">申请API密钥</div>
                            <div style="font-size:12px;color:var(--text-secondary);">调用平台接口</div>
                        </div>
                    </a>
                    <a href="profile.php" class="flex items-center gap-3 p-3 rounded-xl" style="background:rgba(16,185,129,0.04);text-decoration:none;color:var(--text-primary);transition:all 0.2s;" onmouseover="this.style.background='rgba(16,185,129,0.08)'" onmouseout="this.style.background='rgba(16,185,129,0.04)'">
                        <div style="width:40px;height:40px;border-radius:12px;background:rgba(16,185,129,0.1);display:flex;align-items:center;justify-content:center;color:#10b981;font-size:16px;flex-shrink:0;">
                            <i class="fas fa-user-edit"></i>
                        </div>
                        <div>
                            <div style="font-size:14px;font-weight:600;">修改个人资料</div>
                            <div style="font-size:12px;color:var(--text-secondary);">更新邮箱和昵称</div>
                        </div>
                    </a>
                    <a href="feedback.php" class="flex items-center gap-3 p-3 rounded-xl" style="background:rgba(245,158,11,0.04);text-decoration:none;color:var(--text-primary);transition:all 0.2s;" onmouseover="this.style.background='rgba(245,158,11,0.08)'" onmouseout="this.style.background='rgba(245,158,11,0.04)'">
                        <div style="width:40px;height:40px;border-radius:12px;background:rgba(245,158,11,0.1);display:flex;align-items:center;justify-content:center;color:#f59e0b;font-size:16px;flex-shrink:0;">
                            <i class="fas fa-comment-dots"></i>
                        </div>
                        <div>
                            <div style="font-size:14px;font-weight:600;">提交问题反馈</div>
                            <div style="font-size:12px;color:var(--text-secondary);">遇到问题随时反馈</div>
                        </div>
                    </a>
                    <a href="../links.php" target="_blank" class="flex items-center gap-3 p-3 rounded-xl" style="background:rgba(139,92,246,0.04);text-decoration:none;color:var(--text-primary);transition:all 0.2s;" onmouseover="this.style.background='rgba(139,92,246,0.08)'" onmouseout="this.style.background='rgba(139,92,246,0.04)'">
                        <div style="width:40px;height:40px;border-radius:12px;background:rgba(139,92,246,0.1);display:flex;align-items:center;justify-content:center;color:#8b5cf6;font-size:16px;flex-shrink:0;">
                            <i class="fas fa-link"></i>
                        </div>
                        <div>
                            <div style="font-size:14px;font-weight:600;">友情链接</div>
                            <div style="font-size:12px;color:var(--text-secondary);">合作伙伴</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- 可用API -->
        <?php if (!empty($display_apis)): ?>
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(236,72,153,0.1);color:#ec4899;"><i class="fas fa-code"></i></div>
                <h3>可用接口</h3>
                <span style="margin-left:auto;font-size:12px;color:var(--text-secondary);">共 <?php echo $total_apis; ?> 个</span>
            </div>
            <div class="pc-card-body" style="padding:12px 24px;">
                <div class="space-y-2">
                    <?php foreach ($display_apis as $api): ?>
                    <div class="flex items-center gap-3 p-2.5 rounded-lg" style="background:var(--bg-main);">
                        <div style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,rgba(99,102,241,0.1),rgba(139,92,246,0.1));display:flex;align-items:center;justify-content:center;color:#6366f1;font-size:13px;flex-shrink:0;">
                            <i class="fas fa-plug"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div style="font-size:13px;font-weight:600;color:var(--text-primary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars($api['name']); ?>"><?php echo htmlspecialchars($api['name']); ?></div>
                        </div>
                        <span class="pc-tag pc-tag-green" style="font-size:11px;">可用</span>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($total_apis > 6): ?>
                    <a href="../index.php" target="_blank" style="display:block;text-align:center;font-size:12px;color:var(--text-secondary);text-decoration:none;padding:6px 0;">查看全部 <?php echo $total_apis; ?> 个接口 <i class="fas fa-arrow-right ml-1"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- 赞助记录 -->
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fas fa-heart"></i></div>
                <h3>赞助记录</h3>
            </div>
            <div class="pc-card-body" style="padding:0">
                <?php if (empty($sponsors)): ?>
                <div class="pc-empty-state" style="padding:32px 24px;">
                    <div class="pc-empty-state-icon" style="width:48px;height:48px;border-radius:14px;font-size:20px;"><i class="fas fa-heart"></i></div>
                    <p style="font-size:13px;color:var(--text-secondary);">暂无赞助记录</p>
                </div>
                <?php else: ?>
                <div style="padding:12px 24px;">
                    <?php foreach (array_slice($sponsors, 0, 5) as $sponsor): ?>
                    <div class="flex items-center justify-between py-2.5" style="border-bottom:1px solid var(--border-color);">
                        <span style="font-size:14px;font-weight:700;color:#f59e0b;">¥<?php echo number_format($sponsor['money'], 2); ?></span>
                        <span style="font-size:12px;color:var(--text-secondary);"><?php echo formatRelativeTime($sponsor['create_time']); ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php if (count($sponsors) > 5): ?>
                    <div style="text-align:center;padding:8px 0;font-size:12px;color:var(--text-secondary);">还有 <?php echo count($sponsors) - 5; ?> 条记录</div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ==================== 手机端：个人详情 ==================== -->
<style>
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.fade-in-up { animation: fadeInUp 0.5s ease-out; }
.status-dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; margin-right: 4px; }
.status-dot.active { background: #10b981; animation: pulse 2s infinite; }
@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }
</style>

<main class="mobile-main"><div class="mobile-container">
<div class="fade-in-up">
    <!-- 用户信息卡片 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 flex-shrink-0">
                <?php if ($user_qq): ?>
                    <img src="https://q1.qlogo.cn/g?b=qq&nk=<?php echo $user_qq; ?>&s=640" alt="头像" class="w-full h-full rounded-full object-cover border-2 border-white shadow-sm">
                <?php else: ?>
                    <div class="w-full h-full bg-gradient-to-br from-purple-600 to-blue-600 rounded-full flex items-center justify-center text-white text-xl shadow-sm">
                        <i class="fas fa-user"></i>
                    </div>
                </div></main>
<?php endif; ?>
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($user_nickname); ?></h2>
                <div class="flex items-center gap-2 mt-1">
                    <?php if ($is_sponsor): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white;">
                            <i class="fas fa-crown mr-1" style="font-size: 10px;"></i>赞助用户
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">普通用户</span>
                    <?php endif; ?>
                    <?php if ($is_blacklisted): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-600">
                            <i class="fas fa-ban mr-1"></i>已拉黑
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-4 gap-2 mt-4 pt-4 border-t border-gray-100">
            <div class="text-center">
                <div class="text-lg font-bold text-blue-600"><?php echo $active_keys; ?></div>
                <div class="text-xs text-gray-500">启用</div>
            </div>
            <div class="text-center">
                <div class="text-lg font-bold text-yellow-600"><?php echo $pending_keys; ?></div>
                <div class="text-xs text-gray-500">审核中</div>
            </div>
            <div class="text-center">
                <div class="text-lg font-bold text-green-600"><?php echo count($sponsors); ?></div>
                <div class="text-xs text-gray-500">赞助</div>
            </div>
            <div class="text-center">
                <div class="text-sm font-bold text-purple-600">¥<?php echo formatMoney($total_sponsor); ?></div>
                <div class="text-xs text-gray-500">总额</div>
            </div>
        </div>
    </div>

    <!-- 系统公告 -->
    <?php if ($notice): ?>
    <div class="bg-blue-50 rounded-xl p-3.5 mb-4 border border-blue-100">
        <div class="flex items-start gap-2.5">
            <i class="fas fa-bullhorn text-blue-500 mt-0.5"></i>
            <div>
                <div class="text-sm font-medium text-blue-800 mb-1">系统公告</div>
                <div class="text-xs text-blue-700 leading-relaxed"><?php echo htmlspecialchars($notice); ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (isset($delete_msg)): ?>
    <div class="bg-green-50 rounded-xl p-3.5 mb-4 border border-green-100">
        <div class="flex items-center gap-2">
            <i class="fas fa-check-circle text-green-500"></i>
            <span class="text-sm text-green-700"><?php echo $delete_msg; ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- 快捷操作 -->
    <div class="grid grid-cols-4 gap-3 mb-4">
        <a href="apply_key.php" class="flex flex-col items-center gap-1.5 py-3 bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center">
                <i class="fas fa-plus-circle text-blue-500"></i>
            </div>
            <span class="text-xs text-gray-600">申请密钥</span>
        </a>
        <a href="profile.php" class="flex flex-col items-center gap-1.5 py-3 bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center">
                <i class="fas fa-user-edit text-green-500"></i>
            </div>
            <span class="text-xs text-gray-600">修改资料</span>
        </a>
        <a href="feedback.php" class="flex flex-col items-center gap-1.5 py-3 bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="w-10 h-10 rounded-xl bg-yellow-50 flex items-center justify-center">
                <i class="fas fa-comment-dots text-yellow-500"></i>
            </div>
            <span class="text-xs text-gray-600">问题反馈</span>
        </a>
        <a href="../links.php" target="_blank" class="flex flex-col items-center gap-1.5 py-3 bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="w-10 h-10 rounded-xl bg-purple-50 flex items-center justify-center">
                <i class="fas fa-link text-purple-500"></i>
            </div>
            <span class="text-xs text-gray-600">友情链接</span>
        </a>
    </div>

    <!-- 基本信息 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-user text-blue-500 mr-2"></i> 基本信息
        </h3>
        <div class="space-y-2">
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <span class="text-sm text-gray-500">QQ号</span>
                <span class="text-sm font-medium text-gray-800"><?php echo $user_qq; ?></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <span class="text-sm text-gray-500">邮箱</span>
                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($user_email); ?></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-gray-50">
                <span class="text-sm text-gray-500">昵称</span>
                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($user_nickname); ?></span>
            </div>
            <div class="flex items-center justify-between py-2">
                <span class="text-sm text-gray-500">账号状态</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                    <span class="status-dot active mr-1"></span>正常
                </span>
            </div>
        </div>
    </div>

    <!-- APIKey列表 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-key text-blue-500 mr-2"></i> API密钥列表
            <span class="ml-auto text-xs text-gray-400 bg-gray-50 px-2 py-0.5 rounded-full"><?php echo count($api_keys); ?></span>
        </h3>
        <?php if (empty($api_keys)): ?>
            <div class="text-center py-6">
                <i class="fas fa-key text-gray-200 text-4xl mb-2"></i>
                <p class="text-gray-400 text-sm">暂无APIKey</p>
                <a href="apply_key.php" class="inline-flex items-center mt-3 px-4 py-2 bg-blue-500 text-white text-sm rounded-lg">
                    <i class="fas fa-plus mr-1"></i> 申请密钥
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($api_keys as $key): ?>
                <div class="bg-gray-50 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-1.5">
                        <code class="text-blue-600 font-mono text-xs bg-blue-50 px-2 py-1 rounded break-all"><?php echo htmlspecialchars($key['api_key']); ?></code>
                        <?php if ($key['status'] == 1): ?>
                            <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded font-medium">已启用</span>
                        <?php elseif ($key['status'] == 0): ?>
                            <span class="px-2 py-0.5 bg-yellow-100 text-yellow-700 text-xs rounded font-medium">待审核</span>
                        <?php elseif ($key['status'] == 2): ?>
                            <span class="px-2 py-0.5 bg-red-100 text-red-700 text-xs rounded font-medium">已拒绝</span>
                        <?php elseif ($key['status'] == 3): ?>
                            <span class="px-2 py-0.5 bg-gray-100 text-gray-500 text-xs rounded font-medium">已封禁</span>
                        <?php elseif ($key['status'] == 4): ?>
                            <span class="px-2 py-0.5 bg-orange-100 text-orange-600 text-xs rounded font-medium">删除审核中</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 bg-gray-100 text-gray-500 text-xs rounded font-medium">未知</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="text-xs text-gray-500">
                            <i class="far fa-calendar-alt mr-1"></i><?php echo $key['create_time']; ?>
                        </div>
                        <?php if ($key['status'] == 1): ?>
                            <a href="?delete_key=<?php echo $key['id']; ?>" onclick="return confirm('确定申请删除该密钥吗？')" class="text-xs text-red-500 hover:text-red-600">申请删除</a>
                        <?php elseif ($key['status'] == 4): ?>
                            <a href="?cancel_delete=<?php echo $key['id']; ?>" class="text-xs text-blue-500 hover:text-blue-600">取消删除</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 可用API接口 -->
    <?php if (!empty($display_apis)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-code text-purple-500 mr-2"></i> 可用接口
            <span class="ml-auto text-xs text-gray-400 bg-gray-50 px-2 py-0.5 rounded-full"><?php echo $total_apis; ?> 个</span>
        </h3>
        <div class="grid grid-cols-2 gap-2">
            <?php foreach ($display_apis as $api): ?>
            <div class="flex items-center gap-2 p-2.5 bg-gray-50 rounded-lg">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-50 to-purple-50 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-plug text-purple-500 text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="text-xs font-medium text-gray-700 truncate" title="<?php echo htmlspecialchars($api['name']); ?>"><?php echo htmlspecialchars($api['name']); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if ($total_apis > 6): ?>
        <a href="../index.php" target="_blank" class="block text-center text-xs text-blue-500 mt-3">查看全部 <?php echo $total_apis; ?> 个接口 <i class="fas fa-arrow-right ml-1"></i></a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- 赞助记录 -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
            <i class="fas fa-heart text-red-500 mr-2"></i> 赞助记录
            <span class="ml-auto text-xs text-gray-400 bg-gray-50 px-2 py-0.5 rounded-full"><?php echo count($sponsors); ?></span>
        </h3>
        <?php if (empty($sponsors)): ?>
            <div class="text-center py-6">
                <i class="fas fa-heart text-gray-200 text-4xl mb-2"></i>
                <p class="text-gray-400 text-sm">暂无赞助记录</p>
            </div>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($sponsors as $sponsor): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <span class="text-base font-bold text-yellow-600">¥<?php echo number_format($sponsor['money'], 2); ?></span>
                    <span class="text-xs text-gray-400"><?php echo formatRelativeTime($sponsor['create_time']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php endif; require_once 'footer.php'; ?>
