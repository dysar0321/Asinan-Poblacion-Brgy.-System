<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 14: Document archive preserves final content

/**
 * Property 14: Document archive preserves final content
 *
 * For any finalized document, the `final_html` stored in `document_archives`
 * SHALL exactly match the HTML that was submitted by the editor at finalization
 * time, and SHALL be retrievable and renderable for that certificate record.
 *
 * Validates: Requirements 12.1, 12.3
 */

require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/../models/Certificate.php';
require_once __DIR__ . '/../models/DocumentArchive.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property14DocumentArchiveTest extends TestCase
{
    private static PDO $db;

    /** IDs of all document_archives created during this run. */
    private static array $createdArchiveIds = [];

    /** IDs of all certificates created during this run. */
    private static array $createdCertIds = [];

    /** IDs of all residents created during this run. */
    private static array $createdResidentIds = [];

    /** Admin ID used for all FK constraints on issued_by. */
    private static int $adminId;

    /** Resident used as certificate subject. */
    private static int $residentId;

    // ----------------------------------------------------------------
    // Bootstrap: test-DB connection + ensure tables + seed admin/resident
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

        // Upsert a deterministic test admin
        $stmt = self::$db->prepare(
            "INSERT INTO admins (username, password_hash)
             VALUES ('prop14_admin', 'not_a_real_hash')
             ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)"
        );
        $stmt->execute();
        self::$adminId = (int) self::$db->lastInsertId();

        // Create a single resident for all certificate issuances
        self::$residentId = Resident::create([
            'first_name'   => 'Prop14',
            'last_name'    => 'ArchiveResident',
            'birthdate'    => '1985-06-15',
            'sex'          => 'Female',
            'civil_status' => 'Married',
            'address'      => '14 Archive St., Brgy. Test, Test City',
        ]);
        self::$createdResidentIds[] = self::$residentId;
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
    // Helper: generate a random HTML string simulating an edited document.
    //
    // Produces structurally valid HTML with a mix of paragraphs, spans,
    // bold/italic elements, and inline styles — representative of what
    // Quill.js outputs after an administrator edits a certificate.
    // ----------------------------------------------------------------

    private function generateRandomHtml(int $seed): string
    {
        $names      = ['Juan dela Cruz', 'Maria Santos', 'Pedro Reyes', 'Ana Gonzalez', 'Rizal Bonifacio'];
        $purposes   = ['Employment', 'Business Permit', 'School Requirement', 'Travel', 'Bank Loan'];
        $barangays  = ['Brgy. Asinan Poblacion', 'Brgy. San Jose', 'Brgy. Salawag', 'Brgy. Paliparan'];
        $captains   = ['Hon. Roberto Cruz', 'Hon. Luisa Reyes', 'Hon. Manuel Santos'];

        $name      = $names[$seed % count($names)];
        $purpose   = $purposes[$seed % count($purposes)];
        $barangay  = $barangays[$seed % count($barangays)];
        $captain   = $captains[$seed % count($captains)];
        $certNum   = 1000 + $seed;
        $date      = date('F d, Y', mktime(0, 0, 0, ($seed % 12) + 1, ($seed % 28) + 1, 2024));

        // Random inline style variation to ensure uniqueness across iterations
        $fontSize  = 11 + ($seed % 5);
        $marginPx  = 10 + ($seed % 20);

        return <<<HTML
<div style="font-family: Arial, sans-serif; font-size: {$fontSize}pt; margin: {$marginPx}px;">
  <p style="text-align: center;"><strong>REPUBLIC OF THE PHILIPPINES</strong></p>
  <p style="text-align: center;"><strong>CITY OF DASMARINAS, CAVITE</strong></p>
  <p style="text-align: center;"><strong>{$barangay}</strong></p>
  <br>
  <p style="text-align: center;"><strong>BARANGAY CLEARANCE</strong></p>
  <p style="text-align: center;">No. {$certNum}</p>
  <br>
  <p>TO WHOM IT MAY CONCERN:</p>
  <br>
  <p>
    This is to certify that <strong>{$name}</strong>, of legal age, Filipino citizen,
    and a bonafide resident of this barangay, is personally known to this office and
    is of good moral character and reputation.
  </p>
  <br>
  <p>
    This certification is issued upon the request of the above-named individual for
    <em>{$purpose}</em> purposes.
  </p>
  <br>
  <p>Issued this <strong>{$date}</strong>.</p>
  <br>
  <p>Certified by:</p>
  <br>
  <p><strong>{$captain}</strong></p>
  <p><em>Punong Barangay</em></p>
</div>
HTML;
    }

    // ----------------------------------------------------------------
    // Helper: issue a certificate and return its ID, tracking it for cleanup.
    // ----------------------------------------------------------------

    private function issueCertificate(string $type, string $purpose): int
    {
        $id = Certificate::issue(
            self::$residentId,
            $type,
            $purpose,
            [],
            self::$adminId
        );
        self::$createdCertIds[] = $id;
        return $id;
    }

    // ----------------------------------------------------------------
    // Helper: save an archive and track its ID for cleanup.
    // ----------------------------------------------------------------

    private function saveArchive(int $certId, string $finalHtml): void
    {
        DocumentArchive::save($certId, $finalHtml);

        // Retrieve the archive ID so we can clean it up in teardown
        $row = DocumentArchive::findByCertificate($certId);
        if ($row && isset($row['id'])) {
            self::$createdArchiveIds[] = (int) $row['id'];
        }
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    //
    // Each iteration:
    //   1. Generate a random HTML string (simulating the editor's final output).
    //   2. Issue a fresh certificate to get a valid certificate_id.
    //   3. Save the HTML via DocumentArchive::save($certId, $finalHtml).
    //   4. Retrieve the archive via DocumentArchive::findByCertificate($certId).
    //   5. Assert: retrieved final_html === submitted final_html (exact byte match).
    //   6. Assert: the archive row links back to the correct certificate_id.
    //   7. Assert: the archive row has a non-empty created_at timestamp.
    // ----------------------------------------------------------------

    /**
     * Property 14 (100 iterations): For any finalized document, the final_html
     * stored in document_archives SHALL exactly match the HTML submitted by the
     * editor at finalization time, and SHALL be retrievable by certificate ID.
     *
     * Validates: Requirements 12.1, 12.3
     */
    public function testDocumentArchivePreservesFinalContent(): void
    {
        $certTypes  = ['Clearance', 'Residency', 'Indigency'];
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            // ── Arrange: pick a cert type and generate a unique HTML payload ──
            $type      = $certTypes[$i % count($certTypes)];
            $finalHtml = $this->generateRandomHtml($i);
            $purpose   = 'Property14 test purpose ' . $i;

            // ── Act: issue certificate, then archive the document ─────────────
            $certId = $this->issueCertificate($type, $purpose);
            $this->saveArchive($certId, $finalHtml);

            // ── Act: retrieve the archived document ───────────────────────────
            $archive = DocumentArchive::findByCertificate($certId);

            // ── Assert: archive record exists ─────────────────────────────────
            $this->assertNotNull(
                $archive,
                "Iteration $i [$type]: DocumentArchive::findByCertificate($certId) returned null — record not saved"
            );

            // ── Assert: final_html is an exact byte-for-byte match ────────────
            $this->assertSame(
                $finalHtml,
                $archive['final_html'],
                "Iteration $i [$type]: retrieved final_html does not exactly match the submitted HTML"
            );

            // ── Assert: certificate_id links back to the issued certificate ───
            $this->assertSame(
                $certId,
                (int) $archive['certificate_id'],
                "Iteration $i [$type]: archive certificate_id ({$archive['certificate_id']}) "
                . "does not match the issued certificate ID ($certId)"
            );

            // ── Assert: created_at timestamp is present and non-empty ─────────
            $this->assertNotEmpty(
                $archive['created_at'],
                "Iteration $i [$type]: archive created_at must be a non-empty timestamp"
            );

            // ── Assert: final_html is not empty ───────────────────────────────
            $this->assertNotEmpty(
                $archive['final_html'],
                "Iteration $i [$type]: archived final_html must not be empty"
            );
        }
    }

    // ----------------------------------------------------------------
    // Edge case: saving archive for the same certificate twice updates
    // the record (ON DUPLICATE KEY UPDATE) — final retrieval returns
    // the LATEST submitted HTML, not the first.
    // ----------------------------------------------------------------

    /**
     * Edge case: when DocumentArchive::save() is called twice for the same
     * certificate (e.g. re-finalization), the stored final_html SHALL reflect
     * the most recent submission.
     *
     * Validates: Requirements 12.1
     */
    public function testArchiveUpdateOverwritesPreviousContent(): void
    {
        $certId    = $this->issueCertificate('Clearance', 'Overwrite test');
        $firstHtml = $this->generateRandomHtml(200);
        $secondHtml = $this->generateRandomHtml(201);

        // Save first version
        DocumentArchive::save($certId, $firstHtml);

        // Track for cleanup
        $row = DocumentArchive::findByCertificate($certId);
        if ($row && isset($row['id'])) {
            self::$createdArchiveIds[] = (int) $row['id'];
        }

        // Overwrite with second version
        DocumentArchive::save($certId, $secondHtml);

        $archive = DocumentArchive::findByCertificate($certId);

        $this->assertNotNull($archive, 'Archive record must exist after second save');

        $this->assertSame(
            $secondHtml,
            $archive['final_html'],
            'After two saves for the same certificate, final_html must equal the most recent submission'
        );

        $this->assertNotSame(
            $firstHtml,
            $archive['final_html'],
            'After overwrite, final_html must NOT equal the first (now stale) submission'
        );
    }

    // ----------------------------------------------------------------
    // Edge case: findByResident returns all archives for the resident,
    // including the certificate metadata, and covers every archived cert.
    // ----------------------------------------------------------------

    /**
     * Edge case: DocumentArchive::findByResident() SHALL return exactly the
     * set of archived documents linked to that resident, with their certificate
     * metadata (type, number, purpose, issuer).
     *
     * Validates: Requirements 12.1, 12.3
     */
    public function testFindByResidentReturnsAllArchivesForResident(): void
    {
        $types   = ['Clearance', 'Residency', 'Indigency'];
        $issuedIds = [];

        // Issue and archive 3 certificates for the shared resident
        foreach ($types as $idx => $type) {
            $certId = $this->issueCertificate($type, "findByResident test $idx");
            $html   = $this->generateRandomHtml(300 + $idx);
            DocumentArchive::save($certId, $html);

            $row = DocumentArchive::findByCertificate($certId);
            if ($row && isset($row['id'])) {
                self::$createdArchiveIds[] = (int) $row['id'];
            }

            $issuedIds[] = $certId;
        }

        // Retrieve all archives for this resident
        $archives = DocumentArchive::findByResident(self::$residentId);

        // There may be more archives from the property test above; confirm our
        // three are all present by checking certificate_id membership.
        $archivedCertIds = array_column($archives, 'certificate_id');
        $archivedCertIds = array_map('intval', $archivedCertIds);

        foreach ($issuedIds as $certId) {
            $this->assertContains(
                $certId,
                $archivedCertIds,
                "findByResident must include archive for certificate_id=$certId"
            );
        }

        // Each archive row must carry the expected metadata columns
        foreach ($archives as $row) {
            $this->assertArrayHasKey('certificate_id', $row, 'Each row must have certificate_id');
            $this->assertArrayHasKey('cert_type',      $row, 'Each row must have cert_type');
            $this->assertArrayHasKey('cert_number',    $row, 'Each row must have cert_number');
            $this->assertArrayHasKey('purpose',        $row, 'Each row must have purpose');
            $this->assertArrayHasKey('issued_by_name', $row, 'Each row must have issued_by_name');
        }
    }

    // ----------------------------------------------------------------
    // Edge case: large HTML payload (simulating a full certificate page)
    // is stored and retrieved without truncation.
    // ----------------------------------------------------------------

    /**
     * Edge case: a large HTML payload (> 64 KB) must be stored in the
     * LONGTEXT column without truncation and retrieved identically.
     *
     * Validates: Requirements 12.1, 12.3
     */
    public function testLargeHtmlPayloadIsStoredWithoutTruncation(): void
    {
        // Build a payload well above the TEXT limit (65 535 bytes)
        // LONGTEXT supports up to 4 GB — verify at least 100 KB round-trips.
        $baseBlock = str_repeat(
            '<p>Barangay Clearance content line — ' . str_repeat('x', 80) . '</p>' . "\n",
            50   // ~6 000 chars per 50-line block
        );
        $largeHtml = str_repeat($baseBlock, 20); // ~120 000 chars

        $certId = $this->issueCertificate('Clearance', 'Large payload test');
        DocumentArchive::save($certId, $largeHtml);

        $row = DocumentArchive::findByCertificate($certId);
        if ($row && isset($row['id'])) {
            self::$createdArchiveIds[] = (int) $row['id'];
        }

        $this->assertNotNull($row, 'Archive record must exist for large payload');

        $this->assertSame(
            strlen($largeHtml),
            strlen($row['final_html']),
            'Retrieved final_html length must equal stored length — no truncation allowed'
        );

        $this->assertSame(
            $largeHtml,
            $row['final_html'],
            'Retrieved final_html must be byte-for-byte identical to the large submitted payload'
        );
    }

    // ----------------------------------------------------------------
    // Edge case: HTML with special characters (angle brackets, quotes,
    // unicode) is stored and retrieved without corruption.
    // ----------------------------------------------------------------

    /**
     * Edge case: HTML containing special characters and Unicode text
     * (as would appear in real barangay certificates) must survive the
     * DB round-trip without character corruption or escaping.
     *
     * Validates: Requirements 12.1, 12.3
     */
    public function testHtmlWithSpecialCharactersRoundTrips(): void
    {
        $specialHtml = <<<HTML
<div class="cert">
  <p>Resident: <strong>María José Ñoño-García</strong></p>
  <p>Address: Brgy. &amp; Purok 3, "Zone 4" &lt;Dasmarinas&gt;</p>
  <p>Certificate No: 2024-001 &copy; Barangay Office</p>
  <p>Note: Ito ay isang opisyal na dokumento ng barangay. Huwag itong baguhin.</p>
  <p>Unicode test: &#x2603; &#x1F4DC; 日本語 Ελληνικά العربية</p>
  <p style="color: #333; font-size: 12pt;">Signed this <em>15th day of June</em>, 2024.</p>
</div>
HTML;

        $certId = $this->issueCertificate('Residency', 'Special chars test');
        DocumentArchive::save($certId, $specialHtml);

        $row = DocumentArchive::findByCertificate($certId);
        if ($row && isset($row['id'])) {
            self::$createdArchiveIds[] = (int) $row['id'];
        }

        $this->assertNotNull($row, 'Archive record must exist for special-character HTML');

        $this->assertSame(
            $specialHtml,
            $row['final_html'],
            'HTML with special characters and Unicode must round-trip without corruption'
        );
    }
}
