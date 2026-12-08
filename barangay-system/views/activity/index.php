<?php $pageTitle = 'Activity Log — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>
<?php
$labels = [
    'login' => 'Logged in', 'logout' => 'Logged out', 'login_failed' => 'Wrong password', 'login_locked' => 'Account locked',
    'login_blocked' => 'Blocked login (deactivated)', 'password_changed' => 'Changed password',
    'resident_added' => 'Added resident', 'resident_updated' => 'Edited resident', 'resident_deleted' => 'Deleted resident',
    'resident_status' => 'Changed resident status', 'household_added' => 'Added household', 'household_updated' => 'Edited household',
    'household_deleted' => 'Deleted household', 'household_head_changed' => 'Changed household head',
    'household_member_added' => 'Added household member', 'household_member_removed' => 'Removed household member',
    'certificate_issued' => 'Issued certificate', 'certificate_reprinted' => 'Reprinted certificate',
    'backup_downloaded' => 'Downloaded backup', 'backup_restored' => 'Restored backup', 'backup_restore_failed' => 'Restore failed',
    'settings_saved' => 'Changed settings', 'report_exported' => 'Exported report',
    'user_added' => 'Added user', 'user_updated' => 'Edited user', 'user_password_reset' => 'Reset a password',
];
$links = ['resident' => 'residents', 'household' => 'households', 'certificate' => 'certificates'];
$filtered = array_filter($filters) !== [];
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Activity Log</h1>
        <div class="page-sub">Who did what, newest first. <?= number_format($total) ?> entr<?= $total === 1 ? 'y' : 'ies' ?>.</div>
    </div>
</div>

<form method="GET" action="index.php" class="search-bar search-bar-wrap" role="search">
    <input type="hidden" name="page" value="activity">
    <input type="hidden" name="action" value="index">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Search details, e.g. a resident's name" aria-label="Search">
    <select name="username" class="form-control search-select" aria-label="User">
        <option value="">All users</option>
        <?php foreach ($usernames as $u): ?><option value="<?= e($u) ?>" <?= $filters['username'] === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?>
    </select>
    <label class="inline-label">From <input type="date" name="from" value="<?= e($filters['from']) ?>" class="form-control"></label>
    <label class="inline-label">To <input type="date" name="to" value="<?= e($filters['to']) ?>" class="form-control"></label>
    <button type="submit" class="btn btn-primary">Filter</button>
    <?php if ($filtered): ?><a href="index.php?page=activity&amp;action=index" class="btn btn-secondary">Clear</a><?php endif; ?>
</form>

<div class="table-wrap">
    <table class="table-stack">
        <thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
        <tbody>
            <?php if (!$entries): ?>
                <tr class="empty-row"><td colspan="4">Nothing recorded yet.</td></tr>
            <?php else: foreach ($entries as $a): ?>
                <tr>
                    <td data-label="When" class="text-sm text-muted" style="white-space:nowrap;"><?= e(format_date($a['created_at'], 'M j, Y g:i A')) ?></td>
                    <td data-label="User" class="td-mono"><?= e($a['username'] ?? '—') ?></td>
                    <td data-label="Action"><?= e($labels[$a['action']] ?? $a['action']) ?></td>
                    <td data-label="Details" class="text-sm">
                        <?php if (!empty($a['entity_id']) && isset($links[$a['entity']]) && !str_ends_with($a['action'], '_deleted')): ?>
                            <a href="index.php?page=<?= $links[$a['entity']] ?>&amp;action=<?= $a['entity'] === 'certificate' ? 'detail' : 'view' ?>&amp;id=<?= (int) $a['entity_id'] ?>"><?= e($a['details'] ?: 'Open') ?></a>
                        <?php else: ?>
                            <?= e($a['details'] ?? '') ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php
$pagerBase = 'index.php?page=activity&action=index&' . http_build_query($filters);
require __DIR__ . '/../layout/pagination.php';
?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
