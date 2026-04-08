<?php
/**
 * Biteship Setup & Verification Script
 * Auto-creates tables and verifies configuration
 */

require_once __DIR__ . '/../../config.php';

if (!isAdmin()) redirect('/admin/login.php');

$results = [];
$errors = [];

// 1. Create payment_gateway_settings table
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS payment_gateway_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        gateway_name VARCHAR(50) UNIQUE NOT NULL,
        api_key TEXT,
        api_secret TEXT,
        server_key TEXT,
        client_key TEXT,
        merchant_id VARCHAR(100),
        client_id TEXT,
        client_secret TEXT,
        is_production TINYINT(1) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    $results[] = "✓ Table payment_gateway_settings verified";
} catch (Exception $e) {
    $errors[] = "✗ Error creating payment_gateway_settings: " . $e->getMessage();
}

// 2. Create system_settings table
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    $results[] = "✓ Table system_settings verified";
} catch (Exception $e) {
    $errors[] = "✗ Error creating system_settings: " . $e->getMessage();
}

// 3. Initialize Biteship entry if not exists
try {
    $stmt = $pdo->query("SELECT * FROM payment_gateway_settings WHERE gateway_name = 'biteship'");
    $existing = $stmt->fetch();

    if (!$existing) {
        $stmt = $pdo->prepare("INSERT INTO payment_gateway_settings (gateway_name, server_key, is_production, is_active) VALUES ('biteship', '', 0, 0)");
        $stmt->execute();
        $results[] = "✓ Biteship entry initialized (needs configuration)";
    } else {
        $results[] = "✓ Biteship entry exists";
        if (!empty($existing['server_key'])) {
            $results[] = "  → API Key: " . substr($existing['server_key'], 0, 20) . "...";
        } else {
            $results[] = "  → API Key: Not configured";
        }
        $results[] = "  → Active: " . ($existing['is_active'] ? 'Yes' : 'No');
        $results[] = "  → Mode: " . ($existing['is_production'] ? 'Production' : 'Test');
    }
} catch (Exception $e) {
    $errors[] = "✗ Error checking Biteship entry: " . $e->getMessage();
}

// 4. Initialize default settings
try {
    $defaults = [
        'biteship_default_weight' => '500',
        'biteship_default_length' => '10',
        'biteship_default_width' => '10',
        'biteship_default_height' => '10',
        'biteship_default_couriers' => 'jne,jnt,sicepat,anteraja,idexpress'
    ];

    $initialized = 0;
    foreach ($defaults as $key => $value) {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $existing = $stmt->fetch();

        if (!$existing) {
            $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->execute([$key, $value]);
            $initialized++;
        }
    }

    if ($initialized > 0) {
        $results[] = "✓ Initialized {$initialized} default settings";
    } else {
        $results[] = "✓ All default settings already exist";
    }
} catch (Exception $e) {
    $errors[] = "✗ Error initializing defaults: " . $e->getMessage();
}

// 5. Check BiteshipConfig loading
try {
    require_once __DIR__ . '/../../includes/biteshipconfig.php';
    $config = BiteshipConfig::load();
    $results[] = "✓ BiteshipConfig class loaded successfully";
    $results[] = "  → API Key: " . (!empty($config['api_key']) ? 'Configured' : 'Not configured');
    $results[] = "  → Environment: " . $config['environment'];
    $results[] = "  → Store: " . $config['store']['name'];
} catch (Exception $e) {
    $errors[] = "✗ Error loading BiteshipConfig: " . $e->getMessage();
}

// 6. Check BiteshipClient
try {
    require_once __DIR__ . '/../../includes/biteshipclient.php';
    $client = new BiteshipClient();
    $results[] = "✓ BiteshipClient instantiated successfully";
} catch (Exception $e) {
    $errors[] = "✗ Error instantiating BiteshipClient: " . $e->getMessage();
}

$page_title = 'Biteship Setup - Admin';
include __DIR__ . '/../includes/admin-header.php';
?>

<style>
.setup-container {
    /* max-width removed */
    margin: 40px auto;
    padding: 0 20px;
}
.setup-card {
    background: white;
    border-radius: 12px;
    padding: 32px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 24px;
}
.setup-card h2 {
    margin: 0 0 24px 0;
    font-size: 24px;
    color: #1F2937;
}
.result-item {
    padding: 12px 16px;
    margin-bottom: 8px;
    border-radius: 6px;
    font-family: 'Courier New', monospace;
    font-size: 14px;
}
.result-success {
    background: #D1FAE5;
    color: #065F46;
    border-left: 4px solid #10B981;
}
.result-error {
    background: #FEE2E2;
    color: #991B1B;
    border-left: 4px solid #EF4444;
}
.result-info {
    background: #E0E7FF;
    color: #3730A3;
    border-left: 4px solid #6366F1;
    padding-left: 32px;
    font-size: 13px;
}
.action-buttons {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-top: 24px;
}
.action-btn {
    padding: 16px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    text-decoration: none;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-primary {
    background: #3B82F6;
    color: white;
}
.btn-primary:hover {
    background: #2563EB;
}
.btn-success {
    background: #10B981;
    color: white;
}
.btn-success:hover {
    background: #059669;
}
.status-badge {
    display: inline-block;
    padding: 6px 16px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
    margin-left: 12px;
}
.badge-success { background: #D1FAE5; color: #065F46; }
.badge-warning { background: #FEF3C7; color: #92400E; }
.badge-error { background: #FEE2E2; color: #991B1B; }
</style>

<div class="setup-container">
    <div class="setup-card">
        <h2>
            🚀 Biteship Setup & Verification
            <?php if (empty($errors)): ?>
                <span class="status-badge badge-success">ALL OK</span>
            <?php else: ?>
                <span class="status-badge badge-error"><?= count($errors) ?> ERROR(S)</span>
            <?php endif; ?>
        </h2>

        <div style="margin-bottom: 24px;">
            <?php foreach ($results as $result): ?>
                <?php if (strpos($result, '  →') === 0): ?>
                    <div class="result-item result-info"><?= htmlspecialchars($result) ?></div>
                <?php else: ?>
                    <div class="result-item result-success"><?= htmlspecialchars($result) ?></div>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php foreach ($errors as $error): ?>
                <div class="result-item result-error"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
        </div>

        <div style="padding: 20px; background: #F3F4F6; border-radius: 8px; margin-top: 24px;">
            <h3 style="margin: 0 0 12px 0; font-size: 16px;">📋 Next Steps:</h3>
            <ol style="margin: 0; padding-left: 20px; line-height: 1.8;">
                <?php
                $stmt = $pdo->query("SELECT server_key, is_active FROM payment_gateway_settings WHERE gateway_name = 'biteship'");
                $biteship = $stmt->fetch();
                $needsApiKey = empty($biteship['server_key']);
                $needsActivation = !$biteship['is_active'];
                ?>

                <?php if ($needsApiKey): ?>
                    <li><strong>Configure Biteship API Key</strong> at API Settings</li>
                <?php endif; ?>

                <?php if ($needsActivation): ?>
                    <li><strong>Enable Biteship Integration</strong> at API Settings</li>
                <?php endif; ?>

                <?php if (!$needsApiKey && !$needsActivation): ?>
                    <li><strong>✓ Configuration Complete!</strong> Test the shipping calculator</li>
                <?php endif; ?>

                <li>Test shipping calculator with real postal codes</li>
                <li>Verify shipping rates in checkout flow</li>
            </ol>
        </div>

        <div class="action-buttons">
            <a href="/admin/settings/api-settings.php" class="action-btn btn-primary">
                ⚙️ API Settings
            </a>
            <a href="/admin/shipping/" class="action-btn btn-success">
                🚚 Biteship Management
            </a>
            <a href="?refresh=1" class="action-btn" style="background: #F3F4F6; color: #374151;">
                🔄 Re-run Setup
            </a>
        </div>
    </div>

    <div class="setup-card">
        <h3 style="margin: 0 0 16px 0; font-size: 18px;">📖 Quick Setup Guide</h3>

        <div style="line-height: 1.8; color: #4B5563;">
            <h4 style="margin: 20px 0 12px 0; color: #1F2937;">1. Get Biteship API Key</h4>
            <ol style="padding-left: 20px; margin: 8px 0;">
                <li>Register at <a href="https://biteship.com" target="_blank" style="color: #3B82F6;">biteship.com</a></li>
                <li>Go to Dashboard → Settings → API Keys</li>
                <li>Copy your API key (starts with <code>biteship_live_</code> or <code>biteship_test_</code>)</li>
            </ol>

            <h4 style="margin: 20px 0 12px 0; color: #1F2937;">2. Configure in Admin Panel</h4>
            <ol style="padding-left: 20px; margin: 8px 0;">
                <li>Go to <strong>Settings → API & Integrations</strong></li>
                <li>Find <strong>Biteship Shipping API</strong> section</li>
                <li>Paste your API key</li>
                <li>Check <strong>Enable Biteship</strong></li>
                <li>Click <strong>Save</strong></li>
            </ol>

            <h4 style="margin: 20px 0 12px 0; color: #1F2937;">3. Test Integration</h4>
            <ol style="padding-left: 20px; margin: 8px 0;">
                <li>Go to <strong>Pengiriman → Biteship Management</strong></li>
                <li>Use <strong>Test Shipping Calculator</strong></li>
                <li>Enter a destination postal code</li>
                <li>Click <strong>Test Calculate Rates</strong></li>
                <li>Should show real rates from multiple couriers</li>
            </ol>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
