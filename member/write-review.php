<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/review-helper.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$user       = getCurrentUser();
$order_id   = (int)($_GET['order_id']   ?? 0);
$product_id = (int)($_GET['product_id'] ?? 0);

if (!$order_id || !$product_id) redirect('/member/orders.php');

if (!canUserReviewOrder($order_id, $_SESSION['user_id'])) {
    $_SESSION['error'] = 'Anda belum bisa review order ini.';
    redirect('/member/orders.php');
}
if (isOrderItemReviewed($order_id, $product_id)) {
    $_SESSION['error'] = 'Anda sudah memberikan review untuk produk ini.';
    redirect('/member/orders.php');
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();
if (!$product) redirect('/member/orders.php');

$page_title  = 'Tulis Review — ' . $product['name'];
$active_page = 'reviews';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<!-- ─── Back Link ─────────────────────────────────── -->
<div style="margin-bottom:4px">
    <a href="/member/orders.php" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;color:var(--m-text-3);text-decoration:none">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
        Kembali ke Orders
    </a>
</div>

<!-- ─── Review Card ───────────────────────────────── -->
<div class="m-card">
    <div class="m-card-head"><h3>✍️ Tulis Review Produk</h3></div>
    <div class="m-card-body">

        <!-- Product Info -->
        <div style="display:flex;gap:16px;padding:16px;background:#faf8f5;border-radius:10px;margin-bottom:22px;align-items:center">
            <img src="/uploads/products/<?= htmlspecialchars($product['image']) ?>"
                 alt="<?= htmlspecialchars($product['name']) ?>"
                 style="width:80px;height:80px;object-fit:cover;border-radius:8px;flex-shrink:0;border:1px solid var(--m-border)">
            <div>
                <div style="font-size:15px;font-weight:700;color:var(--m-text);margin-bottom:4px"><?= htmlspecialchars($product['name']) ?></div>
                <div style="font-size:13px;color:var(--m-text-3)">Bagaimana pengalaman Anda dengan produk ini?</div>
            </div>
        </div>

        <form id="reviewForm" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="order_id"   value="<?= $order_id ?>">
            <input type="hidden" name="product_id" value="<?= $product_id ?>">
            <input type="hidden" id="ratingInput"  name="rating" value="0">

            <!-- Star Rating -->
            <div style="text-align:center;padding:20px 0 22px;border-bottom:1px solid #f5f0ea;margin-bottom:22px">
                <div style="font-size:13px;font-weight:600;color:var(--m-text-2);margin-bottom:12px">Berikan Rating *</div>
                <div class="m-review-stars" id="starRating" style="justify-content:center">
                    <span class="star" data-rating="1">★</span>
                    <span class="star" data-rating="2">★</span>
                    <span class="star" data-rating="3">★</span>
                    <span class="star" data-rating="4">★</span>
                    <span class="star" data-rating="5">★</span>
                </div>
                <p id="ratingText" style="margin-top:10px;font-size:13px;color:var(--m-text-3);height:20px">Klik bintang untuk memberikan rating</p>
            </div>

            <div class="m-form-group">
                <label>Nama Anda *</label>
                <input type="text" name="reviewer_name" value="<?= htmlspecialchars($user['name']) ?>" required>
            </div>

            <div class="m-form-group">
                <label>Review Anda *</label>
                <textarea name="review_text" id="reviewText" placeholder="Ceritakan pengalaman Anda dengan produk ini..." required maxlength="3000" style="min-height:110px"></textarea>
                <small><span id="charCount">0</span> / 1000 kata</small>
            </div>

            <!-- Photo Upload -->
            <div class="m-form-group">
                <label>📸 Upload Foto (Opsional)</label>
                <div class="m-upload-box" onclick="document.getElementById('photoInput').click()">
                    <input type="file" id="photoInput" name="photos[]" accept="image/*" multiple>
                    <div style="font-size:28px;margin-bottom:8px">📷</div>
                    <div style="font-size:13px;font-weight:600;color:var(--m-text-2)">Klik untuk pilih foto</div>
                    <div style="font-size:12px;color:var(--m-text-3);margin-top:4px">Max 3 foto • JPG, PNG, WebP • Max 16MB</div>
                </div>
                <div id="photoPreview" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px"></div>
            </div>

            <!-- Video Upload -->
            <div class="m-form-group">
                <label>🎥 Upload Video (Opsional)</label>
                <div class="m-upload-box" onclick="document.getElementById('videoInput').click()">
                    <input type="file" id="videoInput" name="video" accept="video/*">
                    <div style="font-size:28px;margin-bottom:8px">🎬</div>
                    <div style="font-size:13px;font-weight:600;color:var(--m-text-2)">Klik untuk pilih video</div>
                    <div style="font-size:12px;color:var(--m-text-3);margin-top:4px">Max 1 video • MP4, WebM • Max 16MB</div>
                </div>
                <div id="videoPreview" style="margin-top:10px"></div>
            </div>

            <button type="submit" class="m-btn m-btn-primary" id="submitBtn" style="width:100%;justify-content:center;padding:13px">✓ Kirim Review</button>
        </form>
    </div>
</div>

<script>
let selectedRating = 0;
const ratingTexts = {1:'😞 Sangat Buruk',2:'😕 Kurang Memuaskan',3:'😐 Cukup',4:'😊 Bagus!',5:'🤩 Luar Biasa!'};
const stars = document.querySelectorAll('.star');
const ratingInput = document.getElementById('ratingInput');
const ratingText  = document.getElementById('ratingText');

stars.forEach(star => {
    star.addEventListener('click', function() {
        selectedRating = parseInt(this.dataset.rating);
        ratingInput.value = selectedRating;
        updateStars();
        ratingText.textContent = ratingTexts[selectedRating];
        ratingText.style.fontWeight = '700';
        ratingText.style.color = 'var(--m-gold)';
    });
    star.addEventListener('mouseenter', () => highlightStars(parseInt(star.dataset.rating)));
});
document.getElementById('starRating').addEventListener('mouseleave', updateStars);

function highlightStars(n) { stars.forEach((s,i) => s.classList.toggle('active', i < n)); }
function updateStars()    { highlightStars(selectedRating); }

document.getElementById('reviewText').addEventListener('input', function() {
    const words = this.value.trim().split(/\s+/).filter(w=>w.length>0);
    const c = document.getElementById('charCount');
    c.textContent = words.length;
    c.style.color = words.length > 1000 ? '#ef4444' : 'var(--m-text-3)';
});

// Photo preview
document.getElementById('photoInput').addEventListener('change', function() {
    const preview = document.getElementById('photoPreview');
    preview.innerHTML = '';
    Array.from(this.files).slice(0,3).forEach((file,i) => {
        const r = new FileReader();
        r.onload = e => {
            preview.innerHTML += `<div style="position:relative">
                <img src="${e.target.result}" style="width:72px;height:72px;object-fit:cover;border-radius:8px;border:1.5px solid var(--m-border)">
                <button type="button" onclick="removePhoto(${i})" style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#ef4444;color:#fff;border:none;cursor:pointer;font-size:11px;display:flex;align-items:center;justify-content:center">✕</button>
            </div>`;
        };
        r.readAsDataURL(file);
    });
});

function removePhoto(idx) {
    const dt = new DataTransfer();
    Array.from(document.getElementById('photoInput').files).forEach((f,i) => { if(i!==idx) dt.items.add(f); });
    document.getElementById('photoInput').files = dt.files;
    document.getElementById('photoInput').dispatchEvent(new Event('change'));
}

document.getElementById('videoInput').addEventListener('change', function() {
    const preview = document.getElementById('videoPreview');
    if (!this.files[0]) { preview.innerHTML=''; return; }
    const r = new FileReader();
    r.onload = e => {
        preview.innerHTML = `<div style="position:relative;display:inline-block">
            <video src="${e.target.result}" controls style="max-width:100%;max-height:160px;border-radius:8px;border:1.5px solid var(--m-border)"></video>
            <button type="button" onclick="removeVideo()" style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#ef4444;color:#fff;border:none;cursor:pointer;font-size:11px">✕</button>
        </div>`;
    };
    r.readAsDataURL(this.files[0]);
});
function removeVideo() { document.getElementById('videoInput').value=''; document.getElementById('videoPreview').innerHTML=''; }

document.getElementById('reviewForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    if (selectedRating === 0) { alert('Mohon berikan rating terlebih dahulu!'); return; }
    const btn = document.getElementById('submitBtn');
    btn.disabled = true; btn.textContent = '⏳ Mengirim...';
    try {
        const res  = await fetch('/api/reviews/submit-review.php', { method:'POST', body: new FormData(this) });
        const data = await res.json();
        if (data.success) {
            data.voucher ? showRewardModal(data.voucher) : showThankYouModal();
        } else {
            alert('Error: ' + data.message);
            btn.disabled = false; btn.textContent = '✓ Kirim Review';
        }
    } catch(err) {
        alert('Terjadi kesalahan. Silakan coba lagi.');
        btn.disabled = false; btn.textContent = '✓ Kirim Review';
    }
});

function showRewardModal(voucher) {
    const m = document.createElement('div');
    m.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;z-index:9999;padding:20px';
    m.innerHTML = `<div style="background:#fff;border-radius:16px;padding:40px;max-width:460px;width:100%;text-align:center">
        <div style="font-size:56px;margin-bottom:14px">🎁</div>
        <h2 style="font-size:24px;font-weight:700;margin-bottom:10px">Terima Kasih!</h2>
        <p style="color:var(--m-text-3);margin-bottom:20px;font-size:13.5px">Review Anda sangat berarti. Ini hadiah untuk Anda:</p>
        <div style="background:linear-gradient(135deg,#1a1a1a,#2d2d2d);color:#fff;padding:20px;border-radius:12px;margin-bottom:20px">
            <p style="font-size:11px;opacity:.6;text-transform:uppercase;letter-spacing:.1em;margin-bottom:6px">Kode Voucher Anda</p>
            <p style="font-size:22px;font-weight:800;letter-spacing:.1em;color:#d4b896">${voucher.code}</p>
            <p style="font-size:12px;opacity:.6;margin-top:8px">Diskon 10% (maks. Rp 20.000) • Min. Rp 250.000</p>
        </div>
        <button onclick="window.location.href='/member/orders.php'" style="width:100%;padding:13px;background:#1a1a1a;color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer;font-size:14px">OK, Mengerti!</button>
    </div>`;
    document.body.appendChild(m);
}
function showThankYouModal() {
    const m = document.createElement('div');
    m.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;z-index:9999;padding:20px';
    m.innerHTML = `<div style="background:#fff;border-radius:16px;padding:40px;max-width:420px;width:100%;text-align:center">
        <div style="font-size:56px;margin-bottom:14px">🙏</div>
        <h2 style="font-size:24px;font-weight:700;margin-bottom:10px">Terima Kasih!</h2>
        <p style="color:var(--m-text-3);margin-bottom:24px;font-size:13.5px">Review Anda sangat membantu kami meningkatkan kualitas produk dan layanan.</p>
        <button onclick="window.location.href='/member/orders.php'" style="width:100%;padding:13px;background:#1a1a1a;color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer;font-size:14px">Kembali ke Orders</button>
    </div>`;
    document.body.appendChild(m);
}
</script>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
