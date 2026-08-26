<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($name === '') {
            flash('error', 'Category name is required.');
        } elseif ($id > 0) {
            $pdo->prepare('UPDATE categories SET name=?, description=? WHERE id=?')->execute([$name, $description, $id]);
            flash('success', 'Category updated.');
        } else {
            $pdo->prepare('INSERT INTO categories (name, description) VALUES (?,?)')->execute([$name, $description]);
            flash('success', 'Category added.');
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        flash('success', 'Category deleted.');
    }

    redirect(BASE_PATH . '/admin/categories.php');
}

$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
     FROM categories c ORDER BY c.name'
)->fetchAll();

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    foreach ($categories as $c) {
        if ((int)$c['id'] === $editId) {
            $edit = $c;
            break;
        }
    }
}

$pageTitle = 'Categories';
require __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5"><?= $edit ? 'Edit Category' : 'Add Category' ?></h2>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($edit['name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control" value="<?= e($edit['description'] ?? '') ?>">
                    </div>
                    <button class="btn btn-brand"><?= $edit ? 'Update' : 'Add' ?></button>
                    <?php if ($edit): ?>
                        <a href="<?= e(BASE_PATH) ?>/admin/categories.php" class="btn btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead class="table-light">
                    <tr><th>Name</th><th>Description</th><th>Products</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><?= e($c['name']) ?></td>
                            <td><?= e($c['description'] ?? '') ?></td>
                            <td><?= (int)$c['product_count'] ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$c['id'] ?>">Edit</a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete category?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
