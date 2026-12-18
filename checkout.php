<?php
//Checkout, Payment & Email Receipt

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/store_rule.php';

must_login();
header('Cache-Control: no-store');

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
        s.state_id,
        s.state_name,
        s.shipping_zone,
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
try {

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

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
            cat.category_slug AS category_slug,
            (p.price * c.quantity) AS line_total
        FROM cart_items c
        JOIN products p
            ON c.product_id = p.product_id
        JOIN categories cat
            ON p.category_id = cat.category_id
        WHERE c.user_id = ?
    ");

    $cartStmt->execute([$user_id]);

    $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {
    error_log($e->getMessage());

    exit('Unable to retrieve shopping cart items.');
}

// Retrieve promo code
$promoCode = $_SESSION['promo_code'] ?? '';

// Apply Member 5's business rules
$summary = evaluateStoreRules(
    $cartItems,
    $customer,
    $promoCode
);


// Extract calculated amounts
$subtotal = $summary['subtotal'];
$bundleDiscount = $summary['bundle_discount'];
$promoDiscount = $summary['promo_discount'];

$discount = $bundleDiscount + $promoDiscount;

$shippingFee = $summary['shipping_fee'];
$totalAmount = $summary['grand_total'];


$canCheckout = $summary['can_checkout'];
$errors = $summary['errors'];

// Reject unavailable products
foreach ($cartItems as $item) {
    if (!(int) $item['is_available']) {
        $errors[] = $item['product_name']
            . ' is no longer available.';

        $canCheckout = false;
    }
}

// Ensure delivery state matches saved address
if (
    isset($_SESSION['selected_state_id'])
    && (int) $_SESSION['selected_state_id']
        !== (int) $customer['state_id']
) {
    $errors[] = 'Please ensure your cart delivery state '
        . 'matches your saved delivery address.';

    $canCheckout = false;
}

// Escape HTML output
function checkout_escape($value) {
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
    <title>MupokBeli Checkout</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>

<body>

<h1>MupokBeli Checkout</h1>

<h2>Delivery Information</h2>

<p>
    <strong>Customer Name:</strong>
    <?= checkout_escape($customer['full_name']) ?>
</p>

<p>
    <strong>Email:</strong>
    <?= checkout_escape($customer['email']) ?>
</p>

<p>
    <strong>Phone Number:</strong>
    <?= checkout_escape($customer['phone']) ?>
</p>

<p>
    <strong>Delivery Address:</strong>
    <?= checkout_escape($customer['address_line']) ?>
</p>

<p>
    <strong>Postcode:</strong>
    <?= checkout_escape($customer['postcode']) ?>
</p>

<p>
    <strong>City:</strong>
    <?= checkout_escape($customer['city']) ?>
</p>

<p>
    <strong>State:</strong>
    <?= checkout_escape($customer['state_name']) ?>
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

    <?php if (!empty($summary['applied_rules'])): ?>

        <h4>Applied Store Rules</h4>

        <ul>
            <?php foreach ($summary['applied_rules'] as $rule): ?>

                <li>
                    <?= checkout_escape($rule) ?>
                </li>

            <?php endforeach; ?>
        </ul>

    <?php endif; ?>

    <?php if (!empty($errors)): ?>

        <div style="color: red;">

            <?php foreach ($errors as $error): ?>

                <p><?= checkout_escape($error) ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <p>
        <strong>Subtotal:</strong>
        RM <?= number_format($subtotal, 2) ?>
    </p>

    <p>
        <strong>Bundle Discount:</strong>
        RM <?= number_format($bundleDiscount, 2) ?>
    </p>

    <p>
        <strong>Promo Discount:</strong>
        RM <?= number_format($promoDiscount, 2) ?>
    </p>

    <p>
        <strong>Total Discount:</strong>
        RM <?= number_format($discount, 2) ?>
    </p>

    <p>
        <strong>Shipping Fee:</strong>
        RM <?= number_format($shippingFee, 2) ?>
    </p>

    <hr>

    <h3>
        Total Payment:
        RM <?= number_format($totalAmount, 2) ?>
    </h3>

    <hr>

    <h2>Payment Method</h2>

    <p>Please select your preferred payment method.</p>

    
<?php
$_SESSION['checkout_request'] = [
    'token' => bin2hex(random_bytes(32)),
    'user_id' => (int) $_SESSION['user_id']
];
?> 
    
    <form action="process_payment.php"
      method="POST"
      id="paymentForm">

    
<input type="hidden"
       name="checkout_request_token"
       value="<?= checkout_escape($_SESSION['checkout_request']['token']) ?>">


    <input type="hidden"
           name="csrf"
           value="<?= checkout_escape(csrf_token()) ?>">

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

        <p>
    <label for="payment_result">
        Simulated Payment Outcome:
    </label>

    <select name="payment_result" id="payment_result">
        <option value="success">Successful Payment</option>
        <option value="failed">Failed Payment</option>
    </select>
        </p>
        
        <button type="submit"
            <?= !$canCheckout ? 'disabled' : '' ?>>
            Proceed to Payment
        </button>

    </form>


<script>
document.getElementById('paymentForm')
    .addEventListener('submit', function (event) {

        const button = this.querySelector(
            'button[type="submit"]'
        );

        if (this.dataset.submitted === 'true') {
            event.preventDefault();
            return;
        }

        this.dataset.submitted = 'true';

        if (button) {
            button.disabled = true;
            button.textContent = 'Processing Payment...';
        }
    });
</script>


<?php endif; ?>

<br>

<a href="cart.php">Back to Shopping Cart</a>

</body>
</html>
