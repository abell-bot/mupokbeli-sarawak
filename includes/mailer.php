<?php
// Automatic order receipt (Mailtrap Sandbox).

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/send_receipt.php';

/**
 * Retry SMTP connection, TLS and authentication
 * before transmitting the email.
 */
function connectReceiptSmtp(PHPMailer $mail, string $orderNumber): bool
{
    for ($attempt = 1; $attempt <= 2; $attempt++) {
        try {
            if ($mail->smtpConnect()) {
                return true;
            }

            error_log(
                "Receipt SMTP connection attempt {$attempt} failed for {$orderNumber}."
            );

        } catch (Throwable $e) {
            error_log(
                "Receipt SMTP connection attempt {$attempt} failed for {$orderNumber}."
            );
        }

        // Close any incomplete SMTP connection.
        $mail->getSMTPInstance()->close();

        // Create a fresh SMTP connection before retrying.
        if ($attempt < 2) {
            $smtp = new SMTP();
            $smtp->Timelimit = $mail->Timeout;

            $mail->setSMTPInstance($smtp);

            sleep(1);
        }
    }

    return false;
}

/**
 * Generate and send an order confirmation email.
 */
function sendOrderReceipt(
    array $order,
    array $orderItems,
    array $config
): bool {
    $mail = new PHPMailer(true);

    $orderNumber = (string) (
        $order['order_number'] ?? 'unknown'
    );

    try {
        // SMTP server configuration.
        $mail->isSMTP();

        $mail->Host = $config['host'];
        $mail->Port = (int) $config['port'];

        // SMTP authentication.
        $mail->SMTPAuth = true;
        $mail->AuthType = 'LOGIN';

        $mail->Username = $config['username'];
        $mail->Password = $config['password'];

        // Port 465 uses implicit TLS.
        // Ports 587 and 2525 use STARTTLS.
        $mail->SMTPSecure = $mail->Port === 465
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;

        // Allow additional time for SMTP communication.
        $mail->Timeout = 60;
        $mail->getSMTPInstance()->Timelimit = 60;

        // Disable public SMTP debugging.
        $mail->SMTPDebug = 0;
        $mail->CharSet = 'UTF-8';

        // Sender information.
        $mail->setFrom(
            $config['from_email'],
            $config['from_name']
        );

        // Customer recipient information.
        $mail->addAddress(
            $order['email'],
            $order['recipient_name']
        );

        // Generate plain-text order receipt.
        $mail->isHTML(false);

        $mail->Subject =
            'MupokBeli Order Confirmation - ' . $orderNumber;

        $mail->Body = generateReceiptEmail(
            $order,
            $orderItems
        );

        // Establish SMTP connection before sending.
        if (!connectReceiptSmtp($mail, $orderNumber)) {
            return false;
        }

        // Send the email once.
        // Do not automatically retry message transmission
        // because it could generate duplicate receipts.
        return $mail->send();

    } catch (Throwable $e) {

        // Obtain detailed SMTP error information.
        $smtpError = $mail->getSMTPInstance()->getError();

        $diagnostic = [
            'stage' => $smtpError['error'] ?? '',
            'smtp_code' => $smtpError['smtp_code'] ?? '',
            'enhanced_code' => $smtpError['smtp_code_ex'] ?? '',
            'detail' => $smtpError['detail'] ?? '',
            'exception' => $e->getMessage(),
        ];

        // Remove private credentials and email addresses
        // before writing diagnostic information.
        foreach ($diagnostic as &$value) {
            $value = (string) $value;

            foreach ([
                $config['username'] ?? '',
                $config['password'] ?? '',
                $config['from_email'] ?? '',
                $order['email'] ?? ''
            ] as $secret) {

                if ((string) $secret !== '') {
                    $value = str_replace(
                        (string) $secret,
                        '[redacted]',
                        $value
                    );
                }
            }

            $value = substr($value, 0, 500);
        }

        unset($value);

        // Record the SMTP error in the PHP error log.
        error_log(
            'Receipt SMTP diagnostic for '
            . $orderNumber . ': '
            . json_encode(
                $diagnostic,
                JSON_INVALID_UTF8_SUBSTITUTE
            )
        );

        return false;

    } finally {

        // Always close the SMTP connection.
        $mail->getSMTPInstance()->close();
    }
}
