<?php $pageTitle = 'Edit Resident — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=residents&action=index">Residents</a>
    <span>/</span>
    <a href="index.php?page=residents&action=view&id=<?= (int) $resident['id'] ?>">
        <?= htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name'], ENT_QUOTES, 'UTF-8') ?>
    </a>
    <span>/</span> Edit
</div>
<div class="page-title mb-4">Edit Resident</div>

<?php $formAction = 'index.php?page=residents&action=update'; $submitLabel = 'Save Changes'; ?>
<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
