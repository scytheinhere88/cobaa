<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../includes/auth-check.php';

$page_title = 'Email Settings - Dorve Admin';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $smtp_host = $_POST['smtp_host'] ?? 'smtp.gmail.com';
    $smtp_port = $_POST['smtp_port'] ?? 587;
    $smtp_username = $_POST['smtp_username'] ?? '';
    $smtp_password = $_POST['smtp_password'] ?? '';
    $from_email = $_POST['from_email'] ?? 'noreply@dorve.id';
    $from_name = $_POST['from_name'] ?? 'Dorve.id';

    // Read current file
    $file_path = __DIR__ . '/../../includes/email-helper.php';
    $content = file_get_contents($file_path);

    // Replace SMTP settings
    $content = preg_replace(
        "/define\('SMTP_HOST', '.*?'\);/",
        "define('SMTP_HOST', '" . addslashes($smtp_host) . "');",
        $content
    );
    $content = preg_replace(
        "/define\('SMTP_PORT', \d+\);/",
        "define('SMTP_PORT', " . intval($smtp_port) . ");",
        $content
    );
    $content = preg_replace(
        "/define\('SMTP_USERNAME', '.*?'\);/",
        "define('SMTP_USERNAME', '" . addslashes($smtp_username) . "');",
        $content
    );
    $content = preg_replace(
        "/define\('SMTP_PASSWORD', '.*?'\);/",
        "define('SMTP_PASSWORD', '" . addslashes($smtp_password) . "');",
        $content
    );
    $content = preg_replace(
        "/define\('FROM_EMAIL', '.*?'\);/",
        "define('FROM_EMAIL', '" . addslashes($from_email) . "');",
        $content
    );
    $content = preg_replace(
        "/define\('FROM_NAME', '.*?'\);/",
        "define('FROM_NAME', '" . addslashes($from_name) . "');",
        $content
    );

    // Save file
    if (file_put_contents($file_path, $content)) {
        $success = "Email settings updated successfully!";
    } else {
        $error = "Failed to update email settings. Check file permissions.";
    }
}

// Get current settings
$current_host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
$current_port = defined('SMTP_PORT') ? SMTP_PORT : 587;
$current_username = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
$current_from_email = defined('FROM_EMAIL') ? FROM_EMAIL : 'noreply@dorve.id';
$current_from_name = defined('FROM_NAME') ? FROM_NAME : 'Dorve.id';

include __DIR__ . '/../includes/admin-header.php';
?>

<style>
.settings-container {
    /* max-width removed */
    margin: 0 auto;
}

.settings-card {
    background: white;
    border-radius: 12px;
    padding: 32px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    margin-bottom: 24px;
}

.settings-card h2 {
    margin: 0 0 24px 0;
    color: #1F2937;
    font-size: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #374151;
    font-size: 14px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #E5E7EB;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-group small {
    display: block;
    color: #6B7280;
    font-size: 13px;
    margin-top: 4px;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
}

.btn-secondary {
    background: #F3F4F6;
    color: #374151;
    border: 2px solid #E5E7EB;
}

.btn-secondary:hover {
    background: #E5E7EB;
}

.alert {
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 24px;
    font-size: 14px;
}

.alert-success {
    background: #D1FAE5;
    border: 2px solid #10B981;
    color: #065F46;
}

.alert-error {
    background: #FEE2E2;
    border: 2px solid #EF4444;
    color: #991B1B;
}

.info-box {
    background: #EFF6FF;
    border: 2px solid #3B82F6;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 24px;
}

.info-box h4 {
    margin: 0 0 8px 0;
    color: #1E40AF;
}

.info-box ul {
    margin: 8px 0 0 20px;
    color: #1E40AF;
    font-size: 13px;
    line-height: 1.8;
}

.preset-buttons {
    display: flex;
    gap: 12px;
    margin-bottom: 24px;
}

.preset-btn {
    padding: 10px 20px;
    background: #F3F4F6;
    border: 2px solid #E5E7EB;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s;
}

.preset-btn:hover {
    background: #E5E7EB;
    border-color: #667eea;
}
</style>

<div class="settings-container">
    <div class="settings-card">
        <h2>📧 Email & SMTP Settings</h2>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                ❌ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="info-box">
            <h4>📋 Quick Setup Presets</h4>
            <div class="preset-buttons">
                <button type="button" class="preset-btn" onclick="useGmailPreset()">
                    📧 Use Gmail (Current)
                </button>
                <button type="button" class="preset-btn" onclick="useDorvePreset()">
                    🏠 Use Dorve.id Email Server
                </button>
            </div>
        </div>

        <form method="POST">
            <div class="form-group">
                <label for="smtp_host">SMTP Host *</label>
                <input
                    type="text"
                    id="smtp_host"
                    name="smtp_host"
                    value="<?= htmlspecialchars($current_host) ?>"
                    required
                >
                <small>e.g., smtp.gmail.com, mail.dorve.id, or smtp.dorve.id</small>
            </div>

            <div class="form-group">
                <label for="smtp_port">SMTP Port *</label>
                <input
                    type="number"
                    id="smtp_port"
                    name="smtp_port"
                    value="<?= htmlspecialchars($current_port) ?>"
                    required
                >
                <small>Common ports: 587 (TLS), 465 (SSL), 25 (Plain)</small>
            </div>

            <div class="form-group">
                <label for="smtp_username">SMTP Username *</label>
                <input
                    type="text"
                    id="smtp_username"
                    name="smtp_username"
                    value="<?= htmlspecialchars($current_username) ?>"
                    required
                >
                <small>Usually your email address (e.g., noreply@dorve.id)</small>
            </div>

            <div class="form-group">
                <label for="smtp_password">SMTP Password *</label>
                <input
                    type="password"
                    id="smtp_password"
                    name="smtp_password"
                    placeholder="Enter SMTP password (not shown for security)"
                    required
                >
                <small>For Gmail: Use App Password. For cPanel: Use email password</small>
            </div>

            <div class="form-group">
                <label for="from_email">From Email *</label>
                <input
                    type="email"
                    id="from_email"
                    name="from_email"
                    value="<?= htmlspecialchars($current_from_email) ?>"
                    required
                >
                <small>Email address shown as sender (e.g., noreply@dorve.id)</small>
            </div>

            <div class="form-group">
                <label for="from_name">From Name *</label>
                <input
                    type="text"
                    id="from_name"
                    name="from_name"
                    value="<?= htmlspecialchars($current_from_name) ?>"
                    required
                >
                <small>Name shown as sender (e.g., Dorve.id)</small>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button type="submit" class="btn btn-primary">
                    💾 Save Settings
                </button>
                <button type="button" class="btn btn-secondary" onclick="testEmail()">
                    🧪 Send Test Email
                </button>
                <a href="/admin/newsletter/index.php" class="btn btn-secondary">
                    ← Back to Newsletter
                </a>
            </div>
        </form>
    </div>

    <div class="settings-card">
        <h2>📖 Setup Guide</h2>

        <div style="margin-bottom: 20px;">
            <h3 style="color: #374151; font-size: 16px; margin-bottom: 8px;">Option 1: Using Gmail</h3>
            <ul style="color: #6B7280; font-size: 14px; line-height: 1.8; margin-left: 20px;">
                <li>SMTP Host: <code>smtp.gmail.com</code></li>
                <li>SMTP Port: <code>587</code></li>
                <li>Username: Your Gmail address</li>
                <li>Password: Create <a href="https://myaccount.google.com/apppasswords" target="_blank" style="color: #667eea;">App Password</a></li>
                <li>Note: Gmail will show "via gmail.com" in inbox</li>
            </ul>
        </div>

        <div>
            <h3 style="color: #374151; font-size: 16px; margin-bottom: 8px;">Option 2: Using Dorve.id Email Hosting</h3>
            <ul style="color: #6B7280; font-size: 14px; line-height: 1.8; margin-left: 20px;">
                <li>Create email account in cPanel: <code>noreply@dorve.id</code></li>
                <li>SMTP Host: <code>mail.dorve.id</code> or <code>smtp.dorve.id</code></li>
                <li>SMTP Port: <code>587</code> (recommended)</li>
                <li>Username: <code>noreply@dorve.id</code></li>
                <li>Password: Your cPanel email password</li>
                <li>Benefits: Professional, no "via" label, better deliverability</li>
            </ul>
        </div>
    </div>
</div>

<script>
function useGmailPreset() {
    document.getElementById('smtp_host').value = 'smtp.gmail.com';
    document.getElementById('smtp_port').value = '587';
    document.getElementById('smtp_username').value = 'dorveofficial@gmail.com';
    document.getElementById('from_email').value = 'noreply@dorve.id';
    document.getElementById('from_name').value = 'Dorve.id';
    alert('Gmail preset loaded. Update password if needed.');
}

function useDorvePreset() {
    document.getElementById('smtp_host').value = 'mail.dorve.id';
    document.getElementById('smtp_port').value = '587';
    document.getElementById('smtp_username').value = 'noreply@dorve.id';
    document.getElementById('from_email').value = 'noreply@dorve.id';
    document.getElementById('from_name').value = 'Dorve.id';
    alert('Dorve.id email preset loaded. Make sure to:\n1. Create noreply@dorve.id in cPanel\n2. Enter the email password');
}

function testEmail() {
    const testEmail = prompt('Enter email address to send test to:');
    if (!testEmail) return;

    alert('Test email feature coming soon! For now, try sending a newsletter to test.');
}
</script>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
