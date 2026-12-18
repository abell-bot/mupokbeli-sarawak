<?php
/* ================================================================================
 * MUPOK BELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 4 (Zechariah Vieri Anak Sari - 106772) - Catalog & Search
 * Integrated By: Member 5 (Mickellen Rengga anak James Jamit - 104966) - Add-to-Cart API hook
 * File         : product.php
 * Purpose      : Add product details page with id validation
 * ================================================================================ */

require __DIR__ . '/includes/bootstrap.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

//read the id from the URL and check it is a whole number of 1 or more
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$product = false;

if ($id !== false) {
    //ask the database for one product
    $sql = "SELECT p.product_id, p.product_name, p.description, p.price, p.stock,
                   p.image_file, c.category_name
            FROM products p
            JOIN categories c ON p.category_id = c.category_id
            WHERE p.product_id = ? AND p.is_available = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $product = $stmt->fetch();     // one row, or false if nothing was found
}

//if there is no product, tell the browser with the 404 "not found" status
if (!$product) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $product ? e($product['product_name']) : 'Craft not found' ?> - MupokBeli</title>
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token'] ?? '') ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>
<body>

<p><a href="index.php">Home</a> | <a href="productlist.php">All crafts</a> | <a href="cart.php">Cart</a></p>

<?php if (!$product): ?>

    <h1>Craft not found</h1>
    <p>Sorry, this craft does not exist or is no longer available.</p>

<?php else: ?>

    <div id="product-detail">
        <img src="assets/images/products/<?= e($product['image_file']) ?>"
             alt="<?= e($product['product_name']) ?>" width="300">
        <h1><?= e($product['product_name']) ?></h1>
        <p class="category"><?= e($product['category_name']) ?></p>
        <p class="price">RM <?= number_format($product['price'], 2) ?></p>
        <?php if ($product['stock'] > 0): ?>
            <p class="stock">In stock: <?= (int) $product['stock'] ?> available</p>
        <?php else: ?>
            <p class="stock">Out of stock</p>
        <?php endif; ?>
        <p class="description"><?= e($product['description']) ?></p>
        <?php if ((int) $product['stock'] > 0): ?>
    <div class="add-to-cart-box">
        <label for="qty">Quantity:</label>
        <input type="number" id="qty" value="1" min="1" max="<?= min((int) $product['stock'], 5) ?>" step="1">
        <button type="button" id="add-to-cart-btn" data-id="<?= (int) $product['product_id'] ?>">
            Add to Cart
        </button>
        <p id="cart-feedback"></p>
    </div>
<?php endif; ?>
    </div>

<?php endif; ?>

<script>
const addBtn = document.getElementById('add-to-cart-btn');
if (addBtn) {
    addBtn.addEventListener('click', async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const productId = parseInt(addBtn.dataset.id, 10);
        const quantity = parseInt(document.getElementById('qty').value, 10);
        const feedback = document.getElementById('cart-feedback');

        const res = await fetch('cart_api.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
                action: 'add',
                product_id: productId,
                quantity: quantity
            })
        });

        const data = await res.json();
        feedback.innerHTML = data.success
    ? 'Added to cart! <a href="cart.php">View Cart</a>'
    : (data.message || 'Could not add item.');
    });
}
</script>
</body>
</html>
