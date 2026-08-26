<?php
/**
 * One-time installer: imports schema.sql using credentials from config/database.php
 * Run from project root: php database/install.php
 */
require_once __DIR__ . '/../config/database.php';

$sqlFile = __DIR__ . '/schema.sql';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
    ]);

    $sql = file_get_contents($sqlFile);
    $pdo->exec($sql);
    echo "OK: Database '" . DB_NAME . "' installed.\n";

    $stmt = $pdo->query('SELECT username, role FROM `' . DB_NAME . '`.users');
    foreach ($stmt as $row) {
        echo " - {$row['username']} ({$row['role']})\n";
    }

    $hash = $pdo->query("SELECT password FROM `" . DB_NAME . "`.users WHERE username='admin'")->fetchColumn();
    echo password_verify('admin123', $hash) ? "Password check: OK (admin123)\n" : "Password check: FAIL\n";
    echo "Open: http://localhost" . BASE_PATH . "/login.php\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Update DB_HOST / DB_USER / DB_PASS in config/database.php then run again.\n";
    exit(1);
}
