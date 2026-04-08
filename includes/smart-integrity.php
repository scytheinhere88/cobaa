<?php
/**
 * SMART INTEGRITY ENGINE
 * Auto-detect order issues, calculate risk scores, suggest actions
 */

class SmartIntegrityEngine {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Run all integrity checks on orders
     */
    public function runAllChecks() {
        $this->checkStuckPendingPayments();
        $this->checkStuckProcessing();
        $this->checkSuspiciousOrders();
        $this->checkMultipleCancellations();
        $this->checkHighValueOrders();
        $this->checkExpiredOrders();
    }

    /**
     * Check for payments pending > 24 hours
     */
    private function checkStuckPendingPayments() {
        $stmt = $this->pdo->query("
            SELECT o.*, u.name, u.email
            FROM orders o
            JOIN users u ON o.user_id = u.id
            WHERE o.payment_status = 'pending'
            AND o.created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
            AND NOT EXISTS (
                SELECT 1 FROM smart_order_checks
                WHERE order_id = o.id
                AND check_type = 'stuck_payment'
                AND status != 'resolved'
            )
        ");

        while ($order = $stmt->fetch()) {
            $this->createCheck(
                $order['id'],
                'stuck_payment',
                'high',
                'Payment pending lebih dari 24 jam',
                'Suggest: Auto-cancel order atau kirim reminder ke customer',
                'auto_cancel_pending'
            );
        }
    }

    /**
     * Check for orders stuck in processing
     */
    private function checkStuckProcessing() {
        $stmt = $this->pdo->query("
            SELECT o.*, u.name, u.email
            FROM orders o
            JOIN users u ON o.user_id = u.id
            WHERE o.payment_status = 'paid'
            AND o.fulfillment_status = 'processing'
            AND o.updated_at < DATE_SUB(NOW(), INTERVAL 48 HOUR)
            AND NOT EXISTS (
                SELECT 1 FROM smart_order_checks
                WHERE order_id = o.id
                AND check_type = 'stuck_processing'
                AND status != 'resolved'
            )
        ");

        while ($order = $stmt->fetch()) {
            $this->createCheck(
                $order['id'],
                'stuck_processing',
                'medium',
                'Order stuck di processing > 48 jam',
                'Suggest: Update shipping status atau contact customer',
                null
            );
        }
    }

    /**
     * Check for suspicious orders (multiple orders same IP, etc)
     */
    private function checkSuspiciousOrders() {
        // Check for multiple orders from same user in short time
        $stmt = $this->pdo->query("
            SELECT user_id, COUNT(*) as order_count
            FROM orders
            WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            GROUP BY user_id
            HAVING order_count >= 3
        ");

        while ($row = $stmt->fetch()) {
            $orders = $this->pdo->prepare("
                SELECT id FROM orders
                WHERE user_id = ?
                AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $orders->execute([$row['user_id']]);

            while ($order = $orders->fetch()) {
                if (!$this->checkExists($order['id'], 'suspicious_activity')) {
                    $this->createCheck(
                        $order['id'],
                        'suspicious_activity',
                        'critical',
                        "User membuat {$row['order_count']} orders dalam 1 jam",
                        'Suggest: Review manual, possible fraud or bot activity',
                        null
                    );
                }
            }
        }
    }

    /**
     * Check for users with multiple cancellation requests
     */
    private function checkMultipleCancellations() {
        try {
            $stmt = $this->pdo->query("
                SELECT user_id, COUNT(*) as cancel_count
                FROM cancellation_requests
                WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
                GROUP BY user_id
                HAVING cancel_count >= 3
            ");

            while ($row = $stmt->fetch()) {
                // Get recent orders from this user
                $orders = $this->pdo->prepare("
                    SELECT id FROM orders
                    WHERE user_id = ?
                    AND payment_status = 'paid'
                    AND (fulfillment_status IS NULL OR fulfillment_status NOT IN ('cancelled', 'delivered'))
                    ORDER BY created_at DESC
                    LIMIT 1
                ");
                $orders->execute([$row['user_id']]);

                if ($order = $orders->fetch()) {
                    if (!$this->checkExists($order['id'], 'frequent_canceller')) {
                        $this->createCheck(
                            $order['id'],
                            'frequent_canceller',
                            'high',
                            "User sudah cancel {$row['cancel_count']}x dalam 30 hari",
                            'Suggest: Extra verification atau reject cancellation request',
                            null
                        );
                    }
                }
            }
        } catch (Exception $e) {
            // Table might not exist yet
        }
    }

    /**
     * Check high value orders for extra verification
     */
    private function checkHighValueOrders() {
        $stmt = $this->pdo->query("
            SELECT o.*, u.name, u.email
            FROM orders o
            JOIN users u ON o.user_id = u.id
            WHERE o.total_amount > 1000000
            AND o.payment_status = 'paid'
            AND (o.fulfillment_status IS NULL OR o.fulfillment_status = 'pending')
            AND NOT EXISTS (
                SELECT 1 FROM smart_order_checks
                WHERE order_id = o.id
                AND check_type = 'high_value'
                AND status != 'resolved'
            )
        ");

        while ($order = $stmt->fetch()) {
            $this->createCheck(
                $order['id'],
                'high_value',
                'medium',
                'Order dengan nilai tinggi (>1jt)',
                'Suggest: Extra verification sebelum ship',
                null
            );
        }
    }

    /**
     * Check for expired pending orders
     */
    private function checkExpiredOrders() {
        $stmt = $this->pdo->query("
            SELECT o.*, u.name, u.email
            FROM orders o
            JOIN users u ON o.user_id = u.id
            WHERE o.payment_status = 'pending'
            AND o.expired_at IS NOT NULL
            AND o.expired_at < NOW()
            AND NOT EXISTS (
                SELECT 1 FROM smart_order_checks
                WHERE order_id = o.id
                AND check_type = 'expired_order'
                AND status != 'resolved'
            )
        ");

        while ($order = $stmt->fetch()) {
            $this->createCheck(
                $order['id'],
                'expired_order',
                'low',
                'Order expired, payment tidak dilakukan',
                'Suggest: Auto-cancel order ini',
                'auto_cancel_expired'
            );
        }
    }

    /**
     * Calculate risk score for an order
     */
    public function calculateRiskScore($orderId) {
        $score = 0;

        // Get order details
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) return 0;

        // Check user history
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as total_orders,
                   SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
                   SUM(CASE WHEN fulfillment_status = 'cancelled' OR payment_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders
            FROM orders
            WHERE user_id = ?
        ");
        $stmt->execute([$order['user_id']]);
        $history = $stmt->fetch();

        // First order = +10 risk
        if ($history['total_orders'] == 1) {
            $score += 10;
        }

        // High cancellation rate = +20 risk
        if ($history['total_orders'] > 0) {
            $cancelRate = ($history['cancelled_orders'] / $history['total_orders']) * 100;
            if ($cancelRate > 50) {
                $score += 20;
            }
        }

        // High value order = +15 risk
        if ($order['total_amount'] > 1000000) {
            $score += 15;
        }

        // Multiple orders same day = +15 risk
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count
            FROM orders
            WHERE user_id = ?
            AND DATE(created_at) = DATE(?)
        ");
        $stmt->execute([$order['user_id'], $order['created_at']]);
        $sameDay = $stmt->fetch();
        if ($sameDay['count'] > 2) {
            $score += 15;
        }

        return $score;
    }

    /**
     * Create a new integrity check
     */
    private function createCheck($orderId, $checkType, $severity, $issue, $suggestion, $autoAction = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO smart_order_checks
                (order_id, check_type, severity, issue, suggestion, auto_action, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$orderId, $checkType, $severity, $issue, $suggestion, $autoAction]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Check if a check already exists
     */
    private function checkExists($orderId, $checkType) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count
            FROM smart_order_checks
            WHERE order_id = ?
            AND check_type = ?
            AND status != 'resolved'
        ");
        $stmt->execute([$orderId, $checkType]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }

    /**
     * Get all pending checks
     */
    public function getPendingChecks() {
        $stmt = $this->pdo->query("
            SELECT soc.*, o.order_number, o.total_amount, u.name as customer_name
            FROM smart_order_checks soc
            JOIN orders o ON soc.order_id = o.id
            JOIN users u ON o.user_id = u.id
            WHERE soc.status = 'pending'
            ORDER BY
                FIELD(soc.severity, 'critical', 'high', 'medium', 'low'),
                soc.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Execute auto-action for a check
     */
    public function executeAutoAction($checkId) {
        $stmt = $this->pdo->prepare("SELECT * FROM smart_order_checks WHERE id = ?");
        $stmt->execute([$checkId]);
        $check = $stmt->fetch();

        if (!$check || !$check['auto_action']) {
            return false;
        }

        switch ($check['auto_action']) {
            case 'auto_cancel_pending':
            case 'auto_cancel_expired':
                return $this->autoCancelOrder($check['order_id'], $checkId);
            default:
                return false;
        }
    }

    /**
     * Auto-cancel an order
     */
    private function autoCancelOrder($orderId, $checkId) {
        try {
            $this->pdo->beginTransaction();

            // Update order
            $stmt = $this->pdo->prepare("
                UPDATE orders
                SET payment_status = 'cancelled',
                    fulfillment_status = 'cancelled',
                    updated_at = NOW()
                WHERE id = ?
                AND payment_status = 'pending'
            ");
            $stmt->execute([$orderId]);

            // Mark check as resolved
            $stmt = $this->pdo->prepare("
                UPDATE smart_order_checks
                SET status = 'resolved',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$checkId]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }
}

/**
 * Process flexible refund (partial or full)
 */
function processFlexibleRefund($pdo, $orderId, $userId, $refundAmount, $refundType, $reason, $adminId, $notes = '') {
    try {
        $pdo->beginTransaction();

        // Get order
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();

        if (!$order) {
            throw new Exception('Order not found');
        }

        if ($refundAmount > $order['total_amount']) {
            throw new Exception('Refund amount exceeds order total');
        }

        // Get current balance
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        $currentBalance = $user['balance'];
        $newBalance = $currentBalance + $refundAmount;

        // Update user balance
        $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE id = ?");
        $stmt->execute([$newBalance, $userId]);

        // Create wallet transaction
        $stmt = $pdo->prepare("
            INSERT INTO wallet_transactions
            (user_id, type, amount, balance_before, balance_after, description, status, payment_status, reference_id, created_at)
            VALUES (?, 'refund', ?, ?, ?, ?, 'approved', 'completed', ?, NOW())
        ");
        $description = $refundType === 'full'
            ? "Full refund order #{$order['order_number']}"
            : "Partial refund order #{$order['order_number']} - {$reason}";
        $stmt->execute([
            $userId,
            $refundAmount,
            $currentBalance,
            $newBalance,
            $description,
            $orderId
        ]);
        $walletTxnId = $pdo->lastInsertId();

        // Create refund transaction record
        $stmt = $pdo->prepare("
            INSERT INTO refund_transactions
            (order_id, user_id, refund_type, original_amount, refund_amount, refund_method, reason, status, wallet_transaction_id, processed_by, notes, created_at)
            VALUES (?, ?, ?, ?, ?, 'wallet', ?, 'completed', ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $orderId,
            $userId,
            $refundType,
            $order['total_amount'],
            $refundAmount,
            $reason,
            $walletTxnId,
            $adminId,
            $notes
        ]);

        // Update order status
        if ($refundType === 'full') {
            $stmt = $pdo->prepare("
                UPDATE orders
                SET payment_status = 'refunded',
                    fulfillment_status = 'cancelled',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$orderId]);
        } else {
            // Partial refund - just log it
            $stmt = $pdo->prepare("
                UPDATE orders
                SET updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$orderId]);
        }

        $pdo->commit();
        return [
            'success' => true,
            'refund_amount' => $refundAmount,
            'new_balance' => $newBalance
        ];

    } catch (Exception $e) {
        $pdo->rollBack();
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
