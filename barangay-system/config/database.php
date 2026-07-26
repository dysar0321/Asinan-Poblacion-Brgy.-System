<?php

class Database
{
    private static ?PDO $instance = null;

    private static string $host   = 'localhost';
    private static string $port   = '8889'; // MAMP default MySQL port
    private static string $dbname = 'barangay_db';
    private static string $user   = 'root';
    private static string $pass   = 'root'; // MAMP default — change if needed

    public static function connect(): PDO
    {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . self::$host . ';port=' . self::$port . ';dbname=' . self::$dbname . ';charset=utf8mb4';
            self::$instance = new PDO($dsn, self::$user, self::$pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$instance;
    }
}
