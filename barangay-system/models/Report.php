<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Resident.php';

/** Report data. Resident lists include Active residents only. */
class Report
{
    private const RESIDENT_ORDER = ' ORDER BY last_name, first_name';

    public static function getResidentList(): array
    {
        return self::residents("status = 'Active'");
    }

    public static function getHouseholdList(): array
    {
        return Database::connect()->query('
            SELECT h.*, r.first_name, r.last_name,
                   (SELECT COUNT(*) FROM household_members hm WHERE hm.household_id = h.id) AS member_count
            FROM households h
            JOIN residents r ON r.id = h.household_head_id
            ORDER BY r.last_name, r.first_name
        ')->fetchAll();
    }

    /** Everyone aged 60 or over, worked out from the birthdate. */
    public static function getSeniorList(): array
    {
        return self::residents("status = 'Active' AND " . Resident::SENIOR_SQL);
    }

    public static function getPwdList(): array
    {
        return self::residents("status = 'Active' AND is_pwd = 1");
    }

    public static function getSoloParentList(): array
    {
        return self::residents("status = 'Active' AND is_solo_parent = 1");
    }

    public static function getVoterList(): array
    {
        return self::residents("status = 'Active' AND voter_status = 1");
    }

    public static function getCertificateIssuanceReport(string $from = '', string $to = '', string $type = ''): array
    {
        $conds = [];
        $params = [];
        if ($from !== '') { $conds[] = 'c.issued_at >= ?'; $params[] = $from . ' 00:00:00'; }
        if ($to !== '')   { $conds[] = 'c.issued_at <= ?'; $params[] = $to . ' 23:59:59'; }
        if ($type !== '') { $conds[] = 'c.cert_type = ?';  $params[] = $type; }
        $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
        $stmt = Database::connect()->prepare("
            SELECT c.cert_number, c.cert_year, c.cert_type, c.purpose, c.or_number, c.fee, c.issued_at,
                   r.first_name, r.last_name, a.username AS issued_by
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            $where
            ORDER BY c.issued_at DESC, c.id DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private static function residents(string $where): array
    {
        return Database::connect()->query('SELECT * FROM residents WHERE ' . $where . self::RESIDENT_ORDER)->fetchAll();
    }
}
