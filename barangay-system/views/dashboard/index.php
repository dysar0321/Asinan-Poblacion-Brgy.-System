<?php $pageTitle = 'Dashboard — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-sub">Welcome back, <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></div>
    </div>
</div>

<!-- Stat Cards -->
<div class="stat-grid">
    <a href="index.php?page=residents&action=index" class="stat-card" style="text-decoration:none;">
        <div class="stat-value"><?= number_format($stats['total']) ?></div>
        <div class="stat-label">Total Residents</div>
    </a>
    <a href="index.php?page=households&action=index" class="stat-card" style="text-decoration:none;">
        <div class="stat-value"><?= number_format($stats['households']) ?></div>
        <div class="stat-label">Total Households</div>
    </a>
    <div class="stat-card">
        <div class="stat-split">
            <div>
                <div class="stat-value"><?= number_format($stats['male']) ?></div>
                <div class="stat-label">Male</div>
            </div>
            <div class="divider">/</div>
            <div>
                <div class="stat-value pink"><?= number_format($stats['female']) ?></div>
                <div class="stat-label">Female</div>
            </div>
        </div>
        <div class="stat-label" style="margin-top:6px;">Population by Sex</div>
    </div>
    <div class="stat-card">
        <div class="stat-split">
            <div>
                <div class="stat-value yellow"><?= number_format($stats['senior']) ?></div>
                <div class="stat-label">Senior</div>
            </div>
            <div class="divider">/</div>
            <div>
                <div class="stat-value purple"><?= number_format($stats['pwd']) ?></div>
                <div class="stat-label">PWD</div>
            </div>
            <div class="divider">/</div>
            <div>
                <div class="stat-value pink"><?= number_format($stats['soloParent']) ?></div>
                <div class="stat-label">Solo</div>
            </div>
        </div>
        <div class="stat-label" style="margin-top:6px;">Special Tags</div>
    </div>
</div>

<!-- Recent Certificates -->
<div class="table-wrap">
    <div class="card-header">
        <span>Recent Certificate Issuances</span>
        <a href="index.php?page=certificates&action=index" class="text-sm">View all</a>
    </div>
    <table>
        <thead>
            <tr>
                <th>Cert #</th><th>Resident</th><th>Type</th><th>Purpose</th><th>Issued</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($recent)): ?>
                <tr class="empty-row"><td colspan="5">No certificates issued yet.</td></tr>
            <?php else: ?>
                <?php foreach ($recent as $c): ?>
                    <tr>
                        <td class="td-mono">
                            <?= htmlspecialchars($c['cert_type'][0] . '-' . date('Y', strtotime($c['issued_at'])) . '-' . str_pad((string)$c['cert_number'], 4, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td><?= htmlspecialchars($c['last_name'] . ', ' . $c['first_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-blue"><?= htmlspecialchars($c['cert_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="td-truncate"><?= htmlspecialchars($c['purpose'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-muted text-sm"><?= date('M j, Y', strtotime($c['issued_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
