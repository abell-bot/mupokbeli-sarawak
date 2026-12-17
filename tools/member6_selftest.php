<?php
// Offline tests: no database connection, no real email, no stock changes.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../store_rule.php';
require __DIR__ . '/../includes/mailer.php';
function checkMember6(bool $condition, string $label): void {
    if (!$condition) { throw new RuntimeException('FAIL: ' . $label); }
    echo 'PASS: ' . $label . PHP_EOL;
}
class OfflineReceiptMailer extends PHPMailer\PHPMailer\PHPMailer {
    public int $attempts = 0;
    public array $outcomes = [];
    public function smtpConnect($options = null) {
        $result = $this->outcomes[$this->attempts++] ?? false;
        if ($result === 'throw') { throw new RuntimeException('Simulated connection failure'); }
        return $result;
    }
}
$state = ['state_name'=>'Sarawak', 'shipping_zone'=>'Sarawak', 'base_shipping_rm'=>8];
$item = ['quantity'=>1, 'price'=>48, 'stock'=>32, 'product_name'=>'Coaster', 'category_slug'=>'pottery-souvenirs', 'is_available'=>1];
$r = evaluateStoreRules([$item], $state, '');
checkMember6($r['can_checkout'] && abs($r['grand_total'] - 56) < 0.001, 'RM48 + RM8 shipping');
$item['price'] = 163;
$r = evaluateStoreRules([$item], $state, 'SARAWAK15');
checkMember6($r['can_checkout'] && abs($r['grand_total'] - 156) < 0.001, 'Promo and post-discount shipping threshold');
$item['is_available'] = 0;
checkMember6(!evaluateStoreRules([$item], $state, '')['can_checkout'], 'Unavailable product blocks checkout');
$order = ['recipient_name'=>'Example Buyer', 'payment_method'=>'DuitNow_QR', 'order_number'=>'OFFLINE-1', 'created_at'=>'2026-12-17 00:00:00', 'order_status'=>'Confirmed', 'payment_reference'=>'SIM-1', 'subtotal_amount'=>29.90, 'shipping_fee'=>8, 'discount_amount'=>0, 'total_amount'=>37.90, 'delivery_address'=>'Example', 'postcode'=>'98000', 'city'=>'Miri', 'state_name'=>'Sarawak'];
$body = generateReceiptEmail($order, [['product_name_snapshot'=>'Example Keychain','quantity'=>1,'unit_price'=>29.90,'line_total'=>29.90]]);
checkMember6(str_contains($body, 'OFFLINE-1') && str_contains($body, 'Total Paid: RM 37.90') && str_contains($body, 'DuitNow QR'), 'Receipt content and total');
$mail = new OfflineReceiptMailer(true);
$mail->outcomes = [true];
checkMember6(connectReceiptSmtp($mail, 'OFFLINE-1') && $mail->attempts === 1, 'Successful initial SMTP connection');
$mail = new OfflineReceiptMailer(true);
$mail->outcomes = ['throw', true];
checkMember6(connectReceiptSmtp($mail, 'OFFLINE-2') && $mail->attempts === 2, 'One retry after connection exception');
$mail = new OfflineReceiptMailer(true);
$mail->outcomes = [false, false];
checkMember6(!connectReceiptSmtp($mail, 'OFFLINE-3') && $mail->attempts === 2, 'Connection failure stops after two attempts');
echo "Offline checks passed. Live database and Mailtrap tests are still required.\n";

