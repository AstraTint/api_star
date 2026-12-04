<?php
require_once 'function.php';
checkLogin();

// 编辑模式：获取接口信息
$is_edit = false;
$api_info = [];
$params = [];
$return_code = [];
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $is_edit = true;
    $id = intval($_GET['id']);
    $api_info = getApiInfo($id);
    if (!$api_info) {
        header('Location: api_manage.php?error=接口不存在');
        exit;
    }
    // 解析参数和返回码
    $params = json_decode($api_info['params'], true) ?: [];
    $return_code = json_decode($api_info['return_code'], true) ?: [];
}

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    // 只存储相对路径，去掉域名和前缀
    $relative_path = trim($_POST['relative_path'] ?? '');
    $relative_path = ltrim($relative_path, '/'); // 去掉开头的斜杠，避免重复
    $url = '/API/' . $relative_path; // 构建完整URL用于显示，数据库中存相对路径
    
    $method = trim($_POST['method'] ?? 'GET');
    $content_type = trim($_POST['content_type'] ?? 'application/json');
    $description = trim($_POST['description'] ?? '');
    $status = intval($_POST['status'] ?? 1);
    $sponsor_min_amount = floatval($_POST['sponsor_min_amount'] ?? 0);
    $sponsor_level_mode = intval($_POST['sponsor_level_mode'] ?? 0);
    $sponsor_level_id = intval($_POST['sponsor_level_id'] ?? 0);

    // 处理参数和返回码，转为JSON
    $param_names = $_POST['param_name'] ?? [];
    $param_types = $_POST['param_type'] ?? [];
    $param_required = $_POST['param_required'] ?? [];
    $param_desc = $_POST['param_desc'] ?? [];
    
    $params_data = [];
    foreach ($param_names as $key => $name_val) {
        if (!empty($name_val)) {
            $params_data[] = [
                'name' => $name_val,
                'type' => $param_types[$key] ?? 'string',
                'required' => intval($param_required[$key] ?? 0),
                'desc' => $param_desc[$key] ?? ''
            ];
        }
    }
    $params_json = json_encode($params_data, JSON_UNESCAPED_UNICODE);
    
    // 处理返回码
    $code_codes = $_POST['code_code'] ?? [];
    $code_desc = $_POST['code_desc'] ?? [];
    $code_data = [];
    foreach ($code_codes as $key => $code_val) {
        if (!empty($code_val)) {
            $code_data[] = [
                'code' => $code_val,
                'desc' => $code_desc[$key] ?? ''
            ];
        }
    }
    $code_json = json_encode($code_data, JSON_UNESCAPED_UNICODE);
    
    // 入库：存储相对路径
    if ($is_edit) {
        // 编辑模式
        $stmt = mysqli_prepare($conn, "UPDATE api_list SET name=?, url=?, method=?, content_type=?, params=?, return_code=?, description=?, status=?, sponsor_min_amount=?,sponsor_level_mode=?,sponsor_level_id=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'sssssssddiii', $name, $relative_path, $method, $content_type, $params_json, $code_json, $description, $status, $sponsor_min_amount, $sponsor_level_mode, $sponsor_level_id, $id);
        $success = mysqli_stmt_execute($stmt);
        $msg = '接口编辑成功';
    } else {
        // 添加模式
        $stmt = mysqli_prepare($conn, "INSERT INTO api_list (name, url, method, content_type, params, return_code, description, status, sponsor_min_amount, sponsor_level_mode, sponsor_level_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssssssddii', $name, $relative_path, $method, $content_type, $params_json, $code_json, $description, $status, $sponsor_min_amount, $sponsor_level_mode, $sponsor_level_id);
        $success = mysqli_stmt_execute($stmt);
        $msg = '接口添加成功';
    }
    
    if ($success) {
        $_SESSION['admin_success_msg'] = $msg;
        header('Location: api_manage.php');
        exit;
    } else {
        $error = '操作失败：' . mysqli_error($conn);
    }
}
?>
<?php include 'header.php'; ?>

<div class="max-w-7xl mx-auto space-y-6">
    <div class="glass-card rounded-2xl p-6">
        <h1 class="text-2xl font-bold mb-2" style="color: var(--text-primary);"><?php echo $is_edit ? '编辑API接口' : '添加API接口'; ?></h1>
        <p style="color: var(--text-secondary);"><?php echo $is_edit ? '修改接口信息，前台会实时更新' : '新增一个API接口，添加后可在前台展示'; ?></p>
    </div>

    <?php if (isset($error)): ?>
        <div class="glass-card rounded-xl p-4 flex items-center" style="border-left: 4px solid #ef4444;">
            <i class="fas fa-exclamation-circle mr-3" style="color: #ef4444;"></i>
            <span style="color: var(--text-primary);"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-6">
        <!-- 1. 基础信息卡片 -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);">基础信息</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">接口名称 <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="name" value="<?php echo $is_edit ? xssFilter($api_info['name']) : ''; ?>" class="form-input" placeholder="请输入接口名称" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">请求方式</label>
                    <select name="method" class="form-input">
                        <option value="GET" <?php echo $is_edit && $api_info['method'] == 'GET' ? 'selected' : ''; ?>>GET</option>
                        <option value="POST" <?php echo $is_edit && $api_info['method'] == 'POST' ? 'selected' : ''; ?>>POST</option>
                        <option value="PUT" <?php echo $is_edit && $api_info['method'] == 'PUT' ? 'selected' : ''; ?>>PUT</option>
                        <option value="DELETE" <?php echo $is_edit && $api_info['method'] == 'DELETE' ? 'selected' : ''; ?>>DELETE</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">接口地址 <span style="color: #ef4444;">*</span></label>
                    <div class="flex">
                        <span class="inline-flex items-center px-3 py-2 rounded-l-lg text-sm border border-r-0" style="background: var(--bg-secondary); color: var(--text-secondary); border-color: var(--border-color);">
                            /API/
                        </span>
                        <input type="text" name="relative_path" value="<?php echo $is_edit ? xssFilter($api_info['url']) : ''; ?>" class="form-input rounded-l-none" placeholder="请输入接口相对路径，如：user/info" required>
                    </div>
                    <p class="text-xs mt-2" style="color: var(--text-secondary);">完整地址将为：<?php echo 'http://' . $_SERVER['HTTP_HOST'] . '/API/'; ?><span id="preview-path"><?php echo $is_edit ? xssFilter($api_info['url']) : ''; ?></span></p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">返回Content-Type</label>
                    <select name="content_type" class="form-input">
                        <option value="application/json" <?php echo $is_edit && $api_info['content_type'] == 'application/json' ? 'selected' : ''; ?>>application/json（JSON）</option>
                        <option value="text/html" <?php echo $is_edit && $api_info['content_type'] == 'text/html' ? 'selected' : ''; ?>>text/html（HTML）</option>
                        <option value="text/plain" <?php echo $is_edit && $api_info['content_type'] == 'text/plain' ? 'selected' : ''; ?>>text/plain（纯文本）</option>
                        <option value="image/jpeg" <?php echo $is_edit && $api_info['content_type'] == 'image/jpeg' ? 'selected' : ''; ?>>image/jpeg（图片）</option>
                        <option value="image/png" <?php echo $is_edit && $api_info['content_type'] == 'image/png' ? 'selected' : ''; ?>>image/png（图片）</option>
                        <option value="image/webp" <?php echo $is_edit && $api_info['content_type'] == 'image/webp' ? 'selected' : ''; ?>>image/webp（图片）</option>
                        <option value="audio/aac" <?php echo $is_edit && $api_info['content_type'] == 'audio/aac' ? 'selected' : ''; ?>>audio/aac（语音）</option>
                        <option value="audio/mp3" <?php echo $is_edit && $api_info['content_type'] == 'audio/mp3' ? 'selected' : ''; ?>>audio/mp3（语音）</option>
                        <option value="video/mp4" <?php echo $is_edit && $api_info['content_type'] == 'video/mp4' ? 'selected' : ''; ?>>video/mp4（视频）</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">接口状态</label>
                    <select name="status" class="form-input" id="statusSelect">
                        <option value="1" <?php echo $is_edit && $api_info['status'] == 1 ? 'selected' : ''; ?>>免费调用</option>
                        <option value="0" <?php echo $is_edit && $api_info['status'] == 0 ? 'selected' : ''; ?>>禁用</option>
                        <option value="2" <?php echo $is_edit && $api_info['status'] == 2 ? 'selected' : ''; ?>>需要apikey</option>
                        <option value="3" <?php echo $is_edit && $api_info['status'] == 3 ? 'selected' : ''; ?>>赞助专属</option>
                    </select>
                </div>
                <?php $has_levels = getSponsorLevelsFromDB() && count(getSponsorLevelsFromDB()) > 0; ?>
                <div id="sponsorModeField" style="<?php echo ($is_edit && $api_info['status'] == 3) ? '' : 'display:none;'; ?>">
                    <label class="block text-sm font-medium mb-2" style="color:var(--text-primary);">权限模式</label>
                    <div class="flex gap-3 mb-3">
                        <label class="flex items-center gap-2 px-4 py-2 rounded-lg cursor-pointer transition-all" style="background:var(--hover-bg);border:1px solid var(--border-color);" id="modeAmountLabel">
                            <input type="radio" name="sponsor_level_mode" value="0" <?php echo (!$is_edit || ($api_info['sponsor_level_mode'] ?? 0) == 0 || !$has_levels) ? 'checked' : ''; ?> onchange="toggleSponsorMode(0)">
                            <span class="text-sm" style="color:var(--text-primary);">按赞助金额</span>
                        </label>
                        <label class="flex items-center gap-2 px-4 py-2 rounded-lg cursor-pointer transition-all" style="background:var(--hover-bg);border:1px solid var(--border-color);<?php if(!$has_levels) echo 'display:none;'; ?>" id="modeLevelLabel">
                            <input type="radio" name="sponsor_level_mode" value="1" <?php echo ($is_edit && ($api_info['sponsor_level_mode'] ?? 0) == 1 && $has_levels) ? 'checked' : ''; ?> onchange="toggleSponsorMode(1)"<?php if(!$has_levels) echo ' disabled'; ?>>
                            <span class="text-sm" style="color:var(--text-primary);">按赞助等级</span>
                        </label>
                    </div>
                    <!-- 按等级选择 -->
                    <div id="sponsorLevelSelect" style="display:none;">
                        <label class="block text-sm font-medium mb-2" style="color:var(--text-primary);">所需赞助等级</label>
                        <select name="sponsor_level_id" id="sponsorLevelIdSelect" class="form-input">
                            <option value="0">-- 选择等级 --</option>
                            <?php
                            $levels = getSponsorLevelsFromDB();
                            foreach ($levels as $lv):
                                $selected = ($is_edit && ($api_info['sponsor_level_id'] ?? 0) == $lv['id']) ? 'selected' : '';
                            ?>
                            <option value="<?php echo $lv['id']; ?>" <?php echo $selected; ?>><?php echo htmlspecialchars($lv['name']); ?>（最低 ¥<?php echo floatval($lv['min_amount']); ?>）</option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs mt-1" style="color:var(--text-secondary);">用户赞助金额达到该等级的最低门槛即可调用</p>
                    </div>
                </div>
                <div id="sponsorAmountField" style="<?php echo ($is_edit && $api_info['status'] == 3) ? '' : 'display:none;'; ?>">
                    <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">最低赞助金额（元）</label>
                    <input type="number" name="sponsor_min_amount" value="<?php echo $is_edit && isset($api_info['sponsor_min_amount']) ? xssFilter($api_info['sponsor_min_amount']) : '0'; ?>" min="0" step="0.01" class="form-input" placeholder="0.00">
                    <p class="text-xs mt-2" style="color: var(--text-secondary);">仅当状态为"赞助专属"时生效，设置后只有赞助金额大于等于此值的用户才能调用</p>
                    <p class="text-xs mt-1" style="color:var(--text-secondary);">设置0表示任意赞助金额均可调用</p>
                    <p class="text-xs" style="color:var(--text-secondary);">按等级模式可在上方"权限模式"中切换</p>
                </div>
            </div>
        </div>

        <!-- 2. 接口简介卡片（独立） -->
        <div class="glass-card rounded-2xl p-6">
            <h2 class="text-lg font-bold mb-6" style="color: var(--text-primary);">接口简介</h2>
            <div>
                <label class="block text-sm font-medium mb-2" style="color: var(--text-primary);">用于前台展示的接口说明</label>
                <textarea name="description" rows="4" class="form-input" placeholder="请输入接口简介，支持多行文本，用于前台展示"><?php echo $is_edit ? xssFilter($api_info['description']) : ''; ?></textarea>
                <p class="text-xs mt-2" style="color: var(--text-secondary);">清晰的简介有助于用户快速理解接口用途，建议控制在100字以内。</p>
            </div>
        </div>
        
        <!-- 3. 请求参数卡片（独立） -->
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold" style="color: var(--text-primary);">请求参数</h2>
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">定义接口所需的请求参数</p>
                </div>
                <button type="button" id="add-param" class="btn btn-primary text-sm py-1.5 px-3">
                    <i class="fas fa-plus mr-1"></i> 添加参数
                </button>
            </div>
            
            <div id="params-container" class="space-y-3">
                <?php if (empty($params)): ?>
                    <div class="param-row rounded-xl p-4" style="background: var(--bg-secondary); border: 1px solid var(--border-color);">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-3">
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">参数名</label>
                                <input type="text" name="param_name[]" placeholder="如：qq" class="form-input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">类型</label>
                                <select name="param_type[]" class="form-input">
                                    <option value="string">string</option>
                                    <option value="int">int</option>
                                    <option value="float">float</option>
                                    <option value="boolean">boolean</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">是否必填</label>
                                <select name="param_required[]" class="form-input">
                                    <option value="1">必填</option>
                                    <option value="0">可选</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">参数说明</label>
                                <input type="text" name="param_desc[]" placeholder="如：用户QQ号" class="form-input">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="button" class="remove-param btn btn-danger text-xs py-1 px-3">
                                <i class="fas fa-trash-alt mr-1"></i>删除
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($params as $idx => $param): ?>
                    <div class="param-row rounded-xl p-4" style="background: var(--bg-secondary); border: 1px solid var(--border-color);">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold" style="background: var(--primary-light); color: var(--primary);"><?php echo $idx + 1; ?></span>
                            <span class="text-sm font-medium" style="color: var(--text-primary);"><?php echo xssFilter($param['name']) ?: '新参数'; ?></span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?php echo $param['required'] == 1 ? '' : ''; ?>" style="<?php echo $param['required'] == 1 ? 'background: rgba(16,185,129,0.1); color: #059669;' : 'background: rgba(100,116,139,0.1); color: #475569;'; ?>">
                                <?php echo $param['required'] == 1 ? '必填' : '可选'; ?>
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-3">
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">参数名</label>
                                <input type="text" name="param_name[]" value="<?php echo xssFilter($param['name']); ?>" placeholder="如：qq" class="form-input">
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">类型</label>
                                <select name="param_type[]" class="form-input">
                                    <option value="string" <?php echo $param['type'] == 'string' ? 'selected' : ''; ?>>string</option>
                                    <option value="int" <?php echo $param['type'] == 'int' ? 'selected' : ''; ?>>int</option>
                                    <option value="float" <?php echo $param['type'] == 'float' ? 'selected' : ''; ?>>float</option>
                                    <option value="boolean" <?php echo $param['type'] == 'boolean' ? 'selected' : ''; ?>>boolean</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">是否必填</label>
                                <select name="param_required[]" class="form-input">
                                    <option value="1" <?php echo $param['required'] == 1 ? 'selected' : ''; ?>>必填</option>
                                    <option value="0" <?php echo $param['required'] == 0 ? 'selected' : ''; ?>>可选</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">参数说明</label>
                                <input type="text" name="param_desc[]" value="<?php echo xssFilter($param['desc']); ?>" placeholder="如：用户QQ号" class="form-input">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="button" class="remove-param btn btn-danger text-xs py-1 px-3">
                                <i class="fas fa-trash-alt mr-1"></i>删除
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- 4. 返回码说明卡片（独立） -->
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold" style="color: var(--text-primary);">返回码说明</h2>
                    <p class="text-xs mt-1" style="color: var(--text-secondary);">定义接口返回的状态码及含义</p>
                </div>
                <button type="button" id="add-code" class="btn btn-primary text-sm py-1.5 px-3">
                    <i class="fas fa-plus mr-1"></i> 添加返回码
                </button>
            </div>
            
            <div id="code-container" class="space-y-3">
                <?php if (empty($return_code)): ?>
                    <div class="code-row rounded-xl p-4" style="background: var(--bg-secondary); border: 1px solid var(--border-color);">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">返回码</label>
                                <input type="text" name="code_code[]" placeholder="如：200" class="form-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">返回说明</label>
                                <input type="text" name="code_desc[]" placeholder="如：请求成功" class="form-input">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="button" class="remove-code btn btn-danger text-xs py-1 px-3">
                                <i class="fas fa-trash-alt mr-1"></i>删除
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($return_code as $idx => $code): ?>
                    <div class="code-row rounded-xl p-4" style="background: var(--bg-secondary); border: 1px solid var(--border-color);">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold" style="background: var(--primary-light); color: var(--primary);"><?php echo $idx + 1; ?></span>
                            <code class="text-sm font-medium px-2 py-0.5 rounded" style="background: var(--primary-light); color: var(--primary);"><?php echo xssFilter($code['code']); ?></code>
                            <span class="text-sm" style="color: var(--text-secondary);">-</span>
                            <span class="text-sm" style="color: var(--text-primary);"><?php echo xssFilter($code['desc']); ?></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                            <div>
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">返回码</label>
                                <input type="text" name="code_code[]" value="<?php echo xssFilter($code['code']); ?>" placeholder="如：200" class="form-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">返回说明</label>
                                <input type="text" name="code_desc[]" value="<?php echo xssFilter($code['desc']); ?>" placeholder="如：请求成功" class="form-input">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="button" class="remove-code btn btn-danger text-xs py-1 px-3">
                                <i class="fas fa-trash-alt mr-1"></i>删除
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- 5. 提交按钮区域 -->
        <div class="flex items-center gap-4">
            <button type="submit" class="btn btn-primary px-6 py-3">
                <i class="fas fa-save mr-2"></i> <?php echo $is_edit ? '保存修改' : '添加接口'; ?>
            </button>
            <a href="api_manage.php" class="btn btn-secondary px-6 py-3">
                取消
            </a>
        </div>
    </form>
</div>

<script>
// 实时预览完整地址
document.querySelector('input[name="relative_path"]').addEventListener('input', function() {
    document.getElementById('preview-path').textContent = this.value;
});

// 状态切换时显示/隐藏赞助权限设置
document.getElementById('statusSelect').addEventListener('change', function() {
    const modeField = document.getElementById('sponsorModeField');
    const amountField = document.getElementById('sponsorAmountField');
    if (this.value == '3') {
        modeField.style.display = '';
        // 根据当前模式决定显示哪个
        toggleSponsorMode(parseInt(document.querySelector('input[name="sponsor_level_mode"]:checked')?.value || 0));
    } else {
        modeField.style.display = 'none';
        amountField.style.display = 'none';
    }
});

function toggleSponsorMode(mode) {
    document.getElementById('sponsorLevelSelect').style.display = mode === 1 ? '' : 'none';
    document.getElementById('sponsorAmountField').style.display = mode === 0 ? '' : 'none';
    // 高亮选中模式
    document.getElementById('modeAmountLabel').style.borderColor = mode === 0 ? 'var(--primary)' : 'var(--border-color)';
    document.getElementById('modeLevelLabel').style.borderColor = mode === 1 ? 'var(--primary)' : 'var(--border-color)';
}
// 页面加载时初始化
toggleSponsorMode(parseInt(document.querySelector('input[name="sponsor_level_mode"]:checked')?.value || 0));

// 添加参数
document.getElementById('add-param').addEventListener('click', () => {
    const container = document.getElementById('params-container');
    const count = container.querySelectorAll('.param-row').length + 1;
    const div = document.createElement('div');
    div.className = 'param-row rounded-xl p-4';
    div.style.cssText = 'background: var(--bg-secondary); border: 1px solid var(--border-color);';
    div.innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-3">
            <div>
                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">参数名</label>
                <input type="text" name="param_name[]" placeholder="如：qq" class="form-input">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">类型</label>
                <select name="param_type[]" class="form-input">
                    <option value="string">string</option>
                    <option value="int">int</option>
                    <option value="float">float</option>
                    <option value="boolean">boolean</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">是否必填</label>
                <select name="param_required[]" class="form-input">
                    <option value="1">必填</option>
                    <option value="0">可选</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">参数说明</label>
                <input type="text" name="param_desc[]" placeholder="如：用户QQ号" class="form-input">
            </div>
        </div>
        <div class="flex justify-end">
            <button type="button" class="remove-param btn btn-danger text-xs py-1 px-3">
                <i class="fas fa-trash-alt mr-1"></i>删除
            </button>
        </div>
    `;
    container.appendChild(div);
    div.querySelector('.remove-param').addEventListener('click', () => {
        div.remove();
    });
});

// 删除参数
document.querySelectorAll('.remove-param').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.closest('.param-row').remove();
    });
});

// 添加返回码
document.getElementById('add-code').addEventListener('click', () => {
    const container = document.getElementById('code-container');
    const div = document.createElement('div');
    div.className = 'code-row rounded-xl p-4';
    div.style.cssText = 'background: var(--bg-secondary); border: 1px solid var(--border-color);';
    div.innerHTML = `
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
            <div>
                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">返回码</label>
                <input type="text" name="code_code[]" placeholder="如：200" class="form-input">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium mb-1" style="color: var(--text-secondary);">返回说明</label>
                <input type="text" name="code_desc[]" placeholder="如：请求成功" class="form-input">
            </div>
        </div>
        <div class="flex justify-end">
            <button type="button" class="remove-code btn btn-danger text-xs py-1 px-3">
                <i class="fas fa-trash-alt mr-1"></i>删除
            </button>
        </div>
    `;
    container.appendChild(div);
    div.querySelector('.remove-code').addEventListener('click', () => {
        div.remove();
    });
});

// 删除返回码
document.querySelectorAll('.remove-code').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.closest('.code-row').remove();
    });
});
</script>

<?php include 'footer.php'; ?>
