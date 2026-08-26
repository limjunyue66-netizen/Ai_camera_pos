<?php
/**
 * Install DB on configured MySQL + save Gemini key from secrets.php
 */
require_once __DIR__ . '/../config/database.php';

$secretsFile = __DIR__ . '/../config/secrets.php';
$secrets = is_file($secretsFile) ? require $secretsFile : [];
$apiKey = trim((string)($secrets['gemini_api_key'] ?? ''));
$model = trim((string)($secrets['gemini_model'] ?? 'gemini-3.5-flash-lite'));

try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
    $root = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
    ]);
    echo "Connected to MySQL " . DB_HOST . ':' . DB_PORT . "\n";

    $root->exec(file_get_contents(__DIR__ . '/schema.sql'));
    echo "Schema imported.\n";

    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    if ($apiKey !== '') {
        $stmt->execute(['gemini_api_key', $apiKey]);
        echo "Gemini API key saved to settings.\n";
    }
    $stmt->execute(['gemini_model', $model]);
    echo "Gemini model: {$model}\n";

    $hash = $pdo->query("SELECT password FROM users WHERE username='admin'")->fetchColumn();
    echo password_verify('admin123', $hash) ? "Login admin/admin123: OK\n" : "Login hash: FAIL\n";

    // Quick AI test
    if ($apiKey !== '') {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . rawurlencode($model)
            . ':generateContent?key=' . rawurlencode($apiKey);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'contents' => [['parts' => [['text' => 'Reply with exactly: OK']]]],
                'generationConfig' => ['temperature' => 0],
            ]),
            CURLOPT_TIMEOUT => 40,
        ]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode((string)$body, true);
        if ($http < 400) {
            $text = trim($decoded['candidates'][0]['content']['parts'][0]['text'] ?? '');
            echo "AI test: OK ({$text})\n";
        } else {
            echo "AI test FAIL [{$http}]: " . ($decoded['error']['message'] ?? $body) . "\n";
        }
    }

    echo "Open http://localhost" . BASE_PATH . "/login.php\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
