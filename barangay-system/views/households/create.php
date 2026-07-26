<?php $pageTitle = 'Add Household — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=households&action=index">Households</a><span>/</span> Create
</div>
<div class="page-title mb-4">Create Household</div>

<form method="POST" action="index.php?page=households&action=store"
      class="card" style="max-width:500px;">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <div class="form-group">
        <label class="form-label">Household Head <span class="required">*</span></label>
        <select name="household_head_id" required class="form-control">
            <option value="">— Select a resident —</option>
            <?php foreach ($residents as $r): ?>
                <option value="<?= (int) $r['id'] ?>">
                    <?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Address <span class="required">*</span></label>
        <input type="text" name="address" required class="form-control"
               placeholder="Full household address">
    </div>
    <div class="d-flex gap-2" style="gap:10px;margin-top:8px;">
        <button type="submit" class="btn btn-primary">Create Household</button>
        <a href="index.php?page=households&action=index" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
