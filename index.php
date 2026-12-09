<?php
declare(strict_types=1);

/**
 * Root Front Controller for cPanel / LiteSpeed / Apache shared hosting.
 * Ensures visiting the domain root loads Brentford Retro Apartments directly
 * when extracted into public_html without modifying DocumentRoot.
 */

require __DIR__ . '/public/index.php';
