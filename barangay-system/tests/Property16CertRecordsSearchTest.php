<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 16: Certificate records search returns all and only matching records

/**
 * Property 16: Certificate records search returns all and only matching records
 *
 * For any search term applied to certificate records, the result SHALL include
 * all records where the resident name, certificate number, document type,
 * purpose, or issuing administrator matches the term, and SHALL exclude all
 * records that do not match.
 *
 * Validates: Requirements 6.1, 6.2, 6.3
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Certificate.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property16CertRecordsSearchTest extends TestCase
{
    private static PDO $db;

    /** All certificate IDs created during the run — cleaned up after class. */
    private static array $createdCertIds = [];

    /** All resident IDs created during the run — cleaned up after class. */
    private static array $createdResidentIds = [];

    /** Admin IDs seeded for this test class. */
    private static array $adminIds = [];

    /** Admin usernames keyed by admin ID. */
    private static array $adminUsernames = [];

    // ----------------------------------------------------------------
    // Domain pools
    // ----------------------------------------------------------------

    private const FIRST_NAMES = [
        'Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Luisa', 'Carlos', 'Elena',
        'Ramon', 'Rosa', 'Miguel', 'Carmen', 'Roberto', 'Isabel', 'Antonio',
    ];

    private const LAST_NAMES = [
        'Santos', 'Reyes', 'Cruz', 'Bautista', 'Ocampo', 'Garcia', 'Torres',
        'Aquino', 'Villanueva', 'Gonzales', 'Ramos', 'Mendoza', 'Flores',
    ];

    private const CERT_TYPES = [
        'Clearance', 'Residency', 'Indigency',
    ];

    private const PURPOSES = [
        'Employment', 'Scholarship', 'Travel', 'Business', 'Loan Application',
        'ID Requirement', 'Medical Assistance', 'Legal Proceedings', 'School Enrolment',
    ];

    // Admin usernames pool — used both for seeding and as search terms
    private const ADMIN_USERNAMES = [
        'admin_alpha', 'admin_beta', 'admin_gamma', 'admin_delta', 'admin_epsilon',
    ];

    // ----------------------------------------------------------------
    // Bootstrap
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        self::$db->exec('
            CREATE TABLE IF NOT EXISTS admins (
                id            INT PRIMARY KEY AUTO_INCREMENT,
                username      VARCHAR(50)  NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ');

        self::$db->exec("
            CREATE TABLE IF NOT EXISTS residents (
                id             INT PRIMARY KEY AUTO_INCREMENT,
                first_name     VARCHAR(100)  NOT NULL,
                middle_name    VARCHAR(100)  DEFAULT NULL,
                last_name      VARCHAR(100)  NOT NULL,
                birthdate      DATE          NOT NULL,
                sex            ENUM('Male','Female') NOT NULL,
                civil_status   VARCHAR(30)   NOT NULL,
                address        VARCHAR(255)  NOT NULL,
                contact_number VARCHAR(20)   DEFAULT NULL,
                occupation     VARCHAR(100)  DEFAULT NULL,
                citizenship    VARCHAR(50)   NOT NULL DEFAULT 'Filipino',
                voter_status   TINYINT(1)    NOT NULL DEFAULT 0,
                is_senior      TINYINT(1)    NOT NULL DEFAULT 0,
                is_pwd         TINYINT(1)    NOT NULL DEFAULT 0,
                is_solo_parent TINYINT(1)    NOT NULL DEFAULT 0,
                photo_path     VARCHAR(255)  DEFAULT NULL,
                created_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
                updated_at     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");

        self::$db->exec("
            CREATE TABLE IF NOT EXISTS certificates (
                id          INT PRIMARY KEY AUTO_INCREMENT,
                cert_number INT NOT NULL,
                cert_type   ENUM(
                    'Clearance','Residency','Indigency',
                    'FirstTimeJobSeeker','OathOfUndertaking','CertificationDeceased',
                    'GoodMoralCharacter','LiveInPartners','LowIncome','BusinessEndorsement'
                ) NOT NULL,
                resident_id INT NOT NULL,
                purpose     VARCHAR(255) NOT NULL,
                extra_fields JSON DEFAULT NULL,
                issued_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                issued_by   INT NOT NULL,
                FOREIGN KEY (resident_id) REFERENCES residents(id),
                FOREIGN KEY (issued_by)   REFERENCES admins(id)
            ) ENGINE=InnoDB
        ");

        DatabaseTestHelper::overrideInstance(self::$db);

        // Seed deterministic admin accounts used across all iterations
        foreach (self::ADMIN_USERNAMES as $username) {
            $stmt = self::$db->prepare(
                "INSERT INTO admins (username, password_hash)
                 VALUES (?, 'not_a_real_hash')
                 ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
            );
            $stmt->execute([$username]);
            $adminId = (int) self::$db->lastInsertId();
            self::$adminIds[]                  = $adminId;
            self::$adminUsernames[$adminId]    = $username;
        }
    }

    // ----------------------------------------------------------------
    // Teardown: delete certs first (FK), then residents
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        if (!empty(self::$createdCertIds)) {
            $ph   = implode(',', array_fill(0, count(self::$createdCertIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM certificates WHERE id IN ($ph)");
            $stmt->execute(self::$createdCertIds);
        }

        if (!empty(self::$createdResidentIds)) {
            $ph   = implode(',', array_fill(0, count(self::$createdResidentIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($ph)");
            $stmt->execute(self::$createdResidentIds);
        }
    }

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function randomChoice(array $values): mixed
    {
        return $values[random_int(0, count($values) - 1)];
    }

    /** Create a resident with the given first/last name and return its ID. */
    private function createResident(string $firstName, string $lastName): int
    {
        $id = Resident::create([
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'birthdate'    => '1990-01-01',
            'sex'          => 'Male',
            'civil_status' => 'Single',
            'address'      => '1 Test St., Brgy. Test, Test City',
        ]);
        self::$createdResidentIds[] = $id;
        return $id;
    }

    /**
     * Issue a certificate and track its ID.
     *
     * Returns an associative array of the data we used, plus the assigned
     * cert_number (fetched after insert) and the admin username — these are
     * what Certificate::search() will match against.
     *
     * @return array{certId: int, residentId: int, firstName: string, lastName: string,
     *               certNumber: int, certType: string, purpose: string,
     *               adminId: int, adminUsername: string}
     */
    private function issueCertificate(
        int    $residentId,
        string $firstName,
        string $lastName,
        string $certType,
        string $purpose,
        int    $adminId
    ): array {
        $certId = Certificate::issue($residentId, $certType, $purpose, [], $adminId);
        self::$createdCertIds[] = $certId;

        // Fetch the cert_number that was assigned
        $stmt = self::$db->prepare('SELECT cert_number FROM certificates WHERE id = ?');
        $stmt->execute([$certId]);
        $certNumber = (int) $stmt->fetchColumn();

        return [
            'certId'        => $certId,
            'residentId'    => $residentId,
            'firstName'     => $firstName,
            'lastName'      => $lastName,
            'certNumber'    => $certNumber,
            'certType'      => $certType,
            'purpose'       => $purpose,
            'adminId'       => $adminId,
            'adminUsername' => self::$adminUsernames[$adminId],
        ];
    }

    /**
     * Oracle: does this certificate record match the search term?
     *
     * Mirrors the SQL in Certificate::search():
     *   WHERE r.first_name LIKE ? OR r.last_name LIKE ?
     *      OR c.cert_number LIKE ? OR c.cert_type LIKE ?
     *      OR c.purpose LIKE ? OR a.username LIKE ?
     *
     * @param array<string, mixed> $cert
     */
    private function certMatchesTerm(array $cert, string $term): bool
    {
        $term = mb_strtolower($term);

        $searchable = [
            mb_strtolower((string) $cert['firstName']),
            mb_strtolower((string) $cert['lastName']),
            mb_strtolower((string) $cert['certNumber']),   // LIKE on INT → cast to string
            mb_strtolower((string) $cert['certType']),
            mb_strtolower((string) $cert['purpose']),
            mb_strtolower((string) $cert['adminUsername']),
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
     * Property 16 (100 iterations): For any search term applied to certificate
     * records, Certificate::search($term) SHALL return exactly the set of
     * certificates where first_name, last_name, cert_number, cert_type,
     * purpose, or issuing admin username matches — no false positives, no
     * false negatives.
     *
     * Validates: Requirements 6.1, 6.2, 6.3
     */
    public function testSearchReturnsAllAndOnlyMatchingCertificates(): void
    {
        $iterations = 100;

        // Search terms drawn from the same pools used to build records,
        // plus fragments that produce partial-match scenarios.
        $searchTermPool = array_merge(
            self::FIRST_NAMES,
            self::LAST_NAMES,
            self::CERT_TYPES,
            self::PURPOSES,
            // Admin username fragments
            ['admin', 'alpha', 'beta', 'gamma', 'delta', 'epsilon'],
            // Short substrings
            ['an', 'os', 'ra', 'el', 'ea', 'oy', 'lo'],
        );

        for ($iteration = 1; $iteration <= $iterations; $iteration++) {
            // ── Arrange: build a small random dataset ─────────────────────
            $datasetSize    = random_int(4, 12);
            $iterationCerts = [];  // cert data arrays keyed by certId
            $iterationCertIds = [];

            for ($j = 0; $j < $datasetSize; $j++) {
                $firstName  = $this->randomChoice(self::FIRST_NAMES);
                $lastName   = $this->randomChoice(self::LAST_NAMES);
                $residentId = $this->createResident($firstName, $lastName);

                $certType = $this->randomChoice(self::CERT_TYPES);
                $purpose  = $this->randomChoice(self::PURPOSES);
                $adminId  = $this->randomChoice(self::$adminIds);

                $cert = $this->issueCertificate(
                    $residentId,
                    $firstName,
                    $lastName,
                    $certType,
                    $purpose,
                    $adminId
                );

                $iterationCerts[$cert['certId']]  = $cert;
                $iterationCertIds[]               = $cert['certId'];
            }

            // ── Arrange: pick a random search term ────────────────────────
            $term = $this->randomChoice($searchTermPool);

            // ── Act: run the search ───────────────────────────────────────
            $results = Certificate::search($term);

            // ── Build oracle: cert IDs that SHOULD appear ─────────────────
            $expectedIds = [];
            foreach ($iterationCerts as $certId => $certData) {
                if ($this->certMatchesTerm($certData, $term)) {
                    $expectedIds[] = $certId;
                }
            }
            sort($expectedIds);

            // Collect returned IDs that belong to this iteration's dataset
            $returnedIds = [];
            foreach ($results as $row) {
                $rowId = (int) $row['id'];
                if (in_array($rowId, $iterationCertIds, true)) {
                    $returnedIds[] = $rowId;
                }
            }
            sort($returnedIds);

            // ── Assert: no false negatives ────────────────────────────────
            foreach ($expectedIds as $expectedId) {
                $d = $iterationCerts[$expectedId];
                $this->assertContains(
                    $expectedId,
                    $returnedIds,
                    "Iteration $iteration [term='$term']: cert ID=$expectedId should be in results "
                    . "(first='{$d['firstName']}', last='{$d['lastName']}', "
                    . "type='{$d['certType']}', purpose='{$d['purpose']}', "
                    . "admin='{$d['adminUsername']}', certNum={$d['certNumber']})"
                );
            }

            // ── Assert: no false positives ────────────────────────────────
            foreach ($returnedIds as $returnedId) {
                $d = $iterationCerts[$returnedId];
                $this->assertContains(
                    $returnedId,
                    $expectedIds,
                    "Iteration $iteration [term='$term']: cert ID=$returnedId should NOT be in results "
                    . "(first='{$d['firstName']}', last='{$d['lastName']}', "
                    . "type='{$d['certType']}', purpose='{$d['purpose']}', "
                    . "admin='{$d['adminUsername']}', certNum={$d['certNumber']})"
                );
            }

            // ── Assert: exact count match ──────────────────────────────────
            $this->assertCount(
                count($expectedIds),
                $returnedIds,
                "Iteration $iteration [term='$term']: result count mismatch — "
                . "expected " . count($expectedIds) . ", got " . count($returnedIds)
            );

            // ── Clean up this iteration's rows so they don't pollute next ──
            // Delete certs first (FK constraint), then residents
            if (!empty($iterationCertIds)) {
                $ph   = implode(',', array_fill(0, count($iterationCertIds), '?'));
                $stmt = self::$db->prepare("DELETE FROM certificates WHERE id IN ($ph)");
                $stmt->execute($iterationCertIds);
            }

            $iterationResidentIds = array_column(array_values($iterationCerts), 'residentId');
            if (!empty($iterationResidentIds)) {
                $ph   = implode(',', array_fill(0, count($iterationResidentIds), '?'));
                $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($ph)");
                $stmt->execute($iterationResidentIds);
            }

            // Remove from global tracking lists since we already deleted them
            self::$createdCertIds      = array_diff(self::$createdCertIds, $iterationCertIds);
            self::$createdResidentIds  = array_diff(self::$createdResidentIds, $iterationResidentIds);
        }
    }

    // ----------------------------------------------------------------
    // Edge-case tests
    // ----------------------------------------------------------------

    /**
     * Edge case: empty search term returns all certificates (LIKE '%%').
     *
     * Validates: Requirements 6.1, 6.2
     */
    public function testEmptySearchTermReturnsAllCertificates(): void
    {
        // Issue 3 known certificates
        $firstName  = 'EdgeEmpty';
        $lastName   = 'EdgeCase';
        $residentId = $this->createResident($firstName, $lastName);
        $adminId    = self::$adminIds[0];

        $certIds = [];
        for ($i = 0; $i < 3; $i++) {
            $certId    = Certificate::issue($residentId, 'Clearance', 'Test purpose', [], $adminId);
            $certIds[] = $certId;
            self::$createdCertIds[] = $certId;
        }

        $results     = Certificate::search('');
        $returnedIds = array_map('intval', array_column($results, 'id'));

        foreach ($certIds as $certId) {
            $this->assertContains(
                $certId,
                $returnedIds,
                "Empty-term search must return cert ID=$certId"
            );
        }

        // Cleanup
        $ph = implode(',', array_fill(0, count($certIds), '?'));
        self::$db->prepare("DELETE FROM certificates WHERE id IN ($ph)")->execute($certIds);
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$residentId]);
        self::$createdCertIds     = array_diff(self::$createdCertIds, $certIds);
        self::$createdResidentIds = array_diff(self::$createdResidentIds, [$residentId]);
    }

    /**
     * Edge case: search term that matches no certificates returns an empty array.
     *
     * Validates: Requirements 6.2
     */
    public function testSearchWithNoMatchReturnsEmptyArray(): void
    {
        $uniqueTerm = 'ZZZNOMATCH_CERT_' . random_int(100000, 999999);
        $results    = Certificate::search($uniqueTerm);

        $this->assertIsArray($results, "search() must always return an array");
        $this->assertEmpty($results, "Search term '$uniqueTerm' should yield no results");
    }

    /**
     * Edge case: search matches on resident first name only.
     *
     * Validates: Requirements 6.2
     */
    public function testSearchMatchesOnResidentFirstName(): void
    {
        $firstName  = 'UniqueFirstCert' . random_int(1000, 9999);
        $lastName   = 'CommonLastname';
        $residentId = $this->createResident($firstName, $lastName);
        $adminId    = self::$adminIds[0];

        $certId = Certificate::issue($residentId, 'Residency', 'Employment', [], $adminId);
        self::$createdCertIds[] = $certId;

        $results     = Certificate::search($firstName);
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $certId,
            $returnedIds,
            "Search on first_name '$firstName' must return cert ID=$certId"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM certificates WHERE id = ?")->execute([$certId]);
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$residentId]);
        self::$createdCertIds     = array_diff(self::$createdCertIds, [$certId]);
        self::$createdResidentIds = array_diff(self::$createdResidentIds, [$residentId]);
    }

    /**
     * Edge case: search matches on resident last name only.
     *
     * Validates: Requirements 6.2
     */
    public function testSearchMatchesOnResidentLastName(): void
    {
        $firstName  = 'CommonFirstname';
        $lastName   = 'UniqueLastCert' . random_int(1000, 9999);
        $residentId = $this->createResident($firstName, $lastName);
        $adminId    = self::$adminIds[0];

        $certId = Certificate::issue($residentId, 'Clearance', 'Scholarship', [], $adminId);
        self::$createdCertIds[] = $certId;

        $results     = Certificate::search($lastName);
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $certId,
            $returnedIds,
            "Search on last_name '$lastName' must return cert ID=$certId"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM certificates WHERE id = ?")->execute([$certId]);
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$residentId]);
        self::$createdCertIds     = array_diff(self::$createdCertIds, [$certId]);
        self::$createdResidentIds = array_diff(self::$createdResidentIds, [$residentId]);
    }

    /**
     * Edge case: search matches on cert_type.
     *
     * Validates: Requirements 6.2
     */
    public function testSearchMatchesOnCertType(): void
    {
        $residentId = $this->createResident('TypeTest', 'Resident');
        $adminId    = self::$adminIds[0];

        $certId = Certificate::issue($residentId, 'Indigency', 'Medical Assistance', [], $adminId);
        self::$createdCertIds[] = $certId;

        // 'Indigency' is unique enough — search for it
        $results     = Certificate::search('Indigency');
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $certId,
            $returnedIds,
            "Search on cert_type 'Indigency' must return cert ID=$certId"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM certificates WHERE id = ?")->execute([$certId]);
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$residentId]);
        self::$createdCertIds     = array_diff(self::$createdCertIds, [$certId]);
        self::$createdResidentIds = array_diff(self::$createdResidentIds, [$residentId]);
    }

    /**
     * Edge case: search matches on purpose field.
     *
     * Validates: Requirements 6.2
     */
    public function testSearchMatchesOnPurpose(): void
    {
        $uniquePurpose = 'UniquePurposeXYZ' . random_int(1000, 9999);
        $residentId    = $this->createResident('PurposeTest', 'Resident');
        $adminId       = self::$adminIds[0];

        $certId = Certificate::issue($residentId, 'Clearance', $uniquePurpose, [], $adminId);
        self::$createdCertIds[] = $certId;

        $results     = Certificate::search($uniquePurpose);
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $certId,
            $returnedIds,
            "Search on purpose '$uniquePurpose' must return cert ID=$certId"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM certificates WHERE id = ?")->execute([$certId]);
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$residentId]);
        self::$createdCertIds     = array_diff(self::$createdCertIds, [$certId]);
        self::$createdResidentIds = array_diff(self::$createdResidentIds, [$residentId]);
    }

    /**
     * Edge case: search matches on issuing administrator username.
     *
     * Validates: Requirements 6.2
     */
    public function testSearchMatchesOnAdminUsername(): void
    {
        // Use a specific admin whose username fragment is unique enough
        $adminId       = self::$adminIds[2]; // admin_gamma
        $adminUsername = self::$adminUsernames[$adminId]; // 'admin_gamma'

        $residentId = $this->createResident('AdminSearch', 'Test');
        $certId     = Certificate::issue($residentId, 'Residency', 'Travel', [], $adminId);
        self::$createdCertIds[] = $certId;

        // Search by the full admin username
        $results     = Certificate::search($adminUsername);
        $returnedIds = array_map('intval', array_column($results, 'id'));

        $this->assertContains(
            $certId,
            $returnedIds,
            "Search on admin username '$adminUsername' must return cert ID=$certId"
        );

        // Cleanup
        self::$db->prepare("DELETE FROM certificates WHERE id = ?")->execute([$certId]);
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$residentId]);
        self::$createdCertIds     = array_diff(self::$createdCertIds, [$certId]);
        self::$createdResidentIds = array_diff(self::$createdResidentIds, [$residentId]);
    }

    /**
     * Edge case: search is case-insensitive across all matched fields.
     *
     * Validates: Requirements 6.2
     */
    public function testSearchIsCaseInsensitive(): void
    {
        $residentId = $this->createResident('CaseName', 'CaseLastname');
        $adminId    = self::$adminIds[0];

        $certId = Certificate::issue($residentId, 'Clearance', 'CasePurpose', [], $adminId);
        self::$createdCertIds[] = $certId;

        // Try uppercased and lowercased variants of the first name
        $variants = ['CASENAME', 'casename', 'CaseName', 'CASELASTNAME', 'caselastname'];

        foreach ($variants as $variant) {
            $results     = Certificate::search($variant);
            $returnedIds = array_map('intval', array_column($results, 'id'));

            $this->assertContains(
                $certId,
                $returnedIds,
                "Case-insensitive search '$variant' must return cert ID=$certId"
            );
        }

        // Cleanup
        self::$db->prepare("DELETE FROM certificates WHERE id = ?")->execute([$certId]);
        self::$db->prepare("DELETE FROM residents WHERE id = ?")->execute([$residentId]);
        self::$createdCertIds     = array_diff(self::$createdCertIds, [$certId]);
        self::$createdResidentIds = array_diff(self::$createdResidentIds, [$residentId]);
    }
}
