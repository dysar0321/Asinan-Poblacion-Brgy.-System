<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 18: Backup and restore is a round-trip

/**
 * Property 18: Backup and restore is a round-trip
 *
 * For any database state, performing a backup and then a restore from that
 * backup on an empty database SHALL produce a database state that is
 * equivalent to the original (same rows in all tables).
 *
 * Testing strategy:
 *  - For each of 10 iterations (backup/restore is expensive — 10 is
 *    acceptable given the weight of the operation):
 *    1. Establish a known baseline by reading the current residents table state.
 *    2. Insert a random batch of 3–8 residents.
 *    3. Call Backup::export() — assert the returned SQL string is non-empty
 *       and contains the expected SQL keywords (CREATE TABLE, INSERT INTO).
 *    4. Record the full residents table state ("original state").
 *    5. Delete only the newly inserted residents to simulate a partial clear.
 *    6. Call Backup::restore($sqlDump) — this drops and recreates all tables,
 *       then re-populates them from the dump.
 *    7. Re-inject the test PDO via DatabaseTestHelper::overrideInstance() so
 *       subsequent model/PDO calls target the test DB.
 *    8. Query the residents table and assert the restored rows exactly match
 *       the original state captured in step 4 (same IDs, same field values).
 *    9. Clean up: restore to the pre-iteration baseline so subsequent
 *       iterations start from a known state.
 *
 * NOTE: Because Backup::restore() drops and recreates ALL tables, the admins
 * and settings tables are also restored from the dump. The test therefore
 * re-seeds admins/settings in setUpBeforeClass and verifies only the
 * residents table rows for correctness (the full round-trip guarantee).
 *
 * Validates: Requirements 8.1, 8.2
 */

require_once __DIR__ . '/../models/Backup.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property18BackupRestoreTest extends TestCase
{
    private static PDO $db;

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
    // Bootstrap
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();
        self::ensureSchema();
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Per-test: always point Database singleton at the test DB
    // ----------------------------------------------------------------

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Schema helpers
    // ----------------------------------------------------------------

    /**
     * Ensure all required tables exist in barangay_test.
     * Uses CREATE TABLE IF NOT EXISTS so it is idempotent.
     */
    private static function ensureSchema(): void
    {
        self::$db->exec('SET FOREIGN_KEY_CHECKS=0');

        self::$db->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id            INT PRIMARY KEY AUTO_INCREMENT,
                username      VARCHAR(50)  NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");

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
            CREATE TABLE IF NOT EXISTS households (
                id                INT PRIMARY KEY AUTO_INCREMENT,
                household_head_id INT NOT NULL,
                address           VARCHAR(255) NOT NULL,
                created_at        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (household_head_id) REFERENCES residents(id)
            ) ENGINE=InnoDB
        ");

        self::$db->exec("
            CREATE TABLE IF NOT EXISTS household_members (
                household_id INT NOT NULL,
                resident_id  INT NOT NULL,
                PRIMARY KEY (household_id, resident_id),
                FOREIGN KEY (household_id) REFERENCES households(id)  ON DELETE CASCADE,
                FOREIGN KEY (resident_id)  REFERENCES residents(id)   ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");

        self::$db->exec("
            CREATE TABLE IF NOT EXISTS certificates (
                id           INT PRIMARY KEY AUTO_INCREMENT,
                cert_number  INT NOT NULL,
                cert_type    ENUM('Clearance','Residency','Indigency','FirstTimeJobSeeker',
                                  'OathOfUndertaking','CertificationDeceased',
                                  'GoodMoralCharacter','LiveInPartners','LowIncome',
                                  'BusinessEndorsement') NOT NULL,
                resident_id  INT NOT NULL,
                purpose      VARCHAR(255) NOT NULL,
                extra_fields JSON         DEFAULT NULL,
                issued_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                issued_by    INT          NOT NULL,
                FOREIGN KEY (resident_id) REFERENCES residents(id),
                FOREIGN KEY (issued_by)   REFERENCES admins(id)
            ) ENGINE=InnoDB
        ");

        self::$db->exec("
            CREATE TABLE IF NOT EXISTS document_archives (
                id             INT PRIMARY KEY AUTO_INCREMENT,
                certificate_id INT NOT NULL UNIQUE,
                final_html     LONGTEXT NOT NULL,
                created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (certificate_id) REFERENCES certificates(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");

        self::$db->exec('
            CREATE TABLE IF NOT EXISTS settings (
                `key`   VARCHAR(50) PRIMARY KEY,
                `value` TEXT DEFAULT NULL
            ) ENGINE=InnoDB
        ');

        // Seed a minimal admin row (required by certificates FK) if absent
        self::$db->exec(
            "INSERT IGNORE INTO admins (username, password_hash) VALUES ('admin', '\$2y\$12\$o6bEXwTI/RaYPnOtf6/58eR9vu97POOacvtvBTJHNtbbUoWh8c8Ia')"
        );

        // Seed default settings if absent
        self::$db->exec("
            INSERT IGNORE INTO settings (`key`, `value`) VALUES
            ('barangay_name',             'Barangay Asinan Poblacion'),
            ('barangay_logo_path',        ''),
            ('captain_name',              ''),
            ('secretary_name',            ''),
            ('official_seal_path',        ''),
            ('chairman_signature_path',   ''),
            ('bagong_pilipinas_logo_path', '')
        ");

        self::$db->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    // ----------------------------------------------------------------
    // Random data helpers
    // ----------------------------------------------------------------

    private function randomChoice(array $values): mixed
    {
        return $values[random_int(0, count($values) - 1)];
    }

    private function randomBirthdate(): string
    {
        $minTs = mktime(0, 0, 0, 1, 1, 1950);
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
     * Generate one fully valid resident data array with random values.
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
            'voter_status'   => random_int(0, 1),
            'is_senior'      => random_int(0, 1),
            'is_pwd'         => random_int(0, 1),
            'is_solo_parent' => random_int(0, 1),
        ];
    }

    // ----------------------------------------------------------------
    // DB snapshot helpers
    // ----------------------------------------------------------------

    /**
     * Fetch all rows from the residents table, keyed by id.
     *
     * @return array<int, array<string, mixed>>
     */
    private function snapshotResidents(): array
    {
        $rows   = self::$db->query('SELECT * FROM residents ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['id']] = $row;
        }
        return $result;
    }

    /**
     * Delete a set of resident IDs from the test DB (no FK issues expected
     * since the test only inserts residents with no households or certificates).
     *
     * @param int[] $ids
     */
    private function deleteResidents(array $ids): void
    {
        if (empty($ids)) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        self::$db
            ->prepare("DELETE FROM residents WHERE id IN ($placeholders)")
            ->execute($ids);
    }

    /**
     * Compare two resident rows for field equality.
     * Casts TINYINT fields to string for comparison because PDO may return
     * either int or string depending on emulate_prepares setting.
     *
     * @param array<string, mixed> $expected
     * @param array<string, mixed> $actual
     * @param string               $context  Human-readable context for failure messages
     */
    private function assertResidentRowsEqual(array $expected, array $actual, string $context): void
    {
        $stringFields = ['first_name', 'middle_name', 'last_name', 'birthdate',
                         'sex', 'civil_status', 'address', 'contact_number',
                         'occupation', 'citizenship', 'photo_path'];
        $intFields    = ['id', 'voter_status', 'is_senior', 'is_pwd', 'is_solo_parent'];

        foreach ($stringFields as $field) {
            $this->assertSame(
                $expected[$field],
                $actual[$field],
                "$context: field '$field' mismatch"
            );
        }
        foreach ($intFields as $field) {
            $this->assertSame(
                (string) $expected[$field],
                (string) $actual[$field],
                "$context: field '$field' mismatch"
            );
        }
        // birthdate is already in $stringFields, but also check it normalises
        $this->assertSame(
            $expected['birthdate'],
            $actual['birthdate'],
            "$context: birthdate mismatch"
        );
    }

    // ----------------------------------------------------------------
    // Property 18 — main property test (10 iterations)
    // ----------------------------------------------------------------

    /**
     * Property 18 (10 iterations): Backup::export() followed by
     * Backup::restore() SHALL reproduce the original database state exactly.
     *
     * Each iteration:
     *  a. Inserts 3–8 random residents into barangay_test.
     *  b. Calls Backup::export() — asserts dump is non-empty and contains SQL.
     *  c. Snapshots the residents table state.
     *  d. Deletes the inserted residents (simulating a cleared state).
     *  e. Calls Backup::restore($sqlDump).
     *  f. Re-injects the test PDO (connection is still valid; tables recreated).
     *  g. Asserts the restored residents table exactly matches the snapshot.
     *  h. Cleans up by removing all iteration residents to restore baseline.
     *
     * Validates: Requirements 8.1, 8.2
     */
    public function testBackupRestoreIsRoundTrip(): void
    {
        $iterations = 10;

        for ($iteration = 1; $iteration <= $iterations; $iteration++) {

            // ── (a) Insert 3–8 random residents ──────────────────────────────
            $count      = random_int(3, 8);
            $insertedIds = [];

            for ($j = 0; $j < $count; $j++) {
                $id = Resident::create($this->generateResidentData());
                $insertedIds[] = $id;
            }

            $this->assertCount(
                $count,
                $insertedIds,
                "Iteration $iteration: Expected $count resident IDs from create()"
            );

            // ── (b) Export backup — assert dump is valid SQL ──────────────────
            $sqlDump = Backup::export();

            $this->assertIsString(
                $sqlDump,
                "Iteration $iteration: Backup::export() must return a string"
            );
            $this->assertNotEmpty(
                $sqlDump,
                "Iteration $iteration: Backup::export() must return a non-empty string"
            );

            // The dump must contain structural SQL keywords
            $this->assertStringContainsStringIgnoringCase(
                'CREATE TABLE',
                $sqlDump,
                "Iteration $iteration: SQL dump must contain 'CREATE TABLE'"
            );
            $this->assertStringContainsStringIgnoringCase(
                'INSERT INTO',
                $sqlDump,
                "Iteration $iteration: SQL dump must contain 'INSERT INTO' (residents were inserted)"
            );
            $this->assertStringContainsStringIgnoringCase(
                'DROP TABLE IF EXISTS',
                $sqlDump,
                "Iteration $iteration: SQL dump must contain 'DROP TABLE IF EXISTS'"
            );

            // The dump must reference the residents table
            $this->assertStringContainsString(
                '`residents`',
                $sqlDump,
                "Iteration $iteration: SQL dump must reference the 'residents' table"
            );

            // ── (c) Snapshot the full residents state before clearing ─────────
            $originalSnapshot = $this->snapshotResidents();

            $this->assertCount(
                $count,
                array_intersect_key(
                    $originalSnapshot,
                    array_flip($insertedIds)
                ),
                "Iteration $iteration: All $count inserted residents must be in the snapshot"
            );

            // ── (d) Delete inserted residents — simulate a cleared state ──────
            $this->deleteResidents($insertedIds);

            $afterDelete = $this->snapshotResidents();
            foreach ($insertedIds as $id) {
                $this->assertArrayNotHasKey(
                    $id,
                    $afterDelete,
                    "Iteration $iteration: Resident ID=$id should be gone after deletion"
                );
            }

            // ── (e) Restore from backup ───────────────────────────────────────
            // Backup::restore() drops and recreates all tables, then re-inserts
            // all data. The existing PDO connection remains valid for the same DB.
            Backup::restore($sqlDump);

            // ── (f) Re-inject test PDO after restore ──────────────────────────
            // After restore, the Database singleton still holds the same PDO
            // connection (same DB, tables just recreated). We re-inject to be
            // safe and ensure model calls use the test DB.
            DatabaseTestHelper::overrideInstance(self::$db);

            // ── (g) Assert restored residents match the original snapshot ──────
            $restoredSnapshot = $this->snapshotResidents();

            // Same number of total rows
            $this->assertCount(
                count($originalSnapshot),
                $restoredSnapshot,
                "Iteration $iteration: Restored residents count must equal original snapshot count"
            );

            // Each originally inserted resident must be back with identical data
            foreach ($insertedIds as $id) {
                $this->assertArrayHasKey(
                    $id,
                    $restoredSnapshot,
                    "Iteration $iteration: Resident ID=$id must be present after restore"
                );

                $this->assertResidentRowsEqual(
                    $originalSnapshot[$id],
                    $restoredSnapshot[$id],
                    "Iteration $iteration / Resident ID=$id"
                );
            }

            // No extra IDs appeared that were not in the original snapshot
            foreach ($restoredSnapshot as $id => $row) {
                $this->assertArrayHasKey(
                    $id,
                    $originalSnapshot,
                    "Iteration $iteration: Unexpected resident ID=$id appeared after restore"
                );
            }

            // ── (h) Clean up: delete iteration residents for next iteration ────
            // After restore they are back, so we delete them to return to baseline.
            $this->deleteResidents($insertedIds);
        }
    }

    // ----------------------------------------------------------------
    // Edge case: dump string is non-empty and contains expected SQL
    //            even when the residents table is empty
    // ----------------------------------------------------------------

    /**
     * Edge case: Backup::export() on an empty residents table must still
     * return a valid SQL string with CREATE TABLE statements (schema is
     * always dumped regardless of data).
     *
     * Validates: Requirements 8.1
     */
    public function testExportContainsSchemaSqlWhenResidentsTableIsEmpty(): void
    {
        // Take a snapshot so we can restore the table contents afterwards
        $existingRows = self::$db->query('SELECT * FROM residents ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

        // Delete all residents temporarily (disable FK checks — no households/certs expected)
        self::$db->exec('SET FOREIGN_KEY_CHECKS=0');
        self::$db->exec('DELETE FROM residents');
        self::$db->exec('SET FOREIGN_KEY_CHECKS=1');

        try {
            $sqlDump = Backup::export();

            $this->assertNotEmpty(
                $sqlDump,
                'Backup::export() must return a non-empty string even with no residents'
            );
            $this->assertStringContainsStringIgnoringCase(
                'CREATE TABLE',
                $sqlDump,
                "Dump must contain 'CREATE TABLE' even when residents table is empty"
            );
            $this->assertStringContainsStringIgnoringCase(
                'DROP TABLE IF EXISTS',
                $sqlDump,
                "Dump must contain 'DROP TABLE IF EXISTS' even when residents table is empty"
            );
            $this->assertStringContainsString(
                '`residents`',
                $sqlDump,
                "Dump must reference the 'residents' table even when it is empty"
            );
        } finally {
            // Restore original rows
            if (!empty($existingRows)) {
                foreach ($existingRows as $row) {
                    Resident::create([
                        'first_name'     => $row['first_name'],
                        'middle_name'    => $row['middle_name'],
                        'last_name'      => $row['last_name'],
                        'birthdate'      => $row['birthdate'],
                        'sex'            => $row['sex'],
                        'civil_status'   => $row['civil_status'],
                        'address'        => $row['address'],
                        'contact_number' => $row['contact_number'],
                        'occupation'     => $row['occupation'],
                        'citizenship'    => $row['citizenship'],
                        'voter_status'   => $row['voter_status'],
                        'is_senior'      => $row['is_senior'],
                        'is_pwd'         => $row['is_pwd'],
                        'is_solo_parent' => $row['is_solo_parent'],
                        'photo_path'     => $row['photo_path'],
                    ]);
                }
            }
            DatabaseTestHelper::overrideInstance(self::$db);
        }
    }

    // ----------------------------------------------------------------
    // Edge case: restore is idempotent — applying the same dump twice
    //            produces the same final state
    // ----------------------------------------------------------------

    /**
     * Edge case: calling Backup::restore($dump) twice with the same dump
     * must leave the DB in the same state as calling it once.
     *
     * Validates: Requirements 8.2
     */
    public function testRestoreIsIdempotent(): void
    {
        // Insert a known resident
        $data = [
            'first_name'     => 'IdempotentTest',
            'middle_name'    => null,
            'last_name'      => 'Resident',
            'birthdate'      => '1985-07-20',
            'sex'            => 'Male',
            'civil_status'   => 'Single',
            'address'        => '1 Idempotent St., Brgy. Test, Test City',
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => 'Filipino',
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        $id      = Resident::create($data);
        $sqlDump = Backup::export();
        $snapshotAfterFirstExport = $this->snapshotResidents();

        // First restore
        Backup::restore($sqlDump);
        DatabaseTestHelper::overrideInstance(self::$db);
        $afterFirstRestore = $this->snapshotResidents();

        // Second restore (idempotent)
        Backup::restore($sqlDump);
        DatabaseTestHelper::overrideInstance(self::$db);
        $afterSecondRestore = $this->snapshotResidents();

        // Both restores must produce the same resident row count
        $this->assertCount(
            count($snapshotAfterFirstExport),
            $afterFirstRestore,
            'After first restore: row count must match original snapshot'
        );
        $this->assertCount(
            count($snapshotAfterFirstExport),
            $afterSecondRestore,
            'After second restore: row count must match original snapshot (idempotent)'
        );

        // The test resident must be present after both restores
        $this->assertArrayHasKey(
            $id,
            $afterFirstRestore,
            "Resident ID=$id must be present after first restore"
        );
        $this->assertArrayHasKey(
            $id,
            $afterSecondRestore,
            "Resident ID=$id must be present after second restore (idempotent)"
        );

        // Clean up: delete the test resident (tables restored, so it is back)
        $this->deleteResidents([$id]);
    }
}
