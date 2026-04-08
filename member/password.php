<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$user = getCurrentUser();
$current_tier = $user['current_tier'] ?? 'silver';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current && $new && $confirm) {
        if (password_verify($current, $user['password'])) {
            if ($new === $confirm) {
                if (strlen($new) >= 6) {
                    $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
                    $success = 'Password berhasil diubah!';
                } else { $error = 'Password baru minimal 6 karakter'; }
            } else { $error = 'Konfirmasi password tidak cocok'; }
        } else { $error = 'Password saat ini salah'; }
    } else { $error = 'Semua field wajib diisi'; }
}

$page_title = 'Ubah Password - Dorve.id';
$active_page = 'password';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<div class="m-card">
    <div class="m-card-head">
        <div>
            <h3>Ubah Password</h3>
            <div class="head-sub">Perbarui password akun Anda untuk keamanan</div>
        </div>
    </div>
    <div class="m-card-body">
        <?php if ($success): ?>
        <div class="m-alert m-alert-success">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="m-alert m-alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>
            <div class="m-form-group">
                <label for="current_password">Password Saat Ini *</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="m-form-group">
                <label for="new_password">Password Baru *</label>
                <input type="password" id="new_password" name="new_password" required autocomplete="new-password">
                <small>Minimal 6 karakter</small>
            </div>
            <div class="m-form-group">
                <label for="confirm_password">Konfirmasi Password Baru *</label>
                <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
            </div>
            <button type="submit" class="m-btn m-btn-primary">🔒 Ubah Password</button>
        </form>
    </div>
</div>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
