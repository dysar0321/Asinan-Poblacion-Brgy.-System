<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Certificate
{
    public static function nextNumber(string $type): int
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT MAX(cert_number) FROM certificates
            WHERE cert_type = ? AND YEAR(issued_at) = YEAR(NOW())
        ');
        $stmt->execute([$type]);
        $max = $stmt->fetchColumn();
        return $max === null ? 1 : (int) $max + 1;
    }

    public static function issue(
        int    $residentId,
        string $type,
        string $purpose,
        array  $extraFields,
        int    $adminId
    ): int {
        $db     = Database::connect();
        $number = self::nextNumber($type);
        $stmt   = $db->prepare('
            INSERT INTO certificates
                (cert_number, cert_type, resident_id, purpose, extra_fields, issued_by)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $number,
            $type,
            $residentId,
            $purpose,
            json_encode($extraFields),
            $adminId,
        ]);
        return (int) $db->lastInsertId();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT c.*, r.first_name, r.last_name, r.middle_name, r.address,
                   r.birthdate, r.sex, r.civil_status, r.citizenship, r.photo_path,
                   a.username AS issued_by_name
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            WHERE c.id = ? LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row && $row['extra_fields']) {
            $row['extra_fields'] = json_decode($row['extra_fields'], true) ?? [];
        }
        return $row ?: null;
    }

    public static function getAll(int $limit = 50, int $offset = 0): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT c.id, c.cert_number, c.cert_type, c.purpose, c.issued_at,
                   r.first_name, r.last_name, a.username AS issued_by_name
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            ORDER BY c.issued_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public static function countAll(): int
    {
        return (int) Database::connect()->query('SELECT COUNT(*) FROM certificates')->fetchColumn();
    }

    public static function search(string $query): array
    {
        $db   = Database::connect();
        $like = '%' . $query . '%';
        $stmt = $db->prepare('
            SELECT c.id, c.cert_number, c.cert_type, c.purpose, c.issued_at,
                   r.first_name, r.last_name, a.username AS issued_by_name
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            WHERE r.first_name LIKE ? OR r.last_name LIKE ?
               OR c.cert_number LIKE ? OR c.cert_type LIKE ?
               OR c.purpose LIKE ? OR a.username LIKE ?
            ORDER BY c.issued_at DESC
        ');
        $stmt->execute([$like, $like, $like, $like, $like, $like]);
        return $stmt->fetchAll();
    }

    public static function getByResident(int $residentId): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT c.id, c.cert_number, c.cert_type, c.purpose, c.issued_at,
                   a.username AS issued_by_name
            FROM certificates c
            JOIN admins a ON a.id = c.issued_by
            WHERE c.resident_id = ?
            ORDER BY c.issued_at DESC
        ');
        $stmt->execute([$residentId]);
        return $stmt->fetchAll();
    }
}
