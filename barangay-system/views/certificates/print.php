<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate — Print</title>
    <link rel="stylesheet" href="assets/css/tailwind.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body class="bg-gray-100">

    <!-- Print toolbar -->
    <div class="no-print bg-blue-600 text-white px-6 py-3 flex items-center justify-between shadow">
        <span class="font-semibold">Certificate Ready</span>
        <div class="flex gap-3">
            <button onclick="window.print()"
                class="bg-white text-blue-600 hover:bg-blue-50 text-sm font-semibold px-4 py-1.5 rounded-lg transition-colors">
                🖨 Print
            </button>
            <?php if (!empty($certificate)): ?>
                <a href="index.php?page=certificates&action=detail&id=<?= (int) $certificate['id'] ?>"
                   class="bg-blue-500 hover:bg-blue-400 text-white text-sm font-semibold px-4 py-1.5 rounded-lg transition-colors">
                    View Record
                </a>
            <?php endif; ?>
            <a href="index.php?page=certificates&action=index"
               class="text-blue-100 hover:text-white text-sm py-1.5">
                ← Back to Records
            </a>
        </div>
    </div>

    <!-- Certificate content -->
    <div class="max-w-4xl mx-auto my-6 bg-white shadow-lg">
        <?= $archive['final_html'] ?? '' ?>
    </div>

    <script>
        // Auto-trigger print dialog
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 600);
        });
    </script>
</body>
</html>
