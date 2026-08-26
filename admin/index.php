<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();
$threshold = (int)get_setting('low_stock_threshold', '10');

$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$totalStock = (int)$pdo->query("SELECT COALESCE(SUM(stock),0) FROM products WHERE status = 'active'")->fetchColumn();
$todaySales = (float)$pdo->query("SELECT COALESCE(SUM(grand_total),0) FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'completed'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();

$lowStock = $pdo->prepare(
    "SELECT id, name, sku, stock FROM products WHERE status = 'active' AND stock <= ? ORDER BY stock ASC LIMIT 10"
);
$lowStock->execute([$threshold]);
$lowStockItems = $lowStock->fetchAll();

$recent = $pdo->query(
    "SELECT o.*, COALESCE(o.cashier_name, u.full_name, 'Unknown') AS cashier_name
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     WHERE o.status = 'completed'
     ORDER BY o.created_at DESC
     LIMIT 8"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h2 class="mb-0">Dashboard</h2>
    <a href="<?= e(BASE_PATH) ?>/pos/index.php" class="btn btn-brand"><i class="bi bi-camera me-1"></i> Open POS</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Total Products</div>
            <div class="stat-value"><?= $totalProducts ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Total Stock</div>
            <div class="stat-value"><?= $totalStock ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Today's Sales</div>
            <div class="stat-value"><?= e(money($todaySales)) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card p-3">
            <div class="stat-label">Total Orders</div>
            <div class="stat-value"><?= $totalOrders ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Low Stock (≤ <?= $threshold ?>)</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Product</th><th>SKU</th><th>Stock</th></tr></thead>
                    <tbody>
                    <?php if (!$lowStockItems): ?>
                        <tr><td colspan="3" class="text-muted text-center py-3">No low-stock products</td></tr>
                    <?php else: ?>
                        <?php foreach ($lowStockItems as $p): ?>
                            <tr>
                                <td><?= e($p['name']) ?></td>
                                <td><?= e($p['sku']) ?></td>
                                <td class="low-stock"><?= (int)$p['stock'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span>Recent Orders</span>
                <a href="<?= e(BASE_PATH) ?>/admin/sales.php" class="small">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                    <tr><th>Receipt</th><th>Cashier</th><th>Total</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent): ?>
                        <tr><td colspan="5" class="text-muted text-center py-3">No orders yet</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent as $o): ?>
                            <tr>
                                <td><a href="<?= e(BASE_PATH) ?>/pos/receipt.php?id=<?= (int)$o['id'] ?>"><?= e($o['receipt_no']) ?></a></td>
                                <td><?= e($o['cashier_name']) ?></td>
                                <td><?= e(money($o['grand_total'])) ?></td>
                                <td>
                                    <?php if (($o['status'] ?? 'completed') === 'cancelled'): ?>
                                        <span class="badge text-bg-danger">Cancelled</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-success">Completed</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(date('d M Y H:i', strtotime($o['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
