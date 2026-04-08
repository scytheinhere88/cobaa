<?php
/**
 * DORVE Admin Panel — Header v4
 */
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= $page_title ?? 'Admin — Dorve.id' ?></title>
<link rel="icon" href="/public/images/fav.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<link rel="stylesheet" href="/admin/assets/admin-style.css?v=4">
<link rel="stylesheet" href="/admin/assets/admin-override.css?v=4">
</head>
<body>
<div class="admin-layout">

<?php
// ── Count badges ────────────────────────────────────────────
$sb = [];
try { $sb['orders']   = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','processing')")->fetchColumn(); } catch(Exception $e) { $sb['orders']=0; }
try { $sb['cancel']   = (int)$pdo->query("SELECT COUNT(*) FROM cancellation_requests WHERE status='pending'")->fetchColumn(); } catch(Exception $e) { $sb['cancel']=0; }
try { $sb['smart']    = (int)$pdo->query("SELECT COUNT(*) FROM smart_order_checks WHERE status='pending'")->fetchColumn(); } catch(Exception $e) { $sb['smart']=0; }
try { $sb['deposits'] = (int)$pdo->query("SELECT COUNT(*) FROM wallet_transactions WHERE status='pending' AND type IN ('topup','deposit')")->fetchColumn(); } catch(Exception $e) { $sb['deposits']=0; }
try { $sb['feedback'] = (int)$pdo->query("SELECT COUNT(*) FROM feedback WHERE status='new'")->fetchColumn(); } catch(Exception $e) { $sb['feedback']=0; }
try { $sb['messages'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn(); } catch(Exception $e) { $sb['messages']=0; }
try { $sb['newsubs']  = (int)$pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status='active'")->fetchColumn(); } catch(Exception $e) { $sb['newsubs']=0; }
$sb['total'] = $sb['orders'] + $sb['deposits'] + $sb['feedback'] + $sb['messages'];

$cur = $_SERVER['PHP_SELF'];
function isAct(string $p): string {
    global $cur;
    return (strpos($cur,$p)!==false) ? ' active' : '';
}
function nb(int $n, string $c=''): string {
    return $n>0 ? '<span class="nav-badge '.$c.'">'.$n.'</span>' : '';
}
?>

<!-- ── Mobile Topbar ────────────────────────────────────────── -->
<button class="mobile-menu-toggle" id="mobileToggle" aria-label="Menu">
    <span class="mob-hamburger"><span></span><span></span><span></span></span>
    <span class="mob-logo">
        <img src="/public/images/logo.png" alt="Dorve"
             style="height:24px;width:auto;object-fit:contain"
             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <span class="mob-logo-mark" style="display:none">D</span>
        <span class="mob-logo-text">DORVE</span>
    </span>
    <span>
        <?php if($sb['total']>0): ?>
        <span class="mob-notif-btn">🔔<span class="mob-notif-dot"></span></span>
        <?php endif; ?>
    </span>
</button>

<!-- ── Sidebar Overlay ──────────────────────────────────────── -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ── Sidebar ──────────────────────────────────────────────── -->
<aside class="admin-sidebar" id="adminSidebar">

    <a href="/admin/index.php" class="admin-logo" id="adminLogo">
        <img src="/public/images/logo.png" alt="Dorve"
             id="logoImg"
             style="height:30px;width:auto;object-fit:contain;border-radius:6px;flex-shrink:0"
             onerror="this.style.display='none';document.getElementById('logoMark').style.display='flex'">
        <div id="logoMark" class="admin-logo-mark" style="display:none">D</div>
        <div class="admin-logo-info">
            <span class="admin-logo-name">Dorve</span>
            <span class="admin-logo-role">Admin Panel</span>
        </div>
    </a>

    <nav class="admin-nav" id="adminNav">

        <div class="nav-section-title">Overview</div>
        <a href="/admin/index.php" class="nav-item<?= (basename($cur)==='index.php'&&strpos($cur,'/admin/index.php')!==false)?' active':'' ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="/admin/business-growth/index.php" class="nav-item<?= isAct('/business-growth/') ?>">
            <span class="nav-icon">📈</span> Business Growth
        </a>

        <div class="nav-section-title">Katalog</div>
        <a href="/admin/products/index.php" class="nav-item<?= isAct('/products/') ?>">
            <span class="nav-icon">🛍️</span> Produk
        </a>
        <a href="/admin/categories/index.php" class="nav-item<?= isAct('/categories/') ?>">
            <span class="nav-icon">📁</span> Kategori
        </a>
        <a href="/admin/promotion/index.php" class="nav-item<?= (strpos($cur,'/promotion/')!==false&&strpos($cur,'marquee')===false)?' active':'' ?>">
            <span class="nav-icon">📢</span> Promosi & Banner
        </a>

        <div class="nav-section-title">Transaksi</div>
        <a href="/admin/orders/index.php" class="nav-item<?= (strpos($cur,'/orders/index.php')!==false)?' active':'' ?>">
            <span class="nav-icon">📦</span> Pesanan <?= nb($sb['orders']) ?>
        </a>
        <a href="/admin/orders/cancellation-requests.php" class="nav-item nav-sub<?= isAct('/cancellation-requests.php') ?>">
            ↳ Pembatalan <?= nb($sb['cancel'],'orange') ?>
        </a>
        <a href="/admin/orders/smart-dashboard.php" class="nav-item nav-special emerald<?= isAct('/smart-dashboard.php') ?>">
            <span class="nav-icon">🧠</span> Intelligence Check <?= nb($sb['smart']) ?>
        </a>
        <a href="/admin/deposits/index.php" class="nav-item<?= isAct('/deposits/') ?>">
            <span class="nav-icon">💰</span> Deposit Wallet <?= nb($sb['deposits']) ?>
        </a>
        <a href="/admin/shipping/index.php" class="nav-item<?= isAct('/shipping/') ?>">
            <span class="nav-icon">🚚</span> Pengiriman
        </a>

        <div class="nav-section-title">Pengguna</div>
        <a href="/admin/users/index.php" class="nav-item<?= isAct('/users/') ?>">
            <span class="nav-icon">👥</span> Member
        </a>
        <a href="/admin/referrals/index.php" class="nav-item<?= isAct('/referrals/') ?>">
            <span class="nav-icon">🤝</span> Referral
        </a>
        <a href="/admin/vouchers/index.php" class="nav-item<?= isAct('/vouchers/') ?>">
            <span class="nav-icon">🎫</span> Voucher
        </a>
        <a href="/admin/reviews/index.php" class="nav-item<?= isAct('/reviews/') ?>">
            <span class="nav-icon">⭐</span> Reviews
        </a>

        <div class="nav-section-title">Komunikasi</div>
        <a href="/admin/feedback/index.php" class="nav-item<?= isAct('/feedback/') ?>">
            <span class="nav-icon">💬</span> Kritik & Saran <?= nb($sb['feedback']) ?>
        </a>
        <a href="/admin/messages/index.php" class="nav-item<?= isAct('/messages/') ?>">
            <span class="nav-icon">📩</span> Pesan Kontak <?= nb($sb['messages']) ?>
        </a>
        <a href="/admin/newsletter/index.php" class="nav-item<?= (strpos($cur,'/newsletter/index.php')!==false)?' active':'' ?>">
            <span class="nav-icon">📧</span> Newsletter
            <?= nb($sb['newsubs'],'green') ?>
        </a>
        <a href="/admin/newsletter/compose.php" class="nav-item nav-sub<?= isAct('/newsletter/compose.php') ?>">↳ Send Campaign</a>
        <a href="/admin/newsletter/history.php" class="nav-item nav-sub<?= isAct('/newsletter/history.php') ?>">↳ Campaign History</a>

        <div class="nav-section-title">Tools & SEO</div>
        <a href="/admin/seo/index.php" class="nav-item<?= isAct('/seo/') ?>">
            <span class="nav-icon">🚀</span> SEO Tools
        </a>
        <a href="/admin/pages/index.php" class="nav-item<?= isAct('/pages/') ?>">
            <span class="nav-icon">📄</span> Halaman CMS
        </a>
        <a href="/admin/integration/error-logs.php" class="nav-item<?= isAct('/error-logs.php') ?>">
            <span class="nav-icon">📊</span> Error Logs
        </a>
        <a href="/admin/system-debug.php" class="nav-item nav-special violet<?= isAct('/system-debug.php') ?>">
            <span class="nav-icon">🔧</span> System Debug
        </a>

        <div class="nav-section-title">Pengaturan</div>
        <a href="/admin/settings/index.php" class="nav-item<?= isAct('/settings/index.php') ?>">
            <span class="nav-icon">⚙️</span> Pengaturan Umum
        </a>
        <a href="/admin/settings/payment-settings.php" class="nav-item<?= isAct('/settings/payment-settings.php') ?>">
            <span class="nav-icon">💳</span> Payment Methods
        </a>
        <a href="/admin/settings/bank-accounts.php" class="nav-item<?= isAct('/settings/bank-accounts.php') ?>">
            <span class="nav-icon">🏦</span> Bank Accounts
        </a>
        <a href="/admin/settings/referral-settings.php" class="nav-item<?= isAct('/settings/referral-settings.php') ?>">
            <span class="nav-icon">🎁</span> Referral Settings
        </a>
        <a href="/admin/settings/api-settings.php" class="nav-item<?= isAct('/settings/api-settings.php') ?>">
            <span class="nav-icon">🔌</span> API & Integrasi
        </a>
        <a href="/admin/settings/marquee-text.php" class="nav-item<?= isAct('/marquee-text.php') ?>">
            <span class="nav-icon">🎭</span> Marquee Text
        </a>

        <div class="nav-divider"></div>
        <a href="/" target="_blank" class="nav-item">
            <span class="nav-icon">🌐</span> Lihat Website
        </a>
        <a href="/auth/logout.php" class="nav-item" style="color:rgba(248,113,113,.6)">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sf-avatar">A</div>
        <div>
            <div class="sf-name">Administrator</div>
            <div class="sf-role">Dorve.id</div>
        </div>
    </div>
</aside>

<!-- ── Main Content ──────────────────────────────────────────── -->
<main class="admin-content">
<div id="toast-container"></div>

<audio id="newDepositSound" preload="auto"><source src="/sounds/new-deposit.mp3" type="audio/mpeg"></audio>
<audio id="newOrderSound"   preload="auto"><source src="/sounds/new-order.mp3"   type="audio/mpeg"></audio>

<script>
// Notification polling
(function(){
  const dsound=document.getElementById('newDepositSound');
  const osound=document.getElementById('newOrderSound');
  let ld=+(localStorage.getItem('lDep')||0),lo=+(localStorage.getItem('lOrd')||0),first=true;
  async function poll(url,id,key,snd,t,b,msg){
    try{const d=await fetch(url+'?last_id='+id).then(r=>r.json());
    if(d.success&&d.has_new){localStorage.setItem(key,d.latest_id);if(key==='lDep')ld=d.latest_id;else lo=d.latest_id;
    if(!first){snd.play().catch(()=>{});if(Notification?.permission==='granted')new Notification(t,{body:b,icon:'/public/images/logo.png'});showToast(msg,'success');}
    }}catch(e){}
  }
  function run(){
    poll('/api/admin/check-new-deposits.php',ld,'lDep',dsound,'💰 Deposit Baru','Deposit baru masuk','💰 Deposit baru!');
    poll('/api/admin/check-new-orders.php',lo,'lOrd',osound,'📦 Order Baru','Order baru masuk','📦 Order baru!');
  }
  run(); setTimeout(()=>{first=false;},2000); setInterval(run,15000);
  if('Notification'in window&&Notification.permission==='default')Notification.requestPermission();
})();

function showToast(msg,type=''){
  const c=document.getElementById('toast-container');if(!c)return;
  const t=document.createElement('div');t.className='toast '+type;t.innerHTML=msg;c.appendChild(t);
  setTimeout(()=>{t.style.opacity='0';t.style.transition='opacity .3s';setTimeout(()=>t.remove(),300);},3500);
}
</script>
