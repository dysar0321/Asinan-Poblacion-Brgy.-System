<?php $pageTitle = 'Certificate Records — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Certificate Records</h1>
    <a href="index.php?page=certificates&action=issue"
       class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
        + Issue Certificate
    </a>
</div>

<!-- Search -->
<form method="GET" action="index.php" class="mb-4 flex gap-2">
    <input type="hidden" name="page" value="certificates">
    <input type="hidden" name="action" value="index">
    <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
           placeholder="Search by name, cert number, type, purpose..."
           class="border border-gray-300 rounded-lg px-3 py-2 text-sm flex-1 focus:outline-none focus:ring-2 focus:ring-blue-400">
    <button type="submit"
            class="bg-blue-500 hover:bg-blue-600 text-white text-sm px-4 py-2 rounded-lg">Search</button>
    <?php if ($search): ?>
        <a href="index.php?page=certificates&action=index"
           class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm px-4 py-2 rounded-lg">Clear</a>
    <?php endif; ?>
</form>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
            <tr>
                <th class="px-4 py-3 text-left">Cert #</th>
                <th class="px-4 py-3 text-left">Resident</th>
                <th class="px-4 py-3 text-left">Type</th>
                <th class="px-4 py-3 text-left">Purpose</th>
                <th class="px-4 py-3 text-left">Issued</th>
                <th class="px-4 py-3 text-left">By</th>
                <th class="px-4 py-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            <?php if (empty($certificates)): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-400">
                        <?= $search ? 'No certificates match your search.' : 'No certificates issued yet.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($certificates as $c): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-mono text-xs text-gray-600">
                            <?= htmlspecialchars(
                                substr($c['cert_type'], 0, 1) . '-' . date('Y', strtotime($c['issued_at']))
                                . '-' . str_pad((string)$c['cert_number'], 4, '0', STR_PAD_LEFT),
                                ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3 font-medium text-gray-800">
                            <?= htmlspecialchars($c['last_name'] . ', ' . $c['first_name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="bg-blue-100 text-blue-700 text-xs px-2 py-0.5 rounded-full">
                                <?= htmlspecialchars($c['cert_type'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500 max-w-xs truncate">
                            <?= htmlspecialchars($c['purpose'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3 text-gray-400 text-xs">
                            <?= date('M j, Y', strtotime($c['issued_at'])) ?>
                        </td>
                        <td class="px-4 py-3 text-gray-500 text-xs">
                            <?= htmlspecialchars($c['issued_by_name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="px-4 py-3 flex gap-2">
                            <a href="index.php?page=certificates&action=detail&id=<?= (int) $c['id'] ?>"
                               class="text-blue-500 hover:underline text-xs">View</a>
                            <a href="index.php?page=certificates&action=reprint&id=<?= (int) $c['id'] ?>"
                               class="text-gray-500 hover:underline text-xs">Print</a>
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
            <a href="index.php?page=certificates&action=index&p=<?= $i ?>"
               class="px-3 py-1 rounded-lg <?= $i === $page ? 'bg-blue-500 text-white' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-50' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
