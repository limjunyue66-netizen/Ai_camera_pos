<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'cashier');

$pdo = db();
$products = $pdo->query(
    "SELECT id, name, sku, price, stock FROM products WHERE status = 'active' ORDER BY name"
)->fetchAll();

$pageTitle = 'POS';
$bodyClass = 'pos-page';
$extraScripts = [BASE_PATH . '/assets/js/pos.js'];
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h2 class="mb-0"><i class="bi bi-shop me-1"></i> Point of Sale</h2>
    <span class="text-muted small">Cashier: <?= e(current_user()['full_name']) ?></span>
</div>

<div class="pos-wrap">
    <!-- Left: Camera / AI detection -->
    <div class="pos-panel">
        <h3 class="h5 mb-3">AI Camera Scan</h3>
        <video id="cameraPreview" playsinline autoplay muted></video>
        <canvas id="captureCanvas" class="d-none" aria-hidden="true"></canvas>

        <div class="d-grid gap-2 mt-2">
            <button type="button" class="btn btn-brand btn-pos" id="btnOpenCamera">
                <i class="bi bi-camera-video"></i> Open Camera
            </button>
            <button type="button" class="btn btn-warning btn-pos" id="btnCapture" disabled>
                <i class="bi bi-camera"></i> Take Photo &amp; Detect
            </button>
            <label class="btn btn-outline-secondary btn-pos mb-0">
                <i class="bi bi-image"></i> Upload Photo Instead
                <input type="file" id="imageUpload" accept="image/*" capture="environment" class="d-none">
            </label>
        </div>

        <div class="mt-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h4 class="h6 mb-0">Detected Products</h4>
                <button type="button" class="btn btn-sm btn-success" id="btnAddDetected" disabled>
                    Add to Cart
                </button>
            </div>
            <div id="detectStatus" class="alert d-none mb-2"></div>
            <div id="detectedList" class="d-flex flex-column gap-2">
                <p class="text-muted small mb-0">Take a photo to detect products.</p>
            </div>
        </div>

        <hr>
        <h4 class="h6">Manual Add</h4>
        <div class="row g-2">
            <div class="col-12 col-md-7">
                <select id="manualProduct" class="form-select">
                    <option value="">Select product...</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"
                                data-name="<?= e($p['name']) ?>"
                                data-sku="<?= e($p['sku']) ?>"
                                data-price="<?= e($p['price']) ?>"
                                data-stock="<?= (int)$p['stock'] ?>">
                            <?= e($p['name']) ?> (<?= e(money($p['price'])) ?>) — stock <?= (int)$p['stock'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-4 col-md-2">
                <input type="number" id="manualQty" class="form-control" min="1" value="1">
            </div>
            <div class="col-8 col-md-3">
                <button type="button" class="btn btn-outline-primary w-100" id="btnManualAdd">Add</button>
            </div>
        </div>
    </div>

    <!-- Right: Cart + Checkout -->
    <div class="pos-panel">
        <h3 class="h5 mb-3">Cart</h3>
        <div class="table-responsive">
            <table class="table align-middle" id="cartTable">
                <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th style="width:90px">Qty</th>
                    <th>Total</th>
                    <th></th>
                </tr>
                </thead>
                <tbody id="cartBody">
                <tr id="cartEmpty"><td colspan="5" class="text-muted text-center">Cart is empty</td></tr>
                </tbody>
            </table>
        </div>

        <div class="cart-totals mt-2">
            <div class="d-flex justify-content-between mb-1">
                <span>Subtotal</span><span id="subtotalText">RM0.00</span>
            </div>
            <div class="d-flex justify-content-between mb-1 align-items-center gap-2">
                <span>Discount</span>
                <input type="number" id="discountInput" class="form-control form-control-sm" style="max-width:120px" min="0" step="0.01" value="0">
            </div>
            <div class="d-flex justify-content-between grand border-top pt-2 mt-2">
                <span>Grand Total</span><span id="grandTotalText">RM0.00</span>
            </div>
        </div>

        <div class="mt-3">
            <label class="form-label fw-semibold">Payment Method</label>
            <div class="btn-group w-100" role="group">
                <input type="radio" class="btn-check" name="payMethod" id="payCash" value="cash" checked>
                <label class="btn btn-outline-secondary" for="payCash">Cash</label>
                <input type="radio" class="btn-check" name="payMethod" id="payCard" value="card">
                <label class="btn btn-outline-secondary" for="payCard">Card</label>
                <input type="radio" class="btn-check" name="payMethod" id="payQr" value="qr">
                <label class="btn btn-outline-secondary" for="payQr">QR</label>
            </div>
        </div>

        <div class="row g-2 mt-2" id="cashFields">
            <div class="col-6">
                <label class="form-label">Amount Paid</label>
                <input type="number" id="amountPaid" class="form-control form-control-lg" min="0" step="0.01" value="0">
            </div>
            <div class="col-6">
                <label class="form-label">Change</label>
                <input type="text" id="changeAmount" class="form-control form-control-lg" readonly value="RM0.00">
            </div>
        </div>

        <div id="checkoutAlert" class="alert d-none mt-3 mb-0"></div>

        <div class="d-grid gap-2 mt-3">
            <button type="button" class="btn btn-success btn-pos" id="btnCheckout">
                <i class="bi bi-bag-check"></i> Checkout
            </button>
            <button type="button" class="btn btn-outline-danger btn-pos" id="btnClearCart">Clear Cart</button>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
