<?php $pageTitle = 'Households — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Households</h1>
    <a href="index.php?page=households&action=create"
       class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
        + Add Household
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
            <tr>
                <th class="px-4 py-3 text-left">#</th>
                <th class="px-4 py-3 text-left">Household Head</th>
                <th class="px-4 py-3 text-left">Address</th>
                <th class="px-4 py-3 text-left">Members</th>
                <th class="px-4 py-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            <?php if (empty($households)): ?>
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                        No households yet. Add one to get started.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($households as $h): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-gray-500"><?= (int) $h['id'] ?></td>
                        <td class="px-4 py-3 font-medium text-gray-800">
                            <?= htmlspecialchars($h['last_name'] . ', ' . $h['first_name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3 text-gray-600 max-w-xs truncate">
                            <?= htmlspecialchars($h['address'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            <span class="bg-blue-100 text-blue-700 text-xs font-semibold px-2 py-0.5 rounded-full">
                                <?= (int) $h['member_count'] ?>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <a href="index.php?page=households&action=view&id=<?= (int) $h['id'] ?>"
                               class="text-blue-500 hover:underline text-xs font-medium">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
