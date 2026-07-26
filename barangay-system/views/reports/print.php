<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($reportTitle, ENT_QUOTES, 'UTF-8') ?> — Barangay System</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        body { background: #f1f5f9; }
        .print-toolbar { background:#2563eb;color:#fff;padding:10px 20px;display:flex;align-items:center;justify-content:space-between; }
        .report-page { max-width:960px;margin:24px auto;background:#fff;padding:30px;box-shadow:0 2px 12px rgba(0,0,0,.1); }
        .report-header { text-align:center;margin-bottom:20px;border-bottom:2px solid #1e293b;padding-bottom:12px; }
        .report-header img { width:60px;height:60px;object-fit:contain; }
        .report-header h1 { font-size:15px;font-weight:700;text-transform:uppercase;margin:4px 0; }
        .report-header h2 { font-size:13px;margin:2px 0; }
        .report-header p  { font-size:11px;color:#64748b; }
        .report-title { font-size:16px;font-weight:700;text-transform:uppercase;text-align:center;margin:14px 0 16px;letter-spacing:.05em; }
        .report-meta { font-size:11px;color:#64748b;text-align:right;margin-bottom:10px; }
        @media print {
            .print-toolbar,.no-print { display:none!important; }
            body { background:#fff; }
            .report-page { margin:0;box-shadow:none;padding:15mm; }
        }
    </style>
</head>
<body>

<div class="print-toolbar no-print">
    <strong><?= htmlspecialchars($reportTitle, ENT_QUOTES, 'UTF-8') ?></strong>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()" class="btn btn-secondary">🖨 Print</button>
        <a href="index.php?page=reports&action=index" class="btn btn-secondary">← Back</a>
    </div>
</div>

<div class="report-page">
    <div class="report-header">
        <?php if (!empty($settings['barangay_logo_path']) && file_exists(__DIR__ . '/../../' . $settings['barangay_logo_path'])): ?>
            <img src="<?= htmlspecialchars($settings['barangay_logo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Logo">
        <?php endif; ?>
        <p>Republic of the Philippines</p>
        <h1><?= htmlspecialchars($settings['barangay_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
        <h2>Office of the Barangay Captain</h2>
    </div>

    <div class="report-title"><?= htmlspecialchars($reportTitle, ENT_QUOTES, 'UTF-8') ?></div>
    <div class="report-meta">Date Generated: <?= date('F j, Y') ?> &nbsp;|&nbsp; Total Records: <?= count($reportData) ?></div>

    <?php if ($reportType === 'households'): ?>
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
            <thead style="background:#f8fafc;">
                <tr>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">#</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Household Head</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Address</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Members</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $i => $row): ?>
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= $i + 1 ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['last_name'].', '.$row['first_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['address'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= (int)$row['member_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($reportType === 'certificates'): ?>
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
            <thead style="background:#f8fafc;">
                <tr>
                    <th style="padding:8px;border:1px solid #e2e8f0;">#</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Cert #</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Resident</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Type</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Purpose</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $i => $row): ?>
                    <tr>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= $i + 1 ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;font-family:monospace;"><?= htmlspecialchars(substr($row['cert_type'],0,1).'-'.date('Y',strtotime($row['issued_at'])).'-'.str_pad((string)$row['cert_number'],4,'0',STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['last_name'].', '.$row['first_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['cert_type'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['purpose'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= date('M j, Y', strtotime($row['issued_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>
        <!-- Resident-based reports -->
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
            <thead style="background:#f8fafc;">
                <tr>
                    <th style="padding:8px;border:1px solid #e2e8f0;">#</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Name</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Age</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Sex</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Civil Status</th>
                    <th style="padding:8px;border:1px solid #e2e8f0;text-align:left;">Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reportData as $i => $row): ?>
                    <tr>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= $i + 1 ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['last_name'].', '.$row['first_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= Resident::calculateAge($row['birthdate']) ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['sex'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['civil_status'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td style="padding:7px 8px;border:1px solid #e2e8f0;"><?= htmlspecialchars($row['address'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if (empty($reportData)): ?>
        <p style="text-align:center;color:#94a3b8;padding:20px;">No records found.</p>
    <?php endif; ?>

    <div style="margin-top:40px;display:flex;justify-content:flex-end;">
        <div style="text-align:center;">
            <div style="width:200px;border-top:1px solid #000;padding-top:4px;font-size:12px;">
                <strong><?= htmlspecialchars($settings['captain_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong><br>
                Barangay Captain
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener('load', function() { setTimeout(function() { window.print(); }, 500); });
</script>
</body>
</html>
