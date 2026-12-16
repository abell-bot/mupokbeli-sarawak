<?php
// Checkout, Payment & Email Receipt command

require_once __DIR__ . '/includes/auth.php';

must_login();

//cust ID log in
$user_id = (int) $_SESSION['user_id'];

// Retrieve customer and delivery information
$stmt = $pdo->prepare("
    SELECT 
        u.full_name,
        u.email,
        u.phone,
        u.address_line,
        u.postcode,
        u.city,
        s.state_name,
        s.base_shipping_rm
    FROM users u
    JOIN states s ON u.state_id = s.state_id
    WHERE u.user_id = ?
");

$stmt->execute([$user_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    exit('Customer information not found.');
}


// Retrieve shopping cart items
$cartStmt = $pdo->prepare("
    SELECT
        c.cart_item_id,
        c.product_id,
        c.quantity,
        p.product_name,
        p.price,
        p.stock,
        p.image_file,
        p.is_available,
        (p.price * c.quantity) AS line_total
    FROM cart_items c
    JOIN products p ON c.product_id = p.product_id
    WHERE c.user_id = ?
");

$cartStmt->execute([$user_id]);
$cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate cart subtotal in cents
$subtotalCents = 0;

foreach ($cartItems as $item) {
    $subtotalCents += (int) round($item['line_total'] * 100);
}

$subtotal = $subtotalCents / 100;


// Calculate base shipping fee
$shippingFee = empty($cartItems)
    ? 0.00
    : (float) $customer['base_shipping_rm'];

// Temporary discount for development
$discount = 0.00;

// Calculate total payment in cents
$shippingCents = (int) round($shippingFee * 100);
$discountCents = (int) round($discount * 100);

$totalCents = max(
    0,
    $subtotalCents + $shippingCents - $discountCents
);

$totalAmount = $totalCents / 100;



function checkout_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MupokBeli Checkout</title>
</head>
<body>

    <h1>MupokBeli Checkout</h1>

    <h2>Delivery Information</h2>

    <p><strong>Customer Name:</strong>
        <?= checkout_escape($customer['full_name']) ?>
    </p>

    <p><strong>Email:</strong>
        <?= checkout_escape($customer['email']) ?>
    </p>

    <p><strong>Phone Number:</strong>
        <?= checkout_escape($customer['phone']) ?>
    </p>

    <p><strong>Delivery Address:</strong>
        <?= checkout_escape($customer['address_line']) ?>
    </p>

    <p><strong>Postcode:</strong>
        <?= checkout_escape($customer['postcode']) ?>
    </p>

    <p><strong>City:</strong>
        <?= checkout_escape($customer['city']) ?>
    </p>

    <p><strong>State:</strong>
        <?= checkout_escape($customer['state_name']) ?>
    </p>

    <p><strong>Base Shipping Fee:</strong>
        RM <?= number_format($customer['base_shipping_rm'], 2) ?>
    </p>

    <a href="profile.php">Edit Delivery Information</a>


<hr>

<h2>Order Summary</h2>

<?php if (empty($cartItems)): ?>

    <p>Your shopping cart is empty.</p>
    <a href="productlist.php">Continue Shopping</a>

<?php else: ?>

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
                    <?= checkout_escape($item['product_name']) ?>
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

    
<h3>Payment Summary</h3>

<p>
    <strong>Subtotal:</strong>
    RM <?= number_format($subtotal, 2) ?>
</p>

<p>
    <strong>Shipping Fee:</strong>
    RM <?= number_format($shippingFee, 2) ?>
</p>

<p>
    <strong>Discount:</strong>
    RM <?= number_format($discount, 2) ?>
</p>

<hr>

<h3>
    Total Payment:
    RM <?= number_format($totalAmount, 2) ?>
</h3>


<hr>

<h2>Payment Method</h2>

<p>Please select your preferred payment method.</p>

<form action="process_payment.php" method="POST">

    <p>
        <label>
            <input type="radio"
                   name="payment_method"
                   value="DuitNow_QR"
                   required checked>
            DuitNow QR
        </label>
    </p>

    <p>
        <label>
            <input type="radio"
                   name="payment_method"
                   value="SPayGlobal">
            SPayGlobal
        </label>
    </p>

    <p>
        <label>
            <input type="radio"
                   name="payment_method"
                   value="FPX_Online_Banking">
            FPX Online Banking
        </label>
    </p>

    <p>
        <label>
            <input type="radio"
                   name="payment_method"
                   value="Dummy_Card">
            Dummy Card
        </label>
    </p>

    <p>
        <strong>Note:</strong>
        This is a simulated payment for academic purposes.
        No real payment will be charged.
    </p>

    <button type="submit">
        Proceed to Payment
    </button>

</form>

<?php endif; ?>
</body>
</html>
