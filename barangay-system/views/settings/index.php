<?php $pageTitle = 'Settings — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="page-title mb-4">Barangay Settings</div>

<form method="POST" action="index.php?page=settings&action=save"
      enctype="multipart/form-data" class="card" style="max-width:600px;">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-section">
        <div class="form-section-title">Barangay Information</div>
        <div class="form-group">
            <label class="form-label">Barangay Name</label>
            <input type="text" name="barangay_name" class="form-control"
                   value="<?= htmlspecialchars($settings['barangay_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label">Barangay Captain Name</label>
                <input type="text" name="captain_name" class="form-control"
                       value="<?= htmlspecialchars($settings['captain_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Barangay Secretary Name</label>
                <input type="text" name="secretary_name" class="form-control"
                       value="<?= htmlspecialchars($settings['secretary_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Images</div>
        <?php
        $imageFields = [
            ['key' => 'barangay_logo_path',         'input' => 'barangay_logo',          'label' => 'Barangay Logo (left header seal)'],
            ['key' => 'bagong_pilipinas_logo_path',  'input' => 'bagong_pilipinas_logo',  'label' => 'Bagong Pilipinas Logo (right header logo)'],
            ['key' => 'official_seal_path',          'input' => 'official_seal',          'label' => 'Official Seal (watermark &amp; stamp)'],
            ['key' => 'chairman_signature_path',     'input' => 'chairman_signature',     'label' => 'Chairman / Captain Signature'],
        ];
        foreach ($imageFields as $f): ?>
            <div class="form-group">
                <label class="form-label"><?= htmlspecialchars($f['label'], ENT_QUOTES, 'UTF-8') ?></label>
                <?php if (!empty($settings[$f['key']])): ?>
                    <img src="<?= htmlspecialchars($settings[$f['key']], ENT_QUOTES, 'UTF-8') ?>"
                         style="width:60px;height:60px;object-fit:contain;border:1px solid #e2e8f0;border-radius:6px;display:block;margin-bottom:6px;">
                <?php endif; ?>
                <input type="file" name="<?= $f['input'] ?>" accept="image/*" class="form-control" style="width:auto;">
                <div class="text-muted text-sm mt-1">JPG, PNG, WEBP. Leave blank to keep current.</div>
            </div>
        <?php endforeach; ?>
    </div>

    <button type="submit" class="btn btn-primary">Save Settings</button>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
