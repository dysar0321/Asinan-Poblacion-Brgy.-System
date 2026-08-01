<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 20: Settings persistence and application

/**
 * Property 20: Settings persistence and application
 *
 * For any set of barangay settings values (name, captain, secretary, logo path,
 * seal path, signature path), saving them and then retrieving them SHALL return
 * the same values. Rendering any certificate or report SHALL include those values
 * in the output.
 *
 * Testing strategy:
 *  - For each of 100 iterations, generate random values for all 6 settings keys.
 *  - Call Settings::set($key, $value) for each key.
 *  - Assert Settings::get($key) and Settings::getAll() return the same values
 *    (round-trip check).
 *  - Build a TemplateEngine data array from those settings and render an Indigency
 *    certificate; assert the captain_name and secretary_name values (from settings)
 *    appear in the rendered HTML (Req 9.2).
 *  - Restore original settings values after each iteration.
 *
 * Validates: Requirements 9.1, 9.2, 9.3
 */

require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../models/TemplateEngine.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property20SettingsPersistenceTest extends TestCase
{
    // ----------------------------------------------------------------
    // All 6 settings keys under test
    // ----------------------------------------------------------------

    private const SETTINGS_KEYS = [
        'barangay_name',
        'captain_name',
        'secretary_name',
        'barangay_logo_path',
        'official_seal_path',
        'chairman_signature_path',
    ];

    private static PDO $db;

    // ----------------------------------------------------------------
    // Bootstrap: connect to test DB, ensure settings table exists
    // ----------------------------------------------------------------

    public static function setUpBeforeClass(): void
    {
        self::$db = TestDatabase::connect();

        // Ensure the settings table exists (matches schema.sql definition)
        self::$db->exec('
            CREATE TABLE IF NOT EXISTS settings (
                `key`   VARCHAR(50) PRIMARY KEY,
                `value` TEXT
            ) ENGINE=InnoDB
        ');

        DatabaseTestHelper::overrideInstance(self::$db);
    }

    // ----------------------------------------------------------------
    // Per-test setup: re-inject the test PDO and flush the static cache
    // ----------------------------------------------------------------

    protected function setUp(): void
    {
        DatabaseTestHelper::overrideInstance(self::$db);
        $this->clearSettingsCache();
    }

    // ----------------------------------------------------------------
    // Teardown: reset DB singleton so production code is unaffected
    // ----------------------------------------------------------------

    public static function tearDownAfterClass(): void
    {
        DatabaseTestHelper::resetInstance();
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    /**
     * Flush the private static $cache on the Settings class via Reflection
     * so that each read goes to the real DB instead of a stale in-memory value.
     */
    private function clearSettingsCache(): void
    {
        $ref  = new ReflectionClass(Settings::class);
        $prop = $ref->getProperty('cache');
        $prop->setAccessible(true);
        $prop->setValue(null, []);
    }

    /**
     * Generate a random alphanumeric string suitable for a settings value.
     * Path-type keys get a plausible fake path; name-type keys get a name string.
     */
    private function randomSettingsValue(string $key): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

        if (str_contains($key, '_path')) {
            // Fake path like "assets/uploads/abc12345.jpg"
            $filename = '';
            for ($i = 0; $i < 8; $i++) {
                $filename .= $chars[random_int(0, strlen($chars) - 1)];
            }
            return 'assets/uploads/' . $filename . '.jpg';
        }

        // Random name/label — 6 to 20 chars
        $length = random_int(6, 20);
        $value  = '';
        for ($i = 0; $i < $length; $i++) {
            $value .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $value;
    }

    /**
     * Save the current values of all 6 keys from the DB so we can restore
     * them after each iteration.
     *
     * @return array<string, string|null>
     */
    private function snapshotCurrentSettings(): array
    {
        $snapshot = [];
        foreach (self::SETTINGS_KEYS as $key) {
            $this->clearSettingsCache();
            $snapshot[$key] = Settings::get($key);
        }
        return $snapshot;
    }

    /**
     * Restore settings to a previously saved snapshot.
     *
     * @param array<string, string|null> $snapshot
     */
    private function restoreSettings(array $snapshot): void
    {
        foreach ($snapshot as $key => $value) {
            if ($value !== null) {
                Settings::set($key, $value);
            } else {
                // Row did not exist before — remove it so we leave no trace
                self::$db->prepare("DELETE FROM settings WHERE `key` = ?")->execute([$key]);
            }
        }
        $this->clearSettingsCache();
    }

    /**
     * Build the minimal TemplateEngine data array needed to render an Indigency
     * certificate, incorporating the supplied settings values.
     *
     * Only fields that appear as {{PLACEHOLDER}} tokens in the Indigency template
     * are required; the rest are set to empty strings so no tokens remain.
     *
     * @param array<string, string> $settings  Key-value pairs from settings table
     * @return array<string, string>
     */
    private function buildIndigencyData(array $settings): array
    {
        return [
            // Resident fields used in the Indigency template
            'FULL_NAME'                  => 'Test Resident Name',
            'ADDRESS'                    => '123 Test St., Brgy. Test',
            'PURPOSE'                    => 'Testing',
            // Date parts (required by the template)
            'DATE'                       => date('F j, Y'),
            'DATE_DAY'                   => date('j'),
            'DATE_SUFFIX'                => 'th',
            'DATE_MONTH'                 => date('F'),
            'DATE_YEAR'                  => date('Y'),
            'CERT_YEAR'                  => date('Y'),
            // Settings-sourced fields mapped from settings keys to template tokens
            'CAPTAIN_NAME'               => $settings['captain_name']               ?? '',
            'SECRETARY_NAME'             => $settings['secretary_name']             ?? '',
            // _SRC tokens used in src="" attributes — set to empty to avoid img tags
            'BARANGAY_LOGO_SRC'          => '',
            'BAGONG_PILIPINAS_LOGO_SRC'  => '',
            'OFFICIAL_SEAL_SRC'          => '',
            'CHAIRMAN_SIGNATURE_SRC'     => '',
            // Image placeholders handled by TemplateEngine::$imagePlaceholders
            'PHOTO'                      => '',
            'CHAIRMAN_SIGNATURE'         => '',
        ];
    }

    // ----------------------------------------------------------------
    // Property 20 — main property test: 100 iterations
    // ----------------------------------------------------------------

    /**
     * Property 20 (100 iterations):
     *
     * For any set of random barangay settings values:
     *  (a) Settings::get($key) after Settings::set($key, $value) SHALL return
     *      the exact value that was set (single-key round-trip).
     *  (b) Settings::getAll() SHALL include every key with its exact set value
     *      (bulk retrieval round-trip).
     *  (c) Rendering an Indigency certificate with those settings SHALL include
     *      captain_name and secretary_name in the rendered HTML output (Req 9.2).
     *
     * Validates: Requirements 9.1, 9.2, 9.3
     */
    public function testSettingsPersistenceAndApplicationRoundTrip(): void
    {
        // Feature: barangay-resident-system, Property 20: Settings persistence and application
        $iterations = 100;

        for ($i = 1; $i <= $iterations; $i++) {

            // ── Arrange: snapshot originals & generate random values ──────────
            $originalSnapshot = $this->snapshotCurrentSettings();

            $randomValues = [];
            foreach (self::SETTINGS_KEYS as $key) {
                $randomValues[$key] = $this->randomSettingsValue($key);
            }

            // ── Act (a): set each key ─────────────────────────────────────────
            foreach ($randomValues as $key => $value) {
                Settings::set($key, $value);
            }

            // ── Assert (a): single-key get round-trip ─────────────────────────
            foreach ($randomValues as $key => $expectedValue) {
                $this->clearSettingsCache();
                $retrieved = Settings::get($key);

                $this->assertSame(
                    $expectedValue,
                    $retrieved,
                    "Iteration $i: Settings::get('$key') should return the value that was set"
                );
            }

            // ── Assert (b): getAll() round-trip ───────────────────────────────
            $this->clearSettingsCache();
            $allSettings = Settings::getAll();

            foreach ($randomValues as $key => $expectedValue) {
                $this->assertArrayHasKey(
                    $key,
                    $allSettings,
                    "Iteration $i: Settings::getAll() must include key '$key'"
                );
                $this->assertSame(
                    $expectedValue,
                    $allSettings[$key],
                    "Iteration $i: Settings::getAll()['$key'] should return the value that was set"
                );
            }

            // ── Assert (c): rendered certificate includes settings values ─────
            // Build data array with the freshly stored settings values.
            // captain_name and secretary_name appear verbatim in the Indigency
            // template as {{CAPTAIN_NAME}} and {{SECRETARY_NAME}}.
            $certData = $this->buildIndigencyData($randomValues);
            $html     = TemplateEngine::render('Indigency', $certData);

            $escapedCaptain   = htmlspecialchars($randomValues['captain_name'],   ENT_QUOTES, 'UTF-8');
            $escapedSecretary = htmlspecialchars($randomValues['secretary_name'], ENT_QUOTES, 'UTF-8');

            $this->assertStringContainsString(
                $escapedCaptain,
                $html,
                "Iteration $i: rendered Indigency certificate must include captain_name from settings (Req 9.2)"
            );

            $this->assertStringContainsString(
                $escapedSecretary,
                $html,
                "Iteration $i: rendered Indigency certificate must include secretary_name from settings (Req 9.2)"
            );

            // ── Cleanup: restore original settings values ─────────────────────
            $this->restoreSettings($originalSnapshot);
        }
    }

    // ----------------------------------------------------------------
    // Edge cases
    // ----------------------------------------------------------------

    /**
     * Edge case: updating the same key twice preserves the latest value.
     *
     * Settings::set() uses INSERT ... ON DUPLICATE KEY UPDATE, so successive
     * writes to the same key must overwrite — not duplicate — the row.
     *
     * Validates: Requirements 9.1
     */
    public function testOverwriteRetainsLatestValue(): void
    {
        $key          = 'barangay_name';
        $originalVal  = Settings::get($key);

        $firstValue  = 'BarangayFirst_' . random_int(1000, 9999);
        $secondValue = 'BarangaySecond_' . random_int(1000, 9999);

        Settings::set($key, $firstValue);
        $this->clearSettingsCache();
        $this->assertSame($firstValue, Settings::get($key), 'First write must persist');

        Settings::set($key, $secondValue);
        $this->clearSettingsCache();
        $this->assertSame($secondValue, Settings::get($key), 'Second write must overwrite the first');

        // Restore
        if ($originalVal !== null) {
            Settings::set($key, $originalVal);
        }
        $this->clearSettingsCache();
    }

    /**
     * Edge case: all six keys can be stored and retrieved independently without
     * cross-contamination.
     *
     * Writing a value to 'captain_name' must not change 'secretary_name', etc.
     *
     * Validates: Requirements 9.1
     */
    public function testSettingKeysDoNotCrossContaminate(): void
    {
        $snapshot = $this->snapshotCurrentSettings();

        // Set every key to a unique sentinel value
        $sentinels = [];
        foreach (self::SETTINGS_KEYS as $idx => $key) {
            $sentinels[$key] = 'Sentinel_' . $idx . '_' . random_int(1000, 9999);
            Settings::set($key, $sentinels[$key]);
        }

        // Read them all back and confirm no cross-contamination
        foreach ($sentinels as $key => $expected) {
            $this->clearSettingsCache();
            $this->assertSame(
                $expected,
                Settings::get($key),
                "Key '$key' should not have been overwritten by writes to other keys"
            );
        }

        // Restore
        $this->restoreSettings($snapshot);
    }

    /**
     * Edge case: a settings value containing HTML-special characters survives
     * the DB round-trip without modification.
     *
     * The DB must store and return the raw string; htmlspecialchars() is only
     * applied at render time by TemplateEngine, not by Settings::set/get.
     *
     * Validates: Requirements 9.1
     */
    public function testSettingsValueWithSpecialCharsRoundTrip(): void
    {
        $key          = 'captain_name';
        $originalVal  = Settings::get($key);

        $specialValue = "O'Brien & \"Santos\" <Jr.>";

        Settings::set($key, $specialValue);
        $this->clearSettingsCache();

        $retrieved = Settings::get($key);
        $this->assertSame(
            $specialValue,
            $retrieved,
            'Settings round-trip must preserve HTML-special characters unmodified in the DB'
        );

        // Confirm TemplateEngine escapes it correctly at render time
        $certData = $this->buildIndigencyData(['captain_name' => $specialValue, 'secretary_name' => 'TestSecretary']);
        $html     = TemplateEngine::render('Indigency', $certData);

        $this->assertStringContainsString(
            htmlspecialchars($specialValue, ENT_QUOTES, 'UTF-8'),
            $html,
            'Rendered certificate must contain the HTML-escaped form of the captain_name with special characters'
        );
        $this->assertStringNotContainsString(
            $specialValue,
            $html,
            'Raw unescaped captain_name with HTML-special chars must not appear verbatim in rendered output'
        );

        // Restore
        if ($originalVal !== null) {
            Settings::set($key, $originalVal);
        }
        $this->clearSettingsCache();
    }

    /**
     * Edge case: getAll() returns ALL six keys (not a partial result).
     *
     * After setting all six keys, getAll() must contain every one of them.
     *
     * Validates: Requirements 9.1
     */
    public function testGetAllReturnsAllSixKeys(): void
    {
        $snapshot = $this->snapshotCurrentSettings();

        // Ensure every key has a value
        $testValues = [];
        foreach (self::SETTINGS_KEYS as $key) {
            $testValues[$key] = 'AllKeysTest_' . random_int(100, 999);
            Settings::set($key, $testValues[$key]);
        }

        $this->clearSettingsCache();
        $all = Settings::getAll();

        foreach (self::SETTINGS_KEYS as $key) {
            $this->assertArrayHasKey(
                $key,
                $all,
                "Settings::getAll() must include the key '$key'"
            );
            $this->assertSame(
                $testValues[$key],
                $all[$key],
                "Settings::getAll()['$key'] must equal the value that was set"
            );
        }

        $this->restoreSettings($snapshot);
    }
}
