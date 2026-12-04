<?php
define('IN_ADMIN', true);
require_once 'function.php';

// 已登录自动跳转到后台首页
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}


/**
 * 登录失败次数限制（2026-12-04 新增）
 *
 * 原来后台登录没有任何防护：实测连续 6 次错误密码，
 * 每次都立刻返回"账号或密码错误"，可以无限暴力破解。
 *
 * 现在：同一 IP 15 分钟内失败 8 次 → 锁定 15 分钟。
 * 计数文件放在 database 之外，避免被 web 访问。
 */
function loginAttemptFile() {
    $dir = sys_get_temp_dir() . '/api_login_guard';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    return $dir . '/' . md5($ip) . '.json';
}

function loginAttemptCheck() {
    $f = loginAttemptFile();
    if (!is_file($f)) return ['locked' => false, 'remain' => 0];
    $d = @json_decode((string)@file_get_contents($f), true);
    if (!is_array($d)) return ['locked' => false, 'remain' => 0];

    $window = 900;   // 15 分钟统计窗口
    $maxFail = 8;    // 最多失败 8 次
    $now = time();

    if ($now - (int)($d['first'] ?? 0) > $window) {
        @unlink($f);
        return ['locked' => false, 'remain' => 0];
    }

    if ((int)($d['count'] ?? 0) >= $maxFail) {
        $remain = $window - ($now - (int)$d['first']);
        if ($remain < 0) $remain = 0;
        return ['locked' => true, 'remain' => $remain];
    }
    return ['locked' => false, 'remain' => 0];
}

function loginAttemptFail() {
    $f = loginAttemptFile();
    $d = ['first' => time(), 'count' => 0];
    if (is_file($f)) {
        $old = @json_decode((string)@file_get_contents($f), true);
        if (is_array($old) && isset($old['first'], $old['count'])) {
            $d = $old;
            if (time() - (int)$d['first'] > 900) {   // 超窗口重置
                $d = ['first' => time(), 'count' => 0];
            }
        }
    }
    $d['count'] = (int)$d['count'] + 1;
    @file_put_contents($f, json_encode($d), LOCK_EX);
}

function loginAttemptReset() {
    @unlink(loginAttemptFile());
}

// 处理登录提交
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 先检查是否已被锁定
    $__lock = loginAttemptCheck();
    if ($__lock['locked']) {
        $error = '登录失败次数过多，请 ' . ceil($__lock['remain'] / 60) . ' 分钟后再试';
        if (function_exists('oplog')) {
            oplog('登录后台', 'ip 已锁定', '尝试登录但处于锁定期', 0, $error);
        }
    } else {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        $error = '请填写完整的账号和密码';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM admin WHERE username = ?");
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $admin = mysqli_fetch_assoc($result);
        
        if ($admin && passwordVerify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            
            $login_time = date('Y-m-d H:i:s');
            $login_ip = $_SERVER['REMOTE_ADDR'];
            $update_stmt = mysqli_prepare($conn, "UPDATE admin SET login_time = ?, login_ip = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_stmt, 'ssi', $login_time, $login_ip, $admin['id']);
            mysqli_stmt_execute($update_stmt);
            
            loginAttemptReset();
            // 记录登录成功
            if (function_exists('oplog')) {
                oplog('登录后台', 'admin=' . $username, '登录成功', 1, '');
            }
            header('Location: index.php');
            exit;
        } else {
            loginAttemptFail();
            // 记录登录失败（含爆破锁定）
            if (function_exists('oplog')) {
                oplog('登录后台', 'admin=' . $username, '账号或密码错误', 0, '登录失败');
            }
            $__lock = loginAttemptCheck();
            $error = '账号或密码错误';
            if ($__lock['locked']) {
                $error = '登录失败次数过多，请 ' . ceil($__lock['remain'] / 60) . ' 分钟后再试';
            }
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN" style="color-scheme: light;">
<head>
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f8fafc">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台登录 - 繁星API管理系统</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+SC:wght@300;400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Noto Sans SC', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0c0f1a;
            color: #e2e8f0;
            overflow: hidden;
        }

        /* ====== 粒子画布 ====== */
        #particles {
            position: fixed;
            inset: 0;
            z-index: 0;
        }

        /* ====== 背景光晕 ====== */
        .bg-glow {
            position: fixed;
            z-index: 1;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
        }
        .bg-glow-1 {
            width: 420px; height: 420px;
            background: rgba(99,102,241,0.1);
            top: -15%; left: -8%;
            animation: drift 18s ease-in-out infinite;
        }
        .bg-glow-2 {
            width: 350px; height: 350px;
            background: rgba(168,85,247,0.08);
            bottom: -10%; right: -5%;
            animation: drift 22s ease-in-out infinite reverse;
        }
        .bg-glow-3 {
            width: 200px; height: 200px;
            background: rgba(59,130,246,0.06);
            top: 55%; left: 60%;
            animation: drift 15s ease-in-out infinite;
            animation-delay: -5s;
        }

        @keyframes drift {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(25px, -20px) scale(1.05); }
            66% { transform: translate(-20px, 15px) scale(0.95); }
        }

        /* ====== 主容器 ====== */
        .main {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }

        /* ====== Logo 区 ====== */
        .logo-area {
            text-align: center;
            margin-bottom: 36px;
            animation: slideUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .logo-wrap {
            width: 72px; height: 72px;
            margin: 0 auto 16px;
            position: relative;
        }

        .logo-bg {
            width: 72px; height: 72px;
            border-radius: 20px;
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #a78bfa 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 32px rgba(99,102,241,0.35), 0 2px 8px rgba(99,102,241,0.2);
            animation: logoFloat 5s ease-in-out infinite;
            position: relative;
            z-index: 1;
        }

        .logo-bg i {
            color: white;
            font-size: 28px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }

        /* 光圈 */
        .logo-ring {
            position: absolute;
            inset: -6px;
            border-radius: 24px;
            border: 1.5px solid transparent;
            background: linear-gradient(135deg, rgba(99,102,241,0.4), rgba(168,85,247,0.2), transparent, rgba(99,102,241,0.3)) border-box;
            -webkit-mask: linear-gradient(#fff 0 0) padding-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            animation: ringRotate 8s linear infinite;
            z-index: 0;
        }

        @keyframes ringRotate {
            to { transform: rotate(360deg); }
        }

        @keyframes logoFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        .site-title {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #c7d2fe, #a5b4fc, #c4b5fd);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .site-sub {
            font-size: 0.82rem;
            color: #64748b;
            margin-top: 4px;
            font-weight: 300;
            letter-spacing: 2px;
        }

        /* ====== 卡片 ====== */
        .card {
            position: relative;
            border-radius: 20px;
            padding: 2px;
            animation: slideUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.1s both;
        }

        /* 渐变边框 */
        .card-border {
            position: absolute;
            inset: 0;
            border-radius: 20px;
            padding: 1.5px;
            background: linear-gradient(135deg, rgba(99,102,241,0.4), rgba(139,92,246,0.15), rgba(99,102,241,0.25), rgba(168,85,247,0.1));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
        }

        .card-inner {
            background: rgba(15,23,42,0.65);
            backdrop-filter: blur(24px);
            border-radius: 19px;
            padding: 32px 28px 28px;
        }

        /* ====== 卡片装饰线 ====== */
        .card-inner::before {
            content: '';
            position: absolute;
            top: 0; left: 20%; right: 20%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(99,102,241,0.4), rgba(168,85,247,0.3), transparent);
        }

        /* ====== 表单 ====== */
        .field { margin-bottom: 20px; }

        .field-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: #94a3b8;
            margin-bottom: 7px;
        }

        .input-box {
            position: relative;
        }

        .input-box .icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #475569;
            font-size: 0.9rem;
            transition: color 0.3s, transform 0.3s;
            z-index: 2;
        }

        .input-box input {
            width: 100%;
            padding: 13px 14px 13px 42px;
            background: rgba(15,23,42,0.5);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 12px;
            color: #e2e8f0;
            font-family: inherit;
            font-size: 0.92rem;
            outline: none;
            transition: all 0.3s;
        }

        .input-box input::placeholder { color: #334155; }

        .input-box input:focus {
            border-color: rgba(99,102,241,0.5);
            background: rgba(15,23,42,0.7);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.08), 0 4px 16px rgba(0,0,0,0.1);
        }

        .input-box:focus-within .icon {
            color: #818cf8;
            transform: translateY(-50%) scale(1.1);
        }

        .eye-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #475569;
            cursor: pointer;
            font-size: 0.9rem;
            padding: 4px;
            transition: color 0.3s;
            z-index: 2;
        }
        .eye-btn:hover { color: #818cf8; }

        /* ====== 错误 ====== */
        .err-box {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            margin-bottom: 18px;
            background: rgba(239,68,68,0.06);
            border: 1px solid rgba(239,68,68,0.12);
            border-radius: 10px;
            font-size: 0.82rem;
            color: #fca5a5;
            animation: shakeIn 0.45s ease-out;
        }
        .err-box i { color: #ef4444; }

        @keyframes shakeIn {
            0% { transform: translateX(-8px); opacity: 0; }
            35% { transform: translateX(5px); }
            65% { transform: translateX(-3px); }
            100% { transform: translateX(0); opacity: 1; }
        }

        /* ====== 按钮 ====== */
        .submit {
            width: 100%;
            padding: 14px;
            margin-top: 6px;
            border: none;
            border-radius: 12px;
            color: white;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #6366f1, #7c3aed);
            box-shadow: 0 4px 20px rgba(99,102,241,0.35);
            transition: all 0.3s;
            letter-spacing: 2px;
        }

        /* 光扫过效果 */
        .submit::after {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 50%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.12), transparent);
            transition: left 0.5s;
        }

        .submit:hover {
            box-shadow: 0 6px 28px rgba(99,102,241,0.45);
            transform: translateY(-2px);
        }

        .submit:hover::after {
            left: 120%;
        }

        .submit:active {
            transform: translateY(0);
        }

        .submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        /* ====== 底部 ====== */
        .footer {
            text-align: center;
            margin-top: 28px;
            animation: slideUp 0.7s cubic-bezier(0.16, 1, 0.3, 1) 0.2s both;
        }

        .footer-line {
            width: 40px; height: 2px;
            margin: 0 auto 12px;
            background: linear-gradient(90deg, #6366f1, #8b5cf6);
            border-radius: 2px;
            opacity: 0.4;
        }

        .footer span {
            font-size: 0.72rem;
            color: #334155;
            letter-spacing: 1px;
        }

        /* ====== 动画 ====== */
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ====== 响应式 ====== */
        @media (max-width: 480px) {
            .main { padding: 16px; }
            .card-inner { padding: 26px 22px 24px; }
            .site-title { font-size: 1.3rem; }
            .logo-wrap { width: 60px; height: 60px; }
            .logo-bg { width: 60px; height: 60px; border-radius: 16px; }
            .logo-bg i { font-size: 24px; }
        }
    </style>
</head>
<body>
    <!-- 粒子 -->
    <canvas id="particles"></canvas>

    <!-- 背景光晕 -->
    <div class="bg-glow bg-glow-1"></div>
    <div class="bg-glow bg-glow-2"></div>
    <div class="bg-glow bg-glow-3"></div>

    <!-- 主体 -->
    <div class="main">
        <!-- Logo -->
        <div class="logo-area">
            <div class="logo-wrap">
                <div class="logo-bg">
                    <i class="fas fa-star"></i>
                </div>
                <div class="logo-ring"></div>
            </div>
            <div class="site-title">繁星API管理系统</div>
            <div class="site-sub">管理后台</div>
        </div>

        <!-- 卡片 -->
        <div class="card">
            <div class="card-border"></div>
            <div class="card-inner">
                <form id="loginForm" method="post">
                    <div class="field">
                        <label class="field-label">管理员账号</label>
                        <div class="input-box">
                            <i class="fas fa-user icon"></i>
                            <input type="text" name="username" placeholder="请输入账号" autocomplete="username" required>
                        </div>
                    </div>

                    <div class="field">
                        <label class="field-label">登录密码</label>
                        <div class="input-box">
                            <i class="fas fa-lock icon"></i>
                            <input id="pw" type="password" name="password" placeholder="请输入密码" autocomplete="current-password" required>
                            <button type="button" class="eye-btn" onclick="togglePw()">
                                <i class="fas fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <?php if ($error): ?>
                    <div class="err-box">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="submit" id="submitBtn">
                        <span id="btnText">登 录</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- 底部 -->
        <div class="footer">
            <div class="footer-line"></div>
            <span>繁星API管理系统</span>
        </div>
    </div>

    <script>
    // ====== 粒子网络背景 ======
    (function() {
        const canvas = document.getElementById('particles');
        const ctx = canvas.getContext('2d');
        let W, H, dots = [];
        const COUNT = 60;
        const CONNECT_DIST = 120;

        function resize() {
            W = canvas.width = window.innerWidth;
            H = canvas.height = window.innerHeight;
        }
        resize();
        window.addEventListener('resize', resize);

        // 初始化粒子
        for (let i = 0; i < COUNT; i++) {
            dots.push({
                x: Math.random() * W,
                y: Math.random() * H,
                vx: (Math.random() - 0.5) * 0.4,
                vy: (Math.random() - 0.5) * 0.4,
                r: Math.random() * 1.5 + 0.5,
                alpha: Math.random() * 0.4 + 0.15
            });
        }

        function draw() {
            ctx.clearRect(0, 0, W, H);

            // 更新和绘制粒子
            for (const d of dots) {
                d.x += d.vx;
                d.y += d.vy;
                if (d.x < 0 || d.x > W) d.vx *= -1;
                if (d.y < 0 || d.y > H) d.vy *= -1;

                ctx.beginPath();
                ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(99,102,241,${d.alpha})`;
                ctx.fill();
            }

            // 连线
            for (let i = 0; i < dots.length; i++) {
                for (let j = i + 1; j < dots.length; j++) {
                    const dx = dots[i].x - dots[j].x;
                    const dy = dots[i].y - dots[j].y;
                    const dist = Math.sqrt(dx * dx + dy * dy);
                    if (dist < CONNECT_DIST) {
                        const opacity = (1 - dist / CONNECT_DIST) * 0.12;
                        ctx.beginPath();
                        ctx.moveTo(dots[i].x, dots[i].y);
                        ctx.lineTo(dots[j].x, dots[j].y);
                        ctx.strokeStyle = `rgba(99,102,241,${opacity})`;
                        ctx.lineWidth = 0.5;
                        ctx.stroke();
                    }
                }
            }

            requestAnimationFrame(draw);
        }
        draw();
    })();

    // ====== 密码切换 ======
    function togglePw() {
        const inp = document.getElementById('pw');
        const icon = document.getElementById('eyeIcon');
        if (inp.type === 'password') {
            inp.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            inp.type = 'password';
            icon.className = 'fas fa-eye';
        }
    }

    // ====== 提交 ======
    document.getElementById('loginForm').addEventListener('submit', function() {
        const btn = document.getElementById('submitBtn');
        const txt = document.getElementById('btnText');
        btn.disabled = true;
        txt.innerHTML = '<i class="fas fa-circle-notch fa-spin" style="margin-right:6px"></i>登录中...';
    });
    </script>
</body>
</html>
