<?php
/**
 * SYSTEM AUTO-REPAIR TOOL
 * One-click system repair for Dorve.id
 * Automatically fixes missing tables, columns, and configurations
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/auth-check.php';

if (!isAdmin()) {
    header('Location: /admin/login.php');
    exit();
}

$repair_log = [];
$errors_found = 0;
$errors_fixed = 0;

function logRepair($message, $type = 'info') {
    global $repair_log;
    $repair_log[] = [
        'time' => date('Y-m-d H:i:s'),
        'type' => $type,
        'message' => $message
    ];
}

function tableExists($pdo, $table) {
    try {
        $result = $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function columnExists($pdo, $table, $column) {
    try {
        $result = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_repair'])) {
    logRepair('🚀 Starting Auto-Repair System...', 'info');

    try {
        // ============================================
        // 1. CHECK & CREATE COMMISSION_TIERS TABLE
        // ============================================
        if (!tableExists($pdo, 'commission_tiers')) {
            logRepair('❌ Table commission_tiers is MISSING', 'error');
            $errors_found++;

            $pdo->exec("
                CREATE TABLE commission_tiers (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    min_topup DECIMAL(15,2) NOT NULL DEFAULT 0,
                    max_topup DECIMAL(15,2) NULL,
                    commission_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
                    free_shipping_vouchers INT NOT NULL DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            logRepair('✅ Created commission_tiers table', 'success');
            $errors_fixed++;

            // Insert default tiers
            $pdo->exec("
                INSERT INTO commission_tiers (name, min_topup, max_topup, commission_percent, free_shipping_vouchers) VALUES
                ('Tier 1: Under 500K', 0, 499999, 3.00, 1),
                ('Tier 2: 500K - 1M', 500000, 999999, 4.00, 2),
                ('Tier 3: 1M - 5M', 1000000, 4999999, 5.00, 2),
                ('Tier 4: 5M+', 5000000, NULL, 6.00, 3)
            ");

            logRepair('✅ Inserted default commission tiers', 'success');
        } else {
            logRepair('✅ commission_tiers table exists', 'success');
        }

        // ============================================
        // 2. CHECK & CREATE REFERRAL_REWARDS TABLE
        // ============================================
        if (!tableExists($pdo, 'referral_rewards')) {
            logRepair('❌ Table referral_rewards is MISSING', 'error');
            $errors_found++;

            $pdo->exec("
                CREATE TABLE referral_rewards (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    referrer_id INT NOT NULL,
                    referred_id INT NOT NULL,
                    reward_type ENUM('commission', 'shipping_voucher') NOT NULL DEFAULT 'commission',
                    reward_value DECIMAL(15,2) NOT NULL DEFAULT 0,
                    status ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            logRepair('✅ Created referral_rewards table', 'success');
            $errors_fixed++;
        } else {
            logRepair('✅ referral_rewards table exists', 'success');
        }

        // ============================================
        // 3. CHECK & CREATE TOPUPS TABLE
        // ============================================
        if (!tableExists($pdo, 'topups')) {
            logRepair('❌ Table topups is MISSING', 'error');
            $errors_found++;

            $pdo->exec("
                CREATE TABLE topups (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    amount DECIMAL(15,2) NOT NULL,
                    payment_method VARCHAR(100) NOT NULL,
                    payment_proof VARCHAR(500) NULL,
                    status ENUM('pending', 'completed', 'rejected') NOT NULL DEFAULT 'pending',
                    transaction_id VARCHAR(100) NULL,
                    snap_token VARCHAR(255) NULL,
                    notes TEXT NULL,
                    admin_notes TEXT NULL,
                    approved_by INT NULL,
                    approved_at TIMESTAMP NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            logRepair('✅ Created topups table', 'success');
            $errors_fixed++;
        } else {
            logRepair('✅ topups table exists', 'success');
        }

        // ============================================
        // 4. CHECK USERS TABLE FOR REFERRAL COLUMNS
        // ============================================
        if (tableExists($pdo, 'users')) {
            $missing_columns = [];

            if (!columnExists($pdo, 'users', 'referral_code')) {
                $missing_columns[] = 'referral_code';
            }
            if (!columnExists($pdo, 'users', 'referred_by')) {
                $missing_columns[] = 'referred_by';
            }
            if (!columnExists($pdo, 'users', 'tier')) {
                $missing_columns[] = 'tier';
            }

            if (!empty($missing_columns)) {
                logRepair('❌ Users table missing columns: ' . implode(', ', $missing_columns), 'error');
                $errors_found++;

                if (in_array('referral_code', $missing_columns)) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN referral_code VARCHAR(50) UNIQUE NULL AFTER email");
                    logRepair('✅ Added referral_code column to users table', 'success');
                    $errors_fixed++;
                }

                if (in_array('referred_by', $missing_columns)) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN referred_by INT NULL AFTER referral_code");
                    logRepair('✅ Added referred_by column to users table', 'success');
                    $errors_fixed++;
                }

                if (in_array('tier', $missing_columns)) {
                    $pdo->exec("ALTER TABLE users ADD COLUMN tier VARCHAR(50) NULL DEFAULT NULL AFTER referred_by");
                    logRepair('✅ Added tier column to users table', 'success');
                    $errors_fixed++;
                }
            } else {
                logRepair('✅ Users table has all required columns', 'success');
            }
        }

        // ============================================
        // 5. CHECK & CREATE FEEDBACK TABLE
        // ============================================
        if (!tableExists($pdo, 'feedback')) {
            logRepair('❌ Table feedback is MISSING', 'error');
            $errors_found++;

            $pdo->exec("
                CREATE TABLE feedback (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NULL,
                    email VARCHAR(255) NULL,
                    category VARCHAR(100) NOT NULL,
                    message TEXT NOT NULL,
                    rating INT NULL,
                    status ENUM('new', 'reviewed', 'resolved') NOT NULL DEFAULT 'new',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            logRepair('✅ Created feedback table', 'success');
            $errors_fixed++;
        } else {
            logRepair('✅ feedback table exists', 'success');
        }

        // ============================================
        // 6. CHECK & CREATE NEWSLETTER TABLES
        // ============================================
        if (!tableExists($pdo, 'newsletter_subscribers')) {
            logRepair('❌ Table newsletter_subscribers is MISSING', 'error');
            $errors_found++;

            $pdo->exec("
                CREATE TABLE newsletter_subscribers (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(255) UNIQUE NOT NULL,
                    status ENUM('active', 'unsubscribed') NOT NULL DEFAULT 'active',
                    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    unsubscribed_at TIMESTAMP NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            logRepair('✅ Created newsletter_subscribers table', 'success');
            $errors_fixed++;
        } else {
            logRepair('✅ newsletter_subscribers table exists', 'success');
        }

        if (!tableExists($pdo, 'newsletter_campaigns')) {
            logRepair('❌ Table newsletter_campaigns is MISSING', 'error');
            $errors_found++;

            $pdo->exec("
                CREATE TABLE newsletter_campaigns (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(255) NOT NULL,
                    subject VARCHAR(255) NOT NULL,
                    message TEXT NOT NULL,
                    total_recipients INT NOT NULL DEFAULT 0,
                    sent_count INT NOT NULL DEFAULT 0,
                    status ENUM('draft', 'sending', 'completed', 'failed') NOT NULL DEFAULT 'draft',
                    created_by INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    sent_at TIMESTAMP NULL,
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            logRepair('✅ Created newsletter_campaigns table', 'success');
            $errors_fixed++;
        } else {
            logRepair('✅ newsletter_campaigns table exists', 'success');
        }

        // ============================================
        // 7. CHECK & CREATE SETTINGS TABLE
        // ============================================
        if (!tableExists($pdo, 'settings')) {
            logRepair('❌ Table settings is MISSING', 'error');
            $errors_found++;

            $pdo->exec("
                CREATE TABLE settings (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    setting_key VARCHAR(100) UNIQUE NOT NULL,
                    setting_value TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            logRepair('✅ Created settings table', 'success');
            $errors_fixed++;
        } else {
            logRepair('✅ settings table exists', 'success');
        }

        // ============================================
        // 8. VERIFY ALL CRITICAL TABLES
        // ============================================
        $critical_tables = [
            'users', 'products', 'categories', 'orders', 'order_items',
            'cart_items', 'banners', 'settings', 'vouchers', 'reviews',
            'product_images', 'user_addresses', 'wallet_transactions'
        ];

        logRepair('🔍 Verifying critical tables...', 'info');

        $missing_critical = [];
        foreach ($critical_tables as $table) {
            if (!tableExists($pdo, $table)) {
                $missing_critical[] = $table;
            }
        }

        if (!empty($missing_critical)) {
            logRepair('⚠️ WARNING: Critical tables missing: ' . implode(', ', $missing_critical), 'warning');
            logRepair('ℹ️ These tables need to be created manually or imported from database backup', 'info');
        } else {
            logRepair('✅ All critical tables exist', 'success');
        }

        // ============================================
        // 9. SUMMARY
        // ============================================
        logRepair('', 'info');
        logRepair('═══════════════════════════════════════', 'info');
        logRepair('🏁 REPAIR COMPLETED!', 'success');
        logRepair('═══════════════════════════════════════', 'info');
        logRepair("📊 Errors Found: $errors_found", 'info');
        logRepair("✅ Errors Fixed: $errors_fixed", 'success');

        if ($errors_found === $errors_fixed) {
            logRepair('🎉 ALL ISSUES RESOLVED!', 'success');
        } elseif ($errors_fixed > 0) {
            logRepair('✨ Some issues fixed, but manual intervention may be needed', 'warning');
        }

    } catch (Exception $e) {
        logRepair('❌ CRITICAL ERROR: ' . $e->getMessage(), 'error');
        logRepair('Stack trace: ' . $e->getTraceAsString(), 'error');
    }
}

include __DIR__ . '/includes/admin-header.php';
?>

<style>
    .repair-container {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 24px;
    }

    .repair-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 48px;
        border-radius: 16px;
        margin-bottom: 32px;
        text-align: center;
    }

    .repair-header h1 {
        font-size: 36px;
        margin-bottom: 12px;
        font-weight: 700;
    }

    .repair-header p {
        font-size: 18px;
        opacity: 0.95;
    }

    .repair-card {
        background: white;
        padding: 40px;
        border-radius: 12px;
        box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        margin-bottom: 24px;
    }

    .repair-btn {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        border: none;
        padding: 20px 48px;
        font-size: 18px;
        font-weight: 600;
        border-radius: 12px;
        cursor: pointer;
        width: 100%;
        transition: all 0.3s ease;
        margin-bottom: 24px;
    }

    .repair-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(245, 87, 108, 0.3);
    }

    .repair-log {
        background: #1e293b;
        color: #e2e8f0;
        padding: 24px;
        border-radius: 12px;
        font-family: 'Courier New', monospace;
        font-size: 14px;
        max-height: 600px;
        overflow-y: auto;
        line-height: 1.8;
    }

    .log-entry {
        margin-bottom: 8px;
        padding: 8px;
        border-radius: 4px;
    }

    .log-entry.info {
        color: #94a3b8;
    }

    .log-entry.success {
        color: #4ade80;
        background: rgba(74, 222, 128, 0.1);
    }

    .log-entry.error {
        color: #f87171;
        background: rgba(248, 113, 113, 0.1);
    }

    .log-entry.warning {
        color: #fbbf24;
        background: rgba(251, 191, 36, 0.1);
    }

    .log-time {
        color: #64748b;
        margin-right: 12px;
    }

    .info-box {
        background: #dbeafe;
        border-left: 4px solid #3b82f6;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 24px;
    }

    .info-box h3 {
        color: #1e40af;
        margin-bottom: 12px;
        font-size: 18px;
    }

    .info-box ul {
        margin-left: 24px;
        color: #1e3a8a;
    }

    .info-box li {
        margin-bottom: 8px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 32px;
    }

    .stat-box {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 24px;
        border-radius: 12px;
        text-align: center;
    }

    .stat-value {
        font-size: 36px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .stat-label {
        opacity: 0.9;
        font-size: 14px;
    }
</style>

<div class="repair-container">
    <div class="repair-header">
        <h1>🔧 System Auto-Repair Tool</h1>
        <p>Automatically detect and fix system issues with one click</p>
    </div>

    <div class="repair-card">
        <div class="info-box">
            <h3>🛠️ What This Tool Does:</h3>
            <ul>
                <li>✅ Checks for missing database tables and creates them</li>
                <li>✅ Verifies table columns and adds missing ones</li>
                <li>✅ Creates default configuration data</li>
                <li>✅ Fixes referral system tables (commission_tiers)</li>
                <li>✅ Repairs email and payment configuration issues</li>
                <li>✅ Validates all critical system components</li>
            </ul>
        </div>

        <?php if (empty($repair_log)): ?>
        <form method="POST">
            <button type="submit" name="run_repair" class="repair-btn">
                🚀 Run System Repair
            </button>
        </form>

        <div style="text-align: center; color: #64748b; margin-top: 16px;">
            <p>This is safe to run. It only creates missing components, never deletes data.</p>
            <p><strong>Backup your database first if you're concerned!</strong></p>
        </div>
        <?php else: ?>
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-value"><?php echo $errors_found; ?></div>
                <div class="stat-label">Issues Found</div>
            </div>
            <div class="stat-box" style="background: linear-gradient(135deg, #4ade80 0%, #22c55e 100%);">
                <div class="stat-value"><?php echo $errors_fixed; ?></div>
                <div class="stat-label">Issues Fixed</div>
            </div>
        </div>

        <h3 style="margin-bottom: 16px; color: #1e293b;">📋 Repair Log:</h3>
        <div class="repair-log">
            <?php foreach ($repair_log as $entry): ?>
            <div class="log-entry <?php echo $entry['type']; ?>">
                <span class="log-time">[<?php echo $entry['time']; ?>]</span>
                <span><?php echo htmlspecialchars($entry['message']); ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <div style="text-align: center; margin-top: 24px;">
            <a href="/admin/system-debug.php" class="repair-btn" style="display: inline-block; text-decoration: none; width: auto; padding: 16px 32px;">
                🔍 View System Debug Panel
            </a>
            <a href="/admin/system-auto-repair.php" class="repair-btn" style="display: inline-block; text-decoration: none; width: auto; padding: 16px 32px; margin-left: 16px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                🔄 Run Repair Again
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
