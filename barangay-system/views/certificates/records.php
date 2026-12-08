<?php $pageTitle = 'Certificate Records — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php $filtered = $search !== '' || $filters['type'] !== '' || $filters['from'] !== '' || $filters['to'] !== ''; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Certificate Records</h1>
        <div class="page-sub"><?= number_format($total) ?> certificate<?= $total === 1 ? '' : 's' ?><?= $filtered ? ' found' : ' issued' ?></div>
    </div>
    <a href="index.php?page=certificates&amp;action=issue" class="btn btn-primary">+ Issue Certificate</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<form method="GET" action="index.php" class="search-bar search-bar-wrap" role="search">
    <input type="hidden" name="page" value="certificates">
    <input type="hidden" name="action" value="index">
    <input type="search" name="q" value="<?= e($search) ?>" class="form-control" aria-label="Search certificates"
           placeholder="Name, control no. (C-2026-0001), purpose, O.R. no.">
    <select name="type" class="form-control search-select" aria-label="Type">
        <option value="">All types</option>
        <?php foreach ($certTypes as $t): ?>
            <option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e(cert_type_label($t)) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="inline-label">From <input type="date" name="from" value="<?= e($filters['from']) ?>" class="form-control"></label>
    <label class="inline-label">To <input type="date" name="to" value="<?= e($filters['to']) ?>" class="form-control"></label>
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($filtered): ?><a href="index.php?page=certificates&amp;action=index" class="btn btn-secondary">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
    <table class="table-stack">
        <thead>
            <tr><th>Control No.</th><th>Resident</th><th>Type</th><th>Purpose</th><th>Issued</th><th>By</th><th><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody>
            <?php if (empty($certificates)): ?>
                <tr class="empty-row"><td colspan="7"><?= $filtered ? 'No certificates match.' : 'No certificates issued yet.' ?></td></tr>
            <?php else: ?>
                <?php foreach ($certificates as $c): ?>
                    <tr>
                        <td data-label="Control No." class="td-mono"><?= e(Certificate::numberOf($c)) ?></td>
                        <td data-label="Resident"><?= e($c['last_name'] . ', ' . $c['first_name']) ?></td>
                        <td data-label="Type"><span class="badge badge-blue"><?= e(cert_type_label($c['cert_type'])) ?></span></td>
                        <td data-label="Purpose" class="td-truncate"><?= e($c['purpose']) ?></td>
                        <td data-label="Issued" class="text-muted text-sm"><?= e(format_date($c['issued_at'], 'M j, Y')) ?></td>
                        <td data-label="By" class="text-muted text-sm"><?= e($c['issued_by_name']) ?></td>
                        <td class="td-actions">
                            <a href="index.php?page=certificates&amp;action=detail&amp;id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-secondary">View</a>
                            <a href="index.php?page=certificates&amp;action=reprint&amp;id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-secondary">Print</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
$pagerBase = 'index.php?page=certificates&action=index&q=' . urlencode($search) . '&type=' . urlencode($filters['type'])
           . '&from=' . urlencode($filters['from']) . '&to=' . urlencode($filters['to']);
require __DIR__ . '/../layout/pagination.php';
?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
