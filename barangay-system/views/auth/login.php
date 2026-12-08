<?php
require_once __DIR__ . '/../../models/Flash.php';
require_once __DIR__ . '/../../models/Settings.php';
$brgyName  = Settings::get('barangay_name') ?: 'Barangay System';
$logoPath  = Settings::get('barangay_logo_path');
$lastUser  = (string) ($_SESSION['last_username'] ?? '');
unset($_SESSION['last_username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= e($brgyName) ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<main class="login-wrap">
    <div class="login-box">
        <?php if (Upload::exists($logoPath)): ?>
            <img src="<?= e($logoPath) ?>" alt="" class="login-logo-img">
        <?php else: ?>
            <div class="login-logo" aria-hidden="true">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
            </div>
        <?php endif; ?>
        <h1 class="login-title"><?= e($brgyName) ?></h1>
        <div class="login-sub">Resident Information System</div>

        <?php require __DIR__ . '/../layout/flash.php'; ?>

        <form method="POST" action="index.php?page=auth&amp;action=login">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" required
                    <?= $lastUser === '' ? 'autofocus' : '' ?> autocomplete="username"
                    class="form-control" value="<?= e($lastUser) ?>">
            </div>

            <div class="form-group" style="margin-bottom:20px;">
                <label class="form-label" for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required
                        <?= $lastUser !== '' ? 'autofocus' : '' ?> autocomplete="current-password"
                        class="form-control">
                    <button type="button" class="password-toggle" data-toggle-password="password"
                            aria-label="Show password">Show</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <div class="login-footer"><?= e($brgyName) ?> &copy; <?= date('Y') ?></div>
    </div>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
