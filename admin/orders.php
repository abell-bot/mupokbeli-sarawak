<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: View orders and update order status with transition & trigger audit log
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Only allow logged-in admins
// Block non-admins.
require_admin();

$message = '';
$error = '';

// Valid order status workflow transitions
// Allowed status steps (brief Section 3). Completed, Cancelled and Failed are final.
$allowed_transitions = [
    'Pending Payment' => ['Confirmed', 'Cancelled', 'Failed'],
    'Confirmed'       => ['Processing', 'Cancelled'],
    'Processing'      => ['Completed', 'Cancelled'],
    'Completed'       => [],
    'Cancelled'       => [],
    'Failed'          => [],
];

// Runs only when a status update form is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['new_status'])) {
    // Check the form token before anything else.
    verify_csrf();

    $order_id = (int) $_POST['order_id'];
    $new_status = trim((string) $_POST['new_status']);
    $remarks = trim((string) ($_POST['remarks'] ?? ''));

    if ($order_id <= 0 || !isset($pdo)) {
        $error = 'Invalid order request.';
    } elseif (mb_strlen($remarks, 'UTF-8') > 255) {
        $error = 'Remarks must not exceed 255 characters.';
    } else {
        try {
            // TRANSACTION: all steps succeed together, or everything is undone.
            $pdo->beginTransaction();

            // FOR UPDATE locks this order row, so two admins cannot change it at the same time.
            $stmt = $pdo->prepare('
                SELECT order_id, order_number, order_status
                FROM orders
                WHERE order_id = :id
                FOR UPDATE
            ');
            // Read the current status (the row is locked by FOR UPDATE).
            $stmt->execute([':id' => $order_id]);
            $order = $stmt->fetch();

            if (!$order) {
                $pdo->rollBack();
                $error = 'Order not found.';
            } else {
                $current_status = (string) $order['order_status'];
                $order_number = (string) $order['order_number'];
                $next_options = $allowed_transitions[$current_status] ?? [];

                // Reject the change if this step is not allowed from the current status.
                if (!in_array($new_status, $next_options, true)) {
                    $pdo->rollBack();
                    $error = "Invalid status transition from '{$current_status}' to '{$new_status}'.";
                } else {
                    // Pass context variables to trg_orders_after_update_audit
                    // Who is making the change (used by the audit trigger).
                    $admin_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
                    $ip_address = substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
                    $log_remarks = $remarks !== '' ? $remarks : "Order status updated from {$current_status} to {$new_status}";

                    // Store admin ID, IP and remarks in MySQL variables. The audit trigger reads them.
                    $ctx = $pdo->prepare('
                        SET @current_admin_id = :admin_id,
                            @current_audit_remarks = :remarks,
                            @current_admin_ip = :ip_address,
                            @skip_db_audit_trigger = 0
                    ');
                    $ctx->execute([
                        ':admin_id'   => $admin_id > 0 ? $admin_id : null,
                        ':remarks'    => $log_remarks,
                        ':ip_address' => $ip_address,
                    ]);

                    // Update orders table (triggers order_status_history + audit_logs)
                    // This UPDATE fires the database triggers (order history and audit log).
                    $upd = $pdo->prepare('
                        UPDATE orders
                        SET order_status = :new_status,
                            updated_at = NOW()
                        WHERE order_id = :id
                    ');
                    $upd->execute([
                        ':new_status' => $new_status,
                        ':id'         => $order_id,
                    ]);

                    // Save everything. If anything failed earlier, nothing was changed.
                    $pdo->commit();
                    $message = "Order {$order_number} updated from {$current_status} to {$new_status}.";
                }
            }
        // Database error: undo the transaction and show a message.
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Order status update failed: ' . $e->getMessage());
            $error = 'Could not update order status. Please check the workflow transition and try again.';
        }
    }
}

// Fetch all orders
// Fetch all orders, newest first.
$orders = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query('
            SELECT order_id, order_number, user_id, recipient_name, recipient_phone,
                   city, total_amount, payment_method, order_status, created_at, updated_at
            FROM orders
            ORDER BY order_id DESC
        ');
        $orders = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Orders load failed: ' . $e->getMessage());
        $error = 'Could not load orders.';
    }
}

// Form token, sent in every Update form.
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Orders | Mupok Beli</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <h1>Orders</h1>

    <p>
        <a href="products.php">Products</a> |
        <a href="orders.php">Orders</a> |
        <a href="categories.php">Categories</a> |
        <a href="members.php">Members</a> |
        <a href="transactions.php">Transactions</a>
    </p>

    <?php if ($message !== ''): ?>
        <p class="alert-success"><strong><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="alert-error"><strong><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <!-- Orders list: one row per order -->
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Recipient</th>
                <th>City</th>
                <th>Total (RM)</th>
                <th>Payment</th>
                <th>Current Status</th>
                <th>Created At</th>
                <th>Last Updated</th>
                <th>Update Status</th>                
            </tr>
        </thead>
        <tbody>
            <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="9">No orders found yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <?php
                        $current = (string) ($order['order_status'] ?? '');
                        $next_statuses = $allowed_transitions[$current] ?? [];
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $order['order_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php echo htmlspecialchars((string) $order['recipient_name'], ENT_QUOTES, 'UTF-8'); ?><br>
                            <small><?php echo htmlspecialchars((string) $order['recipient_phone'], ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars((string) $order['city'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $order['total_amount'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $order['payment_method'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><strong><?php echo htmlspecialchars($current, ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?php echo htmlspecialchars((string) $order['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) $order['updated_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <!-- Finished orders get no dropdown -->
                            <?php if (empty($next_statuses)): ?>
                                <em>Finalized (No further transitions)</em>
                            <?php else: ?>
                                <form method="POST" action="orders.php" style="display:inline;">
                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">

                                    <!-- Dropdown lists only the allowed next steps -->
                                    <select name="new_status" required>
                                        <option value="">-- Next Status --</option>
                                        <?php foreach ($next_statuses as $status_opt): ?>
                                            <option value="<?php echo htmlspecialchars($status_opt, ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($status_opt, ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <!-- Optional note, saved in the audit log -->
                                    <input type="text" name="remarks" maxlength="255" placeholder="Optional remarks / tracking">
                                    <button type="submit">Update</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- admin.js: confirmations, slug helper and character counters -->
    <script src="../assets/js/admin.js"></script>
</body>
</html>