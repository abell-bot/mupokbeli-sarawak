
<?php
//Reusable Email Sending Function

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/send_receipt.php';

function sendOrderReceipt(
    array $order,
    array $orderItems,
    array $config
): bool {

    $mail = new PHPMailer(true);

    try {

        // SMTP configuration
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = $config['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];

        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_STARTTLS;

        $mail->CharSet = 'UTF-8';

        // Sender
        $mail->setFrom(
            $config['from_email'],
            $config['from_name']
        );

        // Customer email
        $mail->addAddress(
            $order['email'],
            $order['recipient_name']
        );

        // Email subject
        $mail->Subject =
            'MupokBeli Order Confirmation - '
            . $order['order_number'];

        // Generate email receipt
        $mail->isHTML(false);

        $mail->Body = generateReceiptEmail(
            $order,
            $orderItems
        );

        // Send email
        $mail->send();

        return true;

    } catch (\Exception $e) {

        error_log(
            'Order receipt email sending failed: '
            . $mail->ErrorInfo
        );

        return false;
    }
}
