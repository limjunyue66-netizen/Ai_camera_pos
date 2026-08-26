<?php
/**
 * Shared HTML header / navigation
 * Expects: $pageTitle (string), optional $bodyClass
 */
$user = current_user();
$shopName = get_setting('shop_name', 'AI Camera POS');
$pageTitle = $pageTitle ?? 'AI Camera POS';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e($shopName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_PATH) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= e($bodyClass) ?>">
<?php if ($user): ?>
<nav class="navbar navbar-expand-lg navbar-dark app-nav">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_PATH) ?>/index.php">
            <i class="bi bi-camera-fill me-1"></i><?= e($shopName) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($user['role'] === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/admin/index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/admin/products.php">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/admin/categories.php">Categories</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/admin/users.php">Users</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/admin/sales.php">Sales</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/admin/settings.php">Settings</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/pos/index.php">POS</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/pos/index.php">POS</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_PATH) ?>/pos/sales.php">Sales History</a></li>
                <?php endif; ?>
            </ul>
            <span class="navbar-text text-white-50 me-3 small">
                <?= e($user['full_name']) ?> (<?= e($user['role']) ?>)
            </span>
            <a class="btn btn-outline-light btn-sm" href="<?= e(BASE_PATH) ?>/logout.php">Logout</a>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="<?= $user ? 'container-fluid py-3 px-3 px-md-4' : '' ?>">
<?php foreach (get_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : ($flash['type'] === 'success' ? 'success' : 'info')) ?> alert-dismissible fade show" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endforeach; ?>
