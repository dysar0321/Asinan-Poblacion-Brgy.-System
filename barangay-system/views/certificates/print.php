<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate — Print</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        body { background: #f1f5f9; }
        .print-toolbar {
            background: #2563eb; color: #fff;
            padding: 10px 20px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .print-toolbar strong { font-size: 15px; }
        .print-toolbar .d-flex { display:flex; gap:8px; align-items:center; }
        .cert-preview { max-width: 900px; margin: 24px auto; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.1); }
        @media print {
            .print-toolbar { display: none !important; }
            body { background: #fff; }
            .cert-preview { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>

<div class="print-toolbar no-print">
    <strong>Certificate Ready to Print</strong>
    <div class="d-flex">
        <button onclick="window.print()" class="btn btn-secondary">🖨 Print</button>
        <?php if (!empty($certificate)): ?>
            <a href="index.php?page=certificates&action=detail&id=<?= (int)$certificate['id'] ?>" class="btn btn-secondary">View Record</a>
        <?php endif; ?>
        <a href="index.php?page=certificates&action=index" class="btn btn-secondary">← Back</a>
    </div>
</div>

<div class="cert-preview">
    <?= $archive['final_html'] ?? '' ?>
</div>

<script>
    window.addEventListener('load', function() {
        setTimeout(function() { window.print(); }, 600);
    });
</script>
</body>
</html>
