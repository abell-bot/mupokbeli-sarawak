<?php
/* ============================================================================
 * MUPOKBELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 4 (Zechariah Vieri anak Sari - 106772)
 * File         : index.php
 * Purpose      : Add home page with category counts and newest crafts
 * ============================================================================ */
require __DIR__ . '/includes/bootstrap.php';

//Categories with how many products each has and the lowest price.
$categories = $pdo->query(
    "SELECT c.category_id, c.category_name, c.description,
            COUNT(p.product_id) AS product_count,
            MIN(p.price) AS lowest_price
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id AND p.is_available = 1
     WHERE c.is_active = 1
     GROUP BY c.category_id, c.category_name, c.description
     ORDER BY c.category_id"
)->fetchAll();

// The 4 newest available products.
$newest = $pdo->query(
    "SELECT p.product_id, p.product_name, p.price, p.image_file, c.category_name
     FROM products p
     JOIN categories c ON p.category_id = c.category_id
     WHERE p.is_available = 1
     ORDER BY p.product_id DESC
     LIMIT 4"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MupokBeli - Sarawak Traditional Crafts</title>
</head>
<body>

<nav aria-label="Main navigation">
    <a href="index.php">Home</a> |
    <a href="productlist.php">All crafts</a> |
    <a href="cart.php">Cart</a>
    <?php if (!empty($_SESSION['user_id'])): ?>
        | <a href="order_history.php">Order History</a>
        | <a href="profile.php">My Profile</a>
        | <a href="logout.php">Logout</a>
    <?php else: ?>
        | <a href="login.php">Login</a>
        | <a href="register.php">Register</a>
    <?php endif; ?>
</nav>

<h1>MupokBeli</h1>
<p>Authentic Sarawak traditional crafts, delivered across Malaysia.</p>
<form action="productlist.php" method="get">
    <label for="home-search">Search crafts</label>
    <input type="text" id="home-search" name="search" maxlength="100" required>
    <button type="submit">Search</button>
</form>
<p><a href="productlist.php">Browse all crafts</a></p>

<h2>Shop by category</h2>
<div id="categories">
    <?php foreach ($categories as $c): ?>
        <div class="category-card">
            <h3>
                <a href="productlist.php?category=<?= (int) $c['category_id'] ?>">
                    <?= e($c['category_name']) ?>
                </a>
            </h3>
            <p><?= e($c['description']) ?></p>
            <p><?= (int) $c['product_count'] ?> crafts, from RM <?= number_format($c['lowest_price'], 2) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<h2>Newest crafts</h2>
<div id="newest">
    <?php foreach ($newest as $p): ?>
        <div class="product-card">
            <a href="product.php?id=<?= (int) $p['product_id'] ?>">
                <img src="assets/images/products/<?= e($p['image_file']) ?>"
                     alt="<?= e($p['product_name']) ?>" width="200">
            </a>
            <h3>
                <a href="product.php?id=<?= (int) $p['product_id'] ?>"><?= e($p['product_name']) ?></a>
            </h3>
            <p class="category"><?= e($p['category_name']) ?></p>
            <p class="price">RM <?= number_format($p['price'], 2) ?></p>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>
