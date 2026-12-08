<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Backup → restore must give back exactly the same data, including saved
 * certificates full of semicolons and quotes. Old-version backups must restore
 * and be upgraded. A failing restore must leave the data as it was.
 */
class BackupRestoreTest extends TestCase
{
    private static PDO $db;

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();
        DatabaseTestHelper::overrideInstance(self::$db);
    }

    protected function setUp(): void
    {
        TestSchema::fresh(self::$db);
        Settings::clearCache();
        Migrator::reset();
    }

    public static function tearDownAfterClass(): void
    {
        TestSchema::fresh(self::$db);
        Settings::clearCache();
        foreach (glob(Backup::storageDir() . '/test_*.zip') ?: [] as $f) {
            unlink($f);
        }
    }

    private function seed(): int
    {
        $rid = Resident::create([
            'first_name' => "Jose", 'middle_name' => "D'Angelo", 'last_name' => 'Dela Cruz; Jr.', 'birthdate' => '1960-01-02',
            'sex' => 'Male', 'civil_status' => 'Married', 'address' => "Purok 1; Lot 'A' \\ Block \"2\"",
        ]);
        self::$db->beginTransaction();
        $cid = Certificate::issue($rid, 'Clearance', 'Employment; abroad', ['PURPOSE' => 'Employment; abroad', 'CTA_NUMBER' => '1;2'], 1, 'OR-1', 50.0);
        DocumentArchive::save($cid, "<style>body{margin:0;padding:0;}</style><p>O&#039;Brien &amp; Co; ñ ✓</p>\n-- not a comment\n");
        self::$db->commit();
        return $cid;
    }

    private function snapshot(): array
    {
        $out = [];
        foreach (['admins', 'residents', 'certificates', 'document_archives', 'households', 'household_members', 'settings'] as $t) {
            $out[$t] = self::$db->query("SELECT * FROM `$t` ORDER BY 1")->fetchAll();
        }
        return $out;
    }

    public function testRoundTripKeepsEverything(): void
    {
        $this->seed();
        $before = $this->snapshot();
        $sql = Backup::export();

        self::$db->exec('DELETE FROM document_archives');
        self::$db->exec('DELETE FROM certificates');
        self::$db->exec("UPDATE residents SET first_name = 'changed'");

        Backup::restore($sql, Backup::storageDir() . '/test_safety.zip');
        $this->assertEquals($before, $this->snapshot());
    }

    public function testZipBackupContainsDatabaseAndImages(): void
    {
        $this->seed();
        $img = Upload::dir() . '/test_' . bin2hex(random_bytes(4)) . '.gif';
        file_put_contents($img, "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;");
        $zipPath = Backup::storageDir() . '/test_backup.zip';
        Backup::createZip($zipPath);

        [$sql, $images] = Backup::readBackupFile($zipPath, 'x.zip');
        $this->assertStringContainsString('CREATE TABLE `residents`', $sql);
        $this->assertArrayHasKey(basename($img), $images);

        unlink($img);
        $this->assertSame(1, Backup::restoreImages($images), 'missing image is put back');
        $this->assertFileExists($img);
        unlink($img);
    }

    public function testRestoreImagesRejectsScriptsAndPaths(): void
    {
        $n = Backup::restoreImages(['evil.php' => '<?php', '../x.gif' => 'GIF89a', 'fake.png' => 'not an image']);
        $this->assertSame(0, $n);
        $this->assertFileDoesNotExist(Upload::dir() . '/evil.php');
    }

    public function testOldVersionBackupRestoresAndIsUpgraded(): void
    {
        Backup::restore((string) file_get_contents(__DIR__ . '/fixtures/backup_v1.sql'), Backup::storageDir() . '/test_safety.zip');
        Migrator::reset();
        Migrator::run();

        $this->assertSame(4, (int) self::$db->query('SELECT COUNT(*) FROM certificates')->fetchColumn());
        $this->assertSame(4, (int) self::$db->query('SELECT COUNT(*) FROM document_archives')->fetchColumn());
        $html = (string) self::$db->query('SELECT final_html FROM document_archives ORDER BY id LIMIT 1')->fetchColumn();
        $this->assertStringContainsString('Hon. Jose O&#039;Brien', $html);
        $this->assertStringEndsWith('</html>', $html, 'the certificate is complete, not cut at a semicolon');

        $this->assertTrue(Migrator::columnExists(self::$db, 'certificates', 'cert_year'));
        $this->assertTrue(Migrator::columnExists(self::$db, 'residents', 'status'));
        $this->assertSame('1', (string) self::$db->query("SELECT must_change_password FROM admins WHERE username = 'admin'")->fetchColumn(),
            'default admin123 password must be changed');
        $this->assertSame((string) Migrator::CURRENT_VERSION, (string) self::$db->query("SELECT value FROM settings WHERE `key` = 'schema_version'")->fetchColumn());
    }

    public function testFailedRestoreLeavesDataAsItWas(): void
    {
        $this->seed();
        $before = $this->snapshot();
        $bad = Backup::export();
        // Break the dump after the tables have already been dropped and re-created.
        $bad = str_replace('INSERT INTO `settings`', 'INSERT INTO `no_such_table`', $bad);

        try {
            Backup::restore($bad, Backup::storageDir() . '/test_safety.zip');
            $this->fail('restore should fail');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('nothing was changed', $e->getMessage());
        }
        $this->assertEquals($before, $this->snapshot());
    }

    public function testFileThatIsNotABackupIsRejectedBeforeAnyChange(): void
    {
        $this->seed();
        $before = $this->snapshot();
        $this->expectException(RuntimeException::class);
        try {
            Backup::restore("DROP TABLE residents;\nSELECT 1;", Backup::storageDir() . '/test_safety.zip');
        } finally {
            $this->assertEquals($before, $this->snapshot());
        }
    }
}
