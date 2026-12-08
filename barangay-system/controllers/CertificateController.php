<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Certificate.php';
require_once __DIR__ . '/../models/DocumentArchive.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/TemplateEngine.php';
require_once __DIR__ . '/../models/Flash.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class CertificateController
{
    private const PER_PAGE = 15;
    private const MAX_HTML_BYTES = 4_000_000;

    // ── Step 1: Issue form ────────────────────────────────────────────────────

    public function issue(): void
    {
        $certTypes = Certificate::TYPES;
        $old       = take_old_input();
        $errors    = take_field_errors();
        $residentId = (int) ($old['resident_id'] ?? ($_GET['resident_id'] ?? 0));
        $selected  = $residentId ? Resident::findById($residentId) : null;
        $missing   = $this->missingSettings();
        require __DIR__ . '/../views/certificates/issue.php';
    }

    // ── Step 2: Preview / Editor ──────────────────────────────────────────────

    public function preview(): void
    {
        require_post('page=certificates&action=issue');

        $residentId = (int) ($_POST['resident_id'] ?? 0);
        $certType   = (string) ($_POST['cert_type'] ?? '');
        $purpose    = trim((string) ($_POST['purpose'] ?? ''));
        $years      = trim((string) ($_POST['years_of_residency'] ?? ''));
        $orNumber   = trim((string) ($_POST['or_number'] ?? ''));
        $fee        = trim((string) ($_POST['fee'] ?? ''));

        $errors   = [];
        $resident = $residentId ? Resident::findById($residentId) : null;
        if (!$resident) {
            $errors['resident_id'] = 'Choose the resident from the list.';
        } elseif (($resident['status'] ?? 'Active') !== 'Active') {
            $errors['resident_id'] = 'This resident is marked ' . $resident['status'] . '. Change the status on their profile first.';
        }
        if (!in_array($certType, Certificate::TYPES, true)) {
            $errors['cert_type'] = 'Choose the type of certificate.';
        }
        if ($purpose === '') {
            $errors['purpose'] = 'Purpose is required.';
        } elseif (mb_strlen($purpose) > 255) {
            $errors['purpose'] = 'Purpose is too long (255 characters at most).';
        }
        $needsYears = in_array($certType, ['FirstTimeJobSeeker', 'OathOfUndertaking'], true);
        if ($needsYears && $years === '') {
            $errors['years_of_residency'] = 'Years of residency is required for this certificate.';
        } elseif ($years !== '' && (!ctype_digit($years) || (int) $years < 1 || (int) $years > 120)) {
            $errors['years_of_residency'] = 'Enter the number of years, for example 5.';
        }
        if ($fee !== '' && (!is_numeric($fee) || (float) $fee < 0)) {
            $errors['fee'] = 'Enter the amount as a number, for example 50 or 50.00.';
        }
        if (mb_strlen($orNumber) > 50) {
            $errors['or_number'] = 'O.R. number is too long.';
        }

        if ($errors) {
            remember_form($_POST, $errors);
            Flash::set('error', 'Please check the highlighted fields.');
            redirect('page=certificates&action=issue');
        }

        $extraFields = [
            'PURPOSE'            => $purpose,
            'BUSINESS_NAME'      => trim((string) ($_POST['business_name']      ?? '')),
            'REMARKS'            => trim((string) ($_POST['remarks']            ?? '')),
            'REQUESTED_BY'       => trim((string) ($_POST['requested_by']       ?? '')),
            'RELATIONSHIP'       => trim((string) ($_POST['relationship']       ?? '')),
            'CTA_NUMBER'         => trim((string) ($_POST['cta_number']         ?? '')),
            'CTA_ISSUED_AT'      => trim((string) ($_POST['cta_issued_at']      ?? '')),
            'CTA_DATE_ISSUED'    => trim((string) ($_POST['cta_date_issued']    ?? '')),
            'YEARS_OF_RESIDENCY' => $years,
            'OR_NUMBER'          => $orNumber,
            'FEE'                => $fee,
        ];

        $this->openEditor($resident, $certType, $purpose, $extraFields, $orNumber, $fee);
    }

    // ── Step 3: Finalize ──────────────────────────────────────────────────────

    public function finalize(): void
    {
        require_post('page=certificates&action=issue');

        $editedHtml = (string) ($_POST['edited_html'] ?? '');
        $doc        = $_SESSION['working_doc'] ?? null;

        if (!$doc || $editedHtml === '') {
            Flash::set('error', 'This certificate was already finalized, or the page expired. Please start again.');
            redirect('page=certificates&action=issue');
        }
        if (strlen($editedHtml) > self::MAX_HTML_BYTES) {
            Flash::set('error', 'The certificate is too large to save. Please remove pasted pictures and try again.');
            redirect('page=certificates&action=issue');
        }

        $db = Database::connect();
        $db->beginTransaction();
        try {
            $certId = Certificate::issue(
                (int) $doc['resident_id'],
                $doc['cert_type'],
                $doc['purpose'],
                $doc['extra_fields'],
                Auth::id(),
                $doc['or_number'] !== '' ? $doc['or_number'] : null,
                $doc['fee'] !== '' ? (float) $doc['fee'] : null
            );
            $saved   = Certificate::findById($certId);
            $control = Certificate::numberOf($saved);
            $html    = Certificate::stampNumber(DocumentArchive::sanitize($editedHtml), $control);
            DocumentArchive::save($certId, $html);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Certificate finalize error: ' . $e->getMessage());
            Flash::set('error', 'The certificate could not be saved. Please try again.');
            redirect('page=certificates&action=issue&resident_id=' . (int) $doc['resident_id']);
        }

        unset($_SESSION['working_doc']);
        ActivityLog::record('certificate_issued', 'certificate', $certId,
            $control . ' · ' . cert_type_label($doc['cert_type']) . ' · ' . $saved['last_name'] . ', ' . $saved['first_name']);
        Flash::set('success', 'Certificate ' . $control . ' was saved.');
        redirect('page=certificates&action=reprint&id=' . $certId . '&new=1');
    }

    // ── Records list ─────────────────────────────────────────────────────────

    public function index(): void
    {
        $search  = trim((string) ($_GET['q'] ?? ''));
        $filters = [
            'type' => in_array($_GET['type'] ?? '', Certificate::TYPES, true) ? $_GET['type'] : '',
            'from' => $this->dateParam('from'),
            'to'   => $this->dateParam('to'),
        ];
        $page       = max(1, (int) ($_GET['p'] ?? 1));
        $certificates = Certificate::search($search, self::PER_PAGE, ($page - 1) * self::PER_PAGE, $filters);
        $total      = Certificate::countSearch($search, $filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $certTypes  = Certificate::TYPES;
        require __DIR__ . '/../views/certificates/records.php';
    }

    // ── Detail / Reprint ─────────────────────────────────────────────────────

    public function detail(): void
    {
        $certificate = $this->findOrBack();
        $archive     = DocumentArchive::findByCertificate((int) $certificate['id']);
        require __DIR__ . '/../views/certificates/detail.php';
    }

    public function reprint(): void
    {
        $certificate = $this->findOrBack();
        $archive     = DocumentArchive::findByCertificate((int) $certificate['id']);
        if (empty($_GET['new'])) {
            ActivityLog::record('certificate_reprinted', 'certificate', (int) $certificate['id'], Certificate::numberOf($certificate));
        }
        require __DIR__ . '/../views/certificates/print.php';
    }

    public function reissue(): void
    {
        $certificate = $this->findOrBack();
        $resident    = Resident::findById((int) $certificate['resident_id']);
        if (!$resident || ($resident['status'] ?? 'Active') !== 'Active') {
            Flash::set('error', 'This resident is not active, so a new certificate cannot be issued.');
            redirect('page=certificates&action=detail&id=' . (int) $certificate['id']);
        }
        $extraFields = is_array($certificate['extra_fields'] ?? null) ? $certificate['extra_fields'] : [];
        $this->openEditor(
            $resident,
            $certificate['cert_type'],
            $certificate['purpose'],
            $extraFields,
            (string) ($extraFields['OR_NUMBER'] ?? ''),
            (string) ($extraFields['FEE'] ?? '')
        );
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function openEditor(array $resident, string $certType, string $purpose, array $extraFields, string $orNumber, string $fee): void
    {
        $settings   = Settings::getAll();
        $certNumber = Certificate::nextNumber($certType);
        $data       = TemplateEngine::buildData($resident, $settings, $extraFields, $certNumber, $certType);
        $html       = TemplateEngine::render($certType, $data);

        $_SESSION['working_doc'] = [
            'html'         => $html,
            'resident_id'  => (int) $resident['id'],
            'cert_type'    => $certType,
            'purpose'      => $purpose,
            'extra_fields' => $extraFields,
            'cert_number'  => $certNumber,
            'or_number'    => $orNumber,
            'fee'          => $fee,
        ];
        $previewNumber = Certificate::formatNumber($certType, date('Y'), $certNumber);
        $missing       = $this->missingSettings();
        require __DIR__ . '/../views/certificates/editor.php';
    }

    private function findOrBack(): array
    {
        $certificate = Certificate::findById((int) ($_GET['id'] ?? 0));
        if (!$certificate) {
            Flash::set('error', 'Certificate not found.');
            redirect('page=certificates&action=index');
        }
        return $certificate;
    }

    /** Settings that, when empty, leave a blank on printed certificates. */
    private function missingSettings(): array
    {
        $s = Settings::getAll();
        $missing = [];
        if (trim((string) ($s['captain_name'] ?? '')) === '')                 $missing[] = 'Punong Barangay name';
        if (trim((string) ($s['secretary_name'] ?? '')) === '')               $missing[] = 'Secretary name';
        if (!Upload::exists($s['barangay_logo_path'] ?? null))                $missing[] = 'barangay logo';
        if (!Upload::exists($s['bagong_pilipinas_logo_path'] ?? null))        $missing[] = 'Bagong Pilipinas logo';
        if (!Upload::exists($s['official_seal_path'] ?? null))                $missing[] = 'official seal';
        if (!Upload::exists($s['chairman_signature_path'] ?? null))           $missing[] = 'captain signature';
        return $missing;
    }

    private function dateParam(string $key): string
    {
        $v = (string) ($_GET[$key] ?? '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }
}
