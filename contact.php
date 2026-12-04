<?php include 'header.php'; ?>

<?php
// 在 header.php 加载 config 后再判断各联系方式是否有值
$admin_qq = trim($config['admin_qq'] ?? $config['qq'] ?? '');
$admin_email = !empty(trim($config['admin_email'] ?? '')) ? trim($config['admin_email']) : ($admin_qq ? $admin_qq . '@qq.com' : '');
$qun = trim($config['qun'] ?? '');
$qq_online_time = trim($config['qq_online_time'] ?? '');
$email_reply_time = trim($config['email_reply_time'] ?? '');

// 如果所有联系方式都没填，显示默认提示
$has_any = !empty($admin_qq) || !empty($admin_email) || !empty($qun);
?>

<div class="mb-8">
    <h1 class="text-[clamp(1.5rem,3vw,2.5rem)] font-bold text-gray-800 mb-2">联系作者</h1>
    <p class="text-gray-500">有任何问题、建议或合作，均可通过以下方式联系我</p>
</div>

<?php if (!$has_any): ?>
<div class="bg-white rounded-xl p-8 text-center" style="border:1px solid rgba(226,232,240,0.9); box-shadow:0 1px 2px rgba(15,23,42,0.04);">
    <div class="w-14 h-14 rounded-xl flex items-center justify-center mx-auto mb-4" style="background:rgba(148,163,184,0.10);">
        <i class="fas fa-envelope text-gray-300 text-xl"></i>
    </div>
    <p class="text-gray-400 text-sm">暂未配置联系方式</p>
</div>
<?php else: ?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-5">

    <?php if (!empty($admin_email)): ?>
    <!-- 邮箱 -->
    <div class="contact-card">
        <div class="flex items-start gap-4">
            <div class="contact-icon">
                <i class="fas fa-envelope"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="contact-title">邮箱</h3>
                <?php if (!empty($email_reply_time)): ?>
                <p class="contact-desc"><?php echo htmlspecialchars($email_reply_time); ?></p>
                <?php endif; ?>
                <div class="contact-value-row">
                    <code class="contact-code"><?php echo htmlspecialchars($admin_email); ?></code>
                    <button onclick="copyText('<?php echo htmlspecialchars($admin_email); ?>', this)" class="contact-copy-btn">
                        <i class="fas fa-copy"></i><span>复制</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($admin_qq)): ?>
    <!-- QQ -->
    <div class="contact-card">
        <div class="flex items-start gap-4">
            <div class="contact-icon">
                <i class="fab fa-qq"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="contact-title">QQ</h3>
                <?php if (!empty($qq_online_time)): ?>
                <p class="contact-desc">在线时间：<?php echo htmlspecialchars($qq_online_time); ?></p>
                <?php endif; ?>
                <div class="contact-value-row">
                    <code class="contact-code"><?php echo htmlspecialchars($admin_qq); ?></code>
                    <button onclick="copyText('<?php echo htmlspecialchars($admin_qq); ?>', this)" class="contact-copy-btn">
                        <i class="fas fa-copy"></i><span>复制</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($qun)): ?>
    <!-- 交流群 -->
    <div class="contact-card md:col-span-2">
        <div class="flex items-start gap-4">
            <div class="contact-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="contact-title">交流群</h3>
                <p class="contact-desc">技术交流、问题反馈、接口更新通知</p>
                <div class="contact-value-row">
                    <code class="contact-code"><?php echo htmlspecialchars($qun); ?></code>
                    <button onclick="copyText('<?php echo htmlspecialchars($qun); ?>', this)" class="contact-copy-btn">
                        <i class="fas fa-copy"></i><span>复制</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>
<?php endif; ?>

<style>
    /* 联系卡片：白底 + 12px 圆角 + 细边框 + 浅阴影 */
    .contact-card {
        background: #ffffff;
        border: 1px solid rgba(226,232,240,0.9);
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 1px 2px rgba(15,23,42,0.04), 0 1px 3px rgba(15,23,42,0.03);
        transition: box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .contact-card:hover {
        box-shadow: 0 2px 4px rgba(15,23,42,0.04), 0 4px 12px rgba(15,23,42,0.05);
        border-color: rgba(203,213,225,0.9);
    }

    /* 图标：44×44 圆角方块 */
    .contact-icon {
        width: 44px; height: 44px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        background: rgba(99,102,241,0.10);
        color: #6366f1;
        font-size: 18px;
        flex-shrink: 0;
    }

    .contact-title {
        font-size: 15px; font-weight: 600;
        color: #0f172a;
        margin: 0 0 4px;
        line-height: 1.3;
    }
    .contact-desc {
        font-size: 13px; color: #64748b;
        margin: 0 0 12px;
        line-height: 1.4;
    }

    /* 关键：值和按钮同一行，垂直居中，按钮固定宽度 */
    .contact-value-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
    }
    .contact-code {
        flex: 1;
        min-width: 0;
        padding: 9px 12px;
        background: #f8fafc;
        border: 1px solid rgba(226,232,240,0.9);
        border-radius: 8px;
        font-size: 13px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        color: #334155;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        line-height: 1.4;
    }
    .contact-copy-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 36px;
        padding: 0 14px;
        flex-shrink: 0;
        border-radius: 8px;
        border: 1px solid rgba(99,102,241,0.20);
        background: rgba(99,102,241,0.08);
        color: #6366f1;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.18s ease, border-color 0.18s ease;
    }
    .contact-copy-btn:hover {
        background: rgba(99,102,241,0.14);
        border-color: rgba(99,102,241,0.30);
    }
    .contact-copy-btn:active {
        background: rgba(99,102,241,0.20);
    }
    .contact-copy-btn i { font-size: 12px; }

    /* 手机端：按钮只显示图标，节省空间 */
    @media (max-width: 640px) {
        .contact-card { padding: 16px; }
        .contact-icon { width: 40px; height: 40px; font-size: 16px; }
        .contact-copy-btn { padding: 0 12px; }
        .contact-copy-btn span { display: none; }
    }
</style>

<?php include 'footer.php'; ?>
