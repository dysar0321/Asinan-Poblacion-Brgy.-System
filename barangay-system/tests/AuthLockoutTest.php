<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class AuthLockoutTest extends TestCase
{
    private static PDO $db;

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();
        DatabaseTestHelper::overrideInstance(self::$db);
        self::$db->exec("DELETE FROM admins WHERE username = 'locktest'");
        self::$db->prepare("INSERT INTO admins (username, password_hash, role) VALUES ('locktest', ?, 'staff')")
            ->execute([password_hash('right-password', PASSWORD_BCRYPT, ['cost' => 4])]);
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
    }

    public static function tearDownAfterClass(): void
    {
        self::$db->exec("DELETE FROM admins WHERE username = 'locktest'");
        $_SESSION = [];
    }

    public function testLockedAfterFiveWrongPasswords(): void
    {
        for ($i = 0; $i < Auth::MAX_ATTEMPTS; $i++) {
            $this->assertFalse(Auth::login('locktest', 'wrong'));
        }
        $this->assertSame('locked', Auth::$lastError);
        $this->assertFalse(Auth::login('locktest', 'right-password'), 'even the right password is refused while locked');
        $this->assertSame('locked', Auth::$lastError);

        // An administrator resetting the password unlocks the account.
        $id = (int) self::$db->query("SELECT id FROM admins WHERE username = 'locktest'")->fetchColumn();
        User::resetPassword($id, 'temporary-1');
        $this->assertTrue(Auth::login('locktest', 'temporary-1'));
        $this->assertTrue($_SESSION['must_change_password']);
        $this->assertSame('staff', $_SESSION['role']);
    }

    public function testDeactivatedAccountCannotLogIn(): void
    {
        self::$db->exec("UPDATE admins SET is_active = 0, failed_attempts = 0, locked_until = NULL WHERE username = 'locktest'");
        $this->assertFalse(Auth::login('locktest', 'temporary-1'));
        $this->assertSame('inactive', Auth::$lastError);
    }

    public function testWeakPasswordsAreRefused(): void
    {
        $this->assertNotNull(Auth::passwordProblem('admin123'));
        $this->assertNotNull(Auth::passwordProblem('short'));
        $this->assertNotNull(Auth::passwordProblem('mariasantos', 'MariaSantos'));
        $this->assertNull(Auth::passwordProblem('Kalabaw-sa-bukid-7'));
    }
}
