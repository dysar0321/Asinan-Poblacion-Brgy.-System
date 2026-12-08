<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** An install of the original version is upgraded in place without losing data. */
class MigratorTest extends TestCase
{
    private static PDO $db;

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    public static function tearDownAfterClass(): void
    {
        TestSchema::fresh(self::$db);
        Settings::clearCache();
    }

    public function testUpgradeFromOriginalSchema(): void
    {
        TestSchema::dropAll(self::$db);
        TestSchema::load(self::$db, __DIR__ . '/fixtures/schema_v1.sql');
        self::$db->exec("INSERT INTO residents (first_name, last_name, birthdate, sex, civil_status, address) VALUES ('A','B','1950-01-01','Male','Single','X')");
        // Two certificates that already share a number (possible in the old version).
        self::$db->exec("INSERT INTO certificates (cert_number, cert_type, resident_id, purpose, issued_by) VALUES (1,'Clearance',1,'p',1),(1,'Clearance',1,'p',1)");

        Migrator::reset();
        Migrator::run();
        Migrator::reset();
        Migrator::run(true); // safe to run twice

        $this->assertTrue(Migrator::columnExists(self::$db, 'admins', 'role'));
        $this->assertTrue(Migrator::columnExists(self::$db, 'certificates', 'or_number'));
        $this->assertSame(2, (int) self::$db->query('SELECT COUNT(*) FROM certificates WHERE cert_year IS NOT NULL')->fetchColumn());
        $this->assertTrue(Migrator::indexExists(self::$db, 'certificates', 'idx_cert_number'), 'old repeated numbers keep a plain index');
        $this->assertSame('Active', self::$db->query('SELECT status FROM residents LIMIT 1')->fetchColumn());
        $this->assertSame('Subic', self::$db->query("SELECT value FROM settings WHERE `key`='municipality'")->fetchColumn());
        $this->assertSame('1', (string) self::$db->query("SELECT must_change_password FROM admins WHERE username='admin'")->fetchColumn());
        $this->assertSame(1, (int) self::$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'activity_log'")->fetchColumn());
    }

    public function testFreshSchemaNeedsNoUpgrade(): void
    {
        TestSchema::fresh(self::$db);
        $this->assertTrue(Migrator::indexExists(self::$db, 'certificates', 'uq_cert_number'));
        $this->assertSame((string) Migrator::CURRENT_VERSION, (string) self::$db->query("SELECT value FROM settings WHERE `key`='schema_version'")->fetchColumn());
    }
}
