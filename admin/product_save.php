<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: Validate and save new or updated product records
// ============================================================================

// Load the login check, CSRF check and the validation functions
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validate.php';

// Block non-admins
require_admin();

// Only accept POST (form submissions). Visiting this page directly sends you back.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: products.php');
    exit;
}

// Check the form token before saving anything
verify_csrf();

// Read the form values
// product_id: 0 = ADD a new product, a number = UPDATE that product
$product_id     = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$product_name   = trim((string) ($_POST['product_name'] ?? ''));
$category_id    = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
$price_raw      = trim((string) ($_POST['price'] ?? ''));
$stock_raw      = trim((string) ($_POST['stock'] ?? ''));
$description    = trim((string) ($_POST['description'] ?? ''));
$is_available   = isset($_POST['is_available']) ? 1 : 0;

// Keep the old image name unless a new image is uploaded
$image_filename = trim((string) ($_POST['existing_image'] ?? ''));
// Remember the old image so it can be deleted after a successful replace
$old_image      = $image_filename;

// Helper: send the user back to the form with an error message
function redirect_form_error(string $msg, int $id): void
{
    $url = 'product_form.php?error=' . urlencode($msg);
    if ($id > 0) {
        $url .= '&id=' . $id;
    }
    header('Location: ' . $url);
    exit;
}

// ---- SERVER-SIDE CHECKS (all fields are checked in validate.php) ----
// validate_product() checks name, description, price, stock and category
$errors = validate_product($_POST);

// If anything is wrong, send the user back with all the messages
if ($errors) {
    redirect_form_error(implode(' ', $errors), $product_id);
}

// Clean values for the database
$price = number_format((float) $price_raw, 2, '.', '');   // e.g. 189.90
$stock = (int) $stock_raw;

// IMAGE (optional, checked with validate.php) 
// Only treat it as a new image when the user actually chose a file
$has_new_image = isset($_FILES['image'])
    && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($has_new_image) {
    // validate_image() returns an error message, or null if the image is OK
    $image_error = validate_image($_FILES['image']);
    if ($image_error !== null) {
        redirect_form_error($image_error, $product_id);
    }

    // The image passed, so read its real type to choose the file extension
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];

    $upload_dir = __DIR__ . '/../assets/images/products';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Server renames the file, so the user's file name is never used
    $new_name    = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = $upload_dir . '/' . $new_name;

    // Move the temporary upload into the products image folder
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
        redirect_form_error('Could not save uploaded image.', $product_id);
    }

    $image_filename = $new_name;
}

// New products must have an image 
if ($product_id === 0 && $image_filename === '') {
    redirect_form_error('Please upload a product image.', 0);
}

// Make sure the database connection exists
if (!isset($pdo)) {
    redirect_form_error('Database connection is not available.', $product_id);
}

// save to database (INSERT or UPDATE)
try {
    // Tell the audit trigger who is making this change (same as orders.php)
    $ctx = $pdo->prepare('SET @current_admin_id = :admin_id,
                                 @current_audit_remarks = :remarks,
                                 @current_admin_ip = :ip');
    $ctx->execute([
        ':admin_id' => (int) $_SESSION['user_id'],
        ':remarks'  => 'Admin saved product',
        ':ip'       => substr($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', 0, 45),
    ]);

    if ($product_id > 0) {
        // UPDATE an existing product
        $stmt = $pdo->prepare('
            UPDATE products
            SET product_name = :product_name,
                category_id = :category_id,
                price = :price,
                stock = :stock,
                description = :description,
                image_file = :image_file,
                is_available = :is_available
            WHERE product_id = :product_id
        ');
        $stmt->bindValue(':product_name', $product_name, PDO::PARAM_STR);
        $stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->bindValue(':price', $price, PDO::PARAM_STR);
        $stmt->bindValue(':stock', $stock, PDO::PARAM_INT);
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':image_file', $image_filename, PDO::PARAM_STR);
        $stmt->bindValue(':is_available', $is_available, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        // INSERT a new product
        $stmt = $pdo->prepare('
            INSERT INTO products (product_name, category_id, price, stock, description, image_file, is_available)
            VALUES (:product_name, :category_id, :price, :stock, :description, :image_file, :is_available)
        ');
        $stmt->bindValue(':product_name', $product_name, PDO::PARAM_STR);
        $stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->bindValue(':price', $price, PDO::PARAM_STR);
        $stmt->bindValue(':stock', $stock, PDO::PARAM_INT);
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':image_file', $image_filename, PDO::PARAM_STR);
        $stmt->bindValue(':is_available', $is_available, PDO::PARAM_INT);
        $stmt->execute();
    }
} catch (PDOException $e) {
    // Log the real error for the developer, show a friendly message to the admin
    error_log('Product save failed: ' . $e->getMessage());
    $msg = $e->getMessage();
    // Error 1062 = duplicate key (same name in the same category)
    if (str_contains($msg, '1062') || str_contains($msg, 'uq_product_per_category')) {
        redirect_form_error('Duplicate product name: this name already exists in the selected category.', $product_id);
    }
    redirect_form_error('Could not save product. Please try again.', $product_id);
}

// Delete the old image file after a successful replace (basename() blocks path tricks)
if ($product_id > 0 && $old_image !== '' && $old_image !== $image_filename) {
    $old_path = __DIR__ . '/../assets/images/products/' . basename($old_image);
    if (is_file($old_path)) {
        unlink($old_path);
    }
}


// Success: go back to the product list with status flag
$saved_status = $product_id > 0 ? 'updated' : 'added';
header('Location: products.php?saved=' . $saved_status);
exit;
