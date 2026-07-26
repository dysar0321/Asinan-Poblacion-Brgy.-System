<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Dashboard
{
    public static function getStats(): array
    {
        $db = Database::connect();

        $total      = (int) $db->query('SELECT COUNT(*) FROM residents')->fetchColumn();
        $households = (int) $db->query('SELECT COUNT(*) FROM households')->fetchColumn();
        $male       = (int) $db->query("SELECT COUNT(*) FROM residents WHERE sex = 'Male'")->fetchColumn();
        $female     = (int) $db->query("SELECT COUNT(*) FROM residents WHERE sex = 'Female'")->fetchColumn();
        $senior     = (int) $db->query('SELECT COUNT(*) FROM residents WHERE is_senior = 1')->fetchColumn();
        $pwd        = (int) $db->query('SELECT COUNT(*) FROM residents WHERE is_pwd = 1')->fetchColumn();
        $soloParent = (int) $db->query('SELECT COUNT(*) FROM residents WHERE is_solo_parent = 1')->fetchColumn();

        return compact('total', 'households', 'male', 'female', 'senior', 'pwd', 'soloParent');
    }

    public static function getRecentCertificates(int $limit = 10): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT c.id, c.cert_number, c.cert_type, c.purpose, c.issued_at,
                   r.first_name, r.last_name,
                   a.username AS issued_by
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            ORDER BY c.issued_at DESC
            LIMIT ?
        ');
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
