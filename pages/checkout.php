<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$user = getCurrentUser();
$userId = $_SESSION['user_id'];

// Get user's saved addresses
$stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$userId]);
$savedAddresses = $stmt->fetchAll();

// Get cart items with discount
$stmt = $pdo->prepare("SELECT ci.*, p.name, p.price, p.discount_percent,
                       500 as weight,
                       pv.size, pv.color,
                       COALESCE(pi.image_path, p.image) as image_path
                       FROM cart_items ci
                       JOIN products p ON ci.product_id = p.id
                       LEFT JOIN product_variants pv ON ci.variant_id = pv.id
                       LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                       WHERE ci.user_id = ?");
$stmt->execute([$userId]);
$cart_items = $stmt->fetchAll();

// Redirect if cart is empty
if (empty($cart_items)) {
    $_SESSION['error_message'] = 'Your cart is empty!';
    redirect('/pages/cart.php');
}

// Add stock validation and calculate subtotal with discount
$subtotal = 0;
$has_stock_issues = false;
$stock_error_message = '';

foreach ($cart_items as &$item) {
    // Get available stock
    if ($item['variant_id']) {
        $stmt = $pdo->prepare("SELECT stock FROM product_variants WHERE id = ? AND is_active = 1");
        $stmt->execute([$item['variant_id']]);
        $variant = $stmt->fetch();
        $item['available_stock'] = $variant['stock'] ?? 0;
    } else {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(stock), 0) as total_stock
                               FROM product_variants
                               WHERE product_id = ? AND is_active = 1");
        $stmt->execute([$item['product_id']]);
        $result = $stmt->fetch();
        $item['available_stock'] = $result['total_stock'] ?? 0;
    }

    // Check stock
    if ($item['available_stock'] <= 0) {
        $has_stock_issues = true;
        $stock_error_message = 'Beberapa produk di keranjang Anda sudah habis stocknya.';
    } elseif ($item['qty'] > $item['available_stock']) {
        $has_stock_issues = true;
        $stock_error_message = 'Kuantitas beberapa produk melebihi stock yang tersedia.';
    }

    $item_price = calculateDiscount($item['price'], $item['discount_percent']);
    $item_subtotal = $item_price * $item['qty'];
    $subtotal += $item_subtotal;

}


// Prepare clean cart items for API (strip HTML tags AND special chars)
$cart_items_clean = array_map(function($item) {
    // ULTRA CLEAN: Remove HTML, decode entities, remove special chars
    $clean_name = strip_tags($item['name']);
    $clean_name = html_entity_decode($clean_name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $clean_name = preg_replace('/[^\w\s\-]/u', '', $clean_name); // Keep only letters, numbers, spaces, dashes
    $clean_name = trim($clean_name);
    $clean_name = empty($clean_name) ? 'Fashion Item' : $clean_name;

    return [
        'product_id' => $item['product_id'],
        'variant_id' => $item['variant_id'],
        'name' => $clean_name,
        'price' => $item['price'],
        'discount_percent' => $item['discount_percent'],
        'qty' => $item['qty'],
        'weight' => $item['weight'],
        'size' => $item['size'] ?? null,
        'color' => $item['color'] ?? null
    ];
}, $cart_items);

// Redirect back to cart if stock issues
if ($has_stock_issues) {
    $_SESSION['error_message'] = $stock_error_message . ' Silakan periksa keranjang Anda.';
    redirect('/pages/cart.php');
}

try {
    $stmt = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY display_order");
    $payment_methods = $stmt->fetchAll();
} catch (Exception $e) {
    $payment_methods = [];
}

$payment_enabled = [];
foreach ($payment_methods as $method) {
    $payment_enabled[$method['type']] = true;
}

$payment_settings = null;
try {
    $stmt = $pdo->query("SELECT * FROM payment_gateway_settings WHERE is_active = 1");
    $gateway_settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($gateway_settings as $gateway) {
        $payment_enabled[$gateway['gateway_name']] = true;
        if ($gateway['gateway_name'] === 'midtrans') {
            $payment_settings = $gateway;
            // Define Midtrans constants for use in script tags
            if (!defined('MIDTRANS_CLIENT_KEY')) {
                define('MIDTRANS_CLIENT_KEY', $gateway['client_key'] ?? '');
            }
            if (!defined('MIDTRANS_SERVER_KEY')) {
                define('MIDTRANS_SERVER_KEY', $gateway['server_key'] ?? '');
            }
        }
    }
} catch (Exception $e) {
    // Gateway settings not available
    // Define empty constants to prevent errors
    if (!defined('MIDTRANS_CLIENT_KEY')) {
        define('MIDTRANS_CLIENT_KEY', '');
    }
}

// Get available bank accounts for display
$available_banks = [];
try {
    $stmt = $pdo->query("SELECT bank_name, account_number, account_name FROM bank_accounts WHERE is_active = 1 ORDER BY display_order ASC LIMIT 3");
    $available_banks = $stmt->fetchAll();
} catch (Exception $e) {
    // Bank accounts table not available yet
}

$page_title = 'Checkout - Selesaikan Pembayaran | Dorve House';
$page_description = 'Checkout pesanan baju wanita Anda dengan aman. Pilih metode pembayaran: transfer bank, e-wallet, COD. Gratis ongkir min Rp500.000.';
include __DIR__ . '/../includes/header.php';
?>

<style>
/* ================================================================
   ULTIMATE PROFESSIONAL CHECKOUT DESIGN 2026
   Modern, Clean, Fully Responsive, Production Ready
   ================================================================ */

* { box-sizing: border-box; margin: 0; padding: 0; }

/* Main Container */
.checkout-wrapper {
    max-width: 1400px;
    margin: 100px auto 80px;
    padding: 0 40px;
    display: grid;
    grid-template-columns: 1fr 420px;
    gap: 60px;
    align-items: flex-start;
}

/* LEFT SIDE - CHECKOUT FORM */
.checkout-form-area {
    width: 100%;
}

.checkout-main-title {
    font-family: 'Playfair Display', serif;
    font-size: 48px;
    font-weight: 700;
    margin-bottom: 16px;
    color: #1F2937;
    line-height: 1.2;
}

.checkout-subtitle {
    font-size: 17px;
    color: #6B7280;
    margin-bottom: 48px;
    line-height: 1.6;
}

/* Form Sections */
.form-section-box {
    background: white;
    border-radius: 20px;
    padding: 40px;
    margin-bottom: 32px;
    border: 1px solid #E5E7EB;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.form-section-box:hover {
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.08);
    transform: translateY(-4px);
}

.section-title {
    font-size: 24px;
    font-weight: 700;
    color: #1F2937;
    margin-bottom: 32px;
    display: flex;
    align-items: center;
    gap: 16px;
}

.section-title::before {
    content: '';
    width: 5px;
    height: 32px;
    background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
    border-radius: 3px;
}

/* Form Elements */
.form-group {
    margin-bottom: 24px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 10px;
}

.form-group label .required {
    color: #EF4444;
    margin-left: 4px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 16px 20px;
    border: 2px solid #E5E7EB;
    border-radius: 12px;
    font-size: 15px;
    font-family: 'Inter', sans-serif;
    background: #F9FAFB;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #667EEA;
    background: white;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.form-group textarea {
    min-height: 120px;
    resize: vertical;
}

/* Enhanced Select Dropdown */
.form-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23667EEA' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 20px;
    padding-right: 45px;
}

.form-select:hover {
    border-color: #667EEA;
    background-color: white;
}

/* Postal Code Field */
#postal-code {
    font-family: 'Courier New', monospace;
    font-size: 16px;
    font-weight: 600;
    letter-spacing: 2px;
    text-align: center;
}

#postal-code:focus {
    transform: scale(1.02);
}

/* Input Success State */
.form-group input.success,
.form-group textarea.success {
    border-color: #10b981 !important;
    background: #f0fdf4 !important;
}

.form-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* Shipping/Payment Option Cards - PROFESSIONAL LUXURY */
.option-card {
    display: flex;
    align-items: center;
    padding: 24px 28px;
    border: 2px solid #E5E7EB;
    border-radius: 16px;
    margin-bottom: 16px;
    cursor: pointer;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    background: white;
    position: relative;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.option-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 0;
    height: 100%;
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%);
    transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 0;
}

.option-card:hover::before {
    width: 100%;
}

.option-card:hover {
    border-color: #667EEA;
    transform: translateX(6px) translateY(-2px);
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.2);
}

.option-card.selected {
    border-color: #667EEA;
    border-width: 3px;
    background: linear-gradient(135deg, #F3F4FF 0%, #E8EBFF 100%);
    box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.8);
    transform: translateX(6px);
}

.option-card.selected::after {
    content: '✓';
    position: absolute;
    top: 12px;
    right: 12px;
    width: 28px;
    height: 28px;
    background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 14px;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
}

.option-card input[type="radio"] {
    width: 24px;
    height: 24px;
    margin-right: 20px;
    cursor: pointer;
    flex-shrink: 0;
    accent-color: #667EEA;
    position: relative;
    z-index: 1;
}

.option-card-content {
    flex: 1;
    position: relative;
    z-index: 1;
}

.option-card-name {
    font-size: 17px;
    font-weight: 700;
    color: #1F2937;
    margin-bottom: 6px;
    line-height: 1.3;
    letter-spacing: -0.01em;
}

.option-card.selected .option-card-name {
    color: #4338CA;
}

.option-card-desc {
    font-size: 14px;
    color: #6B7280;
    line-height: 1.6;
    margin-top: 4px;
}

.option-card.selected .option-card-desc {
    color: #4338CA;
    font-weight: 500;
}

.option-card-price {
    font-size: 20px;
    font-weight: 800;
    color: #667EEA;
    margin-left: 16px;
    flex-shrink: 0;
    position: relative;
    z-index: 1;
    letter-spacing: -0.02em;
}

.option-card.selected .option-card-price {
    color: #4338CA;
    font-size: 22px;
}

.option-card.disabled {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}

/* Loading State */
.loading-state {
    text-align: center;
    padding: 60px 20px;
    color: #6B7280;
}

.spinner {
    width: 48px;
    height: 48px;
    border: 5px solid #E5E7EB;
    border-top-color: #667EEA;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* RIGHT SIDE - ORDER SUMMARY */
.order-summary-sidebar {
    background: linear-gradient(135deg, #1A1A1A 0%, #2D2D2D 100%);
    border-radius: 24px;
    padding: 40px;
    color: white;
    position: sticky;
    top: 120px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
}

.summary-title {
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 32px;
    color: white;
}

.cart-items-list {
    margin-bottom: 32px;
    padding-bottom: 24px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
}

.cart-item-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 16px;
    font-size: 15px;
    color: rgba(255, 255, 255, 0.9);
}

.cart-item-name {
    flex: 1;
}

.cart-item-price {
    font-weight: 600;
    color: white;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    margin-bottom: 16px;
    font-size: 15px;
    padding-bottom: 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.summary-line-label {
    color: rgba(255, 255, 255, 0.8);
}

.summary-line-value {
    font-weight: 600;
    color: white;
}

/* Voucher Section in Summary */
.voucher-section-summary {
    margin: 28px 0;
    padding: 24px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 14px;
    border: 2px dashed rgba(255, 255, 255, 0.2);
}

.btn-open-voucher {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.btn-open-voucher:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.5);
}

#applied-vouchers-container {
    margin-top: 16px;
}

.applied-voucher {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 16px;
    background: rgba(16, 185, 129, 0.2);
    border-radius: 10px;
    margin-bottom: 8px;
    font-size: 14px;
}

.applied-voucher .code {
    font-weight: 700;
    font-family: 'Courier New', monospace;
    color: #10B981;
    font-size: 15px;
}

.remove-voucher {
    color: #EF4444;
    cursor: pointer;
    font-size: 20px;
    font-weight: 700;
    transition: all 0.2s;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(239, 68, 68, 0.1);
}

.remove-voucher:hover {
    background: rgba(239, 68, 68, 0.3);
    transform: scale(1.1);
}

/* Total Price */
.summary-total {
    display: flex;
    justify-content: space-between;
    padding-top: 28px;
    margin-top: 28px;
    border-top: 2px solid rgba(255, 255, 255, 0.2);
    font-family: 'Playfair Display', serif;
    font-size: 32px;
    font-weight: 700;
    color: white;
}

/* ULTIMATE CHECKOUT BUTTON */
.btn-place-order {
    width: 100%;
    padding: 22px;
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    color: white;
    border: none;
    border-radius: 16px;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 32px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 8px 24px rgba(16, 185, 129, 0.3);
    text-transform: uppercase;
    letter-spacing: 1px;
    position: relative;
    overflow: hidden;
}

.btn-place-order::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.3);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.btn-place-order:hover::before {
    width: 400px;
    height: 400px;
}

.btn-place-order:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 40px rgba(16, 185, 129, 0.5);
}

.btn-place-order:active {
    transform: translateY(-2px);
}

.btn-place-order:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

/* VOUCHER MODAL - SUPER PREMIUM */
.voucher-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.75);
    backdrop-filter: blur(12px);
    animation: fadeIn 0.3s;
    align-items: center;
    justify-content: center;
}

.voucher-modal.show {
    display: flex;
}

.voucher-modal-content {
    background: white;
    border-radius: 28px;
    max-width: 920px;
    width: 92%;
    max-height: 88vh;
    overflow-y: auto;
    box-shadow: 0 24px 72px rgba(0, 0, 0, 0.4);
    animation: slideUp 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(50px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.voucher-modal-header {
    padding: 36px;
    background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
    color: white;
    border-radius: 28px 28px 0 0;
    position: sticky;
    top: 0;
    z-index: 10;
}

.voucher-modal-header h2 {
    font-size: 36px;
    font-weight: 700;
    margin-bottom: 10px;
}

.voucher-modal-header p {
    font-size: 16px;
    opacity: 0.95;
}

.close-modal {
    position: absolute;
    right: 28px;
    top: 28px;
    font-size: 36px;
    cursor: pointer;
    color: white;
    transition: all 0.3s;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.15);
}

.close-modal:hover {
    background: rgba(255, 255, 255, 0.25);
    transform: rotate(90deg) scale(1.1);
}

.voucher-modal-body {
    padding: 40px;
}

.voucher-type-section {
    margin-bottom: 48px;
}

.voucher-type-title {
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 24px;
    color: #1F2937;
    display: flex;
    align-items: center;
    gap: 12px;
}

.vouchers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.voucher-card-mini {
    background: white;
    border: 2px solid #E5E7EB;
    border-radius: 16px;
    padding: 24px;
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}

.voucher-card-mini::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, #667EEA, #764BA2);
    opacity: 0;
    transition: opacity 0.3s;
}

.voucher-card-mini:hover {
    border-color: #667EEA;
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.2);
    transform: translateY(-4px);
}

.voucher-card-mini:hover::before {
    opacity: 1;
}

.voucher-card-mini.selected {
    border-color: #10B981;
    background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
    box-shadow: 0 8px 24px rgba(16, 185, 129, 0.3);
}

.voucher-card-mini.selected::before {
    background: linear-gradient(90deg, #10B981, #059669);
    opacity: 1;
}

.voucher-card-mini.selected::after {
    content: '✓';
    position: absolute;
    top: 16px;
    right: 16px;
    width: 32px;
    height: 32px;
    background: #10B981;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 18px;
}

.voucher-code-mini {
    font-family: 'Courier New', monospace;
    font-size: 18px;
    font-weight: 700;
    color: #667EEA;
    margin-bottom: 8px;
}

.voucher-card-mini.selected .voucher-code-mini {
    color: #10B981;
}

.voucher-name-mini {
    font-size: 15px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 16px;
}

.voucher-value-mini {
    font-size: 20px;
    font-weight: 700;
    color: #1F2937;
    margin-bottom: 12px;
}

.voucher-condition-mini {
    font-size: 13px;
    color: #6B7280;
    margin-bottom: 6px;
}

.voucher-modal-footer {
    padding: 28px 40px;
    background: #F9FAFB;
    border-top: 1px solid #E5E7EB;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    bottom: 0;
}

.selected-count {
    font-size: 16px;
    color: #6B7280;
    font-weight: 600;
}

.btn-apply-vouchers {
    padding: 14px 36px;
    background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-apply-vouchers:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
}

/* Bank Transfer Modal */
.bank-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    backdrop-filter: blur(12px);
    align-items: center;
    justify-content: center;
}

.bank-modal.show {
    display: flex;
}

.bank-modal-content {
    background: white;
    border-radius: 28px;
    max-width: 600px;
    width: 92%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 24px 72px rgba(0, 0, 0, 0.5);
    animation: slideUp 0.5s;
}

.bank-modal-header {
    padding: 36px;
    background: linear-gradient(135deg, #1A1A1A 0%, #2D2D2D 100%);
    color: white;
    border-radius: 28px 28px 0 0;
    text-align: center;
}

.bank-modal-header h2 {
    font-size: 32px;
    font-weight: 700;
    margin-bottom: 12px;
}

.bank-modal-body {
    padding: 40px;
}

.transfer-amount-display {
    text-align: center;
    padding: 32px;
    background: linear-gradient(135deg, #EEF2FF 0%, #E0E7FF 100%);
    border-radius: 16px;
    margin-bottom: 32px;
    border: 2px solid #C7D2FE;
}

.transfer-amount-label {
    font-size: 14px;
    color: #6B7280;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.transfer-amount-value {
    font-family: 'Playfair Display', serif;
    font-size: 42px;
    font-weight: 700;
    color: #667EEA;
}

.bank-list {
    margin: 32px 0;
}

.bank-list h3 {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
    color: #1F2937;
}

.bank-item {
    background: #F9FAFB;
    padding: 20px 24px;
    border-radius: 12px;
    margin-bottom: 12px;
    border: 1px solid #E5E7EB;
}

.bank-name {
    font-size: 18px;
    font-weight: 700;
    color: #1F2937;
    margin-bottom: 4px;
}

.bank-details {
    font-size: 14px;
    color: #6B7280;
}

.bank-account-number {
    font-family: 'Courier New', monospace;
    font-size: 16px;
    font-weight: 700;
    color: #667EEA;
    margin-top: 8px;
}

.btn-understood {
    width: 100%;
    padding: 18px;
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    color: white;
    border: none;
    border-radius: 14px;
    font-size: 17px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
    margin-top: 24px;
}

.btn-understood:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
}

/* MOBILE RESPONSIVE */
@media (max-width: 1024px) {
    .checkout-wrapper {
        grid-template-columns: 1fr;
        gap: 40px;
        padding: 0 24px;
        margin: 80px auto 60px;
    }

    .order-summary-sidebar {
        position: relative;
        top: 0;
        order: 2;
    }

    .checkout-main-title {
        font-size: 36px;
    }
}

@media (max-width: 768px) {
    .checkout-wrapper {
        padding: 0 20px;
        margin: 70px auto 40px;
    }

    .checkout-main-title {
        font-size: 32px;
        margin-bottom: 12px;
    }

    .checkout-subtitle {
        font-size: 15px;
        margin-bottom: 32px;
    }

    .form-section-box {
        padding: 28px 24px;
        margin-bottom: 24px;
        border-radius: 16px;
    }

    .section-title {
        font-size: 20px;
        margin-bottom: 24px;
    }

    .section-title::before {
        width: 4px;
        height: 24px;
    }

    .form-row-2 {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 14px 16px;
        font-size: 16px; /* Prevent iOS zoom */
        border-radius: 10px;
    }

    .option-card {
        padding: 16px 20px;
        border-radius: 12px;
    }

    .option-card-name {
        font-size: 15px;
    }

    .option-card-desc {
        font-size: 13px;
    }

    .option-card-price {
        font-size: 16px;
    }

    .order-summary-sidebar {
        padding: 32px 24px;
        border-radius: 20px;
    }

    .summary-title {
        font-size: 28px;
        margin-bottom: 24px;
    }

    .summary-total {
        font-size: 28px;
    }

    .btn-place-order {
        padding: 18px;
        font-size: 16px;
        border-radius: 14px;
    }

    .voucher-modal-content {
        width: 96%;
        max-height: 92vh;
        border-radius: 20px;
    }

    .voucher-modal-header {
        padding: 28px 24px;
        border-radius: 20px 20px 0 0;
    }

    .voucher-modal-header h2 {
        font-size: 28px;
    }

    .voucher-modal-header p {
        font-size: 14px;
    }

    .close-modal {
        width: 40px;
        height: 40px;
        font-size: 28px;
        right: 20px;
        top: 20px;
    }

    .voucher-modal-body {
        padding: 24px 20px;
    }

    .voucher-type-title {
        font-size: 20px;
        margin-bottom: 20px;
    }

    .vouchers-grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .voucher-card-mini {
        padding: 20px;
    }

    .voucher-modal-footer {
        padding: 20px 24px;
        flex-direction: column;
        gap: 16px;
    }

    .btn-apply-vouchers {
        width: 100%;
    }

    .bank-modal-content {
        width: 96%;
        border-radius: 20px;
    }

    .bank-modal-header {
        padding: 28px 24px;
    }

    .bank-modal-header h2 {
        font-size: 28px;
    }

    .bank-modal-body {
        padding: 28px 24px;
    }

    .transfer-amount-display {
        padding: 24px;
    }

    .transfer-amount-value {
        font-size: 36px;
    }
}

@media (max-width: 480px) {
    .checkout-wrapper {
        padding: 0 16px;
        margin: 60px auto 30px;
    }

    .checkout-main-title {
        font-size: 28px;
    }

    .form-section-box {
        padding: 24px 20px;
    }

    .section-title {
        font-size: 18px;
    }

    .order-summary-sidebar {
        padding: 28px 20px;
    }

    .summary-title {
        font-size: 24px;
    }

    .cart-item-row,
    .summary-line {
        font-size: 14px;
    }

    .summary-total {
        font-size: 24px;
    }
}
</style>

<!-- MAIN CHECKOUT WRAPPER -->
<div class="checkout-wrapper">

    <!-- LEFT SIDE: CHECKOUT FORM -->
    <div class="checkout-form-area">
        
        <h1 class="checkout-main-title">Complete Your Order</h1>
        <p class="checkout-subtitle">Fill in your shipping details and select your preferred payment method to complete your purchase.</p>

        <form id="checkout-form" method="POST">
            <?= csrfField() ?>

            <!-- SECTION 1: SHIPPING ADDRESS -->
            <div class="form-section-box">
                <h3 class="section-title">📍 Shipping Address</h3>

                <?php if (!empty($savedAddresses)): ?>
                <div class="form-group">
                    <label for="saved-address-select" style="font-weight: 600; margin-bottom: 8px; display: block; color: #2d3748;">
                        My Saved Addresses
                    </label>
                    <select id="saved-address-select" class="form-select" style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 15px; background: white; cursor: pointer; transition: all 0.3s;">
                        <option value="">➕ Select a saved address</option>
                        <?php foreach ($savedAddresses as $addr): ?>
                            <option value="<?= $addr['id'] ?>"
                                    data-name="<?= htmlspecialchars($addr['recipient_name']) ?>"
                                    data-phone="<?= htmlspecialchars($addr['phone']) ?>"
                                    data-address="<?= htmlspecialchars($addr['address']) ?>"
                                    data-postal="<?= htmlspecialchars($addr['postal_code'] ?? '') ?>"
                                    data-lat="<?= $addr['latitude'] ?? '' ?>"
                                    data-lng="<?= $addr['longitude'] ?? '' ?>"
                                    <?= $addr['is_default'] ? 'selected' : '' ?>>
                                📍 <?= htmlspecialchars($addr['label']) ?> - <?= htmlspecialchars($addr['recipient_name']) ?>
                                <?php if ($addr['postal_code']): ?>
                                    (<?= htmlspecialchars($addr['postal_code']) ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div style="margin-top: 8px; font-size: 13px; color: #718096;">
                        💡 Select your address to auto-fill all fields and calculate shipping costs
                    </div>
                </div>

                <div style="height: 1px; background: linear-gradient(90deg, transparent, #e2e8f0, transparent); margin: 20px 0;"></div>
                <?php endif; ?>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="recipient-name" style="font-weight: 600; margin-bottom: 8px; display: block; color: #2d3748;">
                            Recipient Name <span style="color: #e53e3e;">*</span>
                        </label>
                        <input type="text" id="recipient-name" name="recipient_name" required
                               placeholder="Enter recipient name"
                               style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 15px; transition: all 0.3s;"
                               value="">
                    </div>
                    <div class="form-group">
                        <label for="phone" style="font-weight: 600; margin-bottom: 8px; display: block; color: #2d3748;">
                            Phone Number <span style="color: #e53e3e;">*</span>
                        </label>
                        <input type="tel" id="phone" name="phone" required
                               placeholder="08xxxxxxxxxx"
                               pattern="[0-9]{10,13}"
                               style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 15px; transition: all 0.3s;"
                               value="">
                    </div>
                </div>

                <div class="form-group">
                    <label for="address" style="font-weight: 600; margin-bottom: 8px; display: block; color: #2d3748;">
                        Full Address <span style="color: #e53e3e;">*</span>
                    </label>
                    <textarea id="address" name="address" required
                              rows="3"
                              placeholder="Enter complete address (street, building, district, city, province)"
                              style="width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 15px; resize: vertical; transition: all 0.3s; font-family: inherit;"></textarea>
                    <div style="margin-top: 6px; font-size: 13px; color: #718096;">
                        📝 Include street name, building, district, city and province
                    </div>
                </div>

                <div class="form-group">
                    <label for="postal-code" style="font-weight: 600; margin-bottom: 8px; display: block; color: #2d3748;">
                        Postal Code <span style="color: #e53e3e;">*</span>
                    </label>
                    <input type="text" id="postal-code" name="postal_code" required
                           placeholder="e.g., 12345"
                           pattern="[0-9]{5}"
                           maxlength="5"
                           style="width: 200px; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 15px; transition: all 0.3s;"
                           value="">
                    <div style="margin-top: 6px; font-size: 13px; color: #718096;">
                        📮 Required for accurate shipping calculation
                    </div>
                </div>

                <input type="hidden" id="latitude" name="latitude">
                <input type="hidden" id="longitude" name="longitude">

                <div style="margin-top: 20px; padding: 15px; background: linear-gradient(135deg, #667eea15, #764ba215); border-radius: 12px; border: 1px solid #667eea30;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="font-size: 24px;">📦</div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; color: #2d3748; margin-bottom: 4px;">Need to add a new address?</div>
                            <div style="font-size: 13px; color: #718096;">Manage all your delivery addresses in one place</div>
                        </div>
                        <a href="/member/address-book.php" style="padding: 10px 20px; background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 14px; white-space: nowrap; transition: all 0.3s; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);">
                            Address Book →
                        </a>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: SHIPPING METHOD -->
            <div class="form-section-box">
                <h3 class="section-title">🚚 Shipping Method</h3>
                
                <div id="shipping-rates-container" class="loading-state">
                    <div class="spinner"></div>
                    <p>Loading shipping options...</p>
                </div>
            </div>

            <!-- SECTION 3: PAYMENT METHOD -->
            <div class="form-section-box">
                <h3 class="section-title">💳 Payment Method</h3>

                <?php if (!empty($payment_methods)): ?>
                    <?php foreach ($payment_methods as $method): ?>
                        <?php
                        $disabled = false;
                        $desc = htmlspecialchars($method['description'] ?? '');

                        if ($method['type'] === 'wallet') {
                            $disabled = $user['wallet_balance'] <= 0;
                            $desc = 'Balance: Rp ' . number_format($user['wallet_balance'], 0, ',', '.');
                        }
                        ?>
                        <div class="option-card <?= $disabled ? 'disabled' : '' ?>"
                             onclick="<?= $disabled ? '' : "selectPaymentMethod('{$method['type']}', this)" ?>">
                            <input type="radio" name="payment_method"
                                   value="<?= htmlspecialchars($method['type']) ?>"
                                   id="payment-<?= htmlspecialchars($method['type']) ?>"
                                   <?= $disabled ? 'disabled' : '' ?>>
                            <div class="option-card-content">
                                <div class="option-card-name">
                                    <?= htmlspecialchars($method['name']) ?>
                                </div>
                                <div class="option-card-desc"><?= $desc ?></div>

                                <?php if ($method['type'] === 'bank_transfer' && !empty($available_banks)): ?>
                                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(0,0,0,0.08);">
                                        <div style="font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px;">Available Banks:</div>
                                        <?php foreach ($available_banks as $bank): ?>
                                            <div style="font-size: 11px; color: #666; margin-bottom: 4px;">
                                                • <?= htmlspecialchars($bank['bank_name']) ?> - <?= htmlspecialchars(substr($bank['account_number'], 0, 4)) ?>****
                                            </div>
                                        <?php endforeach; ?>
                                        <div style="font-size: 11px; color: #999; margin-top: 6px; font-style: italic;">
                                            Full details will be shown after placing order
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($method['type'] === 'midtrans'): ?>
                                    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(0,0,0,0.08);">
                                        <div style="font-size: 12px; font-weight: 600; color: #666; margin-bottom: 8px;">Payment Options:</div>
                                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                            <span style="font-size: 10px; padding: 4px 8px; background: #f0f0f0; border-radius: 4px; color: #666;">💳 Credit Card</span>
                                            <span style="font-size: 10px; padding: 4px 8px; background: #f0f0f0; border-radius: 4px; color: #666;">📱 QRIS</span>
                                            <span style="font-size: 10px; padding: 4px 8px; background: #f0f0f0; border-radius: 4px; color: #666;">💰 GoPay</span>
                                            <span style="font-size: 10px; padding: 4px 8px; background: #f0f0f0; border-radius: 4px; color: #666;">💰 OVO</span>
                                            <span style="font-size: 10px; padding: 4px 8px; background: #f0f0f0; border-radius: 4px; color: #666;">💰 ShopeePay</span>
                                        </div>
                                        <div style="font-size: 11px; color: #999; margin-top: 6px; font-style: italic;">
                                            More options available after placing order
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 24px; text-align: center; color: #666; background: #f9fafb; border-radius: 12px;">
                        <p>⚠️ No payment methods available at the moment.</p>
                        <p style="margin-top: 8px; font-size: 14px;">Please contact admin to enable payment methods.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Hidden Fields -->
            <input type="hidden" name="voucher_discount" id="voucher-discount-input" value="0">
            <input type="hidden" name="voucher_free_shipping" id="voucher-free-shipping-input" value="0">
            <input type="hidden" name="auto_free_shipping" id="auto-free-shipping-input" value="0">
            <input type="hidden" name="voucher_codes" id="voucher-codes-input" value="">
            <input type="hidden" name="shipping_cost" id="shipping-cost-input" value="0">
            <input type="hidden" name="courier_code" id="courier-code-input" value="">
            <input type="hidden" name="courier_service" id="courier-service-input" value="">

        </form>

    </div>

    <!-- RIGHT SIDE: ORDER SUMMARY -->
    <div class="order-summary-sidebar">
        <h3 class="summary-title">💰 Order Summary</h3>

        <!-- Cart Items -->
        <div class="cart-items-list">
            <?php foreach ($cart_items as $item):
                $item_price = calculateDiscount($item['price'], $item['discount_percent']);
                $item_total = $item_price * $item['qty'];
            ?>
                <div class="cart-item-row">
                    <div class="cart-item-name">
                        <?= htmlspecialchars($item['name']) ?>
                        <?php if ($item['size'] || $item['color']): ?>
                            <small style="display: block; font-size: 13px; opacity: 0.8;">
                                <?= $item['size'] ? 'Size: ' . $item['size'] : '' ?>
                                <?= $item['color'] ? ' Color: ' . $item['color'] : '' ?>
                            </small>
                        <?php endif; ?>
                        <small style="display: block; font-size: 13px; opacity: 0.8; color: #10B981;">
                            <?php if ($item['discount_percent'] > 0): ?>
                                <span style="text-decoration: line-through; color: #9CA3AF;">Rp <?= number_format($item['price'], 0, ',', '.') ?></span>
                                -<?= $item['discount_percent'] ?>%
                            <?php endif; ?>
                        </small>
                        <small style="display: block; font-size: 13px; opacity: 0.8;">
                            Qty: <?= $item['qty'] ?> × Rp <?= number_format($item_price, 0, ',', '.') ?>
                        </small>
                    </div>
                    <div class="cart-item-price">Rp <?= number_format($item_total, 0, ',', '.') ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Summary Lines -->
        <div class="summary-line">
            <span class="summary-line-label">Subtotal</span>
            <span class="summary-line-value" id="summary-subtotal">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
        </div>

        <div class="summary-line" id="summary-shipping-row" style="display: none;">
            <span class="summary-line-label">Shipping</span>
            <span class="summary-line-value" id="summary-shipping">Rp 0</span>
        </div>

        <!-- Voucher Section -->
        <div class="voucher-section-summary">
            <button type="button" class="btn-open-voucher" onclick="openVoucherModal()">
                🎟️ Apply Vouchers
            </button>
            <div id="applied-vouchers-container"></div>
        </div>

        <div class="summary-line" id="summary-discount-row" style="display: none;">
            <span class="summary-line-label">Voucher Discount</span>
            <span class="summary-line-value" id="summary-discount" style="color: #10B981;">- Rp 0</span>
        </div>

        <div class="summary-line" id="summary-auto-freeship-row" style="display: none;">
            <span class="summary-line-label">
                🎉 Free Shipping Promo
                <small style="display: block; font-size: 11px; opacity: 0.7; margin-top: 2px;">Min Rp500K - Auto Applied</small>
            </span>
            <span class="summary-line-value" id="summary-auto-freeship" style="color: #10B981; font-weight: 700;">- Rp 0</span>
        </div>

        <div class="summary-line" id="summary-freeship-row" style="display: none;">
            <span class="summary-line-label">
                🎟️ Free Shipping Voucher
                <small style="display: block; font-size: 11px; opacity: 0.7; margin-top: 2px;" id="voucher-freeship-note">Best Deal Selected!</small>
            </span>
            <span class="summary-line-value" id="summary-freeship" style="color: #10B981; font-weight: 700;">- Rp 0</span>
        </div>

        <!-- Total -->
        <div class="summary-total">
            <span>Total</span>
            <span id="summary-total">Rp <?= number_format($subtotal, 0, ',', '.') ?></span>
        </div>

        <!-- Place Order Button -->
        <button type="button" class="btn-place-order" id="btn-checkout" onclick="processCheckout()" disabled>
            PLACE ORDER NOW
        </button>
    </div>

</div>

<!-- VOUCHER MODAL -->
<div class="voucher-modal" id="voucher-modal">
    <div class="voucher-modal-content">
        <div class="voucher-modal-header">
            <span class="close-modal" onclick="closeVoucherModal()">×</span>
            <h2>🎟️ Select Your Vouchers</h2>
            <p>Choose up to 2 vouchers: 1 Free Shipping + 1 Discount</p>
        </div>
        
        <div class="voucher-modal-body">
            <!-- Free Shipping Vouchers -->
            <div class="voucher-type-section">
                <h3 class="voucher-type-title">🚚 Free Shipping Vouchers</h3>
                <div class="vouchers-grid" id="free-shipping-vouchers">
                    <p style="text-align: center; color: #6B7280; padding: 40px;">Loading vouchers...</p>
                </div>
            </div>

            <!-- Discount Vouchers -->
            <div class="voucher-type-section">
                <h3 class="voucher-type-title">💰 Discount Vouchers</h3>
                <div class="vouchers-grid" id="discount-vouchers">
                    <p style="text-align: center; color: #6B7280; padding: 40px;">Loading vouchers...</p>
                </div>
            </div>
        </div>

        <div class="voucher-modal-footer">
            <div class="selected-count">Selected: <strong id="selected-count">0</strong> / 2</div>
            <button class="btn-apply-vouchers" onclick="applySelectedVouchers()">Apply Vouchers</button>
        </div>
    </div>
</div>

<!-- Midtrans Snap Script -->
<?php if ($payment_settings && $payment_settings['midtrans_enabled']): ?>
<script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>
<?php endif; ?>

<script>
// ================================================================
// CLEAN CHECKOUT JAVASCRIPT - V2.0 - REBUILT 2025-12-14
// ================================================================
console.log('%c✅ CHECKOUT SCRIPT V2.0 LOADED!', 'background: #10b981; color: white; padding: 8px 16px; border-radius: 4px; font-weight: bold; font-size: 14px;');
console.log('🔧 Cache cleared successfully! New code is loaded!');
console.log('⏰ Timestamp:', new Date().toISOString());

const subtotal = <?= $subtotal ?? 0 ?>;
let availableVouchers = { free_shipping: [], discount: [] };
let selectedVouchers = { free_shipping: null, discount: null };
let currentShippingCost = 0;

// ===== INITIALIZE ON PAGE LOAD =====
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Checkout page initialized');
    console.log('⏰ Time:', new Date().toLocaleTimeString());

    // ===== ADDRESS AUTO-FILL SYSTEM =====
    const dropdown = document.getElementById('saved-address-select');

    if (dropdown) {
        console.log('✅ Address dropdown found');
        console.log('📊 Total options:', dropdown.options.length);
        console.log('🔢 Current selectedIndex:', dropdown.selectedIndex);
        console.log('🆔 Current value:', dropdown.value);

        // Log ALL options
        Array.from(dropdown.options).forEach((opt, i) => {
            console.log(`Option [${i}]:`, {
                value: opt.value,
                text: opt.text.substring(0, 50),
                hasSelected: opt.hasAttribute('selected'),
                isSelected: opt.selected
            });
        });

        const currentOption = dropdown.options[dropdown.selectedIndex];
        console.log('📍 Currently selected option:', {
            index: dropdown.selectedIndex,
            value: currentOption?.value,
            text: currentOption?.text?.substring(0, 50),
            hasData: !!currentOption?.dataset?.name
        });

        // Function to fill all fields from selected address
        function fillAddressFields(option) {
            if (!option || !option.value) {
                console.log('⚠️ No address selected');
                return;
            }

            console.log('📍 Filling fields from:', option.text);

            // Get all form fields
            const fields = {
                name: document.getElementById('recipient-name'),
                phone: document.getElementById('phone'),
                address: document.getElementById('address'),
                postal: document.getElementById('postal-code'),
                lat: document.getElementById('latitude'),
                lng: document.getElementById('longitude')
            };

            // Validate fields exist
            for (let [key, field] of Object.entries(fields)) {
                if (!field) {
                    console.error('❌ Field not found:', key);
                    return;
                }
            }

            console.log('✅ All fields found');

            // Get data from option
            const data = {
                name: option.dataset.name || '',
                phone: option.dataset.phone || '',
                address: option.dataset.address || '',
                postal: option.dataset.postal || '',
                lat: option.dataset.lat || '',
                lng: option.dataset.lng || ''
            };

            console.log('📦 Data to fill:', data);

            // Fill all fields
            fields.name.value = data.name;
            fields.phone.value = data.phone;
            fields.address.value = data.address;
            fields.postal.value = data.postal;
            fields.lat.value = data.lat;
            fields.lng.value = data.lng;

            console.log('✅ Fields filled successfully!');

            // Green flash animation
            [fields.name, fields.phone, fields.address, fields.postal].forEach(field => {
                if (field.value) {
                    field.style.borderColor = '#10b981';
                    field.style.background = '#f0fdf4';
                    field.style.transition = 'all 0.3s';
                    setTimeout(() => {
                        field.style.borderColor = '';
                        field.style.background = '';
                    }, 1000);
                }
            });

            // Auto-calculate shipping after 500ms
            setTimeout(() => {
                if (data.lat && data.lng) {
                    console.log('🚚 Auto-calculating with GPS:', data.lat, data.lng);
                    fetchShippingRates(data.lat, data.lng, data.postal);
                } else if (data.postal && data.postal.length === 5) {
                    console.log('🚚 Auto-calculating with postal:', data.postal);
                    fetchShippingRates(null, null, data.postal);
                } else {
                    console.log('⚠️ No GPS or postal code for shipping calculation');
                }
            }, 500);
        }

        // Event listener for dropdown change
        dropdown.addEventListener('change', function() {
            console.log('📍 Address dropdown changed');
            const option = this.options[this.selectedIndex];
            fillAddressFields(option);
        });

        // Auto-load default address on page load
        console.log('🏠 Attempting auto-load of default address...');
        const defaultOption = dropdown.options[dropdown.selectedIndex];
        console.log('🔍 Default option check:', {
            exists: !!defaultOption,
            value: defaultOption?.value,
            text: defaultOption?.text?.substring(0, 50),
            selectedIndex: dropdown.selectedIndex
        });

        if (defaultOption && defaultOption.value) {
            console.log('✅ Default option has value! Auto-loading in 300ms...');
            setTimeout(() => {
                console.log('⏰ Timeout fired! Calling fillAddressFields now...');
                fillAddressFields(defaultOption);
            }, 300);
        } else {
            console.log('❌ No default option to auto-load:', {
                optionExists: !!defaultOption,
                hasValue: !!defaultOption?.value
            });
        }
    } else {
        console.log('⚠️ Address dropdown not found');
    }

    // ===== POSTAL CODE LIVE VALIDATION =====
    const postalField = document.getElementById('postal-code');
    if (postalField) {
        postalField.addEventListener('input', function() {
            const postal = this.value;
            if (postal.length === 5 && /^\d{5}$/.test(postal)) {
                console.log('📮 Valid postal code entered manually:', postal);
                const lat = document.getElementById('latitude').value;
                const lng = document.getElementById('longitude').value;

                if (lat && lng) {
                    fetchShippingRates(lat, lng, postal);
                } else {
                    fetchShippingRates(null, null, postal);
                }
            }
        });
    }
});

// ===== SHIPPING CALCULATION =====
function fetchShippingRates(lat, lng, postalCode) {
    const container = document.getElementById('shipping-rates-container');
    container.innerHTML = '<div class="loading-state"><div class="spinner"></div><p>Loading shipping options...</p></div>';

    const cartItems = <?= json_encode($cart_items_clean) ?: '[]' ?>;

    // Build payload - only include non-null values
    const payload = {
        items: cartItems
    };

    // Add location data if available
    if (lat && lng) {
        payload.latitude = lat;
        payload.longitude = lng;
    }

    if (postalCode) {
        payload.postal_code = postalCode;
    }

    console.log('🚚 Fetching shipping rates with:', payload);
    console.log('📍 Location info:', {
        hasGPS: !!(lat && lng),
        hasPostal: !!postalCode,
        lat: lat,
        lng: lng,
        postal: postalCode
    });
    console.log('📦 Cart items being sent:', JSON.stringify(cartItems, null, 2));

    fetch('/api/shipping/calculate-rates.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => {
        console.log('📡 Raw API Response Status:', r.status);
        console.log('📡 Response OK:', r.ok);
        console.log('📡 Response Headers:', r.headers);

        if (!r.ok) {
            throw new Error(`API returned status ${r.status}`);
        }

        return r.text().then(text => {
            console.log('📄 Raw Response Text (first 500 chars):', text.substring(0, 500));
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('❌ JSON Parse Error:', e);
                console.error('📄 Full Response Text:', text);
                throw new Error('Invalid JSON response from API');
            }
        });
    })
    .then(data => {
        console.log('✅ Shipping rates response:', data);
        console.log('📊 Total rates received:', data.rates ? data.rates.length : 0);
        console.log('🔍 Rates data:', data.rates);

        if (data.success && data.rates && data.rates.length > 0) {
            console.log('✓ Rendering', data.rates.length, 'shipping options...');
            renderShippingRates(data.rates);

            // Show warning if postal code is missing (helps improve delivery options)
            if (!postalCode || postalCode === '') {
                const warning = document.createElement('div');
                warning.style.cssText = 'margin-top: 16px; padding: 12px 16px; background: #FEF3C7; border-left: 4px solid #F59E0B; border-radius: 8px;';
                warning.innerHTML = `
                    <div style="font-size: 13px; color: #92400E; font-weight: 600; margin-bottom: 4px;">⚠️ Postal Code Missing</div>
                    <div style="font-size: 12px; color: #78350F; line-height: 1.5;">
                        Adding a postal code to this address may unlock more delivery options.
                        <a href="/member/address-book.php" style="color: #92400E; text-decoration: underline; font-weight: 700;">Update address</a>
                    </div>
                `;
                container.appendChild(warning);
            }
        } else if (data.success && data.rates && data.rates.length === 0) {
            // No rates available - show helpful message
            console.warn('⚠️ API returned success but NO rates available');
            console.log('📍 Destination postal code:', postalCode);
            console.log('📦 Items:', cartItems);
            const hasPostal = postalCode && postalCode !== '';
            let errorMsg = '<div style="text-align: center; padding: 40px 20px; background: #FEF3C7; border-radius: 12px; border: 2px solid #F59E0B;">';
            errorMsg += '<div style="font-size: 32px; margin-bottom: 12px;">📦</div>';
            errorMsg += '<div style="font-size: 18px; font-weight: 700; color: #92400E; margin-bottom: 8px;">No Shipping Options Available</div>';
            errorMsg += '<div style="font-size: 14px; color: #78350F; line-height: 1.6; margin-bottom: 16px;">We couldn\'t find shipping options for this address.</div>';

            if (!hasPostal) {
                errorMsg += '<div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 16px; border: 2px solid #F59E0B;">';
                errorMsg += '<div style="font-size: 16px; font-weight: 700; color: #DC2626; margin-bottom: 8px;">⚠️ Postal Code Required</div>';
                errorMsg += '<div style="font-size: 14px; color: #374151; line-height: 1.6; margin-bottom: 16px;">This address is missing a postal code, which is needed to calculate accurate shipping rates.</div>';
                errorMsg += '<a href="/member/address-book.php" style="display: inline-block; padding: 12px 24px; background: #EF4444; color: white; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 14px;">➕ Add Postal Code</a>';
                errorMsg += '</div>';
            }

            errorMsg += '<details style="margin-top: 16px; text-align: left; max-width: 500px; margin-left: auto; margin-right: auto;"><summary style="cursor: pointer; color: #92400E; font-weight: 600; font-size: 13px;">Why is this happening?</summary>';
            errorMsg += '<ul style="margin-top: 12px; color: #78350F; font-size: 13px; line-height: 1.6;">';
            errorMsg += '<li>No postal code or GPS coordinates</li>';
            errorMsg += '<li>Address is outside courier service areas</li>';
            errorMsg += '<li>Distance is too far from store</li>';
            errorMsg += '</ul>';
            errorMsg += '</details>';
            errorMsg += '</div>';
            container.innerHTML = errorMsg;
        } else {
            // API error
            let errorMsg = '<div style="text-align: center; padding: 40px 20px; background: #FEE2E2; border-radius: 12px; border: 2px solid #EF4444;">';
            errorMsg += '<div style="font-size: 32px; margin-bottom: 12px;">⚠️</div>';
            errorMsg += '<div style="font-size: 18px; font-weight: 700; color: #991B1B; margin-bottom: 8px;">Shipping Calculation Error</div>';
            errorMsg += '<div style="font-size: 14px; color: #7F1D1D; line-height: 1.6;">' + (data.error || 'Failed to calculate shipping rates') + '</div>';
            if (data.debug) {
                errorMsg += '<details style="margin-top: 16px; text-align: left; max-width: 500px; margin-left: auto; margin-right: auto;"><summary style="cursor: pointer; color: #991B1B; font-weight: 600; font-size: 13px;">Technical Details</summary>';
                errorMsg += '<pre style="background: white; padding: 12px; border-radius: 8px; margin-top: 8px; font-size: 11px; overflow-x: auto; color: #374151;">' + JSON.stringify(data.debug, null, 2) + '</pre>';
                errorMsg += '</details>';
            }
            errorMsg += '</div>';
            container.innerHTML = errorMsg;
        }
    })
    .catch(e => {
        console.error('❌ Primary API failed:', e);
        console.error('📋 Error details:', e.message);
        console.log('🔄 Trying fallback API (simple local rates)...');

        // FALLBACK: Try simple API without Biteship dependency
        fetch('/api/shipping/calculate-rates-simple.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            console.log('Fallback API response:', data);

            if (data.success && data.rates && data.rates.length > 0) {
                console.log('✓ Fallback API worked! Showing local rates');
                renderShippingRates(data.rates);

                // Show info that fallback was used
                const info = document.createElement('div');
                info.style.cssText = 'margin-top: 16px; padding: 12px 16px; background: #E0F2FE; border-left: 4px solid #0EA5E9; border-radius: 8px;';
                info.innerHTML = `
                    <div style="font-size: 13px; color: #075985; font-weight: 600; margin-bottom: 4px;">ℹ️ Showing Local Delivery Options</div>
                    <div style="font-size: 12px; color: #0C4A6E; line-height: 1.5;">
                        Using local calculation. National courier options temporarily unavailable.
                    </div>
                `;
                container.appendChild(info);
            } else {
                throw new Error('Both APIs failed');
            }
        })
        .catch(fallbackError => {
            console.error('Fallback API also failed:', fallbackError);

            // Show final error only after both APIs fail
            let errorMsg = '<div style="text-align: center; padding: 40px 20px; background: #FEE2E2; border-radius: 12px; border: 2px solid #EF4444;">';
            errorMsg += '<div style="font-size: 32px; margin-bottom: 12px;">❌</div>';
            errorMsg += '<div style="font-size: 18px; font-weight: 700; color: #991B1B; margin-bottom: 8px;">Shipping Service Unavailable</div>';
            errorMsg += '<div style="font-size: 14px; color: #7F1D1D; line-height: 1.6;">Cannot calculate shipping rates at the moment. Please try again later.</div>';
            errorMsg += '<div style="margin-top: 16px; font-size: 12px; color: #991B1B;">Error: ' + e.message + '</div>';
            errorMsg += '</div>';
            container.innerHTML = errorMsg;
        });
    });
}

function renderShippingRates(rates) {
    const container = document.getElementById('shipping-rates-container');

    if (rates.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: #9CA3AF; padding: 40px;">No shipping options available</p>';
        return;
    }

    container.innerHTML = rates.map((rate, idx) => {
        // Badge styling based on type
        let badge = '';
        if (rate.badge === 'TERCEPAT') {
            badge = `<span style="display: inline-block; background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); color: white; font-size: 10px; padding: 5px 10px; border-radius: 8px; margin-left: 10px; font-weight: 800; letter-spacing: 0.8px; box-shadow: 0 2px 8px rgba(245, 158, 11, 0.3);">⚡ ${rate.badge}</span>`;
        } else if (rate.badge === 'HEMAT') {
            badge = `<span style="display: inline-block; background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; font-size: 10px; padding: 5px 10px; border-radius: 8px; margin-left: 10px; font-weight: 800; letter-spacing: 0.8px; box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);">💰 ${rate.badge}</span>`;
        } else if (rate.badge === 'EKONOMIS') {
            badge = `<span style="display: inline-block; background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%); color: white; font-size: 10px; padding: 5px 10px; border-radius: 8px; margin-left: 10px; font-weight: 800; letter-spacing: 0.8px; box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);">📦 ${rate.badge}</span>`;
        } else if (rate.badge) {
            badge = `<span style="display: inline-block; background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%); color: white; font-size: 10px; padding: 5px 10px; border-radius: 8px; margin-left: 10px; font-weight: 800; letter-spacing: 0.8px;">${rate.badge}</span>`;
        }

        // Distance info with better styling
        const distanceInfo = rate.distance_km ? `<span style="display: inline-flex; align-items: center; gap: 4px; color: #667EEA; font-weight: 700; font-size: 13px; background: rgba(102, 126, 234, 0.1); padding: 4px 10px; border-radius: 8px; margin-right: 8px;">📍 ${rate.distance_km}km</span>` : '';

        // Duration with better icon
        const duration = rate.duration ? `<span style="display: inline-flex; align-items: center; gap: 4px; color: #1F2937; font-weight: 700; font-size: 13px; background: #F3F4F6; padding: 4px 10px; border-radius: 8px;">⏱️ ${rate.duration}</span>` : '';

        // Description
        const description = rate.description ? `<div style="margin-top: 6px; font-size: 13px; color: #6B7280; line-height: 1.5;">${rate.description}</div>` : '';

        return `
        <div class="option-card" onclick="selectShipping(${rate.price}, '${rate.courier_company || rate.courier_code}', '${rate.courier_service_name}', this)">
            <input type="radio" name="shipping_method" value="${idx}" id="shipping-${idx}">
            <div class="option-card-content">
                <div class="option-card-name">${rate.courier_name} - ${rate.courier_service_name}${badge}</div>
                <div class="option-card-desc">
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; align-items: center;">
                        ${distanceInfo}
                        ${duration}
                    </div>
                    ${description}
                </div>
            </div>
            <div class="option-card-price">Rp ${formatNumber(rate.price)}</div>
        </div>
    `;
    }).join('');
}

function selectShipping(price, code, service, element) {
    // Remove selected from all
    document.querySelectorAll('#shipping-rates-container .option-card').forEach(el => el.classList.remove('selected'));
    
    // Add selected to clicked
    element.classList.add('selected');
    element.querySelector('input[type="radio"]').checked = true;

    // Update values
    currentShippingCost = price;
    document.getElementById('shipping-cost-input').value = price;
    document.getElementById('courier-code-input').value = code;
    document.getElementById('courier-service-input').value = service;

    // Update display
    document.getElementById('summary-shipping').textContent = 'Rp ' + formatNumber(price);
    document.getElementById('summary-shipping-row').style.display = 'flex';

    // Recalculate
    recalculateTotal();

    // Enable checkout button
    document.getElementById('btn-checkout').disabled = false;
}

// ===== PAYMENT METHOD SELECTION =====
function selectPaymentMethod(method, element) {
    if (element.classList.contains('disabled')) return;

    document.querySelectorAll('.form-section-box:last-of-type .option-card').forEach(el => el.classList.remove('selected'));
    element.classList.add('selected');
    element.querySelector('input[type="radio"]').checked = true;
}

// ===== VOUCHER FUNCTIONS =====
function openVoucherModal() {
    document.getElementById('voucher-modal').classList.add('show');
    loadAvailableVouchers();
}

function closeVoucherModal() {
    document.getElementById('voucher-modal').classList.remove('show');
}

function loadAvailableVouchers() {
    fetch(`/api/vouchers/get-available.php?cart_total=${subtotal}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                availableVouchers = data.vouchers;
                renderVouchers();
            }
        })
        .catch(e => console.error('Error loading vouchers:', e));
}

function renderVouchers() {
    // Calculate auto free shipping for comparison
    const FREE_SHIPPING_MIN = 500000;
    const FREE_SHIPPING_MAX_DISCOUNT = 35000;
    const autoFreeShipAmount = subtotal >= FREE_SHIPPING_MIN ? Math.min(currentShippingCost, FREE_SHIPPING_MAX_DISCOUNT) : 0;

    // Free Shipping
    const fsContainer = document.getElementById('free-shipping-vouchers');
    if (availableVouchers.free_shipping.length === 0) {
        fsContainer.innerHTML = '<p style="color: #6B7280; text-align: center; padding: 40px;">No free shipping vouchers available</p>';
    } else {
        fsContainer.innerHTML = availableVouchers.free_shipping.map(v => {
            const isDisabled = !v.is_eligible;
            const disabledClass = isDisabled ? 'disabled' : '';
            const disabledStyle = isDisabled ? 'opacity: 0.5; cursor: not-allowed; pointer-events: none;' : '';

            // Calculate this voucher's potential
            let voucherAmount = currentShippingCost;
            if (v.discount_value) {
                voucherAmount = Math.min(voucherAmount, v.discount_value);
            }

            // Show badge if better than auto
            let betterBadge = '';
            if (!isDisabled && autoFreeShipAmount > 0 && voucherAmount > autoFreeShipAmount) {
                const savings = voucherAmount - autoFreeShipAmount;
                betterBadge = `<div class="voucher-condition-mini" style="color: #10B981; font-weight: 700; margin-top: 8px; background: #ECFDF5; padding: 6px 10px; border-radius: 6px;">🎯 Save Rp ${formatNumber(savings)} more!</div>`;
            } else if (!isDisabled && autoFreeShipAmount > 0 && voucherAmount <= autoFreeShipAmount) {
                betterBadge = `<div class="voucher-condition-mini" style="color: #6B7280; margin-top: 8px; background: #F3F4F6; padding: 6px 10px; border-radius: 6px;">Auto promo is better</div>`;
            }

            return `
            <div class="voucher-card-mini ${selectedVouchers.free_shipping?.id === v.id ? 'selected' : ''} ${disabledClass}"
                 style="${disabledStyle}"
                 onclick='${isDisabled ? '' : `selectVoucher("free_shipping", ${JSON.stringify(v).replace(/'/g, "&#39;")})`}'>
                <div class="voucher-code-mini">${v.code}</div>
                <div class="voucher-name-mini">${v.name}</div>
                <div class="voucher-value-mini">FREE SHIPPING</div>
                ${v.discount_value ? `<div class="voucher-condition-mini">Max: Rp ${formatNumber(v.discount_value)}</div>` : '<div class="voucher-condition-mini">Unlimited</div>'}
                ${v.min_purchase ? `<div class="voucher-condition-mini">📦 Min: Rp ${formatNumber(v.min_purchase)}</div>` : ''}
                <div class="voucher-condition-mini">🔢 ${v.max_usage - v.usage_count} uses left</div>
                ${isDisabled ? `<div class="voucher-condition-mini" style="color: #EF4444; font-weight: 700; margin-top: 8px; background: #FEE2E2; padding: 6px 10px; border-radius: 6px;">⚠️ Add Rp ${formatNumber(v.shortfall_amount)} more</div>` : betterBadge}
            </div>
        `;
        }).join('');
    }

    // Discount
    const dcContainer = document.getElementById('discount-vouchers');
    if (availableVouchers.discount.length === 0) {
        dcContainer.innerHTML = '<p style="color: #6B7280; text-align: center; padding: 40px;">No discount vouchers available</p>';
    } else {
        dcContainer.innerHTML = availableVouchers.discount.map(v => {
            let valueText = v.discount_type === 'percentage'
                ? `${v.discount_value}% OFF`
                : `Rp ${formatNumber(v.discount_value)} OFF`;

            const isDisabled = !v.is_eligible;
            const disabledClass = isDisabled ? 'disabled' : '';
            const disabledStyle = isDisabled ? 'opacity: 0.5; cursor: not-allowed; pointer-events: none;' : '';

            return `
                <div class="voucher-card-mini ${selectedVouchers.discount?.id === v.id ? 'selected' : ''} ${disabledClass}"
                     style="${disabledStyle}"
                     onclick='${isDisabled ? '' : `selectVoucher("discount", ${JSON.stringify(v).replace(/'/g, "&#39;")})`}'>
                    <div class="voucher-code-mini">${v.code}</div>
                    <div class="voucher-name-mini">${v.name}</div>
                    <div class="voucher-value-mini">${valueText}</div>
                    ${v.min_purchase ? `<div class="voucher-condition-mini">📦 Min: Rp ${formatNumber(v.min_purchase)}</div>` : ''}
                    <div class="voucher-condition-mini">🔢 ${v.max_usage - v.usage_count} uses left</div>
                    ${isDisabled ? `<div class="voucher-condition-mini" style="color: #EF4444; font-weight: 700; margin-top: 8px; background: #FEE2E2; padding: 6px 10px; border-radius: 6px;">⚠️ Add Rp ${formatNumber(v.shortfall_amount)} more</div>` : ''}
                </div>
            `;
        }).join('');
    }
}

function selectVoucher(type, voucher) {
    if (selectedVouchers[type]?.id === voucher.id) {
        selectedVouchers[type] = null;
    } else {
        selectedVouchers[type] = voucher;
    }
    renderVouchers();
    updateSelectedCount();
}

function updateSelectedCount() {
    const count = (selectedVouchers.free_shipping ? 1 : 0) + (selectedVouchers.discount ? 1 : 0);
    document.getElementById('selected-count').textContent = count;
}

function applySelectedVouchers() {
    const container = document.getElementById('applied-vouchers-container');
    container.innerHTML = '';

    if (selectedVouchers.free_shipping) {
        container.innerHTML += `
            <div class="applied-voucher">
                <div>
                    <span class="code">${selectedVouchers.free_shipping.code}</span>
                    <div style="font-size: 11px; opacity: 0.8;">Free Shipping</div>
                </div>
                <span class="remove-voucher" onclick='removeVoucher("free_shipping")'>✕</span>
            </div>
        `;
    }

    if (selectedVouchers.discount) {
        container.innerHTML += `
            <div class="applied-voucher">
                <div>
                    <span class="code">${selectedVouchers.discount.code}</span>
                    <div style="font-size: 11px; opacity: 0.8;">Discount Voucher</div>
                </div>
                <span class="remove-voucher" onclick='removeVoucher("discount")'>✕</span>
            </div>
        `;
    }

    recalculateTotal();
    closeVoucherModal();
}

function removeVoucher(type) {
    selectedVouchers[type] = null;
    applySelectedVouchers();
}

// ===== TOTAL CALCULATION WITH SMART AUTO-SELECT =====
function recalculateTotal() {
    let total = subtotal + currentShippingCost;
    let discountAmount = 0;

    // AUTO FREE SHIPPING SYSTEM (Min 500K, Max 35K discount)
    const FREE_SHIPPING_MIN = 500000;
    const FREE_SHIPPING_MAX_DISCOUNT = 35000;

    // STEP 1: Calculate AUTO free shipping potential
    let autoFreeShippingAmount = 0;
    if (subtotal >= FREE_SHIPPING_MIN && currentShippingCost > 0) {
        autoFreeShippingAmount = Math.min(currentShippingCost, FREE_SHIPPING_MAX_DISCOUNT);
    }

    // STEP 2: Calculate VOUCHER free shipping potential
    let voucherFreeShippingAmount = 0;
    if (selectedVouchers.free_shipping && currentShippingCost > 0) {
        const v = selectedVouchers.free_shipping;
        voucherFreeShippingAmount = currentShippingCost;
        if (v.discount_value) {
            voucherFreeShippingAmount = Math.min(voucherFreeShippingAmount, v.discount_value);
        }
    }

    // STEP 3: 🎯 SMART SELECT - Use the BETTER one!
    let actualFreeShippingAmount = 0;
    let freeShippingSource = 'none';

    if (autoFreeShippingAmount > 0 && voucherFreeShippingAmount > 0) {
        // Both available - compare and use the BEST one
        if (voucherFreeShippingAmount > autoFreeShippingAmount) {
            actualFreeShippingAmount = voucherFreeShippingAmount;
            freeShippingSource = 'voucher';
            console.log('💎 SMART SELECT: Voucher is better! (Voucher: ' + voucherFreeShippingAmount + ' vs Auto: ' + autoFreeShippingAmount + ')');
        } else {
            actualFreeShippingAmount = autoFreeShippingAmount;
            freeShippingSource = 'auto';
            console.log('💎 SMART SELECT: Auto is better or equal! (Auto: ' + autoFreeShippingAmount + ' vs Voucher: ' + voucherFreeShippingAmount + ')');
        }
    } else if (autoFreeShippingAmount > 0) {
        actualFreeShippingAmount = autoFreeShippingAmount;
        freeShippingSource = 'auto';
        console.log('✅ Using AUTO free shipping: ' + autoFreeShippingAmount);
    } else if (voucherFreeShippingAmount > 0) {
        actualFreeShippingAmount = voucherFreeShippingAmount;
        freeShippingSource = 'voucher';
        console.log('✅ Using VOUCHER free shipping: ' + voucherFreeShippingAmount);
    }

    // Apply the selected free shipping discount
    total -= actualFreeShippingAmount;

    // STEP 4: Calculate discount from voucher
    if (selectedVouchers.discount) {
        const v = selectedVouchers.discount;
        if (v.discount_type === 'percentage') {
            discountAmount = subtotal * (v.discount_value / 100);
            if (v.max_discount) {
                discountAmount = Math.min(discountAmount, v.max_discount);
            }
        } else {
            discountAmount = v.discount_value;
        }
        total -= discountAmount;
    }

    // STEP 5: Update shipping cost display
    const shippingDisplay = document.getElementById('summary-shipping');
    if (actualFreeShippingAmount > 0 && shippingDisplay) {
        // Show strikethrough for free shipping
        shippingDisplay.innerHTML = `<span style="text-decoration: line-through; color: #9CA3AF;">Rp ${formatNumber(currentShippingCost)}</span> <span style="color: #10B981; font-weight: 700; margin-left: 8px;">FREE!</span>`;
    } else if (shippingDisplay) {
        // No free shipping - show normal cost
        shippingDisplay.textContent = 'Rp ' + formatNumber(currentShippingCost);
    }

    // STEP 6: Update discount display
    if (discountAmount > 0) {
        document.getElementById('summary-discount').textContent = '- Rp ' + formatNumber(discountAmount);
        document.getElementById('summary-discount-row').style.display = 'flex';
    } else {
        document.getElementById('summary-discount-row').style.display = 'none';
    }

    // STEP 7: Update free shipping display based on source
    if (freeShippingSource === 'auto') {
        // Show AUTO free shipping
        document.getElementById('summary-auto-freeship').textContent = '- Rp ' + formatNumber(actualFreeShippingAmount);
        document.getElementById('summary-auto-freeship-row').style.display = 'flex';
        document.getElementById('summary-freeship-row').style.display = 'none';

        // If voucher exists but auto is better/equal, show note
        if (voucherFreeShippingAmount > 0 && autoFreeShippingAmount >= voucherFreeShippingAmount) {
            const autoLabel = document.querySelector('#summary-auto-freeship-row .summary-line-label small');
            if (autoLabel) {
                autoLabel.textContent = 'Auto promo is better! 🎯';
            }
        }
    } else if (freeShippingSource === 'voucher') {
        // Show VOUCHER free shipping
        document.getElementById('summary-freeship').textContent = '- Rp ' + formatNumber(actualFreeShippingAmount);
        document.getElementById('summary-freeship-row').style.display = 'flex';
        document.getElementById('summary-auto-freeship-row').style.display = 'none';

        // Show note explaining why voucher was chosen
        const voucherNote = document.getElementById('voucher-freeship-note');
        if (voucherNote) {
            if (autoFreeShippingAmount > 0) {
                // Voucher is better than auto
                const savings = actualFreeShippingAmount - autoFreeShippingAmount;
                voucherNote.textContent = `Save Rp${formatNumber(savings)} more than auto! 🎯`;
            } else {
                // No auto available
                voucherNote.textContent = 'Voucher Applied! 🎉';
            }
        }
    } else {
        // No free shipping
        document.getElementById('summary-auto-freeship-row').style.display = 'none';
        document.getElementById('summary-freeship-row').style.display = 'none';
    }

    // STEP 8: Update total
    document.getElementById('summary-total').textContent = 'Rp ' + formatNumber(Math.max(0, total));

    // STEP 9: Update hidden inputs for form submission
    document.getElementById('voucher-discount-input').value = discountAmount;
    document.getElementById('voucher-free-shipping-input').value = actualFreeShippingAmount;
    document.getElementById('auto-free-shipping-input').value = freeShippingSource === 'auto' ? actualFreeShippingAmount : 0;

    const voucherCodes = [
        selectedVouchers.free_shipping?.code,
        selectedVouchers.discount?.code
    ].filter(Boolean).join(',');
    document.getElementById('voucher-codes-input').value = voucherCodes;

    console.log('📊 Final Calculation:', {
        subtotal: subtotal,
        shipping: currentShippingCost,
        autoFreeShip: autoFreeShippingAmount,
        voucherFreeShip: voucherFreeShippingAmount,
        selectedFreeShip: actualFreeShippingAmount,
        source: freeShippingSource,
        discount: discountAmount,
        total: Math.max(0, total)
    });
}

// ===== CHECKOUT PROCESSING =====
function processCheckout() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    const shippingMethod = document.querySelector('input[name="shipping_method"]:checked');

    if (!paymentMethod) {
        alert('Please select a payment method');
        return;
    }

    if (!shippingMethod) {
        alert('Please select a shipping method');
        return;
    }

    // Check wallet balance
    if (paymentMethod.value === 'wallet') {
        const walletBalance = <?= $user['wallet_balance'] ?? 0 ?>;
        const total = parseFloat(document.getElementById('summary-total').textContent.replace(/[^\d]/g, ''));
        if (walletBalance < total) {
            alert('Insufficient wallet balance. Please top up your wallet or choose another payment method.');
            return;
        }
    }

    // Disable button
    const btn = document.getElementById('btn-checkout');
    btn.disabled = true;
    btn.textContent = 'Processing...';

    // Get form data
    const formData = new FormData(document.getElementById('checkout-form'));

    // Debug: Log all form data
    console.log('=== FORM DATA DEBUG ===');
    for (let [key, value] of formData.entries()) {
        console.log(`${key}: ${value}`);
    }
    console.log('======================');

    // Send to API
    fetch('/api/orders/create.php', {
        method: 'POST',
        body: formData
    })
    .then(async r => {
        const text = await r.text();
        console.log('API Response:', text);
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error('Invalid JSON response: ' + text.substring(0, 200));
        }
    })
    .then(data => {
        console.log('Parsed data:', data);
        if (data.success) {
            if (paymentMethod.value === 'wallet') {
                alert('Order placed successfully!');
                window.location.href = '/member/orders.php';
            } else if (paymentMethod.value === 'midtrans' && data.snap_token) {
                snap.pay(data.snap_token, {
                    onSuccess: () => { window.location.href = '/member/orders.php?success=1'; },
                    onPending: () => { window.location.href = '/member/orders.php?pending=1'; },
                    onError: () => { alert('Payment failed'); btn.disabled = false; btn.textContent = 'PLACE ORDER NOW'; },
                    onClose: () => { btn.disabled = false; btn.textContent = 'PLACE ORDER NOW'; }
                });
            } else if (paymentMethod.value === 'bank_transfer') {
                showBankTransferModal(data);
            }
        } else {
            alert('Error: ' + (data.error || data.message || 'Unknown error'));
            btn.disabled = false;
            btn.textContent = 'PLACE ORDER NOW';
        }
    })
    .catch(e => {
        alert('Error processing order: ' + e.message);
        console.error('Checkout error:', e);
        btn.disabled = false;
        btn.textContent = 'PLACE ORDER NOW';
    });
}

// ===== BANK TRANSFER MODAL =====
function showBankTransferModal(data) {
    fetch('/api/payment/get-banks.php')
        .then(r => r.json())
        .then(bankData => {
            const modal = document.createElement('div');
            modal.className = 'bank-modal show';
            modal.innerHTML = `
                <div class="bank-modal-content">
                    <div class="bank-modal-header">
                        <h2>💳 Bank Transfer</h2>
                        <p>Complete your payment</p>
                    </div>
                    <div class="bank-modal-body">
                        <div class="transfer-amount-display">
                            <div class="transfer-amount-label">Total Amount</div>
                            <div class="transfer-amount-value">Rp ${formatNumber(data.total_amount)}</div>
                        </div>
                        <div class="bank-list">
                            <h3>Transfer to:</h3>
                            ${bankData.banks ? bankData.banks.map(b => `
                                <div class="bank-item">
                                    <div class="bank-name">${b.bank_name}</div>
                                    <div class="bank-details">${b.account_name}</div>
                                    <div class="bank-account-number">${b.account_number}</div>
                                </div>
                            `).join('') : '<p>No banks available</p>'}
                        </div>
                        <button class="btn-understood" onclick="document.querySelector('.bank-modal').remove(); window.location.href='/member/orders.php'">
                            Got It!
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        });
}

// ===== UTILITY FUNCTIONS =====
function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num);
}

// Close modal on outside click
window.onclick = function(event) {
    const voucherModal = document.getElementById('voucher-modal');
    if (event.target === voucherModal) {
        closeVoucherModal();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
