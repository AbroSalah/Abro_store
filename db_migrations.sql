-- DB migrations for ABRO_STORE
-- 1) Add is_admin flag to users
ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;

-- 2) Categories table (optional)
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
);

-- 3) Add image column to products (optional)
ALTER TABLE products ADD COLUMN image VARCHAR(255) DEFAULT NULL;

-- 3b) Add description column to products
ALTER TABLE products ADD COLUMN description LONGTEXT DEFAULT NULL;

-- 4) Orders and order_items
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total DECIMAL(10,2) DEFAULT 0.00,
  status VARCHAR(30) DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

-- NOTE: Run this file in phpMyAdmin or MySQL CLI to update the DB schema.

-- 5) Email verification and password reset fields for users
-- DISABLED: Email verification has been removed from this installation
-- Uncomment the below lines if you want to re-enable email verification
-- ALTER TABLE users
--  ADD COLUMN verified TINYINT(1) NOT NULL DEFAULT 0,
--  ADD COLUMN verification_token VARCHAR(64) DEFAULT NULL,
--  ADD COLUMN password_reset_token VARCHAR(64) DEFAULT NULL,
--  ADD COLUMN password_reset_expires DATETIME DEFAULT NULL;
