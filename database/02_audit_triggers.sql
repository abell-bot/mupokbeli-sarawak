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
