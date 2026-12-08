<?php $pageTitle = 'Households — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Households</h1>
        <div class="page-sub"><?= number_format($total) ?> household<?= $total === 1 ? '' : 's' ?><?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?></div>
    </div>
    <a href="index.php?page=households&amp;action=create" class="btn btn-primary">+ Add Household</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<form method="GET" action="index.php" class="search-bar" role="search">
    <input type="hidden" name="page" value="households">
    <input type="hidden" name="action" value="index">
    <input type="search" name="q" value="<?= e($search) ?>" class="form-control" aria-label="Search households"
           placeholder="Search by head's name, address or household number">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search !== ''): ?><a href="index.php?page=households&amp;action=index" class="btn btn-secondary">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
    <table class="table-stack">
        <thead><tr><th>#</th><th>Household Head</th><th>Address</th><th>Members</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
            <?php if (empty($households)): ?>
                <tr class="empty-row"><td colspan="5"><?= $search !== '' ? 'No households found.' : 'No households yet.' ?></td></tr>
            <?php else: ?>
                <?php foreach ($households as $h): ?>
                    <tr>
                        <td data-label="#" class="text-muted"><?= (int) $h['id'] ?></td>
                        <td data-label="Head"><a class="row-title" href="index.php?page=households&amp;action=view&amp;id=<?= (int) $h['id'] ?>"><?= e($h['last_name'] . ', ' . $h['first_name']) ?></a></td>
                        <td data-label="Address" class="td-truncate"><?= e($h['address']) ?></td>
                        <td data-label="Members"><span class="badge badge-blue"><?= (int) $h['member_count'] ?></span></td>
                        <td class="td-actions">
                            <a href="index.php?page=households&amp;action=view&amp;id=<?= (int) $h['id'] ?>" class="btn btn-sm btn-secondary">View</a>
                            <a href="index.php?page=households&amp;action=edit&amp;id=<?= (int) $h['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php $pagerBase = 'index.php?page=households&action=index&q=' . urlencode($search); require __DIR__ . '/../layout/pagination.php'; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
