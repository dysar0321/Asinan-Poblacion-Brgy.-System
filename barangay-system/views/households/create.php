<?php $pageTitle = 'Add Household — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=households&action=index">Households</a><span>/</span> Create
</div>
<div class="page-title mb-4">Create Household</div>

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

<form method="POST" action="index.php?page=households&action=store"
      class="card" style="max-width:500px;" id="householdForm">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">

    <!-- Hidden field that stores the selected resident ID (submitted with form) -->
    <input type="hidden" name="household_head_id" id="householdHeadId">

    <div class="form-group">
        <label class="form-label">Household Head <span class="required">*</span></label>
        <div class="resident-search-wrap">
            <input type="text" id="residentSearch" class="form-control"
                   placeholder="Type name to search..."
                   autocomplete="off">
            <div class="resident-suggestions" id="suggestions" style="display:none;"></div>
        </div>
        <div id="selectedResident" style="font-size:13px;color:#16a34a;font-weight:600;margin-top:4px;"></div>
    </div>

    <div class="form-group">
        <label class="form-label">Address <span class="required">*</span></label>
        <input type="text" name="address" required class="form-control"
               placeholder="Full household address">
    </div>

    <div class="d-flex gap-2" style="gap:10px;margin-top:8px;">
        <button type="submit" class="btn btn-primary">Create Household</button>
        <a href="index.php?page=households&action=index" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script>
// Build resident list from PHP — includes first, last, middle name and address
const residents = <?= json_encode(array_map(function($r) {
    return [
        'id'   => (int) $r['id'],
        'name' => $r['last_name'] . ', ' . $r['first_name']
                  . ($r['middle_name'] ? ' ' . $r['middle_name'] : ''),
        'addr' => $r['address'],
    ];
}, $residents)) ?>;

const searchInput   = document.getElementById('residentSearch');
const suggestionsEl = document.getElementById('suggestions');
const hiddenInput   = document.getElementById('householdHeadId');
const selectedLabel = document.getElementById('selectedResident');

// Filter residents as the user types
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
                + '<span style="color:#94a3b8;font-size:11px;margin-left:8px;">'
                + escHtml(r.addr) + '</span>';
            div.addEventListener('click', function () {
                searchInput.value         = r.name;
                hiddenInput.value         = r.id;
                selectedLabel.textContent = '✓ ' + r.name;
                selectedLabel.style.color = '#16a34a';
                suggestionsEl.style.display = 'none';
            });
            suggestionsEl.appendChild(div);
        });
    }

    suggestionsEl.style.display = 'block';
});

// Close suggestions when clicking outside
document.addEventListener('click', function (e) {
    if (!e.target.closest('.resident-search-wrap')) {
        suggestionsEl.style.display = 'none';
    }
});

// Validate that a resident was selected before submitting
document.getElementById('householdForm').addEventListener('submit', function (e) {
    if (!hiddenInput.value) {
        e.preventDefault();
        searchInput.style.borderColor = '#ef4444';
        searchInput.focus();
        selectedLabel.textContent = 'Please select a resident from the list.';
        selectedLabel.style.color = '#dc2626';
    }
});

// Reset border colour once user starts typing again
searchInput.addEventListener('input', function () {
    this.style.borderColor = '';
});

function escHtml(str) {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
