<?php
/**
 * API: Create Order with Payment
 * Support: Wallet, Midtrans, Bank Transfer
 */
ob_start(); // Catch any accidental output
require_once __DIR__ . '/../../config.php';

// Clear any output from includes
$unwantedOutput = ob_get_clean();
if (!empty($unwantedOutput)) {
    error_log("Unwanted output before API: " . $unwantedOutput);
}

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    $paymentMethod = $_POST['payment_method'] ?? 'wallet';
    $shippingCost = floatval($_POST['shipping_cost'] ?? 0);
    $courierCode = $_POST['courier_code'] ?? '';
    $courierService = $_POST['courier_service'] ?? '';
    $voucherCodes = $_POST['voucher_codes'] ?? '';
    $voucherDiscount = floatval($_POST['voucher_discount'] ?? 0);
    $voucherFreeShipping = (int)($_POST['voucher_free_shipping'] ?? 0);

    // Get shipping address
    $recipientName = $_POST['recipient_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;

    if (empty($recipientName) || empty($phone) || empty($address)) {
        throw new Exception('Shipping information is required');
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Get user details
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('User not found');
    }
    
    // Get cart items with discount
    $stmt = $pdo->prepare("
        SELECT ci.*, p.name, p.price, p.discount_percent, pv.size, pv.color
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        LEFT JOIN product_variants pv ON ci.variant_id = pv.id
        WHERE ci.user_id = ?
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll();

    if (empty($cartItems)) {
        throw new Exception('Cart is empty');
    }

    // Calculate subtotal with discount applied
    $subtotal = 0;
    foreach ($cartItems as &$item) {
        $item_price = calculateDiscount($item['price'], $item['discount_percent'] ?? 0);
        $item['final_price'] = $item_price;
        $subtotal += $item_price * $item['qty'];
    }
    unset($item);

    // Validate shipping cost
    if ($shippingCost < 0) {
        $shippingCost = 0;
    }

    // Apply free shipping discount (smart auto-select already done in frontend)
    // The voucher_free_shipping contains the ACTUAL discount amount (from auto or voucher)
    $shippingDiscount = floatval($voucherFreeShipping);
    $finalShippingCost = max(0, $shippingCost - $shippingDiscount);

    // Calculate total: subtotal + shipping (after discount) - voucher discount
    $total = $subtotal + $finalShippingCost - $voucherDiscount;
    $total = max(0, $total);

    // Log for debugging
    error_log("Order Calculation: Subtotal=$subtotal, Shipping=$shippingCost, ShipDiscount=$shippingDiscount, FinalShip=$finalShippingCost, VoucherDiscount=$voucherDiscount, Total=$total");
    
    // Generate order number
    $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    
    // Create order with expiry time (1 hour)
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id, order_number, customer_name, customer_phone, customer_email, shipping_address,
            shipping_cost, voucher_discount, total_amount, shipping_courier, shipping_service,
            voucher_codes, payment_method, payment_status, status,
            expired_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', DATE_ADD(NOW(), INTERVAL 1 HOUR))
    ");
    $stmt->execute([
        $userId, $orderNumber, $recipientName, $phone, $user['email'], $address,
        $finalShippingCost, $voucherDiscount, $total, $courierCode, $courierService,
        $voucherCodes, $paymentMethod
    ]);
    $orderId = $pdo->lastInsertId();
    
    // Create order items with final price (after discount)
    $stmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, variant_id, product_name, size, color, qty, price, total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($cartItems as $item) {
        $itemTotal = $item['final_price'] * $item['qty'];
        $stmt->execute([
            $orderId,
            $item['product_id'],
            $item['variant_id'],
            $item['name'],
            $item['size'] ?? null,
            $item['color'] ?? null,
            $item['qty'],
            $item['final_price'],
            $itemTotal
        ]);
    }
    
    $response = [
        'success' => true,
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'total' => $total
    ];
    
    // Handle payment method
    if ($paymentMethod === 'wallet') {
        // Check wallet balance
        if ($user['wallet_balance'] < $total) {
            throw new Exception('Insufficient wallet balance. Please topup your wallet.');
        }
        
        // Deduct wallet
        $stmt = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?");
        $stmt->execute([$total, $userId]);
        
        // Update order status
        $stmt = $pdo->prepare("
            UPDATE orders
            SET payment_status = 'paid', paid_at = NOW(), fulfillment_status = 'waiting_print', status = 'processing'
            WHERE id = ?
        ");
        $stmt->execute([$orderId]);
        
        // Record voucher usage
        if (!empty($voucherCodes)) {
            try {
                $codes = explode(',', $voucherCodes);
                foreach ($codes as $code) {
                    $stmt = $pdo->prepare("SELECT id FROM vouchers WHERE code = ?");
                    $stmt->execute([trim($code)]);
                    $voucherId = $stmt->fetchColumn();

                    if ($voucherId) {
                        // Check if voucher_usage table exists
                        $tableCheck = $pdo->query("SHOW TABLES LIKE 'voucher_usage'")->rowCount();
                        if ($tableCheck > 0) {
                            $stmt = $pdo->prepare("
                                INSERT INTO voucher_usage (order_id, user_id, voucher_id, voucher_code, voucher_type, discount_amount)
                                VALUES (?, ?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$orderId, $userId, $voucherId, trim($code), 'discount', $voucherDiscount]);
                        }

                        // Update voucher usage count
                        $pdo->exec("UPDATE vouchers SET total_used = total_used + 1 WHERE id = $voucherId");

                        // Check if user_vouchers table exists
                        $tableCheck = $pdo->query("SHOW TABLES LIKE 'user_vouchers'")->rowCount();
                        if ($tableCheck > 0) {
                            $pdo->exec("
                                INSERT INTO user_vouchers (user_id, voucher_id, usage_count)
                                VALUES ($userId, $voucherId, 1)
                                ON DUPLICATE KEY UPDATE usage_count = usage_count + 1
                            ");
                        }
                    }
                }
            } catch (Exception $voucherError) {
                // Log voucher error but don't fail the order
                error_log("Voucher tracking error: " . $voucherError->getMessage());
            }
        }
        
        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        $response['message'] = 'Order created and paid successfully!';
        
    } elseif ($paymentMethod === 'midtrans') {
        // Check if enabled
        $stmt = $pdo->prepare("SELECT setting_value FROM payment_settings WHERE setting_key = 'midtrans_enabled'");
        $stmt->execute();
        $enabled = $stmt->fetchColumn();

        if ($enabled != '1') {
            throw new Exception('Midtrans payment gateway is currently disabled');
        }

        // Load Midtrans helper only when needed
        require_once __DIR__ . '/../../includes/midtranshelper.php';
        $midtrans = new MidtransHelper($pdo);
        $snapData = $midtrans->createOrderTransaction($orderId, [
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'voucher_discount' => $voucherDiscount,
            'voucher_free_shipping' => $voucherFreeShipping
        ], $cartItems, [
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? '',
            'address' => $user['address'] ?? ''
        ]);
        
        // Update order with Midtrans data
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET midtrans_order_id = ?, midtrans_snap_token = ? 
            WHERE id = ?
        ");
        $stmt->execute([$snapData['order_id'], $snapData['snap_token'], $orderId]);
        
        $response['snap_token'] = $snapData['snap_token'];
        $response['midtrans_order_id'] = $snapData['order_id'];
        
    } elseif ($paymentMethod === 'bank_transfer') {
        // Check if enabled
        $stmt = $pdo->prepare("SELECT setting_value FROM payment_settings WHERE setting_key = 'bank_transfer_enabled'");
        $stmt->execute();
        $enabled = $stmt->fetchColumn();
        
        if ($enabled != '1') {
            throw new Exception('Bank transfer is currently disabled');
        }
        
        // Generate unique code
        $stmt = $pdo->prepare("SELECT setting_value FROM payment_settings WHERE setting_key IN ('unique_code_min', 'unique_code_max')");
        $stmt->execute();
        $codes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $minCode = (int)($codes['unique_code_min'] ?? 1);
        $maxCode = (int)($codes['unique_code_max'] ?? 999);
        $uniqueCode = rand($minCode, $maxCode);
        
        $totalWithCode = $total + $uniqueCode;
        
        // Update order
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET unique_code = ?, total_payable_amount = ? 
            WHERE id = ?
        ");
        $stmt->execute([$uniqueCode, $totalWithCode, $orderId]);
        
        $response['unique_code'] = $uniqueCode;
        $response['total_with_code'] = $totalWithCode;
    }
    
    $pdo->commit();
    echo json_encode($response);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Log the full error
    error_log("Order creation error: " . $e->getMessage());
    error_log("File: " . $e->getFile() . " Line: " . $e->getLine());
    error_log("Trace: " . $e->getTraceAsString());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => [
            'file' => basename($e->getFile()),
            'line' => $e->getLine()
        ]
    ]);
}