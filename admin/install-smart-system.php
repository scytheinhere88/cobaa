<?php
/**
 * SMART INTEGRITY SYSTEM INSTALLER
 * Auto-detect order issues, fraud prevention, smart suggestions
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/auth-check.php';

if (!isAdmin()) {
    die('Unauthorized');
}

$messages = [];
$errors = [];

try {
    // 1. Create smart_order_checks table
    $sql = "CREATE TABLE IF NOT EXISTS `smart_order_checks` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `order_id` int(11) NOT NULL,
        `check_type` varchar(50) NOT NULL,
        `severity` enum('low','medium','high','critical') DEFAULT 'medium',
        `issue` text NOT NULL,
        `suggestion` text NOT NULL,
        `auto_action` varchar(50) DEFAULT NULL,
        `status` enum('pending','reviewed','resolved','ignored') DEFAULT 'pending',
        `reviewed_by` int(11) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `order_id` (`order_id`),
        KEY `check_type` (`check_type`),
        KEY `severity` (`severity`),
        KEY `status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    $messages[] = "✅ Table 'smart_order_checks' created!";

    // 2. Create refund_transactions table for detailed refund tracking
    $sql = "CREATE TABLE IF NOT EXISTS `refund_transactions` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `order_id` int(11) NOT NULL,
        `user_id` int(11) NOT NULL,
        `refund_type` enum('full','partial') DEFAULT 'full',
        `original_amount` decimal(10,2) NOT NULL,
        `refund_amount` decimal(10,2) NOT NULL,
        `refund_method` enum('wallet','bank','original') DEFAULT 'wallet',
        `reason` text NOT NULL,
        `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
        `wallet_transaction_id` int(11) DEFAULT NULL,
        `bank_details` text,
        `processed_by` int(11) DEFAULT NULL,
        `notes` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `order_id` (`order_id`),
        KEY `user_id` (`user_id`),
        KEY `status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    $messages[] = "✅ Table 'refund_transactions' created!";

    // 3. Create user_behavior_logs for fraud detection
    $sql = "CREATE TABLE IF NOT EXISTS `user_behavior_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `action_type` varchar(50) NOT NULL,
        `action_data` text,
        `risk_score` int(11) DEFAULT 0,
        `ip_address` varchar(45) DEFAULT NULL,
        `user_agent` text,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`),
        KEY `action_type` (`action_type`),
        KEY `risk_score` (`risk_score`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    $messages[] = "✅ Table 'user_behavior_logs' created!";

    // 4. Add indexes for performance
    try {
        $pdo->exec("ALTER TABLE orders ADD INDEX idx_payment_shipping (payment_status, shipping_status)");
        $messages[] = "✅ Performance indexes added!";
    } catch (Exception $e) {
        // Index might already exist
    }

} catch (PDOException $e) {
    $errors[] = "❌ Error: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Smart Integrity System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%); padding: 40px; min-height: 100vh; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 50px; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        h1 { font-size: 36px; margin-bottom: 12px; color: #1a1a1a; display: flex; align-items: center; gap: 16px; }
        .subtitle { font-size: 16px; color: #6B7280; margin-bottom: 32px; }
        .success { background: #D4EDDA; border: 1px solid #28a745; color: #155724; padding: 16px; border-radius: 12px; margin-bottom: 12px; display: flex; align-items: center; gap: 12px; }
        .error { background: #f8d7da; border: 1px solid #dc3545; color: #721c24; padding: 16px; border-radius: 12px; margin-bottom: 12px; }
        .btn { display: inline-block; padding: 16px 32px; background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%); color: white; text-decoration: none; border-radius: 12px; margin-top: 24px; font-weight: 600; transition: all 0.3s; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4); }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5); }
        .btn-secondary { background: #6c757d; box-shadow: 0 4px 15px rgba(108, 117, 125, 0.4); margin-left: 12px; }
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 32px 0; }
        .feature-card { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); padding: 24px; border-radius: 16px; }
        .feature-card h3 { font-size: 18px; margin-bottom: 8px; color: #1a1a1a; }
        .feature-card p { font-size: 14px; color: #4a5568; line-height: 1.6; }
        .info { background: #E3F2FD; border-left: 4px solid #2196F3; padding: 20px; border-radius: 8px; margin: 24px 0; }
        .info h3 { color: #1565C0; margin-bottom: 12px; font-size: 18px; }
        .info ul { margin-left: 20px; color: #1976D2; }
        .info li { margin-bottom: 8px; }
        .icon { font-size: 48px; }
    </style>
</head>
<body>
    <div class="container">
        <h1><span class="icon">🧠</span> Smart Integrity System</h1>
        <p class="subtitle">AI-Powered Order Management & Fraud Detection</p>

        <?php foreach ($messages as $msg): ?>
            <div class="success">✓ <?php echo $msg; ?></div>
        <?php endforeach; ?>

        <?php foreach ($errors as $err): ?>
            <div class="error"><?php echo $err; ?></div>
        <?php endforeach; ?>

        <div class="info">
            <h3>🎯 What's Installed:</h3>
            <ul>
                <li><strong>smart_order_checks</strong> - Auto-detect order issues & suggest actions</li>
                <li><strong>refund_transactions</strong> - Flexible refund system (partial/full)</li>
                <li><strong>user_behavior_logs</strong> - Fraud detection & risk scoring</li>
                <li><strong>Performance indexes</strong> - Faster query processing</li>
            </ul>
        </div>

        <div class="feature-grid">
            <div class="feature-card">
                <h3>🔍 Auto-Detection</h3>
                <p>Automatically detects stuck orders, payment issues, suspicious activities, and suggests actions to admin.</p>
            </div>
            <div class="feature-card">
                <h3>💰 Smart Refund</h3>
                <p>Full or partial refunds to wallet/bank. Complete tracking & audit trail for every refund.</p>
            </div>
            <div class="feature-card">
                <h3>🛡️ Fraud Prevention</h3>
                <p>Risk scoring, pattern detection, behavior analysis to prevent abuse and protect your business.</p>
            </div>
            <div class="feature-card">
                <h3>⚡ Bulk Actions</h3>
                <p>Process multiple orders at once. Approve, reject, refund in bulk with one click.</p>
            </div>
        </div>

        <div class="info">
            <h3>🚀 Smart Features:</h3>
            <ul>
                <li><strong>Auto-Cancel</strong> pending payments > 24 hours</li>
                <li><strong>Priority Queue</strong> urgent orders processed first</li>
                <li><strong>Smart Suggestions</strong> admin gets AI-powered recommendations</li>
                <li><strong>Risk Scoring</strong> flag suspicious orders automatically</li>
                <li><strong>Partial Refund</strong> refund only specific items</li>
                <li><strong>Fraud Detection</strong> multiple cancel attempts = flag user</li>
            </ul>
        </div>

        <?php if (empty($errors)): ?>
            <a href="/admin/orders/smart-dashboard.php" class="btn">🧠 Open Intelligence Check</a>
            <a href="/admin/index.php" class="btn btn-secondary">← Back to Admin</a>
        <?php else: ?>
            <a href="javascript:location.reload()" class="btn">🔄 Try Again</a>
        <?php endif; ?>
    </div>
</body>
</html>
