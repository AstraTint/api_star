    </main>
    <script>
    (function() {
        const sidebar = document.getElementById('adSidebar');
        const overlay = document.getElementById('adSidebarOverlay');
        const isDesktop = () => window.innerWidth >= 1024;

        window.toggleAdSidebar = function() {
            if (isDesktop()) return; // PC端不可关闭
            if (sidebar) sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('open');
        };
        window.closeAdSidebar = function() {
            if (sidebar) sidebar.classList.remove('open');
            if (overlay) overlay.classList.remove('open');
        };
    })();

    window.toggleAdUserMenu = function() {
        const menu = document.getElementById('adUserMenu');
        if (menu) menu.classList.toggle('hidden');
    };
    document.addEventListener('click', function(e) {
        const menu = document.getElementById('adUserMenu');
        const btn = document.getElementById('adUserBtn');
        if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const menu = document.getElementById('adUserMenu');
            if (menu) menu.classList.add('hidden');
            if (typeof closeAdSidebar === 'function') closeAdSidebar();
        }
    });

    window.copyText = function(text, btn) {
        const orig = btn.innerHTML;
        const done = () => {
            btn.innerHTML = '<i class="fas fa-check mr-1"></i>已复制';
            btn.style.background = '#ecfdf5';
            btn.style.color = '#059669';
            setTimeout(() => { btn.innerHTML = orig; btn.style.background = ''; btn.style.color = ''; }, 2000);
        };
        const fail = () => {
            btn.innerHTML = '<i class="fas fa-times mr-1"></i>失败';
            btn.style.background = '#fef2f2';
            btn.style.color = '#dc2626';
            setTimeout(() => { btn.innerHTML = orig; btn.style.background = ''; btn.style.color = ''; }, 2000);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(fail);
        } else {
            const ta = document.createElement('textarea');
            ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); done(); } catch (e) { fail(); }
            document.body.removeChild(ta);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        // 自动隐藏消息提示（兼容多种 class）
        const messages = document.querySelectorAll('.glass-card[style*="border-left"], .ad-alert-success, .ad-alert-info, .uc-alert-success, .uc-alert-info');
        messages.forEach(function(msg) {
            setTimeout(function() {
                msg.style.transition = 'opacity 0.5s ease';
                msg.style.opacity = '0';
                setTimeout(function() { msg.style.display = 'none'; }, 500);
            }, 5000);
        });
    });
    </script>
</body>
</html>
