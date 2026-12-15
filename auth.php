<?php
/**
 * Langkah 1: Mula Aliran Google OAuth 2.0
 *
 * Menjana token CSRF `state` dan redirect pengguna ke skrin log masuk Google.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

startSecureSession();

if (!isGoogleConfigured()) {
    header('Location: index.php?error=not_configured');
    exit;
}

// Jana token rawak untuk perlindungan CSRF (disahkan semula dalam callback.php)
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

$params = [
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $state,
    'access_type'   => 'online',
    'prompt'        => 'select_account',
];

$authUrl = GOOGLE_AUTH_URL . '?' . http_build_query($params);

header('Location: ' . $authUrl);
exit;
