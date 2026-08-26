<?php
/**
 * Add order status column for cancel sale feature.
 * Safe to run multiple times.
 */
require __DIR__ . '/../config/database.php';

$pdo = db();
$col = $pdo->query("SHOW COLUMNS FROM orders LIKE 'status'")->fetch();
if (!$col) {
    $pdo->exec(
        "ALTER TABLE orders
         ADD COLUMN status ENUM('completed','cancelled') NOT NULL DEFAULT 'completed' AFTER change_amount,
         ADD COLUMN cancelled_at TIMESTAMP NULL DEFAULT NULL AFTER status,
         ADD COLUMN cancel_reason VARCHAR(255) NULL DEFAULT NULL AFTER cancelled_at"
    );
    echo "Added orders.status columns.\n";
} else {
    echo "orders.status already exists.\n";
}
