<?php
require_once 'function.php';
checkLogin();
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);

// 用户筛选参数（从 user_manage.php 跳转过来）
$filter_user_id = intval($_GET['user_id'] ?? 0);
$filter_qq = trim($_GET['qq'] ?? '');
$filter_user = null;
if ($filter_user_id > 0 || !empty($filter_qq)) {
    if ($conn) {
        if ($filter_user_id > 0) {
            $stmt = mysqli_prepare($conn, "SELECT id, qq, nickname FROM user WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $filter_user_id);
        } else {
            $stmt = mysqli_prepare($conn, "SELECT id, qq, nickname FROM user WHERE qq = ?");
            mysqli_stmt_bind_param($stmt, 's', $filter_qq);
        }
        mysqli_stmt_execute($stmt);
        $filter_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if ($filter_user) {
            $filter_user_id = intval($filter_user['id']);
            $filter_qq = $filter_user['qq'];
        }
    }
}

// 处理封禁IP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ban_ip']) && !empty($_POST['ban_ip'])) {
    $ip = trim($_POST['ban_ip']);
    $reason = trim($_POST['reason'] ?? 'API调用异常');
    $expire = intval($_POST['expire']); // 0=永久
    
    addToBlacklist($ip, $reason, $expire);
    
    // 格式化封禁时长显示
    if ($expire == 0) {
        $expire_text = '永久';
    } elseif ($expire < 60) {
        $expire_text = $expire . '秒';
    } elseif ($expire < 3600) {
        $expire_text = ($expire / 60) . '分钟';
    } elseif ($expire < 86400) {
        $expire_text = ($expire / 3600) . '小时';
    } else {
        $expire_text = ($expire / 86400) . '天';
    }
    
    $success_message = 'IP封禁成功，封禁时长：' . $expire_text;
    if (!empty($reason)) {
        $success_message .= '，原因：' . $reason;
    }
    
    $_SESSION['admin_success_msg'] = $success_message;
    header('Location: api_call_log.php');
    exit;
}

// 获取查询参数
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// 获取API列表用于筛选
$api_list = [];
if ($conn) {
    $result = mysqli_query($conn, "SELECT id, name FROM api_list ORDER BY id DESC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $api_list[] = $row;
        }
    }
}

// 获取调用记录（加载全部用于前端实时搜索）
$list = [];
$total = 0;

if (!$conn) {
    echo '<div class="glass-card rounded-xl p-4 mb-6" style="border-left: 4px solid #ef4444;"><span style="color: #ef4444;">数据库连接失败，无法获取调用记录</span></div>';
} else {
    // 获取总记录数
    $count_sql = "SELECT COUNT(*) as total FROM api_call_log cl";
    $count_sql .= $filter_user_id > 0 ? " WHERE cl.user_id = $filter_user_id" : "";
    $count_result = mysqli_query($conn, $count_sql);
    if ($count_result && $count_row = mysqli_fetch_assoc($count_result)) {
        $total = $count_row['total'];
    }
    
    // 加载全部记录
    $sql = "SELECT cl.*, al.name as api_name FROM api_call_log cl INNER JOIN api_list al ON cl.api_id = al.id";
    $sql .= $filter_user_id > 0 ? " WHERE cl.user_id = $filter_user_id" : "";
    $sql .= " ORDER BY cl.id DESC";
    $result = mysqli_query($conn, $sql);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $list[] = $row;
        }
    }
}

// 输出数据到JS
$log_data_json = json_encode(array_map(function($item) {
    return [
        'id' => $item['id'],
        'ip' => $item['ip'],
        'api_id' => $item['api_id'],
        'api_name' => $item['api_name'] ?: '未知接口',
        'apikey' => substr($item['apikey'] ?? '', 0, 8) . '...' . substr($item['apikey'] ?? '', -4),
        'call_time' => $item['call_time'],
        'is_local' => ($item['ip'] == '127.0.0.1' || $item['ip'] == '::1')
    ];
}, $list), JSON_UNESCAPED_UNICODE);
?>

<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-history text-xl" style="color: var(--primary);"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold" style="color: var(--text-primary);">API调用记录</h1>
                <p style="color: var(--text-secondary);">查看和管理API调用记录</p>
            </div>
        </div>
    </div>

    <?php if ($filter_user): ?>
    <div class="glass-card rounded-2xl p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background: rgba(245,158,11,0.15);">
                    <i class="fas fa-user text-lg" style="color: #f59e0b;"></i>
                </div>
                <div>
                    <p class="text-sm font-medium" style="color:var(--text-primary);">正在查看：<strong><?php echo htmlspecialchars(!empty($filter_user['nickname']) ? $filter_user['nickname'] : $filter_user['qq']); ?></strong> 的调用记录</p>
                    <p class="text-xs" style="color:var(--text-secondary);">QQ: <?php echo htmlspecialchars($filter_user['qq']); ?> / ID: <?php echo $filter_user['id']; ?></p>
                </div>
            </div>
            <a href="user_manage.php" class="btn btn-secondary text-sm py-2">
                <i class="fas fa-arrow-left mr-1.5"></i>返回用户管理
            </a>
        </div>
    </div>
    <?php endif; ?>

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

    <!-- 搜索筛选 -->
    <div class="glass-card rounded-2xl p-4 sm:p-6">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-filter text-sm" style="color: var(--primary);"></i>
            </div>
            <h3 class="text-sm font-semibold" style="color: var(--text-primary);">筛选记录</h3>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label class="block text-xs font-medium mb-1.5" style="color: var(--text-secondary);">IP 地址</label>
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color: var(--text-secondary);"></i>
                    <input type="text" id="logSearch" placeholder="输入 IP 搜索..." oninput="renderLogList()" class="form-input text-sm" style="padding-left: 32px;">
                </div>
            </div>
            <div class="sm:col-span-5">
                <label class="block text-xs font-medium mb-1.5" style="color: var(--text-secondary);">API 接口</label>
                <div class="relative">
                    <i class="fas fa-plug absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color: var(--text-secondary);"></i>
                    <select id="logApiFilter" onchange="renderLogList()" class="form-input text-sm" style="padding-left: 32px; padding-right: 32px; appearance: none;">
                        <option value="0">全部接口</option>
                        <?php foreach ($api_list as $api): ?>
                            <option value="<?php echo $api['id']; ?>"><?php echo htmlspecialchars($api['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] pointer-events-none" style="color: var(--text-secondary);"></i>
                </div>
            </div>
            <div class="sm:col-span-2">
                <button onclick="resetLogFilter()" class="btn btn-secondary text-sm py-2 w-full">
                    <i class="fas fa-rotate-left mr-1.5 text-xs"></i> 重置
                </button>
            </div>
        </div>
        <p id="filterResult" class="mt-3 text-xs hidden" style="color: var(--text-secondary);">找到 <span id="filterCount" class="font-medium" style="color: var(--primary);">0</span> 条记录</p>
    </div>

    <!-- IP调用统计 -->
    <div class="glass-card rounded-2xl p-4 sm:p-6" id="ipStatsSection">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-lg font-semibold flex items-center" style="color: var(--text-primary);">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center mr-3" style="background: var(--primary-light);">
                    <i class="fas fa-chart-pie" style="color: var(--primary);"></i>
                </div>
                IP调用统计
            </h2>
            <span class="text-sm" style="color: var(--text-secondary);">
                显示前10个调用次数最多的IP
            </span>
        </div>
        
        <?php
        // 获取IP调用统计（用户筛选模式下只统计该用户）
        $ip_stats = [];
        if ($conn) {
            if ($filter_user_id > 0) {
                $stats_sql = "SELECT ip, COUNT(*) as call_count FROM api_call_log WHERE user_id = $filter_user_id GROUP BY ip ORDER BY call_count DESC LIMIT 10";
            } else {
                $stats_sql = "SELECT ip, COUNT(*) as call_count FROM api_call_log GROUP BY ip ORDER BY call_count DESC LIMIT 10";
            }
            $stats_result = mysqli_query($conn, $stats_sql);
            if ($stats_result) {
                while ($row = mysqli_fetch_assoc($stats_result)) {
                    $ip_stats[] = $row;
                }
            }
        }
        ?>
        
        <?php if (empty($ip_stats)): ?>
            <div class="p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-chart-pie text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无IP调用记录</p>
            </div>
        <?php else: ?>
            <!-- 桌面端表格 -->
            <div class="hidden md:block overflow-x-auto rounded-lg" style="border: 1px solid var(--border-color);">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>排名</th>
                            <th>IP地址</th>
                            <th>调用次数</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rank = 1;
                        foreach ($ip_stats as $stat) {
                            echo '<tr>';
                            echo '<td class="whitespace-nowrap">';
                            echo '<div class="flex items-center">';
                            if ($rank === 1) {
                                echo '<span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold mr-2" style="background: var(--primary); color: white;">1</span>';
                            } elseif ($rank === 2) {
                                echo '<span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold mr-2" style="background: var(--text-secondary); color: white;">2</span>';
                            } elseif ($rank === 3) {
                                echo '<span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold mr-2" style="background: #10b981; color: white;">3</span>';
                            } else {
                                echo '<span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold mr-2" style="background: var(--bg-secondary); color: var(--text-primary);">' . $rank . '</span>';
                            }
                            echo '</div>';
                            echo '</td>';
                            echo '<td class="whitespace-nowrap">';
                            echo '<div class="flex items-center">';
                            echo '<div class="w-8 h-8 rounded-full flex items-center justify-center mr-3" style="background: var(--primary-light);">';
                            echo '<i class="fas fa-globe text-sm" style="color: var(--primary);"></i>';
                            echo '</div>';
                            echo '<span class="text-sm font-medium" style="color: var(--text-primary);">' . htmlspecialchars($stat['ip']) . '</span>';
                            echo '</div>';
                            echo '</td>';
                            echo '<td class="whitespace-nowrap">';
                            echo '<span class="badge badge-info">';
                            echo $stat['call_count'] . ' 次';
                            echo '</span>';
                            echo '</td>';
                            echo '<td class="whitespace-nowrap">';
                            echo '<div class="flex gap-2">';
                            echo '<button onclick="showBanModal(\'' . htmlspecialchars($stat['ip']) . '\')" class="btn btn-danger text-xs py-1 px-2">';
                            echo '<i class="fas fa-ban mr-1"></i> 封禁';
                            echo '</button>';
                            echo '<a href="api_call_log.php?ip=' . urlencode($stat['ip']) . '" class="btn btn-primary text-xs py-1 px-2">';
                            echo '<i class="fas fa-eye mr-1"></i> 查看';
                            echo '</a>';
                            echo '</div>';
                            echo '</td>';
                            echo '</tr>';
                            $rank++;
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <!-- 移动端卡片式布局 -->
            <div class="md:hidden space-y-3">
                <?php
                $max_count = !empty($ip_stats) ? $ip_stats[0]['call_count'] : 1;
                $rank = 1;
                foreach ($ip_stats as $stat) {
                    $percent = round(($stat['call_count'] / $max_count) * 100);
                    if ($rank === 1) { $rank_color = 'var(--primary)'; $rank_bg = 'var(--primary)'; }
                    elseif ($rank === 2) { $rank_color = 'var(--text-secondary)'; $rank_bg = 'var(--text-secondary)'; }
                    elseif ($rank === 3) { $rank_color = '#10b981'; $rank_bg = '#10b981'; }
                    else { $rank_color = 'var(--text-primary)'; $rank_bg = 'var(--text-secondary)'; }
                    echo '<div class="p-4 rounded-xl" style="background: var(--bg-main);">';
                    echo '<div class="flex items-center justify-between mb-2.5">';
                    echo '<div class="flex items-center gap-3">';
                    echo '<span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-bold" style="background: ' . $rank_bg . '20; color: ' . $rank_bg . ';">' . $rank . '</span>';
                    echo '<div class="flex items-center gap-2">';
                    echo '<span class="text-sm font-medium" style="color: var(--text-primary);">' . htmlspecialchars($stat['ip']) . '</span>';
                    echo '</div>';
                    echo '</div>';
                    echo '<span class="text-sm font-bold" style="color: ' . $rank_bg . ';">' . $stat['call_count'] . '次</span>';
                    echo '</div>';
                    // 进度条
                    echo '<div class="w-full h-1.5 rounded-full mb-3" style="background: var(--bg-secondary);">';
                    echo '<div class="h-full rounded-full" style="width:' . $percent . '%; background: ' . $rank_bg . '; transition: width 0.3s;"></div>';
                    echo '</div>';
                    echo '<div class="flex justify-end gap-2">';
                    echo '<button onclick="showBanModal(\'' . htmlspecialchars($stat['ip']) . '\')" class="btn btn-danger text-xs py-1 px-2.5">';
                    echo '<i class="fas fa-ban"></i>';
                    echo '</button>';
                    echo '<a href="api_call_log.php?ip=' . urlencode($stat['ip']) . '" class="btn btn-primary text-xs py-1 px-2.5">';
                    echo '<i class="fas fa-eye"></i>';
                    echo '</a>';
                    echo '</div>';
                    echo '</div>';
                    $rank++;
                }
                ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 调用记录列表 -->
    <div class="glass-card rounded-2xl overflow-hidden">
        <div class="p-4 sm:p-6 flex items-center gap-3" style="border-bottom: 1px solid var(--border-color);">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-list text-base" style="color: var(--primary);"></i>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-semibold" style="color: var(--text-primary);">调用记录</h2>
                <p class="text-xs" style="color: var(--text-secondary);">共 <span id="logTotal"><?php echo $total; ?></span> 条记录</p>
            </div>
        </div>

        <!-- 桌面端表格 -->
        <div class="hidden md:block overflow-x-auto" id="desktopLogTable">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><i class="fas fa-list-ol mr-1.5" style="color: var(--primary);"></i>序号</th>
                        <th><i class="fas fa-globe mr-1.5" style="color: var(--primary);"></i>调用IP</th>
                        <th><i class="fas fa-link mr-1.5" style="color: var(--primary);"></i>API接口</th>
                        <th><i class="fas fa-key mr-1.5" style="color: var(--primary);"></i>API Key</th>
                        <th><i class="fas fa-clock mr-1.5" style="color: var(--primary);"></i>调用时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody id="desktopLogBody"></tbody>
            </table>
        </div>

        <!-- 移动端卡片 -->
        <div class="md:hidden divide-y" style="border-color: var(--border-color);" id="mobileLogCards"></div>

        <!-- 空状态 -->
        <div id="logEmptyState" class="p-12 text-center hidden">
            <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                <i class="fas fa-search text-2xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
            </div>
            <p style="color: var(--text-secondary);">没有匹配的记录</p>
        </div>

        <!-- 分页 -->
        <div id="logPagination" class="px-4 sm:px-6 py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3" style="border-top: 1px solid var(--border-color);"></div>
    </div>
</div>

<!-- 封禁IP弹窗 -->
<div id="banModal" class="fixed inset-0 bg-black/50 backdrop-filter backdrop-blur-sm z-50 hidden flex items-center justify-center">
    <div class="glass-card rounded-2xl w-full max-w-md mx-4 overflow-hidden" style="max-height:90vh;display:flex;flex-direction:column;">
        <!-- 头部 -->
        <div class="px-6 pt-5 pb-4 flex justify-between items-center flex-shrink-0" style="border-bottom:1px solid var(--border-color);">
            <h3 class="text-base font-semibold" style="color: var(--text-primary);">封禁IP</h3>
            <button type="button" onclick="closeBanModal()" class="w-8 h-8 rounded-xl flex items-center justify-center" style="color: var(--text-secondary);background:var(--hover-bg);">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
        <!-- 内容（可滚动） -->
        <div class="px-6 py-5 overflow-y-auto flex-1 space-y-5">
            <p style="color: var(--text-secondary);">确定要封禁IP <span id="banIp" class="font-medium" style="color: var(--text-primary);"></span> 吗？</p>
            
            <!-- 封禁原因 -->
            <div>
                <label class="block text-xs font-medium mb-1.5 uppercase tracking-wider" style="color: var(--text-secondary);">封禁原因（选填）</label>
                <input type="text" id="banReason" placeholder="请输入封禁原因" class="form-input text-sm">
            </div>
            
            <!-- 封禁时长 -->
            <div>
                <label class="block text-xs font-medium mb-2 uppercase tracking-wider" style="color: var(--text-secondary);">封禁时长</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="selectExpire(600)" class="btn btn-secondary text-sm py-2" id="expire-600">10分钟</button>
                    <button type="button" onclick="selectExpire(3600)" class="btn btn-secondary text-sm py-2" id="expire-3600">1小时</button>
                    <button type="button" onclick="selectExpire(86400)" class="btn btn-secondary text-sm py-2" id="expire-86400">24小时</button>
                    <button type="button" onclick="selectExpire(0)" class="text-sm py-2 rounded-xl font-medium text-white" style="background:#ef4444;" id="expire-0">永久</button>
                </div>
            </div>
            
            <!-- 自定义时长 -->
            <div class="pt-4" style="border-top: 1px solid var(--border-color);">
                <label class="block text-xs font-medium mb-2 uppercase tracking-wider" style="color: var(--text-secondary);">自定义时长</label>
                <div class="flex gap-2">
                    <input type="number" id="customTime" min="1" placeholder="输入时长" class="form-input text-sm flex-1">
                    <select id="customUnit" class="form-input text-sm" style="width:auto;min-width:70px;">
                        <option value="60">分钟</option>
                        <option value="3600">小时</option>
                        <option value="86400">天</option>
                    </select>
                    <button type="button" onclick="selectCustomExpire()" class="btn btn-secondary text-sm py-2 px-3">选择</button>
                </div>
            </div>
            
            <!-- 选中的时长 -->
            <div class="p-3 rounded-xl" style="background: var(--hover-bg);border:1px solid var(--border-color);">
                <p class="text-sm" style="color: var(--text-secondary);">
                    <span>选中的封禁时长：</span>
                    <span id="selectedExpireText" class="font-semibold" style="color: var(--primary);">请选择封禁时长</span>
                </p>
                <input type="hidden" id="selectedExpire" value="0">
            </div>
        </div>
        <!-- 底部按钮 -->
        <div class="px-6 py-4 flex justify-end gap-3 flex-shrink-0" style="border-top:1px solid var(--border-color);">
            <button type="button" onclick="closeBanModal()" class="btn btn-secondary">取消</button>
            <button type="button" onclick="confirmBan()" class="btn btn-primary">确定封禁</button>
        </div>
    </div>
</div>

<script>
// 全部日志数据
const allLogs = <?php echo $log_data_json ?: '[]'; ?>;
let currentPage = 1;
const pageSize = 20;
let filteredLogs = [...allLogs];

// 逃离HTML
function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

// 筛选
function getFilteredLogs() {
    const ipText = document.getElementById('logSearch').value.toLowerCase().trim();
    const apiId = document.getElementById('logApiFilter').value;
    return allLogs.filter(item => {
        const ipMatch = !ipText || item.ip.toLowerCase().indexOf(ipText) !== -1;
        const apiMatch = !apiId || apiId === '0' || String(item.api_id) === apiId;
        return ipMatch && apiMatch;
    });
}

// 渲染列表
function renderLogList() {
    filteredLogs = getFilteredLogs();
    currentPage = 1;

    const isFiltering = document.getElementById('logSearch').value.trim() !== '' || document.getElementById('logApiFilter').value !== '0';
    const ipStats = document.getElementById('ipStatsSection');
    <?php if (!$filter_user): ?>
    if (ipStats) ipStats.style.display = isFiltering ? 'none' : '';
    <?php endif; ?>

    const resultEl = document.getElementById('filterResult');
    const countEl = document.getElementById('filterCount');
    if (isFiltering) {
        countEl.textContent = filteredLogs.length;
        resultEl.classList.remove('hidden');
    } else {
        resultEl.classList.add('hidden');
    }

    renderPage();
}

function resetLogFilter() {
    document.getElementById('logSearch').value = '';
    document.getElementById('logApiFilter').value = '0';
    const ipStats = document.getElementById('ipStatsSection');
    <?php if (!$filter_user): ?>
    if (ipStats) ipStats.style.display = '';
    <?php endif; ?>
    renderLogList();
}

function renderPage() {
    const total = filteredLogs.length;
    const totalPages = Math.max(1, Math.ceil(total / pageSize));
    if (currentPage > totalPages) currentPage = totalPages;
    const start = (currentPage - 1) * pageSize;
    const pageData = filteredLogs.slice(start, start + pageSize);

    // 桌面端表格
    const desktopBody = document.getElementById('desktopLogBody');
    const mobileCards = document.getElementById('mobileLogCards');
    const emptyState = document.getElementById('logEmptyState');

    if (pageData.length === 0) {
        desktopBody.innerHTML = '';
        mobileCards.innerHTML = '';
        emptyState.classList.remove('hidden');
    } else {
        emptyState.classList.add('hidden');

        // 桌面端
        let desktopHtml = '';
        pageData.forEach((item, i) => {
            const idx = start + i + 1;
            const ipBadge = item.is_local
                ? `<span class="badge badge-info">${escHtml(item.ip)} <span style="background:var(--primary);color:white;margin-left:4px;padding:1px 6px;border-radius:4px;font-size:11px;">服务器</span></span>`
                : `<span class="badge" style="background:var(--bg-secondary);color:var(--text-primary);">${escHtml(item.ip)}</span>`;
            desktopHtml += `<tr>
                <td class="whitespace-nowrap font-medium">${idx}</td>
                <td class="whitespace-nowrap">${ipBadge}</td>
                <td class="whitespace-nowrap"><span class="badge badge-success">${escHtml(item.api_name)}</span></td>
                <td><code class="text-xs px-2 py-1 rounded" style="background:var(--hover-bg);color:var(--text-secondary);">${escHtml(item.apikey || '-')}</code></td>
                <td class="whitespace-nowrap"><div class="flex items-center"><i class="far fa-clock mr-2" style="color:var(--text-secondary);opacity:0.6;"></i><span>${item.call_time}</span></div></td>
                <td><button onclick="showBanModal('${escHtml(item.ip)}')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-ban mr-1"></i>封禁</button></td>
            </tr>`;
        });
        desktopBody.innerHTML = desktopHtml;

        // 移动端
        let mobileHtml = '';
        pageData.forEach((item, i) => {
            const idx = start + i + 1;
            const ipBadge = item.is_local
                ? `<span class="badge badge-info">${escHtml(item.ip)} <span style="background:var(--primary);color:white;margin-left:4px;padding:1px 6px;border-radius:4px;font-size:11px;">服务器</span></span>`
                : `<span class="badge" style="background:var(--bg-secondary);color:var(--text-primary);">${escHtml(item.ip)}</span>`;
            mobileHtml += `<div class="p-4">
                <div class="flex justify-between items-start mb-3">
                    <div>${ipBadge}</div>
                    <span class="text-xs font-medium" style="color:var(--text-secondary);">#${idx}</span>
                </div>
                <div class="grid grid-cols-2 gap-2 mb-3">
                    <div><p class="text-xs mb-1" style="color:var(--text-secondary);">API接口</p><span class="badge badge-success">${escHtml(item.api_name)}</span></div>
                    <div><p class="text-xs mb-1" style="color:var(--text-secondary);">API Key</p><code class="text-xs px-2 py-1 rounded" style="background:var(--hover-bg);color:var(--text-secondary);">${escHtml(item.apikey || '-')}</code></div>
                    <div><p class="text-xs mb-1" style="color:var(--text-secondary);">调用时间</p><p class="text-sm" style="color:var(--text-primary);">${item.call_time}</p></div>
                </div>
                <div class="flex justify-end"><button onclick="showBanModal('${escHtml(item.ip)}')" class="btn btn-danger text-xs py-1.5 px-3"><i class="fas fa-ban mr-1"></i>封禁</button></div>
            </div>`;
        });
        mobileCards.innerHTML = mobileHtml;
    }

    // 分页
    renderPagination(total, totalPages);
}

function renderPagination(total, totalPages) {
    const container = document.getElementById('logPagination');
    if (totalPages <= 1) { container.innerHTML = ''; return; }

    let pagesHtml = `<div class="text-xs sm:text-sm" style="color:var(--text-secondary);">
        <i class="fas fa-info-circle mr-1"></i>
        筛选结果 <span style="color:var(--text-primary);font-weight:600;">${total}</span> 条，第 <span style="color:var(--text-primary);font-weight:600;">${currentPage}</span>/${totalPages} 页
    </div><div class="flex items-center gap-1 sm:gap-2">`;

    pagesHtml += `<button onclick="goPage(${currentPage - 1})" class="btn btn-secondary text-xs sm:text-sm py-1 px-2 sm:px-3" ${currentPage === 1 ? 'disabled style="opacity:0.5;pointer-events:none;"' : ''}><i class="fas fa-chevron-left"></i></button>`;

    const startP = Math.max(1, currentPage - 2);
    const endP = Math.min(totalPages, currentPage + 2);
    for (let i = startP; i <= endP; i++) {
        pagesHtml += `<button onclick="goPage(${i})" class="btn ${i === currentPage ? 'btn-primary' : 'btn-secondary'} text-xs sm:text-sm py-1 px-2 sm:px-3">${i}</button>`;
    }

    pagesHtml += `<button onclick="goPage(${currentPage + 1})" class="btn btn-secondary text-xs sm:text-sm py-1 px-2 sm:px-3" ${currentPage === totalPages ? 'disabled style="opacity:0.5;pointer-events:none;"' : ''}><i class="fas fa-chevron-right"></i></button>`;
    pagesHtml += '</div>';
    container.innerHTML = pagesHtml;
}

function goPage(p) {
    const totalPages = Math.max(1, Math.ceil(filteredLogs.length / pageSize));
    if (p < 1 || p > totalPages) return;
    currentPage = p;
    renderPage();
}

// 初始化渲染
renderLogList();

// 如果URL中有ip参数，自动填入搜索框并过滤
(function() {
    var params = new URLSearchParams(window.location.search);
    var ipParam = params.get('ip');
    if (ipParam) {
        var searchBox = document.getElementById('logSearch');
        if (searchBox) {
            searchBox.value = ipParam;
            renderLogList();
        }
    }
})();

let currentBanIp = '';

function showBanModal(ip) {
    currentBanIp = ip;
    document.getElementById('banIp').textContent = ip;
    document.getElementById('banModal').classList.remove('hidden');
    // 重置选择状态
    resetExpireSelection();
}

function closeBanModal() {
    document.getElementById('banModal').classList.add('hidden');
    currentBanIp = '';
}

function resetExpireSelection() {
    // 重置按钮样式
    const expireButtons = ['expire-600', 'expire-3600', 'expire-86400', 'expire-0'];
    expireButtons.forEach(id => {
        const button = document.getElementById(id);
        if (button) {
            button.classList.remove('btn-primary');
            if (id === 'expire-0') {
                button.classList.add('btn-danger');
            } else {
                button.classList.add('btn-secondary');
            }
        }
    });
    
    // 重置选中状态
    document.getElementById('selectedExpire').value = '0';
    document.getElementById('selectedExpireText').textContent = '请选择封禁时长';
    document.getElementById('customTime').value = '';
}

function selectExpire(expire) {
    // 重置按钮样式
    resetExpireSelection();
    
    // 高亮选中的按钮
    const buttonId = 'expire-' + expire;
    const button = document.getElementById(buttonId);
    if (button) {
        button.classList.remove('btn-secondary', 'btn-danger');
        button.classList.add('btn-primary');
    }
    
    // 设置选中的时长
    document.getElementById('selectedExpire').value = expire;
    
    // 更新显示文本
    let expireText = '';
    if (expire === 0) {
        expireText = '永久';
    } else if (expire === 600) {
        expireText = '10分钟';
    } else if (expire === 3600) {
        expireText = '1小时';
    } else if (expire === 86400) {
        expireText = '24小时';
    }
    document.getElementById('selectedExpireText').textContent = expireText;
}

function selectCustomExpire() {
    const time = parseInt(document.getElementById('customTime').value);
    const unit = parseInt(document.getElementById('customUnit').value);
    
    if (!time || time < 1) {
        alert('请输入有效的时长');
        return;
    }
    
    const expire = time * unit;
    const unitText = unit === 60 ? '分钟' : (unit === 3600 ? '小时' : '天');
    
    // 重置按钮样式
    resetExpireSelection();
    
    // 设置选中的时长
    document.getElementById('selectedExpire').value = expire;
    document.getElementById('selectedExpireText').textContent = time + unitText;
}

function confirmBan() {
    if (!currentBanIp) return;
    
    const expire = parseInt(document.getElementById('selectedExpire').value);
    if (expire === 0 && document.getElementById('selectedExpireText').textContent === '请选择封禁时长') {
        alert('请选择封禁时长');
        return;
    }
    
    const reason = document.getElementById('banReason').value;
    const expireText = document.getElementById('selectedExpireText').textContent;
    
    let confirmText = '确定要封禁IP ' + currentBanIp + ' ' + expireText;
    if (reason) {
        confirmText += '，原因：' + reason;
    }
    confirmText += '吗？';
    
    if (confirm(confirmText)) {
        // 使用POST请求
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'api_call_log.php';
        
        const ipInput = document.createElement('input');
        ipInput.type = 'hidden';
        ipInput.name = 'ban_ip';
        ipInput.value = currentBanIp;
        form.appendChild(ipInput);
        
        const expireInput = document.createElement('input');
        expireInput.type = 'hidden';
        expireInput.name = 'expire';
        expireInput.value = expire;
        form.appendChild(expireInput);
        
        const reasonInput = document.createElement('input');
        reasonInput.type = 'hidden';
        reasonInput.name = 'reason';
        reasonInput.value = reason;
        form.appendChild(reasonInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// 点击遮罩层关闭弹窗
document.getElementById('banModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBanModal();
    }
});
</script>

<?php include 'footer.php'; ?>
