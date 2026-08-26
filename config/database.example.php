<?php
/**
 * Database configuration example - AI Camera POS
 *
 * 1. Copy this file to database.php:
 *    copy config\database.example.php config\database.php
 * 2. Edit DB_PASS / BASE_PATH for your environment.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ai_camera_pos');
define('DB_USER', 'root');
define('DB_PASS', ''); // your MySQL password
define('DB_CHARSET', 'utf8mb4');

/**
 * Application base URL path (relative to web root).
 * Example: http://localhost/Ai_scan_pos_system/  →  /Ai_scan_pos_system
 */
define('BASE_PATH', '/Ai_scan_pos_system');

define('UPLOAD_DIR', __DIR__ . '/../uploads/products/');
define('UPLOAD_URL', BASE_PATH . '/uploads/products/');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}
