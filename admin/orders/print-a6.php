<?php
/**
 * ADMIN - Print A6 Shipping Label (Luxury Edition)
 * Professional 105x148mm shipping label - Low ink, high elegance
 */
require_once __DIR__ . '/../../config.php';

$barcodeAvailable = class_exists('Picqer\Barcode\BarcodeGeneratorPNG');

if (!isAdmin()) {
    redirect('/admin/login.php');
}

$orderId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT o.*, u.name as customer_name, u.email, u.phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die('Order not found');
}

$stmt = $pdo->prepare("
    SELECT oi.*, p.name as product_name, p.image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM settings WHERE setting_key IN ('store_name', 'store_phone', 'store_address', 'store_city', 'store_postal_code')");
$stmt->execute();
$settings_rows = $stmt->fetchAll();
$settings = [];
foreach ($settings_rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$shipping_parts = explode("\n", $order['shipping_address']);
$address_line = implode(', ', $shipping_parts);

$barcodeImage = null;
if ($order['tracking_number'] && $barcodeAvailable) {
    try {
        $generator = new Picqer\Barcode\BarcodeGeneratorPNG();
        $barcodeData = $generator->getBarcode($order['tracking_number'], $generator::TYPE_CODE_128, 3, 60);
        $barcodeImage = 'data:image/png;base64,' . base64_encode($barcodeData);
    } catch (Exception $e) {
        $barcodeImage = null;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Shipping Label - Order #<?= $order['order_number'] ?></title>
    <style>
        @page {
            size: 105mm 148mm;
            margin: 0;
        }
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .label-container { page-break-after: avoid; }
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Helvetica Neue', 'Arial', sans-serif;
            width: 105mm;
            height: 148mm;
            background: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 3mm;
        }

        /* LUXURY LABEL CONTAINER - WHITE WITH BORDERS */
        .label-container {
            width: 100%;
            height: 142mm;
            border: 2.5px solid #000;
            border-radius: 2px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            background: #FFFFFF;
        }

        /* HEADER - LUXURY MINIMAL */
        .label-header {
            background: #FFFFFF;
            padding: 8px 10px;
            text-align: center;
            border-bottom: 2.5px solid #000;
        }

        .brand-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 4px;
        }

        .brand-logo {
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 3px;
            color: #000;
            font-family: 'Arial Black', sans-serif;
        }

        .brand-separator {
            width: 1px;
            height: 18px;
            background: #D1D5DB;
        }

        .brand-tagline {
            font-size: 8px;
            color: #6B7280;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        .store-info {
            font-size: 7px;
            color: #6B7280;
            margin-top: 2px;
        }

        .order-number {
            background: #000;
            color: #FFFFFF;
            padding: 4px 12px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: 700;
            display: inline-block;
            letter-spacing: 1.5px;
            margin-top: 4px;
        }

        /* BODY - CLEAN SECTIONS */
        .label-body {
            flex: 1;
            padding: 8px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            background: #FFFFFF;
        }

        /* ADDRESS SECTIONS - MINIMAL BORDERS */
        .address-section {
            border: 1.5px solid #000;
            border-radius: 2px;
            overflow: hidden;
            background: #FFFFFF;
        }

        .section-header {
            background: #F9FAFB;
            border-bottom: 1px solid #E5E7EB;
            padding: 4px 8px;
            font-size: 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #374151;
        }

        .section-content {
            padding: 6px 8px;
            font-size: 9px;
            line-height: 1.5;
            color: #111827;
        }

        .recipient-name {
            font-size: 11px;
            font-weight: 900;
            color: #000;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .contact-info {
            color: #6B7280;
            font-size: 8px;
            margin-bottom: 4px;
        }

        .address-text {
            color: #111827;
            line-height: 1.6;
        }

        .postal-badge {
            display: inline-block;
            background: #F9FAFB;
            border: 1px solid #000;
            padding: 2px 8px;
            border-radius: 3px;
            font-weight: 700;
            font-size: 9px;
            margin-top: 4px;
            color: #000;
        }

        /* TRACKING SECTION - LUXURY BARCODE */
        .tracking-section {
            border: 2px solid #000;
            border-radius: 2px;
            background: #FFFFFF;
            padding: 8px;
            margin: 4px 0;
        }

        .tracking-header {
            text-align: center;
            margin-bottom: 6px;
            padding-bottom: 4px;
            border-bottom: 1px dashed #D1D5DB;
        }

        .tracking-label {
            font-size: 9px;
            font-weight: 700;
            color: #374151;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .courier-badge {
            display: inline-block;
            background: #F9FAFB;
            border: 1px solid #000;
            padding: 2px 10px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: 700;
            margin-top: 3px;
            color: #000;
        }

        .barcode-box {
            background: #FFFFFF;
            border: 1.5px solid #E5E7EB;
            border-radius: 2px;
            padding: 10px;
            text-align: center;
            margin: 6px 0;
        }

        .barcode-img {
            width: 88%;
            height: 50px;
            margin: 4px auto;
            display: block;
            image-rendering: crisp-edges;
        }

        .tracking-number {
            background: #F9FAFB;
            border: 1px solid #000;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
            padding: 6px;
            border-radius: 2px;
            margin-top: 6px;
            text-align: center;
            word-break: break-all;
            color: #000;
        }

        .scan-note {
            font-size: 7px;
            color: #6B7280;
            text-align: center;
            margin-top: 4px;
            font-style: italic;
        }

        /* NO TRACKING WARNING */
        .warning-box {
            background: #FFFBEB;
            border: 2px dashed #F59E0B;
            border-radius: 2px;
            padding: 10px;
            text-align: center;
            margin: 4px 0;
        }

        .warning-icon {
            font-size: 20px;
            margin-bottom: 4px;
        }

        .warning-text {
            font-size: 8px;
            font-weight: 600;
            color: #92400E;
            line-height: 1.4;
        }

        /* PRODUCT LIST - CLEAN */
        .products-section {
            border: 1.5px solid #000;
            border-radius: 2px;
            overflow: hidden;
            background: #FFFFFF;
        }

        .product-list {
            padding: 6px 8px;
            font-size: 8px;
        }

        .product-item {
            padding: 3px 0;
            border-bottom: 1px dotted #E5E7EB;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .product-name {
            flex: 1;
            font-weight: 600;
            color: #111827;
        }

        .product-variant {
            color: #6B7280;
            font-size: 7px;
        }

        .product-qty {
            color: #374151;
            font-weight: 700;
            margin-left: 8px;
        }

        .total-amount {
            margin-top: 6px;
            padding-top: 6px;
            border-top: 2px solid #000;
            font-weight: 900;
            font-size: 10px;
            display: flex;
            justify-content: space-between;
            color: #000;
        }

        /* FOOTER - MINIMAL */
        .label-footer {
            background: #F9FAFB;
            border-top: 2px solid #000;
            padding: 5px;
            text-align: center;
            font-size: 7px;
            color: #6B7280;
        }

        .footer-brand {
            font-weight: 700;
            font-size: 8px;
            margin-bottom: 2px;
            color: #000;
            letter-spacing: 1px;
        }

        /* PRINT CONTROLS */
        .print-controls {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .btn-print {
            background: #111827;
            color: white;
        }

        .btn-print:hover {
            background: #1F2937;
            transform: translateY(-2px);
        }

        .btn-close {
            background: #FFFFFF;
            color: #374151;
            border: 1px solid #D1D5DB;
        }

        .btn-close:hover {
            background: #F9FAFB;
            border-color: #9CA3AF;
        }

        /* DORVE WATERMARK - SUBTLE */
        .dorve-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 60px;
            font-weight: 900;
            color: #F3F4F6;
            opacity: 0.3;
            letter-spacing: 10px;
            z-index: 0;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <!-- Print Controls -->
    <div class="print-controls no-print">
        <button onclick="window.print()" class="btn btn-print">
            Print Label
        </button>
        <button onclick="window.close()" class="btn btn-close">
            Close
        </button>
    </div>

    <!-- A6 Label Container -->
    <div class="label-container">
        <!-- HEADER -->
        <div class="label-header">
            <div class="brand-container">
                <div class="brand-logo">DORVE</div>
                <div class="brand-separator"></div>
                <div class="brand-tagline">OFFICIAL STORE</div>
            </div>
            <div class="store-info">
                <?= htmlspecialchars($settings['store_phone'] ?? '081377378859') ?> •
                <?= htmlspecialchars($settings['store_address'] ?? 'Jl. Anggrek No. 45C Gang Indah Poerwi') ?>
            </div>
            <div class="order-number">
                <?= htmlspecialchars($order['order_number']) ?>
            </div>
        </div>

        <!-- BODY -->
        <div class="label-body">
            <!-- FROM SECTION -->
            <div class="address-section">
                <div class="section-header">DARI / FROM</div>
                <div class="section-content">
                    <div class="recipient-name">
                        <?= htmlspecialchars($settings['store_name'] ?? 'DORVE OFFICIAL STORE') ?>
                    </div>
                    <div class="contact-info">
                        <?= htmlspecialchars($settings['store_phone'] ?? '081377378859') ?>
                    </div>
                    <div class="address-text">
                        <?= htmlspecialchars($settings['store_address'] ?? 'Jl. Anggrek No. 45C Gang Indah Poerwi') ?>,
                        <?= htmlspecialchars($settings['store_city'] ?? 'Jakarta') ?>
                        <?= htmlspecialchars($settings['store_postal_code'] ?? '12345') ?>
                    </div>
                </div>
            </div>

            <!-- TO SECTION -->
            <div class="address-section">
                <div class="section-header">KEPADA / TO</div>
                <div class="section-content">
                    <div class="recipient-name">
                        <?= htmlspecialchars($order['customer_name']) ?>
                    </div>
                    <div class="contact-info">
                        <?= htmlspecialchars($order['phone'] ?? '-') ?>
                    </div>
                    <div class="address-text">
                        <?= htmlspecialchars($address_line) ?>
                    </div>
                    <?php if ($order['shipping_postal_code']): ?>
                    <div class="postal-badge">
                        <?= htmlspecialchars($order['shipping_postal_code']) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TRACKING SECTION -->
            <?php if ($order['tracking_number']): ?>
            <div class="tracking-section">
                <div class="tracking-header">
                    <div class="tracking-label">TRACKING NUMBER</div>
                    <?php if ($order['shipping_courier']): ?>
                    <div class="courier-badge">
                        <?= strtoupper($order['shipping_courier']) ?>
                        <?= $order['shipping_service'] ? ' - ' . strtoupper($order['shipping_service']) : '' ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="barcode-box">
                    <?php if ($barcodeImage): ?>
                        <img src="<?= $barcodeImage ?>" alt="Barcode" class="barcode-img">
                    <?php else: ?>
                        <div style="height: 50px; display: flex; align-items: center; justify-content: center; font-size: 9px; color: #9CA3AF;">
                            Barcode library not installed
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tracking-number">
                    <?= htmlspecialchars($order['tracking_number']) ?>
                </div>

                <div class="scan-note">
                    Scan barcode saat pickup/drop-off
                </div>
            </div>
            <?php else: ?>
            <div class="warning-box">
                <div class="warning-icon">⚠️</div>
                <div class="warning-text">
                    Tracking number belum di-generate.<br>
                    Klik "Generate Label via Biteship" untuk mendapatkan tracking number di backend.
                </div>
            </div>
            <?php endif; ?>

            <!-- PRODUCTS -->
            <?php if (!empty($items)): ?>
            <div class="products-section">
                <div class="section-header">ISI PAKET (<?= count($items) ?> item)</div>
                <div class="product-list">
                    <?php foreach ($items as $item): ?>
                    <div class="product-item">
                        <div class="product-name">
                            <?= htmlspecialchars($item['product_name']) ?>
                            <?php if ($item['variant_info']): ?>
                            <span class="product-variant">(<?= htmlspecialchars($item['variant_info']) ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-qty">x<?= $item['quantity'] ?></div>
                    </div>
                    <?php endforeach; ?>
                    <div class="total-amount">
                        <span>TOTAL AMOUNT:</span>
                        <span>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- FOOTER -->
        <div class="label-footer">
            <div class="footer-brand">THANK YOU FOR SHOPPING AT DORVE!</div>
            <div>Printed: <?= date('d M Y, H:i') ?> WIB | dorve.id</div>
        </div>

        <!-- SUBTLE WATERMARK -->
        <div class="dorve-watermark">DORVE</div>
    </div>

    <script>
        // Optional: Auto print on load
        // window.addEventListener('load', () => {
        //     setTimeout(() => window.print(), 500);
        // });
    </script>
</body>
</html>
