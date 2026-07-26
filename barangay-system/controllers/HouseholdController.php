<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Household.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Flash.php';

class HouseholdController
{
    public function index(): void
    {
        Auth::requireAuth();
        $households = Household::getAll();
        require __DIR__ . '/../views/households/list.php';
    }

    public function create(): void
    {
        Auth::requireAuth();
        $residents = Resident::getAll(500);
        require __DIR__ . '/../views/households/create.php';
    }

    public function store(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=households&action=create');
            exit;
        }

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=households&action=create');
            exit;
        }

        $headId  = (int) ($_POST['household_head_id'] ?? 0);
        $address = trim($_POST['address'] ?? '');

        if (!$headId || !$address) {
            Flash::set('error', 'Household head and address are required.');
            header('Location: index.php?page=households&action=create');
            exit;
        }

        // Verify resident exists
        if (!Resident::findById($headId)) {
            Flash::set('error', 'Selected household head not found.');
            header('Location: index.php?page=households&action=create');
            exit;
        }

        $id = Household::create(['household_head_id' => $headId, 'address' => $address]);

        // Add head as first member automatically
        Household::addMember($id, $headId);

        Flash::set('success', 'Household created successfully.');
        header('Location: index.php?page=households&action=view&id=' . $id);
        exit;
    }

    public function view(): void
    {
        Auth::requireAuth();
        $id        = (int) ($_GET['id'] ?? 0);
        $household = Household::findById($id);
        if (!$household) {
            Flash::set('error', 'Household not found.');
            header('Location: index.php?page=households&action=index');
            exit;
        }
        $members   = Household::getMembers($id);
        $residents = Resident::getAll(500);
        require __DIR__ . '/../views/households/view.php';
    }

    public function addMember(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=households&action=index');
            exit;
        }

        $householdId = (int) ($_POST['household_id'] ?? 0);
        $residentId  = (int) ($_POST['resident_id']  ?? 0);

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=households&action=view&id=' . $householdId);
            exit;
        }

        if (!$householdId || !$residentId) {
            Flash::set('error', 'Invalid household or resident.');
            header('Location: index.php?page=households&action=view&id=' . $householdId);
            exit;
        }

        Household::addMember($householdId, $residentId);
        Flash::set('success', 'Member added to household.');
        header('Location: index.php?page=households&action=view&id=' . $householdId);
        exit;
    }

    public function removeMember(): void
    {
        Auth::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=households&action=index');
            exit;
        }

        $householdId = (int) ($_POST['household_id'] ?? 0);
        $residentId  = (int) ($_POST['resident_id']  ?? 0);

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? '')) {
            Flash::set('error', 'Invalid request.');
            header('Location: index.php?page=households&action=view&id=' . $householdId);
            exit;
        }

        // Cannot remove the household head
        $household = Household::findById($householdId);
        if ($household && (int) $household['household_head_id'] === $residentId) {
            Flash::set('error', 'Cannot remove the household head. Reassign the head first.');
            header('Location: index.php?page=households&action=view&id=' . $householdId);
            exit;
        }

        Household::removeMember($householdId, $residentId);
        Flash::set('success', 'Member removed from household.');
        header('Location: index.php?page=households&action=view&id=' . $householdId);
        exit;
    }
}
