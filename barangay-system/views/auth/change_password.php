<?php require_once __DIR__ . '/../../models/Flash.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password — Barangay System</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="login-wrap">
    <div class="login-box">
        <h1 class="login-title"><?= $forced ? 'Choose a new password' : 'Change Password' ?></h1>
        <div class="login-sub" style="margin-bottom:16px;">
            Logged in as <strong><?= e($_SESSION['username'] ?? '') ?></strong>
        </div>

        <?php if ($forced): ?>
            <div class="alert alert-warning">
                This account is using a default or temporary password. Choose your own password to continue.
            </div>
        <?php endif; ?>

        <?php require __DIR__ . '/../layout/flash.php'; ?>

        <form method="POST" action="index.php?page=auth&amp;action=changePassword">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="current_password">Current Password</label>
                <div class="password-wrap">
                    <input type="password" id="current_password" name="current_password" required class="form-control" autocomplete="current-password" autofocus>
                    <button type="button" class="password-toggle" data-toggle-password="current_password" aria-label="Show password">Show</button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="new_password">New Password</label>
                <div class="password-wrap">
                    <input type="password" id="new_password" name="new_password" required minlength="8" class="form-control" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-toggle-password="new_password" aria-label="Show password">Show</button>
                </div>
                <div class="form-hint">At least 8 characters. Avoid easy words like "password" or "admin123".</div>
            </div>
            <div class="form-group" style="margin-bottom:20px;">
                <label class="form-label" for="confirm_password">Type the New Password Again</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8" class="form-control" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Save New Password</button>
        </form>
        <div style="text-align:center;margin-top:14px;">
            <?php if ($forced): ?>
                <a href="index.php?page=auth&amp;action=logout" class="text-sm">Log out</a>
            <?php else: ?>
                <a href="index.php?page=dashboard&amp;action=index" class="text-sm">← Back to Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
