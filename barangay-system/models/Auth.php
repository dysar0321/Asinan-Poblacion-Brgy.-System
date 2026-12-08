<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Auth
{
    private const SESSION_TIMEOUT = 1800; // 30 minutes
    public const MAX_ATTEMPTS     = 5;    // wrong passwords before a lockout
    public const LOCK_MINUTES     = 10;

    /** Reason the last login() call failed: 'invalid', 'locked' or 'inactive'. */
    public static string $lastError = '';

    public static function login(string $username, string $password): bool
    {
        self::$lastError = 'invalid';
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if (!$admin) {
            // Same cost as a real check so usernames can't be guessed by timing.
            password_verify($password, '$2y$12$o6bEXwTI/RaYPnOtf6/58eR9vu97POOacvtvBTJHNtbbUoWh8c8Ia');
            return false;
        }

        if (!empty($admin['locked_until']) && strtotime((string) $admin['locked_until']) > time()) {
            self::$lastError = 'locked';
            return false;
        }

        if (!password_verify($password, $admin['password_hash'])) {
            $attempts = (int) ($admin['failed_attempts'] ?? 0) + 1;
            if ($attempts >= self::MAX_ATTEMPTS) {
                $db->prepare('UPDATE admins SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . self::LOCK_MINUTES . ' MINUTE) WHERE id = ?')
                   ->execute([$admin['id']]);
                self::$lastError = 'locked';
            } else {
                $db->prepare('UPDATE admins SET failed_attempts = ? WHERE id = ?')->execute([$attempts, $admin['id']]);
            }
            return false;
        }

        if (isset($admin['is_active']) && !(int) $admin['is_active']) {
            self::$lastError = 'inactive';
            return false;
        }

        $db->prepare('UPDATE admins SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?')
           ->execute([$admin['id']]);

        session_regenerate_id(true);
        $_SESSION['admin_id']             = (int) $admin['id'];
        $_SESSION['username']             = $admin['username'];
        $_SESSION['full_name']            = $admin['full_name'] ?? '';
        $_SESSION['role']                 = $admin['role'] ?? 'admin';
        $_SESSION['must_change_password'] = !empty($admin['must_change_password']);
        $_SESSION['last_active']          = time();
        unset($_SESSION['csrf_token']);
        self::$lastError = '';
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function changePassword(int $adminId, string $newPassword, int $cost = 12): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => $cost]);
        $db   = Database::connect();
        $stmt = $db->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $ok   = $stmt->execute([$hash, $adminId]);
        // Clearing the flag is separate so this still works on a database
        // that has not been upgraded yet (tests use the original table).
        try {
            $db->prepare('UPDATE admins SET must_change_password = 0 WHERE id = ?')->execute([$adminId]);
        } catch (PDOException $e) {
            // column not present: nothing to clear
        }
        if (isset($_SESSION['admin_id']) && (int) $_SESSION['admin_id'] === $adminId) {
            $_SESSION['must_change_password'] = false;
        }
        return $ok;
    }

    /** Check a password against a user's current hash. */
    public static function verifyPassword(int $adminId, string $password): bool
    {
        $stmt = Database::connect()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$adminId]);
        $hash = $stmt->fetchColumn();
        return $hash !== false && password_verify($password, (string) $hash);
    }

    /** Rules for a new password. Returns an error message or null. */
    public static function passwordProblem(string $password, string $username = ''): ?string
    {
        if (strlen($password) < 8) {
            return 'The new password must be at least 8 characters.';
        }
        $lower = strtolower($password);
        if (in_array($lower, ['admin123', 'password', '12345678', 'password1', 'barangay'], true)) {
            return 'That password is too easy to guess. Please choose another.';
        }
        if ($username !== '' && $lower === strtolower($username)) {
            return 'The password cannot be the same as the username.';
        }
        return null;
    }

    public static function requireAuth(): void
    {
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

        $_SESSION['last_active'] = time();

        // Accounts on a default or temporary password must change it first.
        if (!empty($_SESSION['must_change_password'])) {
            $page   = $_GET['page']   ?? '';
            $action = $_GET['action'] ?? '';
            $allowed = $page === 'auth' && in_array($action, ['changePasswordForm', 'changePassword', 'logout'], true);
            if (!$allowed) {
                header('Location: index.php?page=auth&action=changePasswordForm');
                exit;
            }
        }
    }

    /** Stop the request unless the logged-in user has the given role. */
    public static function requireRole(string $role): void
    {
        if (self::role() !== $role) {
            Flash::set('error', 'Only an administrator can open that page.');
            header('Location: index.php?page=dashboard&action=index');
            exit;
        }
    }

    public static function role(): string
    {
        return (string) ($_SESSION['role'] ?? 'admin');
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public static function id(): int
    {
        return (int) ($_SESSION['admin_id'] ?? 0);
    }

    /** Name to show for the logged-in user. */
    public static function displayName(): string
    {
        $full = trim((string) ($_SESSION['full_name'] ?? ''));
        return $full !== '' ? $full : (string) ($_SESSION['username'] ?? '');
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
