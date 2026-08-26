<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();

// Delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT image FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $prod = $stmt->fetch();
    if ($prod) {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        if (!empty($prod['image']) && is_file(UPLOAD_DIR . $prod['image'])) {
            @unlink(UPLOAD_DIR . $prod['image']);
        }
        audit_log((int)current_user()['id'], 'product_delete', 'Deleted product #' . $id);
        flash('success', 'Product deleted.');
    }
    redirect(BASE_PATH . '/admin/products.php');
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id";
$params = [];
if ($q !== '') {
    $sql .= ' WHERE p.name LIKE ? OR p.sku LIKE ?';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$sql .= ' ORDER BY p.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Products';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h2 class="mb-0">Products</h2>
    <a href="<?= e(BASE_PATH) ?>/admin/product_form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add Product</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-4">
        <input type="search" name="q" class="form-control" placeholder="Search name or SKU..." value="<?= e($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Search</button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Name</th>
                <th>SKU</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Status</th>
                <th>Created</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$products): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No products found</td></tr>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><?= (int)$p['id'] ?></td>
                        <td><img src="<?= e(product_image_url($p['image'])) ?>" class="product-thumb" alt=""></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['sku']) ?></td>
                        <td><?= e($p['category_name'] ?? '-') ?></td>
                        <td><?= e(money($p['price'])) ?></td>
                        <td class="<?= (int)$p['stock'] <= (int)get_setting('low_stock_threshold', '10') ? 'low-stock' : '' ?>">
                            <?= (int)$p['stock'] ?>
                        </td>
                        <td>
                            <span class="badge text-bg-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?>">
                                <?= e($p['status']) ?>
                            </span>
                        </td>
                        <td><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
                        <td class="table-actions text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_PATH) ?>/admin/product_form.php?id=<?= (int)$p['id'] ?>">Edit</a>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this product?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
