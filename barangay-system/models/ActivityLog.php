<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Records who did what, so actions can be traced to a person.
 * Logging never stops the action it describes: failures are only written to the error log.
 */
class ActivityLog
{
    public static function record(string $action, ?string $entity = null, ?int $entityId = null, string $details = ''): void
    {
        try {
            $stmt = Database::connect()->prepare('
                INSERT INTO activity_log (admin_id, username, action, entity, entity_id, details)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                !empty($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null,
                $_SESSION['username'] ?? null,
                $action,
                $entity,
                $entityId,
                mb_substr($details, 0, 500),
            ]);
        } catch (Throwable $e) {
            error_log('ActivityLog: ' . $e->getMessage());
        }
    }

    /** Same as record() but for actions done before a session exists (e.g. failed logins). */
    public static function recordFor(string $username, string $action, string $details = ''): void
    {
        try {
            Database::connect()->prepare('
                INSERT INTO activity_log (admin_id, username, action, details) VALUES (NULL, ?, ?, ?)
            ')->execute([mb_substr($username, 0, 50), $action, mb_substr($details, 0, 500)]);
        } catch (Throwable $e) {
            error_log('ActivityLog: ' . $e->getMessage());
        }
    }

    public static function search(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = self::where($filters);
        $stmt = Database::connect()->prepare("
            SELECT * FROM activity_log $where ORDER BY id DESC LIMIT $limit OFFSET $offset
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function count(array $filters): int
    {
        [$where, $params] = self::where($filters);
        $stmt = Database::connect()->prepare("SELECT COUNT(*) FROM activity_log $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function usernames(): array
    {
        return Database::connect()
            ->query('SELECT DISTINCT username FROM activity_log WHERE username IS NOT NULL ORDER BY username')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    private static function where(array $f): array
    {
        $sql = [];
        $params = [];
        if (!empty($f['username'])) {
            $sql[] = 'username = ?';
            $params[] = $f['username'];
        }
        if (!empty($f['q'])) {
            $sql[] = '(action LIKE ? OR details LIKE ? OR entity LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (!empty($f['from'])) {
            $sql[] = 'created_at >= ?';
            $params[] = $f['from'] . ' 00:00:00';
        }
        if (!empty($f['to'])) {
            $sql[] = 'created_at <= ?';
            $params[] = $f['to'] . ' 23:59:59';
        }
        return [$sql ? 'WHERE ' . implode(' AND ', $sql) : '', $params];
    }
}
