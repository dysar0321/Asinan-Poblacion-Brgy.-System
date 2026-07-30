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

    <!-- Purpose: shown only for cert types that require it -->
    <div class="form-group" id="purposeGroup">
        <label class="form-label">Purpose <span class="required">*</span></label>
        <input type="text" name="purpose" id="purposeInput" class="form-control"
               placeholder="e.g. Employment, Scholarship, Medical Assistance">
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

    <!-- First Time Job Seeker / Oath of Undertaking: Years of Residency -->
    <div class="form-group" id="yearsOfResidencyGroup" style="display:none;margin-top:12px;">
        <label class="form-label">Years of Residency <span class="required">*</span></label>
        <input type="number" name="years_of_residency" min="1" max="100" class="form-control"
               placeholder="e.g. 20">
    </div>

    <!-- Deceased Certification fields -->
    <div id="deceasedFieldsGroup" style="display:none;margin-top:12px;">
        <div class="form-section-title">Deceased Certification Details</div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label">Deceased Person's Full Name <span class="required">*</span></label>
                <input type="text" name="deceased_full_name" class="form-control" placeholder="e.g. Rev. Fr. Juan E. Pastor Jr.">
            </div>
            <div class="form-group">
                <label class="form-label">Informant Name <span class="required">*</span></label>
                <input type="text" name="informant_name" class="form-control" placeholder="e.g. Rev. Fr. John Nathaniel Cube of Saint James Parish">
            </div>
            <div class="form-group">
                <label class="form-label">Requestor Name <span class="required">*</span></label>
                <input type="text" name="requestor_name" class="form-control" placeholder="e.g. Mr. Ricky Lumanlan">
            </div>
        </div>
    </div>

    <!-- Live-In Partners fields -->
    <div id="liveInFieldsGroup" style="display:none;margin-top:12px;">
        <div class="form-section-title">Live-In Partner Details</div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label">Partner's Full Name <span class="required">*</span></label>
                <input type="text" name="partner_full_name" class="form-control" placeholder="e.g. Ma. Jeosane T. Ignacio">
            </div>
            <div class="form-group">
                <label class="form-label">Live-In Since <span class="required">*</span></label>
                <input type="text" name="livein_since" class="form-control" placeholder="e.g. November 2013">
            </div>
        </div>
    </div>

    <!-- Business Endorsement fields -->
    <div id="businessEndorsementGroup" style="display:none;margin-top:12px;">
        <div class="form-section-title">Business Endorsement Details</div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label">Addressee Name <span class="required">*</span></label>
                <input type="text" name="addressee_name" class="form-control" placeholder="e.g. Ms. Maria Elisa R. Mirador">
            </div>
            <div class="form-group">
                <label class="form-label">Addressee Title <span class="required">*</span></label>
                <input type="text" name="addressee_title" class="form-control" placeholder="e.g. OIC-Business Processing and Licensing Officer">
            </div>
            <div class="form-group">
                <label class="form-label">Endorsement Purpose <span class="required">*</span></label>
                <input type="text" name="endorsement_purpose" class="form-control" placeholder="e.g. BUSINESS CLEARANCE/ BUSINESS PERMIT for NEW BUSINESS">
            </div>
            <div class="form-group">
                <label class="form-label">Business Name <span class="required">*</span></label>
                <input type="text" name="business_name" class="form-control" placeholder="e.g. Nympha Sari-Sari Store">
            </div>
            <div class="form-group">
                <label class="form-label">Type of Business <span class="required">*</span></label>
                <input type="text" name="business_type" class="form-control" placeholder="e.g. Sari-Sari Store">
            </div>
        </div>
    </div>

    <!-- Additional Fields (optional) — hidden for certificate types that have their own dedicated fields -->
    <div id="additionalFieldsGroup">
        <div class="form-section-title" style="margin-top:16px;">Additional Fields (optional)</div>
        <div class="form-row form-row-2">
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

// Show/hide type-specific fields based on certificate type selection
const certTypeSelect          = document.querySelector('select[name="cert_type"]');
const clearanceGroup          = document.getElementById('clearanceFieldsGroup');
const yearsOfResidencyGroup   = document.getElementById('yearsOfResidencyGroup');
const deceasedFieldsGroup     = document.getElementById('deceasedFieldsGroup');
const liveInFieldsGroup       = document.getElementById('liveInFieldsGroup');
const businessEndorsementGroup= document.getElementById('businessEndorsementGroup');

function toggleCertFields() {
    const val = certTypeSelect.value;

    // Types that do NOT need Purpose or Additional Fields
    const noPurposeTypes = ['CertificationDeceased', 'GoodMoralCharacter', 'LiveInPartners', 'LowIncome', 'BusinessEndorsement'];
    const hidePurpose = noPurposeTypes.includes(val);

    const purposeGroup       = document.getElementById('purposeGroup');
    const purposeInput       = document.getElementById('purposeInput');
    const additionalGroup    = document.getElementById('additionalFieldsGroup');

    purposeGroup.style.display    = hidePurpose ? 'none' : 'block';
    purposeInput.required         = !hidePurpose;
    additionalGroup.style.display = hidePurpose ? 'none' : 'block';

    clearanceGroup.style.display           = (val === 'Clearance')                                        ? 'block' : 'none';
    yearsOfResidencyGroup.style.display    = (val === 'FirstTimeJobSeeker' || val === 'OathOfUndertaking') ? 'block' : 'none';
    deceasedFieldsGroup.style.display      = (val === 'CertificationDeceased')                            ? 'block' : 'none';
    liveInFieldsGroup.style.display        = (val === 'LiveInPartners')                                   ? 'block' : 'none';
    businessEndorsementGroup.style.display = (val === 'BusinessEndorsement')                              ? 'block' : 'none';
}

certTypeSelect.addEventListener('change', toggleCertFields);
toggleCertFields();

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
