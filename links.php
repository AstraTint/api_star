<?php include 'header.php';
$links = getFriendLinks();
?>

<div class="mb-8">
    <div class="flex items-center gap-4 mb-2">
        <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center">
            <i class="fas fa-link text-xl text-primary"></i>
        </div>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">友情链接</h1>
            <p class="text-gray-500">感谢以下合作伙伴的支持</p>
        </div>
    </div>
</div>

<?php if (empty($links)): ?>
    <div class="bg-white rounded-2xl shadow-sm p-6 sm:p-12 text-center border border-gray-100 transition-all duration-300 hover:shadow-md">
        <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-link text-2xl text-gray-300"></i>
        </div>
        <p class="text-gray-500">暂无友情链接</p>
        <a href="link_apply.php" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-all duration-200">
            <i class="fas fa-plus mr-2"></i> 申请友链
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
        <?php foreach ($links as $link): ?>
        <a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" rel="nofollow" class="block bg-white rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 p-4 sm:p-6 border border-gray-100 hover:border-primary/30 group overflow-hidden relative">
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-primary/50 to-blue-400 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
            
            <div class="flex items-center gap-3 sm:gap-4 mb-3 sm:mb-4 relative z-10">
                <div class="w-12 sm:w-16 h-12 sm:h-16 rounded-full overflow-hidden border-2 border-gray-100 group-hover:border-primary/70 transition-all duration-300 transform group-hover:scale-105">
                    <img src="<?php echo htmlspecialchars($link['avatar'] ?: 'https://api.dicebear.com/8.x/initials/svg?seed=' . urlencode($link['name'])); ?>" alt="<?php echo htmlspecialchars($link['name']); ?>" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 group-hover:text-primary transition-colors duration-200"><?php echo htmlspecialchars($link['name']); ?></h3>
                    <p class="text-xs sm:text-sm text-gray-500 group-hover:text-gray-600 transition-colors duration-200">合作伙伴</p>
                </div>
            </div>
            
            <?php if (!empty($link['description'])): ?>
            <p class="text-gray-600 text-xs sm:text-sm line-clamp-2 mb-3 sm:mb-4 transition-colors duration-200 group-hover:text-gray-700 relative z-10">
                <?php echo htmlspecialchars($link['description']); ?>
            </p>
            <?php endif; ?>
            
            <div class="flex items-center text-xs sm:text-sm text-gray-500 group-hover:text-primary transition-colors duration-200 relative z-10">
                <div class="w-6 sm:w-8 h-6 sm:h-8 bg-primary/10 rounded-full flex items-center justify-center mr-2 sm:mr-3 group-hover:bg-primary/20 transition-colors duration-300">
                    <i class="fas fa-external-link-alt text-primary text-xs sm:text-base"></i>
                </div>
                <span class="truncate font-medium"><?php echo htmlspecialchars($link['url']); ?></span>
            </div>
            
            <div class="absolute top-0 right-0 w-20 h-20 bg-primary/5 rounded-full -mr-10 -mt-10 group-hover:bg-primary/10 transition-all duration-500 transform group-hover:scale-150"></div>
        </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-2xl shadow-sm p-4 sm:p-8 mt-6 sm:mt-8 border border-gray-100 transition-all duration-300 hover:shadow-md">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4 sm:mb-6">
        <h2 class="text-lg sm:text-xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fas fa-plus-circle text-primary"></i>
            申请友链
        </h2>
        <a href="link_apply.php" class="px-4 sm:px-6 py-2 sm:py-3 bg-primary text-white rounded-lg hover:bg-primary/90 active:bg-primary/80 transition-all duration-200 flex items-center gap-2 font-medium shadow-sm hover:shadow">
            <i class="fas fa-plus"></i>
            立即申请
        </a>
    </div>
    <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 sm:p-4">
        <div class="flex items-start gap-3">
            <div class="w-6 sm:w-8 h-6 sm:h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                <i class="fas fa-info-circle text-blue-600 text-xs sm:text-base"></i>
            </div>
            <div>
                <p class="text-xs sm:text-sm font-medium text-blue-800 mb-2">
                    申请须知
                </p>
                <ul class="text-xs sm:text-sm text-blue-700 space-y-1 sm:space-y-2 list-disc list-inside">
                    <li>网站类型：服务器商、技术博客、工具类网站优先，且无违法违规内容</li>
                    <li>网站要求：可正常访问，内容原创为主，无恶意广告、跳转</li>
                    <li>审核时间：通常在1-3个工作日内完成审核</li>
                    <li>必须提供网站头像图片，建议使用正方形图片，尺寸100x100px</li>
                    <li>本站友链信息：名称：<?php echo htmlspecialchars($config['site_name']); ?>，地址：<?php echo 'https://' . $_SERVER['HTTP_HOST']; ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>