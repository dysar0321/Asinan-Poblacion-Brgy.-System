<?php $pageTitle = 'Dashboard — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
    <p class="text-gray-500 text-sm mt-1">Welcome back, <?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
</div>

<!-- Placeholder stats — will be replaced in Task 7 -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4">
    <?php
    $cards = [
        ['label' => 'Total Residents',   'value' => '—', 'color' => 'blue'],
        ['label' => 'Total Households',  'value' => '—', 'color' => 'blue'],
        ['label' => 'Male',              'value' => '—', 'color' => 'blue'],
        ['label' => 'Female',            'value' => '—', 'color' => 'blue'],
        ['label' => 'Senior Citizens',   'value' => '—', 'color' => 'blue'],
        ['label' => 'PWD',               'value' => '—', 'color' => 'blue'],
    ];
    foreach ($cards as $card): ?>
        <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
            <div class="text-2xl font-bold text-blue-600"><?= $card['value'] ?></div>
            <div class="text-sm text-gray-500 mt-1"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-8 bg-white rounded-xl border border-gray-200 p-5 shadow-sm">
    <h2 class="text-sm font-semibold text-gray-700 mb-3">Recent Certificate Issuances</h2>
    <p class="text-sm text-gray-400">No certificates issued yet.</p>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
