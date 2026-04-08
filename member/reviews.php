<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$user = getCurrentUser();
$current_tier = $user['current_tier'] ?? 'silver';

$stmt = $pdo->prepare("
    SELECT r.*, p.name as product_name, p.slug as product_slug
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$reviews = $stmt->fetchAll();

$page_title = 'My Reviews - Dorve.id';
$active_page = 'reviews';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<div class="m-card">
    <div class="m-card-head">
        <div>
            <h3>My Reviews</h3>
            <div class="head-sub"><?= count($reviews) ?> ulasan diberikan</div>
        </div>
    </div>

    <?php if (empty($reviews)): ?>
    <div class="m-empty">
        <span class="m-empty-icon">⭐</span>
        <h3>Belum Ada Ulasan</h3>
        <p>Beli produk dan berikan ulasan Anda</p>
        <a href="/pages/all-products.php" class="m-btn m-btn-primary" style="margin-top:14px">Mulai Belanja</a>
    </div>
    <?php else: ?>
    <div style="padding:0 4px">
    <?php foreach ($reviews as $r): ?>
    <div style="padding:16px 20px;border-bottom:1px solid #f5f0ea">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:8px">
            <div>
                <a href="/pages/product-detail.php?slug=<?= htmlspecialchars($r['product_slug']) ?>"
                   style="font-size:13.5px;font-weight:700;color:var(--m-text);text-decoration:none;">
                    <?= htmlspecialchars($r['product_name']) ?>
                </a>
                <div style="font-size:11.5px;color:var(--m-text-3);margin-top:2px">
                    <?= date('d F Y', strtotime($r['created_at'])) ?>
                </div>
            </div>
            <span class="m-badge <?= $r['is_approved'] ? 'm-badge-approved' : 'm-badge-pending' ?>">
                <?= $r['is_approved'] ? '✓ Published' : '⏳ Pending' ?>
            </span>
        </div>
        <div style="color:var(--m-gold);font-size:15px;margin-bottom:6px">
            <?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5 - $r['rating']) ?>
        </div>
        <div style="font-size:13px;color:var(--m-text-2);line-height:1.6">
            <?= htmlspecialchars($r['comment']) ?>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
