<?php
/**
 * SUPER SYSTEM DEBUG PANEL
 * Complete system diagnostics for Dorve.id
 * Check all critical components: DB, Files, Vendors, Config, etc.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/auth-check.php';

// Only admin can access
if (!isAdmin()) {
    header('Location: /admin/login.php');
    exit();
}

// Function to format bytes
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// Function to check if table exists
function tableExists($pdo, $table) {
    try {
        $result = $pdo->query("SELECT 1 FROM `$table` LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// Function to get table row count
function getTableCount($pdo, $table) {
    try {
        $result = $pdo->query("SELECT COUNT(*) as count FROM `$table`");
        $row = $result->fetch();
        return $row['count'];
    } catch (Exception $e) {
        return 'ERROR';
    }
}

// Start collecting diagnostics
$diagnostics = [];
$errors = [];
$warnings = [];

// ============================================
// 1. PHP ENVIRONMENT
// ============================================
$diagnostics['php'] = [
    'version' => PHP_VERSION,
    'os' => PHP_OS,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'timezone' => date_default_timezone_get(),
];

// Check critical PHP extensions
$required_extensions = ['pdo', 'pdo_mysql', 'mbstring', 'curl', 'json', 'openssl', 'gd'];
$diagnostics['php']['extensions'] = [];
foreach ($required_extensions as $ext) {
    $loaded = extension_loaded($ext);
    $diagnostics['php']['extensions'][$ext] = $loaded;
    if (!$loaded) {
        $errors[] = "PHP Extension '$ext' is NOT installed!";
    }
}

// ============================================
// 2. DATABASE CONNECTION
// ============================================
try {
    $diagnostics['database'] = [
        'host' => DB_HOST,
        'database' => DB_NAME,
        'user' => DB_USER,
        'connected' => false,
        'version' => null,
        'charset' => null,
        'tables' => [],
    ];

    // Test connection
    $pdo->query("SELECT 1");
    $diagnostics['database']['connected'] = true;

    // Get MySQL version
    $version = $pdo->query("SELECT VERSION() as version")->fetch();
    $diagnostics['database']['version'] = $version['version'];

    // Get charset
    $charset = $pdo->query("SELECT @@character_set_database as charset")->fetch();
    $diagnostics['database']['charset'] = $charset['charset'];

    // Check critical tables
    $critical_tables = [
        'users', 'products', 'categories', 'orders', 'order_items',
        'cart_items', 'banners', 'settings', 'vouchers', 'reviews',
        'product_images', 'user_addresses', 'wallet_transactions',
        'commission_tiers', 'feedback', 'newsletter_subscribers',
        'newsletter_campaigns'
    ];

    foreach ($critical_tables as $table) {
        $exists = tableExists($pdo, $table);
        $count = $exists ? getTableCount($pdo, $table) : 0;
        $diagnostics['database']['tables'][$table] = [
            'exists' => $exists,
            'count' => $count
        ];

        if (!$exists) {
            $errors[] = "Table '$table' does NOT exist!";
        }
    }

} catch (Exception $e) {
    $diagnostics['database']['connected'] = false;
    $diagnostics['database']['error'] = $e->getMessage();
    $errors[] = "Database Connection Failed: " . $e->getMessage();
}

// ============================================
// 3. FILE SYSTEM & PERMISSIONS
// ============================================
$diagnostics['filesystem'] = [];

// Check upload directories
$upload_dirs = [
    'uploads' => __DIR__ . '/../uploads',
    'uploads/products' => __DIR__ . '/../uploads/products',
    'uploads/banners' => __DIR__ . '/../uploads/banners',
    'uploads/categories' => __DIR__ . '/../uploads/categories',
    'uploads/size-guides' => __DIR__ . '/../uploads/size-guides',
    'sessions' => __DIR__ . '/../sessions',
];

foreach ($upload_dirs as $name => $path) {
    $exists = file_exists($path);
    $writable = $exists && is_writable($path);
    $diagnostics['filesystem'][$name] = [
        'path' => $path,
        'exists' => $exists,
        'writable' => $writable,
        'permissions' => $exists ? substr(sprintf('%o', fileperms($path)), -4) : 'N/A'
    ];

    if (!$exists) {
        $errors[] = "Directory '$name' does NOT exist!";
    } elseif (!$writable) {
        $errors[] = "Directory '$name' is NOT writable!";
    }
}

// ============================================
// 4. DISK SPACE
// ============================================
$diagnostics['disk'] = [
    'total_space' => formatBytes(disk_total_space('/')),
    'free_space' => formatBytes(disk_free_space('/')),
    'used_space' => formatBytes(disk_total_space('/') - disk_free_space('/')),
    'free_percent' => round((disk_free_space('/') / disk_total_space('/')) * 100, 2) . '%',
];

// Warning if less than 10% free space
$free_percent = (disk_free_space('/') / disk_total_space('/')) * 100;
if ($free_percent < 10) {
    $warnings[] = "Disk space is low! Only {$free_percent}% free.";
}

// ============================================
// 5. COMPOSER VENDORS
// ============================================
$diagnostics['vendors'] = [];

// Check if vendor autoload exists
$vendor_autoload = __DIR__ . '/../vendor/autoload.php';
$diagnostics['vendors']['autoload_exists'] = file_exists($vendor_autoload);

if (!file_exists($vendor_autoload)) {
    $errors[] = "Composer vendor/autoload.php NOT found! Run 'composer install'";
}

// Check PHPMailer
try {
    $phpmailer_exists = class_exists('PHPMailer\PHPMailer\PHPMailer');
    $diagnostics['vendors']['phpmailer'] = $phpmailer_exists;
    if (!$phpmailer_exists) {
        $errors[] = "PHPMailer NOT installed!";
    }
} catch (Exception $e) {
    $diagnostics['vendors']['phpmailer'] = false;
    $errors[] = "PHPMailer Error: " . $e->getMessage();
}

// Check Barcode Generator
try {
    $barcode_exists = class_exists('Picqer\Barcode\BarcodeGeneratorHTML');
    $diagnostics['vendors']['barcode_generator'] = $barcode_exists;
    if (!$barcode_exists) {
        $warnings[] = "Barcode Generator NOT installed (optional)";
    }
} catch (Exception $e) {
    $diagnostics['vendors']['barcode_generator'] = false;
}

// ============================================
// 6. SESSION SYSTEM
// ============================================
$diagnostics['session'] = [
    'status' => session_status() === PHP_SESSION_ACTIVE ? 'Active' : 'Inactive',
    'save_path' => session_save_path(),
    'cookie_params' => session_get_cookie_params(),
    'current_session_id' => session_id(),
];

if (session_status() !== PHP_SESSION_ACTIVE) {
    $warnings[] = "Session is NOT active!";
}

// ============================================
// 7. CONFIGURATION CHECKS
// ============================================
$diagnostics['config'] = [
    'site_url' => SITE_URL,
    'site_name' => SITE_NAME,
    'site_email' => SITE_EMAIL,
    'upload_path' => UPLOAD_PATH,
    'upload_url' => UPLOAD_URL,
];

// ============================================
// 8. EMAIL CONFIGURATION (from settings table)
// ============================================
try {
    $email_settings = [];
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'smtp_%' OR setting_key LIKE 'email_%'");
    while ($row = $stmt->fetch()) {
        $email_settings[$row['setting_key']] = $row['setting_value'];
    }
    $diagnostics['email_config'] = $email_settings;

    if (empty($email_settings)) {
        $warnings[] = "Email settings NOT configured in database!";
    }
} catch (Exception $e) {
    $diagnostics['email_config'] = ['error' => $e->getMessage()];
}

// ============================================
// 9. PAYMENT GATEWAY (Midtrans)
// ============================================
try {
    $payment_settings = [];
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'midtrans_%'");
    while ($row = $stmt->fetch()) {
        // Mask sensitive keys
        $value = $row['setting_value'];
        if (strpos($row['setting_key'], 'key') !== false) {
            $value = substr($value, 0, 10) . '...' . substr($value, -5);
        }
        $payment_settings[$row['setting_key']] = $value;
    }
    $diagnostics['payment_config'] = $payment_settings;

    if (empty($payment_settings)) {
        $warnings[] = "Payment gateway NOT configured!";
    }
} catch (Exception $e) {
    $diagnostics['payment_config'] = ['error' => $e->getMessage()];
}

// ============================================
// 10. ERROR LOGS
// ============================================
$error_log_path = ini_get('error_log');
$diagnostics['error_log'] = [
    'path' => $error_log_path,
    'exists' => file_exists($error_log_path),
    'size' => file_exists($error_log_path) ? formatBytes(filesize($error_log_path)) : 'N/A',
    'recent_errors' => []
];

if (file_exists($error_log_path) && is_readable($error_log_path)) {
    $log_lines = file($error_log_path);
    $recent_lines = array_slice($log_lines, -20); // Last 20 lines
    $diagnostics['error_log']['recent_errors'] = $recent_lines;
}

// ============================================
// 11. SYSTEM USERS
// ============================================
try {
    $user_stats = $pdo->query("
        SELECT
            COUNT(*) as total_users,
            SUM(CASE WHEN is_verified = 1 THEN 1 ELSE 0 END) as verified_users,
            SUM(CASE WHEN role = 'admin' OR is_admin = 1 THEN 1 ELSE 0 END) as admin_users
        FROM users
    ")->fetch();
    $diagnostics['users'] = $user_stats;
} catch (Exception $e) {
    $diagnostics['users'] = ['error' => $e->getMessage()];
}

// ============================================
// SUMMARY
// ============================================
$status = 'HEALTHY';
if (count($errors) > 0) {
    $status = 'CRITICAL';
} elseif (count($warnings) > 0) {
    $status = 'WARNING';
}

include __DIR__ . '/includes/admin-header.php';
?>

<style>
.debug-container {
    max-width: 1400px;
    margin: 40px auto;
    padding: 0 30px;
}

.debug-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 40px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.debug-header h1 {
    margin: 0 0 10px 0;
    font-size: 36px;
}

.status-badge {
    display: inline-block;
    padding: 8px 20px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 14px;
    margin-top: 10px;
}

.status-healthy { background: #10b981; color: white; }
.status-warning { background: #f59e0b; color: white; }
.status-critical { background: #ef4444; color: white; }

.alerts {
    margin-bottom: 30px;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 10px;
    font-weight: 500;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border-left: 4px solid #ef4444;
}

.alert-warning {
    background: #fef3c7;
    color: #92400e;
    border-left: 4px solid #f59e0b;
}

.debug-section {
    background: white;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.debug-section h2 {
    margin: 0 0 20px 0;
    color: #1f2937;
    border-bottom: 2px solid #e5e7eb;
    padding-bottom: 10px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 15px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    padding: 12px;
    background: #f9fafb;
    border-radius: 6px;
}

.info-label {
    font-weight: 600;
    color: #6b7280;
}

.info-value {
    color: #1f2937;
    font-family: 'Courier New', monospace;
}

.status-icon {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-right: 8px;
}

.status-ok { background: #10b981; }
.status-fail { background: #ef4444; }

.table-status {
    max-height: 400px;
    overflow-y: auto;
}

.table-status table {
    width: 100%;
    border-collapse: collapse;
}

.table-status th,
.table-status td {
    padding: 10px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

.table-status th {
    background: #f9fafb;
    font-weight: 600;
    position: sticky;
    top: 0;
}

.error-log {
    background: #1f2937;
    color: #d1d5db;
    padding: 20px;
    border-radius: 8px;
    font-family: 'Courier New', monospace;
    font-size: 12px;
    max-height: 400px;
    overflow-y: auto;
}

.error-log div {
    padding: 4px 0;
    border-bottom: 1px solid #374151;
}

.btn-refresh {
    display: inline-block;
    padding: 12px 30px;
    background: #667eea;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s;
}

.btn-refresh:hover {
    background: #764ba2;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}
</style>

<div class="debug-container">
    <div class="debug-header">
        <h1>🔧 System Debug Panel</h1>
        <p>Complete system diagnostics for Dorve.id</p>
        <span class="status-badge status-<?php echo strtolower($status); ?>">
            <?php echo $status; ?>
        </span>
    </div>

    <?php if (count($errors) > 0): ?>
    <div class="alerts">
        <h3 style="color: #991b1b; margin-bottom: 10px;">❌ Critical Errors (<?php echo count($errors); ?>)</h3>
        <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (count($warnings) > 0): ?>
    <div class="alerts">
        <h3 style="color: #92400e; margin-bottom: 10px;">⚠️ Warnings (<?php echo count($warnings); ?>)</h3>
        <?php foreach ($warnings as $warning): ?>
        <div class="alert alert-warning"><?php echo htmlspecialchars($warning); ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- PHP Environment -->
    <div class="debug-section">
        <h2>🐘 PHP Environment</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">PHP Version:</span>
                <span class="info-value"><?php echo $diagnostics['php']['version']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Operating System:</span>
                <span class="info-value"><?php echo $diagnostics['php']['os']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Server:</span>
                <span class="info-value"><?php echo $diagnostics['php']['server_software']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Memory Limit:</span>
                <span class="info-value"><?php echo $diagnostics['php']['memory_limit']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Max Execution Time:</span>
                <span class="info-value"><?php echo $diagnostics['php']['max_execution_time']; ?>s</span>
            </div>
            <div class="info-item">
                <span class="info-label">Upload Max Size:</span>
                <span class="info-value"><?php echo $diagnostics['php']['upload_max_filesize']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">POST Max Size:</span>
                <span class="info-value"><?php echo $diagnostics['php']['post_max_size']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Timezone:</span>
                <span class="info-value"><?php echo $diagnostics['php']['timezone']; ?></span>
            </div>
        </div>

        <h3 style="margin-top: 30px; margin-bottom: 15px;">PHP Extensions</h3>
        <div class="info-grid">
            <?php foreach ($diagnostics['php']['extensions'] as $ext => $loaded): ?>
            <div class="info-item">
                <span class="info-label">
                    <span class="status-icon status-<?php echo $loaded ? 'ok' : 'fail'; ?>"></span>
                    <?php echo $ext; ?>
                </span>
                <span class="info-value"><?php echo $loaded ? 'Loaded' : 'NOT LOADED'; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Database -->
    <div class="debug-section">
        <h2>🗄️ Database Connection</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">
                    <span class="status-icon status-<?php echo $diagnostics['database']['connected'] ? 'ok' : 'fail'; ?>"></span>
                    Status:
                </span>
                <span class="info-value"><?php echo $diagnostics['database']['connected'] ? 'Connected' : 'DISCONNECTED'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Host:</span>
                <span class="info-value"><?php echo $diagnostics['database']['host']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Database:</span>
                <span class="info-value"><?php echo $diagnostics['database']['database']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">MySQL Version:</span>
                <span class="info-value"><?php echo $diagnostics['database']['version'] ?? 'N/A'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Charset:</span>
                <span class="info-value"><?php echo $diagnostics['database']['charset'] ?? 'N/A'; ?></span>
            </div>
        </div>

        <?php if ($diagnostics['database']['connected']): ?>
        <h3 style="margin-top: 30px; margin-bottom: 15px;">Database Tables</h3>
        <div class="table-status">
            <table>
                <thead>
                    <tr>
                        <th>Table Name</th>
                        <th>Status</th>
                        <th>Row Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($diagnostics['database']['tables'] as $table => $info): ?>
                    <tr>
                        <td><?php echo $table; ?></td>
                        <td>
                            <span class="status-icon status-<?php echo $info['exists'] ? 'ok' : 'fail'; ?>"></span>
                            <?php echo $info['exists'] ? 'Exists' : 'MISSING'; ?>
                        </td>
                        <td><?php echo $info['count']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- File System -->
    <div class="debug-section">
        <h2>📁 File System & Permissions</h2>
        <div class="table-status">
            <table>
                <thead>
                    <tr>
                        <th>Directory</th>
                        <th>Exists</th>
                        <th>Writable</th>
                        <th>Permissions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($diagnostics['filesystem'] as $name => $info): ?>
                    <tr>
                        <td><?php echo $name; ?></td>
                        <td>
                            <span class="status-icon status-<?php echo $info['exists'] ? 'ok' : 'fail'; ?>"></span>
                            <?php echo $info['exists'] ? 'Yes' : 'NO'; ?>
                        </td>
                        <td>
                            <span class="status-icon status-<?php echo $info['writable'] ? 'ok' : 'fail'; ?>"></span>
                            <?php echo $info['writable'] ? 'Yes' : 'NO'; ?>
                        </td>
                        <td><?php echo $info['permissions']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Disk Space -->
    <div class="debug-section">
        <h2>💾 Disk Space</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Total Space:</span>
                <span class="info-value"><?php echo $diagnostics['disk']['total_space']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Used Space:</span>
                <span class="info-value"><?php echo $diagnostics['disk']['used_space']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Free Space:</span>
                <span class="info-value"><?php echo $diagnostics['disk']['free_space']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Free Percentage:</span>
                <span class="info-value"><?php echo $diagnostics['disk']['free_percent']; ?></span>
            </div>
        </div>
    </div>

    <!-- Composer Vendors -->
    <div class="debug-section">
        <h2>📦 Composer Vendors</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">
                    <span class="status-icon status-<?php echo $diagnostics['vendors']['autoload_exists'] ? 'ok' : 'fail'; ?>"></span>
                    Autoload:
                </span>
                <span class="info-value"><?php echo $diagnostics['vendors']['autoload_exists'] ? 'Exists' : 'NOT FOUND'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">
                    <span class="status-icon status-<?php echo $diagnostics['vendors']['phpmailer'] ? 'ok' : 'fail'; ?>"></span>
                    PHPMailer:
                </span>
                <span class="info-value"><?php echo $diagnostics['vendors']['phpmailer'] ? 'Installed' : 'NOT INSTALLED'; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">
                    <span class="status-icon status-<?php echo $diagnostics['vendors']['barcode_generator'] ? 'ok' : 'fail'; ?>"></span>
                    Barcode Generator:
                </span>
                <span class="info-value"><?php echo $diagnostics['vendors']['barcode_generator'] ? 'Installed' : 'NOT INSTALLED'; ?></span>
            </div>
        </div>
    </div>

    <!-- Session System -->
    <div class="debug-section">
        <h2>🔐 Session System</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Session Status:</span>
                <span class="info-value"><?php echo $diagnostics['session']['status']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Save Path:</span>
                <span class="info-value"><?php echo $diagnostics['session']['save_path']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Session ID:</span>
                <span class="info-value"><?php echo substr($diagnostics['session']['current_session_id'], 0, 20) . '...'; ?></span>
            </div>
        </div>
    </div>

    <!-- Email Configuration -->
    <?php if (!empty($diagnostics['email_config'])): ?>
    <div class="debug-section">
        <h2>📧 Email Configuration</h2>
        <div class="info-grid">
            <?php foreach ($diagnostics['email_config'] as $key => $value): ?>
            <div class="info-item">
                <span class="info-label"><?php echo $key; ?>:</span>
                <span class="info-value"><?php echo htmlspecialchars($value); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Payment Configuration -->
    <?php if (!empty($diagnostics['payment_config'])): ?>
    <div class="debug-section">
        <h2>💳 Payment Gateway</h2>
        <div class="info-grid">
            <?php foreach ($diagnostics['payment_config'] as $key => $value): ?>
            <div class="info-item">
                <span class="info-label"><?php echo $key; ?>:</span>
                <span class="info-value"><?php echo htmlspecialchars($value); ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Users Stats -->
    <?php if (!isset($diagnostics['users']['error'])): ?>
    <div class="debug-section">
        <h2>👥 Users Statistics</h2>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Total Users:</span>
                <span class="info-value"><?php echo $diagnostics['users']['total_users']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Verified Users:</span>
                <span class="info-value"><?php echo $diagnostics['users']['verified_users']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Admin Users:</span>
                <span class="info-value"><?php echo $diagnostics['users']['admin_users']; ?></span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Error Log -->
    <?php if (!empty($diagnostics['error_log']['recent_errors'])): ?>
    <div class="debug-section">
        <h2>📝 Recent Error Log (Last 20 entries)</h2>
        <div class="error-log">
            <?php foreach ($diagnostics['error_log']['recent_errors'] as $line): ?>
            <div><?php echo htmlspecialchars($line); ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div style="text-align: center; margin: 40px 0;">
        <a href="?refresh=<?php echo time(); ?>" class="btn-refresh">🔄 Refresh Diagnostics</a>
    </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
