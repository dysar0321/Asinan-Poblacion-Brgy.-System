<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Settings
{
    private static array $cache = [];

    public static function get(string $key): ?string
    {
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        self::$cache[$key] = $row ? $row['value'] : null;
        return self::$cache[$key];
    }

    public static function set(string $key, string $value): void
    {
        $db   = Database::connect();
        $stmt = $db->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?)
                              ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
        $stmt->execute([$key, $value]);
        self::$cache[$key] = $value;
    }

    public static function clearCache(): void
    {
        self::$cache = [];
    }

    public static function getAll(): array
    {
        $db   = Database::connect();
        $rows = $db->query('SELECT `key`, `value` FROM settings')->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = $row['value'];
            self::$cache[$row['key']] = $row['value'];
        }
        return $result;
    }
}
