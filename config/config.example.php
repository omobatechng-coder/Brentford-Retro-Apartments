<?php
/**
 * Brentford Retro Luxury Suites — Configuration Template
 *
 * cPanel Deployment Instructions:
 * 1. Copy this file to config/config.php (never commit config.php with real secrets to public Git).
 * 2. Enter your cPanel MySQL database credentials below.
 * 3. Set a unique random 64-character hex string for app_key.
 * 4. Visit https://yourdomain.com/setup.php to initialize the database and create
 *    your three initial administrator accounts, then delete or lock setup.php.
 */

return [
    'app_env'  => 'production', // 'production' or 'development'
    'app_url'  => 'https://yourdomain.com',
    'app_key'  => 'CHANGE_ME_TO_A_RANDOM_64_CHAR_HEX_STRING',
    'timezone' => 'Africa/Lagos',
    'force_https' => false, // Set true once SSL certificate is active on cPanel

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'cpaneluser_brentford',
        'username' => 'cpaneluser_dbuser',
        'password' => 'YOUR_STRONG_DB_PASSWORD',
        'charset'  => 'utf8mb4',
    ],
];
