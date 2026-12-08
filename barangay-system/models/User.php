<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/** User accounts (stored in the admins table for compatibility). */
class User
{
    public const ROLES = ['admin' => 'Administrator', 'staff' => 'Staff'];

    public static function all(): array
    {
        return Database::connect()->query('
            SELECT u.id, u.username, u.full_name, u.role, u.is_active, u.must_change_password,
                   u.locked_until, u.last_login_at, u.created_at,
                   (SELECT COUNT(*) FROM certificates c WHERE c.issued_by = u.id) AS cert_count
            FROM admins u ORDER BY u.is_active DESC, u.username
        ')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connect()->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function usernameTaken(string $username, int $exceptId = 0): bool
    {
        $stmt = Database::connect()->prepare('SELECT COUNT(*) FROM admins WHERE username = ? AND id <> ?');
        $stmt->execute([$username, $exceptId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(string $username, string $fullName, string $role, string $password): int
    {
        $db = Database::connect();
        $db->prepare('
            INSERT INTO admins (username, full_name, password_hash, role, is_active, must_change_password)
            VALUES (?, ?, ?, ?, 1, 1)
        ')->execute([$username, $fullName, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $role]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, string $fullName, string $role, bool $active): void
    {
        Database::connect()->prepare('UPDATE admins SET full_name = ?, role = ?, is_active = ? WHERE id = ?')
            ->execute([$fullName, $role, $active ? 1 : 0, $id]);
    }

    /** Set a temporary password the user must change at the next login; also clears any lockout. */
    public static function resetPassword(int $id, string $password): void
    {
        Database::connect()->prepare('
            UPDATE admins SET password_hash = ?, must_change_password = 1, failed_attempts = 0, locked_until = NULL
            WHERE id = ?
        ')->execute([password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $id]);
    }

    public static function activeAdminCount(): int
    {
        return (int) Database::connect()
            ->query("SELECT COUNT(*) FROM admins WHERE role = 'admin' AND is_active = 1")
            ->fetchColumn();
    }

    /** A random temporary password that is easy to read aloud (no 0/O, 1/l). */
    public static function temporaryPassword(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < 10; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $out;
    }
}
