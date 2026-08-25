<?php
if (!defined('IN_SYSTEM')) {
    define('IN_SYSTEM', true);
}
require_once 'function.php';
require_once 'config.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['site_name']); ?></title>
    <?php
    if (!empty($config['site_description'])) {
        echo '<meta name="description" content="' . htmlspecialchars($config['site_description']) . '">' . "\n";
    }
    if (!empty($config['site_keywords'])) {
        echo '<meta name="keywords" content="' . htmlspecialchars($config['site_keywords']) . '">' . "\n";
    }
    $seo_robots = trim($config['seo_robots'] ?? 'index, follow');
    echo '<meta name="robots" content="' . htmlspecialchars($seo_robots) . '">' . "\n";
    $og_title = !empty($config['seo_og_title']) ? $config['seo_og_title'] : ($config['site_name'] ?? '');
    $og_desc = !empty($config['seo_og_desc']) ? $config['seo_og_desc'] : ($config['site_description'] ?? '');
    if (!empty($og_title)) {
        echo '<meta property="og:title" content="' . htmlspecialchars($og_title) . '">' . "\n";
        echo '<meta property="og:site_name" content="' . htmlspecialchars($config['site_name'] ?? '') . '">' . "\n";
    }
    if (!empty($og_desc)) {
        echo '<meta property="og:description" content="' . htmlspecialchars($og_desc) . '">' . "\n";
    }
    echo '<meta property="og:type" content="website">' . "\n";
    if (!empty($config['seo_og_image'])) {
        echo '<meta property="og:image" content="' . htmlspecialchars($config['seo_og_image']) . '">' . "\n";
    }
    if (!empty($config['seo_custom_head'])) {
        echo "\n" . $config['seo_custom_head'] . "\n";
    }
    ?>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <style>
        :root{--bg-main:#f9fafb;--bg-card:#fff;--text-primary:#1f2937;--text-secondary:#6b7280;--border-color:#f3f4f6;--primary:#3b82f6;--primary-light:#eff6ff;--primary-dark:#2563eb;--success:#10b981;--warning:#f59e0b;--danger:#ef4444;--shadow-sm:0 1px 2px rgba(0,0,0,.05);--shadow:0 4px 6px -1px rgba(0,0,0,.1),0 2px 4px -1px rgba(0,0,0,.06)}
        *,*::before,*::after{box-sizing:border-box}
        body{margin:0;background:var(--bg-main);font-family:system-ui,-apple-system,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:var(--text-primary);-webkit-font-smoothing:antialiased;line-height:1.5}
        a{color:inherit;text-decoration:none}
        img{max-width:100%;height:auto}
        ::-webkit-scrollbar{width:6px;height:6px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:#d1d5db;border-radius:3px}
        ::-webkit-scrollbar-thumb:hover{background:#9ca3af}

        /* 关键布局类（替代 Tailwind CDN，性能提升显著） */
        .container{max-width:1200px;margin-left:auto;margin-right:auto;padding-left:1rem;padding-right:1rem}
        .mx-auto{margin-left:auto;margin-right:auto}
        .flex{display:flex}.inline-flex{display:inline-flex}
        .items-center{align-items:center}.items-start{align-items:flex-start}
        .justify-between{justify-content:space-between}.justify-center{justify-content:center}
        .gap-1{gap:.25rem}.gap-2{gap:.5rem}.gap-3{gap:.75rem}.gap-4{gap:1rem}.gap-5{gap:1.25rem}.gap-6{gap:1.5rem}
        .flex-1{flex:1 1 0%}.flex-shrink-0{flex-shrink:0}.flex-wrap{flex-wrap:wrap}
        .grid{display:grid}
        .grid-cols-1{grid-template-columns:repeat(1,minmax(0,1fr))}
        .grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}
        .grid-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}
        .grid-cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}
        .col-span-1{grid-column:span 1/span 1}.col-span-2{grid-column:span 2/span 2}
        .space-y-1>*:not(:first-child){margin-top:.25rem}
        .space-y-2>*:not(:first-child){margin-top:.5rem}
        .space-y-3>*:not(:first-child){margin-top:.75rem}
        .space-y-4>*:not(:first-child){margin-top:1rem}
        .space-y-6>*:not(:first-child){margin-top:1.5rem}
        .w-full{width:100%}.h-full{height:100%}
        .text-center{text-align:center}.text-left{text-align:left}.text-right{text-align:right}
        .truncate{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .min-w-0{min-width:0}
        .relative{position:relative}.absolute{position:absolute}.fixed{position:fixed}
        .hidden{display:none}.block{display:block}.inline-block{display:inline-block}
        .overflow-hidden{overflow:hidden}
        .rounded{border-radius:.25rem}.rounded-md{border-radius:.375rem}.rounded-lg{border-radius:.5rem}.rounded-xl{border-radius:.75rem}.rounded-2xl{border-radius:1rem}.rounded-full{border-radius:9999px}
        .border{border:1px solid var(--border-color)}.border-t{border-top:1px solid var(--border-color)}.border-b{border-bottom:1px solid var(--border-color)}.border-l-4{border-left:4px solid var(--primary)}
        .shadow-sm{box-shadow:var(--shadow-sm)}.shadow{box-shadow:var(--shadow)}.shadow-md{box-shadow:var(--shadow)}.shadow-lg{box-shadow:0 10px 15px -3px rgba(0,0,0,.1)}
        .text-xs{font-size:.75rem;line-height:1rem}.text-sm{font-size:.875rem;line-height:1.25rem}.text-base{font-size:1rem;line-height:1.5rem}.text-lg{font-size:1.125rem;line-height:1.75rem}.text-xl{font-size:1.25rem;line-height:1.75rem}.text-2xl{font-size:1.5rem;line-height:2rem}.text-3xl{font-size:1.875rem;line-height:2.25rem}
        .font-medium{font-weight:500}.font-semibold{font-weight:600}.font-bold{font-weight:700}
        .p-1{padding:.25rem}.p-2{padding:.5rem}.p-3{padding:.75rem}.p-4{padding:1rem}.p-5{padding:1.25rem}.p-6{padding:1.5rem}
        .px-2{padding-left:.5rem;padding-right:.5rem}.px-3{padding-left:.75rem;padding-right:.75rem}.px-4{padding-left:1rem;padding-right:1rem}.px-6{padding-left:1.5rem;padding-right:1.5rem}
        .py-1{padding-top:.25rem;padding-bottom:.25rem}.py-2{padding-top:.5rem;padding-bottom:.5rem}.py-3{padding-top:.75rem;padding-bottom:.75rem}.py-4{padding-top:1rem;padding-bottom:1rem}
        .pt-2{padding-top:.5rem}.pt-4{padding-top:1rem}.pt-6{padding-top:1.5rem}.pt-20{padding-top:5rem}.pt-24{padding-top:6rem}
        .pb-2{padding-bottom:.5rem}.pb-4{padding-bottom:1rem}.pb-6{padding-bottom:1.5rem}.pb-8{padding-bottom:2rem}.pb-10{padding-bottom:2.5rem}.pb-12{padding-bottom:3rem}
        .m-0{margin:0}.mt-1{margin-top:.25rem}.mt-2{margin-top:.5rem}.mt-3{margin-top:.75rem}.mt-4{margin-top:1rem}.mt-6{margin-top:1.5rem}.mt-8{margin-top:2rem}
        .mb-1{margin-bottom:.25rem}.mb-2{margin-bottom:.5rem}.mb-3{margin-bottom:.75rem}.mb-4{margin-bottom:1rem}.mb-5{margin-bottom:1.25rem}.mb-6{margin-bottom:1.5rem}.mb-8{margin-bottom:2rem}
        .ml-1{margin-left:.25rem}.ml-2{margin-left:.5rem}.ml-3{margin-left:.75rem}.ml-4{margin-left:1rem}.ml-auto{margin-left:auto}
        .mr-1{margin-right:.25rem}.mr-2{margin-right:.5rem}.mr-3{margin-right:.75rem}.mr-4{margin-right:1rem}
        .bg-white{background:#fff}.bg-gray-50{background:var(--bg-main)}.bg-gray-100{background:#f3f4f6}
        .text-gray-400{color:#9ca3af}.text-gray-500{color:#6b7280}.text-gray-600{color:#4b5563}.text-gray-700{color:#374151}.text-gray-800{color:#1f2937}.text-gray-900{color:#111827}
        .text-primary{color:var(--primary)}.text-success{color:var(--success)}.text-warning{color:var(--warning)}.text-danger{color:var(--danger)}
        .hover\:bg-primary:hover{background:var(--primary)}.hover\:text-primary:hover{color:var(--primary)}.hover\:bg-gray-50:hover{background:var(--bg-main)}
        .transition-colors{transition:background-color .15s,color .15s,border-color .15s}
        .transition-all{transition:all .2s ease}
        .duration-300{transition-duration:.3s}
        .cursor-pointer{cursor:pointer}
        .break-all{word-break:break-all}
        .whitespace-nowrap{white-space:nowrap}
        .line-clamp-2{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
        .content-auto{content-visibility:auto;contain-intrinsic-size:0 100px}
        .focus\:ring-2:focus{outline:none;box-shadow:0 0 0 3px rgba(59,130,246,.1)}
        .focus\:border-primary:focus{border-color:var(--primary)}

        @media (min-width:640px){
            .sm\:grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}
            .sm\:grid-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}
            .sm\:flex-row{flex-direction:row}
            .sm\:gap-4{gap:1rem}.sm\:gap-6{gap:1.5rem}
            .sm\:p-6{padding:1.5rem}.sm\:p-8{padding:2rem}
            .sm\:text-2xl{font-size:1.5rem;line-height:2rem}
            .sm\:hidden{display:none}
        }
        @media (min-width:768px){
            .md\:grid-cols-2{grid-template-columns:repeat(2,minmax(0,1fr))}
            .md\:grid-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}
            .md\:grid-cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}
        }
        @media (min-width:1024px){
            .lg\:grid-cols-3{grid-template-columns:repeat(3,minmax(0,1fr))}
            .lg\:grid-cols-4{grid-template-columns:repeat(4,minmax(0,1fr))}
            .lg\:hidden{display:none}
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <style>
        #sidebar {
            background: #fff !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
            border-right: 1px solid var(--border-color) !important;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05) !important;
        }
        #sidebar .nav-item {
            display: flex;
            align-items: center;
            padding: 10px 12px;
            border-radius: 8px;
            color: var(--text-secondary);
            transition: all 0.15s ease;
            cursor: pointer;
            text-decoration: none;
        }
        #sidebar .nav-item:hover {
            background: var(--bg-main);
            color: var(--text-primary);
        }
        #sidebar .nav-item.active {
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 500;
        }
        #sidebar .nav-item.active .nav-icon { color: var(--primary); }
        #sidebar .nav-item .nav-icon { color: var(--text-secondary); transition: color 0.15s; }
        #sidebar .nav-item:hover .nav-icon { color: var(--text-primary); }
        #sidebar .nav-item.active:hover .nav-icon { color: var(--primary); }
        #sidebar .nav-item .nav-label { color: inherit; font-size: 14px; font-weight: 400; }
        #sidebar .nav-item.active .nav-label { color: var(--primary); font-weight: 500; }
        #sidebar .nav-item:hover .nav-label { color: var(--text-primary); }
        #sidebar .nav-group-title {
            color: var(--text-secondary);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 0 12px;
            margin-bottom: 8px;
            opacity: 0.7;
        }
        #sidebar .glass-divider {
            height: 1px;
            background: var(--border-color);
            margin: 12px 16px;
        }
        #sidebar .sidebar-footer {
            border-top: 1px solid var(--border-color);
            background: transparent;
        }
        #sidebar .sidebar-footer p {
            color: var(--text-secondary);
            font-size: 12px;
        }
        #sidebar .site-identity .site-name {
            color: var(--text-primary);
            font-size: 16px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }
        #sidebar .site-identity .site-desc {
            color: var(--text-secondary);
            font-size: 12px;
        }
        #sidebar .nav-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--primary);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/30 backdrop-blur-sm z-40 hidden" style="opacity:0; transition: opacity 0.3s ease;"></div>
    
    <div id="sidebar" class="fixed top-0 h-full w-72 z-50 overflow-y-auto flex flex-col" style="left: -288px; transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
        <div class="h-12"></div>

        <div class="site-identity px-5 pb-4">
            <p class="site-name"><?php echo htmlspecialchars($config['site_name']); ?></p>
            <p class="site-desc mt-0.5">API 接口管理平台</p>
        </div>

        <div class="glass-divider"></div>
        
        <nav class="flex-1 px-3 pt-2 pb-4">
            <p class="nav-group-title">导航菜单</p>
            <ul class="space-y-0.5">
                <li>
                    <a href="index.php" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                        <i class="fas fa-home nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">首页</span>
                        <?php if ($current_page == 'index.php'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="stats.php" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'stats.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">调用统计</span>
                        <?php if ($current_page == 'stats.php'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="links.php" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'links.php' ? 'active' : ''; ?>">
                        <i class="fas fa-link nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">友情链接</span>
                        <?php if ($current_page == 'links.php'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="contact.php" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">联系作者</span>
                        <?php if ($current_page == 'contact.php'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="sponsor.php" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'sponsor.php' ? 'active' : ''; ?>">
                        <i class="fas fa-heart nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">赞助作者</span>
                        <?php if ($current_page == 'sponsor.php'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="feedback.php" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'feedback.php' ? 'active' : ''; ?>">
                        <i class="fas fa-comment-dots nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">问题反馈</span>
                        <?php if ($current_page == 'feedback.php'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>

            <div class="glass-divider"></div>

            <p class="nav-group-title">工具</p>
            <ul class="space-y-0.5">
                <li>
                    <a href="api_tester/" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'api_tester/' ? 'active' : ''; ?>">
                        <i class="fas fa-paper-plane nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">接口测试</span>
                        <?php if ($current_page == 'api_tester/'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="user/" class="nav-item flex items-center px-3 py-2.5 <?php echo $current_page == 'user/' ? 'active' : ''; ?>">
                        <i class="fas fa-user nav-icon w-5 text-center mr-3 text-sm"></i>
                        <span class="nav-label">用户中心</span>
                        <?php if ($current_page == 'user/'): ?>
                            <span class="ml-auto nav-dot"></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="sidebar-footer px-6 py-3">
            <p class="text-center">点击空白处关闭</p>
        </div>
    </div>
    
    <header class="fixed top-0 left-0 right-0 h-16 bg-white shadow-sm z-30">
        <div class="container mx-auto h-full flex items-center px-4">
            <button onclick="toggleSidebar()" class="mr-4 text-gray-700 hover:text-primary transition-colors">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <a href="index.php" class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($config['site_name']); ?></a>
        </div>
    </header>
    
    <main class="container mx-auto pt-20 pb-10 px-4 max-w-6xl">