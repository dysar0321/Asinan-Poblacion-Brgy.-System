<?php $pageTitle = 'Edit Household — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=households&amp;action=index">Households</a><span>/</span>
    <a href="index.php?page=households&amp;action=view&amp;id=<?= (int) $household['id'] ?>">Household #<?= (int) $household['id'] ?></a><span>/</span> Edit
</nav>
<h1 class="page-title mb-4">Edit Household #<?= (int) $household['id'] ?></h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<form method="POST" action="index.php?page=households&amp;action=update" class="card card-narrow">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $household['id'] ?>">
    <div class="form-group">
        <label class="form-label" for="hhAddress">Address <span class="required">*</span></label>
        <input type="text" id="hhAddress" name="address" required maxlength="255"
               class="form-control<?= error_class($errors, 'address') ?>" value="<?= e($old['address'] ?? $household['address']) ?>">
        <?= field_error($errors, 'address') ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="hhHead">Household Head</label>
        <select id="hhHead" name="household_head_id" class="form-control">
            <?php foreach ($members as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === (int) $household['household_head_id'] ? 'selected' : '' ?>>
                    <?= e(name_last_first($m)) ?> (<?= age_from($m['birthdate']) ?> yrs)
                </option>
            <?php endforeach; ?>
        </select>
        <div class="form-hint">Only members of this household can be chosen. Add the person as a member first.</div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="index.php?page=households&amp;action=view&amp;id=<?= (int) $household['id'] ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<div class="card card-narrow mt-6 danger-zone">
    <div class="form-section-title">Delete household</div>
    <p class="text-sm" style="margin-bottom:10px;">Deletes the household and its member list. The residents themselves are kept.</p>
    <form method="POST" action="index.php?page=households&amp;action=delete"
          onsubmit="return confirm('Delete Household #<?= (int) $household['id'] ?>? The residents are kept.')">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $household['id'] ?>">
        <button type="submit" class="btn btn-danger">Delete Household</button>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
