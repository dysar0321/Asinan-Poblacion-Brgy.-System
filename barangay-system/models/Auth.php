<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Auth
{
    private const SESSION_TIMEOUT = 1800; // 30 minutes

    public static function login(string $username, string $password): bool
    {
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT id, password_hash FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['username']    = $username;
            $_SESSION['last_active'] = time();
            return true;
        }

        return false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function changePassword(int $adminId, string $newPassword, int $cost = 12): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => $cost]);
        $db   = Database::connect();
        $stmt = $db->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        return $stmt->execute([$hash, $adminId]);
    }

    public static function requireAuth(): void
    {
        // Check session timeout
        if (isset($_SESSION['last_active']) &&
            (time() - $_SESSION['last_active']) > self::SESSION_TIMEOUT) {
            self::logout();
            session_start();
            $_SESSION['flash_error'] = 'Your session has expired. Please log in again.';
            header('Location: index.php?page=auth&action=loginForm');
            exit;
        }

        if (empty($_SESSION['admin_id'])) {
            header('Location: index.php?page=auth&action=loginForm');
            exit;
        }

        // Refresh last active timestamp
        $_SESSION['last_active'] = time();
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrfToken(string $token): bool
    {
        return isset($_SESSION['csrf_token']) &&
               hash_equals($_SESSION['csrf_token'], $token);
    }
}
