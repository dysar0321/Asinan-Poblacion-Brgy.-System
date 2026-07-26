<?php $pageTitle = 'Reports — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="page-header">
    <div class="page-title">Reports</div>
</div>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;max-width:800px;">
    <?php
    $reports = [
        ['type' => 'residents',    'label' => 'Resident List',              'icon' => '👥'],
        ['type' => 'households',   'label' => 'Household List',             'icon' => '🏠'],
        ['type' => 'senior',       'label' => 'Senior Citizen List',        'icon' => '👴'],
        ['type' => 'pwd',          'label' => 'PWD List',                   'icon' => '♿'],
        ['type' => 'solo_parent',  'label' => 'Solo Parent List',           'icon' => '👨‍👧'],
        ['type' => 'certificates', 'label' => 'Certificate Issuance Report','icon' => '📄'],
    ];
    foreach ($reports as $r): ?>
        <a href="index.php?page=reports&action=generate&type=<?= $r['type'] ?>"
           class="card" style="text-decoration:none;text-align:center;cursor:pointer;transition:border-color .2s,box-shadow .2s;"
           onmouseover="this.style.borderColor='#93c5fd';this.style.boxShadow='0 2px 8px rgba(59,130,246,.12)'"
           onmouseout="this.style.borderColor='';this.style.boxShadow=''">
            <div style="font-size:32px;margin-bottom:8px;"><?= $r['icon'] ?></div>
            <div style="font-size:13px;font-weight:600;color:#1e293b;"><?= htmlspecialchars($r['label'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="text-muted text-sm mt-1">Generate &amp; Print</div>
        </a>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
