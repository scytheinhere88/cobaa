<?php
/**
 * EMAIL DEBUG & TEST TOOL
 * Comprehensive email testing and debugging system
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/email-helper.php';

// Check if admin
if (!isLoggedIn() || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    die('Access Denied');
}

$test_result = null;
$debug_info = [];

// Collect debug information
$debug_info['PHPMailer Installed'] = class_exists('PHPMailer\PHPMailer\PHPMailer') ? '✅ YES' : '❌ NO';
$debug_info['USE_SMTP Enabled'] = defined('USE_SMTP') && USE_SMTP ? '✅ YES' : '❌ NO';
$debug_info['SMTP Host'] = defined('SMTP_HOST') ? SMTP_HOST : '❌ NOT DEFINED';
$debug_info['SMTP Port'] = defined('SMTP_PORT') ? SMTP_PORT : '❌ NOT DEFINED';
$debug_info['SMTP Username'] = defined('SMTP_USERNAME') ? SMTP_USERNAME : '❌ NOT DEFINED';
$debug_info['SMTP Password'] = defined('SMTP_PASSWORD') ? (SMTP_PASSWORD ? '✅ SET (' . strlen(SMTP_PASSWORD) . ' chars)' : '❌ EMPTY') : '❌ NOT DEFINED';
$debug_info['From Email'] = defined('FROM_EMAIL') ? FROM_EMAIL : '❌ NOT DEFINED';
$debug_info['From Name'] = defined('FROM_NAME') ? FROM_NAME : '❌ NOT DEFINED';
$debug_info['PHP mail() function'] = function_exists('mail') ? '✅ Available' : '❌ Not Available';
$debug_info['OpenSSL Extension'] = extension_loaded('openssl') ? '✅ Loaded' : '❌ Not Loaded';
$debug_info['Socket Extension'] = extension_loaded('sockets') ? '✅ Loaded' : '❌ Not Loaded';

// Handle test email submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test'])) {
    $test_email = trim($_POST['test_email'] ?? '');
    $test_type = $_POST['test_type'] ?? 'simple';

    if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
        $test_result = [
            'success' => false,
            'message' => 'Invalid email address'
        ];
    } else {
        try {
            switch ($test_type) {
                case 'verification':
                    $result = sendVerificationEmail(
                        $test_email,
                        'Test User',
                        SITE_URL . 'auth/verify-email.php?token=TEST_TOKEN_12345'
                    );
                    break;

                case 'password_reset':
                    $result = sendPasswordResetEmail(
                        $test_email,
                        'Test User',
                        SITE_URL . 'auth/reset-password.php?token=TEST_TOKEN_12345'
                    );
                    break;

                case 'simple':
                default:
                    $html = getEmailTemplate('Test Email', '
                        <h2 style="color: #111827; margin: 0 0 16px; font-size: 24px;">🎉 Test Email Berhasil!</h2>
                        <p style="color: #6B7280; line-height: 1.6; margin: 0 0 16px;">
                            Ini adalah test email dari sistem Dorve House. Jika Anda menerima email ini,
                            berarti konfigurasi email Anda sudah bekerja dengan baik!
                        </p>
                        <div style="background: #F0FDF4; padding: 16px; border-radius: 8px; border-left: 4px solid #10B981;">
                            <p style="margin: 0; color: #065F46; font-size: 14px;">
                                <strong>✓ Email system is working correctly!</strong><br>
                                Sent at: ' . date('Y-m-d H:i:s') . '
                            </p>
                        </div>
                    ');
                    $result = sendEmail($test_email, '✅ Test Email - Dorve House', $html);
                    break;
            }

            $test_result = [
                'success' => $result,
                'message' => $result ? '✅ Email sent successfully! Check your inbox.' : '❌ Failed to send email. Check error logs.'
            ];

        } catch (Exception $e) {
            $test_result = [
                'success' => false,
                'message' => '❌ Error: ' . $e->getMessage()
            ];
        }
    }
}

// Handle SMTP settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_smtp'])) {
    // Note: This will show instructions to manually update the file
    $update_instructions = true;
}

include __DIR__ . '/../includes/admin-header.php';
?>

<style>
    .test-email-container {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .debug-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .debug-card {
        background: white;
        padding: 24px;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .debug-card h3 {
        margin: 0 0 20px;
        font-size: 18px;
        color: #111827;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .debug-item {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid #F3F4F6;
    }

    .debug-item:last-child {
        border-bottom: none;
    }

    .debug-label {
        font-weight: 600;
        color: #374151;
        font-size: 14px;
    }

    .debug-value {
        font-size: 14px;
        color: #6B7280;
        text-align: right;
    }

    .alert {
        padding: 16px 20px;
        border-radius: 8px;
        margin-bottom: 24px;
        font-size: 14px;
        font-weight: 500;
    }

    .alert-success {
        background: #D1FAE5;
        color: #065F46;
        border-left: 4px solid #10B981;
    }

    .alert-error {
        background: #FEE2E2;
        color: #991B1B;
        border-left: 4px solid #EF4444;
    }

    .alert-warning {
        background: #FEF3C7;
        color: #92400E;
        border-left: 4px solid #F59E0B;
    }

    .alert-info {
        background: #DBEAFE;
        color: #1E40AF;
        border-left: 4px solid #3B82F6;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 8px;
        color: #374151;
    }

    .form-control {
        width: 100%;
        padding: 12px;
        border: 2px solid #E5E7EB;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .form-control:focus {
        border-color: #3B82F6;
        outline: none;
    }

    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        font-size: 14px;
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

    .status-good {
        color: #10B981;
        font-weight: 600;
    }

    .status-bad {
        color: #EF4444;
        font-weight: 600;
    }

    .code-block {
        background: #1F2937;
        color: #F9FAFB;
        padding: 20px;
        border-radius: 8px;
        font-family: 'Courier New', monospace;
        font-size: 13px;
        overflow-x: auto;
        margin: 16px 0;
    }
</style>

<div class="test-email-container">
    <h1 style="margin-bottom: 12px;">📧 Email System Debugger & Tester</h1>
    <p style="color: #6B7280; margin-bottom: 40px;">Comprehensive email testing and debugging tool for Dorve House</p>

    <?php if ($test_result): ?>
        <div class="alert <?php echo $test_result['success'] ? 'alert-success' : 'alert-error'; ?>">
            <?php echo htmlspecialchars($test_result['message']); ?>
        </div>
    <?php endif; ?>

    <?php if (!defined('USE_SMTP') || !USE_SMTP): ?>
        <div class="alert alert-warning">
            ⚠️ <strong>SMTP is DISABLED!</strong> The system is using PHP mail() function which may not work on your hosting.
            Enable SMTP in email-helper.php for reliable email delivery.
        </div>
    <?php endif; ?>

    <?php if (!class_exists('PHPMailer\PHPMailer\PHPMailer')): ?>
        <div class="alert alert-error">
            ❌ <strong>PHPMailer not installed!</strong> Run: <code>composer install</code>
        </div>
    <?php endif; ?>

    <div class="debug-grid">
        <!-- System Status Card -->
        <div class="debug-card">
            <h3>🔧 System Status</h3>
            <?php foreach ($debug_info as $label => $value): ?>
                <div class="debug-item">
                    <span class="debug-label"><?php echo $label; ?></span>
                    <span class="debug-value"><?php echo $value; ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Test Email Card -->
        <div class="debug-card">
            <h3>📨 Send Test Email</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="test_email" class="form-control"
                           placeholder="your@email.com" required
                           value="<?php echo htmlspecialchars($_POST['test_email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Email Type</label>
                    <select name="test_type" class="form-control">
                        <option value="simple">Simple Test Email</option>
                        <option value="verification">Verification Email</option>
                        <option value="password_reset">Password Reset Email</option>
                    </select>
                </div>

                <button type="submit" name="send_test" class="btn btn-primary" style="width: 100%;">
                    📧 Send Test Email
                </button>
            </form>
        </div>
    </div>

    <!-- SMTP Configuration Guide -->
    <div class="debug-card" style="margin-bottom: 24px;">
        <h3>⚙️ SMTP Configuration Status</h3>

        <?php if (defined('USE_SMTP') && USE_SMTP): ?>
            <div class="alert alert-success">
                ✅ SMTP is ENABLED and configured correctly!
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                ⚠️ SMTP is currently DISABLED. Follow the steps below to enable it:
            </div>

            <h4 style="margin: 24px 0 12px; color: #111827;">📝 Steps to Enable PHPMailer SMTP:</h4>

            <ol style="color: #374151; line-height: 1.8; padding-left: 20px;">
                <li>Open <code>/includes/email-helper.php</code></li>
                <li>Change line 8 from:
                    <div class="code-block">define('USE_SMTP', false);</div>
                    to:
                    <div class="code-block">define('USE_SMTP', true);</div>
                </li>
                <li>Save the file and refresh this page</li>
                <li>Test email sending using the form above</li>
            </ol>

            <h4 style="margin: 24px 0 12px; color: #111827;">📋 Current SMTP Settings:</h4>
            <div style="background: #F9FAFB; padding: 16px; border-radius: 8px; font-size: 13px; color: #374151;">
                <strong>Host:</strong> <?php echo SMTP_HOST; ?><br>
                <strong>Port:</strong> <?php echo SMTP_PORT; ?><br>
                <strong>Username:</strong> <?php echo SMTP_USERNAME; ?><br>
                <strong>Password:</strong> <?php echo SMTP_PASSWORD ? '✓ Set (' . strlen(SMTP_PASSWORD) . ' characters)' : '✗ Not set'; ?><br>
                <strong>From Email:</strong> <?php echo FROM_EMAIL; ?><br>
                <strong>From Name:</strong> <?php echo FROM_NAME; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Error Logs -->
    <div class="debug-card">
        <h3>📋 Recent Email Logs</h3>
        <p style="color: #6B7280; margin-bottom: 16px;">Check your PHP error logs for email-related messages:</p>

        <div class="code-block">
# Look for these messages in your error log:
✅ Email sent via SMTP to: user@example.com
❌ Failed to send email via SMTP to: user@example.com
✅ Email sent via mail() to: user@example.com
❌ Failed to send email via mail() to: user@example.com

# Common error locations:
- /var/log/php-errors.log
- /var/log/apache2/error.log
- Check your hosting control panel logs
        </div>

        <div class="alert alert-info" style="margin-top: 16px;">
            💡 <strong>Tip:</strong> Email logs are written to PHP error_log with timestamps.
            Use the test button above to generate new logs and verify email delivery.
        </div>
    </div>

    <!-- Troubleshooting Guide -->
    <div class="debug-card">
        <h3>🔍 Troubleshooting Guide</h3>

        <div style="margin-bottom: 24px;">
            <h4 style="color: #EF4444; margin-bottom: 12px;">❌ Email not sending?</h4>
            <ul style="color: #374151; line-height: 1.8; padding-left: 20px;">
                <li>Verify SMTP credentials are correct</li>
                <li>Check if Gmail "Less secure app access" is enabled (or use App Password)</li>
                <li>Verify firewall allows outbound connections on port 587</li>
                <li>Check error logs for detailed error messages</li>
                <li>Try using port 465 with SSL instead of 587 with TLS</li>
            </ul>
        </div>

        <div style="margin-bottom: 24px;">
            <h4 style="color: #F59E0B; margin-bottom: 12px;">⚠️ Emails going to spam?</h4>
            <ul style="color: #374151; line-height: 1.8; padding-left: 20px;">
                <li>Use a domain email (e.g., noreply@dorve.id) instead of Gmail</li>
                <li>Configure SPF, DKIM, and DMARC records for your domain</li>
                <li>Ensure FROM email matches your domain</li>
                <li>Avoid spam trigger words in subject/body</li>
            </ul>
        </div>

        <div>
            <h4 style="color: #10B981; margin-bottom: 12px;">✅ Best Practices</h4>
            <ul style="color: #374151; line-height: 1.8; padding-left: 20px;">
                <li>Always use SMTP instead of mail() function</li>
                <li>Use Gmail App Passwords instead of regular passwords</li>
                <li>Enable error logging to track email issues</li>
                <li>Test email sending after any configuration changes</li>
                <li>Monitor bounce rates and spam complaints</li>
            </ul>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
