<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 4: Resident creation is a round-trip

/**
 * Property 4: Resident creation is a round-trip
 *
 * For any valid resident data object, saving it and then retrieving the record
 * by its assigned ID SHALL produce a record where all fields (first_name,
 * last_name, birthdate, sex, civil_status, address, contact_number, occupation,
 * citizenship, voter_status, is_senior, is_pwd, is_solo_parent) match the
 * original input.
 *
 * Validates: Requirements 3.1, 3.5
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property4ResidentCreationRoundTripTest extends TestCase
{
    private static PDO $db;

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

    private function randomString(int $minLen, int $maxLen, string $charset): string
    {
        $len    = random_int($minLen, $maxLen);
        $result = '';
        $max    = strlen($charset) - 1;
        for ($i = 0; $i < $len; $i++) {
            $result .= $charset[random_int(0, $max)];
        }
        return $result;
    }

    /**
     * Generate a random birthdate between 1930-01-01 and 2010-12-31.
     * Returns a string in 'Y-m-d' format (what Resident::create() expects
     * and what MySQL stores/returns as a DATE column).
     */
    private function randomBirthdate(): string
    {
        // Unix timestamps for 1930-01-01 and 2010-12-31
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
     * Build one fully valid resident data array with random values.
     *
     * @return array<string, mixed>
     */
    private function generateResidentData(): array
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
     * Property 4 (100 iterations): For any valid resident data object,
     * Resident::create($data) followed by Resident::findById($id) SHALL
     * return a record where all required fields match the original input.
     *
     * Validates: Requirements 3.1, 3.5
     */
    public function testResidentCreationIsRoundTrip(): void
    {
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            // ── Arrange ───────────────────────────────────────────────
            $data = $this->generateResidentData();

            // ── Act ───────────────────────────────────────────────────
            $id = Resident::create($data);

            // Track for cleanup
            self::$createdIds[] = $id;

            // ── Assert: valid ID returned ─────────────────────────────
            $this->assertIsInt(
                $id,
                "Iteration $i: Resident::create() should return an integer ID"
            );
            $this->assertGreaterThan(
                0,
                $id,
                "Iteration $i: Resident::create() should return a positive ID"
            );

            // ── Act: retrieve the record ───────────────────────────────
            $record = Resident::findById($id);

            // ── Assert: record exists ─────────────────────────────────
            $this->assertNotNull(
                $record,
                "Iteration $i: Resident::findById($id) returned null — record was not persisted"
            );
            $this->assertIsArray(
                $record,
                "Iteration $i: Resident::findById($id) should return an array"
            );

            // ── Assert: all fields round-trip correctly ───────────────

            $this->assertSame(
                $data['first_name'],
                $record['first_name'],
                "Iteration $i [ID=$id]: first_name mismatch"
            );

            $this->assertSame(
                $data['last_name'],
                $record['last_name'],
                "Iteration $i [ID=$id]: last_name mismatch"
            );

            $this->assertSame(
                $data['birthdate'],
                $record['birthdate'],
                "Iteration $i [ID=$id]: birthdate mismatch"
            );

            $this->assertSame(
                $data['sex'],
                $record['sex'],
                "Iteration $i [ID=$id]: sex mismatch"
            );

            $this->assertSame(
                $data['civil_status'],
                $record['civil_status'],
                "Iteration $i [ID=$id]: civil_status mismatch"
            );

            $this->assertSame(
                $data['address'],
                $record['address'],
                "Iteration $i [ID=$id]: address mismatch"
            );

            $this->assertSame(
                $data['contact_number'],
                $record['contact_number'],
                "Iteration $i [ID=$id]: contact_number mismatch"
            );

            $this->assertSame(
                $data['occupation'],
                $record['occupation'],
                "Iteration $i [ID=$id]: occupation mismatch"
            );

            $this->assertSame(
                $data['citizenship'],
                $record['citizenship'],
                "Iteration $i [ID=$id]: citizenship mismatch"
            );

            // Boolean flags are stored as TINYINT and returned as strings by PDO
            $this->assertSame(
                (string) (int) $data['voter_status'],
                (string) $record['voter_status'],
                "Iteration $i [ID=$id]: voter_status mismatch"
            );

            $this->assertSame(
                (string) (int) $data['is_senior'],
                (string) $record['is_senior'],
                "Iteration $i [ID=$id]: is_senior mismatch"
            );

            $this->assertSame(
                (string) (int) $data['is_pwd'],
                (string) $record['is_pwd'],
                "Iteration $i [ID=$id]: is_pwd mismatch"
            );

            $this->assertSame(
                (string) (int) $data['is_solo_parent'],
                (string) $record['is_solo_parent'],
                "Iteration $i [ID=$id]: is_solo_parent mismatch"
            );
        }

        // Confirm all 100 iterations completed
        $this->assertCount(
            $iterations,
            self::$createdIds,
            "Expected $iterations residents created but got " . count(self::$createdIds)
        );
    }

    // ----------------------------------------------------------------
    // Edge-case tests
    // ----------------------------------------------------------------

    /**
     * Edge case: resident with all optional fields explicitly null.
     * contact_number and occupation are nullable — nulls must round-trip cleanly.
     *
     * Validates: Requirements 3.1, 3.5
     */
    public function testResidentWithNullOptionalFieldsRoundTrips(): void
    {
        $data = [
            'first_name'     => 'NullOptional',
            'last_name'      => 'TestResident',
            'birthdate'      => '1990-06-15',
            'sex'            => 'Male',
            'civil_status'   => 'Single',
            'address'        => '1 Test St., Brgy. Test, Test City',
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => 'Filipino',
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        $id = Resident::create($data);
        self::$createdIds[] = $id;

        $record = Resident::findById($id);

        $this->assertNotNull($record, "Record should be retrievable after creation");
        $this->assertNull($record['contact_number'], "contact_number should be null");
        $this->assertNull($record['occupation'],     "occupation should be null");
        $this->assertSame('NullOptional', $record['first_name']);
        $this->assertSame('TestResident', $record['last_name']);
        $this->assertSame('1990-06-15',  $record['birthdate']);
    }

    /**
     * Edge case: resident with all boolean flags set to 1 (true).
     * All four flags must be persisted and retrieved as truthy values.
     *
     * Validates: Requirements 3.1, 3.5
     */
    public function testResidentWithAllFlagsEnabledRoundTrips(): void
    {
        $data = [
            'first_name'     => 'AllFlags',
            'last_name'      => 'EnabledResident',
            'birthdate'      => '1955-03-22',
            'sex'            => 'Female',
            'civil_status'   => 'Widowed',
            'address'        => '99 Senior St., Brgy. Flags, Test City',
            'contact_number' => '09123456789',
            'occupation'     => 'Retired',
            'citizenship'    => 'Filipino',
            'voter_status'   => 1,
            'is_senior'      => 1,
            'is_pwd'         => 1,
            'is_solo_parent' => 1,
        ];

        $id = Resident::create($data);
        self::$createdIds[] = $id;

        $record = Resident::findById($id);

        $this->assertNotNull($record, "Record should be retrievable after creation");
        $this->assertSame('1', (string) $record['voter_status'],   "voter_status should be 1");
        $this->assertSame('1', (string) $record['is_senior'],      "is_senior should be 1");
        $this->assertSame('1', (string) $record['is_pwd'],         "is_pwd should be 1");
        $this->assertSame('1', (string) $record['is_solo_parent'], "is_solo_parent should be 1");
    }

    /**
     * Edge case: resident with all boolean flags set to 0 (false).
     * All four flags must be persisted as 0 (not coerced to something else).
     *
     * Validates: Requirements 3.1, 3.5
     */
    public function testResidentWithAllFlagsDisabledRoundTrips(): void
    {
        $data = [
            'first_name'     => 'NoFlags',
            'last_name'      => 'DisabledResident',
            'birthdate'      => '2000-11-05',
            'sex'            => 'Male',
            'civil_status'   => 'Single',
            'address'        => '7 Plain St., Brgy. Zero, Test City',
            'contact_number' => '09987654321',
            'occupation'     => 'Student',
            'citizenship'    => 'Filipino',
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        $id = Resident::create($data);
        self::$createdIds[] = $id;

        $record = Resident::findById($id);

        $this->assertNotNull($record, "Record should be retrievable after creation");
        $this->assertSame('0', (string) $record['voter_status'],   "voter_status should be 0");
        $this->assertSame('0', (string) $record['is_senior'],      "is_senior should be 0");
        $this->assertSame('0', (string) $record['is_pwd'],         "is_pwd should be 0");
        $this->assertSame('0', (string) $record['is_solo_parent'], "is_solo_parent should be 0");
    }
}
