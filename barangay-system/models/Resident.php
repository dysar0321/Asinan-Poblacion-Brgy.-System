<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Resident
{
    public const STATUSES       = ['Active', 'Moved Out', 'Deceased'];
    public const CIVIL_STATUSES = ['Single', 'Married', 'Widowed', 'Separated', 'Annulled'];
    public const SENIOR_AGE     = 60;

    /** SQL condition for "is a senior citizen", worked out from the birthdate. */
    public const SENIOR_SQL = 'TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= 60';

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
        $id = (int) $db->lastInsertId();
        if (isset($data['status'])) {
            self::setStatus($id, (string) $data['status']);
        }
        return $id;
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
        if (isset($data['status'])) {
            self::setStatus($id, (string) $data['status']);
        }
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException("Unknown status $status");
        }
        Database::connect()->prepare('UPDATE residents SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public static function delete(int $id): void
    {
        $db = Database::connect();
        // household_members has ON DELETE CASCADE so this is handled by FK
        $stmt = $db->prepare('DELETE FROM residents WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function certificateCount(int $id): int
    {
        $stmt = Database::connect()->prepare('SELECT COUNT(*) FROM certificates WHERE resident_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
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

    /**
     * Search by full name ("Juan Dela Cruz", "Dela Cruz, Juan"), part of a name or address.
     * $status: a status, or '' for everyone.
     */
    public static function search(string $query, int $limit = 1000, int $offset = 0, string $status = ''): array
    {
        [$where, $params] = self::searchWhere($query, $status);
        $stmt = Database::connect()->prepare(
            "SELECT * FROM residents $where ORDER BY last_name, first_name LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countSearch(string $query, string $status = ''): int
    {
        [$where, $params] = self::searchWhere($query, $status);
        $stmt = Database::connect()->prepare("SELECT COUNT(*) FROM residents $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private static function searchWhere(string $query, string $status): array
    {
        $conds  = [];
        $params = [];
        if ($status !== '') {
            $conds[]  = 'status = ?';
            $params[] = $status;
        }
        // Every word typed must appear in the full name or the address.
        $words = preg_split('/[\s,]+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach (array_slice($words, 0, 6) as $w) {
            $conds[] = "(CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ? OR address LIKE ?)";
            $like = '%' . self::escapeLike($w) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        return [$conds ? 'WHERE ' . implode(' AND ', $conds) : '', $params];
    }

    /**
     * Quick lookup for pickers. Matches the start of any word of the name, so
     * "mar san" finds "Maria Reyes Santos". Best matches first.
     */
    public static function lookup(string $query, bool $activeOnly = true, int $limit = 15): array
    {
        $words = preg_split('/[\s,]+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (!$words) {
            return [];
        }
        $conds  = [];
        $params = [];
        if ($activeOnly) {
            $conds[] = "status = 'Active'";
        }
        foreach (array_slice($words, 0, 6) as $w) {
            $conds[]  = "CONCAT(' ', CONCAT_WS(' ', first_name, middle_name, last_name)) LIKE ?";
            $params[] = '% ' . self::escapeLike($w) . '%';
        }
        $sql = '
            SELECT r.id, r.first_name, r.middle_name, r.last_name, r.address, r.birthdate, r.sex, r.status,
                   (SELECT hm.household_id FROM household_members hm WHERE hm.resident_id = r.id LIMIT 1) AS household_id
            FROM residents r
            WHERE ' . implode(' AND ', $conds) . '
            ORDER BY (r.last_name = ? OR r.first_name = ?) DESC, r.last_name, r.first_name
            LIMIT ' . (int) $limit;
        $params[] = $words[0];
        $params[] = $words[0];
        $stmt = Database::connect()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Other residents with the same name and birthdate (likely duplicates). */
    public static function findDuplicates(string $first, string $last, string $birthdate, int $exceptId = 0): array
    {
        $stmt = Database::connect()->prepare('
            SELECT id, first_name, middle_name, last_name, address, birthdate FROM residents
            WHERE LOWER(first_name) = LOWER(?) AND LOWER(last_name) = LOWER(?) AND birthdate = ? AND id <> ?
        ');
        $stmt->execute([trim($first), trim($last), $birthdate, $exceptId]);
        return $stmt->fetchAll();
    }

    public static function calculateAge(string $birthdate): int
    {
        $birth = new DateTime($birthdate);
        $today = new DateTime('today');
        return (int) $birth->diff($today)->y;
    }

    public static function isSenior(array $r): bool
    {
        return !empty($r['birthdate']) && self::calculateAge($r['birthdate']) >= self::SENIOR_AGE;
    }

    /**
     * Check form data. Returns a list of messages (kept for older callers);
     * use validateFields() for messages keyed by field name.
     */
    public static function validate(array $data): array
    {
        return array_values(self::validateFields($data));
    }

    /** @return array<string,string> field => message */
    public static function validateFields(array $data): array
    {
        $errors = [];
        $first = trim((string) ($data['first_name'] ?? ''));
        $last  = trim((string) ($data['last_name'] ?? ''));

        if ($first === '') {
            $errors['first_name'] = 'First name is required.';
        } elseif (mb_strlen($first) > 100) {
            $errors['first_name'] = 'First name is too long (100 characters at most).';
        }
        if (mb_strlen((string) ($data['middle_name'] ?? '')) > 100) {
            $errors['middle_name'] = 'Middle name is too long (100 characters at most).';
        }
        if ($last === '') {
            $errors['last_name'] = 'Last name is required.';
        } elseif (mb_strlen($last) > 100) {
            $errors['last_name'] = 'Last name is too long (100 characters at most).';
        }

        $bd = (string) ($data['birthdate'] ?? '');
        if ($bd === '') {
            $errors['birthdate'] = 'Birthdate is required.';
        } else {
            $d = DateTime::createFromFormat('!Y-m-d', $bd);
            if (!$d || $d->format('Y-m-d') !== $bd) {
                $errors['birthdate'] = 'Enter the birthdate as a real date.';
            } elseif ($d > new DateTime('today')) {
                $errors['birthdate'] = 'The birthdate cannot be in the future.';
            } elseif ((int) $d->format('Y') < 1900) {
                $errors['birthdate'] = 'Please check the year of birth.';
            }
        }

        if (empty($data['sex'])) {
            $errors['sex'] = 'Sex is required.';
        } elseif (!in_array($data['sex'], ['Male', 'Female'], true)) {
            $errors['sex'] = 'Choose Male or Female.';
        }

        $cs = trim((string) ($data['civil_status'] ?? ''));
        if ($cs === '') {
            $errors['civil_status'] = 'Civil status is required.';
        } elseif (mb_strlen($cs) > 30) {
            $errors['civil_status'] = 'Civil status is too long.';
        }

        $addr = trim((string) ($data['address'] ?? ''));
        if ($addr === '') {
            $errors['address'] = 'Address is required.';
        } elseif (mb_strlen($addr) > 255) {
            $errors['address'] = 'Address is too long (255 characters at most).';
        }

        $phone = trim((string) ($data['contact_number'] ?? ''));
        if ($phone !== '') {
            $digits = preg_replace('/\D/', '', $phone);
            if (!preg_match('/^[0-9+()\-\s]+$/', $phone) || strlen($digits) < 7 || strlen($digits) > 15) {
                $errors['contact_number'] = 'Enter a phone number using digits only, for example 0917 123 4567.';
            }
        }

        if (mb_strlen((string) ($data['occupation'] ?? '')) > 100) {
            $errors['occupation'] = 'Occupation is too long (100 characters at most).';
        }
        if (mb_strlen((string) ($data['citizenship'] ?? '')) > 50) {
            $errors['citizenship'] = 'Citizenship is too long (50 characters at most).';
        }
        if (isset($data['status']) && !in_array($data['status'], self::STATUSES, true)) {
            $errors['status'] = 'Choose a valid status.';
        }
        return $errors;
    }

    private static function escapeLike(string $s): string
    {
        return addcslashes($s, '%_\\');
    }
}
