<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class CertificateNumberTest extends TestCase
{
    private static PDO $db;
    private static int $rid;

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();
        DatabaseTestHelper::overrideInstance(self::$db);
        TestSchema::fresh(self::$db);
        self::$rid = Resident::create(['first_name' => 'A', 'last_name' => 'B', 'birthdate' => '1990-01-01',
            'sex' => 'Female', 'civil_status' => 'Single', 'address' => 'X']);
    }

    public static function tearDownAfterClass(): void
    {
        TestSchema::fresh(self::$db);
    }

    public function testNumbersCountUpPerTypeAndYear(): void
    {
        $a = Certificate::issue(self::$rid, 'Clearance', 'p', [], 1);
        $b = Certificate::issue(self::$rid, 'Clearance', 'p', [], 1);
        $c = Certificate::issue(self::$rid, 'Indigency', 'p', [], 1);
        $y = date('Y');
        $this->assertSame("C-$y-0001", Certificate::numberOf(Certificate::findById($a)));
        $this->assertSame("C-$y-0002", Certificate::numberOf(Certificate::findById($b)));
        $this->assertSame("I-$y-0001", Certificate::numberOf(Certificate::findById($c)));
        $this->assertSame(3, Certificate::nextNumber('Clearance'));
    }

    public function testDatabaseRefusesARepeatedNumber(): void
    {
        $this->expectException(PDOException::class);
        self::$db->exec("INSERT INTO certificates (cert_number, cert_year, cert_type, resident_id, purpose, issued_by)
                         VALUES (1, YEAR(NOW()), 'Clearance', " . self::$rid . ", 'dup', 1)");
    }

    public function testSearchByControlNumber(): void
    {
        $y = date('Y');
        $rows = Certificate::search("C-$y-0002");
        $this->assertCount(1, $rows);
        $this->assertSame(2, (int) $rows[0]['cert_number']);
    }

    public function testResidentWithCertificatesIsCounted(): void
    {
        $this->assertGreaterThan(0, Resident::certificateCount(self::$rid));
    }
}
