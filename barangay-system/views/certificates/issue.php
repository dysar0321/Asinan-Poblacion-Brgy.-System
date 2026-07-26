<?php $pageTitle = 'Issue Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=certificates&action=index">Certificates</a><span>/</span> Issue New
</div>
<div class="page-title mb-4">Issue Certificate</div>

<form method="POST" action="index.php?page=certificates&action=preview"
      class="card" style="max-width:700px;">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

    <div class="form-row form-row-2">
        <div class="form-group">
            <label class="form-label">Resident <span class="required">*</span></label>
            <select name="resident_id" required class="form-control">
                <option value="">— Select Resident —</option>
                <?php foreach ($residents as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int)$r['id'] === $preselect ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['last_name'] . ', ' . $r['first_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Certificate Type <span class="required">*</span></label>
            <select name="cert_type" required class="form-control">
                <option value="">— Select Type —</option>
                <?php foreach ($certTypes as $t): ?>
                    <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Purpose <span class="required">*</span></label>
        <input type="text" name="purpose" required class="form-control"
               placeholder="e.g. Employment, Scholarship, Medical Assistance">
    </div>

    <div class="form-section-title" style="margin-top:16px;">Additional Fields (optional)</div>
    <div class="form-row form-row-2">
        <div class="form-group">
            <label class="form-label">Business Name</label>
            <input type="text" name="business_name" class="form-control">
        </div>
        <div class="form-group">
            <label class="form-label">Requested By</label>
            <input type="text" name="requested_by" class="form-control">
        </div>
        <div class="form-group">
            <label class="form-label">Relationship</label>
            <input type="text" name="relationship" class="form-control">
        </div>
        <div class="form-group">
            <label class="form-label">Remarks</label>
            <input type="text" name="remarks" class="form-control">
        </div>
    </div>

    <div class="d-flex gap-2" style="gap:10px;margin-top:8px;">
        <button type="submit" class="btn btn-primary">Preview &amp; Edit →</button>
        <a href="index.php?page=certificates&action=index" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
