<?php
session_start();
require_once '../function.php';

// 关闭错误显示，输出到日志
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// 如果已登录，跳转到首页
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

// 处理发送验证码（AJAX请求，返回JSON）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_code'])) {
    // 清除之前的输出缓冲
    if (ob_get_level()) {
        ob_end_clean();
    }
    ob_start();

    $response = ['success' => false, 'message' => '未知错误'];

    try {
        $email = trim($_POST['email'] ?? '');
        $captcha = trim($_POST['captcha'] ?? '');

        // 验证图形验证码
        if (!validateCaptcha($captcha)) {
            $response['message'] = '图形验证码错误';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = '请输入有效的邮箱地址';
        } else {
            // 检查邮箱是否已被注册
            $check_sql = "SELECT id FROM user WHERE email = ?";
            $stmt = mysqli_prepare($conn, $check_sql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) > 0) {
                    $response['message'] = '该邮箱已被注册';
                } else {
                    // 生成6位数字验证码
                    $code = mt_rand(100000, 999999);

                    // 保存验证码到Session（5分钟有效）
                    $_SESSION['email_code'] = $code;
                    $_SESSION['email_code_expire'] = time() + 300;
                    $_SESSION['email_for_register'] = $email;

                    // 发送邮件
                    $subject = '【' . $config['site_name'] . '】注册验证码';
                    $siteName = htmlspecialchars($config['site_name'] ?? 'API系统');
                    $adminQQ = htmlspecialchars($config['admin_qq'] ?? $config['qq'] ?? '');
                    $message = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="dark">
<meta name="supported-color-schemes" content="dark">
<title>注册验证码</title>
</head>
<body style="margin:0;padding:0;background:#0f172a;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica Neue,Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#0f172a;padding:40px 20px;">
<tr><td align="center">
<table width="480" cellpadding="0" cellspacing="0" style="background:#1e293b;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.3);">
<tr><td style="background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);padding:40px 32px 32px;text-align:center;">
<div style="width:56px;height:56px;background:rgba(255,255,255,0.2);border-radius:14px;margin:0 auto 16px;display:flex;align-items:center;justify-content:center;">
<span style="color:#fff;font-size:28px;">🔐</span>
</div>
<h1 style="margin:0;color:#fff;font-size:22px;font-weight:600;letter-spacing:0.5px;">' . $siteName . '</h1>
<p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">注册验证码</p>
</td></tr>
<tr><td style="padding:36px 32px 28px;">
<p style="margin:0 0 20px;color:#cbd5e1;font-size:15px;line-height:1.7;">您好，感谢您注册 <strong style="color:#667eea;">' . $siteName . '</strong>。您的验证码如下：</p>
<div style="background:linear-gradient(135deg,rgba(102,126,234,0.1),rgba(118,75,162,0.1));border-radius:12px;padding:24px;text-align:center;margin:0 0 24px;border:1px solid rgba(102,126,234,0.2);">
<p style="margin:0 0 8px;color:#94a3b8;font-size:13px;letter-spacing:1px;">验证码</p>
<div style="font-size:36px;font-weight:700;color:#667eea;letter-spacing:8px;font-family:SF Mono,Monaco,Inconsolata,Fira Code,monospace;">' . $code . '</div>
</div>
<div style="background:rgba(245,158,11,0.08);border-radius:10px;padding:16px 20px;border-left:4px solid rgba(245,158,11,0.4);margin:0 0 20px;">
<p style="margin:0;color:#fcd34d;font-size:13px;line-height:1.6;"><strong>⏰ 有效期：</strong>验证码将在 <strong>5 分钟</strong>后失效，请尽快完成注册。</p>
</div>
<p style="margin:0 0 16px;color:#64748b;font-size:13px;line-height:1.7;">如果您没有进行注册操作，请忽略此邮件。如有疑问，' . ($adminQQ ? '请联系管理员 QQ：<strong style="color:#667eea;">' . $adminQQ . '</strong>' : '请联系管理员') . '。</p>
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

                    $result = sendEmail($email, $subject, $message);
                    if ($result['success']) {
                        $response['success'] = true;
                        $response['message'] = '验证码已发送到您的邮箱，请查收';
                    } else {
                        $response['message'] = '邮件发送失败: ' . $result['message'];
                    }
                }
                mysqli_stmt_close($stmt);
            } else {
                $response['message'] = '数据库查询失败';
            }
        }
    } catch (Exception $e) {
        $response['message'] = '系统错误: ' . $e->getMessage();
        error_log('注册验证码异常: ' . $e->getMessage());
    }

    // 生成新的图形验证码（无论成功失败都刷新）
    $new_captcha = generateCaptcha(4);
    $_SESSION['captcha'] = $new_captcha;
    $response['new_captcha'] = $new_captcha;

    // 清除所有输出缓冲
    ob_end_clean();

    // 返回JSON
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// 处理注册提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    // CSRF验证
    if (!validateCsrfToken()) {
        $error = '请求验证失败，请刷新页面重试';
    } else {
        $qq = trim($_POST['qq'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $nickname = trim($_POST['nickname'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');
        $email_code = trim($_POST['email_code'] ?? '');

        // 验证
        if (empty($qq) || empty($email) || empty($nickname) || empty($password) || empty($confirm_password) || empty($email_code)) {
            $error = '请填写所有必填项';
        } elseif (!preg_match('/^[1-9]\d{4,10}$/', $qq)) {
            $error = '请输入有效的QQ号';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = '请输入有效的邮箱地址';
        } elseif (strlen($nickname) < 2 || strlen($nickname) > 20) {
            $error = '昵称长度应在2-20个字符之间';
        } elseif (strlen($password) < 6) {
            $error = '密码长度至少6位';
        } elseif ($password !== $confirm_password) {
            $error = '两次输入的密码不一致';
        } elseif (empty($_SESSION['email_code']) || empty($_SESSION['email_for_register'])) {
            $error = '请先获取邮箱验证码';
        } elseif ($_SESSION['email_for_register'] !== $email) {
            $error = '验证码与邮箱不匹配，请重新获取';
        } elseif (time() > ($_SESSION['email_code_expire'] ?? 0)) {
            $error = '验证码已过期，请重新获取';
        } elseif ($email_code != $_SESSION['email_code']) {
            $error = '邮箱验证码错误';
        } else {
            // 检查QQ是否已被注册
            $stmt = mysqli_prepare($conn, "SELECT id FROM user WHERE qq = ?");
            mysqli_stmt_bind_param($stmt, "s", $qq);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                $error = '该QQ号已被注册';
            } else {
                // 创建用户
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $register_ip = getClientIp();

                $stmt = mysqli_prepare($conn, "INSERT INTO user (qq, email, nickname, password, last_login_ip) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt) {
                    $error = '数据库错误: ' . mysqli_error($conn);
                    error_log('注册PREPARE失败: ' . mysqli_error($conn));
                } else {
                    mysqli_stmt_bind_param($stmt, "sssss", $qq, $email, $nickname, $hashed_password, $register_ip);
                    $result = mysqli_stmt_execute($stmt);
                    if (!$result) {
                        $error = '注册失败: ' . mysqli_stmt_error($stmt);
                        error_log('用户注册INSERT失败: ' . mysqli_stmt_error($stmt));
                        mysqli_stmt_close($stmt);
                    } else {
                    $user_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);
                    error_log("用户注册成功: id=$user_id, qq=$qq, email=$email");

                    // 自动生成API Key
                    $rand = uniqid() . mt_rand(10000000, 99999999);
                    $api_key = strtolower(md5($qq . '|' . $rand));

                    $stmt = mysqli_prepare($conn, "INSERT INTO api_key (api_key, qq, user_id, status) VALUES (?, ?, ?, 1)");
                    mysqli_stmt_bind_param($stmt, "ssi", $api_key, $qq, $user_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    // 重新生成会话ID，防止会话固定攻击
                    session_regenerate_id(true);

                    // 登录
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_qq'] = $qq;
                    $_SESSION['user_nickname'] = $nickname;
                    $_SESSION['user_email'] = $email;

                    // 清除验证码
                    unset($_SESSION['email_code'], $_SESSION['email_code_expire'], $_SESSION['email_for_register']);

                    header('Location: index.php');
                    exit;
                    }
                }
            }
        }
    }
}

// 生成图形验证码
$_SESSION['captcha'] = generateCaptcha(4);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户注册 - <?php echo htmlspecialchars($config['site_name']); ?></title>
    <script src="https://cdn.jsdelivr.net/npm/tailwindcss-cdn@3.4.10/tailwindcss.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            DEFAULT: '#3b82f6',
                            light: '#818cf8',
                            dark: '#2563eb',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-card: rgba(255,255,255,0.7);
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --border-color: rgba(226,232,240,0.8);
            --primary: #3b82f6;
            --primary-light: rgba(59,130,246,0.1);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08);
            --hover-bg: rgba(59,130,246,0.06);
            --glass-border: rgba(255,255,255,0.5);
            --input-bg: rgba(255,255,255,0.8);
            --input-border: rgba(226,232,240,0.8);
            --input-focus-border: #3b82f6;
            --input-focus-ring: rgba(59,130,246,0.15);
            --error-bg: rgba(239,68,68,0.08);
            --error-border: rgba(239,68,68,0.2);
            --error-text: #ef4444;
            --page-bg-from: #f8fafc;
            --page-bg-to: #eef2ff;
            --captcha-bg: rgba(241,245,249,0.8);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg-primary: #0f172a;
                --bg-secondary: #1e293b;
                --bg-card: rgba(30,41,59,0.6);
                --text-primary: #f1f5f9;
                --text-secondary: #94a3b8;
                --border-color: rgba(255,255,255,0.08);
                --primary: #818cf8;
                --primary-light: rgba(129,140,248,0.15);
                --shadow: 0 4px 6px -1px rgba(0,0,0,0.3);
                --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.4);
                --hover-bg: rgba(129,140,248,0.08);
                --glass-border: rgba(255,255,255,0.08);
                --input-bg: rgba(15,23,42,0.6);
                --input-border: rgba(255,255,255,0.1);
                --input-focus-border: #818cf8;
                --input-focus-ring: rgba(129,140,248,0.2);
                --error-bg: rgba(239,68,68,0.1);
                --error-border: rgba(239,68,68,0.2);
                --error-text: #f87171;
                --page-bg-from: #0f172a;
                --page-bg-to: #1e1b4b;
                --captcha-bg: rgba(30,41,59,0.6);
            }
        }

        html.dark {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: rgba(30,41,59,0.6);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --border-color: rgba(255,255,255,0.08);
            --primary: #818cf8;
            --primary-light: rgba(129,140,248,0.15);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.3);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.4);
            --hover-bg: rgba(129,140,248,0.08);
            --glass-border: rgba(255,255,255,0.08);
            --input-bg: rgba(15,23,42,0.6);
            --input-border: rgba(255,255,255,0.1);
            --input-focus-border: #818cf8;
            --input-focus-ring: rgba(129,140,248,0.2);
            --error-bg: rgba(239,68,68,0.1);
            --error-border: rgba(239,68,68,0.2);
            --error-text: #f87171;
            --page-bg-from: #0f172a;
            --page-bg-to: #1e1b4b;
            --captcha-bg: rgba(30,41,59,0.6);
        }

        html.light {
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-card: rgba(255,255,255,0.7);
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --border-color: rgba(226,232,240,0.8);
            --primary: #3b82f6;
            --primary-light: rgba(59,130,246,0.1);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08);
            --hover-bg: rgba(59,130,246,0.06);
            --glass-border: rgba(255,255,255,0.5);
            --input-bg: rgba(255,255,255,0.8);
            --input-border: rgba(226,232,240,0.8);
            --input-focus-border: #3b82f6;
            --input-focus-ring: rgba(59,130,246,0.15);
            --error-bg: rgba(239,68,68,0.08);
            --error-border: rgba(239,68,68,0.2);
            --error-text: #ef4444;
            --page-bg-from: #f8fafc;
            --page-bg-to: #eef2ff;
            --captcha-bg: rgba(241,245,249,0.8);
        }

        * {
            transition: background-color 0.3s ease, border-color 0.3s ease, color 0.2s ease;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--page-bg-from) 0%, var(--page-bg-to) 100%);
            color: var(--text-primary);
        }

        .glass-card {
            background: var(--bg-card);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            box-shadow: var(--shadow-lg), 0 0 0 1px var(--border-color);
        }

        .form-input {
            width: 100%;
            padding: 10px 14px 10px 42px;
            border-radius: 10px;
            border: 1px solid var(--input-border);
            background: var(--input-bg);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.2s ease;
            outline: none;
        }
        .form-input::placeholder {
            color: var(--text-secondary);
            opacity: 0.6;
        }
        .form-input:focus {
            border-color: var(--input-focus-border);
            box-shadow: 0 0 0 3px var(--input-focus-ring);
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 6px;
        }

        .btn-primary {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-primary:hover {
            opacity: 0.92;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(59,130,246,0.35);
        }
        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-send-code {
            height: 44px;
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid var(--primary);
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 500;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .btn-send-code:hover:not(:disabled) {
            background: var(--primary);
            color: white;
        }
        .btn-send-code:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .captcha-container {
            background: var(--captcha-bg);
            border: 1px solid var(--input-border);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 110px;
            padding: 8px 10px;
            height: 44px;
            user-select: none;
            flex-shrink: 0;
        }
        .captcha-container:hover {
            border-color: var(--primary);
        }
        .captcha-container img {
            border-radius: 6px;
            display: block;
        }

        .error-box {
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            border-radius: 10px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--error-text);
        }

        .theme-toggle {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            color: var(--text-secondary);
            background: transparent;
            border: 1px solid var(--border-color);
            position: absolute;
            top: 16px;
            right: 16px;
        }
        .theme-toggle:hover {
            background: var(--hover-bg);
            color: var(--primary);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.5s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }

        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 3px;
        }
    </style>
    <script>
        (function() {
            const savedTheme = localStorage.getItem('admin-theme');
            const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (savedTheme === 'dark' || (!savedTheme && systemDark)) {
                document.documentElement.classList.add('dark');
            } else if (savedTheme === 'light') {
                document.documentElement.classList.add('light');
            }
        })();

        function toggleTheme() {
            const html = document.documentElement;
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                html.classList.add('light');
                localStorage.setItem('admin-theme', 'light');
            } else {
                html.classList.remove('light');
                html.classList.add('dark');
                localStorage.setItem('admin-theme', 'dark');
            }
        }

        // 发送验证码倒计时
        var countdown = 60;
        function sendCode() {
            var btn = document.getElementById('send_code_btn');
            var email = document.getElementById('email').value;
            var captcha = document.getElementById('captcha').value;

            if (!email) {
                alert('请先输入邮箱');
                return;
            }
            if (!captcha) {
                alert('请先输入图形验证码');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '发送中...';

            var formData = new FormData();
            formData.append('email', email);
            formData.append('captcha', captcha);
            formData.append('send_code', '1');
            formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);

            fetch('register.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    // 刷新图形验证码
                    refreshCaptcha();
                    startCountdown();
                } else {
                    alert(data.message);
                    // 失败也要刷新图形验证码
                    refreshCaptcha();
                    btn.disabled = false;
                    btn.innerHTML = '发送验证码';
                }
            })
            .catch(error => {
                alert('网络错误，请重试');
                btn.disabled = false;
                btn.innerHTML = '发送验证码';
            });
        }

        function refreshCaptcha() {
            document.getElementById('captcha_img').src = '../captcha.php?' + Date.now();
            document.getElementById('captcha').value = '';
        }

        function startCountdown() {
            var btn = document.getElementById('send_code_btn');
            btn.innerHTML = countdown + '秒后重发';

            var timer = setInterval(function() {
                countdown--;
                if (countdown <= 0) {
                    clearInterval(timer);
                    btn.disabled = false;
                    btn.innerHTML = '发送验证码';
                    countdown = 60;
                } else {
                    btn.innerHTML = countdown + '秒后重发';
                }
            }, 1000);
        }
    </script>
</head>
<body>
    <button onclick="toggleTheme()" class="theme-toggle" title="切换主题">
        <i class="fas fa-sun"></i>
    </button>

    <div class="min-h-screen flex items-center justify-center p-4 py-8">
        <div class="w-full max-w-md animate-fade-in">
            <div class="glass-card rounded-2xl p-8">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); box-shadow: 0 8px 24px rgba(59,130,246,0.3);">
                        <i class="fas fa-user-plus text-white text-2xl"></i>
                    </div>
                    <h1 class="text-2xl font-bold" style="color: var(--text-primary);">用户注册</h1>
                    <p class="mt-2 text-sm" style="color: var(--text-secondary);">创建账户，开始使用API服务</p>
                </div>

                <?php if ($error): ?>
                    <div class="error-box mb-5">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="mb-5 rounded-xl p-3 flex items-center gap-2.5 text-sm" style="background: rgba(16,185,129,0.08); border: 1px solid rgba(16,185,129,0.2); color: #10b981;">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-4">
                    <?php echo csrfField(); ?>

                    <div>
                        <label class="form-label">QQ号</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="text" name="qq" placeholder="请输入QQ号" class="form-input" required value="<?php echo htmlspecialchars($_POST['qq'] ?? ''); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="form-label">邮箱</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="email" id="email" name="email" placeholder="请输入邮箱" class="form-input" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="form-label">图形验证码</label>
                        <div class="flex items-center gap-3">
                            <div class="relative flex-1">
                                <i class="fas fa-shield-halved absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                                <input type="text" id="captcha" name="captcha" placeholder="请输入验证码" class="form-input" maxlength="4" autocomplete="off">
                            </div>
                            <div class="captcha-container" onclick="refreshCaptcha()" title="点击刷新验证码">
                                <img src="../captcha.php?<?php echo time(); ?>" alt="验证码" id="captcha_img">
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs" style="color: var(--text-secondary); opacity: 0.6;">点击图片刷新图形验证码</p>
                    </div>

                    <button type="button" id="send_code_btn" onclick="sendCode()" class="btn-send-code" style="width:100%;height:44px;">
                        <i class="fas fa-paper-plane" style="margin-right:6px;"></i>
                        <span>发送邮箱验证码</span>
                    </button>

                    <div>
                        <label class="form-label">邮箱验证码</label>
                        <div class="relative">
                            <i class="fas fa-key absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="text" name="email_code" placeholder="请输入邮箱验证码" class="form-input" maxlength="6">
                        </div>
                    </div>

                    <div>
                        <label class="form-label">昵称</label>
                        <div class="relative">
                            <i class="fas fa-user-tag absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="text" name="nickname" placeholder="请输入昵称（2-20个字符）" class="form-input" required value="<?php echo htmlspecialchars($_POST['nickname'] ?? ''); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="form-label">密码</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="password" name="password" placeholder="请输入密码（至少6位）" class="form-input" required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">确认密码</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="password" name="confirm_password" placeholder="请再次输入密码" class="form-input" required>
                        </div>
                    </div>

                    <button type="submit" name="register" class="btn-primary" style="margin-top: 8px;">
                        <i class="fas fa-user-plus"></i>
                        <span>注册</span>
                    </button>
                </form>

                <div class="mt-6 text-center">
                    <p class="text-sm" style="color: var(--text-secondary);">已有账号？
                        <a href="login.php" class="font-medium hover:underline" style="color: var(--primary);">立即登录</a>
                    </p>
                </div>
            </div>

            <p class="text-center text-xs mt-6" style="color: var(--text-secondary); opacity: 0.5;">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($config['site_name']); ?>. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>