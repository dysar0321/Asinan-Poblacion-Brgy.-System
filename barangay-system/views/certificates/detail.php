<?php $pageTitle = 'Certificate Detail — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
    <a href="index.php?page=certificates&action=index" class="hover:text-blue-500">Certificates</a>
    <span>/</span>
    <span class="text-gray-800 font-medium">
        <?= htmlspecialchars($certificate['cert_type'], ENT_QUOTES, 'UTF-8') ?>
        #<?= str_pad((string)$certificate['cert_number'], 4, '0', STR_PAD_LEFT) ?>
    </span>
</div>

<div class="flex items-start justify-between mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Certificate Detail</h1>
    <div class="flex gap-2">
        <a href="index.php?page=certificates&action=reprint&id=<?= (int) $certificate['id'] ?>"
           class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
            🖨 Print
        </a>
        <a href="index.php?page=certificates&action=reissue&id=<?= (int) $certificate['id'] ?>"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
            Reissue
        </a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3 text-sm">
        <h2 class="font-semibold text-gray-700 border-b pb-2">Certificate Info</h2>
        <div><span class="text-gray-500">Type:</span>
            <span class="ml-2 font-medium"><?= htmlspecialchars($certificate['cert_type'], ENT_QUOTES, 'UTF-8') ?></span></div>
        <div><span class="text-gray-500">Number:</span>
            <span class="ml-2 font-mono">
                <?= htmlspecialchars(
                    substr($certificate['cert_type'], 0, 1) . '-'
                    . date('Y', strtotime($certificate['issued_at'])) . '-'
                    . str_pad((string)$certificate['cert_number'], 4, '0', STR_PAD_LEFT),
                    ENT_QUOTES, 'UTF-8') ?>
            </span></div>
        <div><span class="text-gray-500">Date Issued:</span>
            <span class="ml-2"><?= date('F j, Y', strtotime($certificate['issued_at'])) ?></span></div>
        <div><span class="text-gray-500">Purpose:</span>
            <span class="ml-2"><?= htmlspecialchars($certificate['purpose'], ENT_QUOTES, 'UTF-8') ?></span></div>
        <div><span class="text-gray-500">Issued By:</span>
            <span class="ml-2"><?= htmlspecialchars($certificate['issued_by_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3 text-sm">
        <h2 class="font-semibold text-gray-700 border-b pb-2">Resident</h2>
        <a href="index.php?page=residents&action=view&id=<?= (int) $certificate['resident_id'] ?>"
           class="font-medium text-blue-600 hover:underline block">
            <?= htmlspecialchars($certificate['last_name'] . ', ' . $certificate['first_name'], ENT_QUOTES, 'UTF-8') ?>
        </a>
        <div class="text-gray-500"><?= htmlspecialchars($certificate['address'], ENT_QUOTES, 'UTF-8') ?></div>
    </div>

    <?php if (!empty($certificate['extra_fields']) && is_array($certificate['extra_fields'])): ?>
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-3 text-sm">
        <h2 class="font-semibold text-gray-700 border-b pb-2">Additional Fields</h2>
        <?php foreach ($certificate['extra_fields'] as $k => $v): if (!$v) continue; ?>
            <div><span class="text-gray-500"><?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $k))), ENT_QUOTES, 'UTF-8') ?>:</span>
                <span class="ml-2"><?= htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') ?></span></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Archived document preview -->
<?php if ($archive): ?>
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-semibold text-gray-700">
            Archived Document
        </div>
        <iframe srcdoc="<?= htmlspecialchars($archive['final_html'], ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border-0" style="height:600px;"></iframe>
    </div>
<?php else: ?>
    <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 rounded-lg px-4 py-3 text-sm">
        No archived document found for this certificate.
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
