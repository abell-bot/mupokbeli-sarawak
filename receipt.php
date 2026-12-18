<?php
//Order Receipt

require_once __DIR__ . '/includes/auth.php';

// Ensure customer is logged in
must_login();
header('Cache-Control: no-store');

$user_id = (int) $_SESSION['user_id'];

// Retrieve and validate order ID
$order_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$order_id || $order_id < 1) {
    http_response_code(400);
    exit('Invalid order ID.');
}

// Retrieve order belonging to logged-in customer
$stmt = $pdo->prepare("
    SELECT
        o.*,
        s.state_name
    FROM orders o
    JOIN states s ON o.state_id = s.state_id
    WHERE o.order_id = ?
    AND o.user_id = ?
");

$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Prevent access to another customer's order
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

// Retrieve purchased products
$itemStmt = $pdo->prepare("
    SELECT
        product_name_snapshot,
        unit_price,
        quantity,
        line_total
    FROM order_items
    WHERE order_id = ?
    ORDER BY order_item_id
");

$itemStmt->execute([$order_id]);
$orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Safely display information
function receipt_escape($value) {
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

$isPaid = in_array(
    $order['order_status'],
    ['Confirmed', 'Processing', 'Completed'],
    true
) && !empty($order['payment_reference']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>MupokBeli Order Receipt</title>

    <style>
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>

<body>

    <h1>MupokBeli Sarawak</h1>

    <p>Sarawak Traditional Crafts</p>

    <h2>
        <?= $isPaid ? 'Order Receipt' : 'Order Details' ?>
    </h2>

    <hr>

    <h3>Order Information</h3>

    <p>
        <strong>Order Number:</strong>
        <?= receipt_escape($order['order_number']) ?>
    </p>

    <p>
        <strong>Order Date:</strong>
        <?= date(
            'd M Y, h:i A',
            strtotime($order['created_at'])
        ) ?>
    </p>

    <p>
        <strong>Order Status:</strong>
        <?= receipt_escape($order['order_status']) ?>
    </p>

    <p>
        <strong>Payment Method:</strong>
        <?= receipt_escape(
            $paymentMethods[$order['payment_method']]
            ?? $order['payment_method']
        ) ?>
    </p>

    <p>
        <strong>Payment Reference:</strong>
        <?= receipt_escape(
            $order['payment_reference'] ?? 'Not available'
        ) ?>
    </p>

    <hr>

    <h3>Delivery Information</h3>

    <p>
        <strong>Recipient Name:</strong>
        <?= receipt_escape($order['recipient_name']) ?>
    </p>

    <p>
        <strong>Phone Number:</strong>
        <?= receipt_escape($order['recipient_phone']) ?>
    </p>

    <p>
        <strong>Delivery Address:</strong>
        <?= receipt_escape($order['delivery_address']) ?>
    </p>

    <p>
        <strong>Postcode:</strong>
        <?= receipt_escape($order['postcode']) ?>
    </p>

    <p>
        <strong>City:</strong>
        <?= receipt_escape($order['city']) ?>
    </p>

    <p>
        <strong>State:</strong>
        <?= receipt_escape($order['state_name']) ?>
    </p>

    <hr>

    <h3>Order Items</h3>

    <table border="1" cellpadding="10" cellspacing="0">

        <thead>
            <tr>
                <th>Product Name</th>
                <th>Unit Price (RM)</th>
                <th>Quantity</th>
                <th>Subtotal (RM)</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($orderItems as $item): ?>

            <tr>

                <td>
                    <?= receipt_escape(
                        $item['product_name_snapshot']
                    ) ?>
                </td>

                <td>
                    <?= number_format(
                        $item['unit_price'], 2
                    ) ?>
                </td>

                <td>
                    <?= (int) $item['quantity'] ?>
                </td>

                <td>
                    <?= number_format(
                        $item['line_total'], 2
                    ) ?>
                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

    <h3>Payment Summary</h3>

    <p>
        <strong>Subtotal:</strong>
        RM <?= number_format(
            $order['subtotal_amount'], 2
        ) ?>
    </p>

    <p>
        <strong>Shipping Fee:</strong>
        RM <?= number_format(
            $order['shipping_fee'], 2
        ) ?>
    </p>

    <p>
        <strong>Discount:</strong>
        RM <?= number_format(
            $order['discount_amount'], 2
        ) ?>
    </p>

    <hr>

    <h2>
        <?= $isPaid ? 'Total Paid:' : 'Order Total:' ?>
        RM <?= number_format(
            $order['total_amount'], 2
        ) ?>
    </h2>

    <?php if ($isPaid): ?>

        <p>Thank you for shopping with MupokBeli Sarawak!</p>

        <p>
            This is a simulated payment receipt
            for academic purposes.
        </p>

    <?php else: ?>

        <p>
            This order information does not
            confirm successful payment.
        </p>

    <?php endif; ?>

    <div class="no-print">

        <button onclick="window.print()">
            <?= $isPaid ? 'Print Receipt' : 'Print Order Details' ?>
        </button>

        <br><br>

        <a href="order_history.php">
            Back to Order History
        </a>

        <br><br>

        <a href="productlist.php">
            Continue Shopping
        </a>

    </div>

</body>

</html>

