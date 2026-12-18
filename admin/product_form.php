<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: Display form to add or edit a product
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Only allow logged-in admins
require_admin();

// ?id= in the URL: 0 = ADD mode, a number = EDIT mode
$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$is_edit = $product_id > 0;

// Empty values for ADD mode
$product = [
    'product_id'   => 0,
    'product_name' => '',
    'category_id'  => '',
    'price'        => '',
    'stock'        => '',
    'description'  => '',
    'image_file'   => '',
    'is_available' => 1,
];

// EDIT mode: load the product from the database (prepared statement)
if ($is_edit) {
    if (!isset($pdo)) {
        exit('Database unavailable. <a href="products.php">Back to products</a>');
    }

    try {
        $stmt = $pdo->prepare('
            SELECT product_id, product_name, category_id, price, stock, description, image_file, is_available
            FROM products
            WHERE product_id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $product_id]);
        $row = $stmt->fetch();

        if ($row) {
            $product = array_merge($product, $row);
        } else {
            // Product ID does not exist: stop here so nobody saves it as a new product by mistake
            exit('Product not found. <a href="products.php">Back to products</a>');
        }
    } catch (PDOException $e) {
        error_log('Product load failed: ' . $e->getMessage());
        exit('Could not load this product. <a href="products.php">Back to products</a>');
    }
}

// Load categories for the dropdown
$categories = [];
if (isset($pdo)) {
    try {
        $cat_stmt = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
        foreach ($cat_stmt->fetchAll() as $cat_row) {
            // Read the category ID and name from each row
            $cat_id = $cat_row['category_id'];
            $cat_name = $cat_row['category_name'];
            if ($cat_id !== null) {
                $categories[] = [
                    'id'   => (int) $cat_id,
                    'name' => (string) $cat_name,
                ];
            }
        }
    } catch (PDOException $e) {
        error_log('Categories load failed: ' . $e->getMessage());
    }
}

// Error text sent back by product_save.php (shown in red)
$error = isset($_GET['error']) ? trim((string) $_GET['error']) : '';

// Form token: sent back when the form is saved
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $is_edit ? 'Edit Product' : 'Add Product'; ?> | Mupok Beli Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="icon" type="image/png" href="../assets/images/logo/favicon.png">
</head>
<body>
    <h1><?php echo $is_edit ? 'Edit Product' : 'Add New Product'; ?></h1>

    <p>
        <a href="products.php">← Back to Products</a>
    </p>

    <?php if ($error !== ''): ?>
        <p class="alert-error"><strong><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php endif; ?>

    <!-- enctype is needed so the image file can be uploaded -->
    <form method="POST" action="product_save.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="product_id" value="<?php echo (int) $product['product_id']; ?>">
        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars((string) ($product['image_file'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">

        <p>
            <label for="product_name">Product Name:</label><br>
            <input type="text" id="product_name" name="product_name" minlength="3" maxlength="100" required value="<?php echo htmlspecialchars((string) ($product['product_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </p>

        <p>
            <label for="category_id">Category:</label><br>
            <!-- Category dropdown. The current category is selected in EDIT mode. -->
            <select id="category_id" name="category_id" required>
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                    <?php $selected = ((string) ($product['category_id'] ?? '') === (string) $cat['id']) ? 'selected' : ''; ?>
                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo $selected; ?>>
                        <?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="price">Price (RM):</label><br>
            <!-- type=number and step help the browser. The server still checks everything. -->
            <input type="number" id="price" name="price" step="0.01" min="0.01" max="99999.99" required value="<?php echo htmlspecialchars((string) ($product['price'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </p>

        <p>
            <label for="stock">Stock Quantity:</label><br>
            <input type="number" id="stock" name="stock" min="0" max="9999" step="1" required value="<?php echo htmlspecialchars((string) ($product['stock'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </p>

        <p>
            <label for="description">Description:</label><br>
            <textarea id="description" name="description" rows="4" cols="40" minlength="20" maxlength="1000" required><?php echo htmlspecialchars((string) ($product['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
        </p>

        <p>
            <label for="is_available">
                <input type="checkbox" id="is_available" name="is_available" value="1" <?php echo ((int) ($product['is_available'] ?? 1) === 1) ? 'checked' : ''; ?>>
                Available for sale
            </label>
        </p>

        <!-- Optional image. Only required when adding a new product. -->
        <p>
            <label for="image">Product Image (Max 2MB - JPG, PNG, WebP):</label><br>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/*">
            <?php if (!empty($product['image_file'])): ?>
                <br><small>Current image: <?php echo htmlspecialchars((string) $product['image_file'], ENT_QUOTES, 'UTF-8'); ?></small>
            <?php endif; ?>
        </p>

        <p>
            <button type="submit"><?php echo $is_edit ? 'Update Product' : 'Save Product'; ?></button>
        </p>
    </form>

    <script src="../assets/js/admin.js"></script>
</body>
</html>