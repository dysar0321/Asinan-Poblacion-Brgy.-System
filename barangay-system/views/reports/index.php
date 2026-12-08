<?php $pageTitle = 'Reports — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Reports</h1>
        <div class="page-sub">Resident lists include Active residents only. Print them, or download for Excel.</div>
    </div>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="report-grid">
    <?php
    $reports = [
        ['type' => 'residents',   'label' => 'Resident List',         'icon' => '👥'],
        ['type' => 'households',  'label' => 'Household List',        'icon' => '🏠'],
        ['type' => 'senior',      'label' => 'Senior Citizen List',   'icon' => '👴', 'note' => 'Age 60 and over'],
        ['type' => 'pwd',         'label' => 'PWD List',              'icon' => '♿'],
        ['type' => 'solo_parent', 'label' => 'Solo Parent List',      'icon' => '👨‍👧'],
        ['type' => 'voters',      'label' => 'Registered Voter List', 'icon' => '🗳️'],
    ];
    foreach ($reports as $r): ?>
        <div class="card report-card">
            <div class="report-icon" aria-hidden="true"><?= $r['icon'] ?></div>
            <div class="report-name"><?= e($r['label']) ?></div>
            <?php if (!empty($r['note'])): ?><div class="text-muted text-sm"><?= e($r['note']) ?></div><?php endif; ?>
            <div class="btn-row mt-3" style="justify-content:center;">
                <a href="index.php?page=reports&amp;action=generate&amp;type=<?= $r['type'] ?>" class="btn btn-sm btn-primary">Print</a>
                <a href="index.php?page=reports&amp;action=export&amp;type=<?= $r['type'] ?>" class="btn btn-sm btn-secondary">Excel (CSV)</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<form method="GET" action="index.php" class="card mt-6 card-wide">
    <input type="hidden" name="page" value="reports">
    <input type="hidden" name="type" value="certificates">
    <div class="form-section-title">📄 Certificate Issuance Report</div>
    <div class="form-row form-row-3">
        <div class="form-group">
            <label class="form-label" for="rFrom">From</label>
            <input type="date" id="rFrom" name="from" class="form-control" value="<?= date('Y-m-01') ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="rTo">To</label>
            <input type="date" id="rTo" name="to" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label class="form-label" for="rType">Type</label>
            <select id="rType" name="cert_type" class="form-control">
                <option value="">All types</option>
                <?php foreach ($certTypes as $t): ?><option value="<?= e($t) ?>"><?= e(cert_type_label($t)) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-hint mb-2">Clear both dates to include every certificate ever issued.</div>
    <div class="btn-row">
        <button type="submit" name="action" value="generate" class="btn btn-primary">Print</button>
        <button type="submit" name="action" value="export" class="btn btn-secondary">Excel (CSV)</button>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
