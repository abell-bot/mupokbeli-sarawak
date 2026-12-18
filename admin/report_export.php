<?php
// ============================================================================
// MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
// Module Owner: Member 8 - Sales report CSV download (admin only)
// Uses the same filters and queries as reports.php, without paging.
// ============================================================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sales_report.php';

require_admin();

[$f, $filterError] = report_filters($_GET);
if ($filterError !== null) {
    http_response_code(422);
    exit($filterError);
}

$summary  = report_summary($pdo, $f);
$products = report_products($pdo, $f);

// Stop spreadsheet formula injection: a cell that starts with = + - @ is read as a formula.
function csv_safe($value): string
{
    $text = (string) $value;
    return ($text !== '' && strpos("=+-@\t\r", $text[0]) !== false) ? "'" . $text : $text;
}

$filename = 'sales-report-' . $f['from'] . '-to-' . $f['to'] . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 marker so Excel shows names correctly

fputcsv($out, ['Mupok Beli Sales Report']);
fputcsv($out, ['Period', $f['from'] . ' to ' . $f['to']]);
fputcsv($out, ['Total sales (RM)', number_format($summary['sales'], 2, '.', '')]);
fputcsv($out, ['Orders', $summary['orders']]);
fputcsv($out, ['Units sold', $summary['units']]);
fputcsv($out, ['Average order value (RM)', number_format($summary['avg_order'], 2, '.', '')]);
fputcsv($out, []);
fputcsv($out, ['Rank', 'Product', 'Category', 'Units sold', 'Revenue (RM)', 'Share of sales (%)']);

foreach ($products as $i => $r) {
    $share = $summary['sales'] > 0 ? $r['revenue'] / $summary['sales'] * 100 : 0;
    fputcsv($out, [
        $i + 1,
        csv_safe($r['product_name']),
        csv_safe($r['category_name']),
        (int) $r['units'],
        number_format((float) $r['revenue'], 2, '.', ''),
        number_format($share, 1, '.', ''),
    ]);
}
fclose($out);
