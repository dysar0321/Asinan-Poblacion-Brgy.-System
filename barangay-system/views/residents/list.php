<?php $pageTitle = 'Residents — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Residents</h1>
        <div class="page-sub"><?= number_format($total) ?> <?= $status === '' ? 'total' : e(strtolower($status)) ?><?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?></div>
    </div>
    <a href="index.php?page=residents&amp;action=add" class="btn btn-primary">+ Add Resident</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<form method="GET" action="index.php" class="search-bar" role="search">
    <input type="hidden" name="page" value="residents">
    <input type="hidden" name="action" value="index">
    <input type="search" name="q" value="<?= e($search) ?>" aria-label="Search residents"
           placeholder="Search by name (e.g. Juan Dela Cruz) or address" class="form-control">
    <select name="status" class="form-control search-select" aria-label="Status">
        <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
        <option value="Moved Out" <?= $status === 'Moved Out' ? 'selected' : '' ?>>Moved Out</option>
        <option value="Deceased" <?= $status === 'Deceased' ? 'selected' : '' ?>>Deceased</option>
        <option value="" <?= $status === '' ? 'selected' : '' ?>>Everyone</option>
    </select>
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search !== '' || $status !== 'Active'): ?>
        <a href="index.php?page=residents&amp;action=index" class="btn btn-secondary">Clear</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
    <table class="table-stack">
        <thead>
            <tr><th>Name</th><th>Age / Sex</th><th>Address</th><th>Tags</th><th><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody>
            <?php if (empty($residents)): ?>
                <tr class="empty-row">
                    <td colspan="5"><?= $search !== '' ? 'No residents found. Try fewer words or check the spelling.' : 'No residents yet.' ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($residents as $r): ?>
                    <tr>
                        <td data-label="Name">
                            <a href="index.php?page=residents&amp;action=view&amp;id=<?= (int) $r['id'] ?>" class="row-title"><?= e(name_last_first($r)) ?></a>
                            <?php if (($r['status'] ?? 'Active') !== 'Active'): ?>
                                <span class="badge badge-gray"><?= e($r['status']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Age / Sex"><?= Resident::calculateAge($r['birthdate']) ?> / <?= e($r['sex']) ?></td>
                        <td data-label="Address" class="td-truncate"><?= e($r['address']) ?></td>
                        <td data-label="Tags">
                            <?php if (Resident::isSenior($r)): ?><span class="badge badge-yellow">Senior</span> <?php endif; ?>
                            <?php if ($r['is_pwd']): ?><span class="badge badge-purple">PWD</span> <?php endif; ?>
                            <?php if ($r['is_solo_parent']): ?><span class="badge badge-pink">Solo Parent</span><?php endif; ?>
                        </td>
                        <td class="td-actions">
                            <a href="index.php?page=residents&amp;action=view&amp;id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-secondary">View</a>
                            <a href="index.php?page=residents&amp;action=edit&amp;id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
$pagerBase = 'index.php?page=residents&action=index&q=' . urlencode($search) . '&status=' . urlencode($status);
require __DIR__ . '/../layout/pagination.php';
?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
