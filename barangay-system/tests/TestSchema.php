<?php

declare(strict_types=1);

/**
 * Loads a schema into the barangay_test database.
 * Used by bootstrap.php (current schema) and by the upgrade tests (old schema).
 */
class TestSchema
{
    public static function dropAll(PDO $db): void
    {
        $db->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
            $db->exec("DROP TABLE IF EXISTS `$t`");
        }
        $db->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    /** Run a schema/dump file against the test database (CREATE DATABASE / USE are skipped). */
    public static function load(PDO $db, string $file): void
    {
        foreach (SqlSplitter::split((string) file_get_contents($file)) as $stmt) {
            if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $stmt)) {
                continue;
            }
            $db->exec($stmt);
        }
    }

    public static function fresh(PDO $db): void
    {
        self::dropAll($db);
        self::load($db, __DIR__ . '/../sql/schema.sql');
    }
}
