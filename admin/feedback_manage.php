<?php
require_once 'function.php';
checkLogin();

$message = '';
$messageType = '';

// 全量加载反馈数据（前端实时筛选）
$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM feedback");
$total = $total_result ? mysqli_fetch_assoc($total_result)['total'] : 0;

$list_sql = "SELECT f.*, u.is_sponsor FROM feedback f LEFT JOIN user u ON f.qq = u.qq ORDER BY CASE WHEN f.status IN (2,3) THEN 2 WHEN f.status = 0 THEN 0 ELSE 1 END, u.is_sponsor DESC, f.create_time DESC";
$result = mysqli_query($conn, $list_sql);

$feedback_list = [];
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
    $feedback_list[] = $row;
}

$pending_count = 0;
$processed_count = 0;
$closed_count = 0;

$count_result = mysqli_query($conn, "SELECT status, COUNT(*) as cnt FROM feedback GROUP BY status");
while ($row = mysqli_fetch_assoc($count_result)) {
    if ($row['status'] == 0) $pending_count = $row['cnt'];
    elseif ($row['status'] == 1) $processed_count = $row['cnt'];
    elseif ($row['status'] == 2) $closed_count = $row['cnt'];
}
?>

<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold mb-1 sm:mb-2" style="color: var(--text-primary);">问题反馈管理</h1>
                <p class="text-sm" style="color: var(--text-secondary);">管理和回复用户反馈</p>
            </div>
            <div class="flex gap-2">
                <a href="../feedback.php" target="_blank" class="btn btn-secondary text-sm">
                    <i class="fas fa-external-link-alt mr-1"></i> 查看前台
                </a>
            </div>
        </div>
    </div>

    <div id="message-container"></div>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="glass-card glass-card-hover rounded-xl p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs sm:text-sm" style="color: var(--text-secondary);">待处理</p>
                    <p class="text-xl sm:text-2xl font-bold" style="color: #f59e0b;"><?php echo $pending_count; ?></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg flex items-center justify-center" style="background: rgba(245,158,11,0.1);">
                    <i class="fas fa-clock text-lg sm:text-xl" style="color: #f59e0b;"></i>
                </div>
            </div>
        </div>
        <div class="glass-card glass-card-hover rounded-xl p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs sm:text-sm" style="color: var(--text-secondary);">已完成</p>
                    <p class="text-xl sm:text-2xl font-bold" style="color: #10b981;"><?php echo $processed_count; ?></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg flex items-center justify-center" style="background: rgba(16,185,129,0.1);">
                    <i class="fas fa-check text-lg sm:text-xl" style="color: #10b981;"></i>
                </div>
            </div>
        </div>
        <div class="glass-card glass-card-hover rounded-xl p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs sm:text-sm" style="color: var(--text-secondary);">已关闭</p>
                    <p class="text-xl sm:text-2xl font-bold" style="color: var(--text-secondary);"><?php echo $closed_count; ?></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg flex items-center justify-center" style="background: var(--bg-secondary);">
                    <i class="fas fa-archive text-lg sm:text-xl" style="color: var(--text-secondary);"></i>
                </div>
            </div>
        </div>
        <div class="glass-card glass-card-hover rounded-xl p-3 sm:p-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs sm:text-sm" style="color: var(--text-secondary);">总计</p>
                    <p class="text-xl sm:text-2xl font-bold" style="color: var(--primary);"><?php echo $total; ?></p>
                </div>
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-lg flex items-center justify-center" style="background: var(--primary-light);">
                    <i class="fas fa-comments text-lg sm:text-xl" style="color: var(--primary);"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- 筛选记录 -->
    <div class="glass-card rounded-2xl p-4 sm:p-6">
        <div class="flex items-center gap-2 mb-4">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-filter text-sm" style="color: var(--primary);"></i>
            </div>
            <h3 class="text-sm font-semibold" style="color: var(--text-primary);">筛选记录</h3>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label class="block text-xs font-medium mb-1.5" style="color: var(--text-secondary);">关键词</label>
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color: var(--text-secondary);"></i>
                    <input type="text" id="feedbackSearch" placeholder="搜索 QQ 或内容..." oninput="filterFeedbackAll()" class="form-input text-sm" style="padding-left: 32px;">
                </div>
            </div>
            <div class="sm:col-span-5">
                <label class="block text-xs font-medium mb-1.5" style="color: var(--text-secondary);">状态</label>
                <div class="relative">
                    <i class="fas fa-filter absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color: var(--text-secondary);"></i>
                    <select id="feedbackStatusFilter" onchange="filterFeedbackAll()" class="form-input text-sm" style="padding-left: 32px; padding-right: 32px; appearance: none;">
                        <option value="-1">全部状态</option>
                        <option value="0">待处理</option>
                        <option value="1">已完成</option>
                        <option value="2">已关闭</option>
                    </select>
                    <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] pointer-events-none" style="color: var(--text-secondary);"></i>
                </div>
            </div>
            <div class="sm:col-span-2">
                <button onclick="resetFeedbackFilter()" class="btn btn-secondary text-sm py-2 w-full">
                    <i class="fas fa-rotate-left mr-1.5 text-xs"></i> 重置
                </button>
            </div>
        </div>
        <p id="filterResult" class="mt-3 text-xs hidden" style="color: var(--text-secondary);">找到 <span id="filterCount" class="font-medium" style="color: var(--primary);">0</span> 条记录</p>
    </div>

    <div class="glass-card rounded-2xl p-3 sm:p-4 overflow-x-auto">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm" style="color: var(--text-secondary);">筛选：</span>
            <button onclick="filterFeedback(-1)" class="filter-btn btn btn-primary text-xs sm:text-sm py-1 px-2 sm:px-3" data-filter="-1">
                全部
            </button>
            <button onclick="filterFeedback(0)" class="filter-btn btn btn-secondary text-xs sm:text-sm py-1 px-2 sm:px-3" data-filter="0">
                待处理
            </button>
            <button onclick="filterFeedback(1)" class="filter-btn btn btn-secondary text-xs sm:text-sm py-1 px-2 sm:px-3" data-filter="1">
                已完成
            </button>
            <button onclick="filterFeedback(2)" class="filter-btn btn btn-secondary text-xs sm:text-sm py-1 px-2 sm:px-3" data-filter="2">
                已关闭
            </button>
        </div>
    </div>

    <div class="glass-card rounded-2xl overflow-hidden">
        <?php if (empty($feedback_list)): ?>
            <div class="p-8 sm:p-12 text-center">
                <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: var(--bg-secondary);">
                    <i class="fas fa-inbox text-2xl sm:text-3xl" style="color: var(--text-secondary); opacity: 0.5;"></i>
                </div>
                <p style="color: var(--text-secondary);">暂无反馈数据</p>
            </div>
        <?php else: ?>
            <div class="divide-y" style="border-color: var(--border-color);">
                <?php foreach ($feedback_list as $item): 
                    $status_class = '';
                    $status_text = '';
                    if ($item['status'] == 0) {
                        $status_class = 'badge-warning';
                        $status_text = '待处理';
                    } elseif ($item['status'] == 1) {
                        $status_class = 'badge-success';
                        $status_text = '已完成';
                    } elseif ($item['status'] == 2) {
                        $status_class = 'badge-secondary';
                        $status_text = '已关闭';
                    } elseif ($item['status'] == 3) {
                        $status_class = 'badge-secondary';
                        $status_text = '已撤回';
                    }
                ?>
                <div class="p-4 sm:p-6 feedback-item" data-status="<?php echo $item['status']; ?>" data-keyword="<?php echo strtolower(htmlspecialchars($item['qq'] . ' ' . $item['content'])); ?>">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 sm:gap-3 mb-3">
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                                <?php if (!empty($item['is_sponsor'])): ?>
                                <span style="display:inline-flex;align-items:center;gap:3px;font-size:11px;padding:2px 8px;border-radius:10px;font-weight:500;background:linear-gradient(135deg,rgba(245,158,11,0.15),rgba(217,119,6,0.1));color:#d97706;">
                                    <i class="fas fa-crown" style="font-size:9px;"></i>赞助用户
                                </span>
                                <?php endif; ?>
                                <span class="text-xs sm:text-sm" style="color: var(--text-secondary);">
                                    <i class="fab fa-qq mr-1"></i> <?php echo htmlspecialchars($item['qq']); ?>
                                </span>
                                <span class="text-xs sm:text-sm" style="color: var(--text-secondary); opacity: 0.7;">
                                    <i class="fas fa-clock mr-1"></i> <?php echo $item['create_time']; ?>
                                </span>
                                <?php if ($item['ip']): ?>
                                <span class="text-xs sm:text-sm" style="color: var(--text-secondary); opacity: 0.7;">
                                    <i class="fas fa-globe mr-1"></i> <?php echo htmlspecialchars($item['ip']); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            <!-- 原始反馈内容 -->
                            <div class="rounded-lg p-3 sm:p-4 mb-3" style="background: var(--bg-secondary);">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="text-xs font-medium" style="color: #6366f1;"><i class="fas fa-user mr-1"></i>用户</span>
                                </div>
                                <p class="text-sm sm:text-base whitespace-pre-wrap" style="color: var(--text-primary);"><?php echo htmlspecialchars($item['content']); ?></p>
                            </div>
                            <!-- 对话记录列表 -->
                            <?php if (!empty($item['replies'])): ?>
                            <div class="space-y-2 mb-3">
                                <?php foreach ($item['replies'] as $reply): 
                                    $is_admin = $reply['type'] == 1;
                                    $bg_color = $is_admin ? 'var(--primary-light)' : 'rgba(99,102,241,0.06)';
                                    $border_color = $is_admin ? 'var(--primary)' : '#6366f1';
                                    $label_color = $is_admin ? 'var(--primary)' : '#6366f1';
                                    $label_text = $is_admin ? '管理员' : '用户追加';
                                ?>
                                <div class="rounded-lg p-3 sm:p-4" style="background: <?php echo $bg_color; ?>; border-left: 4px solid <?php echo $border_color; ?>;">
                                    <div class="flex flex-wrap items-center gap-2 mb-2">
                                        <span class="text-xs sm:text-sm font-medium" style="color: <?php echo $label_color; ?>;">
                                            <i class="fas fa-<?php echo $is_admin ? 'shield-alt' : 'user'; ?> mr-1"></i> <?php echo $label_text; ?>
                                        </span>
                                        <span class="text-xs" style="color: var(--text-secondary); opacity: 0.7;"><?php echo $reply['reply_time']; ?></span>
                                    </div>
                                    <p class="text-sm sm:text-base whitespace-pre-wrap" style="color: var(--text-primary);"><?php echo htmlspecialchars($reply['content']); ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <!-- 旧版兼容：如果 feedback 表有 reply 但 feedback_reply 没有记录 -->
                            <?php if (!empty($item['reply']) && empty($item['replies'])): ?>
                            <div class="rounded-lg p-3 sm:p-4 mb-3" style="background: var(--primary-light); border-left: 4px solid var(--primary);">
                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                    <span class="text-xs sm:text-sm font-medium" style="color: var(--primary);">
                                        <i class="fas fa-reply mr-1"></i> 管理员回复
                                    </span>
                                    <?php if ($item['reply_time']): ?>
                                    <span class="text-xs" style="color: var(--text-secondary); opacity: 0.7;"><?php echo $item['reply_time']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-sm sm:text-base whitespace-pre-wrap" style="color: var(--text-primary);"><?php echo htmlspecialchars($item['reply']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <!-- 操作按钮 -->
                        <div class="flex flex-row lg:flex-col gap-2 shrink-0">
                            <?php if ($item['status'] == 0 || $item['status'] == 1): ?>
                            <button onclick="openReplyModal(<?php echo $item['id']; ?>)" class="btn btn-primary text-xs sm:text-sm py-1.5 px-2 sm:px-3 flex-1 lg:flex-none">
                                <i class="fas fa-reply mr-1"></i> 回复
                            </button>
                            <?php endif; ?>
                            <?php if ($item['status'] == 0): ?>
                            <button onclick="changeStatus(<?php echo $item['id']; ?>, 1)" class="btn btn-success text-xs sm:text-sm py-1.5 px-2 sm:px-3 text-center flex-1 lg:flex-none" style="background:#10b981;color:#fff;border-color:#10b981;">
                                <i class="fas fa-check mr-1"></i> 标记完成
                            </button>
                            <?php elseif ($item['status'] == 1): ?>
                            <button onclick="changeStatus(<?php echo $item['id']; ?>, 2)" class="btn btn-secondary text-xs sm:text-sm py-1.5 px-2 sm:px-3 text-center flex-1 lg:flex-none">
                                <i class="fas fa-archive mr-1"></i> 关闭
                            </button>
                            <?php endif; ?>
                            <button onclick="deleteFeedback(<?php echo $item['id']; ?>)" class="btn btn-danger text-xs sm:text-sm py-1.5 px-2 sm:px-3 text-center flex-1 lg:flex-none">
                                <i class="fas fa-trash mr-1"></i> 删除
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="replyModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/50" onclick="closeReplyModal()"></div>
    <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full max-w-lg mx-4 glass-card rounded-2xl p-4 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base sm:text-lg font-bold" style="color: var(--text-primary);">回复反馈</h3>
            <button onclick="closeReplyModal()" style="color: var(--text-secondary);">
                <i class="fas fa-times text-lg sm:text-xl"></i>
            </button>
        </div>
        <form id="reply-form">
            <input type="hidden" name="id" id="reply_id">
            <input type="hidden" name="action" value="reply">
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">回复内容</label>
                <textarea name="reply" rows="4" class="form-input resize-none" placeholder="请输入回复内容..."></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeReplyModal()" class="btn btn-secondary text-sm">
                    取消
                </button>
                <button type="submit" id="reply-submit" class="btn btn-primary text-sm">
                    <i class="fas fa-paper-plane mr-1"></i> 发送回复
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// 统一筛选功能（关键词 + 状态）
let currentFilterStatus = -1;

function filterFeedbackAll() {
    const keyword = document.getElementById('feedbackSearch').value.toLowerCase().trim();
    const status = document.getElementById('feedbackStatusFilter').value;
    currentFilterStatus = parseInt(status);
    const items = document.querySelectorAll('.feedback-item');
    let visibleCount = 0;

    items.forEach(item => {
        const statusMatch = currentFilterStatus === -1 || item.getAttribute('data-status') === status;
        const keywordMatch = !keyword || (item.getAttribute('data-keyword') && item.getAttribute('data-keyword').indexOf(keyword) !== -1);
        if (statusMatch && keywordMatch) {
            item.style.display = '';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    // 更新筛选结果提示
    const isFiltering = keyword !== '' || currentFilterStatus !== -1;
    const resultEl = document.getElementById('filterResult');
    const countEl = document.getElementById('filterCount');
    if (isFiltering) {
        countEl.textContent = visibleCount;
        resultEl.classList.remove('hidden');
    } else {
        resultEl.classList.add('hidden');
    }

    // 同步原有的状态筛选按钮样式
    syncFilterButtons(currentFilterStatus);
}

function filterFeedback(status) {
    document.getElementById('feedbackStatusFilter').value = status;
    currentFilterStatus = status;
    filterFeedbackAll();
}

function syncFilterButtons(status) {
    const buttons = document.querySelectorAll('.filter-btn');
    buttons.forEach(btn => {
        const filterVal = parseInt(btn.getAttribute('data-filter'));
        if (filterVal === status) {
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-primary');
        } else {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-secondary');
        }
    });
}

function resetFeedbackFilter() {
    document.getElementById('feedbackSearch').value = '';
    document.getElementById('feedbackStatusFilter').value = '-1';
    currentFilterStatus = -1;
    filterFeedbackAll();
}

function openReplyModal(id) {
    document.getElementById('reply_id').value = id;
    document.getElementById('replyModal').classList.remove('hidden');
}

function closeReplyModal() {
    document.getElementById('replyModal').classList.add('hidden');
    document.getElementById('reply-form').reset();
}

function showMessage(message, type = 'success') {
    const messageContainer = document.getElementById('message-container');
    const colorMap = {
        success: 'var(--primary)',
        danger: '#ef4444'
    };
    const iconMap = {
        success: 'check-circle',
        danger: 'exclamation-circle'
    };
    messageContainer.innerHTML = `
        <div class="glass-card rounded-xl p-4 flex items-center text-sm sm:text-base" style="border-left: 4px solid ${colorMap[type]};">
            <i class="fas fa-${iconMap[type]} mr-2" style="color: ${colorMap[type]};"></i> ${message}
        </div>
    `;
    
    // 3秒后自动隐藏
    setTimeout(() => {
        messageContainer.innerHTML = '';
    }, 3000);
}

function changeStatus(id, status) {
    const statusText = status == 1 ? '标记为完成' : '关闭';
    if (!confirm('确定要将该反馈' + statusText + '吗？')) return;

    const formData = new FormData();
    formData.append('action', 'status');
    formData.append('id', id);
    formData.append('status', status);
    
    fetch('api/feedback_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showMessage(data.message, 'danger');
        }
    })
    .catch(error => {
        showMessage('网络错误，请稍后再试', 'danger');
    });
}

function deleteFeedback(id) {
    if (!confirm('确定要删除这条反馈吗？相关回复也会一并删除。')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);
    
    fetch('api/feedback_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showMessage(data.message, 'danger');
        }
    })
    .catch(error => {
        showMessage('网络错误，请稍后再试', 'danger');
    });
}

// 回复表单提交
document.getElementById('reply-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const form = this;
    const submitBtn = document.getElementById('reply-submit');
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> 发送中...';
    
    const formData = new FormData(form);
    
    fetch('api/feedback_action.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showMessage(data.message);
            closeReplyModal();
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showMessage(data.message, 'danger');
        }
    })
    .catch(error => {
        showMessage('网络错误，请稍后再试', 'danger');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-1"></i> 发送回复';
    });
});
</script>

<?php include 'footer.php'; ?>
