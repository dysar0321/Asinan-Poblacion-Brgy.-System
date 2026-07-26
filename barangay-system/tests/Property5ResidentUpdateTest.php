<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 5: Resident update reflects new values

/**
 * Property 5: Resident update reflects new values
 *
 * For any existing resident and any valid updated field values, calling
 * Resident::update($id, $data) and then Resident::findById($id) SHALL return
 * the new values, not the old ones.
 *
 * Validates: Requirements 3.2
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property5ResidentUpdateTest extends TestCase
{
    private static PDO $db;

    /** ID of the base resident created once for all iterations */
    private static int $baseResidentId;

    /** IDs of all rows created during the test run — cleaned up in tearDownAfterClass */
    private static array $createdIds = [];

    // ----------------------------------------------------------------
    // Valid enum / domain values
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
    // Bootstrap: test-DB connection + ensure residents table exists
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        // Ensure the residents table exists in the test database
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

        // Override DB singleton to use the test PDO
        DatabaseTestHelper::overrideInstance(self::$db);

        // Insert one base resident that will be updated in every iteration
        $baseData = [
            'first_name'     => 'BaseFirst',
            'last_name'      => 'BaseLast',
            'birthdate'      => '1985-01-01',
            'sex'            => 'Male',
            'civil_status'   => 'Single',
            'address'        => '1 Base St., Brgy. Base, Test City',
            'contact_number' => '09100000000',
            'occupation'     => 'Tester',
            'citizenship'    => 'Filipino',
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        self::$baseResidentId = Resident::create($baseData);
        self::$createdIds[]   = self::$baseResidentId;
    }

    // ----------------------------------------------------------------
    // Clean up: delete all rows created during the run
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        if (!empty(self::$createdIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$createdIds), '?'));
            $stmt = self::$db->prepare(
                "DELETE FROM residents WHERE id IN ($placeholders)"
            );
            $stmt->execute(self::$createdIds);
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
     * Returns a string in 'Y-m-d' format.
     */
    private function randomBirthdate(): string
    {
        $minTs = mktime(0, 0, 0, 1, 1, 1930);
        $maxTs = mktime(0, 0, 0, 12, 31, 2010);
        $ts    = random_int($minTs, $maxTs);
        return date('Y-m-d', $ts);
    }

    /**
     * Generate a random 11-digit Philippine mobile number or null.
     */
    private function randomContactNumber(): ?string
    {
        // ~20 % chance of being null (optional field)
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
     * Generate a random occupation string or null.
     */
    private function randomOccupation(): ?string
    {
        $occupations = [
            null, null,   // ~20 % null
            'Farmer', 'Fisher', 'Teacher', 'Nurse', 'Driver', 'Vendor',
            'Carpenter', 'Engineer', 'Accountant', 'Student', 'Housewife',
            'Security Guard', 'Programmer', 'Mechanic', 'Chef', 'Electrician',
        ];
        return $this->randomChoice($occupations);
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
     * Build one fully valid resident update payload with random values.
     *
     * @return array<string, mixed>
     */
    private function generateUpdatePayload(): array
    {
        return [
            'first_name'     => $this->randomChoice(self::FIRST_NAMES),
            'last_name'      => $this->randomChoice(self::LAST_NAMES),
            'birthdate'      => $this->randomBirthdate(),
            'sex'            => $this->randomChoice(self::SEX_VALUES),
            'civil_status'   => $this->randomChoice(self::CIVIL_STATUS_VALUES),
            'address'        => $this->randomAddress(),
            'contact_number' => $this->randomContactNumber(),
            'occupation'     => $this->randomOccupation(),
            'citizenship'    => $this->randomChoice(self::CITIZENSHIPS),
            'voter_status'   => random_int(0, 1),
            'is_senior'      => random_int(0, 1),
            'is_pwd'         => random_int(0, 1),
            'is_solo_parent' => random_int(0, 1),
        ];
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    // ----------------------------------------------------------------

    /**
     * Property 5 (100 iterations): For any existing resident and any valid
     * updated field values, Resident::update($id, $data) followed by
     * Resident::findById($id) SHALL return the new values, not the old ones.
     *
     * Validates: Requirements 3.2
     */
    public function testResidentUpdateReflectsNewValues(): void
    {
        $iterations = 100;
        $id         = self::$baseResidentId;

        for ($i = 1; $i <= $iterations; $i++) {
            // ── Arrange: snapshot current record before update ────────
            $before = Resident::findById($id);
            $this->assertNotNull(
                $before,
                "Iteration $i: base resident (ID=$id) must exist before update"
            );

            // ── Arrange: generate a random update payload ─────────────
            $newData = $this->generateUpdatePayload();

            // ── Act: perform the update ───────────────────────────────
            Resident::update($id, $newData);

            // ── Act: retrieve the record after update ─────────────────
            $after = Resident::findById($id);

            // ── Assert: record still exists ───────────────────────────
            $this->assertNotNull(
                $after,
                "Iteration $i: Resident::findById($id) returned null after update"
            );
            $this->assertIsArray(
                $after,
                "Iteration $i: Resident::findById($id) should return an array"
            );

            // ── Assert: ID is unchanged ───────────────────────────────
            $this->assertSame(
                $id,
                (int) $after['id'],
                "Iteration $i: resident ID must not change after update"
            );

            // ── Assert: all updated fields reflect the new values ─────

            $this->assertSame(
                $newData['first_name'],
                $after['first_name'],
                "Iteration $i [ID=$id]: first_name should reflect new value"
            );

            $this->assertSame(
                $newData['last_name'],
                $after['last_name'],
                "Iteration $i [ID=$id]: last_name should reflect new value"
            );

            $this->assertSame(
                $newData['birthdate'],
                $after['birthdate'],
                "Iteration $i [ID=$id]: birthdate should reflect new value"
            );

            $this->assertSame(
                $newData['sex'],
                $after['sex'],
                "Iteration $i [ID=$id]: sex should reflect new value"
            );

            $this->assertSame(
                $newData['civil_status'],
                $after['civil_status'],
                "Iteration $i [ID=$id]: civil_status should reflect new value"
            );

            $this->assertSame(
                $newData['address'],
                $after['address'],
                "Iteration $i [ID=$id]: address should reflect new value"
            );

            $this->assertSame(
                $newData['contact_number'],
                $after['contact_number'],
                "Iteration $i [ID=$id]: contact_number should reflect new value"
            );

            $this->assertSame(
                $newData['occupation'],
                $after['occupation'],
                "Iteration $i [ID=$id]: occupation should reflect new value"
            );

            $this->assertSame(
                $newData['citizenship'],
                $after['citizenship'],
                "Iteration $i [ID=$id]: citizenship should reflect new value"
            );

            // Boolean flags: stored as TINYINT, returned as strings by PDO
            $this->assertSame(
                (string) (int) $newData['voter_status'],
                (string) $after['voter_status'],
                "Iteration $i [ID=$id]: voter_status should reflect new value"
            );

            $this->assertSame(
                (string) (int) $newData['is_senior'],
                (string) $after['is_senior'],
                "Iteration $i [ID=$id]: is_senior should reflect new value"
            );

            $this->assertSame(
                (string) (int) $newData['is_pwd'],
                (string) $after['is_pwd'],
                "Iteration $i [ID=$id]: is_pwd should reflect new value"
            );

            $this->assertSame(
                (string) (int) $newData['is_solo_parent'],
                (string) $after['is_solo_parent'],
                "Iteration $i [ID=$id]: is_solo_parent should reflect new value"
            );

            // ── Assert: new values differ from old where expected ──────
            // (This catches the regression where update writes but the DB
            //  returns stale data from a cache or the wrong row.)
            // We only assert inequality when the new value genuinely differs.
            if ($newData['first_name'] !== $before['first_name']) {
                $this->assertNotSame(
                    $before['first_name'],
                    $after['first_name'],
                    "Iteration $i [ID=$id]: first_name should NOT still be old value after update"
                );
            }

            if ($newData['last_name'] !== $before['last_name']) {
                $this->assertNotSame(
                    $before['last_name'],
                    $after['last_name'],
                    "Iteration $i [ID=$id]: last_name should NOT still be old value after update"
                );
            }
        }
    }

    // ----------------------------------------------------------------
    // Edge-case tests
    // ----------------------------------------------------------------

    /**
     * Edge case: updating only nullable fields to null must persist nulls,
     * not retain the old non-null values.
     *
     * Validates: Requirements 3.2
     */
    public function testUpdateClearsNullableFieldsToNull(): void
    {
        // Create a resident that has contact_number and occupation set
        $initialData = [
            'first_name'     => 'HasContact',
            'last_name'      => 'HasOccupation',
            'birthdate'      => '1992-04-10',
            'sex'            => 'Female',
            'civil_status'   => 'Married',
            'address'        => '5 Nullable St., Brgy. Test, Test City',
            'contact_number' => '09111111111',
            'occupation'     => 'Engineer',
            'citizenship'    => 'Filipino',
            'voter_status'   => 1,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        $id = Resident::create($initialData);
        self::$createdIds[] = $id;

        // Update: clear the nullable fields
        $updateData = [
            'first_name'     => 'HasContact',
            'last_name'      => 'HasOccupation',
            'birthdate'      => '1992-04-10',
            'sex'            => 'Female',
            'civil_status'   => 'Married',
            'address'        => '5 Nullable St., Brgy. Test, Test City',
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => 'Filipino',
            'voter_status'   => 1,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        Resident::update($id, $updateData);
        $record = Resident::findById($id);

        $this->assertNotNull($record, "Record should still exist after update");
        $this->assertNull(
            $record['contact_number'],
            "contact_number should be null after updating to null"
        );
        $this->assertNull(
            $record['occupation'],
            "occupation should be null after updating to null"
        );
    }

    /**
     * Edge case: toggling all boolean flags from 0 to 1 must persist as 1.
     *
     * Validates: Requirements 3.2
     */
    public function testUpdateTogglesAllFlagsOnCorrectly(): void
    {
        // Create resident with all flags off
        $initialData = [
            'first_name'     => 'AllOff',
            'last_name'      => 'FlagsResident',
            'birthdate'      => '1970-07-07',
            'sex'            => 'Male',
            'civil_status'   => 'Single',
            'address'        => '10 Toggle St., Brgy. Test, Test City',
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => 'Filipino',
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        $id = Resident::create($initialData);
        self::$createdIds[] = $id;

        // Update: turn all flags on
        $updateData = $initialData;
        $updateData['voter_status']   = 1;
        $updateData['is_senior']      = 1;
        $updateData['is_pwd']         = 1;
        $updateData['is_solo_parent'] = 1;

        Resident::update($id, $updateData);
        $record = Resident::findById($id);

        $this->assertNotNull($record, "Record should exist after update");
        $this->assertSame('1', (string) $record['voter_status'],   "voter_status should be 1 after toggle");
        $this->assertSame('1', (string) $record['is_senior'],      "is_senior should be 1 after toggle");
        $this->assertSame('1', (string) $record['is_pwd'],         "is_pwd should be 1 after toggle");
        $this->assertSame('1', (string) $record['is_solo_parent'], "is_solo_parent should be 1 after toggle");
    }

    /**
     * Edge case: toggling all boolean flags from 1 to 0 must persist as 0.
     *
     * Validates: Requirements 3.2
     */
    public function testUpdateTogglesAllFlagsOffCorrectly(): void
    {
        // Create resident with all flags on
        $initialData = [
            'first_name'     => 'AllOn',
            'last_name'      => 'FlagsResident',
            'birthdate'      => '1960-03-15',
            'sex'            => 'Female',
            'civil_status'   => 'Widowed',
            'address'        => '20 Toggle St., Brgy. Test, Test City',
            'contact_number' => '09222222222',
            'occupation'     => 'Retired',
            'citizenship'    => 'Filipino',
            'voter_status'   => 1,
            'is_senior'      => 1,
            'is_pwd'         => 1,
            'is_solo_parent' => 1,
        ];

        $id = Resident::create($initialData);
        self::$createdIds[] = $id;

        // Update: turn all flags off
        $updateData = $initialData;
        $updateData['voter_status']   = 0;
        $updateData['is_senior']      = 0;
        $updateData['is_pwd']         = 0;
        $updateData['is_solo_parent'] = 0;

        Resident::update($id, $updateData);
        $record = Resident::findById($id);

        $this->assertNotNull($record, "Record should exist after update");
        $this->assertSame('0', (string) $record['voter_status'],   "voter_status should be 0 after toggle");
        $this->assertSame('0', (string) $record['is_senior'],      "is_senior should be 0 after toggle");
        $this->assertSame('0', (string) $record['is_pwd'],         "is_pwd should be 0 after toggle");
        $this->assertSame('0', (string) $record['is_solo_parent'], "is_solo_parent should be 0 after toggle");
    }

    /**
     * Edge case: sequential updates — each successive update must overwrite
     * the previous one, not accumulate or cache stale data.
     *
     * Validates: Requirements 3.2
     */
    public function testSequentialUpdatesAlwaysReflectLatestValues(): void
    {
        // Create a dedicated resident for this test
        $initialData = [
            'first_name'     => 'Sequential',
            'last_name'      => 'UpdateResident',
            'birthdate'      => '1988-09-20',
            'sex'            => 'Male',
            'civil_status'   => 'Single',
            'address'        => '30 Sequential St., Brgy. Test, Test City',
            'contact_number' => null,
            'occupation'     => 'Programmer',
            'citizenship'    => 'Filipino',
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        $id = Resident::create($initialData);
        self::$createdIds[] = $id;

        // Apply 5 sequential updates and verify each one takes effect
        $updates = [
            ['first_name' => 'Alpha',   'civil_status' => 'Married',   'voter_status' => 1],
            ['first_name' => 'Beta',    'civil_status' => 'Separated', 'voter_status' => 0],
            ['first_name' => 'Gamma',   'civil_status' => 'Widowed',   'voter_status' => 1],
            ['first_name' => 'Delta',   'civil_status' => 'Annulled',  'voter_status' => 0],
            ['first_name' => 'Epsilon', 'civil_status' => 'Single',    'voter_status' => 1],
        ];

        $base = [
            'last_name'      => 'UpdateResident',
            'birthdate'      => '1988-09-20',
            'sex'            => 'Male',
            'address'        => '30 Sequential St., Brgy. Test, Test City',
            'contact_number' => null,
            'occupation'     => 'Programmer',
            'citizenship'    => 'Filipino',
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        foreach ($updates as $seq => $patch) {
            $payload = array_merge($base, $patch);
            Resident::update($id, $payload);
            $record = Resident::findById($id);

            $this->assertNotNull($record, "Sequential update $seq: record must exist");
            $this->assertSame(
                $patch['first_name'],
                $record['first_name'],
                "Sequential update $seq: first_name should reflect latest value '{$patch['first_name']}'"
            );
            $this->assertSame(
                $patch['civil_status'],
                $record['civil_status'],
                "Sequential update $seq: civil_status should reflect latest value '{$patch['civil_status']}'"
            );
            $this->assertSame(
                (string) (int) $patch['voter_status'],
                (string) $record['voter_status'],
                "Sequential update $seq: voter_status should reflect latest value '{$patch['voter_status']}'"
            );
        }
    }
}
