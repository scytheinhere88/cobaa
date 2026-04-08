<?php
/**
 * ADMIN - Payment Settings
 * Manage Midtrans credentials & payment method toggles
 */
require_once __DIR__ . '/../../config.php';

if (!isAdmin()) {
    redirect('/admin/login.php');
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $settingKey = str_replace('setting_', '', $key);
                $stmt = $pdo->prepare("
                    UPDATE payment_settings 
                    SET setting_value = ? 
                    WHERE setting_key = ?
                ");
                $stmt->execute([$value, $settingKey]);
            }
        }
        $success = 'Payment settings updated successfully!';
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all settings
$stmt = $pdo->query("SELECT * FROM payment_settings ORDER BY setting_key");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row;
}

// Get payment methods
$stmt = $pdo->query("SELECT * FROM payment_methods ORDER BY sort_order");
$paymentMethods = $stmt->fetchAll();
?>
<?php
$page_title = 'Payment Settings — Admin Dorve';
include __DIR__ . '/../../includes/admin-header.php';
?>

<div class="header">
  <h1>💳 Payment Settings</h1>
  <p style="color:var(--text-3);font-size:13px;margin-top:4px">Kelola payment gateway & metode pembayaran</p>
</div>

<?php if ($success): ?><div class="alert alert-success">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="POST" style="max-width:860px">

  <!-- Midtrans Config -->
  <div class="settings-section">
    <h2>🔐 Midtrans Configuration</h2>
    <div class="form-group">
      <label>Merchant ID</label>
      <input type="text" name="setting_midtrans_merchant_id" value="<?= htmlspecialchars($settings['midtrans_merchant_id']['setting_value'] ?? '') ?>" required>
      <div class="form-hint">Dapatkan dari Midtrans Dashboard</div>
    </div>
    <div class="form-group">
      <label>Client Key</label>
      <input type="text" name="setting_midtrans_client_key" value="<?= htmlspecialchars($settings['midtrans_client_key']['setting_value'] ?? '') ?>" required>
      <div class="form-hint">Client Key untuk integrasi frontend</div>
    </div>
    <div class="form-group">
      <label>Server Key</label>
      <input type="password" name="setting_midtrans_server_key" value="<?= htmlspecialchars($settings['midtrans_server_key']['setting_value'] ?? '') ?>" required>
      <div class="form-hint">Server Key untuk API backend (rahasia)</div>
    </div>
    <div class="form-group">
      <label>Environment Mode</label>
      <select name="setting_midtrans_is_production">
        <option value="0" <?= ($settings['midtrans_is_production']['setting_value'] ?? '0') == '0' ? 'selected' : '' ?>>Sandbox (Testing)</option>
        <option value="1" <?= ($settings['midtrans_is_production']['setting_value'] ?? '0') == '1' ? 'selected' : '' ?>>Production (Live)</option>
      </select>
      <div class="form-hint">Gunakan Sandbox untuk testing, Production untuk transaksi live</div>
    </div>
  </div>

  <!-- Payment Method Toggles -->
  <div class="settings-section">
    <h2>💰 Payment Methods</h2>
    <div style="display:flex;flex-direction:column;gap:0">
      <div class="payment-method-card">
        <div style="flex:1">
          <div class="method-name">🎯 Midtrans Payment Gateway</div>
          <div style="font-size:13px;color:var(--text-3);margin-top:2px">Bank Transfer, E-Wallet, Kartu Kredit via Midtrans</div>
        </div>
        <label class="toggle-switch">
          <input type="checkbox" name="setting_midtrans_enabled" value="1" <?= ($settings['midtrans_enabled']['setting_value'] ?? '1') == '1' ? 'checked' : '' ?>>
          <span class="slider"></span>
        </label>
      </div>
      <div class="payment-method-card">
        <div style="flex:1">
          <div class="method-name">🏦 Direct Bank Transfer</div>
          <div style="font-size:13px;color:var(--text-3);margin-top:2px">Transfer bank manual dengan kode unik</div>
        </div>
        <label class="toggle-switch">
          <input type="checkbox" name="setting_bank_transfer_enabled" value="1" <?= ($settings['bank_transfer_enabled']['setting_value'] ?? '1') == '1' ? 'checked' : '' ?>>
          <span class="slider"></span>
        </label>
      </div>
    </div>
  </div>

  <!-- Unique Code Settings -->
  <div class="settings-section">
    <h2>🔢 Unique Code Settings</h2>
    <div class="form-row">
      <div class="form-group">
        <label>Kode Minimum</label>
        <input type="number" name="setting_unique_code_min" value="<?= htmlspecialchars($settings['unique_code_min']['setting_value'] ?? '1') ?>" min="1" max="999">
        <div class="form-hint">Contoh: 1</div>
      </div>
      <div class="form-group">
        <label>Kode Maksimum</label>
        <input type="number" name="setting_unique_code_max" value="<?= htmlspecialchars($settings['unique_code_max']['setting_value'] ?? '999') ?>" min="1" max="999">
        <div class="form-hint">Contoh: 999</div>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn-primary">💾 Simpan Pengaturan</button>
</form>

<script>
document.querySelectorAll('input[type="checkbox"]').forEach(cb => {
  cb.addEventListener('change', function() {
    const existing = this.closest('label').parentElement.querySelector('input[type="hidden"]');
    if (!this.checked) {
      if (!existing) {
        const h = document.createElement('input');
        h.type = 'hidden'; h.name = this.name; h.value = '0';
        this.closest('label').parentElement.appendChild(h);
      }
    } else { if (existing) existing.remove(); }
  });
});
</script>

<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
