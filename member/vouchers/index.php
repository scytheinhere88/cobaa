<?php
require_once __DIR__ . '/../../config.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$userId = $_SESSION['user_id'];
$user   = getCurrentUser();
$current_tier = $user['current_tier'] ?? 'silver';

foreach([
    "CREATE TABLE IF NOT EXISTS user_vouchers (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, voucher_id INT NOT NULL, assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP, used_at DATETIME NULL, INDEX(user_id))",
    "CREATE TABLE IF NOT EXISTS vouchers (id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(50) UNIQUE, name VARCHAR(200), type VARCHAR(50) DEFAULT 'discount', discount_type VARCHAR(20) DEFAULT 'percentage', discount_value DECIMAL(15,2) DEFAULT 0, min_purchase DECIMAL(15,2) DEFAULT 0, max_discount DECIMAL(15,2) NULL, is_active TINYINT DEFAULT 1, total_used INT DEFAULT 0, total_usage_limit INT NULL, valid_from DATETIME DEFAULT CURRENT_TIMESTAMP, valid_until DATETIME NULL, description TEXT NULL, image VARCHAR(500) NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)"
] as $sql) { try { $pdo->exec($sql); } catch(PDOException $e) {} }

try {
    $stmt = $pdo->prepare("
        SELECT v.*, uv.assigned_at,
               CASE WHEN v.total_usage_limit IS NOT NULL AND v.total_used >= v.total_usage_limit THEN 1 ELSE 0 END as is_limit_reached
        FROM user_vouchers uv
        INNER JOIN vouchers v ON uv.voucher_id=v.id
        WHERE uv.user_id=? AND v.is_active=1 AND v.valid_from<=NOW() AND v.valid_until>=NOW()
        ORDER BY v.type DESC, v.discount_value DESC
    ");
    $stmt->execute([$userId]);
    $allVouchers = $stmt->fetchAll();
} catch(PDOException $e) { $allVouchers = []; }

$discountVouchers = [];
$shippingVouchers = [];
foreach ($allVouchers as $v) {
    if ($v['type'] === 'free_shipping') $shippingVouchers[] = $v;
    else $discountVouchers[] = $v;
}

$page_title = 'My Vouchers - Dorve.id';
$active_page = 'vouchers';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/member-layout-horizontal.php';

function voucherCard($v, $type = 'discount') {
    $isShip = $type === 'shipping';
    $headClass = $isShip ? 'v-shipping' : 'v-discount';
    $typeLabel = $isShip ? '🚚 Free Shipping' : '💰 Discount Voucher';
    ob_start(); ?>
    <div class="m-voucher-card">
        <div class="m-voucher-head <?= $headClass ?>">
            <?php if (!empty($v['image'])): ?>
            <img src="/uploads/vouchers/<?= htmlspecialchars($v['image']) ?>" alt="" style="width:40px;height:40px;object-fit:contain;margin-bottom:8px;border-radius:6px">
            <?php endif; ?>
            <div class="m-voucher-type"><?= $typeLabel ?></div>
            <div class="m-voucher-code"><?= htmlspecialchars($v['code']) ?></div>
            <div class="m-voucher-disc">
                <?php if ($isShip): ?>FREE SHIPPING
                <?php elseif($v['discount_type']==='percentage'): ?><?= $v['discount_value'] ?>% OFF
                <?php else: ?>Rp <?= number_format($v['discount_value'],0,',','.') ?> OFF
                <?php endif; ?>
            </div>
        </div>
        <div class="m-voucher-body">
            <?php if ($v['min_purchase'] > 0): ?>
            <div class="m-voucher-meta">📦 Min. belanja: Rp <?= number_format($v['min_purchase'],0,',','.') ?></div>
            <?php endif; ?>
            <?php if ($v['max_discount'] > 0): ?>
            <div class="m-voucher-meta">🔝 Maks. diskon: Rp <?= number_format($v['max_discount'],0,',','.') ?></div>
            <?php endif; ?>
            <div class="m-voucher-meta">⏰ Berlaku hingga <?= date('d M Y', strtotime($v['valid_until'])) ?></div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px;padding-top:10px;border-top:1px solid #f5f0ea">
                <span style="font-size:11.5px;color:var(--m-text-3)"><?= htmlspecialchars($v['name'] ?? '') ?></span>
                <button onclick="copyVoucher('<?= htmlspecialchars($v['code']) ?>')" class="m-btn m-btn-outline m-btn-sm">📋 Salin</button>
            </div>
        </div>
    </div>
    <?php return ob_get_clean();
}
?>

<!-- ─── Discount Vouchers ─────────────────────────── -->
<div class="m-card">
    <div class="m-card-head">
        <div>
            <h3>💰 Voucher Diskon</h3>
            <div class="head-sub"><?= count($discountVouchers) ?> voucher tersedia</div>
        </div>
    </div>
    <?php if (empty($discountVouchers)): ?>
    <div class="m-empty">
        <span class="m-empty-icon">💸</span>
        <h3>Belum Ada Voucher Diskon</h3>
        <p>Voucher akan muncul di sini saat Anda mendapatkannya</p>
    </div>
    <?php else: ?>
    <div class="m-card-body">
        <div class="m-voucher-grid">
            <?php foreach ($discountVouchers as $v) echo voucherCard($v, 'discount'); ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ─── Shipping Vouchers ─────────────────────────── -->
<div class="m-card">
    <div class="m-card-head">
        <div>
            <h3>🚚 Voucher Gratis Ongkir</h3>
            <div class="head-sub"><?= count($shippingVouchers) ?> voucher tersedia</div>
        </div>
    </div>
    <?php if (empty($shippingVouchers)): ?>
    <div class="m-empty">
        <span class="m-empty-icon">📦</span>
        <h3>Belum Ada Voucher Ongkir</h3>
        <p>Voucher gratis ongkir akan muncul di sini</p>
    </div>
    <?php else: ?>
    <div class="m-card-body">
        <div class="m-voucher-grid">
            <?php foreach ($shippingVouchers as $v) echo voucherCard($v, 'shipping'); ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function copyVoucher(code) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(code).then(() => alert('✅ Kode "' + code + '" disalin!'));
    } else {
        const t = document.createElement('textarea');
        t.value = code; document.body.appendChild(t); t.select();
        document.execCommand('copy'); document.body.removeChild(t);
        alert('✅ Kode "' + code + '" disalin!');
    }
}
</script>

<?php
include __DIR__ . '/../../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../../includes/footer.php';
?>
