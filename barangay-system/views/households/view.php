<?php $pageTitle = 'Household — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
    <a href="index.php?page=households&action=index" class="hover:text-blue-500">Households</a>
    <span>/</span>
    <span class="text-gray-800 font-medium">Household #<?= (int) $household['id'] ?></span>
</div>

<h1 class="text-2xl font-bold text-gray-800 mb-1">Household #<?= (int) $household['id'] ?></h1>
<p class="text-gray-500 text-sm mb-6"><?= htmlspecialchars($household['address'], ENT_QUOTES, 'UTF-8') ?></p>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">

    <!-- Info card -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-3">Household Head</h2>
        <a href="index.php?page=residents&action=view&id=<?= (int) $household['household_head_id'] ?>"
           class="font-medium text-blue-600 hover:underline">
            <?= htmlspecialchars($household['last_name'] . ', ' . $household['first_name'], ENT_QUOTES, 'UTF-8') ?>
        </a>
        <div class="mt-4 text-xs text-gray-500">
            Total Members: <span class="font-semibold text-gray-700"><?= count($members) ?></span>
        </div>
    </div>

    <!-- Members -->
    <div class="md:col-span-2 space-y-4">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-700">Members</h2>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 uppercase text-xs border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-2 text-left">Name</th>
                        <th class="px-4 py-2 text-left">Age / Sex</th>
                        <th class="px-4 py-2 text-left">Role</th>
                        <th class="px-4 py-2 text-left">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($members)): ?>
                        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">No members yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($members as $m): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2 font-medium text-gray-800">
                                    <a href="index.php?page=residents&action=view&id=<?= (int) $m['id'] ?>"
                                       class="hover:text-blue-500">
                                        <?= htmlspecialchars($m['last_name'] . ', ' . $m['first_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </td>
                                <td class="px-4 py-2 text-gray-500">
                                    <?= Resident::calculateAge($m['birthdate']) ?> / <?= htmlspecialchars($m['sex'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="px-4 py-2">
                                    <?php if ((int) $m['id'] === (int) $household['household_head_id']): ?>
                                        <span class="bg-blue-100 text-blue-700 text-xs px-2 py-0.5 rounded-full">Head</span>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs">Member</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-2">
                                    <?php if ((int) $m['id'] !== (int) $household['household_head_id']): ?>
                                        <form method="POST" action="index.php?page=households&action=removeMember"
                                              onsubmit="return confirm('Remove this member?')" class="inline">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="household_id" value="<?= (int) $household['id'] ?>">
                                            <input type="hidden" name="resident_id" value="<?= (int) $m['id'] ?>">
                                            <button type="submit"
                                                class="text-red-500 hover:underline text-xs">Remove</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Add member form -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Add Member</h3>
            <form method="POST" action="index.php?page=households&action=addMember"
                  class="flex gap-3">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="household_id" value="<?= (int) $household['id'] ?>">
                <select name="resident_id" required
                        class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
                    <option value="">— Select a resident to add —</option>
                    <?php
                    $memberIds = array_column($members, 'id');
                    foreach ($residents as $r):
                        if (in_array($r['id'], $memberIds)) continue;
                    ?>
                        <option value="<?= (int) $r['id'] ?>">
                            <?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"
                    class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
                    Add
                </button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
