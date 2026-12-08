<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Household.php';
require_once __DIR__ . '/../models/Flash.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class ResidentController
{
    private const PER_PAGE = 15;

    public function index(): void
    {
        $search  = trim((string) ($_GET['q'] ?? ''));
        $status  = (string) ($_GET['status'] ?? 'Active');
        if ($status !== '' && !in_array($status, Resident::STATUSES, true)) {
            $status = 'Active';
        }
        $page    = max(1, (int) ($_GET['p'] ?? 1));
        $perPage = self::PER_PAGE;
        $offset  = ($page - 1) * $perPage;

        $residents  = Resident::search($search, $perPage, $offset, $status);
        $total      = Resident::countSearch($search, $status);
        $totalPages = max(1, (int) ceil($total / $perPage));
        require __DIR__ . '/../views/residents/list.php';
    }

    public function add(): void
    {
        $resident = take_old_input();
        $errors   = take_field_errors();
        $duplicates = $_SESSION['_duplicates'] ?? [];
        unset($_SESSION['_duplicates']);
        require __DIR__ . '/../views/residents/add.php';
    }

    public function store(): void
    {
        require_post('page=residents&action=add');

        $data   = $this->extractFormData();
        $errors = Resident::validateFields($data);

        if (!$errors && empty($_POST['confirm_duplicate'])) {
            $dupes = Resident::findDuplicates($data['first_name'], $data['last_name'], $data['birthdate']);
            if ($dupes) {
                $_SESSION['_duplicates'] = $dupes;
                $errors['_duplicate'] = 'A resident with the same name and birthdate is already recorded.';
            }
        }

        $photo = Upload::image($_FILES['photo'] ?? null, 'The photo');
        if ($photo === false) {
            $errors['photo'] = Upload::$lastError;
        }

        if ($errors) {
            if (is_string($photo)) {
                Upload::delete($photo); // don't keep a photo for a record that wasn't saved
            }
            remember_form($data, $errors);
            Flash::set('error', 'Please check the highlighted fields.');
            redirect('page=residents&action=add');
        }

        $data['photo_path'] = $photo ?: null;
        $id = Resident::create($data);
        ActivityLog::record('resident_added', 'resident', $id, name_last_first($data));
        Flash::set('success', 'Resident added.');
        redirect('page=residents&action=view&id=' . $id);
    }

    public function edit(): void
    {
        $id       = (int) ($_GET['id'] ?? 0);
        $saved    = Resident::findById($id);
        if (!$saved) {
            Flash::set('error', 'Resident not found.');
            redirect('page=residents&action=index');
        }
        $old      = take_old_input();
        $resident = $old ? array_merge($saved, $old) : $saved;
        $resident['id'] = $id;
        $resident['photo_path'] = $saved['photo_path'];
        $errors   = take_field_errors();
        $duplicates = $_SESSION['_duplicates'] ?? [];
        unset($_SESSION['_duplicates']);
        require __DIR__ . '/../views/residents/edit.php';
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        require_post('page=residents&action=edit&id=' . $id);

        $resident = Resident::findById($id);
        if (!$resident) {
            Flash::set('error', 'Resident not found.');
            redirect('page=residents&action=index');
        }

        $data   = $this->extractFormData();
        $errors = Resident::validateFields($data);

        if (!$errors && empty($_POST['confirm_duplicate'])) {
            $dupes = Resident::findDuplicates($data['first_name'], $data['last_name'], $data['birthdate'], $id);
            if ($dupes) {
                $_SESSION['_duplicates'] = $dupes;
                $errors['_duplicate'] = 'Another resident has the same name and birthdate.';
            }
        }

        $photo = Upload::image($_FILES['photo'] ?? null, 'The photo');
        if ($photo === false) {
            $errors['photo'] = Upload::$lastError;
        }

        if ($errors) {
            if (is_string($photo)) {
                Upload::delete($photo);
            }
            remember_form($data, $errors);
            Flash::set('error', 'Please check the highlighted fields.');
            redirect('page=residents&action=edit&id=' . $id);
        }

        $removePhoto = !empty($_POST['remove_photo']);
        if ($photo) {
            $data['photo_path'] = $photo;
        }
        Resident::update($id, $data);
        if ($photo || $removePhoto) {
            if ($removePhoto && !$photo) {
                Database::connect()->prepare('UPDATE residents SET photo_path = NULL WHERE id = ?')->execute([$id]);
            }
            Upload::delete($resident['photo_path']); // old photo is no longer used
        }
        $changes = $this->describeChanges($resident, $data);
        ActivityLog::record('resident_updated', 'resident', $id, name_last_first($data) . ($changes ? ': ' . $changes : ''));
        Flash::set('success', 'Resident updated.');
        redirect('page=residents&action=view&id=' . $id);
    }

    /** Mark a resident Active, Moved Out or Deceased (keeps their certificate history). */
    public function setStatus(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        require_post('page=residents&action=view&id=' . $id);
        $status   = (string) ($_POST['status'] ?? '');
        $resident = Resident::findById($id);
        if (!$resident || !in_array($status, Resident::STATUSES, true)) {
            Flash::set('error', 'Could not change the status.');
            redirect('page=residents&action=index');
        }
        Resident::setStatus($id, $status);
        ActivityLog::record('resident_status', 'resident', $id, name_last_first($resident) . ': ' . ($resident['status'] ?? 'Active') . ' → ' . $status);
        Flash::set('success', 'Status changed to ' . $status . '.');
        redirect('page=residents&action=view&id=' . $id);
    }

    public function delete(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        require_post('page=residents&action=view&id=' . $id);

        $resident = Resident::findById($id);
        if (!$resident) {
            Flash::set('error', 'Resident not found.');
            redirect('page=residents&action=index');
        }

        $headOf = Household::headedBy($id);
        if ($headOf) {
            Flash::set('error', 'This resident is the head of Household #' . implode(', #', $headOf)
                . '. Open the household and choose a new head first, or delete the household.');
            redirect('page=residents&action=view&id=' . $id);
        }

        $certs = Resident::certificateCount($id);
        if ($certs > 0) {
            Flash::set('error', 'This resident has ' . $certs . ' issued certificate' . ($certs === 1 ? '' : 's')
                . ', which must stay on record. Mark them as Moved Out or Deceased instead of deleting.');
            redirect('page=residents&action=view&id=' . $id);
        }

        try {
            Resident::delete($id);
        } catch (PDOException $e) {
            error_log('Resident delete failed: ' . $e->getMessage());
            Flash::set('error', 'This resident is linked to other records and cannot be deleted. Mark them as Moved Out or Deceased instead.');
            redirect('page=residents&action=view&id=' . $id);
        }
        Upload::delete($resident['photo_path']);
        ActivityLog::record('resident_deleted', 'resident', $id, name_last_first($resident));
        Flash::set('success', 'Resident deleted.');
        redirect('page=residents&action=index');
    }

    public function view(): void
    {
        $id       = (int) ($_GET['id'] ?? 0);
        $resident = Resident::findById($id);
        if (!$resident) {
            Flash::set('error', 'Resident not found.');
            redirect('page=residents&action=index');
        }
        $age        = Resident::calculateAge($resident['birthdate']);
        $households = Household::forResident($id);
        $docHistory = DocumentArchive::findByResident($id);
        $certCount  = Resident::certificateCount($id);
        require __DIR__ . '/../views/residents/profile.php';
    }

    /** JSON search used by the resident pickers (certificates, households). */
    public function lookup(): void
    {
        $q   = trim((string) ($_GET['q'] ?? ''));
        $all = !empty($_GET['all']);
        $out = [];
        foreach ($q === '' ? [] : Resident::lookup($q, !$all) as $r) {
            $out[] = [
                'id'        => (int) $r['id'],
                'name'      => name_last_first($r),
                'address'   => $r['address'],
                'age'       => age_from($r['birthdate']),
                'sex'       => $r['sex'],
                'status'    => $r['status'] ?? 'Active',
                'household' => $r['household_id'] ? (int) $r['household_id'] : null,
            ];
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function extractFormData(): array
    {
        $birthdate = (string) ($_POST['birthdate'] ?? '');
        return [
            'first_name'     => trim((string) ($_POST['first_name']    ?? '')),
            'middle_name'    => trim((string) ($_POST['middle_name']   ?? '')) ?: null,
            'last_name'      => trim((string) ($_POST['last_name']     ?? '')),
            'birthdate'      => $birthdate,
            'sex'            => (string) ($_POST['sex']                ?? ''),
            'civil_status'   => trim((string) ($_POST['civil_status']  ?? '')),
            'address'        => trim((string) ($_POST['address']       ?? '')),
            'contact_number' => trim((string) ($_POST['contact_number'] ?? '')) ?: null,
            'occupation'     => trim((string) ($_POST['occupation']    ?? '')) ?: null,
            'citizenship'    => trim((string) ($_POST['citizenship']   ?? '')) ?: 'Filipino',
            'voter_status'   => isset($_POST['voter_status'])   ? 1 : 0,
            // Senior citizen follows the birthdate (60 or older).
            'is_senior'      => age_from($birthdate) >= Resident::SENIOR_AGE ? 1 : 0,
            'is_pwd'         => isset($_POST['is_pwd'])         ? 1 : 0,
            'is_solo_parent' => isset($_POST['is_solo_parent']) ? 1 : 0,
            'status'         => in_array($_POST['status'] ?? 'Active', Resident::STATUSES, true) ? $_POST['status'] : 'Active',
        ];
    }

    private function describeChanges(array $before, array $after): string
    {
        $labels = [
            'first_name' => 'first name', 'middle_name' => 'middle name', 'last_name' => 'last name',
            'birthdate' => 'birthdate', 'sex' => 'sex', 'civil_status' => 'civil status', 'address' => 'address',
            'contact_number' => 'contact', 'occupation' => 'occupation', 'citizenship' => 'citizenship',
            'voter_status' => 'voter', 'is_pwd' => 'PWD', 'is_solo_parent' => 'solo parent', 'status' => 'status',
        ];
        $changed = [];
        foreach ($labels as $k => $label) {
            if ((string) ($before[$k] ?? '') !== (string) ($after[$k] ?? '')) {
                $changed[] = $label;
            }
        }
        if (!empty($after['photo_path'])) {
            $changed[] = 'photo';
        }
        return implode(', ', $changed);
    }
}
