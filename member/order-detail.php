<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$user = getCurrentUser();
$current_tier = $user['current_tier'] ?? 'silver';
$id = $_GET['id'] ?? 0;

// Auto-create missing columns
try {
    $cols = [
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS order_number VARCHAR(50) NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS tracking_number VARCHAR(200) NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS shipping_status VARCHAR(50) DEFAULT 'pending'",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS shipping_cost DECIMAL(15,2) DEFAULT 0",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(15,2) DEFAULT 0",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS voucher_code VARCHAR(100) NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) DEFAULT 'midtrans'",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS expired_at DATETIME NULL",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS notes TEXT NULL",
        "ALTER TABLE order_items ADD COLUMN IF NOT EXISTS color VARCHAR(50) NULL",
        "ALTER TABLE order_items ADD COLUMN IF NOT EXISTS size VARCHAR(20) NULL",
        "ALTER TABLE order_items ADD COLUMN IF NOT EXISTS unit_price DECIMAL(15,2) DEFAULT 0",
        "ALTER TABLE order_items ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) NULL",
    ];
    foreach ($cols as $sql) { try { $pdo->exec($sql); } catch(PDOException $e) {} }
} catch(Exception $e) {}

// Get order details - make sure it belongs to current user
$stmt = $pdo->prepare("
    SELECT * FROM orders
    WHERE id = ? AND user_id = ?
");
$stmt->execute([$id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('/member/orders.php');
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

// Check if there's a pending cancellation request
$cancelRequest = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM cancellation_requests WHERE order_id = ? AND user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$id, $_SESSION['user_id']]);
    $cancelRequest = $stmt->fetch();
} catch (Exception $e) {
    // Table might not exist yet
}

$page_title = 'Order Detail - Dorve';
$active_page = 'orders';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<style>
/* ── Bridge: order-detail legacy classes → member.css ── */
.back-link { display:inline-flex;align-items:center;gap:6px;color:var(--m-text-3);text-decoration:none;font-size:13px;font-weight:500;margin-bottom:18px;transition:color .15s; }
.back-link:hover { color:var(--m-text); gap:10px; }
.page-header { margin-bottom:22px; }
.page-header h1 { font-family:'Playfair Display',serif; font-size:26px; font-weight:700; color:var(--m-text); margin-bottom:4px; }
.page-header p { font-size:13px; color:var(--m-text-3); }
.info-card { background:#fff; border-radius:var(--m-radius); box-shadow:var(--m-shadow); overflow:hidden; margin-bottom:16px; }
.card-header { padding:14px 18px; border-bottom:1px solid #f5f0ea; background:#faf8f5; }
.card-header h2 { font-size:13.5px; font-weight:700; color:var(--m-text); margin:0; }
.card-body { padding:18px; }
.status-badge { display:inline-flex;align-items:center;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap; }
.status-paid,.status-delivered,.status-completed { background:#d1fae5; color:#065f46; }
.status-pending { background:#fef9c3; color:#92400e; }
.status-processing { background:#dbeafe; color:#1e40af; }
.status-shipped,.status-courier_picked_up { background:#e0f2fe; color:#0369a1; }
.status-cancelled { background:#fef2f2; color:#991b1b; }
.info-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.info-item .info-label { font-size:11.5px; color:var(--m-text-3); margin-bottom:3px; }
.info-item .info-value { font-size:13.5px; font-weight:600; color:var(--m-text); }
.order-item-row { display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid #f5f0ea; }
.order-item-row:last-child { border-bottom:none; }
.item-image { width:60px;height:60px;object-fit:cover;border-radius:8px;flex-shrink:0;background:#f5efe7;border:1px solid var(--m-border); }
.item-info { flex:1;min-width:0; }
.item-name { font-size:13.5px;font-weight:600;color:var(--m-text); }
.item-meta { font-size:12px;color:var(--m-text-3);margin-top:2px; }
.item-price { font-size:13.5px;font-weight:700;color:var(--m-text);flex-shrink:0; }
.order-summary { background:#faf8f5; border-radius:var(--m-radius-sm); padding:16px; }
.summary-row { display:flex;justify-content:space-between;padding:7px 0;font-size:13px;color:var(--m-text-2); }
.summary-row.total { font-size:16px;font-weight:700;color:var(--m-text);padding-top:12px;border-top:2px solid var(--m-border);margin-top:4px; }
.btn { display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:var(--m-radius-sm);font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;transition:all .18s;border:none;font-family:inherit; }
.btn-primary { background:var(--m-text); color:#fff; }
.btn-primary:hover { background:#2d2d2d; }
.btn-secondary { background:#f5f0ea; color:var(--m-text); }
.payment-step { display:flex;gap:14px;padding:14px 0;border-bottom:1px solid #f5f0ea;align-items:flex-start; }
.payment-step:last-child { border-bottom:none; }
.step-icon { width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0; }
.step-icon.done   { background:#d1fae5; color:#065f46; }
.step-icon.active { background:var(--m-text); color:#fff; }
.step-icon.pending{ background:#f5f0ea; color:var(--m-text-3); }
.step-title { font-size:13.5px;font-weight:600;color:var(--m-text); }
.step-date  { font-size:11.5px;color:var(--m-text-3);margin-top:2px; }
.alert { padding:12px 16px;border-radius:var(--m-radius-sm);margin-bottom:16px;font-size:13.5px; }
.alert-info    { background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe; }
.alert-success { background:#f0fdf4;color:#166534;border:1px solid #bbf7d0; }
.modal { display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);backdrop-filter:blur(4px);overflow-y:auto;padding:40px 16px; }
.modal.open { display:flex;align-items:flex-start;justify-content:center; }
.modal-content { background:#fff;border-radius:var(--m-radius);max-width:480px;width:100%;margin:auto;padding:28px;box-shadow:0 20px 50px rgba(0,0,0,.22); }
.modal-title { font-family:'Playfair Display',serif;font-size:20px;font-weight:700;margin-bottom:14px;color:var(--m-text); }
.modal-buttons { display:flex;gap:10px;margin-top:20px; }
.modal-buttons button { flex:1;padding:11px;border-radius:var(--m-radius-sm);font-weight:700;cursor:pointer;font-size:13px;transition:all .18s;border:none; }
.btn-confirm { background:var(--m-text);color:#fff; }
.btn-cancel  { background:#f5f0ea;color:var(--m-text); }
.upload-section { margin-top:18px; }
.upload-box { border:2px dashed var(--m-border);padding:22px;border-radius:var(--m-radius-sm);text-align:center;cursor:pointer;transition:all .18s; }
.upload-box:hover { border-color:var(--m-gold);background:#faf7f2; }
.upload-box input { display:none; }
@media(max-width:768px){ .info-grid{grid-template-columns:1fr} }
</style>

<!-- Content inside prof-content (already opened by member-layout-horizontal.php) -->
<a href="/member/orders.php" class="back-link">
    ← Kembali ke Pesanan Saya
</a>

<div class="page-header">
    <h1>Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
    <p>Dipesan pada <?php echo date('d F Y, H:i', strtotime($order['created_at'])); ?> WIB</p>
</div>

<!-- Order Info Grid -->
<div class="order-info-grid">
    <div class="info-card">
        <h3>Status Pembayaran</h3>
        <div class="value">
            <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                <?php
                $payment_labels = [
                    'pending' => 'Menunggu',
                    'paid' => 'Lunas',
                    'failed' => 'Gagal',
                    'refunded' => 'Refund'
                ];
                echo $payment_labels[$order['payment_status']];
                ?>
            </span>
        </div>
    </div>

    <div class="info-card">
        <h3>Status Pengiriman</h3>
        <div class="value">
            <span class="status-badge status-<?php echo $order['shipping_status']; ?>">
                <?php
                $shipping_labels = [
                    'pending' => 'Menunggu',
                    'processing' => 'Diproses',
                    'shipped' => 'Dikirim',
                    'delivered' => 'Selesai',
                    'cancelled' => 'Dibatalkan'
                ];
                echo $shipping_labels[$order['shipping_status']];
                ?>
            </span>
        </div>
    </div>

    <div class="info-card">
        <h3>Metode Pembayaran</h3>
        <div class="value"><?php echo htmlspecialchars(strtoupper($order['payment_method'])); ?></div>
    </div>

    <div class="info-card">
        <h3>Total Pembayaran</h3>
        <div class="value" style="color: #10B981;">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></div>
    </div>
</div>

<!-- Cancel Order Section -->
<?php
// Show cancel section if order can be cancelled
$canCancel = (
    $order['shipping_status'] !== 'delivered' &&
    $order['shipping_status'] !== 'cancelled' &&
    $order['payment_status'] !== 'refunded'
);

if ($canCancel || $cancelRequest):
?>
<div class="cancel-section <?php echo $cancelRequest ? $cancelRequest['status'] : ''; ?>">
    <?php if (!$cancelRequest): ?>
        <!-- No request yet - Show cancel button -->
        <div class="cancel-title">🚫 Batalkan Pesanan</div>
        <div class="cancel-description">
            Jika Anda ingin membatalkan pesanan ini, mohon berikan alasan pembatalan.
            Tim kami akan mereview permintaan Anda dan menghubungi Anda segera.
        </div>
        <form id="cancelForm" class="cancel-form">
            <?= csrfField() ?>
            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
            <textarea
                name="reason"
                placeholder="Tuliskan alasan pembatalan (minimal 10 karakter)..."
                required
                minlength="10"></textarea>
            <button type="submit" class="btn-cancel" id="cancelBtn">
                📝 Ajukan Pembatalan
            </button>
        </form>
    <?php elseif ($cancelRequest['status'] === 'pending'): ?>
        <!-- Pending request -->
        <div class="cancel-title">⏳ Permintaan Pembatalan Sedang Diproses</div>
        <div class="cancel-description">
            Permintaan pembatalan Anda sedang direview oleh tim kami. Mohon tunggu konfirmasi.
        </div>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Alasan Pembatalan:</div>
            <div class="cancel-info-text">"<?php echo nl2br(htmlspecialchars($cancelRequest['reason'])); ?>"</div>
        </div>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Status:</div>
            <div>
                <span class="cancel-status-badge pending">⏳ PENDING REVIEW</span>
            </div>
        </div>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Diajukan Pada:</div>
            <div class="cancel-info-text"><?php echo date('d F Y, H:i', strtotime($cancelRequest['created_at'])); ?> WIB</div>
        </div>
    <?php elseif ($cancelRequest['status'] === 'approved'): ?>
        <!-- Approved request -->
        <div class="cancel-title">✅ Pembatalan Disetujui</div>
        <div class="cancel-description">
            Permintaan pembatalan Anda telah disetujui. Refund telah dimasukkan ke wallet Anda.
        </div>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Status:</div>
            <div>
                <span class="cancel-status-badge approved">✅ APPROVED</span>
            </div>
        </div>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Jumlah Refund:</div>
            <div class="cancel-info-text" style="font-size: 20px; font-weight: 700; color: #10B981;">
                Rp <?php echo number_format($cancelRequest['refund_amount'], 0, ',', '.'); ?>
            </div>
        </div>
        <?php if ($cancelRequest['admin_notes']): ?>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Catatan Admin:</div>
            <div class="cancel-info-text"><?php echo nl2br(htmlspecialchars($cancelRequest['admin_notes'])); ?></div>
        </div>
        <?php endif; ?>
    <?php elseif ($cancelRequest['status'] === 'rejected'): ?>
        <!-- Rejected request -->
        <div class="cancel-title">❌ Pembatalan Ditolak</div>
        <div class="cancel-description">
            Permintaan pembatalan Anda ditolak. Order akan tetap diproses.
        </div>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Status:</div>
            <div>
                <span class="cancel-status-badge rejected">❌ REJECTED</span>
            </div>
        </div>
        <?php if ($cancelRequest['admin_notes']): ?>
        <div class="cancel-info-box">
            <div class="cancel-info-label">Alasan Penolakan:</div>
            <div class="cancel-info-text"><?php echo nl2br(htmlspecialchars($cancelRequest['admin_notes'])); ?></div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Tracking Card -->
<?php if ($order['tracking_number']): ?>
<div class="tracking-card">
    <h3>📦 NOMOR RESI PENGIRIMAN</h3>
    <div class="tracking-number"><?php echo htmlspecialchars($order['tracking_number']); ?></div>
    <p style="opacity: 0.9; margin-bottom: 16px;">Gunakan nomor resi di atas untuk melacak paket Anda</p>
    <div class="tracking-links">
        <a href="https://www.jne.co.id/id/tracking/trace" target="_blank" class="tracking-link">🚚 Lacak di JNE</a>
        <a href="https://www.jet.co.id/track" target="_blank" class="tracking-link">🚚 Lacak di J&T</a>
        <a href="https://sicepat.com/checkAwb" target="_blank" class="tracking-link">🚚 Lacak di SiCepat</a>
    </div>
</div>
<?php endif; ?>

<!-- Status Timeline -->
<div class="status-timeline">
    <h2 class="timeline-title">Status Pesanan</h2>
    <div class="timeline">
        <div class="timeline-item <?php echo in_array($order['shipping_status'], ['pending', 'processing', 'shipped', 'delivered']) ? 'active' : ''; ?>">
            <div class="timeline-status">Pesanan Dibuat</div>
            <div class="timeline-date"><?php echo date('d M Y, H:i', strtotime($order['created_at'])); ?></div>
        </div>

        <?php if ($order['payment_status'] === 'paid'): ?>
        <div class="timeline-item active">
            <div class="timeline-status">Pembayaran Diterima</div>
            <div class="timeline-date">Verified</div>
        </div>
        <?php endif; ?>

        <div class="timeline-item <?php echo in_array($order['shipping_status'], ['processing', 'shipped', 'delivered']) ? 'active' : ''; ?>">
            <div class="timeline-status">Pesanan Diproses</div>
            <div class="timeline-date"><?php echo $order['shipping_status'] === 'processing' ? 'Sedang dikemas' : ''; ?></div>
        </div>

        <div class="timeline-item <?php echo in_array($order['shipping_status'], ['shipped', 'delivered']) ? 'active' : ''; ?>">
            <div class="timeline-status">Pesanan Dikirim</div>
            <?php if ($order['tracking_number']): ?>
                <div class="timeline-date">Resi: <?php echo htmlspecialchars($order['tracking_number']); ?></div>
            <?php endif; ?>
        </div>

        <div class="timeline-item <?php echo $order['shipping_status'] === 'delivered' ? 'active' : ''; ?>">
            <div class="timeline-status">Pesanan Diterima</div>
            <div class="timeline-date"><?php echo $order['shipping_status'] === 'delivered' ? 'Selesai' : 'Menunggu konfirmasi'; ?></div>
        </div>
    </div>
</div>

<!-- Order Items -->
<div class="items-card">
    <h2 class="items-title">Detail Produk</h2>
    <?php foreach ($items as $item): ?>
    <div class="item-row">
        <div class="item-info">
            <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
            <?php if ($item['variant_info']): ?>
                <div class="item-variant"><?php echo htmlspecialchars($item['variant_info']); ?></div>
            <?php endif; ?>
        </div>
        <div class="item-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
        <div class="item-quantity">x <?php echo $item['quantity']; ?></div>
        <div class="item-total">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></div>
    </div>
    <?php endforeach; ?>

    <div class="order-summary">
        <div class="summary-row">
            <span>Subtotal:</span>
            <span>Rp <?php echo number_format($order['total_amount'] - $order['shipping_cost'] + $order['discount_amount'], 0, ',', '.'); ?></span>
        </div>
        <?php if ($order['discount_amount'] > 0): ?>
        <div class="summary-row" style="color: #10B981;">
            <span>Diskon <?php echo $order['voucher_code'] ? '(' . $order['voucher_code'] . ')' : ''; ?>:</span>
            <span>- Rp <?php echo number_format($order['discount_amount'], 0, ',', '.'); ?></span>
        </div>
        <?php endif; ?>
        <div class="summary-row">
            <span>Ongkos Kirim:</span>
            <span>Rp <?php echo number_format($order['shipping_cost'], 0, ',', '.'); ?></span>
        </div>
        <div class="summary-row total">
            <span>TOTAL:</span>
            <span>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
        </div>
    </div>
</div>

<!-- Shipping Address -->
<div class="shipping-address-card">
    <h2 class="address-title">Alamat Pengiriman</h2>
    <div class="address-text">
        <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
    </div>
</div>

<script>
// Handle cancellation request form
document.getElementById('cancelForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();

    const form = e.target;
    const btn = document.getElementById('cancelBtn');
    const reason = form.reason.value.trim();

    if (reason.length < 10) {
        alert('Alasan pembatalan minimal 10 karakter');
        return;
    }

    if (!confirm('Apakah Anda yakin ingin mengajukan pembatalan pesanan ini?')) {
        return;
    }

    btn.disabled = true;
    btn.textContent = '⏳ Mengirim...';

    try {
        const formData = new FormData(form);

        const response = await fetch('/api/orders/request-cancel.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            alert('✅ ' + data.message);
            location.reload();
        } else {
            alert('❌ Error: ' + data.error);
            btn.disabled = false;
            btn.textContent = '📝 Ajukan Pembatalan';
        }
    } catch (error) {
        alert('❌ Terjadi kesalahan. Mohon coba lagi.');
        btn.disabled = false;
        btn.textContent = '📝 Ajukan Pembatalan';
    }
});
</script>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
