<?php

declare(strict_types=1);

/**
 * Safe image uploads for photos, logos, seals and signatures.
 *
 * The saved file name is random and its extension comes from the detected
 * image type, never from the name the user sent, so a file called
 * "photo.php" can never be saved as a script.
 */
class Upload
{
    public const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    /** Detected type => extension */
    public const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    public static string $lastError = '';

    public static function dir(): string
    {
        return dirname(__DIR__) . '/assets/uploads';
    }

    /**
     * Save an uploaded image. Returns the path to store (assets/uploads/…),
     * null when nothing was uploaded, or false on error (see $lastError).
     *
     * @return string|false|null
     */
    public static function image(?array $file, string $label = 'Image')
    {
        self::$lastError = '';
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || empty($file['tmp_name'])) {
            return null;
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            || (int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            self::$lastError = "$label is too large. The limit is 5 MB.";
            return false;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            self::$lastError = "$label could not be uploaded. Please try again.";
            return false;
        }

        $ext = self::detectExtension($file['tmp_name']);
        if ($ext === null) {
            self::$lastError = "$label must be a JPG, PNG, GIF or WEBP picture.";
            return false;
        }

        if (!is_dir(self::dir())) {
            @mkdir(self::dir(), 0775, true);
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], self::dir() . '/' . $filename)) {
            self::$lastError = "$label could not be saved. Check that assets/uploads can be written to.";
            return false;
        }
        return 'assets/uploads/' . $filename;
    }

    /** Extension for a real image file, or null if it is not an allowed image. */
    public static function detectExtension(string $path): ?string
    {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!isset(self::TYPES[$mime])) {
            return null;
        }
        // Must also parse as an image, not just start with image bytes.
        if (@getimagesize($path) === false) {
            return null;
        }
        return self::TYPES[$mime];
    }

    /** Delete a previously uploaded file. Only touches files inside assets/uploads. */
    public static function delete(?string $relativePath): void
    {
        if (!$relativePath || !preg_match('#^assets/uploads/[A-Za-z0-9._-]+$#', $relativePath)) {
            return;
        }
        $full = dirname(__DIR__) . '/' . $relativePath;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    /** True when the stored path points to a file that exists. */
    public static function exists(?string $relativePath): bool
    {
        return $relativePath !== null && $relativePath !== ''
            && preg_match('#^assets/uploads/[A-Za-z0-9._-]+$#', $relativePath)
            && is_file(dirname(__DIR__) . '/' . $relativePath);
    }
}
