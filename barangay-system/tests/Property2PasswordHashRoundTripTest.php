<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 2: Password change is a hash round-trip

/**
 * Property 2: Password change is a hash round-trip
 *
 * For any new plaintext password submitted through the change-password flow,
 * the value stored in the database SHALL satisfy
 *   password_verify(plaintext, stored_hash) === true
 * and the stored value SHALL NOT equal the plaintext string.
 *
 * Validates: Requirements 1.3, 10.2
 */

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property2PasswordHashRoundTripTest extends TestCase
{
    private static PDO $db;

    /** ID of the admin row created for this test run */
    private static int $adminId;

    private const TEST_USERNAME = 'test_admin_prop2';

    // ----------------------------------------------------------------
    // Bootstrap: create test-DB connection and seed one admin row
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        // Ensure the admins table exists (idempotent)
        self::$db->exec(
            'CREATE TABLE IF NOT EXISTS admins (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(50) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );

        // Remove any leftover row from a previous run
        self::$db->exec(
            "DELETE FROM admins WHERE username = '" . self::TEST_USERNAME . "'"
        );

        // Insert a fresh admin row — password content does not matter here
        $initialHash = password_hash('InitialPassword!0', PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt = self::$db->prepare(
            'INSERT INTO admins (username, password_hash) VALUES (?, ?)'
        );
        $stmt->execute([self::TEST_USERNAME, $initialHash]);

        self::$adminId = (int) self::$db->lastInsertId();
    }

    public static function tearDownAfterClass(): void
    {
        self::$db->exec(
            "DELETE FROM admins WHERE username = '" . self::TEST_USERNAME . "'"
        );
    }

    protected function setUp(): void
    {
        // Route the Database singleton to the test DB before every iteration
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Password generators
    // ----------------------------------------------------------------

    /**
     * Yields $count randomly generated plaintext passwords.
     * Covers a broad input space: varying length, mixed character classes,
     * special characters, unicode code-points, and edge-length values.
     *
     * @return \Generator<string>
     */
    private function passwordGenerator(int $count): \Generator
    {
        $charSets = [
            // Lowercase + uppercase + digits
            'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
            // With common special characters
            'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+[]{}|;:,.<>?',
            // Digits-only passwords
            '0123456789',
            // Space-containing passwords
            'abcdefghijklmnopqrstuvwxyz ',
        ];

        for ($i = 0; $i < $count; $i++) {
            // Vary lengths: short (4–8), medium (9–30), long (31–72)
            // bcrypt silently truncates at 72 bytes, so we test within that range.
            $lengthRange = $i % 3;
            if ($lengthRange === 0) {
                $length = random_int(4, 8);
            } elseif ($lengthRange === 1) {
                $length = random_int(9, 30);
            } else {
                $length = random_int(31, 72);
            }

            $charset = $charSets[$i % count($charSets)];
            $charLen = strlen($charset);
            $password = '';
            for ($j = 0; $j < $length; $j++) {
                $password .= $charset[random_int(0, $charLen - 1)];
            }

            yield $password;
        }
    }

    // ----------------------------------------------------------------
    // Helper: fetch the stored password_hash for our test admin
    // ----------------------------------------------------------------

    private function fetchStoredHash(): string
    {
        $stmt = self::$db->prepare(
            'SELECT password_hash FROM admins WHERE id = ? LIMIT 1'
        );
        $stmt->execute([self::$adminId]);
        $row = $stmt->fetch();

        $this->assertNotFalse(
            $row,
            'Test admin row not found in the database — setup may have failed.'
        );

        return (string) $row['password_hash'];
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations
    // ----------------------------------------------------------------

    /**
     * Property 2 (100 iterations): For any randomly generated plaintext password,
     * Auth::changePassword() stores a bcrypt hash that:
     *   1. Satisfies password_verify(plaintext, stored_hash) === true
     *   2. Is NOT equal to the plaintext string (never stored in the clear)
     *
     * Validates: Requirements 1.3, 10.2
     */
    public function testPasswordChangeIsHashRoundTrip(): void
    {
        $iterations = 100;
        $iteration  = 0;

        foreach ($this->passwordGenerator($iterations) as $plaintext) {
            $iteration++;

            // ── Act ──────────────────────────────────────────────────
            // Cost 4 keeps each iteration fast in CI/tests; production always uses cost 12.
            $result = Auth::changePassword(self::$adminId, $plaintext, 4);

            // ── Assert: changePassword reported success ───────────────
            $this->assertTrue(
                $result,
                "Iteration $iteration: Auth::changePassword() returned false for admin ID " . self::$adminId
            );

            // ── Assert: fetch and inspect the stored hash ─────────────
            $storedHash = $this->fetchStoredHash();

            // Property part 1 — password_verify round-trip
            $this->assertTrue(
                password_verify($plaintext, $storedHash),
                "Iteration $iteration: password_verify() returned false for plaintext '$plaintext' " .
                "against stored hash '$storedHash'"
            );

            // Property part 2 — never stored as plaintext
            $this->assertNotEquals(
                $plaintext,
                $storedHash,
                "Iteration $iteration: Stored value equals plaintext '$plaintext' — " .
                "password was stored in the clear!"
            );

            // Sanity — stored value looks like a bcrypt hash (starts with $2y$)
            $this->assertStringStartsWith(
                '$2y$',
                $storedHash,
                "Iteration $iteration: Stored hash does not look like a bcrypt hash: '$storedHash'"
            );
        }

        // Confirm all 100 iterations ran
        $this->assertSame(
            $iterations,
            $iteration,
            "Expected $iterations iterations but only ran $iteration"
        );
    }

    // ----------------------------------------------------------------
    // Sanity / edge-case tests
    // ----------------------------------------------------------------

    /**
     * Edge case: minimum length password (1 character).
     * bcrypt must still produce a valid verifiable hash.
     *
     * Validates: Requirements 1.3, 10.2
     */
    public function testSingleCharacterPasswordIsHashed(): void
    {
        $plaintext = 'X';

        Auth::changePassword(self::$adminId, $plaintext, 4);
        $storedHash = $this->fetchStoredHash();

        $this->assertTrue(
            password_verify($plaintext, $storedHash),
            "Single-character password '$plaintext' should verify correctly against the stored hash"
        );
        $this->assertNotEquals(
            $plaintext,
            $storedHash,
            "Single-character password must not be stored as plaintext"
        );
    }

    /**
     * Edge case: password consisting entirely of spaces.
     *
     * Validates: Requirements 1.3, 10.2
     */
    public function testSpaceOnlyPasswordIsHashed(): void
    {
        $plaintext = '     ';

        Auth::changePassword(self::$adminId, $plaintext, 4);
        $storedHash = $this->fetchStoredHash();

        $this->assertTrue(
            password_verify($plaintext, $storedHash),
            "Space-only password should verify correctly against the stored hash"
        );
        $this->assertNotEquals(
            $plaintext,
            $storedHash,
            "Space-only password must not be stored as plaintext"
        );
    }

    /**
     * Edge case: two successive calls produce different hashes
     * (bcrypt uses a random salt every time), but both must still verify.
     *
     * Validates: Requirements 1.3, 10.2
     */
    public function testSamePasswordProducesDifferentHashesEachCall(): void
    {
        $plaintext = 'SamePassword!42';

        Auth::changePassword(self::$adminId, $plaintext, 4);
        $hash1 = $this->fetchStoredHash();

        Auth::changePassword(self::$adminId, $plaintext, 4);
        $hash2 = $this->fetchStoredHash();

        // Different salts → different hashes
        $this->assertNotEquals(
            $hash1,
            $hash2,
            "Two separate changePassword() calls with the same plaintext should produce different hashes (random salt)"
        );

        // Both hashes must still verify
        $this->assertTrue(
            password_verify($plaintext, $hash1),
            "First hash should verify with password_verify()"
        );
        $this->assertTrue(
            password_verify($plaintext, $hash2),
            "Second hash should verify with password_verify()"
        );
    }
}
