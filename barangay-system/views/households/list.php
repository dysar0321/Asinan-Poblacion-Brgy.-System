<?php $pageTitle = 'Households — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="page-header">
    <div class="page-title">Households</div>
    <a href="index.php?page=households&action=create" class="btn btn-primary">+ Add Household</a>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Household Head</th><th>Address</th><th>Members</th><th>Actions</th></tr></thead>
        <tbody>
            <?php if (empty($households)): ?>
                <tr class="empty-row"><td colspan="5">No households yet.</td></tr>
            <?php else: ?>
                <?php foreach ($households as $h): ?>
                    <tr>
                        <td class="text-muted"><?= (int) $h['id'] ?></td>
                        <td><strong><?= htmlspecialchars($h['last_name'] . ', ' . $h['first_name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td class="td-truncate"><?= htmlspecialchars($h['address'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge badge-blue"><?= (int) $h['member_count'] ?></span></td>
                        <td><a href="index.php?page=households&action=view&id=<?= (int) $h['id'] ?>" class="btn btn-sm btn-secondary">View</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
