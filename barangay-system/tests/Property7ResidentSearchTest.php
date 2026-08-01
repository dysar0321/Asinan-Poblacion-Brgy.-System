<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 7: Resident search returns all and only matching records

/**
 * Property 7: Resident search returns all and only matching records
 *
 * For any search term and any dataset, the search function SHALL return exactly
 * the set of residents whose first name, last name, middle name, or address
 * contains the search term (case-insensitive), with no false positives and no
 * false negatives.
 *
 * Validates: Requirements 3.4
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property7ResidentSearchTest extends TestCase
{
    private static PDO $db;

    /**
     * All resident IDs created during the entire test run.
     * Cleaned up in tearDownAfterClass.
     */
    private static array $createdIds = [];

    // ----------------------------------------------------------------
    // Domain-value pools for random resident generation
    // ----------------------------------------------------------------

    private const FIRST_NAMES = [
        'Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Luisa', 'Carlos', 'Elena',
        'Ramon', 'Rosa', 'Miguel', 'Carmen', 'Roberto', 'Isabel', 'Antonio',
        'Cynthia', 'Fernando', 'Gloria', 'Eduardo', 'Teresita', 'Alejandro',
        'Maribel', 'Rodrigo', 'Esperanza', 'Leonardo',
    ];

    private const LAST_NAMES = [
        'Santos', 'Reyes', 'Cruz', 'Bautista', 'Ocampo', 'Garcia', 'Torres',
        'Aquino', 'Villanueva', 'Gonzales', 'Ramos', 'Mendoza', 'Flores',
        'Castro', 'Dela Cruz', 'Lopez', 'Hernandez', 'Pascual', 'Valdez', 'Diaz',
        'Abad', 'Ferrer', 'Mercado', 'Santiago', 'Soriano',
    ];

    private const MIDDLE_NAMES = [
        null, null, null,           // ~30 % chance of no middle name
        'dela Paz', 'Manalo', 'Buenaventura', 'Villafuerte', 'Corpuz',
        'Agustin', 'Padilla', 'Lim', 'Ong', 'Tan',
    ];

    private const SEX_VALUES = ['Male', 'Female'];

    private const CIVIL_STATUS_VALUES = [
        'Single', 'Married', 'Widowed', 'Separated', 'Annulled',
    ];

    private const CITIZENSHIPS = ['Filipino', 'Filipino', 'Filipino', 'Dual Citizen'];

    // ----------------------------------------------------------------
    // Bootstrap: connect to test DB and ensure schema exists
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

        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Teardown: remove all rows created during the run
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
    // Re-inject test PDO before each test method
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
        $minTs = mktime(0, 0, 0, 1, 1, 1940);
        $maxTs = mktime(0, 0, 0, 12, 31, 2005);
        return date('Y-m-d', random_int($minTs, $maxTs));
    }

    /**
     * Generate a random barangay-style address.
     */
    private function randomAddress(): string
    {
        $houseNos  = ['12', '34', '56', '78', '100', '201', '303', 'Blk 2 Lot 5', 'Lot 9'];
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
     * Build a resident data array with random values.
     *
     * @return array<string, mixed>
     */
    private function generateResidentData(): array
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
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];
    }

    /**
     * Given a search term and a resident data array, return true if
     * the resident SHOULD appear in the results — i.e. the term appears
     * (case-insensitively) in first_name, middle_name, last_name, or address.
     *
     * This mirrors the SQL executed by Resident::search():
     *   WHERE first_name LIKE ? OR last_name LIKE ?
     *      OR middle_name LIKE ? OR address LIKE ?
     */
    private function residentMatchesTerm(array $resident, string $term): bool
    {
        $term = mb_strtolower($term);

        $searchable = [
            mb_strtolower((string) ($resident['first_name']  ?? '')),
            mb_strtolower((string) ($resident['middle_name'] ?? '')),
            mb_strtolower((string) ($resident['last_name']   ?? '')),
            mb_strtolower((string) ($resident['address']     ?? '')),
        ];

        foreach ($searchable as $field) {
            if (str_contains($field, $term)) {
                return true;
            }
        }

        return false;
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    // ----------------------------------------------------------------

    /**
     * Property 7 (100 iterations): For any search term and any dataset,
     * Resident::search($term) SHALL return exactly the set of residents whose
     * first name, last name, middle name, or address contains the search term
     * (case-insensitive) — no false positives, no false negatives.
     *
     * Validates: Requirements 3.4
     */
    public function testSearchReturnsAllAndOnlyMatchingRecords(): void
    {
        $iterations = 100;

        // Search terms drawn from the same pools used to build residents,
        // plus fragments that will produce partial-match scenarios.
        $searchTermPool = array_merge(
            // Full name fragments
            ['Juan', 'Maria', 'Santos', 'Reyes', 'Cruz', 'dela Paz', 'Lim'],
            // Address fragments
            ['Rizal', 'Mabini', 'Asinan', 'Centro', 'Olongapo', 'Subic', 'Blk'],
            // Short substrings that appear in multiple values
            ['an', 'os', 'ra', 'el', 'St.', 'Brgy'],
        );

        for ($iteration = 1; $iteration <= $iterations; $iteration++) {
            // ── Arrange: insert a small random dataset ────────────────
            $datasetSize     = random_int(5, 15);
            $iterationIds    = [];
            $iterationData   = [];

            for ($j = 0; $j < $datasetSize; $j++) {
                $residentData  = $this->generateResidentData();
                $id            = Resident::create($residentData);
                $iterationIds[]  = $id;
                self::$createdIds[] = $id;
                // Keep the data keyed by ID for the oracle check.
                $iterationData[$id] = $residentData;
            }

            // ── Arrange: pick a random search term ────────────────────
            $term = $this->randomChoice($searchTermPool);

            // ── Act: run the search ───────────────────────────────────
            $results = Resident::search($term);

            // ── Build oracle: IDs that SHOULD appear ─────────────────
            $expectedIds = [];
            foreach ($iterationData as $id => $data) {
                if ($this->residentMatchesTerm($data, $term)) {
                    $expectedIds[] = $id;
                }
            }
            sort($expectedIds);

            // Collect returned IDs that belong to this iteration's dataset
            $returnedIds = [];
            foreach ($results as $row) {
                $rowId = (int) $row['id'];
                if (in_array($rowId, $iterationIds, true)) {
                    $returnedIds[] = $rowId;
                }
            }
            sort($returnedIds);

            // ── Assert: no false negatives — every expected ID is present ─
            foreach ($expectedIds as $expectedId) {
                $this->assertContains(
                    $expectedId,
                    $returnedIds,
                    "Iteration $iteration [term='$term']: resident ID=$expectedId should be in results "
                    . "(first='{$iterationData[$expectedId]['first_name']}', "
                    . "last='{$iterationData[$expectedId]['last_name']}', "
                    . "addr='{$iterationData[$expectedId]['address']}')"
                );
            }

            // ── Assert: no false positives — every returned ID was expected ─
            foreach ($returnedIds as $returnedId) {
                $this->assertContains(
                    $returnedId,
                    $expectedIds,
                    "Iteration $iteration [term='$term']: resident ID=$returnedId should NOT be in results "
                    . "(first='{$iterationData[$returnedId]['first_name']}', "
                    . "last='{$iterationData[$returnedId]['last_name']}', "
                    . "addr='{$iterationData[$returnedId]['address']}')"
                );
            }

            // ── Assert: exact count match ─────────────────────────────
            $this->assertCount(
                count($expectedIds),
                $returnedIds,
                "Iteration $iteration [term='$term']: result count mismatch — "
                . "expected " . count($expectedIds) . ", got " . count($returnedIds)
            );

            // ── Clean up this iteration's rows so they don't pollute next ──
            if (!empty($iterationIds)) {
                $placeholders = implode(',', array_fill(0, count($iterationIds), '?'));
                $stmt = self::$db->prepare(
                    "DELETE FROM residents WHERE id IN ($placeholders)"
                );
                $stmt->execute($iterationIds);
            }

            // Remove from createdIds since we already deleted them
            self::$createdIds = array_diff(self::$createdIds, $iterationIds);
        }
    }

    // ----------------------------------------------------------------
    // Edge-case tests
    // ----------------------------------------------------------------

    /**
     * Edge case: an empty search term should return all residents (LIKE '%%').
     *
     * Validates: Requirements 3.4
     */
    public function testEmptySearchTermReturnsAllResidents(): void
    {
        // Insert 3 known residents
        $ids = [];
        for ($i = 0; $i < 3; $i++) {
            $id = Resident::create($this->generateResidentData());
            $ids[] = $id;
            self::$createdIds[] = $id;
        }

        $results    = Resident::search('');
        $returnedIds = array_column($results, 'id');

        foreach ($ids as $id) {
            $this->assertContains(
                (string) $id,
                array_map('strval', $returnedIds),
                "Empty-term search must return resident ID=$id"
            );
        }

        // Cleanup
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        self::$db->prepare("DELETE FROM residents WHERE id IN ($placeholders)")->execute($ids);
        self::$createdIds = array_diff(self::$createdIds, $ids);
    }

    /**
     * Edge case: a search term that matches no residents returns an empty array.
     *
     * Validates: Requirements 3.4
     */
    public function testSearchWithNoMatchReturnsEmptyArray(): void
    {
        // Use a term guaranteed to match nothing in any generated name/address
        $uniqueTerm = 'ZZZNOMATCHXXX' . random_int(10000, 99999);
        $results    = Resident::search($uniqueTerm);

        $this->assertIsArray($results, "search() must always return an array");
        $this->assertEmpty($results, "Search term '$uniqueTerm' should yield no results");
    }

    /**
     * Edge case: search is case-insensitive — 'SANTOS' matches 'Santos'.
     *
     * Validates: Requirements 3.4
     */
    public function testSearchIsCaseInsensitive(): void
    {
        $data = $this->generateResidentData();
        $data['first_name'] = 'CaseTest';
        $data['last_name']  = 'CaseResident';
        $data['address']    = '1 Case St., Brgy. CaseTest, Test City';

        $id = Resident::create($data);
        self::$createdIds[] = $id;

        // Search with all-uppercase, all-lowercase, and mixed-case variants
        $variants = ['CASETEST', 'casetest', 'CaseTest', 'CASERESIDENT', 'caseresident'];

        foreach ($variants as $variant) {
            $results    = Resident::search($variant);
            $returnedIds = array_map('intval', array_column($results, 'id'));

            $this->assertContains(
                $id,
                $returnedIds,
                "Case-insensitive search '$variant' should match resident ID=$id"
            );
        }

        // Cleanup
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$id]);
        self::$createdIds = array_diff(self::$createdIds, [$id]);
    }

    /**
     * Edge case: search matches on address, not just name fields.
     *
     * Validates: Requirements 3.4
     */
    public function testSearchMatchesOnAddress(): void
    {
        $data            = $this->generateResidentData();
        $data['address'] = '99 UniqueAddress Blvd., Brgy. UniqueDistrict, Uniqueplace';

        $id = Resident::create($data);
        self::$createdIds[] = $id;

        $results    = Resident::search('UniqueAddress');
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $id,
            $returnedIds,
            "Search on address fragment 'UniqueAddress' must return resident ID=$id"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$id]);
        self::$createdIds = array_diff(self::$createdIds, [$id]);
    }

    /**
     * Edge case: search matches on first_name only, not last_name or address.
     *
     * Validates: Requirements 3.4
     */
    public function testSearchMatchesOnFirstName(): void
    {
        $data               = $this->generateResidentData();
        $data['first_name'] = 'UniqueFirstXYZ';
        $data['last_name']  = 'CommonLastname';
        $data['address']    = '1 Normal St., Brgy. Normal, Normal City';

        $id = Resident::create($data);
        self::$createdIds[] = $id;

        $results    = Resident::search('UniqueFirstXYZ');
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $id,
            $returnedIds,
            "Search on first_name 'UniqueFirstXYZ' must return resident ID=$id"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$id]);
        self::$createdIds = array_diff(self::$createdIds, [$id]);
    }

    /**
     * Edge case: search matches on last_name only.
     *
     * Validates: Requirements 3.4
     */
    public function testSearchMatchesOnLastName(): void
    {
        $data              = $this->generateResidentData();
        $data['first_name'] = 'CommonFirstname';
        $data['last_name']  = 'UniqueLastABC';
        $data['address']   = '2 Normal St., Brgy. Normal, Normal City';

        $id = Resident::create($data);
        self::$createdIds[] = $id;

        $results    = Resident::search('UniqueLastABC');
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $id,
            $returnedIds,
            "Search on last_name 'UniqueLastABC' must return resident ID=$id"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$id]);
        self::$createdIds = array_diff(self::$createdIds, [$id]);
    }
}
