<?php
if (!defined('IN_USER')) {
    exit('禁止直接访问');
}
session_start();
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

$avatar_url = !empty($user_avatar) ? $user_avatar : (!empty($_SESSION['user_qq']) ? "https://q1.qlogo.cn/g?b=qq&nk=" . $_SESSION['user_qq'] . "&s=640" : '');

$page_titles = [
    'index.php' => '个人详情',
    'apply_key.php' => 'API密钥',
    'profile.php' => '修改资料',
    'feedback.php' => '问题反馈',
    'api_log.php' => '调用记录',
    'sponsor.php' => '赞助中心',
];
$page_title = $page_titles[$current_page] ?? '用户中心';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['site_name']); ?> - <?php echo $page_title; ?></title>
    <meta name="description" content="繁星API用户中心">
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <style>
        :root {
            --bg-main: #f9fafb;
            --bg-card: #ffffff;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --border-color: #f3f4f6;
            --primary: #3b82f6;
            --primary-light: #eff6ff;
            --primary-dark: #2563eb;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        body {
            min-height: 100vh;
            color: var(--text-primary);
            background: var(--bg-main);
        }
        a { color: var(--primary); text-decoration: none; }
        a:hover { color: var(--primary-dark); }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
        img { max-width: 100%; height: auto; }

        /* 通用工具类（替代部分 Tailwind 写法） */
        .container { max-width: 1200px; margin: 0 auto; padding: 0 1rem; }
        .flex { display: flex; }
        .inline-flex { display: inline-flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .justify-center { justify-content: center; }
        .gap-2 { gap: 0.5rem; }
        .gap-3 { gap: 0.75rem; }
        .gap-4 { gap: 1rem; }
        .flex-1 { flex: 1; }
        .hidden { display: none; }
        .text-sm { font-size: 0.875rem; }
        .text-base { font-size: 1rem; }
        .text-lg { font-size: 1.125rem; }
        .text-xl { font-size: 1.25rem; }
        .font-medium { font-weight: 500; }
        .font-semibold { font-weight: 600; }
        .font-bold { font-weight: 700; }
        .rounded-lg { border-radius: 0.5rem; }
        .rounded-xl { border-radius: 0.75rem; }
        .rounded-full { border-radius: 9999px; }
        .text-center { text-align: center; }
        .truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .min-w-0 { min-width: 0; }
        .relative { position: relative; }
        .w-full { width: 100%; }
        .space-y-2 > * + * { margin-top: 0.5rem; }
        .space-y-3 > * + * { margin-top: 0.75rem; }
        .space-y-4 > * + * { margin-top: 1rem; }
        .space-y-6 > * + * { margin-top: 1.5rem; }
        .grid { display: grid; }
        .grid-cols-1 { grid-template-columns: 1fr; }
        .grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
        .grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
        .grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
        .col-span-1 { grid-column: span 1; }
        .col-span-2 { grid-column: span 2; }
        .p-2 { padding: 0.5rem; }
        .p-3 { padding: 0.75rem; }
        .p-4 { padding: 1rem; }
        .p-6 { padding: 1.5rem; }
        .px-2 { padding-left: 0.5rem; padding-right: 0.5rem; }
        .px-3 { padding-left: 0.75rem; padding-right: 0.75rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .py-1 { padding-top: 0.25rem; padding-bottom: 0.25rem; }
        .py-1\.5 { padding-top: 0.375rem; padding-bottom: 0.375rem; }
        .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
        .py-3 { padding-top: 0.75rem; padding-bottom: 0.75rem; }
        .mb-2 { margin-bottom: 0.5rem; }
        .mb-3 { margin-bottom: 0.75rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-5 { margin-bottom: 1.25rem; }
        .mb-6 { margin-bottom: 1.5rem; }
        .mb-8 { margin-bottom: 2rem; }
        .mt-2 { margin-top: 0.5rem; }
        .mt-4 { margin-top: 1rem; }
        .mt-6 { margin-top: 1.5rem; }
        .ml-1 { margin-left: 0.25rem; }
        .ml-2 { margin-left: 0.5rem; }
        .ml-3 { margin-left: 0.75rem; }
        .ml-auto { margin-left: auto; }
        .mr-1 { margin-right: 0.25rem; }
        .mr-2 { margin-right: 0.5rem; }
        .mr-3 { margin-right: 0.75rem; }
        .mx-auto { margin-left: auto; margin-right: auto; }
        .bg-white { background: #fff; }
        .bg-gray-50 { background: #f9fafb; }
        .text-gray-400 { color: #9ca3af; }
        .text-gray-500 { color: #6b7280; }
        .text-gray-600 { color: #4b5563; }
        .text-gray-700 { color: #374151; }
        .text-gray-800 { color: #1f2937; }
        .text-primary { color: var(--primary); }
        .text-success { color: var(--success); }
        .text-danger { color: var(--danger); }
        .text-warning { color: var(--warning); }
        .shadow-sm { box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .shadow { box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); }
        .shadow-md { box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); }
        .shadow-lg { box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .border { border: 1px solid var(--border-color); }
        .border-t { border-top: 1px solid var(--border-color); }
        .border-b { border-bottom: 1px solid var(--border-color); }
        .border-primary\/30 { border-color: rgba(59,130,246,0.3); }

        @media (min-width: 640px) {
            .sm\:grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
            .sm\:flex-row { flex-direction: row; }
            .sm\:gap-4 { gap: 1rem; }
            .sm\:p-6 { padding: 1.5rem; }
        }
        @media (min-width: 1024px) {
            .lg\:ml-\[260px\] { margin-left: 260px; }
            .lg\:hidden { display: none; }
        }
        @media (max-width: 1023px) {
            .lg\:block { display: block; }
        }

        .uc-topbar {
            position: fixed; top: 0; left: 0; right: 0; height: 64px;
            background: #ffffff;
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            display: flex; align-items: center; padding: 0 1rem;
            z-index: 50;
        }
        .uc-topbar-menu-btn {
            width: 36px; height: 36px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: var(--text-secondary); background: transparent; border: none;
            cursor: pointer; margin-right: 12px; transition: all 0.15s;
        }
        .uc-topbar-menu-btn:hover { background: var(--bg-main); color: var(--text-primary); }
        .uc-topbar-logo {
            font-size: 1.125rem; font-weight: 700; color: var(--text-primary);
            text-decoration: none; display: flex; align-items: center; gap: 8px;
        }
        .uc-topbar-logo:hover { color: var(--primary); }
        .uc-topbar-right { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .uc-topbar-link {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 12px; border-radius: 8px;
            color: var(--text-secondary); font-size: 0.875rem;
            text-decoration: none; transition: all 0.15s;
        }
        .uc-topbar-link:hover { background: var(--bg-main); color: var(--text-primary); }
        .uc-topbar-avatar {
            width: 36px; height: 36px; border-radius: 50%; object-fit: cover;
            border: 1.5px solid var(--border-color); background: var(--primary-light);
        }
        .uc-topbar-avatar-fallback {
            width: 36px; height: 36px; border-radius: 50%;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center;
        }

        .uc-sidebar-overlay {
            position: fixed; inset: 0; background: rgba(15,23,42,0.25);
            z-index: 60; opacity: 0; pointer-events: none; transition: opacity 0.2s;
        }
        .uc-sidebar-overlay.open { opacity: 1; pointer-events: auto; }
        .uc-sidebar {
            position: fixed; top: 0; left: -280px; width: 280px; height: 100vh;
            background: #ffffff;
            border-right: 1px solid var(--border-color);
            box-shadow: 4px 0 12px -4px rgba(0,0,0,0.06);
            z-index: 70; display: flex; flex-direction: column;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-y: auto;
        }
        .uc-sidebar.open { left: 0; }
        .uc-sidebar-header {
            padding: 20px; border-bottom: 1px solid var(--border-color);
            display: flex; align-items: center; gap: 12px;
        }
        .uc-sidebar-avatar {
            width: 48px; height: 48px; border-radius: 12px; object-fit: cover;
            background: var(--primary-light);
        }
        .uc-sidebar-avatar-fallback {
            width: 48px; height: 48px; border-radius: 12px;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-size: 20px;
        }
        .uc-sidebar-name { font-size: 15px; font-weight: 600; color: var(--text-primary); }
        .uc-sidebar-level { font-size: 12px; color: var(--text-secondary); margin-top: 2px; }
        .uc-sidebar-section { padding: 16px 12px; }
        .uc-sidebar-title {
            font-size: 11px; font-weight: 600; color: var(--text-secondary);
            text-transform: uppercase; letter-spacing: 0.06em;
            padding: 0 12px 8px; opacity: 0.7;
        }
        .uc-sidebar-link {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; border-radius: 8px;
            color: var(--text-secondary); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all 0.15s;
        }
        .uc-sidebar-link i { width: 20px; text-align: center; font-size: 14px; }
        .uc-sidebar-link:hover { background: var(--bg-main); color: var(--text-primary); }
        .uc-sidebar-link.active { background: var(--primary-light); color: var(--primary); }
        .uc-sidebar-footer { margin-top: auto; padding: 16px; border-top: 1px solid var(--border-color); }
        .uc-sidebar-footer a {
            display: flex; align-items: center; gap: 10px; padding: 10px 12px;
            border-radius: 8px; color: var(--danger); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all 0.15s;
        }
        .uc-sidebar-footer a:hover { background: #fef2f2; }

        .uc-main { padding-top: 80px; min-height: 100vh; }
        .uc-content { max-width: 1200px; margin: 0 auto; padding: 24px 1rem 48px; }

        @media (min-width: 1024px) {
            .uc-sidebar {
                left: 0; box-shadow: none;
            }
            .uc-sidebar-overlay { display: none; }
            .uc-sidebar-close-btn { display: none; }
            .uc-topbar { left: 280px; }
            .uc-main { padding-top: 80px; padding-left: 280px; }
        }

        .uc-card {
            background: #fff;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .uc-card-header {
            padding: 16px 20px; border-bottom: 1px solid var(--border-color);
            display: flex; align-items: center; gap: 10px;
        }
        .uc-card-header h3 { font-size: 15px; font-weight: 600; color: var(--text-primary); }
        .uc-card-header-icon {
            width: 32px; height: 32px; border-radius: 8px;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-size: 14px;
        }
        .uc-card-body { padding: 20px; }

        .uc-stat-card {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 12px; padding: 20px;
            display: flex; align-items: center; gap: 16px;
            transition: all 0.2s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .uc-stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); transform: translateY(-1px); }
        .uc-stat-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 20px;
        }
        .uc-stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); line-height: 1; }
        .uc-stat-label { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }

        .uc-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 500;
            border: none; cursor: pointer; transition: all 0.15s;
            text-decoration: none; line-height: 1.25;
        }
        .uc-btn-primary { background: var(--primary); color: #fff; box-shadow: 0 1px 2px rgba(59,130,246,0.3); }
        .uc-btn-primary:hover { background: var(--primary-dark); box-shadow: 0 4px 8px rgba(59,130,246,0.3); transform: translateY(-1px); }
        .uc-btn-secondary { background: var(--bg-main); color: var(--text-primary); border: 1px solid #e5e7eb; }
        .uc-btn-secondary:hover { background: #e5e7eb; }
        .uc-btn-danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .uc-btn-danger:hover { background: #fee2e2; }
        .uc-btn-success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
        .uc-btn-success:hover { background: #d1fae5; }

        .uc-input {
            width: 100%; padding: 10px 14px;
            border: 1px solid #e5e7eb; border-radius: 8px;
            font-size: 14px; color: var(--text-primary); background: #fff;
            transition: all 0.15s; outline: none;
        }
        .uc-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
        .uc-label { display: block; font-size: 13px; font-weight: 500; color: var(--text-primary); margin-bottom: 6px; }

        .uc-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;
        }
        .uc-badge-green { background: #ecfdf5; color: #059669; }
        .uc-badge-red { background: #fef2f2; color: #dc2626; }
        .uc-badge-orange { background: #fffbeb; color: #d97706; }
        .uc-badge-yellow { background: #fffbeb; color: #d97706; }
        .uc-badge-gray { background: var(--bg-main); color: #4b5563; }
        .uc-badge-blue { background: var(--primary-light); color: #2563eb; }

        .uc-alert {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 16px; border-radius: 8px; font-size: 14px;
            margin-bottom: 16px; border: 1px solid transparent;
        }
        .uc-alert-success { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
        .uc-alert-error { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .uc-alert-info { background: var(--primary-light); color: #2563eb; border-color: #bfdbfe; }
        .uc-alert-warning { background: #fffbeb; color: #d97706; border-color: #fde68a; }

        .uc-list-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 12px 0; border-bottom: 1px solid var(--border-color);
        }
        .uc-list-item:last-child { border-bottom: none; }
        .uc-list-label { font-size: 13px; color: var(--text-secondary); }
        .uc-list-value { font-size: 14px; font-weight: 500; color: var(--text-primary); }

        .uc-table {
            width: 100%; border-collapse: separate; border-spacing: 0;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        .uc-table th {
            background: var(--bg-main); color: var(--text-secondary);
            font-weight: 600; text-align: left; padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em;
        }
        .uc-table td {
            padding: 14px 16px; border-bottom: 1px solid var(--border-color);
            color: var(--text-primary); font-size: 14px; background: transparent;
        }
        .uc-table tr:hover td { background: var(--bg-main); }
        .uc-table tr:last-child td { border-bottom: none; }

        .uc-empty {
            text-align: center; padding: 48px 24px; color: var(--text-secondary);
        }
        .uc-empty-icon {
            width: 64px; height: 64px; border-radius: 16px;
            background: var(--bg-main); display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px; font-size: 24px; color: #9ca3af;
        }

        .uc-banner {
            background: linear-gradient(135deg, #3b82f6, #60a5fa, #93c5fd);
            border-radius: 16px; padding: 24px 28px; color: #fff;
            display: flex; align-items: center; justify-content: space-between;
            gap: 16px;
            position: relative; overflow: hidden;
        }
        .uc-banner::before { content: none; }
        .uc-banner h2 { font-size: 20px; font-weight: 700; }
        .uc-banner p { font-size: 13px; opacity: 0.85; margin-top: 4px; }
        .uc-banner-btn {
            background: rgba(255,255,255,0.2); color: #fff;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 500;
            cursor: pointer; transition: all 0.15s; text-decoration: none;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .uc-banner-btn:hover { background: rgba(255,255,255,0.3); }

        .uc-banner-glass {
            background: linear-gradient(135deg, #3b82f6, #60a5fa, #93c5fd);
            border-radius: 16px;
            box-shadow: 0 8px 24px -8px rgba(59,130,246,0.30);
        }
        .uc-banner-glass::before { content: none; }
        .uc-banner-glass::after { content: none; }

        .uc-modal-overlay {
            position: fixed; inset: 0; background: rgba(15,23,42,0.3);
            z-index: 200; display: flex; align-items: center; justify-content: center;
        }
        .uc-modal-box {
            background: #fff;
            border-radius: 16px; width: 100%; max-width: 440px;
            padding: 24px;
            box-shadow: 0 24px 48px -12px rgba(0,0,0,0.18);
        }

        .uc-mobile-menu {
            position: absolute; right: 8px; top: 60px;
            background: #fff; border: 1px solid var(--border-color);
            border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
            width: 220px; z-index: 100; overflow: hidden;
        }
        .uc-mobile-menu-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; color: var(--text-primary); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all 0.15s;
        }
        .uc-mobile-menu-item:hover { background: var(--bg-main); }
        .uc-mobile-menu-item.active { background: var(--primary-light); color: var(--primary); }
        .uc-mobile-menu-item i { width: 16px; text-align: center; font-size: 13px; opacity: 0.7; }
        .uc-mobile-menu-divider { height: 1px; background: var(--border-color); margin: 4px 0; }

        .pc-card, .pc-stat-card, .pc-list-card {
            background: #fff;
            border: 1px solid var(--border-color, #f3f4f6); border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .pc-card-header, .pc-stat-header { padding: 16px 20px; border-bottom: 1px solid var(--border-color, #f3f4f6); display: flex; align-items: center; gap: 10px; }
        .pc-card-header h3, .pc-card-header h2 { font-size: 15px; font-weight: 600; color: var(--text-primary, #1f2937); }
        .pc-card-body { padding: 20px; }
        .pc-card-footer { padding: 14px 20px; border-top: 1px solid var(--border-color, #f3f4f6); background: #f9fafb; }

        .pc-stat-card { display: flex; align-items: center; gap: 16px; padding: 20px; }
        .pc-stat-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .pc-stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary, #1f2937); line-height: 1; }
        .pc-stat-label { font-size: 13px; color: var(--text-secondary, #6b7280); margin-top: 4px; }

        .card-icon { width: 32px; height: 32px; border-radius: 8px; background: var(--primary-light, #eff6ff); color: var(--primary, #3b82f6); display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }

        .pc-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 500; border: 1px solid transparent; cursor: pointer; transition: all 0.15s; text-decoration: none; line-height: 1.25; background: #fff; color: var(--text-primary, #1f2937); }
        .pc-btn-primary { background: var(--primary, #3b82f6); color: #fff; border-color: var(--primary, #3b82f6); box-shadow: 0 1px 2px rgba(59,130,246,0.3); }
        .pc-btn-primary:hover { background: var(--primary-dark, #2563eb); border-color: var(--primary-dark, #2563eb); box-shadow: 0 4px 8px rgba(59,130,246,0.3); transform: translateY(-1px); color: #fff; }
        .pc-btn-secondary { background: #f3f4f6; color: var(--text-primary, #1f2937); border-color: #e5e7eb; }
        .pc-btn-secondary:hover { background: #e5e7eb; }
        .pc-btn-danger { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .pc-btn-danger:hover { background: #fee2e2; color: #dc2626; }
        .pc-btn-success { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
        .pc-btn-success:hover { background: #d1fae5; color: #059669; }
        .pc-btn-warning { background: #fffbeb; color: #d97706; border-color: #fde68a; }
        .pc-btn-warning:hover { background: #fef3c7; }

        .pc-alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 16px; border-radius: 8px; font-size: 14px; margin-bottom: 16px; border: 1px solid transparent; }
        .pc-alert-success { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
        .pc-alert-error, .pc-alert-danger { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .pc-alert-info { background: var(--primary-light, #eff6ff); color: #2563eb; border-color: #bfdbfe; }
        .pc-alert-warning { background: #fffbeb; color: #d97706; border-color: #fde68a; }
