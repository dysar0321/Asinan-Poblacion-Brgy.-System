<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class SimpleZipTest extends TestCase
{
    public function testWriteThenRead(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip  = new SimpleZip($path);
        $big  = str_repeat("Barangay; certificate <p>&#039;</p>\n", 5000);
        $bin  = random_bytes(3000);
        $zip->addFromString('database.sql', $big);
        $zip->addFromString('uploads/a.png', $bin);
        $zip->addFromString('empty.txt', '');
        $zip->close();

        $files = SimpleZip::extractAll($path);
        $this->assertSame($big, $files['database.sql']);
        $this->assertSame($bin, $files['uploads/a.png']);
        $this->assertSame('', $files['empty.txt']);
        $this->assertLessThan(strlen($big), filesize($path), 'text is compressed');
        unlink($path);
    }

    public function testReadsZipMadeByOtherTools(): void
    {
        if (!class_exists('ZipArchive')) {
            $this->markTestSkipped('zip extension not installed');
        }
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $z = new ZipArchive();
        $z->open($path, ZipArchive::OVERWRITE);
        $z->addFromString('backup/database.sql', str_repeat('INSERT; ', 1000));
        $z->addEmptyDir('backup/uploads');
        $z->addFromString('backup/uploads/x.jpg', 'jpgdata');
        $z->close();

        $files = SimpleZip::extractAll($path);
        $this->assertSame(str_repeat('INSERT; ', 1000), $files['backup/database.sql']);
        $this->assertSame('jpgdata', $files['backup/uploads/x.jpg']);
        unlink($path);
    }

    public function testZipWrittenHereOpensInZipArchive(): void
    {
        if (!class_exists('ZipArchive')) {
            $this->markTestSkipped('zip extension not installed');
        }
        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new SimpleZip($path);
        $zip->addFromString('database.sql', str_repeat('abc', 999));
        $zip->close();
        $z = new ZipArchive();
        $this->assertTrue($z->open($path) === true);
        $this->assertSame(str_repeat('abc', 999), $z->getFromName('database.sql'));
        $z->close();
        unlink($path);
    }

    public function testNotAZip(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'zip');
        file_put_contents($path, 'plain text');
        $this->expectException(RuntimeException::class);
        try {
            SimpleZip::extractAll($path);
        } finally {
            unlink($path);
        }
    }
}
