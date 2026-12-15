<?php
/**
 * Vercel Serverless Front Controller (vercel-php)
 *
 * Memetakan permintaan URL di Vercel kepada fail PHP yang sepadan di folder root
 * supaya projek kekal serasi 100% dengan XAMPP dan Vercel serentak.
 */

declare(strict_types=1);

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$page        = is_string($requestPath) ? trim($requestPath, '/') : '';

$routes = [
    ''               => 'index.php',
    'index.php'      => 'index.php',
    'auth'           => 'auth.php',
    'auth.php'       => 'auth.php',
    'callback'       => 'callback.php',
    'callback.php'   => 'callback.php',
    'demo-login'     => 'demo-login.php',
    'demo-login.php' => 'demo-login.php',
    'logout'         => 'logout.php',
    'logout.php'     => 'logout.php',
    'profile'        => 'profile.php',
    'profile.php'    => 'profile.php',
];

if (!isset($routes[$page])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    exit;
}

require dirname(__DIR__) . '/' . $routes[$page];
