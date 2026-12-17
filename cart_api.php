<?php
/* ================================================================================
 * MUPOK BELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 5 (Mickellen Rengga anak James Jamit - 104966) - Shopping Cart and Store Rules
 * File         : cart_api.php
 * Purpose      : AJAX JSON endpoint for cart CRUD operations, CSRF validation, and DB cart sync
 * ================================================================================ */
require __DIR__ . '/includes/bootstrap.php';
require_once 'store_rule.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

header('Content-Type: application/json; charset=utf-8');


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $clientToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }
}

$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$action    = $input['action'] ?? 'recalculate';
$productId = filter_var($input['product_id'] ?? 0, FILTER_VALIDATE_INT);
$stateId   = filter_var($input['state_id'] ?? ($_SESSION['selected_state_id'] ?? 1), FILTER_VALIDATE_INT) ?: 1;
$promo     = trim($input['promo_code'] ?? ($_SESSION['promo_code'] ?? ''));

$_SESSION['selected_state_id'] = $stateId;
$_SESSION['promo_code']        = $promo;

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // [product_id => quantity]
}


// Synchronise logged-in customer's cart with the database
if (!empty($_SESSION['user_id'])) {

    $stmt = $pdo->prepare(
        "SELECT product_id, quantity
         FROM cart_items
         WHERE user_id = ?"
    );

    $stmt->execute([$_SESSION['user_id']]);

    // Clear outdated session cart records
    $_SESSION['cart'] = [];

    // Reload the latest cart records from the database
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $_SESSION['cart'][(int)$row['product_id']] =
            (int)$row['quantity'];
    }
}

function getProductFromDb(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT p.product_id, p.product_name, p.price, p.stock, p.image_file, p.is_available,
               c.category_name, c.category_slug
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// Handle Add / Update
if ($action === 'add' || $action === 'update') {
    $rawQty = $input['quantity'] ?? null;

    if ($productId <= 0 || filter_var($rawQty, FILTER_VALIDATE_INT) === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Quantity must be a valid whole number.']);
        exit;
    }

    $qty     = (int)$rawQty;
    $product = getProductFromDb($pdo, $productId);

    if (!$product || !(int)$product['is_available']) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Product is currently unavailable.']);
        exit;
    }

    $newQty = ($action === 'add') ? (($_SESSION['cart'][$productId] ?? 0) + $qty) : $qty;
    $itemCap    = ((float)$product['price'] > 200.00) ? 2 : 5;
    $maxAllowed = min((int)$product['stock'], $itemCap);

    if ($newQty < 1 || $newQty > $maxAllowed) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => "Quantity must be between 1 and {$maxAllowed} for '{$product['product_name']}'."
        ]);
        exit;
    }

    $_SESSION['cart'][$productId] = $newQty;

    if (!empty($_SESSION['user_id'])) {
        $sync = $pdo->prepare("
            INSERT INTO cart_items (user_id, product_id, quantity)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)
        ");
        $sync->execute([$_SESSION['user_id'], $productId, $newQty]);
    }

} elseif ($action === 'remove') {
    unset($_SESSION['cart'][$productId]);
    if (!empty($_SESSION['user_id'])) {
        $del = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
        $del->execute([$_SESSION['user_id'], $productId]);
    }
}

// Fetch selected state shipping rate from `states` table
$stateStmt = $pdo->prepare("SELECT state_id, state_name, shipping_zone, base_shipping_rm FROM states WHERE state_id = ?");
$stateStmt->execute([$stateId]);
$stateInfo = $stateStmt->fetch() ?: [
    'state_id' => 1,
    'state_name' => 'Sarawak',
    'shipping_zone' => 'Sarawak',
    'base_shipping_rm' => 8.00
];

// Build live cart payload directly from DB prices & stock
$liveItems = [];
foreach ($_SESSION['cart'] as $pid => $qty) {
    $prod = getProductFromDb($pdo, (int)$pid);
    if ($prod) {
        $prod['quantity']   = (int)$qty;
        $prod['line_total'] = round((float)$prod['price'] * (int)$qty, 2);
        $liveItems[]        = $prod;
    } else {
        unset($_SESSION['cart'][$pid]);
    }
}
$summary = evaluateStoreRules($liveItems, $stateInfo, $promo);

echo json_encode([
    'success'      => true,
    'is_logged_in' => !empty($_SESSION['user_id']),
    'items'        => $liveItems,
    'summary'      => $summary
]);
