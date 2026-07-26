<?php $pageTitle = 'Backup — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="page-title mb-4">Database Backup &amp; Restore</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;max-width:700px;">

    <div class="card">
        <div class="form-section-title" style="margin-bottom:12px;">Backup</div>
        <p class="text-muted text-sm" style="margin-bottom:14px;">
            Download a full SQL dump of all resident, household, certificate, and settings data.
        </p>
        <a href="index.php?page=backup&action=download" class="btn btn-primary">⬇ Download Backup</a>
    </div>

    <div class="card">
        <div class="form-section-title" style="margin-bottom:12px;">Restore</div>
        <p class="text-muted text-sm" style="margin-bottom:14px;">
            Upload a previously exported SQL file. This will replace all current data.
        </p>
        <form method="POST" action="index.php?page=backup&action=restore"
              enctype="multipart/form-data"
              onsubmit="return confirm('This will overwrite all current data. Are you sure?')">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <input type="file" name="sql_file" accept=".sql" required class="form-control" style="width:auto;">
            </div>
            <button type="submit" class="btn btn-danger">↑ Restore Database</button>
        </form>
    </div>

</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
