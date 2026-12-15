<?php
/**
 * Konfigurasi Utama & Helper Google OAuth 2.0
 *
 * Fail ini membaca kredensial dari fail `.env` (jika wujud)
 * supaya rahsia OAuth tidak terdedah dalam kod sumber.
 */

declare(strict_types=1);

/**
 * Muat pemboleh ubah dari fail .env ke dalam $_ENV (tanpa perlu Composer).
 */
function loadEnvFile(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $value = trim($parts[1]);
        $value = trim($value, "\"'");

        if ($key !== '' && !isset($_ENV[$key])) {
            $_ENV[$key] = $value;
        }
    }
}

loadEnvFile(__DIR__ . '/.env');

/**
 * Dapatkan URL asas aplikasi secara automatik (contoh: http://localhost/google-login).
 */
function getBaseUrl(): string
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/google-login/index.php'));
    $scriptDir = rtrim($scriptDir, '/');

    return $scheme . '://' . $host . $scriptDir;
}

define('APP_NAME', 'Google Auth Demo');
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define(
    'GOOGLE_REDIRECT_URI',
    !empty($_ENV['GOOGLE_REDIRECT_URI'])
        ? $_ENV['GOOGLE_REDIRECT_URI']
        : getBaseUrl() . '/callback.php'
);

// Endpoint rasmi Google OAuth 2.0
define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth');
define('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token');
define('GOOGLE_USERINFO_URL', 'https://www.googleapis.com/oauth2/v3/userinfo');

/**
 * Semak sama ada Google Client ID & Secret telah dikonfigurasi.
 */
function isGoogleConfigured(): bool
{
    return GOOGLE_CLIENT_ID !== ''
        && GOOGLE_CLIENT_SECRET !== ''
        && !str_contains(GOOGLE_CLIENT_ID, 'your-client-id-here')
        && !str_contains(GOOGLE_CLIENT_SECRET, 'your-client-secret-here');
}

/**
 * Mulakan PHP session dengan tetapan cookie yang selamat.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/lang.php';
