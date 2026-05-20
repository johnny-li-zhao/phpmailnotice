<?php
/**
 * 邮件通知系统 - 全局配置文件
 * 
 * 所有配置项集中管理，使用 define() 常量确保安全
 */

// ==================== 管理后台配置 ====================
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin123');

// ==================== 邮件服务器配置 (PHPMailer) ====================
define('MAIL_HOST', 'smtp.example.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'noreply@example.com');
define('MAIL_PASSWORD', 'your-email-password');
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_FROM_ADDRESS', 'noreply@example.com');
define('MAIL_FROM_NAME', '邮件通知系统');

// ==================== 接收邮件配置 ====================
define('NOTIFY_TO_EMAIL', 'admin@example.com');
define('NOTIFY_SUBJECT_PREFIX', '[新提交] ');

// ==================== 域名白名单 ====================
// 仅接受来自白名单域名 POST 的数据
define('ALLOWED_DOMAINS', serialize([
    'example.com',
    'test.local',
    'localhost',
]));

// ==================== 频率限制 ====================
define('RATE_LIMIT_ENABLED', true);
define('RATE_LIMIT_MAX_REQUESTS', 10);
define('RATE_LIMIT_WINDOW_SECONDS', 60);
define('RATE_LIMIT_BLOCK_SECONDS', 300);

// ==================== 数据库配置 ====================
define('DB_PATH', __DIR__ . '/data/submissions.sqlite');

// ==================== 会话配置 ====================
define('SESSION_LIFETIME', 3600);