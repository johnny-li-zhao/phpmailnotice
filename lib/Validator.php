<?php
/**
 * 域名白名单验证 & 频率限制
 */
class Validator
{
    /**
     * 验证请求来源域名是否在白名单中
     * @throws RuntimeException 域名未授权时抛出异常
     */
    public static function validateDomain(): void
    {
        // CLI 模式允许
        if (php_sapi_name() === 'cli') {
            return;
        }

        $domain = self::extractDomain();

        // localhost / 127.0.0.1 始终允许（便于本地测试）
        if (in_array($domain, ['localhost', '127.0.0.1', '::1'], true)) {
            return;
        }

        $allowedDomains = unserialize(ALLOWED_DOMAINS);
        if (!is_array($allowedDomains)) {
            $allowedDomains = [];
        }

        if (!in_array($domain, $allowedDomains, true)) {
            throw new RuntimeException('域名未授权: ' . $domain);
        }
    }

    /**
     * 从 HTTP_REFERER / HTTP_ORIGIN 提取域名
     */
    public static function extractDomain(): string
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? $_SERVER['HTTP_ORIGIN'] ?? '';
        if (empty($referer)) {
            return 'localhost';
        }
        $parsed = parse_url($referer);
        return $parsed['host'] ?? 'localhost';
    }

    /**
     * 检查请求频率限制
     * @return array{allowed: bool, message: string}
     */
    public static function checkRateLimit(): array
    {
        if (!RATE_LIMIT_ENABLED) {
            return ['allowed' => true, 'message' => ''];
        }

        // ID 标识：优先使用域名，回退到 IP
        $identifier = self::extractDomain();
        if ($identifier === 'localhost') {
            $identifier = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        }

        $db  = Database::getInstance();
        $now = time();

        // 查找或创建限制记录
        $stmt = $db->prepare('SELECT * FROM rate_limits WHERE identifier = :id');
        $stmt->execute([':id' => $identifier]);
        $record = $stmt->fetch();

        if (!$record) {
            $stmt = $db->prepare(
                'INSERT INTO rate_limits (identifier, request_count, first_request_at, blocked_until) VALUES (:id, 1, :now, 0)'
            );
            $stmt->execute([':id' => $identifier, ':now' => $now]);
            return ['allowed' => true, 'message' => ''];
        }

        // 检查是否被封禁
        if ($record['blocked_until'] > $now) {
            $remaining = $record['blocked_until'] - $now;
            return [
                'allowed' => false,
                'message' => '请求过于频繁，请在 ' . $remaining . ' 秒后重试',
            ];
        }

        // 检查时间窗口是否过期
        $windowStart = $record['first_request_at'];
        if (($now - $windowStart) > RATE_LIMIT_WINDOW_SECONDS) {
            // 窗口已过期，重置计数
            $stmt = $db->prepare(
                'UPDATE rate_limits SET request_count = 1, first_request_at = :now, blocked_until = 0 WHERE identifier = :id'
            );
            $stmt->execute([':id' => $identifier, ':now' => $now]);
            return ['allowed' => true, 'message' => ''];
        }

        // 窗口未过期，递增计数
        $newCount = $record['request_count'] + 1;
        if ($newCount > RATE_LIMIT_MAX_REQUESTS) {
            $blockUntil = $now + RATE_LIMIT_BLOCK_SECONDS;
            $stmt = $db->prepare(
                'UPDATE rate_limits SET request_count = :cnt, blocked_until = :block WHERE identifier = :id'
            );
            $stmt->execute([':cnt' => $newCount, ':block' => $blockUntil, ':id' => $identifier]);
            return [
                'allowed' => false,
                'message' => '请求过于频繁，已被限制 ' . RATE_LIMIT_BLOCK_SECONDS . ' 秒',
            ];
        }

        $stmt = $db->prepare(
            'UPDATE rate_limits SET request_count = :cnt WHERE identifier = :id'
        );
        $stmt->execute([':cnt' => $newCount, ':id' => $identifier]);
        return ['allowed' => true, 'message' => ''];
    }
}