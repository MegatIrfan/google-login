<?php
/**
 * Langkah 2 & 3: OAuth 2.0 Callback Handler
 *
 * 1. Sahkan parameter `state` untuk mencegah serangan CSRF.
 * 2. Tukar authorization `code` kepada `access_token` melalui Google Token API.
 * 3. Ambil profil pengguna (nama, gambar, emel, dsb.) daripada Google UserInfo API.
 * 4. Simpan profil dalam session dan redirect ke profile.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

startSecureSession();

// 1. Semak jika pengguna membatalkan log masuk di skrin Google
if (isset($_GET['error'])) {
    $errCode = urlencode((string) $_GET['error']);
    header('Location: index.php?error=google_denied&detail=' . $errCode);
    exit;
}

// 2. Pastikan `code` dan `state` wujud
$code  = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';

if ($code === '' || $state === '') {
    header('Location: index.php?error=missing_params');
    exit;
}

// 3. Sahkan CSRF `state` token
$expectedState = $_SESSION['oauth_state'] ?? '';
unset($_SESSION['oauth_state']);

if ($expectedState === '' || !hash_equals($expectedState, $state)) {
    header('Location: index.php?error=invalid_state');
    exit;
}

// 4. Tukar authorization code kepada access_token
$tokenCurl = curl_init(GOOGLE_TOKEN_URL);
curl_setopt_array($tokenCurl, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $code,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'grant_type'    => 'authorization_code',
    ]),
]);

$tokenResponse = curl_exec($tokenCurl);
$tokenErrno    = curl_errno($tokenCurl);
$tokenError    = curl_error($tokenCurl);
$tokenHttpCode = (int) curl_getinfo($tokenCurl, CURLINFO_HTTP_CODE);
curl_close($tokenCurl);

if ($tokenResponse === false) {
    $errorType = ($tokenErrno === 60) ? 'ssl_cert' : 'curl_error';
    header('Location: index.php?error=' . $errorType . '&detail=' . urlencode($tokenError));
    exit;
}

$tokenData = json_decode($tokenResponse, true);
if ($tokenHttpCode !== 200 || !is_array($tokenData) || empty($tokenData['access_token'])) {
    $detail = $tokenData['error_description'] ?? $tokenData['error'] ?? 'Gagal menukar authorization code.';
    header('Location: index.php?error=token_exchange&detail=' . urlencode((string) $detail));
    exit;
}

$accessToken = (string) $tokenData['access_token'];

// 5. Ambil maklumat profil pengguna dari Google UserInfo Endpoint
$profileCurl = curl_init(GOOGLE_USERINFO_URL);
curl_setopt_array($profileCurl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json',
    ],
]);

$profileResponse = curl_exec($profileCurl);
$profileErrno    = curl_errno($profileCurl);
$profileError    = curl_error($profileCurl);
$profileHttpCode = (int) curl_getinfo($profileCurl, CURLINFO_HTTP_CODE);
curl_close($profileCurl);

if ($profileResponse === false) {
    $errorType = ($profileErrno === 60) ? 'ssl_cert' : 'curl_error';
    header('Location: index.php?error=' . $errorType . '&detail=' . urlencode($profileError));
    exit;
}

$userInfo = json_decode($profileResponse, true);
if ($profileHttpCode !== 200 || !is_array($userInfo) || empty($userInfo['sub'])) {
    header('Location: index.php?error=profile_fetch');
    exit;
}

// 6. Simpan profil pengguna dalam session dengan selamat
session_regenerate_id(true);

$_SESSION['user'] = [
    'sub'            => (string) ($userInfo['sub'] ?? ''),
    'name'           => (string) ($userInfo['name'] ?? 'Google User'),
    'given_name'     => (string) ($userInfo['given_name'] ?? ''),
    'family_name'    => (string) ($userInfo['family_name'] ?? ''),
    'picture'        => (string) ($userInfo['picture'] ?? ''),
    'email'          => (string) ($userInfo['email'] ?? ''),
    'email_verified' => (bool) ($userInfo['email_verified'] ?? false),
    'locale'         => (string) ($userInfo['locale'] ?? 'en'),
    'hd'             => (string) ($userInfo['hd'] ?? ''),
    'login_mode'     => 'google',
    'scope'          => (string) ($tokenData['scope'] ?? 'openid email profile'),
    'logged_in_at'   => date('Y-m-d H:i:s'),
    'raw_payload'    => $userInfo,
];

header('Location: profile.php');
exit;
