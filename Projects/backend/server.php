<?php

declare(strict_types=1);

/**
 * Router for PHP's built-in server (`php -S`). The Laravel skeleton dropped this
 * in favour of `php artisan serve`, but artisan serve only forwards an allowlist
 * of env vars to its request-handler subprocess — Docker `environment:` vars
 * (DB_*, APP_URL, ...) get dropped, so the app silently falls back to .env.
 * Running `php -S ... server.php` instead lets the request handler inherit the
 * full container environment.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve real files in public/ (assets) directly.
if ($uri !== '/' && file_exists(__DIR__.'/public'.$uri)) {
    return false;
}

require_once __DIR__.'/public/index.php';
