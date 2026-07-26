<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap for the Barangay system tests.
 *
 * Loads the Database class and the DatabaseTestHelper before any test class
 * runs. Auth.php (and other models) depend on Database, so order matters.
 *
 * Cross-platform notes:
 *  - Uses DIRECTORY_SEPARATOR-safe path building via __DIR__
 *  - DB credentials are resolved via config/local.php (gitignored) so
 *    macOS/MAMP and Windows/XAMPP can coexist without code changes
 *  - Session headers are suppressed for CLI / PHPUnit execution
 */

// Suppress "headers already sent" for session calls in CLI.
// PHPUnit outputs test progress before test methods run, so output buffering
// must be active and the session cache limiter silenced.
ob_start();
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.cache_limiter', '');

// 1. Core DB class (reads config/local.php for env-specific credentials)
require_once __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

// 2. Test-only helper that injects a test PDO into the Database singleton
require_once __DIR__ . DIRECTORY_SEPARATOR . 'DatabaseTestHelper.php';
