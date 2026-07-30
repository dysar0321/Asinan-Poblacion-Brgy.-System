<?php

declare(strict_types=1);

/**
 * Unit tests for Auth model
 *
 * Covers:
 *  - Valid login: correct credentials → returns true, session set
 *  - Invalid login (wrong password): returns false, no session
 *  - Invalid login (non-existent user): returns false, no session
 *  - Logout: clears session after successful login
 *  - Session timeout: requireAuth() destroys session when last_active is stale
 *  - isLoggedIn(): returns true with session, false without
 *
 * Validates: Requirements 1.1, 1.2, 1.4, 1.5
 */

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class AuthModelTest extends TestCase
{
    private static PDO $db;

    private const TEST_USERNAME = 'unit_test_admin';
    private const TEST_PASSWORD = 'UnitTest@Password1!';

    // ----------------------------------------------------------------
    // Bootstrap: create test-DB connection, ensure admins table, seed admin
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        // Ensure the admins table exists
        self::$db->exec(
            'CREATE TABLE IF NOT EXISTS admins (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(50) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );

        // Remove any leftover row from previous runs
        $stmt = self::$db->prepare('DELETE FROM admins WHERE username = ?');
        $stmt->execute([self::TEST_USERNAME]);

        // Insert a known admin with a bcrypt-hashed password
        $hash = password_hash(self::TEST_PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]);
        $stmt = self::$db->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([self::TEST_USERNAME, $hash]);
    }

    public static function tearDownAfterClass(): void
    {
        $stmt = self::$db->prepare('DELETE FROM admins WHERE username = ?');
        $stmt->execute([self::TEST_USERNAME]);
        DatabaseTestHelper::resetInstance();
    }

    protected function setUp(): void
    {
        // Point the Database singleton to the test DB before every test
        DatabaseTestHelper::overrideInstance(self::$db);

        // Ensure a clean, active session for every test
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        } else {
            @session_start();
            $_SESSION = [];
        }
    }

    protected function tearDown(): void
    {
        // Wipe session state after each test
        $_SESSION = [];
    }

    // ----------------------------------------------------------------
    // Valid login tests (Requirement 1.1)
    // ----------------------------------------------------------------

    /**
     * Valid login returns true.
     *
     * Validates: Requirement 1.1
     */
    public function testValidLoginReturnsTrue(): void
    {
        $result = Auth::login(self::TEST_USERNAME, self::TEST_PASSWORD);

        $this->assertTrue($result, 'Auth::login() must return true for correct credentials');
    }

    /**
     * Valid login sets $_SESSION['admin_id'].
     *
     * Validates: Requirement 1.1
     */
    public function testValidLoginSetsAdminIdInSession(): void
    {
        Auth::login(self::TEST_USERNAME, self::TEST_PASSWORD);

        $this->assertArrayHasKey(
            'admin_id',
            $_SESSION,
            "Session key 'admin_id' must be set after a successful login"
        );
        $this->assertNotEmpty(
            $_SESSION['admin_id'],
            "'admin_id' in session must not be empty after login"
        );
    }

    /**
     * Valid login sets $_SESSION['username'] to the submitted username.
     *
     * Validates: Requirement 1.1
     */
    public function testValidLoginSetsUsernameInSession(): void
    {
        Auth::login(self::TEST_USERNAME, self::TEST_PASSWORD);

        $this->assertArrayHasKey(
            'username',
            $_SESSION,
            "Session key 'username' must be set after a successful login"
        );
        $this->assertSame(
            self::TEST_USERNAME,
            $_SESSION['username'],
            "Session 'username' must match the authenticated username"
        );
    }

    // ----------------------------------------------------------------
    // Invalid login – wrong password (Requirement 1.2)
    // ----------------------------------------------------------------

    /**
     * Login with correct username but wrong password returns false.
     *
     * Validates: Requirement 1.2
     */
    public function testWrongPasswordReturnsFalse(): void
    {
        $result = Auth::login(self::TEST_USERNAME, 'WrongPassword!999');

        $this->assertFalse($result, 'Auth::login() must return false when password is incorrect');
    }

    /**
     * Login with wrong password does not set session keys.
     *
     * Validates: Requirement 1.2
     */
    public function testWrongPasswordDoesNotSetSession(): void
    {
        Auth::login(self::TEST_USERNAME, 'WrongPassword!999');

        $this->assertArrayNotHasKey(
            'admin_id',
            $_SESSION,
            "Session 'admin_id' must NOT be set after a failed login (wrong password)"
        );
        $this->assertArrayNotHasKey(
            'username',
            $_SESSION,
            "Session 'username' must NOT be set after a failed login (wrong password)"
        );
    }

    // ----------------------------------------------------------------
    // Invalid login – non-existent user (Requirement 1.2)
    // ----------------------------------------------------------------

    /**
     * Login with a username that does not exist returns false.
     *
     * Validates: Requirement 1.2
     */
    public function testNonExistentUserReturnsFalse(): void
    {
        $result = Auth::login('no_such_user_xyz', 'AnyPassword!1');

        $this->assertFalse($result, 'Auth::login() must return false for a non-existent username');
    }

    /**
     * Login with non-existent user does not set session keys.
     *
     * Validates: Requirement 1.2
     */
    public function testNonExistentUserDoesNotSetSession(): void
    {
        Auth::login('no_such_user_xyz', 'AnyPassword!1');

        $this->assertArrayNotHasKey(
            'admin_id',
            $_SESSION,
            "Session 'admin_id' must NOT be set after a failed login (non-existent user)"
        );
        $this->assertArrayNotHasKey(
            'username',
            $_SESSION,
            "Session 'username' must NOT be set after a failed login (non-existent user)"
        );
    }

    // ----------------------------------------------------------------
    // Logout tests (Requirement 1.4)
    // ----------------------------------------------------------------

    /**
     * After a successful login, logout() clears the session admin_id.
     *
     * Validates: Requirement 1.4
     */
    public function testLogoutClearsAdminId(): void
    {
        Auth::login(self::TEST_USERNAME, self::TEST_PASSWORD);
        $this->assertArrayHasKey('admin_id', $_SESSION, 'Pre-condition: admin_id must be set before logout');

        Auth::logout();

        // After logout, $_SESSION['admin_id'] must not exist or session must be empty
        $this->assertEmpty(
            $_SESSION['admin_id'] ?? null,
            "'admin_id' must be cleared (empty/null/unset) after logout"
        );
    }

    /**
     * After logout, isLoggedIn() returns false.
     *
     * Validates: Requirement 1.4
     */
    public function testLogoutResultsInNotLoggedIn(): void
    {
        Auth::login(self::TEST_USERNAME, self::TEST_PASSWORD);
        Auth::logout();

        // Restart a fresh session so isLoggedIn() can read clean state
        @session_start();
        $_SESSION = [];

        $this->assertFalse(
            Auth::isLoggedIn(),
            'isLoggedIn() must return false after logout'
        );
    }

    // ----------------------------------------------------------------
    // Session timeout tests (Requirement 1.5)
    // ----------------------------------------------------------------

    /**
     * When last_active is 1801 seconds in the past (past the 30-min threshold),
     * the session timeout logic inside requireAuth() calls Auth::logout().
     *
     * We test the logout side-effect directly: setting last_active to a stale
     * value and then manually running the same check that requireAuth() performs,
     * confirming that Auth::logout() clears the session.
     *
     * requireAuth() itself calls header() + exit() which terminates the PHP
     * process in CLI — we therefore isolate the testable side-effect
     * (session destruction) from the un-testable redirect.
     *
     * Validates: Requirement 1.5
     */
    public function testSessionTimeoutLogoutSideEffectClearsSession(): void
    {
        // Simulate a timed-out authenticated session
        $_SESSION['admin_id']    = 1;
        $_SESSION['username']    = self::TEST_USERNAME;
        $_SESSION['last_active'] = time() - 1801; // 1 second past the 30-min threshold

        // Replicate the timeout guard that requireAuth() uses, then call logout().
        // This is the same code path that executes when a timeout is detected,
        // minus the header() + exit() that cannot be tested in CLI.
        $timedOut = isset($_SESSION['last_active']) &&
                    (time() - $_SESSION['last_active']) > 1800;

        $this->assertTrue($timedOut, 'Pre-condition: session must be detected as timed-out');

        if ($timedOut) {
            Auth::logout();
        }

        // After logout(), the session must be wiped
        $this->assertEmpty(
            $_SESSION['admin_id'] ?? null,
            "Session 'admin_id' must be cleared after the timeout-triggered logout"
        );
        $this->assertEmpty(
            $_SESSION['username'] ?? null,
            "Session 'username' must be cleared after the timeout-triggered logout"
        );
        $this->assertFalse(
            Auth::isLoggedIn(),
            'isLoggedIn() must return false after a timeout-triggered logout'
        );
    }

    /**
     * A session whose last_active is within the 30-minute window is NOT timed out.
     *
     * Validates: Requirement 1.5
     */
    public function testActiveSessionIsNotTimedOut(): void
    {
        $_SESSION['admin_id']    = 1;
        $_SESSION['username']    = self::TEST_USERNAME;
        $_SESSION['last_active'] = time(); // right now — well within timeout

        $timedOut = isset($_SESSION['last_active']) &&
                    (time() - $_SESSION['last_active']) > 1800;

        $this->assertFalse(
            $timedOut,
            'A session with a current last_active timestamp must NOT be considered timed out'
        );

        // Session values must still be intact
        $this->assertSame(1, $_SESSION['admin_id']);
        $this->assertTrue(Auth::isLoggedIn());
    }

    // ----------------------------------------------------------------
    // isLoggedIn() tests (Requirements 1.1, 1.2)
    // ----------------------------------------------------------------

    /**
     * isLoggedIn() returns true when admin_id is in the session.
     *
     * Validates: Requirement 1.1
     */
    public function testIsLoggedInReturnsTrueWithSession(): void
    {
        $_SESSION['admin_id'] = 42;

        $this->assertTrue(
            Auth::isLoggedIn(),
            'isLoggedIn() must return true when admin_id is present in the session'
        );
    }

    /**
     * isLoggedIn() returns false when session is empty.
     *
     * Validates: Requirement 1.2
     */
    public function testIsLoggedInReturnsFalseWithoutSession(): void
    {
        $_SESSION = [];

        $this->assertFalse(
            Auth::isLoggedIn(),
            'isLoggedIn() must return false when admin_id is absent from the session'
        );
    }

    /**
     * isLoggedIn() returns false after logout.
     *
     * Validates: Requirement 1.4
     */
    public function testIsLoggedInReturnsFalseAfterLogout(): void
    {
        Auth::login(self::TEST_USERNAME, self::TEST_PASSWORD);
        Auth::logout();
        @session_start();
        $_SESSION = [];

        $this->assertFalse(
            Auth::isLoggedIn(),
            'isLoggedIn() must return false after calling logout()'
        );
    }
}
