<?php $pageTitle = 'Issue Certificate — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php $o = static fn(string $k): string => e($old[$k] ?? ''); ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=certificates&amp;action=index">Certificates</a><span>/</span> Issue New
</nav>
<h1 class="page-title mb-4">Issue Certificate</h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<?php if ($missing): ?>
    <div class="alert alert-warning card-wide">
        <div>
            <strong>Some certificate details are not set yet:</strong> <?= e(implode(', ', $missing)) ?>.
            These parts will be left blank on the printout.
            <?php if (Auth::isAdmin()): ?><a href="index.php?page=settings&amp;action=index">Open Settings</a> to add them.<?php else: ?>Ask an administrator to add them in Settings.<?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form method="POST" action="index.php?page=certificates&amp;action=preview" class="card card-wide" id="issueForm" novalidate>
    <?= csrf_field() ?>

    <div class="form-row form-row-2">
        <div class="form-group">
            <label class="form-label" for="residentPicker_input">Resident <span class="required">*</span></label>
            <?php
            $pickerName = 'resident_id'; $pickerId = 'residentPicker'; $pickerSelected = $selected;
            $pickerFill = ''; $pickerError = $errors['resident_id'] ?? '';
            require __DIR__ . '/../layout/resident_picker.php';
            ?>
        </div>
        <div class="form-group">
            <label class="form-label" for="certType">Certificate Type <span class="required">*</span></label>
            <select name="cert_type" id="certType" required class="form-control<?= error_class($errors, 'cert_type') ?>">
                <option value="">— Select Type —</option>
                <?php foreach ($certTypes as $t): ?>
                    <option value="<?= e($t) ?>" <?= ($old['cert_type'] ?? '') === $t ? 'selected' : '' ?>><?= e(cert_type_label($t)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'cert_type') ?>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label" for="purpose">Purpose <span class="required">*</span></label>
        <input type="text" name="purpose" id="purpose" required maxlength="255" value="<?= $o('purpose') ?>"
               class="form-control<?= error_class($errors, 'purpose') ?>" list="purposeList"
               placeholder="e.g. Employment, Scholarship, Medical Assistance">
        <datalist id="purposeList">
            <?php foreach (['Employment', 'Scholarship', 'Medical Assistance', 'Financial Assistance', 'Bank Requirement', 'School Requirement', 'Business Permit', 'Police Clearance', 'Postal ID', 'Burial Assistance', 'Any legal purpose'] as $p): ?>
                <option value="<?= e($p) ?>">
            <?php endforeach; ?>
        </datalist>
        <?= field_error($errors, 'purpose') ?>
    </div>

    <div class="form-row form-row-3">
        <div class="form-group" id="yearsOfResidencyGroup">
            <label class="form-label" for="yearsRes">Years of Residency <span class="required" id="yearsRequired">*</span></label>
            <input type="number" name="years_of_residency" id="yearsRes" min="1" max="120" value="<?= $o('years_of_residency') ?>"
                   class="form-control<?= error_class($errors, 'years_of_residency') ?>" placeholder="e.g. 20">
            <div class="form-hint" id="yearsHint">Leave blank to print “since birth”.</div>
            <?= field_error($errors, 'years_of_residency') ?>
        </div>
        <div class="form-group">
            <label class="form-label" for="orNumber">O.R. Number</label>
            <input type="text" name="or_number" id="orNumber" maxlength="50" value="<?= $o('or_number') ?>"
                   class="form-control<?= error_class($errors, 'or_number') ?>" placeholder="Official receipt no.">
            <?= field_error($errors, 'or_number') ?>
        </div>
        <div class="form-group">
            <label class="form-label" for="fee">Amount Paid (₱)</label>
            <input type="number" name="fee" id="fee" min="0" step="0.01" value="<?= $o('fee') ?>"
                   class="form-control<?= error_class($errors, 'fee') ?>" placeholder="e.g. 50.00">
            <?= field_error($errors, 'fee') ?>
        </div>
    </div>

    <!-- Clearance-specific: Community Tax Certificate details -->
    <div id="clearanceFieldsGroup">
        <div class="form-section-title" style="margin-top:12px;">Community Tax Certificate (Cedula)</div>
        <div class="form-row form-row-3">
            <div class="form-group">
                <label class="form-label" for="ctaNo">CTC No.</label>
                <input type="text" name="cta_number" id="ctaNo" class="form-control" value="<?= $o('cta_number') ?>" placeholder="e.g. 13947982">
            </div>
            <div class="form-group">
                <label class="form-label" for="ctaAt">Issued At</label>
                <input type="text" name="cta_issued_at" id="ctaAt" class="form-control" value="<?= $o('cta_issued_at') ?>" placeholder="e.g. Subic, Zambales">
            </div>
            <div class="form-group">
                <label class="form-label" for="ctaDate">Date Issued</label>
                <input type="text" name="cta_date_issued" id="ctaDate" class="form-control" value="<?= $o('cta_date_issued') ?>" placeholder="e.g. February 8, 2024">
            </div>
        </div>
    </div>

    <details class="more-fields" <?= ($old['business_name'] ?? '') . ($old['requested_by'] ?? '') . ($old['relationship'] ?? '') . ($old['remarks'] ?? '') !== '' ? 'open' : '' ?>>
        <summary>Additional fields (optional)</summary>
        <div class="form-row form-row-2 mt-3">
            <div class="form-group">
                <label class="form-label" for="biz">Business Name</label>
                <input type="text" name="business_name" id="biz" class="form-control" value="<?= $o('business_name') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="reqBy">Requested By</label>
                <input type="text" name="requested_by" id="reqBy" class="form-control" value="<?= $o('requested_by') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="rel">Relationship</label>
                <input type="text" name="relationship" id="rel" class="form-control" value="<?= $o('relationship') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="remarks">Remarks</label>
                <input type="text" name="remarks" id="remarks" class="form-control" value="<?= $o('remarks') ?>">
            </div>
        </div>
    </details>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Preview &amp; Edit →</button>
        <a href="index.php?page=certificates&amp;action=index" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script>
(function () {
    var type = document.getElementById('certType');
    var clearance = document.getElementById('clearanceFieldsGroup');
    var req = document.getElementById('yearsRequired');
    var hint = document.getElementById('yearsHint');
    function toggle() {
        var v = type.value;
        clearance.hidden = v !== 'Clearance';
        var needs = v === 'FirstTimeJobSeeker' || v === 'OathOfUndertaking';
        req.hidden = !needs;
        hint.textContent = needs ? 'Required for this certificate.' : 'Leave blank to print “since birth”.';
    }
    type.addEventListener('change', toggle);
    toggle();

    document.getElementById('issueForm').addEventListener('submit', function (e) {
        var picked = document.querySelector('#residentPicker .picker-value');
        if (!picked.value) {
            e.preventDefault();
            var input = document.getElementById('residentPicker_input');
            input.classList.add('is-invalid');
            input.focus();
            document.querySelector('#residentPicker .picker-selected').textContent = 'Please choose a resident from the list.';
        }
    });
})();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
