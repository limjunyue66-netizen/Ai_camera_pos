-- AI Camera POS System - Database Schema
-- Import this file in phpMyAdmin or: mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS ai_camera_pos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ai_camera_pos;

-- Categories
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Users
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin', 'cashier') NOT NULL DEFAULT 'cashier',
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Products
CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(50) NOT NULL UNIQUE,
  category_id INT UNSIGNED DEFAULT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) DEFAULT NULL,
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Orders
CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_no VARCHAR(30) NOT NULL UNIQUE,
  user_id INT UNSIGNED NULL,
  cashier_name VARCHAR(100) NULL DEFAULT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  grand_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  payment_method ENUM('cash', 'card', 'qr') NOT NULL,
  amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  change_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status ENUM('completed', 'cancelled') NOT NULL DEFAULT 'completed',
  cancelled_at TIMESTAMP NULL DEFAULT NULL,
  cancel_reason VARCHAR(255) NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Order items
CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED DEFAULT NULL,
  product_name VARCHAR(150) NOT NULL,
  sku VARCHAR(50) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL,
  line_total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_order_items_product
    FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- System settings (key-value)
CREATE TABLE settings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Audit logs
CREATE TABLE audit_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  action VARCHAR(100) NOT NULL,
  details TEXT,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_audit_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Default logins:
-- admin / admin123
-- john / 123456
INSERT INTO users (username, password, full_name, role, status) VALUES
('admin', '$2y$10$c9BosbZlNKzuvdLIvJmubu8ua6cF9Zce1CXfJhoONwr6JmHFRWdaq', 'System Admin', 'admin', 'active'),
('john', '$2y$10$ypvkDEi4bhSUZ/AI4rQohOciI02AhzopGeIkJWOlw0CWIXLTVzenu', 'Cashier', 'cashier', 'active');

-- Default settings
INSERT INTO settings (setting_key, setting_value) VALUES
('shop_name', 'AI Camera POS Shop'),
('shop_address', '123 Main Street'),
('shop_phone', '01X-XXXXXXX'),
('currency', 'RM'),
('gemini_api_key', ''),
('gemini_model', 'gemini-3.5-flash-lite'),
('low_stock_threshold', '10');

-- Sample categories
INSERT INTO categories (name, description) VALUES
('Beverages', 'Drinks and soft drinks'),
('Snacks', 'Chips, biscuits and snacks'),
('Bakery', 'Bread and baked goods'),
('Dairy', 'Milk and dairy products');

-- Sample products (no images yet)
INSERT INTO products (name, sku, category_id, price, stock, status) VALUES
('Coca Cola', 'BEV-COLA-330', 1, 2.50, 100, 'active'),
('Pepsi', 'BEV-PEPSI-330', 1, 2.50, 80, 'active'),
('Mineral Water', 'BEV-WATER-500', 1, 1.50, 150, 'active'),
('Potato Chips', 'SNK-CHIPS-01', 2, 3.50, 60, 'active'),
('Chocolate Bar', 'SNK-CHOC-01', 2, 2.00, 90, 'active'),
('White Bread', 'BKY-BREAD-01', 3, 3.00, 40, 'active'),
('Croissant', 'BKY-CROIS-01', 3, 4.50, 25, 'active'),
('Fresh Milk 1L', 'DRY-MILK-1L', 4, 6.50, 35, 'active');
