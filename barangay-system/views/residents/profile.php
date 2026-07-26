<?php $pageTitle = 'Resident Profile — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>
<?php
require_once __DIR__ . '/../../models/DocumentArchive.php';
$docHistory = DocumentArchive::findByResident((int) $resident['id']);
?>

<div class="breadcrumb">
    <a href="index.php?page=residents&action=index">Residents</a>
    <span>/</span>
    <?= htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name'], ENT_QUOTES, 'UTF-8') ?>
</div>

<div class="page-header">
    <div class="page-title">Resident Profile</div>
    <div class="d-flex gap-2" style="gap:8px;">
        <a href="index.php?page=residents&action=edit&id=<?= (int) $resident['id'] ?>" class="btn btn-primary">Edit</a>
        <form method="POST" action="index.php?page=residents&action=delete"
              onsubmit="return confirm('Delete this resident? This cannot be undone.')">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $resident['id'] ?>">
            <button type="submit" class="btn btn-danger">Delete</button>
        </form>
    </div>
</div>

<div class="profile-grid">
    <!-- Left: photo + tags -->
    <div>
        <div class="card" style="text-align:center;">
            <?php if (!empty($resident['photo_path'])): ?>
                <img src="<?= htmlspecialchars($resident['photo_path'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="Photo" class="profile-avatar" style="margin:0 auto;">
            <?php else: ?>
                <div class="profile-avatar-placeholder" style="margin:0 auto;">
                    <?= strtoupper(substr($resident['first_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div class="profile-name">
                <?= htmlspecialchars($resident['first_name'] . ' ' . ($resident['middle_name'] ? $resident['middle_name'][0].'. ' : '') . $resident['last_name'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="profile-addr"><?= htmlspecialchars($resident['address'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="profile-tags" style="justify-content:center;">
                <?php if ($resident['is_senior']): ?><span class="badge badge-yellow">Senior Citizen</span><?php endif; ?>
                <?php if ($resident['is_pwd']): ?><span class="badge badge-purple">PWD</span><?php endif; ?>
                <?php if ($resident['is_solo_parent']): ?><span class="badge badge-pink">Solo Parent</span><?php endif; ?>
            </div>
            <a href="index.php?page=certificates&action=issue&resident_id=<?= (int) $resident['id'] ?>"
               class="btn btn-primary" style="width:100%;justify-content:center;margin-top:14px;">
                Issue Certificate
            </a>
        </div>
    </div>

    <!-- Right: details + history -->
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="card">
            <div class="form-section-title" style="margin-bottom:14px;">Personal Details</div>
            <div class="detail-grid">
                <?php
                $fields = [
                    'Birthdate'      => $resident['birthdate'] . ' (Age: ' . $age . ')',
                    'Sex'            => $resident['sex'],
                    'Civil Status'   => $resident['civil_status'],
                    'Citizenship'    => $resident['citizenship'],
                    'Voter Status'   => $resident['voter_status'] ? 'Registered' : 'Not Registered',
                    'Contact Number' => $resident['contact_number'] ?: '—',
                    'Occupation'     => $resident['occupation'] ?: '—',
                    'Address'        => $resident['address'],
                ];
                foreach ($fields as $label => $value): ?>
                    <div>
                        <div class="detail-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="detail-value"><?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Document History -->
        <div class="table-wrap">
            <div class="card-header">
                <span>Document History</span>
                <a href="index.php?page=certificates&action=issue&resident_id=<?= (int) $resident['id'] ?>" class="text-sm">+ Issue New</a>
            </div>
            <table>
                <thead>
                    <tr><th>Cert #</th><th>Type</th><th>Purpose</th><th>Date</th><th>By</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($docHistory)): ?>
                        <tr class="empty-row"><td colspan="6">No documents issued yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($docHistory as $d): ?>
                            <tr>
                                <td class="td-mono"><?= htmlspecialchars(substr($d['cert_type'],0,1).'-'.date('Y',strtotime($d['issued_at'])).'-'.str_pad((string)$d['cert_number'],4,'0',STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge badge-blue"><?= htmlspecialchars($d['cert_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="td-truncate"><?= htmlspecialchars($d['purpose'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-muted text-sm"><?= date('M j, Y', strtotime($d['issued_at'])) ?></td>
                                <td class="text-muted text-sm"><?= htmlspecialchars($d['issued_by_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <a href="index.php?page=certificates&action=detail&id=<?= (int) $d['certificate_id'] ?>" class="btn btn-sm btn-secondary">View</a>
                                    <a href="index.php?page=certificates&action=reprint&id=<?= (int) $d['certificate_id'] ?>" class="btn btn-sm btn-secondary">Print</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
