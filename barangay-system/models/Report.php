<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Report
{
    public static function getResidentList(): array
    {
        return Database::connect()
            ->query('SELECT * FROM residents ORDER BY last_name, first_name')
            ->fetchAll();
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

    public static function getSeniorList(): array
    {
        return Database::connect()
            ->query("SELECT * FROM residents WHERE is_senior = 1 ORDER BY last_name, first_name")
            ->fetchAll();
    }

    public static function getPwdList(): array
    {
        return Database::connect()
            ->query("SELECT * FROM residents WHERE is_pwd = 1 ORDER BY last_name, first_name")
            ->fetchAll();
    }

    public static function getSoloParentList(): array
    {
        return Database::connect()
            ->query("SELECT * FROM residents WHERE is_solo_parent = 1 ORDER BY last_name, first_name")
            ->fetchAll();
    }

    public static function getCertificateIssuanceReport(): array
    {
        return Database::connect()->query('
            SELECT c.cert_number, c.cert_type, c.purpose, c.issued_at,
                   r.first_name, r.last_name, a.username AS issued_by
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            ORDER BY c.issued_at DESC
        ')->fetchAll();
    }
}
