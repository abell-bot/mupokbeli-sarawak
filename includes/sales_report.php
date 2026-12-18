<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// Module Owner: Member 8 - Sales report queries (shared by reports.php and
// report_export.php so the page and the CSV always show the same numbers).
// "Sales" = sum of order item line totals (shipping excluded).
// Every value from the browser is validated, then bound with a prepared statement.
// ============================================================================

const REPORT_PAID_STATUSES = ['Confirmed', 'Processing', 'Completed'];
const REPORT_ALL_STATUSES  = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
const REPORT_PER_PAGE      = 10;
// Only these ORDER BY choices are allowed (never put raw user input into SQL).
const REPORT_SORTS = [
    'revenue' => 'revenue DESC',
    'units'   => 'units DESC',
    'name'    => 'p.product_name ASC',
];

function report_valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

/**
 * Reads and validates the filters from $_GET.
 * Returns [filters, errorMessage|null]. On error the defaults are returned so
 * the page can still be shown.
 */
function report_filters(array $q): array
{
    $defaults = [
        'from'        => date('Y-m-d', strtotime('-90 days')),
        'to'          => date('Y-m-d'),
        'category_id' => '',
        'status'      => '',
        'sort'        => 'revenue',
        'page'        => 1,
    ];

    $f = [
        'from'        => trim((string) ($q['from'] ?? $defaults['from'])),
        'to'          => trim((string) ($q['to'] ?? $defaults['to'])),
        'category_id' => trim((string) ($q['category_id'] ?? '')),
        'status'      => trim((string) ($q['status'] ?? '')),
        'sort'        => (string) ($q['sort'] ?? 'revenue'),
        'page'        => max(1, (int) ($q['page'] ?? 1)),
    ];

    $error = null;
    if (!report_valid_date($f['from']) || !report_valid_date($f['to'])) {
        $error = 'Please enter valid dates.';
    } elseif ($f['from'] > $f['to']) {
        $error = 'The start date must not be after the end date.';
    } elseif ((strtotime($f['to']) - strtotime($f['from'])) / 86400 > 366) {
        $error = 'The date range must not be longer than 366 days.';
    } elseif ($f['category_id'] !== '' && (!ctype_digit($f['category_id']) || (int) $f['category_id'] <= 0)) {
        $error = 'Invalid category.';
    } elseif ($f['status'] !== '' && !in_array($f['status'], REPORT_ALL_STATUSES, true)) {
        $error = 'Invalid order status.';
    }

    if (!array_key_exists($f['sort'], REPORT_SORTS)) {
        $f['sort'] = 'revenue';
    }

    return [$error === null ? $f : $defaults, $error];
}

/** Builds the WHERE part and its bound values from validated filters. */
function report_where(array $f): array
{
    $sql    = 'o.created_at >= ? AND o.created_at < ?';
    $params = [$f['from'] . ' 00:00:00', date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00'];

    if ($f['category_id'] !== '') {
        $sql     .= ' AND p.category_id = ?';
        $params[] = (int) $f['category_id'];
    }
    if ($f['status'] !== '') {
        $sql     .= ' AND o.order_status = ?';
        $params[] = $f['status'];
    } else {
        $sql   .= ' AND o.order_status IN (?, ?, ?)';
        $params = array_merge($params, REPORT_PAID_STATUSES);
    }
    return [$sql, $params];
}

const REPORT_JOINS = 'FROM orders o
    JOIN order_items oi ON oi.order_id = o.order_id
    JOIN products p     ON p.product_id = oi.product_id
    JOIN categories c   ON c.category_id = p.category_id';

function report_run(PDO $pdo, string $sql, array $params): array
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function report_summary(PDO $pdo, array $f): array
{
    [$w, $p] = report_where($f);
    $row = report_run($pdo, "SELECT COALESCE(SUM(oi.line_total), 0) AS sales,
                                    COUNT(DISTINCT o.order_id)      AS orders,
                                    COALESCE(SUM(oi.quantity), 0)   AS units
                             " . REPORT_JOINS . " WHERE $w", $p)[0];
    $row['sales']  = (float) $row['sales'];
    $row['orders'] = (int) $row['orders'];
    $row['units']  = (int) $row['units'];
    // calculated value: average order value
    $row['avg_order'] = $row['orders'] > 0 ? $row['sales'] / $row['orders'] : 0.0;
    return $row;
}

function report_by_category(PDO $pdo, array $f): array
{
    [$w, $p] = report_where($f);
    return report_run($pdo, "SELECT c.category_name,
                                    COUNT(DISTINCT o.order_id) AS orders,
                                    SUM(oi.quantity)           AS units,
                                    SUM(oi.line_total)         AS revenue
                             " . REPORT_JOINS . " WHERE $w
                             GROUP BY c.category_id, c.category_name
                             ORDER BY revenue DESC", $p);
}

function report_by_month(PDO $pdo, array $f): array
{
    [$w, $p] = report_where($f);
    return report_run($pdo, "SELECT DATE_FORMAT(o.created_at, '%Y-%m') AS month,
                                    COUNT(DISTINCT o.order_id)         AS orders,
                                    SUM(oi.quantity)                   AS units,
                                    SUM(oi.line_total)                 AS revenue
                             " . REPORT_JOINS . " WHERE $w
                             GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
                             ORDER BY month ASC", $p);
}

function report_product_count(PDO $pdo, array $f): int
{
    [$w, $p] = report_where($f);
    return (int) report_run($pdo, "SELECT COUNT(DISTINCT p.product_id) AS n " . REPORT_JOINS . " WHERE $w", $p)[0]['n'];
}

/** $limit = 0 means "no paging" (used by the CSV export). */
function report_products(PDO $pdo, array $f, int $limit = 0, int $offset = 0): array
{
    [$w, $p] = report_where($f);
    $order = REPORT_SORTS[$f['sort']];
    // LIMIT/OFFSET are plain integers cast here, so they are safe to write into the SQL.
    $page = $limit > 0 ? ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, (int) $offset) : '';
    return report_run($pdo, "SELECT p.product_id, p.product_name, c.category_name,
                                    SUM(oi.quantity)   AS units,
                                    SUM(oi.line_total) AS revenue
                             " . REPORT_JOINS . " WHERE $w
                             GROUP BY p.product_id, p.product_name, c.category_name
                             ORDER BY $order, p.product_name ASC" . $page, $p);
}
