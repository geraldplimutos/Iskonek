<?php
declare(strict_types=1);

/*
 * Central application settings.
 * Update BASE_URL if you place the project inside a subfolder.
 */
define('SITE_NAME', 'ISKONEK');
define('CAMPUS_NAME', 'PUP Sto. Tomas Campus');
define('BASE_URL', ''); // Example: '/iskonek' when hosted in a subfolder

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
