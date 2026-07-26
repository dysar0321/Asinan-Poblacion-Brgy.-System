<?php $pageTitle = 'Certificate Detail — Barangay System'; $assetBase = ''; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="breadcrumb">
    <a href="index.php?page=certificates&action=index">Certificates</a>
    <span>/</span>
    <?= htmlspecialchars($certificate['cert_type'], ENT_QUOTES, 'UTF-8') ?>
    #<?= str_pad((string)$certificate['cert_number'], 4, '0', STR_PAD_LEFT) ?>
</div>

<div class="page-header">
    <div class="page-title">Certificate Detail</div>
    <div class="d-flex gap-2" style="gap:8px;">
        <a href="index.php?page=certificates&action=reprint&id=<?= (int)$certificate['id'] ?>" class="btn btn-primary">🖨 Print</a>
        <a href="index.php?page=certificates&action=reissue&id=<?= (int)$certificate['id'] ?>" class="btn btn-secondary">Reissue</a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
    <div class="card">
        <div class="form-section-title" style="margin-bottom:12px;">Certificate Info</div>
        <dl style="display:grid;gap:8px;font-size:13px;">
            <div><dt class="text-muted text-sm">Type</dt><dd><strong><?= htmlspecialchars($certificate['cert_type'], ENT_QUOTES, 'UTF-8') ?></strong></dd></div>
            <div><dt class="text-muted text-sm">Number</dt><dd class="td-mono"><?= htmlspecialchars(substr($certificate['cert_type'],0,1).'-'.date('Y',strtotime($certificate['issued_at'])).'-'.str_pad((string)$certificate['cert_number'],4,'0',STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></dd></div>
            <div><dt class="text-muted text-sm">Date Issued</dt><dd><?= date('F j, Y', strtotime($certificate['issued_at'])) ?></dd></div>
            <div><dt class="text-muted text-sm">Purpose</dt><dd><?= htmlspecialchars($certificate['purpose'], ENT_QUOTES, 'UTF-8') ?></dd></div>
            <div><dt class="text-muted text-sm">Issued By</dt><dd><?= htmlspecialchars($certificate['issued_by_name'], ENT_QUOTES, 'UTF-8') ?></dd></div>
        </dl>
    </div>
    <div class="card">
        <div class="form-section-title" style="margin-bottom:12px;">Resident</div>
        <a href="index.php?page=residents&action=view&id=<?= (int)$certificate['resident_id'] ?>" style="font-size:14px;font-weight:600;">
            <?= htmlspecialchars($certificate['last_name'].', '.$certificate['first_name'], ENT_QUOTES, 'UTF-8') ?>
        </a>
        <div class="text-muted text-sm mt-1"><?= htmlspecialchars($certificate['address'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php if (!empty($certificate['extra_fields']) && is_array($certificate['extra_fields'])): ?>
            <div style="margin-top:12px;">
                <div class="form-section-title" style="margin-bottom:8px;">Additional Fields</div>
                <?php foreach ($certificate['extra_fields'] as $k => $v): if (!$v) continue; ?>
                    <div class="text-sm"><span class="text-muted"><?= htmlspecialchars(ucwords(strtolower(str_replace('_',' ',$k))), ENT_QUOTES, 'UTF-8') ?>:</span>
                    <strong><?= htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') ?></strong></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($archive): ?>
    <div class="table-wrap">
        <div class="card-header">Archived Document</div>
        <iframe srcdoc="<?= htmlspecialchars($archive['final_html'], ENT_QUOTES, 'UTF-8') ?>"
                style="width:100%;height:600px;border:0;"></iframe>
    </div>
<?php else: ?>
    <div class="alert alert-warning">No archived document found for this certificate.</div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
