# 繁星API 管理系统

> 轻量、高效的 API 接口管理与展示系统，支持接口统计、友链管理、赞助系统、权限控制等功能。

## 文件结构

```
├── admin/                    # 后台管理目录
│   ├── function.php          # 后台核心函数（登录验证、密码处理等）
│   ├── index.php             # 后台首页（控制台统计面板）
│   ├── login.php             # 后台登录页
│   ├── password.php          # 修改密码页
│   ├── setting.php           # 网站设置（基本信息、公告、赞助等级配置）
│   ├── api_manage.php        # 接口管理列表
│   ├── api_edit.php          # 接口编辑（添加/修改接口）
│   ├── key_manage.php        # API Key 管理（审核/删除）
│   ├── user_manage.php       # 用户管理（封禁/解封/添加赞助金额）
│   ├── sponsor_manage.php    # 赞助展示管理
│   ├── sponsor_edit.php      # 赞助展示编辑
│   ├── feedback_manage.php   # 问题反馈管理
│   ├── black.php             # IP 黑名单管理
│   └── ...
├── user/                     # 用户中心目录
│   ├── header.php            # 用户中心导航（侧边栏+手机端下拉）
│   ├── index.php             # 用户中心首页（个人信息、调用统计）
│   ├── login.php             # 用户登录
│   ├── register.php          # 用户注册（含验证码）
│   ├── forgot_password.php   # 忘记密码
│   ├── apply_key.php         # 申请 API Key
│   ├── feedback.php          # 提交问题反馈
│   ├── sponsor.php           # 赞助中心（VIP信息、等级、记录）
│   └── ...
├── action/                   # 前台操作处理
│   ├── feedback_submit.php   # 反馈提交处理
│   └── link_apply.php        # 友链申请处理
├── Cache/                    # 配置缓存目录
│   └── config.json           # 网站配置
├── function.php              # 前台核心函数（API统计、缓存、赞助检测、IP锁等）
├── functions.php             # 辅助函数库（验证、加密、工具等）
├── config.php                # 数据库连接配置
├── index.php                 # 前台首页（接口列表）
├── detail.php                # 接口详情页（文档、调用示例、在线测试）
├── install.php               # 系统安装脚本
├── 403.html                  # 403 错误页
├── 502.html                  # 502 错误页
├── 404.html                  # 404 错误页
├── captcha.php               # 验证码生成
├── api_tester/               # 在线接口测试工具
│   ├── index.php             # 测试界面
│   └── api.php               # 请求代理（绕过跨域）
└── README.md                 # 本文档
```

## 快速开始

### 环境要求

- PHP 7.3+（推荐 7.4 / 8.0）
- MySQL 5.5+ / MariaDB
- PHP 扩展：mysqli、json、curl、gd（验证码）

### 安装步骤

1. 上传代码到服务器，确保 `Cache/` 目录可写
2. 访问 `install.php`，按提示完成安装
   - 填写数据库连接信息（主机、库名、用户名、密码）
   - 管理员账号：admin / 默认密码：fanxing_123456
3. 安装完成后，**删除 install.php** 以保证安全
4. 访问 `admin/login.php` 登录后台

### 初始配置

- 登录后台 → 网站设置 → 修改站点名称、描述、公告
- **立即修改默认管理员密码**：后台 → 修改密码
- 后台 → 接口管理 → 添加你的第一个 API 接口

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

### 调用方式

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

## 界面设计

### 清晰玻璃（Clear Glass）

全站侧边栏统一采用「清晰玻璃」风格：不做背景模糊，背景内容清晰可见，玻璃感由以下光学层叠加而成。

```css
.sidebar {
    background: rgba(255, 255, 255, 0.38);   /* 极淡底色 */
    border-right: 1px solid rgba(255, 255, 255, 0.55);
    box-shadow:
        inset -2px 0 0 -0.5px rgba(255,255,255,0.92),   /* 右侧透镜亮边 */
        inset 0 3px 0 -1px rgba(255,255,255,0.95),      /* 顶部镜面高光 */
        inset 0 -28px 40px -30px rgba(255,255,255,0.70),/* 底部内部辉光 */
        0 10px 40px -18px rgba(15,23,42,0.22);          /* 浮起投影 */
}
```

三层结构：

| 层 | 实现 |
|---|---|
| 折射层 `::before` | 左上大光斑 + 右上次级光斑 + 青蓝紫散色 |
| 镜面层 `::after` | 顶部强高光 + 左上斜向反光 + 右侧透镜亮边 |
| 噪点层 | SVG `feTurbulence` 材质纹理 |

**关键点**：`backdrop-filter` 的作用是模糊「背后已有的内容」。如果背景是纯色，模糊后还是纯色，玻璃完全看不出来。因此 `body` 必须铺彩色光斑：

```css
body {
    background-image:
        radial-gradient(circle at 8% 6%,   rgba(99,102,241,0.20) 0, transparent 46%),
        radial-gradient(circle at 92% 2%,  rgba(56,189,248,0.17) 0, transparent 42%),
        radial-gradient(circle at 96% 46%, rgba(168,85,247,0.14) 0, transparent 48%),
        radial-gradient(circle at 4% 78%,  rgba(34,211,238,0.13) 0, transparent 44%),
        radial-gradient(circle at 78% 96%, rgba(244,114,182,0.11) 0, transparent 42%);
    background-attachment: fixed;
}
```

### 设计令牌

PC 端与移动端共用一套变量，定义在 `if/else` 分支之外：

```css
:root {
    --radius-sm: 8px;  --radius: 12px;  --radius-lg: 16px;
    --elev-1: 0 1px 2px rgba(15,23,42,0.04), 0 1px 3px rgba(15,23,42,0.03);
    --elev-2: 0 2px 4px rgba(15,23,42,0.04), 0 4px 12px rgba(15,23,42,0.05);
    --elev-3: 0 4px 8px rgba(15,23,42,0.05), 0 12px 32px rgba(15,23,42,0.08);
    --line: rgba(226,232,240,0.9);
    --line-strong: rgba(203,213,225,0.9);
}
```

### 深色模式处理

系统固定为日间模式。**必须在 `<head>` 最前面声明**，否则手机深色模式下浏览器会先按深色渲染首帧，再切回浅色，造成闪烁：

```html
<html lang="zh-CN" style="color-scheme: light;">
<head>
    <meta charset="UTF-8">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#f8fafc">
```

同时 `:root` 里也要写 `color-scheme: light;`，并强制表单控件使用浅色：

```css
input, select, textarea, button { color-scheme: light; }
```

### 侧边栏动画

```css
#sidebar {
    transition: transform 0.42s cubic-bezier(0.22, 1, 0.36, 1),
                width 0.42s cubic-bezier(0.22, 1, 0.36, 1);
    overflow-y: auto;
    min-height: 0;          /* 关键：允许 flex 子项收缩，否则不滚动 */
}
#sidebar nav {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
}
```

**避免闪烁的要点**：

- 不要在动画期间关闭 `backdrop-filter`，否则侧边栏会从磨砂玻璃瞬间变成全透明
- 不要写 `transform: translateZ(0)` 或 `backface-visibility: hidden`，它们强制创建合成层，而 `backdrop-filter` 在合成层切换瞬间会重新采样背景
- 需要 GPU 加速时，由 JS 在动画期间临时加 `will-change`，结束后移除

## 技术栈

- 前端：原生 HTML/CSS/JS + Tailwind CSS
- 后端：PHP 7.3+ + MySQL
- 依赖：CURL、JSON、mysqli、gd 扩展

## 许可证

本项目仅供学习与内部使用，未经许可不得用于商业用途。

---

> 有问题反馈给站长
