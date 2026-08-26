<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'cashier');

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) {
    flash('error', 'Invalid receipt.');
    redirect(BASE_PATH . '/pos/index.php');
}

$pdo = db();
$stmt = $pdo->prepare(
    "SELECT o.*, COALESCE(o.cashier_name, u.full_name, 'Unknown') AS cashier_name
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     WHERE o.id = ?"
);
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Receipt not found.');
    redirect(BASE_PATH . '/pos/index.php');
}

// Cashiers can only view their own receipts; admin can view all
if (current_user()['role'] === 'cashier' && (int)$order['user_id'] !== (int)current_user()['id']) {
    flash('error', 'You can only view your own receipts.');
    redirect(BASE_PATH . '/pos/sales.php');
}

$items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
$items->execute([$id]);
$orderItems = $items->fetchAll();

$shopName = get_setting('shop_name', 'AI Camera POS Shop');
$shopAddress = get_setting('shop_address', '');
$shopPhone = get_setting('shop_phone', '');

$payLabels = ['cash' => 'Cash', 'card' => 'Credit/Debit Card', 'qr' => 'QR Payment'];
$isCancelled = ($order['status'] ?? 'completed') === 'cancelled';

$pageTitle = 'Receipt ' . $order['receipt_no'];
require __DIR__ . '/../includes/header.php';
?>

<?php if ($isCancelled): ?>
    <div class="alert alert-danger text-center no-print">This sale was cancelled<?= !empty($order['cancelled_at']) ? ' on ' . e(date('d/m/Y H:i', strtotime($order['cancelled_at']))) : '' ?>.</div>
<?php endif; ?>

<div class="no-print mb-3 d-flex flex-wrap gap-2 justify-content-center align-items-center">
    <div class="d-flex align-items-center gap-2">
        <label for="receiptSize" class="mb-0 fw-semibold">Paper size</label>
        <select id="receiptSize" class="form-select" style="width:auto;min-width:140px">
            <option value="50">50mm</option>
            <option value="58">58mm</option>
            <option value="80" selected>80mm</option>
            <option value="112">112mm</option>
        </select>
    </div>
    <button type="button" class="btn btn-brand btn-pos" id="btnPrintReceipt">
        <i class="bi bi-printer"></i> Print Receipt
    </button>
    <?php if (!$isCancelled): ?>
    <form method="post" action="<?= e(BASE_PATH) ?>/pos/api/cancel_order.php" class="d-inline"
          onsubmit="return confirm('Cancel this sale? Stock will be restored.');">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
        <input type="hidden" name="return_to" value="<?= e(BASE_PATH . '/pos/receipt.php?id=' . (int)$order['id']) ?>">
        <button class="btn btn-outline-danger btn-pos">Cancel Sale</button>
    </form>
    <?php else: ?>
    <form method="post" action="<?= e(BASE_PATH) ?>/pos/api/delete_cancelled_order.php" class="d-inline"
          onsubmit="return confirm('Permanently delete this cancelled order?');">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
        <input type="hidden" name="return_to" value="<?= e(current_user()['role'] === 'admin' ? BASE_PATH . '/admin/sales.php' : BASE_PATH . '/pos/sales.php') ?>">
        <button class="btn btn-danger btn-pos">Delete Permanently</button>
    </form>
    <?php endif; ?>
    <a href="<?= e(BASE_PATH) ?>/pos/index.php" class="btn btn-outline-secondary btn-pos">Back to POS</a>
    <?php if (current_user()['role'] === 'admin'): ?>
        <a href="<?= e(BASE_PATH) ?>/admin/sales.php" class="btn btn-outline-secondary btn-pos">Sales</a>
    <?php else: ?>
        <a href="<?= e(BASE_PATH) ?>/pos/sales.php" class="btn btn-outline-secondary btn-pos">Sales History</a>
    <?php endif; ?>
</div>

<div class="receipt-paper receipt-size-80" id="receiptPaper">
    <div class="text-center mb-3">
        <strong class="receipt-shop-name"><?= e($shopName) ?></strong><br>
        <?php if ($shopAddress): ?><?= e($shopAddress) ?><br><?php endif; ?>
        <?php if ($shopPhone): ?>Tel: <?= e($shopPhone) ?><br><?php endif; ?>
        <div class="mt-2"><?= $isCancelled ? '*** CANCELLED ***' : '*** RECEIPT ***' ?></div>
    </div>

    <div class="mb-2">
        Receipt #: <?= e($order['receipt_no']) ?><br>
        Date: <?= e(date('d/m/Y H:i:s', strtotime($order['created_at']))) ?><br>
        Cashier: <?= e($order['cashier_name']) ?><br>
        Status: <?= $isCancelled ? 'CANCELLED' : 'COMPLETED' ?>
    </div>
    <hr>
    <table class="w-100 mb-2 receipt-table" style="border-collapse:collapse">
        <thead>
        <tr>
            <th align="left">Item</th>
            <th align="right">Qty</th>
            <th align="right">Price</th>
            <th align="right">Total</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($orderItems as $it): ?>
            <tr>
                <td><?= e($it['product_name']) ?></td>
                <td align="right"><?= (int)$it['quantity'] ?></td>
                <td align="right"><?= number_format((float)$it['price'], 2) ?></td>
                <td align="right"><?= number_format((float)$it['line_total'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <hr>
    <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e(money($order['subtotal'])) ?></span></div>
    <div class="d-flex justify-content-between"><span>Discount</span><span><?= e(money($order['discount'])) ?></span></div>
    <div class="d-flex justify-content-between fw-bold"><span>Grand Total</span><span><?= e(money($order['grand_total'])) ?></span></div>
    <hr>
    <div class="d-flex justify-content-between"><span>Payment</span><span><?= e($payLabels[$order['payment_method']] ?? $order['payment_method']) ?></span></div>
    <div class="d-flex justify-content-between"><span>Amount Paid</span><span><?= e(money($order['amount_paid'])) ?></span></div>
    <div class="d-flex justify-content-between"><span>Change</span><span><?= e(money($order['change_amount'])) ?></span></div>
    <div class="text-center mt-3">Thank you!</div>
</div>

<script>
(function () {
  const paper = document.getElementById('receiptPaper');
  const sizeSelect = document.getElementById('receiptSize');
  const sizes = ['50', '58', '80', '112'];
  const key = 'pos_receipt_size';

  function applySize(size) {
    if (!sizes.includes(size)) size = '80';
    sizes.forEach((s) => paper.classList.remove('receipt-size-' + s));
    paper.classList.add('receipt-size-' + size);
    paper.dataset.size = size;
    sizeSelect.value = size;
    try { localStorage.setItem(key, size); } catch (e) {}
  }

  const saved = (function () {
    try { return localStorage.getItem(key); } catch (e) { return null; }
  })();
  applySize(saved || '80');

  sizeSelect.addEventListener('change', function () {
    applySize(this.value);
  });

  document.getElementById('btnPrintReceipt').addEventListener('click', function () {
    window.print();
  });
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
