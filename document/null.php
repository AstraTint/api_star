<?php
define('IN_ADMIN', false);

include '../header.php';
?>

<div class="min-h-[60vh] flex flex-col items-center justify-center text-center px-4">
    <i class="fas fa-search text-6xl text-gray-300 mb-6"></i>
    <h1 class="text-2xl font-bold text-gray-800 mb-2">接口不存在</h1>
    <p class="text-gray-500 mb-8">你访问的 API 接口不存在或已被删除，请检查链接是否正确。有好的建议欢迎联系站长: <?php echo htmlspecialchars($config['admin_qq'] ?? $config['qq']); ?></p>
    <a href="../index.php" class="px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors">
        <i class="fas fa-home mr-1"></i> 返回首页
    </a>
</div>

<?php include '../footer.php'; ?>
