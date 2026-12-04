<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

$install_flag = 'install.lock';

// 如果存在 install.php 且不存在 install.lock，自动跳转到安装
if (!file_exists($install_flag)) {
    header('Location: install.php');
    exit;
}

// 直接加载你已经有的配置文件（统一读取）
require_once 'config.php';

include 'header.php';

// 始终加载全部接口
$api_list = getAllApi();
$view_notice = true;
?>

<div class="mb-8">
    <!-- 网站名称 -->
    <div class="bg-gradient-to-r from-primary/10 to-blue-50 rounded-2xl p-6 sm:p-8 mb-6">
        <h1 class="text-[clamp(1.5rem,3vw,2.5rem)] font-bold text-gray-800 mb-2">
            <?php echo htmlspecialchars($config['site_name']); ?>
        </h1>
        <p class="text-gray-600">为您提供免费、稳定且高效的API接口服务</p>
    </div>

    <!-- 搜索框 -->
    <div class="max-w-xl">
        <div class="relative">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input
                type="text"
                id="api-search"
                placeholder="搜索接口名称、简介、地址..."
                class="w-full pl-11 pr-10 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary shadow-sm focus:shadow-md transition-all duration-300"
            >
            <button id="clear-search" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors hidden" title="清空搜索">
                <i class="fas fa-times-circle text-lg"></i>
            </button>
        </div>
        <p id="search-result-count" class="mt-3 text-sm text-gray-500 hidden">
            搜索关键词：<span id="search-keyword-display" class="text-primary font-medium"></span>，找到 <span id="match-count" class="text-primary font-medium">0</span> 个结果
        </p>
    </div>
</div>

<!-- API列表 -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
    <?php if (empty($api_list)): ?>
        <div class="col-span-full bg-white rounded-xl shadow-md p-6 sm:p-8 text-center border border-gray-100">
            <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-inbox text-2xl text-gray-300"></i>
            </div>
            <p class="text-gray-500">暂无可用的API接口</p>
        </div>
    <?php else: ?>
        <?php foreach ($api_list as $api): 
            $stats = getApiStats($api['id']);
            switch ($api['method']) {
                case 'GET':
                    $method_color = 'bg-success/10 text-success border-success/20';
                    break;
                case 'POST':
                    $method_color = 'bg-primary/10 text-primary border-primary/20';
                    break;
                case 'PUT':
                    $method_color = 'bg-warning/10 text-warning border-warning/20';
                    break;
                case 'DELETE':
                    $method_color = 'bg-danger/10 text-danger border-danger/20';
                    break;
                default:
                    $method_color = 'bg-secondary/10 text-secondary border-secondary/20';
                    break;
            }

            // 接口状态：0=已下架 1=免费 2=需要apikey 3=赞助专属
            if ($api['status'] == 1) {
                $status_text = '免费';
                $status_color = 'bg-success/10 text-success border-success/20';
            } elseif ($api['status'] == 2) {
                $status_text = '需要APIKey';
                $status_color = 'bg-warning/10 text-warning border-warning/20';
            } elseif ($api['status'] == 3) {
                $status_text = '赞助专属';
                $status_color = 'bg-purple-50 text-purple-600 border-purple-200';
            } else {
                $status_text = '已下架';
                $status_color = 'bg-danger/10 text-danger border-danger/20';
            }

            $is_offline = ($api['status'] == 0);
            $card_classes = $is_offline
                ? 'api-card block bg-white rounded-xl shadow-sm p-4 sm:p-6 border border-gray-100 opacity-60 cursor-not-allowed'
                : 'api-card block bg-white rounded-xl shadow-md hover:shadow-lg transition-all duration-300 p-4 sm:p-6 border border-gray-100 hover:border-primary/30 hover:-translate-y-1';
        ?>
        <?php if ($is_offline): ?>
        <div class="<?php echo $card_classes; ?>" data-search="<?php echo htmlspecialchars(strtolower($api['name'] . ' ' . $api['method'] . ' ' . ($api['description'] ?? '') . ' ' . ($api['path'] ?? ''))); ?>" data-api-id="<?php echo $api['id']; ?>">
        <?php else: ?>
        <a href="detail.php?id=<?php echo $api['id']; ?>" class="<?php echo $card_classes; ?>" data-search="<?php echo htmlspecialchars(strtolower($api['name'] . ' ' . $api['method'] . ' ' . ($api['description'] ?? '') . ' ' . ($api['path'] ?? ''))); ?>" data-api-id="<?php echo $api['id']; ?>">
        <?php endif; ?>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-3 gap-2 sm:gap-0">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800 hover:text-primary transition-colors"><?php echo htmlspecialchars($api['name']); ?></h3>
                <div class="flex gap-2">
                    <span class="px-2 py-1 rounded-full text-xs font-medium border <?php echo $status_color; ?>"><?php echo $status_text; ?></span>
                    <span class="px-2 py-1 rounded-full text-xs font-medium border <?php echo $method_color; ?>"><?php echo $api['method']; ?></span>
                </div>
            </div>
            <p class="text-gray-600 text-sm mb-3 sm:mb-4 line-clamp-2"><?php echo htmlspecialchars($api['description'] ?: '这个站长很懒，什么也没留下'); ?></p>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between text-sm text-gray-500 gap-2 sm:gap-0 pt-3 border-t border-gray-50">
                <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                    <span class="flex items-center px-2 py-1 rounded-full bg-success/5 text-success">
                        <i class="fas fa-play-circle mr-1"></i>
                        <span>总调用 <span class="api-total-count"><?php echo $stats['total']; ?></span></span>
                    </span>
                    <span class="flex items-center px-2 py-1 rounded-full bg-primary/5 text-primary">
                        <i class="fas fa-calendar-day mr-1"></i>
                        <span>今日 <span class="api-today-count"><?php echo $stats['today']; ?></span></span>
                    </span>
                </div>
                <?php if (!$is_offline): ?>
                <span class="text-primary flex items-center gap-1 hover:underline transition-all duration-200">
                    <span>查看详情</span>
                    <i class="fas fa-chevron-right text-xs"></i>
                </span>
                <?php else: ?>
                <span class="text-gray-400 flex items-center gap-1">
                    <span>已下架</span>
                    <i class="fas fa-ban text-xs"></i>
                </span>
                <?php endif; ?>
            </div>
        <?php if ($is_offline): ?>
        </div>
        <?php else: ?>
        </a>
        <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- 实时搜索脚本 -->
<script>
(function() {
    const searchInput = document.getElementById('api-search');
    const clearBtn = document.getElementById('clear-search');
    const resultCount = document.getElementById('search-result-count');
    const matchCount = document.getElementById('match-count');
    const keywordDisplay = document.getElementById('search-keyword-display');

    if (!searchInput) return;

    const cards = document.querySelectorAll('.api-card[data-search]');

    searchInput.addEventListener('input', function() {
        const keyword = this.value.trim().toLowerCase();

        // 显示/隐藏清空按钮
        if (clearBtn) {
            clearBtn.classList.toggle('hidden', keyword === '');
        }

        let visibleCount = 0;
        cards.forEach(function(card) {
            const searchText = card.getAttribute('data-search') || '';
            if (keyword === '' || searchText.includes(keyword)) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        // 显示匹配数量
        if (resultCount && matchCount && keywordDisplay) {
            if (keyword !== '') {
                resultCount.classList.remove('hidden');
                keywordDisplay.textContent = keyword;
                matchCount.textContent = visibleCount;
            } else {
                resultCount.classList.add('hidden');
            }
        }
    });

    // 清空搜索
    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        });
    }
})();
</script>

<!-- 公告弹窗 -->
<?php if (!empty($config['notice']) && $view_notice): ?>
<div id="noticeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
    <div class="relative w-full max-w-lg mx-4 bg-white rounded-2xl shadow-2xl overflow-hidden transform transition-all duration-300 scale-95 opacity-0" style="animation: modalFadeIn 0.3s ease-out forwards;">
        <!-- 公告头部 -->
        <div class="bg-gradient-to-r from-primary/10 to-blue-50 border-b border-primary/20 p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-br from-primary/20 to-blue-200 rounded-full flex items-center justify-center mr-3">
                        <i class="fas fa-bullhorn text-primary"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800">网站公告</h3>
                </div>
                <button onclick="document.getElementById('noticeModal').style.display = 'none'" class="w-8 h-8 flex items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <!-- 公告内容 -->
        <div class="p-6">
            <div class="text-gray-700 whitespace-pre-line text-sm leading-relaxed mb-6">
                <?php echo htmlspecialchars($config['notice']); ?>
            </div>
        </div>
        
        <!-- 公告底部 -->
        <div class="bg-gradient-to-r from-gray-50 to-gray-100 border-t border-gray-100 p-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <span class="text-xs text-gray-500 flex items-center">
                    <i class="fas fa-info-circle mr-1"></i>
                    <span>公告信息</span>
                </span>
                <button onclick="document.getElementById('noticeModal').style.display = 'none'" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors text-sm font-medium shadow-sm hover:shadow flex items-center justify-center gap-1">
                    <i class="fas fa-check"></i>
                    <span>我知道了</span>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes modalFadeIn {
    0% {
        transform: scale(0.95);
        opacity: 0;
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('noticeModal');
    
    // 点击模态框背景关闭
    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            modal.style.animation = 'modalFadeIn 0.3s ease-out reverse';
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
        }
    });
    
    // 按Enter键关闭
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && modal) {
            modal.style.animation = 'modalFadeIn 0.3s ease-out reverse';
            setTimeout(() => {
                modal.style.display = 'none';
            }, 300);
        }
    });
});
</script>
<?php endif; ?>

<script>
// 每30秒刷新一次各接口的调用次数
setInterval(function() {
    document.querySelectorAll('[data-api-id]').forEach(function(card) {
        var apiId = card.getAttribute('data-api-id');
        fetch('api_stats_ajax.php?api_id=' + apiId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var totalEl = card.querySelector('.api-total-count');
                var todayEl = card.querySelector('.api-today-count');
                if (totalEl) totalEl.textContent = data.total || '0';
                if (todayEl) todayEl.textContent = data.today || '0';
            })
            .catch(function() {});
    });
}, 30000);
</script>

<?php include 'footer.php'; ?>
