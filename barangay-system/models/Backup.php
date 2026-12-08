<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Backups are .zip files holding:
 *   database.sql   every table (also works with phpMyAdmin / IMPORT-BACKUP.bat)
 *   uploads/…      resident photos, logo, seal and signatures
 *   backup-info.txt when and from where it was made
 *
 * Restore accepts these zip files and plain .sql files, including backups
 * made by the original version of the system.
 */
class Backup
{
    private const ROWS_PER_INSERT = 100;
    private const KEEP_AUTOMATIC  = 14;   // automatic backups kept in storage/backups

    /** Statements that would change the target database or are not data. */
    private const SKIP_PATTERNS = [
        '/^CREATE\s+DATABASE\b/i',
        '/^USE\s+/i',
        '/^DROP\s+DATABASE\b/i',
    ];

    public static function storageDir(): string
    {
        $dir = dirname(__DIR__) . '/storage/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    // ── Export ──────────────────────────────────────────────────────────────

    /** Full SQL dump of the database. */
    public static function export(): string
    {
        $db     = Database::connect();
        $tables = $db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
        $sql    = "-- Barangay System Backup\n"
                . '-- Generated: ' . date('Y-m-d H:i:s') . "\n"
                . '-- Schema version: ' . Migrator::CURRENT_VERSION . "\n"
                . "-- Restore with the Backup page, IMPORT-BACKUP.bat, phpMyAdmin or the mysql client.\n\n"
                . "SET NAMES utf8mb4;\n"
                . "SET FOREIGN_KEY_CHECKS=0;\n"
                . "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";

        foreach ($tables as $table) {
            $create = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
            $sql .= "DROP TABLE IF EXISTS `$table`;\n" . $create[1] . ";\n\n";

            $cols    = $db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
            $colList = '`' . implode('`, `', $cols) . '`';
            $stmt    = $db->query("SELECT * FROM `$table`");
            $batch   = [];
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $batch[] = '(' . implode(', ', array_map(static function ($v) use ($db) {
                    return $v === null ? 'NULL' : $db->quote((string) $v);
                }, $row)) . ')';
                if (count($batch) >= self::ROWS_PER_INSERT) {
                    $sql .= "INSERT INTO `$table` ($colList) VALUES\n" . implode(",\n", $batch) . ";\n";
                    $batch = [];
                }
            }
            if ($batch) {
                $sql .= "INSERT INTO `$table` ($colList) VALUES\n" . implode(",\n", $batch) . ";\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return $sql;
    }

    /** Write a backup zip (database + uploaded images) and return its path. */
    public static function createZip(string $path): string
    {
        $zip = new SimpleZip($path);
        $zip->addFromString('database.sql', self::export());
        $count = 0;
        foreach (self::uploadFiles() as $file) {
            $zip->addFile($file, 'uploads/' . basename($file));
            $count++;
        }
        $zip->addFromString('backup-info.txt', implode("\r\n", [
            'Barangay System backup',
            'Made: ' . date('F j, Y g:i A'),
            'Schema version: ' . Migrator::CURRENT_VERSION,
            "Uploaded images: $count",
            '',
            'To restore: open the system, go to Backup and upload this .zip file.',
            'Or extract database.sql and import it with IMPORT-BACKUP.bat or phpMyAdmin,',
            'then copy the uploads folder into assets/uploads.',
        ]));
        $zip->close();
        return $path;
    }

    /** Make a backup zip in storage/backups and return its full path. */
    public static function saveToStorage(string $prefix = 'backup'): string
    {
        $path = self::storageDir() . '/' . $prefix . '_' . date('Ymd_His') . '.zip';
        self::createZip($path);
        return $path;
    }

    /** Files in assets/uploads that belong in a backup. */
    private static function uploadFiles(): array
    {
        $files = [];
        foreach (glob(Upload::dir() . '/*') ?: [] as $f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (is_file($f) && in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $files[] = $f;
            }
        }
        return $files;
    }

    /**
     * Daily automatic backup, made on the first page load of the day.
     * Keeps the newest few and copies to the extra folder if one is set.
     */
    public static function autoBackupIfDue(): void
    {
        try {
            $last = (string) Settings::get('last_auto_backup_date');
            if ($last === date('Y-m-d')) {
                return;
            }
            Settings::set('last_auto_backup_date', date('Y-m-d'));
            $path = self::saveToStorage('auto');
            self::copyToExtraFolder($path);
            self::pruneAutomatic();
        } catch (Throwable $e) {
            error_log('Automatic backup failed: ' . $e->getMessage());
        }
    }

    /** Copy a backup to the extra folder from Settings (e.g. a USB drive). Returns an error text or null. */
    public static function copyToExtraFolder(string $path): ?string
    {
        $dir = trim((string) Settings::get('backup_copy_dir'));
        if ($dir === '') {
            return null;
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            return "The extra backup folder ($dir) is not available. Is the USB drive plugged in?";
        }
        if (!@copy($path, rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . basename($path))) {
            return "Could not copy the backup to $dir.";
        }
        return null;
    }

    private static function pruneAutomatic(): void
    {
        $files = glob(self::storageDir() . '/auto_*.zip') ?: [];
        rsort($files);
        foreach (array_slice($files, self::KEEP_AUTOMATIC) as $old) {
            @unlink($old);
        }
    }

    /** Backups saved on this PC, newest first. */
    public static function listSaved(): array
    {
        $out = [];
        foreach (glob(self::storageDir() . '/*.zip') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($out, static fn($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    // ── Restore ─────────────────────────────────────────────────────────────

    /**
     * Read an uploaded backup (.zip or .sql) into [sql, images].
     *
     * @return array{0:string, 1:array<string,string>}
     */
    public static function readBackupFile(string $path, string $originalName): array
    {
        $isZip = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) === 'zip'
              || file_get_contents($path, false, null, 0, 4) === "PK\x03\x04";
        if (!$isZip) {
            return [(string) file_get_contents($path), []];
        }

        $files  = SimpleZip::extractAll($path);
        $sql    = null;
        $images = [];
        foreach ($files as $name => $content) {
            $base = basename($name);
            if ($sql === null && strtolower(pathinfo($base, PATHINFO_EXTENSION)) === 'sql') {
                $sql = $content;
            } elseif (preg_match('#(^|/)uploads/[^/]+$#', $name)) {
                $images[$base] = $content;
            }
        }
        if ($sql === null) {
            throw new RuntimeException('The zip file has no .sql file inside. Is it a barangay system backup?');
        }
        return [$sql, $images];
    }

    /**
     * Replace the database with the backup.
     *
     * MySQL saves each DROP/CREATE TABLE immediately, so a transaction cannot
     * undo a half-finished restore. Instead the file is checked completely
     * before anything changes, and a safety backup is taken first; if any
     * statement fails, the safety backup is put back.
     *
     * @return string path of the safety backup
     */
    public static function restore(string $sqlContent, ?string $safetyPath = null): string
    {
        $statements = self::prepareStatements($sqlContent);

        $safetyPath = $safetyPath ?? self::saveToStorage('before-restore');
        $safetySql  = self::export();

        try {
            self::runStatements($statements);
        } catch (Throwable $e) {
            error_log('Restore failed, putting the previous data back: ' . $e->getMessage());
            try {
                self::runStatements(self::prepareStatements($safetySql));
            } catch (Throwable $e2) {
                error_log('Could not put the previous data back: ' . $e2->getMessage());
                throw new RuntimeException(
                    'The restore failed and the previous data could not be put back automatically. '
                    . 'A copy of it is saved as ' . basename($safetyPath) . ' in storage/backups. Error: ' . $e->getMessage()
                );
            }
            throw new RuntimeException('The restore failed, so nothing was changed. Error: ' . $e->getMessage());
        }
        return $safetyPath;
    }

    /** Split and check a dump. Throws before anything is changed if it is not usable. */
    public static function prepareStatements(string $sqlContent): array
    {
        if (trim($sqlContent) === '') {
            throw new RuntimeException('The backup file is empty.');
        }
        $statements = [];
        foreach (SqlSplitter::split($sqlContent) as $stmt) {
            foreach (self::SKIP_PATTERNS as $re) {
                if (preg_match($re, $stmt)) {
                    continue 2;
                }
            }
            $statements[] = $stmt;
        }

        $hasResidents = false;
        foreach ($statements as $stmt) {
            if (preg_match('/^(CREATE\s+TABLE|INSERT\s+INTO)\s+(IF\s+NOT\s+EXISTS\s+)?`?residents`?[\s(]/i', $stmt)) {
                $hasResidents = true;
                break;
            }
        }
        if (!$hasResidents) {
            throw new RuntimeException('This file does not look like a barangay system backup (no residents table).');
        }
        return $statements;
    }

    private static function runStatements(array $statements): void
    {
        $db = Database::connect();
        $db->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($statements as $stmt) {
                $db->exec($stmt);
            }
        } finally {
            $db->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /**
     * Put images from a backup into assets/uploads.
     * Only plain image names are accepted; existing files are left alone.
     *
     * @return int number of images written
     */
    public static function restoreImages(array $images): int
    {
        $written = 0;
        $dir = Upload::dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        foreach ($images as $name => $content) {
            if (!preg_match('/^[A-Za-z0-9._-]+\.(jpe?g|png|gif|webp)$/i', $name) || str_starts_with($name, '.')) {
                continue;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'img');
            file_put_contents($tmp, $content);
            $ok = Upload::detectExtension($tmp) !== null;
            @unlink($tmp);
            if (!$ok) {
                continue;
            }
            $target = $dir . '/' . $name;
            if (!is_file($target) && file_put_contents($target, $content) !== false) {
                $written++;
            }
        }
        return $written;
    }
}
