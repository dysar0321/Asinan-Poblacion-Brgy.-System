<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Certificate
{
    public const TYPES = ['Clearance', 'Residency', 'Indigency', 'FirstTimeJobSeeker', 'OathOfUndertaking'];

    /** Marker put in the preview where the control number goes; replaced on finalize. */
    public const NUMBER_MARKER_CLASS = 'cert-control-no';

    /** Number the next certificate of this type is likely to get (for the preview only). */
    public static function nextNumber(string $type): int
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT MAX(cert_number) FROM certificates
            WHERE cert_type = ? AND COALESCE(cert_year, YEAR(issued_at)) = YEAR(NOW())
        ');
        $stmt->execute([$type]);
        $max = $stmt->fetchColumn();
        return $max === null ? 1 : (int) $max + 1;
    }

    /**
     * Save a certificate and return its id.
     *
     * The number is chosen here, inside the caller's transaction, with the
     * rows locked, so two people issuing at the same time never get the same
     * number. The database also has a unique rule as a last line of defence.
     */
    public static function issue(
        int    $residentId,
        string $type,
        string $purpose,
        array  $extraFields,
        int    $adminId,
        ?string $orNumber = null,
        ?float $fee = null
    ): int {
        $db   = Database::connect();
        $year = (int) date('Y');

        for ($attempt = 1; ; $attempt++) {
            $stmt = $db->prepare('
                SELECT COALESCE(MAX(cert_number), 0) FROM certificates
                WHERE cert_type = ? AND cert_year = ? FOR UPDATE
            ');
            $stmt->execute([$type, $year]);
            $number = (int) $stmt->fetchColumn() + 1;

            try {
                $db->prepare('
                    INSERT INTO certificates
                        (cert_number, cert_year, cert_type, resident_id, purpose, or_number, fee, extra_fields, issued_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ')->execute([
                    $number, $year, $type, $residentId, $purpose,
                    $orNumber !== '' ? $orNumber : null,
                    $fee,
                    json_encode($extraFields, JSON_UNESCAPED_UNICODE),
                    $adminId,
                ]);
                return (int) $db->lastInsertId();
            } catch (PDOException $e) {
                // 23000 = duplicate number (someone else got it first): try the next one.
                if ($e->getCode() !== '23000' || $attempt >= 5 || stripos($e->getMessage(), 'uq_cert_number') === false) {
                    throw $e;
                }
            }
        }
    }

    /** "C-2026-0001" style control number. */
    public static function formatNumber(string $type, $year, $number): string
    {
        return strtoupper(substr($type, 0, 1)) . '-' . (int) $year . '-' . str_pad((string) (int) $number, 4, '0', STR_PAD_LEFT);
    }

    /** Control number for a certificate row (uses issued_at for rows from the old version). */
    public static function numberOf(array $row): string
    {
        $year = !empty($row['cert_year']) ? $row['cert_year'] : date('Y', strtotime((string) $row['issued_at']));
        return self::formatNumber((string) $row['cert_type'], $year, $row['cert_number']);
    }

    /** Put the real control number into the finalized HTML. */
    public static function stampNumber(string $html, string $controlNumber): string
    {
        return (string) preg_replace(
            '#(<span[^>]*class="[^"]*\b' . self::NUMBER_MARKER_CLASS . '\b[^"]*"[^>]*>).*?(</span>)#is',
            '${1}' . htmlspecialchars($controlNumber, ENT_QUOTES, 'UTF-8') . '${2}',
            $html
        );
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT c.*, r.first_name, r.last_name, r.middle_name, r.address,
                   r.birthdate, r.sex, r.civil_status, r.citizenship, r.photo_path,
                   a.username AS issued_by_name, a.full_name AS issued_by_full_name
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
        return self::search('', $limit, $offset);
    }

    public static function countAll(): int
    {
        return (int) Database::connect()->query('SELECT COUNT(*) FROM certificates')->fetchColumn();
    }

    /**
     * Search by resident name, control number (C-2026-0001 or 0001), type, purpose, OR number or user.
     * Filters: type, from, to (Y-m-d).
     */
    public static function search(string $query, int $limit = 1000, int $offset = 0, array $filters = []): array
    {
        [$where, $params] = self::searchWhere($query, $filters);
        $stmt = Database::connect()->prepare("
            SELECT c.id, c.cert_number, c.cert_year, c.cert_type, c.purpose, c.or_number, c.fee, c.issued_at,
                   r.first_name, r.middle_name, r.last_name, a.username AS issued_by_name
            FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            $where
            ORDER BY c.issued_at DESC, c.id DESC
            LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countSearch(string $query, array $filters = []): int
    {
        [$where, $params] = self::searchWhere($query, $filters);
        $stmt = Database::connect()->prepare("
            SELECT COUNT(*) FROM certificates c
            JOIN residents r ON r.id = c.resident_id
            JOIN admins    a ON a.id = c.issued_by
            $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private static function searchWhere(string $query, array $filters): array
    {
        $conds  = [];
        $params = [];
        $query  = trim($query);

        if ($query !== '' && preg_match('/^([A-Za-z])-(\d{4})-(\d+)$/', $query, $m)) {
            // Exact control number like C-2026-0001
            $conds[] = 'LEFT(c.cert_type, 1) = ? AND COALESCE(c.cert_year, YEAR(c.issued_at)) = ? AND c.cert_number = ?';
            array_push($params, strtoupper($m[1]), (int) $m[2], (int) $m[3]);
        } elseif ($query !== '') {
            foreach (array_slice(preg_split('/[\s,]+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6) as $w) {
                $like = '%' . addcslashes($w, '%_\\') . '%';
                $conds[] = "(CONCAT_WS(' ', r.first_name, r.middle_name, r.last_name) LIKE ?
                            OR c.cert_type LIKE ? OR c.purpose LIKE ? OR c.or_number LIKE ? OR a.username LIKE ?
                            OR c.cert_number = ?)";
                array_push($params, $like, $like, $like, $like, $like, ctype_digit($w) ? (int) $w : -1);
            }
        }
        if (!empty($filters['type']) && in_array($filters['type'], self::TYPES, true)) {
            $conds[]  = 'c.cert_type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['from'])) {
            $conds[]  = 'c.issued_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $conds[]  = 'c.issued_at <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }
        return [$conds ? 'WHERE ' . implode(' AND ', $conds) : '', $params];
    }

    public static function getByResident(int $residentId): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT c.id, c.cert_number, c.cert_year, c.cert_type, c.purpose, c.issued_at,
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
