<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: View transactions (orders with payment details) with filters and paging
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Only allow logged-in admins
require_admin();

// ---- ALLOWED VALUES (a whitelist: anything else is ignored) ----
$payment_methods = ['DuitNow_QR', 'SPayGlobal', 'FPX_Online_Banking', 'Dummy_Card'];
$statuses = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];

// Check a date is a real date in YYYY-MM-DD format
function is_valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

// ---- READ THE FILTERS FROM THE URL ----
$filter_from    = trim((string) ($_GET['date_from'] ?? ''));
$filter_to      = trim((string) ($_GET['date_to'] ?? ''));
$filter_payment = trim((string) ($_GET['payment'] ?? ''));
$filter_status  = trim((string) ($_GET['status'] ?? ''));

// Ignore a date that is not valid
if ($filter_from !== '' && !is_valid_date($filter_from)) {
    $filter_from = '';
}
if ($filter_to !== '' && !is_valid_date($filter_to)) {
    $filter_to = '';
}
// Ignore a payment method or status that is not in the list
if (!in_array($filter_payment, $payment_methods, true)) {
    $filter_payment = '';
}
if (!in_array($filter_status, $statuses, true)) {
    $filter_status = '';
}

// Page number 
$page = max(1, (int) ($_GET['page'] ?? 1));
$per_page = 4;


// Only fixed SQL pieces are added. The user's values go into $params (prepared statement).
$where = [];
$params = [];

if ($filter_from !== '') {
    $where[] = 'o.created_at >= :from_date';
    $params[':from_date'] = $filter_from . ' 00:00:00';
}
if ($filter_to !== '') {
    $where[] = 'o.created_at <= :to_date';
    $params[':to_date'] = $filter_to . ' 23:59:59';
}
if ($filter_payment !== '') {
    $where[] = 'o.payment_method = :payment';
    $params[':payment'] = $filter_payment;
}
if ($filter_status !== '') {
    $where[] = 'o.order_status = :status';
    $params[':status'] = $filter_status;
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$transactions = [];
$total_rows = 0;
$total_amount = 0.00;
$total_pages = 1;
$error = '';

if (isset($pdo)) {
    try {
        // 1) Count the matching transactions and add up their totals
        $count_stmt = $pdo->prepare("SELECT COUNT(*) AS total_rows, COALESCE(SUM(o.total_amount), 0) AS total_amount FROM orders o $where_sql");
        foreach ($params as $key => $value) {
            $count_stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $count_stmt->execute();
        $summary = $count_stmt->fetch();
        $total_rows = (int) $summary['total_rows'];
        $total_amount = (float) $summary['total_amount'];

        // 2) Work out how many pages there are
        $total_pages = max(1, (int) ceil($total_rows / $per_page));
        if ($page > $total_pages) {
            $page = $total_pages;
        }
        $offset = ($page - 1) * $per_page;

        // 3) Load one page of transactions, newest first
        $list_stmt = $pdo->prepare("
            SELECT o.order_id, o.order_number, o.created_at, o.recipient_name,
                   o.payment_method, o.payment_reference,
                   o.subtotal_amount, o.shipping_fee, o.discount_amount,
                   o.total_amount, o.order_status
            FROM orders o
            $where_sql
            ORDER BY o.created_at DESC, o.order_id DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $key => $value) {
            $list_stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        // LIMIT and OFFSET must be bound as whole numbers
        $list_stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
        $list_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $list_stmt->execute();
        $transactions = $list_stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Transactions load failed: ' . $e->getMessage());
        $error = 'Could not load transactions.';
    }
} else {
    $error = 'Database connection is unavailable.';
}

// Keep the filters when moving between pages
function page_link(int $page_number): string
{
    $query = $_GET;
    $query['page'] = $page_number;
    return 'transactions.php?' . http_build_query($query);
}

// Escape text for HTML
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Transactions | Mupok Beli</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <h1>Transactions</h1>

    <p>
        <a href="products.php">Products</a> |
        <a href="categories.php">Categories</a> |
        <a href="orders.php">Orders</a> |
        <a href="members.php">Members</a> |
        <a href="transactions.php">Transactions</a>
    </p>

    <?php if ($error !== ''): ?>
        <p class="alert-error"><strong><?php echo h($error); ?></strong></p>
    <?php endif; ?>

    <!-- FILTER FORM: uses GET so the filtered link can be bookmarked or shared -->
    <form method="GET" action="transactions.php">
        <p>
            <label for="date_from">From:</label>
            <input type="date" id="date_from" name="date_from" value="<?php echo h($filter_from); ?>">

            <label for="date_to">To:</label>
            <input type="date" id="date_to" name="date_to" value="<?php echo h($filter_to); ?>">

            <label for="payment">Payment method:</label>
            <select id="payment" name="payment">
                <option value="">All</option>
                <?php foreach ($payment_methods as $method): ?>
                    <option value="<?php echo h($method); ?>" <?php echo $filter_payment === $method ? 'selected' : ''; ?>>
                        <?php echo h($method); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="status">Status:</label>
            <select id="status" name="status">
                <option value="">All</option>
                <?php foreach ($statuses as $status_option): ?>
                    <option value="<?php echo h($status_option); ?>" <?php echo $filter_status === $status_option ? 'selected' : ''; ?>>
                        <?php echo h($status_option); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Filter</button>
            <a href="transactions.php">Reset</a>
        </p>
    </form>

    <!-- summary for the filtered list -->
    <p>
        <strong>Transactions found:</strong> <?php echo $total_rows; ?> |
        <strong>Total amount:</strong> RM <?php echo number_format($total_amount, 2); ?>
    </p>

    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Date</th>
                <th>Customer (recipient)</th>
                <th>Payment method</th>
                <th>Reference</th>
                <th>Subtotal (RM)</th>
                <th>Shipping (RM)</th>
                <th>Discount (RM)</th>
                <th>Total (RM)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="10">No transactions match these filters.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?php echo h($t['order_number']); ?></td>
                    <td><?php echo h($t['created_at']); ?></td>
                    <td><?php echo h($t['recipient_name']); ?></td>
                    <td><?php echo h($t['payment_method']); ?></td>
                    <td><?php echo h($t['payment_reference'] ?? '-'); ?></td>
                    <td><?php echo number_format((float) $t['subtotal_amount'], 2); ?></td>
                    <td><?php echo number_format((float) $t['shipping_fee'], 2); ?></td>
                    <td><?php echo number_format((float) $t['discount_amount'], 2); ?></td>
                    <td><?php echo number_format((float) $t['total_amount'], 2); ?></td>
                    <td><?php echo h($t['order_status']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- paging -->
    <p>
        Page <?php echo $page; ?> of <?php echo $total_pages; ?>
        <?php if ($page > 1): ?>
            | <a href="<?php echo h(page_link($page - 1)); ?>">&laquo; Previous</a>
        <?php endif; ?>
        <?php if ($page < $total_pages): ?>
            | <a href="<?php echo h(page_link($page + 1)); ?>">Next &raquo;</a>
        <?php endif; ?>
    </p>

</body>
</html>