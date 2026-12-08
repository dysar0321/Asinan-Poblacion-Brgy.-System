<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate <?= e(Certificate::numberOf($certificate)) ?> — Print</title>
    <style>
        html, body { margin: 0; padding: 0; background: #e2e8f0; font-family: 'Segoe UI', Arial, sans-serif; }
        .print-toolbar {
            background: #1d4ed8; color: #fff; padding: 10px 16px;
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
            position: sticky; top: 0; z-index: 10;
        }
        .print-toolbar strong { font-size: 15px; }
        .print-toolbar .btns { display: flex; gap: 8px; flex-wrap: wrap; }
        .print-toolbar a, .print-toolbar button {
            background: #fff; color: #1d4ed8; border: 0; border-radius: 6px; padding: 8px 14px;
            font: 600 14px 'Segoe UI', Arial, sans-serif; cursor: pointer; text-decoration: none;
        }
        .print-note { color: #dbeafe; font-size: 13px; }
        /* The archived certificate is shown in a frame so its own styles stay separate. */
        .sheet-wrap { padding: 20px; display: flex; justify-content: center; overflow: auto; }
        #certFrame { width: 8.5in; height: 11in; border: 0; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
        @media print {
            .print-toolbar { display: none !important; }
            html, body { background: #fff; }
            .sheet-wrap { padding: 0; }
            #certFrame { box-shadow: none; }
        }
        @page { size: letter portrait; margin: 0; }
    </style>
</head>
<body>

<div class="print-toolbar">
    <div>
        <strong><?= !empty($_GET['new']) ? 'Saved as ' : 'Certificate ' ?><?= e(Certificate::numberOf($certificate)) ?></strong>
        <div class="print-note">Use Letter size paper, scale 100% (no "fit to page").</div>
    </div>
    <div class="btns">
        <button type="button" id="printBtn">🖨 Print</button>
        <a href="index.php?page=certificates&amp;action=detail&amp;id=<?= (int) $certificate['id'] ?>">View Record</a>
        <a href="index.php?page=certificates&amp;action=issue">Issue Another</a>
        <a href="index.php?page=certificates&amp;action=index">← Records</a>
    </div>
</div>

<div class="sheet-wrap">
    <iframe id="certFrame" title="Certificate" srcdoc="<?= e(DocumentArchive::forDisplay($archive['final_html'] ?? '<p>No archived document found.</p>')) ?>"></iframe>
</div>

<script>
(function () {
    var frame = document.getElementById('certFrame');
    function printCert() { frame.contentWindow.focus(); frame.contentWindow.print(); }
    document.getElementById('printBtn').addEventListener('click', printCert);
    frame.addEventListener('load', function () { setTimeout(printCert, 400); });
})();
</script>
</body>
</html>
