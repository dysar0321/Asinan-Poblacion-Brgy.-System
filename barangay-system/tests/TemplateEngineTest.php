<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class TemplateEngineTest extends TestCase
{
    private function resident(string $sex): array
    {
        return ['id' => 1, 'first_name' => 'Ana', 'middle_name' => 'Cruz', 'last_name' => 'Reyes', 'address' => 'Purok 1',
                'birthdate' => '1995-09-14', 'sex' => $sex, 'civil_status' => 'Single', 'citizenship' => 'Filipino', 'photo_path' => null];
    }

    private function settings(): array
    {
        return ['barangay_name' => 'Barangay San Isidro', 'municipality' => 'Olongapo', 'province' => 'Zambales',
                'captain_name' => 'Hon. Test', 'secretary_name' => 'Sec', 'barangay_logo_path' => '',
                'official_seal_path' => 'assets/uploads/missing.png', 'chairman_signature_path' => '', 'bagong_pilipinas_logo_path' => ''];
    }

    public function testNoBrokenImagesWhenPicturesAreNotSet(): void
    {
        foreach (Certificate::TYPES as $type) {
            $data = TemplateEngine::buildData($this->resident('Female'), $this->settings(), ['PURPOSE' => 'Work'], 7, $type);
            $html = TemplateEngine::render($type, $data);
            $this->assertStringNotContainsString('<img', $html, "$type has no image tags left when no pictures are set");
            $this->assertStringNotContainsString('{{', $html, "$type has no unfilled placeholders");
        }
    }

    public function testWordingComesFromSettingsAndSex(): void
    {
        $data = TemplateEngine::buildData($this->resident('Female'), $this->settings(), ['PURPOSE' => 'Work'], 7, 'Clearance');
        $html = TemplateEngine::render('Clearance', $data);
        $this->assertStringContainsString('Municipality of Olongapo', $html);
        $this->assertStringContainsString('BARANGAY SAN ISIDRO', $html);
        $this->assertStringContainsString('against her as', $html);
        $this->assertStringContainsString('since birth', $html);
        $this->assertStringNotContainsString('Subic', $html);

        $data = TemplateEngine::buildData($this->resident('Male'), $this->settings(), ['PURPOSE' => 'Work', 'YEARS_OF_RESIDENCY' => '12'], 7, 'Clearance');
        $html = TemplateEngine::render('Clearance', $data);
        $this->assertStringContainsString('against him as', $html);
        $this->assertStringContainsString('for 12 years', $html);
    }

    public function testControlNumberIsPrintedAndStamped(): void
    {
        $data = TemplateEngine::buildData($this->resident('Male'), $this->settings(), ['PURPOSE' => 'Work'], 7, 'Indigency');
        $html = TemplateEngine::render('Indigency', $data);
        $this->assertStringContainsString('<span class="cert-control-no">I-' . date('Y') . '-0007</span>', $html);
        $final = Certificate::stampNumber($html, 'I-' . date('Y') . '-0009');
        $this->assertStringContainsString('<span class="cert-control-no">I-' . date('Y') . '-0009</span>', $final);
    }

    public function testOldArchivedLinksBecomeRelative(): void
    {
        $dir = dirname(__DIR__) . '/assets/uploads';
        $name = 'test_' . bin2hex(random_bytes(4)) . '.gif';
        file_put_contents("$dir/$name", 'x');
        $old = '<img src="http://localhost/barangay-system/assets/uploads/' . $name . '" alt="Barangay Seal">'
             . '<img src="http://192.168.1.5:8080/assets/uploads/gone.png" alt="gone">'
             . '<img src="" alt="signature">'
             . '<img src="http://localhost/barangay-system/" alt="Bagong Pilipinas" class="logo-img">';
        $out = DocumentArchive::forDisplay($old);
        unlink("$dir/$name");
        $this->assertSame('<img src="assets/uploads/' . $name . '" alt="Barangay Seal">', $out);
    }

    public function testSanitizeRemovesScripts(): void
    {
        $html = '<p onclick="steal()">Hi</p><script>alert(1)</script><a href="javascript:x()">x</a>';
        $clean = DocumentArchive::sanitize($html);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('<p>Hi</p>', $clean);
    }
}
