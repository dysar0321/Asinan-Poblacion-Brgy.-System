<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/Flash.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class SettingsController
{
    public const TEXT_FIELDS = [
        'barangay_name'   => ['label' => 'Barangay Name', 'max' => 100],
        'municipality'    => ['label' => 'Municipality / City', 'max' => 100],
        'province'        => ['label' => 'Province', 'max' => 100],
        'captain_name'    => ['label' => 'Punong Barangay (Captain) Name', 'max' => 100],
        'secretary_name'  => ['label' => 'Barangay Secretary Name', 'max' => 100],
        'backup_copy_dir' => ['label' => 'Extra backup folder', 'max' => 255],
    ];

    public const IMAGE_FIELDS = [
        'barangay_logo'         => ['key' => 'barangay_logo_path',         'label' => 'Barangay Logo (left side of the header)'],
        'bagong_pilipinas_logo' => ['key' => 'bagong_pilipinas_logo_path', 'label' => 'Bagong Pilipinas Logo (right side of the header)'],
        'official_seal'         => ['key' => 'official_seal_path',         'label' => 'Official Seal (faint watermark behind the text)'],
        'chairman_signature'    => ['key' => 'chairman_signature_path',    'label' => 'Punong Barangay Signature (PNG with a clear background works best)'],
    ];

    public function index(): void
    {
        $settings = Settings::getAll();
        require __DIR__ . '/../views/settings/index.php';
    }

    public function save(): void
    {
        require_post('page=settings&action=index');

        $before = Settings::getAll();
        $errors = [];
        foreach (self::TEXT_FIELDS as $field => $meta) {
            $value = trim((string) ($_POST[$field] ?? ''));
            if (mb_strlen($value) > $meta['max']) {
                $errors[] = $meta['label'] . ' is too long.';
                continue;
            }
            if ($field === 'barangay_name' && $value === '') {
                $errors[] = 'Barangay name cannot be empty.';
                continue;
            }
            Settings::set($field, $value);
        }

        $changed = [];
        foreach (self::IMAGE_FIELDS as $input => $meta) {
            if (!empty($_POST['remove_' . $input])) {
                Settings::set($meta['key'], '');
                $changed[] = $meta['key'] . ' removed';
                continue;
            }
            $path = Upload::image($_FILES[$input] ?? null, $meta['label']);
            if ($path === false) {
                $errors[] = Upload::$lastError;
            } elseif (is_string($path)) {
                Settings::set($meta['key'], $path);
                $changed[] = $meta['key'];
            }
        }
        // Replaced images stay on disk: certificates issued earlier still show them.

        foreach (array_keys(self::TEXT_FIELDS) as $f) {
            if ((string) ($before[$f] ?? '') !== trim((string) ($_POST[$f] ?? ''))) {
                $changed[] = $f;
            }
        }
        if ($changed) {
            ActivityLog::record('settings_saved', 'settings', null, implode(', ', array_unique($changed)));
        }

        if ($errors) {
            Flash::set('error', implode(' ', $errors));
        } else {
            Flash::set('success', 'Settings saved.');
        }
        redirect('page=settings&action=index');
    }
}
