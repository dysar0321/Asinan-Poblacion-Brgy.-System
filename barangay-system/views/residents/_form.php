<?php
$r    = $resident ?? [];
$csrf = Auth::generateCsrfToken();
?>
<form method="POST" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>"
      enctype="multipart/form-data" class="card">

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <?php if (!empty($r['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
    <?php endif; ?>

    <div class="form-section">
        <div class="form-section-title">Personal Information</div>
        <div class="form-row form-row-3">
            <div class="form-group">
                <label class="form-label">First Name <span class="required">*</span></label>
                <input type="text" name="first_name" required class="form-control"
                    value="<?= htmlspecialchars($r['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Middle Name</label>
                <input type="text" name="middle_name" class="form-control"
                    value="<?= htmlspecialchars($r['middle_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Last Name <span class="required">*</span></label>
                <input type="text" name="last_name" required class="form-control"
                    value="<?= htmlspecialchars($r['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="form-row form-row-4">
            <div class="form-group">
                <label class="form-label">Birthdate <span class="required">*</span></label>
                <input type="date" name="birthdate" required class="form-control"
                    value="<?= htmlspecialchars($r['birthdate'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Sex <span class="required">*</span></label>
                <select name="sex" required class="form-control">
                    <option value="">— Select —</option>
                    <option value="Male"   <?= ($r['sex'] ?? '') === 'Male'   ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= ($r['sex'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Civil Status <span class="required">*</span></label>
                <select name="civil_status" required class="form-control">
                    <option value="">— Select —</option>
                    <?php foreach (['Single','Married','Widowed','Separated','Annulled'] as $cs): ?>
                        <option value="<?= $cs ?>" <?= ($r['civil_status'] ?? '') === $cs ? 'selected' : '' ?>><?= $cs ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Citizenship</label>
                <input type="text" name="citizenship" class="form-control"
                    value="<?= htmlspecialchars($r['citizenship'] ?? 'Filipino', ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Contact & Address</div>
        <div class="form-row form-row-2">
            <div class="form-group">
                <label class="form-label">Address <span class="required">*</span></label>
                <input type="text" name="address" required class="form-control"
                    value="<?= htmlspecialchars($r['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Contact Number</label>
                <input type="text" name="contact_number" class="form-control"
                    value="<?= htmlspecialchars($r['contact_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Occupation</label>
                <input type="text" name="occupation" class="form-control"
                    value="<?= htmlspecialchars($r['occupation'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:4px;">
                <label class="form-check">
                    <input type="checkbox" name="voter_status" value="1"
                        <?= !empty($r['voter_status']) ? 'checked' : '' ?>>
                    Registered Voter
                </label>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Special Tags</div>
        <div class="d-flex flex-wrap gap-2" style="gap:20px;">
            <label class="form-check">
                <input type="checkbox" name="is_senior" value="1" <?= !empty($r['is_senior']) ? 'checked' : '' ?>>
                Senior Citizen
            </label>
            <label class="form-check">
                <input type="checkbox" name="is_pwd" value="1" <?= !empty($r['is_pwd']) ? 'checked' : '' ?>>
                Person with Disability (PWD)
            </label>
            <label class="form-check">
                <input type="checkbox" name="is_solo_parent" value="1" <?= !empty($r['is_solo_parent']) ? 'checked' : '' ?>>
                Solo Parent
            </label>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-title">Photo</div>
        <?php if (!empty($r['photo_path'])): ?>
            <img src="<?= htmlspecialchars($r['photo_path'], ENT_QUOTES, 'UTF-8') ?>"
                 style="width:70px;height:70px;border-radius:8px;object-fit:cover;border:2px solid #dbeafe;margin-bottom:8px;display:block;">
        <?php endif; ?>
        <input type="file" name="photo" accept="image/*" class="form-control" style="width:auto;">
        <div class="text-muted text-sm mt-1">JPG, PNG, WEBP. Leave blank to keep existing.</div>
    </div>

    <div class="d-flex gap-2" style="gap:10px;margin-top:8px;">
        <button type="submit" class="btn btn-primary">
            <?= htmlspecialchars($submitLabel ?? 'Save', ENT_QUOTES, 'UTF-8') ?>
        </button>
        <a href="index.php?page=residents&action=index" class="btn btn-secondary">Cancel</a>
    </div>
</form>
