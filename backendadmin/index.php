<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/Database.php';
require_once __DIR__ . '/../lib/Auth.php';

$action = $_GET['action'] ?? 'list';
$pageSize = 20;

// ==================== 退出 ====================
if ($action === 'logout') {
    Auth::logout();
    header('Location: ?action=login');
    exit;
}

// ==================== 登录页 ====================
if ($action === 'login') {
    // 已登录则跳转
    if (Auth::isLoggedIn()) {
        header('Location: ?action=list');
        exit;
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        if (Auth::login($username, $password)) {
            header('Location: ?action=list');
            exit;
        }
        $error = '用户名或密码错误';
    }

    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录 - 邮件通知管理系统</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, "Microsoft YaHei", "PingFang SC", sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: #fff; border-radius: 16px; padding: 40px; width: 100%; max-width: 400px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        .login-card h1 { font-size: 22px; color: #1a1a2e; text-align: center; margin-bottom: 4px; }
        .login-card .subtitle { text-align: center; color: #8892a4; font-size: 13px; margin-bottom: 28px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13px; color: #374151; margin-bottom: 6px; font-weight: 500; }
        .form-group input {
            width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 8px;
            font-size: 14px; outline: none; transition: border-color 0.2s;
        }
        .form-group input:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .btn-login {
            width: 100%; padding: 11px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff; border: none; border-radius: 8px; font-size: 15px; font-weight: 500;
            cursor: pointer; transition: opacity 0.2s;
        }
        .btn-login:hover { opacity: 0.9; }
        .error-msg { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; text-align: center; }
    </style>
</head>
<body>
<div class="login-card">
    <h1>📬 邮件通知管理系统</h1>
    <p class="subtitle">请登录以继续</p>
    <?php if ($error): ?>
    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post" action="?action=login">
        <div class="form-group">
            <label for="username">用户名</label>
            <input type="text" id="username" name="username" required autocomplete="username" autofocus>
        </div>
        <div class="form-group">
            <label for="password">密码</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn-login">登 录</button>
    </form>
</div>
</body>
</html>
    <?php
    exit;
}

// ==================== 删除操作（需登录） ====================
if ($action === 'delete') {
    Auth::requireLogin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => '仅支持 POST 请求'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 支持单条 (id) 或批量 (ids)
    $rawIds = $_POST['ids'] ?? $_POST['id'] ?? '';
    if (empty($rawIds)) {
        echo json_encode(['success' => false, 'message' => '未指定要删除的记录'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $idList = array_map('intval', explode(',', $rawIds));
    $idList = array_filter($idList, function ($v) { return $v > 0; });

    if (empty($idList)) {
        echo json_encode(['success' => false, 'message' => '无效的 ID'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        $db = Database::getInstance();
        $placeholders = implode(',', array_fill(0, count($idList), '?'));
        $stmt = $db->prepare("DELETE FROM submissions WHERE id IN ($placeholders)");
        $stmt->execute(array_values($idList));
        $deleted = $stmt->rowCount();

        echo json_encode([
            'success' => true,
            'message' => "已删除 {$deleted} 条记录",
        ], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        error_log('Delete error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => '删除失败'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// ==================== 查看单条（需登录） ====================
if ($action === 'view') {
    Auth::requireLogin();

    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        header('Location: ?action=list');
        exit;
    }

    try {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM submissions WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            header('Location: ?action=list');
            exit;
        }

        $rawData = json_decode($row['raw_data'], true) ?: [];
        // 排除已单独展示的字段
        $standardKeys = ['domain', 'name', 'email', 'phone', 'subject', 'message'];
        $extraFields = [];
        foreach ($rawData as $key => $value) {
            if (!in_array($key, $standardKeys, true)) {
                $extraFields[$key] = $value;
            }
        }
    } catch (Exception $e) {
        header('Location: ?action=list');
        exit;
    }

    ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>查看详情 - 邮件通知管理系统</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, "Microsoft YaHei", "PingFang SC", sans-serif; background: #f5f6fa; min-height: 100vh; }
        .topbar { background: #fff; padding: 14px 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); display: flex; align-items: center; justify-content: space-between; }
        .topbar .brand { font-size: 17px; font-weight: 600; color: #1a1a2e; }
        .topbar .brand span { color: #667eea; }
        .topbar .links a { color: #667eea; font-size: 13px; text-decoration: none; margin-left: 16px; }
        .topbar .links a:hover { text-decoration: underline; }
        .container { max-width: 800px; margin: 24px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 16px; color: #667eea; font-size: 13px; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .card { background: #fff; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.04); overflow: hidden; margin-bottom: 20px; }
        .card-header { padding: 18px 24px; border-bottom: 1px solid #f0f0f0; font-size: 15px; font-weight: 600; color: #1a1a2e; }
        .field-row { display: flex; border-bottom: 1px solid #f5f5f5; }
        .field-row:last-child { border-bottom: none; }
        .field-label { width: 120px; min-width: 120px; padding: 14px 20px; font-size: 13px; color: #5f6368; background: #fafbfc; font-weight: 500; }
        .field-value { flex: 1; padding: 14px 20px; font-size: 14px; color: #1a1a2e; word-break: break-all; }
        .field-value pre { white-space: pre-wrap; font-family: inherit; margin: 0; line-height: 1.6; }
        .raw-toggle { padding: 14px 24px; cursor: pointer; user-select: none; display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #667eea; }
        .raw-toggle:hover { background: #f8f9ff; }
        .raw-content { display: none; padding: 0 24px 20px; }
        .raw-content.show { display: block; }
        .raw-content pre { background: #1e1e1e; color: #d4d4d4; padding: 16px; border-radius: 8px; overflow-x: auto; font-size: 12px; line-height: 1.8; font-family: "Courier New", monospace; }
        .actions { display: flex; gap: 10px; margin-top: 16px; }
        .btn { padding: 9px 20px; border-radius: 6px; font-size: 13px; cursor: pointer; border: none; text-decoration: none; display: inline-block; transition: opacity 0.15s; }
        .btn:hover { opacity: 0.85; }
        .btn-back { background: #f0f0f0; color: #374151; }
        .btn-danger { background: #ef4444; color: #fff; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">📬 <span>邮件通知管理系统</span></div>
    <div class="links">
        <a href="?action=list">返回列表</a>
        <a href="?action=logout">退出</a>
    </div>
</div>
<div class="container">
    <a href="?action=list" class="back-link">← 返回列表</a>

    <div class="card">
        <div class="card-header">📋 基本信息 (#<?php echo $row['id']; ?>)</div>
        <div class="field-row">
            <div class="field-label">来源域名</div>
            <div class="field-value"><?php echo htmlspecialchars($row['domain']); ?></div>
        </div>
        <div class="field-row">
            <div class="field-label">姓名</div>
            <div class="field-value"><?php echo htmlspecialchars($row['name']); ?></div>
        </div>
        <div class="field-row">
            <div class="field-label">邮箱</div>
            <div class="field-value"><?php echo htmlspecialchars($row['email']); ?></div>
        </div>
        <div class="field-row">
            <div class="field-label">电话</div>
            <div class="field-value"><?php echo htmlspecialchars($row['phone']); ?></div>
        </div>
        <div class="field-row">
            <div class="field-label">主题</div>
            <div class="field-value"><?php echo htmlspecialchars($row['subject']); ?></div>
        </div>
        <div class="field-row">
            <div class="field-label">内容</div>
            <div class="field-value"><pre><?php echo htmlspecialchars($row['message']); ?></pre></div>
        </div>
        <div class="field-row">
            <div class="field-label">IP 地址</div>
            <div class="field-value"><code style="background:#f8f9ff;padding:3px 8px;border-radius:4px;font-size:12px;"><?php echo htmlspecialchars($row['ip_address']); ?></code></div>
        </div>
        <div class="field-row">
            <div class="field-label">提交时间</div>
            <div class="field-value"><?php echo htmlspecialchars($row['created_at']); ?></div>
        </div>
    </div>

    <?php if (!empty($extraFields)): ?>
    <div class="card">
        <div class="card-header">📦 额外字段</div>
        <?php foreach ($extraFields as $key => $value): ?>
        <div class="field-row">
            <div class="field-label"><?php echo htmlspecialchars($key); ?></div>
            <div class="field-value"><?php echo htmlspecialchars((string)$value); ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="raw-toggle" onclick="toggleRaw()">
            <span>📄 原始数据 (JSON)</span>
            <span id="raw-arrow">▶</span>
        </div>
        <div class="raw-content" id="raw-content">
            <pre><?php echo htmlspecialchars(json_encode(json_decode($row['raw_data']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?></pre>
        </div>
    </div>

    <div class="actions">
        <a href="?action=list" class="btn btn-back">返回列表</a>
        <form method="post" action="?action=delete" onsubmit="return confirm('确定要删除这条记录吗？此操作不可撤销。')" style="display:inline">
            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
            <button type="submit" class="btn btn-danger">删除此记录</button>
        </form>
    </div>
</div>
<script>
function toggleRaw() {
    var content = document.getElementById('raw-content');
    var arrow = document.getElementById('raw-arrow');
    if (content.classList.contains('show')) {
        content.classList.remove('show');
        arrow.textContent = '▶';
    } else {
        content.classList.add('show');
        arrow.textContent = '▼';
    }
}
</script>
</body>
</html>
    <?php
    exit;
}

// ==================== 列表页（默认，需登录） ====================
Auth::requireLogin();

$db = Database::getInstance();

// 构建筛选条件
$where   = [];
$params  = [];

// 日期范围
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to'] ?? '';
if ($dateFrom !== '') {
    $where[]  = 'created_at >= :date_from';
    $params[':date_from'] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $where[]  = 'created_at <= :date_to';
    $params[':date_to'] = $dateTo . ' 23:59:59';
}

// 域名筛选
$domainFilter = $_GET['domain'] ?? '';
if ($domainFilter !== '') {
    $where[]  = 'domain = :domain';
    $params[':domain'] = $domainFilter;
}

// 关键词搜索
$keyword = $_GET['keyword'] ?? '';
if ($keyword !== '') {
    $where[]  = '(name LIKE :kw OR email LIKE :kw OR subject LIKE :kw)';
    $params[':kw'] = '%' . $keyword . '%';
}

$whereSQL = '';
if (!empty($where)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $where);
}

// 获取总数
$countStmt = $db->prepare("SELECT COUNT(*) as total FROM submissions {$whereSQL}");
$countStmt->execute($params);
$totalCount = (int)$countStmt->fetch()['total'];

// 获取所有域名（供下拉框）
$domainStmt = $db->query('SELECT DISTINCT domain FROM submissions WHERE domain != \'\' ORDER BY domain');
$allDomains = $domainStmt->fetchAll();

// 分页计算
$totalPages = $totalCount > 0 ? (int)ceil($totalCount / $pageSize) : 1;
$page       = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $pageSize;

// 查询数据
$dataStmt = $db->prepare("SELECT id, domain, name, email, subject, created_at FROM submissions {$whereSQL} ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) {
    $dataStmt->bindValue($k, $v);
}
$dataStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$submissions = $dataStmt->fetchAll();

// 分页链接生成
function buildPageUrl(int $p, array $keepParams): string {
    $params = $keepParams;
    $params['page'] = $p;
    return '?' . http_build_query($params);
}

$baseParams = [];
if ($dateFrom !== '') $baseParams['date_from'] = $dateFrom;
if ($dateTo !== '')   $baseParams['date_to']   = $dateTo;
if ($domainFilter !== '') $baseParams['domain'] = $domainFilter;
if ($keyword !== '')  $baseParams['keyword']   = $keyword;

// 页码范围
$pageRange = 3;
$pageStart = max(1, $page - $pageRange);
$pageEnd   = min($totalPages, $page + $pageRange);

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>提交列表 - 邮件通知管理系统</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, "Microsoft YaHei", "PingFang SC", sans-serif; background: #f5f6fa; min-height: 100vh; color: #1a1a2e; }
        .topbar { background: #fff; padding: 14px 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 100; }
        .topbar .brand { font-size: 17px; font-weight: 600; }
        .topbar .brand span { color: #667eea; }
        .topbar .meta { font-size: 13px; color: #5f6368; }
        .topbar .meta a { color: #667eea; text-decoration: none; margin-left: 16px; }
        .topbar .meta a:hover { text-decoration: underline; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }

        /* 筛选栏 */
        .filter-bar { background: #fff; border-radius: 12px; padding: 18px 24px; margin-bottom: 20px; box-shadow: 0 1px 4px rgba(0,0,0,0.04); display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 4px; }
        .filter-group label { font-size: 12px; color: #5f6368; font-weight: 500; }
        .filter-group input, .filter-group select { padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; outline: none; min-width: 130px; }
        .filter-group input:focus, .filter-group select:focus { border-color: #667eea; box-shadow: 0 0 0 2px rgba(102,126,234,0.1); }
        .filter-actions { display: flex; gap: 8px; align-items: flex-end; }
        .btn { padding: 7px 16px; border-radius: 6px; font-size: 13px; cursor: pointer; border: none; text-decoration: none; display: inline-block; transition: opacity 0.15s; }
        .btn:hover { opacity: 0.85; }
        .btn-primary { background: #667eea; color: #fff; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }

        /* 批量操作 */
        .batch-bar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; padding: 10px 16px; background: #eef2ff; border-radius: 8px; font-size: 13px; min-height: 44px; }
        .batch-bar .selected-count { color: #4338ca; font-weight: 500; }
        .btn-danger, .btn-danger-small { background: #ef4444; color: #fff; border: none; }
        .btn-danger-small { font-size: 12px; padding: 5px 12px; border-radius: 4px; cursor: pointer; }

        /* 表格 */
        .table-wrap { background: #fff; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.04); overflow: hidden; }
        .table-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead th { position: sticky; top: 0; background: #fafbfc; padding: 12px 14px; text-align: left; color: #5f6368; font-weight: 600; border-bottom: 2px solid #e5e7eb; white-space: nowrap; }
        thead th:first-child { width: 40px; text-align: center; }
        tbody td { padding: 11px 14px; border-bottom: 1px solid #f3f4f6; color: #374151; }
        tbody td:first-child { text-align: center; }
        tbody tr:hover { background: #f8f9ff; }
        tbody tr:nth-child(even) { background: #fdfdfe; }
        tbody tr:nth-child(even):hover { background: #f8f9ff; }
        .link-view { color: #667eea; text-decoration: none; font-size: 12px; font-weight: 500; }
        .link-view:hover { text-decoration: underline; }
        .id-badge { background: #f0f0f0; padding: 2px 8px; border-radius: 4px; font-family: "Courier New", monospace; font-size: 12px; }
        .domain-badge { display: inline-block; background: #eef2ff; color: #4338ca; padding: 2px 8px; border-radius: 4px; font-size: 11px; }

        /* 分页 */
        .pagination { display: flex; align-items: center; justify-content: center; gap: 4px; padding: 20px 0; }
        .pagination .page-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 13px; color: #374151; text-decoration: none; background: #fff; transition: all 0.15s; padding: 0 10px; }
        .pagination .page-btn:hover { border-color: #667eea; color: #667eea; }
        .pagination .page-btn.active { background: #667eea; color: #fff; border-color: #667eea; font-weight: 600; }
        .pagination .page-btn.disabled { color: #d1d5db; pointer-events: none; border-color: #e5e7eb; }
        .pagination .page-info { font-size: 12px; color: #8892a4; margin: 0 8px; }

        /* 空状态 */
        .empty-state { text-align: center; padding: 60px 20px; color: #8892a4; }
        .empty-state .icon { font-size: 48px; margin-bottom: 12px; }
        .empty-state p { font-size: 14px; }

        /* Checkbox */
        input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; accent-color: #667eea; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="brand">📬 <span>邮件通知管理系统</span></div>
    <div class="meta">
        共 <strong><?php echo $totalCount; ?></strong> 条记录
        <a href="?action=logout">退出</a>
    </div>
</div>

<div class="container">
    <!-- 筛选栏 -->
    <form class="filter-bar" method="get" action="">
        <input type="hidden" name="action" value="list">
        <div class="filter-group">
            <label>开始日期</label>
            <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>" id="date_from">
        </div>
        <div class="filter-group">
            <label>结束日期</label>
            <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>" id="date_to">
        </div>
        <div class="filter-group">
            <label>来源域名</label>
            <select name="domain">
                <option value="">全部</option>
                <?php foreach ($allDomains as $d): ?>
                <option value="<?php echo htmlspecialchars($d['domain']); ?>" <?php echo $domainFilter === $d['domain'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($d['domain']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>关键词</label>
            <input type="text" name="keyword" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="姓名 / 邮箱 / 主题">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">查询</button>
            <a href="?action=list" class="btn btn-outline">重置</a>
        </div>
    </form>

    <!-- 批量操作栏 -->
    <div class="batch-bar" id="batch-bar">
        <span class="selected-count" id="selected-count">共选中 0 条</span>
        <button class="btn-danger-small" onclick="batchDelete()" id="btn-batch-delete" disabled>批量删除</button>
    </div>

    <!-- 数据表格 -->
    <div class="table-wrap">
    <?php if (empty($submissions)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <p>暂无提交记录</p>
        </div>
    <?php else: ?>
        <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" id="select-all" title="全选"></th>
                    <th>ID</th>
                    <th>域名</th>
                    <th>姓名</th>
                    <th>邮箱</th>
                    <th>主题</th>
                    <th>提交时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($submissions as $row): ?>
                <tr>
                    <td><input type="checkbox" class="row-checkbox" value="<?php echo $row['id']; ?>"></td>
                    <td><span class="id-badge">#<?php echo $row['id']; ?></span></td>
                    <td><span class="domain-badge"><?php echo htmlspecialchars($row['domain']); ?></span></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo htmlspecialchars(mb_strlen($row['subject']) > 30 ? mb_substr($row['subject'], 0, 30) . '...' : $row['subject']); ?></td>
                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                    <td><a class="link-view" href="?action=view&id=<?php echo $row['id']; ?>">查看</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
    </div>

    <!-- 分页 -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a class="page-btn" href="<?php echo buildPageUrl(1, $baseParams); ?>">首页</a>
            <a class="page-btn" href="<?php echo buildPageUrl($page - 1, $baseParams); ?>">上一页</a>
        <?php else: ?>
            <span class="page-btn disabled">首页</span>
            <span class="page-btn disabled">上一页</span>
        <?php endif; ?>

        <?php for ($i = $pageStart; $i <= $pageEnd; $i++): ?>
            <a class="page-btn <?php echo $i === $page ? 'active' : ''; ?>" href="<?php echo buildPageUrl($i, $baseParams); ?>"><?php echo $i; ?></a>
        <?php endfor; ?>

        <span class="page-info">第 <?php echo $page; ?>/<?php echo $totalPages; ?> 页</span>

        <?php if ($page < $totalPages): ?>
            <a class="page-btn" href="<?php echo buildPageUrl($page + 1, $baseParams); ?>">下一页</a>
            <a class="page-btn" href="<?php echo buildPageUrl($totalPages, $baseParams); ?>">末页</a>
        <?php else: ?>
            <span class="page-btn disabled">下一页</span>
            <span class="page-btn disabled">末页</span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var selectAll = document.getElementById('select-all');
    var rowCheckboxes = document.querySelectorAll('.row-checkbox');
    var selectedCount = document.getElementById('selected-count');
    var btnDelete = document.getElementById('btn-batch-delete');

    function updateCounter() {
        var checked = document.querySelectorAll('.row-checkbox:checked');
        var count = checked.length;
        selectedCount.textContent = '共选中 ' + count + ' 条';
        btnDelete.disabled = count === 0;
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rowCheckboxes.forEach(function (cb) { cb.checked = selectAll.checked; });
            updateCounter();
        });
    }

    rowCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', updateCounter);
    });

    // 日期验证
    var dateFrom = document.getElementById('date_from');
    var dateTo = document.getElementById('date_to');
    if (dateFrom && dateTo) {
        var form = dateFrom.closest('form');
        form.addEventListener('submit', function (e) {
            if (dateFrom.value && dateTo.value && dateFrom.value > dateTo.value) {
                e.preventDefault();
                alert('结束日期不能早于开始日期');
            }
        });
    }

    window.batchDelete = function () {
        var checked = document.querySelectorAll('.row-checkbox:checked');
        if (checked.length === 0) return;
        if (!confirm('确定要删除选中的 ' + checked.length + ' 条记录吗？此操作不可撤销。')) return;

        var ids = Array.from(checked).map(function (cb) { return cb.value; }).join(',');
        var formData = new FormData();
        formData.append('ids', ids);

        fetch('?action=delete', { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) { location.reload(); }
                else { alert(data.message); }
            })
            .catch(function () { alert('请求失败，请重试'); });
    };
})();
</script>
</body>
</html>