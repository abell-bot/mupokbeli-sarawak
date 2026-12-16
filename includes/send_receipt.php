<?php
// Email Confirmation

function generateReceiptEmail(
    array $order,
    array $orderItems
): string {

    $paymentMethods = [
        'DuitNow_QR' => 'DuitNow QR',
        'SPayGlobal' => 'SPayGlobal',
        'FPX_Online_Banking' => 'FPX Online Banking',
        'Dummy_Card' => 'Dummy Card'
    ];

    $paymentMethod =
        $paymentMethods[$order['payment_method']]
        ?? $order['payment_method'];

    $message = "MUPOKBELI SARAWAK\n";
    $message .= "Sarawak Traditional Crafts\n\n";

    $message .= "Dear " . $order['recipient_name'] . ",\n\n";

    $message .= "Thank you for shopping with MupokBeli Sarawak!\n";
    $message .= "Your simulated payment has been successful.\n\n";

    $message .= "===== ORDER INFORMATION =====\n";

    $message .= "Order Number: "
        . $order['order_number'] . "\n";

    $message .= "Order Date: "
        . $order['created_at'] . "\n";

    $message .= "Order Status: "
        . $order['order_status'] . "\n";

    $message .= "Payment Method: "
        . $paymentMethod . "\n";

    $message .= "Payment Reference: "
        . $order['payment_reference'] . "\n\n";

    $message .= "===== PURCHASED PRODUCTS =====\n";

    foreach ($orderItems as $item) {

        $message .= $item['product_name_snapshot']
            . "\n";

        $message .= "Quantity: "
            . $item['quantity'] . "\n";

        $message .= "Unit Price: RM "
            . number_format($item['unit_price'], 2)
            . "\n";

        $message .= "Subtotal: RM "
            . number_format($item['line_total'], 2)
            . "\n\n";
    }

    $message .= "===== PAYMENT SUMMARY =====\n";

    $message .= "Subtotal: RM "
        . number_format($order['subtotal_amount'], 2)
        . "\n";

    $message .= "Shipping Fee: RM "
        . number_format($order['shipping_fee'], 2)
        . "\n";

    $message .= "Discount: RM "
        . number_format($order['discount_amount'], 2)
        . "\n";

    $message .= "Total Paid: RM "
        . number_format($order['total_amount'], 2)
        . "\n\n";

    $message .= "===== DELIVERY INFORMATION =====\n";

    $message .= $order['recipient_name'] . "\n";
    $message .= $order['delivery_address'] . "\n";

    $message .= $order['postcode'] . " "
        . $order['city'] . "\n";

    $message .= $order['state_name'] . "\n\n";

    $message .= "Thank you for supporting Sarawak crafts.\n\n";

    $message .= "Regards,\n";
    $message .= "MupokBeli Sarawak Team\n\n";

    $message .= "This is a simulated transaction "
        . "for academic purposes.";

    return $message;
}
