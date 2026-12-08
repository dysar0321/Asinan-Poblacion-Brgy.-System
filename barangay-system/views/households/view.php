<?php $pageTitle = 'Household — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php $headId = (int) $household['household_head_id']; ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=households&amp;action=index">Households</a>
    <span>/</span> Household #<?= (int) $household['id'] ?>
</nav>

<div class="page-header">
    <div>
        <h1 class="page-title">Household #<?= (int) $household['id'] ?></h1>
        <div class="page-sub"><?= e($household['address']) ?></div>
    </div>
    <a href="index.php?page=households&amp;action=edit&amp;id=<?= (int) $household['id'] ?>" class="btn btn-secondary">Edit / Delete</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="split-grid">
    <div class="card">
        <div class="form-section-title">Household Head</div>
        <a href="index.php?page=residents&amp;action=view&amp;id=<?= $headId ?>" class="row-title">
            <?= e($household['last_name'] . ', ' . $household['first_name']) ?>
        </a>
        <div class="text-muted text-sm mt-2">Total members: <strong><?= count($members) ?></strong></div>
        <div class="text-muted text-sm mt-1">Created <?= e(format_date($household['created_at'])) ?></div>
    </div>

    <div class="stack">
        <div class="table-wrap">
            <div class="card-header">Members</div>
            <table class="table-stack">
                <thead><tr><th>Name</th><th>Age / Sex</th><th>Role</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr class="empty-row"><td colspan="4">No members yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($members as $m): $isHead = (int) $m['id'] === $headId; ?>
                            <tr>
                                <td data-label="Name">
                                    <a href="index.php?page=residents&amp;action=view&amp;id=<?= (int) $m['id'] ?>"><?= e(name_last_first($m)) ?></a>
                                    <?php if (($m['status'] ?? 'Active') !== 'Active'): ?><span class="badge badge-gray"><?= e($m['status']) ?></span><?php endif; ?>
                                </td>
                                <td data-label="Age / Sex"><?= Resident::calculateAge($m['birthdate']) ?> / <?= e($m['sex']) ?></td>
                                <td data-label="Role">
                                    <?= $isHead ? '<span class="badge badge-blue">Head</span>' : '<span class="text-muted text-sm">Member</span>' ?>
                                </td>
                                <td class="td-actions">
                                    <?php if (!$isHead): ?>
                                        <form method="POST" action="index.php?page=households&amp;action=changeHead" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="household_id" value="<?= (int) $household['id'] ?>">
                                            <input type="hidden" name="resident_id" value="<?= (int) $m['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-secondary">Make Head</button>
                                        </form>
                                        <form method="POST" action="index.php?page=households&amp;action=removeMember"
                                              onsubmit="return confirm('Remove this member from the household?')" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="household_id" value="<?= (int) $household['id'] ?>">
                                            <input type="hidden" name="resident_id" value="<?= (int) $m['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="form-section-title">Add Member</div>
            <form method="POST" action="index.php?page=households&amp;action=addMember" class="picker-form">
                <?= csrf_field() ?>
                <input type="hidden" name="household_id" value="<?= (int) $household['id'] ?>">
                <label class="sr-only" for="memberPicker_input">Resident to add</label>
                <?php $pickerName = 'resident_id'; $pickerId = 'memberPicker'; $pickerSelected = null; $pickerFill = ''; $pickerError = '';
                      require __DIR__ . '/../layout/resident_picker.php'; ?>
                <button type="submit" class="btn btn-primary">Add</button>
            </form>
            <div class="form-hint mt-2">A resident can belong to one household. Someone who moved must be removed from their old household first.</div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
