<?php

declare(strict_types=1);

/**
 * Small view and request helpers shared by every page.
 */

/** Escape a value for HTML output. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Redirect to an index.php route and stop. */
function redirect(string $query): void
{
    header('Location: index.php?' . ltrim($query, '?'));
    exit;
}

/** Hidden CSRF input for POST forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Auth::generateCsrfToken()) . '">';
}

/** Stop a POST request whose method or CSRF token is wrong. */
function require_post(string $backTo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect($backTo);
    }
    if (!Auth::validateCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
        Flash::set('error', 'Your form expired. Please try again.');
        redirect($backTo);
    }
}

// ── Sticky forms: keep what the user typed after a validation error ─────────

/** Remember submitted values and per-field errors for the next page load. */
function remember_form(array $values, array $errors): void
{
    $_SESSION['_old_input']    = $values;
    $_SESSION['_field_errors'] = $errors;
}

/** Take (and forget) remembered form values. */
function take_old_input(): array
{
    $old = $_SESSION['_old_input'] ?? [];
    unset($_SESSION['_old_input']);
    return is_array($old) ? $old : [];
}

/** Take (and forget) remembered field errors. */
function take_field_errors(): array
{
    $errs = $_SESSION['_field_errors'] ?? [];
    unset($_SESSION['_field_errors']);
    return is_array($errs) ? $errs : [];
}

/** Error text under a field, if any. */
function field_error(array $errors, string $field): string
{
    if (empty($errors[$field])) {
        return '';
    }
    return '<div class="field-error" role="alert">' . e($errors[$field]) . '</div>';
}

/** CSS class for a field that has an error. */
function error_class(array $errors, string $field): string
{
    return empty($errors[$field]) ? '' : ' is-invalid';
}

// ── Formatting ──────────────────────────────────────────────────────────────

/** "March 12, 1985" from a date string; empty string for empty input. */
function format_date(?string $date, string $format = 'F j, Y'): string
{
    if (!$date || str_starts_with($date, '0000')) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '';
}

/** Full name in "Last, First Middle" order. */
function name_last_first(array $r): string
{
    $name = trim(($r['last_name'] ?? '') . ', ' . ($r['first_name'] ?? ''));
    if (!empty($r['middle_name'])) {
        $name .= ' ' . $r['middle_name'];
    }
    return $name;
}

/** Full name in "First M. Last" order. */
function name_first_last(array $r): string
{
    $mid = !empty($r['middle_name']) ? mb_substr($r['middle_name'], 0, 1) . '. ' : '';
    return trim(($r['first_name'] ?? '') . ' ' . $mid . ($r['last_name'] ?? ''));
}

/** Age in whole years from a birthdate. */
function age_from(?string $birthdate): int
{
    if (!$birthdate) {
        return 0;
    }
    try {
        return (int) (new DateTime($birthdate))->diff(new DateTime('today'))->y;
    } catch (Exception $e) {
        return 0;
    }
}

/** Human label for a certificate type. */
function cert_type_label(string $type): string
{
    $labels = [
        'Clearance'          => 'Barangay Clearance',
        'Residency'          => 'Certificate of Residency',
        'Indigency'          => 'Certificate of Indigency',
        'FirstTimeJobSeeker' => 'First Time Job Seeker',
        'OathOfUndertaking'  => 'Oath of Undertaking',
    ];
    return $labels[$type] ?? $type;
}

/** Money with peso sign, or empty. */
function format_money($amount): string
{
    if ($amount === null || $amount === '') {
        return '';
    }
    return '₱' . number_format((float) $amount, 2);
}

/** Show a plain error page and stop. */
function render_error_page(int $code, ?string $detail = null): void
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $title   = $code === 404 ? 'Page not found' : 'Something went wrong';
    $message = $code === 404
        ? 'The page you asked for does not exist.'
        : 'The system could not finish that request. The details were saved to the error log. Please go back and try again.';
    require __DIR__ . '/../views/errors/error.php';
    exit;
}
