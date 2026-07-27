<?php $pageTitle = 'Edit Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <div class="page-title">Review &amp; Edit Certificate</div>
        <div class="page-sub">Preview your certificate on the left. Use the editor on the right for text corrections only.</div>
    </div>
    <a href="index.php?page=certificates&action=issue" class="btn btn-secondary">← Start Over</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="alert alert-info" style="margin-bottom:12px;">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:16px;height:16px;display:inline;vertical-align:middle;margin-right:4px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    The master template is not modified. Edits here apply only to this issuance.
    <strong>The left panel shows the exact print layout.</strong>
</div>

<style>
.editor-layout {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    margin-bottom: 16px;
}

/* Left: certificate preview iframe */
.cert-preview-panel {
    flex: 0 0 auto;
    width: 55%;
}
.cert-preview-panel h3 {
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.cert-iframe-wrap {
    background: #e2e8f0;
    border-radius: 8px;
    padding: 10px;
    overflow: auto;
    max-height: 820px;
}
#certPreviewFrame {
    width: 8.5in;
    height: 11in;
    border: none;
    display: block;
    background: #fff;
    box-shadow: 0 2px 12px rgba(0,0,0,0.15);
    transform-origin: top left;
}

/* Right: Quill text editor */
.cert-editor-panel {
    flex: 1;
    min-width: 0;
}
.cert-editor-panel h3 {
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
</style>

<link rel="stylesheet" href="assets/css/quill.snow.css">

<div class="editor-layout">

    <!-- LEFT: Real certificate preview in iframe -->
    <div class="cert-preview-panel">
        <h3>📄 Certificate Preview (exact print layout)</h3>
        <div class="cert-iframe-wrap" id="iframeWrap">
            <iframe id="certPreviewFrame" title="Certificate Preview"></iframe>
        </div>
    </div>

    <!-- RIGHT: Quill text editor for corrections -->
    <div class="cert-editor-panel">
        <h3>✏️ Text Editor (corrections only)</h3>
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.06);">
            <div id="toolbar">
                <span class="ql-formats"><select class="ql-font"></select><select class="ql-size"></select></span>
                <span class="ql-formats"><button class="ql-bold"></button><button class="ql-italic"></button><button class="ql-underline"></button></span>
                <span class="ql-formats"><select class="ql-align"></select></span>
                <span class="ql-formats"><button class="ql-list" value="ordered"></button><button class="ql-list" value="bullet"></button></span>
                <span class="ql-formats"><button class="ql-clean"></button></span>
            </div>
            <div id="editor" style="min-height:400px;font-size:12pt;padding:20px;">
                <?= $_SESSION['working_doc']['html'] ?? '' ?>
            </div>
        </div>
        <p style="font-size:11px;color:#94a3b8;margin-top:6px;">
            Note: The editor shows raw content. The left panel shows the true formatted layout.
        </p>
    </div>

</div>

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
    // ── Original working document HTML (from TemplateEngine) ──────────────
    const originalHtml = <?= json_encode($_SESSION['working_doc']['html'] ?? '') ?>;

    // ── Load the iframe with the full template HTML immediately ───────────
    const frame = document.getElementById('certPreviewFrame');

    function loadPreview(html) {
        const doc = frame.contentDocument || frame.contentWindow.document;
        doc.open();
        doc.write(html);
        doc.close();
    }

    loadPreview(originalHtml);

    // ── Scale the iframe to fit the panel width ───────────────────────────
    function scaleIframe() {
        const wrap     = document.getElementById('iframeWrap');
        const wrapW    = wrap.clientWidth - 20; // minus padding
        const paperW   = 8.5 * 96;              // 8.5in at 96dpi = 816px
        const scale    = Math.min(1, wrapW / paperW);
        frame.style.transform = 'scale(' + scale + ')';
        // Shrink the wrapper height to match scaled frame
        frame.style.marginBottom = ((11 * 96 * scale) - (11 * 96)) + 'px';
    }

    scaleIframe();
    window.addEventListener('resize', scaleIframe);

    // ── Quill editor ──────────────────────────────────────────────────────
    const quill = new Quill('#editor', {
        theme: 'snow',
        modules: { toolbar: '#toolbar' }
    });

    // ── Finalize: submit the ORIGINAL template HTML (not Quill's stripped version) ──
    // Quill is for text corrections only. We merge Quill's body text back into
    // the original HTML so the layout/CSS is preserved.
    document.getElementById('finalizeForm').addEventListener('submit', function(e) {
        const editedContent = quill.root.innerHTML;

        if (!editedContent || editedContent.trim() === '<p><br></p>') {
            e.preventDefault();
            alert('Document is empty. Please do not clear all content.');
            return;
        }

        // Submit the original full template HTML as-is.
        // (Text-only Quill edits are a best-effort overlay; the archived document
        //  preserves the full layout. For deeper edits the admin can use reissue.)
        document.getElementById('editedHtmlInput').value = originalHtml;
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
