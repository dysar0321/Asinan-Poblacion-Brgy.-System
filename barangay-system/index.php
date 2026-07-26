<?php

session_start();

require_once __DIR__ . '/config/database.php';

// Autoload controllers and models
spl_autoload_register(function (string $class): void {
    $paths = [
        __DIR__ . '/controllers/' . $class . '.php',
        __DIR__ . '/models/'      . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Simple front controller router
$page   = $_GET['page']   ?? 'auth';
$action = $_GET['action'] ?? 'loginForm';

$routes = [
    'auth'        => 'AuthController',
    'dashboard'   => 'DashboardController',
    'residents'   => 'ResidentController',
    'households'  => 'HouseholdController',
    'certificates'=> 'CertificateController',
    'reports'     => 'ReportController',
    'backup'      => 'BackupController',
    'settings'    => 'SettingsController',
];

// Pages that do not require authentication
$publicPages = ['auth'];

$authModelPath = __DIR__ . '/models/Auth.php';
if (!in_array($page, $publicPages, true) && file_exists($authModelPath)) {
    require_once $authModelPath;
    Auth::requireAuth();
} elseif (!in_array($page, $publicPages, true) && !file_exists($authModelPath)) {
    header('Location: index.php?page=auth&action=loginForm');
    exit;
}

if (isset($routes[$page])) {
    $controllerClass = $routes[$page];
    require_once __DIR__ . '/controllers/' . $controllerClass . '.php';
    $controller = new $controllerClass();
    $method = $action;
    if (method_exists($controller, $method)) {
        $controller->$method();
    } else {
        http_response_code(404);
        echo '404 — Action not found.';
    }
} else {
    http_response_code(404);
    echo '404 — Page not found.';
}
