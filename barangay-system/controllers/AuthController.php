<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Flash.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class AuthController
{
    public function loginForm(): void
    {
        if (Auth::isLoggedIn()) {
            redirect('page=dashboard&action=index');
        }
        require __DIR__ . '/../views/auth/login.php';
    }

    public function login(): void
    {
        require_post('page=auth&action=loginForm');

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // Slow down repeated guesses from the same browser, even for unknown usernames.
        $fails = (int) ($_SESSION['login_failures'] ?? 0);
        if ($fails >= Auth::MAX_ATTEMPTS) {
            sleep(min(5, $fails - Auth::MAX_ATTEMPTS + 1));
        }

        if ($username !== '' && Auth::login($username, $password)) {
            unset($_SESSION['login_failures']);
            ActivityLog::record('login', 'user', Auth::id());
            if (!empty($_SESSION['must_change_password'])) {
                Flash::set('info', 'Please choose a new password before you continue.');
                redirect('page=auth&action=changePasswordForm');
            }
            redirect('page=dashboard&action=index');
        }

        $_SESSION['login_failures'] = $fails + 1;
        $_SESSION['last_username']  = $username;

        if (Auth::$lastError === 'locked') {
            ActivityLog::recordFor($username, 'login_locked', 'Too many wrong passwords');
            Flash::set('error', 'Too many wrong passwords. This account is locked for ' . Auth::LOCK_MINUTES
                . ' minutes. An administrator can unlock it from the Users page.');
        } elseif (Auth::$lastError === 'inactive') {
            ActivityLog::recordFor($username, 'login_blocked', 'Account is deactivated');
            Flash::set('error', 'This account has been deactivated. Please ask an administrator.');
        } else {
            ActivityLog::recordFor($username, 'login_failed');
            Flash::set('error', 'Wrong username or password.');
        }
        redirect('page=auth&action=loginForm');
    }

    public function logout(): void
    {
        if (Auth::isLoggedIn()) {
            ActivityLog::record('logout', 'user', Auth::id());
        }
        Auth::logout();
        redirect('page=auth&action=loginForm');
    }

    public function changePasswordForm(): void
    {
        $forced = !empty($_SESSION['must_change_password']);
        require __DIR__ . '/../views/auth/change_password.php';
    }

    public function changePassword(): void
    {
        require_post('page=auth&action=changePasswordForm');

        $current     = (string) ($_POST['current_password'] ?? '');
        $newPass     = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        $problem = Auth::passwordProblem($newPass, (string) ($_SESSION['username'] ?? ''));
        if ($problem === null && $newPass !== $confirmPass) {
            $problem = 'The two new passwords do not match.';
        }
        if ($problem === null && $newPass === $current) {
            $problem = 'The new password must be different from the current one.';
        }
        if ($problem === null && !Auth::verifyPassword(Auth::id(), $current)) {
            $problem = 'The current password is not correct.';
        }
        if ($problem !== null) {
            Flash::set('error', $problem);
            redirect('page=auth&action=changePasswordForm');
        }

        Auth::changePassword(Auth::id(), $newPass);
        ActivityLog::record('password_changed', 'user', Auth::id());
        Flash::set('success', 'Your password was changed.');
        redirect('page=dashboard&action=index');
    }
}
