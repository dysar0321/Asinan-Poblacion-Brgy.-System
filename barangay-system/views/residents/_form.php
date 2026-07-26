<?php
// Shared form partial for add and edit resident
// Expects: $resident (array, optional for add), $formAction, $submitLabel
$r = $resident ?? [];
$csrf = Auth::generateCsrfToken();
?>

<form method="POST" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>"
      enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($r['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
    <?php endif; ?>

    <!-- Name -->
    <div>
        <h3 class="text-sm font-semibold text-gray-700 mb-3 border-b pb-2">Personal Information</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">First Name <span class="text-red-500">*</span></label>
                <input type="text" name="first_name" required
                    value="<?= htmlspecialchars($r['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Middle Name</label>
                <input type="text" name="middle_name"
                    value="<?= htmlspecialchars($r['middle_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Last Name <span class="text-red-500">*</span></label>
                <input type="text" name="last_name" required
                    value="<?= htmlspecialchars($r['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
            </div>
        </div>
    </div>

    <!-- Demographics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Birthdate <span class="text-red-500">*</span></label>
            <input type="date" name="birthdate" required
                value="<?= htmlspecialchars($r['birthdate'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Sex <span class="text-red-500">*</span></label>
            <select name="sex" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">— Select —</option>
                <option value="Male"   <?= ($r['sex'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= ($r['sex'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Civil Status <span class="text-red-500">*</span></label>
            <select name="civil_status" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                <option value="">— Select —</option>
                <?php foreach (['Single','Married','Widowed','Separated','Annulled'] as $cs): ?>
                    <option value="<?= $cs ?>" <?= ($r['civil_status'] ?? '') === $cs ? 'selected' : '' ?>><?= $cs ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Citizenship</label>
            <input type="text" name="citizenship"
                value="<?= htmlspecialchars($r['citizenship'] ?? 'Filipino', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
    </div>

    <!-- Contact -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Address <span class="text-red-500">*</span></label>
            <input type="text" name="address" required
                value="<?= htmlspecialchars($r['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Contact Number</label>
            <input type="text" name="contact_number"
                value="<?= htmlspecialchars($r['contact_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Occupation</label>
            <input type="text" name="occupation"
                value="<?= htmlspecialchars($r['occupation'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                <input type="checkbox" name="voter_status" value="1"
                    <?= !empty($r['voter_status']) ? 'checked' : '' ?>
                    class="w-4 h-4 text-blue-500 rounded">
                Registered Voter
            </label>
        </div>
    </div>

    <!-- Tags -->
    <div>
        <h3 class="text-sm font-semibold text-gray-700 mb-3 border-b pb-2">Special Tags</h3>
        <div class="flex flex-wrap gap-6">
            <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                <input type="checkbox" name="is_senior" value="1"
                    <?= !empty($r['is_senior']) ? 'checked' : '' ?>
                    class="w-4 h-4 text-yellow-500 rounded">
                Senior Citizen
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                <input type="checkbox" name="is_pwd" value="1"
                    <?= !empty($r['is_pwd']) ? 'checked' : '' ?>
                    class="w-4 h-4 text-purple-500 rounded">
                Person with Disability (PWD)
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
                <input type="checkbox" name="is_solo_parent" value="1"
                    <?= !empty($r['is_solo_parent']) ? 'checked' : '' ?>
                    class="w-4 h-4 text-pink-500 rounded">
                Solo Parent
            </label>
        </div>
    </div>

    <!-- Photo -->
    <div>
        <h3 class="text-sm font-semibold text-gray-700 mb-3 border-b pb-2">Photo</h3>
        <?php if (!empty($r['photo_path'])): ?>
            <img src="<?= htmlspecialchars($r['photo_path'], ENT_QUOTES, 'UTF-8') ?>"
                 alt="Resident Photo" class="w-20 h-20 object-cover rounded-lg mb-2 border">
        <?php endif; ?>
        <input type="file" name="photo" accept="image/*"
               class="text-sm text-gray-600">
        <p class="text-xs text-gray-400 mt-1">JPG, PNG, WEBP. Max 5MB. Leave blank to keep existing photo.</p>
    </div>

    <!-- Buttons -->
    <div class="flex items-center gap-3 pt-2">
        <button type="submit"
            class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-5 py-2 rounded-lg transition-colors">
            <?= htmlspecialchars($submitLabel ?? 'Save', ENT_QUOTES, 'UTF-8') ?>
        </button>
        <a href="index.php?page=residents&action=index"
           class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
    </div>

</form>
