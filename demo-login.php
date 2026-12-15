<?php
/**
 * Demo Mode Login
 *
 * Membolehkan anda preview halaman profil shadcn/ui dengan segera
 * sebelum mengkonfigurasi Google OAuth Client ID yang sebenar.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

startSecureSession();
session_regenerate_id(true);

// Avatar SVG ringkas dalam data URI supaya berfungsi offline tanpa bergantung kepada URL luar
$demoAvatarSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128">'
    . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
    . '<stop offset="0%" stop-color="#18181b"/><stop offset="100%" stop-color="#52525b"/>'
    . '</linearGradient></defs>'
    . '<rect width="128" height="128" fill="url(#g)"/>'
    . '<circle cx="64" cy="48" r="22" fill="#fafafa"/>'
    . '<path d="M26 114c4-22 20-34 38-34s34 12 38 34" fill="#fafafa"/>'
    . '</svg>';
$demoPicture = 'data:image/svg+xml;base64,' . base64_encode($demoAvatarSvg);

$rawDemoPayload = [
    'sub'            => '109876543210987654321',
    'name'           => 'Aiman Hakim',
    'given_name'     => 'Aiman',
    'family_name'    => 'Hakim',
    'picture'        => 'https://lh3.googleusercontent.com/a/demo-avatar-preview=s96-c',
    'email'          => 'aiman.hakim@gmail.com',
    'email_verified' => true,
    'locale'         => 'ms',
];

$_SESSION['user'] = [
    'sub'            => $rawDemoPayload['sub'],
    'name'           => $rawDemoPayload['name'],
    'given_name'     => $rawDemoPayload['given_name'],
    'family_name'    => $rawDemoPayload['family_name'],
    'picture'        => $demoPicture,
    'email'          => $rawDemoPayload['email'],
    'email_verified' => $rawDemoPayload['email_verified'],
    'locale'         => $rawDemoPayload['locale'],
    'hd'             => '',
    'login_mode'     => 'demo',
    'scope'          => 'openid email profile',
    'logged_in_at'   => date('Y-m-d H:i:s'),
    'raw_payload'    => $rawDemoPayload,
];

header('Location: profile.php');
exit;
