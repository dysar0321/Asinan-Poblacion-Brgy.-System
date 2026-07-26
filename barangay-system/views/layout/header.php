<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Barangay System', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $assetBase ?? '' ?>assets/css/app.css">
</head>
<body>

<!-- Top Navbar -->
<nav class="navbar">
    <div class="navbar-brand">
        <?php
        require_once __DIR__ . '/../../models/Settings.php';
        $logoPath = Settings::get('barangay_logo_path');
        if ($logoPath && file_exists(__DIR__ . '/../../' . $logoPath)): ?>
            <img src="<?= htmlspecialchars(($assetBase ?? '') . $logoPath, ENT_QUOTES, 'UTF-8') ?>"
                 alt="Logo" class="logo">
        <?php else: ?>
            <div class="logo-circle">B</div>
        <?php endif; ?>
        <div>
            <div class="brand-name">
                <?= htmlspecialchars(Settings::get('barangay_name') ?: 'Barangay System', ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="brand-sub">Resident Information System</div>
        </div>
    </div>
    <div class="navbar-right">
        <span class="welcome">
            Welcome, <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
        </span>
        <a href="<?= $assetBase ?? '' ?>index.php?page=auth&action=changePasswordForm">Change Password</a>
        <a href="<?= $assetBase ?? '' ?>index.php?page=auth&action=logout" class="btn-logout">Logout</a>
    </div>
</nav>

<!-- Body wrapper -->
<div class="layout">
