<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/tier-helper.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$user = getCurrentUser();
$uid  = $_SESSION['user_id'];

// Orders by status
try {
    $order_counts = ['all'=>0,'pending'=>0,'processing'=>0,'shipped'=>0,'delivered'=>0];
    $stmt = $pdo->prepare("SELECT payment_status, shipping_status, COUNT(*) as c FROM orders WHERE user_id=? GROUP BY payment_status, shipping_status");
    $stmt->execute([$uid]);
    foreach ($stmt->fetchAll() as $r) {
        $order_counts['all'] += $r['c'];
        if ($r['payment_status'] === 'pending') $order_counts['pending'] += $r['c'];
        elseif ($r['shipping_status'] === 'processing') $order_counts['processing'] += $r['c'];
        elseif ($r['shipping_status'] === 'shipped') $order_counts['shipped'] += $r['c'];
        elseif ($r['shipping_status'] === 'delivered') $order_counts['delivered'] += $r['c'];
    }
} catch(Exception $e) {
    $order_counts = array_fill_keys(['all','pending','processing','shipped','delivered'],0);
}

// Recent orders
try {
    $stmt = $pdo->prepare("SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id=o.id) as item_count FROM orders o WHERE o.user_id=? ORDER BY o.created_at DESC LIMIT 3");
    $stmt->execute([$uid]);
    $recent_orders = $stmt->fetchAll();
} catch(Exception $e) { $recent_orders = []; }

$wallet_balance = floatval($user['wallet_balance'] ?? 0);

// Vouchers count
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_vouchers uv JOIN vouchers v ON uv.voucher_id=v.id WHERE uv.user_id=? AND v.is_active=1 AND (v.valid_until IS NULL OR v.valid_until > NOW())");
    $stmt->execute([$uid]);
    $voucher_count = (int)$stmt->fetchColumn();
} catch(Exception $e) { $voucher_count = 0; }

// Tier
$current_tier  = $user['current_tier'] ?? 'bronze';
$tier_info     = getTierInfo($current_tier);
$tier_progress = getProgressToNextTier($user['total_topup'] ?? 0);

$page_title = 'My Account - Dorve.id';
$active_page = 'dashboard';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<!-- ─── Profile Hero ──────────────────────────────── -->
<div class="m-card">
    <div class="m-hero">
        <div class="m-hero-top">
            <div class="m-hero-avatar">👤</div>
            <div>
                <div class="m-hero-name"><?= htmlspecialchars($user['name'] ?? 'Member') ?></div>
                <div class="m-hero-email"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                <div class="m-hero-tier-badge">⭐ <?= strtoupper($current_tier) ?></div>
            </div>
        </div>
        <div class="m-hero-stats">
            <a href="/member/orders.php" class="m-hero-stat">
                <div class="n"><?= $order_counts['all'] ?></div>
                <div class="l">Total Order</div>
            </a>
            <a href="/member/wallet.php" class="m-hero-stat">
                <div class="n" style="font-size:13px">Rp <?= number_format($wallet_balance,0,',','.') ?></div>
                <div class="l">Wallet</div>
            </a>
            <a href="/member/vouchers/" class="m-hero-stat">
                <div class="n"><?= $voucher_count ?></div>
                <div class="l">Voucher</div>
            </a>
        </div>
    </div>
    <?php if (!empty($tier_progress)): ?>
    <div class="m-tier-progress">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <span style="font-size:12px;font-weight:600;color:var(--m-text-2)">Progress ke <?= ucfirst($tier_progress['next_tier'] ?? '') ?></span>
            <span style="font-size:11px;color:var(--m-text-3)"><?= number_format($tier_progress['remaining'] ?? 0,0,',','.') ?> lagi</span>
        </div>
        <div class="m-tier-track"><div class="m-tier-fill" style="width:<?= min(100,$tier_progress['percentage'] ?? 0) ?>%"></div></div>
        <div class="m-tier-labels"><span><?= strtoupper($current_tier) ?></span><span><?= strtoupper($tier_progress['next_tier'] ?? '') ?></span></div>
    </div>
    <?php endif; ?>
</div>

<!-- ─── Order Status ──────────────────────────────── -->
<div class="m-card">
    <div class="m-card-head">
        <h3>Pesanan Saya</h3>
        <a href="/member/orders.php">Lihat Semua →</a>
    </div>
    <div class="m-status-grid">
        <a href="/member/orders.php?status=pending" class="m-status-item">
            <div class="m-status-icon">
                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <?php if($order_counts['pending']>0): ?><span class="m-status-dot"><?= $order_counts['pending'] ?></span><?php endif; ?>
            </div>
            <span class="m-status-label">Belum Bayar</span>
        </a>
        <a href="/member/orders.php?status=processing" class="m-status-item">
            <div class="m-status-icon">
                <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <?php if($order_counts['processing']>0): ?><span class="m-status-dot"><?= $order_counts['processing'] ?></span><?php endif; ?>
            </div>
            <span class="m-status-label">Dikemas</span>
        </a>
        <a href="/member/orders.php?status=shipped" class="m-status-item">
            <div class="m-status-icon">
                <svg viewBox="0 0 24 24"><line x1="22" y1="12" x2="2" y2="12"/><path d="M5.45 5.11L2 12v6a2 2 0 002 2h16a2 2 0 002-2v-6l-3.45-6.89A2 2 0 0016.76 4H7.24a2 2 0 00-1.79 1.11z"/></svg>
                <?php if($order_counts['shipped']>0): ?><span class="m-status-dot"><?= $order_counts['shipped'] ?></span><?php endif; ?>
            </div>
            <span class="m-status-label">Dikirim</span>
        </a>
        <a href="/member/orders.php?status=delivered" class="m-status-item">
            <div class="m-status-icon">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <span class="m-status-label">Selesai</span>
        </a>
        <a href="/member/reviews.php" class="m-status-item">
            <div class="m-status-icon">
                <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </div>
            <span class="m-status-label">Nilai</span>
        </a>
    </div>
</div>

<!-- ─── Quick Menu ────────────────────────────────── -->
<div class="m-card">
    <div class="m-card-head"><h3>Layanan Saya</h3></div>
    <div class="m-quick-grid">
        <a href="/member/wallet.php" class="m-quick-item">
            <div class="m-quick-icon" style="background:#fef9c3">💰</div>
            <span class="m-quick-label">My Wallet</span>
        </a>
        <a href="/member/address-book.php" class="m-quick-item">
            <div class="m-quick-icon" style="background:#dbeafe">📍</div>
            <span class="m-quick-label">Alamat</span>
        </a>
        <a href="/member/vouchers/" class="m-quick-item">
            <div class="m-quick-icon" style="background:#fce7f3">🎫</div>
            <span class="m-quick-label">Voucher</span>
        </a>
        <a href="/member/referral.php" class="m-quick-item">
            <div class="m-quick-icon" style="background:#dcfce7">🎁</div>
            <span class="m-quick-label">Referral</span>
        </a>
        <a href="/member/reviews.php" class="m-quick-item">
            <div class="m-quick-icon" style="background:#fef3c7">⭐</div>
            <span class="m-quick-label">Ulasan</span>
        </a>
        <a href="/member/profile.php" class="m-quick-item">
            <div class="m-quick-icon" style="background:#f0fdf4">👤</div>
            <span class="m-quick-label">Profil</span>
        </a>
        <a href="/member/password.php" class="m-quick-item">
            <div class="m-quick-icon" style="background:#f5f5f5">🔒</div>
            <span class="m-quick-label">Password</span>
        </a>
        <a href="/pages/all-products.php" class="m-quick-item">
            <div class="m-quick-icon" style="background:#ede9fe">🛍️</div>
            <span class="m-quick-label">Belanja</span>
        </a>
    </div>
</div>

<!-- ─── Recent Orders ─────────────────────────────── -->
<div class="m-card">
    <div class="m-card-head">
        <h3>Pesanan Terbaru</h3>
        <a href="/member/orders.php">Lihat Semua →</a>
    </div>
    <div class="m-card-body">
        <?php if(empty($recent_orders)): ?>
        <div class="m-empty">
            <span class="m-empty-icon">🛍️</span>
            <h3>Belum ada pesanan</h3>
            <p>Yuk mulai belanja produk fashion pilihan</p>
            <a href="/pages/all-products.php" class="m-btn m-btn-primary" style="margin-top:14px">Mulai Belanja</a>
        </div>
        <?php else: ?>
        <?php foreach($recent_orders as $o):
            $status = $o['payment_status'] === 'pending' ? 'Belum Bayar' :
                ($o['shipping_status'] === 'shipped' ? 'Dikirim' :
                ($o['shipping_status'] === 'delivered' ? 'Selesai' : 'Diproses'));
            $badge = $o['payment_status'] === 'pending' ? 'm-badge-pending' :
                ($o['shipping_status'] === 'shipped' ? 'm-badge-shipped' :
                ($o['shipping_status'] === 'delivered' ? 'm-badge-delivered' : 'm-badge-processing'));
        ?>
        <a href="/member/order-detail.php?id=<?= $o['id'] ?>" class="m-order-row">
            <img src="/public/images/logo.png" alt="Order" class="m-order-img">
            <div class="m-order-info">
                <div class="name">Order #<?= $o['id'] ?></div>
                <div class="meta"><?= $o['item_count'] ?? 1 ?> item · <?= date('d M Y', strtotime($o['created_at'])) ?></div>
                <div class="price">Rp <?= number_format($o['total_amount'],0,',','.') ?></div>
            </div>
            <span class="m-badge <?= $badge ?>"><?= $status ?></span>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
