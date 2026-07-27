<?php $pageTitle = 'Edit Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <div class="page-title">Review &amp; Edit Certificate</div>
        <div class="page-sub">Click any text on the certificate to edit it. The toolbar above applies formatting to selected text.</div>
    </div>
    <a href="index.php?page=certificates&action=issue" class="btn btn-secondary">← Start Over</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="alert alert-info" style="margin-bottom:12px;">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:16px;height:16px;display:inline;vertical-align:middle;margin-right:4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    The master template is not modified. Edits here apply only to this issuance.
</div>

<link rel="stylesheet" href="assets/css/quill.snow.css">

<style>
/* Wrap the Quill toolbar and the certificate together */
.cert-editor-wrap {
    background: #fff;
    border: 1px solid #ccc;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 16px;
    box-shadow: 0 1px 3px rgba(0,0,0,.06);
}

/* Reuse the Quill snow toolbar styles — we build our own toolbar
   that looks identical but drives execCommand on the iframe */
#quill-style-toolbar {
    display: flex;
    align-items: center;
    gap: 2px;
    padding: 6px 10px;
    border-bottom: 1px solid #ccc;
    background: #fff;
    flex-wrap: wrap;
}

/* Mirror Quill's .ql-formats spacing */
.ql-fmt {
    display: inline-flex;
    align-items: center;
    gap: 1px;
    margin-right: 10px;
}

/* Mirror Quill snow button style */
#quill-style-toolbar button {
    background: transparent;
    border: none;
    cursor: pointer;
    width: 28px;
    height: 28px;
    padding: 3px;
    border-radius: 3px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #444;
    font-size: 14px;
    font-family: inherit;
    transition: background 0.12s, color 0.12s;
}
#quill-style-toolbar button:hover { background: #f0f0f0; }
#quill-style-toolbar button.ql-active { color: #06c; }

/* Quill-style select */
#quill-style-toolbar select {
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 13px;
    color: #444;
    padding: 3px 4px;
    height: 28px;
    border-radius: 3px;
}
#quill-style-toolbar select:hover { background: #f0f0f0; }

/* SVG icons inside buttons */
#quill-style-toolbar button svg {
    width: 18px;
    height: 18px;
    fill: currentColor;
}

/* The certificate iframe */
#certFrame {
    display: block;
    width: 8.5in;
    height: 11in;
    border: none;
    background: #fff;
    transform-origin: top left;
}

.cert-frame-bg {
    background: #f1f5f9;
    padding: 16px;
    overflow: auto;
}

/* Reset button */
.reset-btn {
    margin-left: auto;
    background: transparent;
    border: 1px solid #d1d5db;
    color: #6b7280;
    border-radius: 3px;
    padding: 3px 10px;
    font-size: 12px;
    cursor: pointer;
}
.reset-btn:hover { background: #fee2e2; color: #dc2626; border-color: #fca5a5; }
</style>

<div class="cert-editor-wrap">

    <!-- Quill-style toolbar (drives iframe contenteditable) -->
    <div id="quill-style-toolbar">
        <div class="ql-fmt">
            <!-- Bold -->
            <button title="Bold" onclick="cmd('bold')">
                <svg viewBox="0 0 18 18"><path class="ql-stroke" d="M5,4H9.5A2.5,2.5,0,0,1,12,6.5v0A2.5,2.5,0,0,1,9.5,9H5A0,0,0,0,1,5,9V4A0,0,0,0,1,5,4Z"/><path class="ql-stroke" d="M5,9h5.5A2.5,2.5,0,0,1,13,11.5v0A2.5,2.5,0,0,1,10.5,14H5a0,0,0,0,1,0,0V9A0,0,0,0,1,5,9Z"/></svg>
            </button>
            <!-- Italic -->
            <button title="Italic" onclick="cmd('italic')">
                <svg viewBox="0 0 18 18"><line class="ql-stroke" x1="7" x2="13" y1="4" y2="4"/><line class="ql-stroke" x1="5" x2="11" y1="14" y2="14"/><line class="ql-stroke" x1="8" x2="10" y1="14" y2="4"/></svg>
            </button>
            <!-- Underline -->
            <button title="Underline" onclick="cmd('underline')">
                <svg viewBox="0 0 18 18"><path class="ql-stroke" d="M5,3V9a4.012,4.012,0,0,0,4,4H9a4.012,4.012,0,0,0,4-4V3"/><rect class="ql-fill" height="1" rx="0.5" ry="0.5" width="12" x="3" y="15"/></svg>
            </button>
        </div>

        <div class="ql-fmt">
            <!-- Align left -->
            <button title="Align Left" onclick="cmd('justifyLeft')">
                <svg viewBox="0 0 18 18"><line class="ql-stroke" x1="3" x2="15" y1="9" y2="9"/><line class="ql-stroke" x1="3" x2="13" y1="14" y2="14"/><line class="ql-stroke" x1="3" x2="9" y1="4" y2="4"/></svg>
            </button>
            <!-- Align center -->
            <button title="Center" onclick="cmd('justifyCenter')">
                <svg viewBox="0 0 18 18"><line class="ql-stroke" x1="15" x2="3" y1="9" y2="9"/><line class="ql-stroke" x1="14" x2="4" y1="14" y2="14"/><line class="ql-stroke" x1="12" x2="6" y1="4" y2="4"/></svg>
            </button>
            <!-- Align right -->
            <button title="Align Right" onclick="cmd('justifyRight')">
                <svg viewBox="0 0 18 18"><line class="ql-stroke" x1="15" x2="3" y1="9" y2="9"/><line class="ql-stroke" x1="15" x2="5" y1="14" y2="14"/><line class="ql-stroke" x1="15" x2="9" y1="4" y2="4"/></svg>
            </button>
            <!-- Justify -->
            <button title="Justify" onclick="cmd('justifyFull')">
                <svg viewBox="0 0 18 18"><line class="ql-stroke" x1="15" x2="3" y1="9" y2="9"/><line class="ql-stroke" x1="15" x2="3" y1="14" y2="14"/><line class="ql-stroke" x1="15" x2="3" y1="4" y2="4"/></svg>
            </button>
        </div>

        <div class="ql-fmt">
            <!-- Font size -->
            <select title="Font Size" onchange="cmdVal('fontSize', this.value); this.selectedIndex=0;">
                <option value="" selected disabled>Size</option>
                <option value="1">8pt</option>
                <option value="2">10pt</option>
                <option value="3">12pt</option>
                <option value="4">14pt</option>
                <option value="5">18pt</option>
                <option value="6">24pt</option>
                <option value="7">36pt</option>
            </select>
        </div>

        <div class="ql-fmt">
            <!-- Font color -->
            <input type="color" title="Text Color" value="#000000"
                   onchange="cmdVal('foreColor', this.value)"
                   style="width:28px;height:28px;border:none;padding:2px;cursor:pointer;background:transparent;">
        </div>

        <!-- Reset -->
        <button class="reset-btn" onclick="resetCert()" title="Undo all edits">↺ Reset</button>
    </div>

    <!-- Certificate canvas -->
    <div class="cert-frame-bg" id="frameBg">
        <iframe id="certFrame" title="Certificate"></iframe>
    </div>

</div>

<!-- Finalize form -->
<form method="POST" action="index.php?page=certificates&action=finalize" id="finalizeForm">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="edited_html" id="editedHtmlInput">
    <div class="d-flex gap-2" style="gap:10px;">
        <button type="submit" class="btn btn-primary">✅ Finalize &amp; Print</button>
        <a href="index.php?page=certificates&action=issue" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script src="assets/js/quill.min.js"></script>
<script>
const originalHtml = <?= json_encode($_SESSION['working_doc']['html'] ?? '') ?>;
const frame = document.getElementById('certFrame');

// ── Load certificate into iframe and enable contenteditable ───────────────
function loadCert(html) {
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.open();
    doc.write(html);
    doc.close();

    doc.body.contentEditable = 'true';
    doc.body.spellcheck = false;
    doc.designMode = 'on'; // enables execCommand on the iframe document

    // Inject editing styles into the iframe
    const style = doc.createElement('style');
    style.textContent = `
        body { outline: none; }
        [contenteditable]:focus { outline: none; }
        img { pointer-events: none; user-select: none; }
        ::selection { background: rgba(37,99,235,0.2); }
    `;
    doc.head.appendChild(style);
}

loadCert(originalHtml);

// ── Scale iframe to fit the container ────────────────────────────────────
function scaleFrame() {
    const bg     = document.getElementById('frameBg');
    const availW = bg.clientWidth - 32;
    const paperW = 8.5 * 96;
    const scale  = Math.min(1, availW / paperW);
    frame.style.transform = 'scale(' + scale + ')';
    const scaledH = Math.round(11 * 96 * scale);
    frame.style.marginBottom = (scaledH - Math.round(11 * 96)) + 'px';
    bg.style.minHeight = (scaledH + 32) + 'px';
}
scaleFrame();
window.addEventListener('resize', scaleFrame);

// ── execCommand helpers ───────────────────────────────────────────────────
function cmd(command) {
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.execCommand(command, false, null);
    frame.contentWindow.focus();
}

function cmdVal(command, value) {
    if (!value) return;
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.execCommand(command, false, value);
    frame.contentWindow.focus();
}

// ── Reset ─────────────────────────────────────────────────────────────────
function resetCert() {
    if (confirm('Reset all edits and restore the original certificate content?')) {
        loadCert(originalHtml);
        scaleFrame();
    }
}

// ── Finalize: capture full iframe HTML ────────────────────────────────────
document.getElementById('finalizeForm').addEventListener('submit', function(e) {
    const doc = frame.contentDocument || frame.contentWindow.document;

    // Disable editing before capture so the attribute isn't archived
    doc.designMode = 'off';
    doc.body.contentEditable = 'false';

    const fullHtml = '<!DOCTYPE html>' + doc.documentElement.outerHTML;

    if (!fullHtml || fullHtml.length < 100) {
        e.preventDefault();
        alert('Document appears empty. Please do not delete all content.');
        doc.designMode = 'on';
        doc.body.contentEditable = 'true';
        return;
    }

    document.getElementById('editedHtmlInput').value = fullHtml;
});
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
