<?php
/**
 * Cancel a completed sale order and restore stock.
 */
require_once __DIR__ . '/../../includes/auth.php';

if (!is_logged_in() || !in_array(current_user()['role'], ['admin', 'cashier'], true)) {
    flash('error', 'Unauthorized.');
    redirect(BASE_PATH . '/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_PATH . '/pos/sales.php');
}

csrf_verify();

$orderId = (int)($_POST['order_id'] ?? 0);
$reason = trim($_POST['cancel_reason'] ?? '');
$returnTo = $_POST['return_to'] ?? (BASE_PATH . '/pos/sales.php');

// Only allow relative return paths inside this app
if (!is_string($returnTo) || strpos($returnTo, BASE_PATH) !== 0) {
    $returnTo = BASE_PATH . '/pos/sales.php';
}

if ($orderId < 1) {
    flash('error', 'Invalid order.');
    redirect($returnTo);
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    // Cashiers can cancel only their own orders; admin can cancel any
    if (current_user()['role'] === 'cashier' && (int)$order['user_id'] !== (int)current_user()['id']) {
        throw new RuntimeException('You can only cancel your own orders.');
    }

    $status = $order['status'] ?? 'completed';
    if ($status === 'cancelled') {
        throw new RuntimeException('This order is already cancelled.');
    }

    $items = $pdo->prepare('SELECT product_id, quantity, product_name FROM order_items WHERE order_id = ?');
    $items->execute([$orderId]);
    $orderItems = $items->fetchAll();

    $stockUpd = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
    foreach ($orderItems as $item) {
        if (!empty($item['product_id'])) {
            $stockUpd->execute([(int)$item['quantity'], (int)$item['product_id']]);
        }
    }

    $upd = $pdo->prepare(
        "UPDATE orders
         SET status = 'cancelled', cancelled_at = NOW(), cancel_reason = ?
         WHERE id = ? AND status = 'completed'"
    );
    $upd->execute([$reason !== '' ? $reason : null, $orderId]);

    if ($upd->rowCount() === 0) {
        throw new RuntimeException('Could not cancel order. It may already be cancelled.');
    }

    $pdo->commit();
    audit_log(
        (int)current_user()['id'],
        'order_cancel',
        'Cancelled order ' . $order['receipt_no'] . ($reason !== '' ? ' — ' . $reason : '')
    );
    flash('success', 'Sale cancelled. Stock restored for receipt ' . $order['receipt_no'] . '.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', $e->getMessage());
}

redirect($returnTo);
