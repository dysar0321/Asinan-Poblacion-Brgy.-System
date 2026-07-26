<?php $pageTitle = 'Residents — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Residents</h1>
    <a href="index.php?page=residents&action=add"
       class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
        + Add Resident
    </a>
</div>

<!-- Search -->
<form method="GET" action="index.php" class="mb-4 flex gap-2">
    <input type="hidden" name="page" value="residents">
    <input type="hidden" name="action" value="index">
    <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
           placeholder="Search by name or address..."
           class="border border-gray-300 rounded-lg px-3 py-2 text-sm flex-1 focus:outline-none focus:ring-2 focus:ring-blue-400">
    <button type="submit"
            class="bg-blue-500 hover:bg-blue-600 text-white text-sm px-4 py-2 rounded-lg transition-colors">
        Search
    </button>
    <?php if ($search): ?>
        <a href="index.php?page=residents&action=index"
           class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm px-4 py-2 rounded-lg transition-colors">
            Clear
        </a>
    <?php endif; ?>
</form>

<!-- Table -->
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
            <tr>
                <th class="px-4 py-3 text-left">Name</th>
                <th class="px-4 py-3 text-left">Age / Sex</th>
                <th class="px-4 py-3 text-left">Address</th>
                <th class="px-4 py-3 text-left">Tags</th>
                <th class="px-4 py-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            <?php if (empty($residents)): ?>
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                        <?= $search ? 'No residents found matching your search.' : 'No residents yet. Add one to get started.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($residents as $r): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-800">
                            <?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'] . ' ' . ($r['middle_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            <?= Resident::calculateAge($r['birthdate']) ?> / <?= htmlspecialchars($r['sex'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3 text-gray-600 max-w-xs truncate">
                            <?= htmlspecialchars($r['address'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($r['is_senior']): ?>
                                <span class="bg-yellow-100 text-yellow-700 text-xs px-2 py-0.5 rounded-full">Senior</span>
                            <?php endif; ?>
                            <?php if ($r['is_pwd']): ?>
                                <span class="bg-purple-100 text-purple-700 text-xs px-2 py-0.5 rounded-full">PWD</span>
                            <?php endif; ?>
                            <?php if ($r['is_solo_parent']): ?>
                                <span class="bg-pink-100 text-pink-700 text-xs px-2 py-0.5 rounded-full">Solo Parent</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <a href="index.php?page=residents&action=view&id=<?= $r['id'] ?>"
                               class="text-blue-500 hover:underline text-xs font-medium mr-2">View</a>
                            <a href="index.php?page=residents&action=edit&id=<?= $r['id'] ?>"
                               class="text-gray-500 hover:underline text-xs">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if (!$search && $totalPages > 1): ?>
    <div class="mt-4 flex justify-center gap-2 text-sm">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="index.php?page=residents&action=index&p=<?= $i ?>"
               class="px-3 py-1 rounded-lg <?= $i === $page ? 'bg-blue-500 text-white' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-50' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
