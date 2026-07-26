<?php
require_once __DIR__ . '/../../models/Flash.php';
$flashError   = Flash::get('error');
$flashSuccess = Flash::get('success');
$flashInfo    = Flash::get('info');
?>
<?php if ($flashError): ?>
<div class="alert alert-error">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>
<?php if ($flashSuccess): ?>
<div class="alert alert-success">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>
<?php if ($flashInfo): ?>
<div class="alert alert-info">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    <?= htmlspecialchars($flashInfo, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>
