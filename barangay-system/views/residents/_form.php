<?php
/**
 * Shared resident form. Expects: $resident (values), $errors (field => message),
 * $duplicates (possible duplicate residents), $formAction, $submitLabel.
 */
$r          = $resident ?? [];
$errors     = $errors ?? [];
$duplicates = $duplicates ?? [];
$isEdit     = !empty($r['id']);
$val        = static fn(string $k, string $default = ''): string => e($r[$k] ?? $default);
?>
<form method="POST" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="card" id="residentForm" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
    <?php endif; ?>

    <?php if (!empty($errors['_duplicate'])): ?>
        <div class="alert alert-warning field-error-anchor" style="display:block;">
            <strong><?= e($errors['_duplicate']) ?></strong>
            <ul style="margin:6px 0 8px 18px;">
                <?php foreach ($duplicates as $d): ?>
                    <li>
                        <a href="index.php?page=residents&amp;action=view&amp;id=<?= (int) $d['id'] ?>" target="_blank">
                            <?= e(name_last_first($d)) ?></a>,
                        born <?= e(format_date($d['birthdate'])) ?> — <?= e($d['address']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <label class="form-check">
                <input type="checkbox" name="confirm_duplicate" value="1">
                This is a different person. Save anyway.
            </label>
        </div>
    <?php endif; ?>

    <div class="form-section">
        <div class="form-section-title">Personal Information</div>
        <div class="form-row form-row-3">
            <div class="form-group">
                <label class="form-label" for="f_first">First Name <span class="required">*</span></label>
                <input type="text" id="f_first" name="first_name" required maxlength="100"
                       class="form-control<?= error_class($errors, 'first_name') ?>" value="<?= $val('first_name') ?>">
                <?= field_error($errors, 'first_name') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="f_middle">Middle Name</label>
                <input type="text" id="f_middle" name="middle_name" maxlength="100"
                       class="form-control<?= error_class($errors, 'middle_name') ?>" value="<?= $val('middle_name') ?>">
                <?= field_error($errors, 'middle_name') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="f_last">Last Name <span class="required">*</span></label>
                <input type="text" id="f_last" name="last_name" required maxlength="100"
                       class="form-control<?= error_class($errors, 'last_name') ?>" value="<?= $val('last_name') ?>">
                <?= field_error($errors, 'last_name') ?>
            </div>
        </div>
        <div class="form-row form-row-4">
            <div class="form-group">
                <label class="form-label" for="f_birth">Birthdate <span class="required">*</span></label>
                <input type="date" id="f_birth" name="birthdate" required max="<?= date('Y-m-d') ?>" min="1900-01-01"
                       class="form-control<?= error_class($errors, 'birthdate') ?>" value="<?= $val('birthdate') ?>">
                <?= field_error($errors, 'birthdate') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="f_sex">Sex <span class="required">*</span></label>
                <select id="f_sex" name="sex" required class="form-control<?= error_class($errors, 'sex') ?>">
                    <option value="">— Select —</option>
                    <?php foreach (['Male', 'Female'] as $sx): ?>
                        <option value="<?= $sx ?>" <?= ($r['sex'] ?? '') === $sx ? 'selected' : '' ?>><?= $sx ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'sex') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="f_civil">Civil Status <span class="required">*</span></label>
                <select id="f_civil" name="civil_status" required class="form-control<?= error_class($errors, 'civil_status') ?>">
                    <option value="">— Select —</option>
                    <?php
                    $civil = Resident::CIVIL_STATUSES;
                    if (!empty($r['civil_status']) && !in_array($r['civil_status'], $civil, true)) {
                        $civil[] = $r['civil_status']; // keep older custom values
                    }
                    foreach ($civil as $cs): ?>
                        <option value="<?= e($cs) ?>" <?= ($r['civil_status'] ?? '') === $cs ? 'selected' : '' ?>><?= e($cs) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'civil_status') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="f_citizen">Citizenship</label>
                <input type="text" id="f_citizen" name="citizenship" maxlength="50"
                       class="form-control<?= error_class($errors, 'citizenship') ?>" value="<?= $val('citizenship', 'Filipino') ?>">
                <?= field_error($errors, 'citizenship') ?>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Contact &amp; Address</div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label" for="f_addr">Address <span class="required">*</span></label>
                <input type="text" id="f_addr" name="address" required maxlength="255"
                       class="form-control<?= error_class($errors, 'address') ?>" value="<?= $val('address') ?>"
                       placeholder="e.g. Block 1 Lot 4, Purok 2">
                <?= field_error($errors, 'address') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="f_phone">Contact Number</label>
                <input type="tel" id="f_phone" name="contact_number" maxlength="20" inputmode="tel"
                       class="form-control<?= error_class($errors, 'contact_number') ?>" value="<?= $val('contact_number') ?>"
                       placeholder="e.g. 0917 123 4567">
                <?= field_error($errors, 'contact_number') ?>
            </div>
            <div class="form-group">
                <label class="form-label" for="f_occ">Occupation</label>
                <input type="text" id="f_occ" name="occupation" maxlength="100"
                       class="form-control<?= error_class($errors, 'occupation') ?>" value="<?= $val('occupation') ?>">
                <?= field_error($errors, 'occupation') ?>
            </div>
            <div class="form-group form-group-check">
                <label class="form-check">
                    <input type="checkbox" name="voter_status" value="1" <?= !empty($r['voter_status']) ? 'checked' : '' ?>>
                    Registered Voter
                </label>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Special Tags</div>
        <div class="check-row">
            <label class="form-check">
                <input type="checkbox" name="is_pwd" value="1" <?= !empty($r['is_pwd']) ? 'checked' : '' ?>>
                Person with Disability (PWD)
            </label>
            <label class="form-check">
                <input type="checkbox" name="is_solo_parent" value="1" <?= !empty($r['is_solo_parent']) ? 'checked' : '' ?>>
                Solo Parent
            </label>
        </div>
        <div class="form-hint mt-2">Senior Citizen is set automatically from the birthdate (age 60 and over).</div>
    </div>

    <?php if ($isEdit): ?>
    <div class="form-section">
        <div class="form-section-title">Status</div>
        <div class="form-group" style="max-width:260px;">
            <label class="form-label" for="f_status">Resident Status</label>
            <select id="f_status" name="status" class="form-control">
                <?php foreach (Resident::STATUSES as $st): ?>
                    <option value="<?= e($st) ?>" <?= ($r['status'] ?? 'Active') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-hint">Moved Out and Deceased residents are hidden from lists and counts but keep their history.</div>
        </div>
    </div>
    <?php endif; ?>

    <div class="form-section">
        <div class="form-section-title">Photo</div>
        <?php if (!empty($r['photo_path']) && Upload::exists($r['photo_path'])): ?>
            <img src="<?= e($r['photo_path']) ?>" alt="Current photo" class="thumb">
            <label class="form-check mb-2">
                <input type="checkbox" name="remove_photo" value="1"> Remove the current photo
            </label>
        <?php endif; ?>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp"
               class="form-control form-control-file<?= error_class($errors, 'photo') ?>">
        <?= field_error($errors, 'photo') ?>
        <div class="form-hint">JPG, PNG, GIF or WEBP, up to 5 MB.<?= $isEdit ? ' Leave blank to keep the current photo.' : '' ?></div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e($submitLabel ?? 'Save') ?></button>
        <a href="<?= $isEdit ? 'index.php?page=residents&amp;action=view&amp;id=' . (int) $r['id'] : 'index.php?page=residents&amp;action=index' ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>
