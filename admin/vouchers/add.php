<?php
require_once __DIR__ . '/../../config.php';

if (!isAdmin()) {
    redirect('/admin/login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $name = $_POST['name'] ?? '';
    $type = $_POST['type'] ?? 'percentage';
    $category = $_POST['category'] ?? 'general';
    $value = $_POST['value'] ?? 0;
    $max_discount = $_POST['max_discount'] ?? null;
    $min_order_amount = $_POST['min_order_amount'] ?? 0;
    $min_purchase = $_POST['min_purchase'] ?? 0;
    $target_tier = $_POST['target_tier'] ?? 'all';
    $max_uses = $_POST['max_uses'] ?? null;
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($code && $value >= 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO vouchers (code, name, type, category, value, max_discount, min_order_amount, min_purchase, target_tier, max_uses, start_date, end_date, is_active, valid_from, valid_until)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, COALESCE(?, CURDATE()), COALESCE(?, DATE_ADD(CURDATE(), INTERVAL 1 YEAR)))
            ");
            $stmt->execute([$code, $name, $type, $category, $value, $max_discount, $min_order_amount, $min_purchase, $target_tier, $max_uses, $start_date, $end_date, $is_active, $start_date, $end_date]);

            redirect('/admin/vouchers/index.php?success=created');
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $error = 'Kode voucher sudah digunakan!';
            } else {
                $error = 'Error: ' . $e->getMessage();
            }
        }
    } else {
        $error = 'Kode voucher dan nilai wajib diisi!';
    }
}
?>
<?php
$page_title = 'Tambah Voucher — Admin Dorve';
include __DIR__ . '/../../includes/admin-header.php';
?>

<div class="header">
  <h1>🎫 Tambah Voucher</h1>
  <a href="/admin/vouchers/index.php" class="btn btn-secondary">← Kembali</a>
</div>

<?php if ($error): ?>
<div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="form-container" style="max-width:860px">
  <form method="POST">

    <div class="form-row">
      <div class="form-group">
        <label for="code">Kode Voucher <span class="req">*</span></label>
        <input type="text" id="code" name="code" required placeholder="DISKON50" style="text-transform:uppercase">
        <div class="form-hint">Kode unik untuk voucher (otomatis huruf besar)</div>
      </div>
      <div class="form-group">
        <label for="name">Nama Voucher</label>
        <input type="text" id="name" name="name" placeholder="Diskon Akhir Tahun">
        <div class="form-hint">Nama deskriptif untuk internal</div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="type">Tipe Diskon <span class="req">*</span></label>
        <select id="type" name="type" onchange="updateValueLabel()">
          <option value="percentage">Persentase (%)</option>
          <option value="fixed">Nominal (Rp)</option>
          <option value="free_shipping">Gratis Ongkir</option>
        </select>
      </div>
      <div class="form-group">
        <label for="category">Kategori Voucher <span class="req">*</span></label>
        <select id="category" name="category">
          <option value="general">General — Semua</option>
          <option value="discount">Discount — Potongan Harga</option>
          <option value="free_shipping">Free Shipping</option>
          <option value="new_customer">New Customer</option>
          <option value="loyalty">Loyalty — Member Setia</option>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="value" id="value_label">Nilai Diskon (%) <span class="req">*</span></label>
        <input type="number" id="value" name="value" min="0" step="0.01" required>
        <div class="form-hint" id="value_help">Contoh: 10 = diskon 10%</div>
      </div>
      <div class="form-group">
        <label for="target_tier">Target Tier 🎯</label>
        <select id="target_tier" name="target_tier">
          <option value="all">🌟 Semua Tier</option>
          <option value="bronze">🥉 Bronze</option>
          <option value="silver">🥈 Silver (1M+ topup)</option>
          <option value="gold">🥇 Gold (3M+ topup)</option>
          <option value="platinum">💎 Platinum (10M+ topup)</option>
          <option value="vvip">👑 VVIP (20M+ topup)</option>
        </select>
        <div class="form-hint">Hanya tier ini yang bisa gunakan voucher</div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="max_discount">Maks. Diskon (Rp)</label>
        <input type="number" id="max_discount" name="max_discount" min="0" step="1000" placeholder="100000">
        <div class="form-hint">Untuk tipe persentase, batas maksimal potongan</div>
      </div>
      <div class="form-group">
        <label for="min_order_amount">Min. Total Order (Rp)</label>
        <input type="number" id="min_order_amount" name="min_order_amount" min="0" step="1000" value="0">
        <div class="form-hint">Minimum total order untuk memakai voucher</div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="min_purchase">Min. Purchase Free Ongkir (Rp)</label>
        <input type="number" id="min_purchase" name="min_purchase" min="0" step="1000" value="0" placeholder="50000">
        <div class="form-hint">Khusus free shipping: min belanja</div>
      </div>
      <div class="form-group">
        <label for="max_uses">Batas Penggunaan</label>
        <input type="number" id="max_uses" name="max_uses" min="1" placeholder="100">
        <div class="form-hint">Kosongkan untuk unlimited</div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="start_date">Tanggal Mulai</label>
        <input type="date" id="start_date" name="start_date">
        <div class="form-hint">Kosongkan untuk mulai sekarang</div>
      </div>
      <div class="form-group">
        <label for="end_date">Tanggal Berakhir</label>
        <input type="date" id="end_date" name="end_date">
        <div class="form-hint">Kosongkan untuk tidak ada batas</div>
      </div>
    </div>

    <div class="form-group">
      <label class="checkbox-group">
        <input type="checkbox" name="is_active" value="1" checked>
        <span>Aktifkan voucher sekarang</span>
      </label>
      <div class="form-hint">Voucher langsung bisa digunakan setelah disimpan</div>
    </div>

    <div class="btn-group">
      <button type="submit" class="btn btn-primary">💾 Simpan Voucher</button>
      <a href="/admin/vouchers/index.php" class="btn btn-secondary">Batal</a>
    </div>

  </form>
</div>

<script>
function updateValueLabel() {
  const type = document.getElementById('type').value;
  const label = document.getElementById('value_label');
  const help  = document.getElementById('value_help');
  const val   = document.getElementById('value');
  const mxd   = document.getElementById('max_discount');
  if (type === 'percentage') {
    label.textContent = 'Nilai Diskon (%) *'; help.textContent = 'Contoh: 10 = diskon 10%';
    val.max = '100'; mxd.disabled = false;
  } else if (type === 'fixed') {
    label.textContent = 'Nilai Diskon (Rp) *'; help.textContent = 'Contoh: 50000 = diskon Rp 50.000';
    val.max = ''; val.step = '1000'; mxd.disabled = true; mxd.value = '';
  } else {
    label.textContent = 'Nilai'; help.textContent = 'Tidak perlu diisi untuk gratis ongkir';
    val.value = '0'; val.disabled = true; mxd.disabled = true; mxd.value = '';
  }
}
</script>

<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
