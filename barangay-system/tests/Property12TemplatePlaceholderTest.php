<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 12: Template placeholder replacement is complete

/**
 * Property 12: Template placeholder replacement is complete
 *
 * For any master template and any resident+settings data object, after
 * TemplateEngine::render() runs, the rendered HTML string SHALL contain no
 * remaining {{PLACEHOLDER}} tokens and SHALL contain the corresponding data
 * values for all recognized placeholders.
 *
 * Validates: Requirements 11.2, 11.3
 *
 * Design notes (from design.md and TemplateEngine.php):
 *  - Image placeholders (PHOTO, CHAIRMAN_SIGNATURE) are in $imagePlaceholders
 *    and get replaced with an <img> tag when the file exists, or '' when not.
 *  - All other tokens are replaced via preg_replace_callback; unrecognized
 *    keys produce '' and are logged.
 *  - This test does NOT require a DB connection — TemplateEngine is pure
 *    string/file processing.
 */

require_once __DIR__ . '/../models/TemplateEngine.php';

use PHPUnit\Framework\TestCase;

class Property12TemplatePlaceholderTest extends TestCase
{
    // ----------------------------------------------------------------
    // Domain constants
    // ----------------------------------------------------------------

    /** All certificate types supported by TemplateEngine::render() */
    private const TEMPLATE_TYPES = ['Clearance', 'Residency', 'Indigency'];

    /** Placeholders that exist in the three primary templates (Clearance, Residency, Indigency). */
    private const TEMPLATE_PLACEHOLDER_MAP = [
        'Clearance' => [
            'FULL_NAME', 'ADDRESS', 'CIVIL_STATUS',
            'DATE_DAY', 'DATE_SUFFIX', 'DATE_MONTH', 'DATE_YEAR',
            'CTA_NUMBER', 'CTA_ISSUED_AT', 'CTA_DATE_ISSUED',
            'CAPTAIN_NAME', 'CERT_YEAR',
            // _SRC tokens (used directly in src="" attributes — plain string replacement)
            'BARANGAY_LOGO_SRC', 'BAGONG_PILIPINAS_LOGO_SRC',
            'OFFICIAL_SEAL_SRC', 'CHAIRMAN_SIGNATURE_SRC',
        ],
        'Residency' => [
            'FULL_NAME', 'PURPOSE',
            'DATE_DAY', 'DATE_SUFFIX', 'DATE_MONTH', 'DATE_YEAR',
            'CAPTAIN_NAME', 'CERT_YEAR',
            'BARANGAY_LOGO_SRC', 'BAGONG_PILIPINAS_LOGO_SRC',
            'OFFICIAL_SEAL_SRC', 'CHAIRMAN_SIGNATURE_SRC',
        ],
        'Indigency' => [
            'FULL_NAME', 'ADDRESS', 'PURPOSE',
            'DATE_DAY', 'DATE_SUFFIX', 'DATE_MONTH', 'DATE_YEAR',
            'CAPTAIN_NAME', 'SECRETARY_NAME', 'CERT_YEAR',
            'BARANGAY_LOGO_SRC', 'BAGONG_PILIPINAS_LOGO_SRC',
            'OFFICIAL_SEAL_SRC', 'CHAIRMAN_SIGNATURE_SRC',
        ],
    ];

    /**
     * The two placeholders that TemplateEngine::$imagePlaceholders processes —
     * replaced with <img> tag or '' (not with the raw value string).
     */
    private const IMAGE_PLACEHOLDERS = ['PHOTO', 'CHAIRMAN_SIGNATURE'];

    // ----------------------------------------------------------------
    // Random data generators
    // ----------------------------------------------------------------

    private function randomString(int $minLen = 3, int $maxLen = 20): string
    {
        $chars  = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $length = random_int($minLen, $maxLen);
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $result;
    }

    private function randomChoice(array $values): mixed
    {
        return $values[random_int(0, count($values) - 1)];
    }

    /**
     * Build a complete, randomly populated data array for the given template type.
     *
     * Notes:
     * - Image placeholders (PHOTO, CHAIRMAN_SIGNATURE) are set to '' so that
     *   TemplateEngine replaces them with '' (no <img> tag, but also no token).
     * - All other string placeholders get random safe text.
     * - CTA_* fields and other clearance-specific fields are included
     *   so the clearance template has nothing left unreplaced.
     *
     * @return array<string, string>
     */
    private function buildRandomData(string $type): array
    {
        // All tokens that might appear across any template
        $allKeys = [
            // Core resident fields
            'FULL_NAME', 'FIRST_NAME', 'LAST_NAME', 'ADDRESS', 'CIVIL_STATUS',
            'BARANGAY', 'PURPOSE',
            // Date parts
            'DATE', 'DATE_DAY', 'DATE_SUFFIX', 'DATE_MONTH', 'DATE_YEAR',
            // Settings
            'CAPTAIN_NAME', 'SECRETARY_NAME', 'CERT_YEAR', 'CERT_NUMBER',
            // Clearance-specific
            'CTA_NUMBER', 'CTA_ISSUED_AT', 'CTA_DATE_ISSUED',
            // _SRC tokens (absolute URL strings used in src="" attributes)
            'BARANGAY_LOGO_SRC', 'BAGONG_PILIPINAS_LOGO_SRC',
            'OFFICIAL_SEAL_SRC', 'CHAIRMAN_SIGNATURE_SRC',
            // Design-doc placeholders (may appear in other templates)
            'BUSINESS_NAME', 'REMARKS', 'REQUESTED_BY', 'RELATIONSHIP',
        ];

        $data = [];
        foreach ($allKeys as $key) {
            $data[$key] = 'TestValue_' . $key . '_' . $this->randomString(4, 8);
        }

        // Image placeholders: set empty so TemplateEngine resolves to '' (no <img>)
        // PHOTO and CHAIRMAN_SIGNATURE are in $imagePlaceholders.
        // CHAIRMAN_SIGNATURE_SRC is a plain string token (used in src=""), so
        // it keeps its random value above.
        foreach (self::IMAGE_PLACEHOLDERS as $imgKey) {
            $data[$imgKey] = '';
        }

        return $data;
    }

    // ----------------------------------------------------------------
    // Core assertion helpers
    // ----------------------------------------------------------------

    /**
     * Assert that the rendered HTML contains no remaining {{...}} tokens.
     */
    private function assertNoRemainingTokens(string $html, string $type, int $iter): void
    {
        $this->assertDoesNotMatchRegularExpression(
            '/\{\{[A-Z0-9_]+\}\}/',
            $html,
            "Iteration $iter [$type]: rendered HTML still contains unreplaced {{PLACEHOLDER}} tokens"
        );
    }

    /**
     * Assert that the rendered HTML contains the expected data values for
     * all non-image text placeholders that belong to this template type.
     *
     * Image placeholders (PHOTO, CHAIRMAN_SIGNATURE) are skipped because
     * TemplateEngine replaces them with '' (empty path → no <img>), not the value.
     *
     * _SRC tokens are plain string replacements — they ARE asserted to appear.
     */
    private function assertDataValuesPresent(
        string $html,
        array  $data,
        string $type,
        int    $iter
    ): void {
        $tokensForType = self::TEMPLATE_PLACEHOLDER_MAP[$type] ?? [];

        foreach ($tokensForType as $key) {
            // Skip image placeholders — they resolve to '' not the value string
            if (in_array($key, self::IMAGE_PLACEHOLDERS, true)) {
                continue;
            }

            $expected = $data[$key] ?? null;
            if ($expected === null || $expected === '') {
                // Nothing to assert for empty/missing values
                continue;
            }

            // htmlspecialchars is applied by TemplateEngine — reproduce it
            $escaped = htmlspecialchars($expected, ENT_QUOTES, 'UTF-8');

            $this->assertStringContainsString(
                $escaped,
                $html,
                "Iteration $iter [$type]: rendered HTML should contain value for {{$key}} → \"$escaped\""
            );
        }
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations per template type
    // ----------------------------------------------------------------

    /**
     * Property 12 — Clearance template (100 iterations)
     *
     * For any data object supplied to TemplateEngine::render('Clearance', $data),
     * the output SHALL contain no remaining {{...}} tokens and SHALL contain the
     * data values for all recognized placeholders.
     *
     * Validates: Requirements 11.2, 11.3
     */
    public function testClearanceTemplateNoRemainingTokens(): void
    {
        // Feature: barangay-resident-system, Property 12: Template placeholder replacement is complete
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            $data = $this->buildRandomData('Clearance');
            $html = TemplateEngine::render('Clearance', $data);

            $this->assertNoRemainingTokens($html, 'Clearance', $i);
            $this->assertDataValuesPresent($html, $data, 'Clearance', $i);
        }
    }

    /**
     * Property 12 — Residency template (100 iterations)
     *
     * Validates: Requirements 11.2, 11.3
     */
    public function testResidencyTemplateNoRemainingTokens(): void
    {
        // Feature: barangay-resident-system, Property 12: Template placeholder replacement is complete
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            $data = $this->buildRandomData('Residency');
            $html = TemplateEngine::render('Residency', $data);

            $this->assertNoRemainingTokens($html, 'Residency', $i);
            $this->assertDataValuesPresent($html, $data, 'Residency', $i);
        }
    }

    /**
     * Property 12 — Indigency template (100 iterations)
     *
     * Validates: Requirements 11.2, 11.3
     */
    public function testIndigencyTemplateNoRemainingTokens(): void
    {
        // Feature: barangay-resident-system, Property 12: Template placeholder replacement is complete
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {
            $data = $this->buildRandomData('Indigency');
            $html = TemplateEngine::render('Indigency', $data);

            $this->assertNoRemainingTokens($html, 'Indigency', $i);
            $this->assertDataValuesPresent($html, $data, 'Indigency', $i);
        }
    }

    // ----------------------------------------------------------------
    // Edge cases
    // ----------------------------------------------------------------

    /**
     * Edge case: completely empty data array.
     *
     * When no data is supplied, all tokens must still be replaced (with ''),
     * so no {{...}} tokens should remain in the output.
     *
     * Validates: Requirements 11.3, 11.4 (missing → empty string, not crash)
     */
    public function testEmptyDataArrayProducesNoRemainingTokens(): void
    {
        foreach (self::TEMPLATE_TYPES as $type) {
            $html = TemplateEngine::render($type, []);
            $this->assertNoRemainingTokens($html, $type, 0);
        }
    }

    /**
     * Edge case: data values that contain HTML-special characters are escaped.
     *
     * TemplateEngine applies htmlspecialchars() before inserting text values,
     * so a value like `O'Brien & "Co"` must appear escaped in the output.
     *
     * Validates: Requirements 11.2
     */
    public function testSpecialCharactersAreEscapedInOutput(): void
    {
        $type = 'Indigency'; // simple template with FULL_NAME, ADDRESS, PURPOSE

        $rawName    = "O'Brien & \"Co\"";
        $rawAddress = "123 <Main> St., Brgy. Test";
        $rawPurpose = "Loan <Application> & Renewal";

        $data = $this->buildRandomData($type);
        $data['FULL_NAME'] = $rawName;
        $data['ADDRESS']   = $rawAddress;
        $data['PURPOSE']   = $rawPurpose;

        $html = TemplateEngine::render($type, $data);

        // No raw tokens remain
        $this->assertNoRemainingTokens($html, $type, 0);

        // Escaped forms are present in output
        $this->assertStringContainsString(
            htmlspecialchars($rawName, ENT_QUOTES, 'UTF-8'),
            $html,
            'HTML-special chars in FULL_NAME should be escaped in output'
        );
        $this->assertStringContainsString(
            htmlspecialchars($rawAddress, ENT_QUOTES, 'UTF-8'),
            $html,
            'HTML-special chars in ADDRESS should be escaped in output'
        );
        $this->assertStringContainsString(
            htmlspecialchars($rawPurpose, ENT_QUOTES, 'UTF-8'),
            $html,
            'HTML-special chars in PURPOSE should be escaped in output'
        );

        // Raw (unescaped) dangerous strings should NOT appear verbatim
        $this->assertStringNotContainsString(
            $rawName,
            $html,
            'Unescaped FULL_NAME with HTML-special chars should not appear in output'
        );
    }

    /**
     * Edge case: unrecognized placeholder keys are replaced with empty string.
     *
     * If the template contains {{UNKNOWN_TOKEN}} (not in the data array),
     * the output should contain neither the token nor the key — just ''.
     *
     * Validates: Requirements 11.4
     */
    public function testUnrecognizedPlaceholderReplacedWithEmptyString(): void
    {
        // Inject a custom template string directly by testing the regex callback
        // behaviour through a synthetic scenario: pass no matching key in $data
        // for a placeholder that IS in the template.

        // Use Indigency with an explicitly omitted key (SECRETARY_NAME is in
        // the indigency template; if we don't include it in $data at all,
        // the engine must replace it with '').
        $data = $this->buildRandomData('Indigency');
        unset($data['SECRETARY_NAME']);

        $html = TemplateEngine::render('Indigency', $data);

        // The token must be gone
        $this->assertStringNotContainsString(
            '{{SECRETARY_NAME}}',
            $html,
            '{{SECRETARY_NAME}} must be replaced even when not present in $data'
        );

        // No tokens of any kind should remain
        $this->assertNoRemainingTokens($html, 'Indigency', 0);
    }

    /**
     * Edge case: image placeholders with empty path produce no {{...}} token.
     *
     * When PHOTO or CHAIRMAN_SIGNATURE path is '' (no file), TemplateEngine
     * should replace the token with '' — not leave the {{PHOTO}} token in place.
     *
     * Validates: Requirements 11.3
     */
    public function testImagePlaceholdersWithEmptyPathProduceNoToken(): void
    {
        foreach (self::TEMPLATE_TYPES as $type) {
            $data = $this->buildRandomData($type);
            // Explicitly set image placeholder paths to '' (no file)
            $data['PHOTO']               = '';
            $data['CHAIRMAN_SIGNATURE']  = '';

            $html = TemplateEngine::render($type, $data);

            $this->assertNoRemainingTokens($html, $type, 0);
            $this->assertStringNotContainsString('{{PHOTO}}', $html);
            $this->assertStringNotContainsString('{{CHAIRMAN_SIGNATURE}}', $html);
        }
    }

    /**
     * Edge case: unknown certificate type throws InvalidArgumentException.
     *
     * Validates: TemplateEngine contract (not a template placeholder property,
     * but guards against silent failures).
     */
    public function testUnknownCertificateTypeThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TemplateEngine::render('UnknownType', []);
    }
}
