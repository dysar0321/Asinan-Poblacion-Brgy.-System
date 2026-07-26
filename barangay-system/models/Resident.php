<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Resident
{
    public static function create(array $data): int
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            INSERT INTO residents
                (first_name, middle_name, last_name, birthdate, sex, civil_status,
                 address, contact_number, occupation, citizenship,
                 voter_status, is_senior, is_pwd, is_solo_parent, photo_path)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ');
        $stmt->execute([
            $data['first_name'],
            $data['middle_name']    ?? null,
            $data['last_name'],
            $data['birthdate'],
            $data['sex'],
            $data['civil_status'],
            $data['address'],
            $data['contact_number'] ?? null,
            $data['occupation']     ?? null,
            $data['citizenship']    ?? 'Filipino',
            (int) ($data['voter_status']  ?? 0),
            (int) ($data['is_senior']     ?? 0),
            (int) ($data['is_pwd']        ?? 0),
            (int) ($data['is_solo_parent'] ?? 0),
            $data['photo_path']     ?? null,
        ]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            UPDATE residents SET
                first_name = ?, middle_name = ?, last_name = ?, birthdate = ?,
                sex = ?, civil_status = ?, address = ?, contact_number = ?,
                occupation = ?, citizenship = ?, voter_status = ?,
                is_senior = ?, is_pwd = ?, is_solo_parent = ?,
                photo_path = COALESCE(?, photo_path)
            WHERE id = ?
        ');
        $stmt->execute([
            $data['first_name'],
            $data['middle_name']    ?? null,
            $data['last_name'],
            $data['birthdate'],
            $data['sex'],
            $data['civil_status'],
            $data['address'],
            $data['contact_number'] ?? null,
            $data['occupation']     ?? null,
            $data['citizenship']    ?? 'Filipino',
            (int) ($data['voter_status']   ?? 0),
            (int) ($data['is_senior']      ?? 0),
            (int) ($data['is_pwd']         ?? 0),
            (int) ($data['is_solo_parent'] ?? 0),
            $data['photo_path']     ?? null,
            $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $db = Database::connect();
        // household_members has ON DELETE CASCADE so this is handled by FK
        $stmt = $db->prepare('DELETE FROM residents WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT * FROM residents WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getAll(int $limit = 100, int $offset = 0): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare(
            'SELECT * FROM residents ORDER BY last_name, first_name LIMIT ? OFFSET ?'
        );
        $stmt->execute([$limit, $offset]);
        return $stmt->fetchAll();
    }

    public static function countAll(): int
    {
        $db = Database::connect();
        return (int) $db->query('SELECT COUNT(*) FROM residents')->fetchColumn();
    }

    public static function search(string $query): array
    {
        $db   = Database::connect();
        $like = '%' . $query . '%';
        $stmt = $db->prepare('
            SELECT * FROM residents
            WHERE first_name LIKE ? OR last_name LIKE ?
               OR middle_name LIKE ? OR address LIKE ?
            ORDER BY last_name, first_name
        ');
        $stmt->execute([$like, $like, $like, $like]);
        return $stmt->fetchAll();
    }

    public static function calculateAge(string $birthdate): int
    {
        $birth = new DateTime($birthdate);
        $today = new DateTime('today');
        return (int) $birth->diff($today)->y;
    }

    public static function validate(array $data): array
    {
        $errors = [];
        if (empty(trim($data['first_name'] ?? '')))  $errors[] = 'First name is required.';
        if (empty(trim($data['last_name']  ?? '')))  $errors[] = 'Last name is required.';
        if (empty($data['birthdate']))               $errors[] = 'Birthdate is required.';
        if (empty($data['sex']))                     $errors[] = 'Sex is required.';
        if (empty(trim($data['civil_status'] ?? ''))) $errors[] = 'Civil status is required.';
        if (empty(trim($data['address']    ?? '')))  $errors[] = 'Address is required.';
        return $errors;
    }
}
