<?php $pageTitle = 'Issue Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
    <a href="index.php?page=certificates&action=index" class="hover:text-blue-500">Certificates</a>
    <span>/</span>
    <span class="text-gray-800 font-medium">Issue New</span>
</div>

<h1 class="text-2xl font-bold text-gray-800 mb-6">Issue Certificate</h1>

<form method="POST" action="index.php?page=certificates&action=preview"
      class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 max-w-2xl space-y-5">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">
                Resident <span class="text-red-500">*</span>
            </label>
            <select name="resident_id" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">— Select Resident —</option>
                <?php foreach ($residents as $r): ?>
                    <option value="<?= (int) $r['id'] ?>"
                        <?= (int) $r['id'] === $preselect ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">
                Certificate Type <span class="text-red-500">*</span>
            </label>
            <select name="cert_type" required
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">— Select Type —</option>
                <?php foreach ($certTypes as $t): ?>
                    <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">
            Purpose <span class="text-red-500">*</span>
        </label>
        <input type="text" name="purpose" required
               placeholder="e.g. Employment, Scholarship, Medical Assistance"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
    </div>

    <div>
        <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">
            Additional Fields (optional)
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Business Name</label>
                <input type="text" name="business_name"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Requested By</label>
                <input type="text" name="requested_by"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Relationship</label>
                <input type="text" name="relationship"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Remarks</label>
                <input type="text" name="remarks"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
        </div>
    </div>

    <div class="flex gap-3 pt-2">
        <button type="submit"
            class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-5 py-2 rounded-lg transition-colors">
            Preview &amp; Edit →
        </button>
        <a href="index.php?page=certificates&action=index"
           class="text-sm text-gray-500 hover:text-gray-700 py-2">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
