<?php
// Order History

require_once __DIR__ . '/includes/auth.php';

// Ensure the customer is logged in
must_login();
header('Cache-Control: no-store');

// Retrieve logged-in customer ID
$user_id = (int) $_SESSION['user_id'];

// Retrieve customer's previous orders
$stmt = $pdo->prepare("
    SELECT
        order_id,
        order_number,
        total_amount,
        payment_method,
        order_status,
        created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC, order_id DESC
");

$stmt->execute([$user_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Safely display information
function history_escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Payment method labels
$paymentMethods = [
    'DuitNow_QR' => 'DuitNow QR',
    'SPayGlobal' => 'SPayGlobal',
    'FPX_Online_Banking' => 'FPX Online Banking',
    'Dummy_Card' => 'Dummy Card'
];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>MupokBeli Order History</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>

<body>

<?php require __DIR__ . '/includes/nav.php'; ?>

    <h1>MupokBeli Order History</h1>

    <p class="welcome">Welcome,
        <?= history_escape($_SESSION['full_name'] ?? 'Customer') ?>
    </p>

    <h2>My Orders</h2>

    <?php if (empty($orders)): ?>

        <p>You have not placed any orders yet.</p>

        <a href="productlist.php">
            Start Shopping
        </a>

    <?php else: ?>

        <table border="1" cellpadding="10" cellspacing="0">

            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Order Date</th>
                    <th>Payment Method</th>
                    <th>Total Amount (RM)</th>
                    <th>Order Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($orders as $order): ?>

                <tr>

                    <td>
                        <?= history_escape($order['order_number']) ?>
                    </td>

                    <td>
                        <?= date(
                            'd M Y, h:i A',
                            strtotime($order['created_at'])
                        ) ?>
                    </td>

                    <td>
                        <?= history_escape(
                            $paymentMethods[$order['payment_method']]
                            ?? $order['payment_method']
                        ) ?>
                    </td>

                    <td>
                        <?= number_format($order['total_amount'], 2) ?>
                    </td>

                    <td>
                        <?= history_escape($order['order_status']) ?>
                    </td>

                    <td>
                        <a href="receipt.php?id=<?= (int) $order['order_id'] ?>">
                            View Order
                        </a>
                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</body>
</html>
