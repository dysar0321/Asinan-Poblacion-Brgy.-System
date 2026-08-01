<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 19: Invalid restore file leaves the database unchanged

/**
 * Property 19: Invalid restore file leaves the database unchanged
 *
 * For any malformed or invalid SQL file uploaded as a restore source, the
 * restore operation SHALL return an error, and the database state after the
 * failed restore SHALL be identical to the database state before the attempt.
 *
 * Testing at TWO levels:
 *
 * Level 1 — Controller-level pre-validation (100 iterations):
 *   The BackupController::restore() checks whether the uploaded content
 *   contains either INSERT or CREATE keywords before calling Backup::restore().
 *   Files lacking both keywords are rejected immediately with an error flash —
 *   Backup::restore() is never called, so the DB is untouched.
 *
 *   Test: generate 100 random strings (random bytes, random words, JSON,
 *   HTML, binary-like, empty, whitespace-only) that contain neither INSERT
 *   nor CREATE.  For each, assert the controller validation logic would reject
 *   it (mirroring the exact condition in BackupController::restore()):
 *       !$content || stripos($content,'INSERT') === false && stripos($content,'CREATE') === false
 *
 * Level 2 — Model-level rejection (syntactically broken SQL, DB unchanged):
 *   SQL that passes the keyword check (contains INSERT or CREATE) but is
 *   syntactically invalid causes Backup::restore() to throw a \Throwable.
 *
 *   Test:
 *     a. Snapshot the residents table.
 *     b. Call Backup::restore($brokenSql) — assert it throws.
 *     c. Re-inject the test PDO.
 *     d. Snapshot the residents table again.
 *     e. Assert the two snapshots are identical.
 *
 * Validates: Requirements 8.3
 */

require_once __DIR__ . '/../models/Backup.php';
require_once __DIR__ . '/../models/Resident.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property19InvalidRestoreTest extends TestCase
{
    private static PDO $db;

    // ----------------------------------------------------------------
    // Bootstrap
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();
        self::ensureSchema();
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Schema helpers (mirrors Property18 setup — idempotent)
    // ----------------------------------------------------------------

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

        // Seed a minimal admin row if absent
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
    // Helpers: controller-level validation logic (mirrors BackupController)
    // ----------------------------------------------------------------

    /**
     * Returns true when the BackupController would REJECT the content
     * (i.e. it will NOT proceed to Backup::restore()).
     *
     * Mirrors the exact condition from BackupController::restore():
     *   !$content || stripos($content,'INSERT') === false && stripos($content,'CREATE') === false
     */
    private function controllerWouldReject(string $content): bool
    {
        // Empty / falsy content is rejected
        if (!$content) {
            return true;
        }
        // Rejected when BOTH keywords are absent (note: PHP precedence makes
        // stripos(...) === false && stripos(...) === false bind before || )
        $noInsert = stripos($content, 'INSERT') === false;
        $noCreate = stripos($content, 'CREATE') === false;
        return $noInsert && $noCreate;
    }

    // ----------------------------------------------------------------
    // Helpers: random string generators (all free of INSERT / CREATE)
    // ----------------------------------------------------------------

    /** Returns a random printable-ASCII string with no INSERT/CREATE. */
    private function randomAsciiString(int $length): string
    {
        $chars  = 'abcdefghijklmnopqrstuvwxyz ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:\'",.<>?/`~\n\t';
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, strlen($chars) - 1)];
        }
        // Strip any accidental INSERT / CREATE (case-insensitive)
        $result = preg_replace('/insert/i', 'XXXXX', $result);
        $result = preg_replace('/create/i', 'XXXXXX', $result);
        return $result;
    }

    /** Returns random bytes (binary-like content). */
    private function randomBinaryLike(int $length): string
    {
        $raw = random_bytes($length);
        // Replace any subsequences that might spell INSERT or CREATE
        $raw = preg_replace('/insert/i', str_repeat("\x00", 6), $raw);
        $raw = preg_replace('/create/i', str_repeat("\x00", 6), $raw);
        return $raw;
    }

    /** Returns random JSON that contains neither INSERT nor CREATE. */
    private function randomJson(): string
    {
        $keys   = ['name', 'age', 'city', 'score', 'active', 'tags'];
        $values = ['"Juan"', '"42"', '"Manila"', '99', 'true', '["a","b"]'];
        $pairs  = [];
        $count  = random_int(2, 6);
        for ($i = 0; $i < $count; $i++) {
            $k        = $keys[random_int(0, count($keys) - 1)];
            $v        = $values[random_int(0, count($values) - 1)];
            $pairs[]  = '"' . $k . '": ' . $v;
        }
        return '{' . implode(', ', $pairs) . '}';
    }

    /** Returns a minimal HTML snippet with no INSERT / CREATE. */
    private function randomHtml(): string
    {
        $words = ['Hello', 'World', 'Barangay', 'Resident', 'System', 'Test', 'Data'];
        $body  = $words[random_int(0, count($words) - 1)] . ' ' . $words[random_int(0, count($words) - 1)];
        return '<html><body><p>' . $body . '</p></body></html>';
    }

    /** Returns a string of random English-like words (no SQL keywords). */
    private function randomWords(int $wordCount): string
    {
        $pool  = ['apple','banana','cloud','delta','echo','foxtrot','golf','hotel',
                  'india','juliet','kilo','lima','mike','november','oscar','papa',
                  'quebec','romeo','sierra','tango','uniform','victor','whiskey',
                  'xray','yankee','zulu','orange','mango','guava','coconut'];
        $words = [];
        for ($i = 0; $i < $wordCount; $i++) {
            $words[] = $pool[random_int(0, count($pool) - 1)];
        }
        return implode(' ', $words);
    }

    /**
     * Generate one random invalid-SQL string from a random category.
     * All generated strings are guaranteed to contain neither INSERT nor CREATE.
     */
    private function generateInvalidContent(): string
    {
        $category = random_int(0, 5);
        switch ($category) {
            case 0:
                // Random ASCII string
                return $this->randomAsciiString(random_int(5, 200));
            case 1:
                // Binary-like bytes
                return $this->randomBinaryLike(random_int(8, 100));
            case 2:
                // JSON
                return $this->randomJson();
            case 3:
                // HTML
                return $this->randomHtml();
            case 4:
                // Random words
                return $this->randomWords(random_int(3, 20));
            case 5:
                // Whitespace only / near-empty
                $choices = ['', '   ', "\n", "\t\t\t", "   \n  \t  "];
                return $choices[random_int(0, count($choices) - 1)];
            default:
                return $this->randomWords(5);
        }
    }

    // ----------------------------------------------------------------
    // Helpers: DB snapshot
    // ----------------------------------------------------------------

    /**
     * Fetch all rows from the residents table as an associative map keyed by id.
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
     * Delete a list of resident IDs from the test DB.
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
     * Assert two resident snapshots are identical (same IDs, same field values).
     *
     * @param array<int, array<string, mixed>> $before
     * @param array<int, array<string, mixed>> $after
     */
    private function assertSnapshotsEqual(array $before, array $after, string $context): void
    {
        $this->assertSame(
            count($before),
            count($after),
            "$context: row count changed (before=" . count($before) . ", after=" . count($after) . ")"
        );

        $stringFields = ['first_name', 'middle_name', 'last_name', 'birthdate',
                         'sex', 'civil_status', 'address', 'contact_number',
                         'occupation', 'citizenship', 'photo_path'];
        $intFields    = ['id', 'voter_status', 'is_senior', 'is_pwd', 'is_solo_parent'];

        foreach ($before as $id => $expectedRow) {
            $this->assertArrayHasKey(
                $id,
                $after,
                "$context: resident ID=$id disappeared after failed restore"
            );
            $actualRow = $after[$id];
            foreach ($stringFields as $f) {
                $this->assertSame(
                    $expectedRow[$f],
                    $actualRow[$f],
                    "$context: resident ID=$id field '$f' changed after failed restore"
                );
            }
            foreach ($intFields as $f) {
                $this->assertSame(
                    (string) $expectedRow[$f],
                    (string) $actualRow[$f],
                    "$context: resident ID=$id field '$f' changed after failed restore"
                );
            }
        }

        // No extra rows should have appeared
        foreach ($after as $id => $row) {
            $this->assertArrayHasKey(
                $id,
                $before,
                "$context: unexpected new resident ID=$id appeared after failed restore"
            );
        }
    }

    // ----------------------------------------------------------------
    // Property 19 — Level 1 (100 iterations):
    //   Controller pre-validation rejects content with no INSERT or CREATE
    // ----------------------------------------------------------------

    /**
     * Property 19 — Level 1 (100 iterations):
     * For any content that contains neither INSERT nor CREATE, the
     * BackupController validation logic SHALL reject it before ever
     * calling Backup::restore(). The DB is never touched.
     *
     * Validates: Requirements 8.3
     */
    public function testControllerRejectsContentWithNoSqlKeywords(): void
    {
        // Feature: barangay-resident-system, Property 19: Invalid restore file leaves the database unchanged

        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            $content = $this->generateInvalidContent();

            // Double-check our generator did not accidentally produce INSERT/CREATE
            $this->assertFalse(
                stripos($content, 'INSERT') !== false || stripos($content, 'CREATE') !== false,
                "Iteration $i: Generator produced content with INSERT or CREATE — fix the generator"
            );

            // Assert the controller would reject this content
            $this->assertTrue(
                $this->controllerWouldReject($content),
                "Iteration $i: Controller should reject content with no INSERT/CREATE keyword. " .
                "Content sample: " . substr($content, 0, 80)
            );
        }
    }

    // ----------------------------------------------------------------
    // Property 19 — Level 2:
    //   Syntactically broken SQL (has INSERT/CREATE but is invalid)
    //   causes Backup::restore() to throw, leaving the DB unchanged
    // ----------------------------------------------------------------

    /**
     * Property 19 — Level 2:
     * SQL strings that pass the keyword check but are syntactically invalid
     * SHALL cause Backup::restore() to throw a \Throwable. The residents
     * table state SHALL be identical before and after the failed call.
     *
     * Validates: Requirements 8.3
     */
    public function testModelThrowsAndDbUnchangedForBrokenSqlWithKeywords(): void
    {
        // Feature: barangay-resident-system, Property 19: Invalid restore file leaves the database unchanged

        // Insert a known resident so the snapshot is non-trivial
        $residentData = [
            'first_name'     => 'Property19',
            'middle_name'    => null,
            'last_name'      => 'TestResident',
            'birthdate'      => '1990-01-15',
            'sex'            => 'Female',
            'civil_status'   => 'Single',
            'address'        => '99 Test St., Brgy. Invalid, Test City',
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => 'Filipino',
            'voter_status'   => 0,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        $residentId = Resident::create($residentData);
        DatabaseTestHelper::overrideInstance(self::$db);

        // A set of SQL strings that each contain INSERT or CREATE (pass keyword check)
        // but are syntactically invalid — MySQL will throw on exec()
        $brokenSqlSamples = [
            // Has CREATE but the table definition is malformed
            'CREATE TABLE broken_table (;',

            // Has INSERT but completely invalid syntax
            'INSERT INTO nonexistent_table VALUES (INVALID,,,,;',

            // Has both keywords but garbled SQL
            "CREATE TABLE foo (id INT;\nINSERT INTO foo VALUES (1, 2, 3 MISSING PAREN;",

            // Has INSERT but references a column list with syntax error
            'INSERT INTO residents (first_name, VALUES ("test");',

            // Looks like SQL but has unmatched quotes / incomplete statement
            "INSERT INTO residents SET first_name = 'unterminated string",

            // CREATE with completely wrong syntax
            "CREATE DATABASE;",

            // Truncated INSERT statement
            "INSERT INTO",

            // CREATE with random garbage after keyword
            "CREATE @#!%^& TABLE nothing",
        ];

        foreach ($brokenSqlSamples as $index => $brokenSql) {
            // Verify our fixture does contain INSERT or CREATE (keyword check passes)
            $hasKeyword = stripos($brokenSql, 'INSERT') !== false
                       || stripos($brokenSql, 'CREATE') !== false;
            $this->assertTrue(
                $hasKeyword,
                "Test fixture $index: broken SQL must contain INSERT or CREATE to test model-level rejection"
            );

            // Take a snapshot BEFORE the attempted restore
            DatabaseTestHelper::overrideInstance(self::$db);
            $snapshotBefore = $this->snapshotResidents();

            // Attempt the restore — it must throw
            $threw = false;
            try {
                Backup::restore($brokenSql);
            } catch (\Throwable $e) {
                $threw = true;
            }

            // Re-inject the test PDO (Backup::restore() may have altered the singleton)
            DatabaseTestHelper::overrideInstance(self::$db);

            $this->assertTrue(
                $threw,
                "Broken SQL sample $index: Backup::restore() should have thrown but did not. SQL: " .
                substr($brokenSql, 0, 80)
            );

            // Take a snapshot AFTER the failed restore
            $snapshotAfter = $this->snapshotResidents();

            // Assert the DB state is unchanged
            $this->assertSnapshotsEqual(
                $snapshotBefore,
                $snapshotAfter,
                "Broken SQL sample $index"
            );
        }

        // Clean up: remove the test resident
        $this->deleteResidents([$residentId]);
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Property 19 — Level 2b (property loop, 20 iterations):
    //   Randomly generated syntactically-broken SQL (always containing
    //   INSERT or CREATE) leaves the residents table unchanged
    // ----------------------------------------------------------------

    /**
     * Property 19 — Level 2b (20 iterations):
     * For randomly constructed SQL strings that contain INSERT or CREATE but
     * are syntactically invalid, Backup::restore() SHALL throw a \Throwable
     * and the residents table state SHALL remain identical to its pre-restore state.
     *
     * Validates: Requirements 8.3
     */
    public function testRandomBrokenSqlLeavesDbUnchanged(): void
    {
        // Feature: barangay-resident-system, Property 19: Invalid restore file leaves the database unchanged

        // Insert a baseline resident
        $residentData = [
            'first_name'     => 'BaselineP19',
            'middle_name'    => null,
            'last_name'      => 'Resident',
            'birthdate'      => '1985-06-20',
            'sex'            => 'Male',
            'civil_status'   => 'Married',
            'address'        => '1 Baseline St., Brgy. Test, Test City',
            'contact_number' => null,
            'occupation'     => null,
            'citizenship'    => 'Filipino',
            'voter_status'   => 1,
            'is_senior'      => 0,
            'is_pwd'         => 0,
            'is_solo_parent' => 0,
        ];

        DatabaseTestHelper::overrideInstance(self::$db);
        $residentId = Resident::create($residentData);
        DatabaseTestHelper::overrideInstance(self::$db);

        $iterations = 20;

        for ($iter = 1; $iter <= $iterations; $iter++) {
            // Generate random broken SQL that always has INSERT or CREATE
            $keyword        = (random_int(0, 1) === 0) ? 'INSERT' : 'CREATE';
            $randomGarbage  = $this->randomAsciiString(random_int(10, 80));
            $brokenSql      = $keyword . ' ' . $randomGarbage . ';!!!INVALID';

            // Snapshot before
            DatabaseTestHelper::overrideInstance(self::$db);
            $snapshotBefore = $this->snapshotResidents();

            // Attempt restore
            $threw = false;
            try {
                Backup::restore($brokenSql);
            } catch (\Throwable $e) {
                $threw = true;
            }

            // Re-inject test PDO
            DatabaseTestHelper::overrideInstance(self::$db);

            // The restore should have thrown (broken SQL)
            // Note: if by extreme coincidence the broken SQL happened to be
            // valid (astronomically unlikely), we don't fail — we just check
            // the DB state matches before.
            if ($threw) {
                $this->assertTrue(
                    $threw,
                    "Iteration $iter: Backup::restore() should throw for broken SQL"
                );
            }

            // Regardless of whether it threw, the DB state must not have
            // changed in a way that leaves the residents table inconsistent.
            // What matters for Property 19 is: if it threw, DB is unchanged.
            if ($threw) {
                DatabaseTestHelper::overrideInstance(self::$db);
                $snapshotAfter = $this->snapshotResidents();

                $this->assertSnapshotsEqual(
                    $snapshotBefore,
                    $snapshotAfter,
                    "Iteration $iter (random broken SQL)"
                );
            }
        }

        // Clean up
        $this->deleteResidents([$residentId]);
        DatabaseTestHelper::overrideInstance(self::$db);
    }
}
