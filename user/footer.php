            </div>
        </div>
    </main>
    <script>
    // 用户中心 - 侧边栏控制（PC端常驻，移动端可关闭）
    (function() {
        const sidebar = document.getElementById('ucSidebar');
        const overlay = document.getElementById('ucSidebarOverlay');
        const isDesktop = window.innerWidth >= 1024;

        window.toggleUcSidebar = function() {
            if (isDesktop) return; // PC端不可关闭
            if (sidebar) sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('open');
        };
        window.closeUcSidebar = function() {
            if (sidebar) sidebar.classList.remove('open');
            if (overlay) overlay.classList.remove('open');
        };
    })();

    // 顶栏用户下拉菜单
    function toggleUcUserMenu() {
        const menu = document.getElementById('ucUserMenu');
        if (menu) menu.classList.toggle('hidden');
    }
    document.addEventListener('click', function(e) {
        const menu = document.getElementById('ucUserMenu');
        const btn = document.getElementById('ucUserBtn');
        if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });
    // ESC关闭
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const menu = document.getElementById('ucUserMenu');
            if (menu) menu.classList.add('hidden');
            if (typeof closeUcSidebar === 'function') closeUcSidebar();
        }
    });

    // 复制文本
    window.copyText = function(text, btn) {
        const orig = btn.innerHTML;
        const done = () => {
            btn.innerHTML = '<i class="fas fa-check mr-1"></i>复制成功';
            btn.style.background = '#ecfdf5';
            btn.style.color = '#059669';
            setTimeout(() => { btn.innerHTML = orig; btn.style.background = ''; btn.style.color = ''; }, 2000);
        };
        const fail = () => {
            btn.innerHTML = '<i class="fas fa-times mr-1"></i>复制失败';
            btn.style.background = '#fef2f2';
            btn.style.color = '#dc2626';
            setTimeout(() => { btn.innerHTML = orig; btn.style.background = ''; btn.style.color = ''; }, 2000);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(fail);
        } else {
            // 后备
            const ta = document.createElement('textarea');
            ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); done(); } catch (e) { fail(); }
            document.body.removeChild(ta);
        }
    };

    // 自动隐藏成功提示
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.uc-alert-success, .uc-alert-info').forEach(function(el) {
            setTimeout(function() {
                el.style.transition = 'opacity 0.5s';
                el.style.opacity = '0';
                setTimeout(function() { el.style.display = 'none'; }, 500);
            }, 4000);
        });
    });
    </script>
</body>
</html>
