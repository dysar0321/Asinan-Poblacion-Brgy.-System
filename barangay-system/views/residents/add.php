<?php $pageTitle = 'Add Resident — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=residents&action=index">Residents</a>
    <span>/</span> Add Resident
</div>
<div class="page-title mb-4">Add New Resident</div>

<?php $formAction = 'index.php?page=residents&action=store'; $submitLabel = 'Add Resident'; ?>
<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
