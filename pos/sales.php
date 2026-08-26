<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'cashier');

$pdo = db();
$user = current_user();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if ($user['role'] === 'admin') {
    $stmt = $pdo->prepare(
        "SELECT o.*, COALESCE(o.cashier_name, u.full_name, 'Unknown') AS cashier_name
         FROM orders o
         LEFT JOIN users u ON u.id = o.user_id
         WHERE DATE(o.created_at) BETWEEN ? AND ?
         ORDER BY o.created_at DESC"
    );
    $stmt->execute([$from, $to]);
} else {
    $stmt = $pdo->prepare(
        "SELECT o.*, COALESCE(o.cashier_name, u.full_name, 'Unknown') AS cashier_name
         FROM orders o
         LEFT JOIN users u ON u.id = o.user_id
         WHERE o.user_id = ? AND DATE(o.created_at) BETWEEN ? AND ?
         ORDER BY o.created_at DESC"
    );
    $stmt->execute([(int)$user['id'], $from, $to]);
}
$orders = $stmt->fetchAll();

$pageTitle = 'Sales History';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h2 class="mb-0">Sales History</h2>
    <a href="<?= e(BASE_PATH) ?>/pos/index.php" class="btn btn-brand">Open POS</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-auto">
        <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
    </div>
    <div class="col-auto">
        <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filter</button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
            <tr>
                <th>Receipt</th>
                <?php if ($user['role'] === 'admin'): ?><th>Cashier</th><?php endif; ?>
                <th>Payment</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No sales found</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $o): ?>
                    <?php $isCancelled = ($o['status'] ?? 'completed') === 'cancelled'; ?>
                    <tr class="<?= $isCancelled ? 'table-secondary' : '' ?>">
                        <td><?= e($o['receipt_no']) ?></td>
                        <?php if ($user['role'] === 'admin'): ?><td><?= e($o['cashier_name']) ?></td><?php endif; ?>
                        <td><?= e(strtoupper($o['payment_method'])) ?></td>
                        <td><?= e(money($o['grand_total'])) ?></td>
                        <td>
                            <?php if ($isCancelled): ?>
                                <span class="badge text-bg-danger">Cancelled</span>
                            <?php else: ?>
                                <span class="badge text-bg-success">Completed</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(date('d M Y H:i', strtotime($o['created_at']))) ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_PATH) ?>/pos/receipt.php?id=<?= (int)$o['id'] ?>">Receipt</a>
                            <?php if (!$isCancelled): ?>
                            <form method="post" action="<?= e(BASE_PATH) ?>/pos/api/cancel_order.php" class="d-inline"
                                  onsubmit="return confirm('Cancel this sale? Stock will be restored.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                <input type="hidden" name="return_to" value="<?= e(BASE_PATH . '/pos/sales.php?from=' . urlencode($from) . '&to=' . urlencode($to)) ?>">
                                <button class="btn btn-sm btn-outline-danger">Cancel</button>
                            </form>
                            <?php else: ?>
                            <form method="post" action="<?= e(BASE_PATH) ?>/pos/api/delete_cancelled_order.php" class="d-inline"
                                  onsubmit="return confirm('Permanently delete this cancelled order?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                <input type="hidden" name="return_to" value="<?= e(BASE_PATH . '/pos/sales.php?from=' . urlencode($from) . '&to=' . urlencode($to)) ?>">
                                <button class="btn btn-sm btn-danger">Delete</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
