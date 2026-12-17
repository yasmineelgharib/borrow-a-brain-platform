<?php
/**
 * Application Configuration
 * Defines database credentials, auto-detected base URL, and upload limits.
 */

declare(strict_types=1);

define('APP_NAME', 'Borrow a Brain');
define('APP_TAGLINE', 'Ask a Senior! — NMU CS&E');

define('DB_HOST', 'localhost');
define('DB_NAME', 'borrow_a_brain');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_ROOT', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_AVATAR_DIR', APP_ROOT . '/uploads/avatars');
define('MAX_AVATAR_BYTES', 2 * 1024 * 1024);

$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$baseUrl = '';
if ($docRoot !== '' && strpos(APP_ROOT, $docRoot) === 0) {
    $baseUrl = substr(APP_ROOT, strlen($docRoot));
}
define('BASE_URL', rtrim($baseUrl, '/'));
