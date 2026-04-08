<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/biteshipconfig.php';
require_once __DIR__ . '/../../includes/biteshipclient.php';

if (!isAdmin()) redirect('/admin/login.php');

$success = '';
$error = '';
$testResult = null;

// Load Biteship settings
try {
    $stmt = $pdo->query("SELECT * FROM payment_gateway_settings WHERE gateway_name = 'biteship'");
    $biteship_settings = $stmt->fetch();
} catch (Exception $e) {
    $biteship_settings = false;
}

$isConfigured = !empty($biteship_settings['server_key']);
$isActive = ($biteship_settings['is_active'] ?? 0) == 1;

// Handle test shipping calculation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'test_rates') {
        if (!$isConfigured) {
            $error = 'Biteship API key belum dikonfigurasi. Silakan konfigurasi terlebih dahulu di API Settings.';
        } elseif (!$isActive) {
            $error = 'Biteship API belum diaktifkan. Silakan aktifkan terlebih dahulu di API Settings.';
        } else {
            try {
                $client = new BiteshipClient();

                $origin = [
                    'postal_code' => $_POST['origin_postal'] ?? '20719'
                ];

                $destination = [
                    'postal_code' => $_POST['dest_postal'] ?? ''
                ];

                $items = [
                    [
                        'name' => $_POST['item_name'] ?? 'Test Product',
                        'value' => intval($_POST['item_value'] ?? 100000),
                        'weight' => intval($_POST['item_weight'] ?? 500),
                        'quantity' => intval($_POST['item_qty'] ?? 1)
                    ]
                ];

                $courierCodes = $_POST['courier_codes'] ?? 'jne,jnt,sicepat,anteraja,idexpress';

                $result = $client->getRates($origin, $destination, $items, $courierCodes);

                if ($result['success']) {
                    $testResult = $result['data'];
                    $success = 'Test berhasil! Ditemukan ' . count($testResult['pricing'] ?? []) . ' opsi pengiriman.';
                } else {
                    $error = 'Test gagal: ' . ($result['error'] ?? 'Unknown error');
                }
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'save_defaults') {
        try {
            // Save default settings to system_settings table
            $stmt = $pdo->prepare("CREATE TABLE IF NOT EXISTS system_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )");
            $stmt->execute();

            $defaults = [
                'biteship_default_weight' => $_POST['default_weight'] ?? 500,
                'biteship_default_length' => $_POST['default_length'] ?? 10,
                'biteship_default_width' => $_POST['default_width'] ?? 10,
                'biteship_default_height' => $_POST['default_height'] ?? 10,
                'biteship_default_couriers' => $_POST['default_couriers'] ?? 'jne,jnt,sicepat,anteraja,idexpress'
            ];

            foreach ($defaults as $key => $value) {
                $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value)
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $value, $value]);
            }

            $success = 'Default settings berhasil disimpan!';
        } catch (Exception $e) {
            $error = 'Error saving defaults: ' . $e->getMessage();
        }
    }
}

// Load default settings
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'biteship_%'");
    $defaults = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {
    $defaults = [];
}

$page_title = 'Biteship Management - Admin';
include __DIR__ . '/../includes/admin-header.php';
?>

<style>
.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
}
.status-active { background: #d4edda; color: #155724; }
.status-inactive { background: #f8d7da; color: #721c24; }
.status-warning { background: #fff3cd; color: #856404; }

.info-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 24px;
}

.courier-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 12px;
    margin-top: 16px;
}

.courier-item {
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 6px;
    padding: 12px;
    text-align: center;
    font-weight: 600;
    color: #495057;
}

.test-result {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 16px;
    margin-top: 16px;
}

.rate-item {
    border-bottom: 1px solid #e9ecef;
    padding: 12px 0;
}

.rate-item:last-child {
    border-bottom: none;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr !important;
    }
    .courier-list {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<main class="admin-main">
    <div class="page-header">
        <h1>🚚 Biteship Management</h1>
        <p>Manage shipping calculation, test rates, and configure defaults</p>
    </div>

    <?php if ($success): ?>
        <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 16px; border-radius: 8px; margin-bottom: 24px;">
            ✓ <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 16px; border-radius: 8px; margin-bottom: 24px;">
            ✗ <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- API Status Overview -->
    <div class="info-card">
        <h2 style="margin: 0 0 16px 0; font-size: 18px;">📊 API Status</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
            <div>
                <div style="font-size: 13px; color: #6c757d; margin-bottom: 4px;">Configuration</div>
                <span class="status-badge <?= $isConfigured ? 'status-active' : 'status-inactive' ?>">
                    <?= $isConfigured ? '✓ Configured' : '✗ Not Configured' ?>
                </span>
            </div>
            <div>
                <div style="font-size: 13px; color: #6c757d; margin-bottom: 4px;">Status</div>
                <span class="status-badge <?= $isActive ? 'status-active' : 'status-inactive' ?>">
                    <?= $isActive ? '✓ Active' : '✗ Inactive' ?>
                </span>
            </div>
            <div>
                <div style="font-size: 13px; color: #6c757d; margin-bottom: 4px;">Environment</div>
                <span class="status-badge status-warning">
                    <?= ($biteship_settings['is_production'] ?? 0) ? 'Production' : 'Test/Sandbox' ?>
                </span>
            </div>
        </div>

        <?php if (!$isConfigured): ?>
            <div style="margin-top: 16px; padding: 12px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 6px;">
                ⚠️ <strong>Action Required:</strong> Biteship API key belum dikonfigurasi.
                <a href="/admin/settings/api-settings.php" style="color: #0066cc; font-weight: 600;">
                    Configure API Key →
                </a>
            </div>
        <?php endif; ?>

        <?php if ($isConfigured && !$isActive): ?>
            <div style="margin-top: 16px; padding: 12px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 6px;">
                ⚠️ <strong>Notice:</strong> Biteship API sudah dikonfigurasi tapi belum diaktifkan.
                <a href="/admin/settings/api-settings.php" style="color: #0066cc; font-weight: 600;">
                    Activate Biteship →
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Test Shipping Calculator -->
    <?php if ($isConfigured): ?>
    <div class="card">
        <h2>🧪 Test Shipping Calculator</h2>
        <p style="color: #666; font-size: 14px; margin-bottom: 20px;">
            Test real-time shipping rates calculation using Biteship API
        </p>

        <form method="POST">
            <input type="hidden" name="action" value="test_rates">

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Origin Postal Code</label>
                    <input type="text" name="origin_postal" value="20719" placeholder="e.g., 20719">
                    <small style="color: #6c757d;">Default: Store location</small>
                </div>

                <div class="form-group">
                    <label>Destination Postal Code *</label>
                    <input type="text" name="dest_postal" value="<?= htmlspecialchars($_POST['dest_postal'] ?? '') ?>" placeholder="e.g., 12345" required>
                </div>
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Item Name</label>
                    <input type="text" name="item_name" value="<?= htmlspecialchars($_POST['item_name'] ?? 'Test Product') ?>">
                </div>

                <div class="form-group">
                    <label>Weight (gram)</label>
                    <input type="number" name="item_weight" value="<?= htmlspecialchars($_POST['item_weight'] ?? 500) ?>" min="1">
                </div>

                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" name="item_qty" value="<?= htmlspecialchars($_POST['item_qty'] ?? 1) ?>" min="1">
                </div>
            </div>

            <div class="form-group">
                <label>Item Value (Rp)</label>
                <input type="number" name="item_value" value="<?= htmlspecialchars($_POST['item_value'] ?? 100000) ?>" min="1000">
            </div>

            <div class="form-group">
                <label>Courier Codes (comma separated)</label>
                <input type="text" name="courier_codes" value="<?= htmlspecialchars($_POST['courier_codes'] ?? 'jne,jnt,sicepat,anteraja,idexpress') ?>">
                <small style="color: #6c757d;">Available: jne, jnt, sicepat, anteraja, idexpress, lion, ninja, sap</small>
            </div>

            <button type="submit" class="btn btn-primary">🧪 Test Calculate Rates</button>
        </form>

        <?php if ($testResult): ?>
            <div class="test-result">
                <h3 style="margin: 0 0 16px 0; font-size: 16px;">📦 Test Results</h3>

                <?php if (!empty($testResult['pricing'])): ?>
                    <?php foreach ($testResult['pricing'] as $rate): ?>
                        <div class="rate-item">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div style="font-weight: 600; margin-bottom: 4px;">
                                        <?= htmlspecialchars($rate['courier_name']) ?> - <?= htmlspecialchars($rate['courier_service_name']) ?>
                                    </div>
                                    <div style="font-size: 13px; color: #6c757d;">
                                        <?= htmlspecialchars($rate['description'] ?? '') ?>
                                    </div>
                                    <div style="font-size: 13px; color: #6c757d; margin-top: 4px;">
                                        Durasi: <?= htmlspecialchars($rate['duration'] ?? 'N/A') ?>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 18px; font-weight: 700; color: #28a745;">
                                        Rp <?= number_format($rate['price'], 0, ',', '.') ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 20px; text-align: center; color: #6c757d;">
                        Tidak ada opsi pengiriman tersedia untuk rute ini.
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Supported Couriers -->
    <div class="card" style="margin-top: 24px;">
        <h2>📦 Supported Couriers</h2>
        <p style="color: #666; font-size: 14px; margin-bottom: 20px;">
            List of shipping couriers available through Biteship API
        </p>

        <div class="courier-list">
            <div class="courier-item">JNE</div>
            <div class="courier-item">J&T</div>
            <div class="courier-item">SiCepat</div>
            <div class="courier-item">AnterAja</div>
            <div class="courier-item">ID Express</div>
            <div class="courier-item">Lion Parcel</div>
            <div class="courier-item">Ninja Xpress</div>
            <div class="courier-item">SAP Express</div>
        </div>
    </div>

    <!-- Default Settings -->
    <div class="card" style="margin-top: 24px;">
        <h2>⚙️ Default Settings</h2>
        <p style="color: #666; font-size: 14px; margin-bottom: 20px;">
            Configure default values for shipping calculations
        </p>

        <form method="POST">
            <input type="hidden" name="action" value="save_defaults">

            <div class="form-group">
                <label>Default Weight (gram)</label>
                <input type="number" name="default_weight" value="<?= htmlspecialchars($defaults['biteship_default_weight'] ?? 500) ?>" min="1">
                <small style="color: #6c757d;">Used when product weight is not specified</small>
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>Length (cm)</label>
                    <input type="number" name="default_length" value="<?= htmlspecialchars($defaults['biteship_default_length'] ?? 10) ?>" min="1">
                </div>

                <div class="form-group">
                    <label>Width (cm)</label>
                    <input type="number" name="default_width" value="<?= htmlspecialchars($defaults['biteship_default_width'] ?? 10) ?>" min="1">
                </div>

                <div class="form-group">
                    <label>Height (cm)</label>
                    <input type="number" name="default_height" value="<?= htmlspecialchars($defaults['biteship_default_height'] ?? 10) ?>" min="1">
                </div>
            </div>

            <div class="form-group">
                <label>Default Couriers (comma separated)</label>
                <input type="text" name="default_couriers" value="<?= htmlspecialchars($defaults['biteship_default_couriers'] ?? 'jne,jnt,sicepat,anteraja,idexpress') ?>">
                <small style="color: #6c757d;">Couriers to show by default in checkout</small>
            </div>

            <button type="submit" class="btn btn-primary">💾 Save Default Settings</button>
        </form>
    </div>

    <!-- Quick Links -->
    <div style="background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 8px; padding: 20px; margin-top: 24px;">
        <h3 style="margin: 0 0 12px 0; font-size: 16px;">🔗 Quick Links</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 12px;">
            <a href="/admin/settings/api-settings.php" style="padding: 12px; background: white; border-radius: 6px; text-decoration: none; color: #495057; display: block;">
                <strong>⚙️ API Settings</strong><br>
                <span style="font-size: 13px; color: #6c757d;">Configure Biteship API key</span>
            </a>
            <a href="https://biteship.com/en/docs" target="_blank" style="padding: 12px; background: white; border-radius: 6px; text-decoration: none; color: #495057; display: block;">
                <strong>📖 API Documentation</strong><br>
                <span style="font-size: 13px; color: #6c757d;">View Biteship API docs</span>
            </a>
            <a href="/admin/integration/error-logs.php" style="padding: 12px; background: white; border-radius: 6px; text-decoration: none; color: #495057; display: block;">
                <strong>🐛 Error Logs</strong><br>
                <span style="font-size: 13px; color: #6c757d;">Check integration logs</span>
            </a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
