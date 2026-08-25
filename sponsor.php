<?php include 'header.php'; ?>

<?php
global $conn;
$sponsors = [];
// 按 money 倒序，金额相同再按 sort 和 id
$query = mysqli_query($conn, "SELECT avatar,name,money FROM sponsor WHERE status=1 ORDER BY money DESC, sort DESC, id DESC");
while ($row = mysqli_fetch_assoc($query)) {
    $sponsors[] = $row;
}
?>

<div class="mb-8">
    <h1 class="text-[clamp(1.5rem,3vw,2.5rem)] font-bold text-gray-800 mb-2">赞助作者</h1>
    <p class="text-gray-500">您的支持是我持续维护和更新的最大动力</p>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 mb-8 border border-gray-100">
    <h2 class="text-lg font-bold text-gray-800 mb-4">赞助说明</h2>
    <div class="text-gray-600 space-y-2">
        <p>1. 本API完全免费，无任何强制付费要求，赞助仅为自愿支持</p>
        <p>2. 赞助金额不限，哪怕是1分也是对我的认可和鼓励</p>
        <p>3. 赞助后可联系作者，将您的网站/昵称添加到赞助鸣谢列表中</p>
        <p>4. 赞助资金将用于服务器、域名等基础设施维护，以及系统持续更新优化</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <?php if (isset($config['wx_pay_qr']) && !empty(trim($config['wx_pay_qr']))): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 text-center">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">微信扫码赞助</h3>
        <div class="bg-gray-50 rounded-lg p-4 inline-block mb-4">
            <img src="<?php echo htmlspecialchars($config['wx_pay_qr']); ?>" alt="微信收款码" class="w-64 h-64 object-cover rounded">
        </div>
        <p class="text-gray-500 text-sm">微信扫码赞助</p>
    </div>
    <?php endif; ?>
    
    <?php if (isset($config['qq_pay_qr']) && !empty(trim($config['qq_pay_qr']))): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 text-center">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">QQ扫码赞助</h3>
        <div class="bg-gray-50 rounded-lg p-4 inline-block mb-4">
            <img src="<?php echo htmlspecialchars($config['qq_pay_qr']); ?>" alt="QQ收款码" class="w-64 h-64 object-cover rounded">
        </div>
        <p class="text-gray-500 text-sm">QQ扫码赞助</p>
    </div>
    <?php endif; ?>
    
    <?php if (isset($config['alipay_pay_qr']) && !empty(trim($config['alipay_pay_qr']))): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 text-center">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">支付宝扫码赞助</h3>
        <div class="bg-gray-50 rounded-lg p-4 inline-block mb-4">
            <img src="<?php echo htmlspecialchars($config['alipay_pay_qr']); ?>" alt="支付宝收款码" class="w-64 h-64 object-cover rounded">
        </div>
        <p class="text-gray-500 text-sm">支付宝扫码赞助</p>
    </div>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-6 border-b border-gray-100">
        <h2 class="text-lg font-bold text-gray-800">赞助鸣谢</h2>
    </div>
    
    <div class="p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <?php if (empty($sponsors)): ?>
                <div class="col-span-full text-center text-gray-400 py-6">暂无赞助者</div>
            <?php else: ?>
                <?php foreach ($sponsors as $item): ?>
                <div class="bg-gray-50 rounded-lg p-4 flex flex-col items-center">
                    <img 
                        src="<?= htmlspecialchars($item['avatar']) ?>" 
                        class="w-16 h-16 rounded-full object-cover mb-2 border border-gray-200"
                        alt="头像"
                    >
                    <h4 class="font-semibold text-gray-800"><?= htmlspecialchars($item['name']) ?></h4>
                    <p class="text-sm text-gray-500 mt-1">¥<?= $item['money'] ?></p>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="mt-6 text-center text-gray-500 text-sm">
            感谢所有赞助者，排名不分先后，赞助后联系作者即可上榜~
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
