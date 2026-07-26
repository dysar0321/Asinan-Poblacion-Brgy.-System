<?php $pageTitle = 'Household — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=households&action=index">Households</a>
    <span>/</span> Household #<?= (int) $household['id'] ?>
</div>

<div class="page-header">
    <div>
        <div class="page-title">Household #<?= (int) $household['id'] ?></div>
        <div class="page-sub"><?= htmlspecialchars($household['address'], ENT_QUOTES, 'UTF-8') ?></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:200px 1fr;gap:20px;">

    <div class="card">
        <div class="form-section-title">Household Head</div>
        <a href="index.php?page=residents&action=view&id=<?= (int) $household['household_head_id'] ?>">
            <?= htmlspecialchars($household['last_name'] . ', ' . $household['first_name'], ENT_QUOTES, 'UTF-8') ?>
        </a>
        <div class="text-muted text-sm mt-2">
            Total Members: <strong><?= count($members) ?></strong>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="table-wrap">
            <div class="card-header">Members</div>
            <table>
                <thead><tr><th>Name</th><th>Age / Sex</th><th>Role</th><th>Action</th></tr></thead>
                <tbody>
                    <?php if (empty($members)): ?>
                        <tr class="empty-row"><td colspan="4">No members yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($members as $m): ?>
                            <tr>
                                <td>
                                    <a href="index.php?page=residents&action=view&id=<?= (int) $m['id'] ?>">
                                        <?= htmlspecialchars($m['last_name'] . ', ' . $m['first_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </td>
                                <td><?= Resident::calculateAge($m['birthdate']) ?> / <?= htmlspecialchars($m['sex'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ((int)$m['id'] === (int)$household['household_head_id']): ?>
                                        <span class="badge badge-blue">Head</span>
                                    <?php else: ?>
                                        <span class="text-muted text-sm">Member</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int)$m['id'] !== (int)$household['household_head_id']): ?>
                                        <form method="POST" action="index.php?page=households&action=removeMember"
                                              onsubmit="return confirm('Remove this member?')" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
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
            <div class="form-section-title" style="margin-bottom:12px;">Add Member</div>
            <form method="POST" action="index.php?page=households&action=addMember"
                  class="d-flex gap-2" style="gap:8px;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="household_id" value="<?= (int) $household['id'] ?>">
                <select name="resident_id" required class="form-control">
                    <option value="">— Select a resident —</option>
                    <?php
                    $memberIds = array_column($members, 'id');
                    foreach ($residents as $r):
                        if (in_array($r['id'], $memberIds)) continue;
                    ?>
                        <option value="<?= (int) $r['id'] ?>">
                            <?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Add</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
