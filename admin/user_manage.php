<?php
/**
 * 用户管理页面
 * 功能：用户列表、封禁/解封、删除、添加赞助
 */

// 记录错误到日志文件
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/user_manage_error.log');

require_once 'function.php';
checkLogin();
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);

// ========== 处理POST请求 ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $action = $_POST['action'];
    
    switch ($action) {
        case 'ban':
            // 封禁用户
            $stmt = mysqli_prepare($conn, "UPDATE user SET status = 0 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            
            // 同时封禁该用户的APIKey
            $stmt2 = mysqli_prepare($conn, "UPDATE api_key SET status = 3 WHERE qq = (SELECT qq FROM user WHERE id = ?) AND status = 1");
            mysqli_stmt_bind_param($stmt2, "i", $user_id);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
            
            $_SESSION['admin_success_msg'] = '用户已封禁，对应APIKey已封禁';
            header('Location: user_manage.php');
            exit;
            
        case 'unban':
            // 解封用户
            $stmt = mysqli_prepare($conn, "UPDATE user SET status = 1 WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            
            // 恢复该用户的APIKey
            $stmt2 = mysqli_prepare($conn, "UPDATE api_key SET status = 1 WHERE qq = (SELECT qq FROM user WHERE id = ?) AND status = 3");
            mysqli_stmt_bind_param($stmt2, "i", $user_id);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
            
            $_SESSION['admin_success_msg'] = '用户已解封，APIKey已恢复';
            header('Location: user_manage.php');
            exit;
            
        case 'delete':
            // 删除用户
            $stmt = mysqli_prepare($conn, "DELETE FROM user WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            
            $_SESSION['admin_success_msg'] = '用户已删除';
            header('Location: user_manage.php');
            exit;
            
        case 'sponsor':
            // 添加赞助
            $sponsor_amount = isset($_POST['sponsor_amount']) ? floatval($_POST['sponsor_amount']) : 0;
            $sponsor_time = isset($_POST['sponsor_time']) ? trim($_POST['sponsor_time']) : '';
            
            if ($sponsor_amount <= 0) {
                header('Location: user_manage.php?error=' . urlencode('赞助金额必须大于0'));
                exit;
            }
            
            // 更新用户赞助金额（IFNULL兼容NULL值）
            $stmt = mysqli_prepare($conn, "UPDATE user SET is_sponsor = 1, sponsor_amount = IFNULL(sponsor_amount, 0) + ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "di", $sponsor_amount, $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            
            // 获取用户信息用于sponsor表记录
            $stmt2 = mysqli_prepare($conn, "SELECT qq, nickname FROM user WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "i", $user_id);
            mysqli_stmt_execute($stmt2);
            $result2 = mysqli_stmt_get_result($stmt2);
            $user_qq = '';
            $user_nickname = '';
            if ($row2 = mysqli_fetch_assoc($result2)) {
                $user_qq = $row2['qq'];
                $user_nickname = $row2['nickname'];
            }
            mysqli_stmt_close($stmt2);
            
            // 插入sponsor表记录（如果表存在）
            if ($user_qq) {
                $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'sponsor'");
                if ($check_table && mysqli_num_rows($check_table) > 0) {
                    $sponsor_time_formatted = !empty($sponsor_time) ? $sponsor_time . ':00' : date('Y-m-d H:i:s');
                    $display_name = !empty($user_nickname) ? $user_nickname : $user_qq;
                    $stmt3 = mysqli_prepare($conn, "INSERT INTO sponsor (qq, name, money, create_time) VALUES (?, ?, ?, ?)");
                    if ($stmt3) {
                        mysqli_stmt_bind_param($stmt3, "ssds", $user_qq, $display_name, $sponsor_amount, $sponsor_time_formatted);
                        mysqli_stmt_execute($stmt3);
                        mysqli_stmt_close($stmt3);
                    }
                }
            }
            
            $_SESSION['admin_success_msg'] = '已为用户添加赞助金额 ' . $sponsor_amount . ' 元';
            header('Location: user_manage.php');
            exit;
    }
}

// ========== 获取用户列表（全量加载，前端筛选） ==========
$keyword = '';
$users = array();
$sponsor_count = 0;

// 检查数据库连接
$db_ok = (!defined('DB_CONNECT_ERROR') || !DB_CONNECT_ERROR) && $conn;

if ($db_ok) {
    // 查询总数
    $count_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM user");
    if ($count_result && ($row = mysqli_fetch_assoc($count_result))) {
        $total = intval($row['total']);
    }
    
    // 赞助用户统计
    $sponsor_result = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM user WHERE is_sponsor = 1");
    if ($sponsor_result && ($row = mysqli_fetch_assoc($sponsor_result))) {
        $sponsor_count = intval($row['cnt']);
    }
    
    // 查询全部用户列表
    $result = mysqli_query($conn, "SELECT * FROM user ORDER BY id DESC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
        }
    }
}

include 'header.php';
?>

<div class="max-w-7xl mx-auto space-y-6">
    <!-- 页面标题 -->
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                    <i class="fas fa-users text-xl" style="color: var(--primary);"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold" style="color: var(--text-primary);">用户管理</h1>
                    <p style="color: var(--text-secondary);">管理系统注册用户，封禁、赞助等操作</p>
                </div>
            </div>
        </div>
    </div>

    <!-- 统计卡片 -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="glass-card rounded-2xl p-5 glass-card-hover">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                    <i class="fas fa-users text-xl" style="color: var(--primary);"></i>
                </div>
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">总用户数</p>
                    <p class="text-2xl font-bold" style="color: var(--text-primary);"><?php echo $total; ?></p>
                </div>
            </div>
        </div>
        <div class="glass-card rounded-2xl p-5 glass-card-hover">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: rgba(245,158,11,0.15);">
                    <i class="fas fa-gem text-xl" style="color: #f59e0b;"></i>
                </div>
                <div>
                    <p class="text-sm" style="color: var(--text-secondary);">赞助用户</p>
                    <p class="text-2xl font-bold" style="color: var(--text-primary);"><?php echo $sponsor_count; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- 消息提示 -->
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
                    <input type="text" id="userSearchInput" placeholder="输入关键词搜索..." oninput="filterUserList()" class="form-input text-sm" style="padding-left: 32px;">
                </div>
            </div>
            <div class="sm:col-span-5">
                <button onclick="resetUserFilter()" class="btn btn-secondary text-sm py-2 w-full">
                    <i class="fas fa-rotate-left mr-1.5 text-xs"></i> 重置
                </button>
            </div>
        </div>
        <p id="userFilterResult" class="mt-3 text-xs hidden" style="color: var(--text-secondary);">找到 <span id="userFilterCount" class="font-medium" style="color: var(--primary);">0</span> 条记录</p>
    </div>

    <!-- 用户表格 -->
    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($users)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-users text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无注册用户</p>
            </div>
        <?php else: ?>
            <!-- 桌面端表格 -->
            <div class="hidden md:block overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><div class="flex items-center"><i class="fas fa-hashtag mr-2" style="color: var(--primary);"></i>ID</div></th>
                            <th><div class="flex items-center"><i class="fas fa-user mr-2" style="color: var(--primary);"></i>用户信息</div></th>
                            <th><div class="flex items-center"><i class="fas fa-clock mr-2" style="color: var(--primary);"></i>注册时间</div></th>
                            <th><div class="flex items-center"><i class="fas fa-toggle-on mr-2" style="color: var(--primary);"></i>状态</div></th>
                            <th><div class="flex items-center"><i class="fas fa-gem mr-2" style="color: var(--primary);"></i>累计赞助</div></th>
                            <th><div class="flex items-center"><i class="fas fa-ellipsis-v mr-2" style="color: var(--primary);"></i>操作</div></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr class="user-item" data-keyword="<?php echo mb_strtolower(xssFilter($user['nickname']) . ' ' . xssFilter($user['qq']) . ' ' . xssFilter($user['email'] ?: '')); ?>">
                            <td class="whitespace-nowrap font-mono text-sm" style="color: var(--text-secondary);"><?php echo $user['id']; ?></td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="https://q1.qlogo.cn/g?b=qq&amp;nk=<?php echo xssFilter($user['qq']); ?>&amp;s=100" class="w-9 h-9 rounded-full object-cover" style="border: 1px solid var(--border-color);" alt="">
                                    <div>
                                        <div class="font-medium text-sm" style="color: var(--text-primary);">
                                            <?php
                                            $displayName = !empty($user['nickname']) ? $user['nickname'] : $user['qq'];
                                            echo xssFilter($displayName);
                                            ?>
                                        </div>
                                        <div class="text-xs" style="color: var(--text-secondary);">
                                            QQ: <?php echo xssFilter($user['qq']); ?>
                                            <?php if (!empty($user['email'])): ?>
                                                &middot; <?php echo xssFilter($user['email']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-sm" style="color: var(--text-secondary);">
                                <div class="flex items-center"><i class="far fa-clock mr-2" style="opacity: 0.5;"></i><?php echo $user['create_time']; ?></div>
                            </td>
                            <td class="whitespace-nowrap">
                                <?php if ($user['status'] == 1): ?>
                                    <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>正常</span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><i class="fas fa-ban mr-1"></i>已封禁</span>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap">
                                <?php
                                $hasSponsor = !empty($user['is_sponsor']) && $user['is_sponsor'] == 1;
                                $sponsorAmount = isset($user['sponsor_amount']) ? floatval($user['sponsor_amount']) : 0;
                                if ($hasSponsor && $sponsorAmount > 0):
                                ?>
                                    <span class="badge" style="background: rgba(245,158,11,0.1); color: #d97706;"><i class="fas fa-gem mr-1"></i><?php echo number_format($sponsorAmount, 2); ?> 元</span>
                                <?php else: ?>
                                    <span class="text-sm" style="color: var(--text-secondary);">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <?php if ($user['status'] == 1): ?>
                                        <form method="post" class="inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="ban">
                                            <button type="submit" onclick="return confirm('确定要封禁该用户吗？封禁后其APIKey也将被禁用。')" class="btn btn-danger text-xs py-1.5 px-3">
                                                <i class="fas fa-ban mr-1"></i>封禁
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" class="inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="unban">
                                            <button type="submit" onclick="return confirm('确定要解封该用户吗？其APIKey将恢复启用。')" class="btn btn-success text-xs py-1.5 px-3">
                                                <i class="fas fa-check-circle mr-1"></i>解封
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php
                                    $modalName = xssFilter(!empty($user['nickname']) ? $user['nickname'] : $user['qq']);
                                    ?>
                                    <button onclick="openSponsorModal(<?php echo $user['id']; ?>, '<?php echo $modalName; ?>')" class="btn btn-primary text-xs py-1.5 px-3" style="background: linear-gradient(135deg, #f59e0b, #d97706); border: none; color: white;">
                                        <i class="fas fa-gem mr-1"></i>赞助
                                    </button>
                                    <a href="api_call_log.php?user_id=<?php echo $user['id']; ?>&qq=<?php echo urlencode($user['qq']); ?>" class="btn btn-secondary text-xs py-1.5 px-3">
                                        <i class="fas fa-history mr-1"></i>调用
                                    </a>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" onclick="return confirm('确定要删除该用户吗？此操作不可恢复！')" class="btn btn-danger text-xs py-1.5 px-3" style="background: #7c3aed;">
                                            <i class="fas fa-trash-alt mr-1"></i>删除
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- 移动端卡片 -->
            <div class="md:hidden divide-y" style="border-color: var(--border-color);">
                <?php foreach ($users as $user): ?>
                <div class="p-4 user-item" data-keyword="<?php echo mb_strtolower(xssFilter($user['nickname']) . ' ' . xssFilter($user['qq']) . ' ' . xssFilter($user['email'] ?: '')); ?>">
                    <div class="flex items-center gap-3 mb-3">
                        <img src="https://q1.qlogo.cn/g?b=qq&amp;nk=<?php echo xssFilter($user['qq']); ?>&amp;s=100" class="w-10 h-10 rounded-full object-cover" style="border: 1px solid var(--border-color);" alt="">
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-sm truncate" style="color: var(--text-primary);">
                                <?php echo xssFilter(!empty($user['nickname']) ? $user['nickname'] : $user['qq']); ?>
                            </div>
                            <div class="text-xs" style="color: var(--text-secondary);">QQ: <?php echo xssFilter($user['qq']); ?></div>
                        </div>
                        <?php if ($user['status'] == 1): ?>
                            <span class="badge badge-success text-xs"><i class="fas fa-check-circle mr-1"></i>正常</span>
                        <?php else: ?>
                            <span class="badge badge-danger text-xs"><i class="fas fa-ban mr-1"></i>已封禁</span>
                        <?php endif; ?>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mb-3 text-xs" style="color: var(--text-secondary);">
                        <div>
                            <i class="far fa-envelope mr-1"></i><?php echo xssFilter(!empty($user['email']) ? $user['email'] : '-'); ?>
                        </div>
                        <div>
                            <i class="far fa-clock mr-1"></i><?php echo $user['create_time']; ?>
                        </div>
                        <div>
                            <i class="fas fa-gem mr-1"></i>累计赞助：
                            <?php
                            $mobileHasSponsor = !empty($user['is_sponsor']) && $user['is_sponsor'] == 1;
                            $mobileSponsorAmount = isset($user['sponsor_amount']) ? floatval($user['sponsor_amount']) : 0;
                            if ($mobileHasSponsor && $mobileSponsorAmount > 0):
                            ?>
                                <span style="color: #d97706; font-weight: 600;"><?php echo number_format($mobileSponsorAmount, 2); ?> 元</span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <?php if ($user['status'] == 1): ?>
                            <form method="post" class="inline">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="action" value="ban">
                                <button type="submit" onclick="return confirm('确定要封禁该用户吗？')" class="btn btn-danger text-xs py-1.5 px-3">
                                    <i class="fas fa-ban mr-1"></i>封禁
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="post" class="inline">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="action" value="unban">
                                <button type="submit" onclick="return confirm('确定要解封该用户吗？')" class="btn btn-success text-xs py-1.5 px-3">
                                    <i class="fas fa-check-circle mr-1"></i>解封
                                </button>
                            </form>
                        <?php endif; ?>
                        <button onclick="openSponsorModal(<?php echo $user['id']; ?>, '<?php echo xssFilter(!empty($user['nickname']) ? $user['nickname'] : $user['qq']); ?>')" class="btn btn-primary text-xs py-1.5 px-3" style="background: linear-gradient(135deg, #f59e0b, #d97706); border: none; color: white;">
                            <i class="fas fa-gem mr-1"></i>赞助
                        </button>
                        <a href="api_call_log.php?user_id=<?php echo $user['id']; ?>&qq=<?php echo urlencode($user['qq']); ?>" class="btn btn-secondary text-xs py-1.5 px-3">
                            <i class="fas fa-history mr-1"></i>调用
                        </a>
                        <form method="post" class="inline">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" onclick="return confirm('确定要删除该用户吗？此操作不可恢复！')" class="btn btn-danger text-xs py-1.5 px-3" style="background: #7c3aed;">
                                <i class="fas fa-trash-alt mr-1"></i>删除
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </div>
</div>

<!-- 添加赞助弹窗 -->
<div id="sponsorModal" class="fixed inset-0 bg-black/40 z-50 hidden flex items-center justify-center">
    <div class="glass-card rounded-2xl w-full max-w-lg p-6 mx-4">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold" style="color: var(--text-primary);">
                <i class="fas fa-gem mr-2" style="color: #f59e0b;"></i>添加赞助
            </h3>
            <button onclick="document.getElementById('sponsorModal').classList.add('hidden')" style="color: var(--text-secondary);">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <p class="text-sm mb-4" style="color: var(--text-secondary);">
            为用户 <strong id="sponsorUserName" style="color: var(--text-primary);"></strong> 添加赞助记录
        </p>
        <form method="post" id="sponsorForm">
            <input type="hidden" name="action" value="sponsor">
            <input type="hidden" name="user_id" id="sponsorUserId">
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">赞助金额（元）<span style="color: #ef4444;">*</span></label>
                <input type="number" name="sponsor_amount" step="0.01" min="0.01" required class="form-input" placeholder="例如：10.00">
            </div>
            <div class="mb-6">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">赞助时间</label>
                <input type="datetime-local" name="sponsor_time" class="form-input" value="<?php echo date('Y-m-d\TH:i'); ?>">
                <div class="text-xs mt-2" style="color: var(--text-secondary);">留空则使用当前时间</div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #f59e0b, #d97706); border: none;">
                    <i class="fas fa-check mr-1"></i>确认添加
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function filterUserList() {
    const text = document.getElementById('userSearchInput').value.toLowerCase().trim();
    const items = document.querySelectorAll('.user-item');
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
    const resultEl = document.getElementById('userFilterResult');
    const countEl = document.getElementById('userFilterCount');
    if (text) {
        countEl.textContent = count;
        resultEl.classList.remove('hidden');
    } else {
        resultEl.classList.add('hidden');
    }
}

function resetUserFilter() {
    document.getElementById('userSearchInput').value = '';
    filterUserList();
}

function openSponsorModal(userId, userName) {
    document.getElementById('sponsorUserId').value = userId;
    document.getElementById('sponsorUserName').textContent = userName;
    document.getElementById('sponsorForm').reset();
    document.getElementById('sponsorModal').classList.remove('hidden');
}
</script>

<?php include 'footer.php'; ?>
