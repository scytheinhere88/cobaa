<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$user = getCurrentUser();
$current_tier = $user['current_tier'] ?? 'silver';
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($name) {
        $stmt = $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?");
        $stmt->execute([$name, $phone, $_SESSION['user_id']]);
        $success = 'Profile berhasil diperbarui!';
        $user = getCurrentUser();
    } else {
        $error = 'Nama wajib diisi';
    }
}

$page_title = 'Edit Profile - Dorve.id';
$active_page = 'profile';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<div class="m-card">
    <div class="m-card-head">
        <div>
            <h3>Edit Profile</h3>
            <div class="head-sub">Perbarui informasi pribadi Anda</div>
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
                <label for="email">Email Address</label>
                <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                <small>Email tidak dapat diubah</small>
            </div>
            <div class="m-form-group">
                <label for="name">Nama Lengkap *</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
            </div>
            <div class="m-form-group">
                <label for="phone">Nomor Telepon</label>
                <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="08123456789">
            </div>
            <button type="submit" class="m-btn m-btn-primary">💾 Simpan Perubahan</button>
        </form>
    </div>
</div>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
