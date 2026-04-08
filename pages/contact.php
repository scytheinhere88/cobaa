<?php
require_once __DIR__ . '/../config.php';

$page_title = 'Hubungi Kami - Customer Service Dorve.id | Fashion Indonesia';
$page_description = 'Hubungi tim customer service Dorve.id melalui WhatsApp, email, atau media sosial. Kami siap membantu Anda 24/7.';
$page_keywords = 'hubungi dorve, customer service dorve, kontak dorve.id, cs dorve';
$canonical_url = SITE_URL . 'pages/contact.php';
$robots_meta = 'index, follow';
$og_image = '';

$success = '';
$error   = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $name    = trim($_POST['name']    ?? '');
    $email   = trim($_POST['email']   ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Mohon lengkapi semua field yang wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        $saved  = false;
        $mailed = false;

        // 1. Save to DB
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100),
                email VARCHAR(150),
                subject VARCHAR(200),
                message TEXT,
                is_read TINYINT DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $message]);
            $saved = true;
        } catch (PDOException $e) {
            error_log('Contact DB error: ' . $e->getMessage());
        }

        // 2. Send email to admin
        try {
            require_once __DIR__ . '/../includes/email-helper.php';
            $html = '
<div style="font-family:Inter,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e5e5e5;border-radius:10px;overflow:hidden;">
  <div style="background:#1a1a1a;padding:24px 28px;">
    <h2 style="color:#fff;font-size:18px;margin:0;">📩 Pesan Kontak Baru — Dorve.id</h2>
  </div>
  <div style="padding:24px 28px;background:#fff;">
    <table style="width:100%;border-collapse:collapse;font-size:14px;">
      <tr><td style="padding:8px 0;color:#9c9088;width:100px;">Nama</td><td style="padding:8px 0;font-weight:600;color:#1a1a1a;">' . htmlspecialchars($name) . '</td></tr>
      <tr><td style="padding:8px 0;color:#9c9088;">Email</td><td style="padding:8px 0;color:#1a1a1a;"><a href="mailto:' . htmlspecialchars($email) . '" style="color:#1a1a1a;">' . htmlspecialchars($email) . '</a></td></tr>
      <tr><td style="padding:8px 0;color:#9c9088;">Topik</td><td style="padding:8px 0;color:#1a1a1a;">' . htmlspecialchars($subject ?: '-') . '</td></tr>
    </table>
    <div style="margin-top:16px;padding:16px;background:#faf7f4;border-radius:8px;font-size:14px;color:#1a1a1a;line-height:1.7;">
      ' . nl2br(htmlspecialchars($message)) . '
    </div>
    <div style="margin-top:20px;">
      <a href="mailto:' . htmlspecialchars($email) . '?subject=Re: ' . htmlspecialchars($subject ?: 'Pesan Kontak') . '" style="display:inline-block;padding:10px 22px;background:#1a1a1a;color:#fff;text-decoration:none;border-radius:7px;font-size:13px;font-weight:600;">Balas Email</a>
    </div>
  </div>
  <div style="padding:14px 28px;background:#f5efe7;font-size:12px;color:#9c9088;text-align:center;">
    Dorve.id Customer Service · cs@dorve.id
  </div>
</div>';
            if (function_exists('sendEmail')) {
                $mailed = sendEmail('cs@dorve.id', '[Dorve.id] Pesan Kontak dari ' . $name, $html);
            }
        } catch (Exception $e) {
            error_log('Contact email error: ' . $e->getMessage());
        }

        // 3. Send auto-reply to user
        try {
            if (function_exists('sendEmail')) {
                $reply_html = '
<div style="font-family:Inter,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e5e5e5;border-radius:10px;overflow:hidden;">
  <div style="background:#1a1a1a;padding:24px 28px;">
    <h2 style="color:#fff;font-size:18px;margin:0;">Terima kasih, ' . htmlspecialchars($name) . '!</h2>
  </div>
  <div style="padding:24px 28px;background:#fff;">
    <p style="font-size:14px;color:#5c5650;line-height:1.7;margin-bottom:16px;">
      Pesan Anda telah kami terima. Tim customer service Dorve.id akan merespons dalam <strong>1×24 jam kerja</strong>.
    </p>
    <div style="padding:16px;background:#faf7f4;border-radius:8px;font-size:13px;color:#9c9088;">
      <strong>Pesan Anda:</strong><br><br>' . nl2br(htmlspecialchars($message)) . '
    </div>
    <p style="font-size:13px;color:#9c9088;margin-top:16px;">
      Butuh respons lebih cepat? Chat langsung via 
      <a href="https://wa.me/6281377378859" style="color:#1a1a1a;font-weight:600;">WhatsApp</a>.
    </p>
  </div>
  <div style="padding:14px 28px;background:#f5efe7;font-size:12px;color:#9c9088;text-align:center;">
    Dorve.id Official Store · <a href="https://dorve.id" style="color:#9c9088;">dorve.id</a>
  </div>
</div>';
                sendEmail($email, 'Pesan Anda Diterima — Dorve.id', $reply_html);
            }
        } catch (Exception $e) {
            error_log('Auto-reply error: ' . $e->getMessage());
        }

        $success = 'Pesan Anda berhasil terkirim! Tim kami akan menghubungi Anda dalam 1×24 jam. Cek email Anda untuk konfirmasi.';
    }
}

include __DIR__ . '/../includes/header.php';
?>

<style>
.contact-hero {
    background: linear-gradient(135deg, #F5EFE7 0%, #FAF7F4 100%);
    border-bottom: 1px solid rgba(0,0,0,.06);
    padding: 56px 24px 48px;
    text-align: center;
}
.contact-hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(28px, 4vw, 48px);
    color: #1a1a1a;
    margin-bottom: 12px;
}
.contact-hero p { font-size: 15px; color: #6f6f6f; max-width: 480px; margin: 0 auto; }

.contact-layout {
    max-width: 1100px;
    margin: 0 auto;
    padding: 56px 24px 80px;
    display: grid;
    grid-template-columns: 1fr 1.4fr;
    gap: 56px;
    align-items: start;
}

/* Contact Info Cards */
.contact-info h2 {
    font-family: 'Playfair Display', serif;
    font-size: 24px;
    color: #1a1a1a;
    margin-bottom: 8px;
}
.contact-info > p {
    font-size: 14px;
    color: #6f6f6f;
    line-height: 1.7;
    margin-bottom: 32px;
}

.contact-cards { display: flex; flex-direction: column; gap: 14px; margin-bottom: 36px; }
.contact-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 18px 20px;
    background: #fff;
    border: 1px solid rgba(0,0,0,.07);
    border-radius: 12px;
    text-decoration: none;
    color: inherit;
    transition: box-shadow .2s, transform .2s;
}
.contact-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); transform: translateY(-2px); }
.contact-card-icon {
    width: 44px; height: 44px; flex-shrink: 0;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
}
.contact-card-icon.wa    { background: #e8f8ef; }
.contact-card-icon.email { background: #eff6ff; }
.contact-card-icon.ig    { background: #fdf2f8; }
.contact-card-icon.tt    { background: #f5f5f5; }
.contact-card-body { flex: 1; min-width: 0; }
.contact-card-label { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #9c9088; margin-bottom: 3px; }
.contact-card-value { font-size: 14.5px; font-weight: 600; color: #1a1a1a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.contact-card-sub   { font-size: 12px; color: #9c9088; margin-top: 2px; }
.contact-card-arrow { font-size: 16px; color: #c9b99a; flex-shrink: 0; }

.contact-hours {
    background: #f5efe7;
    border-radius: 12px;
    padding: 18px 20px;
}
.contact-hours h4 { font-size: 13px; font-weight: 700; color: #1a1a1a; margin-bottom: 10px; }
.hours-row { display: flex; justify-content: space-between; font-size: 13px; color: #5c5650; padding: 4px 0; border-bottom: 1px solid rgba(0,0,0,.05); }
.hours-row:last-child { border-bottom: none; }
.hours-row span:last-child { font-weight: 500; color: #1a1a1a; }

/* Contact Form */
.contact-form-wrap {
    background: #fff;
    border: 1px solid rgba(0,0,0,.07);
    border-radius: 16px;
    padding: 36px 32px;
    box-shadow: 0 2px 16px rgba(0,0,0,.04);
}
.contact-form-wrap h2 {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    color: #1a1a1a;
    margin-bottom: 6px;
}
.contact-form-wrap > p { font-size: 13.5px; color: #6f6f6f; margin-bottom: 28px; }

.form-group { margin-bottom: 18px; }
.form-group label {
    display: block;
    font-size: 12px; font-weight: 600;
    letter-spacing: .05em; text-transform: uppercase;
    color: #5c5650; margin-bottom: 7px;
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1.5px solid rgba(0,0,0,.12);
    border-radius: 8px;
    font-size: 14px; font-family: inherit;
    color: #1a1a1a;
    background: #fff;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #1a1a1a;
    box-shadow: 0 0 0 3px rgba(26,26,26,.06);
}
.form-group textarea { resize: vertical; min-height: 130px; line-height: 1.6; }
.form-group select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235C5650' stroke-width='1.5' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    padding-right: 36px;
    cursor: pointer;
    -webkit-appearance: none;
}
.form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

.submit-btn {
    width: 100%;
    padding: 14px 24px;
    background: #1a1a1a; color: #fff;
    border: none; border-radius: 8px;
    font-size: 14px; font-weight: 700;
    letter-spacing: .05em; text-transform: uppercase;
    cursor: pointer;
    transition: background .2s, transform .15s;
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.submit-btn:hover { background: #333; transform: translateY(-1px); }
.submit-btn:active { transform: translateY(0); }
.submit-btn svg { width: 16px; height: 16px; stroke: #fff; fill: none; stroke-width: 2; stroke-linecap: round; }

.alert-success {
    background: #ecfdf5; color: #065f46;
    border: 1px solid #a7f3d0;
    border-radius: 8px; padding: 14px 16px;
    font-size: 14px; margin-bottom: 20px;
    display: flex; align-items: flex-start; gap: 10px;
}
.alert-error {
    background: #fef2f2; color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 8px; padding: 14px 16px;
    font-size: 14px; margin-bottom: 20px;
    display: flex; align-items: flex-start; gap: 10px;
}
.alert-success svg, .alert-error svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 1.8; flex-shrink: 0; margin-top: 1px; }

/* Responsive */
@media (max-width: 768px) {
    .contact-hero { padding: 36px 16px 32px; }
    .contact-layout { grid-template-columns: 1fr; gap: 28px; padding: 32px 16px 60px; }
    .contact-form-wrap { padding: 24px 18px; }
    .form-row-2 { grid-template-columns: 1fr; gap: 0; }
    .contact-form-wrap h2 { font-size: 20px; }
}
@media (max-width: 480px) {
    .contact-layout { padding: 24px 12px 48px; }
    .contact-card { padding: 14px 16px; gap: 12px; }
    .contact-card-icon { width: 38px; height: 38px; font-size: 18px; }
}
</style>

<!-- Contact Hero -->
<div class="contact-hero">
    <p class="section-pretitle" style="font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#B8966E;margin-bottom:12px;">Kami Siap Membantu</p>
    <h1>Hubungi Kami</h1>
    <p>Ada pertanyaan atau masukan? Tim customer service kami siap membantu Anda setiap saat.</p>
</div>

<div class="contact-layout">

    <!-- Contact Info -->
    <div class="contact-info">
        <h2>Cara Menghubungi Kami</h2>
        <p>Pilih kanal komunikasi yang paling nyaman untuk Anda. Kami berkomitmen merespons setiap pesan dengan cepat dan profesional.</p>

        <div class="contact-cards">
            <!-- WhatsApp -->
            <a href="https://wa.me/6281377378859?text=Halo%20Dorve.id%2C%20saya%20ingin%20bertanya..." target="_blank" rel="noopener" class="contact-card">
                <div class="contact-card-icon wa">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" width="22" height="22">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z" fill="#25D366"/>
                    <path d="M12 2C6.477 2 2 6.477 2 12c0 1.89.525 3.66 1.438 5.168L2 22l4.968-1.417A9.953 9.953 0 0 0 12 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm0 18a7.95 7.95 0 0 1-4.074-1.12l-.292-.174-3.027.863.865-3.025-.19-.307A7.96 7.96 0 0 1 4 12c0-4.418 3.582-8 8-8s8 3.582 8 8-3.582 8-8 8z" fill="#25D366"/>
                </svg>
            </div>
                <div class="contact-card-body">
                    <div class="contact-card-label">WhatsApp</div>
                    <div class="contact-card-value">+62 813-7737-8859</div>
                    <div class="contact-card-sub">Respons tercepat · Biasanya &lt; 1 jam</div>
                </div>
                <span class="contact-card-arrow">→</span>
            </a>

            <!-- Email -->
            <a href="mailto:cs@dorve.id" class="contact-card">
                <div class="contact-card-icon email">
                <svg viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" width="22" height="22">
                    <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                </svg>
            </div>
                <div class="contact-card-body">
                    <div class="contact-card-label">Email</div>
                    <div class="contact-card-value">cs@dorve.id</div>
                    <div class="contact-card-sub">Untuk pertanyaan detail · 1x24 jam</div>
                </div>
                <span class="contact-card-arrow">→</span>
            </a>

            <!-- Instagram -->
            <a href="https://instagram.com/dorve.id" target="_blank" rel="noopener" class="contact-card">
                <div class="contact-card-icon ig">
                <svg viewBox="0 0 24 24" fill="none" width="22" height="22">
                    <defs><radialGradient id="ig-grad" cx="30%" cy="107%" r="150%"><stop offset="0%" stop-color="#fdf497"/><stop offset="5%" stop-color="#fdf497"/><stop offset="45%" stop-color="#fd5949"/><stop offset="60%" stop-color="#d6249f"/><stop offset="90%" stop-color="#285AEB"/></radialGradient></defs>
                    <rect x="2" y="2" width="20" height="20" rx="5" fill="url(#ig-grad)"/>
                    <circle cx="12" cy="12" r="4.5" stroke="#fff" stroke-width="1.8" fill="none"/>
                    <circle cx="17.5" cy="6.5" r="1.2" fill="#fff"/>
                </svg>
            </div>
                <div class="contact-card-body">
                    <div class="contact-card-label">Instagram</div>
                    <div class="contact-card-value">@dorve.id</div>
                    <div class="contact-card-sub">DM atau kolom komentar</div>
                </div>
                <span class="contact-card-arrow">→</span>
            </a>

            <!-- TikTok -->
            <a href="https://tiktok.com/@dorve.id" target="_blank" rel="noopener" class="contact-card">
                <div class="contact-card-icon tt">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="#1a1a1a">
                    <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.32 6.32 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V9.47a8.16 8.16 0 0 0 4.77 1.52V7.54a4.85 4.85 0 0 1-1-.85z"/>
                </svg>
            </div>
                <div class="contact-card-body">
                    <div class="contact-card-label">TikTok</div>
                    <div class="contact-card-value">@dorve.id</div>
                    <div class="contact-card-sub">Follow untuk update koleksi terbaru</div>
                </div>
                <span class="contact-card-arrow">→</span>
            </a>
        </div>

        <!-- Jam Operasional -->
        <div class="contact-hours">
            <h4>🕐 Jam Operasional CS</h4>
            <div class="hours-row"><span>Senin – Jumat</span><span>08.00 – 21.00 WIB</span></div>
            <div class="hours-row"><span>Sabtu – Minggu</span><span>09.00 – 18.00 WIB</span></div>
            <div class="hours-row"><span>Hari Libur Nasional</span><span>09.00 – 15.00 WIB</span></div>
        </div>
    </div>

    <!-- Contact Form -->
    <div class="contact-form-wrap">
        <h2>Kirim Pesan</h2>
        <p>Isi form di bawah dan kami akan membalas di email Anda.</p>

        <?php if ($success): ?>
        <div class="alert-success">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert-error">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" action="">
            <?= csrfField() ?>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Nama Lengkap <span style="color:#e53e3e">*</span></label>
                    <input type="text" name="name" placeholder="Nama kamu" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Email <span style="color:#e53e3e">*</span></label>
                    <input type="email" name="email" placeholder="email@domain.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Topik</label>
                <select name="subject">
                    <option value="">-- Pilih topik --</option>
                    <option value="Status Pesanan"       <?= ($_POST['subject']??'') === 'Status Pesanan'?'selected':'' ?>>Status Pesanan</option>
                    <option value="Retur & Refund"       <?= ($_POST['subject']??'') === 'Retur & Refund'?'selected':'' ?>>Retur & Refund</option>
                    <option value="Produk & Stok"        <?= ($_POST['subject']??'') === 'Produk & Stok'?'selected':'' ?>>Produk & Stok</option>
                    <option value="Pembayaran"           <?= ($_POST['subject']??'') === 'Pembayaran'?'selected':'' ?>>Pembayaran</option>
                    <option value="Pengiriman"           <?= ($_POST['subject']??'') === 'Pengiriman'?'selected':'' ?>>Pengiriman</option>
                    <option value="Kerjasama & Reseller" <?= ($_POST['subject']??'') === 'Kerjasama & Reseller'?'selected':'' ?>>Kerjasama & Reseller</option>
                    <option value="Saran & Kritik"       <?= ($_POST['subject']??'') === 'Saran & Kritik'?'selected':'' ?>>Saran & Kritik</option>
                    <option value="Lainnya"              <?= ($_POST['subject']??'') === 'Lainnya'?'selected':'' ?>>Lainnya</option>
                </select>
            </div>

            <div class="form-group">
                <label>Pesan <span style="color:#e53e3e">*</span></label>
                <textarea name="message" placeholder="Tuliskan pesan atau pertanyaan Anda di sini..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="submit-btn">
                Kirim Pesan
                <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
            </button>

            <p style="font-size:12px;color:#9c9088;text-align:center;margin-top:14px;">
                Atau langsung chat via <a href="https://wa.me/6281377378859" target="_blank" style="color:#1a1a1a;font-weight:600;">WhatsApp</a> untuk respons lebih cepat.
            </p>
        </form>
        <?php endif; ?>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
