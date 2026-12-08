<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — Barangay System</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-box" style="max-width:460px;">
        <div class="login-title"><?= e($title) ?></div>
        <p class="text-muted" style="text-align:center;margin:12px 0 20px;"><?= e($message) ?></p>
        <?php if (!empty($detail)): ?>
            <pre class="error-detail"><?= e($detail) ?></pre>
        <?php endif; ?>
        <div style="text-align:center;">
            <a href="index.php?page=dashboard&amp;action=index" class="btn btn-primary">Go to Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>
