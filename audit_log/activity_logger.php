<?php
/**
 * MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
 * File: activity_logger.php
 * Module Owner: Member 2 (Marcella Markus - 104863) - Database & Activity Log
 *
 * Purpose:
 *   1. Provides `attachAuditSessionContext()` so MySQL AFTER UPDATE triggers
 *      automatically know WHICH admin is logged in and their IP address.
 *   2. Provides `logAdminAction()` so Member 7 (Admin Panel) can explicitly
 *      record price, stock, or order-status changes with custom remarks.
 *   3. Provides `getAuditLogSummary()` and `queryAuditLogs()` demonstrating
 *      JOIN, COUNT(), GROUP BY, filtering, sorting, and pagination.
 */

declare(strict_types=1);

/**
 * Attaches the logged-in Admin ID and IP to the current MySQL connection
 * so database triggers (`02_audit_triggers.sql`) capture them automatically.
 */
function attachAuditSessionContext(PDO $pdo, ?int $adminId, ?string $remarks = null): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    $stmt = $pdo->prepare(
        'SET @current_admin_id = :admin_id,
             @current_admin_ip = :ip,
             @current_audit_remarks = :remarks'
    );
    $stmt->execute([
        ':admin_id' => $adminId,
        ':ip'       => substr($ip, 0, 45),
        ':remarks'  => $remarks !== null ? substr(trim($remarks), 0, 255) : null,
    ]);
}

/**
 * Explicitly inserts a record into `audit_logs` via PHP prepared statement.
 * Call this when Member 7 wants full control over remarks, OR rely on DB triggers.
 */
function logAdminAction(
    PDO $pdo,
    int $adminId,
    string $actionType,
    string $entityType,
    int $entityId,
    string $targetLabel,
    string $fieldChanged,
    ?string $oldValue,
    string $newValue,
    ?string $remarks = null
): bool {
    $allowedActions = [
        'PRICE_CHANGE',
        'STOCK_CHANGE',
        'ORDER_STATUS_CHANGE',
        'PRODUCT_CREATE',
        'PRODUCT_AVAILABILITY',
    ];
    $allowedEntities = ['product', 'order'];

    if (!in_array($actionType, $allowedActions, true)) {
        throw new InvalidArgumentException('Invalid audit action_type provided.');
    }
    if (!in_array($entityType, $allowedEntities, true)) {
        throw new InvalidArgumentException('Invalid audit entity_type provided.');
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    $sql = 'INSERT INTO audit_logs (
                admin_id, action_type, entity_type, entity_id,
                target_label, field_changed, old_value, new_value,
                source_channel, ip_address, remarks
            ) VALUES (
                :admin_id, :action_type, :entity_type, :entity_id,
                :target_label, :field_changed, :old_value, :new_value,
                :source_channel, :ip_address, :remarks
            )';

    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':admin_id'       => $adminId,
        ':action_type'    => $actionType,
        ':entity_type'    => $entityType,
        ':entity_id'      => $entityId,
        ':target_label'   => substr(trim($targetLabel), 0, 120),
        ':field_changed'  => substr(trim($fieldChanged), 0, 50),
        ':old_value'      => $oldValue !== null ? substr((string) $oldValue, 0, 255) : null,
        ':new_value'      => substr((string) $newValue, 0, 255),
        ':source_channel' => 'PHP_APP',
        ':ip_address'     => substr($ip, 0, 45),
        ':remarks'        => $remarks !== null ? substr(trim($remarks), 0, 255) : null,
    ]);
}

/**
 * Returns live summary counts grouped by `action_type` (Section 3: COUNT + GROUP BY).
 */
function getAuditLogSummary(PDO $pdo): array
{
    $sql = 'SELECT action_type, COUNT(*) AS total_count
            FROM audit_logs
            GROUP BY action_type';

    $rows = $pdo->query($sql)->fetchAll();

    $summary = [
        'TOTAL'                => 0,
        'PRICE_CHANGE'         => 0,
        'STOCK_CHANGE'         => 0,
        'ORDER_STATUS_CHANGE'  => 0,
        'PRODUCT_CREATE'       => 0,
        'PRODUCT_AVAILABILITY' => 0,
    ];

    foreach ($rows as $row) {
        $type = $row['action_type'];
        $cnt  = (int) $row['total_count'];
        if (isset($summary[$type])) {
            $summary[$type] = $cnt;
        }
        $summary['TOTAL'] += $cnt;
    }

    return $summary;
}

/**
 * Queries `audit_logs` JOINed with `users` with dynamic filtering, sorting & pagination.
 */
function queryAuditLogs(PDO $pdo, array $filters = []): array
{
    $where  = ['1 = 1'];
    $params = [];

    // Filter 1: Action Type
    if (!empty($filters['action_type']) && $filters['action_type'] !== 'ALL') {
        $where[]                = 'a.action_type = :action_type';
        $params[':action_type'] = $filters['action_type'];
    }

    // Filter 2: Entity Type (product / order)
    if (!empty($filters['entity_type']) && $filters['entity_type'] !== 'ALL') {
        $where[]                = 'a.entity_type = :entity_type';
        $params[':entity_type'] = $filters['entity_type'];
    }

    // Filter 3: Date Range (From / To)
    if (!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
        $where[]              = 'DATE(a.created_at) >= :date_from';
        $params[':date_from'] = $filters['date_from'];
    }
    if (!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
        $where[]            = 'DATE(a.created_at) <= :date_to';
        $params[':date_to'] = $filters['date_to'];
    }

    // Filter 4: Keyword Search (craft name, order number, or admin name)
    if (!empty($filters['keyword'])) {
        $kw                  = '%' . trim($filters['keyword']) . '%';
        $where[]             = '(a.target_label LIKE :kw1 OR u.full_name LIKE :kw2 OR a.remarks LIKE :kw3)';
        $params[':kw1']      = $kw;
        $params[':kw2']      = $kw;
        $params[':kw3']      = $kw;
    }

    $whereSql = implode(' AND ', $where);

    // Safe Sort Direction (whitelist prevents SQL injection in ORDER BY)
    $sortDir = (isset($filters['sort']) && strtoupper($filters['sort']) === 'ASC') ? 'ASC' : 'DESC';

    // Pagination math
    $perPage = max(1, min(50, (int) ($filters['per_page'] ?? 10)));
    $page    = max(1, (int) ($filters['page'] ?? 1));
    $offset  = ($page - 1) * $perPage;

    // 1. Count total matching rows for pagination buttons
    $countSql = "SELECT COUNT(*)
                 FROM audit_logs a
                 LEFT JOIN users u ON a.admin_id = u.user_id
                 WHERE {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRows  = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalRows / $perPage));

    // 2. Fetch paginated records with LEFT JOIN to get Admin Name & Email
    $dataSql = "SELECT
                    a.log_id,
                    a.action_type,
                    a.entity_type,
                    a.entity_id,
                    a.target_label,
                    a.field_changed,
                    a.old_value,
                    a.new_value,
                    a.source_channel,
                    a.ip_address,
                    a.remarks,
                    a.created_at,
                    COALESCE(u.full_name, 'System / DB Trigger') AS admin_name,
                    COALESCE(u.email, '-') AS admin_email
                FROM audit_logs a
                LEFT JOIN users u ON a.admin_id = u.user_id
                WHERE {$whereSql}
                ORDER BY a.created_at {$sortDir}, a.log_id {$sortDir}
                LIMIT :limit OFFSET :offset";

    $dataStmt = $pdo->prepare($dataSql);
    foreach ($params as $key => $val) {
        $dataStmt->bindValue($key, $val);
    }
    $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $dataStmt->execute();

    return [
        'logs'        => $dataStmt->fetchAll(),
        'page'        => $page,
        'per_page'    => $perPage,
        'total_rows'  => $totalRows,
        'total_pages' => $totalPages,
    ];
}
