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
    $pickup_date = $data['pickup_date'] ?? date('Y-m-d');
    $pickup_time_start = $data['pickup_time_start'] ?? '09:00';
    $pickup_time_end = $data['pickup_time_end'] ?? '17:00';

    if (!$order_id) {
        throw new Exception('Order ID required');
    }

    // Get order details
    $stmt = $pdo->prepare("
        SELECT * FROM orders WHERE id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception('Order not found');
    }

    if (!$order['biteship_order_id']) {
        throw new Exception('Biteship order not created yet. Generate label first.');
    }

    // Request pickup from Biteship
    $biteship = new BiteshipClient();

    $pickup_data = [
        'order_id' => $order['biteship_order_id'],
        'pickup_date' => $pickup_date,
        'pickup_time_start' => $pickup_time_start,
        'pickup_time_end' => $pickup_time_end
    ];

    $response = $biteship->requestPickup($pickup_data);

    if (!$response['success']) {
        throw new Exception($response['error'] ?? 'Failed to request pickup');
    }

    $pickup_info = $response['data'];

    // Update order status
    $stmt = $pdo->prepare("
        UPDATE orders
        SET
            shipping_status = 'shipped',
            biteship_pickup_response = ?,
            updated_at = NOW()
        WHERE id = ?
    ");

    $stmt->execute([
        json_encode($pickup_info),
        $order_id
    ]);

    // Log activity
    $log_stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, description, created_at)
        VALUES (?, 'biteship_pickup_requested', ?, NOW())
    ");
    $log_stmt->execute([
        $_SESSION['user_id'],
        "Pickup requested for Order #" . $order['order_number'] . " on " . $pickup_date
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Pickup request sent successfully!',
        'data' => [
            'pickup_date' => $pickup_date,
            'pickup_time' => $pickup_time_start . ' - ' . $pickup_time_end,
            'pickup_code' => $pickup_info['pickup_code'] ?? null,
            'status' => $pickup_info['status'] ?? 'requested'
        ]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
