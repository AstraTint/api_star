<?php
include 'header.php';
$api_list = getAllApi();
$total_all = 0;
$today_all = 0;
$api_stats = [];

// 统计所有接口数据
foreach ($api_list as $api) {
    $stats = getApiStats($api['id']);
    $api['total'] = $stats['total'];
    $api['today'] = $stats['today'];
    $api_stats[] = $api;
    $total_all += $stats['total'];
    $today_all += $stats['today'];
}

// 按总调用量倒序排序
usort($api_stats, function($a, $b) {
    return $b['total'] - $a['total'];
});
?>

<div class="mb-8 text-center">
    <h1 class="text-[clamp(1.5rem,3vw,2.5rem)] font-bold text-gray-800 mb-2">API调用统计</h1>
    <p class="text-gray-500 max-w-2xl mx-auto">全平台接口调用数据实时统计，展示接口使用情况和调用趋势</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 mb-1">接口总数</p>
                <h3 class="text-3xl font-bold text-gray-800"><?php echo count($api_list); ?></h3>
            </div>
            <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary transition-transform hover:scale-110">
                <i class="fas fa-th-list text-xl"></i>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <div class="flex items-center justify-between">
                <span class="text-xs text-gray-500">数据更新</span>
                <span class="text-xs text-gray-400"><?php echo date('Y-m-d H:i'); ?></span>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 mb-1">累计调用</p>
                <h3 class="text-3xl font-bold text-success"><?php echo $total_all; ?></h3>
            </div>
            <div class="w-12 h-12 rounded-full bg-success/10 flex items-center justify-center text-success transition-transform hover:scale-110">
                <i class="fas fa-play-circle text-xl"></i>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <div class="flex items-center justify-between">
                <span class="text-xs text-gray-500">增长趋势</span>
                <span class="text-xs text-success flex items-center">
                    <i class="fas fa-arrow-up mr-1"></i> 持续增长
                </span>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100 hover:shadow-md transition-all duration-300 transform hover:-translate-y-1">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 mb-1">今日调用</p>
                <h3 class="text-3xl font-bold text-warning"><?php echo $today_all; ?></h3>
            </div>
            <div class="w-12 h-12 rounded-full bg-warning/10 flex items-center justify-center text-warning transition-transform hover:scale-110">
                <i class="fas fa-calendar-day text-xl"></i>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <div class="flex items-center justify-between">
                <span class="text-xs text-gray-500">今日活跃</span>
                <span class="text-xs text-warning flex items-center">
                    <i class="fas fa-heartbeat mr-1"></i> 实时更新
                </span>
            </div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-all duration-300">
    <div class="p-4 sm:p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-0">
        <h2 class="text-base sm:text-lg font-bold text-gray-800">调用排行榜</h2>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                <i class="fas fa-clock mr-1"></i>
                按总调用量排序
            </span>
        </div>
    </div>
    
    <?php if (empty($api_stats)): ?>
        <div class="p-8 sm:p-12 text-center">
            <i class="fas fa-chart-line text-4xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">暂无统计数据</p>
            <a href="index.php" class="mt-4 inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors duration-300">
                <i class="fas fa-arrow-left mr-2"></i>
                返回首页
            </a>
        </div>
    <?php else: ?>
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="text-left py-4 px-6 font-semibold text-gray-700 whitespace-nowrap">
                            <div class="flex items-center">
                                <i class="fas fa-list-ol mr-2"></i>
                                排名
                            </div>
                        </th>
                        <th class="text-left py-4 px-6 font-semibold text-gray-700 whitespace-nowrap">
                            <div class="flex items-center">
                                <i class="fas fa-link mr-2"></i>
                                接口名称
                            </div>
                        </th>
                        <th class="text-left py-4 px-6 font-semibold text-gray-700 whitespace-nowrap">
                            <div class="flex items-center">
                                <i class="fas fa-exchange-alt mr-2"></i>
                                请求方式
                            </div>
                        </th>
                        <th class="text-left py-4 px-6 font-semibold text-gray-700 whitespace-nowrap">
                            <div class="flex items-center">
                                <i class="fas fa-calendar-day mr-2"></i>
                                今日调用
                            </div>
                        </th>
                        <th class="text-left py-4 px-6 font-semibold text-gray-700 whitespace-nowrap">
                            <div class="flex items-center">
                                <i class="fas fa-chart-line mr-2"></i>
                                总调用量
                            </div>
                        </th>
                        <th class="text-left py-4 px-6 font-semibold text-gray-700 whitespace-nowrap">
                            <div class="flex items-center">
                                <i class="fas fa-ellipsis-v mr-2"></i>
                                操作
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; foreach ($api_stats as $api): 
                        switch ($api['method']) {
                            case 'GET':
                                $method_color = 'bg-success/10 text-success';
                                break;
                            case 'POST':
                                $method_color = 'bg-primary/10 text-primary';
                                break;
                            case 'PUT':
                                $method_color = 'bg-warning/10 text-warning';
                                break;
                            case 'DELETE':
                                $method_color = 'bg-danger/10 text-danger';
                                break;
                            default:
                                $method_color = 'bg-secondary/10 text-secondary';
                                break;
                        }
                    ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors duration-200">
                        <td class="py-4 px-6 whitespace-nowrap">
                            <div class="flex items-center">
                                <?php if ($rank <= 3): ?>
                                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-white font-bold text-sm mr-2" style="background-color: <?php echo $rank == 1 ? '#FFD700' : ($rank == 2 ? '#C0C0C0' : '#CD7F32'); ?>">
                                        <?php echo $rank; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-gray-600 font-medium text-sm mr-2 bg-gray-100">
                                        <?php echo $rank; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-4 px-6 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                <i class="fas fa-link mr-1"></i>
                                <?php echo htmlspecialchars($api['name']); ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded text-xs font-medium <?php echo $method_color; ?>">
                                <i class="fas fa-exchange-alt mr-1"></i>
                                <?php echo htmlspecialchars($api['method']); ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                <i class="fas fa-calendar-day mr-1"></i>
                                <?php echo intval($api['today']); ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                <i class="fas fa-chart-line mr-1"></i>
                                <?php echo intval($api['total']); ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 whitespace-nowrap">
                            <a href="detail.php?id=<?php echo intval($api['id']); ?>" 
                               class="inline-flex items-center px-3 py-1.5 border border-primary text-primary rounded-md hover:bg-primary/5 transition-colors duration-200 text-sm">
                                <i class="fas fa-eye mr-1"></i>
                                查看
                            </a>
                        </td>
                    </tr>
                    <?php $rank++; endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="md:hidden divide-y divide-gray-100">
            <?php $rank = 1; foreach ($api_stats as $api): 
                switch ($api['method']) {
                    case 'GET':
                        $method_color = 'bg-success/10 text-success';
                        break;
                    case 'POST':
                        $method_color = 'bg-primary/10 text-primary';
                        break;
                    case 'PUT':
                        $method_color = 'bg-warning/10 text-warning';
                        break;
                    case 'DELETE':
                        $method_color = 'bg-danger/10 text-danger';
                        break;
                    default:
                        $method_color = 'bg-secondary/10 text-secondary';
                        break;
                }
            ?>
            <div class="p-4 hover:bg-gray-50 transition-colors duration-200">
                <div class="flex justify-between items-start mb-3">
                    <div class="flex items-center gap-3">
                        <?php if ($rank <= 3): ?>
                            <span class="w-8 h-8 rounded-full flex items-center justify-center text-white font-bold text-sm" style="background-color: <?php echo $rank == 1 ? '#FFD700' : ($rank == 2 ? '#C0C0C0' : '#CD7F32'); ?>">
                                <?php echo $rank; ?>
                            </span>
                        <?php else: ?>
                            <span class="w-8 h-8 rounded-full flex items-center justify-center text-gray-600 font-medium text-sm bg-gray-100">
                                <?php echo $rank; ?>
                            </span>
                        <?php endif; ?>
                        <div>
                            <h3 class="font-medium text-gray-800 text-sm sm:text-base"><?php echo htmlspecialchars($api['name']); ?></h3>
                            <span class="inline-block px-2 py-1 rounded text-xs font-medium <?php echo $method_color; ?> mt-1">
                                <i class="fas fa-exchange-alt mr-1"></i>
                                <?php echo htmlspecialchars($api['method']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 mb-3">
                    <div>
                        <p class="text-xs text-gray-500 mb-1">今日调用</p>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                            <i class="fas fa-calendar-day mr-1"></i>
                            <?php echo intval($api['today']); ?>
                        </span>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500 mb-1">总调用量</p>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-chart-line mr-1"></i>
                            <?php echo intval($api['total']); ?>
                        </span>
                    </div>
                </div>
                <div class="flex justify-end">
                    <a href="detail.php?id=<?php echo intval($api['id']); ?>" 
                       class="inline-flex items-center px-3 py-1.5 border border-primary text-primary rounded-md hover:bg-primary/5 transition-colors duration-200 text-sm">
                        <i class="fas fa-eye mr-1"></i>
                        查看
                    </a>
                </div>
            </div>
            <?php $rank++; endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>