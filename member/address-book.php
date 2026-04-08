<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) redirect('/auth/login.php');

$userId = $_SESSION['user_id'];
$user   = getCurrentUser();
$current_tier = $user['current_tier'] ?? 'silver';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $label          = trim($_POST['label'] ?? 'Rumah');
            $recipient_name = trim($_POST['recipient_name'] ?? '');
            $phone          = trim($_POST['phone'] ?? '');
            $street         = trim($_POST['street'] ?? '');
            $detail         = trim($_POST['detail'] ?? '');
            $province       = trim($_POST['province'] ?? '');
            $city           = trim($_POST['city'] ?? '');
            $district       = trim($_POST['district'] ?? '');
            $postal_code    = trim($_POST['postal_code'] ?? '');
            $lat            = $_POST['latitude']  ?? null;
            $lng            = $_POST['longitude'] ?? null;
            $is_default     = isset($_POST['is_default']) ? 1 : 0;

            // Build full address string
            $full_address = implode(', ', array_filter([
                $street, $detail, $district, $city, $province, $postal_code
            ]));

            $stmt = $pdo->prepare("INSERT INTO user_addresses
                (user_id, label, recipient_name, phone, address, latitude, longitude, postal_code, is_default)
                VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$userId, $label, $recipient_name, $phone, $full_address, $lat, $lng, $postal_code, $is_default]);

            if ($is_default) {
                $newId = $pdo->lastInsertId();
                $pdo->prepare("UPDATE user_addresses SET is_default=0 WHERE user_id=? AND id!=?")->execute([$userId, $newId]);
            }
            $_SESSION['success'] = 'Alamat berhasil ditambahkan!';
            header('Location: /member/address-book.php'); exit;

        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM user_addresses WHERE id=? AND user_id=?")->execute([$_POST['address_id'], $userId]);
            $_SESSION['success'] = 'Alamat berhasil dihapus!';
            header('Location: /member/address-book.php'); exit;

        } elseif ($action === 'set_default') {
            $pdo->prepare("UPDATE user_addresses SET is_default=0 WHERE user_id=?")->execute([$userId]);
            $pdo->prepare("UPDATE user_addresses SET is_default=1 WHERE id=? AND user_id=?")->execute([$_POST['address_id'], $userId]);
            $_SESSION['success'] = 'Alamat utama diperbarui!';
            header('Location: /member/address-book.php'); exit;
        }
    } catch(Exception $e) {
        $_SESSION['error'] = 'Gagal: ' . $e->getMessage();
        header('Location: /member/address-book.php'); exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id=? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

$GOOGLE_MAPS_KEY = 'AIzaSyBXhLRGjpXRY_gy5B0FrWpquKkdUGVAr7g';

$page_title  = 'Address Book - Dorve.id';
$active_page = 'address-book';
$extra_css   = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<style>
/* ── Address Book Pro ───────────────────────────────────── */
.addr-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:16px; }

.addr-card {
  border:1.5px solid var(--m-border); border-radius:var(--m-radius);
  background:#fff; overflow:hidden; transition:box-shadow .2s,border-color .2s;
  position:relative;
}
.addr-card:hover { box-shadow:var(--m-shadow-md); border-color:var(--m-text-3); }
.addr-card.is-default { border-color:var(--m-gold); }

.addr-card-top {
  padding:14px 16px 12px; display:flex; align-items:flex-start;
  justify-content:space-between; gap:10px;
}
.addr-label-tag {
  display:inline-flex; align-items:center; gap:5px;
  font-size:12px; font-weight:700; padding:4px 10px;
  border-radius:20px; text-transform:uppercase; letter-spacing:.05em;
}
.addr-label-tag.home   { background:#fef3c7; color:#92400e; }
.addr-label-tag.office { background:#dbeafe; color:#1e40af; }
.addr-label-tag.other  { background:#f0fdf4; color:#166534; }

.addr-default-badge {
  font-size:10px; font-weight:700; color:var(--m-gold-dk);
  background:rgba(184,150,110,.12); padding:3px 8px;
  border-radius:4px; letter-spacing:.06em; text-transform:uppercase;
  white-space:nowrap;
}
.addr-card-body { padding:0 16px 14px; }
.addr-name  { font-size:14px; font-weight:700; color:var(--m-text); margin-bottom:3px; }
.addr-phone { font-size:13px; color:var(--m-text-3); margin-bottom:8px; }
.addr-text  { font-size:13px; color:var(--m-text-2); line-height:1.6; }
.addr-card-foot {
  display:flex; gap:8px; padding:10px 16px;
  border-top:1px solid #f5f0ea; background:#fdfcfa;
}

/* ── Google Map in Modal ─────────────────────────────────── */
#gmap {
  width:100%; height:240px; border-radius:var(--m-radius-sm);
  border:1.5px solid var(--m-border); background:#f5f0ea;
  overflow:hidden;
}

/* ── Pin pulse animation ─────────────────────────────────── */
.map-pin-hint {
  font-size:12.5px; color:var(--m-text-3);
  background:#faf8f5; border-radius:6px;
  padding:8px 12px; margin-bottom:14px;
  display:flex; align-items:center; gap:6px;
  border:1px solid var(--m-border);
}

/* ── Autocomplete dropdown override ─────────────────────── */
.pac-container {
  border-radius:0 0 var(--m-radius-sm) var(--m-radius-sm) !important;
  border:1.5px solid var(--m-gold) !important;
  border-top:none !important;
  box-shadow:var(--m-shadow-md) !important;
  font-family:inherit !important;
}
.pac-item { padding:8px 14px !important; font-size:13px !important; cursor:pointer; }
.pac-item:hover { background:#faf7f2 !important; }
.pac-item-selected { background:#faf7f2 !important; }
.pac-icon { display:none !important; }
.pac-matched { color:var(--m-gold-dk) !important; font-weight:700 !important; }

/* ── Form sections ───────────────────────────────────────── */
.form-section-title {
  font-size:11px; font-weight:700; text-transform:uppercase;
  letter-spacing:.1em; color:var(--m-text-3); margin:18px 0 12px;
  padding-bottom:8px; border-bottom:1px solid #f5f0ea;
}
.form-section-title:first-child { margin-top:0; }

.form-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; }

/* Toggle switch */
.toggle-row {
  display:flex; align-items:center; justify-content:space-between;
  padding:12px 0; border-bottom:1px solid #f5f0ea;
}
.toggle-row:last-of-type { border-bottom:none; }
.toggle-label { font-size:13.5px; font-weight:500; color:var(--m-text); }
.toggle-switch { position:relative; width:44px; height:24px; flex-shrink:0; }
.toggle-switch input { opacity:0; width:0; height:0; }
.toggle-slider {
  position:absolute; inset:0; cursor:pointer;
  background:#e5e0da; border-radius:24px; transition:.3s;
}
.toggle-slider::before {
  content:''; position:absolute;
  height:18px; width:18px; left:3px; bottom:3px;
  background:#fff; border-radius:50%;
  transition:.3s; box-shadow:0 1px 4px rgba(0,0,0,.2);
}
input:checked + .toggle-slider { background:var(--m-text); }
input:checked + .toggle-slider::before { transform:translateX(20px); }

/* Label buttons */
.label-btns { display:flex; gap:8px; flex-wrap:wrap; }
.label-btn {
  padding:7px 16px; border-radius:20px; font-size:12.5px;
  font-weight:700; cursor:pointer; transition:all .18s;
  border:1.5px solid var(--m-border); background:#fff;
  color:var(--m-text-2);
}
.label-btn.active { border-color:var(--m-text); background:var(--m-text); color:#fff; }

/* Modal wide */
.addr-modal-inner {
  max-width:600px !important;
  max-height:92vh; overflow-y:auto;
}
.addr-modal-inner::-webkit-scrollbar { width:4px; }
.addr-modal-inner::-webkit-scrollbar-track { background:#f5f0ea; }
.addr-modal-inner::-webkit-scrollbar-thumb { background:var(--m-border); border-radius:4px; }

@media(max-width:640px){
  .addr-grid { grid-template-columns:1fr; }
  .form-row-2 { grid-template-columns:1fr; }
  .addr-modal-inner { max-height:100vh; border-radius:0; }
}
</style>

<!-- ─── Address List Card ─────────────────────────────── -->
<div class="m-card">
  <div class="m-card-head">
    <div>
      <h3>Address Book</h3>
      <div class="head-sub"><?= count($addresses) ?> alamat tersimpan</div>
    </div>
    <button onclick="openAddrModal()" class="m-btn m-btn-primary m-btn-sm">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      Tambah Alamat
    </button>
  </div>
  <div class="m-card-body">

    <?php if (isset($_SESSION['success'])): ?>
    <div class="m-alert m-alert-success">✅ <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
    <div class="m-alert m-alert-error">❌ <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <?php if (empty($addresses)): ?>
    <div class="m-empty" style="padding:48px 20px">
      <span class="m-empty-icon">📍</span>
      <h3>Belum Ada Alamat</h3>
      <p>Tambahkan alamat pengiriman untuk mempercepat proses checkout</p>
      <button onclick="openAddrModal()" class="m-btn m-btn-primary" style="margin-top:16px">
        ➕ Tambah Alamat Pertama
      </button>
    </div>
    <?php else: ?>
    <div class="addr-grid">
      <?php foreach ($addresses as $addr):
        $lbl   = strtolower($addr['label'] ?? '');
        $lcls  = in_array($lbl, ['rumah','home']) ? 'home' : (in_array($lbl, ['kantor','office','kerja']) ? 'office' : 'other');
        $icon  = $lcls === 'home' ? '🏠' : ($lcls === 'office' ? '🏢' : '📍');
      ?>
      <div class="addr-card <?= $addr['is_default'] ? 'is-default' : '' ?>">
        <div class="addr-card-top">
          <span class="addr-label-tag <?= $lcls ?>"><?= $icon ?> <?= htmlspecialchars($addr['label']) ?></span>
          <?php if ($addr['is_default']): ?>
          <span class="addr-default-badge">✓ Utama</span>
          <?php endif; ?>
        </div>
        <div class="addr-card-body">
          <div class="addr-name"><?= htmlspecialchars($addr['recipient_name']) ?></div>
          <div class="addr-phone">📱 <?= htmlspecialchars($addr['phone']) ?></div>
          <div class="addr-text"><?= nl2br(htmlspecialchars($addr['address'])) ?></div>
          <?php if ($addr['latitude'] && $addr['longitude']): ?>
          <div style="margin-top:8px">
            <a href="https://maps.google.com/?q=<?= $addr['latitude'] ?>,<?= $addr['longitude'] ?>"
               target="_blank"
               style="font-size:12px;color:var(--m-gold);text-decoration:none;display:inline-flex;align-items:center;gap:4px">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg>
              Lihat di Maps
            </a>
          </div>
          <?php endif; ?>
        </div>
        <div class="addr-card-foot">
          <?php if (!$addr['is_default']): ?>
          <form method="POST" style="flex:1">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="set_default">
            <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
            <button type="submit" class="m-btn m-btn-outline m-btn-sm" style="width:100%">Jadikan Utama</button>
          </form>
          <?php else: ?>
          <div style="flex:1"></div>
          <?php endif; ?>
          <form method="POST" onsubmit="return confirm('Hapus alamat ini?')">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
            <button type="submit" class="m-btn m-btn-sm" style="background:#fef2f2;color:#991b1b;border:1.5px solid #fecaca">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
              Hapus
            </button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     ADD ADDRESS MODAL — Google Maps Pro
     ══════════════════════════════════════════════════════════ -->
<div class="m-modal" id="addrModal">
  <div class="m-modal-inner addr-modal-inner">

    <div class="m-modal-head">
      <h3>📍 Tambah Alamat Baru</h3>
      <button class="m-modal-close" onclick="closeAddrModal()">✕</button>
    </div>

    <form method="POST" id="addrForm" autocomplete="off">
      <?= csrfField() ?>
      <input type="hidden" name="action"    value="add">
      <input type="hidden" name="latitude"  id="f_lat">
      <input type="hidden" name="longitude" id="f_lng">
      <input type="hidden" name="label"     id="f_label" value="Rumah">

      <!-- ── Search Lokasi ─────────────────────────────────── -->
      <div class="form-section-title">🔍 Cari Lokasi</div>

      <div class="m-form-group" style="margin-bottom:10px">
        <div style="position:relative">
          <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);pointer-events:none" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--m-text-3)" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" id="pac_input"
            placeholder="Cari jalan, gedung, atau nama tempat..."
            style="padding-left:36px"
            autocomplete="off">
        </div>
      </div>

      <div class="map-pin-hint">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        Cari lokasi atau klik & geser pin merah di peta untuk menyesuaikan posisi tepat Anda
      </div>

      <div id="gmap"></div>

      <!-- GPS Button -->
      <button type="button" id="gpsBtn" onclick="useMyLocation()"
        style="width:100%;margin-top:10px;padding:9px;background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:var(--m-radius-sm);color:#1e40af;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;transition:all .18s">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/></svg>
        Gunakan Lokasi Saya Sekarang
      </button>

      <!-- ── Informasi Penerima ─────────────────────────────── -->
      <div class="form-section-title" style="margin-top:20px">👤 Informasi Penerima</div>

      <div class="form-row-2">
        <div class="m-form-group">
          <label>Nama Lengkap *</label>
          <input type="text" name="recipient_name" id="f_name"
            value="<?= htmlspecialchars($user['name']) ?>" required>
        </div>
        <div class="m-form-group">
          <label>Nomor Telepon *</label>
          <input type="tel" name="phone" id="f_phone"
            value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
            placeholder="08xxxxxxxxxx" required>
        </div>
      </div>

      <!-- ── Detail Alamat ─────────────────────────────────── -->
      <div class="form-section-title">🏠 Detail Alamat</div>

      <div class="form-row-2">
        <div class="m-form-group">
          <label>Provinsi</label>
          <input type="text" name="province" id="f_province" placeholder="contoh: Jawa Barat">
        </div>
        <div class="m-form-group">
          <label>Kota / Kabupaten</label>
          <input type="text" name="city" id="f_city" placeholder="contoh: Bandung">
        </div>
      </div>

      <div class="form-row-2">
        <div class="m-form-group">
          <label>Kecamatan</label>
          <input type="text" name="district" id="f_district" placeholder="contoh: Coblong">
        </div>
        <div class="m-form-group">
          <label>Kode Pos</label>
          <input type="text" name="postal_code" id="f_postal" placeholder="40135" maxlength="10">
        </div>
      </div>

      <div class="m-form-group">
        <label>Nama Jalan, Gedung, No. Rumah *</label>
        <input type="text" name="street" id="f_street"
          placeholder="contoh: Jl. Ganesha No. 10" required>
      </div>

      <div class="m-form-group">
        <label>Detail Lainnya</label>
        <input type="text" name="detail" id="f_detail"
          placeholder="Blok / Unit / Lantai / Patokan (opsional)">
      </div>

      <!-- ── Label Alamat ──────────────────────────────────── -->
      <div class="form-section-title">🏷️ Label Alamat</div>
      <div class="label-btns" style="margin-bottom:18px">
        <button type="button" class="label-btn active" data-label="Rumah" onclick="setLabel(this)">🏠 Rumah</button>
        <button type="button" class="label-btn" data-label="Kantor" onclick="setLabel(this)">🏢 Kantor</button>
        <button type="button" class="label-btn" data-label="Kost" onclick="setLabel(this)">🛏️ Kost</button>
        <button type="button" class="label-btn" data-label="Apartemen" onclick="setLabel(this)">🏙️ Apartemen</button>
      </div>

      <!-- ── Toggle Default ────────────────────────────────── -->
      <div style="background:#faf8f5;border-radius:var(--m-radius-sm);padding:4px 14px;margin-bottom:20px">
        <div class="toggle-row">
          <span class="toggle-label">Jadikan alamat utama</span>
          <label class="toggle-switch">
            <input type="checkbox" name="is_default" id="f_default">
            <span class="toggle-slider"></span>
          </label>
        </div>
      </div>

      <!-- ── Koordinat Display ─────────────────────────────── -->
      <div id="coord_display" style="display:none;font-size:11.5px;color:var(--m-text-3);background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:8px 12px;margin-bottom:16px;display:flex;align-items:center;gap:6px">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        <span id="coord_text">Lokasi dipilih</span>
      </div>

      <div class="m-modal-footer">
        <button type="button" onclick="closeAddrModal()" class="m-btn m-btn-outline">Batal</button>
        <button type="submit" id="saveBtn" class="m-btn m-btn-primary" style="flex:2;justify-content:center">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
          Simpan Alamat
        </button>
      </div>
    </form>

  </div>
</div>

<!-- Google Maps API -->
<script>
const GMAP_KEY = '<?= $GOOGLE_MAPS_KEY ?>';
let gmap, gmarker, geocoder, autocomplete, mapInitialized = false;

// ── Modal open/close ──────────────────────────────────────
function openAddrModal() {
  document.getElementById('addrModal').classList.add('open');
  document.body.style.overflow = 'hidden';
  if (!mapInitialized) {
    loadGoogleMaps();
  }
}
function closeAddrModal() {
  document.getElementById('addrModal').classList.remove('open');
  document.body.style.overflow = '';
}
document.getElementById('addrModal').addEventListener('click', e => {
  if (e.target.id === 'addrModal') closeAddrModal();
});

// ── Load Google Maps ──────────────────────────────────────
function loadGoogleMaps() {
  const s = document.createElement('script');
  s.src = `https://maps.googleapis.com/maps/api/js?key=${GMAP_KEY}&libraries=places&language=id&region=ID&callback=initGoogleMap`;
  s.async = true; s.defer = true;
  document.head.appendChild(s);
}

// ── Init Map (callback from Google) ──────────────────────
function initGoogleMap() {
  mapInitialized = true;
  geocoder = new google.maps.Geocoder();

  const defaultPos = { lat: -6.2088, lng: 106.8456 }; // Jakarta

  gmap = new google.maps.Map(document.getElementById('gmap'), {
    center: defaultPos,
    zoom: 14,
    mapTypeControl: false,
    streetViewControl: false,
    fullscreenControl: false,
    zoomControl: true,
    zoomControlOptions: {
      position: google.maps.ControlPosition.RIGHT_CENTER
    },
    styles: [
      { featureType:'poi', elementType:'labels', stylers:[{visibility:'off'}] },
      { featureType:'transit', elementType:'labels', stylers:[{visibility:'off'}] }
    ]
  });

  // Custom marker
  gmarker = new google.maps.Marker({
    position: defaultPos,
    map: gmap,
    draggable: true,
    animation: google.maps.Animation.DROP,
    icon: {
      path: google.maps.SymbolPath.CIRCLE,
      scale: 0,
    }
  });

  // Use custom pin SVG
  gmarker.setIcon({
    url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
      <svg xmlns="http://www.w3.org/2000/svg" width="40" height="52" viewBox="0 0 40 52">
        <filter id="shadow"><feDropShadow dx="0" dy="2" stdDeviation="2" flood-color="#00000040"/></filter>
        <ellipse cx="20" cy="50" rx="8" ry="3" fill="#00000020"/>
        <path d="M20 0C10.6 0 3 7.6 3 17c0 12.6 17 33 17 33s17-20.4 17-33C37 7.6 29.4 0 20 0z" fill="#e53e3e" filter="url(#shadow)"/>
        <circle cx="20" cy="17" r="7" fill="white"/>
        <circle cx="20" cy="17" r="4" fill="#e53e3e"/>
      </svg>`),
    scaledSize: new google.maps.Size(40, 52),
    anchor: new google.maps.Point(20, 52),
  });

  // Click map to move pin
  gmap.addListener('click', e => {
    placePin(e.latLng.lat(), e.latLng.lng());
  });

  // Drag pin
  gmarker.addListener('dragend', () => {
    const pos = gmarker.getPosition();
    reverseGeocode(pos.lat(), pos.lng());
    updateCoordDisplay(pos.lat(), pos.lng());
  });

  // Places Autocomplete
  const pacInput = document.getElementById('pac_input');
  autocomplete = new google.maps.places.Autocomplete(pacInput, {
    componentRestrictions: { country: 'id' },
    fields: ['geometry', 'address_components', 'formatted_address', 'name'],
  });

  autocomplete.addListener('place_changed', () => {
    const place = autocomplete.getPlace();
    if (!place.geometry) return;

    const loc = place.geometry.location;
    gmap.panTo(loc);
    gmap.setZoom(17);
    placePin(loc.lat(), loc.lng(), false);
    fillFromPlace(place);
    pacInput.value = '';
  });

  // Try geolocation on load
  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      pos => placePin(pos.coords.latitude, pos.coords.longitude),
      () => {} // silent fail
    );
  }
}

// ── Place pin + reverse geocode ──────────────────────────
function placePin(lat, lng, doGeocode = true) {
  const pos = { lat, lng };
  gmarker.setPosition(pos);
  gmap.panTo(pos);
  document.getElementById('f_lat').value = lat.toFixed(8);
  document.getElementById('f_lng').value = lng.toFixed(8);
  updateCoordDisplay(lat, lng);
  if (doGeocode) reverseGeocode(lat, lng);
}

// ── Use my location ──────────────────────────────────────
function useMyLocation() {
  const btn = document.getElementById('gpsBtn');
  btn.textContent = '⏳ Mencari lokasi...';
  btn.disabled = true;

  if (!navigator.geolocation) {
    btn.textContent = '❌ GPS tidak tersedia'; return;
  }
  navigator.geolocation.getCurrentPosition(
    pos => {
      if (!mapInitialized) { loadGoogleMaps(); return; }
      gmap.setZoom(17);
      placePin(pos.coords.latitude, pos.coords.longitude);
      btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg> Lokasi ditemukan!`;
      btn.style.background = '#f0fdf4'; btn.style.color = '#166534'; btn.style.borderColor = '#bbf7d0';
      setTimeout(() => {
        btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/></svg> Gunakan Lokasi Saya Sekarang`;
        btn.style.background = '#eff6ff'; btn.style.color = '#1e40af'; btn.style.borderColor = '#bfdbfe';
        btn.disabled = false;
      }, 2000);
    },
    err => {
      btn.textContent = '❌ Izin GPS ditolak';
      btn.disabled = false;
    },
    { enableHighAccuracy: true, timeout: 10000 }
  );
}

// ── Reverse geocode → fill form ──────────────────────────
function reverseGeocode(lat, lng) {
  if (!geocoder) return;
  geocoder.geocode({ location: { lat, lng } }, (results, status) => {
    if (status === 'OK' && results[0]) {
      fillFromPlace(results[0]);
    }
  });
}

// ── Fill form from place/geocode result ──────────────────
function fillFromPlace(place) {
  const components = place.address_components || [];
  const get = types => {
    const c = components.find(c => types.some(t => c.types.includes(t)));
    return c ? c.long_name : '';
  };
  const getShort = types => {
    const c = components.find(c => types.some(t => c.types.includes(t)));
    return c ? c.short_name : '';
  };

  const streetNum  = get(['street_number']);
  const route      = get(['route']);
  const sublocal2  = get(['sublocality_level_2', 'neighborhood']);
  const sublocal1  = get(['sublocality_level_1', 'sublocality']);
  const district   = get(['administrative_area_level_3', 'sublocality_level_1']);
  const city       = get(['administrative_area_level_2', 'locality']);
  const province   = get(['administrative_area_level_1']);
  const postal     = get(['postal_code']);

  // Build street
  let streetVal = [route, streetNum].filter(Boolean).join(' ');
  if (!streetVal && sublocal2) streetVal = sublocal2;

  // Only fill if empty
  const fill = (id, val) => {
    const el = document.getElementById(id);
    if (el && (!el.value || el.value.trim() === '')) el.value = val;
  };

  fill('f_street',   streetVal);
  fill('f_district', district || sublocal1);
  fill('f_city',     city);
  fill('f_province', province);
  fill('f_postal',   postal);
}

// ── Coord display ─────────────────────────────────────────
function updateCoordDisplay(lat, lng) {
  const el = document.getElementById('coord_display');
  const txt = document.getElementById('coord_text');
  el.style.display = 'flex';
  txt.textContent = `Pin: ${lat.toFixed(6)}, ${lng.toFixed(6)} — Titik lokasi berhasil dipilih ✓`;
}

// ── Label buttons ─────────────────────────────────────────
function setLabel(btn) {
  document.querySelectorAll('.label-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('f_label').value = btn.dataset.label;
}

// ── Form submit ───────────────────────────────────────────
document.getElementById('addrForm').addEventListener('submit', function(e) {
  const lat = document.getElementById('f_lat').value;
  const lng = document.getElementById('f_lng').value;
  const street = document.getElementById('f_street').value.trim();
  const name   = document.getElementById('f_name').value.trim();
  const phone  = document.getElementById('f_phone').value.trim();

  if (!name || !phone || !street) {
    e.preventDefault();
    alert('Mohon isi nama, nomor telepon, dan nama jalan.');
    return;
  }
  if (!lat || !lng) {
    e.preventDefault();
    alert('Mohon pilih titik lokasi pada peta terlebih dahulu.');
    return;
  }
  document.getElementById('saveBtn').disabled = true;
  document.getElementById('saveBtn').innerHTML = '⏳ Menyimpan...';
});
</script>

<?php
include __DIR__ . '/../includes/member-layout-horizontal-end.php';
include __DIR__ . '/../includes/footer.php';
?>
