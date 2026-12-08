<?php $pageTitle = ($isNew ? 'Add User' : 'Edit User') . ' — Barangay System'; ?>
<?php require __DIR__ . '/../layout/header.php'; ?>
<?php require __DIR__ . '/../layout/sidebar.php'; ?>

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="index.php?page=users&amp;action=index">Users</a><span>/</span> <?= $isNew ? 'Add' : e($user['username']) ?>
</nav>
<h1 class="page-title mb-4"><?= $isNew ? 'Add User' : 'Edit User' ?></h1>

<?php require __DIR__ . '/../layout/flash.php'; ?>

<form method="POST" action="index.php?page=users&amp;action=<?= $isNew ? 'store' : 'update' ?>" class="card card-narrow" novalidate>
    <?= csrf_field() ?>
    <?php if (!$isNew): ?><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><?php endif; ?>

    <div class="form-group">
        <label class="form-label" for="u_username">Username <?= $isNew ? '<span class="required">*</span>' : '' ?></label>
        <?php if ($isNew): ?>
            <input type="text" id="u_username" name="username" required maxlength="50" autocomplete="off"
                   class="form-control<?= error_class($errors, 'username') ?>" value="<?= e($user['username']) ?>" placeholder="e.g. maria.santos">
            <?= field_error($errors, 'username') ?>
        <?php else: ?>
            <div class="td-mono"><?= e($user['username']) ?></div>
        <?php endif; ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="u_full">Full Name <span class="required">*</span></label>
        <input type="text" id="u_full" name="full_name" required maxlength="100"
               class="form-control<?= error_class($errors, 'full_name') ?>" value="<?= e($user['full_name'] ?? '') ?>">
        <?= field_error($errors, 'full_name') ?>
    </div>
    <div class="form-group">
        <label class="form-label" for="u_role">Role</label>
        <select id="u_role" name="role" class="form-control<?= error_class($errors, 'role') ?>">
            <?php foreach (User::ROLES as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= ($user['role'] ?? 'staff') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'role') ?>
    </div>
    <?php if (!$isNew): ?>
        <div class="form-group">
            <label class="form-check">
                <input type="checkbox" name="is_active" value="1" <?= !empty($user['is_active']) ? 'checked' : '' ?>>
                Account is active (untick to stop this person from logging in)
            </label>
            <?= field_error($errors, 'is_active') ?>
        </div>
    <?php else: ?>
        <p class="form-hint mb-4">A temporary password is created for you to give to the person. They choose their own at the first login.</p>
    <?php endif; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $isNew ? 'Create Account' : 'Save Changes' ?></button>
        <a href="index.php?page=users&amp;action=index" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/../layout/footer.php'; ?>
