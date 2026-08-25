# 繁星API管理系统

> 轻量、高效的 API 接口管理与展示系统，支持接口统计、友链管理、赞助系统、权限控制等功能。

## 功能特性

- **接口管理**：接口上架/下架、参数文档、多语言调用示例自动生成、在线测试
- **统一调用入口**：`api.php` 代理转发目标接口，自动记录调用次数与日志
- **四种权限控制**：公开 / 需要 API Key / 赞助专属 / 已下架
- **用户系统**：注册登录、邮箱验证码、找回密码、API Key 申请与审核
- **赞助系统**：四级赞助等级（铜/银/金/钻）、VIP 卡片、赞助专属接口
- **邮件通知**：SMTP 发信（注册验证码、找回密码、反馈回复通知）
- **安全防护**：IP 黑名单、登录失败锁定、XSS 过滤、密码哈希、调用频率限制
- **后台面板**：调用量统计图表、调用日志、操作日志、SEO 设置
- **其他**：友情链接申请与管理、问题反馈系统、自定义错误页面

## 文件结构

```
├── admin/                    # 后台管理目录
│   ├── api/                  # 后台 AJAX 处理
│   │   ├── api_action.php    # 接口增删改
│   │   ├── key_action.php    # 密钥审核/删除
│   │   ├── link_action.php   # 友链管理
│   │   └── feedback_action.php # 反馈回复/关闭
│   ├── function.php          # 后台核心函数（登录验证、密码处理等）
│   ├── header.php            # 后台公共头部（侧边栏布局）
│   ├── footer.php            # 后台公共尾部
│   ├── index.php             # 控制台统计面板
│   ├── login.php / logout.php / password.php
│   ├── setting.php           # 网站设置（基本信息/公告/邮件/保护/SEO/API限制/赞助等级）
│   ├── api_manage.php        # 接口管理列表
│   ├── api_edit.php          # 接口编辑（添加/修改）
│   ├── api_call_log.php      # 接口调用日志查询
│   ├── key_manage.php        # API Key 管理（审核/禁用/删除）
│   ├── user_manage.php       # 用户管理（封禁/解封/添加赞助金额）
│   ├── user_api_log.php      # 用户调用记录
│   ├── sponsor_manage.php    # 赞助展示管理
│   ├── sponsor_edit.php      # 赞助展示编辑
│   ├── link_manage.php / link_edit.php # 友链管理
│   ├── feedback_manage.php   # 问题反馈管理
│   ├── black.php / black_edit.php # IP 黑名单管理
│   └── logs.php              # 后台操作日志
├── user/                     # 用户中心目录
│   ├── header.php / footer.php # 用户中心公共头部/尾部
│   ├── login.php / register.php / logout.php
│   ├── forgot_password.php   # 忘记密码（邮箱验证码重置）
│   ├── index.php             # 用户中心首页（个人信息、调用统计）
│   ├── apply_key.php         # 申请 API Key
│   ├── profile.php           # 个人资料修改
│   ├── sponsor.php           # 赞助中心（VIP卡片、等级、记录）
│   ├── api_log.php           # 我的调用记录
│   └── feedback.php          # 我的反馈列表
├── action/                   # 前台表单处理
│   ├── feedback_submit.php   # 反馈提交处理
│   └── link_apply.php        # 友链申请处理
├── api_tester/               # 在线接口测试工具（无需登录）
├── Cache/                    # 配置缓存目录（需要可写权限）
├── document/                 # 提示页面模板（接口不存在等）
├── function.php              # 前台核心函数 + 数据库配置（部署时修改这里）
├── functions.php             # 辅助函数库（验证、加密、工具等）
├── config.php                # 站点配置读写（数据库优先，文件回退）
├── install.php               # 安装脚本（自动建表，安装后删除）
├── index.php                 # 前台首页（接口列表）
├── detail.php                # 接口详情页（文档、示例、在线测试）
├── api.php                   # 统一 API 调用入口（代理转发 + 计数统计）
├── stats.php                 # 调用统计公开页
├── api_stats_ajax.php        # 统计图表数据接口
├── links.php                 # 友情链接页
├── link_apply.php            # 友链申请页
├── contact.php               # 联系我们
├── feedback.php              # 问题反馈提交页
├── sponsor.php               # 赞助页（收款码展示）
├── captcha.php               # 图形验证码生成
├── 403.html / 404.html / 502.html # 自定义错误页面
├── .user.ini                 # PHP 安全加固配置（可选）
└── README.md                 # 本文档
```

## 快速开始

### 环境要求

- PHP 7.3
- MySQL 5.5+ / MariaDB
- PHP 扩展：mysqli、json、curl、gd（验证码）

### 安装步骤

1. 上传代码到服务器
2. **配置数据库**：编辑 `function.php`，找到顶部「数据库配置」区域，填写你的数据库信息：

   ```php
   define('DB_HOST', '127.0.0.1');   // 数据库地址
   define('DB_NAME', 'api');         // 数据库名
   define('DB_USER', 'your_user');   // 数据库用户名
   define('DB_PASS', 'your_pass');   // 数据库密码
   ```

3. 确保 `Cache/` 目录可写
4. 访问 `install.php` 完成安装（自动建表）
   - 管理员账号：admin / 默认密码：fanxing_123456
5. 安装完成后，**删除 install.php** 以保证安全
6. 访问 `admin/login.php` 登录后台

### 初始配置

- 登录后台 → 网站设置 → 修改站点名称、描述、公告
- **立即修改默认管理员密码**：后台 → 修改密码
- 后台 → 接口管理 → 添加你的第一个 API 接口

### 邮件功能配置（可选）

注册邮箱验证码、找回密码、反馈通知依赖 SMTP 发信。配置路径：**后台 → 网站设置 → 邮件设置**：

| 配置项 | 说明 | 示例 |
|--------|------|------|
| SMTP 服务器 | 邮箱服务商的 SMTP 地址 | smtp.qq.com |
| SMTP 端口 | 一般为 465（SSL）或 587（TLS） | 465 |
| SMTP 账号 | 发件邮箱地址 | your_email@qq.com |
| SMTP 授权码 | 不是邮箱登录密码，在邮箱设置中开启 SMTP 服务后获取 | - |
| 发件人地址 | 与 SMTP 账号一致即可 | your_email@qq.com |
| 发件人名称 | 邮件显示的发件人名 | 繁星API |

> 以 QQ 邮箱为例：登录邮箱 → 设置 → 账户 → 开启 SMTP 服务 → 生成授权码。

### Nginx 错误页配置（推荐）

项目自带 `403.html` / `404.html` / `502.html` 自定义错误页面，Nginx 可参考如下配置接入：

```nginx
error_page 403 /403.html;
error_page 404 /404.html;
error_page 502 503 /502.html;
```

## 核心功能

### API 接口管理

- 支持添加接口名称、地址、请求方式（GET/POST/PUT/DELETE）、返回格式
- 支持参数说明（JSON 格式）、返回码说明
- 前台自动展示所有启用的接口，支持搜索
- 接口详情页自动生成多语言调用示例（PHP、Python、JavaScript、cURL、Java、Go、Kotlin）
- 在线接口测试功能
- 调用统计自动累加，支持按天查询

### 用户系统

- 用户注册/登录（QQ号、昵称、密码）
- 邮箱注册/找回密码
- API Key 申请与管理（管理员审核机制）
- 个人信息修改、头像设置
- 用户封禁/解封

### 赞助系统

- 后台为用户添加赞助金额（自动累加）
- 四级赞助等级：铜牌 / 银牌 / 金牌 / 钻石（后台自定义金额门槛）
- 赞助中心页面（VIP卡片、等级徽章、赞助记录、赞助专属接口列表）
- VIP卡片颜色随等级变化（铜橙、银灰、金渐变、钻紫）
- 赞助用户的反馈在后台自动优先排序，显示金色皇冠标签
- 接口支持设置"赞助专属"权限（需apikey + 最低赞助金额）

### 安全防护

- 管理员登录失败次数限制（10次/15分钟自动锁定IP）
- IP 黑名单（支持设置过期时间）
- XSS 过滤
- 密码哈希存储
- API Key 调用频率限制

---

## 赞助系统 & API Key 调用说明

### 接口权限状态

系统中每个 API 接口有 4 种状态（`status` 字段）：

| 状态值 | 说明 | 调用条件 |
|--------|------|----------|
| 0 | 已下架 | 不可调用，前台显示为灰色 |
| 1 | 公开接口 | 无需任何参数，所有人可直接调用 |
| 2 | 需要 API Key | 必须在 URL 中携带有效的 `apikey` 参数 |
| 3 | 赞助专属 | 需要 `apikey` + 用户累计赞助金额 >= 接口设置的最低赞助金额 |

### API Key 获取流程

1. 在前台注册账号并登录（QQ号 + 昵称 + 密码）
2. 进入 用户中心 → API 密钥 → 申请 API Key
3. 管理员在后台（密钥管理）审核通过
4. 获得 32 位 apikey 字符串
5. 在接口调用时通过 URL 参数 `apikey=你的key` 传入

### 统一调用入口（推荐）

除了直接请求接口原始地址，系统还提供统一调用入口 `api.php`，由本系统代理转发请求到目标接口，并自动完成权限校验与调用统计：

```
https://your-domain.com/api.php?api_id=接口ID&其他参数&apikey=xxx
```

```bash
# 示例：调用 ID 为 1 的接口，携带参数和 apikey
curl -X GET "https://your-domain.com/api.php?api_id=1&name=张三&apikey=你的32位apikey"
```

- `api_id`：接口的数字 ID（后台 → 接口管理 中查看）
- 其余参数会原样转发给目标接口；支持 GET / POST
- 自动记录调用次数与调用日志，无需目标接口做任何改动

> 直接请求接口原始地址的方式同样可用，见下方「调用方式」。

### 调用方式
```
require "../../function.php";
addCount(api序号);
```
#### 公开接口（status=1）

无需任何参数，直接请求接口地址：

```bash
# 无参数
curl -X GET "https://your-domain.com/api/xxx"

# 有参数
curl -X GET "https://your-domain.com/api/xxx?name=value&age=18"
```

#### 需要 API Key 的接口（status=2）

在 URL 中添加 `apikey` 参数：

```bash
# 无参数 + apikey
curl -X GET "https://your-domain.com/api/xxx?apikey=你的32位apikey"

# 有参数 + apikey
curl -X GET "https://your-domain.com/api/xxx?name=value&apikey=你的32位apikey"
```

#### 赞助专属接口（status=3）

同样使用 `apikey` 参数，系统自动检测用户赞助金额是否达到接口要求：

```bash
curl -X GET "https://your-domain.com/api/xxx?apikey=你的32位apikey"
```

### 错误返回格式

当权限校验失败时，系统返回统一的 JSON 错误信息：

```json
// 接口不存在
{"code": -1, "msg": "接口不存在"}

// 需要 apikey（status=2 接口未传 apikey）
{"code": -2, "msg": "接口需要apikey才能调用，有需要请联系站长QQ: xxx"}

// 赞助专属接口 - 未传 apikey（status=3）
{"code": -3, "msg": "此接口为赞助专属，需要apikey才能调用"}

// 赞助专属接口 - 用户不是赞助者
{"code": -3, "msg": "此接口为赞助专属，您还不是赞助者"}

// 赞助专属接口 - 赞助金额不足
{"code": -3, "msg": "此接口最低赞助金额为 ¥50，您当前赞助金额为 ¥10"}
```

### 赞助金额检测流程

```
用户请求 → 携带 apikey → 系统接收
    ↓
从 api_key 表查到对应用户的 QQ 和 user_id
    ↓
从 user 表读取 sponsor_amount（累计赞助金额）
    ↓
如果 user 表金额为 0，从 sponsor 表 SUM 汇总（兼容老数据）
    ↓
比较 sponsor_amount >= sponsor_min_amount（接口设置的最低金额）
    ↓
达标 → 放行调用    未达标 → 返回错误 JSON
```

---

## 各语言调用代码示例

> 以下示例假设接口地址为 `https://your-domain.com/api/demo`，apikey 为 `abcdef1234567890abcdef1234567890`

### PHP

```php
<?php
// ========== 公开接口 ==========
$url = "https://your-domain.com/api/demo";
$result = file_get_contents($url);
$data = json_decode($result, true);
print_r($data);

// ========== 需要 API Key 的接口 ==========
$apikey = "abcdef1234567890abcdef1234567890";
$url = "https://your-domain.com/api/demo?apikey=" . $apikey;
$result = file_get_contents($url);
$data = json_decode($result, true);

// 带参数 + API Key
$params = [
    'name' => '张三',
    'type' => 'json'
];
$url = "https://your-domain.com/api/demo?" . http_build_query($params) . "&apikey=" . $apikey;
$result = file_get_contents($url);
$data = json_decode($result, true);

// ========== 赞助专属接口 ==========
// 用法完全相同，系统自动检测赞助金额
$url = "https://your-domain.com/api/demo?apikey=" . $apikey;
$result = file_get_contents($url);
$data = json_decode($result, true);

// ========== POST 请求 ==========
$url = "https://your-domain.com/api/demo?apikey=" . $apikey;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['name' => '张三']));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$result = curl_exec($ch);
curl_close($ch);
$data = json_decode($result, true);

// ========== 错误处理 ==========
if (isset($data['code']) && $data['code'] < 0) {
    echo "调用失败：" . $data['msg'];
} else {
    echo "调用成功！";
    print_r($data);
}
```

### Python

```python
import requests

APIKEY = "abcdef1234567890abcdef1234567890"
BASE_URL = "https://your-domain.com/api/demo"

# ========== 公开接口 ==========
response = requests.get(BASE_URL)
print(response.json())

# ========== 需要 API Key 的接口 ==========
response = requests.get(BASE_URL, params={"apikey": APIKEY})
print(response.json())

# 带参数 + API Key
response = requests.get(BASE_URL, params={
    "apikey": APIKEY,
    "name": "张三",
    "type": "json"
})
print(response.json())

# ========== POST 请求 + API Key ==========
response = requests.post(BASE_URL + "?apikey=" + APIKEY, json={
    "name": "张三",
    "type": "json"
})
print(response.json())

# ========== 错误处理 ==========
data = response.json()
if data.get("code", 0) < 0:
    print(f"调用失败：{data['msg']}")
else:
    print("调用成功！")
    print(data)
```

### JavaScript (Fetch)

```javascript
const APIKEY = "abcdef1234567890abcdef1234567890";
const BASE_URL = "https://your-domain.com/api/demo";

// ========== 公开接口 ==========
fetch(BASE_URL)
  .then(res => res.json())
  .then(data => console.log(data))
  .catch(err => console.error("请求失败：", err));

// ========== 需要 API Key 的接口 ==========
const url = new URL(BASE_URL);
url.searchParams.append("apikey", APIKEY);

fetch(url)
  .then(res => res.json())
  .then(data => {
    if (data.code < 0) {
      console.error("调用失败：" + data.msg);
    } else {
      console.log("调用成功！", data);
    }
  });

// ========== POST 请求 + API Key ==========
fetch(BASE_URL + "?apikey=" + APIKEY, {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({ name: "张三", type: "json" })
})
  .then(res => res.json())
  .then(data => console.log(data));
```

### cURL

```bash
# ========== 公开接口 ==========
curl -X GET "https://your-domain.com/api/demo"

# ========== 需要 API Key ==========
curl -X GET "https://your-domain.com/api/demo?apikey=abcdef1234567890abcdef1234567890"

# ========== 带参数 + API Key ==========
curl -X GET "https://your-domain.com/api/demo?name=张三&type=json&apikey=abcdef1234567890abcdef1234567890"

# ========== POST 请求 + API Key ==========
curl -X POST "https://your-domain.com/api/demo?apikey=abcdef1234567890abcdef1234567890" \
  -H "Content-Type: application/json" \
  -d '{"name": "张三", "type": "json"}'
```

### Java

```java
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

public class ApiDemo {
    public static void main(String[] args) throws Exception {
        HttpClient client = HttpClient.newHttpClient();
        String apikey = "abcdef1234567890abcdef1234567890";
        String baseUrl = "https://your-domain.com/api/demo";

        // 公开接口
        HttpRequest request = HttpRequest.newBuilder()
                .uri(URI.create(baseUrl))
                .GET()
                .build();

        // 需要 API Key
        HttpRequest requestWithKey = HttpRequest.newBuilder()
                .uri(URI.create(baseUrl + "?apikey=" + apikey))
                .GET()
                .build();

        HttpResponse<String> response = client.send(requestWithKey, HttpResponse.BodyHandlers.ofString());
        System.out.println(response.body());
    }
}
```

### Go

```go
package main

import (
    "encoding/json"
    "fmt"
    "io"
    "net/http"
)

const APIKEY = "abcdef1234567890abcdef1234567890"
const BASE_URL = "https://your-domain.com/api/demo"

func main() {
    // 公开接口
    resp, _ := http.Get(BASE_URL)
    defer resp.Body.Close()
    body, _ := io.ReadAll(resp.Body)
    fmt.Println(string(body))

    // 需要 API Key
    resp2, _ := http.Get(BASE_URL + "?apikey=" + APIKEY)
    defer resp2.Body.Close()
    body2, _ := io.ReadAll(resp2.Body)

    var data map[string]interface{}
    json.Unmarshal(body2, &data)
    if code, ok := data["code"].(float64); ok && code < 0 {
        fmt.Printf("调用失败：%s\n", data["msg"])
    } else {
        fmt.Println("调用成功！", string(body2))
    }
}
```

### Kotlin

```kotlin
import okhttp3.OkHttpClient
import okhttp3.Request

fun main() {
    val client = OkHttpClient()
    val apikey = "abcdef1234567890abcdef1234567890"
    val baseUrl = "https://your-domain.com/api/demo"

    // 公开接口
    val request = Request.Builder()
        .url(baseUrl)
        .get()
        .build()

    // 需要 API Key
    val requestWithKey = Request.Builder()
        .url("$baseUrl?apikey=$apikey")
        .get()
        .build()

    client.newCall(requestWithKey).execute().use { response ->
        println(response.body?.string())
    }
}
```

---

## 后台管理说明

### 接口权限设置

1. 后台 → 接口管理 → 编辑接口
2. 设置 **状态**（公开 / 需要API Key / 赞助专属 / 已下架）
3. 赞助专属接口需设置 **最低赞助金额**（0 表示任意赞助金额均可调用）

### 赞助等级配置

后台 → 网站设置 → 赞助等级设置：

| 等级 | 默认金额门槛 | 说明 |
|------|-------------|------|
| 铜牌赞助 | ¥0.01 | 最低等级 |
| 银牌赞助 | ¥10 | 中级 |
| 金牌赞助 | ¥50 | 高级 |
| 钻石赞助 | ¥100 | 最高级 |

金额门槛可在后台自定义修改。关闭"赞助等级开关"后，等级徽章和相关说明会隐藏，但不影响接口权限判断。

### 用户管理

- **添加赞助金额**：后台 → 用户管理 → 找到用户 → 输入金额 → 确认（自动累加到现有金额）
- **API Key 审核**：后台 → 密钥管理 → 查看待审核 → 通过/拒绝
- **封禁用户**：后台 → 用户管理 → 封禁（同时禁用其所有 API Key）

### 反馈管理

- 所有用户反馈按状态排序：待处理 → 已完成 → 已关闭/已撤回
- 赞助用户的反馈**自动排在最前面**，并显示金色皇冠标签
- 管理员回复后状态自动变为"已完成"

---

## 数据库表说明

安装脚本会自动创建以下数据表：

| 表名 | 说明 |
|------|------|
| `admin` | 管理员账号 |
| `user` | 用户（含累计赞助金额 sponsor_amount） |
| `api_list` | API 接口列表（含权限状态、最低赞助金额） |
| `api_count` | 接口调用次数统计 |
| `api_call_log` | 接口调用明细日志 |
| `api_cache` | 接口缓存 |
| `api_key` | API Key（32 位，关联用户） |
| `sponsor` | 赞助记录 |
| `sponsor_levels` | 赞助等级配置（名称/金额门槛/颜色/图标） |
| `friend_links` | 友情链接 |
| `feedback` / `feedback_reply` | 问题反馈及回复 |
| `mail_config` | 邮件配置备份 |
| `ip_lock` | 登录失败 IP 临时锁定 |
| `ip_blacklist` | IP 黑名单（支持过期时间） |
| `site_config` | 网站配置键值对 |

## 安全建议

1. 安装完成后，**务必删除 install.php**
2. **立即修改默认管理员密码**，使用强密码
3. 定期清理 `ip_lock` 与 `ip_blacklist` 表，避免误锁
4. 建议开启 **HTTPS**，保护登录与数据传输安全
5. 限制后台目录访问权限，仅允许可信 IP 访问
6. 不要将 apikey 泄露给他人，如泄露请及时在用户中心删除重新申请

## 常见问题

### 1. 登录后无限重定向（302 循环）

- 检查 admin/login.php 中 SQL 表名是否为 `admin`（而非 admin_user）
- 确保 `session_start()` 在页面最顶部，且未被重复调用
- 清空浏览器缓存与 Cookie，重新登录

### 2. 页面空白 / 500 错误

- 检查 function.php 与 functions.php 加载路径是否正确
- 开启 PHP 错误显示：`error_reporting(E_ALL); ini_set('display_errors', 1);`
- 确认数据库连接信息正确，且表结构完整

### 3. IP 被锁定

- 登录数据库执行：`DELETE FROM ip_lock WHERE ip = '你的IP'`
- 或执行：`DELETE FROM ip_blacklist WHERE ip = '你的IP'` 解除黑名单

### 4. API 调用返回 code: -2

- 接口需要 apikey，请确认已获取有效 apikey 并正确传入
- 检查 apikey 是否已被管理员禁用

### 5. API 调用返回 code: -3

- 接口为赞助专属，请确认已赞助且金额达标
- 检查赞助金额是否已累加到 user 表

## 技术栈

- 前端：原生 HTML/CSS/JS + Tailwind CSS
- 后端：PHP 7.3+ + MySQL
- 依赖：CURL、JSON、mysqli、gd 扩展

## 许可证

本项目仅供学习与内部使用，未经许可不得用于商业用途。