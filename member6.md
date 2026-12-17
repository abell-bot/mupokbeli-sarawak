# MupokBeli Sarawak — Member 6 integration build

This is a full copy of the supplied group project, with Member 6 checkout, simulated payment, confirmation, order history, printable receipt and email functionality integrated. Other group modules are retained. It is an academic simulator, not a real payment gateway.

## Existing XAMPP installation (recommended)

1. Back up the current folder `/Applications/XAMPP/xamppfiles/htdocs/mupokbeli-sarawak-main` outside `htdocs` and back up the database using phpMyAdmin Export. Keep your existing `config/config.php` and private SMTP configuration safe.
2. Stop Apache before replacing files. Extract the full ZIP and place its `mupokbeli-sarawak-main` folder in XAMPP's `htdocs`. Copy your working `config/config.php` from your backup into the new project's `config/` directory. Alternatively, use the separate update ZIP to overlay only the changed source files, preserving your existing configuration and database.
3. **Do not import the SQL files again if `mupokbeli_db` already exists.** The supplied export contains DROP TABLE statements. Orders, stock, and users are held in MySQL, not the web project folder.
4. The full ZIP includes the original Composer dependencies (`vendor/`, PHPMailer 7.5.0). If dependencies are missing, from the project directory run:
   ```sh
   /Applications/XAMPP/xamppfiles/bin/php ~/composer/composer.phar install
   ```
5. Keep the existing private SMTP file at `/Applications/XAMPP/xamppfiles/mupokbeli-private/smtp.php` (outside `htdocs`). It is intentionally not included. If missing, copy `config/smtp.example.php` to that private path and enter the real Mailtrap Email Testing Sandbox credentials locally. Do not expose the password in chat, screenshots or GitHub. The web server's daemon must be able to read it; keep the file restricted to its owner and the daemon group.
6. The configured port may be 587 or 2525 with STARTTLS, or 465 with implicit TLS. The sample uses 587. Your existing port is not automatically changed by this ZIP. Keep certificate and hostname verification enabled. Optional `MUPOKBELI_SMTP_CONFIG` in the server environment overrides the default private path.
7. Start Apache and MySQL, log in first, and open `http://localhost/mupokbeli-sarawak-main/`. Use Cart, Order History and My Profile from the homepage navigation.

## New installation only

Use PHP 8.3+ with PDO MySQL and OpenSSL (XAMPP is suitable). Copy `config/config.example.php` to `config/config.php`, set your local database credentials and import `database/mupokbeli_complete_export.sql` into a fresh development database only. It contains sample academic accounts and destructive table reset statements. Do not use the seed credentials/data for a public deployment. Set up SMTP as above. The SQL schema is unchanged by this build.

## What changed

- Existing checkout request token, CSRF, front-end button lock, database transaction, row locking, stock deduction, cart cleanup, and HTTP 303 confirmation redirect retained. Confirmation uses the latest successful checkout in the session; older orders are accessible via order history.
- SMTP code now attempts a fresh encrypted connection up to twice before sending. LOGIN authentication, TLS verification and 20-second SMTP operation timeouts are retained. The message is sent once per invocation; failures after transmission are not automatically retried. Multiple SMTP operations can take longer than 20 seconds in total. The successful transaction is never rolled back due to an email failure.
- `includes/order_email.php` centralizes the committed-order and private SMTP lookup for both checkout and the CLI recovery tool.
- Cart API retains database-authoritative synchronization for authenticated customers. Unavailable/out-of-stock items are displayed with checkout blocked instead of silently omitted. Homepage links added for cart, login, profile, history and logout. Coordinate the cart and homepage changes with their owners before merging.
- Private config, temporary web email test and Mac metadata removed. Vendor bundled for local use, ignored for GitHub. Existing SQL and assets retained. Unrelated modules are not redesigned.

## Offline checks and local tests

Run from the project directory:
```sh
/Applications/XAMPP/xamppfiles/bin/php tools/member6_selftest.php
```
This tests business rules, receipt text and SMTP retry control flow using a mock (no actual message or database writes). For live tests:

1. Log in before adding products; verify cart and checkout have matching items and amounts. Guest-cart transfer on login is not implemented in this integration build; add items after logging in. Test remove/update, discounts and shipping.
2. Record current stock and order count, select Failed Payment and verify stock, cart and orders are unchanged and no new email exists.
3. Submit one successful simulated payment; verify confirmed order, purchased quantities, stock decrement, cart cleared and status history. Verify one email in Mailtrap Sandbox and matching receipt.
4. Refresh `payment_success.php?id=...` and verify no new order/email. Test duplicate POST separately in local development; session-based protection is not a full database-backed idempotency guarantee.
5. Verify order history, receipt ownership (another user's order must return 404) and print preview.

## If SMTP fails again

Do not create another order solely to test email. Inspect the PHP log:
```sh
sudo tail -n 15 /Applications/XAMPP/xamppfiles/logs/php_error_log
```
A TLS timeout may be due to the network or SMTP service. Test another network or supported port without disabling encryption. Check Mailtrap first, because a failed send result can be ambiguous. For an already confirmed order that has no receipt in the inbox, an authorized local developer can explicitly resend using the CLI-only helper. Example for existing Order 12, user 5:
```sh
sudo -u daemon /Applications/XAMPP/xamppfiles/bin/php tools/resend_receipt.php 12 5 --send
```
Replace IDs with the appropriate existing order and user. This does not create orders, alter stock, or update the original session confirmation status. It can produce a duplicate email if one already exists, so check the inbox first and use it only once per missing receipt. It is not an automatic persistent email queue. Never upload real SMTP credentials or expose local test scripts on a public server.

## GitHub

Review the changed files, coordinate `cart_api.php` / `store_rule.php` and `index.php` with the relevant teammates, and commit the source and Composer manifests only. Do not commit `vendor/`, `config/config.php`, private SMTP configuration or local backups. This archive is not a verified GitHub merge.

## Validation limits

PHP syntax and offline checks were executed in the preparation environment. It does not have a running copy of your MySQL database or your Mailtrap credentials, so the revised live payment/email workflow must be tested on your Mac. SMTP connection retries improve resilience but cannot guarantee that an intermittent TLS failure disappears.

### Update-only ZIP
Extract it separately, then overlay its contents onto your existing project root (after a backup). It does not replace your private config, dependencies or database. If the old `test_order_email.php` is still in the project root, remove it after finishing local testing.
