<?php
session_start();
require_once '../function.php';

// 登录检查
if (!isset($_SESSION['user_id'])) {
    if (isset($_GET['action'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => '未登录'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: login.php');
    exit;
}

$user_qq = $_SESSION['user_qq'];
$user_nickname = $_SESSION['user_nickname'];

// 赞助状态检查（AJAX和页面都需要）
require_once '../config.php';
$user_sponsor_status = getUserSponsorStatusByQQ($user_qq);
$user_is_sponsor_ajax = $user_sponsor_status['is_sponsor'];

// 处理AJAX请求（在header.php之前，避免HTML输出污染JSON响应）
if (isset($_GET['action'])) {
    // 非赞助用户不能使用工单功能
    if (!$user_is_sponsor_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => '赞助用户专属功能'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['action'];
    $response = ['success' => false];

    switch ($action) {
        // 获取工单列表
        case 'list':
            $stmt = mysqli_prepare($conn, "SELECT * FROM ticket WHERE qq = ? ORDER BY last_reply_time DESC, id DESC");
            mysqli_stmt_bind_param($stmt, 's', $user_qq);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $tickets = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $row['title'] = htmlspecialchars($row['title']);
                $row['create_time'] = $row['create_time'] ? date('Y-m-d H:i', strtotime($row['create_time'])) : '';
                $row['last_reply_time'] = $row['last_reply_time'] ? date('Y-m-d H:i', strtotime($row['last_reply_time'])) : $row['create_time'];
                $row['status_text'] = ['待处理', '处理中', '已关闭'][$row['status']];
                $tickets[] = $row;
            }
            mysqli_stmt_close($stmt);
            $response['success'] = true;
            $response['tickets'] = $tickets;
            break;

        // 获取消息
        case 'messages':
            $ticket_id = intval($_GET['ticket_id'] ?? 0);
            $last_id = intval($_GET['last_id'] ?? 0);
            $stmt = mysqli_prepare($conn, "SELECT * FROM ticket_message WHERE ticket_id = ? AND id > ? ORDER BY id ASC");
            mysqli_stmt_bind_param($stmt, 'ii', $ticket_id, $last_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $messages = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $row['content'] = htmlspecialchars($row['content']);
                $row['create_time'] = $row['create_time'] ? date('H:i', strtotime($row['create_time'])) : '';
                $messages[] = $row;
            }
            mysqli_stmt_close($stmt);
            // 更新最后回复时间
            if (!empty($messages)) {
                mysqli_query($conn, "UPDATE ticket SET last_reply_time = NOW() WHERE id = $ticket_id");
            }
            $response['success'] = true;
            $response['messages'] = $messages;
            break;

        // 发送消息
        case 'send':
            $ticket_id = intval($_POST['ticket_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            if (empty($content) || empty($ticket_id)) {
                $response['message'] = '内容不能为空';
                break;
            }
            // 验证工单属于当前用户
            $check = mysqli_query($conn, "SELECT id, status FROM ticket WHERE id = $ticket_id AND qq = '$user_qq'");
            if (!$check || mysqli_num_rows($check) == 0) {
                $response['message'] = '工单不存在';
                break;
            }
            $tk = mysqli_fetch_assoc($check);
            if ($tk['status'] == 2) {
                $response['message'] = '工单已关闭，无法发送消息';
                break;
            }
            $stmt = mysqli_prepare($conn, "INSERT INTO ticket_message (ticket_id, type, sender_name, content) VALUES (?, 0, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'iss', $ticket_id, $user_nickname, $content);
            mysqli_stmt_execute($stmt);
            $msg_id = mysqli_stmt_insert_id($stmt);
            mysqli_stmt_close($stmt);
            mysqli_query($conn, "UPDATE ticket SET last_reply_time = NOW(), last_reply_type = 0 WHERE id = $ticket_id");
            $response['success'] = true;
            $response['msg_id'] = $msg_id;
            break;

        // 创建工单
        case 'create':
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            if (empty($title) || empty($content)) {
                $response['message'] = '标题和内容不能为空';
                break;
            }
            $stmt = mysqli_prepare($conn, "INSERT INTO ticket (qq, nickname, title) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sss', $user_qq, $user_nickname, $title);
            mysqli_stmt_execute($stmt);
            $ticket_id = mysqli_stmt_insert_id($stmt);
            mysqli_stmt_close($stmt);
            // 插入第一条消息
            $stmt = mysqli_prepare($conn, "INSERT INTO ticket_message (ticket_id, type, sender_name, content) VALUES (?, 0, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'iss', $ticket_id, $user_nickname, $content);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            mysqli_query($conn, "UPDATE ticket SET last_reply_time = NOW(), last_reply_type = 0 WHERE id = $ticket_id");
            $response['success'] = true;
            $response['ticket_id'] = $ticket_id;
            break;

        default:
            $response['message'] = '未知操作';
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// 非AJAX请求：正常渲染页面
define('IN_USER', true);
require_once 'header.php';

// 赞助用户检查（非AJAX）
if (!$user_is_sponsor) {
    // 非赞助用户提示
    echo '<div class="pc-main"><div class="glass-card rounded-2xl p-8 text-center">';
    echo '<div style="width:64px;height:64px;background:linear-gradient(135deg,#f59e0b,#d97706);border-radius:50%;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;">';
    echo '<i class="fas fa-crown text-white text-2xl"></i></div>';
    echo '<h2 style="font-size:1.2rem;font-weight:600;margin-bottom:8px;color:var(--text-primary);">赞助用户专属</h2>';
    echo '<p style="color:var(--text-secondary);margin-bottom:20px;">成为赞助用户后即可使用实时工单服务</p>';
    echo '<p style="color:var(--text-secondary);font-size:0.85rem;">如需赞助，请联系管理员</p>';
    echo '</div></div>';
    // 手机端
    if ($is_mobile) {
        echo '<div style="padding:20px;text-align:center;">';
        echo '<div style="width:64px;height:64px;background:linear-gradient(135deg,#f59e0b,#d97706);border-radius:50%;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;">';
        echo '<i class="fas fa-crown text-white text-2xl"></i></div>';
        echo '<h2 style="font-size:1.2rem;font-weight:600;margin-bottom:8px;">赞助用户专属</h2>';
        echo '<p style="color:#64748b;margin-bottom:20px;">成为赞助用户后即可使用实时工单服务</p></div>';
    }
    include 'footer.php';
    exit;
}

// 获取当前用户头像
$user_avatar_url = $_SESSION['user_avatar'] ?? '';
?>
<style>
/* 工单页面样式 */
.ticket-container { display: flex; height: calc(100vh - 120px); min-height: 500px; border-radius: 16px; overflow: hidden; background: var(--bg-card); border: 1px solid var(--glass-border); box-shadow: var(--shadow-lg); }
.ticket-sidebar { width: 300px; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; background: var(--bg-primary); flex-shrink: 0; }
.ticket-chat { flex: 1; display: flex; flex-direction: column; background: var(--bg-primary); }
.ticket-list { flex: 1; overflow-y: auto; }
.ticket-list-item { padding: 14px 16px; border-bottom: 1px solid var(--border-color); cursor: pointer; transition: background 0.15s; }
.ticket-list-item:hover { background: var(--hover-bg); }
.ticket-list-item.active { background: var(--primary-light); border-left: 3px solid var(--primary); }
.chat-messages { flex: 1; overflow-y: auto; padding: 20px; }
.chat-input-area { padding: 16px; border-top: 1px solid var(--border-color); display: flex; gap: 12px; align-items: flex-end; background: var(--bg-primary); }
.chat-input-area textarea { flex: 1; resize: none; border: 1px solid var(--input-border); border-radius: 12px; padding: 10px 14px; background: var(--input-bg); color: var(--text-primary); font-size: 14px; outline: none; max-height: 100px; font-family: inherit; line-height: 1.5; }
.chat-input-area textarea:focus { border-color: var(--input-focus-border); box-shadow: 0 0 0 3px var(--input-focus-ring); }
.chat-input-area button { width: 44px; height: 44px; border-radius: 12px; border: none; background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.chat-input-area button:hover { opacity: 0.9; }
.msg-bubble { max-width: 70%; padding: 10px 14px; border-radius: 16px; font-size: 14px; line-height: 1.6; word-break: break-word; margin-bottom: 4px; }
.msg-user { background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; margin-left: auto; border-bottom-right-radius: 4px; }
.msg-admin { background: var(--bg-secondary); color: var(--text-primary); border-bottom-left-radius: 4px; }
.msg-row { display: flex; margin-bottom: 12px; }
.msg-row.user { justify-content: flex-end; }
.msg-row.admin { justify-content: flex-start; }
.msg-time { font-size: 11px; color: var(--text-secondary); opacity: 0.6; margin-top: 2px; }
.msg-row.user .msg-time { text-align: right; }
.ticket-header { padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; }
.ticket-header h3 { font-size: 15px; font-weight: 600; color: var(--text-primary); }
.new-ticket-btn { padding: 8px 12px; margin: 12px; border-radius: 10px; border: 1px dashed var(--border-color); background: transparent; color: var(--primary); font-size: 13px; font-weight: 500; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; }
.new-ticket-btn:hover { background: var(--primary-light); border-color: var(--primary); }
.empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: var(--text-secondary); }
.empty-state i { font-size: 48px; opacity: 0.3; margin-bottom: 16px; }
/* 创建工单弹窗 */
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 100; display: flex; align-items: center; justify-content: center; padding: 20px; }
.modal-box { background: var(--bg-primary); border-radius: 16px; padding: 24px; width: 100%; max-width: 450px; border: 1px solid var(--border-color); box-shadow: var(--shadow-lg); }
.modal-box h3 { font-size: 18px; font-weight: 600; margin-bottom: 16px; color: var(--text-primary); }
.modal-box input, .modal-box textarea { width: 100%; padding: 10px 14px; border: 1px solid var(--input-border); border-radius: 10px; background: var(--input-bg); color: var(--text-primary); font-size: 14px; outline: none; margin-bottom: 12px; font-family: inherit; }
.modal-box input:focus, .modal-box textarea:focus { border-color: var(--input-focus-border); }
.modal-box textarea { min-height: 100px; resize: vertical; }
.modal-box .modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 8px; }
.modal-box .modal-actions button { padding: 10px 20px; border-radius: 10px; border: none; font-size: 14px; font-weight: 500; cursor: pointer; }
.modal-box .btn-cancel { background: var(--bg-secondary); color: var(--text-primary); }
.modal-box .btn-confirm { background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; }
/* 状态标签 */
.status-tag { font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 500; }
.status-0 { background: rgba(245,158,11,0.1); color: #f59e0b; }
.status-1 { background: rgba(59,130,246,0.1); color: #3b82f6; }
.status-2 { background: rgba(107,114,128,0.1); color: #6b7280; }
/* 手机端 */
@media (max-width: 768px) {
    .ticket-container { flex-direction: column; height: auto; min-height: 0; border-radius: 0; border: none; box-shadow: none; }
    .ticket-sidebar { width: 100%; border-right: none; border-bottom: 1px solid var(--border-color); }
    .ticket-chat { min-height: calc(100vh - 200px); }
    .mobile-hidden { display: none !important; }
    .mobile-show { display: flex !important; }
    .ticket-header { flex-wrap: wrap; }
    .msg-bubble { max-width: 85%; }
    .chat-messages { padding: 12px; }
    .chat-input-area { padding: 10px 12px; gap: 8px; }
    .chat-input-area button { width: 40px; height: 40px; }
    .ticket-list-item { padding: 12px 14px; }
    .empty-state i { font-size: 36px; }
}
/* 工单页面主题切换 */
html.dark .ticket-container { background: rgba(30,41,59,0.8); border-color: rgba(255,255,255,0.08); }
html.dark .ticket-sidebar, html.dark .ticket-chat { background: #0f172a; }
html.dark .chat-input-area { background: #0f172a; }
html.dark .msg-admin { background: #1e293b; color: #f1f5f9; }
html.dark .modal-box { background: #1e293b; border-color: rgba(255,255,255,0.1); }
html.dark .modal-box input, html.dark .modal-box textarea { background: #0f172a; border-color: rgba(255,255,255,0.1); color: #f1f5f9; }
html.dark .modal-box .btn-cancel { background: #334155; color: #f1f5f9; }
html.dark .mobile-ticket-header { background: rgba(15,23,42,0.95); border-color: rgba(255,255,255,0.08); }
html.dark .mobile-ticket-header * { color: #f1f5f9; }
.ticket-theme-btn { position: fixed; top: 60px; right: 16px; z-index: 99; background: rgba(255,255,255,0.8); border: 1px solid var(--border-color); border-radius: 10px; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--text-secondary); font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); backdrop-filter: blur(8px); transition: all 0.2s; }
.ticket-theme-btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.12); }

@media (max-width: 768px) { .ticket-theme-btn { top: 66px; right: 12px; width: 32px; height: 32px; font-size: 12px; } }
</style>

<!-- 主题切换按钮 -->
<button class="ticket-theme-btn" onclick="toggleTicketTheme()" title="切换主题" id="ticketThemeBtn"><i class="fas fa-moon" id="ticketThemeIcon"></i></button>

<?php if (!$is_mobile): ?>
<div class="pc-main">
<div class="ticket-container" id="ticketContainer">
    <!-- 左侧：工单列表 -->
    <div class="ticket-sidebar" id="ticketSidebar">
        <div class="ticket-header">
            <h3><i class="fas fa-headset mr-2" style="color:var(--primary);"></i>我的工单</h3>
        </div>
        <div class="ticket-list" id="ticketList">
            <div class="empty-state"><i class="fas fa-comments"></i><span>暂无工单</span></div>
        </div>
        <button class="new-ticket-btn" onclick="showCreateModal()"><i class="fas fa-plus"></i> 发起新工单</button>
    </div>
    <!-- 右侧：聊天区域 -->
    <div class="ticket-chat" id="ticketChat">
        <div class="empty-state"><i class="fas fa-comment-dots"></i><span>选择一个工单开始对话</span></div>
    </div>
</div>
</div>
<?php else: ?>
<!-- 手机端 -->
<div id="mobileTicketList" style="padding:12px;">
    <div style="background:var(--bg-card);border-radius:12px;overflow:hidden;border:1px solid var(--border-color);">
        <div class="ticket-header"><h3><i class="fas fa-headset mr-2" style="color:#6366f1;"></i>我的工单</h3></div>
        <div class="ticket-list" id="ticketList"><div class="empty-state" style="padding:40px;"><i class="fas fa-comments"></i><span>暂无工单</span></div></div>
        <button class="new-ticket-btn" onclick="showCreateModal()"><i class="fas fa-plus"></i> 发起新工单</button>
    </div>
</div>
<div id="mobileTicketChat" style="display:none;padding:0;" class="ticket-container">
    <div class="ticket-chat" style="width:100%;">
        <div class="ticket-header">
            <button onclick="backToList()" style="background:none;border:none;color:var(--primary);font-size:14px;cursor:pointer;padding:4px 8px;"><i class="fas fa-arrow-left"></i> 返回</button>
            <h3 id="mobileChatTitle">工单详情</h3>
            <span id="mobileChatStatus"></span>
        </div>
        <div class="chat-messages" id="mobileChatMessages"></div>
        <div class="chat-input-area" id="mobileChatInput" style="display:none;">
            <textarea id="mobileMsgInput" placeholder="输入消息..." rows="1" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMobileMsg();}"></textarea>
            <button onclick="sendMobileMsg()"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- 创建工单弹窗 -->
<div class="modal-overlay" id="createModal" style="display:none;" onclick="if(event.target===this)this.style.display='none'">
    <div class="modal-box">
        <h3><i class="fas fa-plus-circle mr-2" style="color:var(--primary);"></i>发起新工单</h3>
        <input type="text" id="newTicketTitle" placeholder="工单标题（如：接口调用问题）" maxlength="100">
        <textarea id="newTicketContent" placeholder="请详细描述您的问题..."></textarea>
        <div class="modal-actions">
            <button class="btn-cancel" onclick="document.getElementById('createModal').style.display='none'">取消</button>
            <button class="btn-confirm" onclick="createTicket()">提交</button>
        </div>
    </div>
</div>

<script>
// 主题切换
(function() {
    var saved = localStorage.getItem('user-theme');
    if (saved === 'dark') { document.documentElement.classList.add('dark'); document.documentElement.classList.remove('light'); }
    else if (saved === 'light') { document.documentElement.classList.add('light'); document.documentElement.classList.remove('dark'); }
    updateTicketThemeIcon();
})();

function toggleTicketTheme() {
    var html = document.documentElement;
    if (html.classList.contains('dark')) {
        html.classList.remove('dark'); html.classList.add('light');
        localStorage.setItem('user-theme', 'light');
    } else {
        html.classList.remove('light'); html.classList.add('dark');
        localStorage.setItem('user-theme', 'dark');
    }
    updateTicketThemeIcon();
}

function updateTicketThemeIcon() {
    var icon = document.getElementById('ticketThemeIcon');
    if (!icon) return;
    icon.className = document.documentElement.classList.contains('dark') ? 'fas fa-sun' : 'fas fa-moon';
}

var currentTicketId = 0;
var pollTimer = null;
var lastMsgId = 0;
var isMobile = <?php echo $is_mobile ? 'true' : 'false'; ?>;
var userAvatar = '<?php echo addslashes($user_avatar_url ?: ''); ?>';
var ticketsCache = [];

function showCreateModal() {
    document.getElementById('newTicketTitle').value = '';
    document.getElementById('newTicketContent').value = '';
    document.getElementById('createModal').style.display = 'flex';
}

function createTicket() {
    var title = document.getElementById('newTicketTitle').value.trim();
    var content = document.getElementById('newTicketContent').value.trim();
    if (!title || !content) { alert('请填写标题和内容'); return; }
    var fd = new FormData();
    fd.append('action', 'create');
    fd.append('title', title);
    fd.append('content', content);
    fetch('ticket.php?action=create', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                document.getElementById('createModal').style.display = 'none';
                // 先刷新列表（更新缓存），再打开工单
                loadTickets(function() {
                    if (d.ticket_id) openTicket(d.ticket_id);
                });
            } else { alert(d.message || '创建失败'); }
        })
        .catch(function(e) { alert('网络错误，请重试'); });
}

function loadTickets(callback) {
    fetch('ticket.php?action=list')
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return;
            ticketsCache = d.tickets; // 缓存工单列表
            var html = '';
            d.tickets.forEach(function(t) {
                html += '<div class="ticket-list-item'+(t.id==currentTicketId?' active':'')+'" onclick="openTicket('+t.id+')">';
                html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">';
                html += '<span style="font-size:14px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px;">'+t.title+'</span>';
                html += '<span class="status-tag status-'+t.status+'">'+t.status_text+'</span></div>';
                html += '<div style="font-size:11px;color:var(--text-secondary);">'+t.last_reply_time+'</div>';
                html += '</div>';
            });
            if (!html) html = '<div class="empty-state"><i class="fas fa-comments"></i><span>暂无工单</span></div>';
            document.getElementById('ticketList').innerHTML = html;
            if (callback) callback();
        })
        .catch(function(e) { console.error('加载工单列表失败', e); });
}

function openTicket(id) {
    currentTicketId = id;
    lastMsgId = 0;

    if (isMobile) {
        document.getElementById('mobileTicketList').style.display = 'none';
        document.getElementById('mobileTicketChat').style.display = 'flex';
    }

    // 从缓存获取工单信息
    var ticket = ticketsCache.find(function(t){ return t.id == id; });
    var title = ticket ? ticket.title : '加载中...';
    var status = ticket ? ticket.status : 0;
    var statusTexts = {0:'待处理',1:'处理中',2:'已关闭'};

    // 先渲染聊天区域DOM
    if (isMobile) {
        var mobileChatEl = document.getElementById('mobileTicketChat');
        mobileChatEl.innerHTML =
            '<div class="ticket-header" style="flex-direction:column;align-items:stretch;gap:8px;">' +
                '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">' +
                    '<div style="display:flex;align-items:center;gap:8px;flex:1;min-width:0;">' +
                        '<button onclick="backToList()" style="background:none;border:none;color:var(--primary);font-size:13px;cursor:pointer;padding:4px 0;display:flex;align-items:center;gap:4px;flex-shrink:0;"><i class="fas fa-arrow-left"></i></button>' +
                        '<h3 id="mobileChatTitle" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:14px;">'+title+'</h3>' +
                    '</div>' +
                    '<span id="mobileChatStatus" class="status-tag status-'+status+'">'+statusTexts[status]+'</span>' +
                '</div>' +
            '</div>' +
            '<div class="chat-messages" id="mobileChatMessages"></div>' +
            '<div class="chat-input-area" id="mobileChatInput" style="display:none;">' +
                '<textarea id="mobileMsgInput" placeholder="输入消息..." rows="1" onkeydown="if(event.key===\'Enter\'&&!event.shiftKey){event.preventDefault();sendMobileMsg();}"></textarea>' +
                '<button onclick="sendMobileMsg()"><i class="fas fa-paper-plane"></i></button>' +
            '</div>';
    } else {
        var chatEl = document.getElementById('ticketChat');
        chatEl.innerHTML =
            '<div class="ticket-header"><h3>'+title+'</h3><span class="status-tag status-'+status+'">'+statusTexts[status]+'</span></div>' +
            '<div class="chat-messages" id="chatMessages"></div>' +
            '<div class="chat-input-area"><textarea id="msgInput" placeholder="输入消息..." rows="1" onkeydown="if(event.key===\'Enter\'&&!event.shiftKey){event.preventDefault();sendMsg();}"></textarea><button onclick="sendMsg()"><i class="fas fa-paper-plane"></i></button></div>';
    }

    // DOM渲染完成后，再加载消息
    loadMessages();
    startPoll();

    // 更新列表active状态
    document.querySelectorAll('.ticket-list-item').forEach(function(el) {
        el.classList.toggle('active', el.getAttribute('onclick') === 'openTicket('+id+')');
    });
}

function loadMessages() {
    fetch('ticket.php?action=messages&ticket_id='+currentTicketId+'&last_id='+lastMsgId)
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return;
            if (!d.messages.length) return;
            var container = isMobile ? document.getElementById('mobileChatMessages') : document.getElementById('chatMessages');
            if (!container) return;

            // 直接根据 m.id > lastMsgId 判断是否需要渲染
            d.messages.forEach(function(m) {
                if (m.id > lastMsgId) lastMsgId = m.id;
                var row = document.createElement('div');
                row.className = 'msg-row '+(m.type==0?'user':'admin');
                var avatarHtml = m.type==0
                    ? (userAvatar ? '<img src="'+userAvatar+'" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">' : '<div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#4f46e5);display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;">我</div>')
                    : '<div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;"><i class="fas fa-headset"></i></div>';
                var bubble = '<div>'+'<div class="msg-bubble '+(m.type==0?'msg-user':'msg-admin')+'">'+m.content+'</div>'+'<div class="msg-time">'+m.create_time+'</div></div>';
                if (m.type==0) {
                    row.innerHTML = bubble + '<div style="margin-left:8px;flex-shrink:0;">'+avatarHtml+'</div>';
                } else {
                    row.innerHTML = '<div style="margin-right:8px;flex-shrink:0;">'+avatarHtml+'</div>' + bubble;
                }
                container.appendChild(row);
            });
            container.scrollTop = container.scrollHeight;
            // 显示输入框（手机端）
            if (isMobile) document.getElementById('mobileChatInput').style.display = 'flex';
        })
        .catch(function(e) { console.error('加载消息失败', e); });
}

function sendMsg() {
    var input = document.getElementById('msgInput');
    var content = input.value.trim();
    if (!content || !currentTicketId) return;
    input.value = '';
    var fd = new FormData();
    fd.append('action', 'send');
    fd.append('ticket_id', currentTicketId);
    fd.append('content', content);
    fetch('ticket.php?action=send', {method:'POST', body:fd})
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) loadMessages();
            else alert(d.message || '发送失败');
        });
}

function sendMobileMsg() {
    var input = document.getElementById('mobileMsgInput');
    var content = input.value.trim();
    if (!content || !currentTicketId) return;
    input.value = '';
    var fd = new FormData();
    fd.append('action', 'send');
    fd.append('ticket_id', currentTicketId);
    fd.append('content', content);
    fetch('ticket.php?action=send', {method:'POST', body:fd})
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) loadMessages();
            else alert(d.message || '发送失败');
        });
}

function backToList() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    document.getElementById('mobileTicketList').style.display = 'block';
    document.getElementById('mobileTicketChat').style.display = 'none';
    loadTickets();
}

function startPoll() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(function() {
        if (!currentTicketId) return;
        fetch('ticket.php?action=messages&ticket_id='+currentTicketId+'&last_id='+lastMsgId)
            .then(function(r) { return r.json(); })
            .then(function(d) { if (d.success && d.messages.length) loadMessages(); });
    }, 3000);
}

// 初始加载工单列表
loadTickets();
</script>

<?php include 'footer.php'; ?>
