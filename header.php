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
    // SEO Meta标签
    if (!empty($config['site_description'])) {
        echo '<meta name="description" content="' . htmlspecialchars($config['site_description']) . '">' . "\n";
    }
    if (!empty($config['site_keywords'])) {
        echo '<meta name="keywords" content="' . htmlspecialchars($config['site_keywords']) . '">' . "\n";
    }
    $seo_robots = trim($config['seo_robots'] ?? 'index, follow');
    echo '<meta name="robots" content="' . htmlspecialchars($seo_robots) . '">' . "\n";
    // OG标签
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
    // 自定义Head代码
    if (!empty($config['seo_custom_head'])) {
        echo "\n" . $config['seo_custom_head'] . "\n";
    }
    ?>
    <!-- 引入Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- 引入Font Awesome图标 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <body class="bg-gray-50 min-h-screen flex flex-col">
    <!-- 自定义Tailwind配置 -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#64748b',
                        success: '#10b981',
                        warning: '#f59e0b',
                        danger: '#ef4444',
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .content-auto {
                content-visibility: auto;
            }
        }
    </style>
    <style>
        /* 侧滑栏 - 管理后台风格 */
        :root {
            --sidebar-bg: rgba(255,255,255,0.95);
            --sidebar-border: rgba(226,232,240,0.8);
            --hover-bg: rgba(99,102,241,0.06);
            --active-bg: rgba(99,102,241,0.1);
            --active-text: #6366f1;
        }

        /* ============================================================
           侧边栏：清晰玻璃（与后台一致）
           ------------------------------------------------------------
           不用 backdrop-filter 模糊，背景完全清晰可见。
           玻璃感靠：镜面高光 + 透镜亮边 + 折射色散 + 噪点材质
           ============================================================ */
        #sidebar {
            position: fixed;
            isolation: isolate;
            /* 底色：一层薄白，把背景压柔一点保证文字可读 */
            background: rgba(255, 255, 255, 0.38);

            /* 透镜边缘：右侧 2px 锐利亮边 + 柔光扩散 */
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
        #sidebar::before {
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
        #sidebar::after {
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

        /* 噪点纹理层：真玻璃表面不是绝对光滑的 */
        .sidebar-grain {
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            opacity: 0.35;
            mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='0.5'/%3E%3C/svg%3E");
        }
        #sidebar .nav-item {
            display: flex;
            align-items: center;
            padding: 10px 14px;
            border-radius: 10px;
            color: #64748b;
            transition: all 0.2s ease;
            cursor: pointer;
            text-decoration: none;
        }
        /* 导航项 hover：一块凸起的小玻璃 */
        #sidebar .nav-item:hover {
            background: rgba(255, 255, 255, 0.42);
            color: #0f172a;
            box-shadow:
                inset 0 1px 0 0 rgba(255, 255, 255, 0.95),
                inset 0 -1px 0 0 rgba(255, 255, 255, 0.30),
                0 1px 4px -1px rgba(15, 23, 42, 0.10);
        }
        /* 当前选中项：主色玻璃胶囊 + 左侧高亮条 */
        #sidebar .nav-item.active {
            background: linear-gradient(135deg,
                rgba(99, 102, 241, 0.20) 0%,
                rgba(99, 102, 241, 0.08) 100%);
            color: var(--active-text);
            font-weight: 500;
            box-shadow:
                inset 3px 0 0 0 var(--active-text),
                inset 0 1px 0 0 rgba(255, 255, 255, 0.85),
                inset 0 -1px 0 0 rgba(99, 102, 241, 0.12),
                0 2px 8px -3px rgba(99, 102, 241, 0.26);
        }
        #sidebar .nav-item.active .nav-icon {
            color: var(--active-text);
        }
        #sidebar .nav-item .nav-icon {
            color: #64748b;
            transition: color 0.2s ease;
        }
        #sidebar .nav-item:hover .nav-icon {
            color: #0f172a;
        }
        #sidebar .nav-item.active:hover .nav-icon {
            color: var(--active-text);
        }
        #sidebar .nav-item .nav-label {
            color: inherit;
            font-size: 14px;
            font-weight: 400;
        }
        #sidebar .nav-item.active .nav-label {
            color: var(--active-text);
            font-weight: 500;
        }
        #sidebar .nav-item:hover .nav-label {
            color: #0f172a;
        }
        #sidebar .nav-group-title {
            color: #64748b;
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
            background: linear-gradient(90deg,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 255, 255, 0.75) 20%,
                rgba(255, 255, 255, 0.75) 80%,
                rgba(255, 255, 255, 0) 100%);
            box-shadow: 0 1px 0 0 rgba(148, 163, 184, 0.12);
            margin: 12px 16px;
        }
        #sidebar .sidebar-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.35);
            background: transparent;
        }
        #sidebar .sidebar-footer p {
            color: #94a3b8;
            font-size: 12px;
        }
        #sidebar .site-identity .site-name {
            color: #0f172a;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }
        #sidebar .site-identity .site-desc {
            color: #64748b;
            font-size: 12px;
        }
        #sidebar .nav-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #6366f1;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" style="background-image:
        radial-gradient(circle at 8% 6%,   rgba(99, 102, 241, 0.22) 0, rgba(99, 102, 241, 0.07) 22%, transparent 46%),
        radial-gradient(circle at 92% 2%,  rgba(56, 189, 248, 0.19) 0, rgba(56, 189, 248, 0.06) 20%, transparent 42%),
        radial-gradient(circle at 96% 46%, rgba(168, 85, 247, 0.16) 0, rgba(168, 85, 247, 0.05) 24%, transparent 48%),
        radial-gradient(circle at 4% 78%,  rgba(34, 211, 238, 0.15) 0, rgba(34, 211, 238, 0.04) 22%, transparent 44%),
        radial-gradient(circle at 78% 96%, rgba(244, 114, 182, 0.13) 0, rgba(244, 114, 182, 0.04) 20%, transparent 42%);
        background-attachment: fixed;
        background-repeat: no-repeat;">
    <!-- 侧滑栏遮罩层 -->
    <div id="overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/30 z-40 hidden" style="opacity:0; transition: opacity 0.3s ease;"></div>
    
    <!-- 侧滑栏 -->
    <div id="sidebar" class="fixed top-0 h-full w-72 z-50 overflow-y-auto flex flex-col" style="left: -288px; transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
        <!-- 噪点纹理层（清晰玻璃的材质感） -->
        <div class="sidebar-grain"></div>
        <!-- 顶部留白（状态栏区域） -->
        <div class="h-12"></div>

        <!-- 站点标识 -->
        <div class="site-identity px-5 pb-4">
            <p class="site-name"><?php echo htmlspecialchars($config['site_name']); ?></p>
            <p class="site-desc mt-0.5">API 接口管理平台</p>
        </div>

        <div class="glass-divider"></div>
        
        <!-- 导航区域 -->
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

        <!-- 底部信息 -->
        <div class="sidebar-footer px-6 py-3">
            <p class="text-center">点击空白处关闭</p>
        </div>
    </div>
    
    <!-- 顶部导航栏 -->
    <header class="fixed top-0 left-0 right-0 h-16 bg-white shadow-sm z-30">
        <div class="container mx-auto h-full flex items-center px-4">
            <button onclick="toggleSidebar()" class="mr-4 text-gray-700 hover:text-primary transition-colors">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <a href="index.php" class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($config['site_name']); ?></a>
        </div>
    </header>
    
    <!-- 主内容容器 -->
    <main class="container mx-auto pt-20 pb-10 px-4 max-w-6xl">
