<?php
/**
 * Log Keluar (Sign Out)
 *
 * Memadam signed cookie sesi pengguna dan redirect semula ke halaman login.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

clearAuthenticatedUser();

header('Location: index.php?logged_out=1');
exit;
