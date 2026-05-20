# 邮件通知系统使用说明 / Email Notification System User Guide

---

## 中文

### 系统概述

基于 PHPMailer + SQLite 的 PHP 邮件通知系统。外部系统通过 POST 接口提交数据，系统自动存储并发送邮件通知。内置域名白名单和频率限制，提供后台管理面板。

### 快速开始

```bash
# 1. 安装依赖
cd sendmail
composer install

# 2. 初始化数据库
php install.php
# ⚠️ 安装完成后务必删除 install.php

# 3. 修改配置
# 编辑 config.php，设置邮件服务器参数、管理员密码、域名白名单

# 4. 启动服务
php -S localhost:8080
```

### 配置说明 (config.php)

| 配置项 | 说明 |
|--------|------|
| `ADMIN_USERNAME` / `ADMIN_PASSWORD` | 后台管理登录凭据 |
| `MAIL_HOST` / `MAIL_PORT` | SMTP 服务器地址和端口 |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | 发件邮箱账号密码 |
| `MAIL_ENCRYPTION` | 加密方式，`tls` (587) 或 `ssl` (465) |
| `NOTIFY_TO_EMAIL` | 接收邮件通知的邮箱 |
| `ALLOWED_DOMAINS` | 域名白名单数组 |
| `RATE_LIMIT_MAX_REQUESTS` | 时间窗口内最大请求数 |
| `RATE_LIMIT_WINDOW_SECONDS` | 频率限制时间窗口（秒） |
| `RATE_LIMIT_BLOCK_SECONDS` | 超限后封禁时间（秒） |

### API 接口

**端点：** `POST /index.php`

**请求格式：** `application/x-www-form-urlencoded` 或 `multipart/form-data`

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| `name` | string | 否 | 提交者姓名 |
| `email` | string | 否 | 提交者邮箱 |
| `phone` | string | 否 | 联系电话 |
| `subject` | string | 否 | 消息主题 |
| `message` | string | 否 | 消息内容 |
| *任意字段* | string | 否 | 额外字段会存储并在邮件中展示 |

**成功响应 (200)：**
```json
{
  "success": true,
  "message": "提交成功",
  "data": { "id": 123, "created_at": "2026-05-20 12:00:00" }
}
```

**错误响应：**
- `403` — 域名未授权 (`domain_not_allowed`)
- `429` — 请求频率超限 (`rate_limited`)
- `405` — 仅支持 POST 请求
- `500` — 服务器内部错误

### 后台管理

访问 `http://localhost:8080/backendadmin/`，使用 config.php 中配置的用户名密码登录。

**功能：**
- 分页查看所有提交流水
- 按日期范围 / 域名 / 关键词筛选
- 查看单条记录详情（含原始 JSON 数据）
- 批量删除 / 单条删除

### 测试页面

访问 `http://localhost:8080/test-form.html` 可直接通过表单测试数据提交。

---

## English

### Overview

A PHP email notification system built with PHPMailer + SQLite. External systems submit data via POST endpoint; the system stores it and sends email notifications. Includes domain whitelist validation, rate limiting, and an admin panel.

### Quick Start

```bash
# 1. Install dependencies
cd sendmail
composer install

# 2. Initialize database
php install.php
# ⚠️ Delete install.php after installation

# 3. Configure
# Edit config.php: set SMTP params, admin credentials, domain whitelist

# 4. Start server
php -S localhost:8080
```

### Configuration (config.php)

| Config | Description |
|--------|-------------|
| `ADMIN_USERNAME` / `ADMIN_PASSWORD` | Admin panel credentials |
| `MAIL_HOST` / `MAIL_PORT` | SMTP server host and port |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | Sender email credentials |
| `MAIL_ENCRYPTION` | Encryption: `tls` (587) or `ssl` (465) |
| `NOTIFY_TO_EMAIL` | Recipient for notification emails |
| `ALLOWED_DOMAINS` | Domain whitelist array |
| `RATE_LIMIT_MAX_REQUESTS` | Max requests per time window |
| `RATE_LIMIT_WINDOW_SECONDS` | Rate limit time window (seconds) |
| `RATE_LIMIT_BLOCK_SECONDS` | Block duration after exceeding limit |

### API Endpoint

**Endpoint:** `POST /index.php`

**Request Format:** `application/x-www-form-urlencoded` or `multipart/form-data`

**Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `name` | string | No | Submitter name |
| `email` | string | No | Submitter email |
| `phone` | string | No | Phone number |
| `subject` | string | No | Message subject |
| `message` | string | No | Message body |
| *any field* | string | No | Extra fields are stored and shown in emails |

**Success Response (200):**
```json
{
  "success": true,
  "message": "提交成功",
  "data": { "id": 123, "created_at": "2026-05-20 12:00:00" }
}
```

**Error Responses:**
- `403` — Domain not allowed (`domain_not_allowed`)
- `429` — Rate limit exceeded (`rate_limited`)
- `405` — Method not allowed (POST only)
- `500` — Internal server error

### Admin Panel

Visit `http://localhost:8080/backendadmin/` and log in with credentials from config.php.

**Features:**
- Paginated submission list
- Filter by date range / domain / keyword
- View single submission details (including raw JSON data)
- Batch delete or single delete

### Test Page

Visit `http://localhost:8080/test-form.html` to test data submission via a form.

---

### 项目结构 / Project Structure

```
sendmail/
├── config.php             # 全局配置 / Global configuration
├── composer.json          # Composer dependencies
├── index.php              # API 接收端点 / API receiver endpoint
├── install.php            # 数据库初始化 / Database installer
├── test-form.html         # 测试页面 / Test form page
├── .htaccess              # Apache 安全规则 / Security rules
├── backendadmin/
│   └── index.php          # 后台管理面板 / Admin panel
├── lib/
│   ├── Auth.php           # 认证模块 / Authentication
│   ├── Database.php       # SQLite 封装 / SQLite wrapper
│   ├── Mailer.php         # 邮件发送 / Email sender
│   └── Validator.php      # 域名验证+频率限制 / Domain & rate validator
└── data/
    └── submissions.sqlite # 数据库文件 / Database file
```

### 环境要求 / Requirements

- PHP >= 7.4
- PHP Extensions: `pdo_sqlite`, `sqlite3`, `openssl`
- Composer