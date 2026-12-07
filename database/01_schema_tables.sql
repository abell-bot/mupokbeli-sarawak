-- ============================================================================
-- MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
-- TMN3223 / TMT3693 Web Application Development - Final Assessment
-- Module Owner: Member 2 (Marcella Markus - 104863) - Database & Activity Log
-- Database Engine: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS mupokbeli_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mupokbeli_db;

-- Disable foreign key checks temporarily only for clean re-import during dev
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS states;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- TABLE 1: states
-- Purpose: Lookup list of Malaysian states (Section 5: "state chosen from a list")
-- Relationship: 1 State -> Many Users, 1 State -> Many Orders (1:M)
-- ============================================================================
CREATE TABLE states (
    state_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    state_name VARCHAR(50) NOT NULL UNIQUE,
    shipping_zone ENUM('Sarawak', 'Sabah_Labuan', 'Peninsular') NOT NULL,
    base_shipping_rm DECIMAL(6,2) NOT NULL DEFAULT 10.00,
    CONSTRAINT chk_shipping_non_negative CHECK (base_shipping_rm >= 0.00)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLE 2: users
-- Purpose: Stores Registered Members and Administrators (Section 2 & 5)
-- Rules enforced at DB level:
--   * email: max 100 chars, unique, stored in lowercase
--   * postcode: exact 5 digits
--   * password_hash: stores bcrypt/Argon2 hash (never plain text)
-- ============================================================================
CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    address_line VARCHAR(200) NOT NULL,
    postcode CHAR(5) NOT NULL,
    city VARCHAR(80) NOT NULL,
    state_id INT UNSIGNED NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_state
        FOREIGN KEY (state_id) REFERENCES states(state_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_fullname_len CHECK (CHAR_LENGTH(full_name) BETWEEN 3 AND 100),
    CONSTRAINT chk_address_len CHECK (CHAR_LENGTH(address_line) BETWEEN 10 AND 200),
    CONSTRAINT chk_email_lowercase CHECK (email = LOWER(email))
) ENGINE=InnoDB;

-- ============================================================================
-- TABLE 3: categories
-- Purpose: Craft product categories (Section 3: at least 4 categories)
-- Relationship: 1 Category -> Many Products (1:M)
-- ============================================================================
CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(80) NOT NULL UNIQUE,
    category_slug VARCHAR(90) NOT NULL UNIQUE,
    description VARCHAR(300) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================================
-- TABLE 4: products
-- Purpose: Sarawak traditional craft items (Section 3 & Section 5 rules)
-- Rules enforced at DB level:
--   * product_name: 3-100 chars, UNIQUE within its category
--   * description: 20-1000 chars
--   * price: > 0 and <= 99,999.99 (DECIMAL avoids floating-point rounding bugs)
--   * stock: whole number 0 to 9,999
-- ============================================================================
CREATE TABLE products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    description VARCHAR(1000) NOT NULL,
    price DECIMAL(7,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image_file VARCHAR(150) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_product_per_category UNIQUE (category_id, product_name),
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_product_name_len CHECK (CHAR_LENGTH(product_name) BETWEEN 3 AND 100),
    CONSTRAINT chk_product_desc_len CHECK (CHAR_LENGTH(description) BETWEEN 20 AND 1000),
    CONSTRAINT chk_product_price CHECK (price > 0.00 AND price <= 99999.99),
    CONSTRAINT chk_product_stock CHECK (stock <= 9999)
) ENGINE=InnoDB;

-- Index to speed up Member 4's live search, filtering, and sorting queries
CREATE INDEX idx_products_search ON products (is_available, category_id, price);

-- ============================================================================
-- TABLE 5: cart_items
-- Purpose: Persistent shopping basket for logged-in members (M:M between users & products)
-- Rule: cart quantity >= 1; duplicate product for same user updates quantity
-- ============================================================================
CREATE TABLE cart_items (
    cart_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT uq_user_cart_product UNIQUE (user_id, product_id),
    CONSTRAINT fk_cart_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_cart_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE CASCADE,
    CONSTRAINT chk_cart_qty CHECK (quantity >= 1 AND quantity <= 9999)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLE 6: orders
-- Purpose: Order header & delivery snapshot (Section 3 Order Lifecycle)
-- Why delivery fields are copied here: Preserves historical receipt address even
-- if the member edits their profile address months later (Rubric A2: Preserved History).
-- ============================================================================
CREATE TABLE orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(15) NOT NULL,
    delivery_address VARCHAR(200) NOT NULL,
    postcode CHAR(5) NOT NULL,
    city VARCHAR(80) NOT NULL,
    state_id INT UNSIGNED NOT NULL,
    subtotal_amount DECIMAL(9,2) NOT NULL,
    shipping_fee DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(7,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(9,2) NOT NULL,
    payment_method ENUM('DuitNow_QR', 'SPayGlobal', 'FPX_Online_Banking', 'Dummy_Card') NOT NULL DEFAULT 'DuitNow_QR',
    payment_reference VARCHAR(60) DEFAULT NULL,
    order_status ENUM(
        'Pending Payment',
        'Confirmed',
        'Processing',
        'Completed',
        'Cancelled',
        'Failed'
    ) NOT NULL DEFAULT 'Pending Payment',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_orders_state
        FOREIGN KEY (state_id) REFERENCES states(state_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_order_totals CHECK (subtotal_amount >= 0.00 AND total_amount >= 0.00)
) ENGINE=InnoDB;

CREATE INDEX idx_orders_analytics ON orders (order_status, created_at);

-- ============================================================================
-- TABLE 7: order_items
-- Purpose: Many-to-Many (M:M) bridge table between `orders` and `products`.
-- Why `unit_price` and `product_name_snapshot` are stored here:
--   If an Admin changes a craft's price tomorrow, past customer receipts MUST
--   still show the exact price paid at checkout!
-- ============================================================================
CREATE TABLE order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name_snapshot VARCHAR(100) NOT NULL,
    unit_price DECIMAL(7,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(9,2) NOT NULL,

    CONSTRAINT uq_order_product UNIQUE (order_id, product_id),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE RESTRICT,
    CONSTRAINT chk_item_qty CHECK (quantity >= 1),
    CONSTRAINT chk_item_price CHECK (unit_price > 0.00)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLE 8: order_status_history
-- Purpose: Tracks every valid transition in the Order State Machine
-- (Pending Payment -> Confirmed -> Processing -> Completed / Cancelled / Failed)
-- ============================================================================
CREATE TABLE order_status_history (
    history_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    old_status VARCHAR(30) DEFAULT NULL,
    new_status VARCHAR(30) NOT NULL,
    changed_by INT UNSIGNED DEFAULT NULL,
    remarks VARCHAR(255) DEFAULT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_history_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_history_user
        FOREIGN KEY (changed_by) REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- TABLE 9: audit_logs  (MEMBER 2 CORE FEATURE)
-- Purpose: Permanent CCTV security logbook of key Administrator actions:
--   1. Product price changes
--   2. Product stock changes
--   3. Order status changes
--   4. Product creation / availability toggles
-- ============================================================================
CREATE TABLE audit_logs (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED DEFAULT NULL,
    action_type ENUM(
        'PRICE_CHANGE',
        'STOCK_CHANGE',
        'ORDER_STATUS_CHANGE',
        'PRODUCT_CREATE',
        'PRODUCT_AVAILABILITY'
    ) NOT NULL,
    entity_type ENUM('product', 'order') NOT NULL,
    entity_id INT UNSIGNED NOT NULL,
    target_label VARCHAR(120) NOT NULL,
    field_changed VARCHAR(50) NOT NULL,
    old_value VARCHAR(255) DEFAULT NULL,
    new_value VARCHAR(255) NOT NULL,
    source_channel ENUM('PHP_APP', 'DB_TRIGGER') NOT NULL DEFAULT 'PHP_APP',
    ip_address VARCHAR(45) DEFAULT NULL,
    remarks VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_audit_admin
        FOREIGN KEY (admin_id) REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE INDEX idx_audit_filter ON audit_logs (action_type, entity_type, created_at);
