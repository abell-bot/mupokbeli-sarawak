
<?php
/* ================================================================================
 * MUPOK BELI SARAWAK TRADITIONAL CRAFTS
 * Module Owner : Member 5 (Mickellen Rengga anak James Jamit - 104966)
 * Module       : Shopping Cart and Store Rules
 * File         : store_rule.php
 * Purpose      : Server-side evaluation of stock caps, minimum order,
 *                bundle/promo discounts, and shipping fees
 * ================================================================================ */

function evaluateStoreRules(
    array $cartItems,
    array $stateInfo,
    string $promoCode = ''
): array {
    $subtotal = 0.00;
    $totalUnits = 0;
    $puaKumbuUnits = 0;
    $errors = [];
    $appliedRules = [];

    foreach ($cartItems as $item) {
        $qty   = (int)$item['quantity'];
        $price = (float)$item['price'];
        $stock = (int)$item['stock'];
        $name  = $item['product_name'];

        // Prevent checkout of unavailable products.
        if (isset($item['is_available']) && !(int)$item['is_available']) {
            $errors[] = "Product '{$name}' is no longer available.";
        }

        // RULE 1: Strict Stock & Per-Item Craft Cap
        // Products above RM200: maximum 2 units.
        // Products priced RM200 or below: maximum 5 units.
        $maxCap = ($price > 200.00) ? 2 : 5;

        if ($qty < 1 || $qty > $stock) {
            $errors[] = "Invalid quantity for '{$name}'. Available stock: {$stock}.";
        }

        if ($qty > $maxCap) {
            $label = ($price > 200.00)
                ? "high-value item (above RM 200.00)"
                : "handcrafted item";

            $errors[] = "Maximum purchase limit is {$maxCap} units per {$label} ('{$name}').";
        }

        $lineTotal = round($price * $qty, 2);
        $subtotal += $lineTotal;
        $totalUnits += $qty;

        if ($item['category_slug'] === 'pua-kumbu-textiles') {
            $puaKumbuUnits += $qty;
        }
    }

    // RULE 2: Minimum Order Subtotal (RM 25.00) required for checkout
    if ($subtotal > 0 && $subtotal < 25.00) {
        $errors[] = "Minimum order subtotal is RM 25.00 (Current: RM "
            . number_format($subtotal, 2) . ").";
    }

    // RULE 3: Pua Kumbu Heritage Bundle
    // 10% off subtotal when buying >= 3 Pua Kumbu & Textile items
    $bundleDiscount = 0.00;

    if ($puaKumbuUnits >= 3) {
        $bundleDiscount = round($subtotal * 0.10, 2);

        $appliedRules[] = "Pua Kumbu Bundle (10% off): -RM "
            . number_format($bundleDiscount, 2);
    }

    // RULE 4: Server-Side Promo Code Validation
    // SARAWAK15 = RM 15 off orders >= RM 100 after bundle
    $promoDiscount = 0.00;
    $cleanCode = strtoupper(trim($promoCode));

    if ($cleanCode !== '') {
        if (
            $cleanCode === 'SARAWAK15'
            && ($subtotal - $bundleDiscount) >= 100.00
        ) {
            $promoDiscount = 15.00;

            $appliedRules[] = "Promo Code SARAWAK15: -RM 15.00";

        } elseif ($cleanCode === 'SARAWAK15') {

            $errors[] = "Promo code SARAWAK15 requires at least RM 100.00 after bundle discounts.";

        } else {

            $errors[] = "Invalid or expired promo code.";
        }
    }

    $netSubtotal = max(
        0.00,
        round($subtotal - $bundleDiscount - $promoDiscount, 2)
    );

    // RULE 5: Database-Driven Regional Shipping
    // Free shipping >= RM 150 after discounts;
    // otherwise states.base_shipping_rm
    $shippingFee = 0.00;

    if ($totalUnits > 0) {
        if ($netSubtotal >= 150.00) {

            $shippingFee = 0.00;

            $appliedRules[] = "Free Shipping (Orders RM 150+)";

        } else {

            $shippingFee = (float)$stateInfo['base_shipping_rm'];

            $appliedRules[] = "Standard Shipping to {$stateInfo['state_name']} "
                . "({$stateInfo['shipping_zone']}): RM "
                . number_format($shippingFee, 2);
        }
    }

    // [PLACEHOLDER FOR LECTURER-ASSIGNED RULE 6 & RULE 7]

    $grandTotal = round($netSubtotal + $shippingFee, 2);

    $canCheckout = (
        $totalUnits > 0
        && $subtotal >= 25.00
        && empty($errors)
    );

    return [
        'can_checkout'    => $canCheckout,
        'subtotal'        => round($subtotal, 2),
        'bundle_discount' => $bundleDiscount,
        'promo_discount'  => $promoDiscount,
        'shipping_fee'    => $shippingFee,
        'grand_total'     => $grandTotal,
        'applied_rules'   => $appliedRules,
        'errors'          => $errors
    ];
}

