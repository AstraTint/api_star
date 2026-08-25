    </main>
    
    <footer class="bg-white py-6 border-t border-gray-200 mt-auto">
        <div class="container mx-auto px-4 text-center text-gray-500 text-sm">
            <p>A tiny spark can set the whole prairie ablaze.</p>
            <p><?php
                $copyright = trim($config['site_copyright'] ?? '');
                if (empty($copyright)) {
                    $copyright = '© ' . date('Y') . ' ' . ($config['site_name'] ?? '') . ' - 所有接口仅供学习使用';
                }
                echo htmlspecialchars($copyright);
            ?></p>
        </div>
    </footer>
    
    <script>
        (function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('overlay');
            const SIDEBAR_WIDTH = 288; // w-72 = 288px
            let isOpen = false;
            let isAnimating = false;

            function openSidebar() {
                if (isOpen) return;
                isOpen = true;
                isAnimating = true;

                document.body.style.overflow = 'hidden';

                overlay.classList.remove('hidden');
                // 强制回流以触发 transition
                void overlay.offsetWidth;
                overlay.style.opacity = '1';
                sidebar.style.left = '0px';

                sidebar.addEventListener('transitionend', function onEnd() {
                    isAnimating = false;
                    sidebar.removeEventListener('transitionend', onEnd);
                });
            }

            function closeSidebar() {
                if (!isOpen) return;
                isOpen = false;
                isAnimating = true;

                overlay.style.opacity = '0';
                sidebar.style.left = '-' + SIDEBAR_WIDTH + 'px';

                sidebar.addEventListener('transitionend', function onEnd() {
                    isAnimating = false;
                    overlay.classList.add('hidden');
                    document.body.style.overflow = '';
                    sidebar.removeEventListener('transitionend', onEnd);
                });
            }

            window.toggleSidebar = function() {
                if (isOpen) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            };

            let startX = 0;
            let currentX = 0;
            let isDragging = false;

            sidebar.addEventListener('touchstart', function(e) {
                startX = e.touches[0].clientX;
                isDragging = true;
            }, { passive: true });

            sidebar.addEventListener('touchmove', function(e) {
                if (!isDragging) return;
                currentX = e.touches[0].clientX;
                const diff = currentX - startX;
                if (diff < 0) {
                    sidebar.style.transition = 'none';
                    sidebar.style.left = diff + 'px';
                }
            }, { passive: true });

            sidebar.addEventListener('touchend', function() {
                if (!isDragging) return;
                isDragging = false;
                sidebar.style.transition = 'left 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                const diff = currentX - startX;
                if (diff < -80) {
                    closeSidebar();
                } else {
                    sidebar.style.left = isOpen ? '0px' : '-' + SIDEBAR_WIDTH + 'px';
                }
                startX = 0;
                currentX = 0;
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && isOpen) {
                    closeSidebar();
                }
            });
        })();
        
        function copyText(text, button) {
            navigator.clipboard.writeText(text).then(() => {
                const originalText = button.innerHTML;
                const originalClass = button.className;
                
                button.innerHTML = '<i class="fas fa-check mr-1"></i> 复制成功';
                button.className = 'mt-3 px-4 py-2 bg-green-100 text-green-700 rounded-lg text-sm hover:bg-green-200 transition-colors';
                
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.className = originalClass;
                }, 2000);
            }).catch(() => {
                const originalText = button.innerHTML;
                const originalClass = button.className;
                
                button.innerHTML = '<i class="fas fa-times mr-1"></i> 复制失败';
                button.className = 'mt-3 px-4 py-2 bg-red-100 text-red-700 rounded-lg text-sm hover:bg-red-200 transition-colors';
                
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.className = originalClass;
                }, 2000);
            });
        }
    </script>
</body>
</html>
