<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// Module Owner: Member 8 - Admin Sales Dashboard
// Purpose: Dashboard page. Data is loaded by assets/js/dashboard.js via fetch().
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';

// Only admins may open this page.
require_admin();

// Categories for the filter dropdown.
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$statuses   = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
$defaultTo   = date('Y-m-d');
$defaultFrom = date('Y-m-d', strtotime('-90 days'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Dashboard | Mupok Beli</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="icon" type="image/png" href="../assets/images/logo/favicon.png">
</head>
<body>
    <h1>Sales Dashboard</h1>

    <?php include __DIR__ . '/../includes/admin_nav.php'; ?>

    <form id="filterForm" class="filter-bar" novalidate>
        <div>
            <label for="from">From</label>
            <input type="date" id="from" name="from" value="<?= htmlspecialchars($defaultFrom, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div>
            <label for="to">To</label>
            <input type="date" id="to" name="to" value="<?= htmlspecialchars($defaultTo, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div>
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id">
                <option value="">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['category_id'] ?>"><?= htmlspecialchars($c['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="status">Order status</label>
            <select id="status" name="status">
                <option value="">Paid orders (Confirmed, Processing, Completed)</option>
                <?php foreach ($statuses as $s): ?>
                    <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit">Apply</button>
            <button type="button" id="resetBtn" class="btn-secondary">Reset</button>
        </div>
    </form>

    <p id="dashStatus" class="dash-status" role="status" aria-live="polite">Loading...</p>

    <section class="cards" aria-label="Key figures">
        <div class="card"><span class="card-label">Total sales</span><strong id="kpiSales">-</strong></div>
        <div class="card"><span class="card-label">Transactions</span><strong id="kpiOrders">-</strong></div>
        <div class="card"><span class="card-label">Members</span><strong id="kpiMembers">-</strong></div>
        <div class="card"><span class="card-label">Products</span><strong id="kpiProducts">-</strong></div>
        <div class="card card-warn"><span class="card-label">Low-stock products</span><strong id="kpiLow">-</strong></div>
    </section>

    <section class="chart-grid" aria-label="Charts">
        <figure class="chart-box chart-wide">
            <figcaption>Sales over time (RM)</figcaption>
            <div class="chart-canvas"><canvas id="chartTime" role="img" aria-label="Line chart of sales over time"></canvas></div>
        </figure>
        <figure class="chart-box">
            <figcaption>Sales by category (RM)</figcaption>
            <div class="chart-canvas"><canvas id="chartCategory" role="img" aria-label="Bar chart of sales by category"></canvas></div>
        </figure>
        <figure class="chart-box">
            <figcaption>Orders by status</figcaption>
            <div class="chart-canvas"><canvas id="chartStatus" role="img" aria-label="Doughnut chart of orders by status"></canvas></div>
        </figure>
    </section>

    <section>
        <h2>Low-stock alerts <small id="lowLimit"></small></h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Product</th><th>Category</th><th>Stock left</th></tr></thead>
                <tbody id="lowStockBody"><tr><td colspan="3">Loading...</td></tr></tbody>
            </table>
        </div>
    </section>

    <!-- Chart.js 4.4.1 (MIT) - declare in the Third-Party Usage Report -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>
