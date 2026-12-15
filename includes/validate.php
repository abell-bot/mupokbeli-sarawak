<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// TMN3223 Web Application Development - Final Assessment
// Module Owner: Member 7 (Mohamad Haziq Iman Bin Rosli - 105015) - Admin Panel
// Purpose: Validate product form inputs and image files
// ============================================================================

// Check product inputs and return error messages if any
function validate_product(array $data): array
{
    $errors = [];

    // Check product name length (3 to 100 letters)
    $name = trim($data['product_name'] ?? '');
    $name_len = mb_strlen($name);
    if ($name_len < 3 || $name_len > 100) {
        $errors[] = 'Name must be 3–100 characters.';
    }

    // Check description length (20 to 1000 letters)
    $desc = trim($data['description'] ?? '');
    $desc_len = mb_strlen($desc);
    if ($desc_len < 20 || $desc_len > 1000) {
        $errors[] = 'Description must be 20–1000 characters.';
    }

    // Check price format and range (0.01 to 99,999.99, max 2 decimals)
    $price = trim($data['price'] ?? '');
    $price_num = (float) $price;
    $valid_format = preg_match('/^\d{1,5}(\.\d{1,2})?$/', $price) === 1;
    if (!$valid_format || $price_num <= 0 || $price_num > 99999.99) {
        $errors[] = 'Price must be above 0 and up to 99,999.99 (max 2 decimals).';
    }

    // Check stock is a whole number from 0 to 9,999
    $stock_raw = $data['stock'] ?? null;
    $stock_options = ['options' => ['min_range' => 0, 'max_range' => 9999]];
    $stock = filter_var($stock_raw, FILTER_VALIDATE_INT, $stock_options);
    if ($stock === false) {
        $errors[] = 'Stock must be a whole number from 0 to 9,999.';
    }

    // Category: must be chosen (a number above 0)
    $category_id = (int) ($data['category_id'] ?? 0);
    if ($category_id <= 0) {
        $errors[] = 'Please select a valid category.';
    }



    return $errors;
}

// Check uploaded image and return an error message, return null if valid
function validate_image(array $file): ?string
{
    // Make sure file upload did not fail
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'Upload failed.';
    }

    // Check file size is 2 MB or less
    $max_size = 2 * 1024 * 1024;
    if (($file['size'] ?? 0) > $max_size) {
        return 'Image must be 2 MB or smaller.';
    }

    // Check real file type from file content
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($mime, $allowed_types, true)) {
        return 'Only JPG, PNG or WebP images are allowed.';
    }

    return null;
}