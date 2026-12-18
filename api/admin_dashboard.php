<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// Module Owner: Member 8 - Admin Sales Dashboard
// Purpose: JSON endpoint for the admin dashboard (KPIs, charts, low stock).
// Called by assets/js/dashboard.js using fetch(). Admin only (server-side check).
// "Sales" = sum of order item line totals (shipping excluded).
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Server-side access control: hiding the page link is not enough.
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    json_out(['error' => 'Access denied.'], 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['error' => 'Method not allowed.'], 405);
}

const REVENUE_STATUSES = ['Confirmed', 'Processing', 'Completed'];
const ALL_STATUSES     = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
const LOW_STOCK_LIMIT  = 5;

function valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

// ---- 1. Read and validate filters (never trust the browser) ----------------
$from   = trim((string) ($_GET['from'] ?? date('Y-m-d', strtotime('-90 days'))));
$to     = trim((string) ($_GET['to'] ?? date('Y-m-d')));
$cat    = trim((string) ($_GET['category_id'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

if (!valid_date($from) || !valid_date($to)) {
    json_out(['error' => 'Please enter valid dates (YYYY-MM-DD).'], 422);
}
if ($from > $to) {
    json_out(['error' => 'The start date must not be after the end date.'], 422);
}
if ((strtotime($to) - strtotime($from)) / 86400 > 366) {
    json_out(['error' => 'The date range must not be longer than 366 days.'], 422);
}
if ($cat !== '' && (!ctype_digit($cat) || (int) $cat <= 0)) {
    json_out(['error' => 'Invalid category.'], 422);
}
if ($status !== '' && !in_array($status, ALL_STATUSES, true)) {
    json_out(['error' => 'Invalid order status.'], 422);
}

// ---- 2. Build separate filters for sales and order counts ------------------

$dateSql = 'o.created_at >= ? AND o.created_at < ?';
$dateParams = [
    $from . ' 00:00:00',
    date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'
];

$catSql = $cat !== '' ? ' AND p.category_id = ?' : '';
$catParams = $cat !== '' ? [(int) $cat] : [];

$baseWhere = $dateSql . $catSql;
$baseParams = array_merge($dateParams, $catParams);

// Sales only include orders that represent recognised revenue.
$salesWhere = $baseWhere . ' AND o.order_status IN (?, ?, ?)';
$salesParams = array_merge($baseParams, REVENUE_STATUSES);

// Order count follows the selected status.
// Without a status filter, all order statuses are counted.
$ordersWhere = $baseWhere;
$ordersParams = $baseParams;

if ($status !== '') {
    $ordersWhere .= ' AND o.order_status = ?';
    $ordersParams[] = $status;
}

$joins = 'FROM orders o
          JOIN order_items oi ON oi.order_id = o.order_id
          JOIN products p     ON p.product_id = oi.product_id
          JOIN categories c   ON c.category_id = p.category_id';

try {
    // ---- 3. KPI cards -------------------------------------------------------
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(oi.line_total), 0) AS total_sales
                            $joins
                            WHERE $salesWhere");
    $stmt->execute($salesParams);
    $totalSales = (float) $stmt->fetchColumn();

    // Orders KPI: follows the selected status filter.
    $orderJoins = 'FROM orders o
                    LEFT JOIN order_items oi ON oi.order_id = o.order_id
                    LEFT JOIN products p ON p.product_id = oi.product_id';

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT o.order_id)
                            $orderJoins
                            WHERE $ordersWhere");
    $stmt->execute($ordersParams);
    $totalOrders = (int) $stmt->fetchColumn();

    // ---- Additional KPI cards --------------------------------------------
    $members = (int) $pdo->query(
        "SELECT COUNT(*) FROM users
        WHERE role = 'member' AND is_active = 1"
    )->fetchColumn();

    $products = (int) $pdo->query(
        "SELECT COUNT(*) FROM products
        WHERE is_available = 1"
    )->fetchColumn();

    // ---- Low-stock products ----------------------------------------------
    $stmt = $pdo->prepare(
        'SELECT p.product_name, p.stock, c.category_name
        FROM products p
        JOIN categories c ON c.category_id = p.category_id
        WHERE p.stock <= ?
        ORDER BY p.stock ASC, p.product_name ASC'
    );
    $stmt->execute([LOW_STOCK_LIMIT]);
    $lowStock = $stmt->fetchAll();

    // ---- 4. Chart: sales by category ---------------------------------------
    $stmt = $pdo->prepare("SELECT c.category_name AS label, SUM(oi.line_total) AS value
                            $joins WHERE $salesWhere
                            GROUP BY c.category_id, c.category_name
                            ORDER BY value DESC");
    $stmt->execute($salesParams);
    $byCategory = $stmt->fetchAll();

    // ---- 5. Chart: sales over time -----------------------------------------
    $stmt = $pdo->prepare("SELECT DATE(o.created_at) AS label, SUM(oi.line_total) AS value
                            $joins WHERE $salesWhere
                            GROUP BY DATE(o.created_at)
                            ORDER BY label ASC");
    $stmt->execute($salesParams);
    $overTime = $stmt->fetchAll();

    // ---- 6. Chart: orders by status ------------------------------------------
    // Date, category and selected status filters apply.
    $statusJoins = 'FROM orders o
                    LEFT JOIN order_items oi ON oi.order_id = o.order_id
                    LEFT JOIN products p ON p.product_id = oi.product_id';

    $statusWhere = $ordersWhere;
    $statusParams = $ordersParams;

    $stmt = $pdo->prepare("SELECT o.order_status AS label,
                                    COUNT(DISTINCT o.order_id) AS value
                            $statusJoins
                            WHERE $statusWhere
                            GROUP BY o.order_status
                            ORDER BY value DESC");
    $stmt->execute($statusParams);
    $byStatus = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log('Dashboard query failed: ' . $e->getMessage());
    json_out(['error' => 'Could not load dashboard data. Please try again.'], 500);
}

$numeric = static fn(array $rows): array => array_map(
    static fn($r) => ['label' => (string) $r['label'], 'value' => (float) $r['value']],
    $rows
);

json_out([
    'filters' => ['from' => $from, 'to' => $to, 'category_id' => $cat, 'status' => $status],
    'kpi' => [
        'total_sales'  => $totalSales,
        'total_orders' => $totalOrders,
        'members'      => $members,
        'products'     => $products,
        'low_stock'    => count($lowStock),
    ],
    'low_stock_limit' => LOW_STOCK_LIMIT,
    'low_stock'       => $lowStock,
    'by_category'     => $numeric($byCategory),
    'over_time'       => $numeric($overTime),
    'by_status'       => $numeric($byStatus),
]);
