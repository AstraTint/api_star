<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API 请求测试工具</title>
    <!-- 预连接CDN -->
    <link rel="preconnect" href="https://cdn.tailwindcss.com">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <!-- 关键内联CSS：页面骨架立即显示 -->
    <style>
        body{margin:0;background:#f9fafb;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;color:#1f2937}
        .skeleton-header{position:fixed;top:0;left:0;right:0;height:4rem;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.1);z-index:30;display:flex;align-items:center;padding:0 1rem}
        .skeleton-header span{font-size:1.25rem;font-weight:700;color:#1f2937}
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
    function toggleSidebar() {
        var sb = document.getElementById('sidebar');
        var ov = document.getElementById('overlay');
        if (!sb) return;
        var open = sb.classList.toggle('open');
        if (ov) ov.classList.toggle('active', open);
        document.body.style.overflow = open ? 'hidden' : '';
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var sb = document.getElementById('sidebar');
            var ov = document.getElementById('overlay');
            if (sb) sb.classList.remove('open');
            if (ov) ov.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
</script>
<script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#64748b',
                        success: '#10b981',
                        warning: '#f59e0b',
                        danger:  '#ef4444',
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'Consolas', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .content-auto { content-visibility: auto; }
            .btn-primary {
                @apply bg-primary text-white rounded-lg hover:bg-primary/90 active:bg-primary/80 transition-all duration-200 flex items-center gap-2 font-medium shadow-sm hover:shadow;
            }
            .btn-secondary {
                @apply bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 active:bg-gray-300 transition-all duration-200 flex items-center gap-2 font-medium;
            }
        }
    </style>
    <style>
        body { background: #f9fafb; color: #1f2937; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #9ca3af; }

        /* 方法色标签 */
        .method-get    { background: rgba(16,185,129,0.10); color: #059669; border-color: rgba(16,185,129,0.25); }
        .method-post   { background: rgba(59,130,246,0.10); color: #2563eb; border-color: rgba(59,130,246,0.25); }
        .method-put    { background: rgba(245,158,11,0.10); color: #d97706; border-color: rgba(245,158,11,0.25); }
        .method-delete { background: rgba(239,68,68,0.10);  color: #dc2626; border-color: rgba(239,68,68,0.25); }

        .status-success { background: rgba(16,185,129,0.10); color: #059669; }
        .status-error   { background: rgba(239,68,68,0.10);  color: #dc2626; }
        .status-redirect{ background: rgba(245,158,11,0.10); color: #d97706; }

        /* 代码块 */
        .code-block {
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 10px;
            font-family: 'JetBrains Mono', Consolas, monospace;
        }

        /* 折叠面板 */
        .collapse-body { max-height: 0; overflow: hidden; transition: max-height 0.3s ease; }
        .collapse-body.open { max-height: 2000px; }
        .rotate-90 { transform: rotate(90deg); }

        /* 历史项 hover */
        .history-item { transition: all 0.15s ease; }
        .history-item:hover { background: rgba(59,130,246,0.04); }

        @keyframes spin-slow { to { transform: rotate(360deg); } }
        .loading-spin { animation: spin-slow 1s linear infinite; }
    
        /* ============================================================
           侧边栏：清晰玻璃（与前台首页一致）
           ============================================================ */
        #sidebar {
            position: fixed; top: 0; left: 0; height: 100vh; width: 288px;
            z-index: 50;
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
            display: flex; flex-direction: column;
            overflow-y: auto;
            transform: translateX(-100%);
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1);
        }
        #sidebar.open { transform: translateX(0); }

        #sidebar::before {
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
        #sidebar::after {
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
        .sidebar-grain {
            position: absolute; inset: 0; z-index: 0; pointer-events: none;
            opacity: 0.35; mix-blend-mode: overlay;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='140' height='140' filter='url(%23n)' opacity='0.5'/%3E%3C/svg%3E");
        }

        /* 侧边栏内容 */
        #sidebar .site-identity { position: relative; z-index: 2; }
        #sidebar .site-name {
            font-size: 16px; font-weight: 600; color: #0f172a;
            letter-spacing: -0.01em;
        }
        #sidebar .site-desc {
            font-size: 12px; color: #64748b;
        }
        #sidebar .glass-divider {
            height: 1px; margin: 12px 16px;
            background: linear-gradient(90deg,
                rgba(255,255,255,0) 0%, rgba(255,255,255,0.75) 20%,
                rgba(255,255,255,0.75) 80%, rgba(255,255,255,0) 100%);
            box-shadow: 0 1px 0 0 rgba(148,163,184,0.12);
            position: relative; z-index: 2;
        }
        #sidebar .nav-group-title {
            font-size: 11px; font-weight: 600; color: #94a3b8;
            text-transform: uppercase; letter-spacing: 0.08em;
            padding: 0 12px; margin-bottom: 8px;
            position: relative; z-index: 2;
        }
        #sidebar .nav-item {
            display: flex; align-items: center;
            padding: 10px 14px; border-radius: 8px;
            color: #64748b; font-size: 14px; font-weight: 500;
            text-decoration: none;
            transition: background 0.22s cubic-bezier(0.22,1,0.36,1),
                        color 0.22s cubic-bezier(0.22,1,0.36,1);
            position: relative; z-index: 2;
        }
        #sidebar .nav-item:hover {
            background: rgba(255,255,255,0.55);
            color: #0f172a;
        }
        #sidebar .nav-item.active {
            background: rgba(99,102,241,0.10);
            color: #6366f1;
            font-weight: 600;
        }
        #sidebar .nav-item.active::before {
            content: '';
            position: absolute; left: 0; top: 50%;
            transform: translateY(-50%);
            width: 3px; height: 18px;
            border-radius: 0 3px 3px 0;
            background: #6366f1;
        }
        #sidebar .nav-icon { width: 18px; text-align: center; font-size: 14px; }
        #sidebar .nav-dot {
            width: 6px; height: 6px; border-radius: 50%;
            background: #6366f1; margin-left: auto;
        }
        #sidebar .sidebar-footer {
            position: relative; z-index: 2;
            border-top: 1px solid rgba(255,255,255,0.35);
            box-shadow: 0 -1px 0 0 rgba(148,163,184,0.10);
        }
        #sidebar .sidebar-footer p { color: #94a3b8; font-size: 12px; }

        /* 遮罩 */
        #overlay {
            position: fixed; inset: 0; z-index: 40;
            background: rgba(15,23,42,0.32);
            opacity: 0; pointer-events: none;
            transition: opacity 0.28s cubic-bezier(0.22,1,0.36,1);
        }
        #overlay.active { opacity: 1; pointer-events: auto; }

    </style>
</head>
<body class="min-h-screen text-gray-700 font-sans" style="background-color: #f8fafc; background-image:
        radial-gradient(circle at 8% 6%,   rgba(99,102,241,0.20) 0, rgba(99,102,241,0.06) 22%, transparent 46%),
        radial-gradient(circle at 92% 2%,  rgba(56,189,248,0.17) 0, rgba(56,189,248,0.05) 20%, transparent 42%),
        radial-gradient(circle at 96% 46%, rgba(168,85,247,0.14) 0, rgba(168,85,247,0.04) 24%, transparent 48%),
        radial-gradient(circle at 4% 78%,  rgba(34,211,238,0.13) 0, rgba(34,211,238,0.04) 22%, transparent 44%),
        radial-gradient(circle at 78% 96%, rgba(244,114,182,0.11) 0, rgba(244,114,182,0.03) 20%, transparent 42%);
        background-attachment: fixed; background-repeat: no-repeat;">
    <!-- 侧边栏遮罩 -->
    <div id="overlay" onclick="toggleSidebar()"></div>

    <!-- 侧边栏：清晰玻璃 -->
    <aside id="sidebar">
        <div class="sidebar-grain"></div>
        <div style="height:48px;"></div>

        <div class="site-identity px-5 pb-4">
            <p class="site-name">繁星API</p>
            <p class="site-desc mt-0.5">API 接口管理平台</p>
        </div>

        <div class="glass-divider"></div>

        <nav class="flex-1 px-3 pt-2 pb-4">
            <p class="nav-group-title">导航菜单</p>
            <ul class="space-y-0.5">
                <li><a href="../index.php" class="nav-item">
                    <i class="fas fa-home nav-icon mr-3"></i><span>首页</span>
                </a></li>
                <li><a href="../stats.php" class="nav-item">
                    <i class="fas fa-chart-bar nav-icon mr-3"></i><span>调用统计</span>
                </a></li>
                <li><a href="../links.php" class="nav-item">
                    <i class="fas fa-link nav-icon mr-3"></i><span>友情链接</span>
                </a></li>
                <li><a href="../contact.php" class="nav-item">
                    <i class="fas fa-envelope nav-icon mr-3"></i><span>联系作者</span>
                </a></li>
                <li><a href="../sponsor.php" class="nav-item">
                    <i class="fas fa-heart nav-icon mr-3"></i><span>赞助作者</span>
                </a></li>
                <li><a href="../feedback.php" class="nav-item">
                    <i class="fas fa-comment-dots nav-icon mr-3"></i><span>问题反馈</span>
                </a></li>
            </ul>

            <div class="glass-divider"></div>

            <p class="nav-group-title">工具</p>
            <ul class="space-y-0.5">
                <li><a href="index.php" class="nav-item active">
                    <i class="fas fa-paper-plane nav-icon mr-3"></i><span>接口测试</span>
                    <span class="nav-dot"></span>
                </a></li>
                <li><a href="../user/" class="nav-item">
                    <i class="fas fa-user nav-icon mr-3"></i><span>用户中心</span>
                </a></li>
            </ul>
        </nav>

        <div class="sidebar-footer px-6 py-3">
            <p class="text-center">点击空白处关闭</p>
        </div>
    </aside>


    <!-- 顶栏：与前台一致的白色导航 -->
    <!-- 顶栏：与前台首页一致 -->
    <header class="fixed top-0 left-0 right-0 h-16 z-30"
            style="background: rgba(255,255,255,0.86); border-bottom: 1px solid rgba(226,232,240,0.9);
                   box-shadow: 0 1px 2px rgba(15,23,42,0.03);">
        <div class="container mx-auto h-full flex items-center px-4">
            <button onclick="toggleSidebar()"
                    class="mr-4 text-gray-700 hover:text-primary transition-colors flex items-center"
                    title="菜单">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <a href="javascript:void(0)" onclick="goHome()" class="text-xl font-bold text-gray-800">
                API 请求测试
            </a>
            <div class="ml-auto flex items-center gap-2">
                <button id="toggleHistory"
                        class="px-3 py-2 rounded-lg text-sm transition-all duration-200 flex items-center gap-1.5"
                        style="background: #fff; color: #64748b; border: 1px solid rgba(226,232,240,0.9);">
                    <i class="fas fa-clock-rotate-left text-xs"></i>
                    <span class="hidden sm:inline">历史记录</span>
                </button>
            </div>
        </div>
    </header>

    <main class="container mx-auto pt-20 pb-12 px-4 max-w-6xl">

        <!-- Hero：与前台首页同款渐变卡片 -->
        <div class="rounded-xl p-5 sm:p-7 mb-6"
             style="background: #ffffff; border: 1px solid rgba(226,232,240,0.9);
                    box-shadow: 0 1px 2px rgba(15,23,42,0.04), 0 1px 3px rgba(15,23,42,0.03);">
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="w-11 h-11 sm:w-12 sm:h-12 bg-gradient-to-br from-primary/20 to-blue-200 rounded-xl flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-paper-plane text-primary text-lg sm:text-xl"></i>
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-2xl font-bold text-gray-800">API 请求测试</h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">发送请求，实时查看响应结果</p>
                </div>
            </div>
        </div>

        <!-- ==================== 请求面板 ==================== -->
        <div class="bg-white rounded-xl shadow-md border border-gray-100 p-4 sm:p-6 mb-4 sm:mb-6">

            <!-- URL 一体化输入条 -->
            <div class="flex flex-col sm:flex-row gap-2 sm:gap-0 sm:items-stretch
                        sm:rounded-lg sm:border sm:border-gray-200 sm:bg-gray-50
                        sm:focus-within:border-primary sm:focus-within:ring-2 sm:focus-within:ring-primary/20
                        transition-all duration-200">
                <!-- 方法 -->
                <div class="relative flex-shrink-0">
                    <select id="method"
                            class="w-full sm:w-auto appearance-none bg-gray-50 sm:bg-transparent
                                   border border-gray-200 sm:border-0 sm:border-r sm:border-gray-200
                                   rounded-lg sm:rounded-none sm:rounded-l-lg
                                   pl-3 sm:pl-4 pr-8 py-2.5 sm:py-3
                                   text-sm font-mono font-semibold text-gray-700
                                   focus:outline-none cursor-pointer min-w-[88px]">
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                    <i class="fas fa-chevron-down absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 pointer-events-none"></i>
                </div>

                <!-- URL -->
                <div class="flex-1 relative">
                    <i class="fas fa-globe absolute left-3 sm:left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs sm:text-sm"></i>
                    <input id="url" type="text"
                           class="w-full bg-gray-50 sm:bg-transparent border border-gray-200 sm:border-0
                                  rounded-lg sm:rounded-none pl-9 sm:pl-10 pr-3 py-2.5 sm:py-3
                                  text-xs sm:text-sm font-mono text-gray-700 placeholder-gray-400
                                  focus:outline-none focus:border-primary sm:focus:ring-0"
                           placeholder="输入请求 URL，例如 https://api.example.com/data">
                </div>

                <!-- 发送 -->
                <button id="send"
                        class="px-5 sm:px-6 py-2.5 sm:py-3 bg-primary text-white
                               rounded-lg sm:rounded-none sm:rounded-r-lg
                               font-medium text-sm hover:bg-primary/90 active:bg-primary/80
                               shadow-sm hover:shadow transition-all duration-200
                               flex items-center justify-center gap-2 whitespace-nowrap">
                    <i class="fas fa-paper-plane text-xs"></i>
                    <span>发送</span>
                </button>
            </div>

            <!-- ============ URL 参数（GET 用）============ -->
            <div class="mt-4" id="querySection">
                <div class="flex items-center justify-between cursor-pointer py-2 px-2 rounded-lg hover:bg-gray-50 transition-colors"
                     id="toggleQuery">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <i class="fas fa-chevron-right text-[10px] text-gray-400 transition-transform duration-200"
                           id="queryArrow"></i>
                        <span class="text-sm text-gray-700 font-medium">URL 参数</span>
                        <span class="text-[10px] text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200 font-mono">Query</span>
                        <span class="text-[11px] text-gray-400">拼在网址后面，如 ?folder=豆包</span>
                    </div>
                    <button id="addQuery"
                            class="px-2.5 py-1 rounded-md text-[11px] text-primary/80 hover:text-primary
                                   hover:bg-primary/5 border border-transparent hover:border-primary/20
                                   transition-all flex items-center gap-1 flex-shrink-0" title="添加 URL 参数">
                        <i class="fas fa-plus text-[9px]"></i>
                        添加
                    </button>
                </div>
                <div class="collapse-body open" id="queryBody">
                    <div class="mt-1 ml-2 pl-3 border-l-2 border-primary/20 space-y-2" id="queryList"></div>
                </div>
            </div>

            <!-- ============ 请求体（POST 用）============ -->
            <div id="bodySection" class="hidden mt-1">
                <div class="flex items-center justify-between cursor-pointer py-2 px-2 rounded-lg hover:bg-gray-50 transition-colors"
                     id="toggleBody">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <i class="fas fa-chevron-right text-[10px] text-gray-400 transition-transform duration-200"
                           id="bodyArrow"></i>
                        <span class="text-sm text-gray-700 font-medium">请求体</span>
                        <span class="text-[10px] text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200 font-mono">Body</span>
                        <span class="text-[11px] text-gray-400">POST/PUT 时发送的数据</span>
                    </div>
                    <button id="addBody"
                            class="px-2.5 py-1 rounded-md text-[11px] text-primary/80 hover:text-primary
                                   hover:bg-primary/5 border border-transparent hover:border-primary/20
                                   transition-all flex items-center gap-1 flex-shrink-0" title="添加请求体参数">
                        <i class="fas fa-plus text-[9px]"></i>
                        添加
                    </button>
                </div>
                <div class="collapse-body open" id="bodyBody">
                    <div class="mt-1 ml-2 pl-3 border-l-2 border-gray-100 space-y-2" id="bodyList"></div>
                </div>
            </div>

            <!-- ============ 请求头（一般不用填）============ -->
            <div class="mt-1">
                <div class="flex items-center justify-between cursor-pointer py-2 px-2 rounded-lg hover:bg-gray-50 transition-colors"
                     id="toggleHeaders">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <i class="fas fa-chevron-right text-[10px] text-gray-400 transition-transform duration-200"
                           id="headersArrow"></i>
                        <span class="text-sm text-gray-700 font-medium">请求头</span>
                        <span class="text-[10px] text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200 font-mono">Headers</span>
                        <span class="text-[11px] text-gray-400">一般不用填，除非接口文档明确要求</span>
                    </div>
                    <button id="addHeader"
                            class="px-2.5 py-1 rounded-md text-[11px] text-primary/80 hover:text-primary
                                   hover:bg-primary/5 border border-transparent hover:border-primary/20
                                   transition-all flex items-center gap-1 flex-shrink-0" title="添加请求头">
                        <i class="fas fa-plus text-[9px]"></i>
                        添加
                    </button>
                </div>
                <div class="collapse-body" id="headersBody">
                    <div class="mt-1 ml-2 pl-3 border-l-2 border-gray-100 space-y-2" id="headersList"></div>
                    <p class="mt-2 ml-2 text-[11px] text-amber-600 hidden" id="headerHint">
                        <i class="fas fa-triangle-exclamation mr-1"></i>
                        这些键名不像 HTTP 请求头，可能你想填的是「URL 参数」
                    </p>
                </div>
            </div>
        </div>

        <!-- 消息提示 -->
        <div id="msg" class="mb-4 sm:mb-6 hidden"></div>

        <!-- ==================== 响应结果 ==================== -->
        <div id="result" class="hidden mb-4 sm:mb-6">
            <div class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden">

                <!-- 状态栏 -->
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 sm:px-5 py-3 border-b border-gray-100">
                    <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                        <span id="statusCode"
                              class="px-2.5 py-1 rounded-md text-[11px] sm:text-xs font-mono font-semibold"></span>
                        <span id="useTime" class="text-[11px] sm:text-xs text-gray-500 font-mono flex items-center gap-1">
                            <i class="fas fa-bolt text-warning text-[9px] sm:text-[10px]"></i>
                            <span></span>
                        </span>
                        <span id="respSize" class="text-[11px] sm:text-xs text-gray-500 font-mono flex items-center gap-1">
                            <i class="fas fa-database text-primary text-[9px] sm:text-[10px]"></i>
                            <span></span>
                        </span>
                    </div>
                    <button onclick="copyResponse()"
                            class="px-2.5 py-1.5 rounded-md text-[11px] sm:text-xs text-gray-500
                                   hover:text-primary hover:bg-primary/5 transition-all duration-150
                                   flex items-center gap-1">
                        <i class="fas fa-copy"></i>
                        复制
                    </button>
                </div>

                <!-- Tab：分段控件风格 -->
                <div class="px-4 sm:px-5 pt-3">
                    <div class="inline-flex bg-gray-50 rounded-lg p-1 border border-gray-100">
                        <button class="resp-tab px-4 py-1.5 rounded-md text-[12px] sm:text-sm font-medium
                                       bg-white text-primary shadow-sm transition-all duration-200"
                                data-tab="body">响应体</button>
                        <button class="resp-tab px-4 py-1.5 rounded-md text-[12px] sm:text-sm font-medium
                                       text-gray-500 hover:text-primary transition-all duration-200"
                                data-tab="headers">响应头</button>
                    </div>
                </div>

                <!-- 响应体 -->
                <div id="tab-body" class="tab-content p-3 sm:p-5">
                    <pre id="respBody"
                         class="code-block p-3 sm:p-4 text-xs sm:text-sm overflow-x-auto
                                max-h-[400px] sm:max-h-[500px] overflow-y-auto leading-relaxed
                                whitespace-pre-wrap break-all"></pre>
                </div>

                <!-- 响应头 -->
                <div id="tab-headers" class="tab-content p-3 sm:p-5 hidden">
                    <pre id="respHeaders"
                         class="code-block p-3 sm:p-4 text-xs sm:text-sm overflow-x-auto
                                max-h-[400px] sm:max-h-[500px] overflow-y-auto leading-relaxed
                                whitespace-pre-wrap"></pre>
                </div>
            </div>
        </div>

        <!-- ==================== 历史记录 ==================== -->
        <div id="historyPanel" class="hidden mb-6">
            <div class="flex justify-between items-center mb-3 sm:mb-4">
                <h2 class="text-sm sm:text-base font-semibold text-gray-700 flex items-center gap-2">
                    <i class="fas fa-clock-rotate-left text-primary text-xs sm:text-sm"></i>
                    请求历史
                </h2>
                <button id="clearHistory"
                        class="text-xs text-danger/80 hover:text-danger transition-colors flex items-center gap-1">
                    <i class="fas fa-trash text-[10px]"></i>
                    清空
                </button>
            </div>
            <div id="historyList"
                 class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden
                        max-h-80 sm:max-h-96 overflow-y-auto">
                <div class="p-6 sm:p-8 text-center text-gray-400 text-xs sm:text-sm">暂无历史记录</div>
            </div>
        </div>
    </main>

    <script>
    (function(){
        'use strict';

        // 通用工具
        function $(id) { try { return document.getElementById(id); } catch(_) { return null; } }
        function safeText(el) { try { return (el && (el.textContent || el.innerText)) || ''; } catch(_) { return ''; } }

        // 全局错误守卫
        try {
            window.addEventListener('error', function(e) { console.warn('[全局错误]', e.message); });
            window.addEventListener('unhandledrejection', function(e) { console.warn('[未处理Promise]', e.reason); e.preventDefault(); });
        } catch(_) {}

        // 元素获取
        var method        = $('method');
        var bodySection   = $('bodySection');
        var send          = $('send');
        var url           = $('url');
        var msg           = $('msg');
        var result        = $('result');
        var statusCode    = $('statusCode');
        var useTime       = $('useTime');
        var respSize      = $('respSize');
        var respHeaders   = $('respHeaders');
        var respBody      = $('respBody');
        var toggleHistory = $('toggleHistory');
        var historyPanel  = $('historyPanel');
        var historyList   = $('historyList');
        var clearHistory  = $('clearHistory');
        var headersList   = $('headersList');
        var bodyList      = $('bodyList');
        var queryList     = $('queryList');

        // ============ 折叠面板 ============
        function setupCollapse(toggleId, bodyId, arrowId) {
            var toggle = $(toggleId);
            var body   = $(bodyId);
            var arrow  = $(arrowId);
            if (!toggle || !body) return;
            toggle.addEventListener('click', function(e) {
                if (e.target.closest('button')) return;
                try {
                    body.classList.toggle('open');
                    if (arrow) arrow.classList.toggle('rotate-90', body.classList.contains('open'));
                } catch(_) {}
            });
        }
        setupCollapse('toggleQuery',   'queryBody',   'queryArrow');
        setupCollapse('toggleHeaders', 'headersBody', 'headersArrow');
        setupCollapse('toggleBody',    'bodyBody',    'bodyArrow');

        // ============ 键值对行管理 ============
        var paramCounter = 0;
        function createParamRow(container, keyPh, valuePh) {
            paramCounter++;
            var idx = paramCounter;
            var row = document.createElement('div');
            row.className = 'flex items-center gap-1.5 sm:gap-2 group/row';
            row.innerHTML =
                '<span class="flex-shrink-0 w-5 h-5 rounded bg-gray-50 border border-gray-200 flex items-center justify-center text-[9px] text-gray-400 font-mono">' + idx + '</span>' +
                '<input type="text" class="param-key flex-1 min-w-0 bg-gray-50 border border-gray-200 rounded-lg px-2.5 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm font-mono text-gray-700 placeholder-gray-400 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20 transition-all" placeholder="' + keyPh + '">' +
                '<span class="flex-shrink-0 text-gray-300 text-xs">=</span>' +
                '<input type="text" class="param-value flex-1 min-w-0 bg-gray-50 border border-gray-200 rounded-lg px-2.5 sm:px-3 py-1.5 sm:py-2 text-xs sm:text-sm font-mono text-gray-700 placeholder-gray-400 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary/20 transition-all" placeholder="' + valuePh + '">' +
                '<button class="param-del flex-shrink-0 w-7 h-7 rounded-lg text-gray-300 group-hover/row:text-danger hover:bg-danger/5 transition-all flex items-center justify-center" title="删除">' +
                    '<i class="fas fa-times text-[10px]"></i>' +
                '</button>';
            row.querySelector('.param-del').addEventListener('click', function() {
                try {
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(10px)';
                    row.style.transition = 'all 0.15s ease';
                    setTimeout(function() { try { row.remove(); } catch(_) {} }, 150);
                } catch(_) { try { row.remove(); } catch(_) {} }
            });
            if (container) {
                container.appendChild(row);
                var keyInput = row.querySelector('.param-key');
                if (keyInput) keyInput.focus();
            }
            return row;
        }

        if ($('addQuery')) {
            $('addQuery').addEventListener('click', function() {
                createParamRow(queryList, '参数名', '参数值');
            });
        }
        if ($('addHeader')) {
            $('addHeader').addEventListener('click', function() {
                createParamRow(headersList, 'Header 名称', 'Header 值');
                checkHeaderHint();
            });
        }
        if ($('addBody')) {
            $('addBody').addEventListener('click', function() {
                createParamRow(bodyList, '参数名', '参数值');
            });
        }

        // 常见 HTTP 请求头前缀/名称，用来判断用户是不是把普通参数填进了请求头
        var KNOWN_HEADER_RE = /^(accept|accept-|content-|authorization|cache-|cookie|host|origin|referer|user-agent|x-|if-|range|connection|pragma|upgrade|via|warning|forwarded|sec-|dnt|te|trailer|transfer-|vary|keep-alive|date|expires|last-modified|etag|location|set-cookie|www-authenticate|access-control-)/i;

        function checkHeaderHint() {
            var hint = $('headerHint');
            if (!hint || !headersList) return;
            var obj = collectParams(headersList);
            var suspicious = [];
            for (var k in obj) {
                if (!KNOWN_HEADER_RE.test(k)) suspicious.push(k);
            }
            if (suspicious.length > 0) {
                hint.classList.remove('hidden');
                hint.innerHTML = '<i class="fas fa-triangle-exclamation mr-1"></i>'
                    + '「' + suspicious.slice(0, 3).join('、') + '」不像 HTTP 请求头。'
                    + '如果这是接口参数，请填到上面的「URL 参数」里';
            } else {
                hint.classList.add('hidden');
            }
        }

        function collectParams(container) {
            var obj = {};
            if (!container) return obj;
            try {
                container.querySelectorAll('.param-row').length; // noop
            } catch(_) {}
            var rows = container.children || [];
            for (var i = 0; i < rows.length; i++) {
                var row = rows[i];
                var keyInput   = row.querySelector ? row.querySelector('.param-key')   : null;
                var valueInput = row.querySelector ? row.querySelector('.param-value') : null;
                if (!keyInput || !valueInput) continue;
                var key = (keyInput.value || '').trim();
                var val = (valueInput.value || '').trim();
                if (key) obj[key] = val;
            }
            return obj;
        }

        // ============ 方法切换 ============
        function updateMethodColor() {
            try {
                var cls = (method.className || '').replace(/method-\w+/g, '').trim();
                method.className = cls + ' method-' + method.value.toLowerCase();
            } catch(_) {}
        }
        if (method) {
            method.addEventListener('change', function() {
                try {
                    if (method.value === 'GET') {
                        bodySection.classList.add('hidden');
                    } else {
                        bodySection.classList.remove('hidden');
                        $('bodyBody').classList.add('open');
                        var arrow = $('bodyArrow');
                        if (arrow) arrow.classList.add('rotate-90');
                    }
                    updateMethodColor();
                } catch(_) {}
            });
            updateMethodColor();
        }

        // ============ Tab 切换 ============
        var respTabs = document.querySelectorAll('.resp-tab');
        for (var i = 0; i < respTabs.length; i++) {
            respTabs[i].addEventListener('click', function() {
                try {
                    for (var j = 0; j < respTabs.length; j++) {
                        respTabs[j].classList.remove('bg-white', 'text-primary', 'shadow-sm');
                        respTabs[j].classList.add('text-gray-500');
                    }
                    this.classList.remove('text-gray-500');
                    this.classList.add('bg-white', 'text-primary', 'shadow-sm');
                    var contents = document.querySelectorAll('.tab-content');
                    for (var k = 0; k < contents.length; k++) contents[k].classList.add('hidden');
                    var id = 'tab-' + (this.getAttribute('data-tab') || 'body');
                    var target = $(id);
                    if (target) target.classList.remove('hidden');
                } catch(_) {}
            });
        }

        // ============ 复制响应 ============
        window.copyResponse = function() {
            var text = safeText(respBody);
            if (!text) return;
            var btn = (window.event && window.event.currentTarget) || document.activeElement;
            function showOk() {
                try { if (btn) { var h = btn.innerHTML; btn.innerHTML = '<i class="fas fa-check"></i> 已复制'; setTimeout(function(){ try { btn.innerHTML = h; } catch(_) {} }, 1500); } } catch(_) {}
            }
            function showFail() {
                try { if (btn) { var h = btn.innerHTML; btn.innerHTML = '<i class="fas fa-times"></i> 失败'; setTimeout(function(){ try { btn.innerHTML = h; } catch(_) {} }, 1500); } } catch(_) {}
            }
            function fallback() {
                try {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.cssText = 'position:fixed;left:-9999px;opacity:0';
                    document.body.appendChild(ta);
                    ta.select();
                    var ok = false;
                    try { ok = document.execCommand('copy'); } catch(_) { ok = false; }
                    document.body.removeChild(ta);
                    if (ok) showOk(); else showFail();
                } catch(_) { showFail(); }
            }
            try {
                if (navigator && navigator.clipboard && navigator.clipboard.writeText && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(showOk).catch(fallback);
                } else {
                    fallback();
                }
            } catch(_) { fallback(); }
        };

        // ============ 消息提示 ============
        function showMsg(text, type) {
            var colors = {
                success: 'bg-success/10 border-success/30 text-success',
                error:   'bg-danger/10  border-danger/30  text-danger',
                info:    'bg-primary/10 border-primary/30 text-primary'
            };
            var icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
            var cls = colors[type] || colors.info;
            var ic  = icons[type]  || icons.info;
            if (msg) {
                msg.innerHTML = '<div class="flex items-center gap-2 px-3 sm:px-4 py-2.5 sm:py-3 rounded-lg border text-xs sm:text-sm ' + cls + '"><i class="fas ' + ic + ' text-[10px] sm:text-xs"></i><span>' + text + '</span></div>';
                msg.classList.remove('hidden');
                setTimeout(function() { try { msg.classList.add('hidden'); } catch(_) {} }, 3000);
            }
        }

        // ============ 发送请求 ============
        if (send) {
            send.addEventListener('click', async function() {
                var u = (url.value || '').trim();
                if (!u) {
                    showMsg('请输入请求 URL', 'error');
                    if (url) url.focus();
                    return;
                }
                send.disabled = true;
                send.innerHTML = '<i class="fas fa-circle-notch loading-spin text-xs"></i> 请求中';
                if (result) result.classList.add('hidden');

                var headerObj = collectParams(headersList);
                var bodyObj   = collectParams(bodyList);
                var queryObj  = queryList ? collectParams(queryList) : {};
                var hasBodyParams = Object.keys(bodyObj).length > 0;
                var hasQueryParams = Object.keys(queryObj).length > 0;
                var reqMethod = method ? method.value : 'GET';

                var fetchUrl = u;

                // URL 参数：无论 GET 还是 POST 都拼到地址后面
                if (hasQueryParams) {
                    var qs = new URLSearchParams(queryObj).toString();
                    fetchUrl += (fetchUrl.indexOf('?') >= 0 ? '&' : '?') + qs;
                }
                var fetchOptions = { method: reqMethod };

                if (Object.keys(headerObj).length > 0) fetchOptions.headers = headerObj;

                if (reqMethod === 'GET') {
                    // GET 时请求体不发送；如果用户误把参数填在「请求体」，
                    // 这里仍然帮他拼到 URL 上，避免"填了没反应"
                    if (hasBodyParams) {
                        var sp = new URLSearchParams(bodyObj);
                        fetchUrl += (fetchUrl.indexOf('?') >= 0 ? '&' : '?') + sp.toString();
                    }
                } else {
                    if (hasBodyParams) {
                        var hasCT = false;
                        try {
                            Object.keys(headerObj).forEach(function(k) { if (k.toLowerCase() === 'content-type') hasCT = true; });
                        } catch(_) {}
                        if (!hasCT) {
                            fetchOptions.headers = fetchOptions.headers || {};
                            fetchOptions.headers['Content-Type'] = 'application/x-www-form-urlencoded';
                            fetchOptions.body = new URLSearchParams(bodyObj);
                        } else {
                            fetchOptions.body = JSON.stringify(bodyObj);
                        }
                    }
                }

                // body 必须转成字符串再交给代理。
                // 之前直接把 URLSearchParams 对象塞进 JSON.stringify，
                // 会被序列化成 {} —— 目标接口收到空 body 就报「参数错误」。
                var bodyStr = '';
                if (reqMethod !== 'GET' && reqMethod !== 'HEAD') {
                    var __b = fetchOptions.body;
                    if (__b != null) {
                        if (typeof __b === 'string') {
                            bodyStr = __b;
                        } else if (typeof __b.toString === 'function') {
                            bodyStr = __b.toString();
                        }
                    }
                }

                var t1 = Date.now();
                try {
                    var proxyBody = {
                        url: fetchUrl,
                        method: reqMethod,
                        headers: headerObj,
                        body: bodyStr
                    };

                    var proxyRes = await fetch('api.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(proxyBody)
                    });
                    // 后端如果抛出 PHP 错误或返回空，res.json() 会直接抛异常，
                    // 这里先取文本再解析，能给出更准确的提示。
                    var rawText = await proxyRes.text();
                    var resData;
                    try {
                        resData = JSON.parse(rawText);
                    } catch (parseErr) {
                        showMsg('代理返回的不是合法 JSON（HTTP ' + proxyRes.status + '）：'
                                + (rawText ? rawText.slice(0, 120) : '(空响应)'), 'error');
                        send.disabled = false;
                        send.innerHTML = '<i class="fas fa-paper-plane text-xs"></i> 发送';
                        return;
                    }
                    var use = Date.now() - t1;

                    // 后端主动报错（协议被拦、URL 非法、cURL 失败等）
                    if (resData.code === -2 || resData.code !== 0) {
                        showMsg('请求失败：' + (resData.msg || '未知错误'), 'error');
                        saveHistoryStatus(0, u, use);
                        // 关键：必须恢复按钮，否则按钮永远卡在"请求中"
                        send.disabled = false;
                        send.innerHTML = '<i class="fas fa-paper-plane text-xs"></i> 发送';
                        return;
                    }

                    var httpStatus = resData.status;
                    var respH = resData.headers || {};
                    var respB = resData.body || '';
                    var isBinary = !!resData.binary;
                    // 大小写无关地取 Content-Type，优先用后端给的小写表
                    var contentType = pickHeader(respH, 'content-type', resData.headers_lower).toLowerCase();

                    function finishBtn() {
                        send.disabled = false;
                        send.innerHTML = '<i class="fas fa-paper-plane text-xs"></i> 发送';
                    }

                    if (httpStatus >= 400) {
                        if (contentType.indexOf('image/') === 0 || contentType.indexOf('video/') === 0 || contentType.indexOf('audio/') === 0) {
                            try {
                                var bytes = toBytes(respB, isBinary);
                                var blob = new Blob([bytes], { type: contentType });
                                var mediaUrl = URL.createObjectURL(blob);
                                var type = contentType.indexOf('image/') === 0 ? 'image' : (contentType.indexOf('video/') === 0 ? 'video' : 'audio');
                                showResultMedia(httpStatus, use, blob.size, type, mediaUrl, buildHeaders(respH));
                                saveHistoryStatus(httpStatus, u, use);
                                showMsg('请求完成 (HTTP ' + httpStatus + ')', 'success');
                            } catch(e) {
                                showResultText(httpStatus, use, (respB || '').length, respB || ('HTTP ' + httpStatus), buildHeaders(respH));
                                saveHistoryStatus(httpStatus, u, use);
                                showMsg('请求失败 (HTTP ' + httpStatus + ')', 'error');
                            }
                        } else {
                            var displayText = respB;
                            try { displayText = JSON.stringify(JSON.parse(respB), null, 2); } catch(_) {}
                            showResultText(httpStatus, use, new Blob([displayText]).size, displayText, buildHeaders(respH));
                            saveHistoryStatus(httpStatus, u, use);
                            showMsg('请求失败 (HTTP ' + httpStatus + ')', 'error');
                        }
                        finishBtn();
                        return;
                    }

                    if (contentType.indexOf('image/') === 0 || contentType.indexOf('video/') === 0 || contentType.indexOf('audio/') === 0) {
                        try {
                            var bytes2 = toBytes(respB, isBinary);
                            var blob2 = new Blob([bytes2], { type: contentType });
                            var mediaUrl2 = URL.createObjectURL(blob2);
                            var type2 = contentType.indexOf('image/') === 0 ? 'image' : (contentType.indexOf('video/') === 0 ? 'video' : 'audio');
                            showResultMedia(httpStatus, use, blob2.size, type2, mediaUrl2, buildHeaders(respH));
                            showMsg('请求成功', 'success');
                        } catch(e) {
                            showResultText(httpStatus, use, (respB || '').length, respB, buildHeaders(respH));
                            showMsg('请求成功', 'success');
                        }
                    } else {
                        var displayText2 = respB;
                        try { displayText2 = JSON.stringify(JSON.parse(respB), null, 2); } catch(_) {}
                        showResultText(httpStatus, use, new Blob([displayText2]).size, displayText2, buildHeaders(respH));
                        showMsg('请求成功', 'success');
                    }
                    saveHistoryStatus(httpStatus, u, use);
                    finishBtn();
                } catch (error) {
                    var use2 = Date.now() - t1;
                    var errMsg = (error && error.message) || '网络错误';
                    if (errMsg.indexOf('Failed to fetch') >= 0 || errMsg.indexOf('NetworkError') >= 0) {
                        showMsg('请求失败：可能是跨域限制或网络错误，请检查 URL', 'error');
                    } else {
                        showMsg('请求失败：' + errMsg, 'error');
                    }
                    saveHistoryStatus(0, u, use2);
                    send.disabled = false;
                    send.innerHTML = '<i class="fas fa-paper-plane text-xs"></i> 发送';
                }
            });
        }

        /**
         * 大小写无关地取响应头
         * 后端额外返回 headers_lower（全部小写键），优先用它。
         */
        function pickHeader(hdrs, name, lowerMap) {
            if (lowerMap && lowerMap[name] != null) return String(lowerMap[name]);
            if (!hdrs) return '';
            var want = name.toLowerCase();
            for (var k in hdrs) {
                if (!Object.prototype.hasOwnProperty.call(hdrs, k)) continue;
                if (String(k).toLowerCase() === want) return String(hdrs[k]);
            }
            return '';
        }

        /**
         * 把响应体转成 Uint8Array
         *
         * isBinary 为 true 时后端给的是 base64，这里解码；
         * 否则按 UTF-8 编码。
         * 注意：TextEncoder().encode() 返回的就是 Uint8Array，
         * 之前又对它调 charCodeAt() 会直接抛 TypeError（Uint8Array 没这个方法），
         * 结果媒体永远渲染不出来。
         */
        function toBytes(body, isBinary) {
            body = body || '';
            if (isBinary) {
                var bin = atob(body);
                var arr = new Uint8Array(bin.length);
                for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
                return arr;
            }
            if (typeof TextEncoder !== 'undefined') {
                return new TextEncoder().encode(body);
            }
            // 老浏览器兜底
            var utf8 = unescape(encodeURIComponent(body));
            var out = new Uint8Array(utf8.length);
            for (var j = 0; j < utf8.length; j++) out[j] = utf8.charCodeAt(j);
            return out;
        }

        function buildHeaders(obj) {
            if (!obj) return null;
            if (typeof obj.forEach === 'function') return obj;
            var entries = [];
            try { entries = Object.entries(obj); } catch(_) { return null; }
            return {
                forEach: function(cb) { for (var i = 0; i < entries.length; i++) cb(entries[i][1], entries[i][0]); },
                get: function(k) { return obj[k] != null ? obj[k] : (obj[k.toLowerCase()] != null ? obj[k.toLowerCase()] : null); }
            };
        }

        function showResultText(status, use, size, text, headers) {
            try {
                if (result) {
                    result.classList.remove('hidden');
                    result.style.animation = 'none';
                    void result.offsetWidth;
                    result.style.animation = 'fadeIn 0.3s ease-out';
                }
                if (statusCode) {
                    statusCode.textContent = status;
                    if (status >= 200 && status < 300) statusCode.className = 'px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-mono font-semibold status-success';
                    else if (status >= 300 && status < 400) statusCode.className = 'px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-mono font-semibold status-redirect';
                    else statusCode.className = 'px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-mono font-semibold status-error';
                }
                if (useTime) useTime.querySelector('span').textContent = use + 'ms';
                if (respSize) respSize.querySelector('span').textContent = formatBytes(size);

                var headerStr = '';
                if (headers) {
                    try {
                        headers.forEach(function(value, key) { headerStr += key + ': ' + value + '\n'; });
                    } catch(_) {}
                }
                if (respHeaders) respHeaders.textContent = headerStr || '无';
                if (respBody) respBody.textContent = text || '无返回';

                // 切换到响应体 tab
                var tabs = document.querySelectorAll('.resp-tab');
                for (var i = 0; i < tabs.length; i++) {
                    tabs[i].classList.remove('bg-white', 'text-primary', 'shadow-sm');
                    tabs[i].classList.add('text-gray-500');
                }
                var bodyTab = document.querySelector('.resp-tab[data-tab="body"]');
                if (bodyTab) {
                    bodyTab.classList.remove('text-gray-500');
                    bodyTab.classList.add('bg-white', 'text-primary', 'shadow-sm');
                }
                var contents = document.querySelectorAll('.tab-content');
                for (var j = 0; j < contents.length; j++) contents[j].classList.add('hidden');
                var tabBody = $('tab-body');
                if (tabBody) tabBody.classList.remove('hidden');
            } catch(_) {}
        }

        function showResultMedia(status, use, size, type, mediaUrl, headers) {
            try {
                if (result) {
                    result.classList.remove('hidden');
                    result.style.animation = 'none';
                    void result.offsetWidth;
                    result.style.animation = 'fadeIn 0.3s ease-out';
                }
                if (statusCode) {
                    statusCode.textContent = status;
                    statusCode.className = 'px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-mono font-semibold status-success';
                }
                if (useTime) useTime.querySelector('span').textContent = use + 'ms';
                if (respSize) respSize.querySelector('span').textContent = formatBytes(size);

                var headerStr = '';
                if (headers) {
                    try { headers.forEach(function(value, key) { headerStr += key + ': ' + value + '\n'; }); } catch(_) {}
                }
                if (respHeaders) respHeaders.textContent = headerStr || '无';

                var mediaHtml = '';
                if (type === 'image') {
                    mediaHtml = '<img src="' + mediaUrl + '" style="max-width:100%;max-height:500px;border-radius:8px;display:block;margin:0 auto;">';
                } else if (type === 'video') {
                    mediaHtml = '<video controls src="' + mediaUrl + '" style="max-width:100%;max-height:500px;border-radius:8px;display:block;margin:0 auto;"></video>';
                } else if (type === 'audio') {
                    mediaHtml = '<div style="display:flex;justify-content:center;padding:20px 0;"><audio controls src="' + mediaUrl + '" style="width:100%;max-width:400px;"></audio></div>';
                }
                if (respBody) respBody.innerHTML = mediaHtml;

                var tabs = document.querySelectorAll('.resp-tab');
                for (var i = 0; i < tabs.length; i++) {
                    tabs[i].classList.remove('bg-white', 'text-primary', 'shadow-sm');
                    tabs[i].classList.add('text-gray-500');
                }
                var bodyTab = document.querySelector('.resp-tab[data-tab="body"]');
                if (bodyTab) {
                    bodyTab.classList.remove('text-gray-500');
                    bodyTab.classList.add('bg-white', 'text-primary', 'shadow-sm');
                }
                var contents = document.querySelectorAll('.tab-content');
                for (var j = 0; j < contents.length; j++) contents[j].classList.add('hidden');
                var tabBody = $('tab-body');
                if (tabBody) tabBody.classList.remove('hidden');
            } catch(_) {}
        }

        function saveHistoryStatus(status, reqUrl, use) {
            try { saveHistory({ status: status }, reqUrl, use); } catch(_) {}
        }

        // URL 回车发送
        if (url) {
            url.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && send) send.click();
            });
        }

        // ============ 工具函数 ============
        function formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        }

        // ============ 历史记录 ============
        function getHistory() {
            try { return JSON.parse(localStorage.getItem('apiHistory') || '[]'); } catch(_) { return []; }
        }
        function saveHistory(xhr, reqUrl, use) {
            try {
                var his = getHistory();
                his.unshift({
                    time: new Date().toLocaleString('zh-CN'),
                    method: method ? method.value : 'GET',
                    url: reqUrl,
                    status: xhr.status,
                    use: use
                });
                if (his.length > 30) his.splice(30);
                localStorage.setItem('apiHistory', JSON.stringify(his));
                renderHistory();
            } catch(_) {}
        }
        function renderHistory() {
            var his = getHistory();
            if (!historyList) return;
            if (!his.length) {
                historyList.innerHTML = '<div class="p-6 sm:p-8 text-center text-gray-400 text-xs sm:text-sm">暂无历史记录</div>';
                return;
            }
            historyList.innerHTML = '';
            for (var i = 0; i < his.length; i++) {
                (function(h) {
                    var methodClass = 'method-' + (h.method || 'GET').toLowerCase();
                    var statusClass = (h.status >= 200 && h.status < 300) ? 'text-success' : 'text-danger';
                    var d = document.createElement('div');
                    d.className = 'history-item flex flex-wrap items-center gap-2 sm:gap-3 px-3 sm:px-5 py-2.5 sm:py-3 border-b border-gray-100 last:border-0 cursor-pointer';
                    d.innerHTML =
                        '<span class="px-1.5 sm:px-2 py-0.5 rounded text-[9px] sm:text-[10px] font-mono font-semibold border ' + methodClass + '">' + (h.method || '') + '</span>' +
                        '<span class="text-[11px] sm:text-xs font-mono ' + statusClass + ' font-medium">' + (h.status || 0) + '</span>' +
                        '<span class="text-[10px] sm:text-[11px] text-gray-400 font-mono">' + (h.use || 0) + 'ms</span>' +
                        '<span class="flex-1 min-w-0 text-[11px] sm:text-xs text-gray-600 truncate font-mono">' + (h.url || '') + '</span>' +
                        '<span class="text-[9px] sm:text-[10px] text-gray-400 whitespace-nowrap">' + (h.time || '') + '</span>';
                    d.addEventListener('click', function() {
                        try {
                            if (method) {
                                method.value = h.method || 'GET';
                                updateMethodColor();
                            }
                            if (url) url.value = h.url || '';
                            if (method && method.value !== 'GET' && bodySection) {
                                bodySection.classList.remove('hidden');
                                var b = $('bodyBody'); if (b) b.classList.add('open');
                                var ba = $('bodyArrow'); if (ba) ba.classList.add('rotate-90');
                            } else if (bodySection) {
                                bodySection.classList.add('hidden');
                            }
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        } catch(_) {}
                    });
                    historyList.appendChild(d);
                })(his[i]);
            }
        }

        if (toggleHistory) {
            toggleHistory.addEventListener('click', function() {
                if (!historyPanel) return;
                historyPanel.classList.toggle('hidden');
                if (!historyPanel.classList.contains('hidden')) renderHistory();
            });
        }
        if (clearHistory) {
            clearHistory.addEventListener('click', function() {
                try { localStorage.removeItem('apiHistory'); renderHistory(); } catch(_) {}
            });
        }

        // 返回首页
        window.goHome = function() {
            try { window.location.href = (window.location.origin || '') + '/'; } catch(_) {}
        };

        // 初始添加一个空的 Body 参数行（POST 模式下）
        if (bodyList && bodyList.children.length === 0) {
            // 不预填，用户按需添加
        }
    })();

    // 淡入动画
    var styleSheet = document.createElement('style');
    styleSheet.textContent = '@keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }';
    document.head.appendChild(styleSheet);
    </script>
</body>
</html>
