<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 1: Invalid credentials are always rejected

/**
 * Property 1: Invalid credentials are always rejected
 *
 * For any pair of (username, password) that does not match a stored admin record,
 * the login function SHALL return a failure result and no session SHALL be created.
 *
 * Validates: Requirements 1.2
 */

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property1InvalidCredentialsTest extends TestCase
{
    private static PDO $db;

    /** Username of the known admin inserted for testing */
    private const KNOWN_USERNAME = 'test_admin_prop1';
    private const KNOWN_PASSWORD = 'CorrectPassword@2024!';

    // ----------------------------------------------------------------
    // Bootstrap: create a fresh test-DB connection and seed one admin
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        // Ensure table exists
        self::$db->exec(
            'CREATE TABLE IF NOT EXISTS admins (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(50) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );

        // Remove any leftover rows from previous runs
        self::$db->exec("DELETE FROM admins WHERE username = '" . self::KNOWN_USERNAME . "'");

        // Insert the one known admin
        $hash = password_hash(self::KNOWN_PASSWORD, PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt = self::$db->prepare(
            'INSERT INTO admins (username, password_hash) VALUES (?, ?)'
        );
        $stmt->execute([self::KNOWN_USERNAME, $hash]);
    }

    public static function tearDownAfterClass(): void
    {
        self::$db->exec("DELETE FROM admins WHERE username = '" . self::KNOWN_USERNAME . "'");
    }

    protected function setUp(): void
    {
        // Point the Database singleton to the test DB before every test method
        DatabaseTestHelper::overrideInstance(self::$db);

        // The wrong-password loops below trigger the 5-attempt lockout on
        // purpose; clear it so each test starts from an unlocked account.
        self::$db->exec('UPDATE admins SET failed_attempts = 0, locked_until = NULL');

        // Ensure a clean, active session for every test.
        // session_regenerate_id() inside Auth::login() requires an active session.
        if (session_status() === PHP_SESSION_ACTIVE) {
            // Wipe data but keep the session alive
            $_SESSION = [];
        } else {
            // CLI/test environment: suppress "headers already sent" warnings
            @session_start();
            $_SESSION = [];
        }
    }

    protected function tearDown(): void
    {
        // Clear session after each iteration
        $_SESSION = [];
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    /**
     * Pseudo-random string generator that avoids the known username.
     * Produces alphanumeric strings of length $len.
     */
    private function randomString(int $len = 12): string
    {
        $chars  = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $result = '';
        for ($i = 0; $i < $len; $i++) {
            $result .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $result;
    }

    /**
     * Generate an invalid (username, password) pair that is guaranteed
     * not to match the stored admin record.
     *
     * @return array{0: string, 1: string}
     */
    private function generateInvalidPair(): array
    {
        // Strategy A: totally random username (astronomically unlikely to collide)
        $username = 'u_' . $this->randomString(16);
        $password = 'p_' . $this->randomString(16);

        // Ensure we did not accidentally generate the known username
        while ($username === self::KNOWN_USERNAME) {
            $username = 'u_' . $this->randomString(16);
        }

        return [$username, $password];
    }

    // ----------------------------------------------------------------
    // Property test variants
    // ----------------------------------------------------------------

    /**
     * Variant A (80 iterations): Completely random usernames and passwords —
     * none of them exist in the DB, so login must always fail.
     *
     * Validates: Requirements 1.2
     */
    public function testRandomNonExistentCredentialsPair(): void
    {
        $iterations = 80;

        for ($i = 0; $i < $iterations; $i++) {
            [$username, $password] = $this->generateInvalidPair();
            $_SESSION = [];

            $result = Auth::login($username, $password);

            $this->assertFalse(
                $result,
                "Iteration $i: Auth::login() should return false for non-existent username '$username'"
            );
            $this->assertArrayNotHasKey(
                'admin_id',
                $_SESSION,
                "Iteration $i: No session 'admin_id' should be set after failed login for '$username'"
            );
            $this->assertArrayNotHasKey(
                'username',
                $_SESSION,
                "Iteration $i: No session 'username' should be set after failed login for '$username'"
            );
        }
    }

    /**
     * Variant B (20 iterations): Correct username but wrong password —
     * the user exists in the DB but the password never matches.
     *
     * Validates: Requirements 1.2
     */
    public function testCorrectUsernameWrongPassword(): void
    {
        $iterations = 20;

        for ($i = 0; $i < $iterations; $i++) {
            // Use the known username but a random password that is NOT the correct one
            $wrongPassword = 'wrong_' . $this->randomString(14);

            // Guarantee the random string is not accidentally the correct password
            while ($wrongPassword === self::KNOWN_PASSWORD) {
                $wrongPassword = 'wrong_' . $this->randomString(14);
            }

            $_SESSION = [];

            $result = Auth::login(self::KNOWN_USERNAME, $wrongPassword);

            $this->assertFalse(
                $result,
                "Iteration $i: Auth::login() should return false for correct username with wrong password"
            );
            $this->assertArrayNotHasKey(
                'admin_id',
                $_SESSION,
                "Iteration $i: No session 'admin_id' should be set when password is wrong"
            );
            $this->assertArrayNotHasKey(
                'username',
                $_SESSION,
                "Iteration $i: No session 'username' should be set when password is wrong"
            );
        }
    }

    /**
     * Variant C (sanity check): Correct credentials DO succeed —
     * confirms the test setup is valid and the two failing variants are
     * not false positives caused by a broken login implementation.
     *
     * Validates: Requirements 1.1 (positive case sanity guard)
     */
    public function testKnownValidCredentialsSucceed(): void
    {
        $_SESSION = [];

        $result = Auth::login(self::KNOWN_USERNAME, self::KNOWN_PASSWORD);

        $this->assertTrue(
            $result,
            'Sanity check failed: known valid credentials should return true'
        );
        $this->assertArrayHasKey(
            'admin_id',
            $_SESSION,
            "Sanity check: session 'admin_id' must be set after successful login"
        );
    }
}
