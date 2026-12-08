<?php $pageTitle = 'Backup — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<h1 class="page-title mb-4">Backup &amp; Restore</h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="two-col">
    <div class="card">
        <div class="form-section-title">Backup</div>
        <p class="text-sm mb-2">
            Downloads one <strong>.zip</strong> file with every resident, household, certificate, user and setting,
            plus the resident photos, logos, seal and signature.
        </p>
        <p class="text-sm mb-4">
            Last downloaded:
            <strong><?= $lastBackup !== '' ? e(format_date($lastBackup, 'F j, Y g:i A')) : 'never' ?></strong>
            <?php if ($lastBackup === '' || strtotime($lastBackup) < strtotime('-7 days')): ?>
                <span class="badge badge-yellow">Due</span>
            <?php endif; ?>
        </p>
        <a href="index.php?page=backup&amp;action=download" class="btn btn-primary">⬇ Download Backup</a>
        <p class="form-hint mt-3">Save it to a USB drive or another computer. A backup that stays only on this PC is lost if the PC breaks.</p>
        <?php if ($copyDir !== ''): ?>
            <p class="form-hint">A copy is also saved to <code><?= e($copyDir) ?></code> (set in Settings).</p>
        <?php endif; ?>
    </div>

    <div class="card danger-zone">
        <div class="form-section-title">Restore</div>
        <p class="text-sm mb-2">
            Replaces <strong>all</strong> current data with a backup. Accepts the .zip files from this page and
            .sql backups from the older version. A copy of the current data is saved first.
        </p>
        <form method="POST" action="index.php?page=backup&amp;action=restore" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="backupFile">Backup file</label>
                <input type="file" id="backupFile" name="backup_file" accept=".zip,.sql" required class="form-control form-control-file">
                <div class="form-hint">Largest upload allowed on this PC: <?= e($uploadLimit) ?>.</div>
            </div>
            <div class="form-group">
                <label class="form-label" for="confirmRestore">Type <strong>RESTORE</strong> to confirm</label>
                <input type="text" id="confirmRestore" name="confirm" required autocomplete="off" class="form-control" style="max-width:200px;">
            </div>
            <button type="submit" class="btn btn-danger">↑ Restore Backup</button>
        </form>
    </div>
</div>

<div class="table-wrap mt-6">
    <div class="card-header">
        <span>Backups kept on this PC</span>
        <span class="text-sm text-muted">A daily automatic backup is made when someone opens the dashboard. The newest 14 are kept.</span>
    </div>
    <table class="table-stack">
        <thead><tr><th>File</th><th>Made</th><th>Size</th><th><span class="sr-only">Download</span></th></tr></thead>
        <tbody>
            <?php if (!$saved): ?>
                <tr class="empty-row"><td colspan="4">None yet.</td></tr>
            <?php else: foreach (array_slice($saved, 0, 30) as $b): ?>
                <tr>
                    <td data-label="File" class="td-mono"><?= e($b['name']) ?></td>
                    <td data-label="Made" class="text-sm"><?= e(date('M j, Y g:i A', $b['time'])) ?></td>
                    <td data-label="Size" class="text-sm"><?= e(number_format($b['size'] / 1048576, 1)) ?> MB</td>
                    <td class="td-actions"><a class="btn btn-sm btn-secondary" href="index.php?page=backup&amp;action=downloadSaved&amp;file=<?= urlencode($b['name']) ?>">Download</a></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
