<?php
require_once 'function.php';
checkLogin();

// 处理AJAX请求
if (isset($_GET['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['action'];
    $response = ['success' => false];

    switch ($action) {
        case 'list':
            $result = mysqli_query($conn, "SELECT t.*, COUNT(tm.id) as msg_count FROM ticket t LEFT JOIN ticket_message tm ON t.id = tm.ticket_id GROUP BY t.id ORDER BY CASE WHEN t.status = 0 THEN 0 WHEN t.status = 1 THEN 1 ELSE 2 END, t.last_reply_time DESC");
            $tickets = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $row['title'] = htmlspecialchars($row['title']);
                $row['nickname'] = htmlspecialchars($row['nickname']);
                $row['create_time'] = $row['create_time'] ? date('Y-m-d H:i', strtotime($row['create_time'])) : '';
                $row['last_reply_time'] = $row['last_reply_time'] ? date('Y-m-d H:i', strtotime($row['last_reply_time'])) : $row['create_time'];
                $row['status_text'] = ['待处理', '处理中', '已关闭'][$row['status']];
                $tickets[] = $row;
            }
            $response['success'] = true;
            $response['tickets'] = $tickets;
            break;

        case 'messages':
            $ticket_id = intval($_GET['ticket_id'] ?? 0);
            $last_id = intval($_GET['last_id'] ?? 0);
            $check = mysqli_query($conn, "SELECT * FROM ticket WHERE id = $ticket_id");
            if (!$check || mysqli_num_rows($check) == 0) {
                $response['message'] = '工单不存在';
                break;
            }
            $stmt = mysqli_prepare($conn, "SELECT * FROM ticket_message WHERE ticket_id = ? AND id > ? ORDER BY id ASC");
            mysqli_stmt_bind_param($stmt, 'ii', $ticket_id, $last_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $messages = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $row['content'] = htmlspecialchars($row['content']);
                $row['sender_name'] = htmlspecialchars($row['sender_name']);
                $row['create_time'] = $row['create_time'] ? date('Y-m-d H:i', strtotime($row['create_time'])) : '';
                $messages[] = $row;
            }
            mysqli_stmt_close($stmt);
            $response['success'] = true;
            $response['messages'] = $messages;
            break;

        case 'reply':
            $ticket_id = intval($_POST['ticket_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            if (empty($content) || empty($ticket_id)) {
                $response['message'] = '内容不能为空';
                break;
            }
            $check = mysqli_query($conn, "SELECT id, status FROM ticket WHERE id = $ticket_id");
            if (!$check || mysqli_num_rows($check) == 0) {
                $response['message'] = '工单不存在';
                break;
            }
            $tk = mysqli_fetch_assoc($check);
            if ($tk['status'] == 2) {
                $response['message'] = '工单已关闭';
                break;
            }
            $stmt = mysqli_prepare($conn, "INSERT INTO ticket_message (ticket_id, type, sender_name, content) VALUES (?, 1, '管理员', ?)");
            mysqli_stmt_bind_param($stmt, 'is', $ticket_id, $content);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($tk['status'] == 0) {
                mysqli_query($conn, "UPDATE ticket SET status = 1, last_reply_time = NOW(), last_reply_type = 1 WHERE id = $ticket_id");
            } else {
                mysqli_query($conn, "UPDATE ticket SET last_reply_time = NOW(), last_reply_type = 1 WHERE id = $ticket_id");
            }
            $response['success'] = true;
            break;

        case 'update_status':
            $ticket_id = intval($_POST['ticket_id'] ?? 0);
            $status = intval($_POST['status'] ?? 0);
            if (!in_array($status, [0, 1, 2])) {
                $response['message'] = '无效状态';
                break;
            }
            mysqli_query($conn, "UPDATE ticket SET status = $status WHERE id = $ticket_id");
            $response['success'] = true;
            break;

        default:
            $response['message'] = '未知操作';
    }
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);
?>
<!DOCTYPE html>
<html lang="zh-CN" style="color-scheme: light;">
<head>
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f8fafc">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>工单管理 - 后台管理</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-primary: #ffffff; --bg-secondary: #f8fafc; --bg-card: rgba(255,255,255,0.7); --text-primary: #0f172a; --text-secondary: #64748b; --border-color: rgba(226,232,240,0.8); --primary: #6366f1; --primary-light: rgba(99,102,241,0.1); --hover-bg: rgba(99,102,241,0.06); --glass-border: rgba(255,255,255,0.5); --input-bg: rgba(255,255,255,0.8); --input-border: rgba(226,232,240,0.8); --shadow: 0 4px 6px -1px rgba(0,0,0,0.05); --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08); }
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: var(--bg-secondary); color: var(--text-primary); }

        .admin-header { background: var(--bg-card); border-bottom: 1px solid var(--border-color); padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; backdrop-filter: blur(12px); }
        .admin-header a { color: var(--primary); text-decoration: none; font-size: 14px; }

        /* PC端双栏 */
        .ticket-container { display: flex; height: calc(100vh - 56px); overflow: hidden; }
        .ticket-sidebar { width: 320px; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; background: var(--bg-primary); flex-shrink: 0; }
        .ticket-chat { flex: 1; display: flex; flex-direction: column; background: var(--bg-primary); }

        .ticket-list { flex: 1; overflow-y: auto; }
        .ticket-list-item { padding: 14px 16px; border-bottom: 1px solid var(--border-color); cursor: pointer; transition: background 0.15s; }
        .ticket-list-item:hover { background: var(--hover-bg); }
        .ticket-list-item.active { background: var(--primary-light); border-left: 3px solid var(--primary); }

        .chat-messages { flex: 1; overflow-y: auto; padding: 20px; }
        .chat-input-area { padding: 16px; border-top: 1px solid var(--border-color); display: flex; gap: 12px; align-items: flex-end; }
        .chat-input-area textarea { flex: 1; resize: none; border: 1px solid var(--input-border); border-radius: 12px; padding: 10px 14px; background: var(--input-bg); color: var(--text-primary); font-size: 14px; outline: none; max-height: 100px; font-family: inherit; }
        .chat-input-area textarea:focus { border-color: var(--primary); }
        .chat-input-area button { padding: 10px 20px; border-radius: 12px; border: none; background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; cursor: pointer; font-size: 14px; font-weight: 500; white-space: nowrap; }

        .msg-bubble { max-width: 70%; padding: 10px 14px; border-radius: 16px; font-size: 14px; line-height: 1.6; word-break: break-word; margin-bottom: 4px; }
        .msg-user { background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; margin-left: auto; border-bottom-right-radius: 4px; }
        .msg-admin { background: var(--bg-secondary); color: var(--text-primary); border-bottom-left-radius: 4px; }
        .msg-row { display: flex; margin-bottom: 12px; align-items: flex-start; }
        .msg-row.user { justify-content: flex-end; }
        .msg-row.admin { justify-content: flex-start; }
        .msg-time { font-size: 11px; color: var(--text-secondary); opacity: 0.6; margin-top: 2px; }

        .ticket-header { padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; background: var(--bg-primary); }
        .ticket-header h3 { font-size: 15px; font-weight: 600; }

        .status-tag { font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 500; white-space: nowrap; }
        .status-0 { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .status-1 { background: rgba(59,130,246,0.1); color: #3b82f6; }
        .status-2 { background: rgba(107,114,128,0.1); color: #6b7280; }

        .status-btn { padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--bg-secondary); color: var(--text-primary); font-size: 12px; cursor: pointer; transition: all 0.15s; white-space: nowrap; }
        .status-btn:hover { border-color: var(--primary); color: var(--primary); }

        .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: var(--text-secondary); padding: 40px 20px; }
        .empty-state i { font-size: 48px; opacity: 0.3; margin-bottom: 16px; }

        /* 手机端适配 */
        @media (max-width: 768px) {
            .admin-header { padding: 10px 16px; }
            .admin-header a { font-size: 13px; }
            .ticket-container { flex-direction: column; height: auto; min-height: calc(100vh - 48px); }
            .ticket-sidebar { width: 100%; border-right: none; border-bottom: 1px solid var(--border-color); }
            .ticket-sidebar.hidden-mobile { display: none; }
            .ticket-chat { width: 100%; min-height: calc(100vh - 160px); }
            .ticket-chat.hidden-mobile { display: none; }
            .msg-bubble { max-width: 85%; }
            .chat-messages { padding: 12px; }
            .chat-input-area { padding: 10px 12px; gap: 8px; }
            .chat-input-area button { padding: 10px 14px; }
            .ticket-header { padding: 12px 16px; }
            .ticket-header h3 { font-size: 14px; }
            .ticket-list-item { padding: 12px 14px; }
            .mobile-back-btn { display: flex !important; }
        }
        @media (min-width: 769px) {
            .mobile-only { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div style="display:flex;align-items:center;gap:12px;">
            <a href="index.php"><i class="fas fa-arrow-left"></i> 返回</a>
            <span style="font-weight:600;font-size:16px;"><i class="fas fa-headset" style="color:var(--primary);margin-right:6px;"></i>工单管理</span>
        </div>
        <a href="index.php"><i class="fas fa-home mr-1"></i>后台首页</a>
    </div>

    <?php if (!empty($admin_success_msg)): ?>
    <div id="admin_success_toast" style="position:fixed;top:16px;right:16px;z-index:50;display:flex;align-items:center;gap:10px;padding:12px 20px;border-radius:12px;background:rgba(16,185,129,0.95);color:white;font-size:14px;font-weight:500;animation:slideIn 0.3s ease-out;">
        <i class="fas fa-check-circle"></i><span><?php echo htmlspecialchars($admin_success_msg); ?></span>
    </div>
    <script>setTimeout(function(){var t=document.getElementById('admin_success_toast');if(t){t.style.transition='opacity 0.5s';t.style.opacity='0';setTimeout(function(){t.remove();},500);}},3000);</script>
    <style>@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}</style>
    <?php endif; ?>

    <div class="ticket-container">
        <!-- 左侧工单列表 -->
        <div class="ticket-sidebar" id="ticketSidebar">
            <div class="ticket-header">
                <h3><i class="fas fa-comments mr-2" style="color:var(--primary);"></i>所有工单</h3>
                <span id="ticketCount" style="font-size:12px;color:var(--text-secondary);">0个</span>
            </div>
            <div class="ticket-list" id="ticketList">
                <div class="empty-state"><i class="fas fa-inbox"></i><span>暂无工单</span></div>
            </div>
        </div>
        <!-- 右侧聊天区域 -->
        <div class="ticket-chat hidden-mobile" id="ticketChat">
            <div class="empty-state"><i class="fas fa-comment-dots"></i><span>选择一个工单查看详情</span></div>
        </div>
    </div>

<script>
var currentTicketId = 0;
var pollTimer = null;
var lastMsgId = 0;
var ticketsCache = [];
var isMobile = window.innerWidth <= 768;

// 监听窗口大小变化
window.addEventListener('resize', function() { isMobile = window.innerWidth <= 768; });

function loadTickets(callback) {
    fetch('ticket_manage.php?action=list')
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return;
            ticketsCache = d.tickets;
            var html = '';
            document.getElementById('ticketCount').textContent = d.tickets.length + '个';
            d.tickets.forEach(function(t) {
                html += '<div class="ticket-list-item'+(t.id==currentTicketId?' active':'')+'" onclick="openTicket('+t.id+')">';
                html += '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">';
                html += '<span style="font-size:14px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:'+isMobile?'120':'160'+'px;">'+t.title+'</span>';
                html += '<span class="status-tag status-'+t.status+'">'+t.status_text+'</span></div>';
                html += '<div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-secondary);">';
                html += '<span>'+t.nickname+' ('+t.qq+')</span>';
                html += '<span>'+t.last_reply_time+'</span></div>';
                html += '</div>';
            });
            if (!html) html = '<div class="empty-state"><i class="fas fa-inbox"></i><span>暂无工单</span></div>';
            document.getElementById('ticketList').innerHTML = html;
            if (callback) callback();
        })
        .catch(function(e) { console.error('加载工单列表失败', e); });
}

function openTicket(id) {
    currentTicketId = id;
    lastMsgId = 0;

    // 更新列表active状态
    document.querySelectorAll('.ticket-list-item').forEach(function(el) {
        el.classList.toggle('active', el.getAttribute('onclick') === 'openTicket('+id+')');
    });

    // 从缓存获取工单信息
    var ticket = ticketsCache.find(function(t) { return t.id == id; });
    var title = ticket ? ticket.title : '加载中...';
    var nickname = ticket ? ticket.nickname : '';
    var qq = ticket ? ticket.qq : '';
    var createTime = ticket ? ticket.create_time : '';
    var status = ticket ? ticket.status : 0;
    var statusTexts = {0:'待处理',1:'处理中',2:'已关闭'};

    var chatEl = document.getElementById('ticketChat');
    var sidebarEl = document.getElementById('ticketSidebar');

    // 手机端：隐藏列表，显示聊天
    if (isMobile) {
        sidebarEl.classList.add('hidden-mobile');
        chatEl.classList.remove('hidden-mobile');
    } else {
        chatEl.classList.remove('hidden-mobile');
    }

    // 渲染聊天区域
    var mobileHeader = '';
    if (isMobile) {
        // 手机端：分两行，第一行返回+标题+状态标签，第二行用户信息+操作按钮
        var closeBtn = '<button class="status-btn" onclick="confirmClose('+id+')" style="border-color:#ef4444;color:#ef4444;padding:5px 10px;font-size:11px;"><i class="fas fa-times mr-1"></i>关闭</button>';
        mobileHeader =
            '<div class="ticket-header" style="flex-direction:column;align-items:stretch;gap:8px;">' +
                '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">' +
                    '<div style="display:flex;align-items:center;gap:8px;flex:1;min-width:0;">' +
                        '<button onclick="backToList()" style="background:none;border:none;color:var(--primary);font-size:13px;cursor:pointer;padding:4px 0;display:flex;align-items:center;gap:4px;flex-shrink:0;"><i class="fas fa-arrow-left"></i></button>' +
                        '<h3 style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:14px;">'+title+'</h3>' +
                    '</div>' +
                    '<span class="status-tag status-'+status+'" style="flex-shrink:0;">'+statusTexts[status]+'</span>' +
                '</div>' +
                '<div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">' +
                    '<span style="font-size:12px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1;">'+nickname+' ('+qq+') · '+createTime+'</span>' +
                    '<div style="display:flex;gap:6px;flex-shrink:0;">' +
                        (status != 2 ? '<button class="status-btn" onclick="updateStatus('+id+',1)" style="padding:5px 10px;font-size:11px;"><i class="fas fa-spinner mr-1"></i>处理中</button>' : '') +
                        (status != 0 ? '<button class="status-btn" onclick="updateStatus('+id+',0)" style="padding:5px 10px;font-size:11px;"><i class="fas fa-clock mr-1"></i>待处理</button>' : '') +
                        closeBtn +
                    '</div>' +
                '</div>' +
            '</div>';
    } else {
        // PC端
        var statusBtns = '';
        if (status != 2) statusBtns += '<button class="status-btn" onclick="confirmStatus('+id+',1,\'处理中\')"><i class="fas fa-spinner mr-1"></i>处理中</button>';
        if (status != 0) statusBtns += '<button class="status-btn" onclick="confirmStatus('+id+',0,\'待处理\')"><i class="fas fa-clock mr-1"></i>待处理</button>';
        statusBtns += '<button class="status-btn" onclick="confirmClose('+id+')" style="border-color:#ef4444;color:#ef4444;"><i class="fas fa-times mr-1"></i>关闭</button>';
        mobileHeader =
            '<div class="ticket-header">' +
                '<div style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:0;">' +
                    '<h3 style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'+title+'</h3>' +
                    '<div style="font-size:12px;color:var(--text-secondary);">'+nickname+' ('+qq+') · '+createTime+'</div>' +
                '</div>' +
                '<div style="display:flex;align-items:center;gap:6px;flex-shrink:0;flex-wrap:wrap;">' +
                    '<span class="status-tag status-'+status+'">'+statusTexts[status]+'</span>' +
                    statusBtns +
                '</div>' +
            '</div>';
    }

    chatEl.innerHTML = mobileHeader +
        '<div class="chat-messages" id="chatMessages"></div>' +
        '<div class="chat-input-area" id="chatInput">' +
            '<textarea id="replyInput" placeholder="输入回复内容..." rows="1" onkeydown="if(event.key===\'Enter\'&&!event.shiftKey){event.preventDefault();replyMsg();}"></textarea>' +
            '<button onclick="replyMsg()"><i class="fas fa-paper-plane mr-1"></i>回复</button>' +
        '</div>';

    loadMessages();
    startPoll();
}

function loadMessages() {
    fetch('ticket_manage.php?action=messages&ticket_id='+currentTicketId+'&last_id='+lastMsgId)
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) return;
            if (!d.messages.length) return;
            var container = document.getElementById('chatMessages');
            if (!container) return;

            d.messages.forEach(function(m) {
                if (m.id > lastMsgId) lastMsgId = m.id;
                var row = document.createElement('div');
                row.className = 'msg-row '+(m.type==0?'user':'admin');
                var avatar = m.type==0
                    ? '<div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#4f46e5);display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;flex-shrink:0;">'+(m.sender_name||'用户').charAt(0)+'</div>'
                    : '<div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;color:#fff;font-size:11px;flex-shrink:0;"><i class="fas fa-headset"></i></div>';
                var bubble = '<div><div style="font-size:11px;color:var(--text-secondary);margin-bottom:2px;">'+m.sender_name+'</div><div class="msg-bubble '+(m.type==0?'msg-user':'msg-admin')+'">'+m.content+'</div><div class="msg-time">'+m.create_time+'</div></div>';
                row.innerHTML = m.type==0 ? bubble+'<div style="margin-left:8px;">'+avatar+'</div>' : '<div style="margin-right:8px;">'+avatar+'</div>'+bubble;
                container.appendChild(row);
            });
            container.scrollTop = container.scrollHeight;
        })
        .catch(function(e) { console.error('加载消息失败', e); });
}

function replyMsg() {
    var input = document.getElementById('replyInput');
    var content = input.value.trim();
    if (!content || !currentTicketId) return;
    input.value = '';
    var fd = new FormData();
    fd.append('action', 'reply');
    fd.append('ticket_id', currentTicketId);
    fd.append('content', content);
    fetch('ticket_manage.php?action=reply', {method:'POST', body:fd})
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) { loadMessages(); loadTickets(); }
            else alert(d.message || '回复失败');
        });
}

function confirmClose(id) {
    if (confirm('确定要关闭此工单吗？关闭后将无法继续对话。')) {
        updateStatus(id, 2);
    }
}

function confirmStatus(id, status, label) {
    updateStatus(id, status);
}

function updateStatus(id, status) {
    var fd = new FormData();
    fd.append('action', 'update_status');
    fd.append('ticket_id', id);
    fd.append('status', status);
    fetch('ticket_manage.php?action=update_status', {method:'POST', body:fd})
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) {
                loadTickets(function() {
                    openTicket(id);
                });
            } else {
                alert(d.message || '操作失败');
            }
        });
}

function backToList() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    currentTicketId = 0;
    lastMsgId = 0;
    document.getElementById('ticketSidebar').classList.remove('hidden-mobile');
    document.getElementById('ticketChat').classList.add('hidden-mobile');
    loadTickets();
}

function startPoll() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(function() {
        if (!currentTicketId) return;
        fetch('ticket_manage.php?action=messages&ticket_id='+currentTicketId+'&last_id='+lastMsgId)
            .then(function(r) { return r.json(); })
            .then(function(d) { if (d.success && d.messages.length) loadMessages(); })
            .catch(function() {});
    }, 3000);
}

loadTickets();
</script>
</body>
</html>
