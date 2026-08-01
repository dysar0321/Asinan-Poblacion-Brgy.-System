<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 13: Editor edits apply only to the working document

/**
 * Property 13: Editor edits apply only to the working document
 *
 * For any edit made in the in-app editor and any master template, the master
 * template file content SHALL remain byte-for-byte identical before and after
 * the editing session.
 *
 * This test simulates the full editor workflow:
 *  1. Capture a SHA-256 hash (and raw bytes) of each master template file BEFORE rendering.
 *  2. Call TemplateEngine::render() with randomly generated resident/settings data
 *     to produce a working document (populated HTML string).
 *  3. Simulate in-app editor mutations on the working document string
 *     (text replacements, appends, truncation, special-char injection, etc.).
 *  4. Assert that the master template files on disk are byte-for-byte identical
 *     to the pre-render snapshot — i.e. none of the render or "edit" steps
 *     touched the source files.
 *
 * This test does NOT require a DB connection — TemplateEngine is pure
 * string/file processing.
 *
 * Validates: Requirements 5.4, 11.5
 */

require_once __DIR__ . '/../models/TemplateEngine.php';

use PHPUnit\Framework\TestCase;

class Property13MasterTemplateImmutabilityTest extends TestCase
{
    // ----------------------------------------------------------------
    // Constants
    // ----------------------------------------------------------------

    /** All certificate types with their master template paths, relative to project root. */
    private const TEMPLATE_MAP = [
        'Clearance' => 'templates/clearance.php',
        'Residency' => 'templates/residency.php',
        'Indigency' => 'templates/indigency.php',
    ];

    /** Absolute path to the project root (one level up from tests/). */
    private string $projectRoot;

    // ----------------------------------------------------------------
    // Setup
    // ----------------------------------------------------------------

    protected function setUp(): void
    {
        $this->projectRoot = realpath(__DIR__ . '/../');
    }

    // ----------------------------------------------------------------
    // Helper: absolute path to a template file
    // ----------------------------------------------------------------

    private function templatePath(string $relPath): string
    {
        return $this->projectRoot . DIRECTORY_SEPARATOR . $relPath;
    }

    // ----------------------------------------------------------------
    // Helper: snapshot all template files → [type => ['hash'=>..., 'content'=>...]]
    // ----------------------------------------------------------------

    /**
     * @return array<string, array{hash: string, content: string}>
     */
    private function snapshotTemplates(): array
    {
        $snapshot = [];
        foreach (self::TEMPLATE_MAP as $type => $relPath) {
            $absPath = $this->templatePath($relPath);
            $this->assertFileExists($absPath, "Master template file not found: $absPath");
            $content = file_get_contents($absPath);
            $this->assertNotFalse($content, "Could not read master template: $absPath");
            $snapshot[$type] = [
                'hash'    => hash('sha256', $content),
                'content' => $content,
            ];
        }
        return $snapshot;
    }

    // ----------------------------------------------------------------
    // Helper: assert all template files are byte-identical to snapshot
    // ----------------------------------------------------------------

    /**
     * @param array<string, array{hash: string, content: string}> $snapshot
     */
    private function assertTemplatesUnchanged(array $snapshot, int $iter, string $phase): void
    {
        foreach (self::TEMPLATE_MAP as $type => $relPath) {
            $absPath    = $this->templatePath($relPath);
            $nowContent = file_get_contents($absPath);
            $this->assertNotFalse($nowContent, "Could not re-read template after $phase: $absPath");

            $nowHash = hash('sha256', $nowContent);

            $this->assertSame(
                $snapshot[$type]['hash'],
                $nowHash,
                "Iteration $iter [$type] after $phase: master template file is NOT byte-identical "
                . "to pre-run snapshot. File was modified on disk!"
            );

            // Belt-and-suspenders: compare raw bytes too
            $this->assertSame(
                $snapshot[$type]['content'],
                $nowContent,
                "Iteration $iter [$type] after $phase: master template raw content changed!"
            );
        }
    }

    // ----------------------------------------------------------------
    // Random data generators
    // ----------------------------------------------------------------

    private function randomString(int $minLen = 3, int $maxLen = 24): string
    {
        $chars  = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789 ';
        $length = random_int($minLen, $maxLen);
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $result;
    }

    private function randomInt(int $min, int $max): int
    {
        return random_int($min, $max);
    }

    /** @return array<string, string> */
    private function buildRandomData(): array
    {
        return [
            // Core resident fields
            'FULL_NAME'                 => $this->randomString(5, 30),
            'FIRST_NAME'                => $this->randomString(3, 12),
            'LAST_NAME'                 => $this->randomString(3, 12),
            'MIDDLE_NAME'               => $this->randomString(3, 10),
            'ADDRESS'                   => $this->randomString(10, 40),
            'CIVIL_STATUS'              => ['Single', 'Married', 'Widowed', 'Separated'][random_int(0, 3)],
            'AGE'                       => (string) random_int(1, 100),
            'SEX'                       => ['Male', 'Female'][random_int(0, 1)],
            'CITIZENSHIP'               => 'Filipino',
            'BIRTHDATE'                 => '1990-01-01',
            // Date parts
            'DATE'                      => date('F j, Y'),
            'DATE_DAY'                  => (string) random_int(1, 28),
            'DATE_SUFFIX'               => ['st', 'nd', 'rd', 'th'][random_int(0, 3)],
            'DATE_MONTH'                => date('F'),
            'DATE_YEAR'                 => date('Y'),
            // Barangay settings
            'BARANGAY'                  => $this->randomString(5, 20),
            'CAPTAIN_NAME'              => $this->randomString(8, 25),
            'SECRETARY_NAME'            => $this->randomString(8, 25),
            // Certificate meta
            'CERT_NUMBER'               => str_pad((string) random_int(1, 999), 4, '0', STR_PAD_LEFT),
            'CERT_TYPE'                 => 'Clearance',
            'CERT_YEAR'                 => date('Y'),
            // Request-specific
            'PURPOSE'                   => $this->randomString(5, 30),
            'YEARS_OF_RESIDENCY'        => (string) random_int(1, 50),
            'CTA_NUMBER'                => $this->randomString(6, 10),
            'CTA_ISSUED_AT'             => $this->randomString(5, 15),
            'CTA_DATE_ISSUED'           => date('m/d/Y'),
            // Image placeholders — empty path so TemplateEngine resolves to '' (no <img>)
            'PHOTO'                     => '',
            'CHAIRMAN_SIGNATURE'        => '',
            // _SRC tokens (plain strings substituted directly into src="" attributes)
            'BARANGAY_LOGO_SRC'         => '',
            'BAGONG_PILIPINAS_LOGO_SRC' => '',
            'OFFICIAL_SEAL_SRC'         => '',
            'CHAIRMAN_SIGNATURE_SRC'    => '',
            // Deceased / live-in / business fields (may appear in extended templates)
            'DECEASED_FULL_NAME'        => $this->randomString(5, 20),
            'INFORMANT_NAME'            => $this->randomString(5, 20),
            'REQUESTOR_NAME'            => $this->randomString(5, 20),
            'PARTNER_FULL_NAME'         => $this->randomString(5, 20),
            'LIVEIN_SINCE'              => (string) random_int(2000, 2024),
            'ADDRESSEE_NAME'            => $this->randomString(5, 20),
            'ADDRESSEE_TITLE'           => $this->randomString(3, 10),
            'ENDORSEMENT_PURPOSE'       => $this->randomString(5, 20),
            'BUSINESS_TYPE'             => $this->randomString(5, 15),
        ];
    }

    // ----------------------------------------------------------------
    // Helper: simulate various in-app editor mutations on the working doc
    // ----------------------------------------------------------------

    /**
     * Apply a randomly chosen set of editor-like mutations to the working
     * document HTML string. These simulate what a Quill.js session might
     * produce — none of these should ever touch the template files.
     */
    private function simulateEditorEdits(string $workingDoc, int $seed): string
    {
        // Deterministically vary edit type by iteration seed
        $editType = $seed % 7;

        switch ($editType) {
            case 0:
                // Append a paragraph
                return $workingDoc . '<p>' . $this->randomString(10, 40) . '</p>';

            case 1:
                // Replace all occurrences of a common word (simulate text edit)
                return str_replace('legal age', 'legal age (' . random_int(18, 80) . ')', $workingDoc);

            case 2:
                // Truncate the working doc to a partial string (simulate delete)
                $len = (int) (strlen($workingDoc) * 0.9);
                return substr($workingDoc, 0, $len);

            case 3:
                // Inject HTML-special characters into the working doc
                return $workingDoc . '<!-- edited: ' . htmlspecialchars($this->randomString(5, 15), ENT_QUOTES, 'UTF-8') . ' -->';

            case 4:
                // Wrap all content in an extra div (simulate structure change)
                return '<div class="edited">' . $workingDoc . '</div>';

            case 5:
                // Clear entire working doc (simulate "select all + delete" in editor)
                return '';

            case 6:
            default:
                // No edit — working doc returned as-is (verify even no-op is safe)
                return $workingDoc;
        }
    }

    // ----------------------------------------------------------------
    // Property test — 100 iterations, all three template types
    // ----------------------------------------------------------------

    /**
     * Property 13 — Clearance master template remains immutable (100 iterations)
     *
     * For any randomly generated working document produced from the Clearance
     * master template, and any simulated editor edit applied to that working
     * document, the master template file on disk SHALL remain byte-for-byte
     * identical to its pre-render snapshot.
     *
     * Validates: Requirements 5.4, 11.5
     */
    public function testClearanceMasterTemplateIsImmutableAfterEditorSession(): void
    {
        // Feature: barangay-resident-system, Property 13: Editor edits apply only to the working document
        $iterations = 100;
        $snapshot   = $this->snapshotTemplates();

        for ($i = 1; $i <= $iterations; $i++) {
            $data        = $this->buildRandomData();
            $workingDoc  = TemplateEngine::render('Clearance', $data);

            // Assert template files are unchanged after render
            $this->assertTemplatesUnchanged($snapshot, $i, 'render(Clearance)');

            // Simulate editor edits on the working document
            $editedDoc = $this->simulateEditorEdits($workingDoc, $i);

            // The $editedDoc is the working document — use it (simulate finalize)
            $this->assertIsString($editedDoc); // editing produces a string result

            // Assert template files are STILL unchanged after editor simulation
            $this->assertTemplatesUnchanged($snapshot, $i, 'editor-edit(Clearance)');
        }
    }

    /**
     * Property 13 — Residency master template remains immutable (100 iterations)
     *
     * Validates: Requirements 5.4, 11.5
     */
    public function testResidencyMasterTemplateIsImmutableAfterEditorSession(): void
    {
        // Feature: barangay-resident-system, Property 13: Editor edits apply only to the working document
        $iterations = 100;
        $snapshot   = $this->snapshotTemplates();

        for ($i = 1; $i <= $iterations; $i++) {
            $data        = $this->buildRandomData();
            $workingDoc  = TemplateEngine::render('Residency', $data);

            $this->assertTemplatesUnchanged($snapshot, $i, 'render(Residency)');

            $editedDoc = $this->simulateEditorEdits($workingDoc, $i);
            $this->assertIsString($editedDoc);

            $this->assertTemplatesUnchanged($snapshot, $i, 'editor-edit(Residency)');
        }
    }

    /**
     * Property 13 — Indigency master template remains immutable (100 iterations)
     *
     * Validates: Requirements 5.4, 11.5
     */
    public function testIndigencyMasterTemplateIsImmutableAfterEditorSession(): void
    {
        // Feature: barangay-resident-system, Property 13: Editor edits apply only to the working document
        $iterations = 100;
        $snapshot   = $this->snapshotTemplates();

        for ($i = 1; $i <= $iterations; $i++) {
            $data        = $this->buildRandomData();
            $workingDoc  = TemplateEngine::render('Indigency', $data);

            $this->assertTemplatesUnchanged($snapshot, $i, 'render(Indigency)');

            $editedDoc = $this->simulateEditorEdits($workingDoc, $i);
            $this->assertIsString($editedDoc);

            $this->assertTemplatesUnchanged($snapshot, $i, 'editor-edit(Indigency)');
        }
    }

    // ----------------------------------------------------------------
    // Edge cases
    // ----------------------------------------------------------------

    /**
     * Edge case: concurrent render calls across all template types leave
     * all template files unchanged.
     *
     * Simulates a scenario where multiple issuances happen back-to-back in
     * the same request cycle. All master template files must remain untouched.
     *
     * Validates: Requirements 5.4, 11.5
     */
    public function testAllTemplatesRemainingImmutableAcrossMultipleTypes(): void
    {
        // Feature: barangay-resident-system, Property 13: Editor edits apply only to the working document
        $snapshot = $this->snapshotTemplates();
        $types    = array_keys(self::TEMPLATE_MAP);

        for ($i = 1; $i <= 100; $i++) {
            // Pick a random template type each iteration
            $type       = $types[random_int(0, count($types) - 1)];
            $data       = $this->buildRandomData();
            $workingDoc = TemplateEngine::render($type, $data);
            $editedDoc  = $this->simulateEditorEdits($workingDoc, $i);

            $this->assertIsString($editedDoc);
            $this->assertTemplatesUnchanged($snapshot, $i, "random-type($type)");
        }
    }

    /**
     * Edge case: rendering with an empty data array does not alter template files.
     *
     * Even when TemplateEngine cannot find any values to substitute, the
     * source template files must remain untouched on disk.
     *
     * Validates: Requirements 5.4, 11.5
     */
    public function testEmptyDataRenderDoesNotModifyTemplateFiles(): void
    {
        // Feature: barangay-resident-system, Property 13: Editor edits apply only to the working document
        $snapshot = $this->snapshotTemplates();

        foreach (array_keys(self::TEMPLATE_MAP) as $type) {
            // Empty data — all tokens resolve to ''
            TemplateEngine::render($type, []);
            $this->assertTemplatesUnchanged($snapshot, 0, "empty-data-render($type)");
        }
    }

    /**
     * Edge case: rendering with data containing characters that could be used
     * for path traversal or shell injection does not modify template files.
     *
     * Validates: Requirements 5.4, 11.5
     */
    public function testMaliciousDataDoesNotModifyTemplateFiles(): void
    {
        // Feature: barangay-resident-system, Property 13: Editor edits apply only to the working document
        $snapshot = $this->snapshotTemplates();

        $maliciousValues = [
            '../templates/clearance.php',
            '"; file_put_contents("pwned.php","<?php phpinfo();"); //',
            '{{FULL_NAME}}',          // recursive placeholder injection attempt
            str_repeat('A', 10000),   // very long string
            "\0\r\n",                 // null bytes and CRLF
            '<script>document.write("x")</script>',
        ];

        foreach (array_keys(self::TEMPLATE_MAP) as $type) {
            foreach ($maliciousValues as $evil) {
                $data = $this->buildRandomData();
                $data['FULL_NAME'] = $evil;
                $data['PURPOSE']   = $evil;
                $data['ADDRESS']   = $evil;

                TemplateEngine::render($type, $data);
                $this->assertTemplatesUnchanged($snapshot, 0, "malicious-data-render($type)");
            }
        }
    }
}
