<?php
/**
 * MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
 * File: admin_activity_log.php
 * Module Owner: Member 2 (Marcella Markus - 104863) - Database & Activity Log
 *
 * Purpose:
 *   Displays the Admin System Audit Log (`audit_logs` JOIN `users`), showing
 *   live counts (Price Changes, Stock Adjustments, Order Status Updates) and
 *   interactive Fetch/AJAX filters without full page reloads.
 */

declare(strict_types=1);

session_start();

// Strict server-side authorization check (Section 5)
if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php?error=unauthorized');
    exit;
}

require_once __DIR__ . '/db_connect_sample.php';
require_once __DIR__ . '/activity_logger.php';

$pdo     = getMupokBeliPDO();
$summary = getAuditLogSummary($pdo);
$initial = queryAuditLogs($pdo, ['page' => 1, 'per_page' => 8]);

function e(?string $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Activity &amp; Audit Log | MupokBeli Sarawak Traditional Crafts</title>
    <style>
        :root {
            --mb-navy: #1E223F;
            --mb-terracotta: #B8533E;
            --mb-gold: #D49B4B;
            --mb-forest: #3A5F49;
            --mb-cream: #FAF6EE;
            --mb-surface: #FFFFFF;
            --mb-border: #E5DEC9;
            --mb-text: #222638;
            --mb-muted: #5F6478;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: var(--mb-cream);
            color: var(--mb-text);
            line-height: 1.5;
        }
        .topbar {
            background-color: var(--mb-navy);
            color: #FFF;
            padding: 1rem 1.5rem;
            border-bottom: 4px solid var(--mb-gold);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }
        .brand-title { font-size: 1.25rem; font-weight: 700; letter-spacing: 0.5px; }
        .brand-sub { font-size: 0.8rem; color: var(--mb-gold); display: block; }
        .container { max-width: 1200px; margin: 1.75rem auto; padding: 0 1rem; }

        /* Summary Stat Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .stat-card {
            background: var(--mb-surface);
            border: 1px solid var(--mb-border);
            border-left: 5px solid var(--mb-navy);
            border-radius: 8px;
            padding: 1rem 1.25rem;
            box-shadow: 0 2px 6px rgba(30, 34, 63, 0.05);
        }
        .stat-card.price { border-left-color: var(--mb-terracotta); }
        .stat-card.stock { border-left-color: var(--mb-gold); }
        .stat-card.order { border-left-color: var(--mb-forest); }
        .stat-label { font-size: 0.82rem; text-transform: uppercase; color: var(--mb-muted); font-weight: 600; }
        .stat-value { font-size: 1.8rem; font-weight: 700; color: var(--mb-navy); margin-top: 0.25rem; }

        /* Filter Panel */
        .filter-panel {
            background: var(--mb-surface);
            border: 1px solid var(--mb-border);
            border-radius: 8px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 0.85rem;
            align-items: end;
        }
        .form-group label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--mb-navy);
            margin-bottom: 0.35rem;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 0.55rem 0.7rem;
            border: 1px solid #C8C0AA;
            border-radius: 6px;
            font-size: 0.9rem;
            background: #FFF;
        }
        .btn-row { display: flex; gap: 0.5rem; }
        .btn {
            padding: 0.58rem 1rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .btn-primary { background: var(--mb-navy); color: #FFF; }
        .btn-primary:hover { background: #2c325c; }
        .btn-outline { background: transparent; border: 1px solid var(--mb-navy); color: var(--mb-navy); }

        /* Feedback Alert Banner */
        .alert-error {
            display: none;
            background: #FDECEA;
            color: #922B21;
            border: 1px solid #F5C6CB;
            padding: 0.8rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        /* Responsive Audit Table */
        .table-card {
            background: var(--mb-surface);
            border: 1px solid var(--mb-border);
            border-radius: 8px;
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; min-width: 820px; }
        th {
            background: var(--mb-navy);
            color: #FFF;
            text-align: left;
            padding: 0.8rem 1rem;
            font-size: 0.85rem;
            letter-spacing: 0.3px;
        }
        td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid var(--mb-border);
            font-size: 0.9rem;
            vertical-align: top;
        }
        tr:hover td { background-color: #FCF9F2; }

        .badge {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .badge-PRICE_CHANGE { background: #FCE8E4; color: var(--mb-terracotta); }
        .badge-STOCK_CHANGE { background: #FEF5E4; color: #9C6818; }
        .badge-ORDER_STATUS_CHANGE { background: #E6F2EA; color: var(--mb-forest); }
        .badge-PRODUCT_CREATE, .badge-PRODUCT_AVAILABILITY { background: #E8ECF7; color: var(--mb-navy); }

        .diff-box { font-family: Consolas, monospace; font-size: 0.85rem; }
        .old-val { color: #A63A28; text-decoration: line-through; margin-right: 0.35rem; }
        .new-val { color: var(--mb-forest); font-weight: 700; }

        .pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.9rem 1rem;
            background: #F7F2E4;
            border-top: 1px solid var(--mb-border);
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        @media (max-width: 640px) {
            .topbar { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<header class="topbar">
    <div>
        <span class="brand-title">MUPOK BELI &middot; Admin Audit &amp; Activity Log</span>
        <span class="brand-sub">Sarawak Traditional Crafts &mdash; Tamper-Evident Change History</span>
    </div>
    <div>
        <a href="../admin/dashboard.php" style="color:#FFF; text-decoration:none; font-size:0.9rem;">&larr; Back to Admin Dashboard</a>
    </div>
</header>

<main class="container">
    <!-- Live Aggregate Stat Cards (SQL COUNT + GROUP BY) -->
    <section class="stats-grid" aria-label="Audit Summary Counts">
        <div class="stat-card">
            <div class="stat-label">Total Logged Actions</div>
            <div class="stat-value" id="statTotal"><?= (int) $summary['TOTAL'] ?></div>
        </div>
        <div class="stat-card price">
            <div class="stat-label">Price Changes</div>
            <div class="stat-value" id="statPrice"><?= (int) $summary['PRICE_CHANGE'] ?></div>
        </div>
        <div class="stat-card stock">
            <div class="stat-label">Stock Adjustments</div>
            <div class="stat-value" id="statStock"><?= (int) $summary['STOCK_CHANGE'] ?></div>
        </div>
        <div class="stat-card order">
            <div class="stat-label">Order Status Updates</div>
            <div class="stat-value" id="statOrder"><?= (int) $summary['ORDER_STATUS_CHANGE'] ?></div>
        </div>
    </section>

    <div id="ajaxErrorBanner" class="alert-error" role="alert"></div>

    <!-- Interactive Filter Bar (AJAX Fetch without Reload) -->
    <form id="auditFilterForm" class="filter-panel">
        <div class="form-group">
            <label for="fAction">Action Type</label>
            <select id="fAction" name="action_type">
                <option value="ALL">All Actions</option>
                <option value="PRICE_CHANGE">Price Changes</option>
                <option value="STOCK_CHANGE">Stock Changes</option>
                <option value="ORDER_STATUS_CHANGE">Order Status Changes</option>
                <option value="PRODUCT_CREATE">New Products</option>
                <option value="PRODUCT_AVAILABILITY">Visibility Toggles</option>
            </select>
        </div>
        <div class="form-group">
            <label for="fEntity">Target Record</label>
            <select id="fEntity" name="entity_type">
                <option value="ALL">Products &amp; Orders</option>
                <option value="product">Craft Products Only</option>
                <option value="order">Customer Orders Only</option>
            </select>
        </div>
        <div class="form-group">
            <label for="fFrom">From Date</label>
            <input type="date" id="fFrom" name="date_from">
        </div>
        <div class="form-group">
            <label for="fTo">To Date</label>
            <input type="date" id="fTo" name="date_to">
        </div>
        <div class="form-group">
            <label for="fKeyword">Keyword (Craft / Order / Admin)</label>
            <input type="text" id="fKeyword" name="keyword" maxlength="80" placeholder="e.g. Pua Kumbu or MB-2026">
        </div>
        <div class="btn-row">
            <button type="submit" class="btn btn-primary">Filter</button>
            <button type="button" id="btnReset" class="btn btn-outline">Reset</button>
        </div>
    </form>

    <!-- Audit Log Data Table -->
    <section class="table-card">
        <table>
            <thead>
                <tr>
                    <th>Log #</th>
                    <th>Timestamp</th>
                    <th>Administrator</th>
                    <th>Action</th>
                    <th>Target Item / Order</th>
                    <th>Before &rarr; After</th>
                    <th>Remarks &amp; Source</th>
                </tr>
            </thead>
            <tbody id="auditTableBody">
                <?php if (empty($initial['logs'])): ?>
                    <tr><td colspan="7" style="text-align:center; padding:2rem;">No audit log entries match your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($initial['logs'] as $row): ?>
                        <tr>
                            <td>#<?= (int) $row['log_id'] ?></td>
                            <td><?= e($row['created_at']) ?></td>
                            <td>
                                <strong><?= e($row['admin_name']) ?></strong><br>
                                <small style="color:var(--mb-muted);"><?= e($row['admin_email']) ?></small>
                            </td>
                            <td><span class="badge badge-<?= e($row['action_type']) ?>"><?= e(str_replace('_', ' ', $row['action_type'])) ?></span></td>
                            <td>
                                <strong><?= e($row['target_label']) ?></strong><br>
                                <small style="color:var(--mb-muted);"><?= e(ucfirst($row['entity_type'])) ?> ID: <?= (int) $row['entity_id'] ?></small>
                            </td>
                            <td class="diff-box">
                                <?php if ($row['old_value'] !== null): ?>
                                    <span class="old-val"><?= e($row['old_value']) ?></span> &rarr;
                                <?php endif; ?>
                                <span class="new-val"><?= e($row['new_value']) ?></span>
                            </td>
                            <td>
                                <?= e($row['remarks'] ?? '-') ?><br>
                                <small style="color:var(--mb-muted);">Via <?= e($row['source_channel']) ?></small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="pagination-bar">
            <span id="pageInfoText">
                Showing page <?= (int) $initial['page'] ?> of <?= (int) $initial['total_pages'] ?>
                (<?= (int) $initial['total_rows'] ?> records)
            </span>
            <div class="btn-row">
                <button type="button" class="btn btn-outline" id="btnPrevPage" disabled>&laquo; Prev</button>
                <button type="button" class="btn btn-outline" id="btnNextPage" <?= $initial['total_pages'] <= 1 ? 'disabled' : '' ?>>Next &raquo;</button>
            </div>
        </div>
    </section>
</main>

<script>
/**
 * Student-written Fetch/AJAX controller for Admin Activity Log
 * Calls `api_activity_logs.php`, receives structured JSON, and updates DOM safely.
 */
(function () {
    let currentPage = <?= (int) $initial['page'] ?>;
    let totalPages  = <?= (int) $initial['total_pages'] ?>;

    const form       = document.getElementById('auditFilterForm');
    const tbody      = document.getElementById('auditTableBody');
    const errorBox   = document.getElementById('ajaxErrorBanner');
    const pageInfo   = document.getElementById('pageInfoText');
    const btnPrev    = document.getElementById('btnPrevPage');
    const btnNext    = document.getElementById('btnNextPage');
    const btnReset   = document.getElementById('btnReset');

    async function loadLogs(page) {
        errorBox.style.display = 'none';
        const params = new URLSearchParams(new FormData(form));
        params.set('page', String(page));
        params.set('per_page', '8');

        try {
            const response = await fetch('api_activity_logs.php?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(payload.error || 'Server returned an unexpected error.');
            }

            // Update summary counters
            document.getElementById('statTotal').textContent = payload.summary.TOTAL;
            document.getElementById('statPrice').textContent = payload.summary.PRICE_CHANGE;
            document.getElementById('statStock').textContent = payload.summary.STOCK_CHANGE;
            document.getElementById('statOrder').textContent = payload.summary.ORDER_STATUS_CHANGE;

            // Rebuild table rows safely using DOM APIs (prevents XSS!)
            tbody.innerHTML = '';
            const rows = payload.data.logs;

            if (rows.length === 0) {
                const tr = document.createElement('tr');
                const td = document.createElement('td');
                td.colSpan = 7;
                td.style.textAlign = 'center';
                td.style.padding = '2rem';
                td.textContent = 'No audit log entries match your filter.';
                tr.appendChild(td);
                tbody.appendChild(tr);
            } else {
                rows.forEach(function (row) {
                    const tr = document.createElement('tr');

                    const tdId = document.createElement('td');
                    tdId.textContent = '#' + row.log_id;

                    const tdTime = document.createElement('td');
                    tdTime.textContent = row.created_at;

                    const tdAdmin = document.createElement('td');
                    const strongAdmin = document.createElement('strong');
                    strongAdmin.textContent = row.admin_name;
                    const smallEmail = document.createElement('small');
                    smallEmail.style.color = '#5F6478';
                    smallEmail.textContent = row.admin_email;
                    tdAdmin.append(strongAdmin, document.createElement('br'), smallEmail);

                    const tdAction = document.createElement('td');
                    const badge = document.createElement('span');
                    badge.className = 'badge badge-' + row.action_type;
                    badge.textContent = row.action_type.replaceAll('_', ' ');
                    tdAction.appendChild(badge);

                    const tdTarget = document.createElement('td');
                    const strongTarget = document.createElement('strong');
                    strongTarget.textContent = row.target_label;
                    const smallEntity = document.createElement('small');
                    smallEntity.style.color = '#5F6478';
                    smallEntity.textContent = row.entity_type.toUpperCase() + ' ID: ' + row.entity_id;
                    tdTarget.append(strongTarget, document.createElement('br'), smallEntity);

                    const tdDiff = document.createElement('td');
                    tdDiff.className = 'diff-box';
                    if (row.old_value !== null && row.old_value !== '') {
                        const spanOld = document.createElement('span');
                        spanOld.className = 'old-val';
                        spanOld.textContent = row.old_value;
                        tdDiff.append(spanOld, document.createTextNode(' \u2192 '));
                    }
                    const spanNew = document.createElement('span');
                    spanNew.className = 'new-val';
                    spanNew.textContent = row.new_value;
                    tdDiff.appendChild(spanNew);

                    const tdRemarks = document.createElement('td');
                    tdRemarks.append(
                        document.createTextNode(row.remarks || '-'),
                        document.createElement('br')
                    );
                    const smallSrc = document.createElement('small');
                    smallSrc.style.color = '#5F6478';
                    smallSrc.textContent = 'Via ' + row.source_channel;
                    tdRemarks.appendChild(smallSrc);

                    tr.append(tdId, tdTime, tdAdmin, tdAction, tdTarget, tdDiff, tdRemarks);
                    tbody.appendChild(tr);
                });
            }

            currentPage = payload.data.page;
            totalPages  = payload.data.total_pages;
            pageInfo.textContent = 'Showing page ' + currentPage + ' of ' + totalPages +
                                   ' (' + payload.data.total_rows + ' records)';
            btnPrev.disabled = (currentPage <= 1);
            btnNext.disabled = (currentPage >= totalPages);
        } catch (err) {
            errorBox.textContent = 'Could not load activity logs: ' + err.message;
            errorBox.style.display = 'block';
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        loadLogs(1);
    });

    btnReset.addEventListener('click', function () {
        form.reset();
        loadLogs(1);
    });

    btnPrev.addEventListener('click', function () {
        if (currentPage > 1) loadLogs(currentPage - 1);
    });

    btnNext.addEventListener('click', function () {
        if (currentPage < totalPages) loadLogs(currentPage + 1);
    });
})();
</script>
</body>
</html>
