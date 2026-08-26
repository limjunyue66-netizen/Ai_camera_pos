<?php
/**
 * Google Gemini API helper for product image detection
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

function gemini_allowed_models(): array
{
    return [
        'gemini-3.7-flash' => 'Gemini 3.7 Flash',
        'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash Lite',
        'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash Lite',
    ];
}

function gemini_build_prompt(array $productNames): string
{
    $list = empty($productNames)
        ? '(no products in catalog yet)'
        : implode("\n", array_map(fn($n) => '- ' . $n, $productNames));

    return <<<PROMPT
You are a product recognition assistant for a retail POS system.

Identify ONLY products that appear in this photo.
Match them to the shop's product catalog names below when possible.

Catalog product names:
{$list}

Rules:
1. Only identify products you can see in the image.
2. Estimate quantity of each distinct product.
3. Prefer exact catalog names when the product matches.
4. If you see a product not in the catalog, still report a short common name.
5. Do NOT invent prices or SKUs.
6. Respond with ONLY valid JSON, no markdown, in this exact shape:
{"items":[{"name":"Product Name","quantity":1}]}

If nothing can be identified, return:
{"items":[]}
PROMPT;
}

/**
 * Call Gemini generateContent with an image (base64) and optional text prompt.
 *
 * @return array{ok:bool, raw?:string, data?:array, error?:string, http_code?:int}
 */
function gemini_detect_products(string $imageBase64, string $mimeType = 'image/jpeg'): array
{
    $apiKey = trim((string)get_setting('gemini_api_key', ''));
    $model = trim((string)get_setting('gemini_model', 'gemini-3.5-flash-lite'));

    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'Gemini API key is not configured. Ask admin to set it in Settings.'];
    }

    if (!array_key_exists($model, gemini_allowed_models())) {
        $model = 'gemini-3.5-flash-lite';
    }

    // Load active product names for matching context
    $stmt = db()->query("SELECT name FROM products WHERE status = 'active' ORDER BY name ASC");
    $names = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $prompt = gemini_build_prompt($names);
    $imageBase64 = preg_replace('#^data:[^;]+;base64,#', '', $imageBase64);

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model)
        . ':generateContent?key=' . rawurlencode($apiKey);

    $payload = [
        'contents' => [[
            'parts' => [
                ['text' => $prompt],
                [
                    'inline_data' => [
                        'mime_type' => $mimeType ?: 'image/jpeg',
                        'data' => $imageBase64,
                    ],
                ],
            ],
        ]],
        'generationConfig' => [
            'temperature' => 0.2,
            'responseMimeType' => 'application/json',
        ],
    ];

    return gemini_request($url, $payload);
}

/**
 * Simple text-only connection test
 */
function gemini_test_connection(): array
{
    $apiKey = trim((string)get_setting('gemini_api_key', ''));
    $model = trim((string)get_setting('gemini_model', 'gemini-3.5-flash-lite'));

    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'API key is empty.'];
    }
    if (!array_key_exists($model, gemini_allowed_models())) {
        return ['ok' => false, 'error' => 'Invalid model selected.'];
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

    return gemini_request($url, $payload);
}

function gemini_request(string $url, array $payload): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 60,
    ]);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) {
        return ['ok' => false, 'error' => 'Connection error: ' . $error, 'http_code' => $http];
    }

    $decoded = json_decode((string)$body, true);
    if ($http >= 400) {
        $msg = $decoded['error']['message'] ?? ('HTTP ' . $http);
        return ['ok' => false, 'error' => $msg, 'http_code' => $http, 'raw' => $body];
    }

    $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    return [
        'ok' => true,
        'raw' => $text,
        'data' => $decoded,
        'http_code' => $http,
    ];
}

/**
 * Parse Gemini JSON text into list of {name, quantity}
 */
function gemini_parse_items(string $raw): array
{
    $raw = trim($raw);
    // Strip markdown fences if present
    if (preg_match('/```(?:json)?\s*([\s\S]*?)```/', $raw, $m)) {
        $raw = trim($m[1]);
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return [];
    }

    $items = $data['items'] ?? $data;
    if (!is_array($items)) {
        return [];
    }

    $out = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $name = trim((string)($item['name'] ?? $item['product'] ?? ''));
        $qty = (int)($item['quantity'] ?? $item['qty'] ?? 1);
        if ($name === '' || $qty < 1) {
            continue;
        }
        $out[] = ['name' => $name, 'quantity' => $qty];
    }
    return $out;
}

/**
 * Match AI name to MySQL products. Returns product row or null.
 * Does NOT create products or change prices.
 */
function match_product_by_ai_name(string $aiName): ?array
{
    $aiName = trim($aiName);
    if ($aiName === '') {
        return null;
    }

    // Exact match (case-insensitive)
    $stmt = db()->prepare(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'active' AND LOWER(p.name) = LOWER(?)
         LIMIT 1"
    );
    $stmt->execute([$aiName]);
    $row = $stmt->fetch();
    if ($row) {
        return $row;
    }

    // SKU exact
    $stmt = db()->prepare(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'active' AND LOWER(p.sku) = LOWER(?)
         LIMIT 1"
    );
    $stmt->execute([$aiName]);
    $row = $stmt->fetch();
    if ($row) {
        return $row;
    }

    // LIKE / contains match
    $stmt = db()->prepare(
        "SELECT p.*, c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = 'active'
           AND (LOWER(p.name) LIKE LOWER(?) OR LOWER(?) LIKE CONCAT('%', LOWER(p.name), '%'))
         ORDER BY LENGTH(p.name) DESC
         LIMIT 1"
    );
    $like = '%' . $aiName . '%';
    $stmt->execute([$like, $aiName]);
    $row = $stmt->fetch();
    return $row ?: null;
}
