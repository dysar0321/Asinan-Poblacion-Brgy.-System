<?php $pageTitle = 'Settings — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<h1 class="page-title mb-4">Barangay Settings</h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<form method="POST" action="index.php?page=settings&amp;action=save" enctype="multipart/form-data" class="card card-wide">
    <?= csrf_field() ?>

    <div class="form-section">
        <div class="form-section-title">Barangay Information (printed on certificates and reports)</div>
        <div class="form-group">
            <label class="form-label" for="s_barangay_name">Barangay Name</label>
            <input type="text" id="s_barangay_name" name="barangay_name" class="form-control" maxlength="100"
                   value="<?= e($settings['barangay_name'] ?? '') ?>" placeholder="e.g. Barangay Asinan Poblacion">
        </div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label" for="s_municipality">Municipality / City</label>
                <input type="text" id="s_municipality" name="municipality" class="form-control" maxlength="100" value="<?= e($settings['municipality'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="s_province">Province</label>
                <input type="text" id="s_province" name="province" class="form-control" maxlength="100" value="<?= e($settings['province'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="s_captain">Punong Barangay (Captain) Name</label>
                <input type="text" id="s_captain" name="captain_name" class="form-control" maxlength="100" value="<?= e($settings['captain_name'] ?? '') ?>" placeholder="e.g. Hon. Juan D. Santos">
            </div>
            <div class="form-group">
                <label class="form-label" for="s_secretary">Barangay Secretary Name</label>
                <input type="text" id="s_secretary" name="secretary_name" class="form-control" maxlength="100" value="<?= e($settings['secretary_name'] ?? '') ?>">
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Images</div>
        <div class="image-settings">
        <?php foreach (SettingsController::IMAGE_FIELDS as $input => $f):
            $path = $settings[$f['key']] ?? '';
            $has  = Upload::exists($path); ?>
            <div class="image-setting">
                <div class="image-preview">
                    <?php if ($has): ?>
                        <img src="<?= e($path) ?>" alt="Current <?= e(strtolower(strtok($f['label'], '('))) ?>">
                    <?php else: ?>
                        <span class="text-muted text-sm">Not set</span>
                    <?php endif; ?>
                </div>
                <div class="image-input">
                    <label class="form-label" for="img_<?= e($input) ?>"><?= e($f['label']) ?></label>
                    <input type="file" id="img_<?= e($input) ?>" name="<?= e($input) ?>" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control form-control-file">
                    <div class="form-hint">JPG, PNG, GIF or WEBP, up to 5 MB.<?= $has ? ' Leave blank to keep the current one.' : '' ?></div>
                    <?php if ($has): ?>
                        <label class="form-check mt-1"><input type="checkbox" name="remove_<?= e($input) ?>" value="1"> Remove this image</label>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Backups</div>
        <div class="form-group">
            <label class="form-label" for="s_copydir">Extra backup folder (optional)</label>
            <input type="text" id="s_copydir" name="backup_copy_dir" class="form-control" maxlength="255"
                   value="<?= e($settings['backup_copy_dir'] ?? '') ?>" placeholder="e.g. E:\BarangayBackups">
            <div class="form-hint">If set, every backup (including the daily automatic one) is also copied here, for example to a USB drive.</div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Save Settings</button>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
