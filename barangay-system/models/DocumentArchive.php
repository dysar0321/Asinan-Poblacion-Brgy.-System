<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class DocumentArchive
{
    public static function save(int $certificateId, string $finalHtml): void
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            INSERT INTO document_archives (certificate_id, final_html)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE final_html = VALUES(final_html)
        ');
        $stmt->execute([$certificateId, $finalHtml]);
    }

    public static function findByCertificate(int $certificateId): ?array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('SELECT * FROM document_archives WHERE certificate_id = ? LIMIT 1');
        $stmt->execute([$certificateId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByResident(int $residentId): array
    {
        $db   = Database::connect();
        $stmt = $db->prepare('
            SELECT da.id, da.certificate_id, da.created_at,
                   c.cert_number, c.cert_type, c.purpose, c.issued_at,
                   a.username AS issued_by_name
            FROM document_archives da
            JOIN certificates c ON c.id = da.certificate_id
            JOIN admins       a ON a.id = c.issued_by
            WHERE c.resident_id = ?
            ORDER BY da.created_at DESC
        ');
        $stmt->execute([$residentId]);
        return $stmt->fetchAll();
    }
}
