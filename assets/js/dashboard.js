// ============================================================================
// MUPOK BELI: Admin dashboard (Member 8)
// Flow: form -> fetch() -> api/admin_dashboard.php -> JSON -> update DOM + charts
// ============================================================================
(function () {
    'use strict';

    var API = '../api/admin_dashboard.php';
    var form = document.getElementById('filterForm');
    var statusBox = document.getElementById('dashStatus');
    var charts = {};
    var loadId = 0; // ignore out-of-date responses if the user clicks quickly

    var COLORS = ['#b4472e', '#d39b32', '#2d2f55', '#5b8a4e', '#8a5a2b', '#6b6f9c'];

    function money(n) {
        return 'RM ' + Number(n).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function setText(id, text) {
        document.getElementById(id).textContent = text;
    }

    function showStatus(message, isError) {
        statusBox.textContent = message;
        statusBox.className = 'dash-status' + (isError ? ' is-error' : '');
    }

    function buildQuery() {
        var params = new URLSearchParams(new FormData(form));
        // Drop empty values so the server uses defaults / "no filter".
        Array.from(params.keys()).forEach(function (k) {
            if (params.get(k) === '') { params.delete(k); }
        });
        return params.toString();
    }

    // Create the chart the first time, then only swap its data.
    function drawChart(key, canvasId, type, rows, label) {
        var labels = rows.map(function (r) { return r.label; });
        var values = rows.map(function (r) { return r.value; });
        var multi = (type === 'doughnut');

        if (charts[key]) { charts[key].destroy(); }
        charts[key] = new Chart(document.getElementById(canvasId), {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: values,
                    backgroundColor: multi || type === 'bar' ? COLORS : 'rgba(180,71,46,0.15)',
                    borderColor: multi ? '#ffffff' : '#b4472e',
                    borderWidth: type === 'line' ? 2 : 1,
                    fill: type === 'line',
                    tension: 0.25
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: multi, position: 'bottom' } },
                scales: multi ? {} : { y: { beginAtZero: true } }
            }
        });
    }

    function renderLowStock(rows, limit) {
        var body = document.getElementById('lowStockBody');
        body.textContent = '';
        setText('lowLimit', '(stock ' + limit + ' or less)');

        if (rows.length === 0) {
            var tr = document.createElement('tr');
            var td = document.createElement('td');
            td.colSpan = 3;
            td.textContent = 'No low-stock products.';
            tr.appendChild(td);
            body.appendChild(tr);
            return;
        }
        rows.forEach(function (r) {
            var tr = document.createElement('tr');
            [r.product_name, r.category_name, String(r.stock)].forEach(function (text) {
                var td = document.createElement('td');
                td.textContent = text; // textContent = safe from XSS
                tr.appendChild(td);
            });
            body.appendChild(tr);
        });
    }

    function render(d) {
        setText('kpiSales', money(d.kpi.total_sales));
        setText('kpiOrders', d.kpi.total_orders);
        setText('kpiMembers', d.kpi.members);
        setText('kpiProducts', d.kpi.products);
        setText('kpiLow', d.kpi.low_stock);

        drawChart('time', 'chartTime', 'line', d.over_time, 'Sales (RM)');
        drawChart('category', 'chartCategory', 'bar', d.by_category, 'Sales (RM)');
        drawChart('status', 'chartStatus', 'doughnut', d.by_status, 'Orders');
        renderLowStock(d.low_stock, d.low_stock_limit);

        if (d.kpi.total_orders === 0) {
            showStatus('No orders match these filters.', false);
        } else {
            showStatus(
                'Showing ' + d.kpi.total_orders + ' order(s), ' +
                (d.filters.from || 'all dates') + ' to ' +
                (d.filters.to || 'all dates') + '.',
                false
            );
        }
    }

    function load() {
        var myId = ++loadId;
        showStatus('Loading...', false);

        fetch(API + '?' + buildQuery(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (body) {
                    if (!res.ok) {
                        throw new Error(body.error || ('Server error (' + res.status + ').'));
                    }
                    return body;
                });
            })
            .then(function (data) {
                if (myId !== loadId) { return; }

                if (!data || !data.kpi || !Array.isArray(data.over_time) ||
                    !Array.isArray(data.by_category) ||
                    !Array.isArray(data.by_status) ||
                    !Array.isArray(data.low_stock) || !data.filters) {
                    throw new Error('Invalid dashboard data received from the server.');
                }

                render(data);
            })
            .catch(function (err) {
                if (myId !== loadId) { return; }
                var msg = (err instanceof TypeError) ? 'Network problem. Please check your connection and try again.' : err.message;
                showStatus(msg, true);
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (form.from.value && form.to.value && form.from.value > form.to.value) {
            showStatus('The start date must not be after the end date.', true);
            return;
        }
        load();
    });

    document.getElementById('resetBtn').addEventListener('click', function () {
        form.reset();
        load();
    });

    // Changing a dropdown updates the charts straight away.
    ['category_id', 'status'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', load);
    });

    load();
})();
