<?php $pageTitle = 'Users — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Users</h1>
        <div class="page-sub">Give each person their own account, so the records show who issued or changed what.</div>
    </div>
    <a href="index.php?page=users&amp;action=create" class="btn btn-primary">+ Add User</a>
</div>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<?php if ($tempPassword): ?>
    <div class="alert alert-info temp-password" role="status">
        <div>
            Temporary password for <strong><?= e($tempPassword['username']) ?></strong>:
            <code class="big-code"><?= e($tempPassword['password']) ?></code><br>
            Give it to the person. They will be asked to choose their own password when they log in.
            This password is shown only once.
        </div>
    </div>
<?php endif; ?>

<div class="table-wrap">
    <table class="table-stack">
        <thead><tr><th>Username</th><th>Name</th><th>Role</th><th>Status</th><th>Last Login</th><th>Certificates</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u):
            $locked = !empty($u['locked_until']) && strtotime($u['locked_until']) > time(); ?>
            <tr>
                <td data-label="Username" class="td-mono"><?= e($u['username']) ?><?= (int) $u['id'] === Auth::id() ? ' <span class="badge badge-gray">you</span>' : '' ?></td>
                <td data-label="Name"><?= e($u['full_name'] ?: '—') ?></td>
                <td data-label="Role"><span class="badge <?= $u['role'] === 'admin' ? 'badge-blue' : 'badge-gray' ?>"><?= e(User::ROLES[$u['role']] ?? $u['role']) ?></span></td>
                <td data-label="Status">
                    <?php if (!(int) $u['is_active']): ?><span class="badge badge-gray">Deactivated</span>
                    <?php elseif ($locked): ?><span class="badge badge-pink">Locked</span>
                    <?php elseif ((int) $u['must_change_password']): ?><span class="badge badge-yellow">Must change password</span>
                    <?php else: ?><span class="badge badge-green">Active</span><?php endif; ?>
                </td>
                <td data-label="Last Login" class="text-sm text-muted"><?= $u['last_login_at'] ? e(format_date($u['last_login_at'], 'M j, Y g:i A')) : 'Never' ?></td>
                <td data-label="Certificates"><?= (int) $u['cert_count'] ?></td>
                <td class="td-actions">
                    <a href="index.php?page=users&amp;action=edit&amp;id=<?= (int) $u['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                    <form method="POST" action="index.php?page=users&amp;action=resetPassword" class="inline"
                          onsubmit="return confirm('Set a new temporary password for <?= e($u['username']) ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-secondary"><?= $locked ? 'Unlock &amp; reset password' : 'Reset password' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card mt-4 text-sm">
    <strong>Roles:</strong> Administrators can do everything. Staff can manage residents, households,
    certificates and reports, but cannot open Backup, Users, Activity Log or Settings.
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
