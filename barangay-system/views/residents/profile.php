<?php $pageTitle = 'Resident Profile — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php $status = $resident['status'] ?? 'Active'; ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=residents&amp;action=index">Residents</a>
    <span>/</span>
    <?= e($resident['first_name'] . ' ' . $resident['last_name']) ?>
</nav>

<div class="page-header">
    <h1 class="page-title">Resident Profile</h1>
    <div class="btn-row">
        <a href="index.php?page=residents&amp;action=edit&amp;id=<?= (int) $resident['id'] ?>" class="btn btn-primary">Edit</a>
        <?php if ($certCount === 0): ?>
            <form method="POST" action="index.php?page=residents&amp;action=delete"
                  onsubmit="return confirm('Delete <?= e(addslashes($resident['first_name'] . ' ' . $resident['last_name'])) ?>? This cannot be undone.')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $resident['id'] ?>">
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<?php if ($status !== 'Active'): ?>
    <div class="alert alert-warning">
        <div>This resident is marked <strong><?= e($status) ?></strong>. They are not counted in the dashboard or reports.</div>
    </div>
<?php endif; ?>

<div class="profile-grid">
    <!-- Left: photo, tags, quick actions -->
    <div>
        <div class="card" style="text-align:center;">
            <?php if (Upload::exists($resident['photo_path'] ?? null)): ?>
                <img src="<?= e($resident['photo_path']) ?>" alt="Photo of <?= e($resident['first_name']) ?>" class="profile-avatar" style="margin:0 auto;">
            <?php else: ?>
                <div class="profile-avatar-placeholder" style="margin:0 auto;" aria-hidden="true">
                    <?= e(mb_strtoupper(mb_substr($resident['first_name'], 0, 1))) ?>
                </div>
            <?php endif; ?>
            <div class="profile-name"><?= e(name_first_last($resident)) ?></div>
            <div class="profile-addr"><?= e($resident['address']) ?></div>
            <div class="profile-tags" style="justify-content:center;">
                <?php if ($status !== 'Active'): ?><span class="badge badge-gray"><?= e($status) ?></span><?php endif; ?>
                <?php if (Resident::isSenior($resident)): ?><span class="badge badge-yellow">Senior Citizen</span><?php endif; ?>
                <?php if ($resident['is_pwd']): ?><span class="badge badge-purple">PWD</span><?php endif; ?>
                <?php if ($resident['is_solo_parent']): ?><span class="badge badge-pink">Solo Parent</span><?php endif; ?>
                <?php if ($resident['voter_status']): ?><span class="badge badge-green">Voter</span><?php endif; ?>
            </div>
            <?php if ($status === 'Active'): ?>
                <a href="index.php?page=certificates&amp;action=issue&amp;resident_id=<?= (int) $resident['id'] ?>"
                   class="btn btn-primary btn-block" style="margin-top:14px;">Issue Certificate</a>
            <?php endif; ?>
        </div>

        <div class="card mt-4">
            <div class="form-section-title">Status</div>
            <form method="POST" action="index.php?page=residents&amp;action=setStatus" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $resident['id'] ?>">
                <label class="sr-only" for="statusSelect">Status</label>
                <select name="status" id="statusSelect" class="form-control">
                    <?php foreach (Resident::STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-secondary">Save</button>
            </form>
            <?php if ($certCount > 0): ?>
                <div class="form-hint mt-2">Residents with issued certificates can't be deleted. Mark them Moved Out or Deceased instead.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right: details, household, history -->
    <div class="stack">
        <div class="card">
            <div class="form-section-title">Personal Details</div>
            <dl class="detail-grid">
                <?php
                $fields = [
                    'Birthdate'      => format_date($resident['birthdate']) . ' (Age ' . $age . ')',
                    'Sex'            => $resident['sex'],
                    'Civil Status'   => $resident['civil_status'],
                    'Citizenship'    => $resident['citizenship'],
                    'Voter Status'   => $resident['voter_status'] ? 'Registered' : 'Not Registered',
                    'Contact Number' => $resident['contact_number'] ?: '—',
                    'Occupation'     => $resident['occupation'] ?: '—',
                    'Address'        => $resident['address'],
                    'Recorded'       => format_date($resident['created_at'] ?? null),
                    'Last Updated'   => format_date($resident['updated_at'] ?? null),
                ];
                foreach ($fields as $label => $value): ?>
                    <div>
                        <dt class="detail-label"><?= e($label) ?></dt>
                        <dd class="detail-value"><?= e((string) $value) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>

        <div class="card">
            <div class="form-section-title">Household</div>
            <?php if (empty($households)): ?>
                <p class="text-muted text-sm">Not in a household yet.
                    <a href="index.php?page=households&amp;action=index">Open Households</a> to add them.</p>
            <?php else: ?>
                <?php foreach ($households as $h): ?>
                    <div class="text-sm" style="margin-bottom:4px;">
                        <a href="index.php?page=households&amp;action=view&amp;id=<?= (int) $h['id'] ?>">Household #<?= (int) $h['id'] ?></a>
                        — <?= (int) $h['household_head_id'] === (int) $resident['id'] ? '<span class="badge badge-blue">Head</span>' : 'Member (head: ' . e($h['last_name'] . ', ' . $h['first_name']) . ')' ?>
                        <span class="text-muted">· <?= e($h['address']) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="table-wrap">
            <div class="card-header">
                <span>Document History</span>
                <?php if ($status === 'Active'): ?>
                    <a href="index.php?page=certificates&amp;action=issue&amp;resident_id=<?= (int) $resident['id'] ?>" class="text-sm">+ Issue New</a>
                <?php endif; ?>
            </div>
            <table class="table-stack">
                <thead>
                    <tr><th>Control No.</th><th>Type</th><th>Purpose</th><th>Date</th><th>By</th><th><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    <?php if (empty($docHistory)): ?>
                        <tr class="empty-row"><td colspan="6">No documents issued yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($docHistory as $d): ?>
                            <tr>
                                <td data-label="Control No." class="td-mono"><?= e(Certificate::numberOf($d)) ?></td>
                                <td data-label="Type"><span class="badge badge-blue"><?= e(cert_type_label($d['cert_type'])) ?></span></td>
                                <td data-label="Purpose" class="td-truncate"><?= e($d['purpose']) ?></td>
                                <td data-label="Date" class="text-muted text-sm"><?= e(format_date($d['issued_at'], 'M j, Y')) ?></td>
                                <td data-label="By" class="text-muted text-sm"><?= e($d['issued_by_name']) ?></td>
                                <td class="td-actions">
                                    <a href="index.php?page=certificates&amp;action=detail&amp;id=<?= (int) $d['certificate_id'] ?>" class="btn btn-sm btn-secondary">View</a>
                                    <a href="index.php?page=certificates&amp;action=reprint&amp;id=<?= (int) $d['certificate_id'] ?>" class="btn btn-sm btn-secondary">Print</a>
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
