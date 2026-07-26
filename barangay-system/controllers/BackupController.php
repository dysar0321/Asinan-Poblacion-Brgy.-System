<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Backup.php';
require_once __DIR__ . '/../models/Flash.php';

class BackupController
{
    public function index(): void
    {
        Auth::requireAuth();
        require __DIR__ . '/../views/backup/index.php';
    }

    public function download(): void
    {
        Auth::requireAuth();
        try {
            $sql = Backup::export();
            $filename = 'barangay_backup_' . date('Ymd_His') . '.sql';
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($sql));
            echo $sql;
        } catch (\Throwable $e) {
            error_log('Backup error: ' . $e->getMessage());
            Flash::set('error', 'Backup failed. Please try again.');
            header('Location: index.php?page=backup&action=index');
        }
        exit;
    }

    public function restore(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=backup&action=index');
            exit;
        }
        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=backup&action=index');
            exit;
        }
        if (empty($_FILES['sql_file']['tmp_name']) || $_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
            Flash::set('error', 'Please upload a valid SQL file.');
            header('Location: index.php?page=backup&action=index');
            exit;
        }

        $content = file_get_contents($_FILES['sql_file']['tmp_name']);
        if (!$content || stripos($content, 'INSERT') === false && stripos($content, 'CREATE') === false) {
            Flash::set('error', 'Invalid SQL file. Restore cancelled.');
            header('Location: index.php?page=backup&action=index');
            exit;
        }

        try {
            Backup::restore($content);
            Flash::set('success', 'Database restored successfully.');
        } catch (\Throwable $e) {
            error_log('Restore error: ' . $e->getMessage());
            Flash::set('error', 'Restore failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        header('Location: index.php?page=backup&action=index');
        exit;
    }
}
