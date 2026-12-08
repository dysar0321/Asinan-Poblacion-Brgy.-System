<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Resident.php';

class Dashboard
{
    /** Counts for the dashboard. Only residents marked Active are counted. */
    public static function getStats(): array
    {
        $db     = Database::connect();
        $senior = Resident::SENIOR_SQL;
        $row = $db->query("
            SELECT COUNT(*) AS total,
                   COALESCE(SUM(sex = 'Male'), 0)    AS male,
                   COALESCE(SUM(sex = 'Female'), 0)  AS female,
                   COALESCE(SUM($senior), 0)         AS senior,
                   COALESCE(SUM(is_pwd = 1), 0)      AS pwd,
                   COALESCE(SUM(is_solo_parent = 1), 0) AS soloParent,
                   COALESCE(SUM(voter_status = 1), 0)   AS voters
            FROM residents WHERE status = 'Active'
        ")->fetch();

        $stats = array_map('intval', $row);
        $stats['households']   = (int) $db->query('SELECT COUNT(*) FROM households')->fetchColumn();
        $stats['inactive']     = (int) $db->query("SELECT COUNT(*) FROM residents WHERE status <> 'Active'")->fetchColumn();
        $stats['certsMonth']   = (int) $db->query("SELECT COUNT(*) FROM certificates WHERE issued_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
        $stats['certsToday']   = (int) $db->query('SELECT COUNT(*) FROM certificates WHERE DATE(issued_at) = CURDATE()')->fetchColumn();
        return $stats;
    }

    public static function getRecentCertificates(int $limit = 10): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT c.id, c.cert_number, c.cert_year, c.cert_type, c.purpose, c.issued_at,
                   r.first_name, r.last_name,
                   a.username AS issued_by
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            ORDER BY c.issued_at DESC, c.id DESC
            LIMIT ?
        ');
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
