<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 3: Dashboard counts match the actual data

/**
 * Property 3: Dashboard counts match the actual data
 *
 * For any dataset of residents (with known sex, is_senior, and is_pwd distributions)
 * and households, the dashboard aggregation function SHALL return total resident count,
 * total household count, male count, female count, senior citizen count, and PWD count
 * that each exactly match the counts computed directly from the dataset.
 *
 * Validates: Requirements 2.1, 2.2, 2.3, 2.4, 2.5
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Household.php';
require_once __DIR__ . '/../models/Dashboard.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property3DashboardCountTest extends TestCase
{
    private static PDO $db;

    /** All resident IDs inserted during the test run — cleaned up in tearDownAfterClass. */
    private static array $createdResidentIds  = [];

    /** All household IDs inserted during the test run — cleaned up first (FK). */
    private static array $createdHouseholdIds = [];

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

        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Clean up: remove households first (FK constraint), then residents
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
    // Point the Database singleton at the test DB before every test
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
     * Generate resident data with explicit sex/is_senior/is_pwd values so the
     * caller can track the expected distribution for the property assertion.
     */
    private function generateResidentData(string $sex, int $isSenior, int $isPwd): array
    {
        return [
            'first_name'     => $this->randomChoice(self::FIRST_NAMES),
            'last_name'      => $this->randomChoice(self::LAST_NAMES),
            'birthdate'      => $this->randomBirthdate(),
            'sex'            => $sex,
            'civil_status'   => $this->randomChoice(self::CIVIL_STATUS_VALUES),
            'address'        => $this->randomAddress(),
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => $this->randomChoice(self::CITIZENSHIPS),
            'voter_status'   => random_int(0, 1),
            'is_senior'      => $isSenior,
            'is_pwd'         => $isPwd,
            'is_solo_parent' => random_int(0, 1),
        ];
    }

    // ----------------------------------------------------------------
    // Helper: snapshot the current counts in the DB for our inserted IDs
    // ----------------------------------------------------------------

    /**
     * Count how many of the given resident IDs satisfy a condition, by
     * querying the DB directly.  Used as the independent "expected" value
     * that we compare against Dashboard::getStats().
     *
     * @param int[]  $ids
     * @param string $condition SQL fragment, e.g. "sex = 'Male'"
     */
    private function countWhere(array $ids, string $condition): int
    {
        if (empty($ids)) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = self::$db->prepare(
            "SELECT COUNT(*) FROM residents WHERE id IN ($placeholders) AND $condition"
        );
        $stmt->execute($ids);
        return (int) $stmt->fetchColumn();
    }

    // ----------------------------------------------------------------
    // Main property test — 100 iterations
    // ----------------------------------------------------------------

    /**
     * Property 3 (100 iterations): For any dataset of residents (with known
     * sex, is_senior, and is_pwd distributions) and households, Dashboard::getStats()
     * SHALL return total, households, male, female, senior, and pwd counts that
     * each exactly match the counts computed directly from the dataset.
     *
     * Each iteration:
     *  1. Records the current DB counts as a baseline (other tests may have left data).
     *  2. Inserts N residents with randomly chosen sex / is_senior / is_pwd flags.
     *  3. Inserts M households (each backed by one of the inserted residents as head).
     *  4. Calls Dashboard::getStats().
     *  5. Asserts every returned count equals baseline + the expected delta derived
     *     from the inserted data.
     *
     * Validates: Requirements 2.1, 2.2, 2.3, 2.4, 2.5
     */
    public function testDashboardCountsMatchActualData(): void
    {
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {

            // ── Baseline: counts before this iteration's inserts ──────────────
            $baseline = Dashboard::getStats();

            // ── Generate a random resident batch (1–10 residents) ─────────────
            $residentCount = random_int(1, 10);

            // Expected deltas for this iteration
            $expMale   = 0;
            $expFemale = 0;
            $expSenior = 0;
            $expPwd    = 0;

            $iterResidentIds  = [];
            $iterHouseholdIds = [];

            for ($r = 0; $r < $residentCount; $r++) {
                $sex      = $this->randomChoice(self::SEX_VALUES);
                $isSenior = random_int(0, 1);
                $isPwd    = random_int(0, 1);

                $id = Resident::create($this->generateResidentData($sex, $isSenior, $isPwd));
                $iterResidentIds[]        = $id;
                self::$createdResidentIds[] = $id;

                // Accumulate expected counts
                if ($sex === 'Male')   { $expMale++; }
                else                   { $expFemale++; }
                if ($isSenior === 1)   { $expSenior++; }
                if ($isPwd    === 1)   { $expPwd++; }
            }

            // ── Insert 0–5 households (each needs a head from our residents) ──
            $householdCount = random_int(0, min(5, $residentCount));
            $usedHeads = [];

            for ($h = 0; $h < $householdCount; $h++) {
                // Pick a head not already used (households.household_head_id not UNIQUE
                // in the schema, but using unique heads is cleaner)
                $available = array_values(array_diff($iterResidentIds, $usedHeads));
                if (empty($available)) {
                    break;
                }
                $headId = $this->randomChoice($available);
                $usedHeads[] = $headId;

                $hhId = Household::create([
                    'household_head_id' => $headId,
                    'address'           => $this->randomAddress(),
                ]);
                $iterHouseholdIds[]         = $hhId;
                self::$createdHouseholdIds[] = $hhId;
            }

            $actualHouseholdCount = count($iterHouseholdIds);

            // ── Act: call Dashboard::getStats() ───────────────────────────────
            $stats = Dashboard::getStats();

            // ── Assert 1 (Requirement 2.1): total resident count ──────────────
            $this->assertSame(
                $baseline['total'] + $residentCount,
                $stats['total'],
                "Iteration $i: total resident count must equal baseline + inserted residents"
            );

            // ── Assert 2 (Requirement 2.2): total household count ─────────────
            $this->assertSame(
                $baseline['households'] + $actualHouseholdCount,
                $stats['households'],
                "Iteration $i: total household count must equal baseline + inserted households"
            );

            // ── Assert 3 (Requirement 2.3): male count ────────────────────────
            $this->assertSame(
                $baseline['male'] + $expMale,
                $stats['male'],
                "Iteration $i: male count must equal baseline + inserted males"
            );

            // ── Assert 4 (Requirement 2.3): female count ──────────────────────
            $this->assertSame(
                $baseline['female'] + $expFemale,
                $stats['female'],
                "Iteration $i: female count must equal baseline + inserted females"
            );

            // ── Assert 5 (Requirement 2.3): male + female = total ─────────────
            $this->assertSame(
                $stats['total'],
                $stats['male'] + $stats['female'],
                "Iteration $i: male + female counts must equal total resident count"
            );

            // ── Assert 6 (Requirement 2.4): senior citizen count ─────────────
            $this->assertSame(
                $baseline['senior'] + $expSenior,
                $stats['senior'],
                "Iteration $i: senior count must equal baseline + inserted seniors"
            );

            // ── Assert 7 (Requirement 2.5): PWD count ────────────────────────
            $this->assertSame(
                $baseline['pwd'] + $expPwd,
                $stats['pwd'],
                "Iteration $i: PWD count must equal baseline + inserted PWDs"
            );

            // ── Cross-verify via direct DB counts (independent of Dashboard) ──
            // Count only the residents we inserted in *this iteration* directly
            // from the DB, and compare to the expected deltas we tracked locally.
            $dbIterMale   = $this->countWhere($iterResidentIds, "sex = 'Male'");
            $dbIterFemale = $this->countWhere($iterResidentIds, "sex = 'Female'");
            $dbIterSenior = $this->countWhere($iterResidentIds, 'is_senior = 1');
            $dbIterPwd    = $this->countWhere($iterResidentIds, 'is_pwd = 1');

            $this->assertSame(
                $expMale,
                $dbIterMale,
                "Iteration $i: direct DB male count for this iteration's residents must match tracked expected value"
            );
            $this->assertSame(
                $expFemale,
                $dbIterFemale,
                "Iteration $i: direct DB female count for this iteration's residents must match tracked expected value"
            );
            $this->assertSame(
                $expSenior,
                $dbIterSenior,
                "Iteration $i: direct DB senior count for this iteration's residents must match tracked expected value"
            );
            $this->assertSame(
                $expPwd,
                $dbIterPwd,
                "Iteration $i: direct DB PWD count for this iteration's residents must match tracked expected value"
            );

            // ── Sanity: stats must be non-negative integers ───────────────────
            foreach (['total', 'households', 'male', 'female', 'senior', 'pwd'] as $key) {
                $this->assertIsInt(
                    $stats[$key],
                    "Iteration $i: stats['$key'] must be an integer"
                );
                $this->assertGreaterThanOrEqual(
                    0,
                    $stats[$key],
                    "Iteration $i: stats['$key'] must be non-negative"
                );
            }
        }
    }

    // ----------------------------------------------------------------
    // Edge-case: empty dataset — all counts start at zero (isolated DB)
    // ----------------------------------------------------------------

    /**
     * Edge case: after clearing all residents and households we inserted,
     * a fresh batch of zero residents and zero households produces a stats
     * object where the deltas are all zero.
     *
     * Validates: Requirements 2.1, 2.2, 2.3, 2.4, 2.5
     */
    public function testDashboardWithZeroInserts(): void
    {
        $before = Dashboard::getStats();

        // Insert nothing — stats must not change
        $after = Dashboard::getStats();

        $this->assertSame($before['total'],      $after['total'],      'total must be stable with no inserts');
        $this->assertSame($before['households'], $after['households'], 'households must be stable with no inserts');
        $this->assertSame($before['male'],       $after['male'],       'male must be stable with no inserts');
        $this->assertSame($before['female'],     $after['female'],     'female must be stable with no inserts');
        $this->assertSame($before['senior'],     $after['senior'],     'senior must be stable with no inserts');
        $this->assertSame($before['pwd'],        $after['pwd'],        'pwd must be stable with no inserts');
    }

    // ----------------------------------------------------------------
    // Edge-case: all-male batch
    // ----------------------------------------------------------------

    /**
     * Edge case: inserting N all-male residents produces male delta = N
     * and female delta = 0.
     *
     * Validates: Requirements 2.3
     */
    public function testAllMaleBatch(): void
    {
        $baseline = Dashboard::getStats();
        $n = random_int(2, 8);

        $ids = [];
        for ($i = 0; $i < $n; $i++) {
            $id = Resident::create($this->generateResidentData('Male', 0, 0));
            $ids[] = $id;
            self::$createdResidentIds[] = $id;
        }

        $stats = Dashboard::getStats();

        $this->assertSame($baseline['male'] + $n, $stats['male'],   "All-male batch: male delta must be $n");
        $this->assertSame($baseline['female'],     $stats['female'], 'All-male batch: female count must be unchanged');
        $this->assertSame($stats['total'], $stats['male'] + $stats['female'], 'male + female must equal total');

        // Cleanup
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        // Remove from the global cleanup list to avoid double-delete
        self::$createdResidentIds = array_values(array_diff(self::$createdResidentIds, $ids));
    }

    // ----------------------------------------------------------------
    // Edge-case: all-female batch
    // ----------------------------------------------------------------

    /**
     * Edge case: inserting N all-female residents produces female delta = N
     * and male delta = 0.
     *
     * Validates: Requirements 2.3
     */
    public function testAllFemaleBatch(): void
    {
        $baseline = Dashboard::getStats();
        $n = random_int(2, 8);

        $ids = [];
        for ($i = 0; $i < $n; $i++) {
            $id = Resident::create($this->generateResidentData('Female', 0, 0));
            $ids[] = $id;
            self::$createdResidentIds[] = $id;
        }

        $stats = Dashboard::getStats();

        $this->assertSame($baseline['female'] + $n, $stats['female'], "All-female batch: female delta must be $n");
        $this->assertSame($baseline['male'],         $stats['male'],   'All-female batch: male count must be unchanged');
        $this->assertSame($stats['total'], $stats['male'] + $stats['female'], 'male + female must equal total');

        // Cleanup
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        self::$createdResidentIds = array_values(array_diff(self::$createdResidentIds, $ids));
    }

    // ----------------------------------------------------------------
    // Edge-case: all-senior, all-PWD batch
    // ----------------------------------------------------------------

    /**
     * Edge case: inserting N residents all tagged senior=1 and pwd=1 produces
     * senior delta = N and pwd delta = N.
     *
     * Validates: Requirements 2.4, 2.5
     */
    public function testAllSeniorAllPwdBatch(): void
    {
        $baseline = Dashboard::getStats();
        $n = random_int(2, 6);

        $ids = [];
        for ($i = 0; $i < $n; $i++) {
            $sex = $this->randomChoice(self::SEX_VALUES);
            $id  = Resident::create($this->generateResidentData($sex, 1, 1));
            $ids[] = $id;
            self::$createdResidentIds[] = $id;
        }

        $stats = Dashboard::getStats();

        $this->assertSame($baseline['senior'] + $n, $stats['senior'], "All-senior batch: senior delta must be $n");
        $this->assertSame($baseline['pwd']    + $n, $stats['pwd'],    "All-PWD batch: PWD delta must be $n");

        // Cleanup
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        self::$createdResidentIds = array_values(array_diff(self::$createdResidentIds, $ids));
    }

    // ----------------------------------------------------------------
    // Edge-case: getStats() returns all expected keys
    // ----------------------------------------------------------------

    /**
     * Edge case: Dashboard::getStats() must always return an array containing
     * exactly the keys: total, households, male, female, senior, pwd.
     *
     * Validates: Requirements 2.1, 2.2, 2.3, 2.4, 2.5
     */
    public function testGetStatsReturnsAllRequiredKeys(): void
    {
        $stats = Dashboard::getStats();

        foreach (['total', 'households', 'male', 'female', 'senior', 'pwd'] as $key) {
            $this->assertArrayHasKey(
                $key,
                $stats,
                "Dashboard::getStats() must return key '$key'"
            );
        }
    }
}
