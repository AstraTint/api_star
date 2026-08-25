<?php
require_once 'function.php';
require_once 'config.php';

include 'header.php';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-2xl shadow-sm p-8 border border-gray-100 transition-all duration-300 hover:shadow-md">
        <div class="flex items-center gap-4 mb-8">
            <div class="w-14 h-14 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fas fa-comment-dots text-2xl text-primary"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">问题反馈</h1>
                <p class="text-gray-500">如果您有任何问题或建议，欢迎告诉我们</p>
            </div>
        </div>

        <div id="message-container" class="mb-6"></div>

        <form id="feedback-form" class="space-y-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fab fa-qq text-sm text-primary"></i>
                    </div>
                    您的QQ号 <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="qq" 
                       placeholder="请输入您的QQ号，方便我们联系您"
                       class="w-full px-4 py-3 text-base border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200"
                       required>
                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                    <i class="fas fa-shield-alt text-green-500"></i>
                    我们不会公开您的QQ号
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-comment-alt text-sm text-primary"></i>
                    </div>
                    反馈内容 <span class="text-red-500">*</span>
                </label>
                <textarea 
                    name="content" 
                    rows="6" 
                    placeholder="请详细描述您遇到的问题或建议（10-1000字）"
                    class="w-full px-4 py-3 text-base border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200 resize-none"
                    required></textarea>
                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                    <i class="fas fa-info-circle text-blue-500"></i>
                    请尽量详细描述，以便我们更好地理解您的问题
                </p>
            </div>

            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-lightbulb text-blue-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-blue-800 mb-2">
                            温馨提示
                        </p>
                        <ul class="text-sm text-blue-700 space-y-2 list-disc list-inside">
                            <li>请确保您的QQ号正确，以便我们及时回复您</li>
                            <li>反馈内容请尽量详细，包括问题发生的时间、步骤等</li>
                            <li>我们会在24小时内处理您的反馈，感谢您的支持！</li>
                        </ul>
                    </div>
                </div>
            </div>

            <button type="submit" id="submit-btn" class="w-full px-6 py-3.5 text-base bg-primary text-white rounded-lg hover:bg-primary/90 active:bg-primary/80 transition-all duration-200 flex items-center justify-center gap-2 font-medium shadow-sm hover:shadow">
                <i class="fas fa-paper-plane"></i>
                提交反馈
            </button>
        </form>

        <script>
        document.getElementById('feedback-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const submitBtn = document.getElementById('submit-btn');
            const messageContainer = document.getElementById('message-container');
            
            // 显示加载状态
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 提交中...';
            
            // 收集表单数据
            const formData = new FormData(form);
            
            // 发送AJAX请求
            fetch('action/feedback_submit.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // 显示消息
                const wrapperClass = data.success ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200';
                const iconWrapperClass = data.success ? 'bg-green-100' : 'bg-red-100';
                const iconClass = data.success ? 'fa-check-circle text-green-600' : 'fa-exclamation-circle text-red-600';
                const textClass = data.success ? 'text-green-700' : 'text-red-700';
                const subTextClass = data.success ? 'text-green-600' : 'text-red-600';

                messageContainer.innerHTML = `
                    <div class="${wrapperClass} rounded-xl p-4 transition-all duration-300">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 ${iconWrapperClass} rounded-full flex items-center justify-center flex-shrink-0">
                                <i class="fas ${iconClass}"></i>
                            </div>
                            <div>
                                <p class="${textClass} font-medium">${data.message}</p>
                                ${data.success ? '<p class="' + subTextClass + ' text-sm mt-1">我们会尽快处理您的反馈，感谢您的支持！</p>' : ''}
                            </div>
                        </div>
                    </div>
                `;
                
                // 重置表单（如果成功）
                if (data.success) {
                    form.reset();
                    
                    // 3秒后自动隐藏消息
                    setTimeout(() => {
                        messageContainer.innerHTML = '';
                    }, 3000);
                }
            })
            .catch(error => {
                messageContainer.innerHTML = `
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4 transition-all duration-300">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-600"></i>
                            </div>
                            <div>
                                <p class="text-red-700 font-medium">网络错误</p>
                                <p class="text-red-600 text-sm mt-1">请检查网络连接后重试</p>
                            </div>
                        </div>
                    </div>
                `;
            })
            .finally(() => {
                // 恢复按钮状态
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> 提交反馈';
            });
        });
        </script>
    </div>
</div>

<?php include 'footer.php'; ?>