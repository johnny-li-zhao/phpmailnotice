<?php
/**
 * 邮件通知系统 - 接收端点
 * 
 * POST: 接收外部数据提交
 * GET:  显示接口文档页面
 */

// 自动加载
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Database.php';
require_once __DIR__ . '/lib/Validator.php';
require_once __DIR__ . '/lib/Mailer.php';

// ==================== GET 请求：显示接口文档 ====================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>邮件通知系统 - API 接口</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, "Microsoft YaHei", "PingFang SC", sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 680px; margin: 0 auto; }
        .header {
            background: linear-gradient(135deg, #1a73e8 0%, #0d47a1 100%);
            color: #fff; padding: 32px; border-radius: 12px 12px 0 0;
        }
        .header h1 { font-size: 22px; margin-bottom: 6px; }
        .header p { opacity: 0.85; font-size: 14px; }
        .card {
            background: #fff; padding: 28px 32px;
            border-left: 1px solid #e8eaed; border-right: 1px solid #e8eaed;
            border-bottom: 1px solid #e8eaed;
        }
        .card:last-child { border-radius: 0 0 12px 12px; }
        .section-title {
            font-size: 16px; color: #1a1a2e; margin-bottom: 12px;
            padding-bottom: 8px; border-bottom: 2px solid #1a73e8;
            display: inline-block;
        }
        .endpoint {
            display: inline-flex; align-items: center; gap: 8px;
            background: #e8f0fe; padding: 6px 14px; border-radius: 6px;
            margin-bottom: 16px;
        }
        .method {
            background: #1a73e8; color: #fff; font-weight: bold;
            padding: 3px 10px; border-radius: 4px; font-size: 12px;
        }
        .url { font-family: "Courier New", monospace; font-size: 14px; color: #1a1a2e; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: 10px 14px; text-align: left; border-bottom: 1px solid #eee; font-size: 13px; }
        th { background: #f8f9fa; color: #5f6368; font-weight: 600; }
        td:last-child, th:last-child { text-align: center; }
        .required { color: #ea4335; font-weight: bold; }
        .optional { color: #9aa0a6; }
        .code-block {
            background: #1e1e1e; color: #d4d4d4; padding: 16px 20px;
            border-radius: 8px; font-family: "Courier New", monospace;
            font-size: 13px; line-height: 1.7; overflow-x: auto; margin-top: 8px;
        }
        .code-block .key { color: #9cdcfe; }
        .code-block .str { color: #ce9178; }
        .code-block .comment { color: #6a9955; }
        .footer { text-align: center; padding: 20px; color: #9aa0a6; font-size: 12px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>📬 邮件通知系统 API</h1>
        <p>接收外部表单提交并发送邮件通知</p>
    </div>

    <div class="card">
        <div class="section-title">接口端点</div>
        <div class="endpoint">
            <span class="method">POST</span>
            <span class="url"><?php echo htmlspecialchars($_SERVER['REQUEST_SCHEME'] ?? 'https'); ?>://<?php echo htmlspecialchars($_SERVER['HTTP_HOST']); ?><?php echo htmlspecialchars($_SERVER['SCRIPT_NAME']); ?></span>
        </div>
        <p style="font-size:13px;color:#5f6368;margin-top:8px">Content-Type: <code style="background:#f1f3f4;padding:2px 6px;border-radius:4px">application/x-www-form-urlencoded</code> 或 <code style="background:#f1f3f4;padding:2px 6px;border-radius:4px">multipart/form-data</code></p>
    </div>

    <div class="card">
        <div class="section-title">请求参数</div>
        <table>
            <thead>
                <tr>
                    <th>参数名</th>
                    <th>类型</th>
                    <th>必填</th>
                    <th>说明</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>name</code></td>
                    <td>string</td>
                    <td><span class="optional">可选</span></td>
                    <td>提交者姓名</td>
                </tr>
                <tr>
                    <td><code>email</code></td>
                    <td>string</td>
                    <td><span class="optional">可选</span></td>
                    <td>提交者邮箱</td>
                </tr>
                <tr>
                    <td><code>phone</code></td>
                    <td>string</td>
                    <td><span class="optional">可选</span></td>
                    <td>联系电话</td>
                </tr>
                <tr>
                    <td><code>subject</code></td>
                    <td>string</td>
                    <td><span class="optional">可选</span></td>
                    <td>消息主题</td>
                </tr>
                <tr>
                    <td><code>message</code></td>
                    <td>string</td>
                    <td><span class="optional">可选</span></td>
                    <td>消息内容</td>
                </tr>
                <tr>
                    <td><code>其他字段</code></td>
                    <td>string</td>
                    <td><span class="optional">可选</span></td>
                    <td>任意额外字段会被存储在 raw_data 中</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="section-title">成功响应</div>
        <div class="code-block">
<span class="comment">// HTTP 200</span>
{
  <span class="key">"success"</span>: <span class="key">true</span>,
  <span class="key">"message"</span>: <span class="str">"提交成功"</span>,
  <span class="key">"data"</span>: {
    <span class="key">"id"</span>: <span class="str">123</span>,
    <span class="key">"created_at"</span>: <span class="str">"2026-05-20 12:00:00"</span>
  }
}
        </div>
    </div>

    <div class="card">
        <div class="section-title">错误响应</div>
        <div class="code-block">
<span class="comment">// HTTP 403 - 域名未授权</span>
{
  <span class="key">"success"</span>: <span class="key">false</span>,
  <span class="key">"message"</span>: <span class="str">"域名未授权"</span>,
  <span class="key">"code"</span>: <span class="str">"domain_not_allowed"</span>
}

<span class="comment">// HTTP 429 - 频率限制</span>
{
  <span class="key">"success"</span>: <span class="key">false</span>,
  <span class="key">"message"</span>: <span class="str">"请求过于频繁..."</span>,
  <span class="key">"code"</span>: <span class="str">"rate_limited"</span>
}

<span class="comment">// HTTP 500 - 服务器错误</span>
{
  <span class="key">"success"</span>: <span class="key">false</span>,
  <span class="key">"message"</span>: <span class="str">"服务器内部错误"</span>,
  <span class="key">"code"</span>: <span class="str">"server_error"</span>
}
        </div>
    </div>

    <div class="footer">
        邮件通知系统 &copy; <?php echo date('Y'); ?>
    </div>
</div>
</body>
</html>
    <?php
    exit;
}

// ==================== POST 请求：处理数据提交 ====================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => '仅支持 POST 请求',
        'code'    => 'method_not_allowed',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=UTF-8');

try {
    // 1. 域名白名单验证
    try {
        Validator::validateDomain();
    } catch (RuntimeException $e) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'code'    => 'domain_not_allowed',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. 频率限制检查
    $rateLimit = Validator::checkRateLimit();
    if (!$rateLimit['allowed']) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => $rateLimit['message'],
            'code'    => 'rate_limited',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3. 收集并清洗数据
    $rawData = $_POST;
    $domain  = Validator::extractDomain();
    $ip      = $_SERVER['REMOTE_ADDR'] ?? '';

    $data = [
        'domain'     => $domain,
        'name'       => isset($rawData['name'])    ? trim((string)$rawData['name'])    : '',
        'email'      => isset($rawData['email'])   ? trim((string)$rawData['email'])   : '',
        'phone'      => isset($rawData['phone'])   ? trim((string)$rawData['phone'])   : '',
        'subject'    => isset($rawData['subject']) ? trim((string)$rawData['subject']) : '',
        'message'    => isset($rawData['message']) ? trim((string)$rawData['message']) : '',
        'ip_address' => $ip,
        'raw_data'   => json_encode($rawData, JSON_UNESCAPED_UNICODE),
    ];

    // HTML 转义清洗（数据库存储转义后内容，防止 XSS）
    $data['name']    = htmlspecialchars($data['name'], ENT_QUOTES, 'UTF-8');
    $data['email']   = htmlspecialchars($data['email'], ENT_QUOTES, 'UTF-8');
    $data['phone']   = htmlspecialchars($data['phone'], ENT_QUOTES, 'UTF-8');
    $data['subject'] = htmlspecialchars($data['subject'], ENT_QUOTES, 'UTF-8');
    $data['message'] = htmlspecialchars($data['message'], ENT_QUOTES, 'UTF-8');

    // 将额外 POST 字段展开到 $data，供邮件通知展示
    $standardKeys = ['name', 'email', 'phone', 'subject', 'message'];
    foreach ($rawData as $key => $value) {
        if (!in_array($key, $standardKeys, true) && is_string($value) && $value !== '') {
            $data[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }
    }

    // 4. 存入数据库
    $db  = Database::getInstance();
    $stmt = $db->prepare(
        'INSERT INTO submissions (domain, name, email, phone, subject, message, ip_address, raw_data, created_at)
         VALUES (:domain, :name, :email, :phone, :subject, :message, :ip, :raw, datetime(\'now\', \'localtime\'))'
    );
    $stmt->execute([
        ':domain'  => $data['domain'],
        ':name'    => $data['name'],
        ':email'   => $data['email'],
        ':phone'   => $data['phone'],
        ':subject' => $data['subject'],
        ':message' => $data['message'],
        ':ip'      => $data['ip_address'],
        ':raw'     => $data['raw_data'],
    ]);

    $insertId    = $db->lastInsertId();
    $data['id']  = $insertId;

    // 获取实际 created_at
    $stmtTime = $db->prepare('SELECT created_at FROM submissions WHERE id = :id');
    $stmtTime->execute([':id' => $insertId]);
    $row          = $stmtTime->fetch();
    $data['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');

    // 5. 发送邮件通知（失败不影响主流程）
    try {
        $mailer = new Mailer();
        $mailer->sendNotification($data);
    } catch (Exception $e) {
        error_log('邮件发送失败: ' . $e->getMessage());
    }

    // 6. 返回成功响应
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => '提交成功',
        'data'    => [
            'id'         => (int)$insertId,
            'created_at' => $data['created_at'],
        ],
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log('系统错误: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '服务器内部错误',
        'code'    => 'server_error',
    ], JSON_UNESCAPED_UNICODE);
}