<?php $pageTitle = 'Add Household — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
    <a href="index.php?page=households&action=index" class="hover:text-blue-500">Households</a>
    <span>/</span>
    <span class="text-gray-800 font-medium">Add Household</span>
</div>

<h1 class="text-2xl font-bold text-gray-800 mb-6">Create Household</h1>

<form method="POST" action="index.php?page=households&action=store"
      class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 max-w-lg space-y-5">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">
            Household Head <span class="text-red-500">*</span>
        </label>
        <select name="household_head_id" required
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            <option value="">— Select a resident —</option>
            <?php foreach ($residents as $r): ?>
                <option value="<?= (int) $r['id'] ?>">
                    <?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">
            Address <span class="text-red-500">*</span>
        </label>
        <input type="text" name="address" required
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
               placeholder="Full household address">
    </div>

    <div class="flex gap-3 pt-2">
        <button type="submit"
            class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-5 py-2 rounded-lg transition-colors">
            Create Household
        </button>
        <a href="index.php?page=households&action=index"
           class="text-sm text-gray-500 hover:text-gray-700 py-2">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
