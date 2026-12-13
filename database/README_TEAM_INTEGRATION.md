# MupokBeli Database & Automated Activity Log (Member 2 — Marcella Markus)

## 1. Quick Database Setup (For All 8 Team Members)
1. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Click **Import** -> choose `database/mupokbeli_complete_export.sql` -> click **Import**.
4. Done! The `mupokbeli_db` database now has all **9 tables**, **triggers**, **16 Malaysian states**, **5 craft categories**, **20 Sarawak craft products**, and **sample orders/audit logs**.

---

## 2. How Member 7 (Admin Panel) Connects to the Audit Log
Because `02_audit_triggers.sql` installs `AFTER UPDATE` triggers on `products` and `orders`, **any change to `price`, `stock`, `is_available`, or `order_status` is logged automatically!**

To attach the logged-in Admin's ID, IP address, and optional note before running your `UPDATE` query, add these 2 lines in PHP:

```php
require_once __DIR__ . '/../audit_log/activity_logger.php';
attachAuditSessionContext($pdo, (int) $_SESSION['user_id'], 'Admin updated craft details');

// Now run your normal UPDATE products or UPDATE orders query — MySQL logs old -> new automatically!
```

And add a link in your Admin navigation menu to:
`../audit_log/admin_activity_log.php`

---

## 3. How Member 6 (Checkout) Avoids Logging Customer Purchases as Admin Edits
Inside the checkout transaction before deducting `products.stock` for a buyer purchase, run:
```php
$pdo->exec('SET @is_customer_checkout = 1');
```
That tells the trigger this stock deduction is a **customer order**, not an **admin manual edit**!
