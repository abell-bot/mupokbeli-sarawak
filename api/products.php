<?php
/* ============================================================================
 * MUPOKBELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 4 (Zechariah Vieri Anak Sari - 106772) 
 * File         : api/products.php
 * Purpose      : Add JSON search with filters
 * ============================================================================ */
require __DIR__ . '/../includes/bootstrap.php';

$perPage = 8;   // how many products on one page

//Read the values sent in the URL.
$search   = trim((string) ($_GET['search'] ?? ''));
$category = (int) ($_GET['category'] ?? 0);        // 0 means all categories
$min      = trim((string) ($_GET['min'] ?? ''));
$max      = trim((string) ($_GET['max'] ?? ''));
$sort     = (string) ($_GET['sort'] ?? 'newest');
$page     = (int) ($_GET['page'] ?? 1);
if ($page < 1) {
    $page = 1;
}

//Check the values on the server. Send a 400 "bad request" if something is wrong.
if (strlen($search) > 100) {
    json_out(['message' => 'Search must be 100 characters or fewer.'], 400);
}
if ($min !== '' && (!is_numeric($min) || $min < 0)) {
    json_out(['message' => 'Minimum price must be a number of 0 or more.'], 400);
}
if ($max !== '' && (!is_numeric($max) || $max < 0)) {
    json_out(['message' => 'Maximum price must be a number of 0 or more.'], 400);
}
if ($min !== '' && $max !== '' && $min > $max) {
    json_out(['message' => 'Minimum price cannot be greater than maximum price.'], 400);
}

//Only these sort choices are allowed.
$sortList = [
    'newest'     => 'p.product_id DESC',
    'oldest'     => 'p.product_id ASC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc'   => 'p.product_name ASC',
    'name_desc'  => 'p.product_name DESC',
];
if (!isset($sortList[$sort])) {
    $sort = 'newest';
}

// Build the WHERE part. Each filter adds one condition and one value.
$where  = "WHERE p.is_available = 1";
$params = [];

if ($search !== '') {
    $where .= " AND (p.product_name LIKE ?)";
    $params[] = "%" . $search . "%";
}
if ($category > 0) {
    $where .= " AND p.category_id = ?";
    $params[] = $category;
}
if ($min !== '') {
    $where .= " AND p.price >= ?";
    $params[] = $min;
}
if ($max !== '') {
    $where .= " AND p.price <= ?";
    $params[] = $max;
}

try {
    //First query: how many products match?
    $countSql = "SELECT COUNT(*)
                 FROM products p
                 JOIN categories c ON p.category_id = c.category_id
                 $where";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    //Work out the number of pages. If the page is too big, use the last page.
    $totalPages = max(1, (int) ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    //Second query: get only the products for this page.
    $listSql = "SELECT p.product_id, p.product_name, p.price, p.stock, p.image_file,
                       c.category_name
                FROM products p
                JOIN categories c ON p.category_id = c.category_id
                $where
                ORDER BY {$sortList[$sort]}
                LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($listSql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    // The real error goes to the log. The visitor only sees a safe message.
    error_log('products API error: ' . $e->getMessage());
    json_out(['message' => 'Sorry, we could not load the crafts. Please try again.'], 500);
}

//Send the answer to the browser as JSON.
json_out([
    'products'   => $products,
    'page'       => $page,
    'totalPages' => $totalPages,
    'total'      => $total,
]);
