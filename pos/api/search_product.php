<?php
/**
 * Search / lookup a product for manual add (optional API)
 */
require_once __DIR__ . '/../../includes/auth.php';

if (!is_logged_in() || !in_array(current_user()['role'], ['admin', 'cashier'], true)) {
    json_response(['error' => 'Unauthorized'], 403);
}

$q = trim($_GET['q'] ?? '');
if ($q === '') {
    json_response(['items' => []]);
}

$stmt = db()->prepare(
    "SELECT id, name, sku, price, stock
     FROM products
     WHERE status = 'active' AND (name LIKE ? OR sku LIKE ?)
     ORDER BY name ASC
     LIMIT 20"
);
$like = '%' . $q . '%';
$stmt->execute([$like, $like]);
json_response(['items' => $stmt->fetchAll()]);
