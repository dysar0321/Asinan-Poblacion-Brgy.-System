<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Household
{
    public static function isHouseholdHead(int $residentId): bool
    {
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT COUNT(*) FROM households WHERE household_head_id = ?');
        $stmt->execute([$residentId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(array $data): int
    {
        $db   = Database::connect();
        $stmt = $db->prepare('INSERT INTO households (household_head_id, address) VALUES (?, ?)');
        $stmt->execute([$data['household_head_id'], $data['address']]);
        return (int) $db->lastInsertId();
    }

    public static function addMember(int $householdId, int $residentId): void
    {
        $db   = Database::connect();
        $stmt = $db->prepare('INSERT IGNORE INTO household_members (household_id, resident_id) VALUES (?, ?)');
        $stmt->execute([$householdId, $residentId]);
    }

    public static function removeMember(int $householdId, int $residentId): void
    {
        $db   = Database::connect();
        $stmt = $db->prepare('DELETE FROM household_members WHERE household_id = ? AND resident_id = ?');
        $stmt->execute([$householdId, $residentId]);
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT h.*, r.first_name, r.last_name
            FROM households h
            JOIN residents r ON r.id = h.household_head_id
            WHERE h.id = ? LIMIT 1
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getAll(): array
    {
        $db = Database::connect();
        return $db->query('
            SELECT h.*, r.first_name, r.last_name,
                   (SELECT COUNT(*) FROM household_members hm WHERE hm.household_id = h.id) AS member_count
            FROM households h
            JOIN residents r ON r.id = h.household_head_id
            ORDER BY r.last_name, r.first_name
        ')->fetchAll();
    }

    public static function getMemberCount(int $householdId): int
    {
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT COUNT(*) FROM household_members WHERE household_id = ?');
        $stmt->execute([$householdId]);
        return (int) $stmt->fetchColumn();
    }

    public static function getMembers(int $householdId): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT r.* FROM residents r
            JOIN household_members hm ON hm.resident_id = r.id
            WHERE hm.household_id = ?
            ORDER BY r.last_name, r.first_name
        ');
        $stmt->execute([$householdId]);
        return $stmt->fetchAll();
    }
}
