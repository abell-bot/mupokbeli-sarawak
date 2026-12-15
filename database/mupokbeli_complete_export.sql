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


-- ============================================================================
-- MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
-- File: 02_audit_triggers.sql
-- Module Owner: Member 2 (Marcella Markus - 104863) - Automatic Activity Log
-- Purpose:
--   Automatically records changes to Product Price, Product Stock, Product
--   Availability, and Order Status inside `audit_logs` & `order_status_history`
--   even if another page updates a table without calling PHP helper manually!
--
-- How PHP talks to these triggers (Optional Session Variables):
--   SET @current_admin_id = 1;               -- Who is logged in as Admin
--   SET @current_admin_ip = '127.0.0.1';     -- Admin's IP address
--   SET @current_audit_remarks = 'Restock';  -- Reason note
--   SET @skip_db_audit_trigger = 1;          -- Set by PHP logAdminAction() to avoid double logging
--   SET @is_customer_checkout = 1;           -- Set by Member 6 checkout so customer buys aren't logged as admin edits
-- ============================================================================

USE mupokbeli_db;

DROP TRIGGER IF EXISTS trg_products_after_insert_audit;
DROP TRIGGER IF EXISTS trg_products_after_update_audit;
DROP TRIGGER IF EXISTS trg_orders_after_insert_history;
DROP TRIGGER IF EXISTS trg_orders_after_update_audit;

DELIMITER $$

-- ----------------------------------------------------------------------------
-- TRIGGER 1: Log when an Admin creates a brand-new craft product
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_products_after_insert_audit
AFTER INSERT ON products
FOR EACH ROW
BEGIN
    IF COALESCE(@skip_db_audit_trigger, 0) = 0 THEN
        INSERT INTO audit_logs (
            admin_id,
            action_type,
            entity_type,
            entity_id,
            target_label,
            field_changed,
            old_value,
            new_value,
            source_channel,
            ip_address,
            remarks
        ) VALUES (
            @current_admin_id,
            'PRODUCT_CREATE',
            'product',
            NEW.product_id,
            NEW.product_name,
            'new_product',
            NULL,
            CONCAT('RM ', FORMAT(NEW.price, 2), ' | Stock: ', NEW.stock),
            'DB_TRIGGER',
            @current_admin_ip,
            COALESCE(@current_audit_remarks, 'New Sarawak craft added to catalog')
        );
    END IF;
END$$

-- ----------------------------------------------------------------------------
-- TRIGGER 2: Automatically catch Price, Stock, or Availability changes!
-- Analogy: Security CCTV camera watching the `products` shelf 24/7.
-- `OLD` = value before the edit; `NEW` = value after the edit.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_products_after_update_audit
AFTER UPDATE ON products
FOR EACH ROW
BEGIN
    IF COALESCE(@skip_db_audit_trigger, 0) = 0 THEN

        -- A) Check if PRICE changed
        IF OLD.price <> NEW.price THEN
            INSERT INTO audit_logs (
                admin_id,
                action_type,
                entity_type,
                entity_id,
                target_label,
                field_changed,
                old_value,
                new_value,
                source_channel,
                ip_address,
                remarks
            ) VALUES (
                @current_admin_id,
                'PRICE_CHANGE',
                'product',
                NEW.product_id,
                NEW.product_name,
                'price',
                CONCAT('RM ', FORMAT(OLD.price, 2)),
                CONCAT('RM ', FORMAT(NEW.price, 2)),
                'DB_TRIGGER',
                @current_admin_ip,
                COALESCE(@current_audit_remarks, 'Admin updated craft price')
            );
        END IF;

        -- B) Check if STOCK changed (skip if it's a normal customer checkout deduction)
        IF OLD.stock <> NEW.stock AND COALESCE(@is_customer_checkout, 0) = 0 THEN
            INSERT INTO audit_logs (
                admin_id,
                action_type,
                entity_type,
                entity_id,
                target_label,
                field_changed,
                old_value,
                new_value,
                source_channel,
                ip_address,
                remarks
            ) VALUES (
                @current_admin_id,
                'STOCK_CHANGE',
                'product',
                NEW.product_id,
                NEW.product_name,
                'stock',
                CAST(OLD.stock AS CHAR),
                CAST(NEW.stock AS CHAR),
                'DB_TRIGGER',
                @current_admin_ip,
                COALESCE(@current_audit_remarks, 'Admin adjusted craft inventory')
            );
        END IF;

        -- C) Check if AVAILABILITY status (Active/Hidden) changed
        IF OLD.is_available <> NEW.is_available THEN
            INSERT INTO audit_logs (
                admin_id,
                action_type,
                entity_type,
                entity_id,
                target_label,
                field_changed,
                old_value,
                new_value,
                source_channel,
                ip_address,
                remarks
            ) VALUES (
                @current_admin_id,
                'PRODUCT_AVAILABILITY',
                'product',
                NEW.product_id,
                NEW.product_name,
                'is_available',
                IF(OLD.is_available = 1, 'Available', 'Hidden'),
                IF(NEW.is_available = 1, 'Available', 'Hidden'),
                'DB_TRIGGER',
                @current_admin_ip,
                COALESCE(@current_audit_remarks, 'Admin toggled product visibility')
            );
        END IF;

    END IF;
END$$

-- ----------------------------------------------------------------------------
-- TRIGGER 3: Record initial status when a new Order is created
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_orders_after_insert_history
AFTER INSERT ON orders
FOR EACH ROW
BEGIN
    INSERT INTO order_status_history (
        order_id,
        old_status,
        new_status,
        changed_by,
        remarks
    ) VALUES (
        NEW.order_id,
        NULL,
        NEW.order_status,
        NEW.user_id,
        'Order created at checkout'
    );
END$$

-- ----------------------------------------------------------------------------
-- TRIGGER 4: Enforce valid Order Status Flow + Log Order Status Changes!
-- Section 3 Requirement:
--   Order flow: Pending Payment -> Confirmed -> Processing -> Completed,
--   plus Cancelled/Failed. Reject invalid transitions!
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_orders_before_update_validate_flow
BEFORE UPDATE ON orders
FOR EACH ROW
BEGIN
    IF OLD.order_status <> NEW.order_status THEN
        -- Once Completed, Cancelled, or Failed, status is final and cannot move backwards!
        IF OLD.order_status IN ('Completed', 'Cancelled', 'Failed') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Invalid order transition: Completed, Cancelled, or Failed orders cannot change status.';
        END IF;

        -- From Pending Payment -> only Confirmed, Cancelled, or Failed allowed
        IF OLD.order_status = 'Pending Payment'
           AND NEW.order_status NOT IN ('Confirmed', 'Cancelled', 'Failed') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Invalid order transition from Pending Payment.';
        END IF;

        -- From Confirmed -> only Processing or Cancelled allowed
        IF OLD.order_status = 'Confirmed'
           AND NEW.order_status NOT IN ('Processing', 'Cancelled') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Invalid order transition from Confirmed (must move to Processing or Cancelled).';
        END IF;

        -- From Processing -> only Completed or Cancelled allowed
        IF OLD.order_status = 'Processing'
           AND NEW.order_status NOT IN ('Completed', 'Cancelled') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Invalid order transition from Processing (must move to Completed or Cancelled).';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_orders_after_update_audit
AFTER UPDATE ON orders
FOR EACH ROW
BEGIN
    IF OLD.order_status <> NEW.order_status THEN

        -- 1. Always append to `order_status_history` timeline for Buyer tracking
        INSERT INTO order_status_history (
            order_id,
            old_status,
            new_status,
            changed_by,
            remarks
        ) VALUES (
            NEW.order_id,
            OLD.order_status,
            NEW.order_status,
            @current_admin_id,
            COALESCE(@current_audit_remarks, 'Order status updated')
        );

        -- 2. Also append to `audit_logs` for Admin Activity Log
        IF COALESCE(@skip_db_audit_trigger, 0) = 0 THEN
            INSERT INTO audit_logs (
                admin_id,
                action_type,
                entity_type,
                entity_id,
                target_label,
                field_changed,
                old_value,
                new_value,
                source_channel,
                ip_address,
                remarks
            ) VALUES (
                @current_admin_id,
                'ORDER_STATUS_CHANGE',
                'order',
                NEW.order_id,
                NEW.order_number,
                'order_status',
                OLD.order_status,
                NEW.order_status,
                'DB_TRIGGER',
                @current_admin_ip,
                COALESCE(@current_audit_remarks, 'Order lifecycle status updated')
            );
        END IF;

    END IF;
END$$

DELIMITER ;


-- ============================================================================
-- MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
-- File: 03_seed_sarawak_crafts.sql
-- Module Owner: Member 2 (Marcella Markus - 104863)
-- Purpose:
--   Seeds Malaysian states, sample Admin & Member accounts, 5 Sarawak Craft
--   categories, 20 Sarawak Craft products, sample orders, and audit log history.
-- ============================================================================

USE mupokbeli_db;

-- Temporarily pause DB audit trigger while loading initial seed catalog
SET @skip_db_audit_trigger = 1;

-- ----------------------------------------------------------------------------
-- 1. Seed All 16 Malaysian States & Federal Territories (Section 5 Dropdown)
-- ----------------------------------------------------------------------------
INSERT INTO states (state_name, shipping_zone, base_shipping_rm) VALUES
('Sarawak', 'Sarawak', 8.00),
('Sabah', 'Sabah_Labuan', 14.00),
('W.P. Labuan', 'Sabah_Labuan', 14.00),
('Johor', 'Peninsular', 18.00),
('Kedah', 'Peninsular', 18.00),
('Kelantan', 'Peninsular', 18.00),
('Melaka', 'Peninsular', 18.00),
('Negeri Sembilan', 'Peninsular', 18.00),
('Pahang', 'Peninsular', 18.00),
('Perak', 'Peninsular', 18.00),
('Perlis', 'Peninsular', 18.00),
('Pulau Pinang', 'Peninsular', 18.00),
('Selangor', 'Peninsular', 18.00),
('Terengganu', 'Peninsular', 18.00),
('W.P. Kuala Lumpur', 'Peninsular', 18.00),
('W.P. Putrajaya', 'Peninsular', 18.00);

-- ----------------------------------------------------------------------------
-- 2. Seed All 8 Team Members + Dedicated Lecturer Test Accounts
-- Every account has its own uniquely salted PHP PASSWORD_BCRYPT hash:
--   * Team Accounts (8 members)        : Kraf@Sarawak2026
--   * Lecturer Admin (admin@mupokbeli.my)   : Admin@Mupok2026!
--   * Lecturer Member (member@mupokbeli.my) : Member@Mupok2026!
-- ----------------------------------------------------------------------------
INSERT INTO users (full_name, email, phone, address_line, postcode, city, state_id, password_hash, role) VALUES
-- Administrators (user_id 1..3)
('Marcella Markus', 'marcella.104863@mupokbeli.my', '0128765432', 'Lot 88, Jalan Datuk Mohammad Musa', '94300', 'Kota Samarahan', 1, '$2y$10$AxVwfANsjLXTrmDwhTbXreqULBlBlCZtSkW.oLzx3Z.FZNz1tq3Na', 'admin'),
('Hafiq Rashdan Bin Rashidi', 'hafiq.104284@mupokbeli.my', '0138899123', 'No. 14, Carpenter Street Heritage Row', '93000', 'Kuching', 1, '$2y$10$G.uRpMyfSKIdrIsx01xuKe0JE1MfdeZoT6FjaedcLBxC0LdaCr/h6', 'admin'),
('MupokBeli Lecturer Admin', 'admin@mupokbeli.my', '0128002026', 'UNIMAS Faculty of Computer Science and IT', '94300', 'Kota Samarahan', 1, '$2y$10$xlfWRt7iEeEQM3pOGKgcYuMvrn92f6jWuu0/v6UzKUR/RJ0E94MVO', 'admin'),

-- Registered Members - Team Members & Lecturer Member Account (user_id 4..10)
('Dhanushini A/P Balan', 'dhanushini.103867@mupokbeli.my', '0198123456', 'Lot 12, Jalan Muara Tuang, Taman Desa Ilmu', '94300', 'Kota Samarahan', 1, '$2y$10$/uowFdSXowtRJT0FDXbafeNuT/R9McY8kPJ0e7.RuTJJCkIupR2/.', 'member'),
('Michelle Lahung Kerdua', 'michelle.104956@mupokbeli.my', '01123456789', 'Unit B-10-04, Residensi Universiti, Seksyen 13', '40100', 'Shah Alam', 13, '$2y$10$Q/nETOAwhTZRVzI90WadYuJH.XK4lYmfMEBkUsTtZ6N6I3IKkga2e', 'member'),
('Zechariah Vieri Anak Sari', 'zechariah.106772@mupokbeli.my', '0145678901', 'No. 25, Jalan Tun Jugah, Tabuan Jaya', '93350', 'Kuching', 1, '$2y$10$A8xt9EcMbQxHJ28JwU7QW.yqS77IUMHAiCiH4kJJ5xZ.fAsxT5OcC', 'member'),
('Mohammad Haziq Iman Bin Rosli', 'haziq.105015@mupokbeli.my', '0168234567', 'Lot 402, Lorong Desa Senadin 3A', '98000', 'Miri', 1, '$2y$10$wTTmxyU81cJ11SGz9HTf3.oGf1BpkR93KajFsZX.UwK26VVWXReby', 'member'),
('Mickellen Rengga Anak James Jamit', 'mickellen.104966@mupokbeli.my', '0178345678', 'No. 19, Lorong Pahlawan 7, Jaya Li Hua', '96000', 'Sibu', 1, '$2y$10$.bcoVkFRoYFosZiW41dJ/OqCuAJKG34X9waXTSrmwtZyKS4fZ6n7W', 'member'),
('Muhammad Nabil bin Has', 'nabil.105258@mupokbeli.my', '0138456789', 'Lot 77, Taman Sri Perkasa, Matang Jaya', '93050', 'Kuching', 1, '$2y$10$7Sq12eVNXPDf5STPTpOFAO4gUKTLbAH6nOOG.LTqBlwAqqJKel8cq', 'member'),
('MupokBeli Lecturer Member', 'member@mupokbeli.my', '0198002026', 'Lot 15, Taman Samarindah Baru', '94300', 'Kota Samarahan', 1, '$2y$10$MuQKlRBMeBpkJ50dZkKH4uwNelCDU2j4sNnAQ8Gy2l7y8jkltx.ey', 'member');

-- ----------------------------------------------------------------------------
-- 3. Seed 5 Sarawak Traditional Craft Categories (Brief requires >= 4)
-- ----------------------------------------------------------------------------
INSERT INTO categories (category_name, category_slug, description) VALUES
('Pua Kumbu & Woven Textiles', 'pua-kumbu-textiles', 'Handwoven Iban cotton textiles, ikat table runners, and Songket Sarawak accessories.'),
('Sarawak Traditional Beadwork', 'sarawak-beadwork', 'Authentic Orang Ulu, Bidayuh, and Iban glass and ceramic beaded necklaces, bracelets, and collars.'),
('Rattan & Bemban Basketry', 'rattan-bemban-basketry', 'Hand-plaited Penan Ajat totes, Bidayuh Tambok backpacks, and Bemban reed mats.'),
('Borneo Wood & Hornbill Carvings', 'borneo-wood-carvings', 'Intricate Kenyah, Kayan, and Iban hardwood shields, Sape miniatures, and wall motifs.'),
('Sarawak Heritage Pottery & Souvenirs', 'sarawak-pottery-souvenirs', 'Traditional tribal motif clay jars, vase ceramics, and handcrafted cultural keepsakes.');

-- ----------------------------------------------------------------------------
-- 4. Seed 20 Authentic Sarawak Craft Products (Brief requires >= 20)
-- Every item strictly satisfies Section 5 field rules:
--   * Name 3-100 chars, unique per category
--   * Description 20-1000 chars
--   * Price > 0 up to 99,999.99 (2 decimal places)
--   * Stock 0-9,999
-- ----------------------------------------------------------------------------
INSERT INTO products (category_id, product_name, description, price, stock, image_file, is_available) VALUES
-- Category 1: Pua Kumbu & Woven Textiles (4 items)
(1, 'Pua Kumbu Ikat Table Runner', 'Handwoven natural-dyed cotton table runner featuring traditional Iban Bungai Nuing motifs from Kapit artisans.', 189.90, 15, 'pua-kumbu-01.webp', 1),
(1, 'Pua Kumbu Ceremonial Wall Tapestry', 'Large heritage ikat cloth woven using traditional backstrap loom techniques with deep engkerabai brown and terracotta dyes.', 450.00, 4, 'pua-kumbu-02.webp', 1),
(1, 'Songket Sarawak Gold Thread Shawl', 'Elegant Malay Sarawak hand-embroidered shawl woven with fine metallic gold threads in classic pucuk rebung patterns.', 320.00, 8, 'songket-shawl-01.webp', 1),
(1, 'Pua Motif Cotton Cushion Cover Pair', 'Set of two 45cm square cushion covers crafted from thick woven cotton inspired by Kapit river vine patterns.', 78.50, 25, 'pua-cushion-01.webp', 1),

-- Category 2: Sarawak Traditional Beadwork (4 items)
(2, 'Iban Marik Empang Beaded Collar', 'Vibrant hand-stitched traditional Iban ceremonial shoulder collar crafted with thousands of fine glass seed beads.', 280.00, 6, 'marik-empang-01.webp', 1),
(2, 'Orang Ulu Ceramic Bead Necklace', 'Hand-painted Lawas and Ba Kelalan clay ceramic beads strung with brass spacers in classic Dayak geometric motifs.', 65.00, 30, 'orang-ulu-beads-01.webp', 1),
(2, 'Bidayuh Pangiah Coin & Bead Choker', 'Traditional Bidayuh highland choker combining red, yellow, and black glass beads with decorative brass charms.', 135.00, 12, 'bidayuh-pangiah-01.webp', 1),
(2, 'Kenyah Tree of Life Beaded Wristband', 'Adjustable woven seed-bead bracelet showcasing the iconic Kenyah Kayu Aren (Tree of Life) motif in navy and gold.', 32.00, 45, 'kenyah-wristband-01.webp', 1),

-- Category 3: Rattan & Bemban Basketry (4 items)
(3, 'Penan Woven Ajat Market Tote', 'Durable black-and-natural split rattan market bag handwoven by Penan women weavers in Baram, Miri.', 95.00, 20, 'penan-ajat-01.webp', 1),
(3, 'Bidayuh Tambok Rattan Backpack', 'Authentic cylindrical rattan and bark-strap carrying basket traditionally used in Padawan villages, ideal as home decor.', 145.00, 9, 'bidayuh-tambok-01.webp', 1),
(3, 'Sarawak Bemban Reed Floor Mat', 'Cooling natural bemban reed mat woven with intricate geometric Sarawakian borders for living spaces.', 160.00, 11, 'bemban-mat-01.webp', 1),
(3, 'Melanau Terendak Sun Hat Wall Decor', 'Iconic conical Melanau sun hat finely woven from sago palm leaf strips with colorful Mukah embroidery.', 88.00, 14, 'melanau-terendak-01.webp', 1),

-- Category 4: Borneo Wood & Hornbill Carvings (4 items)
(4, 'Miniature Carved Sape Display Lute', 'Hand-carved 45cm decorative wooden replica of the Orang Ulu Sape boat lute painted with swirling Belaga motifs.', 210.00, 7, 'mini-sape-01.webp', 1),
(4, 'Kenyah Kalong Hardwood Wall Shield', 'Carved local hardwood decorative miniature shield featuring traditional protective Dayak curl reliefs.', 265.00, 3, 'kenyah-shield-01.webp', 1),
(4, 'Kenyalang Hornbill Wooden Desk Sculpture', 'Hand-carved and hand-painted Rhinoceros Hornbill figurine mounted on a polished Borneo timber base.', 155.00, 10, 'hornbill-carving-01.webp', 1),
(4, 'Engkeramba Carved Hardwood Bookends', 'Pair of heavy carved Sarawakian timber bookends shaped with classic longhouse pillar scroll patterns.', 128.00, 16, 'carved-bookends-01.webp', 1),

-- Category 5: Sarawak Heritage Pottery & Souvenirs (4 items)
(5, 'Sarawak Tribal Motif Terracotta Vase', 'Hand-thrown Kuching terracotta clay jar etched and glazed with traditional Dayak spiral motifs—our signature MupokBeli piece.', 115.00, 18, 'sarawak-vase-01.webp', 1),
(5, 'Mini Tajau Dragon Glazed Ceramic Jar', 'Decorative 22cm glazed stoneware jar inspired by heirloom Borneo Tajau vessels with embossed relief detailing.', 140.00, 2, 'mini-tajau-01.webp', 1),
(5, 'Dayak Shield & Sape Brass Keychain Set', 'Gift box of three antique-finish brass keychains sculpted after Sarawak cultural icons: Sape, Terendak, and Hornbill.', 29.90, 60, 'brass-keychain-01.webp', 1),
(5, 'Kuching Heritage Clay Coaster Set', 'Set of four kiln-fired ceramic drink coasters imprinted with Pua Kumbu and Orang Ulu relief patterns.', 48.00, 35, 'clay-coasters-01.webp', 1);

-- Re-enable DB audit triggers!
SET @skip_db_audit_trigger = 0;

-- ----------------------------------------------------------------------------
-- 5. Seed Sample Orders & Line Items (For Live Dashboard & Audit Log Demo)
-- ----------------------------------------------------------------------------
INSERT INTO orders (
    order_number, user_id, recipient_name, recipient_phone, delivery_address,
    postcode, city, state_id, subtotal_amount, shipping_fee, discount_amount,
    total_amount, payment_method, payment_reference, order_status, created_at
) VALUES
('MB-20261128-0001', 4, 'Dhanushini A/P Balan', '0198123456', 'Lot 12, Jalan Muara Tuang, Taman Desa Ilmu', '94300', 'Kota Samarahan', 1, 254.90, 0.00, 0.00, 254.90, 'SPayGlobal', 'SPAY-998120', 'Completed', '2026-11-28 10:15:00'),
('MB-20261201-0002', 6, 'Zechariah Vieri Anak Sari', '0145678901', 'No. 25, Jalan Tun Jugah, Tabuan Jaya', '93350', 'Kuching', 1, 95.00, 8.00, 0.00, 103.00, 'DuitNow_QR', 'DNQR-441209', 'Processing', '2026-12-01 14:30:00'),
('MB-20261203-0003', 5, 'Michelle Lahung Kerdua', '01123456789', 'Unit B-10-04, Residensi Universiti, Seksyen 13', '40100', 'Shah Alam', 13, 325.00, 0.00, 0.00, 325.00, 'FPX_Online_Banking', 'FPX-775431', 'Confirmed', '2026-12-03 19:45:00');

INSERT INTO order_items (order_id, product_id, product_name_snapshot, unit_price, quantity, line_total) VALUES
(1, 1, 'Pua Kumbu Ikat Table Runner', 189.90, 1, 189.90),
(1, 6, 'Orang Ulu Ceramic Bead Necklace', 65.00, 1, 65.00),
(2, 9, 'Penan Woven Ajat Market Tote', 95.00, 1, 95.00),
(3, 14, 'Kenyah Kalong Hardwood Wall Shield', 265.00, 1, 265.00),
(3, 19, 'Dayak Shield & Sape Brass Keychain Set', 30.00, 2, 60.00);

-- ----------------------------------------------------------------------------
-- 6. Seed Realistic Sample Admin Audit Logs (Demonstrating Price, Stock & Order Status)
-- ----------------------------------------------------------------------------
INSERT INTO audit_logs (
    admin_id, action_type, entity_type, entity_id, target_label,
    field_changed, old_value, new_value, source_channel, ip_address, remarks, created_at
) VALUES
(1, 'PRICE_CHANGE', 'product', 19, 'Dayak Shield & Sape Brass Keychain Set', 'price', 'RM 30.00', 'RM 29.90', 'PHP_APP', '127.0.0.1', 'Year-end Sarawak craft promotional adjustment', '2026-12-02 09:20:00'),
(1, 'STOCK_CHANGE', 'product', 18, 'Mini Tajau Dragon Glazed Ceramic Jar', 'stock', '8', '2', 'PHP_APP', '127.0.0.1', 'Physical stock recount at Kuching studio', '2026-12-02 11:05:00'),
(2, 'ORDER_STATUS_CHANGE', 'order', 1, 'MB-20261128-0001', 'order_status', 'Processing', 'Completed', 'PHP_APP', '127.0.0.1', 'Delivered via Pos Laju tracking PL882910MY', '2026-11-30 16:40:00'),
(2, 'ORDER_STATUS_CHANGE', 'order', 2, 'MB-20261201-0002', 'order_status', 'Confirmed', 'Processing', 'PHP_APP', '127.0.0.1', 'Craft packed with protective bubble wrap', '2026-12-02 15:12:00');
