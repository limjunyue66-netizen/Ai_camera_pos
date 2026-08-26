<?php
/**
 * AI product detection from camera/upload image
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/gemini.php';

if (!is_logged_in() || !in_array(current_user()['role'], ['admin', 'cashier'], true)) {
    json_response(['error' => 'Unauthorized'], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

if (!csrf_verify_json()) {
    json_response(['error' => 'Invalid CSRF token'], 403);
}

$imageData = $_POST['image'] ?? '';
$mimeType = 'image/jpeg';

if ($imageData === '' && !empty($_FILES['image']['tmp_name'])) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($_FILES['image']['tmp_name']) ?: 'image/jpeg';
    $imageData = base64_encode(file_get_contents($_FILES['image']['tmp_name']));
} else {
    if (preg_match('#^data:(image/[^;]+);base64,#', $imageData, $m)) {
        $mimeType = $m[1];
    }
    $imageData = preg_replace('#^data:[^;]+;base64,#', '', $imageData);
}

if ($imageData === '') {
    json_response(['error' => 'No image provided'], 400);
}

$result = gemini_detect_products($imageData, $mimeType);
if (!$result['ok']) {
    json_response(['error' => $result['error'] ?? 'AI detection failed'], 400);
}

$aiItems = gemini_parse_items((string)($result['raw'] ?? ''));
$detected = [];

foreach ($aiItems as $item) {
    $product = match_product_by_ai_name($item['name']);
    if ($product) {
        $detected[] = [
            'found' => true,
            'ai_name' => $item['name'],
            'quantity' => (int)$item['quantity'],
            'id' => (int)$product['id'],
            'name' => $product['name'],
            'sku' => $product['sku'],
            'price' => (float)$product['price'],
            'stock' => (int)$product['stock'],
            'message' => null,
        ];
    } else {
        $detected[] = [
            'found' => false,
            'ai_name' => $item['name'],
            'quantity' => (int)$item['quantity'],
            'id' => null,
            'name' => null,
            'sku' => null,
            'price' => null,
            'stock' => null,
            'message' => 'Product not found',
        ];
    }
}

audit_log((int)current_user()['id'], 'ai_detect', 'Detected ' . count($detected) . ' item(s)');

json_response([
    'ok' => true,
    'items' => $detected,
    'ai_raw' => $result['raw'] ?? '',
]);
