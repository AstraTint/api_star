<?php
require_once 'function.php';
require_once 'config.php';

include 'header.php';
?>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-2xl shadow-sm p-8 border border-gray-100 transition-all duration-300 hover:shadow-md">
        <div class="flex items-center gap-4 mb-8">
            <div class="w-14 h-14 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fas fa-link text-2xl text-primary"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">申请友链</h1>
                <p class="text-gray-500">填写以下信息申请友情链接</p>
            </div>
        </div>

        <div id="message-container" class="mb-6"></div>

        <form id="link-apply-form" class="space-y-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-signature text-sm text-primary"></i>
                    </div>
                    网站名称 <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="name" 
                       placeholder="请输入您的网站名称"
                       class="w-full px-4 py-3 text-base border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200"
                       required>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-globe text-sm text-primary"></i>
                    </div>
                    网站地址 <span class="text-red-500">*</span>
                </label>
                <input type="url" 
                       name="url" 
                       placeholder="https://example.com"
                       class="w-full px-4 py-3 text-base border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200"
                       required>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-image text-sm text-primary"></i>
                    </div>
                    网站头像 <span class="text-red-500">*</span>
                </label>
                <input type="text" 
                       name="avatar" 
                       placeholder="请输入网站头像URL" 
                       class="w-full px-4 py-3 text-base border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200"
                       required>
                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                    <i class="fas fa-info-circle text-blue-500"></i>
                    必须提供网站头像图片，建议使用正方形图片，尺寸100x100px
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-align-left text-sm text-primary"></i>
                    </div>
                    网站描述
                </label>
                <textarea 
                    name="description" 
                    rows="4" 
                    placeholder="请简要描述您的网站（选填）"
                    class="w-full px-4 py-3 text-base border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200 resize-none"></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-envelope text-sm text-primary"></i>
                    </div>
                    联系邮箱
                </label>
                <input type="email" 
                       name="email" 
                       placeholder="请输入您的联系邮箱（选填）"
                       class="w-full px-4 py-3 text-base border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200">
                <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                    <i class="fas fa-shield-alt text-green-500"></i>
                    我们不会公开您的邮箱地址
                </p>
            </div>

            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                        <i class="fas fa-info-circle text-blue-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-blue-800 mb-2">
                            申请须知
                        </p>
                        <ul class="text-sm text-blue-700 space-y-2 list-disc list-inside">
                            <li>网站类型：服务器商、技术博客、工具类网站优先</li>
                            <li>网站要求：可正常访问，内容原创为主，无违法违规内容</li>
                            <li>审核时间：通常在1-3个工作日内完成审核</li>
                            <li>本站友链信息：名称：<?php echo htmlspecialchars($config['site_name']); ?>，地址：<?php echo 'https://' . $_SERVER['HTTP_HOST']; ?></li>
                        </ul>
                    </div>
                </div>
            </div>

            <button type="submit" id="submit-btn" class="w-full px-6 py-3.5 text-base bg-primary text-white rounded-lg hover:bg-primary/90 active:bg-primary/80 transition-all duration-200 flex items-center justify-center gap-2 font-medium shadow-sm hover:shadow">
                <i class="fas fa-paper-plane"></i>
                提交申请
            </button>
        </form>

        <script>
        document.getElementById('link-apply-form').addEventListener('submit', function(e) {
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
            fetch('action/link_apply.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // 显示消息
                const messageClass = data.success ? 'green' : 'red';
                const messageIcon = data.success ? 'check-circle' : 'exclamation-circle';
                
                messageContainer.innerHTML = `
                    <div class="bg-${messageClass}-50 border border-${messageClass}-200 rounded-xl p-4 transition-all duration-300">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 bg-${messageClass}-100 rounded-full flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-${messageIcon} text-${messageClass}-600"></i>
                            </div>
                            <div>
                                <p class="text-${messageClass}-700 font-medium">${data.message}</p>
                                ${data.success ? '<p class="text-${messageClass}-600 text-sm mt-1">我们会在1-3个工作日内审核您的申请，感谢支持！</p>' : ''}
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
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> 提交申请';
            });
        });
        </script>
    </div>
</div>

<?php include 'footer.php'; ?>