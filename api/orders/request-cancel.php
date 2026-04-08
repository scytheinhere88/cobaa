<?php
/**
 * API: Request Order Cancellation
 * Member submits cancellation request with reason
 */
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    $orderId = (int)($_POST['order_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if (!$orderId) {
        throw new Exception('Order ID is required');
    }

    if (empty($reason)) {
        throw new Exception('Alasan pembatalan harus diisi');
    }

    if (strlen($reason) < 10) {
        throw new Exception('Alasan pembatalan minimal 10 karakter');
    }

    // Get order
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception('Order not found');
    }

    // Check if order can be cancelled
    if ($order['shipping_status'] === 'delivered') {
        throw new Exception('Order yang sudah diterima tidak dapat dibatalkan');
    }

    if ($order['shipping_status'] === 'cancelled') {
        throw new Exception('Order ini sudah dibatalkan');
    }

    // Check if already has pending cancellation request
    $stmt = $pdo->prepare("SELECT * FROM cancellation_requests WHERE order_id = ? AND status = 'pending'");
    $stmt->execute([$orderId]);
    $existingRequest = $stmt->fetch();

    if ($existingRequest) {
        throw new Exception('Anda sudah mengajukan pembatalan untuk order ini. Mohon tunggu admin mereview.');
    }

    // Create cancellation request
    $stmt = $pdo->prepare("
        INSERT INTO cancellation_requests
        (order_id, user_id, reason, status, created_at)
        VALUES (?, ?, ?, 'pending', NOW())
    ");
    $stmt->execute([$orderId, $userId, $reason]);

    echo json_encode([
        'success' => true,
        'message' => 'Permintaan pembatalan berhasil diajukan. Mohon tunggu konfirmasi dari admin.'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
