<?php
require_once __DIR__ . '/../../models/Flash.php';
$flashes = [
    'error'   => ['class' => 'alert-error',   'icon' => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    'warning' => ['class' => 'alert-warning', 'icon' => 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'],
    'success' => ['class' => 'alert-success', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    'info'    => ['class' => 'alert-info',    'icon' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
];
foreach ($flashes as $type => $f):
    $msg = Flash::get($type);
    if (!$msg) continue;
?>
<div class="alert <?= $f['class'] ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $f['icon'] ?>"/></svg>
    <div><?= e($msg) ?></div>
</div>
<?php endforeach; ?>
