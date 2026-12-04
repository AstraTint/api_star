<?php
define('IN_USER', true);
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_qq = $_SESSION['user_qq'];
$user_nickname = $_SESSION['user_nickname'];

// 获取赞助状态
$sponsor_status = getUserSponsorStatusByQQ($user_qq);
$is_sponsor = $sponsor_status['is_sponsor'];
$sponsor_amount = $sponsor_status['sponsor_amount'];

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

// 获取赞助专属接口（status=3）
$sponsor_apis = [];
if ($is_sponsor) {
    $result = mysqli_query($conn, "SELECT * FROM api_list WHERE status = 3 ORDER BY id DESC");
    while ($row = mysqli_fetch_assoc($result)) {
        $sponsor_apis[] = $row;
    }
}

// 获取所有API数量
$all_api_count = 0;
$r = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM api_list WHERE status IN (1, 3)");
if ($r) { $all_api_count = mysqli_fetch_assoc($r)['cnt']; }

// 计算首次赞助时间和赞助天数
$first_sponsor_time = '';
$sponsor_days = 0;
if (!empty($sponsors)) {
    $first_sponsor_time = $sponsors[count($sponsors) - 1]['create_time'];
    $sponsor_days = floor((time() - strtotime($first_sponsor_time)) / 86400);
}

// 从配置读取等级金额
function getSponsorLevels() {
    global $conn;
    // 优先从数据库读取
    if ($conn) {
        $db_levels = getSponsorLevelsFromDB();
        if (!empty($db_levels)) {
            return array_map(function($lv) {
                return [
                    'name' => $lv['name'],
                    'min' => floatval($lv['min_amount']),
                    'color' => $lv['color'],
                    'bg' => 'linear-gradient(135deg, ' . $lv['color'] . ', ' . adjustColor($lv['color'], -20) . ')',
                    'icon' => $lv['icon'],
                ];
            }, $db_levels);
        }
    }
    // 兼容旧配置（config.json）
    global $config;
    return [
        ['name' => '铜牌赞助', 'min' => max(0.01, floatval($config['sponsor_level_bronze'] ?? 0.01)), 'color' => '#ea580c', 'bg' => 'linear-gradient(135deg, #f97316, #ea580c)', 'icon' => 'fas fa-star'],
        ['name' => '银牌赞助', 'min' => floatval($config['sponsor_level_silver'] ?? 10), 'color' => '#6b7280', 'bg' => 'linear-gradient(135deg, #9ca3af, #6b7280)', 'icon' => 'fas fa-award'],
        ['name' => '金牌赞助', 'min' => floatval($config['sponsor_level_gold'] ?? 50), 'color' => '#f59e0b', 'bg' => 'linear-gradient(135deg, #f59e0b, #d97706)', 'icon' => 'fas fa-medal'],
        ['name' => '钻石赞助', 'min' => floatval($config['sponsor_level_diamond'] ?? 100), 'color' => '#8b5cf6', 'bg' => 'linear-gradient(135deg, #8b5cf6, #7c3aed)', 'icon' => 'fas fa-gem'],
    ];
}

function getSponsorLevel($amount) {
    $levels = getSponsorLevels();
    // 从高到低检查
    for ($i = count($levels) - 1; $i >= 0; $i--) {
        if ($amount >= $levels[$i]['min']) {
            return $levels[$i];
        }
    }
    return ['name' => '普通用户', 'color' => '#94a3b8', 'bg' => 'linear-gradient(135deg, #cbd5e1, #94a3b8)', 'icon' => 'fas fa-user'];
}

// 格式化金额
function formatMoney($amount) {
    return number_format(floatval($amount), 2, '.', '');
}

$sponsor_level = getSponsorLevel($total_sponsor);

// 赞助功能总开关
$sponsor_system_enabled = !empty($config['sponsor_enabled']);

// ==================== 非赞助用户提示 ====================
if (!$is_sponsor):
?>

<?php if (!$is_mobile): ?>
<!-- PC端：非赞助用户提示 -->
<div style="display:flex;align-items:center;justify-content:center;min-height:60vh;">
    <div class="glass-card" style="border-radius:20px;padding:48px;max-width:420px;text-align:center;">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#f59e0b,#d97706);border-radius:50%;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-crown text-white" style="font-size:1.5rem;"></i>
        </div>
        <h2 style="font-size:1.2rem;font-weight:600;margin-bottom:8px;color:var(--text-primary);">赞助用户专属</h2>
        <p style="color:var(--text-secondary);margin-bottom:20px;">成为赞助用户后即可解锁专属页面和特权</p>
        <p style="color:var(--text-secondary);font-size:0.85rem;">如需赞助，请联系管理员</p>
        <?php if ($sponsor_system_enabled): ?>
        <div style="margin-top:24px;text-align:left;">
            <div style="font-size:13px;font-weight:600;color:var(--text-primary);margin-bottom:12px;">赞助等级一览</div>
            <?php
            $non_sponsor_levels = getSponsorLevels();
            ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <?php foreach ($non_sponsor_levels as $nsl): ?>
                <div style="padding:10px 14px;background:var(--bg-main);border-radius:10px;display:flex;align-items:center;gap:8px;">
                    <i class="<?php echo $nsl['icon']; ?>" style="color:<?php echo $nsl['color']; ?>;font-size:14px;"></i>
                    <div>
                        <div style="font-size:13px;font-weight:600;color:var(--text-primary);"><?php echo $nsl['name']; ?></div>
                        <div style="font-size:11px;color:var(--text-secondary);">满 ¥<?php echo $nsl['min'] < 1 ? '0.01' : formatMoney($nsl['min']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<!-- 手机端：非赞助用户提示 -->
<div style="display:flex;align-items:center;justify-content:center;min-height:70vh;padding:0 16px;">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 text-center w-full" style="max-width:360px;">
        <div style="width:64px;height:64px;background:linear-gradient(135deg,#f59e0b,#d97706);border-radius:50%;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-crown text-white" style="font-size:1.5rem;"></i>
        </div>
        <h2 style="font-size:1.2rem;font-weight:600;margin-bottom:8px;color:#1f2937;">赞助用户专属</h2>
        <p style="color:#6b7280;margin-bottom:20px;">成为赞助用户后即可解锁专属页面和特权</p>
        <p style="color:#6b7280;font-size:0.85rem;">如需赞助，请联系管理员</p>
        <?php if ($sponsor_system_enabled): ?>
        <div class="mt-6 text-left">
            <div class="text-xs font-semibold text-gray-700 mb-3">赞助等级一览</div>
            <?php
            $mobile_non_sponsor_levels = getSponsorLevels();
            ?>
            <div class="grid grid-cols-2 gap-2">
                <?php foreach ($mobile_non_sponsor_levels as $msl): ?>
                <div class="flex items-center gap-2 p-2.5 bg-gray-50 rounded-lg">
                    <i class="<?php echo $msl['icon']; ?>" style="color:<?php echo $msl['color']; ?>;font-size:13px;"></i>
                    <div>
                        <div class="text-xs font-semibold text-gray-700"><?php echo $msl['name']; ?></div>
                        <div class="text-xs text-gray-400">满 ¥<?php echo $msl['min'] < 1 ? '0.01' : formatMoney($msl['min']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<!-- ==================== 赞助用户页面 ==================== -->

<style>
    /* VIP身份卡片 */
    .vip-card {
        position: relative;
        overflow: hidden;
        background: <?php echo $sponsor_system_enabled ? $sponsor_level['bg'] : 'linear-gradient(135deg, #f59e0b, #d97706, #b45309)'; ?>;
        border-radius: 20px;
        padding: 32px;
        color: white;
        margin-bottom: 24px;
    }
    .vip-card .vip-shimmer {
        position: absolute;
        top: 0; left: -100%;
        width: 60%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        animation: vipShimmer 3s ease-in-out infinite;
    }
    @keyframes vipShimmer {
        0% { left: -100%; }
        100% { left: 200%; }
    }
    .vip-crown {
        font-size: 36px;
        color: #fef3c7;
        animation: crownFloat 2s ease-in-out infinite;
        display: inline-block;
    }
    @keyframes crownFloat {
        0%, 100% { transform: translateY(0) rotate(0deg); }
        25% { transform: translateY(-4px) rotate(3deg); }
        75% { transform: translateY(-4px) rotate(-3deg); }
    }
    .vip-level-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 16px;
        border-radius: 30px;
        font-size: 14px;
        font-weight: 600;
        background: rgba(255,255,255,0.2);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255,255,255,0.3);
    }
    .vip-stat-item {
        text-align: center;
    }
    .vip-stat-value {
        font-size: 20px;
        font-weight: 700;
        color: white;
    }
    .vip-stat-label {
        font-size: 12px;
        color: rgba(255,255,255,0.7);
        margin-top: 4px;
    }

    /* 暗色模式适配 */
    
</style>

<?php if (!$is_mobile): ?>
<!-- ==================== 电脑端：赞助中心 ==================== -->

<!-- VIP身份卡片 -->
<div class="vip-card">
    <div class="vip-shimmer"></div>
    <div style="position:relative;z-index:1;">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-5">
                <div>
                    <div class="vip-crown"><i class="fas fa-crown"></i></div>
                </div>
                <div>
                    <h2 style="font-size:22px;font-weight:700;color:white;margin-bottom:6px;">尊贵赞助用户</h2>
                    <?php if ($sponsor_system_enabled): ?>
                    <div class="vip-level-badge">
                        <i class="<?php echo $sponsor_level['icon']; ?>"></i>
                        <span><?php echo $sponsor_level['name']; ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:32px;font-weight:800;color:white;">&yen;<?php echo formatMoney($total_sponsor); ?></div>
                <div style="font-size:13px;color:rgba(255,255,255,0.7);margin-top:2px;">累计赞助金额</div>
            </div>
        </div>
        <div style="margin-top:24px;padding-top:20px;border-top:1px solid rgba(255,255,255,0.2);">
            <div class="grid grid-cols-3 gap-6">
                <div class="vip-stat-item">
                    <div class="vip-stat-value"><?php echo count($sponsors); ?></div>
                    <div class="vip-stat-label">赞助次数</div>
                </div>
                <div class="vip-stat-item">
                    <div class="vip-stat-value"><?php echo $sponsor_days; ?></div>
                    <div class="vip-stat-label">赞助天数</div>
                </div>
                <div class="vip-stat-item">
                    <div class="vip-stat-value"><?php echo $all_api_count; ?></div>
                    <div class="vip-stat-label">可用接口</div>
                </div>
            </div>
        </div>
        <?php if ($first_sponsor_time): ?>
        <div style="margin-top:16px;font-size:12px;color:rgba(255,255,255,0.6);">
            <i class="far fa-calendar-alt mr-1"></i>首次赞助：<?php echo $first_sponsor_time; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- 等级说明 -->
<?php if ($sponsor_system_enabled): ?>
<div class="pc-card mb-6">
    <div class="pc-card-header">
        <div class="card-icon" style="background:rgba(139,92,246,0.1);color:#8b5cf6;"><i class="fas fa-trophy"></i></div>
        <h3>赞助等级</h3>
    </div>
    <div class="pc-card-body">
        <?php
        $levels = getSponsorLevels();
        // 添加 desc 字段用于显示
        foreach ($levels as &$lv) {
            $lv['desc'] = '累计赞助满 ¥' . ($lv['min'] < 1 ? '0.01' : formatMoney($lv['min']));
        }
        unset($lv);
        ?>
        <div class="space-y-3">
            <?php foreach ($levels as $i => $lv):
                $reached = $total_sponsor >= $lv['min'];
                $is_current = false;
                // 判断是否为当前等级
                $next_lv = isset($levels[$i + 1]) ? $levels[$i + 1] : null;
                if ($reached && ($next_lv === null || $total_sponsor < $next_lv['min'])) {
                    $is_current = true;
                }
            ?>
            <div class="flex items-center gap-4" style="padding:12px 16px;border-radius:12px;<?php echo $is_current ? 'background:var(--primary-light);border:1px solid rgba(99,102,241,0.2);' : 'background:var(--bg-main);'; ?>">
                <div style="width:40px;height:40px;border-radius:12px;background:<?php echo $reached ? $lv['color'] : 'var(--border-color)'; ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;opacity:<?php echo $reached ? '1' : '0.4'; ?>;">
                    <i class="<?php echo $lv['icon']; ?> text-white" style="font-size:16px;"></i>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-2">
                        <span style="font-size:14px;font-weight:600;color:<?php echo $reached ? 'var(--text-primary)' : 'var(--text-secondary)'; ?>;"><?php echo $lv['name']; ?></span>
                        <?php if ($is_current): ?>
                        <span class="pc-tag pc-tag-purple" style="font-size:11px;">当前等级</span>
                        <?php endif; ?>
                        <?php if ($reached && !$is_current): ?>
                        <i class="fas fa-check-circle" style="color:#10b981;font-size:12px;"></i>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;"><?php echo $lv['desc']; ?></div>
                </div>
                <div style="font-size:14px;font-weight:700;color:<?php echo $reached ? $lv['color'] : 'var(--text-secondary)'; ?>;">&yen;<?php echo $lv['min'] < 1 ? '-' : formatMoney($lv['min']); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php
        // 计算距离下一级还需多少
        $next_level = null;
        $next_need = 0;
        $max_level_min = $levels[count($levels) - 1]['min'];
        if ($total_sponsor < $max_level_min) {
            foreach ($levels as $lv) {
                if ($total_sponsor < $lv['min']) {
                    $next_level = $lv;
                    $next_need = $lv['min'] - $total_sponsor;
                    break;
                }
            }
        }
        if ($next_level):
        ?>
        <div style="margin-top:16px;padding:12px 16px;background:var(--primary-light);border-radius:10px;font-size:13px;color:var(--text-secondary);">
            <i class="fas fa-arrow-up" style="color:var(--primary);margin-right:6px;"></i>
            距离 <strong style="color:<?php echo $next_level['color']; ?>"><?php echo $next_level['name']; ?></strong> 还需赞助 <strong style="color:var(--primary);">&yen;<?php echo formatMoney($next_need); ?></strong>
        </div>
        <?php elseif ($total_sponsor >= $max_level_min): ?>
        <div style="margin-top:16px;padding:12px 16px;background:rgba(139,92,246,0.08);border-radius:10px;font-size:13px;color:#8b5cf6;">
            <i class="fas fa-crown" style="margin-right:6px;"></i>
            恭喜您已达到最高等级！感谢您的支持
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- 赞助记录 -->
<div class="pc-card mb-6">
    <div class="pc-card-header">
        <div class="card-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="fas fa-history"></i></div>
        <h3>我的赞助记录</h3>
        <span style="margin-left:auto;font-size:12px;color:var(--text-secondary);">共 <?php echo count($sponsors); ?> 条</span>
    </div>
    <div class="pc-card-body" style="padding:0;">
        <?php if (empty($sponsors)): ?>
        <div class="pc-empty-state">
            <div class="pc-empty-state-icon"><i class="fas fa-history"></i></div>
            <p style="font-size:14px;color:var(--text-secondary);">暂无赞助记录</p>
        </div>
        <?php else: ?>
        <div style="padding:8px 0;">
            <?php foreach ($sponsors as $sponsor): ?>
            <div class="flex items-center justify-between" style="padding:14px 24px;border-bottom:1px solid var(--border-color);">
                <div class="flex items-center gap-3">
                    <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#fef3c7,#fde68a);display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-heart" style="color:#f59e0b;font-size:14px;"></i>
                    </div>
                    <div>
                        <div style="font-size:15px;font-weight:600;color:var(--text-primary);">&yen;<?php echo formatMoney($sponsor['money']); ?></div>
                        <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">
                            <i class="far fa-calendar-alt mr-1"></i><?php echo $sponsor['create_time']; ?>
                        </div>
                    </div>
                </div>
                <?php if (isset($sponsor['status'])): ?>
                    <?php if ($sponsor['status'] == 1): ?>
                        <span class="pc-tag pc-tag-green"><i class="fas fa-check-circle mr-1"></i>已确认</span>
                    <?php elseif ($sponsor['status'] == 0): ?>
                        <span class="pc-tag pc-tag-yellow"><i class="fas fa-clock mr-1"></i>待确认</span>
                    <?php else: ?>
                        <span class="pc-tag pc-tag-gray">未知</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- 赞助专属接口 -->
<div class="pc-card mb-6">
    <div class="pc-card-header">
        <div class="card-icon" style="background:rgba(139,92,246,0.1);color:#8b5cf6;"><i class="fas fa-crown"></i></div>
        <h3>赞助专属接口</h3>
        <span style="margin-left:auto;font-size:12px;color:var(--text-secondary);"><?php echo count($sponsor_apis); ?> 个接口</span>
    </div>
    <div class="pc-card-body">
        <?php if (empty($sponsor_apis)): ?>
        <div class="pc-empty-state">
            <div class="pc-empty-state-icon"><i class="fas fa-crown"></i></div>
            <p style="font-size:14px;color:var(--text-secondary);">暂无赞助专属接口</p>
            <p style="font-size:12px;color:#94a3b8;margin-top:4px;">管理员尚未添加赞助专属接口</p>
        </div>
        <?php else: ?>
        <main class="mobile-main"><div class="mobile-container">
<div class="grid grid-cols-2 gap-4">
            <?php foreach ($sponsor_apis as $api): ?>
            <?php
            $min_amount = floatval($api['sponsor_min_amount'] ?? 0);
            $level_mode = intval($api['sponsor_level_mode'] ?? 0);
            $level_id = intval($api['sponsor_level_id'] ?? 0);
            $can_access = true;
            $access_label = '';

            if ($level_mode === 1 && $level_id > 0) {
                // 按等级模式
                $db_levels = getSponsorLevelsFromDB();
                $required_lv = null;
                foreach ($db_levels as $dblv) {
                    if ($dblv['id'] == $level_id) {
                        $required_lv = $dblv;
                        break;
                    }
                }
                if ($required_lv) {
                    $can_access = $total_sponsor >= floatval($required_lv['min_amount']);
                    $access_label = $required_lv['name'];
                }
            } else {
                // 按金额模式
                $can_access = $min_amount <= 0 || $total_sponsor >= $min_amount;
                $access_label = $min_amount > 0 ? ('¥' . $min_amount) : '任意金额';
            }
            ?>
            <div class="pc-stat-card" style="flex-direction:column;align-items:flex-start;padding:20px;">
                <div class="flex items-center justify-between w-full mb-3">
                    <div style="font-size:14px;font-weight:600;color:var(--text-primary);"><?php echo htmlspecialchars($api['name']); ?></div>
                    <?php if (!$can_access): ?>
                        <span class="pc-tag pc-tag-red" style="font-size:11px;"><i class="fas fa-lock mr-1"></i>金额不足</span>
                    <?php else: ?>
                        <span class="pc-tag pc-tag-green" style="font-size:11px;"><i class="fas fa-unlock mr-1"></i>已解锁</span>
                    </div></main>
<?php endif; ?>
                </div>
                <div style="font-size:13px;color:var(--text-secondary);line-height:1.6;margin-bottom:12px;">
                    <?php echo htmlspecialchars($api['description'] ?? '暂无描述'); ?>
                </div>
                <div class="flex items-center justify-between w-full" style="margin-top:12px;">
                    <div style="font-size:12px;color:#d97706;font-weight:500;">
                        <?php if ($level_mode === 1 && !empty($access_label)): ?>
                            <i class="fas fa-crown mr-1" style="font-size:10px;"></i>需要 <?php echo htmlspecialchars($access_label); ?>
                        <?php elseif ($min_amount > 0): ?>
                            <i class="fas fa-crown mr-1" style="font-size:10px;"></i>最低赞助 &yen;<?php echo formatMoney($min_amount); ?>
                        <?php else: ?>
                        <?php endif; ?>
                    </div>
                    <a href="../detail.php?id=<?php echo $api['id']; ?>" target="_blank" style="font-size:12px;color:var(--primary);text-decoration:none;font-weight:500;display:flex;align-items:center;gap:4px;">
                        查看接口 <i class="fas fa-arrow-right" style="font-size:10px;"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- 赞助特权说明 -->
<div class="pc-card">
    <div class="pc-card-header">
        <div class="card-icon" style="background:rgba(245,158,11,0.1);color:#f59e0b;"><i class="fas fa-star"></i></div>
        <h3>赞助特权说明</h3>
    </div>
    <div class="pc-card-body">
        <div class="grid grid-cols-3 gap-4">
            <div style="text-align:center;padding:20px 16px;background:var(--bg-main);border-radius:14px;">
                <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#8b5cf6,#7c3aed);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="fas fa-unlock-alt text-white" style="font-size:18px;"></i>
                </div>
                <div style="font-size:14px;font-weight:600;color:var(--text-primary);margin-bottom:4px;">专属接口</div>
                <div style="font-size:12px;color:var(--text-secondary);line-height:1.5;">解锁所有赞助专属API接口</div>
            </div>
            <div style="text-align:center;padding:20px 16px;background:var(--bg-main);border-radius:14px;">
                <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="fas fa-crown text-white" style="font-size:18px;"></i>
                </div>
                <div style="font-size:14px;font-weight:600;color:var(--text-primary);margin-bottom:4px;">专属标识</div>
                <div style="font-size:12px;color:var(--text-secondary);line-height:1.5;">尊贵赞助用户专属身份标识</div>
            </div>
            <a href="feedback.php" style="text-decoration:none;">
<div style="text-align:center;padding:20px 16px;background:var(--bg-main);border-radius:14px;cursor:pointer;transition:all 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
    <div style="width:48px;height:48px;border-radius:14px;background:linear-gradient(135deg,#3b82f6,#2563eb);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
        <i class="fas fa-headset text-white" style="font-size:18px;"></i>
    </div>
    <div style="font-size:14px;font-weight:600;color:var(--text-primary);margin-bottom:4px;">优先支持</div>
    <div style="font-size:12px;color:var(--text-secondary);line-height:1.5;">提交反馈享受优先处理</div>
            </div>
            </a>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ==================== 手机端：赞助中心 ==================== -->

<!-- VIP身份卡片 -->
<div class="vip-card" style="border-radius:16px;padding:24px;margin-bottom:16px;">
    <div class="vip-shimmer"></div>
    <div style="position:relative;z-index:1;">
        <div class="flex items-center gap-4 mb-4">
            <div class="vip-crown" style="font-size:28px;"><i class="fas fa-crown"></i></div>
            <div>
                <h2 style="font-size:18px;font-weight:700;color:white;margin-bottom:4px;">尊贵赞助用户</h2>
                <div class="vip-level-badge" style="padding:4px 12px;font-size:12px;">
                    <?php if ($sponsor_system_enabled): ?>
                    <i class="<?php echo $sponsor_level['icon']; ?>" style="font-size:11px;"></i>
                    <span><?php echo $sponsor_level['name']; ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div style="text-align:center;padding:16px 0;border-top:1px solid rgba(255,255,255,0.2);border-bottom:1px solid rgba(255,255,255,0.2);margin-bottom:16px;">
            <div style="font-size:28px;font-weight:800;color:white;">&yen;<?php echo formatMoney($total_sponsor); ?></div>
            <div style="font-size:12px;color:rgba(255,255,255,0.7);margin-top:2px;">累计赞助金额</div>
        </div>
        <div class="grid grid-cols-3 gap-4">
            <div class="vip-stat-item">
                <div class="vip-stat-value" style="font-size:18px;"><?php echo count($sponsors); ?></div>
                <div class="vip-stat-label">赞助次数</div>
            </div>
            <div class="vip-stat-item">
                <div class="vip-stat-value" style="font-size:18px;"><?php echo $sponsor_days; ?></div>
                <div class="vip-stat-label">赞助天数</div>
            </div>
            <div class="vip-stat-item">
                <div class="vip-stat-value" style="font-size:18px;"><?php echo $all_api_count; ?></div>
                <div class="vip-stat-label">可用接口</div>
            </div>
        </div>
        <?php if ($first_sponsor_time): ?>
        <div style="margin-top:12px;font-size:11px;color:rgba(255,255,255,0.6);text-align:center;">
            <i class="far fa-calendar-alt mr-1"></i>首次赞助：<?php echo $first_sponsor_time; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- 等级说明 -->
<?php if ($sponsor_system_enabled): ?>
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
    <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
        <i class="fas fa-trophy text-purple-500 mr-2"></i> 赞助等级
    </h3>
    <?php
    if (!isset($levels)) {
        $levels = getSponsorLevels();
        foreach ($levels as &$lv) {
            $lv['desc'] = '累计赞助满 ¥' . ($lv['min'] < 1 ? '0.01' : formatMoney($lv['min']));
        }
        unset($lv);
    }
    ?>
    <div class="space-y-2">
        <?php foreach ($levels as $i => $lv):
            $reached = $total_sponsor >= $lv['min'];
            $is_current = false;
            $next_lv = isset($levels[$i + 1]) ? $levels[$i + 1] : null;
            if ($reached && ($next_lv === null || $total_sponsor < $next_lv['min'])) {
                $is_current = true;
            }
        ?>
        <div class="flex items-center gap-3 p-3 rounded-lg" style="background:<?php echo $is_current ? 'rgba(99,102,241,0.08);border:1px solid rgba(99,102,241,0.15);' : '#f9fafb;'; ?>">
            <div style="width:36px;height:36px;border-radius:10px;background:<?php echo $reached ? $lv['color'] : '#e5e7eb'; ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;opacity:<?php echo $reached ? '1' : '0.4'; ?>;">
                <i class="<?php echo $lv['icon']; ?> text-white" style="font-size:14px;"></i>
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium" style="color:<?php echo $reached ? '#1f2937' : '#9ca3af'; ?>"><?php echo $lv['name']; ?></span>
                    <?php if ($is_current): ?>
                    <span class="px-1.5 py-0.5 bg-purple-100 text-purple-600 text-xs rounded-full font-medium">当前等级</span>
                    <?php endif; ?>
                    <?php if ($reached && !$is_current): ?>
                    <i class="fas fa-check-circle text-green-500" style="font-size:11px;"></i>
                    <?php endif; ?>
                </div>
                <div class="text-xs text-gray-400 mt-0.5"><?php echo $lv['desc']; ?></div>
            </div>
            <div class="text-sm font-bold" style="color:<?php echo $reached ? $lv['color'] : '#9ca3af'; ?>;">&yen;<?php echo $lv['min'] < 1 ? '-' : formatMoney($lv['min']); ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php
    if (!isset($next_level)) {
        $next_level = null;
        $next_need = 0;
        $max_level_min_mobile = $levels[count($levels) - 1]['min'];
        if ($total_sponsor < $max_level_min_mobile) {
            foreach ($levels as $lv) {
                if ($total_sponsor < $lv['min']) {
                    $next_level = $lv;
                    $next_need = $lv['min'] - $total_sponsor;
                    break;
                }
            }
        }
    }
    if ($next_level):
    ?>
    <div class="mt-3 p-3 rounded-lg text-xs text-gray-500" style="background:rgba(99,102,241,0.08);">
        <i class="fas fa-arrow-up text-indigo-500 mr-1"></i>
        距离 <strong style="color:<?php echo $next_level['color']; ?>"><?php echo $next_level['name']; ?></strong> 还需赞助 <strong class="text-indigo-500">&yen;<?php echo formatMoney($next_need); ?></strong>
    </div>
    <?php elseif ($total_sponsor >= $max_level_min_mobile): ?>
    <div class="mt-3 p-3 rounded-lg text-xs" style="background:rgba(139,92,246,0.08);color:#8b5cf6;">
        <i class="fas fa-crown mr-1"></i>
        恭喜您已达到最高等级！感谢您的支持
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- 赞助记录 -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
    <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
        <i class="fas fa-history text-yellow-500 mr-2"></i> 我的赞助记录
        <span class="ml-auto text-xs text-gray-400 bg-gray-50 px-2 py-0.5 rounded-full"><?php echo count($sponsors); ?></span>
    </h3>
    <?php if (empty($sponsors)): ?>
        <div class="text-center py-6">
            <i class="fas fa-history text-gray-200 text-4xl mb-2"></i>
            <p class="text-gray-400 text-sm">暂无赞助记录</p>
        </div>
    <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($sponsors as $sponsor): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div class="flex items-center gap-3">
                    <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#fef3c7,#fde68a);display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-heart" style="color:#f59e0b;font-size:12px;"></i>
                    </div>
                    <div>
                        <span class="text-base font-bold text-yellow-600">&yen;<?php echo formatMoney($sponsor['money']); ?></span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <?php if (isset($sponsor['status'])): ?>
                        <?php if ($sponsor['status'] == 1): ?>
                            <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full font-medium">已确认</span>
                        <?php elseif ($sponsor['status'] == 0): ?>
                            <span class="px-2 py-0.5 bg-yellow-100 text-yellow-700 text-xs rounded-full font-medium">待确认</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 bg-gray-100 text-gray-500 text-xs rounded-full font-medium">未知</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- 赞助专属接口 -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
    <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
        <i class="fas fa-crown text-purple-500 mr-2"></i> 赞助专属接口
        <span class="ml-auto text-xs text-gray-400 bg-gray-50 px-2 py-0.5 rounded-full"><?php echo count($sponsor_apis); ?></span>
    </h3>
    <?php if (empty($sponsor_apis)): ?>
        <div class="text-center py-6">
            <i class="fas fa-crown text-gray-200 text-4xl mb-2"></i>
            <p class="text-gray-400 text-sm">暂无赞助专属接口</p>
            <p class="text-gray-300 text-xs mt-1">管理员尚未添加赞助专属接口</p>
        </div>
    <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($sponsor_apis as $api): ?>
            <?php
            $min_amount = floatval($api['sponsor_min_amount'] ?? 0);
            $level_mode = intval($api['sponsor_level_mode'] ?? 0);
            $level_id = intval($api['sponsor_level_id'] ?? 0);
            $can_access = true;
            $access_label = '';

            if ($level_mode === 1 && $level_id > 0) {
                // 按等级模式
                $db_levels = getSponsorLevelsFromDB();
                $required_lv = null;
                foreach ($db_levels as $dblv) {
                    if ($dblv['id'] == $level_id) {
                        $required_lv = $dblv;
                        break;
                    }
                }
                if ($required_lv) {
                    $can_access = $total_sponsor >= floatval($required_lv['min_amount']);
                    $access_label = $required_lv['name'];
                }
            } else {
                // 按金额模式
                $can_access = $min_amount <= 0 || $total_sponsor >= $min_amount;
                $access_label = $min_amount > 0 ? ('¥' . $min_amount) : '任意金额';
            }
            ?>
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($api['name']); ?></span>
                    <?php if (!$can_access): ?>
                        <span class="px-2 py-0.5 bg-red-100 text-red-600 text-xs rounded-full font-medium">
                            <i class="fas fa-lock mr-1" style="font-size:9px;"></i>金额不足
                        </span>
                    <?php else: ?>
                        <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full font-medium">
                            <i class="fas fa-unlock mr-1" style="font-size:9px;"></i>已解锁
                        </span>
                    <?php endif; ?>
                </div>
                <div class="text-xs text-gray-500 mb-2" style="line-height:1.5;"><?php echo htmlspecialchars($api['description'] ?? '暂无描述'); ?></div>
                <div class="flex items-center justify-between">
                    <div style="font-size:11px;color:#d97706;font-weight:500;">
                        <?php if ($level_mode === 1 && !empty($access_label)): ?>
                            <i class="fas fa-crown mr-1" style="font-size:9px;"></i>需要 <?php echo htmlspecialchars($access_label); ?>
                        <?php elseif ($min_amount > 0): ?>
                            <i class="fas fa-crown mr-1" style="font-size:9px;"></i>最低赞助 &yen;<?php echo formatMoney($min_amount); ?>
                        <?php else: ?>
                        <?php endif; ?>
                    </div>
                    <a href="../detail.php?id=<?php echo $api['id']; ?>" target="_blank" class="text-xs text-indigo-500 font-medium flex items-center gap-1" style="text-decoration:none;">
                        查看接口 <i class="fas fa-arrow-right" style="font-size:9px;"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- 赞助特权说明 -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4">
    <h3 class="font-semibold text-gray-800 text-sm mb-3 flex items-center">
        <i class="fas fa-star text-yellow-500 mr-2"></i> 赞助特权说明
    </h3>
    <div class="space-y-3">
        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
            <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#8b5cf6,#7c3aed);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas fa-unlock-alt text-white" style="font-size:14px;"></i>
            </div>
            <div>
                <div class="text-sm font-medium text-gray-700">解锁专属接口</div>
                <div class="text-xs text-gray-500 mt-0.5">解锁所有赞助专属API接口</div>
            </div>
        </div>
        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
            <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas fa-crown text-white" style="font-size:14px;"></i>
            </div>
            <div>
                <div class="text-sm font-medium text-gray-700">专属用户标识</div>
                <div class="text-xs text-gray-500 mt-0.5">尊贵赞助用户专属身份标识</div>
            </div>
        </div>
        <a href="feedback.php" style="text-decoration:none;display:block;">
        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg" style="cursor:pointer;">
            <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#2563eb);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas fa-headset text-white" style="font-size:14px;"></i>
            </div>
            <div>
                <div class="text-sm font-medium text-gray-700">优先支持 <i class="fas fa-arrow-right text-xs text-gray-400 ml-1"></i></div>
                <div class="text-xs text-gray-500 mt-0.5">提交反馈享受优先处理</div>
            </div>
        </div>
        </a>
    </div>
</div>

<?php endif; ?>
<?php endif; ?>
<?php require_once 'footer.php'; ?>
