<?php
/* ================================================================================
 * MUPOK BELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 4 (Zechariah Vieri Anak Sari - 106772) - Catalog & Search
 * File         : product.php
 * Purpose      : Add product details page with id validation
 * ================================================================================ */

require __DIR__ . '/includes/bootstrap.php';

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
</head>
<body>

<p><a href="index.php">Home</a> | <a href="products.php">All crafts</a></p>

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
    </div>

<?php endif; ?>

</body>
</html>
