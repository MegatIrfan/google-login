<?php
/**
 * Konfigurasi Utama, Signed Cookie Auth (Stateless), & Helper Google OAuth 2.0
 *
 * Serasi sepenuhnya dengan:
 * - XAMPP / Apache tempatan (http://localhost/google-login/)
 * - Vercel Serverless via vercel-php (https://<app>.vercel.app/)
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
 * Baca environment variable daripada $_ENV, $_SERVER, atau getenv() (untuk Vercel & XAMPP).
 */
function envValue(string $key, string $default = ''): string
{
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string) $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string) $_SERVER[$key];
    }
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string) $val;
    }
    return $default;
}

/**
 * Semak sama ada aplikasi sedang berjalan di atas HTTPS (termasuk di belakang proxy Vercel).
 */
function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

/**
 * Semak sama ada aplikasi berjalan dalam persekitaran Vercel.
 */
function isVercelEnv(): bool
{
    return envValue('VERCEL') !== '' || envValue('VERCEL_ENV') !== '';
}

/**
 * Dapatkan URL asas aplikasi secara automatik.
 * - XAMPP:  http://localhost/google-login
 * - Vercel: https://nama-projek.vercel.app
 */
function getBaseUrl(): string
{
    $scheme = isHttpsRequest() ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? envValue('VERCEL_URL', 'localhost');

    if (isVercelEnv()) {
        return $scheme . '://' . $host;
    }

    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/google-login/index.php'));
    $scriptDir = rtrim($scriptDir, '/');
    if ($scriptDir === '/api') {
        $scriptDir = '';
    }

    return $scheme . '://' . $host . $scriptDir;
}

define('APP_NAME', 'Google Auth Demo');
define('GOOGLE_CLIENT_ID', envValue('GOOGLE_CLIENT_ID'));
define('GOOGLE_CLIENT_SECRET', envValue('GOOGLE_CLIENT_SECRET'));
define(
    'GOOGLE_REDIRECT_URI',
    envValue('GOOGLE_REDIRECT_URI') !== ''
        ? envValue('GOOGLE_REDIRECT_URI')
        : getBaseUrl() . '/callback.php'
);

// Endpoint rasmi Google OAuth 2.0
define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth');
define('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token');
define('GOOGLE_USERINFO_URL', 'https://www.googleapis.com/oauth2/v3/userinfo');

// Nama cookie untuk auth & CSRF state (stateless, sesuai untuk Vercel)
define('AUTH_COOKIE_NAME', 'gl_session');
define('STATE_COOKIE_NAME', 'gl_oauth_state');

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
 * Kunci rahsia HMAC-SHA256 untuk menandatangani cookie sesi.
 */
function getSigningKey(): string
{
    $secret = envValue('APP_SECRET');
    if ($secret !== '') {
        return hash('sha256', $secret, true);
    }

    return hash(
        'sha256',
        GOOGLE_CLIENT_SECRET . '|' . GOOGLE_CLIENT_ID . '|google-login-stateless-v1',
        true
    );
}

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): string|false
{
    $remainder = strlen($data) % 4;
    if ($remainder !== 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/'), true);
}

/**
 * Tandatangan payload array menjadi token padat (payload.signature).
 */
function signPayload(array $payload): string
{
    $json      = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $encoded   = base64UrlEncode($json !== false ? $json : '{}');
    $signature = base64UrlEncode(hash_hmac('sha256', $encoded, getSigningKey(), true));

    return $encoded . '.' . $signature;
}

/**
 * Sahkan tandatangan HMAC & tamat tempoh token cookie.
 */
function verifySignedPayload(string $token): ?array
{
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2) {
        return null;
    }

    [$encoded, $signature] = $parts;
    $expected = base64UrlEncode(hash_hmac('sha256', $encoded, getSigningKey(), true));

    if (!hash_equals($expected, $signature)) {
        return null;
    }

    $decoded = base64UrlDecode($encoded);
    if ($decoded === false) {
        return null;
    }

    $data = json_decode($decoded, true);
    if (!is_array($data)) {
        return null;
    }

    if (isset($data['exp']) && time() > (int) $data['exp']) {
        return null;
    }

    return $data;
}

/**
 * Tetapkan cookie HTTP-only yang selamat.
 */
function setSecureCookie(string $name, string $value, int $ttlSeconds): void
{
    if (!headers_sent()) {
        setcookie($name, $value, [
            'expires'  => $ttlSeconds > 0 ? time() + $ttlSeconds : time() - 3600,
            'path'     => '/',
            'secure'   => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    if ($ttlSeconds > 0) {
        $_COOKIE[$name] = $value;
    } else {
        unset($_COOKIE[$name]);
    }
}

/**
 * Simpan profil pengguna dalam signed cookie (tempoh 24 jam).
 */
function setAuthenticatedUser(array $user): void
{
    $payload = [
        'user' => $user,
        'exp'  => time() + 86400,
    ];
    setSecureCookie(AUTH_COOKIE_NAME, signPayload($payload), 86400);
}

/**
 * Baca profil pengguna daripada signed cookie.
 */
function getAuthenticatedUser(): ?array
{
    $token = $_COOKIE[AUTH_COOKIE_NAME] ?? '';
    if (!is_string($token) || $token === '') {
        return null;
    }

    $data = verifySignedPayload($token);
    if ($data === null || !isset($data['user']) || !is_array($data['user'])) {
        return null;
    }

    return $data['user'];
}

/**
 * Padam cookie sesi pengguna (Sign Out).
 */
function clearAuthenticatedUser(): void
{
    setSecureCookie(AUTH_COOKIE_NAME, '', 0);
}

/**
 * Simpan CSRF OAuth state token dalam signed cookie (10 minit).
 */
function setOAuthState(string $state): void
{
    $payload = [
        'state' => $state,
        'exp'   => time() + 600,
    ];
    setSecureCookie(STATE_COOKIE_NAME, signPayload($payload), 600);
}

/**
 * Baca dan padam CSRF OAuth state token (one-time use).
 */
function consumeOAuthState(): ?string
{
    $token = $_COOKIE[STATE_COOKIE_NAME] ?? '';
    setSecureCookie(STATE_COOKIE_NAME, '', 0);

    if (!is_string($token) || $token === '') {
        return null;
    }

    $data = verifySignedPayload($token);
    if ($data === null || empty($data['state']) || !is_string($data['state'])) {
        return null;
    }

    return $data['state'];
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/lang.php';
