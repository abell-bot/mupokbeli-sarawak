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

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/activity_logger.php';

// ----------------------------------------------------------------------------
// SERVER-SIDE ROLE ACCESS CONTROL (Section 5 Security Requirement)
// Hiding a link is not security: reject non-admins with HTTP 403 Forbidden!
// ----------------------------------------------------------------------------
$isLoggedAdmin = isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'admin';

if (!$isLoggedAdmin) {
    json_out([
        'success' => false,
        'error'   => 'Access denied. Administrator privileges are required to view audit logs.',
    ], 403);
}

try {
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

    json_out([
        'success' => true,
        'summary' => $summary,
        'data'    => $result,
    ], 200);
} catch (Throwable $e) {
    error_log('Audit Log API Error: ' . $e->getMessage());
    json_out([
        'success' => false,
        'error'   => 'Unable to load activity logs at this moment. Please try again.',
    ], 500);
}
