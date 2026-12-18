<?php
/* ================================================================================
 * MUPOK BELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 5 (Mickellen Rengga anak James Jamit - 104966) - Shopping Cart and Store Rules
 * File         : cart.php
 * Purpose      : Shopping cart UI, delivery state selector, promo code input, and checkout redirect
 * ================================================================================*/
require __DIR__ . '/includes/bootstrap.php';
require_once 'store_rule.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle Checkout Button Click (Public user -> redirect to login; Member -> checkout)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proceed_checkout'])) {
    if (empty($_SESSION['user_id'])) {
        $_SESSION['redirect_after_login'] = 'checkout.php';
        header('Location: login.php?msg=login_required');
        exit;
    }
    header('Location: checkout.php');
    exit;
}

// Pre-select logged-in member's registered state_id if available
$defaultStateId = $_SESSION['selected_state_id'] ?? 1;
if (!empty($_SESSION['user_id']) && empty($_SESSION['selected_state_id'])) {
    $uStmt = $pdo->prepare("SELECT state_id FROM users WHERE user_id = ?");
    $uStmt->execute([$_SESSION['user_id']]);
    $defaultStateId = (int)($uStmt->fetchColumn() ?: 1);
    $_SESSION['selected_state_id'] = $defaultStateId;
}

// Load all 16 Malaysian states from Member 2's `states` table
$states = $pdo->query("SELECT state_id, state_name, base_shipping_rm FROM states ORDER BY state_id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <title>Shopping Cart - MupokBeli Sarawak Crafts</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>
<body>
<nav aria-label="Main navigation">
    <a href="index.php">Home</a> |
    <a href="productlist.php">All crafts</a> |
    <a href="cart.php" aria-current="page">Cart</a>
    <?php if (!empty($_SESSION['user_id'])): ?>
        | <a href="order_history.php">Order History</a>
        | <a href="profile.php">My Profile</a>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            | <a href="admin/dashboard.php">Admin</a>
        <?php endif; ?>
        | <a href="logout.php">Logout</a>
    <?php else: ?>
        | <a href="login.php">Login</a>
        | <a href="register.php">Register</a>
    <?php endif; ?>
</nav>

<main class="cart-container">
    <h1>Your MupokBeli Shopping Cart</h1>

    <div id="cart-alert" class="alert" role="alert" style="display:none;"></div>

    <table class="cart-table">
        <thead>
            <tr>
                <th>Sarawak Craft</th>
                <th>Category</th>
                <th>Price (RM)</th>
                <th>Quantity</th>
                <th>Subtotal (RM)</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="cart-body">
            <tr><td colspan="6">Loading cart...</td></tr>
        </tbody>
    </table>

    <section class="cart-rules-box">
        <h2>Delivery &amp; Store Promotions</h2>

        <label for="shipping-state">Delivery State:</label>
        <select id="shipping-state">
            <?php foreach ($states as $st): ?>
                <option value="<?= (int)$st['state_id'] ?>" <?= ((int)$st['state_id'] === (int)$defaultStateId) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($st['state_name']) ?> (RM <?= number_format((float)$st['base_shipping_rm'], 2) ?> / Free RM 150+)
                </option>
            <?php endforeach; ?>
        </select>

        <div class="promo-group">
            <label for="promo-code">Promo Code:</label>
            <input type="text" id="promo-code" value="<?= htmlspecialchars($_SESSION['promo_code'] ?? '') ?>" placeholder="e.g. SARAWAK15" maxlength="20">
            <button type="button" id="apply-promo-btn">Apply</button>
        </div>

        <ul id="applied-rules-list"></ul>
    </section>

    <section class="cart-totals">
        <p>Subtotal: RM <span id="subtotal-val">0.00</span></p>
        <p>Bundle Discount: -RM <span id="bundle-val">0.00</span></p>
        <p>Promo Discount: -RM <span id="promo-val">0.00</span></p>
        <p>Shipping Fee: RM <span id="shipping-val">0.00</span></p>
        <hr>
        <h3>Grand Total: RM <span id="grand-total-val">0.00</span></h3>

        <form method="POST" action="cart.php">
            <button type="submit" name="proceed_checkout" id="checkout-btn" disabled>
                Proceed to Checkout
            </button>
        </form>
    </section>
</main>
<script src="cart.js"></script>
</body>
</html>
