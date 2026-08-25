<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once 'function.php';
require_once 'config.php';

$api_id = intval($_GET['id'] ?? 0);
if ($api_id <= 0) {
    header('Location: document/null.php');
    exit;
}

$api_info = getApiInfo($api_id);
if (!$api_info) {
    header('Location: document/null.php');
    exit;
}

$status = $api_info['status'] ?? 0;

$stats = getApiStats($api_id);

$params = json_decode($api_info['params'], true) ?: [];
$return_code = json_decode($api_info['return_code'], true) ?: [];

if($status === 2 || $status === 3){
    $params[] = [
        "name" => "apikey",
        "required" => 1,
        "desc" => "该接口需要apikey调用哦",
        "type" => "string"
    ];
}

$full_url = 'https://' . $_SERVER['HTTP_HOST'] . '/API/' . $api_info['url'];

switch ($api_info['method']) {
    case 'GET':
        $method_color = 'bg-success/10 text-success';
        $method_border = 'border-success';
        break;
    case 'POST':
        $method_color = 'bg-primary/10 text-primary';
        $method_border = 'border-primary';
        break;
    case 'PUT':
        $method_color = 'bg-warning/10 text-warning';
        $method_border = 'border-warning';
        break;
    case 'DELETE':
        $method_color = 'bg-danger/10 text-danger';
        $method_border = 'border-danger';
        break;
    default:
        $method_color = 'bg-secondary/10 text-secondary';
        $method_border = 'border-secondary';
        break;
}

$param_names = [];
foreach ($params as $p) {
    $name = is_array($p) ? ($p['name'] ?? '') : $p;
    if (!empty($name)) {
        $param_names[] = $name;
    }
}

$param_names = array_filter(array_unique($param_names));
$has_params = !empty($param_names);
$method = $api_info['method'];


$query_items = [];
foreach ($param_names as $name) {
    $query_items[] = $name . '=your_' . $name;
}
$query_string_example = implode('&', $query_items);

$kotlin_ex = $has_params 
    ? "import okhttp3.FormBody\nimport okhttp3.OkHttpClient\nimport okhttp3.Request\n\nfun main() {\n    val client = OkHttpClient()\n    val url = \"" . $full_url . "\"\n    \n    " . ($method == 'GET' 
        ? "// GET 请求拼接参数\nval requestBuilder = Request.Builder().url(url + \"?\" + \"" . $query_string_example . "\")\nval request = requestBuilder.get().build()" 
        : "// " . $method . " 请求构建表单\nval formBody = FormBody.Builder()\n    " . implode("\n    ", array_map(function($name) { return ".add(\"" . $name . "\", \"your_" . $name . "\")"; }, $param_names)) . "\n    .build()\nval request = Request.Builder()\n    .url(url)\n    .method(\"" . $method . "\", formBody)\n    .build()") . "\n    \n    client.newCall(request).execute().use { response ->\n        if (!response.isSuccessful) throw RuntimeException(\"请求失败: \${response.code}\")\n        println(response.body?.string())\n    }\n}"
    : "import okhttp3.OkHttpClient\nimport okhttp3.Request\n\nfun main() {\n    val client = OkHttpClient()\n    val url = \"" . $full_url . "\"\n    \n    val request = Request.Builder()\n        .url(url)\n        ." . strtolower($method) . "()\n        .build()\n    \n    client.newCall(request).execute().use { response ->\n        if (!response.isSuccessful) throw RuntimeException(\"请求失败: \${response.code}\")\n        println(response.body?.string())\n    }\n}";



if ($method == 'GET') {
    $url_with_params = $full_url . (strpos($full_url, '?') === false ? '?' : '&') . $query_string_example;
    if (!$has_params) {
        $url_with_params = $full_url;
    }

    $curl_ex = $has_params ? "curl -X GET \"" . $url_with_params . "\"" : "curl -X GET \"" . $full_url . "\"";
    
    $python_dict = implode(",\n    ", array_map(function($name) { 
        return "'" . $name . "': 'your_" . $name . "'"; 
    }, $param_names));
    $python_ex = $has_params ? "import requests\n\nurl = \"" . $full_url . "\"\nparams = {\n    " . $python_dict . "\n}\nresponse = requests.get(url, params=params)\nprint(response.text)" : "import requests\n\nurl = \"" . $full_url . "\"\nresponse = requests.get(url)\nprint(response.text)";
    
    $php_dict = implode(",\n    ", array_map(function($name) { 
        return "'" . $name . "' => 'your_" . $name . "'"; 
    }, $param_names));
    $php_ex = $has_params ? "<?php\n\$url = \"" . $full_url . "\";\n\$params = [\n    " . $php_dict . "\n];\n\$full_url = \$url . (strpos(\$url, '?') === false ? '?' : '&') . http_build_query(\$params);\n\$result = file_get_contents(\$full_url);\necho \$result;\n?>" : "<?php\n\$url = \"" . $full_url . "\";\n\$result = file_get_contents(\$url);\necho \$result;\n?>";
    
    $js_append = implode("\n", array_map(function($name) { 
        return "url.searchParams.append('" . $name . "', 'your_" . $name . "');"; 
    }, $param_names));
    $js_ex = $has_params ? "// 使用 fetch 发送GET请求\nconst url = new URL('" . $full_url . "');\n" . $js_append . "\n\nfetch(url)\n  .then(res => res.json())\n  .then(data => console.log(data))\n  .catch(err => console.error('请求失败：', err));" : "// 使用 fetch 发送GET请求\nconst url = '" . $full_url . "';\n\nfetch(url)\n  .then(res => res.json())\n  .then(data => console.log(data))\n  .catch(err => console.error('请求失败：', err));";

    $java_params = implode("\n        ", array_map(function($name) { 
        return "request.addParameter(\"" . $name . "\", \"your_" . $name . "\");"; 
    }, $param_names));
    $java_ex = "import java.net.URI;\nimport java.net.http.HttpClient;\nimport java.net.http.HttpRequest;\nimport java.net.http.HttpResponse;\n\npublic class ApiRequest {\n    public static void main(String[] args) throws Exception {\n        HttpClient client = HttpClient.newHttpClient();\n        String url = \"" . $full_url . "\";\n        \n        " . ($has_params ? "// 拼接请求参数\n        url += \"?\" + \"" . $query_string_example . "\";" : "") . "\n        \n        HttpRequest request = HttpRequest.newBuilder()\n                .uri(URI.create(url))\n                .GET()\n                .build();\n\n        client.sendAsync(request, HttpResponse.BodyHandlers.ofString())\n                .thenApply(HttpResponse::body)\n                .thenAccept(System.out::println)\n                .join();\n    }\n}";

    $go_params = implode("\n\t", array_map(function($name) {
        return "q.Set(\"" . $name . "\", \"your_" . $name . "\");"; 
    }, $param_names));
    $go_ex = "package main\n\nimport (\n\t\"fmt\"\n\t\"net/http\"\n\t\"net/url\"\n\t\"io/ioutil\"\n)\n\nfunc main() {\n\tbaseUrl := \"" . $full_url . "\"\n\tparsedUrl, _ := url.Parse(baseUrl)\n\t\n\tq := parsedUrl.Query()\n\t" . $go_params . "\n\tparsedUrl.RawQuery = q.Encode()\n\t\n\tresp, err := http.Get(parsedUrl.String())\n\tif err != nil {\n\t\tfmt.Println(\"请求失败：\", err)\n\t\treturn\n\t}\n\tdefer resp.Body.Close()\n\t\n\tbody, _ := ioutil.ReadAll(resp.Body)\n\tfmt.Println(string(body))\n}";

    $csharp_params = implode("\n            ", array_map(function($name) { 
        return "queryParams.Add(\"" . $name . "\", \"your_" . $name . "\");"; 
    }, $param_names));
    $csharp_ex = "using System;\nusing System.Net.Http;\nusing System.Collections.Generic;\nusing System.Threading.Tasks;\n\nclass Program\n{\n    static async Task Main()\n    {\n        using var client = new HttpClient();\n        var url = new Uri(\"" . $full_url . "\");\n        \n        " . ($has_params ? "var queryParams = new Dictionary<string, string>();\n            " . $csharp_params . "\n            var uriBuilder = new UriBuilder(url);\n            uriBuilder.Query = new FormUrlEncodedContent(queryParams).ReadAsStringAsync().Result;\n            url = uriBuilder.Uri;" : "") . "\n        \n        var response = await client.GetAsync(url);\n        var result = await response.Content.ReadAsStringAsync();\n        Console.WriteLine(result);\n    }\n}";

    $shell_ex = $has_params ? "# 使用curl发送GET请求\ncurl -X GET \"" . $url_with_params . "\"" : "# 使用curl发送GET请求\ncurl -X GET \"" . $full_url . "\"";
    
    $dic = $has_params ? "# Secluded/QRspeed/ClousX6\nA:\$访问 ".$url_with_params."\$" : "# Secluded/QRspeed/ClousX6\nA:\$访问 ".$full_url."\$";

} else {
    $data_items = array_map(function($name) { 
        return "'" . $name . "': 'your_" . $name . "'"; 
    }, $param_names);
    $data_str = implode(", ", $data_items);
    
    $curl_ex = $has_params ? "curl -X " . $method . " \"" . $full_url . "\" \\\n     -H \"Content-Type: application/x-www-form-urlencoded\" \\\n     -d \"" . $query_string_example . "\"" : "curl -X " . $method . " \"" . $full_url . "\"";
    
    $python_dict = implode(",\n    ", $data_items);
    $python_ex = $has_params ? "import requests\n\nurl = \"" . $full_url . "\"\ndata = {\n    " . $python_dict . "\n}\nresponse = requests." . strtolower($method) . "(url, data=data)\nprint(response.text)" : "import requests\n\nurl = \"" . $full_url . "\"\nresponse = requests." . strtolower($method) . "(url)\nprint(response.text)";
    
    $php_dict = implode(",\n    ", array_map(function($name) { 
        return "'" . $name . "' => 'your_" . $name . "'"; 
    }, $param_names));
    $php_ex = $has_params ? "<?php\n\$url = \"" . $full_url . "\";\n\$data = [\n    " . $php_dict . "\n];\n\$options = [\n    'http' => [\n        'method' => '" . $method . "',\n        'header' => 'Content-type: application/x-www-form-urlencoded',\n        'content' => http_build_query(\$data)\n    ]\n];\n\$context = stream_context_create(\$options);\n\$result = file_get_contents(\$url, false, \$context);\necho \$result;\n?>" : "<?php\n\$url = \"" . $full_url . "\";\n\$options = [\n    'http' => [\n        'method' => '" . $method . "'\n    ]\n];\n\$context = stream_context_create(\$options);\n\$result = file_get_contents(\$url, false, \$context);\necho \$result;\n?>";
    
    $js_dict = implode(",\n    ", $data_items);
    $js_ex = $has_params ? "// 使用fetch发送" . $method . "请求\nconst url = '" . $full_url . "';\nconst data = new URLSearchParams({\n    " . $js_dict . "\n});\n\nfetch(url, {\n    method: '" . $method . "',\n    headers: {\n        'Content-Type': 'application/x-www-form-urlencoded',\n    },\n    body: data\n})\n  .then(res => res.json())\n  .then(data => console.log(data))\n  .catch(err => console.error('请求失败：', err));" : "// 使用fetch发送" . $method . "请求\nconst url = '" . $full_url . "';\n\nfetch(url, {\n    method: '" . $method . "',\n})\n  .then(res => res.json())\n  .then(data => console.log(data))\n  .catch(err => console.error('请求失败：', err));";

    $java_body = $has_params ? "String body = \"" . $query_string_example . "\";" : "String body = \"\";";
    $java_ex = "import java.net.URI;\nimport java.net.http.HttpClient;\nimport java.net.http.HttpRequest;\nimport java.net.http.HttpResponse;\n\npublic class ApiRequest {\n    public static void main(String[] args) throws Exception {\n        HttpClient client = HttpClient.newHttpClient();\n        String url = \"" . $full_url . "\";\n        " . $java_body . "\n        \n        HttpRequest request = HttpRequest.newBuilder()\n                .uri(URI.create(url))\n                .method(\"" . $method . "\", HttpRequest.BodyPublishers.ofString(body))\n                .header(\"Content-Type\", \"application/x-www-form-urlencoded\")\n                .build();\n\n        client.sendAsync(request, HttpResponse.BodyHandlers.ofString())\n                .thenApply(HttpResponse::body)\n                .thenAccept(System.out::println)\n                .join();\n    }\n}";

    $go_body = $has_params ? "body := strings.NewReader(\"" . $query_string_example . "\")" : "body := http.NoBody";
    $go_ex = "package main\n\nimport (\n\t\"fmt\"\n\t\"net/http\"\n\t\"strings\"\n\t\"io/ioutil\"\n)\n\nfunc main() {\n\turl := \"" . $full_url . "\"\n\t" . $go_body . "\n\t\n\treq, err := http.NewRequest(\"" . $method . "\", url, body)\n\tif err != nil {\n\t\tfmt.Println(\"创建请求失败：\", err)\n\t\treturn\n\t}\n\treq.Header.Set(\"Content-Type\", \"application/x-www-form-urlencoded\")\n\t\n\tclient := &http.Client{}\n\tresp, err := client.Do(req)\n\tif err != nil {\n\t\tfmt.Println(\"请求失败：\", err)\n\t\treturn\n\t}\n\tdefer resp.Body.Close()\n\t\n\tbody, _ := ioutil.ReadAll(resp.Body)\n\tfmt.Println(string(body))\n}";

    $csharp_content = $has_params ? "var content = new FormUrlEncodedContent(new Dictionary<string, string>\n            {\n                " . implode(",\n                ", array_map(function($name) { return "{\"" . $name . "\", \"your_" . $name . "\"}"; }, $param_names)) . "\n            });" : "var content = new StringContent(\"\");";
    $csharp_ex = "using System;\nusing System.Net.Http;\nusing System.Collections.Generic;\nusing System.Threading.Tasks;\n\nclass Program\n{\n    static async Task Main()\n    {\n        using var client = new HttpClient();\n        var url = \"" . $full_url . "\";\n        " . $csharp_content . "\n        \n        var response = await client.SendAsync(new HttpRequestMessage\n        {\n            Method = new HttpMethod(\"" . $method . "\"),\n            RequestUri = new Uri(url),\n            Content = content\n        });\n        \n        var result = await response.Content.ReadAsStringAsync();\n        Console.WriteLine(result);\n    }\n}";

    $shell_ex = $has_params ? "# 使用curl发送" . $method . "请求\ncurl -X " . $method . " \"" . $full_url . "\" \\\n  -H \"Content-Type: application/x-www-form-urlencoded\" \\\n  -d \"" . $query_string_example . "\"" : "# 使用curl发送" . $method . "请求\ncurl -X " . $method . " \"" . $full_url . "\"";
    $dic = $has_params ? "# Secluded/QRspeed/ClousX6\nA:\$访问 ".$method." ".$url_with_params."\$" : "# Secluded/QRspeed/ClousX6\nA:\$访问 ".$method." ".$full_url."\$";
}

$apikey_doc_ex = "=== API Key 使用说明 ===\n\n1. 在本站注册账号并登录\n2. 进入用户中心 → API密钥 → 申请API Key\n3. 管理员审核通过后获得 apikey\n4. 调用接口时在URL参数中添加 apikey 参数\n\n示例：\n{$full_url}&apikey=你的apikey\n\n注意事项：\n- 请勿将 apikey 泄露给他人\n- 如发现 apikey 泄露，请及时在用户中心申请删除\n- 每个 apikey 有调用频率限制，请合理使用";

$doc_content = '';
$has_doc = false;

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($api_info['name']); ?> - <?php echo htmlspecialchars($config['site_name']); ?></title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <style>
        body{margin:0;background:#f9fafb;font-family:system-ui,-apple-system,sans-serif;color:#1f2937}
        .page-skeleton{min-height:100vh}
        .code-card { min-width: 0; }
        .code-card pre { max-width: 100%; overflow-x: auto; }
        .code-card code { white-space: pre; word-break: normal; }
        .code-card pre::-webkit-scrollbar { height: 6px; }
        .code-card pre::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 3px; }
        .code-card pre::-webkit-scrollbar-track { background: #1f2937; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/tailwindcss-cdn@3.4.10/tailwindcss.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/atom-one-dark.min.css"></noscript>
    <script>
    (function(){
        window.__loadHLJSLang = function(lang) {
            if (window.hljs && !window.__hljsLangLoaded) {
                window.__hljsLangLoaded = {};
            }
            if (window.__hljsLangLoaded && window.__hljsLangLoaded[lang]) return Promise.resolve();
            return new Promise(function(resolve) {
                var s = document.createElement('script');
                s.src = 'https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/languages/' + lang + '.min.js';
                s.onload = function() { try { window.__hljsLangLoaded[lang] = true; resolve(); } catch(_) { resolve(); } };
                s.onerror = function() { resolve(); };
                document.head.appendChild(s);
            });
        };
    })();
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js" defer></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6',
                        secondary: '#64748b',
                        success: '#10b981',
                        warning: '#f59e0b',
                        danger: '#ef4444',
                    },
                }
            }
        }
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .content-auto {
                content-visibility: auto;
            }
            .code-card {
                @apply bg-gray-50 rounded-lg p-4 border border-gray-200 hover:shadow-md transition-all duration-300;
            }
            .card-hover {
                @apply hover:shadow-lg hover:translate-y-[-2px] transition-all duration-300;
            }
            .btn-primary {
                @apply bg-primary text-white rounded-lg hover:bg-primary/90 active:bg-primary/80 transition-all duration-200 flex items-center gap-2 font-medium shadow-sm hover:shadow;
            }
            .btn-secondary {
                @apply bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 active:bg-gray-300 transition-all duration-200 flex items-center gap-2 font-medium;
            }
        }
    </style>
    <style>
        .code-block-panel {
            max-width: 100%;
            overflow-x: auto;
            white-space: pre;
            word-break: normal;
            margin: 0;
        }
        .code-block-panel code {
            white-space: pre;
            word-break: normal;
        }
        .code-block-panel::-webkit-scrollbar { height: 6px; }
        .code-block-panel::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 3px; }
        .code-block-panel::-webkit-scrollbar-track { background: #1f2937; }

        .code-tab {
            background: #f3f4f6;
            color: #4b5563;
            border: 1px solid transparent;
        }
        .code-tab:hover {
            background: #e5e7eb;
            color: #1f2937;
        }
        .code-tab.active {
            background: #eff6ff;
            color: #2563eb;
            border-color: #bfdbfe;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include 'header.php'; ?>

<main class="container mx-auto max-w-6xl px-4 py-6">
    <a href="index.php" class="inline-flex items-center text-gray-500 hover:text-primary mb-4 sm:mb-6">
        <i class="fas fa-chevron-left mr-2 text-xs"></i> 返回接口列表
    </a>

    <?php if ($status === 0): ?>
        <div class="bg-danger/10 border border-danger/20 text-danger rounded-lg p-3 sm:p-4 mb-6 sm:mb-8">
            <div class="flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-lg sm:text-xl"></i>
                <div>
                    <h3 class="font-semibold">接口已下架</h3>
                    <p class="text-sm mt-1">该接口已被管理员下架，暂时无法访问。</p>
                    <p class="text-sm mt-1">有问题可联系站长 QQ：<?php echo htmlspecialchars($config['admin_qq'] ?? $config['qq']); ?></p>
                </div>
            </div>
        </div>
    <?php include 'footer.php'; ?>
    </body>
    </html>
    <?php exit; ?>
    <?php elseif ($status === 2): ?>
        <div class="bg-warning/10 border border-warning/20 text-warning rounded-lg p-3 sm:p-4 mb-6 sm:mb-8">
            <div class="flex items-center gap-3">
                <i class="fas fa-key text-lg sm:text-xl"></i>
                <div>
                    <h3 class="font-semibold">此接口需要 apikey 调用</h3>
                    <p class="text-sm mt-1">接口已设置权限，需携带有效 apikey 方可使用。</p>
                    <p class="text-sm mt-1">申请 apikey 请联系站长 QQ：<?php echo htmlspecialchars($config['admin_qq'] ?? $config['qq']); ?></p>
                </div>
            </div>
        </div>
    <?php elseif ($status === 3): ?>
        <div class="bg-purple-50 border border-purple-200 text-purple-600 rounded-lg p-3 sm:p-4 mb-6 sm:mb-8">
            <div class="flex items-center gap-3">
                <i class="fas fa-crown text-lg sm:text-xl"></i>
                <div>
                    <h3 class="font-semibold">赞助专属接口</h3>
                    <p class="text-sm mt-1">此接口为赞助者专属，需携带有效 apikey 方可使用。</p>
                    <p class="text-sm mt-1">成为赞助者请联系站长 QQ：<?php echo htmlspecialchars($config['admin_qq'] ?? $config['qq']); ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border border-gray-100 mb-6 sm:mb-8 card-hover">
        <div class="flex flex-wrap items-start justify-between gap-3 sm:gap-4 mb-3 sm:mb-4">
            <div>
                <h1 class="text-[clamp(1.2rem,3vw,2.5rem)] font-bold text-gray-800 mb-2">
                    <?php echo htmlspecialchars($api_info['name']); ?>
                </h1>
                <p class="text-gray-600 text-sm sm:text-base"><?php echo htmlspecialchars($api_info['description'] ?: '暂无简介'); ?></p>
            </div>
            <span class="px-3 py-1 rounded-full text-sm font-medium border <?php echo $method_color . ' ' . $method_border; ?>">
                <?php echo $api_info['method']; ?>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-3 sm:gap-6 text-xs sm:text-sm text-gray-500 pt-3 sm:pt-4 border-t border-gray-100">
            <span class="flex items-center px-2 py-1 rounded-full bg-success/5 text-success">
                <i class="fas fa-play-circle mr-1"></i> 总调用：<?php echo $stats['total']; ?>
            </span>
            <span class="flex items-center px-2 py-1 rounded-full bg-primary/5 text-primary">
                <i class="fas fa-calendar-day mr-1"></i> 今日：<?php echo $stats['today']; ?>
            </span>
            <span class="flex items-center px-2 py-1 rounded-full bg-secondary/5 text-secondary">
                <i class="fas fa-file-code mr-1"></i> 格式：<?php echo htmlspecialchars($api_info['content_type']); ?>
            </span>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border border-gray-100 mb-6 sm:mb-8 card-hover">
        <h2 class="text-base sm:text-lg font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
            <i class="fas fa-link text-primary mr-2"></i>
            接口地址
        </h2>
        <div class="bg-gradient-to-r from-primary/5 to-blue-50 rounded-lg p-3 sm:p-4 border border-primary/10 flex flex-wrap items-center justify-between gap-3 sm:gap-4">
            <code class="text-xs sm:text-sm text-gray-800 break-all font-mono">
                <?php echo htmlspecialchars($full_url); ?>
            </code>
            <button id="copy-url" class="px-3 py-1.5 bg-primary/10 text-primary rounded-full text-sm hover:bg-primary/20 transition-colors flex items-center gap-1">
                <i class="fas fa-copy"></i>
                <span>复制</span>
            </button>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border border-gray-100 mb-6 sm:mb-8 card-hover">
        <h2 class="text-base sm:text-lg font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
            <i class="fas fa-params text-primary mr-2"></i>
            请求参数
        </h2>
        <?php if (empty($param_names)): ?>
            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100 text-center">
                <p class="text-gray-500 text-sm">该接口暂无请求参数</p>
            </div>
        <?php else: ?>
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse rounded-lg overflow-hidden">
                    <thead class="bg-gradient-to-r from-primary/5 to-blue-50">
                        <tr>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700 border-b border-gray-200">参数</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700 border-b border-gray-200">类型</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700 border-b border-gray-200">必填</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700 border-b border-gray-200">说明</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($params as $p): ?>
                        <?php 
                            $name = is_array($p) ? ($p['name'] ?? '') : $p;
                            $type = is_array($p) ? ($p['type'] ?? 'string') : 'string';
                            $required = is_array($p) ? ($p['required'] ?? 0) : 1;
                            $desc = is_array($p) ? ($p['desc'] ?? '暂无说明') : '暂无说明';
                            if (empty($name)) continue;
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-200">
                            <td class="py-3 px-4 border-b border-gray-100 font-medium text-gray-800"><?php echo htmlspecialchars($name); ?></td>
                            <td class="py-3 px-4 border-b border-gray-100 text-gray-600"><?php echo htmlspecialchars($type); ?></td>
                            <td class="py-3 px-4 border-b border-gray-100">
                                <?php if ($required == 1): ?>
                                    <span class="px-2 py-0.5 bg-danger/10 text-danger text-xs rounded-full">必填</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 bg-gray-100 text-gray-500 text-xs rounded-full">可选</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 border-b border-gray-100 text-gray-600"><?php echo htmlspecialchars($desc); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="md:hidden space-y-3">
                <?php foreach ($params as $p): ?>
                <?php 
                    $name = is_array($p) ? ($p['name'] ?? '') : $p;
                    $type = is_array($p) ? ($p['type'] ?? 'string') : 'string';
                    $required = is_array($p) ? ($p['required'] ?? 0) : 1;
                    $desc = is_array($p) ? ($p['desc'] ?? '暂无说明') : '暂无说明';
                    if (empty($name)) continue;
                ?>
                <div class="border border-gray-100 rounded-lg p-3 hover:border-primary/30 hover:shadow-sm transition-all duration-300">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="font-medium text-gray-800 flex items-center">
                            <?php echo htmlspecialchars($name); ?>
                            <?php if ($required == 1): ?>
                                <span class="ml-1 text-danger text-xs">*</span>
                            <?php endif; ?>
                        </h3>
                        <span class="px-2 py-0.5 bg-gray-100 text-gray-600 text-xs rounded-full">
                            <?php echo htmlspecialchars($type); ?>
                        </span>
                    </div>
                    <p class="text-xs text-gray-600"><?php echo htmlspecialchars($desc); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border border-gray-100 mb-6 sm:mb-8 card-hover">
        <h2 class="text-base sm:text-lg font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
            <i class="fas fa-code text-primary mr-2"></i>
            返回码说明
        </h2>
        <?php if (empty($return_code)): ?>
            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100 text-center">
                <p class="text-gray-500 text-sm">暂无返回码说明</p>
            </div>
        <?php else: ?>
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse rounded-lg overflow-hidden">
                    <thead class="bg-gradient-to-r from-primary/5 to-blue-50">
                        <tr>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700 border-b border-gray-200">返回码</th>
                            <th class="text-left py-3 px-4 font-semibold text-gray-700 border-b border-gray-200">说明</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($return_code as $code): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-200">
                            <td class="py-3 px-4 border-b border-gray-100 font-medium text-gray-800">
                                <?php echo htmlspecialchars(is_array($code) ? $code['code'] : $code); ?>
                            </td>
                            <td class="py-3 px-4 border-b border-gray-100 text-gray-600">
                                <?php echo htmlspecialchars(is_array($code) ? ($code['desc'] ?? '暂无说明') : '暂无说明'); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="md:hidden space-y-3">
                <?php foreach ($return_code as $code): ?>
                <div class="border border-gray-100 rounded-lg p-3 hover:border-primary/30 hover:shadow-sm transition-all duration-300">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="font-medium text-gray-800">
                            <?php echo htmlspecialchars(is_array($code) ? $code['code'] : $code); ?>
                        </h3>
                    </div>
                    <p class="text-xs text-gray-600">
                        <?php echo htmlspecialchars(is_array($code) ? ($code['desc'] ?? '暂无说明') : '暂无说明'); ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl shadow-md p-4 sm:p-8 border border-gray-100 mb-6 sm:mb-8 card-hover">
        <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
            <div class="w-10 sm:w-12 h-10 sm:h-12 bg-gradient-to-br from-primary/20 to-blue-200 rounded-xl flex items-center justify-center">
                <i class="fas fa-terminal text-lg sm:text-xl text-primary"></i>
            </div>
            <h2 class="text-lg sm:text-xl font-bold text-gray-800">在线测试</h2>
        </div>
        
        <div id="params-container" class="space-y-3 sm:space-y-4 mb-6 sm:mb-8">
            <?php if (!empty($param_names)): ?>
                <?php foreach ($params as $p): ?>
                <?php 
                    $name = is_array($p) ? ($p['name'] ?? '') : $p;
                    $required = is_array($p) ? ($p['required'] ?? 1) : 1;
                    $desc = is_array($p) ? ($p['desc'] ?? '') : '';
                    if (empty($name)) continue;
                ?>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-center p-3 sm:p-4 rounded-xl border border-gray-100 hover:border-primary/30 hover:shadow-sm transition-all duration-300">
                    <label class="md:col-span-2 text-sm font-medium text-gray-800 flex flex-col">
                        <span>
                            <?php echo htmlspecialchars($name); ?>
                            <?php if ($required == 1): ?>
                                <span class="text-danger">*</span>
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($desc)): ?>
                            <span class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($desc); ?></span>
                        <?php endif; ?>
                    </label>
                    <div class="md:col-span-10">
                        <input 
                            type="text" 
                            name="param_<?php echo htmlspecialchars($name); ?>" 
                            data-param-name="<?php echo htmlspecialchars($name); ?>"
                            class="w-full px-3 sm:px-4 py-2 sm:py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/50 focus:border-primary transition-all duration-200 shadow-sm focus:shadow-md"
                            placeholder="请输入<?php echo htmlspecialchars($name); ?>的值"
                            <?php echo $required == 1 ? 'required' : ''; ?>
                        >
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="bg-gradient-to-r from-blue-50 to-blue-100 border border-blue-200 rounded-xl p-4 sm:p-6 text-center">
                    <div class="w-10 sm:w-12 h-10 sm:h-12 bg-blue-200 rounded-full flex items-center justify-center mx-auto mb-3 sm:mb-4">
                        <i class="fas fa-info-circle text-blue-600 text-lg sm:text-xl"></i>
                    </div>
                    <p class="text-blue-700">该接口无需填写参数，可直接请求</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap items-center gap-3 sm:gap-4 mb-6 sm:mb-8">
            <button id="send-request" class="flex-1 sm:flex-none px-6 sm:px-8 py-2 sm:py-3 btn-primary">
                <i class="fas fa-paper-plane"></i>
                <span>发送请求</span>
            </button>
            <button id="clear-params" class="flex-1 sm:flex-none px-6 sm:px-8 py-2 sm:py-3 btn-secondary">
                <i class="fas fa-trash"></i>
                <span>清空参数</span>
            </button>
        </div>

        <div>
            <div class="flex items-center justify-between mb-3 sm:mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-code text-primary"></i>
                    <span>返回结果</span>
                </h3>
                <div class="text-xs sm:text-sm text-gray-500" id="response-time"></div>
            </div>
            <div id="result-container" class="bg-gray-900 rounded-xl p-4 sm:p-6 min-h-[200px] sm:min-h-[250px] overflow-x-auto shadow-inner transition-all duration-300">
                <pre id="result-content" class="text-green-400 text-xs sm:text-sm break-all whitespace-pre-wrap">点击「发送请求」按钮，查看接口返回结果</pre>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border border-gray-100 card-hover">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3 mb-4 sm:mb-6">
            <h2 class="text-base sm:text-lg font-bold text-gray-800 flex items-center">
                <i class="fas fa-language text-primary mr-2"></i>
                <span>多语言调用示例</span>
            </h2>
            <div class="text-xs sm:text-sm text-gray-500 flex items-center gap-1">
                <i class="fas fa-info-circle text-primary"></i>
                <span>共 <?php echo 10; ?> 种语言，点击标签切换</span>
            </div>
        </div>

        <div class="flex flex-wrap gap-1.5 sm:gap-2 mb-3 sm:mb-4 pb-3 border-b border-gray-100" id="codeTabs">
            <button class="code-tab active px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-curl">cURL</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-python">Python</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-php">PHP</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-js">JavaScript</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-java">Java</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-go">Go</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-csharp">C#</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-shell">Shell</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-kotlin">Kotlin</button>
            <button class="code-tab px-2.5 sm:px-3 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all duration-200" data-target="example-text">词库</button>
        </div>

        <div class="code-card">
            <div class="flex items-center justify-between mb-3">
                <span id="codeTitle" class="font-mono text-sm font-semibold text-gray-700">cURL</span>
                <button class="copy-code-btn text-xs bg-white px-2 py-1 rounded border border-gray-300 hover:bg-gray-100" data-target="example-curl">
                    <i class="fas fa-copy mr-1"></i>复制
                </button>
            </div>
            <pre id="example-curl" class="code-block-panel language-shell text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($curl_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-python" class="code-block-panel hidden language-python text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($python_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-php" class="code-block-panel hidden language-php text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($php_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-js" class="code-block-panel hidden language-javascript text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($js_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-java" class="code-block-panel hidden language-java text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($java_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-go" class="code-block-panel hidden language-go text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($go_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-csharp" class="code-block-panel hidden language-cs text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($csharp_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-shell" class="code-block-panel hidden language-shell text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($shell_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-kotlin" class="code-block-panel hidden language-kotlin text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($kotlin_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
            <pre id="example-text" class="code-block-panel hidden language-plaintext text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($dic, ENT_QUOTES, 'UTF-8'); ?></code></pre>
        </div>

        <div class="code-card mt-3 sm:mt-4">
            <div class="flex items-center justify-between mb-3">
                <span class="font-mono text-sm font-semibold text-gray-700">API Key 配置说明</span>
                <button class="copy-code-btn text-xs bg-white px-2 py-1 rounded border border-gray-300 hover:bg-gray-100" data-target="example-apikey-doc">
                    <i class="fas fa-copy mr-1"></i>复制
                </button>
            </div>
            <pre id="example-apikey-doc" class="language-plaintext text-xs p-3 rounded bg-gray-900"><code><?php echo htmlspecialchars($apikey_doc_ex, ENT_QUOTES, 'UTF-8'); ?></code></pre>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

    <script>
    (function(){
        try {
            window.addEventListener('error', function(e) {
                console.warn('[全局错误捕获]', e.message, '@', e.filename || '', ':', e.lineno || '');
                return true;
            });
            window.addEventListener('unhandledrejection', function(e) {
                console.warn('[未处理Promise拒绝]', e.reason);
                e.preventDefault();
            });
        } catch(_) {}
    })();

    (function() {
        'use strict';

    })();

    (function() {
        'use strict';

        function escapeHtml(str) {
            try {
                if (str == null) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            } catch(e) { return ''; }
        }

        function doCopy(text, onOk, onFail) {
            function fallback() {
                try {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.top = '0';
                    ta.style.left = '-9999px';
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    ta.setSelectionRange(0, text.length);
                    var ok = false;
                    try { ok = document.execCommand('copy'); } catch(_) { ok = false; }
                    try { document.body.removeChild(ta); } catch(_) {}
                    if (ok) onOk && onOk(); else onFail && onFail();
                } catch(_) {
                    onFail && onFail();
                }
            }
            try {
                if (navigator && navigator.clipboard && typeof navigator.clipboard.writeText === 'function' && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(function() { onOk && onOk(); }).catch(fallback);
                } else {
                    fallback();
                }
            } catch(_) {
                fallback();
            }
        }

        try {
            var copyUrlBtn = document.getElementById('copy-url');
            if (copyUrlBtn) {
                copyUrlBtn.addEventListener('click', function() {
                    var url = <?php echo json_encode($full_url, JSON_UNESCAPED_UNICODE); ?>;
                    var btn = this;
                    var originalHtml = btn.innerHTML;
                    doCopy(url, function() {
                        try {
                            btn.innerHTML = '<i class="fas fa-check mr-1"></i> 复制成功';
                            setTimeout(function() { try { btn.innerHTML = originalHtml; } catch(_) {} }, 2000);
                        } catch(_) {}
                    }, function() {
                        try {
                            btn.innerHTML = '<i class="fas fa-times mr-1"></i> 复制失败';
                            setTimeout(function() { try { btn.innerHTML = originalHtml; } catch(_) {} }, 2000);
                        } catch(_) {}
                    });
                });
            }
        } catch(e) { console.warn('copy-url 初始化失败:', e); }

        try {
            var clearParamsBtn = document.getElementById('clear-params');
            if (clearParamsBtn) {
                clearParamsBtn.addEventListener('click', function() {
                    try {
                        var inputs = document.querySelectorAll('#params-container input');
                        if (inputs) inputs.forEach(function(input) { input.value = ''; });
                    } catch(e) { console.warn('clear-params 错误:', e); }
                });
            }
        } catch(e) { console.warn('clear-params 初始化失败:', e); }

        try {
            var sendRequestBtn = document.getElementById('send-request');
            if (sendRequestBtn) {
                sendRequestBtn.addEventListener('click', function() {
                    try {
                        var resultContent = document.getElementById('result-content');
                        var responseTimeElement = document.getElementById('response-time');
                        var method = <?php echo json_encode($api_info['method'], JSON_UNESCAPED_UNICODE); ?>;
                        var url = <?php echo json_encode($full_url, JSON_UNESCAPED_UNICODE); ?>;

                        var hasError = false;
                        var requiredInputs = document.querySelectorAll('#params-container input[required]');
                        if (requiredInputs) requiredInputs.forEach(function(input) {
                            input.style.borderColor = '';
                            if (!input.value.trim()) {
                                input.style.borderColor = '#ef4444';
                                hasError = true;
                            }
                        });
                        if (hasError) {
                            if (resultContent) resultContent.innerHTML = '<div style="color:#ef4444;"><i class="fas fa-exclamation-circle mr-1"></i>请填写所有必填参数（红色边框项）</div>';
                            return;
                        }

                        <?php if ($status === 2): ?>
                        var apikeyEl = document.getElementById('apikey');
                        var apikey = apikeyEl ? (apikeyEl.value || '').trim() : '';
                        if (apikey) {
                            url += url.indexOf('?') >= 0 ? '&' : '?';
                            url += 'apikey=' + encodeURIComponent(apikey);
                        }
                        <?php endif; ?>

                        var params = {};
                        var paramInputs = document.querySelectorAll('#params-container input');
                        if (paramInputs) paramInputs.forEach(function(input) {
                            var paramName = input.getAttribute('data-param-name');
                            if (paramName && input.value.trim() !== '') {
                                params[paramName] = input.value.trim();
                            }
                        });

                        if (resultContent) resultContent.innerHTML = '正在请求中...';
                        if (responseTimeElement) responseTimeElement.textContent = '';
                        sendRequestBtn.disabled = true;
                        sendRequestBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> 请求中';

                        var startTime = (window.performance && performance.now) ? performance.now() : Date.now();

                        function restoreButton() {
                            try {
                                sendRequestBtn.disabled = false;
                                sendRequestBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> 发送请求';
                            } catch(_) {}
                        }

                        function showResult(html) {
                            if (resultContent) resultContent.innerHTML = html;
                        }

                        function doRequest() {
                            var finalUrl = url;
                            if (method === 'GET') {
                                var usp = new URLSearchParams(params);
                                var qs = usp.toString();
                                if (qs) finalUrl += (finalUrl.indexOf('?') >= 0 ? '&' : '?') + qs;
                            }
                            var proxyUrl = <?php echo json_encode(rtrim((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === "on" ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"] . rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/"), "/") . "/api_tester/api.php", JSON_UNESCAPED_UNICODE); ?>;
                            var bodyData = {
                                url: finalUrl,
                                method: method,
                                headers: {},
                                body: method !== 'GET' ? new URLSearchParams(params).toString() : '',
                                api_id: <?php echo intval($api_id); ?>
                            };

                            fetch(proxyUrl, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify(bodyData)
                            }).then(function(resp) {
                                return resp.json().catch(function() { return { code: -1, msg: '返回数据不是合法 JSON' }; });
                            }).then(function(resData) {
                                if (!resData) resData = { code: -1, msg: '空响应' };
                                if (resData.code === -2) {
                                    showResult('<div style="color:#ef4444;">请求失败：' + escapeHtml(resData.msg) + '</div>');
                                    return;
                                }
                                if (resData.code !== 0) {
                                    showResult('<div style="color:#ef4444;">请求失败：' + escapeHtml(resData.msg || '未知错误') + '</div>');
                                    return;
                                }
                                var httpStatus = resData.status;
                                var respHeaders = resData.headers || {};
                                var respBody = resData.body || '';
                                var isBinary = !!resData.binary;
                                var contentType = ((respHeaders['Content-Type'] || respHeaders['content-type'] || '') || '').toLowerCase();

                                if (httpStatus >= 400) {
                                    if (contentType.indexOf('image/') === 0 || contentType.indexOf('video/') === 0 || contentType.indexOf('audio/') === 0) {
                                        handleProxyResponse(httpStatus, respHeaders, respBody, resultContent, isBinary);
                                        return;
                                    }
                                    showResult('<div style="color:#ef4444;margin-bottom:8px;">请求失败 (HTTP ' + httpStatus + ')</div><div style="background:#2d2d2d;color:#f8f8f2;padding:10px;border-radius:4px;font-family:monospace;white-space:pre-wrap;max-height:300px;overflow:auto;">' + (escapeHtml(respBody) || '无响应内容') + '</div>');
                                    return;
                                }
                                handleProxyResponse(httpStatus, respHeaders, respBody, resultContent, isBinary);
                            }).catch(function(err) {
                                showResult('请求失败：' + escapeHtml(err && err.message ? err.message : String(err)));
                            }).then(function() {
                                var endTime = (window.performance && performance.now) ? performance.now() : Date.now();
                                var rt = (endTime - startTime).toFixed(2);
                                if (responseTimeElement) responseTimeElement.textContent = '响应时间：' + rt + 'ms';
                                restoreButton();
                            });
                        }

                        doRequest();
                    } catch(err) {
                        try {
                            var rc = document.getElementById('result-content');
                            if (rc) rc.innerHTML = '请求异常：' + escapeHtml(err && err.message ? err.message : String(err));
                        } catch(_) {}
                        try {
                            sendRequestBtn.disabled = false;
                            sendRequestBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i> 发送请求';
                        } catch(_) {}
                    }
                });
            }
        } catch(e) { console.warn('send-request 初始化失败:', e); }

        function handleProxyResponse(status, headers, body, container, isBinary) {
            try {
                if (!container) return;
                var contentType = ((headers && (headers['Content-Type'] || headers['content-type'])) || '').toLowerCase();
                if (contentType.indexOf('image/') === 0) {
                    try {
                        var raw = isBinary ? atob(body) : new TextEncoder().encode(body);
                        var bytes = new Uint8Array(raw.length);
                        for (var i = 0; i < raw.length; i++) bytes[i] = raw.charCodeAt(i);
                        var blob = new Blob([bytes], { type: contentType });
                        var imgUrl = URL.createObjectURL(blob);
                        var img = new Image();
                        img.onload = function() {
                            try { container.innerHTML = ''; container.appendChild(img); } catch(_) {}
                        };
                        img.onerror = function() { try { container.textContent = '图片加载失败'; } catch(_) {} };
                        img.src = imgUrl;
                        img.style.maxWidth = '100%';
                        img.style.maxHeight = '500px';
                        img.style.border = '1px solid #ddd';
                        img.style.display = 'block';
                        img.style.margin = '0 auto';
                    } catch(e) { try { container.textContent = '图片处理失败：' + (e.message||''); } catch(_) {} }
                } else if (contentType.indexOf('video/') === 0) {
                    try {
                        var raw2 = isBinary ? atob(body) : new TextEncoder().encode(body);
                        var bytes2 = new Uint8Array(raw2.length);
                        for (var j = 0; j < raw2.length; j++) bytes2[j] = raw2.charCodeAt(j);
                        var blob2 = new Blob([bytes2], { type: contentType });
                        var videoUrl = URL.createObjectURL(blob2);
                        container.innerHTML = '<video controls src="' + videoUrl + '" style="max-width:100%;max-height:500px"></video>';
                    } catch(e) { try { container.textContent = '视频处理失败'; } catch(_) {} }
                } else if (contentType.indexOf('audio/') === 0) {
                    try {
                        var raw3 = isBinary ? atob(body) : new TextEncoder().encode(body);
                        var bytes3 = new Uint8Array(raw3.length);
                        for (var k = 0; k < raw3.length; k++) bytes3[k] = raw3.charCodeAt(k);
                        var blob3 = new Blob([bytes3], { type: contentType });
                        var audioUrl = URL.createObjectURL(blob3);
                        container.innerHTML = '<audio controls src="' + audioUrl + '"></audio>';
                    } catch(e) { try { container.textContent = '音频处理失败'; } catch(_) {} }
                } else {
                    try {
                        var json = JSON.parse(body);
                        container.textContent = JSON.stringify(json, null, 2);
                    } catch(e) {
                        container.textContent = body;
                    }
                }
            } catch(e) {
                try { container.textContent = '响应处理失败：' + (e.message || ''); } catch(_) {}
            }
        }
        window.__detailHandleProxyResponse = handleProxyResponse;

        try {
            var copyCodeBtns = document.querySelectorAll('.copy-code-btn');
            if (copyCodeBtns && copyCodeBtns.length) {
                copyCodeBtns.forEach(function(btn) {
                    btn.addEventListener('click', function(ev) {
                        try {
                            if (ev) { ev.preventDefault(); ev.stopPropagation(); }
                        } catch(_) {}
                        try {
                            var targetId = btn.getAttribute('data-target');
                            var codeBlock = targetId ? document.querySelector('#' + targetId + ' code') : null;
                            if (!codeBlock) {
                                try { alert('找不到代码块'); } catch(_) {}
                                return;
                            }
                            var code = codeBlock.innerText || codeBlock.textContent || '';
                            var originalHtml = btn.innerHTML;
                            doCopy(code, function() {
                                try {
                                    btn.innerHTML = '<i class="fas fa-check mr-1"></i>已复制';
                                    setTimeout(function() { try { btn.innerHTML = originalHtml; } catch(_) {} }, 2000);
                                } catch(_) {}
                            }, function() {
                                try {
                                    btn.innerHTML = '<i class="fas fa-times mr-1"></i>失败';
                                    setTimeout(function() { try { btn.innerHTML = originalHtml; } catch(_) {} }, 2000);
                                } catch(_) {}
                            });
                        } catch(e) { console.warn('copy-code 错误:', e); }
                    });
                });
            }
        } catch(e) { console.warn('copy-code-btn 初始化失败:', e); }

        try {
            var codeTabs = document.querySelectorAll('.code-tab');
            var codePanels = document.querySelectorAll('.code-block-panel');
            var codeTitle = document.getElementById('codeTitle');

            var langMap = {
                'example-curl': 'shell',
                'example-python': 'python',
                'example-php': 'php',
                'example-js': 'javascript',
                'example-java': 'java',
                'example-go': 'go',
                'example-csharp': 'cs',
                'example-shell': 'shell',
                'example-kotlin': 'kotlin',
                'example-text': null,
                'example-apikey-doc': null
            };

            function activateTab(targetId, tabBtn) {
                codePanels.forEach(function(p) { try { p.classList.add('hidden'); } catch(_) {} });
                var target = document.getElementById(targetId);
                if (target) {
                    try { target.classList.remove('hidden'); } catch(_) {}
                    try {
                        if (window.hljs) {
                            var lang = langMap[targetId];
                            if (lang && window.__loadHLJSLang) {
                                window.__loadHLJSLang(lang).then(function() {
                                    try {
                                        var el = target.querySelector('code');
                                        if (el && !el.dataset.hljsDone) {
                                            window.hljs.highlightElement(el);
                                            el.dataset.hljsDone = '1';
                                        }
                                    } catch(_) {}
                                });
                            } else {
                                var el = target.querySelector('code');
                                if (el && !el.dataset.hljsDone) {
                                    window.hljs.highlightElement(el);
                                    el.dataset.hljsDone = '1';
                                }
                            }
                        }
                    } catch(_) {}
                }
                codeTabs.forEach(function(t) { try { t.classList.remove('active'); } catch(_) {} });
                if (tabBtn) {
                    try { tabBtn.classList.add('active'); } catch(_) {}
                    if (codeTitle) codeTitle.textContent = tabBtn.textContent.trim() || '';
                }
            }

            codeTabs.forEach(function(tab) {
                tab.addEventListener('click', function(ev) {
                    try { if (ev) ev.preventDefault(); } catch(_) {}
                    var targetId = tab.getAttribute('data-target');
                    if (targetId) activateTab(targetId, tab);
                });
            });
            
            setTimeout(function() {
                try { activateTab('example-curl', document.querySelector('.code-tab.active')); } catch(_) {}
            }, 100);
        } catch(e) { console.warn('code tabs 初始化失败:', e); }
    })();
    </script>

