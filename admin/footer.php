    </main>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // 自动隐藏消息提示
        const messages = document.querySelectorAll('.glass-card[style*="border-left"]');
        messages.forEach(function(msg) {
            if (msg.querySelector('.fa-check-circle, .fa-exclamation-circle')) {
                setTimeout(function() {
                    msg.style.transition = 'opacity 0.5s ease';
                    msg.style.opacity = '0';
                    setTimeout(function() {
                        msg.style.display = 'none';
                    }, 500);
                }, 5000);
            }
        });
    });
    </script>
</body>
</html>
