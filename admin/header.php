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
    ['id' => 'oplog', 'label' => '操作日志', 'icon' => 'fa-clipboard-list', 'href' => 'logs.php', 'pages' => ['logs.php']],
    ['id' => 'loginact', 'label' => '登录动态', 'icon' => 'fa-user-clock', 'href' => 'login_activity.php', 'pages' => ['login_activity.php']],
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
?>
<!DOCTYPE html>
<html lang="zh-CN" style="color-scheme: light;">
<head>
    <meta charset="UTF-8">
    <!-- 关键：必须在所有 CSS 之前声明。
         否则系统深色模式下，浏览器会先按深色渲染首帧，
         等 CSS 生效再切回浅色 —— 这就是刷新时"闪一下"的原因。 -->
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f8fafc">
    <meta name="supported-color-schemes" content="light">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['site_name']); ?> - 后台管理</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            DEFAULT: '#6366f1',
                            light: '#818cf8',
                            dark: '#4f46e5',
                        },
                        slate: {
                            850: '#1e293b',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        :root {
            color-scheme: light;
            /* ===== 设计令牌 ===== */
            --radius-sm: 8px;
            --radius: 12px;
            --radius-lg: 16px;
            --elev-1: 0 1px 2px rgba(15, 23, 42, 0.04), 0 1px 3px rgba(15, 23, 42, 0.03);
            --elev-2: 0 2px 4px rgba(15, 23, 42, 0.04), 0 4px 12px rgba(15, 23, 42, 0.05);
            --elev-3: 0 4px 8px rgba(15, 23, 42, 0.05), 0 12px 32px rgba(15, 23, 42, 0.08);
            --line: rgba(226, 232, 240, 0.9);
            --line-strong: rgba(203, 213, 225, 0.9);
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-card: rgba(255,255,255,0.8);
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --border-color: rgba(226,232,240,0.8);
            --primary: #6366f1;
            --primary-light: rgba(99,102,241,0.1);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.08);
            --sidebar-bg: rgba(255,255,255,0.95);
            --sidebar-border: rgba(226,232,240,0.8);
            --header-bg: rgba(255,255,255,0.85);
            --hover-bg: rgba(99,102,241,0.06);
            --active-bg: rgba(99,102,241,0.1);
            --active-text: #6366f1;
            --glass-border: rgba(255,255,255,0.5);
        }

        * {
            transition: background-color 0.3s ease, border-color 0.3s ease, color 0.2s ease;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            /* ★ 关键：Liquid Glass 必须有"东西可透"。
               背景是纯白的话，模糊后还是纯白，玻璃就完全看不出来。
               这里放了几团明显的彩色光斑，侧边栏透过去才能看到颜色流动。 */
            background-image:
                radial-gradient(circle at 8% 6%,   rgba(99, 102, 241, 0.20) 0, rgba(99, 102, 241, 0.06) 22%, transparent 46%),
                radial-gradient(circle at 92% 2%,  rgba(56, 189, 248, 0.17) 0, rgba(56, 189, 248, 0.05) 20%, transparent 42%),
                radial-gradient(circle at 96% 46%, rgba(168, 85, 247, 0.14) 0, rgba(168, 85, 247, 0.04) 24%, transparent 48%),
                radial-gradient(circle at 4% 78%,  rgba(34, 211, 238, 0.13) 0, rgba(34, 211, 238, 0.04) 22%, transparent 44%),
                radial-gradient(circle at 78% 96%, rgba(244, 114, 182, 0.11) 0, rgba(244, 114, 182, 0.03) 20%, transparent 42%);
                /* 右上：天蓝 */
                radial-gradient(circle at 92% 2%,  rgba(56, 189, 248, 0.19) 0, rgba(56, 189, 248, 0.08) 20%, transparent 42%),
                /* 右中：紫 */
                radial-gradient(circle at 96% 46%, rgba(168, 85, 247, 0.16) 0, rgba(168, 85, 247, 0.06) 24%, transparent 48%),
                /* 左下：青 */
                radial-gradient(circle at 4% 78%,  rgba(34, 211, 238, 0.15) 0, rgba(34, 211, 238, 0.05) 22%, transparent 44%),
                /* 右下：粉 */
                radial-gradient(circle at 78% 96%, rgba(244, 114, 182, 0.13) 0, rgba(244, 114, 182, 0.05) 20%, transparent 42%),
                /* 中间：一层极淡的暖白，避免整体偏冷 */
                radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.55) 0, transparent 62%);
            background-attachment: fixed;
            background-repeat: no-repeat;
            background-size: 100% 100%;
        }

        /* Glass morphism card */
        /* ===== 卡片：实底白 + 细边框 + 克制阴影 =====
           原来用 rgba(255,255,255,0.8) 半透明叠加，颜色会发灰发脏；
           改成实底白，靠边框和阴影分层，干净很多。 */
        .glass-card {
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--elev-1);
            transition: box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .glass-card:hover {
            box-shadow: var(--elev-2);
            border-color: var(--line-strong);
        }

        .glass-card-hover {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .glass-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: var(--elev-3);
        }

        /* Sidebar */
        /* ===== 侧边栏：液态玻璃 (Liquid Glass) ===== */
        /* ============================================================
           侧边栏：清晰玻璃（与前台完全一致）
           ------------------------------------------------------------
           不用模糊，背景清晰可见；玻璃感靠镜面高光 + 透镜边缘 + 噪点
           ============================================================ */
        .sidebar {
            position: fixed;
            isolation: isolate;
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
            z-index: 50;
        }

        /* 折射层：光斑 + 色散 */
        .sidebar::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            background:
                radial-gradient(ellipse 90% 42% at 18% 8%,
                    rgba(255, 255, 255, 0.62) 0%,
                    rgba(255, 255, 255, 0.28) 28%,
                    rgba(255, 255, 255, 0.08) 52%,
                    rgba(255, 255, 255, 0) 72%),
                radial-gradient(ellipse 60% 28% at 92% 0%,
                    rgba(255, 255, 255, 0.35) 0%,
                    rgba(255, 255, 255, 0.10) 40%,
                    rgba(255, 255, 255, 0) 70%),
                radial-gradient(ellipse 110% 45% at 100% 100%,
                    rgba(96, 165, 250, 0.14) 0%,
                    rgba(139, 92, 246, 0.07) 40%,
                    rgba(255, 255, 255, 0) 74%),
                linear-gradient(180deg,
                    rgba(255, 255, 255, 0.16) 0%,
                    rgba(255, 255, 255, 0.02) 26%,
                    rgba(255, 255, 255, 0.00) 68%,
                    rgba(255, 255, 255, 0.10) 100%);
        }

        /* 镜面层：顶部强高光 + 右侧透镜亮边 */
        .sidebar::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background:
                linear-gradient(180deg,
                    rgba(255, 255, 255, 0.85) 0%,
                    rgba(255, 255, 255, 0.35) 1.5%,
                    rgba(255, 255, 255, 0.08) 3%,
                    rgba(255, 255, 255, 0) 5%),
                linear-gradient(135deg,
                    rgba(255, 255, 255, 0.30) 0%,
                    rgba(255, 255, 255, 0.08) 12%,
                    rgba(255, 255, 255, 0) 28%),
                linear-gradient(90deg,
                    rgba(255, 255, 255, 0) calc(100% - 3px),
                    rgba(255, 255, 255, 0.70) calc(100% - 2px),
                    rgba(255, 255, 255, 0.35) calc(100% - 1px),
                    rgba(255, 255, 255, 0.12) 100%);
        }

        /* 噪点纹理层 */
        .sidebar-grain {
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            opacity: 0.35;
            mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='0.5'/%3E%3C/svg%3E");
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 10px 14px;
            border-radius: 10px;
            color: var(--text-secondary);
            transition: all 0.2s ease;
            cursor: pointer;
            text-decoration: none;
        }
        /* 导航项 hover：一块凸起的小玻璃 */
        .nav-item:hover {
            background: rgba(255, 255, 255, 0.42);
            color: var(--text-primary);
            box-shadow:
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95),
                inset 0 -1px 0 0 rgba(255, 255, 255, 0.30),
                0 1px 4px -1px rgba(15, 23, 42, 0.10);
        }
        /* 当前选中项：主色玻璃胶囊 + 左侧高亮条 */
        .nav-item.active {
            background: linear-gradient(135deg,
                rgba(99, 102, 241, 0.20) 0%,
                rgba(99, 102, 241, 0.08) 100%);
            color: var(--active-text);
            font-weight: 500;
            box-shadow:
                inset 3px 0 0 0 var(--primary),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.85),
                inset 0 -1px 0 0 rgba(99, 102, 241, 0.12),
                0 2px 8px -3px rgba(99, 102, 241, 0.26);
        }
        .nav-item.active .nav-icon {
            color: var(--active-text);
        }
        .nav-icon {
            width: 20px;
            text-align: center;
            margin-right: 12px;
            font-size: 14px;
            transition: color 0.2s ease;
        }

        /* Submenu */
        .submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        .submenu.open {
            max-height: 200px;
        }
        .submenu-item {
            padding: 8px 14px 8px 46px;
            border-radius: 8px;
            color: var(--text-secondary);
            font-size: 13px;
            transition: all 0.2s ease;
            text-decoration: none;
            display: block;
        }
        .submenu-item:hover {
            background: var(--hover-bg);
            color: var(--text-primary);
        }
        .submenu-item.active {
            background: var(--active-bg);
            color: var(--active-text);
            font-weight: 500;
        }

        /* Header：与侧边栏同一套玻璃语言 */
        .top-header {
            background: rgba(255, 255, 255, 0.86);
            border-bottom: 1px solid var(--line);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }

        /* Dropdown */
        .dropdown-menu {
            background: var(--bg-card);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-lg);
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: var(--border-color);
            border-radius: 3px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: var(--text-secondary);
        }

        /* Mobile sidebar overlay */
        #sidebar-overlay {
            opacity: 0;
            /* 与侧边栏同一时长和曲线，避免两者不同步 */
            transition: opacity 0.42s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
            will-change: opacity;
        }
        #sidebar-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        /* Sidebar collapse transition */
        #sidebar {
            /* 带一点回弹的缓动，收尾更自然。
               background 也纳入过渡，避免任何背景变化出现硬切 */
            transition:
                transform 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                width 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                background-color 0.42s cubic-bezier(0.22, 1, 0.36, 1);
            /* 注意：这里不要写 transform: translateZ(0) 或 backface-visibility。
               它们会强制创建合成层，而 backdrop-filter 在合成层切换瞬间
               会重新采样背景，表现就是"闪一下"。
               需要 GPU 加速时由 JS 在动画期间临时加 will-change。 */
            /* 侧边栏整体可滚动：flex 列布局 + 内部 nav 撑开 */
            overflow-x: hidden;
            overflow-y: auto;
            overflow-y: overlay;
            scrollbar-gutter: stable;
            /* 关键：让 flex 子项可以收缩，否则 nav 撑不下时不会滚动 */
            min-height: 0;
        }
        /* 侧边栏内部导航区：独立滚动 */
        #sidebar nav {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
        }
        /* 滚动条样式：细一点，不抢眼 */
        #sidebar::-webkit-scrollbar,
        #sidebar nav::-webkit-scrollbar {
            width: 4px;
        }
        #sidebar::-webkit-scrollbar-thumb,
        #sidebar nav::-webkit-scrollbar-thumb {
            background: rgba(148,163,184,0.35);
            border-radius: 2px;
        }
        #sidebar::-webkit-scrollbar-thumb:hover,
        #sidebar nav::-webkit-scrollbar-thumb:hover {
            background: rgba(148,163,184,0.55);
        }
        #sidebar::-webkit-scrollbar-track,
        #sidebar nav::-webkit-scrollbar-track {
            background: transparent;
        }

        /* 动画期间：不关闭模糊，也不改任何颜色。
           之前关掉 backdrop-filter 会让侧边栏从"磨砂玻璃"瞬间变成
           "完全透明"，背后的内容一下子清晰可见，视觉上就是闪一下。
           现在动画时模糊保持开启，只是跟着一起移动（真实玻璃也是这样）。 */
        #sidebar.is-animating {
            /* 保留模糊，什么都不改 */
        }
        /* logo 区：完全透明，让 Liquid Glass 透上来；
           只用一条极细的亮线做视觉分隔 */
        .sidebar-logo-area {
            background: transparent;
            border-bottom: 1px solid rgba(255, 255, 255, 0.28);
            box-shadow: 0 1px 0 0 rgba(148, 163, 184, 0.10);
        }

        #sidebar.collapsed {
            width: 72px !important;
        }
        #sidebar.collapsed .nav-label,
        #sidebar.collapsed .site-name-text,
        #sidebar.collapsed .submenu-toggle,
        #sidebar.collapsed .sidebar-footer-info,
        #sidebar.collapsed .nav-section-title,
        #sidebar.collapsed .submenu {
            display: none !important;
        }
        #sidebar.collapsed .nav-item {
            justify-content: center;
            padding: 12px;
        }
        #sidebar.collapsed .nav-icon {
            margin-right: 0;
            width: 20px;
            font-size: 16px;
        }
        #sidebar.collapsed .site-logo {
            margin-right: 0;
        }
        #sidebar.collapsed .sidebar-logo-area {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        #sidebar.collapsed .sidebar-logo-area .collapse-btn {
            display: flex !important;
        }
        #sidebar.collapsed .sidebar-logo-area .site-name-text {
            display: none !important;
        }
        #sidebar.collapsed .sidebar-footer-info {
            display: none !important;
        }
        #sidebar.collapsed .sidebar-footer {
            justify-content: center;
        }
        /* Collapsed sidebar tooltip */
        #sidebar.collapsed .nav-item {
            position: relative;
        }
        #sidebar.collapsed .nav-item:hover::after {
            content: attr(data-title);
            position: absolute;
            left: 100%;
            top: 50%;
            transform: translateY(-50%);
            margin-left: 8px;
            padding: 4px 12px;
            background: var(--text-primary);
            color: var(--bg-primary);
            font-size: 12px;
            border-radius: 6px;
            white-space: nowrap;
            z-index: 100;
            pointer-events: none;
            box-shadow: var(--shadow-lg);
        }

        /* Main content transition */
        #main-content {
            transition: margin-left 0.42s cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Theme toggle button */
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
        }
        .theme-toggle:hover {
            background: var(--hover-bg);
            color: var(--primary);
        }

        /* Breadcrumb */
        .breadcrumb-item {
            color: var(--text-secondary);
            font-size: 13px;
        }
        .breadcrumb-item.active {
            color: var(--text-primary);
            font-weight: 500;
        }
        .breadcrumb-separator {
            color: var(--text-secondary);
            opacity: 0.5;
            margin: 0 6px;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.4s ease forwards;
        }

        /* Table styles */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .data-table th {
            background: var(--bg-secondary);
            font-weight: 600;
            text-align: left;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-secondary);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .data-table td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
            font-size: 14px;
        }
        .data-table tr:hover td {
            background: var(--hover-bg);
        }
        .data-table tr:last-child td {
            border-bottom: none;
        }

        /* Button styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
        }
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        .btn-primary:hover {
            opacity: 0.9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(99,102,241,0.3);
        }
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .btn-secondary:hover {
            background: var(--hover-bg);
        }
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        .btn-danger:hover {
            background: #dc2626;
        }

        /* Input styles */
        .form-input {
            width: 100%;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--bg-primary);
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        /* Badge styles */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge-success {
            background: rgba(16,185,129,0.1);
            color: #10b981;
        }
        .badge-warning {
            background: rgba(245,158,11,0.1);
            color: #f59e0b;
        }
        .badge-danger {
            background: rgba(239,68,68,0.1);
            color: #ef4444;
        }
        .badge-info {
            background: rgba(99,102,241,0.1);
            color: var(--primary);
        }
        .badge-secondary {
            background: rgba(107,114,128,0.1);
            color: #6b7280;
        }
        .badge-purple {
            background: rgba(168,85,247,0.1);
            color: #a855f7;
        }

        /* Mobile responsive */
        @media (max-width: 1023px) {
            #sidebar {
                transform: translateX(-100%);
                width: 280px !important;
                /* 移动端同样不模糊，底色略高保证小屏文字可读 */
                background: rgba(255, 255, 255, 0.44);
                /* 移动端镜面感加强：更粗的亮边 + 更强的内部辉光 */
                box-shadow:
                    inset -2.5px 0 0 -0.5px rgba(255, 255, 255, 0.95),
                    inset -12px 0 22px -14px rgba(255, 255, 255, 0.80),
                    inset 0 3.5px 0 -1px rgba(255, 255, 255, 0.98),
                    inset 0 14px 24px -16px rgba(255, 255, 255, 0.70),
                    inset 2px 0 0 -1px rgba(255, 255, 255, 0.50),
                    inset 0 -32px 46px -34px rgba(255, 255, 255, 0.75),
                    1px 0 0 0 rgba(148, 163, 184, 0.22),
                    0 0 30px -14px rgba(15, 23, 42, 0.26);
            }
            /* 移动端动画期：不再需要补实底，模糊全程保持 */
            #sidebar.mobile-open {
                transform: translateX(0);
            }
            #main-content {
                margin-left: 0 !important;
            }
        }
    </style>
    <script>
        // 主题：固定日间模式，不提供切换

        // Sidebar toggle
        let sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';

        // 动画期间临时启用 GPU 加速，结束后移除。
        // 注意：不能常驻 will-change，否则和 backdrop-filter 一起
        // 在部分安卓浏览器上会闪烁。
        let sidebarAnimTimer = null;
        function markSidebarAnimating(sidebar) {
            sidebar.style.willChange = 'transform';
            clearTimeout(sidebarAnimTimer);
            sidebarAnimTimer = setTimeout(function () {
                sidebar.style.willChange = 'auto';
            }, 460);
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const mainContent = document.getElementById('main-content');

            markSidebarAnimating(sidebar);

            if (window.innerWidth < 1024) {
                // Mobile: slide in/out
                sidebar.classList.toggle('mobile-open');
                overlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('mobile-open') ? 'hidden' : '';
            } else {
                // Desktop: collapse/expand
                sidebarCollapsed = !sidebarCollapsed;
                localStorage.setItem('sidebar-collapsed', sidebarCollapsed);
                sidebar.classList.toggle('collapsed', sidebarCollapsed);
                mainContent.style.marginLeft = sidebarCollapsed ? '72px' : '260px';
            }
        }

        function closeMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            markSidebarAnimating(sidebar);
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        // Submenu toggle
        function toggleSubmenu(id) {
            const submenu = document.getElementById('submenu-' + id);
            const arrow = document.getElementById('arrow-' + id);
            if (submenu) {
                submenu.classList.toggle('open');
                if (arrow) {
                    arrow.style.transform = submenu.classList.contains('open') ? 'rotate(180deg)' : 'rotate(0deg)';
                }
            }
        }

        // User dropdown
        function toggleUserDropdown() {
            const dropdown = document.getElementById('user-dropdown');
            dropdown.classList.toggle('hidden');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('user-dropdown');
            const trigger = document.getElementById('user-dropdown-trigger');
            if (dropdown && trigger && !trigger.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        // Initialize sidebar state on load
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            if (window.innerWidth >= 1024 && sidebarCollapsed) {
                sidebar.classList.add('collapsed');
                mainContent.style.marginLeft = '72px';
            }
        });

        // Escape key to close mobile sidebar
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeMobileSidebar();
            }
        });
    </script>
</head>
<body class="min-h-screen">
    <!-- Mobile overlay -->
    <div id="sidebar-overlay" onclick="closeMobileSidebar()" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-40 lg:hidden"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar fixed top-0 left-0 h-full z-50 flex flex-col" style="width: 260px;">
        <!-- 噪点纹理层（Liquid Glass 的材质感） -->
        <div class="sidebar-grain"></div>
        <!-- Logo -->
        <div class="sidebar-logo-area flex items-center px-5 py-5 border-b" style="border-color: var(--border-color);">
            <div class="site-logo w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background: var(--primary-light);">
                <i class="fas fa-cube text-lg" style="color: var(--primary);"></i>
            </div>
            <div class="site-name-text ml-3 overflow-hidden whitespace-nowrap">
                <p class="font-semibold text-sm" style="color: var(--text-primary);"><?php echo htmlspecialchars($config['site_name']); ?></p>
                <p class="text-xs" style="color: var(--text-secondary);">后台管理系统</p>
            </div>
            <button onclick="toggleSidebar()" class="collapse-btn ml-auto hidden items-center justify-center w-7 h-7 rounded-lg hover:bg-black/5 transition-colors" style="color: var(--text-secondary);">
                <i class="fas fa-chevron-right text-xs"></i>
            </button>
            <button onclick="toggleSidebar()" class="submenu-toggle ml-auto flex items-center justify-center w-7 h-7 rounded-lg hover:bg-black/5 transition-colors" style="color: var(--text-secondary);">
                <i class="fas fa-chevron-left text-xs"></i>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-4">
            <p class="nav-section-title text-xs font-semibold uppercase tracking-wider mb-3 px-3" style="color: var(--text-secondary); opacity: 0.7;">管理菜单</p>
            <ul class="space-y-1">
                <?php foreach ($nav_items as $item): ?>
                <li>
                    <?php if (isset($item['children'])): ?>
                    <div class="nav-item <?php echo isNavActive($item, $current_page) ? 'active' : ''; ?>" onclick="toggleSubmenu('<?php echo $item['id']; ?>')">
                        <i class="fas <?php echo $item['icon']; ?> nav-icon"></i>
                        <span class="nav-label flex-1"><?php echo $item['label']; ?></span>
                        <i id="arrow-<?php echo $item['id']; ?>" class="fas fa-chevron-down text-xs submenu-toggle transition-transform duration-200 <?php echo isNavActive($item, $current_page) ? 'rotate-180' : ''; ?>" style="color: var(--text-secondary);"></i>
                    </div>
                    <div id="submenu-<?php echo $item['id']; ?>" class="submenu <?php echo isNavActive($item, $current_page) ? 'open' : ''; ?> mt-1 space-y-0.5">
                        <?php foreach ($item['children'] as $child): ?>
                        <a href="<?php echo $child['href']; ?>" class="submenu-item <?php echo in_array($current_page, $child['pages']) ? 'active' : ''; ?>">
                            <?php echo $child['label']; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <a href="<?php echo $item['href']; ?>" class="nav-item <?php echo isNavActive($item, $current_page) ? 'active' : ''; ?>" data-title="<?php echo $item['label']; ?>">
                        <i class="fas <?php echo $item['icon']; ?> nav-icon"></i>
                        <span class="nav-label"><?php echo $item['label']; ?></span>
                        <?php if (isNavActive($item, $current_page)): ?>
                        <span class="ml-auto w-1.5 h-1.5 rounded-full flex-shrink-0" style="background: var(--primary);"></span>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>

            <div class="my-4 border-t" style="border-color: var(--border-color);"></div>

            <p class="nav-section-title text-xs font-semibold uppercase tracking-wider mb-3 px-3" style="color: var(--text-secondary); opacity: 0.7;">快捷链接</p>
            <ul class="space-y-1">
                <li>
                    <a href="../index.php" target="_blank" class="nav-item" data-title="前台首页">
                        <i class="fas fa-home nav-icon"></i>
                        <span class="nav-label">前台首页</span>
                    </a>
                </li>
                <li>
                    <a href="password.php" class="nav-item <?php echo $current_page == 'password.php' ? 'active' : ''; ?>" data-title="修改密码">
                        <i class="fas fa-lock nav-icon"></i>
                        <span class="nav-label">修改密码</span>
                    </a>
                </li>
                <li>
                    <a href="logout.php" class="nav-item" data-title="退出登录" style="color: #ef4444;">
                        <i class="fas fa-sign-out-alt nav-icon" style="color: #ef4444;"></i>
                        <span class="nav-label">退出登录</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Footer -->
        <div class="sidebar-footer border-t" style="border-color: var(--border-color);">
            <div class="sidebar-footer-info px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0" style="background: var(--primary-light);">
                    <i class="fas fa-user text-sm" style="color: var(--primary);"></i>
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-medium truncate" style="color: var(--text-primary);"><?php echo $_SESSION['admin_username']; ?></p>
                    <p class="text-xs" style="color: var(--text-secondary);">管理员</p>
                </div>
            </div>
            </div>
        </div>
    </aside>

    <!-- Main wrapper -->
    <div id="main-content" class="min-h-screen lg:ml-[260px]">
        <!-- Top Header -->
        <header class="top-header sticky top-0 z-30 h-16">
            <div class="h-full flex items-center justify-between px-4 lg:px-6">
                <!-- Left: Hamburger + Breadcrumb -->
                <div class="flex items-center gap-3">
                    <button onclick="toggleSidebar()" class="flex items-center justify-center w-9 h-9 rounded-lg hover:bg-black/5 transition-colors" style="color: var(--text-secondary);">
                        <i class="fas fa-bars text-lg"></i>
                    </button>

                    <!-- Breadcrumb -->
                    <nav class="hidden md:flex items-center">
                        <a href="index.php" class="breadcrumb-item hover:text-primary transition-colors">首页</a>
                        <span class="breadcrumb-separator">/</span>
                        <?php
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
                        ];
                        $current_name = $page_names[$current_page] ?? '管理';
                        ?>
                        <span class="breadcrumb-item active"><?php echo $current_name; ?></span>
                    </nav>
                </div>

                <!-- 右侧：用户菜单（主题跟随系统，不再提供手动切换） -->
                <div class="flex items-center gap-2">

                    <!-- User Dropdown -->
                    <div class="relative">
                        <button id="user-dropdown-trigger" onclick="toggleUserDropdown()" class="flex items-center gap-2 px-2 py-1.5 rounded-lg hover:bg-black/5 transition-colors">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center" style="background: var(--primary-light);">
                                <i class="fas fa-user text-sm" style="color: var(--primary);"></i>
                            </div>
                            <span class="hidden md:block text-sm font-medium" style="color: var(--text-primary);"><?php echo $_SESSION['admin_username']; ?></span>
                            <i class="fas fa-chevron-down text-xs hidden md:block" style="color: var(--text-secondary);"></i>
                        </button>

                        <div id="user-dropdown" class="dropdown-menu hidden absolute right-0 top-full mt-2 w-48 rounded-xl overflow-hidden z-50">
                            <div class="p-2">
                                <div class="px-3 py-2 mb-1 border-b" style="border-color: var(--border-color);">
                                    <p class="text-sm font-medium" style="color: var(--text-primary);"><?php echo $_SESSION['admin_username']; ?></p>
                                    <p class="text-xs" style="color: var(--text-secondary);">管理员账户</p>
                                </div>
                                <a href="password.php" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm transition-colors hover:bg-black/5" style="color: var(--text-primary);">
                                    <i class="fas fa-lock text-xs w-4 text-center" style="color: var(--text-secondary);"></i>
                                    修改密码
                                </a>
                                <a href="logout.php" class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm transition-colors hover:bg-red-50" style="color: #ef4444;">
                                    <i class="fas fa-sign-out-alt text-xs w-4 text-center"></i>
                                    退出登录
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="p-4 lg:p-6">
