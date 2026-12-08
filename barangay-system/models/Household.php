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
        return self::search('', 100000, 0);
    }

    /** Households whose head's name or address matches. */
    public static function search(string $query, int $limit = 20, int $offset = 0): array
    {
        [$where, $params] = self::searchWhere($query);
        $stmt = Database::connect()->prepare("
            SELECT h.*, r.first_name, r.middle_name, r.last_name,
                   (SELECT COUNT(*) FROM household_members hm WHERE hm.household_id = h.id) AS member_count
            FROM households h
            JOIN residents r ON r.id = h.household_head_id
            $where
            ORDER BY r.last_name, r.first_name
            LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countSearch(string $query): int
    {
        [$where, $params] = self::searchWhere($query);
        $stmt = Database::connect()->prepare("
            SELECT COUNT(*) FROM households h JOIN residents r ON r.id = h.household_head_id $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private static function searchWhere(string $query): array
    {
        $conds = [];
        $params = [];
        foreach (array_slice(preg_split('/[\s,]+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6) as $w) {
            $like = '%' . addcslashes($w, '%_\\') . '%';
            $conds[] = "(CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name) LIKE ? OR h.address LIKE ? OR h.id = ?)";
            array_push($params, $like, $like, ctype_digit($w) ? (int) $w : -1);
        }
        return [$conds ? 'WHERE ' . implode(' AND ', $conds) : '', $params];
    }

    public static function update(int $id, string $address): void
    {
        Database::connect()->prepare('UPDATE households SET address = ? WHERE id = ?')->execute([$address, $id]);
    }

    /** Make another member the head. The new head must already be a member. */
    public static function changeHead(int $id, int $residentId): void
    {
        $db = Database::connect();
        $db->prepare('UPDATE households SET household_head_id = ? WHERE id = ?')->execute([$residentId, $id]);
    }

    /** Delete the household (members are released, residents are kept). */
    public static function delete(int $id): void
    {
        Database::connect()->prepare('DELETE FROM households WHERE id = ?')->execute([$id]);
    }

    public static function isMember(int $householdId, int $residentId): bool
    {
        $stmt = Database::connect()->prepare('SELECT COUNT(*) FROM household_members WHERE household_id = ? AND resident_id = ?');
        $stmt->execute([$householdId, $residentId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Households a resident belongs to (with head name). */
    public static function forResident(int $residentId): array
    {
        $stmt = Database::connect()->prepare('
            SELECT h.id, h.address, h.household_head_id, r.first_name, r.last_name
            FROM household_members hm
            JOIN households h ON h.id = hm.household_id
            JOIN residents r ON r.id = h.household_head_id
            WHERE hm.resident_id = ?
            ORDER BY h.id
        ');
        $stmt->execute([$residentId]);
        return $stmt->fetchAll();
    }

    /** Households this resident heads. */
    public static function headedBy(int $residentId): array
    {
        $stmt = Database::connect()->prepare('SELECT id FROM households WHERE household_head_id = ?');
        $stmt->execute([$residentId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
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
