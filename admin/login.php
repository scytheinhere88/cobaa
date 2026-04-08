<?php
require_once __DIR__ . '/../config.php';

if (isLoggedIn() && isAdmin()) {
    redirect('/admin/index.php');
}

$error = '';
$debug_info = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Start output buffering to prevent "headers already sent" issue
    ob_start();

    if ($email && $password) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Regenerate session ID for security
                session_regenerate_id(true);

                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role'] = 'admin';
                $_SESSION['is_admin'] = 1;

                // Clear any output buffer
                ob_end_clean();

                // Force redirect with multiple methods
                if (!headers_sent()) {
                    header("Location: /admin/index.php");
                    exit();
                } else {
                    echo '<script>window.location.href="/admin/index.php";</script>';
                    echo '<noscript><meta http-equiv="refresh" content="0;url=/admin/index.php"></noscript>';
                    exit();
                }
            } else {
                ob_end_clean();
                $error = 'Invalid email or password';
                $debug_info = "Login attempt for: $email - " . ($user ? "User found but password mismatch" : "User not found");
                error_log("Failed admin login attempt for: $email");
            }
        } catch (Exception $e) {
            ob_end_clean();
            $error = 'System error. Please try again.';
            $debug_info = "Exception: " . $e->getMessage();
            error_log("Admin login error: " . $e->getMessage());
        }
    } else {
        ob_end_clean();
        $error = 'Please fill all fields';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Dorve.id</title>
<link rel="icon" href="/public/images/fav.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',-apple-system,sans-serif;background:#0f172a;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;-webkit-font-smoothing:antialiased}
body::before{content:'';position:fixed;inset:0;background:radial-gradient(ellipse at 20% 50%,rgba(184,150,110,.08) 0%,transparent 60%),radial-gradient(ellipse at 80% 20%,rgba(184,150,110,.05) 0%,transparent 50%);pointer-events:none}
.login-wrap{width:100%;max-width:420px;position:relative;z-index:1}
.login-logo{text-align:center;margin-bottom:32px}
.login-logo-mark{width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,#9a7a58,#b8966e);display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:900;color:#fff;margin:0 auto 14px;box-shadow:0 4px 20px rgba(184,150,110,.4)}
.login-logo-img{width:56px;height:56px;object-fit:contain;border-radius:14px;margin:0 auto 14px;display:block}
.login-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:3px}
.login-sub{font-size:13px;color:rgba(255,255,255,.35);margin-top:4px}
.login-card{background:#1e293b;border:1px solid rgba(255,255,255,.07);border-radius:16px;padding:32px;box-shadow:0 20px 60px rgba(0,0,0,.4)}
.login-title{font-size:18px;font-weight:800;color:#fff;margin-bottom:4px}
.login-desc{font-size:13px;color:rgba(255,255,255,.38);margin-bottom:26px}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:12.5px;font-weight:600;color:rgba(255,255,255,.55);margin-bottom:7px;letter-spacing:.03em}
.form-group input{width:100%;padding:11px 14px;background:rgba(255,255,255,.06);border:1.5px solid rgba(255,255,255,.1);border-radius:9px;font-size:14px;color:#fff;font-family:inherit;transition:all .18s;outline:none}
.form-group input::placeholder{color:rgba(255,255,255,.25)}
.form-group input:focus{border-color:#b8966e;background:rgba(184,150,110,.06);box-shadow:0 0 0 3px rgba(184,150,110,.12)}
.btn-login{width:100%;padding:13px;background:linear-gradient(135deg,#9a7a58,#b8966e);border:none;border-radius:9px;font-size:14.5px;font-weight:700;color:#fff;cursor:pointer;font-family:inherit;transition:all .18s;margin-top:6px;letter-spacing:.02em}
.btn-login:hover{opacity:.92;transform:translateY(-1px);box-shadow:0 4px 20px rgba(184,150,110,.4)}
.btn-login:active{transform:scale(.98)}
.error-msg{background:rgba(220,38,38,.15);border:1px solid rgba(220,38,38,.3);border-radius:9px;padding:12px 14px;color:#fca5a5;font-size:13px;margin-bottom:18px;display:flex;align-items:center;gap:8px}
.login-footer{text-align:center;margin-top:20px;font-size:12px;color:rgba(255,255,255,.2)}
.login-footer a{color:rgba(255,255,255,.35);text-decoration:none}
.login-footer a:hover{color:rgba(255,255,255,.6)}
@media(max-width:480px){.login-card{padding:24px}.login-brand{font-size:18px}}
</style>
</head>
<body>
<div class="login-wrap">

  <!-- Logo -->
  <div class="login-logo">
    <img src="/public/images/logo.png" alt="Dorve Logo" class="login-logo-img"
         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
    <div class="login-logo-mark" style="display:none">D</div>
    <div class="login-brand">DORVE</div>
    <div class="login-sub">Admin Management System</div>
  </div>

  <!-- Card -->
  <div class="login-card">
    <div class="login-title">Selamat Datang 👋</div>
    <div class="login-desc">Masuk ke panel administrasi Dorve.id</div>

    <?php if ($error): ?>
    <div class="error-msg">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" autocomplete="on">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="admin@dorve.id"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               autocomplete="username" required autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••"
               autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn-login">Masuk ke Admin Panel</button>
    </form>
  </div>

  <div class="login-footer">
    <a href="/">← Kembali ke Website</a>
    &nbsp;·&nbsp;
    Dorve.id &copy; <?= date('Y') ?>
  </div>
</div>
</body>
</html>
