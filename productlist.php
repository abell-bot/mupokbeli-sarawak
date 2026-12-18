<?php
/* ============================================================================
 * MUPOKBELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 4 (Zechariah Vieri Anak Sari - 106772)
 * File         : productlist.php
 * Purpose      : Add product list page with search form
 * ============================================================================ */
require __DIR__ . '/includes/bootstrap.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

//Load active categories from database for the filter dropdown
$categories = $pdo->query(
    "SELECT category_id, category_name FROM categories WHERE is_active = 1 ORDER BY category_name"
)->fetchAll();

// If the visitor came from a category link, select that category.
$selected = (int) ($_GET['category'] ?? 0);

$keyword = trim((string) ($_GET['search'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Crafts - MupokBeli</title>
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token'] ?? '') ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
</head>
<body>

<?php require __DIR__ . '/includes/nav.php'; ?>

<h1>Sarawak Crafts</h1>

<div id="filters">
    <label for="search">Search</label>
    <input type="text" id="search" maxlength="100" value="<?= e($keyword) ?>">

    <label for="category">Category</label>
    <select id="category">
        <option value="0">All categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['category_id'] ?>"
                <?= $c['category_id'] == $selected ? 'selected' : '' ?>>
                <?= e($c['category_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="min">Min price (RM)</label>
    <input type="number" id="min" min="0" step="0.01">

    <label for="max">Max price (RM)</label>
    <input type="number" id="max" min="0" step="0.01">

    <label for="sort">Sort by</label>
    <select id="sort">
        <option value="newest">newest</option>
        <option value="oldest">oldest</option>
        <option value="price_asc">price: low to high</option>
        <option value="price_desc">price: high to low</option>
        <option value="name_asc">name: a to z</option>
        <option value="name_desc">name: z to a</option>
    </select>
</div>

<?php //Empty boxes filled by products.js without reloading the page?>
<p id="message"></p>
<div id="product-list"></div>
<div id="pagination"></div>

<script src="assets/js/products.js"></script>

</body>
</html>
