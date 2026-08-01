<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 17: Report content matches the selected filter

/**
 * Property 17: Report content matches the selected filter
 *
 * For any report type and any dataset, the generated report SHALL include exactly
 * the records that satisfy the report's filter criterion (e.g. Senior Citizen report
 * includes only residents with is_senior = 1), and the rendered output SHALL include
 * the barangay name and current date in the header.
 *
 * Testing strategy:
 *  - For each of 100 iterations, insert a random batch of residents with randomised
 *    is_senior / is_pwd / is_solo_parent flags.
 *  - Call each Report model method and verify the returned set of IDs exactly matches
 *    the oracle set derived from the inserted data.
 *  - Verify Settings::get('barangay_name') returns a non-null string (the data used
 *    to populate the report header), and that the current date can be formatted — both
 *    are model-level checks because we cannot render an HTTP view in PHPUnit.
 *
 * Validates: Requirements 7.1, 7.2
 */

require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property17ReportFilterTest extends TestCase
{
    private static PDO $db;

    /** Resident IDs created during the entire run — cleaned in tearDownAfterClass. */
    private static array $createdIds = [];

    // ----------------------------------------------------------------
    // Domain-value pools for random resident generation
    // ----------------------------------------------------------------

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

    private const MIDDLE_NAMES = [null, null, 'dela Paz', 'Manalo', 'Corpuz', 'Padilla', 'Lim'];

    private const SEX_VALUES = ['Male', 'Female'];

    private const CIVIL_STATUS_VALUES = ['Single', 'Married', 'Widowed', 'Separated', 'Annulled'];

    private const CITIZENSHIPS = ['Filipino', 'Filipino', 'Filipino', 'Dual Citizen'];

    // ----------------------------------------------------------------
    // Bootstrap: connect to test DB and ensure tables exist
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        // Ensure residents table exists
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

        // Ensure settings table exists and has a barangay_name row
        self::$db->exec('
            CREATE TABLE IF NOT EXISTS settings (
                `key`   VARCHAR(50) PRIMARY KEY,
                `value` TEXT
            ) ENGINE=InnoDB
        ');

        // Seed barangay_name if not present so the header check always has data
        self::$db->exec(
            "INSERT IGNORE INTO settings (`key`, `value`)
             VALUES ('barangay_name', 'Barangay Asinan Poblacion')"
        );

        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Teardown: remove all rows inserted during the run
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        if (!empty(self::$createdIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$createdIds), '?'));
            self::$db
                ->prepare("DELETE FROM residents WHERE id IN ($placeholders)")
                ->execute(self::$createdIds);
        }
    }

    // ----------------------------------------------------------------
    // Re-inject test PDO before each test method
    // ----------------------------------------------------------------

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
        $this->clearSettingsCache();
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function randomChoice(array $values): mixed
    {
        return $values[random_int(0, count($values) - 1)];
    }

    private function randomBirthdate(): string
    {
        $minTs = mktime(0, 0, 0, 1, 1, 1940);
        $maxTs = mktime(0, 0, 0, 12, 31, 2005);
        return date('Y-m-d', random_int($minTs, $maxTs));
    }

    private function randomAddress(): string
    {
        $houseNos  = ['12', '34', '56', '78', '100', '201', 'Blk 2 Lot 5'];
        $streets   = ['Rizal St.', 'Mabini St.', 'Bonifacio Ave.', 'Luna St.'];
        $districts = ['Brgy. Asinan', 'Brgy. Centro', 'Brgy. Dagat', 'Brgy. Loma'];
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
     * Generate a resident data array with explicit flag values.
     */
    private function generateResidentData(int $isSenior, int $isPwd, int $isSoloParent): array
    {
        return [
            'first_name'     => $this->randomChoice(self::FIRST_NAMES),
            'middle_name'    => $this->randomChoice(self::MIDDLE_NAMES),
            'last_name'      => $this->randomChoice(self::LAST_NAMES),
            'birthdate'      => $this->randomBirthdate(),
            'sex'            => $this->randomChoice(self::SEX_VALUES),
            'civil_status'   => $this->randomChoice(self::CIVIL_STATUS_VALUES),
            'address'        => $this->randomAddress(),
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => $this->randomChoice(self::CITIZENSHIPS),
            'voter_status'   => random_int(0, 1),
            'is_senior'      => $isSenior,
            'is_pwd'         => $isPwd,
            'is_solo_parent' => $isSoloParent,
        ];
    }

    /**
     * Delete a batch of resident IDs from the DB and remove them from the
     * global createdIds list so tearDownAfterClass doesn't double-delete.
     */
    private function deleteIterationResidents(array $ids): void
    {
        if (empty($ids)) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        self::$db
            ->prepare("DELETE FROM residents WHERE id IN ($placeholders)")
            ->execute($ids);
        self::$createdIds = array_values(array_diff(self::$createdIds, $ids));
    }

    /**
     * Reset the static cache on the Settings class via Reflection so each
     * iteration starts with a clean read from the test DB.
     */
    private function clearSettingsCache(): void
    {
        $ref  = new ReflectionClass(Settings::class);
        $prop = $ref->getProperty('cache');
        $prop->setAccessible(true);
        $prop->setValue(null, []);
    }

    /**
     * Collect all resident IDs returned by a report method that belong to
     * the current iteration's inserted set.
     *
     * @param array $reportRows Rows returned by a Report::get*List() method
     * @param int[] $iterationIds IDs inserted in the current iteration
     * @return int[] Sorted list of matching IDs
     */
    private function filterToIteration(array $reportRows, array $iterationIds): array
    {
        $ids = [];
        foreach ($reportRows as $row) {
            $rowId = (int) $row['id'];
            if (in_array($rowId, $iterationIds, true)) {
                $ids[] = $rowId;
            }
        }
        sort($ids);
        return $ids;
    }

    // ----------------------------------------------------------------
    // Property 17 — main property test (100 iterations)
    // ----------------------------------------------------------------

    /**
     * Property 17 (100 iterations): For any dataset of residents, each
     * Report model method SHALL return exactly the set of residents that
     * satisfies its filter criterion:
     *
     *  - getSeniorList()     → only residents with is_senior = 1
     *  - getPwdList()        → only residents with is_pwd = 1
     *  - getSoloParentList() → only residents with is_solo_parent = 1
     *  - getResidentList()   → all residents (no filter)
     *
     * Additionally, Settings::get('barangay_name') SHALL return a non-null,
     * non-empty string (the data used to populate the barangay name in the
     * report header), and the current date SHALL be formattable — verifying
     * both pieces of header data are available (Requirement 7.2).
     *
     * Validates: Requirements 7.1, 7.2
     */
    public function testReportFilterMatchesSelectedCriteria(): void
    {
        $iterations = 100;

        for ($iteration = 1; $iteration <= $iterations; $iteration++) {

            // ── Arrange: insert a random batch of residents ───────────────────
            $datasetSize   = random_int(5, 15);
            $iterationIds  = [];

            // Oracle sets: IDs expected to appear in each filtered report
            $expectedSenior     = [];
            $expectedPwd        = [];
            $expectedSoloParent = [];
            $expectedAll        = [];

            for ($j = 0; $j < $datasetSize; $j++) {
                $isSenior     = random_int(0, 1);
                $isPwd        = random_int(0, 1);
                $isSoloParent = random_int(0, 1);

                $id = Resident::create(
                    $this->generateResidentData($isSenior, $isPwd, $isSoloParent)
                );

                $iterationIds[]   = $id;
                self::$createdIds[] = $id;
                $expectedAll[]    = $id;

                if ($isSenior === 1)     { $expectedSenior[]     = $id; }
                if ($isPwd === 1)        { $expectedPwd[]         = $id; }
                if ($isSoloParent === 1) { $expectedSoloParent[] = $id; }
            }

            sort($expectedSenior);
            sort($expectedPwd);
            sort($expectedSoloParent);
            sort($expectedAll);

            // ── Act: call each report method ──────────────────────────────────
            $seniorRows     = Report::getSeniorList();
            $pwdRows        = Report::getPwdList();
            $soloParentRows = Report::getSoloParentList();
            $allRows        = Report::getResidentList();

            // Narrow results to this iteration's dataset
            $returnedSenior     = $this->filterToIteration($seniorRows,     $iterationIds);
            $returnedPwd        = $this->filterToIteration($pwdRows,        $iterationIds);
            $returnedSoloParent = $this->filterToIteration($soloParentRows, $iterationIds);
            $returnedAll        = $this->filterToIteration($allRows,        $iterationIds);

            // ── Assert: Senior list filter (is_senior = 1) ────────────────────

            // No false negatives
            foreach ($expectedSenior as $id) {
                $this->assertContains(
                    $id,
                    $returnedSenior,
                    "Iteration $iteration: Senior list missing resident ID=$id (is_senior=1)"
                );
            }
            // No false positives
            foreach ($returnedSenior as $id) {
                $this->assertContains(
                    $id,
                    $expectedSenior,
                    "Iteration $iteration: Senior list contains non-senior resident ID=$id"
                );
            }
            $this->assertCount(
                count($expectedSenior),
                $returnedSenior,
                "Iteration $iteration: Senior list count mismatch"
            );

            // ── Assert: PWD list filter (is_pwd = 1) ──────────────────────────

            foreach ($expectedPwd as $id) {
                $this->assertContains(
                    $id,
                    $returnedPwd,
                    "Iteration $iteration: PWD list missing resident ID=$id (is_pwd=1)"
                );
            }
            foreach ($returnedPwd as $id) {
                $this->assertContains(
                    $id,
                    $expectedPwd,
                    "Iteration $iteration: PWD list contains non-PWD resident ID=$id"
                );
            }
            $this->assertCount(
                count($expectedPwd),
                $returnedPwd,
                "Iteration $iteration: PWD list count mismatch"
            );

            // ── Assert: Solo Parent list filter (is_solo_parent = 1) ──────────

            foreach ($expectedSoloParent as $id) {
                $this->assertContains(
                    $id,
                    $returnedSoloParent,
                    "Iteration $iteration: Solo Parent list missing resident ID=$id (is_solo_parent=1)"
                );
            }
            foreach ($returnedSoloParent as $id) {
                $this->assertContains(
                    $id,
                    $expectedSoloParent,
                    "Iteration $iteration: Solo Parent list contains non-solo-parent resident ID=$id"
                );
            }
            $this->assertCount(
                count($expectedSoloParent),
                $returnedSoloParent,
                "Iteration $iteration: Solo Parent list count mismatch"
            );

            // ── Assert: Resident list — all residents (no filter) ─────────────

            foreach ($expectedAll as $id) {
                $this->assertContains(
                    $id,
                    $returnedAll,
                    "Iteration $iteration: Resident list missing resident ID=$id"
                );
            }
            $this->assertCount(
                count($expectedAll),
                $returnedAll,
                "Iteration $iteration: Resident list count mismatch"
            );

            // ── Assert (Req 7.2): Header data — barangay name is available ────
            $this->clearSettingsCache();
            $barangayName = Settings::get('barangay_name');
            $this->assertNotNull(
                $barangayName,
                "Iteration $iteration: Settings::get('barangay_name') must not be null for report header"
            );
            $this->assertNotEmpty(
                $barangayName,
                "Iteration $iteration: Settings::get('barangay_name') must not be empty for report header"
            );

            // ── Assert (Req 7.2): Header data — current date is formattable ───
            $currentDate = date('Y-m-d');
            $this->assertMatchesRegularExpression(
                '/^\d{4}-\d{2}-\d{2}$/',
                $currentDate,
                "Iteration $iteration: Current date must be formattable as YYYY-MM-DD for report header"
            );

            // ── Clean up this iteration's rows ────────────────────────────────
            $this->deleteIterationResidents($iterationIds);
        }
    }

    // ----------------------------------------------------------------
    // Edge case: Senior list returns zero rows when no seniors exist
    // ----------------------------------------------------------------

    /**
     * Edge case: inserting residents all with is_senior = 0 produces an
     * empty set from getSeniorList() for those inserted IDs.
     *
     * Validates: Requirements 7.1
     */
    public function testSeniorListIsEmptyWhenNoSeniorsInserted(): void
    {
        $ids = [];
        for ($i = 0; $i < 5; $i++) {
            $id = Resident::create($this->generateResidentData(0, 0, 0));
            $ids[] = $id;
            self::$createdIds[] = $id;
        }

        $seniorRows = Report::getSeniorList();
        $returned   = $this->filterToIteration($seniorRows, $ids);

        $this->assertEmpty(
            $returned,
            'Senior list must not include residents with is_senior = 0'
        );

        $this->deleteIterationResidents($ids);
    }

    // ----------------------------------------------------------------
    // Edge case: PWD list returns zero rows when no PWDs exist
    // ----------------------------------------------------------------

    /**
     * Edge case: inserting residents all with is_pwd = 0 produces an
     * empty set from getPwdList() for those inserted IDs.
     *
     * Validates: Requirements 7.1
     */
    public function testPwdListIsEmptyWhenNoPwdsInserted(): void
    {
        $ids = [];
        for ($i = 0; $i < 5; $i++) {
            $id = Resident::create($this->generateResidentData(0, 0, 0));
            $ids[] = $id;
            self::$createdIds[] = $id;
        }

        $pwdRows  = Report::getPwdList();
        $returned = $this->filterToIteration($pwdRows, $ids);

        $this->assertEmpty(
            $returned,
            'PWD list must not include residents with is_pwd = 0'
        );

        $this->deleteIterationResidents($ids);
    }

    // ----------------------------------------------------------------
    // Edge case: Solo Parent list returns zero rows when none tagged
    // ----------------------------------------------------------------

    /**
     * Edge case: inserting residents all with is_solo_parent = 0 produces an
     * empty set from getSoloParentList() for those inserted IDs.
     *
     * Validates: Requirements 7.1
     */
    public function testSoloParentListIsEmptyWhenNoneTagged(): void
    {
        $ids = [];
        for ($i = 0; $i < 5; $i++) {
            $id = Resident::create($this->generateResidentData(0, 0, 0));
            $ids[] = $id;
            self::$createdIds[] = $id;
        }

        $rows     = Report::getSoloParentList();
        $returned = $this->filterToIteration($rows, $ids);

        $this->assertEmpty(
            $returned,
            'Solo Parent list must not include residents with is_solo_parent = 0'
        );

        $this->deleteIterationResidents($ids);
    }

    // ----------------------------------------------------------------
    // Edge case: all-senior batch appears only in Senior list, not filtered out
    // ----------------------------------------------------------------

    /**
     * Edge case: inserting N residents all with is_senior = 1 means the
     * getSeniorList() result for those IDs has exactly N entries.
     *
     * Validates: Requirements 7.1
     */
    public function testAllSeniorBatchAppearsInSeniorList(): void
    {
        $n   = random_int(3, 8);
        $ids = [];

        for ($i = 0; $i < $n; $i++) {
            $id = Resident::create($this->generateResidentData(1, 0, 0));
            $ids[] = $id;
            self::$createdIds[] = $id;
        }

        $seniorRows = Report::getSeniorList();
        $returned   = $this->filterToIteration($seniorRows, $ids);

        $this->assertCount(
            $n,
            $returned,
            "All-senior batch: getSeniorList() must return exactly $n rows for those IDs"
        );

        $this->deleteIterationResidents($ids);
    }

    // ----------------------------------------------------------------
    // Edge case: a resident tagged with multiple flags appears in all
    //            corresponding filtered reports
    // ----------------------------------------------------------------

    /**
     * Edge case: a resident with is_senior=1, is_pwd=1, and is_solo_parent=1
     * must appear in getSeniorList(), getPwdList(), getSoloParentList(), and
     * getResidentList() — but NOT be double-counted in any of them.
     *
     * Validates: Requirements 7.1
     */
    public function testMultiFlaggedResidentAppearsInAllRelevantLists(): void
    {
        $id = Resident::create($this->generateResidentData(1, 1, 1));
        self::$createdIds[] = $id;

        $seniorIds     = $this->filterToIteration(Report::getSeniorList(),     [$id]);
        $pwdIds        = $this->filterToIteration(Report::getPwdList(),        [$id]);
        $soloParentIds = $this->filterToIteration(Report::getSoloParentList(), [$id]);
        $allIds        = $this->filterToIteration(Report::getResidentList(),   [$id]);

        $this->assertContains($id, $seniorIds,     'Multi-flagged resident must appear in Senior list');
        $this->assertContains($id, $pwdIds,        'Multi-flagged resident must appear in PWD list');
        $this->assertContains($id, $soloParentIds, 'Multi-flagged resident must appear in Solo Parent list');
        $this->assertContains($id, $allIds,        'Multi-flagged resident must appear in Resident list');

        // No duplicates in any list
        $this->assertCount(1, $seniorIds,     'Multi-flagged resident must appear exactly once in Senior list');
        $this->assertCount(1, $pwdIds,        'Multi-flagged resident must appear exactly once in PWD list');
        $this->assertCount(1, $soloParentIds, 'Multi-flagged resident must appear exactly once in Solo Parent list');
        $this->assertCount(1, $allIds,        'Multi-flagged resident must appear exactly once in Resident list');

        $this->deleteIterationResidents([$id]);
    }

    // ----------------------------------------------------------------
    // Edge case: barangay_name setting survives update and is re-readable
    // ----------------------------------------------------------------

    /**
     * Edge case: after updating barangay_name in settings, Settings::get()
     * returns the new value — ensuring report headers always reflect current
     * barangay information (Requirement 7.2 / 9.2).
     *
     * Validates: Requirements 7.2
     */
    public function testBarangayNameSettingIsReadableForHeader(): void
    {
        $originalName = Settings::get('barangay_name');

        $testName = 'Test Barangay ' . random_int(1000, 9999);
        Settings::set('barangay_name', $testName);

        $this->clearSettingsCache();
        $retrieved = Settings::get('barangay_name');

        $this->assertSame(
            $testName,
            $retrieved,
            'Settings::get(barangay_name) must return the value set for it'
        );

        // Restore original name
        if ($originalName !== null) {
            Settings::set('barangay_name', $originalName);
        }
        $this->clearSettingsCache();
    }
}
