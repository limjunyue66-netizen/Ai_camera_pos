<?php
/**
 * Permanently delete a cancelled order (and its items via FK cascade).
 */
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin', 'cashier');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_PATH . '/pos/sales.php');
}

csrf_verify();

$orderId = (int)($_POST['order_id'] ?? 0);
$clearAll = ($_POST['action'] ?? '') === 'clear_all_cancelled';
$returnTo = $_POST['return_to'] ?? (BASE_PATH . '/pos/sales.php');
if (!is_string($returnTo) || strpos($returnTo, BASE_PATH) !== 0) {
    $returnTo = BASE_PATH . '/pos/sales.php';
}

$pdo = db();
$user = current_user();

try {
    if ($clearAll) {
        if ($user['role'] !== 'admin') {
            throw new RuntimeException('Only admin can clear all cancelled orders.');
        }
        $stmt = $pdo->prepare("DELETE FROM orders WHERE status = 'cancelled'");
        $stmt->execute();
        $n = $stmt->rowCount();
        audit_log((int)$user['id'], 'orders_clear_cancelled', 'Deleted ' . $n . ' cancelled order(s)');
        flash('success', $n > 0 ? ("Cleared {$n} cancelled order(s).") : 'No cancelled orders to clear.');
        redirect($returnTo);
    }

    if ($orderId < 1) {
        throw new RuntimeException('Invalid order.');
    }

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        throw new RuntimeException('Order not found.');
    }
    if (($order['status'] ?? '') !== 'cancelled') {
        throw new RuntimeException('Only cancelled orders can be permanently deleted. Cancel the sale first.');
    }
    if ($user['role'] === 'cashier' && (int)($order['user_id'] ?? 0) !== (int)$user['id']) {
        // Orders from deleted cashiers may have null user_id — cashiers cannot delete those
        throw new RuntimeException('You can only delete your own cancelled orders.');
    }

    $pdo->prepare('DELETE FROM orders WHERE id = ? AND status = ?')->execute([$orderId, 'cancelled']);
    audit_log((int)$user['id'], 'order_delete', 'Deleted cancelled order ' . $order['receipt_no']);
    flash('success', 'Cancelled order deleted permanently.');
} catch (Throwable $e) {
    flash('error', $e->getMessage());
}

redirect($returnTo);
