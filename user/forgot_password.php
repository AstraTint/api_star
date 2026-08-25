<?php
session_start();
require_once '../function.php';

// 如果已登录，跳转到首页
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// 如果请求重新开始，清除所有重置相关session
if (isset($_GET['restart'])) {
    unset($_SESSION['reset_code'], $_SESSION['reset_code_expire'], $_SESSION['reset_qq'], $_SESSION['reset_user_id'], $_SESSION['reset_verified'], $_SESSION['reset_code_sent']);
    header('Location: forgot_password.php');
    exit;
}

$error = '';
$success = '';
$step = 1; // 1=输入QQ号, 2=验证邮箱, 3=重置密码

// 处理发送邮箱验证码（AJAX）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_code'])) {
    if (ob_get_level()) ob_end_clean();
    ob_start();

    $response = ['success' => false, 'message' => '未知错误'];

    try {
        $qq = trim($_POST['qq'] ?? '');
        $captcha_input = trim($_POST['captcha'] ?? '');

        // 验证图形验证码
        if (!validateCaptcha($captcha_input)) {
            $response['message'] = '图形验证码错误';
        } elseif (empty($qq)) {
            $response['message'] = '请输入QQ号';
        } else {
            // 查询用户
            $stmt = mysqli_prepare($conn, "SELECT id, qq, email, nickname FROM user WHERE qq = ?");
            mysqli_stmt_bind_param($stmt, "s", $qq);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) === 0) {
                $response['message'] = '该QQ号未注册';
            } else {
                $user = mysqli_fetch_assoc($result);
                $email = $user['email'] ?? '';

                if (empty($email)) {
                    $response['message'] = '该账号未绑定邮箱，无法通过邮箱找回密码';
                } else {
                    // 生成6位数字验证码
                    $code = mt_rand(100000, 999999);

                    // 保存验证码到Session（5分钟有效）
                    $_SESSION['reset_code'] = $code;
                    $_SESSION['reset_code_expire'] = time() + 300;
                    $_SESSION['reset_qq'] = $qq;
                    $_SESSION['reset_user_id'] = $user['id'];

                    // 发送邮件
                    $siteName = htmlspecialchars($config['site_name'] ?? 'API系统');
                    $subject = '【' . $siteName . '】密码重置验证码';
                    $message = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="dark">
<meta name="supported-color-schemes" content="dark">
<title>密码重置验证码</title>
</head>
<body style="margin:0;padding:0;background:#0f172a;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica Neue,Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#0f172a;padding:40px 20px;">
<tr><td align="center">
<table width="480" cellpadding="0" cellspacing="0" style="background:#1e293b;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.3);">
<tr><td style="background:linear-gradient(135deg,#f59e0b 0%,#ef4444 100%);padding:40px 32px 32px;text-align:center;">
<div style="width:56px;height:56px;background:rgba(255,255,255,0.2);border-radius:14px;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;">
<span style="color:#fff;font-size:28px;">🔑</span>
</div>
<h1 style="margin:0;color:#fff;font-size:22px;font-weight:600;letter-spacing:0.5px;">' . $siteName . '</h1>
<p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">密码重置验证码</p>
</td></tr>
<tr><td style="padding:36px 32px 28px;">
<p style="margin:0 0 20px;color:#cbd5e1;font-size:15px;line-height:1.7;">您好，您正在重置 <strong style="color:#f59e0b;">' . $siteName . '</strong> 的登录密码。您的验证码如下：</p>
<div style="background:linear-gradient(135deg,rgba(245,158,11,0.1),rgba(239,68,68,0.1));border-radius:12px;padding:24px;text-align:center;margin:0 0 24px;border:1px solid rgba(245,158,11,0.2);">
<p style="margin:0 0 8px;color:#94a3b8;font-size:13px;letter-spacing:1px;">验证码</p>
<div style="font-size:36px;font-weight:700;color:#f59e0b;letter-spacing:8px;font-family:SF Mono,Monaco,Inconsolata,Fira Code,monospace;">' . $code . '</div>
</div>
<div style="background:rgba(239,68,68,0.08);border-radius:10px;padding:16px 20px;border-left:4px solid rgba(239,68,68,0.4);margin:0 0 20px;">
<p style="margin:0;color:#fca5a5;font-size:13px;line-height:1.6;"><strong>⚠️ 安全提醒：</strong>如果您没有进行密码重置操作，请忽略此邮件，您的密码不会被更改。</p>
</div>
<div style="background:rgba(245,158,11,0.08);border-radius:10px;padding:16px 20px;border-left:4px solid rgba(245,158,11,0.4);margin:0 0 20px;">
<p style="margin:0;color:#fcd34d;font-size:13px;line-height:1.6;"><strong>⏰ 有效期：</strong>验证码将在 <strong>5 分钟</strong>后失效，请尽快完成重置。</p>
</div>
<p style="margin:0;color:#64748b;font-size:13px;line-height:1.7;">如有疑问，请联系管理员。</p>
</td></tr>
<tr><td style="padding:20px 32px 28px;text-align:center;border-top:1px solid rgba(255,255,255,0.08);">
<p style="margin:0 0 6px;color:#64748b;font-size:12px;">此邮件由 ' . $siteName . ' 系统自动发送，请勿回复</p>
<p style="margin:0;color:#475569;font-size:11px;">© ' . date('Y') . ' ' . $siteName . '</p>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>';

                    $mail_result = sendEmail($email, $subject, $message);
                    if ($mail_result['success']) {
                        $response['success'] = true;
                        $response['message'] = '验证码已发送到 ' . substr($email, 0, 3) . '****' . substr($email, -6) . '，请查收';
                        // 标记已发送，跳转到步骤2
                        $_SESSION['reset_code_sent'] = true;
                    } else {
                        $response['message'] = '邮件发送失败: ' . $mail_result['message'];
                    }
                }
            }
            mysqli_stmt_close($stmt);
        }
    } catch (Exception $e) {
        $response['message'] = '系统错误: ' . $e->getMessage();
        error_log('找回密码验证码异常: ' . $e->getMessage());
    }

    // 刷新图形验证码
    $new_captcha = generateCaptcha(4);
    $_SESSION['captcha'] = $new_captcha;
    $response['new_captcha'] = $new_captcha;

    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// 在AJAX处理之后、正常渲染之前生成验证码（避免AJAX请求时覆盖session）
if (!isset($_SESSION['captcha'])) {
    $_SESSION['captcha'] = generateCaptcha(4);
}
$captcha = $_SESSION['captcha'];

// 处理验证邮箱验证码
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_code'])) {
    $code = trim($_POST['code'] ?? '');
    $qq = trim($_POST['qq'] ?? '');

    if (empty($code)) {
        $error = '请输入验证码';
    } elseif (!isset($_SESSION['reset_code']) || !isset($_SESSION['reset_code_expire'])) {
        $error = '验证码已过期，请重新发送';
        unset($_SESSION['reset_code_sent']);
    } elseif (time() > $_SESSION['reset_code_expire']) {
        $error = '验证码已过期，请重新发送';
        unset($_SESSION['reset_code'], $_SESSION['reset_code_expire'], $_SESSION['reset_code_sent']);
    } elseif ($code != $_SESSION['reset_code']) {
        $error = '验证码错误';
    } elseif ($qq != ($_SESSION['reset_qq'] ?? '')) {
        $error = 'QQ号不匹配';
    } else {
        // 验证通过，进入重置密码步骤
        $step = 3;
        $_SESSION['reset_verified'] = true;
    }
}

// 处理重置密码
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (!isset($_SESSION['reset_verified']) || !$_SESSION['reset_verified']) {
        $error = '请先完成邮箱验证';
        $step = 1;
    } elseif (empty($new_password)) {
        $error = '请输入新密码';
    } elseif (strlen($new_password) < 6) {
        $error = '密码长度不能少于6位';
    } elseif ($new_password !== $confirm_password) {
        $error = '两次输入的密码不一致';
    } else {
        $user_id = intval($_SESSION['reset_user_id'] ?? 0);
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $hashed, $user_id);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            // 清除session
            unset($_SESSION['reset_code'], $_SESSION['reset_code_expire'], $_SESSION['reset_qq'], $_SESSION['reset_user_id'], $_SESSION['reset_verified'], $_SESSION['reset_code_sent'], $_SESSION['email_code'], $_SESSION['email_code_expire'], $_SESSION['email_for_register']);
            $success = '密码重置成功，请使用新密码登录';
            $step = 0; // 显示成功
        } else {
            $error = '重置失败，请稍后重试';
        }
        mysqli_stmt_close($stmt);
    }
}

// 如果已发送验证码，进入步骤2
if ($step === 1 && isset($_SESSION['reset_code_sent']) && $_SESSION['reset_code_sent']) {
    $step = 2;
}

// 如果已验证通过，直接跳到步骤3
if ($step !== 3 && isset($_SESSION['reset_verified']) && $_SESSION['reset_verified']) {
    $step = 3;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>忘记密码 - <?php echo htmlspecialchars($config['site_name']); ?></title>
    <script src="https://cdn.jsdelivr.net/npm/tailwindcss-cdn@3.4.10/tailwindcss.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: { colors: { primary: { DEFAULT: '#3b82f6', light: '#818cf8', dark: '#2563eb' } } } }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        :root {
            --bg-primary: #ffffff; --bg-secondary: #f8fafc; --bg-card: rgba(255,255,255,0.7);
            --text-primary: #0f172a; --text-secondary: #64748b; --border-color: rgba(226,232,240,0.8);
            --primary: #3b82f6; --primary-light: rgba(59,130,246,0.1);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.05); --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08);
            --hover-bg: rgba(59,130,246,0.06); --glass-border: rgba(255,255,255,0.5);
            --input-bg: rgba(255,255,255,0.8); --input-border: rgba(226,232,240,0.8);
            --input-focus-border: #3b82f6; --input-focus-ring: rgba(59,130,246,0.15);
            --error-bg: rgba(239,68,68,0.08); --error-border: rgba(239,68,68,0.2); --error-text: #ef4444;
            --page-bg-from: #f8fafc; --page-bg-to: #eef2ff; --captcha-bg: rgba(241,245,249,0.8);
            --success-bg: rgba(16,185,129,0.08); --success-border: rgba(16,185,129,0.2); --success-text: #10b981;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg-primary: #0f172a; --bg-secondary: #1e293b; --bg-card: rgba(30,41,59,0.6);
                --text-primary: #f1f5f9; --text-secondary: #94a3b8; --border-color: rgba(255,255,255,0.08);
                --primary: #818cf8; --primary-light: rgba(129,140,248,0.15);
                --shadow: 0 4px 6px -1px rgba(0,0,0,0.3); --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.4);
                --hover-bg: rgba(129,140,248,0.08); --glass-border: rgba(255,255,255,0.08);
                --input-bg: rgba(15,23,42,0.6); --input-border: rgba(255,255,255,0.1);
                --input-focus-border: #818cf8; --input-focus-ring: rgba(129,140,248,0.2);
                --error-bg: rgba(239,68,68,0.1); --error-border: rgba(239,68,68,0.2); --error-text: #f87171;
                --page-bg-from: #0f172a; --page-bg-to: #1e1b4b; --captcha-bg: rgba(30,41,59,0.6);
                --success-bg: rgba(16,185,129,0.1); --success-border: rgba(16,185,129,0.2); --success-text: #34d399;
            }
        }
        html.dark {
            --bg-primary: #0f172a; --bg-secondary: #1e293b; --bg-card: rgba(30,41,59,0.6);
            --text-primary: #f1f5f9; --text-secondary: #94a3b8; --border-color: rgba(255,255,255,0.08);
            --primary: #818cf8; --primary-light: rgba(129,140,248,0.15);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.3); --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.4);
            --hover-bg: rgba(129,140,248,0.08); --glass-border: rgba(255,255,255,0.08);
            --input-bg: rgba(15,23,42,0.6); --input-border: rgba(255,255,255,0.1);
            --input-focus-border: #818cf8; --input-focus-ring: rgba(129,140,248,0.2);
            --error-bg: rgba(239,68,68,0.1); --error-border: rgba(239,68,68,0.2); --error-text: #f87171;
            --page-bg-from: #0f172a; --page-bg-to: #1e1b4b; --captcha-bg: rgba(30,41,59,0.6);
            --success-bg: rgba(16,185,129,0.1); --success-border: rgba(16,185,129,0.2); --success-text: #34d399;
        }
        html.light {
            --bg-primary: #ffffff; --bg-secondary: #f8fafc; --bg-card: rgba(255,255,255,0.7);
            --text-primary: #0f172a; --text-secondary: #64748b; --border-color: rgba(226,232,240,0.8);
            --primary: #3b82f6; --primary-light: rgba(59,130,246,0.1);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.05); --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08);
            --hover-bg: rgba(59,130,246,0.06); --glass-border: rgba(255,255,255,0.5);
            --input-bg: rgba(255,255,255,0.8); --input-border: rgba(226,232,240,0.8);
            --input-focus-border: #3b82f6; --input-focus-ring: rgba(59,130,246,0.15);
            --error-bg: rgba(239,68,68,0.08); --error-border: rgba(239,68,68,0.2); --error-text: #ef4444;
            --page-bg-from: #f8fafc; --page-bg-to: #eef2ff; --captcha-bg: rgba(241,245,249,0.8);
            --success-bg: rgba(16,185,129,0.08); --success-border: rgba(16,185,129,0.15); --success-text: #10b981;
        }
        * { transition: background-color 0.3s ease, border-color 0.3s ease, color 0.2s ease; }
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; min-height: 100vh; background: linear-gradient(135deg, var(--page-bg-from), var(--page-bg-to)); color: var(--text-primary); }
        .glass-card { background: var(--bg-card); backdrop-filter: blur(16px); border: 1px solid var(--glass-border); box-shadow: var(--shadow-lg), 0 0 0 1px var(--border-color); }
        .form-input { width: 100%; padding: 10px 14px 10px 42px; border-radius: 10px; border: 1px solid var(--input-border); background: var(--input-bg); color: var(--text-primary); font-size: 14px; outline: none; }
        .form-input::placeholder { color: var(--text-secondary); opacity: 0.6; }
        .form-input:focus { border-color: var(--input-focus-border); box-shadow: 0 0 0 3px var(--input-focus-ring); }
        .form-input-noicon { padding-left: 14px; }
        .form-label { display: block; font-size: 13px; font-weight: 500; color: var(--text-secondary); margin-bottom: 6px; }
        .btn-primary { width: 100%; padding: 12px; border-radius: 10px; border: none; background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; font-weight: 600; font-size: 15px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-primary:hover { opacity: 0.92; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(59,130,246,0.35); }
        .btn-primary:active { transform: translateY(0); }
        .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; transform: none !important; }
        .btn-secondary { width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-primary); font-weight: 600; font-size: 15px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-secondary:hover { background: var(--hover-bg); }
        .captcha-container { background: var(--captcha-bg); border: 1px solid var(--input-border); border-radius: 10px; padding: 6px 8px; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; justify-content: center; min-width: 90px; height: 44px; user-select: none; }
        .captcha-container:hover { border-color: var(--primary); }
        .captcha-container img { border-radius: 6px; display: block; }
        .msg-box { border-radius: 10px; padding: 12px 16px; display: flex; align-items: center; gap: 10px; font-size: 14px; }
        .msg-error { background: var(--error-bg); border: 1px solid var(--error-border); color: var(--error-text); }
        .msg-success { background: var(--success-bg); border: 1px solid var(--success-border); color: var(--success-text); }
        .theme-toggle { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: var(--text-secondary); background: transparent; border: 1px solid var(--border-color); position: absolute; top: 16px; right: 16px; }
        .theme-toggle:hover { background: var(--hover-bg); color: var(--primary); }
        .step-indicator { display: flex; align-items: center; justify-content: center; gap: 0; margin-bottom: 28px; }
        .step-dot { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; border: 2px solid var(--border-color); color: var(--text-secondary); background: var(--bg-primary); position: relative; z-index: 1; }
        .step-dot.active { border-color: var(--primary); color: var(--primary); background: var(--primary-light); }
        .step-dot.done { border-color: var(--primary); background: var(--primary); color: white; }
        .step-line { width: 48px; height: 2px; background: var(--border-color); }
        .step-line.done { background: var(--primary); }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
        .login-card-wrapper { position: relative; }
        .login-card-wrapper::before { content: ''; position: absolute; top: -1px; left: 15%; right: 15%; height: 1px; background: linear-gradient(90deg, transparent, #f59e0b, #ef4444, transparent); opacity: 0.5; z-index: 1; }
        @keyframes orbFloat { 0%, 100% { transform: translate(0, 0); } 33% { transform: translate(25px, -20px); } 66% { transform: translate(-20px, 15px); } }
    </style>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('admin-theme');
            const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && systemDark)) document.documentElement.classList.add('dark');
            else if (savedTheme === 'light') document.documentElement.classList.add('light');
        })();
        function toggleTheme() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) { html.classList.remove('dark'); html.classList.add('light'); localStorage.setItem('admin-theme', 'light'); }
            else { html.classList.remove('light'); html.classList.add('dark'); localStorage.setItem('admin-theme', 'dark'); }
        }
    </script>
</head>
<body>
    <button onclick="toggleTheme()" class="theme-toggle" title="切换主题"><i class="fas fa-sun"></i></button>

    <div style="position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none;">
        <div style="position:absolute;width:350px;height:350px;background:rgba(245,158,11,0.06);border-radius:50%;filter:blur(80px);top:-10%;right:-5%;animation:orbFloat 18s ease-in-out infinite;"></div>
        <div style="position:absolute;width:280px;height:280px;background:rgba(239,68,68,0.05);border-radius:50%;filter:blur(80px);bottom:-8%;left:-5%;animation:orbFloat 22s ease-in-out infinite reverse;"></div>
        <div style="position:absolute;width:200px;height:200px;background:rgba(59,130,246,0.04);border-radius:50%;filter:blur(60px);top:45%;left:15%;animation:orbFloat 15s ease-in-out infinite;animation-delay:-5s;"></div>
    </div>

    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="w-full max-w-md animate-fade-in">
            <div class="login-card-wrapper">
            <div class="glass-card rounded-2xl p-8">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4" style="background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%); box-shadow: 0 8px 24px rgba(245,158,11,0.3);">
                        <i class="fas fa-key text-white text-2xl"></i>
                    </div>
                    <h1 class="text-2xl font-bold" style="color: var(--text-primary);">忘记密码</h1>
                    <p class="mt-2 text-sm" style="color: var(--text-secondary);">通过邮箱验证码重置密码</p>
                </div>

                <div class="step-indicator">
                    <div class="step-dot <?php echo $step >= 1 ? ($step > 1 ? 'done' : 'active') : ''; ?>">
                        <?php if ($step > 1): ?><i class="fas fa-check" style="font-size:12px"></i><?php else: ?>1<?php endif; ?>
                    </div>
                    <div class="step-line <?php echo $step > 1 ? 'done' : ''; ?>"></div>
                    <div class="step-dot <?php echo $step >= 2 ? ($step > 2 ? 'done' : 'active') : ''; ?>">
                        <?php if ($step > 2): ?><i class="fas fa-check" style="font-size:12px"></i><?php else: ?>2<?php endif; ?>
                    </div>
                    <div class="step-line <?php echo $step > 2 ? 'done' : ''; ?>"></div>
                    <div class="step-dot <?php echo $step >= 3 ? 'active' : ''; ?>">3</div>
                </div>

                <?php if ($error): ?>
                <div class="msg-box msg-error mb-5">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
                <?php endif; ?>

                <?php if ($success): ?>
                <div class="msg-box msg-success mb-5">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $success; ?></span>
                </div>
                <?php endif; ?>

                <?php if ($step === 0): ?>
                <div class="text-center py-4">
                    <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4" style="background: rgba(16,185,129,0.1);">
                        <i class="fas fa-check text-2xl" style="color: #10b981;"></i>
                    </div>
                    <p class="text-lg font-semibold mb-6" style="color: var(--text-primary);">密码重置成功</p>
                    <a href="login.php" class="btn-primary" style="display:inline-flex;text-decoration:none;">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>返回登录</span>
                    </a>
                </div>

                <?php elseif ($step === 1): ?>
                <form id="step1Form" class="space-y-5">
                    <?php echo csrfField(); ?>
                    <div>
                        <label class="form-label">QQ号</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="text" id="qqInput" name="qq" placeholder="请输入注册时的QQ号" class="form-input" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">图形验证码</label>
                        <div class="flex items-center gap-3">
                            <div class="relative flex-1">
                                <i class="fas fa-shield-halved absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                                <input type="text" id="captchaInput" name="captcha" placeholder="请输入验证码" class="form-input" required maxlength="4" autocomplete="off">
                            </div>
                            <div class="captcha-container" onclick="refreshCaptcha()" title="点击刷新验证码">
                                <img src="../captcha.php?<?php echo time(); ?>" alt="验证码" id="captcha_img">
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs" style="color: var(--text-secondary); opacity: 0.6;">点击图片刷新验证码</p>
                    </div>
                    <button type="button" id="sendCodeBtn" onclick="sendVerifyCode()" class="btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        <span>发送验证码</span>
                    </button>
                </form>

                <?php elseif ($step === 2): ?>
                <form method="post" class="space-y-5">
                    <input type="hidden" name="verify_code" value="1">
                    <div class="rounded-xl p-4 mb-2" style="background: var(--primary-light);">
                        <div class="flex items-center gap-2 text-sm" style="color: var(--text-secondary);">
                            <i class="fas fa-info-circle" style="color: var(--primary);"></i>
                            <span>验证码已发送至您的注册邮箱，请查收</span>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">邮箱验证码</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="text" name="code" placeholder="请输入6位邮箱验证码" class="form-input" required maxlength="6" autocomplete="off">
                        </div>
                        <input type="hidden" name="qq" value="<?php echo htmlspecialchars($_SESSION['reset_qq'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-check"></i>
                        <span>验证</span>
                    </button>
                    <div class="flex gap-3">
                        <button type="button" onclick="location.href='forgot_password.php?restart=1'" class="btn-secondary flex-1">
                            <i class="fas fa-redo"></i>
                            <span>重新发送</span>
                        </button>
                    </div>
                </form>

                <?php elseif ($step === 3): ?>
                <form method="post" class="space-y-5">
                    <input type="hidden" name="reset_password" value="1">
                    <div class="rounded-xl p-4 mb-2" style="background: var(--primary-light);">
                        <div class="flex items-center gap-2 text-sm" style="color: var(--text-secondary);">
                            <i class="fas fa-check-circle" style="color: #10b981;"></i>
                            <span>邮箱验证通过，请设置新密码</span>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">新密码 <span style="color: var(--error-text);">*</span></label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="password" name="new_password" placeholder="请输入新密码（至少6位）" class="form-input" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">确认密码 <span style="color: var(--error-text);">*</span></label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="password" name="confirm_password" placeholder="请再次输入新密码" class="form-input" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i>
                        <span>重置密码</span>
                    </button>
                </form>
                <?php endif; ?>

                <div class="mt-6 text-center space-y-2">
                    <a href="login.php" class="text-sm font-medium hover:underline inline-flex items-center gap-1" style="color: var(--primary);">
                        <i class="fas fa-arrow-left text-xs"></i> 返回登录
                    </a>
                </div>
            </div>
            </div>

            <p class="text-center text-xs mt-6" style="color: var(--text-secondary); opacity: 0.5;">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($config['site_name']); ?>. All rights reserved.
            </p>
        </div>
    </div>

    <script>
    function refreshCaptcha() {
        var img = document.getElementById('captcha_img');
        img.src = '../captcha.php?' + Date.now();
    }

    function sendVerifyCode() {
        var btn = document.getElementById('sendCodeBtn');
        var qq = document.getElementById('qqInput').value.trim();
        var captcha = document.getElementById('captchaInput').value.trim();

        if (!qq) { alert('请输入QQ号'); return; }
        if (!captcha) { alert('请输入图形验证码'); return; }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i><span>发送中...</span>';

        var formData = new FormData();
        formData.append('send_code', '1');
        formData.append('qq', qq);
        formData.append('captcha', captcha);

        fetch('forgot_password.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // 跳转到步骤2
                    window.location.href = 'forgot_password.php';
                } else {
                    alert(data.message);
                    refreshCaptcha();
                    document.getElementById('captchaInput').value = '';
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-paper-plane"></i><span>发送验证码</span>';
                }
            })
            .catch(err => {
                alert('请求失败，请稍后重试');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i><span>发送验证码</span>';
            });
    }
    </script>
</body>
</html>