<?php $pageTitle = 'Add Resident — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=residents&amp;action=index">Residents</a>
    <span>/</span> Add Resident
</nav>
<h1 class="page-title mb-4">Add New Resident</h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<?php $formAction = 'index.php?page=residents&action=store'; $submitLabel = 'Add Resident'; ?>
<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
