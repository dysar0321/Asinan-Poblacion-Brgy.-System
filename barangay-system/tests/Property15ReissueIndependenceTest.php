<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 15: Reissue creates a new independent record

/**
 * Property 15: Reissue creates a new independent record
 *
 * For any archived document that is reissued, the new certificate record SHALL
 * have a different certificate number and a new issuance timestamp, and the
 * original archive record SHALL remain unchanged.
 *
 * Validates: Requirements 12.4
 *
 * How reissue works in this system:
 *   - A reissue is a brand-new Certificate::issue() call (new DB row, new cert_number).
 *   - A new DocumentArchive::save() call is made for the new certificate ID.
 *   - The original certificate row and its archive row are never modified.
 *
 * Per-iteration steps:
 *   1. Create a resident and issue an original certificate.
 *   2. Save an archive for the original certificate (simulate finalize).
 *   3. Issue a reissue certificate (same resident, same type, new Certificate::issue() call).
 *   4. Save a new archive for the reissue (simulate finalize of reissue).
 *   5. Assert: reissue cert_number != original cert_number.
 *   6. Assert: reissue certificate ID != original certificate ID.
 *   7. Assert: original archive final_html is unchanged (retrieve and compare).
 *   8. Assert: reissue archive has its own separate final_html (different from original).
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Certificate.php';
require_once __DIR__ . '/../models/DocumentArchive.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property15ReissueIndependenceTest extends TestCase
{
    private static PDO $db;

    /** IDs of all document_archives created during this run — cleaned up after class. */
    private static array $createdArchiveIds = [];

    /** IDs of all certificates created during this run — cleaned up after class. */
    private static array $createdCertIds = [];

    /** IDs of all residents created during this run — cleaned up after class. */
    private static array $createdResidentIds = [];

    /** Admin ID used for all FK constraints on issued_by. */
    private static int $adminId;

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

        // Ensure document_archives table exists
        self::$db->exec("
            CREATE TABLE IF NOT EXISTS document_archives (
                id             INT PRIMARY KEY AUTO_INCREMENT,
                certificate_id INT NOT NULL UNIQUE,
                final_html     LONGTEXT NOT NULL,
                created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (certificate_id) REFERENCES certificates(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");

        // Inject the test PDO into the Database singleton
        DatabaseTestHelper::overrideInstance(self::$db);

        // Upsert a deterministic test admin so FK constraints on issued_by are satisfied
        $stmt = self::$db->prepare(
            "INSERT INTO admins (username, password_hash)
             VALUES ('prop15_admin', 'not_a_real_hash')
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
        );
        $stmt->execute();
        self::$adminId = (int) self::$db->lastInsertId();
    }

    // ----------------------------------------------------------------
    // Teardown: delete archives → certificates → residents (FK order)
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        if (!empty(self::$createdArchiveIds)) {
            $ph   = implode(',', array_fill(0, count(self::$createdArchiveIds), '?'));
            $stmt = self::$db->prepare("DELETE FROM document_archives WHERE id IN ($ph)");
            $stmt->execute(self::$createdArchiveIds);
        }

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

    // ----------------------------------------------------------------
    // Re-inject the test PDO before every test method
    // ----------------------------------------------------------------

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Helper: create a resident with randomised data and track it.
    // ----------------------------------------------------------------

    private function createResident(int $seed): int
    {
        $sexOptions    = ['Male', 'Female'];
        $statusOptions = ['Single', 'Married', 'Widowed'];

        $id = Resident::create([
            'first_name'   => 'Prop15Resident' . $seed,
            'last_name'    => 'TestLastName' . $seed,
            'birthdate'    => date('Y-m-d', mktime(0, 0, 0, ($seed % 12) + 1, ($seed % 28) + 1, 1980 + ($seed % 30))),
            'sex'          => $sexOptions[$seed % 2],
            'civil_status' => $statusOptions[$seed % 3],
            'address'      => ($seed + 1) . ' Reissue Test St., Brgy. Test, Test City',
        ]);

        self::$createdResidentIds[] = $id;
        return $id;
    }

    // ----------------------------------------------------------------
    // Helper: issue a certificate and track it for cleanup.
    // ----------------------------------------------------------------

    private function issueCertificate(int $residentId, string $type, string $purpose): int
    {
        $id = Certificate::issue($residentId, $type, $purpose, [], self::$adminId);
        self::$createdCertIds[] = $id;
        return $id;
    }

    // ----------------------------------------------------------------
    // Helper: save an archive and track it for cleanup.
    // ----------------------------------------------------------------

    private function saveArchive(int $certId, string $finalHtml): void
    {
        DocumentArchive::save($certId, $finalHtml);

        $row = DocumentArchive::findByCertificate($certId);
        if ($row && isset($row['id'])) {
            // Only add if not already tracked (avoids duplicates on overwrites)
            if (!in_array((int) $row['id'], self::$createdArchiveIds, true)) {
                self::$createdArchiveIds[] = (int) $row['id'];
            }
        }
    }

    // ----------------------------------------------------------------
    // Helper: generate a distinct HTML payload for a given seed.
    // ----------------------------------------------------------------

    private function generateFinalHtml(int $seed, string $label): string
    {
        $certNum  = 2000 + $seed;
        $date     = date('F d, Y', mktime(0, 0, 0, ($seed % 12) + 1, ($seed % 28) + 1, 2024));
        $fontSize = 11 + ($seed % 5);

        return <<<HTML
<div class="certificate" style="font-size:{$fontSize}pt;" data-seed="{$seed}">
  <p><strong>BARANGAY CLEARANCE</strong> — {$label}</p>
  <p>Certificate No: {$certNum}</p>
  <p>Date: {$date}</p>
  <p>This is an official barangay document for seed {$seed}.</p>
  <p>Label: {$label} — unique payload distinguishes original from reissue.</p>
</div>
HTML;
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    //
    // Each iteration:
    //   1. Create a fresh resident (random data per seed).
    //   2. Issue the original certificate.
    //   3. Save archive for the original (capture original final_html).
    //   4. Issue the reissue certificate (same resident, same type).
    //   5. Save a separate archive for the reissue (different final_html).
    //   6. Assert: reissue cert ID != original cert ID.
    //   7. Assert: reissue cert_number != original cert_number.
    //   8. Assert: original archive final_html is unchanged after reissue.
    //   9. Assert: reissue archive final_html is different from original.
    // ----------------------------------------------------------------

    /**
     * Property 15 (100 iterations): For any archived document that is reissued,
     * the new certificate record SHALL have a different certificate number and a
     * new issuance timestamp, and the original archive record SHALL remain unchanged.
     *
     * Validates: Requirements 12.4
     */
    public function testReissueCreatesNewIndependentRecord(): void
    {
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            // ── Arrange: pick a random cert type ─────────────────────────────
            $type = self::CERT_TYPES[$i % count(self::CERT_TYPES)];

            // ── Step 1: create a dedicated resident for this iteration ────────
            $residentId = $this->createResident($i);

            // ── Step 2: issue the original certificate ────────────────────────
            $origCertId = $this->issueCertificate($residentId, $type, "Original issuance #$i");

            // Capture the original cert record before archiving
            $origCert = Certificate::findById($origCertId);
            $this->assertNotNull(
                $origCert,
                "Iteration $i: original certificate (ID=$origCertId) must exist after issue()"
            );
            $origCertNumber = (int) $origCert['cert_number'];
            $origIssuedAt   = $origCert['issued_at'];

            // ── Step 3: finalize — save archive for the original certificate ──
            $origHtml = $this->generateFinalHtml($i, 'ORIGINAL');
            $this->saveArchive($origCertId, $origHtml);

            // Verify the archive was stored correctly before proceeding
            $origArchive = DocumentArchive::findByCertificate($origCertId);
            $this->assertNotNull(
                $origArchive,
                "Iteration $i: original archive must exist immediately after save()"
            );
            $this->assertSame(
                $origHtml,
                $origArchive['final_html'],
                "Iteration $i: original archive final_html must match what was saved"
            );

            // ── Step 4: issue a reissue certificate (same resident, same type) ─
            $reissueCertId = $this->issueCertificate($residentId, $type, "Reissue of original #$i");

            // ── Step 5: finalize — save archive for the reissue ───────────────
            $reissueHtml = $this->generateFinalHtml($i, 'REISSUE');
            $this->saveArchive($reissueCertId, $reissueHtml);

            // ── Step 6: Assert reissue cert ID != original cert ID ────────────
            $this->assertNotSame(
                $origCertId,
                $reissueCertId,
                "Iteration $i [$type]: reissue certificate ID ($reissueCertId) must differ from original ($origCertId)"
            );

            // ── Step 7: Assert reissue cert_number != original cert_number ───
            $reissueCert = Certificate::findById($reissueCertId);
            $this->assertNotNull(
                $reissueCert,
                "Iteration $i: reissue certificate (ID=$reissueCertId) must exist after issue()"
            );
            $reissueCertNumber = (int) $reissueCert['cert_number'];

            $this->assertNotSame(
                $origCertNumber,
                $reissueCertNumber,
                "Iteration $i [$type]: reissue cert_number ($reissueCertNumber) must differ from original ($origCertNumber)"
            );

            // ── Assert: reissue cert_number is greater (sequentially after original) ─
            $this->assertGreaterThan(
                $origCertNumber,
                $reissueCertNumber,
                "Iteration $i [$type]: reissue cert_number ($reissueCertNumber) must be greater than original ($origCertNumber)"
            );

            // ── Step 8: Assert original archive final_html is UNCHANGED ───────
            $origArchiveAfterReissue = DocumentArchive::findByCertificate($origCertId);
            $this->assertNotNull(
                $origArchiveAfterReissue,
                "Iteration $i [$type]: original archive (cert_id=$origCertId) must still exist after reissue"
            );
            $this->assertSame(
                $origHtml,
                $origArchiveAfterReissue['final_html'],
                "Iteration $i [$type]: original archive final_html must be byte-for-byte identical after reissue — it must NOT be modified"
            );

            // ── Assert: original archive certificate_id still points to original ─
            $this->assertSame(
                $origCertId,
                (int) $origArchiveAfterReissue['certificate_id'],
                "Iteration $i [$type]: original archive certificate_id must remain $origCertId after reissue"
            );

            // ── Step 9: Assert reissue archive has its own separate final_html ─
            $reissueArchive = DocumentArchive::findByCertificate($reissueCertId);
            $this->assertNotNull(
                $reissueArchive,
                "Iteration $i [$type]: reissue archive (cert_id=$reissueCertId) must exist"
            );
            $this->assertSame(
                $reissueHtml,
                $reissueArchive['final_html'],
                "Iteration $i [$type]: reissue archive final_html must match what was saved for the reissue"
            );

            // ── Assert: reissue archive final_html differs from original ──────
            $this->assertNotSame(
                $origHtml,
                $reissueArchive['final_html'],
                "Iteration $i [$type]: reissue archive final_html must differ from original archive final_html"
            );

            // ── Assert: reissue archive points to the reissue certificate ─────
            $this->assertSame(
                $reissueCertId,
                (int) $reissueArchive['certificate_id'],
                "Iteration $i [$type]: reissue archive certificate_id must be $reissueCertId, not $origCertId"
            );
        }
    }

    // ----------------------------------------------------------------
    // Edge case: multiple consecutive reissues of the same document
    //
    // Issue 1 original + 2 reissues for the same resident/type.
    // All three must have distinct IDs, distinct cert_numbers, and
    // each archive must hold only its own final_html — no cross-contamination.
    // ----------------------------------------------------------------

    /**
     * Edge case: multiple consecutive reissues each produce independent records.
     * Three issuances (original + 2 reissues) for the same resident and type
     * must each have a unique cert ID, a unique cert_number, and an independent
     * archive that holds only its own final_html.
     *
     * Validates: Requirements 12.4
     */
    public function testMultipleConsecutiveReissuesAreAllIndependent(): void
    {
        $type       = 'Clearance';
        $residentId = $this->createResident(500);

        // Issue original + 2 reissues
        $certIds = [];
        $htmls   = [];

        for ($round = 0; $round < 3; $round++) {
            $label   = $round === 0 ? 'ORIGINAL' : "REISSUE_{$round}";
            $purpose = $round === 0 ? 'Original document' : "Reissue round $round";

            $certId = $this->issueCertificate($residentId, $type, $purpose);
            $html   = $this->generateFinalHtml(500 + $round, $label);
            $this->saveArchive($certId, $html);

            $certIds[] = $certId;
            $htmls[]   = $html;
        }

        // All three cert IDs must be distinct
        $this->assertCount(
            3,
            array_unique($certIds),
            'All three certificate IDs (original + 2 reissues) must be distinct'
        );

        // Collect cert_numbers for all three
        $certNumbers = [];
        foreach ($certIds as $certId) {
            $cert = Certificate::findById($certId);
            $this->assertNotNull($cert, "Certificate ID=$certId must exist");
            $certNumbers[] = (int) $cert['cert_number'];
        }

        // All three cert_numbers must be distinct
        $this->assertCount(
            3,
            array_unique($certNumbers),
            'All three cert_numbers (original + 2 reissues) must be distinct'
        );

        // cert_numbers must be strictly increasing
        $this->assertGreaterThan($certNumbers[0], $certNumbers[1], 'Reissue 1 cert_number must exceed original');
        $this->assertGreaterThan($certNumbers[1], $certNumbers[2], 'Reissue 2 cert_number must exceed reissue 1');

        // Each archive must hold exactly its own final_html and not affect others
        foreach ($certIds as $idx => $certId) {
            $archive = DocumentArchive::findByCertificate($certId);
            $this->assertNotNull($archive, "Archive for cert_id=$certId must exist");
            $this->assertSame(
                $htmls[$idx],
                $archive['final_html'],
                "Archive for cert_id=$certId (round $idx) must contain only its own final_html"
            );
            $this->assertSame(
                $certId,
                (int) $archive['certificate_id'],
                "Archive certificate_id must equal $certId"
            );
        }

        // Cross-contamination check: no archive contains another's HTML
        for ($a = 0; $a < 3; $a++) {
            $archive = DocumentArchive::findByCertificate($certIds[$a]);
            for ($b = 0; $b < 3; $b++) {
                if ($a === $b) {
                    continue;
                }
                $this->assertNotSame(
                    $htmls[$b],
                    $archive['final_html'],
                    "Archive for round $a must NOT contain the final_html from round $b"
                );
            }
        }
    }

    // ----------------------------------------------------------------
    // Edge case: original certificate row fields are unchanged after reissue
    //
    // Verify that the original certificates DB row itself (cert_number,
    // cert_type, resident_id, purpose, issued_at) is not mutated by
    // issuing a reissue.
    // ----------------------------------------------------------------

    /**
     * Edge case: the original certificate DB row must be byte-for-byte unchanged
     * (same cert_number, cert_type, resident_id, purpose) after a reissue is created.
     *
     * Validates: Requirements 12.4
     */
    public function testOriginalCertificateRowIsUnchangedAfterReissue(): void
    {
        $type       = 'Residency';
        $residentId = $this->createResident(600);
        $purpose    = 'Row immutability check';

        // Issue and archive the original
        $origCertId = $this->issueCertificate($residentId, $type, $purpose);
        $origBefore = Certificate::findById($origCertId);
        $this->assertNotNull($origBefore, 'Original certificate must exist');
        $this->saveArchive($origCertId, $this->generateFinalHtml(600, 'ORIGINAL'));

        // Capture all fields we care about
        $snapshotCertNumber = $origBefore['cert_number'];
        $snapshotCertType   = $origBefore['cert_type'];
        $snapshotResidentId = $origBefore['resident_id'];
        $snapshotPurpose    = $origBefore['purpose'];
        $snapshotIssuedAt   = $origBefore['issued_at'];

        // Issue and archive the reissue
        $reissueCertId = $this->issueCertificate($residentId, $type, 'Reissue for row immutability check');
        $this->saveArchive($reissueCertId, $this->generateFinalHtml(601, 'REISSUE'));

        // Re-fetch the original certificate and compare field-by-field
        $origAfter = Certificate::findById($origCertId);
        $this->assertNotNull($origAfter, 'Original certificate must still exist after reissue');

        $this->assertSame(
            $snapshotCertNumber,
            $origAfter['cert_number'],
            'Original cert_number must be unchanged after reissue'
        );

        $this->assertSame(
            $snapshotCertType,
            $origAfter['cert_type'],
            'Original cert_type must be unchanged after reissue'
        );

        $this->assertSame(
            $snapshotResidentId,
            $origAfter['resident_id'],
            'Original resident_id must be unchanged after reissue'
        );

        $this->assertSame(
            $snapshotPurpose,
            $origAfter['purpose'],
            'Original purpose must be unchanged after reissue'
        );

        $this->assertSame(
            $snapshotIssuedAt,
            $origAfter['issued_at'],
            'Original issued_at timestamp must be unchanged after reissue'
        );
    }

    // ----------------------------------------------------------------
    // Edge case: different cert types are independent during reissue
    //
    // Reissuing a Clearance must not affect Residency or Indigency
    // cert_number sequences or archives.
    // ----------------------------------------------------------------

    /**
     * Edge case: reissuing a certificate of one type does not affect the
     * cert_number sequence or archives of other certificate types.
     *
     * Validates: Requirements 12.4
     */
    public function testReissuedTypeDoesNotAffectOtherTypes(): void
    {
        $residentId = $this->createResident(700);

        // Issue and archive one of each type
        $clearanceCertId  = $this->issueCertificate($residentId, 'Clearance',  'Type isolation test');
        $residencyCertId  = $this->issueCertificate($residentId, 'Residency',  'Type isolation test');
        $indigencyCertId  = $this->issueCertificate($residentId, 'Indigency',  'Type isolation test');

        $this->saveArchive($clearanceCertId,  $this->generateFinalHtml(700, 'CLEARANCE_ORIG'));
        $this->saveArchive($residencyCertId,  $this->generateFinalHtml(701, 'RESIDENCY_ORIG'));
        $this->saveArchive($indigencyCertId,  $this->generateFinalHtml(702, 'INDIGENCY_ORIG'));

        $residencyOrig = Certificate::findById($residencyCertId);
        $indigencyOrig = Certificate::findById($indigencyCertId);

        // Capture snapshot for Residency and Indigency before reissuing Clearance
        $residencyOrigNumber   = $residencyOrig['cert_number'];
        $indigencyOrigNumber   = $indigencyOrig['cert_number'];
        $residencyOrigHtml     = $this->generateFinalHtml(701, 'RESIDENCY_ORIG');
        $indigencyOrigHtml     = $this->generateFinalHtml(702, 'INDIGENCY_ORIG');

        // Reissue only the Clearance
        $clearanceReissueId = $this->issueCertificate($residentId, 'Clearance', 'Clearance reissue');
        $this->saveArchive($clearanceReissueId, $this->generateFinalHtml(710, 'CLEARANCE_REISSUE'));

        // Residency cert_number must not have changed
        $residencyAfter = Certificate::findById($residencyCertId);
        $this->assertSame(
            $residencyOrigNumber,
            $residencyAfter['cert_number'],
            'Residency cert_number must be unchanged after a Clearance reissue'
        );

        // Indigency cert_number must not have changed
        $indigencyAfter = Certificate::findById($indigencyCertId);
        $this->assertSame(
            $indigencyOrigNumber,
            $indigencyAfter['cert_number'],
            'Indigency cert_number must be unchanged after a Clearance reissue'
        );

        // Residency archive must be unchanged
        $residencyArchiveAfter = DocumentArchive::findByCertificate($residencyCertId);
        $this->assertSame(
            $residencyOrigHtml,
            $residencyArchiveAfter['final_html'],
            'Residency archive final_html must be unchanged after a Clearance reissue'
        );

        // Indigency archive must be unchanged
        $indigencyArchiveAfter = DocumentArchive::findByCertificate($indigencyCertId);
        $this->assertSame(
            $indigencyOrigHtml,
            $indigencyArchiveAfter['final_html'],
            'Indigency archive final_html must be unchanged after a Clearance reissue'
        );
    }
}
