<?php
// Checkout, Payment & Email Receipt
// Payment Processing

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/store_rule.php';

date_default_timezone_set('Asia/Kuching');

// Ensure customer is logged in
must_login();

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

// Verify CSRF token
verify_csrf();

// Retrieve customer ID
$user_id = (int) $_SESSION['user_id'];

// Prevent repeated checkout submissions

$submittedToken = $_POST['checkout_request_token'] ?? '';
$completed = $_SESSION['last_completed_checkout'] ?? [];
$activeCheckout = $_SESSION['checkout_request'] ?? [];

if (!is_string($submittedToken) || $submittedToken === '') {
    http_response_code(400);
    exit('Invalid checkout request.');
}

// Redirect repeated successful payment requests
if (
    (int) ($completed['user_id'] ?? 0) === $user_id &&
    hash_equals($completed['token'] ?? '', $submittedToken)
) {
    $completedOrderId = (int) $completed['order_id'];

    $confirmation = $_SESSION['payment_confirmation'] ?? [];

    $destination =
        (int) ($confirmation['orderId'] ?? 0) === $completedOrderId
        ? 'payment_success.php?id='
        : 'receipt.php?id=';

    header('Location: ' . $destination . $completedOrderId, true, 303);
    exit;
}

// Validate the active checkout request
if (
    (int) ($activeCheckout['user_id'] ?? 0) !== $user_id ||
    !hash_equals($activeCheckout['token'] ?? '', $submittedToken)
) {
    header('Location: checkout.php', true, 303);
    exit;
}

// Retrieve selected payment method
$paymentMethod = $_POST['payment_method'] ?? '';

// Allowed payment methods
$allowedMethods = [
    'DuitNow_QR',
    'SPayGlobal',
    'FPX_Online_Banking',
    'Dummy_Card'
];

// Validate payment method
if (!in_array($paymentMethod, $allowedMethods, true)) {
    http_response_code(400);
    exit('Invalid payment method selected.');
}

// Escape HTML output
function payment_escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// ================================================
// DATABASE TRANSACTION AND PAYMENT PROCESSING
// ================================================

try {

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Begin database transaction
    $pdo->beginTransaction();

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
        JOIN states s
            ON u.state_id = s.state_id
        WHERE u.user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$user_id]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    // Reject missing customer information
    if (!$customer) {

        $pdo->rollBack();

        exit('Customer information not found.');
    }

    // Retrieve latest shopping cart items
    $cartStmt = $pdo->prepare("
        SELECT
            c.cart_item_id,
            c.product_id,
            c.quantity,
            p.product_name,
            p.price,
            p.stock,
            p.is_available,
            cat.category_slug AS category_slug,
            (p.price * c.quantity) AS line_total
        FROM cart_items c
        JOIN products p
            ON c.product_id = p.product_id
        JOIN categories cat
            ON p.category_id = cat.category_id
        WHERE c.user_id = ?
        ORDER BY p.product_id
        FOR UPDATE
    ");

    $cartStmt->execute([$user_id]);

    $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

    // Reject empty shopping cart
    if (empty($cartItems)) {

        $pdo->rollBack();

        exit('Your shopping cart is empty.');
    }

    // Retrieve promo code from session
    $promoCode = $_SESSION['promo_code'] ?? '';

    // Reapply Member 5's business rules
    $summary = evaluateStoreRules(
        $cartItems,
        $customer,
        $promoCode
    );

    $canCheckout = $summary['can_checkout'];

    $errors = $summary['errors'];

    // Validate product availability
    foreach ($cartItems as $item) {

        if (!(int) $item['is_available']) {

            $errors[] = $item['product_name']
                . ' is no longer available.';

            $canCheckout = false;
        }
    }

    // Validate delivery state
    if (
        isset($_SESSION['selected_state_id'])
        && (int) $_SESSION['selected_state_id']
            !== (int) $customer['state_id']
    ) {

        $errors[] = 'Cart delivery state does not match '
            . 'the saved delivery address.';

        $canCheckout = false;
    }

    // Validate required delivery details
    $requiredFields = [
        'full_name',
        'email',
        'phone',
        'address_line',
        'postcode',
        'city'
    ];

    foreach ($requiredFields as $field) {

        if (
            trim((string) ($customer[$field] ?? '')) === ''
        ) {

            $errors[] = 'Please complete your delivery information.';

            $canCheckout = false;

            break;
        }
    }

    // Reject invalid checkout requests
    if (!$canCheckout || !empty($errors)) {

        $pdo->rollBack();

        http_response_code(400);

        echo '<h1>Payment Validation Failed</h1>';

        foreach ($errors as $error) {

            echo '<p>'
                . payment_escape($error)
                . '</p>';
        }

        echo '<a href="checkout.php">Back to Checkout</a>';

        exit;
    }

    // Extract verified payment amounts
    $subtotal = $summary['subtotal'];

    $bundleDiscount = $summary['bundle_discount'];

    $promoDiscount = $summary['promo_discount'];

    $discount = $bundleDiscount + $promoDiscount;

    $shippingFee = $summary['shipping_fee'];

    $totalAmount = $summary['grand_total'];

    // Retrieve simulated payment outcome
    $paymentResult = $_POST['payment_result'] ?? '';

    // Validate selected payment outcome
    if (!in_array(
        $paymentResult,
        ['success', 'failed'],
        true
    )) {

        $pdo->rollBack();

        http_response_code(400);

        exit('Invalid payment simulation option.');
    }

    // Handle failed simulated payment
    if ($paymentResult === 'failed') {

        $pdo->rollBack();

        echo '<h1>Payment Failed</h1>';

        echo '<p>The simulated payment was unsuccessful.</p>';

        echo '<p>No payment has been charged.</p>';

        echo '<p>Your shopping cart remains unchanged.</p>';

        echo '<p>Product stock remains unchanged.</p>';

        echo '<p>No receipt email has been sent.</p>';

        echo '<a href="checkout.php">Back to Checkout</a>';

        exit;
    }

    // Generate order number
    $orderNumber = 'MB-'
        . date('Ymd')
        . '-'
        . strtoupper(bin2hex(random_bytes(4)));

    // Payment reference prefixes
    $paymentPrefixes = [
        'DuitNow_QR' => 'DNQR',
        'SPayGlobal' => 'SPAY',
        'FPX_Online_Banking' => 'FPX',
        'Dummy_Card' => 'CARD'
    ];

    // Generate simulated payment reference
    $paymentReference =
        $paymentPrefixes[$paymentMethod]
        . '-'
        . strtoupper(bin2hex(random_bytes(6)));

    // Insert confirmed order
    $orderStmt = $pdo->prepare("
        INSERT INTO orders (
            order_number,
            user_id,
            recipient_name,
            recipient_phone,
            delivery_address,
            postcode,
            city,
            state_id,
            subtotal_amount,
            shipping_fee,
            discount_amount,
            total_amount,
            payment_method,
            payment_reference,
            order_status
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?
        )
    ");

    $orderStmt->execute([
        $orderNumber,
        $user_id,
        $customer['full_name'],
        $customer['phone'],
        $customer['address_line'],
        $customer['postcode'],
        $customer['city'],
        $customer['state_id'],
        $subtotal,
        $shippingFee,
        $discount,
        $totalAmount,
        $paymentMethod,
        $paymentReference,
        'Confirmed'
    ]);

    // Retrieve newly created order ID
    $orderId = (int) $pdo->lastInsertId();

    // Prepare order item insertion
    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (
            order_id,
            product_id,
            product_name_snapshot,
            unit_price,
            quantity,
            line_total
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    // Save each purchased product
    foreach ($cartItems as $item) {

        $itemStmt->execute([
            $orderId,
            $item['product_id'],
            $item['product_name'],
            $item['price'],
            $item['quantity'],
            $item['line_total']
        ]);
    }

    // Identify normal customer checkout
    $pdo->exec("SET @is_customer_checkout = 1");

    try {

        // Prepare stock deduction
        $stockStmt = $pdo->prepare("
            UPDATE products
            SET stock = stock - ?
            WHERE product_id = ?
              AND stock >= ?
              AND is_available = 1
        ");

        // Deduct purchased quantities
        foreach ($cartItems as $item) {

            $quantity = (int) $item['quantity'];

            $stockStmt->execute([
                $quantity,
                $item['product_id'],
                $quantity
            ]);

            if ($stockStmt->rowCount() !== 1) {

                throw new RuntimeException(
                    'Unable to update stock for '
                    . $item['product_name']
                );
            }
        }

    } finally {

        // Reset database session variable
        $pdo->exec("SET @is_customer_checkout = 0");
    }

    // Remove purchased items from shopping cart
    $clearCartStmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE user_id = ?
          AND cart_item_id = ?
    ");

    // Remove each purchased cart item
    foreach ($cartItems as $item) {

        $clearCartStmt->execute([
            $user_id,
            $item['cart_item_id']
        ]);

        if ($clearCartStmt->rowCount() !== 1) {

            throw new RuntimeException(
                'Unable to clear purchased cart item.'
            );
        }
    }

 
// Commit all database changes
$pdo->commit();

// Mark this checkout request as successfully processed
$_SESSION['last_completed_checkout'] = [
    'token' => $submittedToken,
    'user_id' => $user_id,
    'order_id' => $orderId
];

// Prevent reuse of the completed checkout token
unset($_SESSION['checkout_request']);

// Clear session shopping cart after successful payment
unset($_SESSION['cart']);

// Clear applied promo code after successful payment
unset($_SESSION['promo_code']);


} catch (Throwable $e) {

    // Roll back incomplete database changes
    if ($pdo->inTransaction()) {

        $pdo->rollBack();
    }

    // Record technical error
    error_log($e->getMessage());

    http_response_code(500);

    echo '<h1>Unable to Process Order</h1>';

    echo '<p>Your order could not be completed.</p>';

    echo '<p>Please check your shopping cart and try again.</p>';

    echo '<a href="checkout.php">Back to Checkout</a>';

    exit;
}

// ================================================
// AUTOMATIC EMAIL RECEIPT INTEGRATION
// ================================================

$emailSent = false;
$emailOrder = [];
try {
    require_once __DIR__ . '/includes/order_email.php';
    $emailResult = sendCommittedOrderReceipt($pdo, $orderId, $user_id);
    $emailSent = $emailResult['sent'];
    $emailOrder = ['email' => $emailResult['email']];
} catch (Throwable $emailError) {
    // The committed order remains valid even if receipt delivery fails.
    error_log('Automatic receipt email failed for order ' . $orderId . ': ' . $emailError->getMessage());
}

// ================================================
// SAVE PAYMENT CONFIRMATION AND REDIRECT
// ================================================

$_SESSION['payment_confirmation'] = [
    'user_id' => $user_id,
    'customer' => ['full_name' => $customer['full_name']],
    'paymentMethod' => $paymentMethod,
    'cartItems' => $cartItems,

    'orderId' => $orderId,
    'orderNumber' => $orderNumber,
    'paymentReference' => $paymentReference,

    'subtotal' => $subtotal,
    'bundleDiscount' => $bundleDiscount,
    'promoDiscount' => $promoDiscount,
    'discount' => $discount,
    'shippingFee' => $shippingFee,
    'totalAmount' => $totalAmount,

    'emailSent' => $emailSent,
    'emailOrder' => $emailOrder
];

// Redirect using the Post/Redirect/Get pattern

header(
    'Location: payment_success.php?id=' . $orderId,
    true,
    303
);

exit;
