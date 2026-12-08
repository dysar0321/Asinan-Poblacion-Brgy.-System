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
                   c.cert_number, c.cert_year, c.cert_type, c.purpose, c.issued_at,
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

    /**
     * Make an archived certificate safe and portable for display:
     *  - image links saved by the old version as http://host/folder/assets/uploads/x.png
     *    become assets/uploads/x.png, so they still work after the PC, folder or port changes
     *  - images whose file is missing (or that were never set) are hidden instead of
     *    printing a broken-image box with its label
     */
    public static function forDisplay(string $html): string
    {
        $html = (string) preg_replace('#(src=["\'])(?:https?:)?//[^"\']*?/(assets/uploads/[^"\'?\#]+)#i', '$1$2', $html);
        return TemplateEngine::removeEmptyImages($html);
    }

    /** Remove scripts and event handlers from edited certificate HTML before it is saved. */
    public static function sanitize(string $html): string
    {
        $html = (string) preg_replace('#<(script|iframe|object|embed|form)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = (string) preg_replace('#<(script|iframe|object|embed|form|input|button|textarea|select|link|meta\s+http-equiv)\b[^>]*>#is', '', $html);
        $html = (string) preg_replace('#\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = (string) preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1=$2#$2', $html);
        $html = (string) preg_replace('#\scontenteditable\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        return $html;
    }
}
