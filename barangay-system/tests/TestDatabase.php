<?php

declare(strict_types=1);

/**
 * TestDatabase
 *
 * Provides a single shared PDO connection to the test database (barangay_test).
 * Reads DB_HOST, DB_PORT, DB_USER, DB_PASS constants that are populated by
 * config/local.php (macOS/MAMP) or fall back to XAMPP Windows defaults.
 *
 * Usage in test classes:
 *   self::$db = TestDatabase::connect();
 *
 * This removes all hardcoded port/credential strings from individual test files,
 * making the test suite portable across MAMP (port 8889) and XAMPP (port 3306).
 */
class TestDatabase
{
    private static ?PDO $instance = null;

    public static function connect(): PDO
    {
        if (self::$instance === null) {
            // Fall back to XAMPP/Windows defaults if no local.php defines overrides
            $host   = defined('DB_HOST') ? DB_HOST : 'localhost';
            $port   = defined('DB_PORT') ? DB_PORT : '3306';
            $user   = defined('DB_USER') ? DB_USER : 'root';
            $pass   = defined('DB_PASS') ? DB_PASS : '';

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=barangay_test;charset=utf8mb4',
                $host,
                $port
            );

            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$instance;
    }

    /**
     * Reset the singleton — useful in tearDownAfterClass to allow reconnection
     * with fresh credentials in subsequent test suites during a single run.
     */
    public static function reset(): void
    {
        self::$instance = null;
    }
}
