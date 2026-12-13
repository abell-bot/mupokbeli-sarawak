<?php
/**
 * MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
 * File: api_activity_logs.php
 * Module Owner: Member 2 (Marcella Markus - 104863)
 *
 * Purpose:
 *   Student-written JSON endpoint called via JavaScript `fetch()` on
 *   `admin_activity_log.php` to filter, sort, and paginate audit logs
 *   without reloading the browser page (Section 4 AJAX requirement).
 */

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

// ----------------------------------------------------------------------------
// SERVER-SIDE ROLE ACCESS CONTROL (Section 5 Security Requirement)
// Hiding a link is not security: reject non-admins with HTTP 403 Forbidden!
// (Note: During local standalone testing before Member 3's login is merged,
//  only localhost dev mode may preview if `?dev_preview=1` is disabled in prod.)
// ----------------------------------------------------------------------------
$isLoggedAdmin = isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'admin';

if (!$isLoggedAdmin) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error'   => 'Access denied. Administrator privileges are required to view audit logs.',
    ]);
    exit;
}

require_once __DIR__ . '/db_connect_sample.php';
require_once __DIR__ . '/activity_logger.php';

try {
    $pdo = getMupokBeliPDO();

    $filters = [
        'action_type' => $_GET['action_type'] ?? 'ALL',
        'entity_type' => $_GET['entity_type'] ?? 'ALL',
        'date_from'   => $_GET['date_from'] ?? '',
        'date_to'     => $_GET['date_to'] ?? '',
        'keyword'     => $_GET['keyword'] ?? '',
        'sort'        => $_GET['sort'] ?? 'DESC',
        'page'        => isset($_GET['page']) ? (int) $_GET['page'] : 1,
        'per_page'    => isset($_GET['per_page']) ? (int) $_GET['per_page'] : 8,
    ];

    $result  = queryAuditLogs($pdo, $filters);
    $summary = getAuditLogSummary($pdo);

    echo json_encode([
        'success' => true,
        'summary' => $summary,
        'data'    => $result,
    ]);
} catch (Throwable $e) {
    error_log('Audit Log API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Unable to load activity logs at this moment. Please try again.',
    ]);
}
