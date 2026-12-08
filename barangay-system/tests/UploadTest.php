<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class UploadTest extends TestCase
{
    private const GIF = "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;";

    public function testExtensionComesFromContentNotFileName(): void
    {
        // A real picture with PHP code appended, named like a script.
        $path = sys_get_temp_dir() . '/photo.php';
        file_put_contents($path, self::GIF . '<?php echo "hacked"; ?>');
        $this->assertSame('gif', Upload::detectExtension($path));
        unlink($path);
    }

    public function testNonImageIsRejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, '<?php phpinfo();');
        $this->assertNull(Upload::detectExtension($path));
        unlink($path);
    }

    public function testDeleteOnlyTouchesUploadsFolder(): void
    {
        $outside = dirname(__DIR__) . '/storage/keep-me.txt';
        file_put_contents($outside, 'x');
        Upload::delete('assets/uploads/../../storage/keep-me.txt');
        Upload::delete('../storage/keep-me.txt');
        $this->assertFileExists($outside);
        unlink($outside);
    }
}
