<?php
// Local CLI only. Check Mailtrap before explicitly resending any receipt.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc !== 4 || $argv[3] !== '--send' || !preg_match('/^[0-9]+$/D', $argv[1]) || !preg_match('/^[0-9]+$/D', $argv[2]) || (int)$argv[1] < 1 || (int)$argv[2] < 1) {
    fwrite(STDERR, "Usage: php tools/resend_receipt.php ORDER_ID USER_ID --send\nCheck Mailtrap first: this may send a duplicate receipt.\n");
    exit(1);
}
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/order_email.php';
try {
    $result = sendCommittedOrderReceipt($pdo, (int)$argv[1], (int)$argv[2]);
    echo $result['sent'] ? "Receipt accepted by SMTP. Verify Mailtrap inbox.\n" : "Email sending failed. Check PHP error log.\n";
    exit($result['sent'] ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'Receipt resend failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
