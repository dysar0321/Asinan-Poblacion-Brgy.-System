<?php $pageTitle = 'Edit Resident — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
    <a href="index.php?page=residents&action=index" class="hover:text-blue-500">Residents</a>
    <span>/</span>
    <a href="index.php?page=residents&action=view&id=<?= (int) $resident['id'] ?>" class="hover:text-blue-500">
        <?= htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name'], ENT_QUOTES, 'UTF-8') ?>
    </a>
    <span>/</span>
    <span class="text-gray-800 font-medium">Edit</span>
</div>

<h1 class="text-2xl font-bold text-gray-800 mb-6">Edit Resident</h1>

<?php
$formAction  = 'index.php?page=residents&action=update';
$submitLabel = 'Save Changes';
require __DIR__ . '/_form.php';
?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
