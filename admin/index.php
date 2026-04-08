<?php
require_once __DIR__ . '/../config.php';

if (!isAdmin()) redirect('/admin/login.php');

// ── Stats ─────────────────────────────────────────────────────
$total_users    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$total_products = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$total_orders   = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

try { $pending_deposits = (int)$pdo->query("SELECT COUNT(*) FROM wallet_transactions WHERE type IN ('topup','deposit') AND status='pending'")->fetchColumn(); }
catch(Exception $e) { $pending_deposits = 0; }

try { $pending_orders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status='pending'")->fetchColumn(); }
catch(Exception $e) { $pending_orders = 0; }

try { $revenue_today = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid' AND DATE(created_at)=CURDATE()")->fetchColumn(); }
catch(Exception $e) { $revenue_today = 0; }

try { $revenue_month = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn(); }
catch(Exception $e) { $revenue_month = 0; }

try {
    $revenue_last_month = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid' AND MONTH(created_at)=MONTH(DATE_SUB(CURDATE(),INTERVAL 1 MONTH)) AND YEAR(created_at)=YEAR(DATE_SUB(CURDATE(),INTERVAL 1 MONTH))")->fetchColumn();
    $revenue_trend = $revenue_last_month > 0 ? round((($revenue_month - $revenue_last_month) / $revenue_last_month) * 100, 1) : 0;
} catch(Exception $e) { $revenue_trend = 0; }

// ── Recent orders ─────────────────────────────────────────────
try {
    $recent_orders = $pdo->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 8")->fetchAll();
} catch(Exception $e) { $recent_orders = []; }

// ── Revenue chart (last 7 days) ───────────────────────────────
try {
    $chart_data = $pdo->query("
        SELECT DATE(created_at) as d, COALESCE(SUM(total_amount),0) as rev
        FROM orders WHERE payment_status='paid' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at) ORDER BY d ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $chart_data = []; }

// Fill missing days
$chart_labels = []; $chart_values = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chart_labels[] = date('d M', strtotime($day));
    $found = array_filter($chart_data, fn($r) => $r['d'] === $day);
    $chart_values[] = $found ? (float)array_values($found)[0]['rev'] : 0;
}

// ── Low stock products ────────────────────────────────────────
try {
    $low_stock = $pdo->query("SELECT p.name, COALESCE(SUM(pv.stock),0) as total_stock FROM products p LEFT JOIN product_variants pv ON pv.product_id=p.id WHERE p.is_active=1 GROUP BY p.id HAVING total_stock < 5 ORDER BY total_stock ASC LIMIT 5")->fetchAll();
} catch(Exception $e) { $low_stock = []; }

// ── Pending items summary ─────────────────────────────────────
try { $new_feedback = (int)$pdo->query("SELECT COUNT(*) FROM feedback WHERE status='new'")->fetchColumn(); } catch(Exception $e) { $new_feedback = 0; }
try { $unread_msgs  = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn(); } catch(Exception $e) { $unread_msgs = 0; }
try { $pending_reviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved=0")->fetchColumn(); } catch(Exception $e) { $pending_reviews = 0; }

$page_title = 'Dashboard — Dorve Admin';
include __DIR__ . '/includes/admin-header.php';
?>

<style>
/* Dashboard-specific styles */
.dash-welcome {
  background: linear-gradient(135deg, #111827 0%, #1f2937 60%, #111827 100%);
  border-radius: var(--a-radius);
  padding: 24px 28px;
  margin-bottom: 22px;
  display: flex; align-items: center;
  justify-content: space-between;
  flex-wrap: wrap; gap: 14px;
  position: relative; overflow: hidden;
}
.dash-welcome::before {
  content: '';
  position: absolute; right: -40px; top: -40px;
  width: 200px; height: 200px; border-radius: 50%;
  background: rgba(184,150,110,.06);
}
.dash-welcome::after {
  content: '';
  position: absolute; right: 60px; bottom: -60px;
  width: 140px; height: 140px; border-radius: 50%;
  background: rgba(184,150,110,.04);
}
.dash-welcome-text h2 { font-size: 20px; font-weight: 800; color: #fff; margin-bottom: 4px; }
.dash-welcome-text p  { font-size: 13px; color: rgba(255,255,255,.5); }
.dash-welcome-date {
  font-size: 13px; color: var(--a-gold-lt);
  background: rgba(184,150,110,.12);
  padding: 7px 14px; border-radius: 20px;
  font-weight: 600;
  position: relative; z-index: 1;
}

/* KPI grid */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px; margin-bottom: 22px;
}
.kpi-card {
  background: var(--a-card);
  border-radius: var(--a-radius);
  padding: 20px 22px;
  box-shadow: var(--a-shadow);
  border: 1px solid var(--a-border);
  position: relative; overflow: hidden;
  transition: box-shadow .2s, transform .2s;
  text-decoration: none; display: block;
}
.kpi-card:hover { box-shadow: var(--a-shadow-md); transform: translateY(-2px); }
.kpi-card::before {
  content: ''; position: absolute; top: 0; left: 0;
  width: 100%; height: 3px;
}
.kpi-card.gold::before  { background: linear-gradient(90deg, var(--a-gold-dk), var(--a-gold)); }
.kpi-card.green::before { background: linear-gradient(90deg, #059669, #10b981); }
.kpi-card.blue::before  { background: linear-gradient(90deg, #2563eb, #3b82f6); }
.kpi-card.red::before   { background: linear-gradient(90deg, #dc2626, #ef4444); }
.kpi-card.purple::before{ background: linear-gradient(90deg, #7c3aed, #8b5cf6); }
.kpi-icon {
  width: 44px; height: 44px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; margin-bottom: 12px; flex-shrink: 0;
}
.kpi-icon.gold   { background: rgba(184,150,110,.12); }
.kpi-icon.green  { background: rgba(5,150,105,.1); }
.kpi-icon.blue   { background: rgba(37,99,235,.1); }
.kpi-icon.red    { background: rgba(220,38,38,.1); }
.kpi-icon.purple { background: rgba(124,58,237,.1); }
.kpi-value { font-size: 28px; font-weight: 800; color: var(--a-text); letter-spacing: -1px; }
.kpi-label { font-size: 12px; color: var(--a-text-3); font-weight: 600; text-transform: uppercase; letter-spacing: .06em; margin-top: 4px; }
.kpi-trend { display: inline-flex; align-items: center; gap: 3px; font-size: 11.5px; font-weight: 700; margin-top: 8px; padding: 2px 8px; border-radius: 10px; }
.kpi-trend.up   { background: #d1fae5; color: #059669; }
.kpi-trend.down { background: #fee2e2; color: #dc2626; }
.kpi-trend.neutral { background: #f3f4f6; color: var(--a-text-3); }

/* Alert bar */
.alert-bar {
  display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 22px;
}
.alert-pill {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 8px 14px; border-radius: 20px;
  font-size: 13px; font-weight: 600; text-decoration: none;
  transition: all .18s;
}
.alert-pill:hover { transform: translateY(-1px); box-shadow: var(--a-shadow-md); }
.alert-pill.urgent { background: #fef2f2; color: #dc2626; border: 1.5px solid #fecaca; }
.alert-pill.warn   { background: #fffbeb; color: #d97706; border: 1.5px solid #fde68a; }
.alert-pill.info   { background: #eff6ff; color: #2563eb; border: 1.5px solid #bfdbfe; }
.alert-pill .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

/* Grid 2 columns */
.dash-grid { display: grid; grid-template-columns: 1fr 340px; gap: 20px; margin-bottom: 22px; }
.dash-card {
  background: var(--a-card);
  border-radius: var(--a-radius);
  box-shadow: var(--a-shadow);
  border: 1px solid var(--a-border);
  overflow: hidden;
}
.dash-card-head {
  padding: 16px 20px; border-bottom: 1px solid var(--a-border);
  display: flex; align-items: center; justify-content: space-between;
  background: #fafaf8;
}
.dash-card-head h3 { font-size: 14px; font-weight: 800; color: var(--a-text); }
.dash-card-head a  { font-size: 12.5px; color: var(--a-gold); text-decoration: none; font-weight: 600; }
.dash-card-body { padding: 18px 20px; }

/* Chart */
.chart-wrap { position: relative; height: 200px; }

/* Recent orders table in dash */
.dash-order-row {
  display: flex; align-items: center;
  padding: 11px 0; border-bottom: 1px solid var(--a-border);
  gap: 12px; text-decoration: none; color: inherit;
  transition: background .15s;
}
.dash-order-row:last-child { border-bottom: none; }
.dash-order-row:hover { background: #fafaf8; margin: 0 -20px; padding-left: 20px; padding-right: 20px; }
.dash-order-num { font-size: 13.5px; font-weight: 700; color: var(--a-text); }
.dash-order-meta{ font-size: 11.5px; color: var(--a-text-3); margin-top: 1px; }
.dash-order-amt { font-size: 13.5px; font-weight: 700; color: var(--a-text); flex-shrink: 0; }

/* Sidebar card content */
.action-list a {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 0; border-bottom: 1px solid var(--a-border);
  text-decoration: none; transition: all .15s;
}
.action-list a:last-child { border-bottom: none; }
.action-list a:hover { gap: 16px; }
.action-list .ai { width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
.action-list .at { font-size: 13.5px; font-weight: 700; color: var(--a-text); }
.action-list .ad { font-size: 11.5px; color: var(--a-text-3); margin-top: 1px; }

/* Low stock */
.stock-item { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--a-border); }
.stock-item:last-child { border-bottom: none; }
.stock-name  { font-size: 13.5px; font-weight: 600; color: var(--a-text); }
.stock-count { font-size: 12px; font-weight: 700; padding: 3px 9px; border-radius: 20px; }
.stock-count.critical { background: #fee2e2; color: #dc2626; }
.stock-count.low      { background: #fef9c3; color: #92400e; }

/* Full-width grid row */
.dash-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px; }

@media (max-width: 1100px) { .kpi-grid { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 900px)  { .dash-grid { grid-template-columns: 1fr; } }
@media (max-width: 768px)  {
  .kpi-grid    { grid-template-columns: 1fr 1fr; gap: 10px; }
  .dash-grid   { grid-template-columns: 1fr; }
  .dash-row    { grid-template-columns: 1fr; }
  .kpi-value   { font-size: 22px; }
  .dash-welcome{ padding: 18px 20px; }
  .dash-welcome-text h2 { font-size: 16px; }
  .kpi-card    { padding: 16px 18px; }
}
@media (max-width: 480px) {
  .kpi-grid { grid-template-columns: 1fr; }
  .alert-bar{ flex-direction: column; }
  .alert-pill{ justify-content: flex-start; }
}
</style>

<!-- Welcome Banner -->
<div class="dash-welcome">
  <div class="dash-welcome-text">
    <h2>👋 Selamat datang, Admin!</h2>
    <p>Panel kontrol Dorve.id — semua yang kamu butuhkan ada di sini</p>
  </div>
  <div class="dash-welcome-date" id="dashDate"></div>
</div>

<!-- Alert Bar -->
<?php
$alerts = [];
if ($pending_orders   > 0) $alerts[] = ['label' => $pending_orders.' pesanan menunggu pembayaran', 'href' => '/admin/orders/index.php?status=pending', 'class' => 'urgent'];
if ($pending_deposits > 0) $alerts[] = ['label' => $pending_deposits.' deposit menunggu konfirmasi', 'href' => '/admin/deposits/index.php', 'class' => 'urgent'];
if ($new_feedback     > 0) $alerts[] = ['label' => $new_feedback.' kritik & saran baru', 'href' => '/admin/feedback/index.php', 'class' => 'warn'];
if ($unread_msgs      > 0) $alerts[] = ['label' => $unread_msgs.' pesan belum dibaca', 'href' => '/admin/messages/index.php', 'class' => 'warn'];
if ($pending_reviews  > 0) $alerts[] = ['label' => $pending_reviews.' review menunggu approval', 'href' => '/admin/reviews/index.php', 'class' => 'info'];
if (count($low_stock) > 0) $alerts[] = ['label' => count($low_stock).' produk hampir habis stok', 'href' => '/admin/products/index.php', 'class' => 'warn'];
?>
<?php if ($alerts): ?>
<div class="alert-bar">
  <?php foreach($alerts as $a): ?>
  <a href="<?= $a['href'] ?>" class="alert-pill <?= $a['class'] ?>">
    <span class="dot"></span>
    <?= htmlspecialchars($a['label']) ?>
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- KPI Cards -->
<div class="kpi-grid">
  <a href="/admin/orders/index.php" class="kpi-card gold">
    <div class="kpi-icon gold">📦</div>
    <div class="kpi-value"><?= number_format($total_orders) ?></div>
    <div class="kpi-label">Total Pesanan</div>
    <?php if($pending_orders > 0): ?>
    <div class="kpi-trend urgent" style="background:#fef2f2;color:#dc2626;display:inline-flex;gap:4px;font-size:11.5px;font-weight:700;margin-top:8px;padding:2px 8px;border-radius:10px">
      ⚠️ <?= $pending_orders ?> pending
    </div>
    <?php endif; ?>
  </a>

  <div class="kpi-card green">
    <div class="kpi-icon green">💰</div>
    <div class="kpi-value" style="font-size:20px">Rp <?= number_format($revenue_month,0,',','.') ?></div>
    <div class="kpi-label">Revenue Bulan Ini</div>
    <div class="kpi-trend <?= $revenue_trend >= 0 ? 'up' : 'down' ?>">
      <?= $revenue_trend >= 0 ? '↑' : '↓' ?> <?= abs($revenue_trend) ?>% vs bulan lalu
    </div>
  </div>

  <a href="/admin/users/index.php" class="kpi-card blue">
    <div class="kpi-icon blue">👥</div>
    <div class="kpi-value"><?= number_format($total_users) ?></div>
    <div class="kpi-label">Total Member</div>
  </a>

  <a href="/admin/products/index.php" class="kpi-card purple">
    <div class="kpi-icon purple">🛍️</div>
    <div class="kpi-value"><?= number_format($total_products) ?></div>
    <div class="kpi-label">Produk Aktif</div>
  </a>
</div>

<!-- Revenue Chart + Quick Actions -->
<div class="dash-grid">

  <!-- Revenue Chart -->
  <div class="dash-card">
    <div class="dash-card-head">
      <h3>📈 Revenue 7 Hari Terakhir</h3>
      <a href="/admin/business-growth/index.php">Lihat Lengkap →</a>
    </div>
    <div class="dash-card-body">
      <div class="chart-wrap">
        <canvas id="revenueChart"></canvas>
      </div>
      <div style="display:flex;justify-content:space-between;margin-top:14px;padding-top:12px;border-top:1px solid var(--a-border)">
        <div>
          <div style="font-size:11px;color:var(--a-text-3);text-transform:uppercase;letter-spacing:.06em;font-weight:700">Hari Ini</div>
          <div style="font-size:18px;font-weight:800;color:var(--a-text);margin-top:2px">Rp <?= number_format($revenue_today,0,',','.') ?></div>
        </div>
        <div style="text-align:right">
          <div style="font-size:11px;color:var(--a-text-3);text-transform:uppercase;letter-spacing:.06em;font-weight:700">Total Bulan Ini</div>
          <div style="font-size:18px;font-weight:800;color:#059669;margin-top:2px">Rp <?= number_format($revenue_month,0,',','.') ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Quick Actions Sidebar -->
  <div class="dash-card">
    <div class="dash-card-head"><h3>⚡ Quick Actions</h3></div>
    <div class="dash-card-body" style="padding:8px 20px">
      <div class="action-list">
        <a href="/admin/products/add.php">
          <div class="ai" style="background:#f0fdf4">➕</div>
          <div><div class="at">Tambah Produk</div><div class="ad">Produk baru ke katalog</div></div>
        </a>
        <a href="/admin/orders/index.php?status=pending">
          <div class="ai" style="background:#fef9c3">📦</div>
          <div><div class="at">Pesanan Pending</div><div class="ad"><?= $pending_orders ?> menunggu konfirmasi</div></div>
        </a>
        <a href="/admin/deposits/index.php">
          <div class="ai" style="background:#fef2f2">💳</div>
          <div><div class="at">Deposit Wallet</div><div class="ad"><?= $pending_deposits ?> menunggu verifikasi</div></div>
        </a>
        <a href="/admin/users/index.php">
          <div class="ai" style="background:#eff6ff">👥</div>
          <div><div class="at">Kelola Member</div><div class="ad"><?= number_format($total_users) ?> member aktif</div></div>
        </a>
        <a href="/admin/vouchers/index.php">
          <div class="ai" style="background:#fdf4ff">🎫</div>
          <div><div class="at">Voucher</div><div class="ad">Buat & kelola voucher</div></div>
        </a>
        <a href="/admin/promotion/index.php">
          <div class="ai" style="background:#fff7ed">📢</div>
          <div><div class="at">Promosi & Banner</div><div class="ad">Kelola promosi toko</div></div>
        </a>
        <a href="/admin/settings/index.php">
          <div class="ai" style="background:#f9fafb">⚙️</div>
          <div><div class="at">Pengaturan</div><div class="ad">Konfigurasi toko</div></div>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Recent Orders + Low Stock -->
<div class="dash-row">

  <!-- Recent Orders -->
  <div class="dash-card">
    <div class="dash-card-head">
      <h3>🕐 Pesanan Terbaru</h3>
      <a href="/admin/orders/index.php">Lihat Semua →</a>
    </div>
    <div class="dash-card-body">
      <?php if(empty($recent_orders)): ?>
      <div style="text-align:center;padding:32px 0;color:var(--a-text-3)">
        <div style="font-size:36px;margin-bottom:10px">📭</div>
        <p style="font-size:13px">Belum ada pesanan</p>
      </div>
      <?php else: ?>
      <?php foreach($recent_orders as $o):
        $badge_map = [
          'pending'   => ['bg'=>'#fef9c3','c'=>'#92400e','t'=>'Pending'],
          'paid'      => ['bg'=>'#d1fae5','c'=>'#065f46','t'=>'Paid'],
          'processing'=> ['bg'=>'#dbeafe','c'=>'#1e40af','t'=>'Diproses'],
          'shipped'   => ['bg'=>'#e0f2fe','c'=>'#0369a1','t'=>'Dikirim'],
          'delivered' => ['bg'=>'#f0fdf4','c'=>'#166534','t'=>'Selesai'],
          'cancelled' => ['bg'=>'#fee2e2','c'=>'#991b1b','t'=>'Batal'],
        ];
        $bs = $badge_map[$o['payment_status']] ?? ['bg'=>'#f3f4f6','c'=>'#374151','t'=>ucfirst($o['payment_status'])];
      ?>
      <a href="/admin/orders/detail.php?id=<?= $o['id'] ?>" class="dash-order-row">
        <div style="flex:1;min-width:0">
          <div class="dash-order-num"><?= htmlspecialchars($o['order_number'] ?? '#'.$o['id']) ?></div>
          <div class="dash-order-meta"><?= htmlspecialchars($o['customer_name']) ?> · <?= date('d M, H:i', strtotime($o['created_at'])) ?></div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;flex-shrink:0">
          <div class="dash-order-amt">Rp <?= number_format($o['total_amount'],0,',','.') ?></div>
          <span style="background:<?= $bs['bg'] ?>;color:<?= $bs['c'] ?>;padding:2px 9px;border-radius:20px;font-size:10.5px;font-weight:700;white-space:nowrap"><?= $bs['t'] ?></span>
        </div>
      </a>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Low Stock + Notifications -->
  <div style="display:flex;flex-direction:column;gap:20px">

    <!-- Low Stock -->
    <div class="dash-card">
      <div class="dash-card-head">
        <h3>⚠️ Stok Hampir Habis</h3>
        <a href="/admin/products/index.php">Kelola →</a>
      </div>
      <div class="dash-card-body">
        <?php if(empty($low_stock)): ?>
        <div style="text-align:center;padding:20px 0;color:var(--a-text-3);font-size:13px">
          ✅ Semua stok aman
        </div>
        <?php else: ?>
        <?php foreach($low_stock as $p): ?>
        <div class="stock-item">
          <div class="stock-name"><?= htmlspecialchars($p['name']) ?></div>
          <span class="stock-count <?= $p['total_stock'] == 0 ? 'critical' : 'low' ?>">
            <?= $p['total_stock'] === '0' ? 'Habis' : $p['total_stock'].' sisa' ?>
          </span>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Notification Center -->
    <div class="dash-card">
      <div class="dash-card-head"><h3>🔔 Perlu Ditangani</h3></div>
      <div class="dash-card-body">
        <?php
        $notifs = [
          ['label'=>'Pesanan Pending',     'count'=>$pending_orders,  'href'=>'/admin/orders/index.php?status=pending', 'color'=>'#dc2626'],
          ['label'=>'Deposit Pending',     'count'=>$pending_deposits,'href'=>'/admin/deposits/index.php',              'color'=>'#d97706'],
          ['label'=>'Review Pending',      'count'=>$pending_reviews, 'href'=>'/admin/reviews/index.php',               'color'=>'#7c3aed'],
          ['label'=>'Feedback Baru',       'count'=>$new_feedback,    'href'=>'/admin/feedback/index.php',              'color'=>'#dc2626'],
          ['label'=>'Pesan Belum Dibaca',  'count'=>$unread_msgs,     'href'=>'/admin/messages/index.php',              'color'=>'#2563eb'],
        ];
        $has_notif = false;
        foreach($notifs as $n): if($n['count'] > 0): $has_notif = true; ?>
        <a href="<?= $n['href'] ?>" style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--a-border);text-decoration:none">
          <span style="font-size:13.5px;font-weight:600;color:var(--a-text)"><?= $n['label'] ?></span>
          <span style="background:<?= $n['color'] ?>;color:#fff;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:800"><?= $n['count'] ?></span>
        </a>
        <?php endif; endforeach; ?>
        <?php if(!$has_notif): ?>
        <div style="text-align:center;padding:20px 0;color:var(--a-text-3);font-size:13px">✅ Tidak ada item pending</div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<!-- Revenue Chart JS (Chart.js) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Date display
document.getElementById('dashDate').textContent = new Date().toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});

// Revenue chart
const ctx = document.getElementById('revenueChart').getContext('2d');
const labels = <?= json_encode($chart_labels) ?>;
const values = <?= json_encode($chart_values) ?>;

new Chart(ctx, {
  type: 'bar',
  data: {
    labels,
    datasets: [{
      label: 'Revenue (Rp)',
      data: values,
      backgroundColor: values.map((_,i) => i === values.length-1 ? 'rgba(184,150,110,.9)' : 'rgba(184,150,110,.3)'),
      borderColor: values.map((_,i) => i === values.length-1 ? '#9a7a58' : 'rgba(184,150,110,.5)'),
      borderWidth: 1.5,
      borderRadius: 6,
      borderSkipped: false,
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: ctx => 'Rp ' + ctx.parsed.y.toLocaleString('id-ID')
        }
      }
    },
    scales: {
      x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#6b7280' } },
      y: {
        grid: { color: 'rgba(0,0,0,.05)' },
        ticks: {
          font: { size: 11 }, color: '#6b7280',
          callback: v => v >= 1000000 ? 'Rp '+(v/1000000).toFixed(1)+'jt' : v >= 1000 ? 'Rp '+(v/1000).toFixed(0)+'k' : 'Rp '+v
        }
      }
    }
  }
});
</script>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
