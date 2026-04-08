<?php
/**
 * INSTALL CANCEL REQUEST SYSTEM
 * Creates necessary database tables for order cancellation workflow
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/auth-check.php';

if (!isAdmin()) {
    die('Unauthorized');
}

$messages = [];
$errors = [];

try {
    // Create cancellation_requests table
    $sql = "CREATE TABLE IF NOT EXISTS `cancellation_requests` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `order_id` int(11) NOT NULL,
        `user_id` int(11) NOT NULL,
        `reason` text NOT NULL,
        `status` enum('pending','approved','rejected') DEFAULT 'pending',
        `admin_notes` text,
        `approved_by` int(11) DEFAULT NULL,
        `refund_amount` decimal(10,2) DEFAULT NULL,
        `refund_transaction_id` int(11) DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `order_id` (`order_id`),
        KEY `user_id` (`user_id`),
        KEY `status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    $messages[] = "✅ Table 'cancellation_requests' created successfully!";

} catch (PDOException $e) {
    $errors[] = "❌ Error creating table: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Cancel System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f5f5f5; padding: 40px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 40px; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.1); }
        h1 { font-size: 28px; margin-bottom: 24px; color: #1a1a1a; }
        .success { background: #D4EDDA; border: 1px solid #28a745; color: #155724; padding: 16px; border-radius: 8px; margin-bottom: 16px; }
        .error { background: #f8d7da; border: 1px solid #dc3545; color: #721c24; padding: 16px; border-radius: 8px; margin-bottom: 16px; }
        .btn { display: inline-block; padding: 12px 24px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 8px; margin-top: 20px; }
        .btn:hover { background: #000; }
        .info { background: #FEF3C7; border-left: 4px solid #F59E0B; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .info h3 { color: #92400E; margin-bottom: 12px; }
        .info ul { margin-left: 20px; color: #78350F; }
        .info li { margin-bottom: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Install Cancel Request System</h1>

        <?php foreach ($messages as $msg): ?>
            <div class="success"><?php echo $msg; ?></div>
        <?php endforeach; ?>

        <?php foreach ($errors as $err): ?>
            <div class="error"><?php echo $err; ?></div>
        <?php endforeach; ?>

        <div class="info">
            <h3>📋 What's Installed:</h3>
            <ul>
                <li><strong>cancellation_requests</strong> - Table untuk menyimpan request pembatalan dari member</li>
            </ul>
        </div>

        <div class="info">
            <h3>🎯 How It Works:</h3>
            <ul>
                <li><strong>Step 1:</strong> Member klik "Ajukan Pembatalan" di order detail</li>
                <li><strong>Step 2:</strong> Member isi alasan pembatalan</li>
                <li><strong>Step 3:</strong> Request masuk ke admin dashboard</li>
                <li><strong>Step 4:</strong> Admin review & approve/reject</li>
                <li><strong>Step 5:</strong> Kalau approved → Auto refund ke wallet member</li>
            </ul>
        </div>

        <?php if (empty($errors)): ?>
            <a href="/admin/orders/cancellation-requests.php" class="btn">📋 View Cancel Requests</a>
            <a href="/admin/index.php" class="btn" style="background: #6c757d;">← Back to Dashboard</a>
        <?php else: ?>
            <a href="javascript:location.reload()" class="btn">🔄 Try Again</a>
        <?php endif; ?>
    </div>
</body>
</html>
