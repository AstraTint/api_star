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
<div class="bg-white rounded-xl shadow-sm p-8 border border-gray-100 text-center">
    <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-envelope text-gray-300 text-2xl"></i>
    </div>
    <p class="text-gray-400 text-sm">暂未配置联系方式</p>
</div>
<?php else: ?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
    <?php if (!empty($admin_email)): ?>
    <div class="bg-white rounded-xl shadow-sm p-4 md:p-6 border border-gray-100 hover:border-primary/20 transition-all">
        <div class="flex items-start gap-3 md:gap-4">
            <div class="w-10 md:w-12 h-10 md:h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary flex-shrink-0">
                <i class="fas fa-envelope text-lg md:text-xl"></i>
            </div>
            <div>
                <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-1">邮箱</h3>
                <p class="text-sm md:text-base text-gray-600 mb-2 md:mb-3"><?php echo !empty($email_reply_time) ? htmlspecialchars($email_reply_time) : ''; ?></p>
                <code class="bg-gray-50 px-3 py-2 rounded text-xs md:text-sm text-gray-700 font-mono"><?php echo htmlspecialchars($admin_email); ?></code>
                <button onclick="copyText('<?php echo htmlspecialchars($admin_email); ?>', this)" class="mt-2 md:mt-3 px-3 md:px-4 py-1.5 md:py-2 bg-primary/10 text-primary rounded-lg text-xs md:text-sm hover:bg-primary/20 transition-colors">
                    <i class="fas fa-copy mr-1"></i> 复制邮箱
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($admin_qq)): ?>
    <div class="bg-white rounded-xl shadow-sm p-4 md:p-6 border border-gray-100 hover:border-primary/20 transition-all">
        <div class="flex items-start gap-3 md:gap-4">
            <div class="w-10 md:w-12 h-10 md:h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary flex-shrink-0">
                <i class="fab fa-qq text-lg md:text-xl"></i>
            </div>
            <div>
                <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-1">QQ</h3>
                <p class="text-sm md:text-base text-gray-600 mb-2 md:mb-3"><?php echo !empty($qq_online_time) ? '在线时间：' . htmlspecialchars($qq_online_time) : ''; ?></p>
                <code class="bg-gray-50 px-3 py-2 rounded text-xs md:text-sm text-gray-700 font-mono"><?php echo htmlspecialchars($admin_qq); ?></code>
                <button onclick="copyText('<?php echo htmlspecialchars($admin_qq); ?>', this)" class="mt-2 md:mt-3 px-3 md:px-4 py-1.5 md:py-2 bg-primary/10 text-primary rounded-lg text-xs md:text-sm hover:bg-primary/20 transition-colors">
                    <i class="fas fa-copy mr-1"></i> 复制QQ号
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($qun)): ?>
    <div class="bg-white rounded-xl shadow-sm p-4 md:p-6 border border-gray-100 hover:border-primary/20 transition-all md:col-span-2">
        <div class="flex items-start gap-3 md:gap-4">
            <div class="w-10 md:w-12 h-10 md:h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary flex-shrink-0">
                <i class="fas fa-users text-lg md:text-xl"></i>
            </div>
            <div class="flex-1">
                <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-1">交流群</h3>
                <p class="text-sm md:text-base text-gray-600 mb-2 md:mb-3">技术交流、问题反馈、接口更新通知</p>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <code class="bg-gray-50 px-3 py-2 rounded text-xs md:text-sm text-gray-700 font-mono flex-1"><?php echo htmlspecialchars($qun); ?></code>
                    <button onclick="copyText('<?php echo htmlspecialchars($qun); ?>', this)" class="px-3 md:px-4 py-1.5 md:py-2 bg-primary/10 text-primary rounded-lg text-xs md:text-sm hover:bg-primary/20 transition-colors whitespace-nowrap">
                        <i class="fas fa-copy mr-1"></i> 复制群号
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>