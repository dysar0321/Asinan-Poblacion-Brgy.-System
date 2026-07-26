<?php $pageTitle = 'Certificate Records — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="page-header">
    <div class="page-title">Certificate Records</div>
    <a href="index.php?page=certificates&action=issue" class="btn btn-primary">+ Issue Certificate</a>
</div>

<form method="GET" action="index.php" class="search-bar">
    <input type="hidden" name="page" value="certificates">
    <input type="hidden" name="action" value="index">
    <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
           placeholder="Search by name, cert number, type, purpose..." class="form-control">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search): ?>
        <a href="index.php?page=certificates&action=index" class="btn btn-secondary">Clear</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Cert #</th><th>Resident</th><th>Type</th><th>Purpose</th><th>Issued</th><th>By</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php if (empty($certificates)): ?>
                <tr class="empty-row"><td colspan="7"><?= $search ? 'No results found.' : 'No certificates issued yet.' ?></td></tr>
            <?php else: ?>
                <?php foreach ($certificates as $c): ?>
                    <tr>
                        <td class="td-mono"><?= htmlspecialchars(substr($c['cert_type'],0,1).'-'.date('Y',strtotime($c['issued_at'])).'-'.str_pad((string)$c['cert_number'],4,'0',STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($c['last_name'].', '.$c['first_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-blue"><?= htmlspecialchars($c['cert_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="td-truncate"><?= htmlspecialchars($c['purpose'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-muted text-sm"><?= date('M j, Y', strtotime($c['issued_at'])) ?></td>
                        <td class="text-muted text-sm"><?= htmlspecialchars($c['issued_by_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a href="index.php?page=certificates&action=detail&id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-secondary">View</a>
                            <a href="index.php?page=certificates&action=reprint&id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-secondary">Print</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (!$search && $totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="index.php?page=certificates&action=index&p=<?= $i ?>" class="<?= $i===$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
