<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/Flash.php';

class SettingsController
{
    public function index(): void
    {
        Auth::requireAuth();
        $settings = Settings::getAll();
        require __DIR__ . '/../views/settings/index.php';
    }

    public function save(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=settings&action=index');
            exit;
        }
        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=settings&action=index');
            exit;
        }

        $textFields = ['barangay_name', 'captain_name', 'secretary_name'];
        foreach ($textFields as $field) {
            Settings::set($field, trim($_POST[$field] ?? ''));
        }

        $imageFields = [
            'barangay_logo'           => 'barangay_logo_path',
            'official_seal'           => 'official_seal_path',
            'chairman_signature'      => 'chairman_signature_path',
            'bagong_pilipinas_logo'   => 'bagong_pilipinas_logo_path',
        ];

        $uploadError = false;
        foreach ($imageFields as $inputName => $settingKey) {
            if (!empty($_FILES[$inputName]['tmp_name']) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
                $path = $this->handleImageUpload($_FILES[$inputName]);
                if ($path) {
                    Settings::set($settingKey, $path);
                } else {
                    $uploadError = true;
                }
            }
        }

        if (!$uploadError) {
            Flash::set('success', 'Settings saved successfully.');
        }
        header('Location: index.php?page=settings&action=index');
        exit;
    }

    private function handleImageUpload(array $file): ?string
    {
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mimeType, $allowed, true)) {
            Flash::set('error', 'Invalid image file type.');
            return null;
        }
        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = bin2hex(random_bytes(12)) . '.' . strtolower($ext);
        $dest     = __DIR__ . '/../assets/uploads/' . $filename;
        move_uploaded_file($file['tmp_name'], $dest);
        return 'assets/uploads/' . $filename;
    }
}
