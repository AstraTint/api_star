# 繁星API 管理系统

一套完整的 API 接口管理与分发系统。包含前台展示、后台管理、用户中心三大模块，支持接口权限控制、调用统计、API Key 审核、赞助体系、工单反馈等功能。

---

## 目录

- [功能概览](#功能概览)
- [环境要求](#环境要求)
- [安装部署](#安装部署)
- [目录结构](#目录结构)
- [接口权限体系](#接口权限体系)
- [后台管理](#后台管理)
- [用户中心](#用户中心)
- [配置文件](#配置文件)
- [安全机制](#安全机制)
- [常见问题](#常见问题)
- [技术栈](#技术栈)

---

## 功能概览

### 前台

| 功能 | 说明 |
|---|---|
| 接口列表 | 展示所有启用的接口，支持关键词搜索、分类筛选 |
| 接口详情 | 参数说明、返回码说明、多语言调用示例（PHP / Python / JS / cURL / Java / Go / Kotlin） |
| 在线测试 | 内置请求工具，支持自定义请求头、URL 参数、请求体 |
| 调用统计 | 今日 / 本月 / 累计调用量，7 日趋势图 |
| 友情链接 | 友链展示与申请 |
| 赞助展示 | 赞助者列表与金额展示 |
| 问题反馈 | 提交反馈，查看处理进度 |
| 联系作者 | 邮箱、QQ、交流群，一键复制 |

### 后台

| 模块 | 功能 |
|---|---|
| 控制台 | 接口数、调用量、用户数、待处理反馈等概览 |
| 接口管理 | 增删改查，设置权限状态、参数说明、返回码 |
| API Key | 审核申请、启用/禁用、删除审核 |
| 用户管理 | 查看用户、封禁/解封、调整赞助金额 |
| 赞助管理 | 赞助等级配置、赞助记录 |
| 友链管理 | 友链审核与编辑 |
| 反馈管理 | 反馈列表、回复处理 |
| 工单管理 | 工单列表、消息回复 |
| IP 黑名单 | 手动拉黑、自动拉黑记录 |
| 调用记录 | 全站接口调用日志，支持按接口/用户/IP 筛选 |
| 操作日志 | 管理员操作审计 |
| 登录动态 | 前台用户登录记录（IP、设备、浏览器、成功/失败） |
| 系统设置 | 站点信息、SEO、公告、支付二维码、SMTP、限流参数、反爬虫 |

### 用户中心

| 功能 | 说明 |
|---|---|
| 个人主页 | 账号信息、密钥统计、赞助状态、可用接口 |
| API 密钥 | 申请、查看、复制、申请删除 |
| 调用记录 | 个人调用历史，IP 分布统计 |
| 修改资料 | 头像、昵称、密码 |
| 问题反馈 | 提交反馈、查看回复 |
| 工单 | 创建工单、消息往来 |
| 赞助中心 | 赞助等级、金额、记录 |

---

## 环境要求

| 项目 | 要求 |
|---|---|
| PHP | 7.3 及以上（推荐 7.4 / 8.0） |
| MySQL | 5.5 及以上 / MariaDB 10.2+ |
| Web 服务器 | Nginx / Apache |
| PHP 扩展 | mysqli、json、curl、gd、mbstring、openssl |

### 推荐 PHP 配置

```ini
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300
date.timezone = Asia/Shanghai
```

---

## 安装部署

### 步骤

1. **上传文件**

   将全部文件上传到网站根目录，确保 `Cache/` 目录存在。

2. **设置权限**

   ```bash
   chmod -R 755 /path/to/site
   chown -R www:www /path/to/site
   ```

3. **运行安装**

   浏览器访问 `http://你的域名/install.php`，填写：
   - 数据库主机、库名、用户名、密码
   - 管理员账号（默认 `admin`）
   - 管理员密码（默认 `fanxing_123456`）

4. **完成安装**

   安装脚本会自动创建数据表并写入默认配置。

5. **删除安装文件**

   ```bash
   rm install.php
   ```

6. **登录后台**

   访问 `http://你的域名/admin/login.php`

### 默认账号

```
管理员账号：admin
默认密码：fanxing_123456
```

> 首次登录后请立即修改密码。

### 安装后必做

| 项目 | 位置 | 说明 |
|---|---|---|
| 删除安装文件 | 根目录 | 删除 `install.php`，否则他人可重装 |
| 修改管理员密码 | 后台 → 修改密码 | 默认密码是公开的 |
| 配置 SMTP | 后台 → 系统设置 → 邮箱配置 | 不配则注册验证码、找回密码无法发送 |
| 修改站点信息 | 后台 → 系统设置 | 站点名称、描述、公告、联系方式 |
| 配置伪静态 | Web 服务器 | 见下方 Nginx 配置 |

### Nginx 参考配置

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /www/wwwroot/your-site;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/tmp/php-cgi-74.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # 禁止访问敏感目录
    location ~ ^/(Cache|cache|inc|action)/ {
        deny all;
    }

    # 禁止访问配置和日志
    location ~ \.(json|log|md|sql)$ {
        deny all;
    }

    error_page 403 /403.html;
    error_page 404 /404.html;
    error_page 502 /502.html;
}
```

---

## 目录结构

```
├── admin/                        后台管理
│   ├── header.php                导航框架（侧边栏 + 顶栏 + 用户菜单）
│   ├── footer.php                页脚
│   ├── function.php              后台核心函数（登录校验、权限、分页）
│   ├── index.php                 控制台
│   ├── login.php                 登录
│   ├── logout.php                退出
│   ├── password.php              修改密码
│   ├── setting.php               系统设置
│   ├── api_manage.php            接口列表
│   ├── api_edit.php              接口编辑
│   ├── api_call_log.php          接口调用记录
│   ├── key_manage.php            API Key 审核
│   ├── user_manage.php           用户管理
│   ├── user_api_log.php          指定用户的调用记录
│   ├── sponsor_manage.php        赞助管理
│   ├── sponsor_edit.php          赞助编辑
│   ├── link_manage.php           友链管理
│   ├── link_edit.php             友链编辑
│   ├── feedback_manage.php       反馈管理
│   ├── ticket_manage.php         工单管理
│   ├── black.php                 IP 黑名单
│   ├── black_edit.php            黑名单编辑
│   ├── logs.php                  操作日志
│   ├── login_activity.php        登录动态
│   └── api/                      AJAX 接口
│       ├── api_action.php        接口操作
│       ├── key_action.php        密钥操作
│       ├── link_action.php       友链操作
│       ├── feedback_action.php   反馈操作
│       └── check_file.php        文件检查
│
├── user/                         用户中心
│   ├── header.php                导航框架（PC 侧边栏 + 移动端侧边栏）
│   ├── footer.php                页脚
│   ├── index.php                 个人主页
│   ├── login.php                 登录
│   ├── register.php              注册（邮箱验证码）
│   ├── forgot_password.php       找回密码
│   ├── logout.php                退出
│   ├── profile.php               修改资料 / 密码
│   ├── apply_key.php             申请 API Key
│   ├── api_log.php               调用记录
│   ├── feedback.php              问题反馈
│   ├── ticket.php                工单
│   └── sponsor.php               赞助中心
│
├── api_tester/                   在线接口测试
│   ├── index.php                 测试界面
│   └── api.php                   请求代理（服务端转发，绕过 CORS）
│
├── action/                       前台表单处理
│   ├── feedback_submit.php       反馈提交
│   └── link_apply.php            友链申请
│
├── inc/                          辅助模块
│   ├── rate_limit.php            接口限流
│   └── oplog.php                 操作日志记录
│
├── Cache/                        缓存目录（需可写）
│   └── config.example.json       配置示例
│
├── document/                     文档
│
├── function.php                  前台核心函数
├── functions.php                 通用工具函数
├── config.php                    配置读写
├── index.php                     前台首页
├── detail.php                    接口详情
├── contact.php                   联系作者
├── feedback.php                  反馈提交页
├── captcha.php                   验证码生成
├── install.php                   安装脚本
├── 403.html / 404.html / 502.html  错误页
└── README.md
```

---

## 接口权限体系

### 三种状态

| status | 含义 | 调用方式 |
|---|---|---|
| 1 | 公开接口 | 直接调用 |
| 2 | 需要 API Key | URL 加 `?apikey=xxx` |
| 3 | 赞助专属 | 需赞助且金额达标 |

### 调用示例

```bash
# 公开接口
curl "https://your-domain.com/API/xxx/"

# 带参数
curl "https://your-domain.com/API/xxx/?folder=xxx"

# 需要 API Key
curl "https://your-domain.com/API/xxx/?apikey=YOUR_KEY"

# POST + API Key
curl -X POST "https://your-domain.com/API/xxx/?apikey=YOUR_KEY" \
     -d "key=value"
```

### 错误返回

```json
{"code": -1, "msg": "接口不存在"}
{"code": -2, "msg": "接口需要apikey才能调用"}
{"code": -3, "msg": "接口为赞助专属"}
```

### API Key 获取流程

1. 注册账号并登录
2. 用户中心 → API 密钥 → 申请
3. 填写申请理由，提交
4. 管理员审核通过
5. 在调用时带上 `apikey` 参数

---

## 后台管理

### 登录保护

- 登录失败 5 次锁定 IP 15 分钟
- 登录记录写入操作日志
- Session 校验 + 登录态检查

### 接口管理

支持字段：

| 字段 | 说明 |
|---|---|
| 名称 | 接口显示名称 |
| 地址 | 实际接口 URL |
| 请求方式 | GET / POST / PUT / DELETE |
| 返回类型 | Content-Type |
| 参数说明 | JSON 格式，前台渲染成表格 |
| 返回码说明 | JSON 格式 |
| 权限状态 | 1 公开 / 2 需 Key / 3 赞助专属 |
| 简介 | 接口描述 |

### 系统设置

分七个区块：

1. **基本信息** — 站点名称、描述、关键词、ICP、版权
2. **联系方式** — QQ、群号、邮箱、在线时间
3. **公告** — 首页公告
4. **支付二维码** — 微信、QQ、支付宝
5. **API 设置** — 是否强制 Key、免费次数、限流参数
6. **SEO** — robots、OG 标签、自定义 head
7. **反爬虫** — 开关、频率、日限额、白名单

---

## 用户中心

### 注册流程

1. 填写邮箱 → 发送验证码
2. 填写验证码、QQ、密码
3. 注册成功，自动登录

### 找回密码

1. 填写注册邮箱 → 发送验证码
2. 验证码校验通过
3. 设置新密码

### 界面

- **PC 端**：左侧固定侧边栏 + 顶栏用户菜单
- **移动端**：汉堡菜单 + 抽屉式侧边栏

---

## 配置文件

### `config.php`

配置读写封装：

```php
getConfig()                          // 读取全部配置
saveConfig(['site_name' => 'xxx'])   // 保存指定项
getConfigItem('site_name', '默认值')  // 读取单项
```

### `function.php`

前台核心函数，开头是数据库配置：

```php
define('DB_HOST', '127.0.0.1');   // 数据库主机
define('DB_NAME', 'api_site');    // 数据库名
define('DB_USER', 'api_site');    // 数据库用户名
define('DB_PASS', '');            // 数据库密码 ← 安装时填写
define('DB_CHARSET', 'utf8mb4');  // 字符集
```

> 安装脚本会自动写入这些值，也可手动修改。

### 邮箱配置

后台 → 系统设置 → 邮箱配置，需要填写：

| 项目 | 说明 |
|---|---|
| SMTP 服务器 | 如 `smtp.qq.com` |
| 端口 | SSL 用 465 |
| 发件邮箱 | 你的邮箱地址 |
| SMTP 授权码 | 不是登录密码 |
| 发件人名称 | 显示在邮件里 |

> QQ 邮箱需在「设置 → 账户」开启 SMTP 服务并获取授权码。

---

## 安全机制

### 登录保护

| 机制 | 说明 |
|---|---|
| IP 锁定 | 连续失败 5 次，锁定 15 分钟 |
| IP 黑名单 | 手动拉黑 + 自动拉黑 |
| Session 校验 | 登录态检查 |
| 验证码 | 图形验证码（gd 生成） |

### 输入过滤

- 所有输出使用 `htmlspecialchars()` 转义
- SQL 全部使用预处理语句（`mysqli_prepare`）
- URL 参数白名单校验

### 配置保存保护

后台系统设置的表单处理做了字段级保护：只更新本次请求真的提交了的字段。这样即使只提交部分字段（如只改站点名），也不会把 SMTP 密码等其他配置清空。

### 部署建议

- 删除 `install.php`
- `Cache/`、`inc/`、`action/` 目录在 nginx 中禁止直接访问
- 禁止访问 `.json`、`.log`、`.md`、`.sql` 文件
- 生产环境关闭 `display_errors`
- 定期备份数据库

---

## 常见问题

### 登录后无限重定向

- 检查 `admin/login.php` 中表名是否为 `admin`
- 确保 `session_start()` 在页面最顶部且未重复调用
- 清空浏览器 Cookie 后重试

### 页面空白 / 500

- 检查 `function.php` 与 `functions.php` 路径
- 临时开启错误显示：`ini_set('display_errors', 1); error_reporting(E_ALL);`
- 确认数据库连接正常、表结构完整

### IP 被锁定

```sql
DELETE FROM ip_lock WHERE ip = '你的IP';
DELETE FROM ip_blacklist WHERE ip = '你的IP';
```

### 验证码不显示

- 确认 PHP 已启用 `gd` 扩展
- 检查 `captcha.php` 是否可访问

### 收不到验证码邮件

- 后台 → 系统设置 → 邮箱配置，确认 SMTP 信息完整
- QQ 邮箱需使用**授权码**而非登录密码
- 检查服务器是否开放 465 端口

### 配置保存后不生效

- 检查 `config.php` 的 `getConfig()` 是否正常返回
- 清除浏览器缓存

### 接口调用返回 code: -2

- 接口需要 apikey，确认已获取有效 apikey 并正确传入
- 检查 apikey 是否已被管理员禁用

### 接口调用返回 code: -3

- 接口为赞助专属，确认已赞助且金额达标

---

## 技术栈

| 层 | 技术 |
|---|---|
| 前端 | 原生 HTML / CSS / JavaScript |
| UI 框架 | Tailwind CSS（CDN） |
| 图标 | Font Awesome 6.4 |
| 后端 | PHP 7.3+ |
| 数据库 | MySQL / MariaDB |
| 图表 | Canvas 原生绘制 |
| 邮件 | SMTP（原生 socket 实现） |

---

## 许可证

本项目仅供学习与内部使用，未经许可不得用于商业用途。
