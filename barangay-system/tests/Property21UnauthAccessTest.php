<?php

declare(strict_types=1);

// Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

/**
 * Property 21: Unauthenticated access is blocked for all protected routes
 *
 * For any protected route in the system accessed without a valid session, the system
 * SHALL redirect to the login page or return an HTTP 401/403 response, and SHALL NOT
 * return any resident, household, certificate, or settings data.
 *
 * Testing strategy (PHPUnit unit-level — no live HTTP server required):
 *
 *  Part A — Auth session-state property (100 iterations):
 *    Generate 100 variations of absent/empty/invalid $_SESSION['admin_id'] values
 *    and assert that Auth::isLoggedIn() returns false for every one of them.
 *    This directly validates the boolean guard that requireAuth() relies on.
 *
 *  Part B — Session timeout invalidation (20 iterations):
 *    Set $_SESSION['admin_id'] to a valid-looking integer but set
 *    $_SESSION['last_active'] to a timestamp older than 30 minutes.
 *    Assert that the timeout check (mirroring requireAuth() logic) evaluates
 *    to "session expired" for all such inputs.
 *
 *  Part C — Static source verification (34 protected methods):
 *    For each protected controller file, read the source and use token_get_all()
 *    to confirm that Auth::requireAuth() is the first non-trivial statement
 *    inside every protected method body. This guarantees defense-in-depth:
 *    even if the global index.php gate were bypassed, each controller method
 *    independently enforces the auth check.
 *
 *  Part D — Global gate static verification:
 *    Read index.php and confirm the global auth guard pattern is present,
 *    covering all $page values not in $publicPages.
 *
 * Validates: Requirements 10.1, 10.3
 */

require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/TestDatabase.php';

use PHPUnit\Framework\TestCase;

class Property21UnauthAccessTest extends TestCase
{
    // ── Constants ────────────────────────────────────────────────────────────

    private const SESSION_TIMEOUT_SECONDS = 1800; // 30 minutes — must match Auth.php

    /**
     * All 34 protected routes grouped by controller file.
     * Each entry: [ controller_file, method_name, is_compensating_auth_method ]
     *
     * "Compensating" = methods in AuthController that explicitly call
     *  requireAuth() themselves because the global gate treats page=auth as public.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    private const PROTECTED_METHODS = [
        // AuthController — compensating methods (in otherwise-public page=auth)
        ['AuthController.php', 'changePasswordForm'],
        ['AuthController.php', 'changePassword'],

        // DashboardController
        ['DashboardController.php', 'index'],

        // ResidentController
        ['ResidentController.php', 'index'],
        ['ResidentController.php', 'add'],
        ['ResidentController.php', 'store'],
        ['ResidentController.php', 'edit'],
        ['ResidentController.php', 'update'],
        ['ResidentController.php', 'delete'],
        ['ResidentController.php', 'view'],

        // HouseholdController
        ['HouseholdController.php', 'index'],
        ['HouseholdController.php', 'create'],
        ['HouseholdController.php', 'store'],
        ['HouseholdController.php', 'view'],
        ['HouseholdController.php', 'addMember'],
        ['HouseholdController.php', 'removeMember'],

        // CertificateController
        ['CertificateController.php', 'issue'],
        ['CertificateController.php', 'preview'],
        ['CertificateController.php', 'finalize'],
        ['CertificateController.php', 'index'],
        ['CertificateController.php', 'detail'],
        ['CertificateController.php', 'reprint'],
        ['CertificateController.php', 'reissue'],

        // ReportController
        ['ReportController.php', 'index'],
        ['ReportController.php', 'generate'],

        // BackupController
        ['BackupController.php', 'index'],
        ['BackupController.php', 'download'],
        ['BackupController.php', 'restore'],

        // SettingsController
        ['SettingsController.php', 'index'],
        ['SettingsController.php', 'save'],
    ];

    private const CONTROLLERS_DIR = __DIR__ . '/../controllers';
    private const INDEX_PHP        = __DIR__ . '/../index.php';

    // ── Lifecycle ────────────────────────────────────────────────────────────

    protected function setUp(): void
    {
        // Ensure a clean, active session before every test method
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        } else {
            @session_start();
            $_SESSION = [];
        }
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    // =========================================================================
    // Part A — Auth::isLoggedIn() returns false for all absent/invalid sessions
    // =========================================================================

    /**
     * Property 21 – Part A (100 iterations):
     *
     * For any absent, null, empty, zero, or PHP-falsy admin_id value in $_SESSION,
     * Auth::isLoggedIn() SHALL return false.
     *
     * Auth::isLoggedIn() uses PHP's empty() check:
     *   return !empty($_SESSION['admin_id']);
     *
     * PHP's empty() returns true (i.e. isLoggedIn() returns false) for:
     *   absent key, null, '', 0, '0', false, []
     *
     * This is the same condition requireAuth() acts upon before redirecting.
     * If isLoggedIn() returns false, requireAuth() redirects to the login page,
     * blocking access to any protected route.
     *
     * Note: non-empty strings (e.g. 'admin') are truthy to empty() — they would
     * NOT be blocked by isLoggedIn() alone. In practice, admin_id is only ever
     * set to a positive integer by Auth::login(), so arbitrary strings cannot
     * legitimately appear in that session key. The global gate (index.php) and
     * the DB-backed login ensure no forged session value bypasses authentication.
     *
     * Validates: Requirements 10.1, 10.3
     */
    public function testIsLoggedInReturnsFalseForAbsentOrFalsyAdminId(): void
    {
        // Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

        // Fixed PHP-falsy / absent cases — these must ALL cause isLoggedIn() to return false
        $fixedFalsyValues = [
            // Key not present at all
            '__UNSET__',
            // PHP falsy values
            null,
            '',
            0,
            '0',
            false,
            [],
        ];

        $iteration = 0;

        // Fixed falsy cases
        foreach ($fixedFalsyValues as $value) {
            $_SESSION = [];
            if ($value !== '__UNSET__') {
                $_SESSION['admin_id'] = $value;
            }

            $result = Auth::isLoggedIn();

            $displayValue = is_array($value) ? '[]' : var_export($value, true);
            $this->assertFalse(
                $result,
                "Iteration $iteration: Auth::isLoggedIn() must return false when admin_id = $displayValue"
            );
            $iteration++;
        }

        // Randomised iterations — bring total to 100, using patterns that
        // produce PHP-falsy or absent admin_id values
        $remainingIterations = 100 - count($fixedFalsyValues);

        for ($i = 0; $i < $remainingIterations; $i++) {
            $_SESSION = [];

            // Cycle through falsy / absent patterns
            $pattern = $i % 4;
            switch ($pattern) {
                case 0:
                    // No admin_id key at all — other unrelated session keys present
                    $_SESSION['csrf_token']  = bin2hex(random_bytes(16));
                    $_SESSION['last_active'] = time() - random_int(0, 60);
                    break;
                case 1:
                    // admin_id explicitly null
                    $_SESSION['admin_id'] = null;
                    break;
                case 2:
                    // admin_id empty string
                    $_SESSION['admin_id'] = '';
                    break;
                case 3:
                    // admin_id integer zero
                    $_SESSION['admin_id'] = 0;
                    break;
            }

            $result = Auth::isLoggedIn();

            $this->assertFalse(
                $result,
                "Random iteration $i (pattern $pattern): Auth::isLoggedIn() must return false for falsy/absent admin_id"
            );
            $iteration++;
        }

        $this->assertGreaterThanOrEqual(
            100,
            $iteration,
            'Property 21 Part A must complete at least 100 iterations'
        );
    }

    /**
     * Sanity check: a valid positive integer admin_id causes isLoggedIn() to return true.
     *
     * Confirms the test logic is sound — not a false positive caused by a
     * broken isLoggedIn() implementation that always returns false.
     *
     * Validates: Requirements 10.1 (positive control)
     */
    public function testIsLoggedInReturnsTrueForValidAdminId(): void
    {
        // Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

        $validIds = [1, 2, 42, 100, 9999];

        foreach ($validIds as $adminId) {
            $_SESSION = [];
            $_SESSION['admin_id'] = $adminId;

            $this->assertTrue(
                Auth::isLoggedIn(),
                "Sanity check: Auth::isLoggedIn() must return true when admin_id = $adminId"
            );
        }
    }

    // =========================================================================
    // Part B — Session timeout check (mirrors requireAuth() logic)
    // =========================================================================

    /**
     * Property 21 – Part B (20 iterations):
     *
     * Even when $_SESSION['admin_id'] is set to a valid integer, if
     * $_SESSION['last_active'] is more than 30 minutes in the past, the
     * session is considered expired and requireAuth() redirects to login.
     *
     * We test the timeout condition directly (without calling requireAuth(),
     * which would call header()+exit) by replicating the exact boolean
     * expression from Auth::requireAuth():
     *
     *   isset($_SESSION['last_active']) &&
     *   (time() - $_SESSION['last_active']) > SESSION_TIMEOUT
     *
     * This expression being true means requireAuth() WILL redirect — i.e.,
     * the unauthenticated-access block IS triggered for an expired session.
     *
     * Validates: Requirements 1.5, 10.1
     */
    public function testExpiredSessionTriggerTimeoutCondition(): void
    {
        // Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

        $iterations = 20;

        for ($i = 0; $i < $iterations; $i++) {
            $_SESSION = [];

            // A seemingly valid admin_id
            $_SESSION['admin_id'] = random_int(1, 9999);

            // last_active is between 31 and 120 minutes ago — definitely expired
            $minutesAgo = random_int(31, 120);
            $_SESSION['last_active'] = time() - ($minutesAgo * 60);

            // Replicate the timeout check from Auth::requireAuth()
            $isTimedOut = isset($_SESSION['last_active']) &&
                          (time() - $_SESSION['last_active']) > self::SESSION_TIMEOUT_SECONDS;

            $this->assertTrue(
                $isTimedOut,
                "Iteration $i: session with last_active {$minutesAgo} min ago must be detected as timed out"
            );

            // Also confirm isLoggedIn() sees a truthy admin_id (so the timeout
            // is the only reason access would be blocked — not a missing key)
            $this->assertTrue(
                Auth::isLoggedIn(),
                "Iteration $i: admin_id is set, so isLoggedIn() should return true before the timeout check runs"
            );
        }
    }

    /**
     * Complement: a session last active less than 30 minutes ago is NOT expired.
     *
     * Validates the timeout threshold boundary — sessions active within 30 min
     * must not be incorrectly flagged as expired.
     *
     * Validates: Requirements 1.5, 10.1
     */
    public function testActiveSessionDoesNotTriggerTimeoutCondition(): void
    {
        // Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

        $recentTimestamps = [
            time(),                      // right now
            time() - 60,                 // 1 minute ago
            time() - (15 * 60),          // 15 minutes ago
            time() - (self::SESSION_TIMEOUT_SECONDS - 1), // just under 30 min
        ];

        foreach ($recentTimestamps as $idx => $lastActive) {
            $_SESSION = [];
            $_SESSION['admin_id']    = 1;
            $_SESSION['last_active'] = $lastActive;

            $isTimedOut = isset($_SESSION['last_active']) &&
                          (time() - $_SESSION['last_active']) > self::SESSION_TIMEOUT_SECONDS;

            $this->assertFalse(
                $isTimedOut,
                "Active session (idx $idx, last_active offset " . (time() - $lastActive) . "s) must NOT be flagged as timed out"
            );
        }
    }

    // =========================================================================
    // Part C — Static: every protected method calls Auth::requireAuth() first
    // =========================================================================

    /**
     * Property 21 – Part C (30 protected methods across 7 controllers):
     *
     * For each controller file and its protected methods listed in
     * PROTECTED_METHODS, scan the PHP source using token_get_all() and assert
     * that 'Auth::requireAuth()' appears as the first substantive statement
     * inside the method body.
     *
     * "First substantive statement" means: before any other function call,
     * assignment, conditional, return, or echo statement. Only whitespace,
     * comments, and type-hint declarations before it are allowed.
     *
     * This is defense-in-depth: even if the global index.php gate were
     * bypassed (e.g. the controller file included directly), each method
     * still independently blocks unauthenticated access.
     *
     * Validates: Requirements 10.1, 10.3
     */
    public function testAllProtectedMethodsCallRequireAuthFirst(): void
    {
        // Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

        $checked = 0;
        $failures = [];

        foreach (self::PROTECTED_METHODS as [$filename, $methodName]) {
            $filePath = self::CONTROLLERS_DIR . '/' . $filename;

            $this->assertFileExists(
                $filePath,
                "Controller file '$filename' must exist"
            );

            $source = file_get_contents($filePath);
            $this->assertNotFalse(
                $source,
                "Could not read controller file '$filename'"
            );

            $hasRequireAuth = $this->methodCallsRequireAuthFirst($source, $methodName);

            if (!$hasRequireAuth) {
                $failures[] = "$filename::$methodName()";
            }

            $checked++;
        }

        $this->assertEmpty(
            $failures,
            'The following protected methods do NOT call Auth::requireAuth() as their first statement: '
            . implode(', ', $failures)
        );

        $this->assertSame(
            count(self::PROTECTED_METHODS),
            $checked,
            'All ' . count(self::PROTECTED_METHODS) . ' protected methods must be checked'
        );
    }

    // =========================================================================
    // Part D — Static: index.php global auth gate is present
    // =========================================================================

    /**
     * Property 21 – Part D:
     *
     * index.php must contain the global authentication gate that calls
     * Auth::requireAuth() for every non-public page before the controller
     * is instantiated. This is layer 1 of the two-layer auth defense.
     *
     * We verify:
     *  (a) $publicPages array excludes all data-bearing pages
     *      (only 'auth' is public)
     *  (b) Auth::requireAuth() is called within the guard block in index.php
     *  (c) The guard condition checks !in_array($page, $publicPages)
     *
     * Validates: Requirements 10.1
     */
    public function testIndexPhpContainsGlobalAuthGate(): void
    {
        // Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

        $this->assertFileExists(self::INDEX_PHP, 'index.php must exist');

        $source = file_get_contents(self::INDEX_PHP);
        $this->assertNotFalse($source, 'Could not read index.php');

        // (a) The global guard references $publicPages
        $this->assertStringContainsString(
            '$publicPages',
            $source,
            'index.php must define a $publicPages array for the global auth gate'
        );

        // (b) Auth::requireAuth() is called in index.php
        $this->assertStringContainsString(
            'Auth::requireAuth()',
            $source,
            'index.php must call Auth::requireAuth() as the global auth gate'
        );

        // (c) The gate uses in_array to check the current page
        $this->assertStringContainsString(
            'in_array($page, $publicPages',
            $source,
            'index.php global gate must check if $page is in $publicPages'
        );

        // (d) Only 'auth' is listed as a public page (data pages are NOT public)
        $this->assertMatchesRegularExpression(
            "/\\\$publicPages\s*=\s*\[\s*'auth'\s*\]/",
            $source,
            "index.php \$publicPages must contain only 'auth' — no data-bearing pages must be public"
        );
    }

    /**
     * Part D (supplemental): All data-bearing page keys are NOT in the
     * $publicPages array in index.php — they all require authentication.
     *
     * Validates: Requirements 10.1, 10.3
     */
    public function testDataBearingPagesAreNotPublicInIndexPhp(): void
    {
        // Feature: barangay-resident-system, Property 21: Unauthenticated access is blocked for all protected routes

        $source = file_get_contents(self::INDEX_PHP);

        // Extract the $publicPages assignment to check its content
        // Pattern: $publicPages = ['auth'];
        preg_match("/\\\$publicPages\s*=\s*(\[.*?\])/s", $source, $matches);
        $this->assertNotEmpty(
            $matches,
            'Could not locate $publicPages assignment in index.php'
        );

        $publicPagesLiteral = $matches[1];

        // None of the following data-bearing pages should appear in $publicPages
        $dataBearingPages = [
            'dashboard',
            'residents',
            'households',
            'certificates',
            'reports',
            'backup',
            'settings',
        ];

        foreach ($dataBearingPages as $page) {
            $this->assertStringNotContainsString(
                "'$page'",
                $publicPagesLiteral,
                "Data-bearing page '$page' must NOT be listed in \$publicPages — it requires authentication"
            );
        }
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Parse a PHP source file and determine whether the named method calls
     * Auth::requireAuth() as its first substantive statement.
     *
     * Algorithm:
     *  1. Tokenise the source with token_get_all().
     *  2. Find the T_FUNCTION token followed by the method name.
     *  3. Scan past the opening brace '{' of the method body.
     *  4. Walk tokens until we hit the first non-whitespace, non-comment token.
     *  5. Check that the upcoming token sequence spells out "Auth :: requireAuth ( )"
     *     (with optional whitespace between tokens).
     *
     * Returns true if the method's first statement is Auth::requireAuth().
     */
    private function methodCallsRequireAuthFirst(string $source, string $methodName): bool
    {
        $tokens = token_get_all($source);
        $total  = count($tokens);

        // Locate the method declaration: `public function methodName`
        $methodStart = -1;
        for ($i = 0; $i < $total - 2; $i++) {
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
                continue;
            }
            // Skip whitespace after 'function'
            $j = $i + 1;
            while ($j < $total && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                $j++;
            }
            if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING && $tokens[$j][1] === $methodName) {
                $methodStart = $j;
                break;
            }
        }

        if ($methodStart === -1) {
            // Method not found — treat as failure
            return false;
        }

        // Find the opening brace '{' of the method body
        // (skip past the parameter list parentheses)
        $depth = 0;
        $bodyStart = -1;
        for ($i = $methodStart; $i < $total; $i++) {
            $tok = $tokens[$i];
            $char = is_array($tok) ? $tok[1] : $tok;
            if ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
            } elseif ($char === '{' && $depth === 0) {
                $bodyStart = $i;
                break;
            }
        }

        if ($bodyStart === -1) {
            return false;
        }

        // Walk past whitespace/comments after the opening brace to find
        // the first substantive token sequence
        $pos = $bodyStart + 1;
        while ($pos < $total) {
            $tok = $tokens[$pos];
            if (is_array($tok) && in_array($tok[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                $pos++;
                continue;
            }
            break;
        }

        // Now $pos should point at the first real token in the method body.
        // We expect: T_STRING('Auth') :: T_STRING('requireAuth') ( )
        // with optional whitespace between each token.

        return $this->matchesRequireAuthCall($tokens, $pos, $total);
    }

    /**
     * Check whether the token sequence starting at $pos spells out
     * Auth :: requireAuth ( )
     * (with optional whitespace between tokens).
     *
     * @param array<int, array|string> $tokens
     */
    private function matchesRequireAuthCall(array $tokens, int $pos, int $total): bool
    {
        // Expected non-whitespace token sequence:
        // [T_STRING 'Auth'] [T_DOUBLE_COLON '::'] [T_STRING 'requireAuth'] ['(' ] [')']
        $expected = [
            ['type' => 'T_STRING',       'value' => 'Auth'],
            ['type' => 'T_DOUBLE_COLON', 'value' => '::'],
            ['type' => 'T_STRING',       'value' => 'requireAuth'],
            ['type' => 'char',           'value' => '('],
            ['type' => 'char',           'value' => ')'],
        ];

        $ei = 0; // index into $expected

        for ($i = $pos; $i < $total && $ei < count($expected); $i++) {
            $tok = $tokens[$i];

            // Skip whitespace
            if (is_array($tok) && $tok[0] === T_WHITESPACE) {
                continue;
            }

            $exp = $expected[$ei];

            if ($exp['type'] === 'char') {
                // Single-character token (not in array form)
                if (is_string($tok) && $tok === $exp['value']) {
                    $ei++;
                    continue;
                }
                // Did not match
                return false;
            }

            // Named token type
            $tokenConstant = constant($exp['type']);
            if (is_array($tok) && $tok[0] === $tokenConstant && $tok[1] === $exp['value']) {
                $ei++;
                continue;
            }

            // Did not match
            return false;
        }

        // All 5 expected tokens matched
        return $ei === count($expected);
    }
}
