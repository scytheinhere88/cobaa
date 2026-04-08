<?php
require_once __DIR__ . '/../../config.php';

if (!isAdmin()) {
    die('Admin only');
}

$orderNumber = 'ORD-20251215-A3BFB2';

echo "<h1>🔍 Debug Cancellation Request</h1>";

echo "<h2>1. Check Cancellation Request Status</h2>";
$stmt = $pdo->prepare("
    SELECT cr.*, u.name as user_name, o.order_number
    FROM cancellation_requests cr
    JOIN orders o ON cr.order_id = o.id
    JOIN users u ON cr.user_id = u.id
    WHERE o.order_number = ?
");
$stmt->execute([$orderNumber]);
$requests = $stmt->fetchAll();

if (empty($requests)) {
    echo "<p style='color:red'>❌ No cancellation request found for this order</p>";
} else {
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse'>";
    echo "<tr style='background:#333;color:white'>
            <th>ID</th>
            <th>Order ID</th>
            <th>Status</th>
            <th>User</th>
            <th>Reason</th>
            <th>Admin Notes</th>
            <th>Refund Amount</th>
            <th>Created</th>
            <th>Updated</th>
          </tr>";
    foreach ($requests as $r) {
        $statusColor = match($r['status']) {
            'pending' => 'orange',
            'approved' => 'green',
            'rejected' => 'red',
            default => 'gray'
        };
        echo "<tr>";
        echo "<td>{$r['id']}</td>";
        echo "<td>{$r['order_id']}</td>";
        echo "<td style='color:$statusColor;font-weight:bold'>{$r['status']}</td>";
        echo "<td>{$r['user_name']}</td>";
        echo "<td>{$r['reason']}</td>";
        echo "<td>" . ($r['admin_notes'] ?: '-') . "</td>";
        echo "<td>" . ($r['refund_amount'] ? 'Rp '.number_format($r['refund_amount']) : '-') . "</td>";
        echo "<td>{$r['created_at']}</td>";
        echo "<td>{$r['updated_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h2>2. Check Order Status</h2>";
$stmt = $pdo->prepare("
    SELECT id, order_number, payment_status, fulfillment_status, total_amount, updated_at
    FROM orders
    WHERE order_number = ?
");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if ($order) {
    echo "<table border='1' cellpadding='10' style='border-collapse:collapse'>";
    echo "<tr style='background:#333;color:white'>
            <th>Field</th>
            <th>Value</th>
          </tr>";
    foreach ($order as $key => $value) {
        echo "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>❌ Order not found</p>";
}

echo "<h2>3. Check User Balance</h2>";
if ($order) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.balance
        FROM users u
        JOIN orders o ON u.id = o.user_id
        WHERE o.order_number = ?
    ");
    $stmt->execute([$orderNumber]);
    $user = $stmt->fetch();

    if ($user) {
        echo "<p><strong>User:</strong> {$user['name']} ({$user['email']})</p>";
        echo "<p><strong>Current Balance:</strong> Rp " . number_format($user['balance']) . "</p>";
    }
}

echo "<h2>4. Check Recent Wallet Transactions</h2>";
if (!empty($requests)) {
    $stmt = $pdo->prepare("
        SELECT *
        FROM wallet_transactions
        WHERE reference_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$order['id']]);
    $transactions = $stmt->fetchAll();

    if (empty($transactions)) {
        echo "<p style='color:orange'>⚠️ No wallet transactions found for this order</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='border-collapse:collapse'>";
        echo "<tr style='background:#333;color:white'>
                <th>ID</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Balance Before</th>
                <th>Balance After</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th>Description</th>
                <th>Created</th>
              </tr>";
        foreach ($transactions as $t) {
            echo "<tr>";
            echo "<td>{$t['id']}</td>";
            echo "<td>{$t['type']}</td>";
            echo "<td>Rp " . number_format($t['amount']) . "</td>";
            echo "<td>Rp " . number_format($t['balance_before']) . "</td>";
            echo "<td>Rp " . number_format($t['balance_after']) . "</td>";
            echo "<td>{$t['status']}</td>";
            echo "<td>{$t['payment_status']}</td>";
            echo "<td>{$t['description']}</td>";
            echo "<td>{$t['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}
