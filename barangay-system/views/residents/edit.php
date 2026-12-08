<?php $pageTitle = 'Edit Resident — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=residents&amp;action=index">Residents</a>
    <span>/</span>
    <a href="index.php?page=residents&amp;action=view&amp;id=<?= (int) $resident['id'] ?>"><?= e($saved['first_name'] . ' ' . $saved['last_name']) ?></a>
    <span>/</span> Edit
</nav>
<h1 class="page-title mb-4">Edit Resident</h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<?php $formAction = 'index.php?page=residents&action=update'; $submitLabel = 'Save Changes'; ?>
<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
