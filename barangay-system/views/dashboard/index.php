<?php $pageTitle = 'Dashboard — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
    <p class="text-gray-500 text-sm mt-1">Welcome back, <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></p>
</div>

<!-- Stat Cards -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">

    <a href="index.php?page=residents&action=index"
       class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 hover:border-blue-300 hover:shadow transition-all">
        <div class="text-3xl font-bold text-blue-600"><?= number_format($stats['total']) ?></div>
        <div class="text-sm text-gray-500 mt-1">Total Residents</div>
    </a>

    <a href="index.php?page=households&action=index"
       class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 hover:border-blue-300 hover:shadow transition-all">
        <div class="text-3xl font-bold text-blue-600"><?= number_format($stats['households']) ?></div>
        <div class="text-sm text-gray-500 mt-1">Total Households</div>
    </a>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-end gap-3">
            <div>
                <div class="text-2xl font-bold text-blue-500"><?= number_format($stats['male']) ?></div>
                <div class="text-xs text-gray-400">Male</div>
            </div>
            <div class="text-gray-300 text-xl font-light mb-1">/</div>
            <div>
                <div class="text-2xl font-bold text-pink-500"><?= number_format($stats['female']) ?></div>
                <div class="text-xs text-gray-400">Female</div>
            </div>
        </div>
        <div class="text-sm text-gray-500 mt-1">Population by Sex</div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <div class="flex items-end gap-3">
            <div>
                <div class="text-2xl font-bold text-yellow-500"><?= number_format($stats['senior']) ?></div>
                <div class="text-xs text-gray-400">Senior</div>
            </div>
            <div class="text-gray-300 text-xl font-light mb-1">/</div>
            <div>
                <div class="text-2xl font-bold text-purple-500"><?= number_format($stats['pwd']) ?></div>
                <div class="text-xs text-gray-400">PWD</div>
            </div>
            <div class="text-gray-300 text-xl font-light mb-1">/</div>
            <div>
                <div class="text-2xl font-bold text-pink-400"><?= number_format($stats['soloParent']) ?></div>
                <div class="text-xs text-gray-400">Solo</div>
            </div>
        </div>
        <div class="text-sm text-gray-500 mt-1">Special Tags</div>
    </div>

</div>

<!-- Recent Certificates -->
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-700">Recent Certificate Issuances</h2>
        <a href="index.php?page=certificates&action=index"
           class="text-xs text-blue-500 hover:underline">View all</a>
    </div>
    <table class="w-full text-sm">
        <thead class="text-gray-500 uppercase text-xs border-b border-gray-100">
            <tr>
                <th class="px-4 py-2 text-left">Cert #</th>
                <th class="px-4 py-2 text-left">Resident</th>
                <th class="px-4 py-2 text-left">Type</th>
                <th class="px-4 py-2 text-left">Purpose</th>
                <th class="px-4 py-2 text-left">Issued</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            <?php if (empty($recent)): ?>
                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-gray-400">
                        No certificates issued yet.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($recent as $c): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 font-mono text-xs text-gray-600">
                            <?= htmlspecialchars($c['cert_type'][0] . '-' . date('Y', strtotime($c['issued_at'])) . '-' . str_pad((string)$c['cert_number'], 4, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-2 font-medium text-gray-800">
                            <?= htmlspecialchars($c['last_name'] . ', ' . $c['first_name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-2">
                            <span class="bg-blue-100 text-blue-700 text-xs px-2 py-0.5 rounded-full">
                                <?= htmlspecialchars($c['cert_type'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td class="px-4 py-2 text-gray-500 max-w-xs truncate">
                            <?= htmlspecialchars($c['purpose'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-2 text-gray-400 text-xs">
                            <?= date('M j, Y', strtotime($c['issued_at'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
