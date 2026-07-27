<?php $pageTitle = 'Issue Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=certificates&action=index">Certificates</a><span>/</span> Issue New
</div>
<div class="page-title mb-4">Issue Certificate</div>

<style>
.resident-search-wrap { position: relative; }
.resident-suggestions {
    position: absolute; top: 100%; left: 0; right: 0; z-index: 100;
    background: #fff; border: 1px solid #cbd5e1; border-top: none;
    border-radius: 0 0 7px 7px; max-height: 220px; overflow-y: auto;
    box-shadow: 0 4px 12px rgba(0,0,0,.1);
}
.resident-suggestions div {
    padding: 9px 12px; cursor: pointer; font-size: 13px; color: #1e293b;
    border-bottom: 1px solid #f1f5f9;
}
.resident-suggestions div:last-child { border-bottom: none; }
.resident-suggestions div:hover { background: #eff6ff; color: #2563eb; }
.resident-suggestions .no-results { color: #94a3b8; cursor: default; }
.resident-suggestions .no-results:hover { background: none; color: #94a3b8; }
</style>

<form method="POST" action="index.php?page=certificates&action=preview"
      class="card" style="max-width:700px;" id="issueForm">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="resident_id" id="residentIdInput"
           value="<?= $preselect ? (int)$preselect : '' ?>">

    <div class="form-row form-row-2">
        <div class="form-group">
            <label class="form-label">Resident <span class="required">*</span></label>
            <div class="resident-search-wrap">
                <input type="text" id="residentSearch" class="form-control"
                       placeholder="Type name to search..."
                       autocomplete="off"
                       value="<?php
                           if ($preselect) {
                               foreach ($residents as $r) {
                                   if ((int)$r['id'] === $preselect) {
                                       echo htmlspecialchars($r['last_name'].', '.$r['first_name'], ENT_QUOTES, 'UTF-8');
                                       break;
                                   }
                               }
                           }
                       ?>">
                <div class="resident-suggestions" id="suggestions" style="display:none;"></div>
            </div>
            <div class="text-muted text-sm mt-1" id="selectedResident" style="color:#16a34a;font-weight:600;">
                <?php
                if ($preselect) {
                    foreach ($residents as $r) {
                        if ((int)$r['id'] === $preselect) {
                            echo '✓ ' . htmlspecialchars($r['last_name'].', '.$r['first_name'], ENT_QUOTES, 'UTF-8');
                            break;
                        }
                    }
                }
                ?>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Certificate Type <span class="required">*</span></label>
            <select name="cert_type" required class="form-control">
                <option value="">— Select Type —</option>
                <?php foreach ($certTypes as $t): ?>
                    <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label class="form-label">Purpose <span class="required">*</span></label>
        <input type="text" name="purpose" required class="form-control"
               placeholder="e.g. Employment, Scholarship, Medical Assistance">
    </div>

    <!-- Residency-specific: free-text details sentence shown in the body paragraph -->
    <div class="form-group" id="residencyDetailsGroup" style="display:none;">
        <label class="form-label">Residency Details <span class="required">*</span></label>
        <textarea name="residency_details" id="residencyDetailsField" rows="3"
                  class="form-control"
                  placeholder="e.g. of legal age, a natural born Filipino citizen is personally known to me and a bonafide resident of this barangay at Asinan Poblacion Subic, Zambales since birth."></textarea>
        <div class="text-muted text-sm mt-1" style="font-size:11px;">
            This sentence will appear directly after the resident's name in the certificate body.
        </div>
    </div>

    <!-- Clearance-specific: Community Tax Certificate details -->
    <div id="clearanceFieldsGroup" style="display:none;">
        <div class="form-section-title" style="margin-top:12px;">Community Tax Certificate</div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label">CTA / CTC No.</label>
                <input type="text" name="cta_number" class="form-control" placeholder="e.g. 13947982">
            </div>
            <div class="form-group">
                <label class="form-label">Issued At</label>
                <input type="text" name="cta_issued_at" class="form-control" placeholder="e.g. Subic, Zambales">
            </div>
            <div class="form-group">
                <label class="form-label">Date Issued</label>
                <input type="text" name="cta_date_issued" class="form-control" placeholder="e.g. February 08, 2024">
            </div>
        </div>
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

<script>
// Build resident data from PHP
const residents = <?= json_encode(array_map(function($r) {
    return [
        'id'   => (int) $r['id'],
        'name' => $r['last_name'] . ', ' . $r['first_name'] . ($r['middle_name'] ? ' ' . $r['middle_name'] : ''),
        'addr' => $r['address'],
    ];
}, $residents)) ?>;

// Show/hide Residency Details field based on certificate type
const certTypeSelect     = document.querySelector('select[name="cert_type"]');
const residencyGroup     = document.getElementById('residencyDetailsGroup');
const residencyField     = document.getElementById('residencyDetailsField');
const clearanceGroup     = document.getElementById('clearanceFieldsGroup');

function toggleResidencyFields() {
    const val = certTypeSelect.value;
    const isResidency = val === 'Residency';
    const isClearance = val === 'Clearance';

    residencyGroup.style.display = isResidency ? 'block' : 'none';
    residencyField.required = isResidency;

    clearanceGroup.style.display = isClearance ? 'block' : 'none';
}

certTypeSelect.addEventListener('change', toggleResidencyFields);
toggleResidencyFields(); // run on page load in case of browser back-fill

const searchInput   = document.getElementById('residentSearch');
const suggestionsEl = document.getElementById('suggestions');
const hiddenInput   = document.getElementById('residentIdInput');
const selectedLabel = document.getElementById('selectedResident');

searchInput.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    suggestionsEl.innerHTML = '';

    if (q.length < 1) {
        suggestionsEl.style.display = 'none';
        hiddenInput.value = '';
        selectedLabel.textContent = '';
        return;
    }

    const matches = residents.filter(r =>
        r.name.toLowerCase().includes(q) || r.addr.toLowerCase().includes(q)
    ).slice(0, 10);

    if (matches.length === 0) {
        suggestionsEl.innerHTML = '<div class="no-results">No residents found</div>';
    } else {
        matches.forEach(r => {
            const div = document.createElement('div');
            div.innerHTML = '<strong>' + escHtml(r.name) + '</strong>'
                + '<span style="color:#94a3b8;font-size:11px;margin-left:8px;">' + escHtml(r.addr) + '</span>';
            div.addEventListener('click', function () {
                searchInput.value    = r.name;
                hiddenInput.value    = r.id;
                selectedLabel.textContent = '✓ ' + r.name;
                selectedLabel.style.color = '#16a34a';
                suggestionsEl.style.display = 'none';
            });
            suggestionsEl.appendChild(div);
        });
    }

    suggestionsEl.style.display = 'block';
});

// Hide on outside click
document.addEventListener('click', function (e) {
    if (!e.target.closest('.resident-search-wrap')) {
        suggestionsEl.style.display = 'none';
    }
});

// Validate resident is selected on submit
document.getElementById('issueForm').addEventListener('submit', function (e) {
    if (!hiddenInput.value) {
        e.preventDefault();
        searchInput.style.borderColor = '#ef4444';
        searchInput.focus();
        selectedLabel.textContent = 'Please select a resident from the list.';
        selectedLabel.style.color = '#dc2626';
    }
});

function escHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
