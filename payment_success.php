<?php

// Member 6 - Successful Payment Confirmation

require_once __DIR__ . '/includes/auth.php';

date_default_timezone_set('Asia/Kuching');

must_login();

$orderId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

$confirmation = $_SESSION['payment_confirmation'] ?? [];

// Ensure the confirmation belongs to the current customer

if (
    !$orderId ||
    $orderId < 1 ||
    (int) ($confirmation['orderId'] ?? 0) !== $orderId ||
    (int) ($confirmation['user_id'] ?? 0) !==
        (int) $_SESSION['user_id']
) {
    header('Location: order_history.php');
    exit;
}

// Retrieve successful payment information

$user_id = $confirmation['user_id'];
$customer = $confirmation['customer'];
$paymentMethod = $confirmation['paymentMethod'];
$cartItems = $confirmation['cartItems'];

$orderNumber = $confirmation['orderNumber'];
$paymentReference = $confirmation['paymentReference'];

$subtotal = $confirmation['subtotal'];
$bundleDiscount = $confirmation['bundleDiscount'];
$promoDiscount = $confirmation['promoDiscount'];
$discount = $confirmation['discount'];
$shippingFee = $confirmation['shippingFee'];
$totalAmount = $confirmation['totalAmount'];

$emailSent = $confirmation['emailSent'];
$emailOrder = $confirmation['emailOrder'];

header('Cache-Control: no-store');

// Escape HTML output

function payment_escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Successful</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>

<body>

<h1>Payment Successful</h1>

<p>Your simulated payment has been completed successfully.</p>

<h2>Validation Status</h2>

<p>Authentication: Successful</p>

<p>CSRF Verification: Successful</p>

<p>Payment Method Validation: Successful</p>

<p>Customer Information: Verified</p>

<p>Shopping Cart: Verified</p>

<p>Stock and Product Availability: Verified</p>

<p>Business Rules: Verified</p>

<hr>

<h2>Customer Information</h2>

<p>
    Customer ID:
    <?= $user_id ?>
</p>

<p>
    Customer Name:
    <?= payment_escape($customer['full_name']) ?>
</p>

<p>
    Payment Method:
    <?= payment_escape($paymentMethod) ?>
</p>

<p>
    Number of Purchased Products:
    <?= count($cartItems) ?>
</p>

<p>
    Total Purchased Quantity:
    <?= array_sum(array_column($cartItems, 'quantity')) ?>
</p>

<hr>

<h2>Generated Order Information</h2>

<p>
    Order ID:
    <?= $orderId ?>
</p>

<p>
    Order Number:
    <?= payment_escape($orderNumber) ?>
</p>

<p>
    Payment Reference:
    <?= payment_escape($paymentReference) ?>
</p>

<p>
    Payment Status:
    Successful (Simulation Only)
</p>

<p>
    Order Status:
    Confirmed
</p>

<hr>

<h2>Purchased Products</h2>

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

    <?php foreach ($cartItems as $item): ?>

        <tr>

            <td>
                <?= payment_escape($item['product_name']) ?>
            </td>

            <td>
                <?= number_format($item['price'], 2) ?>
            </td>

            <td>
                <?= (int) $item['quantity'] ?>
            </td>

            <td>
                <?= number_format($item['line_total'], 2) ?>
            </td>

        </tr>

    <?php endforeach; ?>

    </tbody>

</table>

<hr>

<h2>Verified Payment Summary</h2>

<p>
    Subtotal:
    RM <?= number_format($subtotal, 2) ?>
</p>

<p>
    Bundle Discount:
    RM <?= number_format($bundleDiscount, 2) ?>
</p>

<p>
    Promo Discount:
    RM <?= number_format($promoDiscount, 2) ?>
</p>

<p>
    Total Discount:
    RM <?= number_format($discount, 2) ?>
</p>

<p>
    Shipping Fee:
    RM <?= number_format($shippingFee, 2) ?>
</p>

<h3>
    Total Payment:
    RM <?= number_format($totalAmount, 2) ?>
</h3>

<hr>

<h2>Database Transaction Status</h2>

<p>Order successfully saved to the database.</p>

<p>Purchased products successfully recorded.</p>

<p>Product stock successfully updated.</p>

<p>Purchased shopping cart items successfully removed.</p>

<p>Database transaction successfully committed.</p>

<hr>

<h2>Email Receipt Status</h2>

<?php if ($emailSent): ?>

    <p style="color: green;">
        Order receipt email successfully sent.
    </p>

    <p>
        Recipient Email:
        <?= payment_escape($emailOrder['email']) ?>
    </p>

    <p>
        This receipt was sent using the academic
        email testing environment.
    </p>

<?php else: ?>

    <p style="color: orange;">
        Unable to send the order receipt email.
    </p>

    <p>
        Your payment remains successful and your
        order has been saved.
    </p>

    <p>
        You can still view and print your receipt
        from your order history.
    </p>

<?php endif; ?>

<hr>

<a href="receipt.php?id=<?= $orderId ?>">
    View Receipt
</a>

&nbsp; | &nbsp;

<a href="order_history.php">
    View Order History
</a>

&nbsp; | &nbsp;

<a href="productlist.php">
    Continue Shopping
</a>

</body>
</html>
