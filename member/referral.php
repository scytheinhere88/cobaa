<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$user = getCurrentUser();
$current_tier = $user['current_tier'] ?? 'silver';

try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_referrals,
               SUM(CASE WHEN rr.status='completed' THEN rr.reward_value ELSE 0 END) as total_commission,
               SUM(CASE WHEN rr.status='pending'   THEN rr.reward_value ELSE 0 END) as pending_commission
        FROM referral_rewards rr WHERE rr.referrer_id=?
    ");
    $stmt->execute([$user['id']]);
    $stats = $stmt->fetch();
} catch(Exception $e) { $stats = ['total_referrals'=>0,'total_commission'=>0,'pending_commission'=>0]; }

try {
    $stmt = $pdo->prepare("
        SELECT u.name, u.email, u.created_at,
               rr.reward_value, rr.status, rr.completed_at,
               (SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count
        FROM users u
        LEFT JOIN referral_rewards rr ON rr.referred_id=u.id AND rr.referrer_id=?
        WHERE u.referred_by=?
        ORDER BY u.created_at DESC
    ");
    $stmt->execute([$user['id'], $user['id']]);
    $referred_users = $stmt->fetchAll();
} catch(Exception $e) { $referred_users = []; }

try {
    $stmt = $pdo->prepare("
        SELECT v.*, rr.referred_id, u.name as referred_user_name
        FROM vouchers v
        LEFT JOIN referral_rewards rr ON v.code=CONCAT('REF',rr.id)
        LEFT JOIN users u ON rr.referred_id=u.id
        WHERE v.code LIKE 'REF%' AND rr.referrer_id=?
        ORDER BY v.created_at DESC
    ");
    $stmt->execute([$user['id']]);
    $referral_vouchers = $stmt->fetchAll();
} catch(Exception $e) { $referral_vouchers = []; }

$page_title = 'My Referrals - Dorve.id';
$active_page = 'referral';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<!-- ─── Hero + Code ───────────────────────────────── -->
<div class="m-card">
    <div class="m-referral-hero">
        <h2>🎁 Program Referral Saya</h2>
        <p>Ajak teman dan dapatkan Rp 50.000 untuk setiap referral berhasil!</p>
        <div class="m-code-wrap">
            <div class="m-code-box" id="referralCode"><?= htmlspecialchars($user['referral_code'] ?? '') ?></div>
            <button class="m-copy-btn" onclick="copyCode()">📋 Salin</button>
        </div>
        <div class="m-share-btns">
            <button class="m-share-btn m-share-wa" onclick="shareWA()">💬 WhatsApp</button>
            <button class="m-share-btn m-share-fb" onclick="shareFB()">📘 Facebook</button>
            <button class="m-share-btn m-share-tw" onclick="shareTW()">🐦 Twitter</button>
        </div>
    </div>
</div>

<!-- ─── Stats ─────────────────────────────────────── -->
<div class="m-referral-stats">
    <div class="m-ref-stat">
        <div class="n"><?= intval($stats['total_referrals'] ?? 0) ?></div>
        <div class="l">Total Referral</div>
    </div>
    <div class="m-ref-stat">
        <div class="n" style="font-size:15px">Rp <?= number_format($stats['total_commission'] ?? 0,0,',','.') ?></div>
        <div class="l">Komisi Diterima</div>
    </div>
    <div class="m-ref-stat">
        <div class="n" style="font-size:15px">Rp <?= number_format($stats['pending_commission'] ?? 0,0,',','.') ?></div>
        <div class="l">Komisi Pending</div>
    </div>
</div>

<!-- ─── Referred Users ────────────────────────────── -->
<div class="m-card">
    <div class="m-card-head"><h3>👥 Pengguna yang Diajak</h3></div>
    <?php if (empty($referred_users)): ?>
    <div class="m-empty">
        <span class="m-empty-icon">👥</span>
        <h3>Belum ada referral</h3>
        <p>Bagikan kode Anda untuk mulai menghasilkan!</p>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto">
    <table class="m-table">
        <thead>
            <tr><th>Nama</th><th>Bergabung</th><th>Order</th><th>Komisi</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php foreach ($referred_users as $r): ?>
        <tr>
            <td>
                <div style="font-weight:600;color:var(--m-text)"><?= htmlspecialchars($r['name']) ?></div>
                <div style="font-size:11.5px;color:var(--m-text-3)"><?= htmlspecialchars($r['email']) ?></div>
            </td>
            <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td><?= $r['order_count'] ?></td>
            <td>Rp <?= number_format($r['reward_value'] ?? 0,0,',','.') ?></td>
            <td>
                <?php if ($r['status'] === 'completed'): ?>
                <span class="m-badge m-badge-delivered">✓ Dibayar</span>
                <?php elseif ($r['status'] === 'pending'): ?>
                <span class="m-badge m-badge-pending">⏳ Pending</span>
                <?php else: ?>
                <span class="m-badge" style="background:#f5f0ea;color:var(--m-text-3)">Belum Mulai</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<!-- ─── How It Works ──────────────────────────────── -->
<div class="m-card">
    <div class="m-card-head"><h3>ℹ️ Cara Kerja Program Referral</h3></div>
    <div class="m-card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:20px">
            <?php
            $steps = [
                ['icon'=>'📤','title'=>'Bagikan Kode','desc'=>'Share kode referral unik Anda ke teman'],
                ['icon'=>'📝','title'=>'Teman Daftar','desc'=>'Teman mendaftar menggunakan kode Anda'],
                ['icon'=>'🛍️','title'=>'Teman Belanja','desc'=>'Teman menyelesaikan order pertama mereka'],
                ['icon'=>'💰','title'=>'Terima Komisi','desc'=>'Rp 50.000 masuk ke wallet Anda!'],
            ];
            foreach ($steps as $i => $s): ?>
            <div style="background:#faf8f5;border-radius:10px;padding:16px;text-align:center">
                <div style="width:40px;height:40px;border-radius:50%;background:var(--m-text);color:#fff;font-size:14px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 10px"><?= $i+1 ?></div>
                <div style="font-size:20px;margin-bottom:6px"><?= $s['icon'] ?></div>
                <div style="font-size:13px;font-weight:700;color:var(--m-text);margin-bottom:4px"><?= $s['title'] ?></div>
                <div style="font-size:12px;color:var(--m-text-3)"><?= $s['desc'] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="m-notice">
            <h4>💰 Potensi Penghasilan</h4>
            <ul>
                <li>5 referral = Rp 250.000</li>
                <li>10 referral = Rp 500.000</li>
                <li>20 referral = Rp 1.000.000</li>
                <li>50 referral = Rp 2.500.000</li>
            </ul>
        </div>
    </div>
</div>

<script>
function copyCode() {
    const code = '<?= addslashes($user['referral_code'] ?? '') ?>';
    if (navigator.clipboard) {
        navigator.clipboard.writeText(code).then(() => alert('✓ Kode disalin: ' + code));
    } else {
        const t = document.createElement('textarea');
        t.value = code; document.body.appendChild(t); t.select();
        document.execCommand('copy'); document.body.removeChild(t);
        alert('✓ Kode disalin: ' + code);
    }
}
function shareWA() {
    const code = '<?= addslashes($user['referral_code'] ?? '') ?>';
    const url  = '<?= defined('SITE_URL') ? SITE_URL : '/' ?>auth/register.php?ref=' + code;
    const text = `🎁 Belanja di Dorve House! Pakai kode: ${code}\nDapatkan bonus spesial!\nDaftar: ${url}`;
    window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank');
}
function shareFB() {
    const url = '<?= defined('SITE_URL') ? SITE_URL : '/' ?>auth/register.php?ref=<?= urlencode($user['referral_code'] ?? '') ?>';
    window.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url), '_blank', 'width=600,height=400');
}
function shareTW() {
    const code = '<?= addslashes($user['referral_code'] ?? '') ?>';
    const text = `Join Dorve House with my code ${code} and get special bonuses! 🎁`;
    window.open('https://twitter.com/intent/tweet?text=' + encodeURIComponent(text), '_blank', 'width=600,height=400');
}
</script>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
