<?php $pageTitle = 'Add Household — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=households&amp;action=index">Households</a><span>/</span> Create
</nav>
<h1 class="page-title mb-4">Create Household</h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<form method="POST" action="index.php?page=households&amp;action=store" class="card card-narrow">
    <?= csrf_field() ?>
    <div class="form-group">
        <label class="form-label" for="headPicker_input">Household Head <span class="required">*</span></label>
        <?php
        $pickerName = 'household_head_id'; $pickerId = 'headPicker'; $pickerSelected = $head;
        $pickerFill = '#hhAddress'; $pickerError = $errors['household_head_id'] ?? '';
        require __DIR__ . '/../layout/resident_picker.php';
        ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="hhAddress">Address <span class="required">*</span></label>
        <input type="text" id="hhAddress" name="address" required maxlength="255"
               class="form-control<?= error_class($errors, 'address') ?>"
               value="<?= e($old['address'] ?? ($head['address'] ?? '')) ?>" placeholder="Filled in from the head's address">
        <?= field_error($errors, 'address') ?>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Create Household</button>
        <a href="index.php?page=households&amp;action=index" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
