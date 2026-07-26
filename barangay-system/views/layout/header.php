<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Barangay System', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $assetBase ?? '' ?>assets/css/tailwind.css">
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">

<!-- Top Navbar -->
<nav class="bg-blue-600 text-white shadow-md z-10 relative">
    <div class="flex items-center justify-between px-6 py-3">
        <!-- Logo + Name -->
        <div class="flex items-center gap-3">
            <?php
            require_once __DIR__ . '/../../models/Settings.php';
            $logoPath = Settings::get('barangay_logo_path');
            if ($logoPath && file_exists(__DIR__ . '/../../' . $logoPath)): ?>
                <img src="<?= htmlspecialchars($assetBase ?? '', ENT_QUOTES, 'UTF-8') . htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8') ?>"
                     alt="Logo" class="w-8 h-8 rounded-full object-cover">
            <?php else: ?>
                <div class="w-8 h-8 bg-blue-400 rounded-full flex items-center justify-center text-xs font-bold">B</div>
            <?php endif; ?>
            <div>
                <div class="font-bold text-sm leading-tight">
                    <?= htmlspecialchars(Settings::get('barangay_name') ?: 'Barangay System', ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="text-blue-200 text-xs">Resident Information System</div>
            </div>
        </div>

        <!-- Right side -->
        <div class="flex items-center gap-4 text-sm">
            <span class="text-blue-100 hidden sm:block">
                Welcome, <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
            </span>
            <a href="<?= $assetBase ?? '' ?>index.php?page=auth&action=changePasswordForm"
               class="text-blue-100 hover:text-white text-xs hidden sm:block">
                Change Password
            </a>
            <a href="<?= $assetBase ?? '' ?>index.php?page=auth&action=logout"
               class="bg-white text-blue-600 hover:bg-blue-50 text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                Logout
            </a>
        </div>
    </div>
</nav>

<!-- Body wrapper -->
<div class="flex flex-1">
