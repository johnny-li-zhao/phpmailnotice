<?php
/**
 * 后台 Session 认证
 */
class Auth
{
    /**
     * 尝试登录
     */
    public static function login(string $username, string $password): bool
    {
        if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
            $_SESSION['admin_logged_in']  = true;
            $_SESSION['admin_login_time'] = time();
            return true;
        }
        return false;
    }

    /**
     * 检查是否已登录
     */
    public static function isLoggedIn(): bool
    {
        if (empty($_SESSION['admin_logged_in'])) {
            return false;
        }
        if (time() - $_SESSION['admin_login_time'] > SESSION_LIFETIME) {
            self::logout();
            return false;
        }
        return true;
    }

    /**
     * 要求登录，未登录则跳转
     */
    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            header('Location: ?action=login');
            exit;
        }
    }

    /**
     * 退出登录
     */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}