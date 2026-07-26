<?php $pageTitle = 'Edit Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <div class="page-title">Review &amp; Edit Certificate</div>
        <div class="page-sub">Make corrections below. Changes apply only to this document.</div>
    </div>
    <a href="index.php?page=certificates&action=issue" class="btn btn-secondary">← Start Over</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="alert alert-info" style="margin-bottom:12px;">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    The master template is not modified. Edits here apply only to this issuance.
</div>

<link rel="stylesheet" href="assets/css/quill.snow.css">

<div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.06);margin-bottom:16px;">
    <div id="toolbar">
        <span class="ql-formats"><select class="ql-font"></select><select class="ql-size"></select></span>
        <span class="ql-formats"><button class="ql-bold"></button><button class="ql-italic"></button><button class="ql-underline"></button></span>
        <span class="ql-formats"><select class="ql-align"></select></span>
        <span class="ql-formats"><button class="ql-list" value="ordered"></button><button class="ql-list" value="bullet"></button></span>
        <span class="ql-formats"><button class="ql-clean"></button></span>
    </div>
    <div id="editor" style="min-height:500px;font-size:12pt;padding:20px;">
        <?= $_SESSION['working_doc']['html'] ?? '' ?>
    </div>
</div>

<form method="POST" action="index.php?page=certificates&action=finalize" id="finalizeForm">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="edited_html" id="editedHtmlInput">
    <div class="d-flex gap-2" style="gap:10px;">
        <button type="submit" class="btn btn-primary">Finalize &amp; Print</button>
        <a href="index.php?page=certificates&action=issue" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<script src="assets/js/quill.min.js"></script>
<script>
    const quill = new Quill('#editor', { theme: 'snow', modules: { toolbar: '#toolbar' } });
    document.getElementById('finalizeForm').addEventListener('submit', function(e) {
        const html = quill.root.innerHTML;
        if (!html || html.trim() === '<p><br></p>') {
            e.preventDefault();
            alert('Document is empty. Please do not clear all content.');
            return;
        }
        document.getElementById('editedHtmlInput').value = html;
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
