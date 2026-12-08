<?php $pageTitle = 'Certificate Detail — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php $control = Certificate::numberOf($certificate); ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=certificates&amp;action=index">Certificates</a>
    <span>/</span> <?= e($control) ?>
</nav>

<div class="page-header">
    <h1 class="page-title">Certificate <?= e($control) ?></h1>
    <div class="btn-row">
        <a href="index.php?page=certificates&amp;action=reprint&amp;id=<?= (int) $certificate['id'] ?>" class="btn btn-primary">🖨 Print</a>
        <a href="index.php?page=certificates&amp;action=reissue&amp;id=<?= (int) $certificate['id'] ?>" class="btn btn-secondary">Reissue (new number)</a>
    </div>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<div class="two-col mb-4">
    <div class="card">
        <div class="form-section-title">Certificate Info</div>
        <dl class="detail-grid">
            <div><dt class="detail-label">Type</dt><dd class="detail-value"><strong><?= e(cert_type_label($certificate['cert_type'])) ?></strong></dd></div>
            <div><dt class="detail-label">Control No.</dt><dd class="detail-value td-mono"><?= e($control) ?></dd></div>
            <div><dt class="detail-label">Date Issued</dt><dd class="detail-value"><?= e(format_date($certificate['issued_at'], 'F j, Y g:i A')) ?></dd></div>
            <div><dt class="detail-label">Issued By</dt><dd class="detail-value"><?= e($certificate['issued_by_full_name'] ?: $certificate['issued_by_name']) ?></dd></div>
            <div><dt class="detail-label">Purpose</dt><dd class="detail-value"><?= e($certificate['purpose']) ?></dd></div>
            <div><dt class="detail-label">O.R. No. / Amount</dt><dd class="detail-value"><?= e(($certificate['or_number'] ?? '') ?: '—') ?><?= $certificate['fee'] !== null ? ' · ' . e(format_money($certificate['fee'])) : '' ?></dd></div>
        </dl>
    </div>
    <div class="card">
        <div class="form-section-title">Resident</div>
        <a href="index.php?page=residents&amp;action=view&amp;id=<?= (int) $certificate['resident_id'] ?>" class="row-title">
            <?= e($certificate['last_name'] . ', ' . $certificate['first_name']) ?>
        </a>
        <div class="text-muted text-sm mt-1"><?= e($certificate['address']) ?></div>
        <?php
        $extra = is_array($certificate['extra_fields'] ?? null) ? $certificate['extra_fields'] : [];
        unset($extra['PURPOSE'], $extra['OR_NUMBER'], $extra['FEE']);
        $extra = array_filter($extra, static fn($v) => (string) $v !== '');
        if ($extra): ?>
            <div class="mt-3">
                <div class="form-section-title">Additional Fields</div>
                <?php foreach ($extra as $k => $v): ?>
                    <div class="text-sm"><span class="text-muted"><?= e(ucwords(strtolower(str_replace('_', ' ', (string) $k)))) ?>:</span>
                        <strong><?= e((string) $v) ?></strong></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($archive): ?>
    <div class="table-wrap">
        <div class="card-header">Archived Document (exactly as printed)</div>
        <div class="archive-frame-wrap">
            <iframe srcdoc="<?= e(DocumentArchive::forDisplay($archive['final_html'])) ?>" class="archive-frame" title="Archived certificate"></iframe>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-warning">No archived document found for this certificate.</div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
