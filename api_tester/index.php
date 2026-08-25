<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API 请求测试工具</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <style>
        body{margin:0;background:#f9fafb;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;color:#1f2937}
        .skeleton-header{position:fixed;top:0;left:0;right:0;height:4rem;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.1);z-index:30;display:flex;align-items:center;padding:0 1rem}
        .skeleton-header span{font-size:1.25rem;font-weight:700;color:#1f2937}
    </style>
    <script src="https://cdn.jsdelivr.net/npm/tailwindcss-cdn@3.4.10/tailwindcss.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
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

        .method-get    { background: rgba(16,185,129,0.10); color: #059669; border-color: rgba(16,185,129,0.25); }
        .method-post   { background: rgba(59,130,246,0.10); color: #2563eb; border-color: rgba(59,130,246,0.25); }
        .method-put    { background: rgba(245,158,11,0.10); color: #d97706; border-color: rgba(245,158,11,0.25); }
        .method-delete { background: rgba(239,68,68,0.10);  color: #dc2626; border-color: rgba(239,68,68,0.25); }

        .status-success { background: rgba(16,185,129,0.10); color: #059669; }
        .status-error   { background: rgba(239,68,68,0.10);  color: #dc2626; }
        .status-redirect{ background: rgba(245,158,11,0.10); color: #d97706; }

        .code-block {
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 10px;
            font-family: 'JetBrains Mono', Consolas, monospace;
        }

        .collapse-body { max-height: 0; overflow: hidden; transition: max-height 0.3s ease; }
        .collapse-body.open { max-height: 2000px; }
        .rotate-90 { transform: rotate(90deg); }

        .history-item { transition: all 0.15s ease; }
        .history-item:hover { background: rgba(59,130,246,0.04); }

        @keyframes spin-slow { to { transform: rotate(360deg); } }
        .loading-spin { animation: spin-slow 1s linear infinite; }
    </style>
</head>
<body class="min-h-screen text-gray-700 font-sans">
    <header class="fixed top-0 left-0 right-0 h-16 bg-white shadow-sm z-30">
        <div class="container mx-auto h-full flex items-center px-4">
            <a href="javascript:void(0)" onclick="goHome()" class="mr-4 text-gray-500 hover:text-primary transition-colors flex items-center gap-1 text-sm">
                <i class="fas fa-chevron-left text-xs"></i>
                <span>返回首页</span>
            </a>
            <a href="javascript:void(0)" onclick="goHome()" class="text-xl font-bold text-gray-800">API 请求测试</a>
            <div class="ml-auto flex items-center gap-2">
                <button id="toggleHistory" class="px-3 py-1.5 bg-gray-50 text-gray-600 border border-gray-200 rounded-lg text-sm hover:bg-primary/5 hover:text-primary hover:border-primary/30 transition-all duration-200 flex items-center gap-1.5">
                    <i class="fas fa-clock-rotate-left text-xs"></i>
                    <span class="hidden sm:inline">历史记录</span>
                </button>
            </div>
        </div>
    </header>

    <main class="container mx-auto pt-20 pb-10 px-4 max-w-5xl">
        <div class="bg-gradient-to-r from-primary/10 to-blue-50 rounded-2xl p-5 sm:p-7 mb-6 border border-primary/10">
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="w-11 h-11 sm:w-12 sm:h-12 bg-gradient-to-br from-primary/20 to-blue-200 rounded-xl flex items-center justify-center">
                    <i class="fas fa-terminal text-primary text-lg sm:text-xl"></i>
                </div>
                <div>
                    <h1 class="text-lg sm:text-2xl font-bold text-gray-800">API 请求测试</h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">发送请求并查看实时响应</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-4 sm:mb-6 border border-gray-100">
            <h2 class="text-base sm:text-lg font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
                <i class="fas fa-paper-plane text-primary mr-2"></i>
                请求配置
            </h2>

            <div class="flex flex-col sm:flex-row gap-2 sm:gap-3 mb-4 sm:mb-5">
                <div class="flex gap-2 sm:gap-3">
                    <div class="relative flex-shrink-0">
                        <select id="method" class="appearance-none bg-gray-50 border border-gray-200 rounded-lg pl-3 sm:pl-4 pr-7 sm:pr-8 py-2.5 sm:py-3 text-sm font-mono font-semibold focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors cursor-pointer min-w-[80px] sm:min-w-[100px]">
                            <option value="GET">GET</option>
                            <option value="POST">POST</option>
                            <option value="PUT">PUT</option>
                            <option value="DELETE">DELETE</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-2.5 sm:right-3 top-1/2 -translate-y-1/2 text-[10px] sm:text-xs text-gray-400 pointer-events-none"></i>
                    </div>
                    <button id="send" class="px-5 sm:px-6 py-2.5 sm:py-3 bg-primary text-white rounded-lg font-medium text-sm hover:bg-primary/90 active:bg-primary/80 shadow-sm hover:shadow transition-all duration-200 flex items-center gap-2 whitespace-nowrap">
                        <i class="fas fa-paper-plane text-xs"></i>
                        <span>发送</span>
                    </button>
                </div>
                <div class="flex-1 relative">
                    <i class="fas fa-globe absolute left-3 sm:left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs sm:text-sm"></i>
                    <input id="url" type="text" class="w-full bg-gray-50 border border-gray-200 rounded-lg pl-9 sm:pl-10 pr-3 sm:pr-4 py-2.5 sm:py-3 text-xs sm:text-sm font-mono text-gray-700 placeholder-gray-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200" placeholder="输入请求 URL，例如 https://api.example.com/data">
                </div>
            </div>

            <div class="mb-3 sm:mb-4">
                <div class="flex items-center justify-between cursor-pointer py-2 px-1 rounded-md hover:bg-gray-50 transition-colors" id="toggleHeaders">
                    <div class="flex items-center gap-2.5">
                        <i class="fas fa-chevron-right text-[10px] text-gray-400 transition-transform duration-200" id="headersArrow"></i>
                        <span class="text-sm text-gray-700 font-medium">Headers</span>
                        <span class="text-[10px] text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200 font-mono">可选</span>
                    </div>
                    <button id="addHeader" class="px-2.5 py-1 rounded-md text-[11px] text-primary/80 hover:text-primary hover:bg-primary/5 border border-transparent hover:border-primary/20 transition-all flex items-center gap-1" title="添加请求头">
                        <i class="fas fa-plus text-[9px]"></i>
                        添加
                    </button>
                </div>
                <div class="collapse-body" id="headersBody">
                    <div class="mt-1 ml-1 pl-3 border-l-2 border-gray-100 space-y-2" id="headersList"></div>
                </div>
            </div>

            <div id="bodySection" class="hidden">
                <div class="flex items-center justify-between cursor-pointer py-2 px-1 rounded-md hover:bg-gray-50 transition-colors" id="toggleBody">
                    <div class="flex items-center gap-2.5">
                        <i class="fas fa-chevron-right text-[10px] text-gray-400 transition-transform duration-200" id="bodyArrow"></i>
                        <span class="text-sm text-gray-700 font-medium">Body</span>
                        <span class="text-[10px] text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200 font-mono">Params</span>
                    </div>
                    <button id="addBody" class="px-2.5 py-1 rounded-md text-[11px] text-primary/80 hover:text-primary hover:bg-primary/5 border border-transparent hover:border-primary/20 transition-all flex items-center gap-1" title="添加参数">
                        <i class="fas fa-plus text-[9px]"></i>
                        添加
                    </button>
                </div>
                <div class="collapse-body open" id="bodyBody">
                    <div class="mt-1 ml-1 pl-3 border-l-2 border-gray-100 space-y-2" id="bodyList"></div>
                </div>
            </div>
        </div>

        <div id="msg" class="mb-4 sm:mb-6 hidden"></div>

        <div id="result" class="hidden mb-4 sm:mb-6">
            <div class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 px-3 sm:px-5 py-2.5 sm:py-3 border-b border-gray-100">
                    <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                        <span id="statusCode" class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[11px] sm:text-xs font-mono font-semibold"></span>
                        <span id="useTime" class="text-[11px] sm:text-xs text-gray-500 font-mono flex items-center gap-1">
                            <i class="fas fa-bolt text-warning text-[9px] sm:text-[10px]"></i>
                            <span></span>
                        </span>
                        <span id="respSize" class="text-[11px] sm:text-xs text-gray-500 font-mono flex items-center gap-1">
                            <i class="fas fa-database text-primary text-[9px] sm:text-[10px]"></i>
                            <span></span>
                        </span>
                    </div>
                    <button onclick="copyResponse()" class="px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-md text-[11px] sm:text-xs text-gray-500 hover:text-primary hover:bg-primary/5 transition-all duration-150 flex items-center gap-1">
                        <i class="fas fa-copy"></i>
                        复制
                    </button>
                </div>

                <div class="flex border-b border-gray-100">
                    <button class="resp-tab px-4 sm:px-5 py-2 sm:py-2.5 text-[12px] sm:text-sm font-medium text-primary border-b-2 border-primary" data-tab="body">响应体</button>
                    <button class="resp-tab px-4 sm:px-5 py-2 sm:py-2.5 text-[12px] sm:text-sm font-medium text-gray-500 hover:text-primary border-b-2 border-transparent transition-colors" data-tab="headers">响应头</button>
                </div>

                <div id="tab-body" class="tab-content p-3 sm:p-5">
                    <pre id="respBody" class="code-block p-3 sm:p-5 text-xs sm:text-sm overflow-x-auto max-h-[400px] sm:max-h-[500px] overflow-y-auto leading-relaxed whitespace-pre-wrap break-all"></pre>
                </div>

                <div id="tab-headers" class="tab-content p-3 sm:p-5 hidden">
                    <pre id="respHeaders" class="code-block p-3 sm:p-5 text-xs sm:text-sm overflow-x-auto max-h-[400px] sm:max-h-[500px] overflow-y-auto leading-relaxed whitespace-pre-wrap"></pre>
                </div>
            </div>
        </div>

        <div id="historyPanel" class="hidden mb-6">
            <div class="flex justify-between items-center mb-3 sm:mb-4">
                <h2 class="text-sm sm:text-base font-semibold text-gray-700 flex items-center gap-2">
                    <i class="fas fa-clock-rotate-left text-primary text-xs sm:text-sm"></i>
                    请求历史
                </h2>
                <button id="clearHistory" class="text-xs text-danger/80 hover:text-danger transition-colors flex items-center gap-1">
                    <i class="fas fa-trash text-[10px]"></i>
                    清空
                </button>
            </div>
            <div id="historyList" class="bg-white rounded-xl shadow-md border border-gray-100 overflow-hidden max-h-80 sm:max-h-96 overflow-y-auto">
                <div class="p-6 sm:p-8 text-center text-gray-400 text-xs sm:text-sm">暂无历史记录</div>
            </div>
        </div>
    </main>

    <script>
    (function(){
        'use strict';

        function $(id) { try { return document.getElementById(id); } catch(_) { return null; } }
        function safeText(el) { try { return (el && (el.textContent || el.innerText)) || ''; } catch(_) { return ''; } }

        try {
            window.addEventListener('error', function(e) { console.warn('[全局错误]', e.message); });
            window.addEventListener('unhandledrejection', function(e) { console.warn('[未处理Promise]', e.reason); e.preventDefault(); });
        } catch(_) {}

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
        setupCollapse('toggleHeaders', 'headersBody', 'headersArrow');
        setupCollapse('toggleBody',    'bodyBody',    'bodyArrow');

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

        if ($('addHeader')) {
            $('addHeader').addEventListener('click', function() {
                createParamRow(headersList, 'Header 名称', 'Header 值');
            });
        }
        if ($('addBody')) {
            $('addBody').addEventListener('click', function() {
                createParamRow(bodyList, '参数名', '参数值');
            });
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

        var respTabs = document.querySelectorAll('.resp-tab');
        for (var i = 0; i < respTabs.length; i++) {
            respTabs[i].addEventListener('click', function() {
                try {
                    for (var j = 0; j < respTabs.length; j++) {
                        respTabs[j].classList.remove('text-primary', 'border-primary');
                        respTabs[j].classList.add('text-gray-500', 'border-transparent');
                    }
                    this.classList.remove('text-gray-500', 'border-transparent');
                    this.classList.add('text-primary', 'border-primary');
                    var contents = document.querySelectorAll('.tab-content');
                    for (var k = 0; k < contents.length; k++) contents[k].classList.add('hidden');
                    var id = 'tab-' + (this.getAttribute('data-tab') || 'body');
                    var target = $(id);
                    if (target) target.classList.remove('hidden');
                } catch(_) {}
            });
        }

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
                var hasBodyParams = Object.keys(bodyObj).length > 0;
                var reqMethod = method ? method.value : 'GET';

                var fetchUrl = u;
                var fetchOptions = { method: reqMethod };

                if (Object.keys(headerObj).length > 0) fetchOptions.headers = headerObj;

                if (reqMethod === 'GET') {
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

                var t1 = Date.now();
                try {
                    var proxyBody = {
                        url: fetchUrl,
                        method: reqMethod,
                        headers: headerObj,
                        body: reqMethod !== 'GET' ? (fetchOptions.body || '') : ''
                    };

                    var proxyRes = await fetch('api.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(proxyBody)
                    });
                    var resData = await proxyRes.json();
                    var use = Date.now() - t1;

                    if (resData.code === -2) {
                        showMsg('请求失败：' + (resData.msg || 'cURL 错误'), 'error');
                        saveHistoryStatus(0, u, use);
                        return;
                    }
                    if (resData.code !== 0) {
                        showMsg('请求失败：' + (resData.msg || '未知错误'), 'error');
                        return;
                    }

                    var httpStatus = resData.status;
                    var respH = resData.headers || {};
                    var respB = resData.body || '';
                    var isBinary = !!resData.binary;
                    var contentType = ((respH['Content-Type'] || respH['content-type'] || '') || '').toLowerCase();

                    function finishBtn() {
                        send.disabled = false;
                        send.innerHTML = '<i class="fas fa-paper-plane text-xs"></i> 发送';
                    }

                    if (httpStatus >= 400) {
                        if (contentType.indexOf('image/') === 0 || contentType.indexOf('video/') === 0 || contentType.indexOf('audio/') === 0) {
                            try {
                                var raw = isBinary ? atob(respB) : new TextEncoder().encode(respB);
                                var bytes = new Uint8Array(raw.length);
                                for (var bi = 0; bi < raw.length; bi++) bytes[bi] = raw.charCodeAt(bi);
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
                            var raw2 = isBinary ? atob(respB) : new TextEncoder().encode(respB);
                            var bytes2 = new Uint8Array(raw2.length);
                            for (var bi2 = 0; bi2 < raw2.length; bi2++) bytes2[bi2] = raw2.charCodeAt(bi2);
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

                var tabs = document.querySelectorAll('.resp-tab');
                for (var i = 0; i < tabs.length; i++) {
                    tabs[i].classList.remove('text-primary', 'border-primary');
                    tabs[i].classList.add('text-gray-500', 'border-transparent');
                }
                var bodyTab = document.querySelector('.resp-tab[data-tab="body"]');
                if (bodyTab) {
                    bodyTab.classList.remove('text-gray-500', 'border-transparent');
                    bodyTab.classList.add('text-primary', 'border-primary');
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
                    tabs[i].classList.remove('text-primary', 'border-primary');
                    tabs[i].classList.add('text-gray-500', 'border-transparent');
                }
                var bodyTab = document.querySelector('.resp-tab[data-tab="body"]');
                if (bodyTab) {
                    bodyTab.classList.remove('text-gray-500', 'border-transparent');
                    bodyTab.classList.add('text-primary', 'border-primary');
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

        if (url) {
            url.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && send) send.click();
            });
        }

        function formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(1) + ' MB';
        }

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

        window.goHome = function() {
            try { window.location.href = (window.location.origin || '') + '/'; } catch(_) {}
        };

        if (bodyList && bodyList.children.length === 0) {
        }
    })();

    var styleSheet = document.createElement('style');
    styleSheet.textContent = '@keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }';
    document.head.appendChild(styleSheet);
    </script>
</body>
</html>