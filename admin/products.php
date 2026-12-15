<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: View and delete products in the admin panel
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Only allow logged-in admins
require_admin();

$message = '';
$error = '';

// Show confirmation banner when redirected back from product_save.php
$saved = $_GET['saved'] ?? '';
if ($saved === 'added') {
    $message = 'Product added.';
} elseif ($saved === 'updated') {
    $message = 'Product updated.';
}

// ---- DELETE A PRODUCT (only when the Delete form is submitted) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    // Check the form token
    verify_csrf();

    $delete_id = (int) $_POST['delete_id'];

    if ($delete_id > 0 && isset($pdo)) {
        try {
            // Prepared statement: safe from SQL injection
            $stmt = $pdo->prepare('DELETE FROM products WHERE product_id = :id');
            $stmt->execute([':id' => $delete_id]);
            if ($stmt->rowCount() > 0) {
                $message = 'Product deleted.';
            } else {
                $error = 'Product not found.';
            }
        } catch (PDOException $e) {
            error_log('Product delete failed: ' . $e->getMessage());
            // 1451 = foreign key: this product is already in an order, so keep it and hide it instead
            if (str_contains($e->getMessage(), '1451')) {
                $error = 'This product is in past orders, so it cannot be deleted. Untick Available to hide it instead.';
            } else {
                $error = 'Could not delete product.';
            }
        }
    } else {
        $error = 'Invalid product ID.';
    }
}

// Load all product for newest-first display 
// LEFT JOIN keeps products even if their category is missing
$products = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query('
            SELECT p.product_id, p.product_name, p.price, p.stock, p.image_file,
                   p.is_available, c.category_name
            FROM products p
            LEFT JOIN categories c ON c.category_id = p.category_id
            ORDER BY p.product_id DESC
        ');
        $products = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Product fetch failed: ' . $e->getMessage());
        $error = 'Could not load products.';
    }
}

// Form token, reused in every Delete form
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Products | Mupok Beli</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <h1>Products</h1>

    <p>
        <a href="products.php">Products</a> |
        <a href="orders.php">Orders</a> |
        <a href="categories.php">Categories</a> |
        <a href="members.php">Members</a> |
        <a href="transactions.php">Transactions</a>
    </p>

    <p>
        <!-- Opens the Add Product form -->
        <a href="product_form.php">+ Add New Product</a>
    </p>

    <?php if ($message !== ''): ?>
        <p class="alert-success"><strong><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="alert-error"><strong><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <!-- Wrapper lets the wide table scroll sideways on phones -->
    <div class="table-wrap">
    <table border="1" cellpadding="8" cellspacing="0">
        <thead>
            <tr>
                <th>ID</th>
                <th>Image</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Price (RM)</th>
                <th>Stock</th>
                <th>Available</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($products)): ?>
                <tr>
                    <td colspan="8">No products found yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo (int) $product['product_id']; ?></td>

                        <!-- Show the product picture -->
                        <td>
                        <?php
                        // Build the image path, e.g. ../assets/images/products/pua-kumbu-01.webp
                        $image_name = (string) ($product['image_file'] ?? '');
                        $image_url  = '../assets/images/products/' . rawurlencode($image_name);
                        $image_disk = __DIR__ . '/../assets/images/products/' . basename($image_name);

                        // Show the picture only if the file really exists on the server
                        if ($image_name !== '' && is_file($image_disk)): ?>
                            <img src="<?php echo htmlspecialchars($image_url, ENT_QUOTES, 'UTF-8'); ?>"
                                 alt="<?php echo htmlspecialchars((string) $product['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                 width="60">
                        <?php else: ?>
                            <small>No image</small>
                        <?php endif; ?>
                        </td>

                        <td><?php echo htmlspecialchars((string) ($product['product_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>

                        <!-- Category name from the categories table ('-' if missing) -->
                        <td><?php echo htmlspecialchars((string) ($product['category_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>

                        <td><?php echo htmlspecialchars((string) ($product['price'] ?? '0.00'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int) ($product['stock'] ?? 0); ?></td>
                        <td><?php echo ((int) ($product['is_available'] ?? 1) === 1) ? 'Yes' : 'No'; ?></td>
                        <td>
                            <a href="product_form.php?id=<?php echo (int) $product['product_id']; ?>">Edit</a>

                            <!-- Delete form. data-confirm makes admin.js ask 'Are you sure?' first. -->
                            <form method="POST" action="products.php" style="display:inline;" data-confirm="Delete this product?">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="delete_id" value="<?php echo (int) $product['product_id']; ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    </div>

    <!-- admin.js: confirmation prompts, slug helper and character counters -->
    <script src="../assets/js/admin.js"></script>
</body>
</html>