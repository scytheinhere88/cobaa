<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/biteshipclient.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $order_id = $data['order_id'] ?? 0;

    if (!$order_id) {
        throw new Exception('Order ID required');
    }

    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception('Order not found');
    }

    // Check if already has tracking
    if ($order['tracking_number']) {
        throw new Exception('Order already has tracking number: ' . $order['tracking_number']);
    }

    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();

    // Calculate total weight (in grams)
    $total_weight = 0;
    $item_descriptions = [];
    foreach ($items as $item) {
        $weight = $item['weight'] ?? 500; // default 500g if not set
        $total_weight += ($weight * $item['quantity']);
        $item_descriptions[] = $item['product_name'] . ' x' . $item['quantity'];
    }

    // Ensure minimum weight 100g
    if ($total_weight < 100) {
        $total_weight = 100;
    }

    // Parse shipping address
    $shipping_parts = explode("\n", $order['shipping_address']);
    $address_line = $shipping_parts[0] ?? '';
    $district = $order['shipping_district'] ?? '';
    $city = $order['shipping_city'] ?? '';
    $province = $order['shipping_province'] ?? '';
    $postal_code = $order['shipping_postal_code'] ?? '';

    // Get store settings (origin)
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE setting_key IN ('store_name', 'store_phone', 'store_address', 'store_city', 'store_district', 'store_province', 'store_postal_code')");
    $stmt->execute();
    $settings_rows = $stmt->fetchAll();
    $settings = [];
    foreach ($settings_rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    // Prepare Biteship order data
    $biteship_order = [
        'origin_contact_name' => $settings['store_name'] ?? 'DORVE Store',
        'origin_contact_phone' => $settings['store_phone'] ?? '081234567890',
        'origin_address' => $settings['store_address'] ?? 'Jakarta',
        'origin_postal_code' => (int)($settings['store_postal_code'] ?? 12345),
        'origin_note' => 'Head Office',

        'destination_contact_name' => $order['customer_name'],
        'destination_contact_phone' => $order['phone'] ?? '081234567890',
        'destination_contact_email' => $order['customer_email'],
        'destination_address' => $address_line,
        'destination_postal_code' => (int)($postal_code ?: 12345),
        'destination_note' => 'Customer Address',

        'courier_company' => $order['shipping_courier'] ?? 'jne',
        'courier_type' => $order['shipping_service'] ?? 'reg',
        'courier_insurance' => $order['total_amount'],

        'delivery_type' => 'now',
        'delivery_date' => date('Y-m-d'),
        'delivery_time' => date('H:i'),

        'order_note' => 'Order #' . $order['order_number'],
        'reference_id' => $order['order_number'],

        'items' => [
            [
                'name' => implode(', ', array_slice($item_descriptions, 0, 3)),
                'description' => 'E-commerce products',
                'value' => $order['total_amount'] - $order['shipping_cost'],
                'quantity' => 1,
                'weight' => $total_weight,
                'length' => 30, // cm
                'width' => 20,
                'height' => 10
            ]
        ]
    ];

    // Create order in Biteship
    $biteship = new BiteshipClient();
    $response = $biteship->createOrder($biteship_order);

    if (!$response['success']) {
        throw new Exception($response['error'] ?? 'Failed to create Biteship order');
    }

    $biteship_data = $response['data'];

    // Extract tracking number (waybill)
    $tracking_number = $biteship_data['courier']['waybill_id'] ?? $biteship_data['id'] ?? null;
    $label_url = $biteship_data['label_url'] ?? null;
    $biteship_order_id = $biteship_data['id'] ?? null;

    if (!$tracking_number) {
        throw new Exception('No tracking number received from Biteship');
    }

    // Update order in database
    $stmt = $pdo->prepare("
        UPDATE orders
        SET
            shipping_status = 'processing',
            tracking_number = ?,
            biteship_order_id = ?,
            biteship_label_url = ?,
            biteship_response = ?,
            updated_at = NOW()
        WHERE id = ?
    ");

    $stmt->execute([
        $tracking_number,
        $biteship_order_id,
        $label_url,
        json_encode($biteship_data),
        $order_id
    ]);

    // Log activity
    $log_stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, description, created_at)
        VALUES (?, 'biteship_order_created', ?, NOW())
    ");
    $log_stmt->execute([
        $_SESSION['user_id'],
        "Biteship order created for Order #" . $order['order_number'] . " - Tracking: " . $tracking_number
    ]);

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Shipping label generated successfully!',
        'data' => [
            'tracking_number' => $tracking_number,
            'label_url' => $label_url,
            'biteship_order_id' => $biteship_order_id,
            'courier' => [
                'company' => $biteship_data['courier']['company'] ?? '',
                'name' => $biteship_data['courier']['name'] ?? '',
                'type' => $biteship_data['courier']['type'] ?? ''
            ],
            'price' => $biteship_data['price'] ?? 0
        ]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
