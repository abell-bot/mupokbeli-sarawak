<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// Module Owner: Member 8 - Admin Sales Report
// Purpose: Printable/exportable sales report with filters, JOIN + GROUP BY
// summaries, calculated values (average order, % share), sorting and pagination.
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sales_report.php';

require_admin();

[$f, $filterError] = report_filters($_GET);

$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();

$summary    = report_summary($pdo, $f);
$byCategory = report_by_category($pdo, $f);
$byMonth    = report_by_month($pdo, $f);

$totalProducts = report_product_count($pdo, $f);
$totalPages    = max(1, (int) ceil($totalProducts / REPORT_PER_PAGE));
$page          = min($f['page'], $totalPages);
$offset        = ($page - 1) * REPORT_PER_PAGE;
$products      = report_products($pdo, $f, REPORT_PER_PAGE, $offset);

// Query strings for the links (filters only, without the page number).
$filterQuery = http_build_query([
    'from' => $f['from'], 'to' => $f['to'], 'category_id' => $f['category_id'],
    'status' => $f['status'], 'sort' => $f['sort'],
]);

function money($n): string
{
    return 'RM ' . number_format((float) $n, 2);
}
function share($part, $whole): string
{
    return $whole > 0 ? number_format($part / $whole * 100, 1) . '%' : '0.0%';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Sales Report | Mupok Beli</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="icon" type="image/png" href="../assets/images/logo/favicon.png">
</head>
<body>
    <h1>Sales Report</h1>

    <?php include __DIR__ . '/../includes/admin_nav.php'; ?>

    <?php if ($filterError !== null): ?>
        <p class="alert-error" role="alert"><?= e($filterError) ?> Showing the default range instead.</p>
    <?php endif; ?>

    <form method="get" action="reports.php" class="filter-bar">
        <div>
            <label for="from">From</label>
            <input type="date" id="from" name="from" value="<?= e($f['from']) ?>">
        </div>
        <div>
            <label for="to">To</label>
            <input type="date" id="to" name="to" value="<?= e($f['to']) ?>">
        </div>
        <div>
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id">
                <option value="">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['category_id'] ?>" <?= (string) $c['category_id'] === $f['category_id'] ? 'selected' : '' ?>>
                        <?= e($c['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="status">Order status</label>
            <select id="status" name="status">
                <option value="">Paid orders (Confirmed, Processing, Completed)</option>
                <?php foreach (REPORT_ALL_STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $s === $f['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="sort">Sort products by</label>
            <select id="sort" name="sort">
                <option value="revenue" <?= $f['sort'] === 'revenue' ? 'selected' : '' ?>>Revenue (high to low)</option>
                <option value="units"   <?= $f['sort'] === 'units'   ? 'selected' : '' ?>>Units sold (high to low)</option>
                <option value="name"    <?= $f['sort'] === 'name'    ? 'selected' : '' ?>>Product name (A to Z)</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit">Apply</button>
            <a class="btn-link" href="reports.php">Reset</a>
        </div>
    </form>

    <p class="report-actions">
        <a class="btn-link" href="report_export.php?<?= e($filterQuery) ?>">Download CSV</a>
        <span class="muted">Report period: <?= e($f['from']) ?> to <?= e($f['to']) ?></span>
    </p>

    <section class="cards" aria-label="Report totals">
        <div class="card"><span class="card-label">Total sales</span><strong><?= e(money($summary['sales'])) ?></strong></div>
        <div class="card"><span class="card-label">Orders</span><strong><?= (int) $summary['orders'] ?></strong></div>
        <div class="card"><span class="card-label">Units sold</span><strong><?= (int) $summary['units'] ?></strong></div>
        <div class="card"><span class="card-label">Average order value</span><strong><?= e(money($summary['avg_order'])) ?></strong></div>
    </section>

    <h2>Sales by category</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Category</th><th class="num">Orders</th><th class="num">Units sold</th><th class="num">Revenue</th><th class="num">Share of sales</th></tr></thead>
            <tbody>
            <?php if (!$byCategory): ?>
                <tr><td colspan="5">No sales match these filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($byCategory as $r): ?>
                <tr>
                    <td><?= e($r['category_name']) ?></td>
                    <td class="num"><?= (int) $r['orders'] ?></td>
                    <td class="num"><?= (int) $r['units'] ?></td>
                    <td class="num"><?= e(money($r['revenue'])) ?></td>
                    <td class="num"><?= e(share($r['revenue'], $summary['sales'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2>Sales by month</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Month</th><th class="num">Orders</th><th class="num">Units sold</th><th class="num">Revenue</th></tr></thead>
            <tbody>
            <?php if (!$byMonth): ?>
                <tr><td colspan="4">No sales match these filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($byMonth as $r): ?>
                <tr>
                    <td><?= e($r['month']) ?></td>
                    <td class="num"><?= (int) $r['orders'] ?></td>
                    <td class="num"><?= (int) $r['units'] ?></td>
                    <td class="num"><?= e(money($r['revenue'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2>Product sales <small>(<?= (int) $totalProducts ?> products)</small></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th class="num">#</th><th>Product</th><th>Category</th><th class="num">Units sold</th><th class="num">Revenue</th><th class="num">Share of sales</th></tr></thead>
            <tbody>
            <?php if (!$products): ?>
                <tr><td colspan="6">No sales match these filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $i => $r): ?>
                <tr>
                    <td class="num"><?= $offset + $i + 1 ?></td>
                    <td><?= e($r['product_name']) ?></td>
                    <td><?= e($r['category_name']) ?></td>
                    <td class="num"><?= (int) $r['units'] ?></td>
                    <td class="num"><?= e(money($r['revenue'])) ?></td>
                    <td class="num"><?= e(share($r['revenue'], $summary['sales'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pager" aria-label="Report pages">
            <?php if ($page > 1): ?>
                <a href="reports.php?<?= e($filterQuery) ?>&amp;page=<?= $page - 1 ?>">&larr; Previous</a>
            <?php endif; ?>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="reports.php?<?= e($filterQuery) ?>&amp;page=<?= $page + 1 ?>">Next &rarr;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</body>
</html>
