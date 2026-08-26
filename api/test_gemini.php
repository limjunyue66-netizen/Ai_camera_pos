<?php
/**
 * Test Gemini API connection (admin only)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/gemini.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || (current_user()['role'] ?? '') !== 'admin') {
    json_response(['error' => 'Unauthorized'], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

if (!csrf_verify_json()) {
    json_response(['error' => 'Invalid CSRF token'], 403);
}

// Allow testing with form values before save
$tempKey = trim($_POST['gemini_api_key'] ?? '');
$tempModel = trim($_POST['gemini_model'] ?? '');

if ($tempKey !== '' && $tempKey !== '********') {
    // Temporarily override for this request via settings table read bypass
    // Use direct call with temporary values
    $apiKey = $tempKey;
} else {
    $apiKey = trim((string)get_setting('gemini_api_key', ''));
}

$model = $tempModel !== '' ? $tempModel : trim((string)get_setting('gemini_model', 'gemini-3.5-flash-lite'));

if ($apiKey === '') {
    json_response(['error' => 'API key is empty. Enter a key and try again (or save settings first).'], 400);
}
if (!array_key_exists($model, gemini_allowed_models())) {
    json_response(['error' => 'Invalid model selected.'], 400);
}

$url = 'https://generativelanguage.googleapis.com/v1beta/models/'
    . rawurlencode($model)
    . ':generateContent?key=' . rawurlencode($apiKey);

$payload = [
    'contents' => [[
        'parts' => [['text' => 'Reply with exactly: OK']],
    ]],
    'generationConfig' => ['temperature' => 0],
];

$result = gemini_request($url, $payload);

if (!$result['ok']) {
    json_response(['error' => $result['error'] ?? 'Connection failed'], 400);
}

$text = trim((string)($result['raw'] ?? ''));
json_response([
    'ok' => true,
    'message' => 'AI connection successful. Model: ' . $model . '. Response: ' . ($text !== '' ? $text : '(empty)'),
]);
