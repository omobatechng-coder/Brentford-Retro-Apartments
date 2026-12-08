<?php
/**
 * Router for PHP built-in development server (`php -S 0.0.0.0:8080 -t public router.php`).
 * Mirrors public/.htaccess clean URL rules on cPanel Apache.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicFile = __DIR__ . '/public' . $uri;

// Serve existing static files directly (except PHP files which run through normal PHP)
if ($uri !== '/' && is_file($publicFile) && !str_ends_with(strtolower($publicFile), '.php')) {
    return false;
}

if ($uri === '/setup.php') {
    require __DIR__ . '/public/setup.php';
    return true;
}

if ($uri === '/admin' || str_starts_with($uri, '/admin/')) {
    $_GET['route'] = ltrim(substr($uri, 6), '/');
    require __DIR__ . '/public/admin/index.php';
    return true;
}

$_GET['route'] = ltrim($uri, '/');
require __DIR__ . '/public/index.php';
return true;
