<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH . '/public');
define('VIEWS_PATH', BASE_PATH . '/views');
define('STORAGE_PATH', BASE_PATH . '/storage');

// Load configuration (supports cPanel config/config.php OR staging environment variables)
$configPath = BASE_PATH . '/config/config.php';
if (is_file($configPath)) {
    $APP_CONFIG = require $configPath;
} elseif (getenv('BRENTFORD_ENV_CONFIG') === '1') {
    $APP_CONFIG = [
        'app_env'     => getenv('APP_ENV') ?: 'staging',
        'app_url'     => getenv('APP_URL') ?: 'https://brentford-retro-staging.onrender.com',
        'app_key'     => getenv('APP_KEY') ?: bin2hex(random_bytes(32)),
        'timezone'    => getenv('APP_TIMEZONE') ?: 'Africa/Lagos',
        'force_https' => false, // Terminated by Render HTTPS proxy
        'db'          => [
            'host'     => getenv('DB_HOST') ?: '127.0.0.1',
            'port'     => (int)(getenv('DB_PORT') ?: 3306),
            'database' => getenv('DB_DATABASE') ?: 'brentford_staging',
            'username' => getenv('DB_USERNAME') ?: 'brentford_stg',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset'  => 'utf8mb4',
        ],
    ];
} else {
    // Allow setup.php to run before config.php exists; redirect all other web visits straight to /setup.php
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'setup.php') {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header('Location: /setup.php', true, 302);
            exit;
        }
        http_response_code(503);
        echo '<h1>Brentford Retro Apartments - Setup Required</h1><p>Please open <a href="/setup.php">/setup.php</a> to connect your database and complete installation.</p>';
        exit;
    }
    $APP_CONFIG = [];
}

date_default_timezone_set($APP_CONFIG['timezone'] ?? 'Africa/Lagos');

// Error handling
$isDev = ($APP_CONFIG['app_env'] ?? 'production') === 'development';
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php_errors.log');

$isHttpsReq = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

// HTTPS enforcement when enabled
if (!empty($APP_CONFIG['force_https']) && PHP_SAPI !== 'cli' && !$isHttpsReq && !empty($_SERVER['HTTP_HOST'])) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

// Security headers (web requests)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    if (($APP_CONFIG['app_env'] ?? '') === 'staging') {
        header('X-Robots-Tag: noindex, nofollow');
    }
}

// Hardened PHP session
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('BRENTFORD_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttpsReq,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Autoload app classes
require_once BASE_PATH . '/app/Helpers.php';
spl_autoload_register(function (string $class): void {
    $file = BASE_PATH . '/app/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

if (!empty($APP_CONFIG['db'])) {
    Database::configure($APP_CONFIG['db']);
}

set_exception_handler(function (Throwable $e) use ($isDev): void {
    // On fresh cPanel installs where config.php exists but tables are not yet imported, send directly to /setup.php
    if (
        PHP_SAPI !== 'cli'
        && $e instanceof PDOException
        && ((string)$e->getCode() === '42S02' || str_contains($e->getMessage(), "doesn't exist"))
        && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'setup.php'
        && is_file(PUBLIC_PATH . '/setup.php')
        && !is_file(STORAGE_PATH . '/private/setup.lock')
        && !headers_sent()
    ) {
        header('Location: /setup.php', true, 302);
        exit;
    }
    if (class_exists('Logger')) {
        Logger::error('Uncaught exception: ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "ERROR: {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}\n");
        exit(1);
    }
    http_response_code(500);
    if ($isDev) {
        echo '<pre style="padding:2rem;background:#2b2320;color:#f6f0e4;font-family:monospace;">' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
    } else {
        echo '<!DOCTYPE html><html><body style="font-family:Georgia,serif;background:#fbf7ee;color:#2b2320;padding:4rem;text-align:center;"><h1>Something went wrong</h1><p>Our hospitality team has been notified. Please try again shortly or contact us on WhatsApp: 0812 101 6655.</p><a href="/" style="color:#b01e24;">Return Home</a></body></html>';
    }
    exit;
});
