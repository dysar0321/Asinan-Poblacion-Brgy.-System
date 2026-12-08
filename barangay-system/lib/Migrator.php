<?php

declare(strict_types=1);

/**
 * Brings an older barangay_db up to the current structure.
 *
 * Runs at the start of every request but only does work when the stored
 * schema_version is behind. Every step checks first and is safe to repeat,
 * so it works on a fresh install, on an install of the original version,
 * and right after restoring an old backup.
 *
 * Works on both MySQL and MariaDB (no "ADD COLUMN IF NOT EXISTS").
 */
class Migrator
{
    public const CURRENT_VERSION = 2;

    private static bool $checked = false;

    public static function run(bool $force = false): void
    {
        if (self::$checked && !$force) {
            return;
        }
        self::$checked = true;

        try {
            $db = Database::connect();
            $version = (int) ($db->query("SELECT `value` FROM settings WHERE `key` = 'schema_version'")->fetchColumn() ?: 1);
        } catch (PDOException $e) {
            error_log('Database not ready: ' . $e->getMessage());
            if (PHP_SAPI === 'cli') {
                throw $e;
            }
            if (!headers_sent()) {
                http_response_code(503);
            }
            require __DIR__ . '/../views/errors/setup.php';
            exit;
        }

        if ($version >= self::CURRENT_VERSION) {
            return;
        }

        self::migrateToV2($db);
        self::setVersion($db, self::CURRENT_VERSION);
    }

    /** Version 2: user roles, lockout, resident status, safe certificate numbers, activity log. */
    private static function migrateToV2(PDO $db): void
    {
        // admins → user accounts with roles and lockout
        $adminCols = [
            'full_name'            => "VARCHAR(100) DEFAULT NULL AFTER username",
            'role'                 => "VARCHAR(20) NOT NULL DEFAULT 'admin'",
            'is_active'            => "TINYINT(1) NOT NULL DEFAULT 1",
            'must_change_password' => "TINYINT(1) NOT NULL DEFAULT 0",
            'failed_attempts'      => "INT NOT NULL DEFAULT 0",
            'locked_until'         => "DATETIME DEFAULT NULL",
            'last_login_at'        => "DATETIME DEFAULT NULL",
        ];
        foreach ($adminCols as $col => $def) {
            if (!self::columnExists($db, 'admins', $col)) {
                $db->exec("ALTER TABLE admins ADD COLUMN `$col` $def");
            }
        }
        // Anyone still on the published default password must pick a new one.
        $rows = $db->query('SELECT id, password_hash FROM admins')->fetchAll();
        $flag = $db->prepare('UPDATE admins SET must_change_password = 1 WHERE id = ?');
        foreach ($rows as $row) {
            if (password_verify('admin123', $row['password_hash'])) {
                $flag->execute([$row['id']]);
            }
        }

        // residents → status instead of deleting people with history
        if (!self::columnExists($db, 'residents', 'status')) {
            $db->exec("ALTER TABLE residents ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Active' AFTER photo_path");
        }

        // certificates → year column, OR number, fee, unique numbering
        if (!self::columnExists($db, 'certificates', 'cert_year')) {
            $db->exec('ALTER TABLE certificates ADD COLUMN cert_year SMALLINT DEFAULT NULL AFTER cert_number');
        }
        $db->exec('UPDATE certificates SET cert_year = YEAR(issued_at) WHERE cert_year IS NULL');
        if (!self::columnExists($db, 'certificates', 'or_number')) {
            $db->exec('ALTER TABLE certificates ADD COLUMN or_number VARCHAR(50) DEFAULT NULL AFTER purpose');
        }
        if (!self::columnExists($db, 'certificates', 'fee')) {
            $db->exec('ALTER TABLE certificates ADD COLUMN fee DECIMAL(10,2) DEFAULT NULL AFTER or_number');
        }
        if (!self::indexExists($db, 'certificates', 'uq_cert_number') && !self::indexExists($db, 'certificates', 'idx_cert_number')) {
            $dupes = (int) $db->query('
                SELECT COUNT(*) FROM (
                    SELECT cert_type, cert_year, cert_number FROM certificates
                    GROUP BY cert_type, cert_year, cert_number HAVING COUNT(*) > 1
                ) d
            ')->fetchColumn();
            if ($dupes === 0) {
                $db->exec('ALTER TABLE certificates ADD UNIQUE KEY uq_cert_number (cert_type, cert_year, cert_number)');
            } else {
                // Older data already has repeated numbers; keep them and still index for speed.
                error_log("Migrator: $dupes repeated certificate numbers found; unique rule not added.");
                $db->exec('ALTER TABLE certificates ADD KEY idx_cert_number (cert_type, cert_year, cert_number)');
            }
        }

        // activity log
        $db->exec("
            CREATE TABLE IF NOT EXISTS activity_log (
                id INT PRIMARY KEY AUTO_INCREMENT,
                admin_id INT DEFAULT NULL,
                username VARCHAR(50) DEFAULT NULL,
                action VARCHAR(50) NOT NULL,
                entity VARCHAR(50) DEFAULT NULL,
                entity_id INT DEFAULT NULL,
                details VARCHAR(500) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_activity_created (created_at),
                KEY idx_activity_entity (entity, entity_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // new settings (values match what the templates used to print)
        $ins = $db->prepare('INSERT IGNORE INTO settings (`key`, `value`) VALUES (?, ?)');
        foreach ([
            'province'        => 'Zambales',
            'municipality'    => 'Subic',
            'last_backup_at'  => '',
            'backup_copy_dir' => '',
        ] as $k => $v) {
            $ins->execute([$k, $v]);
        }
    }

    private static function setVersion(PDO $db, int $version): void
    {
        $db->prepare("INSERT INTO settings (`key`, `value`) VALUES ('schema_version', ?)
                      ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)")
           ->execute([(string) $version]);
    }

    public static function columnExists(PDO $db, string $table, string $column): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function indexExists(PDO $db, string $table, string $index): bool
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
        $stmt->execute([$table, $index]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Let the next run() check again (used after a restore). */
    public static function reset(): void
    {
        self::$checked = false;
    }
}
