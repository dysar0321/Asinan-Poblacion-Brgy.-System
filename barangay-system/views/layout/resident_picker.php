<?php
/**
 * Search-as-you-type resident picker.
 * Expects: $pickerName (hidden input name), $pickerId (element id), $pickerSelected (resident row or null),
 * optional $pickerFill (CSS selector of an input to fill with the address), $pickerError, $pickerAll (include inactive).
 */
$sel = $pickerSelected ?? null;
?>
<div class="resident-picker" id="<?= e($pickerId) ?>"
     data-lookup="index.php?page=residents&amp;action=lookup<?= !empty($pickerAll) ? '&amp;all=1' : '' ?>"
     <?= !empty($pickerFill) ? 'data-fill-address="' . e($pickerFill) . '"' : '' ?>>
    <input type="hidden" name="<?= e($pickerName) ?>" class="picker-value" value="<?= $sel ? (int) $sel['id'] : '' ?>">
    <input type="search" class="form-control picker-input<?= !empty($pickerError) ? ' is-invalid' : '' ?>"
           id="<?= e($pickerId) ?>_input" autocomplete="off" role="combobox" aria-expanded="false"
           aria-controls="<?= e($pickerId) ?>_list" aria-autocomplete="list"
           placeholder="Type part of the name, e.g. juan dela"
           value="<?= $sel ? e(name_last_first($sel)) : '' ?>">
    <div class="picker-results" id="<?= e($pickerId) ?>_list" role="listbox" hidden></div>
    <div class="picker-selected" aria-live="polite">
        <?php if ($sel): ?>
            ✓ <?= e(name_last_first($sel)) ?> · <?= age_from($sel['birthdate']) ?> yrs · <?= e($sel['address']) ?>
        <?php endif; ?>
    </div>
    <?php if (!empty($pickerError)): ?><div class="field-error" role="alert"><?= e($pickerError) ?></div><?php endif; ?>
</div>
