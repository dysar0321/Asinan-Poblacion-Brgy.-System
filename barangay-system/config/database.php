<?php

/**
 * Database connection singleton.
 *
 * Default credentials target XAMPP on Windows (port 3306).
 * For local development on MAMP (macOS, port 8889), create
 * config/local.php and override DB_PORT / DB_PASS as needed.
 *
 * config/local.php is gitignored and never committed.
 *
 * Example config/local.php for MAMP:
 *   <?php
 *   define('DB_PORT', '8889');
 *   define('DB_PASS', 'root');
 */

// Load local environment overrides if they exist (never committed to Git)
$localConfig = __DIR__ . DIRECTORY_SEPARATOR . 'local.php';
if (file_exists($localConfig)) {
    require_once $localConfig;
}

class Database
{
    private static ?PDO $instance = null;

    // Defaults match XAMPP on Windows (standard MySQL port 3306, empty root password).
    // Override any of these by defining the constant in config/local.php.
    private static string $host;
    private static string $port;
    private static string $dbname;
    private static string $user;
    private static string $pass;

    public static function connect(): PDO
    {
        if (self::$instance === null) {
            // Resolve credentials at runtime so local.php overrides are picked up
            $host   = defined('DB_HOST') ? DB_HOST : 'localhost';
            $port   = defined('DB_PORT') ? DB_PORT : '3306';
            $dbname = defined('DB_NAME') ? DB_NAME : 'barangay_db';
            $user   = defined('DB_USER') ? DB_USER : 'root';
            $pass   = defined('DB_PASS') ? DB_PASS : '';

            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $host,
                $port,
                $dbname
            );
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instance;
    }
}
