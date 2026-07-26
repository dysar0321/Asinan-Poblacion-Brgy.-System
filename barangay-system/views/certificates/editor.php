<?php $pageTitle = 'Edit Certificate — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="mb-4 flex items-center justify-between">
    <div>
        <h1 class="text-xl font-bold text-gray-800">Review &amp; Edit Certificate</h1>
        <p class="text-sm text-gray-500 mt-0.5">Make any corrections below before finalizing. Changes apply only to this document.</p>
    </div>
    <a href="index.php?page=certificates&action=issue"
       class="text-sm text-gray-500 hover:text-gray-700">← Start Over</a>
</div>

<!-- Flash -->
<?php require __DIR__ . '/../layout/flash.php'; ?>

<!-- Editor toolbar note -->
<div class="mb-3 flex items-center gap-2 text-xs text-blue-600 bg-blue-50 border border-blue-200 rounded-lg px-4 py-2">
    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    The master template is not modified. Edits here apply only to this issuance.
</div>

<!-- Quill editor -->
<link rel="stylesheet" href="assets/css/quill.snow.css">

<div class="bg-white border border-gray-300 rounded-xl overflow-hidden shadow-sm mb-4">
    <div id="toolbar">
        <span class="ql-formats">
            <select class="ql-font"></select>
            <select class="ql-size"></select>
        </span>
        <span class="ql-formats">
            <button class="ql-bold"></button>
            <button class="ql-italic"></button>
            <button class="ql-underline"></button>
        </span>
        <span class="ql-formats">
            <select class="ql-align"></select>
        </span>
        <span class="ql-formats">
            <button class="ql-list" value="ordered"></button>
            <button class="ql-list" value="bullet"></button>
        </span>
        <span class="ql-formats">
            <button class="ql-clean"></button>
        </span>
    </div>
    <div id="editor" style="min-height:500px; font-size:12pt;">
        <?= $_SESSION['working_doc']['html'] ?? '' ?>
    </div>
</div>

<!-- Finalize form -->
<form method="POST" action="index.php?page=certificates&action=finalize" id="finalizeForm">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars(Auth::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="edited_html" id="editedHtmlInput">

    <div class="flex gap-3">
        <button type="submit"
            class="bg-blue-500 hover:bg-blue-600 text-white text-sm font-semibold px-6 py-2.5 rounded-lg transition-colors">
            Finalize &amp; Print
        </button>
        <a href="index.php?page=certificates&action=issue"
           class="text-sm text-gray-500 hover:text-gray-700 py-2.5">Cancel</a>
    </div>
</form>

<script src="assets/js/quill.min.js"></script>
<script>
    const quill = new Quill('#editor', {
        theme: 'snow',
        modules: { toolbar: '#toolbar' }
    });

    document.getElementById('finalizeForm').addEventListener('submit', function (e) {
        const html = quill.root.innerHTML;
        if (!html || html.trim() === '<p><br></p>') {
            e.preventDefault();
            alert('The document is empty. Please do not clear all content.');
            return;
        }
        document.getElementById('editedHtmlInput').value = html;
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
