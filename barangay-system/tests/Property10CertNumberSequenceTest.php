<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 10: Certificate number sequence is strictly increasing per type per year

/**
 * Property 10: Certificate number sequence is strictly increasing per type per year
 *
 * For any sequence of N certificates issued for the same type in the same
 * calendar year, the assigned certificate numbers SHALL form a strictly
 * increasing integer sequence starting at 1, with no gaps and no duplicates.
 *
 * Validates: Requirements 5.2
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Certificate.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property10CertNumberSequenceTest extends TestCase
{
    private static PDO $db;

    /** IDs of all certificates created during this run — cleaned up after class. */
    private static array $createdCertIds = [];

    /** IDs of all residents created during this run — cleaned up after class. */
    private static array $createdResidentIds = [];

    /** The single admin ID used across all issuances (row must exist in admins). */
    private static int $adminId;

    /** Resident used as the certificate subject across all iterations. */
    private static int $residentId;

    // Supported certificate types from the schema ENUM
    private const CERT_TYPES = ['Clearance', 'Residency', 'Indigency'];

    // ----------------------------------------------------------------
    // Bootstrap: test-DB connection + ensure tables + seed admin row
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        // Ensure admins table exists
        self::$db->exec('
            CREATE TABLE IF NOT EXISTS admins (
                id            INT PRIMARY KEY AUTO_INCREMENT,
                username      VARCHAR(50)  NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ');

        // Ensure residents table exists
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

        // Ensure certificates table exists (full ENUM from schema.sql)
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

        // Inject the test PDO into the Database singleton
        DatabaseTestHelper::overrideInstance(self::$db);

        // Upsert a deterministic test admin so FK constraints on issued_by are satisfied
        $stmt = self::$db->prepare(
            "INSERT INTO admins (username, password_hash)
             VALUES ('prop10_admin', 'not_a_real_hash')
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
        );
        $stmt->execute();
        self::$adminId = (int) self::$db->lastInsertId();

        // Create a single resident for all certificate issuances
        self::$residentId = Resident::create([
            'first_name'   => 'Prop10',
            'last_name'    => 'Resident',
            'birthdate'    => '1990-01-01',
            'sex'          => 'Male',
            'civil_status' => 'Single',
            'address'      => '1 Property St., Brgy. Test, Test City',
        ]);
        self::$createdResidentIds[] = self::$residentId;
    }

    // ----------------------------------------------------------------
    // Clean up: delete certificates first (FK), then residents
    // (admin row is left in place — it is identified by unique username
    //  and is harmless; removing it would cascade into other test data)
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        if (!empty(self::$createdCertIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$createdCertIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM certificates WHERE id IN ($placeholders)");
            $stmt->execute(self::$createdCertIds);
        }

        if (!empty(self::$createdResidentIds)) {
            $placeholders = implode(',', array_fill(0, count(self::$createdResidentIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM residents WHERE id IN ($placeholders)");
            $stmt->execute(self::$createdResidentIds);
        }
    }

    // ----------------------------------------------------------------
    // Re-inject the test PDO before every test method
    // ----------------------------------------------------------------

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Helper: wipe all certificates for a given type in the current year
    // so each iteration starts from a clean slate.
    // ----------------------------------------------------------------

    private function clearCertsForType(string $type): void
    {
        $stmt = self::$db->prepare(
            "DELETE FROM certificates
             WHERE cert_type = ? AND YEAR(issued_at) = YEAR(NOW())"
        );
        $stmt->execute([$type]);
    }

    // ----------------------------------------------------------------
    // Helper: issue N certificates of $type and return their IDs.
    //
    // @return int[]  list of certificate IDs in issuance order
    // ----------------------------------------------------------------

    /**
     * @return int[]
     */
    private function issueN(string $type, int $n): array
    {
        $ids = [];
        for ($i = 0; $i < $n; $i++) {
            $id    = Certificate::issue(
                self::$residentId,
                $type,
                'Test purpose ' . $i,
                [],
                self::$adminId
            );
            $ids[]                     = $id;
            self::$createdCertIds[]    = $id;
        }
        return $ids;
    }

    // ----------------------------------------------------------------
    // Helper: fetch cert_number values for the given certificate IDs,
    // returned in issuance order (ORDER BY id ASC).
    //
    // @param int[] $certIds
    // @return int[]
    // ----------------------------------------------------------------

    /**
     * @param int[] $certIds
     * @return int[]
     */
    private function fetchCertNumbers(array $certIds): array
    {
        if (empty($certIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($certIds), '?'));
        $stmt = self::$db->prepare(
            "SELECT cert_number FROM certificates
             WHERE id IN ($placeholders)
             ORDER BY id ASC"
        );
        $stmt->execute($certIds);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    //
    // Each iteration:
    //   1. Pick a random cert type.
    //   2. Clear all existing certs for that type in the current year
    //      so the sequence starts fresh.
    //   3. Issue N certs (N random between 1 and 10).
    //   4. Fetch cert_number values in issuance order.
    //   5. Assert the sequence equals [1, 2, 3, ..., N] — strictly
    //      increasing, starting at 1, no gaps, no duplicates.
    // ----------------------------------------------------------------

    /**
     * Property 10 (100 iterations): For any sequence of N certificates issued
     * for the same type in the same calendar year, the assigned certificate
     * numbers SHALL form a strictly increasing integer sequence starting at 1,
     * with no gaps and no duplicates.
     *
     * Validates: Requirements 5.2
     */
    public function testCertNumberSequenceIsStrictlyIncreasing(): void
    {
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            // ── Arrange: pick a type and reset its sequence ───────────────────
            $type = self::CERT_TYPES[random_int(0, count(self::CERT_TYPES) - 1)];
            $this->clearCertsForType($type);

            // ── Arrange: pick a random batch size 1–10 ────────────────────────
            $n = random_int(1, 10);

            // ── Act: issue N certificates ─────────────────────────────────────
            $ids = $this->issueN($type, $n);

            // ── Act: fetch the assigned cert_numbers in issuance order ────────
            $numbers = $this->fetchCertNumbers($ids);

            // ── Assert: exactly N numbers were stored ─────────────────────────
            $this->assertCount(
                $n,
                $numbers,
                "Iteration $i [$type, N=$n]: expected $n cert_number rows, got " . count($numbers)
            );

            // ── Assert: sequence equals [1, 2, 3, ..., N] ────────────────────
            $expected = range(1, $n);

            $this->assertSame(
                $expected,
                $numbers,
                "Iteration $i [$type, N=$n]: cert_number sequence must be [1..N] with no gaps or duplicates"
            );

            // ── Assert: strictly increasing (adjacent differences all = 1) ───
            for ($k = 1; $k < count($numbers); $k++) {
                $this->assertSame(
                    1,
                    $numbers[$k] - $numbers[$k - 1],
                    "Iteration $i [$type, N=$n]: cert_number at position $k ({$numbers[$k]}) "
                    . "must be exactly 1 more than position " . ($k - 1) . " ({$numbers[$k-1]})"
                );
            }

            // ── Assert: all values are unique (no duplicates) ─────────────────
            $this->assertSame(
                count($numbers),
                count(array_unique($numbers)),
                "Iteration $i [$type, N=$n]: cert_numbers must be unique (no duplicates)"
            );

            // ── Assert: first number is 1 (sequence starts at 1) ─────────────
            $this->assertSame(
                1,
                $numbers[0],
                "Iteration $i [$type, N=$n]: first cert_number must be 1 for a fresh sequence"
            );

            // ── Assert: last number equals N ──────────────────────────────────
            $this->assertSame(
                $n,
                $numbers[$n - 1],
                "Iteration $i [$type, N=$n]: last cert_number must equal N=$n"
            );
        }
    }

    // ----------------------------------------------------------------
    // Edge case: sequences for different types are independent
    //
    // Issuing certs for type A must not affect the counter for type B.
    // Each type's sequence starts at 1 independently.
    // ----------------------------------------------------------------

    /**
     * Edge case: certificate counters for different cert types are independent.
     * Issuing Clearance certs does not advance the Residency or Indigency counter.
     *
     * Validates: Requirements 5.2
     */
    public function testSequencesAreIndependentPerType(): void
    {
        // Clear all three types first
        foreach (self::CERT_TYPES as $type) {
            $this->clearCertsForType($type);
        }

        // Issue 3 Clearance, 2 Residency, 4 Indigency
        $clearanceIds = $this->issueN('Clearance', 3);
        $residencyIds = $this->issueN('Residency', 2);
        $indigencyIds = $this->issueN('Indigency', 4);

        $clearanceNums = $this->fetchCertNumbers($clearanceIds);
        $residencyNums = $this->fetchCertNumbers($residencyIds);
        $indigencyNums = $this->fetchCertNumbers($indigencyIds);

        $this->assertSame(
            [1, 2, 3],
            $clearanceNums,
            'Clearance numbers must be [1,2,3] independent of other types'
        );

        $this->assertSame(
            [1, 2],
            $residencyNums,
            'Residency numbers must be [1,2] independent of other types'
        );

        $this->assertSame(
            [1, 2, 3, 4],
            $indigencyNums,
            'Indigency numbers must be [1,2,3,4] independent of other types'
        );
    }

    // ----------------------------------------------------------------
    // Edge case: single certificate issued must be number 1
    // ----------------------------------------------------------------

    /**
     * Edge case: when exactly one certificate is issued for a type in the
     * current year (and no prior certs exist for that type), its number must be 1.
     *
     * Validates: Requirements 5.2
     */
    public function testSingleCertificateIsNumberOne(): void
    {
        foreach (self::CERT_TYPES as $type) {
            $this->clearCertsForType($type);

            $ids     = $this->issueN($type, 1);
            $numbers = $this->fetchCertNumbers($ids);

            $this->assertSame(
                [1],
                $numbers,
                "The first and only [$type] certificate in the year must have cert_number = 1"
            );
        }
    }

    // ----------------------------------------------------------------
    // Edge case: nextNumber returns the correct next value before issuance
    // ----------------------------------------------------------------

    /**
     * Edge case: Certificate::nextNumber($type) must return max+1 when
     * certs already exist, and 1 when none exist.
     *
     * Validates: Requirements 5.2
     */
    public function testNextNumberReturnsCorrectValue(): void
    {
        $type = 'Clearance';
        $this->clearCertsForType($type);

        // No certs yet → nextNumber should be 1
        $this->assertSame(
            1,
            Certificate::nextNumber($type),
            'nextNumber must return 1 when no certificates exist for the type this year'
        );

        // Issue 5 certs
        $ids = $this->issueN($type, 5);

        // After 5 certs → nextNumber should be 6
        $this->assertSame(
            6,
            Certificate::nextNumber($type),
            'nextNumber must return max+1 after 5 certificates have been issued'
        );
    }
}
