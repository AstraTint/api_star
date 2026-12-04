<?php
session_start();
if (!defined('IN_USER')) {
    exit('禁止直接访问');
}

require_once '../config.php';
require_once '../function.php';

// 检查用户是否被封禁，被封禁则踢下线
if (isset($_SESSION['user_id'])) {
    $check_stmt = mysqli_prepare($conn, "SELECT status FROM user WHERE id = ?");
    mysqli_stmt_bind_param($check_stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    if ($check_result && $user_row = mysqli_fetch_assoc($check_result)) {
        if ($user_row['status'] != 1) {
            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            session_destroy();
            session_start();
            $_SESSION['ban_msg'] = '您的账号已被封禁，请联系管理员';
            header('Location: login.php');
            exit;
        }
    }
    mysqli_stmt_close($check_stmt);
}

// 获取用户赞助状态
$user_sponsor_status = getUserSponsorStatusByQQ($_SESSION['user_qq'] ?? '');
$user_is_sponsor = $user_sponsor_status['is_sponsor'];
$user_level = $user_is_sponsor ? '赞助用户' : '普通用户';
$level_color = $user_is_sponsor ? 'text-yellow-500' : 'text-gray-400';

// 获取用户头像URL（优先使用avatar字段）
$user_avatar = '';
if (isset($_SESSION['user_id'])) {
    $stmt = mysqli_prepare($conn, "SELECT avatar FROM user WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $avatar_res = mysqli_stmt_get_result($stmt);
    if ($avatar_res && $avatar_row = mysqli_fetch_assoc($avatar_res)) {
        $user_avatar = $avatar_row['avatar'] ?? '';
    }
    mysqli_stmt_close($stmt);
}
if (!empty($user_avatar)) {
    $_SESSION['user_avatar'] = $user_avatar;
} elseif (isset($_SESSION['user_avatar'])) {
    $user_avatar = $_SESSION['user_avatar'];
}

$current_page = basename($_SERVER['PHP_SELF']);

// 检测是否为移动端
$is_mobile = false;
if (isset($_SERVER['HTTP_USER_AGENT'])) {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT']);
    $mobile_agents = ['iphone', 'ipad', 'android', 'phone', 'mobile', 'ipod', 'blackberry', 'webos', 'iemobile', 'windows phone', 'opera mini'];
    foreach ($mobile_agents as $agent) {
        if (strpos($ua, $agent) !== false) {
            $is_mobile = true;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN" style="color-scheme: light;">
<head>
    <meta charset="UTF-8">
    <!-- 关键：必须在所有 CSS 之前声明。
         否则手机深色模式下，浏览器会把页面按深色渲染，
         卡片变深灰、文字发白，和浅色玻璃风格冲突。 -->
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f8fafc">
    <meta name="supported-color-schemes" content="light">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['site_name']); ?> - 用户中心</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        primaryDark: '#2563eb',
                        secondary: '#64748b',
                        success: '#10b981',
                        warning: '#f59e0b',
                        danger: '#ef4444',
                    },
                }
            }
        }
    </script>

    <!-- 共用设计令牌：PC 和移动端都从这里取值 -->
    <style>

        :root {
            color-scheme: light;

            --sidebar-width: 260px;
            --header-height: 64px;

            /* 主色 */
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: rgba(99,102,241,0.10);

            /* 文字 */
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --text-tertiary: #94a3b8;

            /* 背景 */
            --bg-main: #f8fafc;
            --bg-card: #ffffff;

            /* 圆角 */
            --radius-sm: 8px;
            --radius: 12px;
            --radius-lg: 16px;

            /* 阴影 */
            --elev-1: 0 1px 2px rgba(15,23,42,0.04), 0 1px 3px rgba(15,23,42,0.03);
            --elev-2: 0 2px 4px rgba(15,23,42,0.04), 0 4px 12px rgba(15,23,42,0.05);
            --elev-3: 0 4px 8px rgba(15,23,42,0.05), 0 12px 32px rgba(15,23,42,0.08);

            /* 边框 */
            --line: rgba(226,232,240,0.9);
            --line-strong: rgba(203,213,225,0.9);

            /* 兼容旧变量名（ticket.php 等页面在用） */
            --glass-border: var(--line);
            --bg-primary: #ffffff;
            --hover-bg: rgba(99,102,241,0.06);
            --primary-hover: #818cf8;

            /* 兼容旧变量名 */
            --border-color: var(--line);
            --shadow-sm: var(--elev-1);
            --shadow-md: var(--elev-2);
            --shadow-lg: var(--elev-3);
        }
    </style>

    <?php if (!$is_mobile): ?>
    <!-- ==================== 电脑端样式 ==================== -->
    <style>
        /* ============================================================
           用户中心 · 设计系统
           ============================================================ */

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* ============================================================
           侧边栏：清晰玻璃
           ============================================================ */
        .pc-sidebar {
            position: fixed; top: 0; left: 0; width: var(--sidebar-width); height: 100vh;
            isolation: isolate;
            background: rgba(255,255,255,0.38);
            border-right: 1px solid rgba(255,255,255,0.55);
            box-shadow:
                inset -2px 0 0 -0.5px rgba(255,255,255,0.92),
                inset -10px 0 18px -12px rgba(255,255,255,0.75),
                inset 0 3px 0 -1px rgba(255,255,255,0.95),
                inset 0 12px 20px -14px rgba(255,255,255,0.65),
                inset 2px 0 0 -1px rgba(255,255,255,0.45),
                inset 0 -28px 40px -30px rgba(255,255,255,0.70),
                1px 0 0 0 rgba(148,163,184,0.20),
                0 10px 40px -18px rgba(15,23,42,0.22);
            z-index: 100;
            display: flex; flex-direction: column; overflow-y: auto;
        }
        .pc-sidebar::before {
            content: ''; position: absolute; inset: 0; z-index: -1; pointer-events: none;
            background:
                radial-gradient(ellipse 90% 42% at 18% 8%,
                    rgba(255,255,255,0.62) 0%, rgba(255,255,255,0.28) 28%,
                    rgba(255,255,255,0.08) 52%, rgba(255,255,255,0) 72%),
                radial-gradient(ellipse 60% 28% at 92% 0%,
                    rgba(255,255,255,0.35) 0%, rgba(255,255,255,0.10) 40%,
                    rgba(255,255,255,0) 70%),
                radial-gradient(ellipse 110% 45% at 100% 100%,
                    rgba(96,165,250,0.14) 0%, rgba(139,92,246,0.07) 40%,
                    rgba(255,255,255,0) 74%),
                linear-gradient(180deg,
                    rgba(255,255,255,0.16) 0%, rgba(255,255,255,0.02) 26%,
                    rgba(255,255,255,0.00) 68%, rgba(255,255,255,0.10) 100%);
        }
        .pc-sidebar::after {
            content: ''; position: absolute; inset: 0; z-index: 1; pointer-events: none;
            background:
                linear-gradient(180deg,
                    rgba(255,255,255,0.85) 0%, rgba(255,255,255,0.35) 1.5%,
                    rgba(255,255,255,0.08) 3%, rgba(255,255,255,0) 5%),
                linear-gradient(135deg,
                    rgba(255,255,255,0.30) 0%, rgba(255,255,255,0.08) 12%,
                    rgba(255,255,255,0) 28%),
                linear-gradient(90deg,
                    rgba(255,255,255,0) calc(100% - 3px),
                    rgba(255,255,255,0.70) calc(100% - 2px),
                    rgba(255,255,255,0.35) calc(100% - 1px),
                    rgba(255,255,255,0.12) 100%);
        }
        .pc-sidebar-grain {
            position: absolute; inset: 0; z-index: 0; pointer-events: none;
            opacity: 0.35; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='0.5'/%3E%3C/svg%3E");
        }

        .pc-sidebar-user {
            padding: 24px 20px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.35);
            box-shadow: 0 1px 0 0 rgba(148,163,184,0.10);
            position: relative; z-index: 2;
        }
        .pc-sidebar-user .avatar {
            width: 52px; height: 52px; border-radius: 14px; object-fit: cover;
            border: 2px solid rgba(255,255,255,0.7);
            box-shadow: 0 2px 8px -2px rgba(15,23,42,0.15);
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
        }
        .pc-sidebar-user .name {
            font-size: 15px; font-weight: 600; color: var(--text-primary);
            line-height: 1.3; letter-spacing: -0.01em;
        }
        .pc-sidebar-user .level {
            font-size: 12px; color: var(--text-secondary); margin-top: 3px;
        }

        .pc-nav-section { padding: 14px 0; }
        .pc-nav-section-title {
            font-size: 11px; font-weight: 600; color: var(--text-tertiary);
            text-transform: uppercase; letter-spacing: 0.08em;
            padding: 0 20px 10px;
        }
        .pc-nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 14px; margin: 1px 12px;
            border-radius: var(--radius-sm);
            color: var(--text-secondary); font-size: 14px; font-weight: 500;
            text-decoration: none;
            transition: background 0.22s cubic-bezier(0.22,1,0.36,1),
                        color 0.22s cubic-bezier(0.22,1,0.36,1);
            position: relative; z-index: 2;
        }
        .pc-nav-item:hover {
            background: rgba(255,255,255,0.55);
            color: var(--text-primary);
        }
        .pc-nav-item.active {
            background: rgba(99,102,241,0.10);
            color: var(--primary);
            font-weight: 600;
        }
        .pc-nav-item.active::before {
            content: '';
            position: absolute; left: 0; top: 50%;
            transform: translateY(-50%);
            width: 3px; height: 18px;
            border-radius: 0 3px 3px 0;
            background: var(--primary);
        }
        .pc-nav-item .nav-icon {
            width: 18px; text-align: center; font-size: 14px; flex-shrink: 0;
        }

        .pc-sidebar-footer {
            margin-top: auto; padding: 12px 20px 20px;
            border-top: 1px solid rgba(255,255,255,0.35);
            box-shadow: 0 -1px 0 0 rgba(148,163,184,0.10);
            position: relative; z-index: 2;
        }
        .pc-sidebar-footer a {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; border-radius: var(--radius-sm);
            color: var(--text-secondary); font-size: 14px; font-weight: 500;
            text-decoration: none;
            transition: background 0.2s ease, color 0.2s ease;
        }
        .pc-sidebar-footer a:hover { background: rgba(255,255,255,0.55); }
        .pc-sidebar-footer a.danger { color: #ef4444; }
        .pc-sidebar-footer a.danger:hover { background: rgba(239,68,68,0.08); }

        /* ============================================================
           顶栏
           ============================================================ */
        .pc-topbar {
            position: fixed; top: 0; left: var(--sidebar-width); right: 0;
            height: var(--header-height);
            background: rgba(255,255,255,0.86);
            border-bottom: 1px solid var(--line);
            box-shadow: 0 1px 2px rgba(15,23,42,0.03);
            z-index: 90;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 28px;
        }
        .pc-topbar-title {
            font-size: 17px; font-weight: 600; color: var(--text-primary);
            letter-spacing: -0.01em;
        }
        .pc-topbar-right { display: flex; align-items: center; gap: 14px; }
        .pc-topbar-avatar {
            width: 34px; height: 34px; border-radius: 10px; object-fit: cover;
            border: 1.5px solid rgba(99,102,241,0.12);
            background: linear-gradient(135deg,#6366f1,#8b5cf6);
        }

        /* 用户下拉菜单 */
        .user-dropdown {
            position: absolute; right: 0; top: calc(100% + 8px);
            width: 220px;
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--elev-3);
            overflow: hidden;
            z-index: 200;
            opacity: 0; transform: translateY(-6px) scale(0.98);
            pointer-events: none;
            transition: opacity 0.18s cubic-bezier(0.22,1,0.36,1),
                        transform 0.18s cubic-bezier(0.22,1,0.36,1);
        }
        .user-dropdown.open {
            opacity: 1; transform: translateY(0) scale(1);
            pointer-events: auto;
        }
        .user-dropdown-header {
            padding: 14px 16px 12px;
            border-bottom: 1px solid var(--line);
        }
        .user-dropdown-header .name {
            font-size: 14px; font-weight: 600; color: var(--text-primary);
        }
        .user-dropdown-header .level {
            font-size: 12px; color: var(--text-secondary); margin-top: 2px;
        }
        .user-dropdown-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 16px;
            font-size: 14px; color: var(--text-secondary);
            text-decoration: none;
            transition: background 0.16s ease, color 0.16s ease;
        }
        .user-dropdown-item:hover {
            background: rgba(99,102,241,0.06);
            color: var(--text-primary);
        }
        .user-dropdown-item i {
            width: 16px; text-align: center; font-size: 13px; opacity: 0.7;
        }
        .user-dropdown-item:hover i { opacity: 1; }
        .user-dropdown-item.danger { color: #ef4444; }
        .user-dropdown-item.danger:hover { background: rgba(239,68,68,0.06); }
        .user-dropdown-divider {
            height: 1px; background: var(--line); margin: 4px 0;
        }

        /* ============================================================
           主内容区
           ============================================================ */
        .pc-main {
            margin-left: var(--sidebar-width);
            padding-top: var(--header-height);
            min-height: 100vh;
            background-color: var(--bg-main);
            background-image:
                radial-gradient(circle at 8% 6%,   rgba(99,102,241,0.20) 0, rgba(99,102,241,0.06) 22%, transparent 46%),
                radial-gradient(circle at 92% 2%,  rgba(56,189,248,0.17) 0, rgba(56,189,248,0.05) 20%, transparent 42%),
                radial-gradient(circle at 96% 46%, rgba(168,85,247,0.14) 0, rgba(168,85,247,0.04) 24%, transparent 48%),
                radial-gradient(circle at 4% 78%,  rgba(34,211,238,0.13) 0, rgba(34,211,238,0.04) 22%, transparent 44%),
                radial-gradient(circle at 78% 96%, rgba(244,114,182,0.11) 0, rgba(244,114,182,0.03) 20%, transparent 42%);
            background-attachment: fixed;
            background-repeat: no-repeat;
        }
        /* 内容区全宽：不再限制最大宽度，右侧不留空白 */
        .pc-content {
            padding: 24px 28px 32px;
            width: 100%;
            max-width: none;
        }
        /* 大屏时给一点内边距，避免贴边 */
        @media (min-width: 1600px) {
            .pc-content { padding: 28px 40px 40px; }
        }

        /* ============================================================
           卡片
           ============================================================ */
        .pc-card, .glass-card {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--elev-1);
            overflow: hidden;
            transition: box-shadow 0.22s ease, border-color 0.22s ease;
        }
        .pc-card:hover, .glass-card:hover {
            box-shadow: var(--elev-2);
            border-color: var(--line-strong);
        }
        .pc-card-header {
            display: flex; align-items: center; gap: 10px;
            padding: 16px 20px;
            border-bottom: 1px solid var(--line);
        }
        .pc-card-header h3 {
            font-size: 15px; font-weight: 600; color: var(--text-primary);
            margin: 0; letter-spacing: -0.01em;
        }
        .pc-card-header .card-icon,
        .card-icon {
            width: 30px; height: 30px; border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; flex-shrink: 0;
        }
        .pc-card-body { padding: 20px; }

        /* ============================================================
           统计卡片
           ============================================================ */
        .pc-stat-card {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            padding: 18px 20px;
            display: flex; align-items: center; gap: 14px;
            box-shadow: var(--elev-1);
            transition: box-shadow 0.22s ease, border-color 0.22s ease;
        }
        .pc-stat-card:hover {
            box-shadow: var(--elev-2);
            border-color: var(--line-strong);
        }
        .pc-stat-icon {
            width: 44px; height: 44px; border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; flex-shrink: 0;
        }
        .pc-stat-value {
            font-size: 22px; font-weight: 700; color: var(--text-primary);
            line-height: 1.1; letter-spacing: -0.02em;
        }
        .pc-stat-label {
            font-size: 12px; color: var(--text-secondary); margin-top: 4px;
        }

        /* ============================================================
           列表
           ============================================================ */
        .pc-list-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 11px 12px; margin: 0 -12px;
            border-radius: var(--radius-sm);
            transition: background 0.18s ease;
        }
        .pc-list-item:hover { background: rgba(99,102,241,0.04); }
        .pc-list-item-label {
            font-size: 13px; color: var(--text-secondary);
            display: flex; align-items: center;
        }
        .pc-list-item-value {
            font-size: 14px; font-weight: 600; color: var(--text-primary);
            text-align: right; word-break: break-all;
        }

        /* ============================================================
           标签
           ============================================================ */
        .pc-tag {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 9px; border-radius: 6px;
            font-size: 12px; font-weight: 500; line-height: 1.4;
        }
        .pc-tag-green  { background: rgba(16,185,129,0.10); color: #059669; }
        .pc-tag-orange { background: rgba(245,158,11,0.10); color: #d97706; }
        .pc-tag-red    { background: rgba(239,68,68,0.10);  color: #dc2626; }
        .pc-tag-blue   { background: rgba(59,130,246,0.10); color: #2563eb; }
        .pc-tag-gray   { background: rgba(100,116,139,0.10); color: #475569; }
        .pc-tag-purple { background: rgba(168,85,247,0.10);  color: #7e22ce; }
        .pc-tag-yellow { background: rgba(234,179,8,0.12);   color: #a16207; }

        /* ============================================================
           按钮
           ============================================================ */
        .pc-btn {
            display: inline-flex; align-items: center; justify-content: center;
            gap: 6px; height: 36px; padding: 0 16px;
            border-radius: var(--radius-sm);
            font-size: 14px; font-weight: 500;
            text-decoration: none; border: 1px solid transparent;
            cursor: pointer; white-space: nowrap;
            transition: background 0.18s ease, border-color 0.18s ease,
                        color 0.18s ease, box-shadow 0.18s ease;
        }
        .pc-btn-primary {
            background: var(--primary); color: #fff;
            box-shadow: 0 1px 2px rgba(99,102,241,0.25);
        }
        .pc-btn-primary:hover {
            background: var(--primary-dark);
            box-shadow: 0 2px 6px rgba(99,102,241,0.30);
        }
        .pc-btn-secondary {
            background: #fff; color: var(--text-primary);
            border-color: var(--line);
        }
        .pc-btn-secondary:hover {
            background: rgba(99,102,241,0.05);
            border-color: var(--line-strong);
        }
        .pc-btn-danger {
            background: #fff; color: #dc2626;
            border-color: rgba(239,68,68,0.25);
        }
        .pc-btn-danger:hover { background: rgba(239,68,68,0.06); }
        .pc-btn-success {
            background: #10b981; color: #fff;
            box-shadow: 0 1px 2px rgba(16,185,129,0.25);
        }
        .pc-btn-success:hover {
            background: #059669;
            box-shadow: 0 2px 6px rgba(16,185,129,0.30);
        }
        .pc-btn-sm { height: 30px; padding: 0 10px; font-size: 13px; }

        /* ============================================================
           表单
           ============================================================ */
        .pc-form-input,
        .pc-form-textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--line-strong);
            border-radius: var(--radius-sm);
            background: #fff;
            font-size: 14px; color: var(--text-primary);
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .pc-form-input:focus,
        .pc-form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
        }
        .pc-form-label {
            display: block; font-size: 13px; font-weight: 500;
            color: var(--text-primary); margin-bottom: 6px;
        }

        /* ============================================================
           提示条
           ============================================================ */
        .pc-alert {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 16px; border-radius: var(--radius-sm);
            font-size: 14px; line-height: 1.5;
        }
        .pc-alert-info    { background: rgba(59,130,246,0.08);  color: #1d4ed8; }
        .pc-alert-success { background: rgba(16,185,129,0.08);  color: #047857; }
        .pc-alert-error   { background: rgba(239,68,68,0.08);   color: #b91c1c; }
        .pc-alert-warning { background: rgba(245,158,11,0.08);  color: #b45309; }

        /* ============================================================
           空状态
           ============================================================ */
        .pc-empty-state {
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 48px 20px;
            text-align: center;
            color: var(--text-secondary);
            font-size: 14px;
        }
        .pc-empty-state-icon {
            width: 56px; height: 56px; border-radius: var(--radius);
            display: flex; align-items: center; justify-content: center;
            background: rgba(148,163,184,0.10);
            color: var(--text-tertiary);
            font-size: 22px;
            margin-bottom: 14px;
        }

        /* 强制原生控件浅色 */
        input, select, textarea, button { color-scheme: light; }
        html, body { color-scheme: light; }
    </style>

    <?php else: ?>
    <!-- ==================== 手机端样式（后台右上角下拉菜单风格） ==================== -->
    <style>
        /* ============================================================
           移动端：玻璃侧边栏（与前台完全一致）
           ============================================================ */
        .mobile-header {
            position: fixed; top: 0; left: 0; right: 0; height: 56px;
            background: rgba(255, 255, 255, 0.86);
            border-bottom: 1px solid var(--line);
            box-shadow: 0 1px 2px rgba(15,23,42,0.03);
            z-index: 95;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 16px;
        }
        .mobile-header .hamburger {
            width: 38px; height: 38px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: var(--text-primary); background: transparent; border: none;
            transition: background 0.18s ease;
        }
        .mobile-header .hamburger:active { background: rgba(99,102,241,0.10); }

        .mobile-overlay {
            position: fixed; inset: 0; z-index: 98;
            background: rgba(15,23,42,0.32);
            opacity: 0; pointer-events: none;
            transition: opacity 0.28s cubic-bezier(0.22,1,0.36,1);
        }
        .mobile-overlay.active { opacity: 1; pointer-events: auto; }

        .mobile-sidebar {
            position: fixed; top: 0; left: 0; height: 100vh; width: 280px;
            z-index: 99; isolation: isolate;
            background: rgba(255, 255, 255, 0.38);
            border-right: 1px solid rgba(255, 255, 255, 0.55);
            box-shadow:
                inset -2px 0 0 -0.5px rgba(255, 255, 255, 0.92),
                inset -10px 0 18px -12px rgba(255, 255, 255, 0.75),
                inset 0 3px 0 -1px rgba(255, 255, 255, 0.95),
                inset 0 12px 20px -14px rgba(255, 255, 255, 0.65),
                inset 2px 0 0 -1px rgba(255, 255, 255, 0.45),
                inset 0 -28px 40px -30px rgba(255, 255, 255, 0.70),
                1px 0 0 0 rgba(148, 163, 184, 0.20),
                0 10px 40px -18px rgba(15, 23, 42, 0.22);
            display: flex; flex-direction: column; overflow-y: auto;
            transform: translateX(-100%);
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .mobile-sidebar.open { transform: translateX(0); }

        .mobile-sidebar::before {
            content: ''; position: absolute; inset: 0; z-index: -1; pointer-events: none;
            background:
                radial-gradient(ellipse 90% 42% at 18% 8%,
                    rgba(255,255,255,0.62) 0%, rgba(255,255,255,0.28) 28%,
                    rgba(255,255,255,0.08) 52%, rgba(255,255,255,0) 72%),
                radial-gradient(ellipse 60% 28% at 92% 0%,
                    rgba(255,255,255,0.35) 0%, rgba(255,255,255,0.10) 40%,
                    rgba(255,255,255,0) 70%),
                radial-gradient(ellipse 110% 45% at 100% 100%,
                    rgba(96,165,250,0.14) 0%, rgba(139,92,246,0.07) 40%,
                    rgba(255,255,255,0) 74%),
                linear-gradient(180deg,
                    rgba(255,255,255,0.16) 0%, rgba(255,255,255,0.02) 26%,
                    rgba(255,255,255,0.00) 68%, rgba(255,255,255,0.10) 100%);
        }
        .mobile-sidebar::after {
            content: ''; position: absolute; inset: 0; z-index: 1; pointer-events: none;
            background:
                linear-gradient(180deg,
                    rgba(255,255,255,0.85) 0%, rgba(255,255,255,0.35) 1.5%,
                    rgba(255,255,255,0.08) 3%, rgba(255,255,255,0) 5%),
                linear-gradient(135deg,
                    rgba(255,255,255,0.30) 0%, rgba(255,255,255,0.08) 12%,
                    rgba(255,255,255,0) 28%),
                linear-gradient(90deg,
                    rgba(255,255,255,0) calc(100% - 3px),
                    rgba(255,255,255,0.70) calc(100% - 2px),
                    rgba(255,255,255,0.35) calc(100% - 1px),
                    rgba(255,255,255,0.12) 100%);
        }
        .mobile-sidebar-grain {
            position: absolute; inset: 0; z-index: 0; pointer-events: none;
            opacity: 0.35; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='0.5'/%3E%3C/svg%3E");
        }

        .mobile-sidebar-user {
            padding: 20px 20px 16px;
            border-bottom: 1px solid rgba(255,255,255,0.35);
            box-shadow: 0 1px 0 0 rgba(148,163,184,0.10);
            position: relative; z-index: 2;
        }

        .mobile-nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 16px; margin: 2px 12px;
            border-radius: var(--radius-sm);
            color: var(--text-secondary); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all 0.18s ease;
            position: relative; z-index: 2;
        }
        .mobile-nav-item:active {
            background: rgba(255,255,255,0.55);
            color: var(--text-primary);
        }
        .mobile-nav-item.active {
            background: rgba(99,102,241,0.10);
            color: var(--primary); font-weight: 600;
        }
        .mobile-nav-item.active::before {
            content: '';
            position: absolute;
            left: 0; top: 50%;
            transform: translateY(-50%);
            width: 3px; height: 18px;
            border-radius: 0 3px 3px 0;
            background: var(--primary);
        }
        .mobile-nav-item .nav-icon { width: 20px; text-align: center; font-size: 15px; }
        .mobile-nav-section-title {
            font-size: 11px; font-weight: 600; color: var(--text-secondary);
            text-transform: uppercase; letter-spacing: 0.08em;
            padding: 0 20px 8px; opacity: 0.7;
            position: relative; z-index: 2;
        }

        .mobile-sidebar-footer {
            margin-top: auto; padding: 12px 20px 20px;
            border-top: 1px solid rgba(255,255,255,0.35);
            box-shadow: 0 -1px 0 0 rgba(148,163,184,0.10);
            position: relative; z-index: 2;
        }
        .mobile-sidebar-footer a {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: var(--radius-sm);
            color: var(--text-secondary); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all 0.18s;
        }
        .mobile-sidebar-footer a:active { background: rgba(255,255,255,0.42); }
        .mobile-sidebar-footer a.danger { color: #ef4444; }
        .mobile-sidebar-footer a.danger:active { background: rgba(239,68,68,0.10); }

        .mobile-main {
            padding-top: 56px; min-height: 100vh;
            background-color: var(--bg-main);
            background-image:
                radial-gradient(circle at 8% 6%,   rgba(99,102,241,0.20) 0, rgba(99,102,241,0.06) 22%, transparent 46%),
                radial-gradient(circle at 92% 2%,  rgba(56,189,248,0.17) 0, rgba(56,189,248,0.05) 20%, transparent 42%),
                radial-gradient(circle at 96% 46%, rgba(168,85,247,0.14) 0, rgba(168,85,247,0.04) 24%, transparent 48%),
                radial-gradient(circle at 4% 78%,  rgba(34,211,238,0.13) 0, rgba(34,211,238,0.04) 22%, transparent 44%),
                radial-gradient(circle at 78% 96%, rgba(244,114,182,0.11) 0, rgba(244,114,182,0.03) 20%, transparent 42%);
            background-attachment: fixed;
            background-repeat: no-repeat;
        }
        .mobile-container { padding: 16px; max-width: 100%; }
    
        /* ============================================================
           移动端内容区 · 设计系统（与 PC 端同一套令牌）
           ============================================================ */

        /* --- 卡片：覆盖 Tailwind 的 bg-white rounded-xl shadow-sm --- */
        .mobile-main .bg-white.rounded-xl,
        .mobile-main .bg-white.rounded-2xl,
        .mobile-main .bg-white.rounded-lg {
            background: #ffffff !important;
            border: 1px solid var(--line) !important;
            border-radius: var(--radius) !important;
            box-shadow: var(--elev-1) !important;
        }

        /* --- 去掉 Tailwind 的硬边框 --- */
        .mobile-main .border-gray-100 {
            border-color: var(--line) !important;
        }
        .mobile-main .border-gray-200 {
            border-color: var(--line-strong) !important;
        }

        /* --- 圆角统一 --- */
        .mobile-main .rounded-xl { border-radius: var(--radius) !important; }
        .mobile-main .rounded-2xl { border-radius: var(--radius-lg) !important; }
        .mobile-main .rounded-lg { border-radius: var(--radius-sm) !important; }

        /* --- 阴影统一 --- */
        .mobile-main .shadow-sm { box-shadow: var(--elev-1) !important; }
        .mobile-main .shadow-md { box-shadow: var(--elev-2) !important; }
        .mobile-main .shadow-lg { box-shadow: var(--elev-3) !important; }

        /* --- 文字颜色统一 --- */
        .mobile-main .text-gray-800 { color: var(--text-primary) !important; }
        .mobile-main .text-gray-700 { color: var(--text-primary) !important; }
        .mobile-main .text-gray-600 { color: var(--text-secondary) !important; }
        .mobile-main .text-gray-500 { color: var(--text-secondary) !important; }
        .mobile-main .text-gray-400 { color: var(--text-tertiary) !important; }

        /* --- 移动端统计卡片 --- */
        .mobile-stat {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            padding: 14px 12px;
            box-shadow: var(--elev-1);
            text-align: center;
        }
        .mobile-stat-value {
            font-size: 20px; font-weight: 700;
            color: var(--text-primary); line-height: 1.1;
            letter-spacing: -0.02em;
        }
        .mobile-stat-label {
            font-size: 11px; color: var(--text-secondary); margin-top: 4px;
        }

        /* --- 移动端快捷入口 --- */
        .mobile-quick {
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 8px; padding: 14px 8px;
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--elev-1);
            text-decoration: none;
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .mobile-quick:active {
            box-shadow: var(--elev-2);
            border-color: var(--line-strong);
        }
        .mobile-quick-icon {
            width: 40px; height: 40px; border-radius: var(--radius-sm);
            display: flex; align-items: center; justify-content: center;
            font-size: 17px;
        }
        .mobile-quick-label {
            font-size: 12px; font-weight: 500; color: var(--text-primary);
        }

        /* --- 移动端列表项 --- */
        .mobile-list-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid var(--line);
        }
        .mobile-list-item:last-child { border-bottom: none; }
        .mobile-list-label {
            font-size: 13px; color: var(--text-secondary);
        }
        .mobile-list-value {
            font-size: 14px; font-weight: 600; color: var(--text-primary);
            text-align: right; word-break: break-all;
        }

        /* --- 移动端按钮 --- */
        .mobile-btn {
            display: inline-flex; align-items: center; justify-content: center;
            gap: 6px; height: 38px; padding: 0 16px;
            border-radius: var(--radius-sm);
            font-size: 14px; font-weight: 500;
            text-decoration: none; border: 1px solid transparent;
            cursor: pointer; white-space: nowrap;
            transition: background 0.18s ease, border-color 0.18s ease;
        }
        .mobile-btn-primary {
            background: var(--primary); color: #fff;
            box-shadow: 0 1px 2px rgba(99,102,241,0.25);
        }
        .mobile-btn-primary:active { background: var(--primary-dark); }
        .mobile-btn-secondary {
            background: #fff; color: var(--text-primary);
            border-color: var(--line);
        }
        .mobile-btn-secondary:active { background: rgba(99,102,241,0.05); }
        .mobile-btn-block { width: 100%; }

        /* --- 移动端表单 --- */
        .mobile-main input[type="text"],
        .mobile-main input[type="password"],
        .mobile-main input[type="email"],
        .mobile-main input[type="url"],
        .mobile-main input[type="number"],
        .mobile-main textarea,
        .mobile-main select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--line-strong);
            border-radius: var(--radius-sm);
            background: #fff;
            font-size: 14px;
            color: var(--text-primary);
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .mobile-main input:focus,
        .mobile-main textarea:focus,
        .mobile-main select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
        }

        /* --- 移动端标签 --- */
        .mobile-tag {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 9px; border-radius: 6px;
            font-size: 11px; font-weight: 500; line-height: 1.4;
        }
        .mobile-tag-green  { background: rgba(16,185,129,0.10); color: #059669; }
        .mobile-tag-orange { background: rgba(245,158,11,0.10); color: #d97706; }
        .mobile-tag-red    { background: rgba(239,68,68,0.10);  color: #dc2626; }
        .mobile-tag-blue   { background: rgba(59,130,246,0.10); color: #2563eb; }
        .mobile-tag-gray   { background: rgba(100,116,139,0.10); color: #475569; }

        /* --- 移动端空状态 --- */
        .mobile-empty {
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 40px 20px;
            text-align: center;
            color: var(--text-secondary);
            font-size: 13px;
        }
        .mobile-empty-icon {
            width: 52px; height: 52px; border-radius: var(--radius);
            display: flex; align-items: center; justify-content: center;
            background: rgba(148,163,184,0.10);
            color: var(--text-tertiary);
            font-size: 20px;
            margin-bottom: 12px;
        }

        /* --- 移动端分隔线 --- */
        .mobile-main hr,
        .mobile-main .border-t {
            border-color: var(--line) !important;
        }
</style>

    <!-- ==================== 手机端样式（后台右上角下拉菜单风格） ==================== -->
    <style>
</style>
    <?php endif; ?>
</head>

<?php if (!$is_mobile): ?>
<!-- ==================== 电脑端界面 ==================== -->
<body style="background-color: var(--bg-main); background-image:
        radial-gradient(circle at 8% 6%,   rgba(99, 102, 241, 0.20) 0, rgba(99, 102, 241, 0.06) 22%, transparent 46%),
        radial-gradient(circle at 92% 2%,  rgba(56, 189, 248, 0.17) 0, rgba(56, 189, 248, 0.05) 20%, transparent 42%),
        radial-gradient(circle at 96% 46%, rgba(168, 85, 247, 0.14) 0, rgba(168, 85, 247, 0.04) 24%, transparent 48%),
        radial-gradient(circle at 4% 78%,  rgba(34, 211, 238, 0.13) 0, rgba(34, 211, 238, 0.04) 22%, transparent 44%),
        radial-gradient(circle at 78% 96%, rgba(244, 114, 182, 0.11) 0, rgba(244, 114, 182, 0.03) 20%, transparent 42%);
        background-attachment: fixed; background-repeat: no-repeat;">
    <!-- 左侧导航栏 -->
    <aside class="pc-sidebar">
        <!-- 噪点纹理层（清晰玻璃的材质感） -->
        <div class="pc-sidebar-grain"></div>
        <div class="pc-sidebar-user">
            <div class="flex items-center gap-3">
                <?php
                $avatar_url = !empty($user_avatar) ? $user_avatar : ($_SESSION['user_qq'] ? "https://q1.qlogo.cn/g?b=qq&nk=" . $_SESSION['user_qq'] . "&s=640" : '');
                ?>
                <?php if ($avatar_url): ?>
                    <img src="<?php echo htmlspecialchars($avatar_url); ?>" alt="" class="avatar" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <?php endif; ?>
                <div class="avatar-fallback" style="display:none;width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,#6366f1,#8b5cf6);align-items:center;justify-content:center;color:white;">
                    <i class="fas fa-user" style="font-size:20px"></i>
                </div>
                <div>
                    <div class="name"><?php echo htmlspecialchars($_SESSION['user_nickname'] ?? ''); ?></div>
                    <div class="level"><?php echo $user_level; ?></div>
                </div>
            </div>
        </div>
        <nav class="pc-nav-section flex-1">
            <div class="pc-nav-section-title">用户中心</div>
            <a href="index.php" class="pc-nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-user nav-icon"></i><span>个人详情</span>
            </a>
            <a href="apply_key.php" class="pc-nav-item <?php echo $current_page == 'apply_key.php' ? 'active' : ''; ?>">
                <i class="fas fa-key nav-icon"></i><span>API密钥</span>
            </a>
            <a href="profile.php" class="pc-nav-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <i class="fas fa-edit nav-icon"></i><span>修改资料</span>
            </a>
            <a href="feedback.php" class="pc-nav-item <?php echo $current_page == 'feedback.php' ? 'active' : ''; ?>">
                <i class="fas fa-comment-dots nav-icon"></i><span>问题反馈</span>
            </a>
            <a href="api_log.php" class="pc-nav-item <?php echo $current_page == 'api_log.php' ? 'active' : ''; ?>">
                <i class="fas fa-history nav-icon"></i><span>调用记录</span>
            </a>
            <?php if ($user_is_sponsor): ?>
            <a href="sponsor.php" class="pc-nav-item <?php echo $current_page == 'sponsor.php' ? 'active' : ''; ?>">
                <i class="fas fa-crown nav-icon"></i><span>赞助中心</span>
            </a>
            <?php endif; ?>
        </nav>
        <div class="pc-sidebar-footer">
            <a href="../index.php"><i class="fas fa-home" style="width:20px;text-align:center"></i>返回首页</a>
            <a href="logout.php" style="margin-top:4px"><i class="fas fa-sign-out-alt" style="width:20px;text-align:center"></i>退出登录</a>
        </div>
    </aside>

    <!-- 顶部导航栏 -->
    <header class="pc-topbar">
        <div class="pc-topbar-title">
            <?php
            $page_titles = ['index.php' => '个人详情', 'apply_key.php' => 'API密钥管理', 'profile.php' => '修改资料', 'feedback.php' => '问题反馈', 'api_log.php' => 'API调用记录', 'sponsor.php' => '赞助中心'];
            echo $page_titles[$current_page] ?? '用户中心';
            ?>
        </div>
        <div class="pc-topbar-right">
            <a href="../index.php" style="font-size:14px;color:var(--text-secondary);text-decoration:none;">
                <i class="fas fa-external-link-alt mr-1"></i>前台首页
            </a>

            <!-- 用户下拉菜单 -->
            <div class="relative" style="position:relative;">
                <button id="userMenuBtn" onclick="toggleUserMenu(event)"
                        style="display:flex;align-items:center;gap:8px;padding:4px 8px;border-radius:10px;
                               background:transparent;border:none;cursor:pointer;
                               transition:background 0.18s ease;">
                    <?php if ($avatar_url): ?>
                        <img src="<?php echo htmlspecialchars($avatar_url); ?>" alt="" class="pc-topbar-avatar" onerror="this.style.display='none'">
                    <?php else: ?>
                        <div class="pc-topbar-avatar" style="display:flex;align-items:center;justify-content:center;color:#fff;">
                            <i class="fas fa-user" style="font-size:14px"></i>
                        </div>
                    <?php endif; ?>
                    <span class="hidden md:block" style="font-size:14px;font-weight:500;color:var(--text-primary);">
                        <?php echo htmlspecialchars($_SESSION['user_nickname'] ?? ''); ?>
                    </span>
                    <i class="fas fa-chevron-down" style="font-size:10px;color:var(--text-secondary);"></i>
                </button>

                <div id="userMenu" class="user-dropdown">
                    <div class="user-dropdown-header">
                        <div class="name"><?php echo htmlspecialchars($_SESSION['user_nickname'] ?? ''); ?></div>
                        <div class="level"><?php echo $user_level; ?></div>
                    </div>
                    <div style="padding:6px 0;">
                        <a href="index.php" class="user-dropdown-item">
                            <i class="fas fa-user"></i>个人详情
                        </a>
                        <a href="profile.php" class="user-dropdown-item">
                            <i class="fas fa-edit"></i>修改资料
                        </a>
                        <a href="profile.php?tab=password" class="user-dropdown-item">
                            <i class="fas fa-lock"></i>修改密码
                        </a>
                        <a href="api_log.php" class="user-dropdown-item">
                            <i class="fas fa-history"></i>调用记录
                        </a>
                        <div class="user-dropdown-divider"></div>
                        <a href="../index.php" class="user-dropdown-item">
                            <i class="fas fa-home"></i>返回首页
                        </a>
                        <a href="logout.php" class="user-dropdown-item danger">
                            <i class="fas fa-sign-out-alt"></i>退出登录
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- 主内容区 -->
    <main class="pc-main">
        <div class="pc-content">

<?php else: ?>
<!-- ==================== 手机端界面（玻璃侧边栏，与前台一致） ==================== -->
<body class="min-h-screen">
    <!-- 遮罩 -->
    <div id="mobileOverlay" class="mobile-overlay" onclick="toggleMobileSidebar()"></div>

    <!-- 玻璃侧边栏 -->
    <aside id="mobileSidebar" class="mobile-sidebar">
        <div class="mobile-sidebar-grain"></div>

        <!-- 用户区 -->
        <div class="mobile-sidebar-user">
            <div class="flex items-center gap-3">
                <?php
                $mobile_avatar_url = !empty($user_avatar) ? $user_avatar : ($_SESSION['user_qq'] ? "https://q1.qlogo.cn/g?b=qq&nk=" . $_SESSION['user_qq'] . "&s=640" : '');
                ?>
                <div class="w-14 h-14 rounded-2xl overflow-hidden flex items-center justify-center flex-shrink-0"
                     style="background: linear-gradient(135deg,#6366f1,#8b5cf6);">
                    <?php if ($mobile_avatar_url): ?>
                        <img src="<?php echo htmlspecialchars($mobile_avatar_url); ?>" alt=""
                             class="w-full h-full object-cover"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <i class="fas fa-user text-white hidden" style="font-size:20px"></i>
                    <?php else: ?>
                        <i class="fas fa-user text-white" style="font-size:20px"></i>
                    <?php endif; ?>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold truncate" style="color: var(--text-primary);">
                        <?php echo htmlspecialchars($_SESSION['user_nickname'] ?? ''); ?>
                    </p>
                    <p class="text-xs mt-0.5" style="color: var(--text-secondary);"><?php echo $user_level; ?></p>
                </div>
            </div>
        </div>

        <!-- 导航 -->
        <nav class="flex-1 py-3">
            <p class="mobile-nav-section-title">用户中心</p>
            <a href="index.php" class="mobile-nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-user nav-icon"></i><span>个人详情</span>
            </a>
            <a href="apply_key.php" class="mobile-nav-item <?php echo $current_page == 'apply_key.php' ? 'active' : ''; ?>">
                <i class="fas fa-key nav-icon"></i><span>API密钥</span>
            </a>
            <a href="profile.php" class="mobile-nav-item <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <i class="fas fa-edit nav-icon"></i><span>修改资料</span>
            </a>
            <a href="feedback.php" class="mobile-nav-item <?php echo $current_page == 'feedback.php' ? 'active' : ''; ?>">
                <i class="fas fa-comment-dots nav-icon"></i><span>问题反馈</span>
            </a>
            <a href="api_log.php" class="mobile-nav-item <?php echo $current_page == 'api_log.php' ? 'active' : ''; ?>">
                <i class="fas fa-history nav-icon"></i><span>调用记录</span>
            </a>
            <?php if ($user_is_sponsor): ?>
            <a href="sponsor.php" class="mobile-nav-item <?php echo $current_page == 'sponsor.php' ? 'active' : ''; ?>">
                <i class="fas fa-crown nav-icon"></i><span>赞助中心</span>
            </a>
            <?php endif; ?>
        </nav>

        <!-- 底部 -->
        <div class="mobile-sidebar-footer">
            <a href="../index.php"><i class="fas fa-home" style="width:20px;text-align:center"></i>返回首页</a>
            <a href="logout.php" class="danger"><i class="fas fa-sign-out-alt" style="width:20px;text-align:center"></i>退出登录</a>
        </div>
    </aside>

    <!-- 顶栏 -->
    <header class="mobile-header">
        <div class="flex items-center gap-2">
            <button class="hamburger" onclick="toggleMobileSidebar()" aria-label="菜单">
                <i class="fas fa-bars" style="font-size:18px"></i>
            </button>
            <a href="../index.php" class="text-base font-bold" style="color: var(--text-primary);">
                <?php echo htmlspecialchars($config['site_name']); ?>
            </a>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($mobile_avatar_url): ?>
                <img src="<?php echo htmlspecialchars($mobile_avatar_url); ?>" alt=""
                     class="w-8 h-8 rounded-full object-cover"
                     style="border:1.5px solid rgba(99,102,241,0.15)"
                     onerror="this.style.display='none'">
            <?php endif; ?>
        </div>
    </header>

    <script>
    // 用户下拉菜单
    function toggleUserMenu(e) {
        if (e) e.stopPropagation();
        var m = document.getElementById('userMenu');
        var b = document.getElementById('userMenuBtn');
        if (!m) return;
        var open = m.classList.toggle('open');
        if (b) b.style.background = open ? 'rgba(99,102,241,0.08)' : 'transparent';
    }
    document.addEventListener('click', function (e) {
        var m = document.getElementById('userMenu');
        var b = document.getElementById('userMenuBtn');
        if (!m || !b) return;
        if (!m.contains(e.target) && !b.contains(e.target)) {
            m.classList.remove('open');
            b.style.background = 'transparent';
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var m = document.getElementById('userMenu');
            var b = document.getElementById('userMenuBtn');
            if (m) m.classList.remove('open');
            if (b) b.style.background = 'transparent';
        }
    });

    function toggleMobileSidebar() {
        var sb = document.getElementById('mobileSidebar');
        var ov = document.getElementById('mobileOverlay');
        if (!sb) return;
        var open = sb.classList.toggle('open');
        if (ov) ov.classList.toggle('active', open);
        document.body.style.overflow = open ? 'hidden' : '';
    }
    </script>

    <!-- 手机端主内容区 -->
    <main class="mobile-main">
        <div class="mobile-container">
<?php endif; ?>
