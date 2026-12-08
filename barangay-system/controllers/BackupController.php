<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Backup.php';
require_once __DIR__ . '/../models/Flash.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class BackupController
{
    public function index(): void
    {
        $lastBackup = (string) Settings::get('last_backup_at');
        $copyDir    = (string) Settings::get('backup_copy_dir');
        $saved      = Backup::listSaved();
        $uploadLimit = ini_get('upload_max_filesize');
        require __DIR__ . '/../views/backup/index.php';
    }

    /** Download a .zip with the database and all uploaded pictures. */
    public function download(): void
    {
        try {
            $path = Backup::saveToStorage('backup');
        } catch (Throwable $e) {
            error_log('Backup error: ' . $e->getMessage());
            Flash::set('error', 'The backup could not be made. Please try again.');
            redirect('page=backup&action=index');
        }
        Settings::set('last_backup_at', date('Y-m-d H:i:s'));
        $copyProblem = Backup::copyToExtraFolder($path);
        if ($copyProblem) {
            error_log('Backup copy: ' . $copyProblem);
        }
        ActivityLog::record('backup_downloaded', 'backup', null, basename($path));
        $this->send($path, 'barangay_backup_' . date('Ymd_His') . '.zip');
    }

    /** Download one of the backups kept on this PC (automatic or before-restore copies). */
    public function downloadSaved(): void
    {
        $name = basename((string) ($_GET['file'] ?? ''));
        $path = Backup::storageDir() . '/' . $name;
        if (!preg_match('/^[A-Za-z0-9_-]+\.zip$/', $name) || !is_file($path)) {
            Flash::set('error', 'That backup file was not found.');
            redirect('page=backup&action=index');
        }
        ActivityLog::record('backup_downloaded', 'backup', null, $name);
        $this->send($path, $name);
    }

    public function restore(): void
    {
        require_post('page=backup&action=index');

        $file = $_FILES['backup_file'] ?? ($_FILES['sql_file'] ?? null);
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Flash::set('error', 'Choose a backup file (.zip or .sql) first.');
            redirect('page=backup&action=index');
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            Flash::set('error', 'The backup file is larger than this PC allows for uploads (' . ini_get('upload_max_filesize')
                . '). Use IMPORT-BACKUP.bat or phpMyAdmin for very large files.');
            redirect('page=backup&action=index');
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            Flash::set('error', 'The file could not be uploaded. Please try again.');
            redirect('page=backup&action=index');
        }
        if (($_POST['confirm'] ?? '') !== 'RESTORE') {
            Flash::set('error', 'Type RESTORE in the box to confirm. Nothing was changed.');
            redirect('page=backup&action=index');
        }

        @set_time_limit(600);
        try {
            [$sql, $images] = Backup::readBackupFile($file['tmp_name'], (string) $file['name']);
            $safety = Backup::restore($sql);
        } catch (Throwable $e) {
            error_log('Restore error: ' . $e->getMessage());
            ActivityLog::record('backup_restore_failed', 'backup', null, (string) $file['name'] . ': ' . $e->getMessage());
            Flash::set('error', $e->getMessage());
            redirect('page=backup&action=index');
        }

        $imageCount = Backup::restoreImages($images);
        Settings::clearCache();
        Migrator::reset();
        Migrator::run(true);

        $username = (string) ($_SESSION['username'] ?? '');
        ActivityLog::recordFor($username, 'backup_restored', (string) $file['name'] . " ($imageCount images). Safety copy: " . basename($safety));

        // User accounts came from the backup too, so everyone signs in again.
        Auth::logout();
        session_start();
        Flash::set('success', 'The backup was restored' . ($imageCount ? " with $imageCount pictures" : '')
            . '. Your previous data was saved as ' . basename($safety) . '. Please log in again.');
        redirect('page=auth&action=loginForm');
    }

    private function send(string $path, string $downloadName): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
        exit;
    }
}
