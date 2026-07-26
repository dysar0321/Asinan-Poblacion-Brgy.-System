<?php

declare(strict_types=1);

class Flash
{
    public static function set(string $type, string $message): void
    {
        $_SESSION['flash_' . $type] = $message;
    }

    public static function get(string $type): ?string
    {
        if (isset($_SESSION['flash_' . $type])) {
            $msg = $_SESSION['flash_' . $type];
            unset($_SESSION['flash_' . $type]);
            return $msg;
        }
        return null;
    }

    public static function has(string $type): bool
    {
        return isset($_SESSION['flash_' . $type]);
    }
}
