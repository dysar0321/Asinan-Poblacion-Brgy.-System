<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Household.php';
require_once __DIR__ . '/../models/Flash.php';

class ResidentController
{
    public function index(): void
    {
        Auth::requireAuth();
        $search    = trim($_GET['q'] ?? '');
        $page      = max(1, (int) ($_GET['p'] ?? 1));
        $perPage   = 15;
        $offset    = ($page - 1) * $perPage;

        if ($search !== '') {
            $residents = Resident::search($search);
            $total     = count($residents);
        } else {
            $residents = Resident::getAll($perPage, $offset);
            $total     = Resident::countAll();
        }

        $totalPages = (int) ceil($total / $perPage);
        require __DIR__ . '/../views/residents/list.php';
    }

    public function add(): void
    {
        Auth::requireAuth();
        require __DIR__ . '/../views/residents/add.php';
    }

    public function store(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=residents&action=add');
            exit;
        }

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=residents&action=add');
            exit;
        }

        $data   = $this->extractFormData();
        $errors = Resident::validate($data);

        if ($errors) {
            Flash::set('error', implode(' ', $errors));
            header('Location: index.php?page=residents&action=add');
            exit;
        }

        $data['photo_path'] = $this->handlePhotoUpload();
        $id = Resident::create($data);
        Flash::set('success', 'Resident added successfully.');
        header('Location: index.php?page=residents&action=view&id=' . $id);
        exit;
    }

    public function edit(): void
    {
        Auth::requireAuth();
        $id      = (int) ($_GET['id'] ?? 0);
        $resident = Resident::findById($id);
        if (!$resident) {
            Flash::set('error', 'Resident not found.');
            header('Location: index.php?page=residents&action=index');
            exit;
        }
        require __DIR__ . '/../views/residents/edit.php';
    }

    public function update(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=residents&action=index');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=residents&action=edit&id=' . $id);
            exit;
        }

        $resident = Resident::findById($id);
        if (!$resident) {
            Flash::set('error', 'Resident not found.');
            header('Location: index.php?page=residents&action=index');
            exit;
        }

        $data   = $this->extractFormData();
        $errors = Resident::validate($data);
        if ($errors) {
            Flash::set('error', implode(' ', $errors));
            header('Location: index.php?page=residents&action=edit&id=' . $id);
            exit;
        }

        $photoPath = $this->handlePhotoUpload();
        if ($photoPath) $data['photo_path'] = $photoPath;

        Resident::update($id, $data);
        Flash::set('success', 'Resident updated successfully.');
        header('Location: index.php?page=residents&action=view&id=' . $id);
        exit;
    }

    public function delete(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=residents&action=index');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=residents&action=index');
            exit;
        }

        // Block deletion if resident is a household head
        require_once __DIR__ . '/../models/Household.php';
        if (Household::isHouseholdHead($id)) {
            Flash::set('error', 'This resident is a household head. Please reassign the household head before deleting.');
            header('Location: index.php?page=residents&action=view&id=' . $id);
            exit;
        }

        Resident::delete($id);
        Flash::set('success', 'Resident deleted.');
        header('Location: index.php?page=residents&action=index');
        exit;
    }

    public function view(): void
    {
        Auth::requireAuth();
        $id       = (int) ($_GET['id'] ?? 0);
        $resident = Resident::findById($id);
        if (!$resident) {
            Flash::set('error', 'Resident not found.');
            header('Location: index.php?page=residents&action=index');
            exit;
        }
        $age = Resident::calculateAge($resident['birthdate']);
        require __DIR__ . '/../views/residents/profile.php';
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function extractFormData(): array
    {
        return [
            'first_name'     => trim($_POST['first_name']    ?? ''),
            'middle_name'    => trim($_POST['middle_name']   ?? '') ?: null,
            'last_name'      => trim($_POST['last_name']     ?? ''),
            'birthdate'      => $_POST['birthdate']          ?? '',
            'sex'            => $_POST['sex']                ?? '',
            'civil_status'   => $_POST['civil_status']       ?? '',
            'address'        => trim($_POST['address']       ?? ''),
            'contact_number' => trim($_POST['contact_number'] ?? '') ?: null,
            'occupation'     => trim($_POST['occupation']    ?? '') ?: null,
            'citizenship'    => trim($_POST['citizenship']   ?? '') ?: 'Filipino',
            'voter_status'   => isset($_POST['voter_status'])   ? 1 : 0,
            'is_senior'      => isset($_POST['is_senior'])      ? 1 : 0,
            'is_pwd'         => isset($_POST['is_pwd'])         ? 1 : 0,
            'is_solo_parent' => isset($_POST['is_solo_parent']) ? 1 : 0,
        ];
    }

    private function handlePhotoUpload(): ?string
    {
        if (empty($_FILES['photo']['tmp_name'])) return null;

        $file = $_FILES['photo'];
        if ($file['error'] !== UPLOAD_ERR_OK) return null;

        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!in_array($mimeType, $allowed, true)) {
            Flash::set('error', 'Invalid photo file type. Only JPG, PNG, GIF, WEBP allowed.');
            return null;
        }

        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = bin2hex(random_bytes(16)) . '.' . strtolower($ext);
        $dest     = __DIR__ . '/../assets/uploads/' . $filename;
        move_uploaded_file($file['tmp_name'], $dest);
        return 'assets/uploads/' . $filename;
    }
}
