<?php
/**
 * Allow hard-deleting users who have orders:
 * - save cashier_name on orders
 * - user_id becomes nullable + ON DELETE SET NULL
 */
require __DIR__ . '/../config/database.php';

$pdo = db();

$col = $pdo->query("SHOW COLUMNS FROM orders LIKE 'cashier_name'")->fetch();
if (!$col) {
    $pdo->exec("ALTER TABLE orders ADD COLUMN cashier_name VARCHAR(100) NULL DEFAULT NULL AFTER user_id");
    echo "Added orders.cashier_name\n";
} else {
    echo "orders.cashier_name exists\n";
}

// Backfill names
$pdo->exec(
    "UPDATE orders o
     JOIN users u ON u.id = o.user_id
     SET o.cashier_name = u.full_name
     WHERE o.cashier_name IS NULL OR o.cashier_name = ''"
);
echo "Backfilled cashier names\n";

// Make user_id nullable
$pdo->exec("ALTER TABLE orders MODIFY user_id INT UNSIGNED NULL");

// Drop old FK if present and recreate as SET NULL
$fk = $pdo->query(
    "SELECT CONSTRAINT_NAME
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'orders'
       AND COLUMN_NAME = 'user_id'
       AND REFERENCED_TABLE_NAME = 'users'
     LIMIT 1"
)->fetchColumn();

if ($fk) {
    $pdo->exec("ALTER TABLE orders DROP FOREIGN KEY `" . str_replace('`', '``', $fk) . "`");
    echo "Dropped FK {$fk}\n";
}

$pdo->exec(
    "ALTER TABLE orders
     ADD CONSTRAINT fk_orders_user
     FOREIGN KEY (user_id) REFERENCES users(id)
     ON DELETE SET NULL ON UPDATE CASCADE"
);
echo "FK set to ON DELETE SET NULL\n";
echo "Done.\n";
