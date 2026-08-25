<?php
session_start();
require_once '../function.php';

// 如果已登录，跳转到首页
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

// 显示被封禁踢下线的提示
if (isset($_SESSION['ban_msg'])) {
    $error = $_SESSION['ban_msg'];
    unset($_SESSION['ban_msg']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF验证
    if (!validateCsrfToken()) {
        $error = '请求验证失败，请刷新页面重试';
    } else {
        $qq = trim($_POST['qq'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $captcha = trim($_POST['captcha'] ?? '');

        // 验证验证码
        if (!validateCaptcha($captcha)) {
            $error = '验证码错误';
        } elseif (empty($qq) || empty($password)) {
        $error = '请填写QQ号和密码';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM user WHERE qq = ?");
        mysqli_stmt_bind_param($stmt, "s", $qq);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);

            if (password_verify($password, $user['password'])) {
                // 检查用户是否被封禁
                if ($user['status'] != 1) {
                    $error = '该账号已被封禁，请联系管理员';
                    error_log("封禁用户尝试登录: qq=$qq, status=" . $user['status']);
                } else {
                    // 生成新的会话ID，防止会话固定攻击（必须在设置session变量之前调用）
                    session_regenerate_id(true);

                // 登录成功
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_qq'] = $user['qq'];
                $_SESSION['user_nickname'] = $user['nickname'];
                $_SESSION['user_email'] = $user['email'];

                // 更新登录时间和IP
                $login_time = date('Y-m-d H:i:s');
                $login_ip = getClientIp();

                $update_stmt = mysqli_prepare($conn, "UPDATE user SET last_login_time = ?, last_login_ip = ? WHERE id = ?");
                mysqli_stmt_bind_param($update_stmt, "ssi", $login_time, $login_ip, $user['id']);
                mysqli_stmt_execute($update_stmt);
                mysqli_stmt_close($update_stmt);

                header('Location: index.php');
                exit;
                } // end of status check
            } else {
                $error = '密码错误';
            }
        } else {
            $error = '账号不存在';
        }
        mysqli_stmt_close($stmt);
        }
    }
}

// 生成新的验证码
$captcha = generateCaptcha(4);
$_SESSION['captcha'] = $captcha;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户登录 - <?php echo htmlspecialchars($config['site_name']); ?></title>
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

        .captcha-container {
            background: var(--captcha-bg);
            border: 1px solid var(--input-border);
            border-radius: 10px;
            padding: 8px 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 120px;
            height: 44px;
            user-select: none;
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

        .login-card-wrapper {
            position: relative;
        }
        .login-card-wrapper::before {
            content: '';
            position: absolute;
            top: -1px; left: 15%; right: 15%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--primary), #3b82f6, transparent);
            opacity: 0.5;
            z-index: 1;
        }

        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0); }
            33% { transform: translate(25px, -20px); }
            66% { transform: translate(-20px, 15px); }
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
        // Theme management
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
    </script>
</head>
<body>
    <button onclick="toggleTheme()" class="theme-toggle" title="切换主题">
        <i class="fas fa-sun"></i>
    </button>

    <div style="position:fixed;inset:0;z-index:0;overflow:hidden;pointer-events:none;">
        <div style="position:absolute;width:350px;height:350px;background:rgba(59,130,246,0.08);border-radius:50%;filter:blur(80px);top:-10%;right:-5%;animation:orbFloat 18s ease-in-out infinite;"></div>
        <div style="position:absolute;width:280px;height:280px;background:rgba(59,130,246,0.06);border-radius:50%;filter:blur(80px);bottom:-8%;left:-5%;animation:orbFloat 22s ease-in-out infinite reverse;"></div>
        <div style="position:absolute;width:200px;height:200px;background:rgba(59,130,246,0.05);border-radius:50%;filter:blur(60px);top:45%;left:15%;animation:orbFloat 15s ease-in-out infinite;animation-delay:-5s;"></div>
    </div>

    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="w-full max-w-md animate-fade-in">
            <div class="login-card-wrapper">
            <div class="glass-card rounded-2xl p-8">
                <div class="text-center mb-8">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4" style="background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); box-shadow: 0 8px 24px rgba(59,130,246,0.3);">
                        <i class="fas fa-user text-white text-2xl"></i>
                    </div>
                    <h1 class="text-2xl font-bold" style="color: var(--text-primary);">用户登录</h1>
                    <p class="mt-2 text-sm" style="color: var(--text-secondary);">登录您的账户，使用API服务</p>
                </div>

                <?php if ($error): ?>
                    <div class="error-box mb-6">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" class="space-y-5">
                    <?php echo csrfField(); ?>

                    <div>
                        <label class="form-label">QQ号</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="text" name="qq" placeholder="请输入QQ号" class="form-input" required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">密码</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                            <input type="password" name="password" placeholder="请输入密码" class="form-input" required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">验证码</label>
                        <div class="flex items-center gap-3">
                            <div class="relative flex-1">
                                <i class="fas fa-shield-halved absolute left-3.5 top-1/2 -translate-y-1/2 text-sm" style="color: var(--text-secondary); opacity: 0.5;"></i>
                                <input type="text" name="captcha" placeholder="请输入验证码" class="form-input" required maxlength="4" autocomplete="off">
                            </div>
                            <div class="captcha-container" onclick="refreshCaptcha()" title="点击刷新验证码">
                                <img src="../captcha.php?<?php echo time(); ?>" alt="验证码" id="captcha_img">
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs" style="color: var(--text-secondary); opacity: 0.6;">点击图片刷新验证码</p>
                    </div>

                    <button type="submit" class="btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>登录</span>
                    </button>
                </form>

                <div class="mt-6 text-center space-y-2">
                    <a href="forgot_password.php" class="text-sm font-medium hover:underline inline-flex items-center gap-1" style="color: var(--primary);">
                        <i class="fas fa-key text-xs"></i> 忘记密码？
                    </a>
                    <p class="text-sm" style="color: var(--text-secondary);">还没有账号？
                        <a href="register.php" class="font-medium hover:underline" style="color: var(--primary);">立即注册</a>
                    </p>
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
    </script>
</body>
</html>