<?php $pageTitle = 'Residents — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="page-header">
    <div class="page-title">Residents</div>
    <a href="index.php?page=residents&action=add" class="btn btn-primary">+ Add Resident</a>
</div>

<form method="GET" action="index.php" class="search-bar">
    <input type="hidden" name="page" value="residents">
    <input type="hidden" name="action" value="index">
    <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
           placeholder="Search by name or address..." class="form-control">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if ($search): ?>
        <a href="index.php?page=residents&action=index" class="btn btn-secondary">Clear</a>
    <?php endif; ?>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Name</th><th>Age / Sex</th><th>Address</th><th>Tags</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($residents)): ?>
                <tr class="empty-row">
                    <td colspan="5"><?= $search ? 'No residents found.' : 'No residents yet.' ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($residents as $r): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'] . ' ' . ($r['middle_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= Resident::calculateAge($r['birthdate']) ?> / <?= htmlspecialchars($r['sex'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="td-truncate"><?= htmlspecialchars($r['address'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($r['is_senior']): ?><span class="badge badge-yellow">Senior</span> <?php endif; ?>
                            <?php if ($r['is_pwd']): ?><span class="badge badge-purple">PWD</span> <?php endif; ?>
                            <?php if ($r['is_solo_parent']): ?><span class="badge badge-pink">Solo Parent</span><?php endif; ?>
                        </td>
                        <td>
                            <a href="index.php?page=residents&action=view&id=<?= $r['id'] ?>" class="btn btn-sm btn-secondary">View</a>
                            <a href="index.php?page=residents&action=edit&id=<?= $r['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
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
            <a href="index.php?page=residents&action=index&p=<?= $i ?>"
               class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
