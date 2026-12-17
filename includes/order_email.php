<?php
// Member 6 - Load an already committed order and its private SMTP settings.
function loadReceiptSmtpConfig(): array
{
    $path = getenv('MUPOKBELI_SMTP_CONFIG')
        ?: dirname(__DIR__, 3) . '/mupokbeli-private/smtp.php';
    if (!is_readable($path)) {
        throw new RuntimeException('Private SMTP configuration is not readable.');
    }
    $config = require $path;
    if (!is_array($config)) {
        throw new RuntimeException('Invalid private SMTP configuration.');
    }
    foreach (['host', 'port', 'username', 'password', 'from_email', 'from_name'] as $field) {
        if (!isset($config[$field]) || !is_scalar($config[$field]) || trim((string) $config[$field]) === '') {
            throw new RuntimeException('Missing SMTP configuration field: ' . $field);
        }
    }
    $config['port'] = (int) $config['port'];
    if (!in_array($config['port'], [465, 587, 2525], true)) {
        throw new RuntimeException('Use a supported encrypted SMTP port: 465, 587 or 2525.');
    }
    return $config;
}

/** This function reads an order only; it never modifies stock, cart or orders. */
function sendCommittedOrderReceipt(PDO $pdo, int $orderId, int $userId): array
{
    $stmt = $pdo->prepare("SELECT o.*, u.email, s.state_name
        FROM orders o JOIN users u ON u.user_id = o.user_id
        JOIN states s ON s.state_id = o.state_id
        WHERE o.order_id = ? AND o.user_id = ?
          AND o.order_status IN ('Confirmed', 'Processing', 'Completed')
          AND o.payment_reference IS NOT NULL AND o.payment_reference <> ''");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order || !filter_var($order['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Paid order or valid recipient email not found.');
    }
    $stmt = $pdo->prepare("SELECT product_name_snapshot, unit_price, quantity, line_total
        FROM order_items WHERE order_id = ? ORDER BY order_item_id ASC");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$items) {
        throw new RuntimeException('No purchased products found.');
    }
    $config = loadReceiptSmtpConfig();
    require_once __DIR__ . '/mailer.php';
    return ['sent' => sendOrderReceipt($order, $items, $config), 'email' => $order['email']];
}
