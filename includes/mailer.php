<?php
// Automatic order receipt (Mailtrap Sandbox).
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/send_receipt.php';

/** Retry only connection/TLS/authentication, before transmitting any message. */
function connectReceiptSmtp(PHPMailer $mail, string $orderNumber): bool
{
    for ($attempt = 1; $attempt <= 2; $attempt++) {
        try {
            if ($mail->smtpConnect()) {
                return true;
            }
            error_log("Receipt SMTP connection attempt {$attempt} failed for {$orderNumber}.");
        } catch (Throwable $e) {
            error_log("Receipt SMTP connection attempt {$attempt} failed for {$orderNumber}: " . $e->getMessage());
        }

        // A fresh SMTP object avoids reusing a partial TLS/authentication state.
        $mail->getSMTPInstance()->close();
        if ($attempt < 2) {
            $smtp = new SMTP();
            $smtp->Timelimit = $mail->Timeout;
            $mail->setSMTPInstance($smtp);
            sleep(1);
        }
    }
    return false;
}

function sendOrderReceipt(array $order, array $orderItems, array $config): bool
{
    $mail = new PHPMailer(true);
    $orderNumber = (string) ($order['order_number'] ?? 'unknown');
    try {
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = (int) $config['port'];
        $mail->SMTPAuth = true;
        $mail->AuthType = 'LOGIN';
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        // Port 465 uses implicit TLS. Ports 587 and 2525 use STARTTLS.
        $mail->SMTPSecure = $mail->Port === 465
            ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        // Keep TLS certificate and host verification enabled (OpenSSL defaults).
        $mail->Timeout = 20;
        $mail->getSMTPInstance()->Timelimit = 20;
        $mail->SMTPDebug = 0;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($order['email'], $order['recipient_name']);
        $mail->isHTML(false);
        $mail->Subject = 'MupokBeli Order Confirmation - ' . $orderNumber;
        $mail->Body = generateReceiptEmail($order, $orderItems);

        if (!connectReceiptSmtp($mail, $orderNumber)) {
            return false;
        }

        // Never automatically retry send(): a lost final SMTP response can mean
        // that the message was accepted even when the client reports failure.
        return $mail->send();
    } catch (Throwable $e) {
        error_log('Order receipt email sending failed for ' . $orderNumber . ': ' . $e->getMessage());
        return false;
    } finally {
        $mail->getSMTPInstance()->close();
    }
}
