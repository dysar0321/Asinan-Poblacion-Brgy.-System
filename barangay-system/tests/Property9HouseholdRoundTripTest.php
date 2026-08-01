<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 9: Household creation and membership are round-trips

/**
 * Property 9: Household creation and membership are round-trips
 *
 * For any valid household with a designated head and any set of members added,
 * retrieving the household SHALL return the correct head ID, and querying
 * household members SHALL return exactly the set of added member IDs.
 *
 * Validates: Requirements 4.1, 4.2
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Household.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property9HouseholdRoundTripTest extends TestCase
{
    private static PDO $db;

    /**
     * All resident IDs created during the test run — cleaned up in tearDownAfterClass.
     * Households are deleted first (FK), then residents.
     */
    private static array $createdHouseholdIds = [];
    private static array $createdResidentIds  = [];

    // ----------------------------------------------------------------
    // Valid domain values
    // ----------------------------------------------------------------

    private const SEX_VALUES = ['Male', 'Female'];

    private const CIVIL_STATUS_VALUES = [
        'Single',
        'Married',
        'Widowed',
        'Separated',
        'Annulled',
    ];

    private const FIRST_NAMES = [
        'Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Luisa', 'Carlos', 'Elena',
        'Ramon', 'Rosa', 'Miguel', 'Carmen', 'Roberto', 'Isabel', 'Antonio',
        'Cynthia', 'Fernando', 'Gloria', 'Eduardo', 'Teresita',
    ];

    private const LAST_NAMES = [
        'Santos', 'Reyes', 'Cruz', 'Bautista', 'Ocampo', 'Garcia', 'Torres',
        'Aquino', 'Villanueva', 'Gonzales', 'Ramos', 'Mendoza', 'Flores',
        'Castro', 'Dela Cruz', 'Lopez', 'Hernandez', 'Pascual', 'Valdez', 'Diaz',
    ];

    private const CITIZENSHIPS = [
        'Filipino',
        'Filipino',
        'Filipino',
        'Dual Citizen',
        'Foreign National',
    ];

    // ----------------------------------------------------------------
    // Bootstrap: test-DB connection + ensure tables exist
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        self::$db->exec('
            CREATE TABLE IF NOT EXISTS residents (
                id             INT PRIMARY KEY AUTO_INCREMENT,
                first_name     VARCHAR(100)  NOT NULL,
                middle_name    VARCHAR(100)  DEFAULT NULL,
                last_name      VARCHAR(100)  NOT NULL,
                birthdate      DATE          NOT NULL,
                sex            ENUM(\'Male\',\'Female\') NOT NULL,
                civil_status   VARCHAR(30)   NOT NULL,
                address        VARCHAR(255)  NOT NULL,
                contact_number VARCHAR(20)   DEFAULT NULL,
                occupation     VARCHAR(100)  DEFAULT NULL,
                citizenship    VARCHAR(50)   NOT NULL DEFAULT \'Filipino\',
                voter_status   TINYINT(1)    NOT NULL DEFAULT 0,
                is_senior      TINYINT(1)    NOT NULL DEFAULT 0,
                is_pwd         TINYINT(1)    NOT NULL DEFAULT 0,
                is_solo_parent TINYINT(1)    NOT NULL DEFAULT 0,
                photo_path     VARCHAR(255)  DEFAULT NULL,
                created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
                updated_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ');

        self::$db->exec('
            CREATE TABLE IF NOT EXISTS households (
                id                INT PRIMARY KEY AUTO_INCREMENT,
                household_head_id INT NOT NULL,
                address           VARCHAR(255) NOT NULL,
                created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (household_head_id) REFERENCES residents(id)
            ) ENGINE=InnoDB
        ');

        self::$db->exec('
            CREATE TABLE IF NOT EXISTS household_members (
                household_id INT NOT NULL,
                resident_id  INT NOT NULL,
                PRIMARY KEY (household_id, resident_id),
                FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE CASCADE,
                FOREIGN KEY (resident_id)  REFERENCES residents(id)  ON DELETE CASCADE
            ) ENGINE=InnoDB
        ');

        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Clean up: remove households first (FK), then all residents
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        if (!empty(self::$createdHouseholdIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$createdHouseholdIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM households WHERE id IN ($placeholders)");
            $stmt->execute(self::$createdHouseholdIds);
        }

        if (!empty(self::$createdResidentIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$createdResidentIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($placeholders)");
            $stmt->execute(self::$createdResidentIds);
        }
    }

    // ----------------------------------------------------------------
    // Point Database singleton at the test DB before every test method
    // ----------------------------------------------------------------

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Random data generators
    // ----------------------------------------------------------------

    private function randomChoice(array $values): mixed
    {
        return $values[random_int(0, count($values) - 1)];
    }

    private function randomBirthdate(): string
    {
        $minTs = mktime(0, 0, 0, 1, 1, 1930);
        $maxTs = mktime(0, 0, 0, 12, 31, 2010);
        return date('Y-m-d', random_int($minTs, $maxTs));
    }

    private function randomContactNumber(): ?string
    {
        if (random_int(1, 5) === 1) {
            return null;
        }
        $digits = '09';
        for ($i = 0; $i < 9; $i++) {
            $digits .= (string) random_int(0, 9);
        }
        return $digits;
    }

    private function randomAddress(): string
    {
        $houseNos  = ['12', '34', '56', '78', '100', '201', '303', 'Blk 2 Lot 5'];
        $streets   = ['Rizal St.', 'Mabini St.', 'Bonifacio Ave.', 'Luna St.', 'Quezon Blvd.'];
        $districts = ['Brgy. Asinan', 'Brgy. Centro', 'Brgy. Dagat', 'Brgy. Loma', 'Brgy. Malabo'];
        $cities    = ['Olongapo City', 'Subic', 'San Antonio', 'Castillejos'];

        return sprintf(
            '%s %s, %s, %s',
            $this->randomChoice($houseNos),
            $this->randomChoice($streets),
            $this->randomChoice($districts),
            $this->randomChoice($cities)
        );
    }

    private function generateResidentData(string $prefix = ''): array
    {
        return [
            'first_name'     => $prefix . $this->randomChoice(self::FIRST_NAMES),
            'last_name'      => $this->randomChoice(self::LAST_NAMES),
            'birthdate'      => $this->randomBirthdate(),
            'sex'            => $this->randomChoice(self::SEX_VALUES),
            'civil_status'   => $this->randomChoice(self::CIVIL_STATUS_VALUES),
            'address'        => $this->randomAddress(),
            'contact_number' => $this->randomContactNumber(),
            'occupation'     => null,
            'citizenship'    => $this->randomChoice(self::CITIZENSHIPS),
            'voter_status'   => random_int(0, 1),
            'is_senior'      => random_int(0, 1),
            'is_pwd'         => random_int(0, 1),
            'is_solo_parent' => random_int(0, 1),
        ];
    }

    /**
     * Create between 0 and $max member residents and return their IDs.
     *
     * @return int[]
     */
    private function createMembers(int $max): array
    {
        $count = random_int(0, $max);
        $ids   = [];
        for ($i = 0; $i < $count; $i++) {
            $id    = Resident::create($this->generateResidentData('Member'));
            $ids[] = $id;
            self::$createdResidentIds[] = $id;
        }
        return $ids;
    }

    // ----------------------------------------------------------------
    // Helper: fetch raw member resident_ids from the DB
    // ----------------------------------------------------------------

    /**
     * @return int[]
     */
    private function fetchMemberIds(int $householdId): array
    {
        $stmt = self::$db->prepare(
            'SELECT resident_id FROM household_members WHERE household_id = ? ORDER BY resident_id ASC'
        );
        $stmt->execute([$householdId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    // ----------------------------------------------------------------

    /**
     * Property 9 (100 iterations): For any valid household with a designated
     * head and any set of members added, retrieving the household SHALL return
     * the correct head ID, and querying household members SHALL return exactly
     * the set of added member IDs.
     *
     * Each iteration:
     *  1. Creates a head resident
     *  2. Creates a household with that head
     *  3. Creates 0–5 member residents and adds them to the household
     *  4. Retrieves the household via Household::findById() and asserts head ID matches
     *  5. Retrieves members via Household::getMembers() and asserts the set equals added members
     *
     * Validates: Requirements 4.1, 4.2
     */
    public function testHouseholdRoundTrip(): void
    {
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            // ── Arrange: head resident ─────────────────────────────────────────────
            $headData = $this->generateResidentData('Head');
            $headId   = Resident::create($headData);
            self::$createdResidentIds[] = $headId;

            $address = $headData['address'];

            // ── Arrange: create the household ─────────────────────────────────────
            $householdId = Household::create([
                'household_head_id' => $headId,
                'address'           => $address,
            ]);
            self::$createdHouseholdIds[] = $householdId;

            // ── Arrange: create 0–5 members and add them ──────────────────────────
            $memberIds = $this->createMembers(5);
            foreach ($memberIds as $memberId) {
                Household::addMember($householdId, $memberId);
            }

            // ── Assert 1 (Requirement 4.1): findById returns the correct head ID ──
            $retrieved = Household::findById($householdId);

            $this->assertNotNull(
                $retrieved,
                "Iteration $i [HH=$householdId]: Household::findById must not return null"
            );

            $this->assertSame(
                $headId,
                (int) $retrieved['household_head_id'],
                "Iteration $i [HH=$householdId]: household_head_id must match the designated head"
            );

            // ── Assert 2 (Requirement 4.1): persisted household_id is stable ──────
            $this->assertSame(
                $householdId,
                (int) $retrieved['id'],
                "Iteration $i: retrieved household id must match created household id"
            );

            // ── Assert 3 (Requirement 4.2): getMembers returns exactly the added set ─
            $returnedMembers = Household::getMembers($householdId);
            $returnedIds     = array_map(fn(array $r) => (int) $r['id'], $returnedMembers);

            sort($returnedIds);
            $expectedIds = $memberIds;
            sort($expectedIds);

            $this->assertSame(
                $expectedIds,
                $returnedIds,
                "Iteration $i [HH=$householdId]: getMembers must return exactly the set of added member IDs"
            );

            // ── Assert 4 (Requirement 4.2): raw DB rows agree with model ──────────
            $rawIds = $this->fetchMemberIds($householdId);

            $this->assertSame(
                $expectedIds,
                $rawIds,
                "Iteration $i [HH=$householdId]: raw household_members rows must match added member IDs"
            );

            // ── Assert 5: no extra or missing members (count check) ───────────────
            $this->assertCount(
                count($memberIds),
                $returnedMembers,
                "Iteration $i [HH=$householdId]: getMembers count must equal number of added members"
            );

            $this->assertSame(
                count($memberIds),
                Household::getMemberCount($householdId),
                "Iteration $i [HH=$householdId]: getMemberCount must equal number of added members"
            );
        }
    }

    // ----------------------------------------------------------------
    // Edge-case: household with zero members
    // ----------------------------------------------------------------

    /**
     * Edge case: a freshly created household with no members added
     * returns an empty member list and zero count.
     *
     * Validates: Requirements 4.1, 4.2
     */
    public function testHouseholdWithNoMembers(): void
    {
        $headId = Resident::create($this->generateResidentData('NoMemberHead'));
        self::$createdResidentIds[] = $headId;

        $householdId = Household::create([
            'household_head_id' => $headId,
            'address'           => '1 Empty St., Brgy. Test, Test City',
        ]);
        self::$createdHouseholdIds[] = $householdId;

        $retrieved = Household::findById($householdId);

        $this->assertNotNull($retrieved, 'findById must not return null for a fresh household');
        $this->assertSame($headId, (int) $retrieved['household_head_id'], 'Head ID must match');

        $members = Household::getMembers($householdId);
        $this->assertSame([], $members, 'getMembers must return empty array when no members are added');

        $this->assertSame(0, Household::getMemberCount($householdId), 'getMemberCount must be 0');
    }

    // ----------------------------------------------------------------
    // Edge-case: addMember is idempotent (duplicate insert is ignored)
    // ----------------------------------------------------------------

    /**
     * Edge case: adding the same resident to a household twice does not
     * create a duplicate membership row (INSERT IGNORE behaviour).
     *
     * Validates: Requirements 4.2
     */
    public function testAddMemberIsIdempotent(): void
    {
        $headId = Resident::create($this->generateResidentData('IdemHead'));
        self::$createdResidentIds[] = $headId;

        $memberId = Resident::create($this->generateResidentData('IdemMember'));
        self::$createdResidentIds[] = $memberId;

        $householdId = Household::create([
            'household_head_id' => $headId,
            'address'           => '2 Idem St., Brgy. Test, Test City',
        ]);
        self::$createdHouseholdIds[] = $householdId;

        Household::addMember($householdId, $memberId);
        Household::addMember($householdId, $memberId); // duplicate — must not throw or double-count

        $this->assertSame(1, Household::getMemberCount($householdId), 'Duplicate addMember must not increase count beyond 1');

        $members    = Household::getMembers($householdId);
        $memberIds  = array_map(fn(array $r) => (int) $r['id'], $members);
        $this->assertSame([$memberId], $memberIds, 'getMembers must return exactly one entry for the member');
    }

    // ----------------------------------------------------------------
    // Edge-case: multiple households have independent member sets
    // ----------------------------------------------------------------

    /**
     * Edge case: two distinct households each maintain their own independent
     * member sets — adding a member to one does not affect the other.
     *
     * Validates: Requirements 4.1, 4.2
     */
    public function testMemberSetsAreIndependentAcrossHouseholds(): void
    {
        $head1Id = Resident::create($this->generateResidentData('IndepHead1'));
        $head2Id = Resident::create($this->generateResidentData('IndepHead2'));
        self::$createdResidentIds[] = $head1Id;
        self::$createdResidentIds[] = $head2Id;

        $member1Id = Resident::create($this->generateResidentData('IndepMember1'));
        $member2Id = Resident::create($this->generateResidentData('IndepMember2'));
        self::$createdResidentIds[] = $member1Id;
        self::$createdResidentIds[] = $member2Id;

        $hh1Id = Household::create([
            'household_head_id' => $head1Id,
            'address'           => '10 Indep St., Brgy. Test, Test City',
        ]);
        $hh2Id = Household::create([
            'household_head_id' => $head2Id,
            'address'           => '20 Indep St., Brgy. Test, Test City',
        ]);
        self::$createdHouseholdIds[] = $hh1Id;
        self::$createdHouseholdIds[] = $hh2Id;

        Household::addMember($hh1Id, $member1Id);
        Household::addMember($hh2Id, $member2Id);

        // HH1 members
        $hh1Members = Household::getMembers($hh1Id);
        $hh1Ids     = array_map(fn(array $r) => (int) $r['id'], $hh1Members);
        $this->assertSame([$member1Id], $hh1Ids, 'HH1 must contain only member1');

        // HH2 members
        $hh2Members = Household::getMembers($hh2Id);
        $hh2Ids     = array_map(fn(array $r) => (int) $r['id'], $hh2Members);
        $this->assertSame([$member2Id], $hh2Ids, 'HH2 must contain only member2');

        // Cross-check counts
        $this->assertSame(1, Household::getMemberCount($hh1Id));
        $this->assertSame(1, Household::getMemberCount($hh2Id));
    }
}
