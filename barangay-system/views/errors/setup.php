<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database not ready — Barangay System</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-box" style="max-width:520px;">
        <div class="login-title">The database is not ready</div>
        <p style="margin:14px 0;">The system could not open its database. Check that:</p>
        <ol style="margin:0 0 14px 20px;line-height:1.7;">
            <li>MySQL is running (in XAMPP, press <strong>Start</strong> next to MySQL).</li>
            <li>The <strong>barangay_db</strong> database exists. In phpMyAdmin, import <code>sql/schema.sql</code>.</li>
            <li>The user, password and port in <code>config/local.php</code> are correct.</li>
        </ol>
        <p class="text-muted text-sm">The exact error was saved to <code>storage/logs/php-error.log</code>.</p>
    </div>
</div>
</body>
</html>
