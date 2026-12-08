<?php

declare(strict_types=1);

/**
 * Front controller.
 *
 * Every request goes through this file: index.php?page=<page>&action=<action>
 * Only the pages and actions listed in $routes below can be reached.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/helpers.php';

// ── Errors: log them, never show PHP details to the browser ─────────────────
$debug = defined('APP_DEBUG') && APP_DEBUG;
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
if (!ini_get('error_log')) {
    ini_set('error_log', __DIR__ . '/storage/logs/php-error.log');
}
set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log('Unhandled ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    render_error_page(500, $debug ? $e->getMessage() : null);
});
register_shutdown_function(static function (): void {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        render_error_page(500, null);
    }
});

// ── Session: cookie only readable by the server, not sent by other sites ────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// ── Autoload controllers, models and lib classes ────────────────────────────
spl_autoload_register(static function (string $class): void {
    foreach (['controllers', 'models', 'lib'] as $dir) {
        $path = __DIR__ . '/' . $dir . '/' . $class . '.php';
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

// ── Bring older databases up to date (runs only when something is missing) ─
Migrator::run();

// ── Routes: page => [controller, allowed actions, required role] ────────────
// role null = any logged-in user, 'admin' = administrators only.
$routes = [
    'auth'         => ['AuthController', ['loginForm', 'login', 'logout', 'changePasswordForm', 'changePassword'], null],
    'dashboard'    => ['DashboardController', ['index'], null],
    'residents'    => ['ResidentController', ['index', 'add', 'store', 'edit', 'update', 'delete', 'view', 'lookup', 'setStatus'], null],
    'households'   => ['HouseholdController', ['index', 'create', 'store', 'view', 'edit', 'update', 'delete', 'addMember', 'removeMember', 'changeHead'], null],
    'certificates' => ['CertificateController', ['issue', 'preview', 'finalize', 'index', 'detail', 'reprint', 'reissue'], null],
    'reports'      => ['ReportController', ['index', 'generate', 'export'], null],
    'backup'       => ['BackupController', ['index', 'download', 'restore', 'downloadSaved'], 'admin'],
    'settings'     => ['SettingsController', ['index', 'save'], 'admin'],
    'users'        => ['UserController', ['index', 'create', 'store', 'edit', 'update', 'resetPassword'], 'admin'],
    'activity'     => ['ActivityController', ['index'], 'admin'],
];

$publicActions = ['auth' => ['loginForm', 'login', 'logout']];

$page   = (string) ($_GET['page']   ?? 'auth');
$action = (string) ($_GET['action'] ?? ($page === 'auth' ? 'loginForm' : 'index'));

if (!isset($routes[$page]) || !in_array($action, $routes[$page][1], true)) {
    render_error_page(404);
}

[$controllerClass, , $role] = $routes[$page];

if (!in_array($action, $publicActions[$page] ?? [], true)) {
    Auth::requireAuth();
    if ($role !== null) {
        Auth::requireRole($role);
    }
}

(new $controllerClass())->$action();
