<?php $pageTitle = 'Dashboard — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <div class="page-sub">Welcome back, <strong><?= e(Auth::displayName()) ?></strong> · <?= date('l, F j, Y') ?></div>
    </div>
    <div class="btn-row">
        <a href="index.php?page=certificates&amp;action=issue" class="btn btn-primary">+ Issue Certificate</a>
        <a href="index.php?page=residents&amp;action=add" class="btn btn-secondary">+ Add Resident</a>
    </div>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<?php if ($backupDue): ?>
    <div class="alert alert-warning">
        <div>
            <?= $backupAge === null ? 'No backup has been downloaded yet.' : 'The last backup was downloaded ' . $backupAge . ' days ago.' ?>
            Keep a copy outside this PC (USB drive or another computer).
            <a href="index.php?page=backup&amp;action=index"><strong>Download a backup now</strong></a>
        </div>
    </div>
<?php endif; ?>
<?php if ($setupNeeded): ?>
    <div class="alert alert-info">
        <div>The Punong Barangay name, signature and logos are not set yet, so certificates will have blanks.
            <a href="index.php?page=settings&amp;action=index"><strong>Open Settings</strong></a></div>
    </div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="stat-grid">
    <a href="index.php?page=residents&amp;action=index" class="stat-card">
        <div class="stat-value"><?= number_format($stats['total']) ?></div>
        <div class="stat-label">Active Residents</div>
        <?php if ($stats['inactive']): ?><div class="stat-note"><?= number_format($stats['inactive']) ?> moved out / deceased</div><?php endif; ?>
    </a>
    <a href="index.php?page=households&amp;action=index" class="stat-card">
        <div class="stat-value"><?= number_format($stats['households']) ?></div>
        <div class="stat-label">Households</div>
    </a>
    <div class="stat-card">
        <div class="stat-split">
            <div><div class="stat-value"><?= number_format($stats['male']) ?></div><div class="stat-label">Male</div></div>
            <div class="divider">/</div>
            <div><div class="stat-value pink"><?= number_format($stats['female']) ?></div><div class="stat-label">Female</div></div>
        </div>
        <div class="stat-label mt-1">Population by Sex · <?= number_format($stats['voters']) ?> voters</div>
    </div>
    <div class="stat-card">
        <div class="stat-split">
            <a href="index.php?page=reports&amp;action=generate&amp;type=senior"><div class="stat-value yellow"><?= number_format($stats['senior']) ?></div><div class="stat-label">Senior</div></a>
            <div class="divider">/</div>
            <a href="index.php?page=reports&amp;action=generate&amp;type=pwd"><div class="stat-value purple"><?= number_format($stats['pwd']) ?></div><div class="stat-label">PWD</div></a>
            <div class="divider">/</div>
            <a href="index.php?page=reports&amp;action=generate&amp;type=solo_parent"><div class="stat-value pink"><?= number_format($stats['soloParent']) ?></div><div class="stat-label">Solo</div></a>
        </div>
        <div class="stat-label mt-1">Special Tags</div>
    </div>
</div>

<div class="stat-strip">
    Certificates issued today: <strong><?= number_format($stats['certsToday']) ?></strong>
    · this month: <strong><?= number_format($stats['certsMonth']) ?></strong>
</div>

<!-- Recent Certificates -->
<div class="table-wrap">
    <div class="card-header">
        <span>Recent Certificate Issuances</span>
        <a href="index.php?page=certificates&amp;action=index" class="text-sm">View all</a>
    </div>
    <table class="table-stack">
        <thead>
            <tr><th>Control No.</th><th>Resident</th><th>Type</th><th>Purpose</th><th>Issued</th></tr>
        </thead>
        <tbody>
            <?php if (empty($recent)): ?>
                <tr class="empty-row"><td colspan="5">No certificates issued yet.</td></tr>
            <?php else: ?>
                <?php foreach ($recent as $c): ?>
                    <tr>
                        <td data-label="Control No." class="td-mono"><a href="index.php?page=certificates&amp;action=detail&amp;id=<?= (int) $c['id'] ?>"><?= e(Certificate::numberOf($c)) ?></a></td>
                        <td data-label="Resident"><?= e($c['last_name'] . ', ' . $c['first_name']) ?></td>
                        <td data-label="Type"><span class="badge badge-blue"><?= e(cert_type_label($c['cert_type'])) ?></span></td>
                        <td data-label="Purpose" class="td-truncate"><?= e($c['purpose']) ?></td>
                        <td data-label="Issued" class="text-muted text-sm"><?= e(format_date($c['issued_at'], 'M j, Y')) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
