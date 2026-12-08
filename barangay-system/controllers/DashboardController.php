<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Dashboard.php';
require_once __DIR__ . '/../models/Backup.php';
require_once __DIR__ . '/../models/Settings.php';

class DashboardController
{
    public function index(): void
    {
        Backup::autoBackupIfDue();
        $stats  = Dashboard::getStats();
        $recent = Dashboard::getRecentCertificates(10);

        $lastBackup  = (string) Settings::get('last_backup_at');
        $backupAge   = $lastBackup !== '' ? (int) floor((time() - strtotime($lastBackup)) / 86400) : null;
        $backupDue   = Auth::isAdmin() && ($backupAge === null || $backupAge >= 7);
        $setupNeeded = Auth::isAdmin() && trim((string) Settings::get('captain_name')) === '';
        require __DIR__ . '/../views/dashboard/index.php';
    }
}
