<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// Module Owner: Member 8 - Shared admin menu
// ONE menu for every admin page (dashboard, reports, products, orders...).
// Works from /admin pages and from /audit_log. "View Site" goes to the store.
// ============================================================================
$adminInFolder = basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin';
$adminPrefix   = $adminInFolder ? '' : '../admin/';
$adminCurrent  = basename($_SERVER['SCRIPT_NAME'] ?? '');

$adminLinks = [
    [$adminPrefix . 'dashboard.php',    'Dashboard'],
    [$adminPrefix . 'reports.php',      'Reports'],
    [$adminPrefix . 'products.php',     'Products'],
    [$adminPrefix . 'orders.php',       'Orders'],
    [$adminPrefix . 'categories.php',   'Categories'],
    [$adminPrefix . 'members.php',      'Members'],
    [$adminPrefix . 'transactions.php', 'Transactions'],
    [$adminInFolder ? '../audit_log/admin_activity_log.php' : 'admin_activity_log.php', 'Activity Log'],
];
?>
<nav class="admin-nav" aria-label="Admin menu">
<?php foreach ($adminLinks as [$href, $label]): ?>
    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"<?= basename($href) === $adminCurrent ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
<?php endforeach; ?>
    <a class="nav-site" href="../index.php">View Site &rarr;</a>
        <a class="nav-logout" href="../logout.php">Logout</a>
</nav>
