<?php
define('IN_USER', true);
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once '../function.php';

$user_qq = $_SESSION['user_qq'];
$user_nickname = $_SESSION['user_nickname'];

// 查询全部调用记录（不分页）
$list = [];
$sql = "SELECT cl.*, al.name as api_name FROM api_call_log cl LEFT JOIN api_list al ON cl.api_id = al.id WHERE cl.qq = ? ORDER BY cl.id DESC";
$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $user_qq);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $apikey = $row['apikey'] ?? '';
        $row['apikey_masked'] = strlen($apikey) > 12
            ? substr($apikey, 0, 8) . '...' . substr($apikey, -4)
            : (strlen($apikey) > 0 ? substr($apikey, 0, 4) . '...' : '-');
        $list[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$total_count = count($list);

// 统计：今日调用
$today_count = 0;
$today_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM api_call_log WHERE qq = ? AND DATE(call_time) = CURDATE()");
if ($today_stmt) {
    mysqli_stmt_bind_param($today_stmt, 's', $user_qq);
    mysqli_stmt_execute($today_stmt);
    $today_res = mysqli_stmt_get_result($today_stmt);
    if ($today_res && $r = mysqli_fetch_assoc($today_res)) {
        $today_count = intval($r['cnt']);
    }
    mysqli_stmt_close($today_stmt);
}

// 统计：本月调用
$month_count = 0;
$month_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM api_call_log WHERE qq = ? AND YEAR(call_time) = YEAR(CURDATE()) AND MONTH(call_time) = MONTH(CURDATE())");
if ($month_stmt) {
    mysqli_stmt_bind_param($month_stmt, 's', $user_qq);
    mysqli_stmt_execute($month_stmt);
    $month_res = mysqli_stmt_get_result($month_stmt);
    if ($today_res && $r = mysqli_fetch_assoc($month_res)) {
        $month_count = intval($r['cnt']);
    }
    mysqli_stmt_close($month_stmt);
}

// IP统计：该用户各IP调用次数
$ip_stats = [];
$ip_stmt = mysqli_prepare($conn, "SELECT ip, COUNT(*) as cnt FROM api_call_log WHERE qq = ? GROUP BY ip ORDER BY cnt DESC LIMIT 10");
if ($ip_stmt) {
    mysqli_stmt_bind_param($ip_stmt, 's', $user_qq);
    mysqli_stmt_execute($ip_stmt);
    $ip_res = mysqli_stmt_get_result($ip_stmt);
    while ($r = mysqli_fetch_assoc($ip_res)) {
        $ip_stats[] = $r;
    }
    mysqli_stmt_close($ip_stmt);
}
?>

<?php include 'header.php'; ?>

<style>
.log-page-wrap { max-width: 100%; overflow-x: hidden; box-sizing: border-box; }
.log-stat-card {
    padding: 1.1rem 1.25rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #ffffff;
    box-shadow: var(--elev-1);
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}
.log-stat-card:hover { box-shadow: var(--elev-2); border-color: var(--line-strong); }
.log-stat-card:hover { transform: translateY(-2px); }
.log-stat-value {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--text-primary);
    line-height: 1.1;
    letter-spacing: -0.02em;
}
.log-search-box { position: relative; }
.log-search-box input { width:100%; padding: 0.625rem 0.875rem 0.625rem 2.5rem; border-radius: 0.75rem; border: 1px solid var(--border-color); background: var(--bg-input, rgba(0,0,0,0.05)); color: var(--text-primary); font-size: 0.875rem; outline: none; transition: border-color 0.2s; box-sizing: border-box; }
.log-search-box input:focus { border-color: var(--primary); }
.log-search-box i { position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: var(--text-secondary); font-size: 0.875rem; }
.log-table { width:100%; border-collapse: collapse; }
.log-table th { padding: 0.75rem 1rem; text-align: left; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-secondary); border-bottom: 1px solid var(--border-color); white-space: nowrap; }
.log-table td { padding: 0.75rem 1rem; font-size: 0.8125rem; border-bottom: 1px solid var(--border-color); color: var(--text-primary); }
.log-table tr:hover td { background: var(--hover-bg, rgba(99,102,241,0.05)); }
.log-table code { font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 0.375rem; background: var(--hover-bg, rgba(99,102,241,0.08)); color: var(--text-secondary); }
.log-card {
    padding: 1rem;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #ffffff;
    box-shadow: var(--elev-1);
    margin-bottom: 0.6rem;
}
.log-empty { text-align: center; padding: 3rem 1rem; color: var(--text-secondary); }
.log-empty i { font-size: 3rem; margin-bottom: 1rem; opacity: 0.3; }
.ip-bar-container { height: 6px; border-radius: 3px; background: var(--hover-bg, rgba(99,102,241,0.08)); overflow: hidden; }
.ip-bar-fill { height: 100%; border-radius: 3px; background: linear-gradient(90deg, var(--primary), var(--primary-hover, #818cf8)); transition: width 0.3s; }
</style>

<div class="log-page-wrap">

<!-- 统计卡片 -->
<div class="grid grid-cols-3 gap-3 mb-4">
    <div class="log-stat-card text-center">
        <p class="text-xs font-medium mb-1" style="color:var(--text-secondary);">今日调用</p>
        <div class="log-stat-value"><?php echo number_format($today_count); ?></div>
    </div>
    <div class="log-stat-card text-center">
        <p class="text-xs font-medium mb-1" style="color:var(--text-secondary);">本月调用</p>
        <div class="log-stat-value"><?php echo number_format($month_count); ?></div>
    </div>
    <div class="log-stat-card text-center">
        <p class="text-xs font-medium mb-1" style="color:var(--text-secondary);">累计调用</p>
        <div class="log-stat-value"><?php echo number_format($total_count); ?></div>
    </div>
</div>

<!-- IP 调用统计 -->
<?php if (!empty($ip_stats)): ?>
<div class="pc-card mb-4" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:1rem;padding:1.25rem;">
    <h3 class="text-sm font-semibold mb-3" style="color:var(--text-primary);"><i class="fas fa-chart-bar mr-1.5" style="color:var(--primary);"></i>IP 调用统计</h3>
    <div class="space-y-2">
        <?php 
        $max_cnt = $ip_stats[0]['cnt'];
        foreach ($ip_stats as $stat): 
            $pct = $max_cnt > 0 ? round($stat['cnt'] / $max_cnt * 100) : 0;
        ?>
        <div class="flex items-center gap-3">
            <span class="text-xs font-mono" style="color:var(--text-primary);min-width:120px;"><?php echo htmlspecialchars($stat['ip']); ?></span>
            <div class="flex-1 ip-bar-container">
                <div class="ip-bar-fill" style="width:<?php echo $pct; ?>%"></div>
            </div>
            <span class="text-xs font-medium" style="color:var(--text-secondary);min-width:40px;text-align:right;"><?php echo $stat['cnt']; ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- 搜索栏 -->
<div class="log-search-box mb-4">
    <i class="fas fa-search"></i>
    <input type="text" id="logSearchInput" placeholder="搜索接口名称、API Key、IP..." oninput="filterLogs()">
</div>

<!-- PC 端表格 -->
<div class="hidden md:block overflow-x-auto" style="background:var(--bg-card);border:1px solid var(--border-color);border-radius:12px;overflow:hidden;">
    <table class="log-table">
        <thead>
            <tr>
                <th>#</th>
                <th>接口名称</th>
                <th>API Key / 调用 IP</th>
                <th>调用时间</th>
            </tr>
        </thead>
        <tbody id="logTableBody">
            <?php foreach ($list as $i => $item): ?>
            <tr>
                <td style="color:var(--text-secondary);"><?php echo $i + 1; ?></td>
                <td><span style="color:var(--text-primary);font-weight:500;"><?php echo htmlspecialchars($item['api_name'] ?: '未知接口'); ?></span></td>
                <td>
                    <code style="display:block;"><?php echo htmlspecialchars($item['apikey_masked']); ?></code>
                    <span style="display:block;margin-top:3px;font-size:0.7rem;color:var(--text-secondary);">
                        <i class="fas fa-globe" style="font-size:0.6rem;opacity:.7;"></i>
                        <?php echo htmlspecialchars($item['ip']); ?>
                    </span>
                </td>
                <td style="color:var(--text-secondary);font-size:0.75rem;white-space:nowrap;"><?php echo $item['call_time']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- 手机端卡片 -->
<div class="md:hidden" id="logCardList">
    <?php if (empty($list)): ?>
    <div class="log-empty">
        <i class="fas fa-inbox block"></i>
        <p>暂无调用记录</p>
    </div>
    <?php else: ?>
    <?php foreach ($list as $i => $item): ?>
    <div class="log-card" data-search="<?php echo htmlspecialchars(strtolower(($item['api_name'] ?: '') . ' ' . $item['apikey_masked'] . ' ' . $item['ip'])); ?>">
        <div class="flex items-center justify-between mb-2">
            <span style="color:var(--text-primary);font-weight:500;font-size:0.875rem;"><?php echo htmlspecialchars($item['api_name'] ?: '未知接口'); ?></span>
            <span style="color:var(--text-secondary);font-size:0.75rem;">#<?php echo $i + 1; ?></span>
        </div>
        <div style="color:var(--text-secondary);font-size:0.75rem;">
            <div style="display:flex;align-items:center;gap:6px;">
                <i class="fas fa-key" style="opacity:.7;"></i>
                <span><?php echo htmlspecialchars($item['apikey_masked']); ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:6px;margin-top:4px;">
                <i class="fas fa-globe" style="opacity:.7;"></i>
                <span><?php echo htmlspecialchars($item['ip']); ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:6px;margin-top:4px;">
                <i class="fas fa-clock" style="opacity:.7;"></i>
                <span><?php echo $item['call_time']; ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- 底部计数 -->
<p class="text-center text-xs mt-4 mb-4" style="color:var(--text-secondary);" id="logCount">共 <?php echo $total_count; ?> 条记录</p>

</div>

<script>
var logData = <?php echo json_encode(array_map(function($item) {
    return [
        'index' => 0,
        'api_name' => $item['api_name'] ?: '未知接口',
        'apikey' => $item['apikey_masked'],
        'ip' => $item['ip'],
        'call_time' => $item['call_time'],
        'search' => strtolower(($item['api_name'] ?: '') . ' ' . $item['apikey_masked'] . ' ' . $item['ip'])
    ];
}, $list), JSON_UNESCAPED_UNICODE); ?>;

var searchTimer = null;
function filterLogs() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
        var keyword = document.getElementById('logSearchInput').value.trim().toLowerCase();
        var tableBody = document.getElementById('logTableBody');
        var cardList = document.getElementById('logCardList');
        var countEl = document.getElementById('logCount');
        
        var filtered = logData.filter(function(item) {
            if (!keyword) return true;
            return item.search.indexOf(keyword) > -1;
        });
        
        // PC表格
        if (tableBody) {
            var html = '';
            if (filtered.length === 0) {
                html = '<tr><td colspan="5" class="log-empty"><i class="fas fa-inbox block"></i><p>未找到匹配记录</p></td></tr>';
            } else {
                filtered.forEach(function(item, i) {
                    html += '<tr>' +
                        '<td style="color:var(--text-secondary);">' + (i + 1) + '</td>' +
                        '<td><span style="color:var(--text-primary);font-weight:500;">' + escHtml(item.api_name) + '</span></td>' +
                        '<td><code>' + escHtml(item.apikey) + '</code></td>' +
                        '<td style="color:var(--text-secondary);">' + escHtml(item.ip) + '</td>' +
                        '<td style="color:var(--text-secondary);font-size:0.75rem;white-space:nowrap;">' + item.call_time + '</td>' +
                    '</tr>';
                });
            }
            tableBody.innerHTML = html;
        }
        
        // 手机卡片
        if (cardList) {
            if (keyword) {
                var cards = cardList.querySelectorAll('.log-card');
                cards.forEach(function(card) {
                    var s = card.getAttribute('data-search') || '';
                    card.style.display = s.indexOf(keyword) > -1 ? '' : 'none';
                });
            } else {
                cardList.querySelectorAll('.log-card').forEach(function(c) { c.style.display = ''; });
            }
        }
        
        countEl.textContent = '共 ' + filtered.length + ' 条记录';
    }, 200);
}

function escHtml(str) {
    var d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
</script>

<?php include 'footer.php'; ?>
