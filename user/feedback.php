<?php
define('IN_USER', true);
require_once 'header.php';

global $conn;

// 获取用户的反馈列表
$user_qq = $_SESSION['user_qq'];
$feedbacks = [];
if ($conn && $user_qq) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM feedback WHERE qq = ? ORDER BY id DESC");
    mysqli_stmt_bind_param($stmt, "s", $user_qq);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        // 获取该反馈的所有回复记录
        $reply_stmt = mysqli_prepare($conn, "SELECT * FROM feedback_reply WHERE feedback_id = ? ORDER BY reply_time ASC");
        mysqli_stmt_bind_param($reply_stmt, "i", $row['id']);
        mysqli_stmt_execute($reply_stmt);
        $reply_result = mysqli_stmt_get_result($reply_stmt);
        $replies = [];
        while ($reply_row = mysqli_fetch_assoc($reply_result)) {
            $replies[] = $reply_row;
        }
        mysqli_stmt_close($reply_stmt);
        $row['replies'] = $replies;
        $feedbacks[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// 获取状态标签（电脑端）
function getStatusLabel($status) {
    switch ($status) {
        case 0: return '<span class="pc-tag pc-tag-yellow"><i class="fas fa-clock mr-1"></i>待处理</span>';
        case 1: return '<span class="pc-tag pc-tag-green"><i class="fas fa-check-circle mr-1"></i>已完成</span>';
        case 2: return '<span class="pc-tag pc-tag-gray">已关闭</span>';
        case 3: return '<span class="pc-tag pc-tag-red">已撤回</span>';
        default: return '<span class="pc-tag pc-tag-gray">未知</span>';
    }
}

// 获取状态标签（手机端）
function getMobileStatusLabel($status) {
    switch ($status) {
        case 0: return '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">待处理</span>';
        case 1: return '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">已完成</span>';
        case 2: return '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">已关闭</span>';
        case 3: return '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-600">已撤回</span>';
        default: return '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">未知</span>';
    }
}

if (!$is_mobile):
?>
<!-- ==================== 电脑端：问题反馈 ==================== -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <!-- 左侧：提交反馈 -->
    <div class="lg:col-span-2">
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(99,102,241,0.1);color:#6366f1;"><i class="fas fa-paper-plane"></i></div>
                <h3>提交反馈</h3>
            </div>
            <div class="pc-card-body">
                <form id="feedbackForm" method="post">
                    <div class="mb-4">
                        <label class="pc-form-label">反馈内容 <span style="color:#ef4444">*</span></label>
                        <textarea id="content" name="content" rows="6" class="pc-form-input" placeholder="请详细描述您遇到的问题或建议（至少10个字符）"></textarea>
                        <p style="font-size:12px;color:var(--text-secondary);margin-top:6px;">请描述清楚问题的具体情况，便于我们定位和解决</p>
                    </div>
                    <button type="submit" id="submitBtn" class="pc-btn pc-btn-primary" style="width:100%;padding:12px;">
                        <i class="fas fa-paper-plane"></i>提交反馈
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- 右侧：反馈列表 -->
    <div class="lg:col-span-1">
        <div class="pc-card">
            <div class="pc-card-header">
                <div class="card-icon" style="background:rgba(16,185,129,0.1);color:#10b981;"><i class="fas fa-list"></i></div>
                <h3>我的反馈</h3>
            </div>
            <div class="pc-card-body" style="padding:0">
                <?php if (empty($feedbacks)): ?>
                <div class="pc-empty-state">
                    <div class="pc-empty-state-icon"><i class="fas fa-inbox"></i></div>
                    <p style="font-size:14px;color:var(--text-secondary);">暂无反馈记录</p>
                    <p style="font-size:12px;color:#94a3b8;margin-top:4px;">在左侧提交您的问题或建议</p>
                </div>
                <?php else: ?>
                <div style="padding:8px 0;">
                    <?php foreach ($feedbacks as $feedback): ?>
                    <div style="padding:20px 24px;border-bottom:1px solid var(--border-color);">
                        <div class="flex items-center justify-between mb-3">
                            <span style="font-size:14px;font-weight:600;color:var(--text-primary);">反馈 #<?php echo $feedback['id']; ?></span>
                            <div class="flex items-center gap-2">
                                <?php echo getStatusLabel($feedback['status']); ?>
                                <?php if ($feedback['status'] == 0): ?>
                                <button onclick="withdrawFeedback(<?php echo $feedback['id']; ?>)" class="pc-btn pc-btn-danger" style="padding:4px 10px;font-size:12px;"><i class="fas fa-undo"></i>撤回</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <!-- 原始反馈内容 -->
                        <div style="padding:12px 16px;background:var(--bg-secondary);border-radius:10px;margin-bottom:12px;">
                            <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                                <span style="font-size:12px;font-weight:600;color:#6366f1;"><i class="fas fa-user mr-1"></i>我</span>
                                <span style="font-size:12px;color:#94a3b8;"><?php echo $feedback['create_time']; ?></span>
                            </div>
                            <p style="font-size:14px;color:var(--text-primary);line-height:1.6;"><?php echo htmlspecialchars($feedback['content']); ?></p>
                        </div>
                        <!-- 对话记录 -->
                        <?php if (!empty($feedback['replies'])): ?>
                        <?php foreach ($feedback['replies'] as $reply):
                            $is_admin = $reply['type'] == 1;
                            $bg_style = $is_admin ? 'background:rgba(59,130,246,0.04);border:1px solid rgba(59,130,246,0.1);border-left:4px solid #3b82f6;' : 'background:rgba(99,102,241,0.06);border:1px solid rgba(99,102,241,0.1);border-left:4px solid #6366f1;';
                            $label_color = $is_admin ? '#3b82f6' : '#6366f1';
                            $label_icon = $is_admin ? 'fa-reply' : 'fa-user';
                            $label_text = $is_admin ? '管理员回复' : '我的追问';
                        ?>
                        <div style="margin-top:8px;padding:14px 16px;border-radius:10px;<?php echo $bg_style; ?>">
                            <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                                <i class="fas <?php echo $label_icon; ?>" style="color:<?php echo $label_color; ?>;font-size:12px;"></i>
                                <span style="font-size:13px;font-weight:600;color:<?php echo $label_color; ?>;"><?php echo $label_text; ?></span>
                                <span style="font-size:12px;color:#94a3b8;"><?php echo $reply['reply_time']; ?></span>
                            </div>
                            <p style="font-size:13px;color:var(--text-primary);line-height:1.6;"><?php echo htmlspecialchars($reply['content']); ?></p>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <!-- 旧版兼容 -->
                        <?php if (!empty($feedback['reply']) && empty($feedback['replies'])): ?>
                        <div style="margin-top:12px;padding:14px 16px;background:rgba(59,130,246,0.04);border-radius:10px;border:1px solid rgba(59,130,246,0.1);">
                            <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                                <i class="fas fa-reply" style="color:#3b82f6;font-size:12px;"></i>
                                <span style="font-size:13px;font-weight:600;color:#3b82f6;">管理员回复</span>
                                <span style="font-size:12px;color:#94a3b8;"><?php echo $feedback['reply_time']; ?></span>
                            </div>
                            <p style="font-size:13px;color:var(--text-primary);line-height:1.6;"><?php echo htmlspecialchars($feedback['reply']); ?></p>
                        </div>
                        <?php endif; ?>
                        <!-- 追加回复按钮 -->
                        <?php if ($feedback['status'] == 0 || $feedback['status'] == 1): ?>
                        <div style="margin-top:12px;">
                            <button onclick="openReplyBox(<?php echo $feedback['id']; ?>)" class="pc-btn pc-btn-primary" style="padding:6px 14px;font-size:12px;"><i class="fas fa-comment-dots mr-1"></i>追加回复</button>
                        </div>
                        <div id="replyBox_<?php echo $feedback['id']; ?>" style="display:none;margin-top:10px;">
                            <textarea id="replyContent_<?php echo $feedback['id']; ?>" rows="3" class="pc-form-input" placeholder="请输入您要追加的内容（至少5个字符）" style="font-size:13px;"></textarea>
                            <div style="display:flex;gap:8px;margin-top:8px;">
                                <button onclick="submitReply(<?php echo $feedback['id']; ?>)" class="pc-btn pc-btn-primary" style="padding:6px 14px;font-size:12px;"><i class="fas fa-paper-plane mr-1"></i>发送</button>
                                <button onclick="closeReplyBox(<?php echo $feedback['id']; ?>)" class="pc-btn pc-btn-danger" style="padding:6px 14px;font-size:12px;">取消</button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ==================== 手机端：问题反馈 ==================== -->
<!-- 反馈表单 -->
<main class="mobile-main"><div class="mobile-container">
<div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-4 overflow-hidden">
    <div class="px-4 py-3 bg-gray-50 border-b border-gray-100">
        <h2 class="font-semibold text-gray-800 text-sm">提交反馈</h2>
        <p class="text-xs text-gray-500 mt-0.5">您的反馈是我们进步的动力</p>
    </div>
    <div class="p-4">
        <form id="feedbackForm" method="post" class="space-y-3">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                    反馈内容 <span class="text-red-500">*</span>
                </label>
                <textarea id="content" name="content" rows="4"
                    class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none"
                    placeholder="请详细描述您遇到的问题或建议（至少10个字符）"></textarea>
                <p class="text-xs text-gray-400 mt-1">请描述清楚问题的具体情况</p>
            </div>
            <button type="submit" id="submitBtn"
                class="w-full py-2.5 bg-blue-500 text-white rounded-xl text-sm font-semibold hover:bg-blue-600 transition-colors shadow-sm shadow-blue-200 flex items-center justify-center">
                <i class="fas fa-paper-plane mr-2"></i> 提交反馈
            </button>
        </form>
    </div>
</div>

<!-- 反馈列表 -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
        <h2 class="font-semibold text-gray-800 text-sm">我的反馈</h2>
        <span class="text-xs text-gray-400 bg-white px-2 py-0.5 rounded-full border border-gray-100"><?php echo count($feedbacks); ?> 条</span>
    </div>
    <div class="divide-y divide-gray-100">
        <?php if (empty($feedbacks)): ?>
            <div class="p-10 text-center">
                <i class="fas fa-inbox text-gray-200 text-4xl mb-3"></i>
                <p class="text-gray-400 text-sm">暂无反馈记录</p>
            </div>
        <?php else: ?>
            <?php foreach ($feedbacks as $feedback): ?>
                <div class="p-4">
                    <div class="flex items-start justify-between mb-2">
                        <span class="text-sm font-medium text-gray-800">反馈 #<?php echo $feedback['id']; ?></span>
                        <div class="flex items-center gap-2">
                            <?php echo getMobileStatusLabel($feedback['status']); ?>
                            <?php if ($feedback['status'] == 0): ?>
                                <button onclick="withdrawFeedback(<?php echo $feedback['id']; ?>)"
                                    class="text-xs text-red-500 hover:text-red-600 px-2 py-1 rounded-lg hover:bg-red-50 transition-colors">
                                    <i class="fas fa-undo mr-1"></i>撤回
                                </button>
                            </div></main>
<?php endif; ?>
                        </div>
                    </div>
                    <!-- 原始反馈 -->
                    <div class="bg-gray-50 rounded-lg p-3 mb-2">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs font-medium text-indigo-500"><i class="fas fa-user mr-1"></i>我</span>
                            <span class="text-xs text-gray-400"><?php echo $feedback['create_time']; ?></span>
                        </div>
                        <p class="text-gray-700 text-sm"><?php echo htmlspecialchars($feedback['content']); ?></p>
                    </div>
                    <!-- 对话记录 -->
                    <?php if (!empty($feedback['replies'])): ?>
                    <?php foreach ($feedback['replies'] as $reply):
                        $is_admin = $reply['type'] == 1;
                        $box_class = $is_admin ? 'bg-blue-50 border-blue-100' : 'bg-indigo-50 border-indigo-100';
                        $text_class = $is_admin ? 'text-blue-600' : 'text-indigo-600';
                        $icon = $is_admin ? 'fa-reply' : 'fa-user';
                        $label = $is_admin ? '管理员回复' : '我的追问';
                    ?>
                    <div class="mt-2 p-3 rounded-lg border <?php echo $box_class; ?>">
                        <div class="flex items-center gap-2 mb-1">
                            <i class="fas <?php echo $icon; ?> text-xs <?php echo $text_class; ?>"></i>
                            <span class="text-sm font-medium <?php echo $text_class; ?>"><?php echo $label; ?></span>
                            <span class="text-xs text-gray-400"><?php echo $reply['reply_time']; ?></span>
                        </div>
                        <p class="text-gray-700 text-sm"><?php echo htmlspecialchars($reply['content']); ?></p>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <!-- 旧版兼容 -->
                    <?php if (!empty($feedback['reply']) && empty($feedback['replies'])): ?>
                    <div class="mt-2 p-3 bg-blue-50 rounded-xl border border-blue-100">
                        <div class="flex items-center gap-2 mb-1">
                            <i class="fas fa-reply text-blue-500 text-xs"></i>
                            <span class="text-sm font-medium text-blue-600">管理员回复</span>
                            <span class="text-xs text-gray-400"><?php echo $feedback['reply_time']; ?></span>
                        </div>
                        <p class="text-gray-700 text-sm"><?php echo htmlspecialchars($feedback['reply']); ?></p>
                    </div>
                    <?php endif; ?>
                    <!-- 追加回复 -->
                    <?php if ($feedback['status'] == 0 || $feedback['status'] == 1): ?>
                    <div class="mt-2">
                        <button onclick="openReplyBox(<?php echo $feedback['id']; ?>)" class="text-xs text-blue-500 hover:text-blue-600 px-2 py-1 rounded-lg hover:bg-blue-50 transition-colors">
                            <i class="fas fa-comment-dots mr-1"></i>追加回复
                        </button>
                    </div>
                    <div id="replyBox_<?php echo $feedback['id']; ?>" style="display:none;margin-top:8px;">
                        <textarea id="replyContent_<?php echo $feedback['id']; ?>" rows="3"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none"
                            placeholder="请输入追加内容（至少5个字符）"></textarea>
                        <div class="flex gap-2 mt-2">
                            <button onclick="submitReply(<?php echo $feedback['id']; ?>)" class="text-xs bg-blue-500 text-white px-3 py-1.5 rounded-lg hover:bg-blue-600 transition-colors">
                                <i class="fas fa-paper-plane mr-1"></i>发送
                            </button>
                            <button onclick="closeReplyBox(<?php echo $feedback['id']; ?>)" class="text-xs text-gray-500 px-3 py-1.5 rounded-lg hover:bg-gray-100 transition-colors">取消</button>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<script>
document.getElementById('feedbackForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const content = document.getElementById('content').value.trim();
    const submitBtn = document.getElementById('submitBtn');

    if (!content) { alert('请填写反馈内容'); return; }
    if (content.length < 10) { alert('反馈内容至少需要10个字符'); return; }

    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>提交中...';
    submitBtn.disabled = true;

    fetch('../action/feedback_submit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'content=' + encodeURIComponent(content)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { alert(data.message); location.reload(); }
        else { alert(data.message); }
    })
    .catch(() => alert('提交失败，请稍后再试'))
    .finally(() => {
        submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>提交反馈';
        submitBtn.disabled = false;
    });
});

function withdrawFeedback(id) {
    if (!confirm('确定要撤回这条反馈吗？')) return;
    fetch('../action/feedback_submit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=withdraw&id=' + id
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { alert(data.message); location.reload(); }
        else { alert(data.message); }
    })
    .catch(() => alert('撤回失败，请稍后再试'));
}

// 追加回复功能
function openReplyBox(id) {
    document.getElementById('replyBox_' + id).style.display = 'block';
    document.getElementById('replyContent_' + id).focus();
}

function closeReplyBox(id) {
    document.getElementById('replyBox_' + id).style.display = 'none';
    document.getElementById('replyContent_' + id).value = '';
}

function submitReply(id) {
    const content = document.getElementById('replyContent_' + id).value.trim();
    if (!content) { alert('请输入回复内容'); return; }
    if (content.length < 5) { alert('回复内容至少需要5个字符'); return; }

    fetch('../action/feedback_submit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=append_reply&feedback_id=' + id + '&content=' + encodeURIComponent(content)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { alert(data.message); location.reload(); }
        else { alert(data.message); }
    })
    .catch(() => alert('回复失败，请稍后再试'));
}
</script>

<?php require_once 'footer.php'; ?>
