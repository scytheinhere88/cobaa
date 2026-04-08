<?php
/**
 * DORVE MEMBER LAYOUT — Unified sidebar (all member pages)
 * Usage: include this right after header.php
 */
if (!isset($user)) $user = getCurrentUser();
if (!isset($current_tier)) $current_tier = $user['current_tier'] ?? 'silver';
if (!isset($active_page)) $active_page = basename($_SERVER['PHP_SELF'], '.php');

// detect active nav item
function sa(string $key): string {
    global $active_page;
    $cur = $_SERVER['PHP_SELF'];
    $match = (strpos($cur, $key) !== false) || $active_page === $key;
    return $match ? ' class="active"' : '';
}

// pending orders count for mobile dot
$pending_count = 0;
try {
    global $pdo;
    $uid = $_SESSION['user_id'] ?? 0;
    $s = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id=? AND payment_status='pending'");
    $s->execute([$uid]);
    $pending_count = (int)$s->fetchColumn();
} catch(Exception $e) {}
?>
<div class="member-page">
<div class="member-wrap">

<!-- ── DESKTOP SIDEBAR ──────────────────────────── -->
<aside class="desk-sidebar">
    <div class="sidebar-user">
        <div class="sidebar-avatar">👤</div>
        <div class="sidebar-name"><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></div>
        <div class="sidebar-tier">⭐ <?= strtoupper($current_tier) ?></div>
    </div>
    <nav class="sidebar-nav">
        <div class="section-sep">Pesanan</div>
        <a href="/member/dashboard.php"<?= sa('dashboard') ?>>
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>
        <a href="/member/orders.php"<?= sa('orders') ?>>
            <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
            My Orders
        </a>

        <div class="section-sep">Akun</div>
        <a href="/member/wallet.php"<?= sa('wallet') ?>>
            <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 3H8a2 2 0 00-2 2v2h12V5a2 2 0 00-2-2z"/></svg>
            My Wallet
        </a>
        <a href="/member/address-book.php"<?= sa('address-book') ?>>
            <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg>
            Address Book
        </a>
        <a href="/member/referral.php"<?= sa('referral') ?>>
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
            My Referrals
        </a>
        <a href="/member/vouchers/"<?= sa('vouchers') ?>>
            <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="10" rx="2"/><path d="M7 12h.01M12 12h.01M17 12h.01"/></svg>
            My Vouchers
        </a>
        <a href="/member/reviews.php"<?= sa('reviews') ?>>
            <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            My Reviews
        </a>

        <div class="section-sep">Pengaturan</div>
        <a href="/member/profile.php"<?= sa('profile') ?>>
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Edit Profile
        </a>
        <a href="/member/password.php"<?= sa('password') ?>>
            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
            Ubah Password
        </a>
        <a href="/auth/logout.php" class="nav-logout">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Logout
        </a>
    </nav>
</aside>

<!-- ── MAIN CONTENT ──────────────────────────────── -->
<main class="member-main page-body-pad">
