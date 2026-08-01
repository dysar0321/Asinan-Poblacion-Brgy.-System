<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Backup
{
    public static function export(): string
    {
        $db     = Database::connect();
        $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $sql    = "-- Barangay System Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            // Structure
            $create = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
            $sql .= "DROP TABLE IF EXISTS `$table`;\n" . $create[1] . ";\n\n";

            // Data
            $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_NUM);
            if ($rows) {
                $cols  = $db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
                $colList = implode('`, `', $cols);
                $sql .= "INSERT INTO `$table` (`$colList`) VALUES\n";
                $values = [];
                foreach ($rows as $row) {
                    $escaped = array_map(function ($v) use ($db) {
                        if ($v === null) return 'NULL';
                        return $db->quote((string) $v);
                    }, $row);
                    $values[] = '(' . implode(', ', $escaped) . ')';
                }
                $sql .= implode(",\n", $values) . ";\n\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return $sql;
    }

    public static function restore(string $sqlContent): void
    {
        $db = Database::connect();
        $db->exec("SET FOREIGN_KEY_CHECKS=0");

        // Split by semicolon, skip empty lines and comment-only lines
        $statements = array_filter(
            array_map('trim', explode(';', $sqlContent)),
            fn($s) => $s !== '' && !str_starts_with($s, '--')
        );

        // MySQL does not support transactional DDL: DROP TABLE and CREATE TABLE
        // cause an implicit commit, which means wrapping them in a BEGIN/COMMIT
        // block has no rollback guarantee for DDL. We execute statements directly
        // and rely on SET FOREIGN_KEY_CHECKS=0 / SET FOREIGN_KEY_CHECKS=1 to
        // handle ordering. On error we throw so the caller can inform the user.
        try {
            foreach ($statements as $stmt) {
                $db->exec($stmt);
            }
        } catch (\Throwable $e) {
            $db->exec("SET FOREIGN_KEY_CHECKS=1");
            throw $e;
        }

        $db->exec("SET FOREIGN_KEY_CHECKS=1");
    }
}
