<?php
require_once __DIR__ . '/../../config.php';

if (!isAdmin()) {
    redirect('/admin/login.php');
}

$id = $_GET['id'] ?? 0;
$success = '';
$error = '';

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    redirect('/admin/orders/index.php');
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name as product_name, p.slug as product_slug
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_payment_status') {
        $payment_status = $_POST['payment_status'];
        try {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
            $stmt->execute([$payment_status, $id]);
            $success = 'Status pembayaran berhasil diupdate!';

            // Refresh order
            $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
            $stmt->execute([$id]);
            $order = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }

    if ($action === 'update_shipping_status') {
        $shipping_status = $_POST['shipping_status'];
        $tracking_number = $_POST['tracking_number'] ?? null;

        try {
            $stmt = $pdo->prepare("UPDATE orders SET shipping_status = ?, tracking_number = ? WHERE id = ?");
            $stmt->execute([$shipping_status, $tracking_number, $id]);
            $success = 'Status pengiriman berhasil diupdate!';

            // Refresh order
            $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
            $stmt->execute([$id]);
            $order = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

$page_title = 'Order Detail #' . $order['order_number'];
require_once __DIR__ . '/../includes/admin-header.php';
?>

<style>
/* Professional & Luxury Order Detail Page - Print Friendly */
.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 32px;
    padding-bottom: 20px;
    border-bottom: 2px solid #E5E7EB;
}

.order-header-left h1 {
    font-size: 28px;
    font-weight: 600;
    color: #111827;
    margin-bottom: 8px;
    letter-spacing: -0.5px;
}

.order-meta {
    font-size: 14px;
    color: #6B7280;
}

.order-header-actions {
    display: flex;
    gap: 12px;
}

/* Status Cards - Minimal Design */
.status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.status-card {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    padding: 20px;
    transition: all 0.2s;
}

.status-card:hover {
    border-color: #D1D5DB;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.status-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6B7280;
    font-weight: 600;
    margin-bottom: 8px;
}

.status-value {
    font-size: 20px;
    font-weight: 600;
    color: #111827;
}

/* Information Sections */
.info-section {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    padding: 24px;
    margin-bottom: 24px;
}

.section-header {
    font-size: 16px;
    font-weight: 600;
    color: #111827;
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid #E5E7EB;
}

.info-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 16px;
}

.info-item {
    margin-bottom: 16px;
}

.info-item-label {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6B7280;
    font-weight: 500;
    margin-bottom: 6px;
}

.info-item-value {
    font-size: 14px;
    color: #111827;
    font-weight: 400;
}

.info-item-value strong {
    font-weight: 600;
}

/* Product Table - Elegant */
.product-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 16px;
}

.product-table thead th {
    background: #F9FAFB;
    padding: 12px 16px;
    text-align: left;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6B7280;
    font-weight: 600;
    border-bottom: 2px solid #E5E7EB;
}

.product-table tbody td {
    padding: 16px;
    border-bottom: 1px solid #F3F4F6;
    font-size: 14px;
    color: #111827;
}

.product-table tbody tr:hover {
    background: #F9FAFB;
}

.product-table tfoot td {
    padding: 12px 16px;
    font-size: 14px;
    border-top: 2px solid #E5E7EB;
}

.product-table tfoot tr:last-child td {
    font-size: 16px;
    font-weight: 600;
    padding-top: 16px;
}

/* Status Badge */
.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    letter-spacing: 0.3px;
}

.status-badge.paid {
    background: #F0FDF4;
    color: #166534;
    border: 1px solid #BBF7D0;
}

.status-badge.pending {
    background: #FEF3C7;
    color: #92400E;
    border: 1px solid #FDE68A;
}

.status-badge.processing {
    background: #EFF6FF;
    color: #1E40AF;
    border: 1px solid #BFDBFE;
}

.status-badge.shipped {
    background: #EFF6FF;
    color: #1E40AF;
    border: 1px solid #BFDBFE;
}

.status-badge.delivered {
    background: #F0FDF4;
    color: #166534;
    border: 1px solid #BBF7D0;
}

.status-badge.cancelled {
    background: #FEF2F2;
    color: #991B1B;
    border: 1px solid #FECACA;
}

/* Forms - Clean */
.form-section {
    background: #F9FAFB;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 24px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 16px;
    margin-bottom: 16px;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    font-size: 13px;
    font-weight: 500;
    color: #374151;
    margin-bottom: 6px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #D1D5DB;
    border-radius: 6px;
    font-size: 14px;
    color: #111827;
    transition: all 0.2s;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #6B7280;
    box-shadow: 0 0 0 3px rgba(107, 114, 128, 0.1);
}

/* Tracking Display */
.tracking-box {
    background: #F9FAFB;
    border: 1px solid #E5E7EB;
    border-radius: 8px;
    padding: 24px;
    text-align: center;
    margin: 20px 0;
}

.tracking-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6B7280;
    font-weight: 600;
    margin-bottom: 12px;
}

.tracking-number {
    font-family: 'Courier New', monospace;
    font-size: 24px;
    font-weight: 600;
    color: #111827;
    letter-spacing: 2px;
    margin-bottom: 16px;
    padding: 12px;
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 6px;
}

.tracking-actions {
    display: flex;
    gap: 8px;
    justify-content: center;
    flex-wrap: wrap;
}

.tracking-actions a {
    padding: 8px 16px;
    background: #FFFFFF;
    border: 1px solid #D1D5DB;
    color: #374151;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
}

.tracking-actions a:hover {
    border-color: #9CA3AF;
    background: #F9FAFB;
}

/* Info Box */
.info-box {
    background: #FFFBEB;
    border: 1px solid #FCD34D;
    border-left: 3px solid #F59E0B;
    border-radius: 6px;
    padding: 16px;
    margin: 16px 0;
    font-size: 13px;
    color: #78350F;
}

.info-box strong {
    color: #92400E;
}

/* Buttons */
.btn-group {
    display: flex;
    gap: 12px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #111827;
    color: #FFFFFF;
}

.btn-primary:hover {
    background: #1F2937;
}

.btn-secondary {
    background: #FFFFFF;
    color: #374151;
    border: 1px solid #D1D5DB;
}

.btn-secondary:hover {
    border-color: #9CA3AF;
    background: #F9FAFB;
}

.btn-success {
    background: #059669;
    color: #FFFFFF;
}

.btn-success:hover {
    background: #047857;
}

/* Print Optimizations */
@media print {
    .admin-sidebar,
    .order-header-actions,
    .form-section,
    .btn,
    .btn-group {
        display: none !important;
    }

    .info-section,
    .status-card {
        border: 1px solid #000;
        box-shadow: none;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .order-header {
        flex-direction: column;
        gap: 16px;
    }

    .status-grid {
        grid-template-columns: 1fr;
    }

    .info-row {
        grid-template-columns: 1fr;
    }

    .product-table {
        font-size: 13px;
    }

    .product-table thead th,
    .product-table tbody td {
        padding: 8px;
    }
}
</style>

<!-- Page Header -->
<div class="order-header">
    <div class="order-header-left">
        <h1>Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
        <div class="order-meta">
            Dibuat pada <?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?> WIB
        </div>
    </div>
    <div class="order-header-actions">
        <a href="/admin/orders/print-a6.php?id=<?php echo $id; ?>" target="_blank" class="btn btn-secondary">
            Print Label
        </a>
        <a href="/admin/orders/index.php" class="btn btn-secondary">
            Kembali
        </a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Status Overview -->
<div class="status-grid">
    <div class="status-card">
        <div class="status-label">Pembayaran</div>
        <div class="status-value">
            <?php
            $payment_labels = [
                'pending' => 'Menunggu',
                'paid' => 'Lunas',
                'failed' => 'Gagal',
                'refunded' => 'Refund'
            ];
            echo $payment_labels[$order['payment_status']];
            ?>
        </div>
    </div>
    <div class="status-card">
        <div class="status-label">Pengiriman</div>
        <div class="status-value">
            <?php
            $shipping_labels = [
                'pending' => 'Menunggu',
                'processing' => 'Dikemas',
                'shipped' => 'Dikirim',
                'delivered' => 'Selesai',
                'cancelled' => 'Batal'
            ];
            echo $shipping_labels[$order['shipping_status']];
            ?>
        </div>
    </div>
    <div class="status-card">
        <div class="status-label">Total Pesanan</div>
        <div class="status-value">
            Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?>
        </div>
    </div>
</div>

<!-- Order Information -->
<div class="info-section">
    <div class="section-header">Informasi Pesanan</div>
    <div class="info-row">
        <div>
            <div class="info-item">
                <div class="info-item-label">Nomor Pesanan</div>
                <div class="info-item-value"><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Tanggal Pesanan</div>
                <div class="info-item-value"><?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?> WIB</div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Metode Pembayaran</div>
                <div class="info-item-value"><?php echo htmlspecialchars(strtoupper($order['payment_method'])); ?></div>
            </div>
        </div>
        <div>
            <div class="info-item">
                <div class="info-item-label">Status Pembayaran</div>
                <div class="info-item-value">
                    <span class="status-badge <?php echo $order['payment_status']; ?>">
                        <?php echo $payment_labels[$order['payment_status']]; ?>
                    </span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Status Pengiriman</div>
                <div class="info-item-value">
                    <span class="status-badge <?php echo $order['shipping_status']; ?>">
                        <?php echo $shipping_labels[$order['shipping_status']]; ?>
                    </span>
                </div>
            </div>
            <?php if ($order['tracking_number']): ?>
            <div class="info-item">
                <div class="info-item-label">Nomor Resi</div>
                <div class="info-item-value">
                    <strong style="font-family: 'Courier New', monospace; font-size: 15px;">
                        <?php echo htmlspecialchars($order['tracking_number']); ?>
                    </strong>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Customer Information -->
<div class="info-section">
    <div class="section-header">Informasi Pelanggan</div>
    <div class="info-row">
        <div>
            <div class="info-item">
                <div class="info-item-label">Nama Lengkap</div>
                <div class="info-item-value"><?php echo htmlspecialchars($order['customer_name']); ?></div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Email</div>
                <div class="info-item-value"><?php echo htmlspecialchars($order['customer_email']); ?></div>
            </div>
        </div>
        <div>
            <div class="info-item">
                <div class="info-item-label">Nomor Telepon</div>
                <div class="info-item-value"><?php echo htmlspecialchars($order['phone'] ?? '-'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-item-label">Alamat Pengiriman</div>
                <div class="info-item-value"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Order Items -->
<div class="info-section">
    <div class="section-header">Detail Produk</div>
    <table class="product-table">
        <thead>
            <tr>
                <th>Produk</th>
                <th>Varian</th>
                <th style="text-align: right;">Harga</th>
                <th style="text-align: center;">Qty</th>
                <th style="text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                <td><?php echo htmlspecialchars($item['variant_info'] ?? '-'); ?></td>
                <td style="text-align: right;">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                <td style="text-align: center;"><?php echo $item['quantity']; ?></td>
                <td style="text-align: right;">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" style="text-align: right;">Subtotal:</td>
                <td style="text-align: right;">Rp <?php echo number_format($order['total_amount'] - $order['shipping_cost'] + $order['discount_amount'], 0, ',', '.'); ?></td>
            </tr>
            <?php if ($order['discount_amount'] > 0): ?>
            <tr>
                <td colspan="4" style="text-align: right;">
                    Diskon <?php echo $order['voucher_code'] ? '(' . $order['voucher_code'] . ')' : ''; ?>:
                </td>
                <td style="text-align: right; color: #059669;">- Rp <?php echo number_format($order['discount_amount'], 0, ',', '.'); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td colspan="4" style="text-align: right;">Ongkir:</td>
                <td style="text-align: right;">Rp <?php echo number_format($order['shipping_cost'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="4" style="text-align: right; font-weight: 600;">TOTAL:</td>
                <td style="text-align: right; font-weight: 600;">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
            </tr>
        </tfoot>
    </table>
</div>

<!-- Update Payment Status -->
<div class="form-section">
    <div class="section-header">Update Status Pembayaran</div>
    <form method="POST">
        <input type="hidden" name="action" value="update_payment_status">
        <div class="form-group">
            <label for="payment_status">Status Pembayaran</label>
            <select id="payment_status" name="payment_status">
                <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>Lunas</option>
                <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>Gagal</option>
                <option value="refunded" <?php echo $order['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Refund</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Status Pembayaran</button>
    </form>
</div>

<!-- Update Shipping Status -->
<div class="form-section">
    <div class="section-header">Kelola Pengiriman & Tracking</div>

    <?php if ($order['tracking_number']): ?>
    <!-- Tracking Display -->
    <div class="tracking-box">
        <div class="tracking-label">Nomor Resi Aktif</div>
        <div class="tracking-number"><?php echo htmlspecialchars($order['tracking_number']); ?></div>
        <div class="tracking-actions">
            <a href="https://www.jne.co.id/id/tracking/trace" target="_blank">Track JNE</a>
            <a href="https://www.jet.co.id/track" target="_blank">Track J&T</a>
            <a href="https://sicepat.com/checkAwb" target="_blank">Track SiCepat</a>
            <a href="/admin/orders/print-a6.php?id=<?php echo $id; ?>" target="_blank">Print Label</a>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="action" value="update_shipping_status">

        <div class="form-grid">
            <div class="form-group">
                <label for="shipping_status">Status Pengiriman</label>
                <select id="shipping_status" name="shipping_status" required>
                    <option value="pending" <?php echo $order['shipping_status'] === 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                    <option value="processing" <?php echo $order['shipping_status'] === 'processing' ? 'selected' : ''; ?>>Sedang Dikemas</option>
                    <option value="shipped" <?php echo $order['shipping_status'] === 'shipped' ? 'selected' : ''; ?>>Sudah Dikirim</option>
                    <option value="delivered" <?php echo $order['shipping_status'] === 'delivered' ? 'selected' : ''; ?>>Sudah Diterima</option>
                    <option value="cancelled" <?php echo $order['shipping_status'] === 'cancelled' ? 'selected' : ''; ?>>Dibatalkan</option>
                </select>
            </div>
            <div class="form-group">
                <label for="tracking_number">Nomor Resi</label>
                <input
                    type="text"
                    id="tracking_number"
                    name="tracking_number"
                    value="<?php echo htmlspecialchars($order['tracking_number'] ?? ''); ?>"
                    placeholder="Contoh: JP1234567890ID"
                    style="font-family: 'Courier New', monospace;">
            </div>
        </div>

        <?php if (!$order['tracking_number'] && $order['payment_status'] === 'paid'): ?>
        <div class="info-box">
            <strong>Cara Mendapatkan Nomor Resi:</strong><br>
            1. Kunjungi counter ekspedisi (JNE/J&T/SiCepat)<br>
            2. Isi form pengiriman dan bayar ongkir<br>
            3. Dapatkan nomor resi dan label barcode<br>
            4. Input nomor resi di form ini dan simpan
        </div>
        <?php endif; ?>

        <div class="btn-group">
            <button type="submit" class="btn btn-success">Simpan Status & Tracking</button>
            <?php if ($order['tracking_number']): ?>
            <a href="/admin/orders/print-a6.php?id=<?php echo $id; ?>" target="_blank" class="btn btn-secondary">
                Print Label Pengiriman
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
