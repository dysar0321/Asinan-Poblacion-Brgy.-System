<?php

/**
 * Router for PHP's built-in web server (portable package only).
 *
 * Only index.php and static files under assets/ are reachable from the
 * browser. Everything else (sql/, config/, models/, views/, templates/ and
 * any .php file under assets/uploads) answers 404, which is what an Apache
 * .htaccess would normally take care of.
 */

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path = str_replace('\\', '/', $path);

if ($path === '/' || $path === '/index.php') {
    return false; // let the server run index.php
}

$isAsset   = str_starts_with($path, '/assets/') && !str_contains($path, '..');
$isScript  = (bool) preg_match('/\.(php\d?|phtml|phar|inc)$/i', $path);
$file      = $_SERVER['DOCUMENT_ROOT'] . $path;

if ($isAsset && !$isScript && is_file($file)) {
    return false; // serve the static file as-is
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo '404 - Not found.';
