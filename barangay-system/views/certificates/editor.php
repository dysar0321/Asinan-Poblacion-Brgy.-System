<?php $pageTitle = 'Edit Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <div class="page-title">Review &amp; Edit Certificate</div>
        <div class="page-sub">Click any text on the certificate to edit it directly. Changes apply only to this issuance.</div>
    </div>
    <a href="index.php?page=certificates&action=issue" class="btn btn-secondary">← Start Over</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<style>
/* Toolbar above the certificate */
.cert-toolbar {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #1e293b;
    padding: 8px 12px;
    border-radius: 8px 8px 0 0;
    flex-wrap: wrap;
}
.cert-toolbar button {
    background: #334155;
    border: 1px solid #475569;
    color: #f1f5f9;
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 13px;
    cursor: pointer;
    font-family: inherit;
    transition: background 0.15s;
}
.cert-toolbar button:hover { background: #2563eb; border-color: #2563eb; }
.cert-toolbar button.active { background: #2563eb; border-color: #2563eb; }
.cert-toolbar .sep { width: 1px; height: 22px; background: #475569; margin: 0 4px; }
.cert-toolbar select {
    background: #334155;
    border: 1px solid #475569;
    color: #f1f5f9;
    padding: 4px 6px;
    border-radius: 5px;
    font-size: 13px;
    cursor: pointer;
}
.cert-toolbar .toolbar-hint {
    margin-left: auto;
    font-size: 12px;
    color: #94a3b8;
}

/* iframe wrapper */
.cert-frame-outer {
    background: #475569;
    border-radius: 0 0 8px 8px;
    padding: 16px;
    overflow: auto;
}
#certFrame {
    display: block;
    width: 8.5in;
    height: 11in;
    border: none;
    background: #fff;
    box-shadow: 0 4px 24px rgba(0,0,0,0.3);
    transform-origin: top left;
}

/* Action buttons */
.editor-actions {
    display: flex;
    gap: 10px;
    margin-top: 14px;
    align-items: center;
}
.edit-mode-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
    border-radius: 20px;
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 600;
}
.edit-mode-badge .dot {
    width: 7px; height: 7px;
    background: #16a34a;
    border-radius: 50%;
    animation: pulse 1.5s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
}
</style>

<!-- Formatting toolbar -->
<div class="cert-toolbar" id="certToolbar">
    <button onclick="execCmd('bold')" title="Bold"><b>B</b></button>
    <button onclick="execCmd('italic')" title="Italic"><i>I</i></button>
    <button onclick="execCmd('underline')" title="Underline"><u>U</u></button>
    <div class="sep"></div>
    <button onclick="execCmd('justifyLeft')" title="Align Left">&#8676;</button>
    <button onclick="execCmd('justifyCenter')" title="Center">&#8801;</button>
    <button onclick="execCmd('justifyRight')" title="Align Right">&#8677;</button>
    <button onclick="execCmd('justifyFull')" title="Justify">&#9636;</button>
    <div class="sep"></div>
    <select onchange="execCmdVal('fontSize', this.value); this.value='';" title="Font size">
        <option value="">Size</option>
        <option value="1">8pt</option>
        <option value="2">10pt</option>
        <option value="3">12pt</option>
        <option value="4">14pt</option>
        <option value="5">18pt</option>
        <option value="6">24pt</option>
        <option value="7">36pt</option>
    </select>
    <div class="sep"></div>
    <button onclick="resetEdits()" title="Reset all edits to original" style="background:#7f1d1d;border-color:#991b1b;">↺ Reset</button>
    <span class="toolbar-hint">Click any text on the certificate to edit</span>
</div>

<!-- Certificate in editable iframe -->
<div class="cert-frame-outer" id="frameOuter">
    <iframe id="certFrame" title="Certificate"></iframe>
</div>

<!-- Finalize form -->
<form method="POST" action="index.php?page=certificates&action=finalize" id="finalizeForm">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="edited_html" id="editedHtmlInput">

    <div class="editor-actions">
        <span class="edit-mode-badge"><span class="dot"></span> Edit Mode Active</span>
        <button type="submit" class="btn btn-primary">✅ Finalize &amp; Print</button>
        <a href="index.php?page=certificates&action=issue" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script>
const originalHtml = <?= json_encode($_SESSION['working_doc']['html'] ?? '') ?>;
const frame        = document.getElementById('certFrame');

// ── Write the certificate HTML into the iframe and make it editable ──────
function loadCert(html) {
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.open();
    doc.write(html);
    doc.close();

    // Make the entire document body editable
    doc.body.contentEditable = 'true';
    doc.body.spellcheck = false;

    // Style the editable state: highlight text on hover/focus so user
    // knows what's editable, but don't show ugly browser outlines
    const style = doc.createElement('style');
    style.id = 'edit-hover-styles';
    style.textContent = `
        [contenteditable] { outline: none; }
        [contenteditable]:focus { outline: none; }
        /* Subtle blue highlight on hovered text nodes so user sees editable areas */
        p:hover, span:hover, h1:hover, h2:hover, div:hover {
            background: rgba(59, 130, 246, 0.06);
            border-radius: 2px;
            cursor: text;
        }
        /* Images should NOT be editable — keep them locked */
        img { pointer-events: none; user-select: none; }
    `;
    doc.head.appendChild(style);

    // Hide hover highlights before printing, restore after
    frame.contentWindow.addEventListener('beforeprint', function() {
        const s = doc.getElementById('edit-hover-styles');
        if (s) s.disabled = true;
    });
    frame.contentWindow.addEventListener('afterprint', function() {
        const s = doc.getElementById('edit-hover-styles');
        if (s) s.disabled = false;
    });
}

loadCert(originalHtml);

// ── Scale iframe to fit the panel ────────────────────────────────────────
function scaleFrame() {
    const outer = document.getElementById('frameOuter');
    const availW = outer.clientWidth - 32;       // minus padding
    const paperW = 8.5 * 96;                     // 816px at 96dpi
    const scale  = Math.min(1, availW / paperW);
    frame.style.transform = 'scale(' + scale + ')';
    // Collapse the dead space below the scaled-down frame
    const scaledH = 11 * 96 * scale;
    frame.style.marginBottom = (scaledH - 11 * 96) + 'px';
    outer.style.height = (scaledH + 32) + 'px';
}

scaleFrame();
window.addEventListener('resize', scaleFrame);

// ── Toolbar commands (operate on the iframe's document) ──────────────────
function execCmd(cmd) {
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.execCommand(cmd, false, null);
    frame.contentWindow.focus();
}

function execCmdVal(cmd, val) {
    if (!val) return;
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.execCommand(cmd, false, val);
    frame.contentWindow.focus();
}

// ── Reset all edits back to original ────────────────────────────────────
function resetEdits() {
    if (confirm('Reset all edits and restore the original certificate text?')) {
        loadCert(originalHtml);
        scaleFrame();
    }
}

// ── On submit: capture the full edited iframe HTML ───────────────────────
document.getElementById('finalizeForm').addEventListener('submit', function(e) {
    const doc      = frame.contentDocument || frame.contentWindow.document;

    // Turn off contentEditable before capturing so it doesn't end up archived
    doc.body.contentEditable = 'false';

    // Remove the edit hover stylesheet so it isn't baked into the archive
    const hoverStyle = doc.getElementById('edit-hover-styles');
    if (hoverStyle) hoverStyle.remove();

    const fullHtml = '<!DOCTYPE html>' + doc.documentElement.outerHTML;

    if (!fullHtml || fullHtml.length < 100) {
        e.preventDefault();
        alert('Document appears empty. Please do not delete all content.');
        doc.body.contentEditable = 'true';
        return;
    }

    document.getElementById('editedHtmlInput').value = fullHtml;
});
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
