<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password — Barangay System</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-box">
        <div class="login-title">Change Password</div>
        <div class="login-sub" style="margin-bottom:20px;">
            Logged in as <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
        </div>

        <?php
        require_once __DIR__ . '/../../models/Flash.php';
        $error   = Flash::get('error');
        $success = Flash::get('success');
        if ($error): ?>
            <div class="alert alert-error">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=auth&action=changePassword">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" required class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" required minlength="8" class="form-control">
            </div>
            <div class="form-group" style="margin-bottom:20px;">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" required minlength="8" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                Update Password
            </button>
        </form>
        <div style="text-align:center;margin-top:14px;">
            <a href="index.php?page=dashboard&action=index" class="text-sm">← Back to Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>
