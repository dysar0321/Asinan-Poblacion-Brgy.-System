<?php $pageTitle = 'Resident Profile — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<?php
require_once __DIR__ . '/../../models/DocumentArchive.php';
$docHistory = DocumentArchive::findByResident((int) $resident['id']);
?>

<div class="mb-6 flex items-center gap-2 text-sm text-gray-500">
    <a href="index.php?page=residents&action=index" class="hover:text-blue-500">Residents</a>
    <span>/</span>
    <span class="text-gray-800 font-medium">
        <?= htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name'], ENT_QUOTES, 'UTF-8') ?>
    </span>
</div>

<div class="flex items-start justify-between mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Resident Profile</h1>
    <div class="flex gap-2">
        <a href="index.php?page=residents&action=edit&id=<?= (int) $resident['id'] ?>"
           class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-4 py-2 rounded-lg transition-colors">
            Edit
        </a>
        <form method="POST" action="index.php?page=residents&action=delete"
              onsubmit="return confirm('Delete this resident? This cannot be undone.')">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $resident['id'] ?>">
            <button type="submit"
                class="bg-red-50 hover:bg-red-100 text-red-600 text-sm font-semibold px-4 py-2 rounded-lg transition-colors border border-red-200">
                Delete
            </button>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">

    <!-- Photo + Tags -->
    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 flex flex-col items-center text-center">
            <?php if (!empty($resident['photo_path'])): ?>
                <img src="<?= htmlspecialchars($resident['photo_path'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="Photo" class="w-28 h-28 rounded-full object-cover border-4 border-blue-100 mb-3">
            <?php else: ?>
                <div class="w-28 h-28 rounded-full bg-blue-100 flex items-center justify-center text-4xl text-blue-400 mb-3">
                    <?= strtoupper(substr($resident['first_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div class="font-bold text-gray-800 text-lg">
                <?= htmlspecialchars($resident['first_name'] . ' ' . ($resident['middle_name'] ? $resident['middle_name'][0] . '. ' : '') . $resident['last_name'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="text-gray-500 text-sm mt-1"><?= htmlspecialchars($resident['address'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="flex flex-wrap justify-center gap-1 mt-3">
                <?php if ($resident['is_senior']): ?>
                    <span class="bg-yellow-100 text-yellow-700 text-xs px-2 py-0.5 rounded-full">Senior Citizen</span>
                <?php endif; ?>
                <?php if ($resident['is_pwd']): ?>
                    <span class="bg-purple-100 text-purple-700 text-xs px-2 py-0.5 rounded-full">PWD</span>
                <?php endif; ?>
                <?php if ($resident['is_solo_parent']): ?>
                    <span class="bg-pink-100 text-pink-700 text-xs px-2 py-0.5 rounded-full">Solo Parent</span>
                <?php endif; ?>
            </div>
        </div>
        <!-- Issue Certificate shortcut -->
        <a href="index.php?page=certificates&action=issue&resident_id=<?= (int) $resident['id'] ?>"
           class="block w-full text-center bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold py-2 rounded-lg transition-colors">
            Issue Certificate
        </a>
    </div>

    <!-- Details -->
    <div class="md:col-span-2 space-y-4">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-4 border-b pb-2">Personal Details</h2>
        <?php
        $fields = [
            'Birthdate'      => $resident['birthdate'] . ' (Age: ' . $age . ')',
            'Sex'            => $resident['sex'],
            'Civil Status'   => $resident['civil_status'],
            'Citizenship'    => $resident['citizenship'],
            'Voter Status'   => $resident['voter_status'] ? 'Registered Voter' : 'Not Registered',
            'Contact Number' => $resident['contact_number'] ?: '—',
            'Occupation'     => $resident['occupation'] ?: '—',
            'Address'        => $resident['address'],
        ];
        ?>
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 text-sm">
            <?php foreach ($fields as $label => $value): ?>
                <div>
                    <dt class="text-xs text-gray-500 font-medium"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></dt>
                    <dd class="text-gray-800 mt-0.5"><?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        </div>

        <!-- Document History -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-700">Document History</h2>
                <a href="index.php?page=certificates&action=issue&resident_id=<?= (int) $resident['id'] ?>"
                   class="text-xs text-blue-500 hover:underline">+ Issue New</a>
            </div>
            <table class="w-full text-sm">
                <thead class="text-gray-500 uppercase text-xs border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-2 text-left">Cert #</th>
                        <th class="px-4 py-2 text-left">Type</th>
                        <th class="px-4 py-2 text-left">Purpose</th>
                        <th class="px-4 py-2 text-left">Date</th>
                        <th class="px-4 py-2 text-left">By</th>
                        <th class="px-4 py-2 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($docHistory)): ?>
                        <tr><td colspan="6" class="px-4 py-4 text-center text-gray-400 text-xs">No documents issued yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($docHistory as $d): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2 font-mono text-xs text-gray-600">
                                    <?= htmlspecialchars(substr($d['cert_type'], 0, 1) . '-' . date('Y', strtotime($d['issued_at'])) . '-' . str_pad((string)$d['cert_number'], 4, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="px-4 py-2">
                                    <span class="bg-blue-100 text-blue-700 text-xs px-2 py-0.5 rounded-full">
                                        <?= htmlspecialchars($d['cert_type'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-gray-500 max-w-xs truncate text-xs">
                                    <?= htmlspecialchars($d['purpose'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="px-4 py-2 text-gray-400 text-xs">
                                    <?= date('M j, Y', strtotime($d['issued_at'])) ?>
                                </td>
                                <td class="px-4 py-2 text-gray-400 text-xs">
                                    <?= htmlspecialchars($d['issued_by_name'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="px-4 py-2 flex gap-2">
                                    <a href="index.php?page=certificates&action=detail&id=<?= (int) $d['certificate_id'] ?>"
                                       class="text-blue-500 hover:underline text-xs">View</a>
                                    <a href="index.php?page=certificates&action=reprint&id=<?= (int) $d['certificate_id'] ?>"
                                       class="text-gray-400 hover:underline text-xs">Print</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div><!-- /md:col-span-2 -->
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>