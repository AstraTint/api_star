<?php
require_once 'function.php';
require_once '../config.php';
checkLogin();
// 从数据库读取邮箱配置，合并到$config供页面使用
$mail_cfg = getMailConfig();
if ($mail_cfg) {
    $config['smtp_host'] = $mail_cfg['smtp_host'];
    $config['smtp_port'] = intval($mail_cfg['smtp_port']);
    $config['smtp_user'] = $mail_cfg['smtp_user'];
    $config['smtp_pass'] = $mail_cfg['smtp_pass'];
    $config['smtp_from'] = $mail_cfg['smtp_from'];
    $config['smtp_from_name'] = $mail_cfg['smtp_from_name'];
    $config['admin_email'] = $mail_cfg['admin_email'];
    $config['email_reply_time'] = $mail_cfg['email_reply_time'];
}

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ============================================================
    // 安全保护：只更新本次请求真的提交了的字段。
    // 原来无条件读取所有字段并写库，任何只提交部分字段的请求
    // （比如只发 site_name）都会把 SMTP 密码等配置清空。
    // ============================================================
    $__submitted = array_keys($_POST);

    /**
     * 取字段值：没提交就返回原值，避免误清空
     * @param string $key     字段名
     * @param mixed  $current 当前值
     * @param bool   $isSecret 是否密码类（空字符串也不覆盖）
     */
    $__field = function ($key, $current, $isSecret = false) use ($__submitted) {
        if (!in_array($key, $__submitted, true)) {
            return $current;                       // 没提交 → 保持原值
        }
        $v = trim((string)($_POST[$key] ?? ''));
        if ($isSecret && $v === '') {
            return $current;                       // 密码留空 → 保持原值
        }
        return $v;
    };

    $site_name = $__field('site_name', $config['site_name'] ?? '');
    $site_description = $__field('site_description', $config['site_description'] ?? '');
    $site_keywords = $__field('site_keywords', $config['site_keywords'] ?? '');
    $site_icp = $__field('site_icp', $config['site_icp'] ?? '');
    $site_copyright = $__field('site_copyright', $config['site_copyright'] ?? '');
    $admin_qq = $__field('admin_qq', $config['admin_qq'] ?? '');
    $qq_online_time = $__field('qq_online_time', $config['qq_online_time'] ?? '');
    $qun = $__field('qun', $config['qun'] ?? '');
    $admin_email = $__field('admin_email', $config['admin_email'] ?? '');
    $email_reply_time = $__field('email_reply_time', $config['email_reply_time'] ?? '');
    $notice = $__field('notice', $config['notice'] ?? '');
    $wx_pay_qr = $__field('wx_pay_qr', $config['wx_pay_qr'] ?? '');
    $qq_pay_qr = $__field('qq_pay_qr', $config['qq_pay_qr'] ?? '');
    $alipay_pay_qr = $__field('alipay_pay_qr', $config['alipay_pay_qr'] ?? '');
    $api_key_required = isset($_POST['api_key_required']) ? 1 : 0;
    $api_key_free_calls = intval($_POST['api_key_free_calls'] ?? 100);
    $api_rate_limit = intval($_POST['api_rate_limit'] ?? 60);
    $api_rate_limit_window = intval($_POST['api_rate_limit_window'] ?? 60);
    $smtp_host = $__field('smtp_host', $config['smtp_host'] ?? '');
    $smtp_port = intval($_POST['smtp_port'] ?? 465);
    $smtp_user = $__field('smtp_user', $config['smtp_user'] ?? '');
    $smtp_pass = $__field('smtp_pass', $config['smtp_pass'] ?? '', true);  // 密码留空不覆盖
    $smtp_from = $__field('smtp_from', $config['smtp_from'] ?? '');
    $smtp_from_name = $__field('smtp_from_name', $config['smtp_from_name'] ?? '');

    $sponsor_enabled = isset($_POST['sponsor_enabled']) ? 1 : 0;

    // 防爬虫/网站保护
$anti_crawler_enabled = isset($_POST['anti_crawler_enabled']) ? 1 : 0;
$anti_crawler_rate = intval($_POST['anti_crawler_rate'] ?? 30);
$anti_crawler_daily_limit = intval($_POST['anti_crawler_daily_limit'] ?? 0);
$anti_crawler_whitelist = trim($_POST['anti_crawler_whitelist'] ?? '');

    // SEO设置
    $seo_robots = trim($_POST['seo_robots'] ?? 'index, follow');
    $seo_og_title = trim($_POST['seo_og_title'] ?? '');
    $seo_og_desc = trim($_POST['seo_og_desc'] ?? '');
    $seo_og_image = trim($_POST['seo_og_image'] ?? '');
    $seo_custom_head = trim($_POST['seo_custom_head'] ?? '');

    // 赞助等级金额 - 已改为数据库动态管理

    // 更新配置
    $config['site_name'] = $site_name;
    $config['site_description'] = $site_description;
    $config['site_keywords'] = $site_keywords;
    $config['site_icp'] = $site_icp;
    $config['site_copyright'] = $site_copyright;
    $config['admin_qq'] = $admin_qq;
    $config['qq_online_time'] = $qq_online_time;
    $config['qun'] = $qun;
    $config['admin_email'] = $admin_email;
    $config['email_reply_time'] = $email_reply_time;
    $config['notice'] = $notice;
    $config['wx_pay_qr'] = $wx_pay_qr;
    $config['qq_pay_qr'] = $qq_pay_qr;
    $config['alipay_pay_qr'] = $alipay_pay_qr;
    $config['api_key_required'] = $api_key_required;
    $config['api_key_free_calls'] = $api_key_free_calls;
    $config['api_rate_limit'] = $api_rate_limit;
    $config['api_rate_limit_window'] = $api_rate_limit_window;
    // 邮箱配置保存到数据库
    saveMailConfig([
        'smtp_host' => $smtp_host,
        'smtp_port' => $smtp_port,
        'smtp_user' => $smtp_user,
        'smtp_pass' => $smtp_pass,
        'smtp_from' => $smtp_from,
        'smtp_from_name' => $smtp_from_name,
        'admin_email' => $admin_email,
        'email_reply_time' => $email_reply_time
    ]);
    $config['sponsor_enabled'] = $sponsor_enabled;
    $config['seo_robots'] = $seo_robots;
    $config['seo_og_title'] = $seo_og_title;
    $config['seo_og_desc'] = $seo_og_desc;
    $config['seo_og_image'] = $seo_og_image;
    $config['seo_custom_head'] = $seo_custom_head;

    // 防爬虫/网站保护
    $config['anti_crawler_enabled'] = $anti_crawler_enabled;
$config['anti_crawler_rate'] = $anti_crawler_rate;
$config['anti_crawler_daily_limit'] = $anti_crawler_daily_limit;
$config['anti_crawler_whitelist'] = $anti_crawler_whitelist;

    // 保存自定义赞助等级
    if (isset($_POST['sponsor_levels']) && is_array($_POST['sponsor_levels'])) {
        $save_levels = [];
        foreach ($_POST['sponsor_levels'] as $lv) {
            $lv['name'] = trim($lv['name'] ?? '');
            $lv['min_amount'] = max(0, floatval($lv['min_amount'] ?? 0));
            $lv['color'] = trim($lv['color'] ?? '#6366f1');
            $lv['icon'] = trim($lv['icon'] ?? 'fas fa-star');
            $lv['sort_order'] = intval($lv['sort_order'] ?? 0);
            if (!empty($lv['name'])) {
                $save_levels[] = $lv;
            }
        }
        if (!empty($save_levels)) {
            saveSponsorLevels($save_levels);
        }
    }
    
    // 保存配置
    if (saveConfig($config)) {
        $_SESSION['admin_success_msg'] = '保存成功';
        header('Location: setting.php');
        exit;
    } else {
        $error = '保存失败';
    }
}

?>

<?php include 'header.php'; ?>
$admin_success_msg = $_SESSION['admin_success_msg'] ?? '';
if (isset($_SESSION['admin_success_msg'])) unset($_SESSION['admin_success_msg']);




<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background: var(--primary-light);">
                <i class="fas fa-cog text-xl" style="color: var(--primary);"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold" style="color: var(--text-primary);">系统设置</h1>
                <p class="text-sm" style="color: var(--text-secondary);">配置网站基本信息、公告、赞助收款码和API设置</p>
            </div>
        </div>
    </div>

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

    <?php if (isset($error)): ?>
        <div class="glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid #ef4444;">
            <i class="fas fa-exclamation-circle mr-3" style="color: #ef4444;"></i>
            <span style="color: var(--text-primary);"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-6">
        <!-- 网站信息 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);"><i class="fas fa-building mr-2" style="color: var(--text-secondary);"></i>网站信息</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">网站名称</label>
                    <input type="text" name="site_name" value="<?php echo xssFilter($config['site_name'] ?? ''); ?>" class="form-input" placeholder="请输入网站名称">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">网站描述</label>
                    <input type="text" name="site_description" value="<?php echo xssFilter($config['site_description'] ?? ''); ?>" class="form-input" placeholder="请输入网站描述">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">网站关键词</label>
                    <input type="text" name="site_keywords" value="<?php echo xssFilter($config['site_keywords'] ?? ''); ?>" class="form-input" placeholder="请输入网站关键词，用逗号分隔">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">ICP备案号</label>
                    <input type="text" name="site_icp" value="<?php echo xssFilter($config['site_icp'] ?? ''); ?>" class="form-input" placeholder="请输入ICP备案号">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">版权信息</label>
                    <input type="text" name="site_copyright" value="<?php echo xssFilter($config['site_copyright'] ?? ''); ?>" class="form-input" placeholder="请输入版权信息">
                </div>
            </div>
        </div>

        <!-- 管理员信息 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);"><i class="fas fa-envelope mr-2" style="color: var(--text-secondary);"></i>管理员信息</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">管理员QQ</label>
                    <input type="text" name="admin_qq" value="<?php echo xssFilter($config['admin_qq'] ?? ''); ?>" class="form-input" placeholder="请输入管理员QQ">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">QQ在线时间</label>
                    <input type="hidden" name="qq_online_time" id="qq_online_time" value="<?php echo htmlspecialchars($config['qq_online_time'] ?? ''); ?>">
                    <button type="button" onclick="openTimeModal()" class="form-input text-left cursor-pointer" style="min-width:200px;" id="onlineTimeBtn">
                        <span id="onlineTimeDisplay"><?php echo !empty($config['qq_online_time']) ? htmlspecialchars($config['qq_online_time']) : '点击选择在线时间'; ?></span>
                        <i class="fas fa-clock ml-1" style="color: var(--text-secondary);"></i>
                    </button>
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">前台联系作者页面展示的QQ在线时间</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">交流群号</label>
                    <input type="text" name="qun" value="<?php echo xssFilter($config['qun'] ?? ''); ?>" class="form-input" placeholder="请输入QQ交流群号">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">管理员邮箱</label>
                    <input type="email" name="admin_email" value="<?php echo xssFilter($config['admin_email'] ?? ''); ?>" class="form-input" placeholder="请输入管理员邮箱">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">邮箱回复时间</label>
                    <input type="hidden" name="email_reply_time" id="email_reply_time" value="<?php echo htmlspecialchars($config['email_reply_time'] ?? ''); ?>">
                    <button type="button" onclick="openEmailTimeModal()" class="form-input text-left cursor-pointer" style="min-width:200px;" id="emailTimeBtn">
                        <span id="emailTimeDisplay"><?php echo !empty($config['email_reply_time']) ? htmlspecialchars($config['email_reply_time']) : '点击选择回复时间'; ?></span>
                        <i class="fas fa-clock ml-1" style="color: var(--text-secondary);"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- 网站公告 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);"><i class="fas fa-bullhorn mr-2" style="color: var(--text-secondary);"></i>网站公告</h2>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">公告内容</label>
                <textarea name="notice" rows="4" class="form-input resize-none" placeholder="请输入公告内容，留空则不显示公告弹窗"><?php echo htmlspecialchars($config['notice'] ?? ''); ?></textarea>
                <p class="text-xs mt-2" style="color: var(--text-secondary);">
                    <i class="fas fa-info-circle mr-1"></i>
                    支持换行，前台首页将以弹窗形式展示。留空则不显示公告。
                </p>
            </div>
        </div>

        <!-- 赞助收款码图片 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);"><i class="fas fa-heart mr-2" style="color: var(--text-secondary);"></i>赞助收款码图片</h2>
            <p class="text-sm mb-4" style="color: var(--text-secondary);">配置收款码图片链接，将在前台"赞助作者"页面展示，至少填写一个即会显示。</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">
                        <i class="fab fa-weixin mr-1" style="color: #07c160;"></i>微信收款码
                    </label>
                    <input type="text" name="wx_pay_qr" value="<?php echo htmlspecialchars($config['wx_pay_qr'] ?? ''); ?>" class="form-input" placeholder="请输入微信收款码图片URL">
                    <?php if (!empty($config['wx_pay_qr'])): ?>
                    <div class="mt-2">
                        <img src="<?php echo htmlspecialchars($config['wx_pay_qr']); ?>" alt="微信收款码预览" class="w-20 h-20 rounded-lg object-cover" style="border: 1px solid var(--border-color);" onerror="this.style.display='none'">
                    </div>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">
                        <i class="fab fa-qq mr-1" style="color: #12b7f5;"></i>QQ收款码
                    </label>
                    <input type="text" name="qq_pay_qr" value="<?php echo htmlspecialchars($config['qq_pay_qr'] ?? ''); ?>" class="form-input" placeholder="请输入QQ收款码图片URL">
                    <?php if (!empty($config['qq_pay_qr'])): ?>
                    <div class="mt-2">
                        <img src="<?php echo htmlspecialchars($config['qq_pay_qr']); ?>" alt="QQ收款码预览" class="w-20 h-20 rounded-lg object-cover" style="border: 1px solid var(--border-color);" onerror="this.style.display='none'">
                    </div>
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">
                        <i class="fab fa-alipay mr-1" style="color: #1677ff;"></i>支付宝收款码
                    </label>
                    <input type="text" name="alipay_pay_qr" value="<?php echo htmlspecialchars($config['alipay_pay_qr'] ?? ''); ?>" class="form-input" placeholder="请输入支付宝收款码图片URL">
                    <?php if (!empty($config['alipay_pay_qr'])): ?>
                    <div class="mt-2">
                        <img src="<?php echo htmlspecialchars($config['alipay_pay_qr']); ?>" alt="支付宝收款码预览" class="w-20 h-20 rounded-lg object-cover" style="border: 1px solid var(--border-color);" onerror="this.style.display='none'">
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 邮件设置 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);"><i class="fas fa-paper-plane mr-2" style="color: var(--text-secondary);"></i>邮件设置</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">SMTP服务器</label>
                    <input type="text" name="smtp_host" value="<?php echo xssFilter($config['smtp_host'] ?? ''); ?>" class="form-input" placeholder="smtp.qq.com">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">SMTP服务器地址，如 smtp.qq.com、smtp.163.com</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">SMTP端口</label>
                    <input type="number" name="smtp_port" value="<?php echo intval($config['smtp_port'] ?? 465); ?>" class="form-input" placeholder="465">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">SSL通常为465，TLS通常为587</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">SMTP用户名</label>
                    <input type="text" name="smtp_user" value="<?php echo xssFilter($config['smtp_user'] ?? ''); ?>" class="form-input" placeholder="your_email@qq.com">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">通常为邮箱地址</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">SMTP密码</label>
                    <input type="password" name="smtp_pass" value="<?php echo xssFilter($config['smtp_pass'] ?? ''); ?>" class="form-input" placeholder="SMTP授权码">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">SMTP授权码，非邮箱登录密码</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">发件人邮箱</label>
                    <input type="email" name="smtp_from" value="<?php echo xssFilter($config['smtp_from'] ?? ''); ?>" class="form-input" placeholder="noreply@example.com">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">发送邮件时显示的发件人邮箱</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">发件人名称</label>
                    <input type="text" name="smtp_from_name" value="<?php echo xssFilter($config['smtp_from_name'] ?? ''); ?>" class="form-input" placeholder="<?php echo xssFilter($config['site_name'] ?? 'API系统'); ?>">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">发送邮件时显示的发件人名称</p>
                </div>
            </div>
        </div>

        <!-- 网站保护 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-2" style="color: var(--text-primary);"><i class="fas fa-shield-alt mr-2" style="color: var(--text-secondary);"></i>网站保护</h2>
            <p class="text-sm mb-4" style="color: var(--text-secondary);">防止恶意刷接口、资源滥用。注意：API 接口无法通过 User-Agent 区分合法调用和恶意爬虫（两者都是代码请求），真正的防护靠频率限制 + apikey + IP 黑名单。</p>
            <div class="p-3 rounded-xl mb-5" style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.2);">
                <p class="text-xs" style="color:#f59e0b;"><i class="fas fa-lightbulb mr-1"></i><strong>防护建议：</strong>把敏感接口设为"需要 apikey"；在"调用记录"中发现恶意 IP 后手动封禁；频率限制建议设为 10~30 次/秒。</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="anti_crawler_enabled" class="w-5 h-5 rounded" style="accent-color: var(--primary);" <?php echo ($config['anti_crawler_enabled'] ?? 0) ? 'checked' : ''; ?>>
                        <div>
                            <span class="text-sm font-medium" style="color: var(--text-primary);">启用频率限制</span>
                            <p class="text-xs" style="color: var(--text-secondary);">开启后限制单 IP 请求频率，防止接口被刷</p>
                        </div>
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">频率限制（次/秒/IP）</label>
                    <input type="number" name="anti_crawler_rate" value="<?php echo intval($config['anti_crawler_rate'] ?? 30); ?>" class="form-input" placeholder="30" min="1">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">单 IP 每秒最大请求数，超出返回 429</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">单日全局调用上限（0=不限）</label>
                    <input type="number" name="anti_crawler_daily_limit" value="<?php echo intval($config['anti_crawler_daily_limit'] ?? 0); ?>" class="form-input" placeholder="0" min="0">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">全站单日总调用次数上限，超出后所有接口返回 503</p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">白名单IP（每行一个）</label>
                    <textarea name="anti_crawler_whitelist" rows="2" class="form-input resize-none font-mono text-xs" placeholder="127.0.0.1&#10;::1"><?php echo htmlspecialchars($config['anti_crawler_whitelist'] ?? ''); ?></textarea>
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">白名单内的 IP 不受频率限制和全局上限影响</p>
                </div>
            </div>
        </div>

        <!-- SEO设置 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-2" style="color: var(--text-primary);"><i class="fas fa-search-plus mr-2" style="color: var(--text-secondary);"></i>搜索引擎优化（SEO）</h2>
            <p class="text-sm mb-6" style="color: var(--text-secondary);">配置网站的搜索引擎收录、社交媒体分享和自定义代码</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">Robots 指令</label>
                    <select name="seo_robots" class="form-input">
                        <option value="index, follow" <?php echo (($config['seo_robots'] ?? '') === 'index, follow') ? 'selected' : ''; ?>>允许索引 + 允许跟踪链接（推荐）</option>
                        <option value="index, nofollow" <?php echo (($config['seo_robots'] ?? '') === 'index, nofollow') ? 'selected' : ''; ?>>允许索引 + 禁止跟踪链接</option>
                        <option value="noindex, follow" <?php echo (($config['seo_robots'] ?? '') === 'noindex, follow') ? 'selected' : ''; ?>>禁止索引 + 允许跟踪链接</option>
                        <option value="noindex, nofollow" <?php echo (($config['seo_robots'] ?? '') === 'noindex, nofollow') ? 'selected' : ''; ?>>完全禁止搜索引擎</option>
                    </select>
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">控制搜索引擎是否收录本站</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">OG 标题（社交分享标题）</label>
                    <input type="text" name="seo_og_title" value="<?php echo xssFilter($config['seo_og_title'] ?? ''); ?>" class="form-input" placeholder="留空则使用网站名称">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">在微信/FB/Twitter 分享时显示的标题</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">OG 描述（社交分享描述）</label>
                    <input type="text" name="seo_og_desc" value="<?php echo xssFilter($config['seo_og_desc'] ?? ''); ?>" class="form-input" placeholder="留空则使用网站描述">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">在微信/FB/Twitter 分享时显示的描述</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">OG 图片（社交分享封面）</label>
                    <input type="text" name="seo_og_image" value="<?php echo htmlspecialchars($config['seo_og_image'] ?? ''); ?>" class="form-input" placeholder="https://example.com/og-image.png">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">分享时显示的封面图，建议 1200x630px</p>
                    <?php if (!empty($config['seo_og_image'])): ?>
                    <img src="<?php echo htmlspecialchars($config['seo_og_image']); ?>" alt="OG封面预览" class="w-32 h-16 rounded-lg object-cover mt-2" style="border:1px solid var(--border-color);" onerror="this.style.display='none'">
                    <?php endif; ?>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">自定义 Head 代码</label>
                    <textarea name="seo_custom_head" rows="3" class="form-input resize-none font-mono text-xs" placeholder="例如：验证码、结构化数据等&#10;<meta name='baidu-site-verification' content='xxx'>&#10;<link rel='canonical' href='https://example.com'>"><?php echo htmlspecialchars($config['seo_custom_head'] ?? ''); ?></textarea>
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">直接注入到 &lt;head&gt; 中的自定义代码，如百度/Google 验证、统计代码等</p>
                </div>
            </div>
        </div>

        <!-- API设置 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);"><i class="fas fa-code mr-2" style="color: var(--text-secondary);"></i>API设置</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="api_key_required" <?php echo ($config['api_key_required'] ?? 0) ? 'checked' : ''; ?> class="w-5 h-5 rounded" style="accent-color: var(--primary);">
                        <span class="text-sm font-medium" style="color: var(--text-primary);">强制要求API Key</span>
                    </label>
                    <p class="text-xs mt-1 ml-8" style="color: var(--text-secondary);">开启后，所有API调用都需要提供有效的API Key</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">免费调用次数</label>
                    <input type="number" name="api_key_free_calls" value="<?php echo intval($config['api_key_free_calls'] ?? 100); ?>" class="form-input" placeholder="100">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">每个API Key的免费调用次数</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">速率限制</label>
                    <input type="number" name="api_rate_limit" value="<?php echo intval($config['api_rate_limit'] ?? 60); ?>" class="form-input" placeholder="60">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">每时间窗口内最大请求次数</p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">时间窗口（秒）</label>
                    <input type="number" name="api_rate_limit_window" value="<?php echo intval($config['api_rate_limit_window'] ?? 60); ?>" class="form-input" placeholder="60">
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">速率限制的时间窗口，单位秒</p>
                </div>
            </div>
        </div>

        <!-- 赞助等级设置 -->
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background: rgba(245,158,11,0.1);">
                        <i class="fas fa-crown text-lg" style="color: #f59e0b;"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold" style="color: var(--text-primary);">赞助等级设置</h3>
                        <p class="text-xs" style="color: var(--text-secondary);">自定义赞助等级名称、金额、颜色和图标</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <label class="relative inline-flex items-center cursor-pointer flex-shrink-0">
                        <input type="checkbox" name="sponsor_enabled" class="sr-only peer" <?php echo ($config['sponsor_enabled'] ?? 0) ? 'checked' : ''; ?> onchange="toggleSponsorCard(this)">
                        <div class="w-11 h-6 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-500"></div>
                        <span class="ml-2 text-sm" style="color: var(--text-secondary);">启用</span>
                    </label>
                    <button type="button" onclick="addSponsorLevel()" class="btn btn-primary text-sm py-2 px-4">
                        <i class="fas fa-plus mr-1"></i>添加等级
                    </button>
                </div>
            </div>
            <p class="text-sm mb-4" style="color: var(--text-secondary);">自定义赞助等级名称、最低金额门槛、颜色和图标。等级按金额从小到大排列。</p>
            
            <div id="sponsorLevelsList">
                <!-- JS动态渲染 -->
            </div>
            
            <!-- 等级编辑弹窗 -->
            <div id="levelEditModal" class="fixed inset-0 z-50 hidden">
                <div class="absolute inset-0 bg-black/60 backdrop-filter backdrop-blur-md" onclick="closeLevelModal()"></div>
                <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full max-w-lg mx-4 rounded-3xl overflow-hidden" style="background:var(--bg-card);border:1px solid var(--border-color);box-shadow:0 25px 60px -12px rgba(0,0,0,0.5);max-height:90vh;overflow-y:auto;">
                    <!-- 弹窗头部 -->
                    <div class="px-6 pt-5 pb-4" style="border-bottom:1px solid var(--border-color);">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold" style="color:var(--text-primary);" id="levelModalTitle">编辑等级</h3>
                            <button type="button" onclick="closeLevelModal()" class="w-8 h-8 rounded-xl flex items-center justify-center transition-all" style="color:var(--text-secondary);background:var(--hover-bg);">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </div>
                    </div>
                    <!-- 弹窗内容 -->
                    <div class="px-6 py-4 space-y-4">
                        <!-- 顶部实时预览（横幅式） -->
                        <div id="livePreviewCard" class="rounded-2xl p-4 flex items-center gap-4 transition-all" style="background:linear-gradient(135deg,#ea580c,#c2410c);box-shadow:0 4px 24px rgba(234,88,12,0.25);">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-white text-xl flex-shrink-0" style="background:rgba(255,255,255,0.2);backdrop-filter:blur(10px);">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-white font-semibold text-sm truncate" id="livePreviewName">等级名称</div>
                                <div class="text-white/60 text-xs" id="livePreviewAmount">最低 ¥0.00</div>
                            </div>
                        </div>
                        <input type="hidden" id="levelEditIndex" value="-1">
                        <div>
                            <label class="block text-xs font-medium mb-1.5 uppercase tracking-wider" style="color:var(--text-secondary);">等级名称</label>
                            <input type="text" id="levelEditName" class="form-input" placeholder="如：铜牌赞助" oninput="updateLivePreview()">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1.5 uppercase tracking-wider" style="color:var(--text-secondary);">最低赞助金额（元）</label>
                            <input type="number" id="levelEditAmount" class="form-input" placeholder="0.01" step="0.01" min="0" oninput="updateLivePreview()">
                        </div>
                        <!-- 主题色 -->
                        <div>
                            <label class="block text-xs font-medium mb-1.5 uppercase tracking-wider" style="color:var(--text-secondary);">主题色</label>
                            <div class="flex items-center gap-3 mb-2 p-2.5 rounded-xl" style="background:var(--hover-bg);border:1px solid var(--border-color);">
                                <div id="colorPreviewBtn" onclick="openColorPicker()" class="w-9 h-9 rounded-xl cursor-pointer transition-all hover:scale-105 active:scale-95 flex-shrink-0" style="background:#ea580c;box-shadow:0 3px 12px rgba(234,88,12,0.35),inset 0 1px 0 rgba(255,255,255,0.2);">
                                    <div class="w-full h-full rounded-xl flex items-center justify-center">
                                        <i class="fas fa-eyedropper text-white/80 text-[10px]"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <input type="text" id="levelEditColorText" class="w-full bg-transparent border-0 text-sm font-mono font-semibold outline-none" style="color:var(--text-primary);" placeholder="#ea580c" value="#ea580c" oninput="onColorTextInput(this.value)">
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1" id="colorPresets"></div>
                        </div>
                        <!-- 图标 -->
                        <div>
                            <label class="block text-xs font-medium mb-1.5 uppercase tracking-wider" style="color:var(--text-secondary);">图标</label>
                            <div class="flex items-center gap-3 p-2.5 rounded-xl" style="background:var(--hover-bg);border:1px solid var(--border-color);">
                                <div id="iconPreviewBox" class="w-9 h-9 rounded-xl flex items-center justify-center text-white text-base flex-shrink-0 transition-all" style="background:linear-gradient(135deg,var(--primary),#4f46e5);">
                                    <i class="fas fa-star"></i>
                                </div>
                                <div class="flex-1">
                                    <input type="text" id="levelEditIconText" class="w-full bg-transparent border-0 text-sm font-mono font-semibold outline-none" style="color:var(--text-primary);" placeholder="fas fa-star" value="fas fa-star" oninput="onIconTextInput(this.value)">
                                </div>
                            </div>
                            <div class="grid grid-cols-8 gap-1 mt-2" id="iconPresets"></div>
                            <div class="mt-2 flex items-center gap-2 p-2 rounded-lg" style="background:var(--hover-bg);border:1px dashed var(--border-color);">
                                <i class="fas fa-plus-circle text-[10px]" style="color:var(--text-secondary);"></i>
                                <input type="text" id="customIconInput" class="flex-1 bg-transparent border-0 text-xs font-mono outline-none" style="color:var(--text-primary);" placeholder="自定义图标类名" oninput="onIconTextInput(this.value)">
                                <button type="button" onclick="applyCustomIcon()" class="text-[10px] px-2 py-1 rounded-md font-medium text-white" style="background:var(--primary);">使用</button>
                            </div>
                        </div>
                    </div>
                    <!-- 底部按钮 -->
                    <div class="px-6 py-4" style="border-top:1px solid var(--border-color);">
                        <div class="flex gap-3">
                            <button type="button" onclick="closeLevelModal()" class="flex-1 py-2.5 rounded-xl text-sm font-medium transition-all" style="background:var(--hover-bg);color:var(--text-secondary);">取消</button>
                            <button type="button" onclick="saveLevelEdit()" class="flex-1 py-2.5 rounded-xl text-sm font-medium text-white transition-all" style="background:linear-gradient(135deg,var(--primary),#4f46e5);box-shadow:0 4px 12px rgba(99,102,241,0.3);">保存</button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- 颜色选择器弹窗 -->
            <div id="colorPickerModal" class="fixed inset-0 z-[60] hidden">
                <div class="absolute inset-0 bg-black/50" onclick="closeColorPicker()"></div>
                <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-full max-w-sm mx-4 rounded-3xl overflow-hidden" style="background:var(--bg-card);border:1px solid var(--border-color);box-shadow:0 25px 60px -12px rgba(0,0,0,0.5);">
                    <!-- 头部 -->
                    <div class="px-5 pt-4 pb-3 flex items-center justify-between" style="border-bottom:1px solid var(--border-color);">
                        <h3 class="text-sm font-semibold" style="color:var(--text-primary);">调色盘</h3>
                        <button type="button" onclick="closeColorPicker()" class="w-7 h-7 rounded-lg flex items-center justify-center transition-all" style="color:var(--text-secondary);background:var(--hover-bg);"><i class="fas fa-times text-xs"></i></button>
                    </div>
                    <!-- 颜色预览条 -->
                    <div class="px-5 py-3 flex items-center gap-4" style="border-bottom:1px solid var(--border-color);">
                        <div id="cpPreview" class="w-14 h-14 rounded-2xl flex-shrink-0 transition-all" style="background:#ea580c;box-shadow:0 4px 20px rgba(234,88,12,0.35),inset 0 1px 0 rgba(255,255,255,0.2);"></div>
                        <div class="flex-1">
                            <div id="cpHex" class="text-lg font-mono font-bold" style="color:var(--text-primary);">#EA580C</div>
                            <div id="cpHsl" class="text-[10px] font-mono" style="color:var(--text-secondary);">HSL(15, 90%, 50%)</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] uppercase tracking-wider font-medium" style="color:var(--text-secondary);">HEX</div>
                            <input type="text" id="cpHexInput" class="w-24 text-right bg-transparent border-0 text-sm font-mono font-semibold outline-none" style="color:var(--text-primary);" value="#EA580C" oninput="onCpHexInput(this.value)">
                        </div>
                    </div>
                    <!-- Canvas 颜色面板 -->
                    <div class="px-5 py-4">
                        <div class="flex gap-3">
                            <!-- SV 面板 -->
                            <div class="flex-1 relative">
                                <canvas id="cpCanvas" width="240" height="200" class="w-full rounded-xl cursor-crosshair" style="border:1px solid var(--border-color);display:block;"></canvas>
                                <div id="cpCursor" class="absolute w-4 h-4 rounded-full border-2 border-white pointer-events-none" style="box-shadow:0 0 0 1px rgba(0,0,0,0.3),inset 0 0 0 1px rgba(0,0,0,0.3);transform:translate(-50%,-50%);top:0;left:0;"></div>
                            </div>
                            <!-- 色相条 -->
                            <div class="relative" style="width:20px;">
                                <canvas id="cpHueBar" width="20" height="200" class="w-full rounded-lg cursor-pointer" style="display:block;"></canvas>
                                <div id="cpHueCursor" class="absolute w-6 h-2 rounded-full border-2 border-white pointer-events-none" style="box-shadow:0 0 0 1px rgba(0,0,0,0.3);left:-2px;top:0;"></div>
                            </div>
                        </div>
                    </div>
                    <!-- 快捷色块 -->
                    <div class="px-5 pb-2">
                        <span class="text-[10px] font-medium uppercase tracking-wider" style="color:var(--text-secondary);">快捷选取</span>
                    </div>
                    <div class="px-5 pb-5 flex flex-wrap gap-2" id="cpQuickColors"></div>
                    <!-- 确认按钮 -->
                    <div class="px-5 pb-5">
                        <button onclick="confirmColorPicker()" class="w-full py-2.5 rounded-xl text-sm font-medium text-white transition-all" style="background:linear-gradient(135deg,var(--primary),#4f46e5);box-shadow:0 4px 12px rgba(99,102,241,0.3);">应用此颜色</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 提交按钮 -->
        <div class="flex items-center gap-4">
            <button type="submit" class="btn btn-primary px-6 py-3">
                <i class="fas fa-save mr-2"></i> 保存设置
            </button>
            <a href="index.php" class="btn btn-secondary px-6 py-3">
                返回首页
            </a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>

<!-- 在线时间选择弹窗 -->
<div id="timeModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeTimeModal()"></div>
    <div class="absolute inset-x-4 top-1/2 max-w-md mx-auto glass-card rounded-2xl p-5 sm:p-6" style="transform: translateY(-50%); animation: modalSlideUp 0.3s ease-out forwards; max-height: 85vh; overflow-y: auto;">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base sm:text-lg font-bold" style="color: var(--text-primary);">
                <i class="fas fa-clock mr-2" style="color: var(--primary);"></i>设置在线时间
            </h3>
            <button onclick="closeTimeModal()" style="color: var(--text-secondary);">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- 快捷选项 -->
        <div class="mb-4">
            <p class="text-xs sm:text-sm font-medium mb-2" style="color: var(--text-primary);">快捷选择 <span style="color: var(--text-secondary); font-weight:normal;">（可多选）</span></p>
            <div class="flex flex-wrap gap-2" id="quickTimeOptions">
                <?php
                $quick_options = ['随时在线', '工作日在线', '周末在线', '工作日晚间', '每天晚上', '不定期上线'];
                $saved_quick = trim($config['qq_online_time'] ?? '');
                foreach ($quick_options as $opt):
                    $active = (strpos($saved_quick, $opt) !== false) ? true : false;
                ?>
                <button type="button" onclick="toggleQuickOption(this)" class="text-xs py-1.5 px-3 rounded-lg transition-colors <?php echo $active ? 'btn-primary' : 'btn-secondary'; ?>" data-value="<?php echo $opt; ?>"><?php echo $opt; ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 自定义时间段 -->
        <div class="mb-4">
            <p class="text-xs sm:text-sm font-medium mb-2" style="color: var(--text-primary);">时间段</p>
            <div class="grid grid-cols-2 gap-2 mb-2">
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">开始</label>
                    <select id="timeStart" class="form-input text-sm">
                        <option value="">不设置</option>
                        <?php for ($h = 0; $h < 24; $h++): ?>
                        <option value="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">结束</label>
                    <select id="timeEnd" class="form-input text-sm">
                        <option value="">不设置</option>
                        <?php for ($h = 0; $h < 24; $h++): ?>
                        <option value="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- 补充说明 -->
        <div class="mb-5">
            <p class="text-xs sm:text-sm font-medium mb-2" style="color: var(--text-primary);">补充说明</p>
            <input type="text" id="customTimeInput" class="form-input text-sm" placeholder="例如：周一至周五、节假日除外等">
        </div>

        <!-- 底部操作 -->
        <div class="pt-3 flex gap-2" style="border-top: 1px solid var(--border-color);">
            <button type="button" onclick="confirmTimeSetting()" class="btn btn-primary text-sm py-2 px-4 flex-1">
                <i class="fas fa-check mr-1"></i> 确定
            </button>
            <button type="button" onclick="clearTimeSetting()" class="btn btn-danger text-sm py-2 px-4">
                <i class="fas fa-trash mr-1"></i> 清空
            </button>
        </div>
    </div>
</div>

<style>
@keyframes modalSlideUp {
    from { opacity: 0; transform: translateY(-45%); }
    to { opacity: 1; transform: translateY(-50%); }
}
</style>

<script>
// ========== 赞助等级管理 ==========
var sponsorLevels = <?php echo json_encode(getSponsorLevelsFromDB(), JSON_UNESCAPED_UNICODE); ?>;

// 预设颜色盘
var colorPresets = [
    '#ef4444','#f97316','#f59e0b','#eab308','#84cc16','#22c55e','#10b981','#14b8a6',
    '#06b6d4','#0ea5e9','#3b82f6','#6366f1','#8b5cf6','#a855f7','#d946ef','#ec4899',
    '#f43f5e','#dc2626','#c2410c','#a16207','#4d7c0f','#15803d','#0f766e','#0e7490',
    '#0369a1','#1d4ed8','#4338ca','#6d28d9','#7e22ce','#a21caf','#be185d','#9f1239'
];

// 预设图标（FontAwesome 6）
var iconPresets = [
    'fas fa-star','fas fa-award','fas fa-medal','fas fa-gem','fas fa-crown','fas fa-trophy','fas fa-bolt','fas fa-fire',
    'fas fa-heart','fas fa-shield-halved','fas fa-rocket','fas fa-dragon','fas fa-feather','fas fa-sun','fas fa-moon','fas fa-cloud',
    'fas fa-snowflake','fas fa-leaf','fas fa-seedling','fas fa-tree','fas fa-mountain','fas fa-water','fas fa-wind','fas fa-globe',
    'fas fa-satellite','fas fa-anchor','fas fa-compass','fas fa-flag','fas fa-bell','fas fa-bolt-lightning','fas fa-wand-magic-sparkles','fab fa-github'
];

function renderIconPresets() {
    var container = document.getElementById('iconPresets');
    if (!container) return;
    var html = '';
    iconPresets.forEach(function(ic) {
        html += '<div onclick="pickPresetIcon(\'' + ic + '\')" data-icon="' + ic + '" class="icon-preset-item group relative flex items-center justify-center w-full aspect-square rounded-lg cursor-pointer border transition-all duration-150 hover:scale-110" style="background:var(--hover-bg);border-color:transparent;color:var(--text-secondary);">' +
            '<i class="' + ic + ' text-sm transition-all"></i>' +
        '</div>';
    });
    container.innerHTML = html;
}

function pickPresetIcon(ic) {
    document.getElementById('levelEditIconText').value = ic;
    document.getElementById('customIconInput').value = '';
    updateIconPreview(ic);
}

function applyCustomIcon() {
    var val = document.getElementById('customIconInput').value.trim();
    if (val) {
        document.getElementById('levelEditIconText').value = val;
        updateIconPreview(val);
    }
}

function renderSponsorLevels() {
    var container = document.getElementById('sponsorLevelsList');
    if (!container) return;
    if (sponsorLevels.length === 0) {
        container.innerHTML = '<p class="text-sm" style="color:var(--text-secondary);">暂无等级，点击上方按钮添加</p>';
        return;
    }
    var html = '<div class="space-y-2">';
    sponsorLevels.forEach(function(lv, idx) {
        html += '<div class="flex items-center gap-3 p-3 rounded-xl" style="background:var(--hover-bg);border:1px solid var(--border-color);">' +
            '<div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0" style="background:' + lv.color + '18;color:' + lv.color + ';"><i class="' + escHtml(lv.icon) + ' text-sm"></i></div>' +
            '<div class="flex-1 min-w-0">' +
                '<div class="text-sm font-medium" style="color:var(--text-primary);">' + escHtml(lv.name) + '</div>' +
                '<div class="text-xs" style="color:var(--text-secondary);">最低 ¥' + parseFloat(lv.min_amount).toFixed(2) + '</div>' +
            '</div>' +
            '<div class="flex items-center gap-1.5 flex-shrink-0">' +
                (idx > 0 ? '<button type="button" onclick="moveLevel(' + idx + ',-1)" class="w-7 h-7 rounded-lg flex items-center justify-center text-xs transition-all" style="color:var(--text-secondary);" title="上移"><i class="fas fa-chevron-up"></i></button>' : '<div class="w-7"></div>') +
                (idx < sponsorLevels.length - 1 ? '<button type="button" onclick="moveLevel(' + idx + ',1)" class="w-7 h-7 rounded-lg flex items-center justify-center text-xs transition-all" style="color:var(--text-secondary);" title="下移"><i class="fas fa-chevron-down"></i></button>' : '<div class="w-7"></div>') +
                '<button type="button" onclick="editLevel(' + idx + ')" class="w-7 h-7 rounded-lg flex items-center justify-center text-xs transition-all" style="color:var(--primary);" title="编辑"><i class="fas fa-pen"></i></button>' +
                '<button type="button" onclick="deleteLevel(' + idx + ')" class="w-7 h-7 rounded-lg flex items-center justify-center text-xs transition-all" style="color:#ef4444;" title="删除"><i class="fas fa-trash"></i></button>' +
            '</div>' +
        '</div>';
    });
    html += '</div>';
    container.innerHTML = html;
}

// ========== 颜色选择器 ==========
function initColorPresets() {
    var container = document.getElementById('colorPresets');
    if (!container) return;
    var html = '';
    colorPresets.forEach(function(c) {
        html += '<div onclick="pickPresetColor(\'' + c + '\')" class="w-5 h-5 rounded cursor-pointer border transition-all hover:scale-110" style="background:' + c + ';border-color:transparent;" title="' + c + '"></div>';
    });
    container.innerHTML = html;
    // 快捷颜色（选择器弹窗内）
    var qc = document.getElementById('cpQuickColors');
    if (qc) {
        var qhtml = '';
        ['#ef4444','#f97316','#f59e0b','#22c55e','#06b6d4','#3b82f6','#8b5cf6','#ec4899','#1e293b','#6b7280'].forEach(function(c) {
            qhtml += '<div onclick="setCpFromHex(\'' + c + '\')" class="w-7 h-7 rounded-lg cursor-pointer border transition-all hover:scale-110" style="background:' + c + ';border-color:transparent;"></div>';
        });
        qc.innerHTML = qhtml;
    }
}

// ========== Canvas 颜色选择器 ==========
var cpHue = 15, cpSat = 0.9, cpVal = 0.85;
var cpDragging = null; // 'sv' | 'hue' | null

function initColorPicker() {
    var canvas = document.getElementById('cpCanvas');
    var hueBar = document.getElementById('cpHueBar');
    if (!canvas || !hueBar) return;

    drawSVPanel();
    drawHueBar();
    updateCpDisplay();

    // SV面板事件
    canvas.addEventListener('mousedown', function(e) { cpDragging = 'sv'; pickSV(e); });
    canvas.addEventListener('touchstart', function(e) { e.preventDefault(); cpDragging = 'sv'; pickSV(e.touches[0]); }, {passive:false});

    // 色相条事件
    hueBar.addEventListener('mousedown', function(e) { cpDragging = 'hue'; pickHue(e); });
    hueBar.addEventListener('touchstart', function(e) { e.preventDefault(); cpDragging = 'hue'; pickHue(e.touches[0]); }, {passive:false});

    // 全局移动/释放
    document.addEventListener('mousemove', function(e) {
        if (cpDragging === 'sv') pickSV(e);
        else if (cpDragging === 'hue') pickHue(e);
    });
    document.addEventListener('touchmove', function(e) {
        if (cpDragging === 'sv') pickSV(e.touches[0]);
        else if (cpDragging === 'hue') pickHue(e.touches[0]);
    }, {passive:false});
    document.addEventListener('mouseup', function() { cpDragging = null; });
    document.addEventListener('touchend', function() { cpDragging = null; });
}

function drawSVPanel() {
    var canvas = document.getElementById('cpCanvas');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var w = canvas.width, h = canvas.height;

    // 底色：纯色相
    var rgb = hsvToRgb(cpHue, 1, 1);
    ctx.fillStyle = 'rgb(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ')';
    ctx.fillRect(0, 0, w, h);

    // 白色渐变（左→右，白→透明）
    var whiteGrad = ctx.createLinearGradient(0, 0, w, 0);
    whiteGrad.addColorStop(0, 'rgba(255,255,255,1)');
    whiteGrad.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = whiteGrad;
    ctx.fillRect(0, 0, w, h);

    // 黑色渐变（上→下，透明→黑）
    var blackGrad = ctx.createLinearGradient(0, 0, 0, h);
    blackGrad.addColorStop(0, 'rgba(0,0,0,0)');
    blackGrad.addColorStop(1, 'rgba(0,0,0,1)');
    ctx.fillStyle = blackGrad;
    ctx.fillRect(0, 0, w, h);
}

function drawHueBar() {
    var canvas = document.getElementById('cpHueBar');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var w = canvas.width, h = canvas.height;
    var grad = ctx.createLinearGradient(0, 0, 0, h);
    for (var i = 0; i <= 360; i += 30) {
        grad.addColorStop(Math.min(i / 360, 1), 'hsl(' + i + ',100%,50%)');
    }
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, w, h);
}

function pickSV(e) {
    var canvas = document.getElementById('cpCanvas');
    var rect = canvas.getBoundingClientRect();
    var x = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
    var y = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
    cpSat = x;
    cpVal = 1 - y;

    // 更新光标位置
    var cursor = document.getElementById('cpCursor');
    cursor.style.left = (x * 100) + '%';
    cursor.style.top = (y * 100) + '%';
    cursor.style.background = hsvToHex(cpHue, cpSat, cpVal);

    updateCpDisplay();
}

function pickHue(e) {
    var canvas = document.getElementById('cpHueBar');
    var rect = canvas.getBoundingClientRect();
    var y = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
    cpHue = Math.round(y * 360);

    // 更新光标
    var cursor = document.getElementById('cpHueCursor');
    cursor.style.top = (y * 100) + '%';

    drawSVPanel();
    updateCpDisplay();
    // 同步SV光标颜色
    document.getElementById('cpCursor').style.background = hsvToHex(cpHue, cpSat, cpVal);
}

function updateCpDisplay() {
    var hex = hsvToHex(cpHue, cpSat, cpVal);
    var preview = document.getElementById('cpPreview');
    if (preview) {
        preview.style.background = hex;
        preview.style.boxShadow = '0 4px 20px ' + hex + '40';
    }
    var cpHexEl = document.getElementById('cpHex');
    if (cpHexEl) cpHexEl.textContent = hex.toUpperCase();
    var cpHexInput = document.getElementById('cpHexInput');
    if (cpHexInput) cpHexInput.value = hex.toUpperCase();
    var hslText = 'HSV(' + cpHue + ', ' + Math.round(cpSat * 100) + '%, ' + Math.round(cpVal * 100) + '%)';
    var cpHsl = document.getElementById('cpHsl');
    if (cpHsl) cpHsl.textContent = hslText;
}

function openColorPicker() {
    document.getElementById('colorPickerModal').classList.remove('hidden');
    // 从当前颜色初始化
    var currentHex = document.getElementById('levelEditColorText').value || '#ea580c';
    var rgb = hexToRgb(currentHex);
    if (rgb) {
        var hsv = rgbToHsv(rgb[0], rgb[1], rgb[2]);
        cpHue = hsv[0]; cpSat = hsv[1]; cpVal = hsv[2];
    }
    setTimeout(function() {
        initColorPicker();
        // 定位光标
        var cursor = document.getElementById('cpCursor');
        cursor.style.left = (cpSat * 100) + '%';
        cursor.style.top = ((1 - cpVal) * 100) + '%';
        cursor.style.background = hsvToHex(cpHue, cpSat, cpVal);
        var hueCursor = document.getElementById('cpHueCursor');
        hueCursor.style.top = (cpHue / 360 * 100) + '%';
    }, 50);
}

function closeColorPicker(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    document.getElementById('colorPickerModal').classList.add('hidden');
}

function confirmColorPicker() {
    var hex = hsvToHex(cpHue, cpSat, cpVal);
    document.getElementById('levelEditColorText').value = hex;
    updateColorPreview(hex);
    closeColorPicker();
}

function setCpFromHex(hex) {
    if (!/^#[0-9a-fA-F]{6}$/.test(hex)) return;
    var rgb = hexToRgb(hex);
    if (!rgb) return;
    var hsv = rgbToHsv(rgb[0], rgb[1], rgb[2]);
    cpHue = hsv[0]; cpSat = hsv[1]; cpVal = hsv[2];
    drawSVPanel();
    // 定位光标
    var cursor = document.getElementById('cpCursor');
    cursor.style.left = (cpSat * 100) + '%';
    cursor.style.top = ((1 - cpVal) * 100) + '%';
    cursor.style.background = hex;
    var hueCursor = document.getElementById('cpHueCursor');
    hueCursor.style.top = (cpHue / 360 * 100) + '%';
    updateCpDisplay();
}

function onCpHexInput(val) {
    val = val.trim();
    if (!val.startsWith('#')) val = '#' + val;
    if (/^#[0-9a-fA-F]{6}$/.test(val)) setCpFromHex(val);
}

// HSV<->RGB<->HEX 转换
function hsvToRgb(h, s, v) {
    h /= 60;
    var i = Math.floor(h), f = h - i, p = v * (1 - s), q = v * (1 - s * f), t = v * (1 - s * (1 - f));
    var r, g, b;
    switch (i % 6) {
        case 0: r=v;g=t;b=p; break; case 1: r=q;g=v;b=p; break;
        case 2: r=p;g=v;b=t; break; case 3: r=p;g=q;b=v; break;
        case 4: r=t;g=p;b=v; break; case 5: r=v;g=p;b=q; break;
    }
    return [Math.round(r*255), Math.round(g*255), Math.round(b*255)];
}

function hsvToHex(h, s, v) {
    var rgb = hsvToRgb(h, s, v);
    return '#' + rgb.map(function(c) { return c.toString(16).padStart(2,'0'); }).join('');
}

function hexToRgb(hex) {
    var r = parseInt(hex.slice(1,3),16), g = parseInt(hex.slice(3,5),16), b = parseInt(hex.slice(5,7),16);
    return [r, g, b];
}

function rgbToHsv(r, g, b) {
    r/=255; g/=255; b/=255;
    var max = Math.max(r,g,b), min = Math.min(r,g,b), d = max - min, h, s = max === 0 ? 0 : d/max, v = max;
    if (max === min) h = 0;
    else {
        switch(max) {
            case r: h = (g-b)/d + (g<b?6:0); break;
            case g: h = (b-r)/d + 2; break;
            case b: h = (r-g)/d + 4; break;
        }
        h *= 60;
    }
    return [Math.round(h), s, v];
}

function pickPresetColor(hex) {
    document.getElementById('levelEditColorText').value = hex;
    updateColorPreview(hex);
}

function onColorTextInput(val) {
    if (/^#[0-9a-fA-F]{6}$/.test(val)) {
        updateColorPreview(val);
    }
    updateLivePreview();
}

function updateColorPreview(hex) {
    var btn = document.getElementById('colorPreviewBtn');
    if (btn) { btn.style.background = hex; btn.style.boxShadow = '0 2px 12px ' + hex + '40'; }
    // 更新预设高亮
    document.querySelectorAll('#colorPresets > div').forEach(function(el) {
        el.style.borderColor = el.style.background === hex ? 'var(--primary)' : 'transparent';
        el.style.transform = el.style.background === hex ? 'scale(1.15)' : '';
    });
}

// ========== 图标选择器 ==========
function onIconTextInput(val) {
    updateIconPreview(val);
    updateLivePreview();
}

function updateIconPreview(ic) {
    var box = document.getElementById('iconPreviewBox');
    if (!box) return;
    box.innerHTML = '<i class="' + escHtml(ic) + '"></i>';
    // 高亮选中的预设图标
    document.querySelectorAll('.icon-preset-item').forEach(function(el) {
        var match = el.getAttribute('data-icon') === ic;
        el.style.borderColor = match ? 'var(--primary)' : 'transparent';
        el.style.background = match ? 'var(--primary)' : 'var(--hover-bg)';
        el.style.color = match ? '#fff' : 'var(--text-secondary)';
        el.style.transform = match ? 'scale(1.1)' : '';
    });
}

// ========== 实时预览 ==========
function adjustColor(hex, amount) {
    hex = hex.replace('#', '');
    var r = Math.max(0, Math.min(255, parseInt(hex.substring(0,2), 16) + amount));
    var g = Math.max(0, Math.min(255, parseInt(hex.substring(2,4), 16) + amount));
    var b = Math.max(0, Math.min(255, parseInt(hex.substring(4,6), 16) + amount));
    return '#' + r.toString(16).padStart(2,'0') + g.toString(16).padStart(2,'0') + b.toString(16).padStart(2,'0');
}

function updateLivePreview() {
    var card = document.getElementById('livePreviewCard');
    if (!card) return;
    var name = document.getElementById('levelEditName').value || '等级名称';
    var amount = parseFloat(document.getElementById('levelEditAmount').value) || 0;
    var color = document.getElementById('levelEditColorText').value || '#ea580c';
    var icon = document.getElementById('levelEditIconText').value || 'fas fa-star';
    var darkColor = adjustColor(color, -20);
    card.style.background = 'linear-gradient(135deg,' + color + ',' + darkColor + ')';
    card.style.boxShadow = '0 4px 24px ' + color + '30';
    var nameEl = card.querySelector('#livePreviewName');
    var amountEl = card.querySelector('#livePreviewAmount');
    if (nameEl) nameEl.textContent = name;
    if (amountEl) amountEl.textContent = '最低 ¥' + amount.toFixed(2);
    var iconEl = card.querySelector('.w-12 i');
    if (iconEl) iconEl.className = icon;
}

// ========== 弹窗操作 ==========
function addSponsorLevel() {
    document.getElementById('levelModalTitle').textContent = '添加等级';
    document.getElementById('levelEditIndex').value = '-1';
    document.getElementById('levelEditName').value = '';
    document.getElementById('levelEditAmount').value = '';
    document.getElementById('levelEditColorText').value = '#6366f1';
    document.getElementById('levelEditIconText').value = 'fas fa-star';
    updateColorPreview('#6366f1');
    updateIconPreview('fas fa-star');
    document.getElementById('levelEditModal').classList.remove('hidden');
}

function editLevel(idx) {
    var lv = sponsorLevels[idx];
    document.getElementById('levelModalTitle').textContent = '编辑等级';
    document.getElementById('levelEditIndex').value = idx;
    document.getElementById('levelEditName').value = lv.name;
    document.getElementById('levelEditAmount').value = lv.min_amount;
    document.getElementById('levelEditColorText').value = lv.color;
    document.getElementById('levelEditIconText').value = lv.icon;
    updateColorPreview(lv.color);
    updateIconPreview(lv.icon);
    document.getElementById('levelEditModal').classList.remove('hidden');
}

function closeLevelModal(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    document.getElementById('levelEditModal').classList.add('hidden');
}

function saveLevelEdit() {
    var idx = parseInt(document.getElementById('levelEditIndex').value);
    var name = document.getElementById('levelEditName').value.trim();
    var amount = parseFloat(document.getElementById('levelEditAmount').value) || 0;
    var color = document.getElementById('levelEditColorText').value.trim();
    var icon = document.getElementById('levelEditIconText').value.trim();
    if (!name) { alert('请输入等级名称'); return; }
    if (!/^#[0-9a-fA-F]{6}$/.test(color)) { alert('颜色格式不正确，请输入如 #ea580c'); return; }
    var item = {name:name, min_amount:amount, color:color, icon:icon, sort_order: idx >= 0 ? sponsorLevels[idx].sort_order : sponsorLevels.length + 1};
    if (idx >= 0) { sponsorLevels[idx] = item; } else { sponsorLevels.push(item); }
    sponsorLevels.sort(function(a, b) { return a.min_amount - b.min_amount; });
    sponsorLevels.forEach(function(lv, i) { lv.sort_order = i + 1; });
    renderSponsorLevels();
    closeLevelModal();
}

function deleteLevel(idx) {
    if (!confirm('确定删除"' + sponsorLevels[idx].name + '"等级吗？')) return;
    sponsorLevels.splice(idx, 1);
    sponsorLevels.forEach(function(lv, i) { lv.sort_order = i + 1; });
    renderSponsorLevels();
}

function moveLevel(idx, dir) {
    var newIdx = idx + dir;
    if (newIdx < 0 || newIdx >= sponsorLevels.length) return;
    var temp = sponsorLevels[idx];
    sponsorLevels[idx] = sponsorLevels[newIdx];
    sponsorLevels[newIdx] = temp;
    sponsorLevels.forEach(function(lv, i) { lv.sort_order = i + 1; });
    renderSponsorLevels();
}

function escHtml(str) { var d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

// 表单提交时把等级数据注入hidden input
function injectLevelsToForm() {
    var form = document.querySelector('form');
    if (!form || sponsorLevels.length === 0) return;
    form.querySelectorAll('input[name^="sponsor_levels"]').forEach(function(el) { el.remove(); });
    sponsorLevels.forEach(function(lv, i) {
        ['name','min_amount','color','icon','sort_order'].forEach(function(key) {
            var input = document.createElement('input');
            input.type = 'hidden'; input.name = 'sponsor_levels[' + i + '][' + key + ']';
            input.value = lv[key]; form.appendChild(input);
        });
    });
}

// 页面加载初始化
initColorPresets();
renderIconPresets();
renderSponsorLevels();
document.querySelector('form')?.addEventListener('submit', function() { injectLevelsToForm(); });

function toggleSponsorCard(checkbox) {
    // 开关状态仅控制配置值，不影响界面显示
}

document.addEventListener('DOMContentLoaded', function() {
    var cb = document.querySelector('input[name="sponsor_enabled"]');
    if (cb && !cb.checked) toggleSponsorCard(cb);
});

function openTimeModal() {
    document.getElementById('timeModal').classList.remove('hidden');
}

function closeTimeModal() {
    document.getElementById('timeModal').classList.add('hidden');
}

function toggleQuickOption(btn) {
    btn.classList.toggle('btn-primary');
    btn.classList.toggle('btn-secondary');
}

function confirmTimeSetting() {
    let parts = [];

    // 收集快捷选项
    document.querySelectorAll('#quickTimeOptions .btn-primary').forEach(btn => {
        parts.push(btn.getAttribute('data-value'));
    });

    // 收集时间段
    const start = document.getElementById('timeStart').value;
    const end = document.getElementById('timeEnd').value;
    if (start && end) {
        parts.push(start + ' - ' + end);
    } else if (start) {
        parts.push(start + ' 开始');
    } else if (end) {
        parts.push(end + ' 之前');
    }

    // 收集补充说明
    const customText = document.getElementById('customTimeInput').value.trim();
    if (customText) {
        parts.push(customText);
    }

    const result = parts.join('，');
    document.getElementById('qq_online_time').value = result;
    document.getElementById('onlineTimeDisplay').textContent = result || '点击选择在线时间';
    closeTimeModal();
}

function clearTimeSetting() {
    // 取消所有快捷选项高亮
    document.querySelectorAll('#quickTimeOptions button').forEach(btn => {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-secondary');
    });
    document.getElementById('timeStart').value = '';
    document.getElementById('timeEnd').value = '';
    document.getElementById('customTimeInput').value = '';
    document.getElementById('qq_online_time').value = '';
    document.getElementById('onlineTimeDisplay').textContent = '点击选择在线时间';
    closeTimeModal();
}

// ========== 邮箱回复时间弹窗 ==========
function openEmailTimeModal() {
    document.getElementById('emailTimeModal').classList.remove('hidden');
}

function closeEmailTimeModal() {
    document.getElementById('emailTimeModal').classList.add('hidden');
}

function toggleEmailQuickOption(btn) {
    btn.classList.toggle('btn-primary');
    btn.classList.toggle('btn-secondary');
}

function confirmEmailTimeSetting() {
    let parts = [];
    document.querySelectorAll('#emailQuickOptions .btn-primary').forEach(btn => {
        parts.push(btn.getAttribute('data-value'));
    });
    const start = document.getElementById('emailTimeStart').value;
    const end = document.getElementById('emailTimeEnd').value;
    if (start && end) {
        parts.push(start + ' - ' + end);
    } else if (start) {
        parts.push(start + ' 开始');
    } else if (end) {
        parts.push(end + ' 之前');
    }
    const customText = document.getElementById('emailCustomTimeInput').value.trim();
    if (customText) {
        parts.push(customText);
    }
    const result = parts.join('，');
    document.getElementById('email_reply_time').value = result;
    document.getElementById('emailTimeDisplay').textContent = result || '点击选择回复时间';
    closeEmailTimeModal();
}

function clearEmailTimeSetting() {
    document.querySelectorAll('#emailQuickOptions button').forEach(btn => {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-secondary');
    });
    document.getElementById('emailTimeStart').value = '';
    document.getElementById('emailTimeEnd').value = '';
    document.getElementById('emailCustomTimeInput').value = '';
    document.getElementById('email_reply_time').value = '';
    document.getElementById('emailTimeDisplay').textContent = '点击选择回复时间';
    closeEmailTimeModal();
}
</script>

<!-- 邮箱回复时间选择弹窗 -->
<div id="emailTimeModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeEmailTimeModal()"></div>
    <div class="absolute inset-x-4 top-1/2 max-w-md mx-auto glass-card rounded-2xl p-5 sm:p-6" style="transform: translateY(-50%); animation: modalSlideUp 0.3s ease-out forwards; max-height: 85vh; overflow-y: auto;">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base sm:text-lg font-bold" style="color: var(--text-primary);">
                <i class="fas fa-envelope mr-2" style="color: var(--primary);"></i>设置回复时间
            </h3>
            <button onclick="closeEmailTimeModal()" style="color: var(--text-secondary);">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="mb-4">
            <p class="text-xs sm:text-sm font-medium mb-2" style="color: var(--text-primary);">快捷选择 <span style="color: var(--text-secondary); font-weight:normal;">（可多选）</span></p>
            <div class="flex flex-wrap gap-2" id="emailQuickOptions">
                <?php
                $email_quick_options = ['24小时内回复', '48小时内回复', '工作日回复', '周末回复', '仅工作日', '随时回复'];
                $saved_email = trim($config['email_reply_time'] ?? '');
                foreach ($email_quick_options as $opt):
                    $eactive = (strpos($saved_email, $opt) !== false) ? true : false;
                ?>
                <button type="button" onclick="toggleEmailQuickOption(this)" class="text-xs py-1.5 px-3 rounded-lg transition-colors <?php echo $eactive ? 'btn-primary' : 'btn-secondary'; ?>" data-value="<?php echo $opt; ?>"><?php echo $opt; ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="mb-4">
            <p class="text-xs sm:text-sm font-medium mb-2" style="color: var(--text-primary);">时间段</p>
            <div class="grid grid-cols-2 gap-2 mb-2">
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">开始</label>
                    <select id="emailTimeStart" class="form-input text-sm">
                        <option value="">不设置</option>
                        <?php for ($h = 0; $h < 24; $h++): ?>
                        <option value="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs mb-1" style="color: var(--text-secondary);">结束</label>
                    <select id="emailTimeEnd" class="form-input text-sm">
                        <option value="">不设置</option>
                        <?php for ($h = 0; $h < 24; $h++): ?>
                        <option value="<?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00"><?php echo str_pad($h, 2, '0', STR_PAD_LEFT); ?>:00</option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="mb-5">
            <p class="text-xs sm:text-sm font-medium mb-2" style="color: var(--text-primary);">补充说明</p>
            <input type="text" id="emailCustomTimeInput" class="form-input text-sm" placeholder="例如：节假日延迟回复等">
        </div>
        <div class="pt-3 flex gap-2" style="border-top: 1px solid var(--border-color);">
            <button type="button" onclick="confirmEmailTimeSetting()" class="btn btn-primary text-sm py-2 px-4 flex-1">
                <i class="fas fa-check mr-1"></i> 确定
            </button>
            <button type="button" onclick="clearEmailTimeSetting()" class="btn btn-danger text-sm py-2 px-4">
                <i class="fas fa-trash mr-1"></i> 清空
            </button>
        </div>
    </div>
</div>
