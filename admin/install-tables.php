<?php
/**
 * DORVE.ID - Auto Table Installer
 * Run once: https://dorve.id/admin/install-tables.php
 * DELETE after running!
 */
require_once __DIR__ . '/../config.php';
if (!isAdmin()) { echo 'Access denied'; exit; }

ini_set('display_errors', 1);
error_reporting(E_ALL);

$results = [];
$errors  = [];

function createTable($pdo, $name, $sql, &$results, &$errors) {
    try {
        $pdo->exec($sql);
        $results[] = "✅ $name";
    } catch (PDOException $e) {
        $errors[] = "❌ $name: " . $e->getMessage();
    }
}

// ── 1. CONTACT MESSAGES ──────────────────────────────────────
createTable($pdo, 'contact_messages', "
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    is_read TINYINT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
)", $results, $errors);

// ── 2. NEWSLETTER CAMPAIGN LOGS ──────────────────────────────
createTable($pdo, 'newsletter_campaign_logs', "
CREATE TABLE IF NOT EXISTS newsletter_campaign_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT NOT NULL,
    subscriber_id INT,
    email VARCHAR(150),
    status ENUM('sent','failed','bounced') DEFAULT 'sent',
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    error_message TEXT,
    INDEX idx_campaign (campaign_id),
    INDEX idx_status (status)
)", $results, $errors);

// ── 3. CMS PAGES ─────────────────────────────────────────────
createTable($pdo, 'cms_pages', "
CREATE TABLE IF NOT EXISTS cms_pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    content LONGTEXT,
    meta_title VARCHAR(200),
    meta_description TEXT,
    status ENUM('published','draft') DEFAULT 'draft',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_status (status)
)", $results, $errors);

// ── 4. BANK ACCOUNTS ─────────────────────────────────────────
createTable($pdo, 'bank_accounts', "
CREATE TABLE IF NOT EXISTS bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(100) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    account_name VARCHAR(100) NOT NULL,
    is_active TINYINT DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)", $results, $errors);

// ── 5. PRINT BATCHES ─────────────────────────────────────────
createTable($pdo, 'print_batches', "
CREATE TABLE IF NOT EXISTS print_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_code VARCHAR(50) UNIQUE,
    total_orders INT DEFAULT 0,
    printed_by INT,
    printed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    INDEX idx_code (batch_code)
)", $results, $errors);

createTable($pdo, 'print_batch_orders', "
CREATE TABLE IF NOT EXISTS print_batch_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id INT NOT NULL,
    order_id INT NOT NULL,
    printed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_batch (batch_id),
    INDEX idx_order (order_id)
)", $results, $errors);

// ── 6. REVIEW MEDIA ──────────────────────────────────────────
createTable($pdo, 'review_media', "
CREATE TABLE IF NOT EXISTS review_media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    media_url VARCHAR(500) NOT NULL,
    media_type ENUM('image','video') DEFAULT 'image',
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_review (review_id)
)", $results, $errors);

// ── 7. ACTIVITY LOGS ─────────────────────────────────────────
createTable($pdo, 'activity_logs', "
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100),
    description TEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
)", $results, $errors);

// ── 8. BITESHIP TABLES ───────────────────────────────────────
createTable($pdo, 'biteship_shipments', "
CREATE TABLE IF NOT EXISTS biteship_shipments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    biteship_order_id VARCHAR(100),
    waybill_id VARCHAR(100),
    courier_code VARCHAR(50),
    courier_service VARCHAR(100),
    tracking_status VARCHAR(100),
    estimated_delivery VARCHAR(100),
    shipper_name VARCHAR(100),
    origin_address TEXT,
    destination_address TEXT,
    raw_response LONGTEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order (order_id),
    INDEX idx_waybill (waybill_id)
)", $results, $errors);

createTable($pdo, 'biteship_webhook_logs', "
CREATE TABLE IF NOT EXISTS biteship_webhook_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(100),
    order_id INT,
    waybill_id VARCHAR(100),
    status VARCHAR(100),
    payload LONGTEXT,
    processed TINYINT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order (order_id),
    INDEX idx_event (event_type)
)", $results, $errors);

// ── 9. WALLET TABLES ─────────────────────────────────────────
createTable($pdo, 'wallet_transactions', "
CREATE TABLE IF NOT EXISTS wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('credit','debit','refund','bonus') DEFAULT 'credit',
    amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    balance_after DECIMAL(15,2) DEFAULT 0,
    description VARCHAR(500),
    reference_id VARCHAR(100),
    reference_type VARCHAR(50),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_type (type),
    INDEX idx_created (created_at)
)", $results, $errors);

createTable($pdo, 'wallet_topups', "
CREATE TABLE IF NOT EXISTS wallet_topups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    payment_method VARCHAR(50),
    payment_reference VARCHAR(200),
    status ENUM('pending','success','failed') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_status (status)
)", $results, $errors);

// ── 10. USER VOUCHERS ────────────────────────────────────────
createTable($pdo, 'user_vouchers', "
CREATE TABLE IF NOT EXISTS user_vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    voucher_id INT NOT NULL,
    assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME,
    UNIQUE KEY uniq_user_voucher (user_id, voucher_id),
    INDEX idx_user (user_id),
    INDEX idx_voucher (voucher_id)
)", $results, $errors);

createTable($pdo, 'voucher_usage', "
CREATE TABLE IF NOT EXISTS voucher_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voucher_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT,
    used_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    discount_amount DECIMAL(15,2) DEFAULT 0,
    INDEX idx_voucher (voucher_id),
    INDEX idx_user (user_id),
    INDEX idx_order (order_id)
)", $results, $errors);

// ── 11. PRODUCT REVIEWS ──────────────────────────────────────
createTable($pdo, 'product_reviews', "
CREATE TABLE IF NOT EXISTS product_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT,
    rating TINYINT NOT NULL DEFAULT 5,
    title VARCHAR(200),
    review TEXT,
    is_approved TINYINT DEFAULT 0,
    is_featured TINYINT DEFAULT 0,
    helpful_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product (product_id),
    INDEX idx_user (user_id),
    INDEX idx_approved (is_approved),
    INDEX idx_rating (rating)
)", $results, $errors);

// ── 12. PAYMENT BANKS ────────────────────────────────────────
createTable($pdo, 'payment_banks', "
CREATE TABLE IF NOT EXISTS payment_banks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_code VARCHAR(20) NOT NULL,
    bank_name VARCHAR(100) NOT NULL,
    account_number VARCHAR(50),
    account_name VARCHAR(100),
    logo_url VARCHAR(500),
    is_active TINYINT DEFAULT 1,
    sort_order INT DEFAULT 0,
    INDEX idx_code (bank_code)
)", $results, $errors);

// ── 13. ADD MISSING COLUMNS (safe upgrades) ──────────────────
$column_upgrades = [
    ["ALTER TABLE users ADD COLUMN IF NOT EXISTS wallet_balance DECIMAL(15,2) DEFAULT 0", "users.wallet_balance"],
    ["ALTER TABLE users ADD COLUMN IF NOT EXISTS referral_code VARCHAR(20)", "users.referral_code"],
    ["ALTER TABLE users ADD COLUMN IF NOT EXISTS referred_by INT", "users.referred_by"],
    ["ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT DEFAULT 0", "users.is_admin"],
    ["ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT", "orders.notes"],
    ["ALTER TABLE orders ADD COLUMN IF NOT EXISTS shipping_cost DECIMAL(15,2) DEFAULT 0", "orders.shipping_cost"],
    ["ALTER TABLE products ADD COLUMN IF NOT EXISTS is_featured TINYINT DEFAULT 0", "products.is_featured"],
    ["ALTER TABLE products ADD COLUMN IF NOT EXISTS is_best_seller TINYINT DEFAULT 0", "products.is_best_seller"],
    ["ALTER TABLE products ADD COLUMN IF NOT EXISTS is_new_collection TINYINT DEFAULT 0", "products.is_new_collection"],
];

foreach ($column_upgrades as [$sql, $label]):
    try {
        $pdo->exec($sql);
        $results[] = "✅ column $label";
    } catch (PDOException $e) {
        // Column might already exist — not always an error
        if (strpos($e->getMessage(), 'Duplicate') === false) {
            $errors[] = "⚠️ column $label: " . $e->getMessage();
        } else {
            $results[] = "✅ column $label (already exists)";
        }
    }
endforeach;

// ── DEFAULT SETTINGS ─────────────────────────────────────────
try {
    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    $defaults = [
        ['site_name',    'Dorve.id'],
        ['site_email',   'cs@dorve.id'],
        ['site_phone',   '+62813-7737-8859'],
        ['free_shipping_min', '500000'],
        ['midtrans_mode', 'sandbox'],
    ];
    foreach ($defaults as $d) $stmt->execute($d);
    $results[] = "✅ Default settings seeded";
} catch (PDOException $e) {
    $errors[] = "⚠️ settings seed: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Install Tables — Dorve.id</title>
<style>body{font-family:Inter,sans-serif;max-width:800px;margin:40px auto;padding:0 20px;background:#faf7f4}
h1{font-family:'Playfair Display',serif;color:#1a1a1a;margin-bottom:4px}
.card{background:#fff;border-radius:12px;padding:24px;margin:20px 0;border:1px solid #eee}
.success{color:#059669;font-size:14px;line-height:1.9} .error{color:#dc2626;font-size:14px;line-height:1.9}
.warn{background:#fef9c3;border:1px solid #fbbf24;border-radius:8px;padding:12px 16px;margin-top:16px;font-size:13px}
</style></head><body>
<h1>🛠 Dorve.id — Table Installer</h1>
<p style="color:#6f6f6f;font-size:13px">Auto-creating missing tables and columns.</p>

<div class="card">
    <h3 style="margin-top:0">Results (<?= count($results) ?> OK, <?= count($errors) ?> issues)</h3>
    <div class="success"><?= implode('<br>', $results) ?></div>
    <?php if ($errors): ?>
    <div style="margin-top:16px" class="error"><?= implode('<br>', $errors) ?></div>
    <?php endif; ?>
</div>

<div class="warn">
    ⚠️ <strong>IMPORTANT:</strong> Delete this file immediately after running!<br>
    <code>public_html/admin/install-tables.php</code>
</div>

<p style="margin-top:20px">
    <a href="/admin/" style="display:inline-block;padding:10px 22px;background:#1a1a1a;color:#fff;border-radius:8px;text-decoration:none;font-weight:600">
        → Kembali ke Admin Panel
    </a>
</p>
</body></html>
