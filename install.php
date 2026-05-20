<?php
/**
 * 系统安装脚本 - 初始化 SQLite 数据库
 */
require_once __DIR__ . '/config.php';

// 检查是否已安装
if (file_exists(DB_PATH)) {
    die('系统已安装。如需重新安装，请删除 data/submissions.sqlite 文件后重试。');
}

// 确保 data 目录存在
if (!is_dir(__DIR__ . '/data')) {
    if (!mkdir(__DIR__ . '/data', 0755, true)) {
        die('无法创建 data 目录，请检查权限。');
    }
}

try {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 创建提交记录表
    $db->exec('CREATE TABLE IF NOT EXISTS submissions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        domain TEXT NOT NULL DEFAULT \'\',
        name TEXT NOT NULL DEFAULT \'\',
        email TEXT NOT NULL DEFAULT \'\',
        phone TEXT NOT NULL DEFAULT \'\',
        subject TEXT NOT NULL DEFAULT \'\',
        message TEXT NOT NULL DEFAULT \'\',
        ip_address TEXT NOT NULL DEFAULT \'\',
        raw_data TEXT NOT NULL DEFAULT \'{}\',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )');

    $db->exec('CREATE INDEX IF NOT EXISTS idx_submissions_created_at ON submissions(created_at)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_submissions_domain ON submissions(domain)');

    // 创建频率限制表
    $db->exec('CREATE TABLE IF NOT EXISTS rate_limits (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        identifier TEXT UNIQUE NOT NULL,
        request_count INTEGER NOT NULL DEFAULT 0,
        first_request_at INTEGER NOT NULL DEFAULT 0,
        blocked_until INTEGER NOT NULL DEFAULT 0
    )');

    $db = null;
} catch (Exception $e) {
    die('安装失败: ' . $e->getMessage());
}

// 显示安装成功页面
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>安装完成 - 邮件通知系统</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, "Microsoft YaHei", "PingFang SC", sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 20px;
        }
        .card {
            background: #fff; border-radius: 12px; padding: 40px;
            max-width: 520px; width: 100%;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        }
        .card h1 { font-size: 24px; color: #1a1a2e; margin-bottom: 8px; }
        .badge { display: inline-block; background: #10b981; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 13px; margin-bottom: 20px; }
        .info { background: #f0fdf4; border: 1px solid #bbf7d0; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; color: #166534; }
        .info code { background: #dcfce7; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
        .warn { background: #fffbeb; border: 1px solid #fde68a; padding: 16px; border-radius: 8px; font-size: 13px; color: #92400e; line-height: 1.8; }
        .warn strong { color: #d97706; }
        .btn { display: inline-block; margin-top: 20px; padding: 10px 24px; background: #1a73e8; color: #fff; text-decoration: none; border-radius: 6px; font-size: 14px; }
        .btn:hover { background: #1557b0; }
    </style>
</head>
<body>
<div class="card">
    <h1>邮件通知系统</h1>
    <span class="badge">安装成功</span>
    <div class="info">
        <strong>数据库已创建</strong><br>
        路径: <code><?php echo htmlspecialchars(DB_PATH); ?></code>
    </div>
    <div class="warn">
        <strong>⚠️ 安全提醒：</strong><br>
        1. 请<strong>立即删除</strong> install.php 文件<br>
        2. 请修改 config.php 中的 <strong>默认密码</strong> (ADMIN_USERNAME / ADMIN_PASSWORD)<br>
        3. 请配置正确的 <strong>邮件服务器参数</strong> (MAIL_HOST 等)<br>
        4. 请配置 <strong>域名白名单</strong> (ALLOWED_DOMAINS)
    </div>
    <a class="btn" href="backendadmin/">进入后台管理</a>
</div>
</body>
</html>