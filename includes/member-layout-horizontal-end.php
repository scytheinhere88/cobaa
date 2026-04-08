<?php
// detect pending orders for mobile dot
$_m_pending = 0;
try {
    global $pdo;
    $uid = $_SESSION['user_id'] ?? 0;
    $s = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id=? AND payment_status='pending'");
    $s->execute([$uid]);
    $_m_pending = (int)$s->fetchColumn();
} catch(Exception $e) {}
$_m_path = $_SERVER['PHP_SELF'];
// Determine active bottom tab
$_m_active = 'account'; // default for all /member/ pages
if (strpos($_m_path, '/member/orders') !== false) $_m_active = 'orders';
elseif (strpos($_m_path, '/member/wallet') !== false) $_m_active = 'wallet';
elseif (strpos($_m_path, '/member/') === false) $_m_active = 'home';
?>
</main><!-- /member-main -->
</div><!-- /member-wrap -->

<!-- ── MOBILE BOTTOM NAV ──────────────────────── -->
<nav class="mobile-bottom-nav">
    <a href="/" <?= $_m_active === 'home' ? 'class="active"' : '' ?>>
        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        Beranda
    </a>
    <a href="/member/orders.php" <?= $_m_active === 'orders' ? 'class="active"' : '' ?>>
        <div class="mb-dot-wrap">
            <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
            <?php if ($_m_pending > 0): ?><span class="mb-dot"></span><?php endif; ?>
        </div>
        Pesanan
    </a>
    <a href="/member/wallet.php" <?= $_m_active === 'wallet' ? 'class="active"' : '' ?>>
        <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 3H8a2 2 0 00-2 2v2h12V5a2 2 0 00-2-2z"/></svg>
        Wallet
    </a>
    <a href="/member/dashboard.php" <?= $_m_active === 'account' ? 'class="active"' : '' ?>>
        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Saya
    </a>
</nav>

</div><!-- /member-page -->
