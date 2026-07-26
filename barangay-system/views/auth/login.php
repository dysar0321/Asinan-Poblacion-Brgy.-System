<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Barangay System</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-box">
        <div class="login-logo">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
        </div>
        <div class="login-title">Barangay Asinan Poblacion</div>
        <div class="login-sub">Resident Information System</div>

        <?php
        require_once __DIR__ . '/../../models/Flash.php';
        $error = Flash::get('error');
        if ($error): ?>
            <div class="alert alert-error">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=auth&action=login">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus
                    class="form-control" placeholder="Enter username">
            </div>

            <div class="form-group" style="margin-bottom:20px;">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" required
                    class="form-control" placeholder="Enter password">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                Sign In
            </button>
        </form>

        <div class="login-footer">Barangay Asinan Poblacion &copy; <?= date('Y') ?></div>
    </div>
</div>
</body>
</html>
