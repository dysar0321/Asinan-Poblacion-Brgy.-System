<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 6: Resident deletion removes all traces

/**
 * Property 6: Resident deletion removes all traces
 *
 * For any resident, after deletion, querying the `residents` table by that ID
 * SHALL return no rows, and the `household_members` table SHALL contain no rows
 * referencing that resident ID.
 *
 * Validates: Requirements 3.3
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Household.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property6ResidentDeletionTest extends TestCase
{
    private static PDO $db;

    /**
     * Household IDs created during the test run — cleaned up in tearDownAfterClass.
     * (Must be deleted before the head residents, due to the FK constraint on
     *  households.household_head_id → residents.id.)
     */
    private static array $createdHouseholdIds = [];

    /**
     * Resident IDs for household heads — cleaned up after households are dropped.
     */
    private static array $headResidentIds = [];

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
        'Filipino',   // weighted — most residents are Filipino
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

        // Ensure the residents table exists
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

        // Ensure the households table exists
        self::$db->exec('
            CREATE TABLE IF NOT EXISTS households (
                id                INT PRIMARY KEY AUTO_INCREMENT,
                household_head_id INT NOT NULL,
                address           VARCHAR(255) NOT NULL,
                created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (household_head_id) REFERENCES residents(id)
            ) ENGINE=InnoDB
        ');

        // Ensure the household_members table exists
        self::$db->exec('
            CREATE TABLE IF NOT EXISTS household_members (
                household_id INT NOT NULL,
                resident_id  INT NOT NULL,
                PRIMARY KEY (household_id, resident_id),
                FOREIGN KEY (household_id) REFERENCES households(id) ON DELETE CASCADE,
                FOREIGN KEY (resident_id)  REFERENCES residents(id)  ON DELETE CASCADE
            ) ENGINE=InnoDB
        ');

        // Override Database singleton to use the test PDO
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Clean up: remove households first (FK), then head residents
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        // 1. Delete households — cascade removes any lingering household_members rows
        if (!empty(self::$createdHouseholdIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$createdHouseholdIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM households WHERE id IN ($placeholders)");
            $stmt->execute(self::$createdHouseholdIds);
        }

        // 2. Delete head residents (the test residents are already deleted by the property test)
        if (!empty(self::$headResidentIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$headResidentIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($placeholders)");
            $stmt->execute(self::$headResidentIds);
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

    /**
     * Generate a random birthdate between 1930-01-01 and 2010-12-31.
     */
    private function randomBirthdate(): string
    {
        $minTs = mktime(0, 0, 0, 1, 1, 1930);
        $maxTs = mktime(0, 0, 0, 12, 31, 2010);
        return date('Y-m-d', random_int($minTs, $maxTs));
    }

    /**
     * Generate a random Philippine mobile number or null.
     */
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

    /**
     * Generate a random barangay-style address.
     */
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

    /**
     * Build a valid resident data array with random values.
     *
     * @return array<string, mixed>
     */
    private function generateResidentData(string $firstNamePrefix = ''): array
    {
        return [
            'first_name'     => $firstNamePrefix . $this->randomChoice(self::FIRST_NAMES),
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

    // ----------------------------------------------------------------
    // Helper: check household_members for a given resident_id
    // ----------------------------------------------------------------

    private function countHouseholdMemberRows(int $residentId): int
    {
        $stmt = self::$db->prepare(
            'SELECT COUNT(*) FROM household_members WHERE resident_id = ?'
        );
        $stmt->execute([$residentId]);
        return (int) $stmt->fetchColumn();
    }

    // ----------------------------------------------------------------
    // Helper: check residents table for a given id
    // ----------------------------------------------------------------

    private function countResidentRows(int $residentId): int
    {
        $stmt = self::$db->prepare(
            'SELECT COUNT(*) FROM residents WHERE id = ?'
        );
        $stmt->execute([$residentId]);
        return (int) $stmt->fetchColumn();
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    // ----------------------------------------------------------------

    /**
     * Property 6 (100 iterations): For any resident, after deletion, querying
     * the `residents` table by that ID SHALL return no rows, and the
     * `household_members` table SHALL contain no rows referencing that resident ID.
     *
     * Each iteration:
     *  1. Creates a fresh "head" resident (to own the household — never deleted here)
     *  2. Creates a fresh "test" resident to be deleted
     *  3. Creates a household whose head is the head resident
     *  4. Adds the test resident as a household member
     *  5. Calls Resident::delete($testResidentId)
     *  6. Asserts both `residents` and `household_members` have no rows for that ID
     *
     * Validates: Requirements 3.3
     */
    public function testResidentDeletionRemovesAllTraces(): void
    {
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            // ── Arrange: create a head resident (stays alive; owns the household) ─
            $headData = $this->generateResidentData('Head');
            $headId   = Resident::create($headData);
            self::$headResidentIds[] = $headId;

            // ── Arrange: create the resident-under-test ───────────────────────────
            $testData = $this->generateResidentData('Test');
            $testId   = Resident::create($testData);
            // NOTE: do NOT add to a cleanup list — the test itself deletes this resident

            // ── Arrange: create a household with the head resident ─────────────────
            $householdId = Household::create([
                'household_head_id' => $headId,
                'address'           => $headData['address'],
            ]);
            self::$createdHouseholdIds[] = $householdId;

            // ── Arrange: add the test resident as a household member ───────────────
            Household::addMember($householdId, $testId);

            // Sanity-check: the member row should exist before deletion
            $this->assertSame(
                1,
                $this->countHouseholdMemberRows($testId),
                "Iteration $i: household_members row must exist before deletion"
            );

            // ── Act: delete the resident ───────────────────────────────────────────
            Resident::delete($testId);

            // ── Assert 1: no row in `residents` for the deleted ID ─────────────────
            $this->assertSame(
                0,
                $this->countResidentRows($testId),
                "Iteration $i [ID=$testId]: residents table must have 0 rows after deletion"
            );

            // ── Assert 2: Resident::findById returns null ──────────────────────────
            $this->assertNull(
                Resident::findById($testId),
                "Iteration $i [ID=$testId]: Resident::findById must return null after deletion"
            );

            // ── Assert 3: no row in `household_members` references the deleted ID ──
            $this->assertSame(
                0,
                $this->countHouseholdMemberRows($testId),
                "Iteration $i [ID=$testId]: household_members must have 0 rows for deleted resident"
            );
        }
    }

    // ----------------------------------------------------------------
    // Edge-case tests
    // ----------------------------------------------------------------

    /**
     * Edge case: deleting a resident who is a member of multiple households
     * removes ALL household_members rows for that resident.
     *
     * Validates: Requirements 3.3
     */
    public function testDeletionRemovesMembershipFromMultipleHouseholds(): void
    {
        // Create two head residents
        $head1Id = Resident::create($this->generateResidentData('Head1'));
        $head2Id = Resident::create($this->generateResidentData('Head2'));
        self::$headResidentIds[] = $head1Id;
        self::$headResidentIds[] = $head2Id;

        // Create the resident to be deleted
        $testId = Resident::create($this->generateResidentData('MultiHH'));

        // Create two households
        $hh1Id = Household::create([
            'household_head_id' => $head1Id,
            'address'           => '1 Multi St., Brgy. Test, Test City',
        ]);
        $hh2Id = Household::create([
            'household_head_id' => $head2Id,
            'address'           => '2 Multi St., Brgy. Test, Test City',
        ]);
        self::$createdHouseholdIds[] = $hh1Id;
        self::$createdHouseholdIds[] = $hh2Id;

        // Add the test resident to both households
        Household::addMember($hh1Id, $testId);
        Household::addMember($hh2Id, $testId);

        // Sanity: two membership rows before deletion
        $this->assertSame(
            2,
            $this->countHouseholdMemberRows($testId),
            "Test resident should be a member of 2 households before deletion"
        );

        // Act: delete the resident
        Resident::delete($testId);

        // Assert: no membership rows remain
        $this->assertSame(
            0,
            $this->countHouseholdMemberRows($testId),
            "All household_members rows must be removed when resident is deleted"
        );

        // Assert: not in residents table
        $this->assertSame(
            0,
            $this->countResidentRows($testId),
            "Resident must not exist in residents table after deletion"
        );
    }

    /**
     * Edge case: deleting a resident who has no household membership still
     * removes the resident row and leaves household_members untouched.
     *
     * Validates: Requirements 3.3
     */
    public function testDeletionOfResidentWithNoHouseholdMembership(): void
    {
        // Create a resident with no household assignment
        $testId = Resident::create($this->generateResidentData('NoHH'));

        // Confirm no membership rows exist before deletion
        $this->assertSame(
            0,
            $this->countHouseholdMemberRows($testId),
            "Resident should have no household_members rows before deletion"
        );

        // Act
        Resident::delete($testId);

        // Assert: resident row is gone
        $this->assertSame(
            0,
            $this->countResidentRows($testId),
            "Resident must not exist in residents table after deletion"
        );

        $this->assertNull(
            Resident::findById($testId),
            "Resident::findById must return null after deletion"
        );

        // Assert: still no membership rows (nothing was accidentally inserted)
        $this->assertSame(
            0,
            $this->countHouseholdMemberRows($testId),
            "household_members must still have 0 rows for a resident who was never a member"
        );
    }

    /**
     * Edge case: after deletion, other residents' rows in `residents` and
     * `household_members` are unaffected (deletion is scoped to the target).
     *
     * Validates: Requirements 3.3
     */
    public function testDeletionDoesNotAffectOtherResidents(): void
    {
        // Create a head + household
        $headId = Resident::create($this->generateResidentData('ScopeHead'));
        self::$headResidentIds[] = $headId;

        $hhId = Household::create([
            'household_head_id' => $headId,
            'address'           => '99 Scope St., Brgy. Test, Test City',
        ]);
        self::$createdHouseholdIds[] = $hhId;

        // Create the resident to be deleted
        $deleteId = Resident::create($this->generateResidentData('ToDelete'));

        // Create a bystander resident in the same household
        $bystanderId = Resident::create($this->generateResidentData('Bystander'));
        self::$headResidentIds[] = $bystanderId; // track for cleanup

        Household::addMember($hhId, $deleteId);
        Household::addMember($hhId, $bystanderId);

        // Act: delete only the first resident
        Resident::delete($deleteId);

        // Assert: deleted resident is gone
        $this->assertSame(
            0,
            $this->countResidentRows($deleteId),
            "Deleted resident must not exist in residents table"
        );
        $this->assertSame(
            0,
            $this->countHouseholdMemberRows($deleteId),
            "Deleted resident must have no household_members rows"
        );

        // Assert: bystander is unaffected
        $this->assertSame(
            1,
            $this->countResidentRows($bystanderId),
            "Bystander resident must still exist in residents table"
        );
        $this->assertSame(
            1,
            $this->countHouseholdMemberRows($bystanderId),
            "Bystander resident must still have their household_members row"
        );
        $this->assertNotNull(
            Resident::findById($bystanderId),
            "Resident::findById must still return the bystander after unrelated deletion"
        );
    }
}
