<?php
/**
 * Checkout - save order, deduct stock
 */
require_once __DIR__ . '/../../includes/auth.php';

if (!is_logged_in() || !in_array(current_user()['role'], ['admin', 'cashier'], true)) {
    json_response(['error' => 'Unauthorized'], 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

if (!csrf_verify_json()) {
    json_response(['error' => 'Invalid CSRF token'], 403);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    // Also accept form-encoded JSON in "payload"
    $payload = json_decode($_POST['payload'] ?? '', true);
}
if (!is_array($payload)) {
    json_response(['error' => 'Invalid request body'], 400);
}

$items = $payload['items'] ?? [];
$discount = max(0, (float)($payload['discount'] ?? 0));
$paymentMethod = $payload['payment_method'] ?? 'cash';
$amountPaid = (float)($payload['amount_paid'] ?? 0);

if (!in_array($paymentMethod, ['cash', 'card', 'qr'], true)) {
    json_response(['error' => 'Invalid payment method'], 400);
}

if (!is_array($items) || count($items) === 0) {
    json_response(['error' => 'Cart is empty'], 400);
}

$pdo = db();
$lineItems = [];
$subtotal = 0.0;

try {
    $pdo->beginTransaction();

    foreach ($items as $item) {
        $productId = (int)($item['id'] ?? 0);
        $qty = (int)($item['quantity'] ?? 0);
        if ($productId < 1 || $qty < 1) {
            throw new RuntimeException('Invalid cart item.');
        }

        $stmt = $pdo->prepare('SELECT id, name, sku, price, stock FROM products WHERE id = ? AND status = ? FOR UPDATE');
        $stmt->execute([$productId, 'active']);
        $product = $stmt->fetch();
        if (!$product) {
            throw new RuntimeException('Product not found or inactive.');
        }
        if ((int)$product['stock'] < $qty) {
            throw new RuntimeException($product['name'] . ' has insufficient stock (available: ' . $product['stock'] . ').');
        }

        // Price ALWAYS from MySQL, never from client/AI
        $price = (float)$product['price'];
        $lineTotal = round($price * $qty, 2);
        $subtotal += $lineTotal;

        $lineItems[] = [
            'product_id' => (int)$product['id'],
            'product_name' => $product['name'],
            'sku' => $product['sku'],
            'price' => $price,
            'quantity' => $qty,
            'line_total' => $lineTotal,
        ];
    }

    $subtotal = round($subtotal, 2);
    if ($discount > $subtotal) {
        $discount = $subtotal;
    }
    $grandTotal = round($subtotal - $discount, 2);

    if ($paymentMethod === 'cash') {
        if ($amountPaid < $grandTotal) {
            throw new RuntimeException('Cash amount is less than grand total.');
        }
    } else {
        // Card / QR: treat as exact payment
        $amountPaid = $grandTotal;
    }
    $change = round(max(0, $amountPaid - $grandTotal), 2);

    $receiptNo = generate_receipt_no();
    $userId = (int)current_user()['id'];

    $ins = $pdo->prepare(
        'INSERT INTO orders (receipt_no, user_id, cashier_name, subtotal, discount, grand_total, payment_method, amount_paid, change_amount, status)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    );
    $cashierName = (string)(current_user()['full_name'] ?? 'Cashier');
    $ins->execute([$receiptNo, $userId, $cashierName, $subtotal, $discount, $grandTotal, $paymentMethod, $amountPaid, $change, 'completed']);
    $orderId = (int)$pdo->lastInsertId();

    $itemIns = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, sku, price, quantity, line_total)
         VALUES (?,?,?,?,?,?,?)'
    );
    $stockUpd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');

    foreach ($lineItems as $li) {
        $itemIns->execute([
            $orderId,
            $li['product_id'],
            $li['product_name'],
            $li['sku'],
            $li['price'],
            $li['quantity'],
            $li['line_total'],
        ]);
        $stockUpd->execute([$li['quantity'], $li['product_id'], $li['quantity']]);
        if ($stockUpd->rowCount() === 0) {
            throw new RuntimeException('Stock update failed for ' . $li['product_name']);
        }
    }

    $pdo->commit();
    audit_log($userId, 'checkout', 'Order ' . $receiptNo . ' total ' . $grandTotal);

    json_response([
        'ok' => true,
        'order_id' => $orderId,
        'receipt_no' => $receiptNo,
        'grand_total' => $grandTotal,
        'change' => $change,
        'receipt_url' => BASE_PATH . '/pos/receipt.php?id=' . $orderId,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['error' => $e->getMessage()], 400);
}
