<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Certificate.php';
require_once __DIR__ . '/../models/DocumentArchive.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/TemplateEngine.php';
require_once __DIR__ . '/../models/Flash.php';

class CertificateController
{
    // ── Step 1: Issue form ────────────────────────────────────────────────────

    public function issue(): void
    {
        Auth::requireAuth();
        $residents  = Resident::getAll(1000);
        $certTypes  = [
            'Clearance',
            'Residency',
            'Indigency',
            'FirstTimeJobSeeker',
            'OathOfUndertaking',
            'CertificationDeceased',
            'GoodMoralCharacter',
            'LiveInPartners',
            'LowIncome',
            'BusinessEndorsement',
        ];
        $preselect  = (int) ($_GET['resident_id'] ?? 0);
        require __DIR__ . '/../views/certificates/issue.php';
    }

    // ── Step 2: Preview / Editor ──────────────────────────────────────────────

    public function preview(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        $residentId = (int) ($_POST['resident_id'] ?? 0);
        $certType   = $_POST['cert_type'] ?? '';
        $purpose    = trim($_POST['purpose'] ?? '');

        // These types do not use a Purpose field — allow empty purpose
        $noPurposeTypes = [
            'CertificationDeceased', 'GoodMoralCharacter',
            'LiveInPartners', 'LowIncome', 'BusinessEndorsement',
        ];
        $purposeRequired = !in_array($certType, $noPurposeTypes, true);

        if (!$residentId || !in_array($certType, [
            'Clearance', 'Residency', 'Indigency',
            'FirstTimeJobSeeker', 'OathOfUndertaking',
            'CertificationDeceased', 'GoodMoralCharacter',
            'LiveInPartners', 'LowIncome', 'BusinessEndorsement',
        ], true) || ($purposeRequired && !$purpose)) {
            Flash::set('error', 'Please fill in all required fields.');
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        $resident = Resident::findById($residentId);
        if (!$resident) {
            Flash::set('error', 'Resident not found.');
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        $settings    = Settings::getAll();
        $certNumber  = Certificate::nextNumber($certType);
        $extraFields = [
            'PURPOSE'              => $purpose,
            'BUSINESS_NAME'        => trim($_POST['business_name']        ?? ''),
            'REMARKS'              => trim($_POST['remarks']              ?? ''),
            'REQUESTED_BY'         => trim($_POST['requested_by']         ?? ''),
            'RELATIONSHIP'         => trim($_POST['relationship']         ?? ''),
            'CTA_NUMBER'           => trim($_POST['cta_number']           ?? ''),
            'CTA_ISSUED_AT'        => trim($_POST['cta_issued_at']        ?? ''),
            'CTA_DATE_ISSUED'      => trim($_POST['cta_date_issued']      ?? ''),
            'YEARS_OF_RESIDENCY'   => trim($_POST['years_of_residency']   ?? ''),
            // New fields for 5 new certificate types
            'DECEASED_FULL_NAME'   => trim($_POST['deceased_full_name']   ?? ''),
            'INFORMANT_NAME'       => trim($_POST['informant_name']       ?? ''),
            'REQUESTOR_NAME'       => trim($_POST['requestor_name']       ?? ''),
            'PARTNER_FULL_NAME'    => trim($_POST['partner_full_name']    ?? ''),
            'LIVEIN_SINCE'         => trim($_POST['livein_since']         ?? ''),
            'ADDRESSEE_NAME'       => trim($_POST['addressee_name']       ?? ''),
            'ADDRESSEE_TITLE'      => trim($_POST['addressee_title']      ?? ''),
            'ENDORSEMENT_PURPOSE'  => trim($_POST['endorsement_purpose']  ?? ''),
            'BUSINESS_TYPE'        => trim($_POST['business_type']        ?? ''),
        ];

        $data = TemplateEngine::buildData($resident, $settings, $extraFields, $certNumber, $certType);
        $html = TemplateEngine::render($certType, $data);

        // Store working document in session
        $_SESSION['working_doc'] = [
            'html'        => $html,
            'resident_id' => $residentId,
            'cert_type'   => $certType,
            'purpose'     => $purpose,
            'extra_fields'=> $extraFields,
            'cert_number' => $certNumber,
        ];

        require __DIR__ . '/../views/certificates/editor.php';
    }

    // ── Step 3: Finalize ──────────────────────────────────────────────────────

    public function finalize(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        $editedHtml = $_POST['edited_html'] ?? '';
        $doc        = $_SESSION['working_doc'] ?? null;

        if (!$doc || !$editedHtml) {
            Flash::set('error', 'Session expired. Please start over.');
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        $db = \Database::connect();
        $db->beginTransaction();
        try {
            $certId = Certificate::issue(
                $doc['resident_id'],
                $doc['cert_type'],
                $doc['purpose'],
                $doc['extra_fields'],
                (int) $_SESSION['admin_id']
            );
            DocumentArchive::save($certId, $editedHtml);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Certificate finalize error: ' . $e->getMessage());
            Flash::set('error', 'Failed to save certificate. Please try again.');
            header('Location: index.php?page=certificates&action=issue');
            exit;
        }

        unset($_SESSION['working_doc']);

        $certificate = Certificate::findById($certId);
        $archive     = DocumentArchive::findByCertificate($certId);
        require __DIR__ . '/../views/certificates/print.php';
    }

    // ── Records list ─────────────────────────────────────────────────────────

    public function index(): void
    {
        Auth::requireAuth();
        $search     = trim($_GET['q'] ?? '');
        $page       = max(1, (int) ($_GET['p'] ?? 1));
        $perPage    = 15;
        $offset     = ($page - 1) * $perPage;

        if ($search !== '') {
            $certificates = Certificate::search($search);
            $total        = count($certificates);
        } else {
            $certificates = Certificate::getAll($perPage, $offset);
            $total        = Certificate::countAll();
        }

        $totalPages = (int) ceil($total / $perPage);
        require __DIR__ . '/../views/certificates/records.php';
    }

    // ── Detail / Reprint ─────────────────────────────────────────────────────

    public function detail(): void
    {
        Auth::requireAuth();
        $id          = (int) ($_GET['id'] ?? 0);
        $certificate = Certificate::findById($id);
        if (!$certificate) {
            Flash::set('error', 'Certificate not found.');
            header('Location: index.php?page=certificates&action=index');
            exit;
        }
        $archive = DocumentArchive::findByCertificate($id);
        require __DIR__ . '/../views/certificates/detail.php';
    }

    public function reprint(): void
    {
        Auth::requireAuth();
        $id          = (int) ($_GET['id'] ?? 0);
        $certificate = Certificate::findById($id);
        if (!$certificate) {
            Flash::set('error', 'Certificate not found.');
            header('Location: index.php?page=certificates&action=index');
            exit;
        }
        $archive = DocumentArchive::findByCertificate($id);
        require __DIR__ . '/../views/certificates/print.php';
    }

    public function reissue(): void
    {
        Auth::requireAuth();
        $id          = (int) ($_GET['id'] ?? 0);
        $certificate = Certificate::findById($id);
        if (!$certificate) {
            Flash::set('error', 'Certificate not found.');
            header('Location: index.php?page=certificates&action=index');
            exit;
        }

        $resident    = Resident::findById((int) $certificate['resident_id']);
        $settings    = Settings::getAll();
        $certType    = $certificate['cert_type'];
        $certNumber  = Certificate::nextNumber($certType);
        $extraFields = $certificate['extra_fields'] ?? [];
        if (!is_array($extraFields)) $extraFields = [];

        $data = TemplateEngine::buildData($resident, $settings, $extraFields, $certNumber, $certType);
        $html = TemplateEngine::render($certType, $data);

        $_SESSION['working_doc'] = [
            'html'         => $html,
            'resident_id'  => (int) $certificate['resident_id'],
            'cert_type'    => $certType,
            'purpose'      => $certificate['purpose'],
            'extra_fields' => $extraFields,
            'cert_number'  => $certNumber,
        ];

        require __DIR__ . '/../views/certificates/editor.php';
    }
}
