<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Flash.php';

class AuthController
{
    public function loginForm(): void
    {
        if (Auth::isLoggedIn()) {
            header('Location: index.php?page=dashboard&action=index');
            exit;
        }
        require __DIR__ . '/../views/auth/login.php';
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=auth&action=loginForm');
            exit;
        }

        $token    = $_POST['csrf_token'] ?? '';
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!Auth::validateCsrfToken($token)) {
            Flash::set('error', 'Invalid request. Please try again.');
            header('Location: index.php?page=auth&action=loginForm');
            exit;
        }

        if (Auth::login($username, $password)) {
            header('Location: index.php?page=dashboard&action=index');
            exit;
        }

        Flash::set('error', 'Invalid username or password.');
        header('Location: index.php?page=auth&action=loginForm');
        exit;
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: index.php?page=auth&action=loginForm');
        exit;
    }

    public function changePasswordForm(): void
    {
        Auth::requireAuth();
        require __DIR__ . '/../views/auth/change_password.php';
    }

    public function changePassword(): void
    {
        Auth::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=auth&action=changePasswordForm');
            exit;
        }

        $token       = $_POST['csrf_token'] ?? '';
        $current     = $_POST['current_password'] ?? '';
        $newPass     = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!Auth::validateCsrfToken($token)) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=auth&action=changePasswordForm');
            exit;
        }

        if (strlen($newPass) < 8) {
            Flash::set('error', 'New password must be at least 8 characters.');
            header('Location: index.php?page=auth&action=changePasswordForm');
            exit;
        }

        if ($newPass !== $confirmPass) {
            Flash::set('error', 'New passwords do not match.');
            header('Location: index.php?page=auth&action=changePasswordForm');
            exit;
        }

        // Verify current password
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($current, $admin['password_hash'])) {
            Flash::set('error', 'Current password is incorrect.');
            header('Location: index.php?page=auth&action=changePasswordForm');
            exit;
        }

        Auth::changePassword((int) $_SESSION['admin_id'], $newPass);
        Flash::set('success', 'Password changed successfully.');
        header('Location: index.php?page=auth&action=changePasswordForm');
        exit;
    }
}
