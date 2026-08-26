<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$product = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        flash('error', 'Product not found.');
        redirect(BASE_PATH . '/admin/products.php');
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name = trim($_POST['name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '') {
        $errors[] = 'Product name is required.';
    }
    if ($sku === '') {
        $errors[] = 'SKU is required.';
    }
    if ($price < 0) {
        $errors[] = 'Price cannot be negative.';
    }
    if ($stock < 0) {
        $errors[] = 'Stock cannot be negative.';
    }

    // Unique SKU
    $chk = $pdo->prepare('SELECT id FROM products WHERE sku = ? AND id <> ? LIMIT 1');
    $chk->execute([$sku, $id]);
    if ($chk->fetch()) {
        $errors[] = 'SKU already exists.';
    }

    $imageName = $product['image'] ?? null;
    try {
        if (!empty($_FILES['image']['name'])) {
            $newImage = upload_product_image($_FILES['image']);
            if ($newImage) {
                if ($imageName && is_file(UPLOAD_DIR . $imageName)) {
                    @unlink(UPLOAD_DIR . $imageName);
                }
                $imageName = $newImage;
            }
        }
    } catch (Throwable $ex) {
        $errors[] = $ex->getMessage();
    }

    if (!$errors) {
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE products SET name=?, sku=?, category_id=?, price=?, stock=?, image=?, status=? WHERE id=?'
            );
            $stmt->execute([$name, $sku, $categoryId, $price, $stock, $imageName, $status, $id]);
            audit_log((int)current_user()['id'], 'product_update', 'Updated product #' . $id);
            flash('success', 'Product updated.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, sku, category_id, price, stock, image, status) VALUES (?,?,?,?,?,?,?)'
            );
            $stmt->execute([$name, $sku, $categoryId, $price, $stock, $imageName, $status]);
            audit_log((int)current_user()['id'], 'product_create', 'Created product ' . $name);
            flash('success', 'Product added.');
        }
        redirect(BASE_PATH . '/admin/products.php');
    }

    $product = [
        'name' => $name,
        'sku' => $sku,
        'category_id' => $categoryId,
        'price' => $price,
        'stock' => $stock,
        'status' => $status,
        'image' => $imageName,
    ];
}

$pageTitle = $id ? 'Edit Product' : 'Add Product';
require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h4 mb-3"><?= e($pageTitle) ?></h2>
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2"><?= e($err) ?></div>
                <?php endforeach; ?>
                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Product Name *</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($product['name'] ?? '') ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">SKU *</label>
                            <input type="text" name="sku" class="form-control" required value="<?= e($product['sku'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">— None —</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= ((int)($product['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>>
                                        <?= e($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Price (RM) *</label>
                            <input type="number" step="0.01" min="0" name="price" class="form-control" required
                                   value="<?= e($product['price'] ?? '0.00') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Stock *</label>
                            <input type="number" min="0" name="stock" class="form-control" required
                                   value="<?= e($product['stock'] ?? '0') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="active" <?= (($product['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= (($product['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Product Image</label>
                        <?php if (!empty($product['image'])): ?>
                            <div class="mb-2">
                                <img src="<?= e(product_image_url($product['image'])) ?>" class="product-thumb" style="width:80px;height:80px;" alt="">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <div class="form-text">JPG, PNG, WEBP or GIF. Max 5MB.</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-brand">Save Product</button>
                        <a href="<?= e(BASE_PATH) ?>/admin/products.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
