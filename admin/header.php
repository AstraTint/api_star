<?php
if (!defined('IN_ADMIN')){
    exit('禁止直接访问');
}
require_once '../config.php';

// 获取当前页面文件名
$current_page = basename($_SERVER['PHP_SELF']);

// 导航配置
$nav_items = [
    ['id' => 'dashboard', 'label' => '首页', 'icon' => 'fa-tachometer-alt', 'href' => 'index.php', 'pages' => ['index.php']],
    ['id' => 'api', 'label' => 'API管理', 'icon' => 'fa-th-list', 'href' => 'api_manage.php', 'pages' => ['api_manage.php', 'api_edit.php']],
    ['id' => 'user', 'label' => '用户管理', 'icon' => 'fa-users', 'href' => 'user_manage.php', 'pages' => ['user_manage.php']],
    ['id' => 'key', 'label' => 'API KEY', 'icon' => 'fa-key', 'href' => 'key_manage.php', 'pages' => ['key_manage.php']],
    ['id' => 'link', 'label' => '友链管理', 'icon' => 'fa-link', 'href' => 'link_manage.php', 'pages' => ['link_manage.php', 'link_edit.php']],
    ['id' => 'sponsor', 'label' => '赞助管理', 'icon' => 'fa-heart', 'href' => 'sponsor_manage.php', 'pages' => ['sponsor_manage.php', 'sponsor_edit.php']],
    ['id' => 'feedback', 'label' => '反馈管理', 'icon' => 'fa-comment-dots', 'href' => 'feedback_manage.php', 'pages' => ['feedback_manage.php']],
    ['id' => 'black', 'label' => 'IP黑名单', 'icon' => 'fa-user-slash', 'href' => 'black.php', 'pages' => ['black.php', 'black_edit.php']],
    ['id' => 'log', 'label' => '调用记录', 'icon' => 'fa-history', 'href' => 'api_call_log.php', 'pages' => ['api_call_log.php']],
    ['id' => 'setting', 'label' => '系统设置', 'icon' => 'fa-cog', 'href' => 'setting.php', 'pages' => ['setting.php']],
];

// 判断导航项是否激活
function isNavActive($item, $current) {
    if (isset($item['pages']) && in_array($current, $item['pages'])) return true;
    if (isset($item['children'])) {
        foreach ($item['children'] as $child) {
            if (in_array($current, $child['pages'])) return true;
        }
    }
    return false;
}

$page_names = [
    'index.php' => '控制台',
    'api_manage.php' => 'API管理',
    'api_edit.php' => 'API编辑',
    'user_manage.php' => '用户管理',
    'key_manage.php' => 'API KEY',
    'link_manage.php' => '友链管理',
    'link_edit.php' => '友链编辑',
    'sponsor_manage.php' => '赞助管理',
    'sponsor_edit.php' => '赞助编辑',
    'feedback_manage.php' => '反馈管理',
    'black.php' => 'IP黑名单',
    'black_edit.php' => '黑名单编辑',
    'api_call_log.php' => '调用记录',
    'setting.php' => '系统设置',
    'password.php' => '修改密码',
    'user_api_log.php' => '用户API记录',
    'logs.php' => '系统日志',
];
$page_title = $page_names[$current_page] ?? '管理';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['site_name']); ?> - <?php echo $page_title; ?></title>
    <meta name="description" content="繁星API后台管理系统">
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
        html, body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; -webkit-font-smoothing: antialiased; }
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

        /* Tailwind 工具类（部分） */
        .container { max-width: 100%; }
        .flex { display: flex; }
        .inline-flex { display: inline-flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .justify-center { justify-content: center; }
        .gap-1 { gap: 0.25rem; }
        .gap-2 { gap: 0.5rem; }
        .gap-3 { gap: 0.75rem; }
        .gap-4 { gap: 1rem; }
        .flex-1 { flex: 1; }
        .flex-shrink-0 { flex-shrink: 0; }
        .hidden { display: none; }
        .text-xs { font-size: 0.75rem; }
        .text-sm { font-size: 0.875rem; }
        .text-base { font-size: 1rem; }
        .text-lg { font-size: 1.125rem; }
        .text-xl { font-size: 1.25rem; }
        .text-2xl { font-size: 1.5rem; }
        .font-medium { font-weight: 500; }
        .font-semibold { font-weight: 600; }
        .font-bold { font-weight: 700; }
        .rounded-lg { border-radius: 0.5rem; }
        .rounded-xl { border-radius: 0.75rem; }
        .rounded-2xl { border-radius: 1rem; }
        .rounded-full { border-radius: 9999px; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .truncate { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .min-w-0 { min-width: 0; }
        .relative { position: relative; }
        .absolute { position: absolute; }
        .fixed { position: fixed; }
        .w-full { width: 100%; }
        .space-y-1 > * + * { margin-top: 0.25rem; }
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
        .p-5 { padding: 1.25rem; }
        .p-6 { padding: 1.5rem; }
        .px-2 { padding-left: 0.5rem; padding-right: 0.5rem; }
        .px-3 { padding-left: 0.75rem; padding-right: 0.75rem; }
        .px-4 { padding-left: 1rem; padding-right: 1rem; }
        .py-1 { padding-top: 0.25rem; padding-bottom: 0.25rem; }
        .py-2 { padding-top: 0.5rem; padding-bottom: 0.5rem; }
        .py-3 { padding-top: 0.75rem; padding-bottom: 0.75rem; }
        .mb-1 { margin-bottom: 0.25rem; }
        .mb-2 { margin-bottom: 0.5rem; }
        .mb-3 { margin-bottom: 0.75rem; }
        .mb-4 { margin-bottom: 1rem; }
        .mb-5 { margin-bottom: 1.25rem; }
        .mb-6 { margin-bottom: 1.5rem; }
        .mb-8 { margin-bottom: 2rem; }
        .mt-1 { margin-top: 0.25rem; }
        .mt-2 { margin-top: 0.5rem; }
        .mt-4 { margin-top: 1rem; }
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
        .bg-gray-100 { background: #f3f4f6; }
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
        .border-primary\/20 { border-color: rgba(59,130,246,0.2); }
        .transition-colors { transition: background-color 0.15s, color 0.15s, border-color 0.15s; }
        .transition-all { transition: all 0.15s; }
        .overflow-hidden { overflow: hidden; }
        .whitespace-nowrap { white-space: nowrap; }
        .hover\:bg-gray-50:hover { background: var(--bg-main); }
        .hover\:bg-primary:hover { background: var(--primary); }
        .hover\:shadow-md:hover { box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); }
        .hover\:-translate-y-1:hover { transform: translateY(-1px); }

        @media (min-width: 640px) {
            .sm\:grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
            .sm\:grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
            .sm\:flex-row { flex-direction: row; }
            .sm\:gap-4 { gap: 1rem; }
            .sm\:gap-6 { gap: 1.5rem; }
            .sm\:p-6 { padding: 1.5rem; }
        }
        @media (min-width: 768px) {
            .md\:grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
            .md\:grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
            .md\:grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
            .md\:flex { display: flex; }
            .md\:hidden { display: none; }
        }
        @media (min-width: 1024px) {
            .lg\:ml-\[260px\] { margin-left: 260px; }
            .lg\:p-6 { padding: 1.5rem; }
            .lg\:px-6 { padding-left: 1.5rem; padding-right: 1.5rem; }
            .lg\:hidden { display: none; }
            .lg\:block { display: block; }
        }
        @media (max-width: 1023px) {
            .lg\:hidden-mobile { display: block; }
        }

        .ad-topbar {
            position: fixed; top: 0; left: 0; right: 0; height: 64px;
            background: #ffffff;
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            display: flex; align-items: center; padding: 0 1rem;
            z-index: 50;
        }
        .ad-topbar-menu-btn {
            width: 36px; height: 36px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: var(--text-secondary); background: transparent; border: none;
            cursor: pointer; margin-right: 12px; transition: all 0.15s;
        }
        .ad-topbar-menu-btn:hover { background: var(--bg-main); color: var(--text-primary); }
        .ad-topbar-logo {
            font-size: 1.125rem; font-weight: 700; color: var(--text-primary);
            text-decoration: none; display: flex; align-items: center; gap: 8px;
        }
        .ad-topbar-logo:hover { color: var(--primary); }
        .ad-topbar-right { margin-left: auto; display: flex; align-items: center; gap: 12px; }
        .ad-topbar-link {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 12px; border-radius: 8px;
            color: var(--text-secondary); font-size: 0.875rem;
            text-decoration: none; transition: all 0.15s;
        }
        .ad-topbar-link:hover { background: var(--bg-main); color: var(--text-primary); }
        .ad-topbar-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center;
        }
        .ad-topbar-user {
            display: flex; align-items: center; gap: 8px;
            padding: 6px 10px; border-radius: 8px; cursor: pointer;
            transition: all 0.15s; background: transparent; border: none;
            color: var(--text-primary);
        }
        .ad-topbar-user:hover { background: var(--bg-main); }

        /* 面包屑 */
        .ad-breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 13px; }
        .ad-breadcrumb a { color: var(--text-secondary); text-decoration: none; }
        .ad-breadcrumb a:hover { color: var(--primary); }
        .ad-breadcrumb .current { color: var(--text-primary); font-weight: 500; }
        .ad-breadcrumb .sep { color: #d1d5db; margin: 0 4px; }

        .ad-sidebar-overlay {
            position: fixed; inset: 0; background: rgba(15,23,42,0.25);
            z-index: 60; opacity: 0; pointer-events: none; transition: opacity 0.2s;
        }
        .ad-sidebar-overlay.open { opacity: 1; pointer-events: auto; }
        .ad-sidebar {
            position: fixed; top: 0; left: -260px; width: 260px; height: 100vh;
            background: #ffffff;
            border-right: 1px solid var(--border-color);
            box-shadow: 4px 0 12px -4px rgba(0,0,0,0.06);
            z-index: 70; display: flex; flex-direction: column;
            transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-y: auto;
        }
        .ad-sidebar.open { left: 0; }
        .ad-sidebar-header {
            padding: 20px; border-bottom: 1px solid var(--border-color);
            display: flex; align-items: center; gap: 10px;
        }
        .ad-sidebar-logo-icon {
            width: 36px; height: 36px; border-radius: 10px;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; flex-shrink: 0;
        }
        .ad-sidebar-name { font-size: 14px; font-weight: 600; color: var(--text-primary); }
        .ad-sidebar-sub { font-size: 11px; color: var(--text-secondary); margin-top: 2px; }
        .ad-sidebar-section { padding: 12px; }
        .ad-sidebar-title {
            font-size: 11px; font-weight: 600; color: var(--text-secondary);
            text-transform: uppercase; letter-spacing: 0.06em;
            padding: 4px 12px 8px; opacity: 0.7;
        }
        .ad-sidebar-link {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; border-radius: 8px;
            color: var(--text-secondary); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all 0.15s;
        }
        .ad-sidebar-link i { width: 18px; text-align: center; font-size: 14px; }
        .ad-sidebar-link:hover { background: var(--bg-main); color: var(--text-primary); }
        .ad-sidebar-link.active { background: var(--primary-light); color: var(--primary); }
        .ad-sidebar-link.active i { color: var(--primary); }
        .ad-sidebar-footer { margin-top: auto; padding: 16px; border-top: 1px solid var(--border-color); }
        .ad-sidebar-footer a {
            display: flex; align-items: center; gap: 10px; padding: 10px 12px;
            border-radius: 8px; color: var(--danger); font-size: 14px; font-weight: 500;
            text-decoration: none; transition: all 0.15s;
        }
        .ad-sidebar-footer a:hover { background: #fef2f2; }

        .ad-main { padding-top: 80px; min-height: 100vh; }
        .ad-content { max-width: 1400px; margin: 0 auto; padding: 24px 1rem 48px; }

        /* PC端：侧边栏常驻 */
        @media (min-width: 1024px) {
            .ad-sidebar { left: 0; box-shadow: none; }
            .ad-sidebar-overlay { display: none; }
            .ad-topbar { left: 260px; }
            .ad-main { padding-top: 80px; padding-left: 260px; }
        }

        .ad-card {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .ad-card-header {
            padding: 16px 20px; border-bottom: 1px solid var(--border-color);
            display: flex; align-items: center; gap: 10px;
        }
        .ad-card-header h3 { font-size: 15px; font-weight: 600; color: var(--text-primary); }
        .ad-card-header-icon {
            width: 32px; height: 32px; border-radius: 8px;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-size: 14px;
        }
        .ad-card-body { padding: 20px; }

        .ad-stat-card {
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 12px; padding: 20px;
            display: flex; align-items: center; gap: 16px;
            transition: all 0.2s;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .ad-stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); transform: translateY(-1px); }
        .ad-stat-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 20px;
        }
        .ad-stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); line-height: 1; }
        .ad-stat-label { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }

        .ad-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 500;
            border: none; cursor: pointer; transition: all 0.15s;
            text-decoration: none; line-height: 1.25;
        }
        .ad-btn-primary { background: var(--primary); color: #fff; box-shadow: 0 1px 2px rgba(59,130,246,0.3); }
        .ad-btn-primary:hover { background: var(--primary-dark); box-shadow: 0 4px 8px rgba(59,130,246,0.3); transform: translateY(-1px); }
        .ad-btn-secondary { background: var(--bg-main); color: var(--text-primary); border: 1px solid #e5e7eb; }
        .ad-btn-secondary:hover { background: #e5e7eb; }
        .ad-btn-danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .ad-btn-danger:hover { background: #fee2e2; }
        .ad-btn-success { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
        .ad-btn-success:hover { background: #d1fae5; }

        .ad-input, .ad-select, .ad-textarea {
            width: 100%; padding: 10px 14px;
            border: 1px solid #e5e7eb; border-radius: 8px;
            font-size: 14px; color: var(--text-primary); background: #fff;
            transition: all 0.15s; outline: none;
        }
        .ad-input:focus, .ad-select:focus, .ad-textarea:focus {
            border-color: var(--primary); box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        .ad-label { display: block; font-size: 13px; font-weight: 500; color: var(--text-primary); margin-bottom: 6px; }

        .ad-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500;
        }
        .ad-badge-success { background: #ecfdf5; color: #059669; }
        .ad-badge-danger { background: #fef2f2; color: #dc2626; }
        .ad-badge-warning { background: #fffbeb; color: #d97706; }
        .ad-badge-info { background: var(--primary-light); color: #2563eb; }
        .ad-badge-secondary { background: var(--bg-main); color: #4b5563; }
        .ad-badge-purple { background: #faf5ff; color: #3b82f6; }

        .ad-alert {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 12px 16px; border-radius: 8px; font-size: 14px;
            margin-bottom: 16px; border: 1px solid transparent;
        }
        .ad-alert-success { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
        .ad-alert-error { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .ad-alert-info { background: var(--primary-light); color: #2563eb; border-color: #bfdbfe; }
        .ad-alert-warning { background: #fffbeb; color: #d97706; border-color: #fde68a; }

        .ad-table-wrap {
            background: #fff;
            border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden;
        }
        .ad-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .ad-table th {
            background: var(--bg-main); color: var(--text-secondary);
            font-weight: 600; text-align: left; padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em;
        }
        .ad-table td {
            padding: 14px 16px; border-bottom: 1px solid var(--border-color);
            color: var(--text-primary); font-size: 14px; background: transparent;
            vertical-align: top;
        }
        .ad-table tr:hover td { background: var(--bg-main); }
        .ad-table tr:last-child td { border-bottom: none; }

        .ad-empty {
            text-align: center; padding: 48px 24px; color: var(--text-secondary);
        }
        .ad-empty-icon {
            width: 64px; height: 64px; border-radius: 16px;
            background: var(--bg-main); display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px; font-size: 24px; color: #9ca3af;
        }

        .ad-banner {
            background: linear-gradient(135deg, #3b82f6, #60a5fa, #93c5fd);
            border-radius: 16px; padding: 24px 28px; color: #fff;
            box-shadow: 0 8px 24px -8px rgba(59,130,246,0.30);
        }
        .ad-banner::before { content: none; }
        .ad-banner::after { content: none; }
        .ad-banner h2 { font-size: 20px; font-weight: 700; position: relative; z-index: 2; }
        .ad-banner p { font-size: 13px; opacity: 0.85; margin-top: 4px; position: relative; z-index: 2; }

        .ad-modal-overlay {
            position: fixed; inset: 0; background: rgba(15,23,42,0.3);
            z-index: 200; display: flex; align-items: center; justify-content: center;
            padding: 16px;
        }
        .ad-modal-box {
            background: #fff;
            border-radius: 16px; width: 100%; max-width: 480px;
            padding: 24px;
            box-shadow: 0 24px 48px -12px rgba(0,0,0,0.18);
        }

        .ad-dropdown {
            position: absolute; right: 0; top: 100%;
            margin-top: 8px; background: #fff; border: 1px solid var(--border-color);
            border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
            min-width: 200px; z-index: 100; overflow: hidden;
        }
        .ad-dropdown-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; color: var(--text-primary); font-size: 14px;
            text-decoration: none; transition: all 0.15s;
        }
        .ad-dropdown-item:hover { background: var(--bg-main); }
        .ad-dropdown-item.danger { color: var(--danger); }
        .ad-dropdown-item.danger:hover { background: #fef2f2; }
        .ad-dropdown-divider { height: 1px; background: var(--border-color); }

        /* 移动端只显示菜单按钮 */
        @media (max-width: 1023px) {
            .ad-breadcrumb { display: none; }
        }

        /* 兼容垫片：旧版 glass-card/stat-card/badge/card-icon/animate-fade-in/max-w-7xl 等类名，让后台各页面样式不破坏 */
        /* 旧版"玻璃拟态"统一改为白底卡片 */
        .glass-card, .glass-card-hover, .glass, .stat-card {
            background: #fff !important;
            border: 1px solid var(--border-color, #f3f4f6) !important;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .glass-card-hover:hover, .stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); transform: translateY(-1px); transition: all 0.2s; }
        /* stat-card 内部彩色球（保持原 ::after 设计） */
        .stat-card.api::after, .stat-card.calls::after, .stat-card.users::after, .stat-card.feedback::after {
            content: ''; position: absolute; top: 0; right: 0;
            width: 120px; height: 120px; border-radius: 50%;
            opacity: 0.08; transform: translate(30%, -30%);
            z-index: 0; pointer-events: none;
        }
        .stat-card.api::after { background: var(--primary, #3b82f6); }
        .stat-card.calls::after { background: #10b981; }
        .stat-card.users::after { background: #f59e0b; }
        .stat-card.feedback::after { background: #ef4444; }

        .badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 500; line-height: 1.4;
        }
        .badge-success { background: #ecfdf5; color: #059669; }
        .badge-danger { background: #fef2f2; color: #dc2626; }
        .badge-warning { background: #fffbeb; color: #d97706; }
        .badge-info { background: var(--primary-light, #eff6ff); color: #2563eb; }
        .badge-secondary { background: #f3f4f6; color: #4b5563; }
        .badge-purple { background: #faf5ff; color: #3b82f6; }

        .card-icon { width: 32px; height: 32px; border-radius: 8px; background: var(--primary-light, #eff6ff); color: var(--primary, #3b82f6); display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }

        .animate-fade-in { animation: ad-fadeIn 0.4s ease-out; }
        @keyframes ad-fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

        /* 旧版 container / 布局 */
        .max-w-7xl { max-width: 80rem; margin-left: auto; margin-right: auto; }
        .max-w-6xl { max-width: 72rem; margin-left: auto; margin-right: auto; }

        /* 旧版紫色渐变全部统一改成首页蓝 */
        [style*="linear-gradient(135deg, #3b82f6"] { background: linear-gradient(135deg, #3b82f6, #60a5fa, #93c5fd) !important; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
</head>
<body>
    <header class="ad-topbar">
        <button class="ad-topbar-menu-btn" onclick="toggleAdSidebar()" aria-label="菜单">
            <i class="fas fa-bars"></i>
        </button>
        <a href="index.php" class="ad-topbar-logo">
            <i class="fas fa-cube text-primary"></i>
            <?php echo htmlspecialchars($config['site_name']); ?>
        </a>
        <div class="ad-breadcrumb lg:hidden-mobile" style="margin-left: 24px;">
            <a href="index.php">首页</a>
            <span class="sep">/</span>
            <span class="current"><?php echo $page_title; ?></span>
        </div>
        <div class="ad-topbar-right">
            <a href="../index.php" target="_blank" class="ad-topbar-link" title="前台首页">
                <i class="fas fa-external-link-alt"></i>
                <span class="md:hidden">前台首页</span>
            </a>
            <div class="relative">
                <button id="adUserBtn" onclick="toggleAdUserMenu()" class="ad-topbar-user">
                    <div class="ad-topbar-avatar"><i class="fas fa-user text-sm"></i></div>
                    <span class="md:hidden text-sm font-medium"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? '管理员'); ?></span>
                    <i class="fas fa-chevron-down text-xs" style="color: var(--text-secondary);"></i>
                </button>
                <div id="adUserMenu" class="ad-dropdown hidden">
                    <div style="padding: 12px 14px; border-bottom: 1px solid var(--border-color);">
                        <div style="font-size: 14px; font-weight: 600; color: var(--text-primary);"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? '管理员'); ?></div>
                        <div style="font-size: 12px; color: var(--text-secondary); margin-top: 2px;">管理员账户</div>
                    </div>
                    <a href="password.php" class="ad-dropdown-item">
                        <i class="fas fa-lock text-xs" style="color: var(--text-secondary); width: 16px; text-align: center;"></i>修改密码
                    </a>
                    <a href="logout.php" class="ad-dropdown-item danger">
                        <i class="fas fa-sign-out-alt text-xs" style="width: 16px; text-align: center;"></i>退出登录
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div id="adSidebarOverlay" class="ad-sidebar-overlay" onclick="closeAdSidebar()"></div>

    <aside id="adSidebar" class="ad-sidebar">
        <div class="ad-sidebar-header">
            <div class="ad-sidebar-logo-icon"><i class="fas fa-cube"></i></div>
            <div class="min-w-0">
                <div class="ad-sidebar-name truncate"><?php echo htmlspecialchars($config['site_name']); ?></div>
                <div class="ad-sidebar-sub">后台管理系统</div>
            </div>
        </div>
        <nav class="ad-sidebar-section" style="flex: 1;">
            <div class="ad-sidebar-title">管理菜单</div>
            <ul class="space-y-1">
                <?php foreach ($nav_items as $item): ?>
                <li>
                    <a href="<?php echo $item['href']; ?>" class="ad-sidebar-link <?php echo isNavActive($item, $current_page) ? 'active' : ''; ?>" data-title="<?php echo $item['label']; ?>">
                        <i class="fas <?php echo $item['icon']; ?>"></i>
                        <span class="flex-1"><?php echo $item['label']; ?></span>
                        <?php if (isNavActive($item, $current_page)): ?>
                        <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--primary); flex-shrink: 0;"></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="ad-sidebar-footer">
            <a href="../index.php" target="_blank"><i class="fas fa-home" style="width:18px;text-align:center"></i>前台首页</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt" style="width:18px;text-align:center"></i>退出登录</a>
        </div>
    </aside>

    <main class="ad-main">
        <div class="ad-content">