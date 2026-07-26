<?php $pageTitle = 'Add Resident — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
    <a href="index.php?page=residents&action=index" class="hover:text-blue-500">Residents</a>
    <span>/</span>
    <span class="text-gray-800 font-medium">Add Resident</span>
</div>

<h1 class="text-2xl font-bold text-gray-800 mb-6">Add New Resident</h1>

<?php
$formAction  = 'index.php?page=residents&action=store';
$submitLabel = 'Add Resident';
require __DIR__ . '/_form.php';
?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
