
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
        $mail->Timeout = 60;
        $mail->getSMTPInstance()->Timelimit = 60;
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
        // Capture the server response before closing the connection.
        // Do not log SMTP transcripts, message bodies or credentials.
        $smtpError = $mail->getSMTPInstance()->getError();
        $diagnostic = [
            'stage' => $smtpError['error'] ?? '',
            'smtp_code' => $smtpError['smtp_code'] ?? '',
            'enhanced_code' => $smtpError['smtp_code_ex'] ?? '',
            'detail' => $smtpError['detail'] ?? '',
            'exception' => $e->getMessage(),
        ];
        foreach ($diagnostic as &$value) {
            $value = (string) $value;
            foreach ([$config['username'] ?? '', $config['password'] ?? '',
                $config['from_email'] ?? '', $order['email'] ?? ''] as $secret) {
                if ((string) $secret !== '') {
                    $value = str_replace((string) $secret, '[redacted]', $value);
                }
            }
            $value = substr($value, 0, 500);
        }
        unset($value);
        error_log('Receipt SMTP diagnostic for ' . $orderNumber . ': '
            . json_encode($diagnostic, JSON_INVALID_UTF8_SUBSTITUTE));
        return false;
    } finally {
        $mail->getSMTPInstance()->close();
    }
}

