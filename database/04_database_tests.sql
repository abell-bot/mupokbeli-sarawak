-- ============================================================================
-- MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
-- File: 04_database_tests.sql
-- Module Owner: Member 2 (Marcella Markus - 104863)
-- Purpose:
--   Verification queries & negative boundary tests proving that database
--   constraints, foreign keys, and automatic audit triggers work properly!
--   Run each block one-by-one in phpMyAdmin -> SQL tab and screenshot results
--   for Member 8's 15+ Test Report!
-- ============================================================================

USE mupokbeli_db;

-- ============================================================================
-- TEST DB-1 (Boundary / Invalid Input): Reject Negative or Zero Product Price
-- Expected Result: FAIL / BLOCKED by `chk_product_price` (price > 0 and <= 99999.99)
-- ============================================================================
-- Uncomment the statement below to test in phpMyAdmin and screenshot the error:
-- INSERT INTO products (category_id, product_name, description, price, stock, image_file)
-- VALUES (1, 'Invalid Free Craft Test', 'Testing zero price rejection rule in MySQL.', 0.00, 5, 'test.webp');


-- ============================================================================
-- TEST DB-2 (Boundary / Invalid Input): Reject Stock Exceeding 9,999 or Duplicate Name in Category
-- Expected Result: BLOCKED by `chk_product_stock` (stock <= 9999) or `uq_product_per_category`
-- ============================================================================
-- Uncomment to test stock > 9999:
-- UPDATE products SET stock = 12000 WHERE product_id = 1;

-- Uncomment to test duplicate craft name inside same category (Category 1):
-- INSERT INTO products (category_id, product_name, description, price, stock, image_file)
-- VALUES (1, 'Pua Kumbu Ikat Table Runner', 'Duplicate name inside same category must be rejected.', 150.00, 5, 'dup.webp');


-- ============================================================================
-- TEST DB-3 (Referential Integrity / Preserved History): Prevent Deleting Ordered Craft
-- Expected Result: BLOCKED by `fk_order_items_product` (ON DELETE RESTRICT)
-- Why: Product #1 was already purchased in Order #1; deleting it would corrupt past receipts!
-- ============================================================================
-- Uncomment to test and screenshot the Foreign Key protection error:
-- DELETE FROM products WHERE product_id = 1;


-- ============================================================================
-- TEST DB-4 (Order State Machine Rule): Reject Illegal Order Status Jump
-- Expected Result: BLOCKED by `trg_orders_before_update_validate_flow`
-- Why: Order #1 is already 'Completed' — cannot move backwards to 'Processing'!
-- ============================================================================
-- Uncomment to test and screenshot the custom SQLSTATE 45000 error message:
-- UPDATE orders SET order_status = 'Processing' WHERE order_id = 1;


-- ============================================================================
-- TEST F5 / DB-5 (Functional Audit Log Test): Automatic Price, Stock & Order Status Logging
-- Expected Result: PASS — Updating product price/stock and valid order status
-- automatically inserts records into `audit_logs` AND `order_status_history`!
-- ============================================================================
SET @current_admin_id = 1;
SET @current_admin_ip = '127.0.0.1';
SET @current_audit_remarks = 'Test F5: Viva verification of automatic audit trigger';

-- 1. Admin changes Price & Stock on Product #1 (Pua Kumbu Ikat Table Runner)
UPDATE products
SET price = 195.00, stock = 14
WHERE product_id = 1;

-- 2. Admin advances Order #3 from 'Confirmed' -> 'Processing' (Valid transition!)
UPDATE orders
SET order_status = 'Processing'
WHERE order_id = 3;

-- 3. Verify both changes appeared automatically in `audit_logs` JOINed with `users`!
SELECT
    a.log_id,
    u.full_name AS admin_name,
    a.action_type,
    a.target_label,
    a.old_value,
    a.new_value,
    a.source_channel,
    a.created_at
FROM audit_logs a
LEFT JOIN users u ON a.admin_id = u.user_id
ORDER BY a.log_id DESC
LIMIT 5;

-- 4. Reset Product #1 back to original seed values if desired
UPDATE products
SET price = 189.90, stock = 15
WHERE product_id = 1;
