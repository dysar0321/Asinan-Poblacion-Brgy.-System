<?php
require_once __DIR__ . '/../../models/Settings.php';
$brgyName = Settings::get('barangay_name') ?: 'Barangay System';
$logoPath = Settings::get('barangay_logo_path');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Barangay System') ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<a href="#main" class="skip-link">Skip to content</a>

<!-- Top Navbar -->
<header class="navbar">
    <button type="button" class="nav-toggle" id="navToggle" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <a class="navbar-brand" href="index.php?page=dashboard&amp;action=index">
        <?php if (Upload::exists($logoPath)): ?>
            <img src="<?= e($logoPath) ?>" alt="" class="logo">
        <?php else: ?>
            <div class="logo-circle" aria-hidden="true">B</div>
        <?php endif; ?>
        <div>
            <div class="brand-name"><?= e($brgyName) ?></div>
            <div class="brand-sub">Resident Information System</div>
        </div>
    </a>
    <div class="navbar-right">
        <span class="welcome">
            <strong><?= e(Auth::displayName()) ?></strong>
            <span class="role-tag"><?= Auth::isAdmin() ? 'Administrator' : 'Staff' ?></span>
        </span>
        <a href="index.php?page=auth&amp;action=changePasswordForm" class="nav-link">Change Password</a>
        <a href="index.php?page=auth&amp;action=logout" class="btn-logout">Log out</a>
    </div>
</header>

<!-- Body wrapper -->
<div class="layout">
