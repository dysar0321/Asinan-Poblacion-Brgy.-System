<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Flash.php';
require_once __DIR__ . '/../models/ActivityLog.php';

/** User accounts. Administrators only (enforced by the router). */
class UserController
{
    public function index(): void
    {
        $users = User::all();
        $tempPassword = $_SESSION['_temp_password'] ?? null;
        unset($_SESSION['_temp_password']);
        require __DIR__ . '/../views/users/index.php';
    }

    public function create(): void
    {
        $user   = take_old_input() + ['username' => '', 'full_name' => '', 'role' => 'staff', 'is_active' => 1];
        $errors = take_field_errors();
        $isNew  = true;
        require __DIR__ . '/../views/users/form.php';
    }

    public function store(): void
    {
        require_post('page=users&action=create');
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $role     = (string) ($_POST['role'] ?? 'staff');
        $errors   = [];

        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $errors['username'] = 'Use 3 to 50 letters, numbers, dots, dashes or underscores (no spaces).';
        } elseif (User::usernameTaken($username)) {
            $errors['username'] = 'That username is already used.';
        }
        if ($fullName === '' || mb_strlen($fullName) > 100) {
            $errors['full_name'] = 'Enter the person\'s full name.';
        }
        if (!isset(User::ROLES[$role])) {
            $errors['role'] = 'Choose a role.';
        }
        if ($errors) {
            remember_form(['username' => $username, 'full_name' => $fullName, 'role' => $role], $errors);
            redirect('page=users&action=create');
        }

        $temp = User::temporaryPassword();
        $id   = User::create($username, $fullName, $role, $temp);
        ActivityLog::record('user_added', 'user', $id, "$username ($role)");
        $_SESSION['_temp_password'] = ['username' => $username, 'password' => $temp];
        Flash::set('success', "Account $username created.");
        redirect('page=users&action=index');
    }

    public function edit(): void
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $user = User::find($id);
        if (!$user) {
            Flash::set('error', 'User not found.');
            redirect('page=users&action=index');
        }
        $user   = take_old_input() + $user;
        $errors = take_field_errors();
        $isNew  = false;
        require __DIR__ . '/../views/users/form.php';
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        require_post('page=users&action=edit&id=' . $id);
        $user = User::find($id);
        if (!$user) {
            Flash::set('error', 'User not found.');
            redirect('page=users&action=index');
        }
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $role     = (string) ($_POST['role'] ?? 'staff');
        $active   = !empty($_POST['is_active']);
        $errors   = [];
        if ($fullName === '' || mb_strlen($fullName) > 100) {
            $errors['full_name'] = 'Enter the person\'s full name.';
        }
        if (!isset(User::ROLES[$role])) {
            $errors['role'] = 'Choose a role.';
        }
        $losingAdmin = $user['role'] === 'admin' && (int) $user['is_active'] === 1 && ($role !== 'admin' || !$active);
        if ($losingAdmin && User::activeAdminCount() <= 1) {
            $errors['role'] = 'This is the only active administrator. Make someone else an administrator first.';
        }
        if ($id === Auth::id() && !$active) {
            $errors['is_active'] = 'You cannot deactivate your own account.';
        }
        if ($errors) {
            remember_form(['full_name' => $fullName, 'role' => $role, 'is_active' => $active ? 1 : 0], $errors);
            redirect('page=users&action=edit&id=' . $id);
        }

        User::update($id, $fullName, $role, $active);
        if ($id === Auth::id()) {
            $_SESSION['full_name'] = $fullName;
            $_SESSION['role']      = $role;
        }
        ActivityLog::record('user_updated', 'user', $id, $user['username'] . ": $role, " . ($active ? 'active' : 'deactivated'));
        Flash::set('success', 'Account ' . $user['username'] . ' updated.');
        redirect($id === Auth::id() && $role !== 'admin' ? 'page=dashboard&action=index' : 'page=users&action=index');
    }

    /** Give a user a new temporary password (also unlocks a locked account). */
    public function resetPassword(): void
    {
        require_post('page=users&action=index');
        $id   = (int) ($_POST['id'] ?? 0);
        $user = User::find($id);
        if (!$user) {
            Flash::set('error', 'User not found.');
            redirect('page=users&action=index');
        }
        $temp = User::temporaryPassword();
        User::resetPassword($id, $temp);
        ActivityLog::record('user_password_reset', 'user', $id, $user['username']);
        $_SESSION['_temp_password'] = ['username' => $user['username'], 'password' => $temp];
        Flash::set('success', 'A new temporary password was set for ' . $user['username'] . '.');
        redirect('page=users&action=index');
    }
}
