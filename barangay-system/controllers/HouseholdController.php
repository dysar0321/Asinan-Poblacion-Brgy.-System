<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Household.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Flash.php';
require_once __DIR__ . '/../models/ActivityLog.php';

class HouseholdController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        $search     = trim((string) ($_GET['q'] ?? ''));
        $page       = max(1, (int) ($_GET['p'] ?? 1));
        $households = Household::search($search, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $total      = Household::countSearch($search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        require __DIR__ . '/../views/households/list.php';
    }

    public function create(): void
    {
        $old    = take_old_input();
        $errors = take_field_errors();
        $head   = !empty($old['household_head_id']) ? Resident::findById((int) $old['household_head_id']) : null;
        if (!$head && !empty($_GET['resident_id'])) {
            $head = Resident::findById((int) $_GET['resident_id']);
        }
        require __DIR__ . '/../views/households/create.php';
    }

    public function store(): void
    {
        require_post('page=households&action=create');

        $headId  = (int) ($_POST['household_head_id'] ?? 0);
        $address = trim((string) ($_POST['address'] ?? ''));
        $errors  = [];

        $head = $headId ? Resident::findById($headId) : null;
        if (!$head) {
            $errors['household_head_id'] = 'Choose the household head from the list.';
        }
        if ($address === '') {
            $errors['address'] = 'Address is required.';
        } elseif (mb_strlen($address) > 255) {
            $errors['address'] = 'Address is too long (255 characters at most).';
        }
        if ($head && ($in = Household::forResident($headId))) {
            $errors['household_head_id'] = name_last_first($head) . ' already belongs to Household #' . (int) $in[0]['id']
                . '. Remove them from that household first.';
        }

        if ($errors) {
            remember_form(['household_head_id' => $headId, 'address' => $address], $errors);
            Flash::set('error', 'Please check the highlighted fields.');
            redirect('page=households&action=create');
        }

        $db = Database::connect();
        $db->beginTransaction();
        $id = Household::create(['household_head_id' => $headId, 'address' => $address]);
        Household::addMember($id, $headId); // head is the first member
        $db->commit();

        ActivityLog::record('household_added', 'household', $id, 'Head: ' . name_last_first($head));
        Flash::set('success', 'Household created. You can now add the members.');
        redirect('page=households&action=view&id=' . $id);
    }

    public function view(): void
    {
        $id        = (int) ($_GET['id'] ?? 0);
        $household = Household::findById($id);
        if (!$household) {
            Flash::set('error', 'Household not found.');
            redirect('page=households&action=index');
        }
        $members = Household::getMembers($id);
        require __DIR__ . '/../views/households/view.php';
    }

    public function edit(): void
    {
        $id        = (int) ($_GET['id'] ?? 0);
        $household = Household::findById($id);
        if (!$household) {
            Flash::set('error', 'Household not found.');
            redirect('page=households&action=index');
        }
        $members = Household::getMembers($id);
        $old     = take_old_input();
        $errors  = take_field_errors();
        require __DIR__ . '/../views/households/edit.php';
    }

    public function update(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        require_post('page=households&action=edit&id=' . $id);

        $household = Household::findById($id);
        if (!$household) {
            Flash::set('error', 'Household not found.');
            redirect('page=households&action=index');
        }
        $address = trim((string) ($_POST['address'] ?? ''));
        if ($address === '' || mb_strlen($address) > 255) {
            remember_form(['address' => $address], ['address' => $address === '' ? 'Address is required.' : 'Address is too long.']);
            redirect('page=households&action=edit&id=' . $id);
        }
        Household::update($id, $address);

        $newHead = (int) ($_POST['household_head_id'] ?? 0);
        if ($newHead && $newHead !== (int) $household['household_head_id']) {
            if (!Household::isMember($id, $newHead)) {
                Flash::set('error', 'The new head must be a member of this household.');
                redirect('page=households&action=edit&id=' . $id);
            }
            Household::changeHead($id, $newHead);
            $r = Resident::findById($newHead);
            ActivityLog::record('household_head_changed', 'household', $id, 'New head: ' . ($r ? name_last_first($r) : "#$newHead"));
        }

        ActivityLog::record('household_updated', 'household', $id, $address);
        Flash::set('success', 'Household updated.');
        redirect('page=households&action=view&id=' . $id);
    }

    public function changeHead(): void
    {
        $id = (int) ($_POST['household_id'] ?? 0);
        require_post('page=households&action=view&id=' . $id);
        $residentId = (int) ($_POST['resident_id'] ?? 0);
        if (!Household::findById($id) || !Household::isMember($id, $residentId)) {
            Flash::set('error', 'The new head must be a member of this household.');
            redirect('page=households&action=view&id=' . $id);
        }
        Household::changeHead($id, $residentId);
        $r = Resident::findById($residentId);
        ActivityLog::record('household_head_changed', 'household', $id, 'New head: ' . ($r ? name_last_first($r) : "#$residentId"));
        Flash::set('success', 'Household head changed.');
        redirect('page=households&action=view&id=' . $id);
    }

    public function delete(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        require_post('page=households&action=view&id=' . $id);
        $household = Household::findById($id);
        if (!$household) {
            Flash::set('error', 'Household not found.');
            redirect('page=households&action=index');
        }
        Household::delete($id);
        ActivityLog::record('household_deleted', 'household', $id, 'Head: ' . $household['last_name'] . ', ' . $household['first_name'] . ' · ' . $household['address']);
        Flash::set('success', 'Household #' . $id . ' deleted. The residents themselves were kept.');
        redirect('page=households&action=index');
    }

    public function addMember(): void
    {
        $householdId = (int) ($_POST['household_id'] ?? 0);
        require_post('page=households&action=view&id=' . $householdId);
        $residentId  = (int) ($_POST['resident_id']  ?? 0);

        $resident = $residentId ? Resident::findById($residentId) : null;
        if (!$householdId || !Household::findById($householdId) || !$resident) {
            Flash::set('error', 'Choose a resident from the list first.');
            redirect('page=households&action=view&id=' . $householdId);
        }

        foreach (Household::forResident($residentId) as $h) {
            if ((int) $h['id'] !== $householdId) {
                Flash::set('error', name_last_first($resident) . ' already belongs to Household #' . (int) $h['id']
                    . '. Remove them there first if they moved.');
                redirect('page=households&action=view&id=' . $householdId);
            }
        }

        Household::addMember($householdId, $residentId);
        ActivityLog::record('household_member_added', 'household', $householdId, name_last_first($resident));
        Flash::set('success', name_last_first($resident) . ' was added to the household.');
        redirect('page=households&action=view&id=' . $householdId);
    }

    public function removeMember(): void
    {
        $householdId = (int) ($_POST['household_id'] ?? 0);
        require_post('page=households&action=view&id=' . $householdId);
        $residentId  = (int) ($_POST['resident_id']  ?? 0);

        $household = Household::findById($householdId);
        if ($household && (int) $household['household_head_id'] === $residentId) {
            Flash::set('error', 'The household head cannot be removed. Make another member the head first.');
            redirect('page=households&action=view&id=' . $householdId);
        }

        Household::removeMember($householdId, $residentId);
        $r = Resident::findById($residentId);
        ActivityLog::record('household_member_removed', 'household', $householdId, $r ? name_last_first($r) : "#$residentId");
        Flash::set('success', 'Member removed from the household.');
        redirect('page=households&action=view&id=' . $householdId);
    }
}
