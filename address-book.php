<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

$userId = $_SESSION['user_id'];
$user = getCurrentUser();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("
                INSERT INTO user_addresses (user_id, label, recipient_name, phone, address,
                                           latitude, longitude, postal_code, is_default)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $_POST['label'],
                $_POST['recipient_name'],
                $_POST['phone'],
                $_POST['address'],
                $_POST['latitude'] ?? null,
                $_POST['longitude'] ?? null,
                $_POST['postal_code'] ?? null,
                isset($_POST['is_default']) ? 1 : 0
            ]);

            if (isset($_POST['is_default'])) {
                $newId = $pdo->lastInsertId();
                $pdo->exec("UPDATE user_addresses SET is_default = 0 WHERE user_id = $userId AND id != $newId");
            }

            $_SESSION['success'] = 'Address added successfully!';
            header('Location: /member/address-book.php');
            exit;
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
            $stmt->execute([$_POST['address_id'], $userId]);
            $_SESSION['success'] = 'Address deleted!';
            header('Location: /member/address-book.php');
            exit;
        } elseif ($action === 'set_default') {
            $pdo->exec("UPDATE user_addresses SET is_default = 0 WHERE user_id = $userId");
            $stmt = $pdo->prepare("UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$_POST['address_id'], $userId]);
            $_SESSION['success'] = 'Default address updated!';
            header('Location: /member/address-book.php');
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
    }
}

// Get addresses
$stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC");
$stmt->execute([$userId]);
$addresses = $stmt->fetchAll();

$page_title = 'Address Book - Dorve.id';
include __DIR__ . '/../includes/header.php';
?>

<style>
    /* PROFESSIONAL MEMBER LAYOUT */
    * { box-sizing: border-box; margin: 0; padding: 0; }

    .prof-wrapper {
        display: flex;
        max-width: 1400px;
        margin: 100px auto 60px;
        padding: 0 40px;
        gap: 48px;
        align-items: flex-start;
    }

    .prof-sidebar {
        width: 280px;
        min-width: 280px;
        background: white;
        border-radius: 20px;
        box-shadow: 0 2px 16px rgba(0, 0, 0, 0.08);
        position: sticky;
        top: 120px;
        overflow: hidden;
    }

    .prof-sidebar-header {
        padding: 24px;
        background: linear-gradient(135deg, #1A1A1A 0%, #2D2D2D 100%);
        color: white;
        text-align: center;
    }

    .prof-sidebar-header h3 {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .prof-sidebar-header p {
        font-size: 13px;
        opacity: 0.9;
    }

    .prof-nav {
        list-style: none;
        padding: 12px;
        margin: 0;
    }

    .prof-nav li {
        margin-bottom: 4px;
    }

    .prof-nav a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 16px;
        color: #4B5563;
        text-decoration: none;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s;
    }

    .prof-nav a:hover {
        background: #F3F4F6;
        color: #1F2937;
    }

    .prof-nav a.active {
        background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
        color: white;
        font-weight: 600;
    }

    .prof-nav .logout {
        border-top: 1px solid #E5E7EB;
        margin-top: 12px;
        padding-top: 16px;
    }

    .prof-nav .logout a {
        color: #EF4444;
    }

    .prof-content {
        flex: 1;
        min-width: 0;
        background: white;
        border-radius: 20px;
        padding: 48px;
        box-shadow: 0 2px 16px rgba(0, 0, 0, 0.06);
    }

    .prof-content h1 {
        font-family: 'Playfair Display', serif;
        font-size: 40px;
        font-weight: 700;
        margin-bottom: 12px;
        color: #1F2937;
    }

    .page-description {
        color: #6B7280;
        margin-bottom: 36px;
        font-size: 16px;
    }

    .alert {
        padding: 16px 20px;
        border-radius: 12px;
        margin-bottom: 24px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .alert-success {
        background: #D1FAE5;
        color: #065F46;
        border: 1px solid #10B981;
    }

    .alert-error {
        background: #FEE2E2;
        color: #991B1B;
        border: 1px solid #EF4444;
    }

    .btn-add {
        padding: 16px 32px;
        background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
        color: white;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        margin-bottom: 32px;
        font-size: 15px;
        transition: all 0.3s;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .btn-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    }

    .address-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
        gap: 24px;
    }

    .address-card {
        background: white;
        border-radius: 20px;
        padding: 28px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.06);
        border: 2px solid #E5E7EB;
        position: relative;
        transition: all 0.3s;
    }

    .address-card:hover {
        border-color: #667EEA;
        box-shadow: 0 8px 28px rgba(102, 126, 234, 0.15);
        transform: translateY(-4px);
    }

    .address-card.default {
        border-color: #10B981;
        background: linear-gradient(to bottom, #ECFDF5 0%, white 40%);
    }

    .default-badge {
        position: absolute;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white;
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
    }

    .address-label {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 16px;
        color: #1F2937;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .address-details {
        font-size: 14px;
        color: #374151;
        line-height: 1.9;
    }

    .address-details > div {
        margin-bottom: 10px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }

    .address-details strong {
        font-weight: 600;
        color: #1F2937;
    }

    .address-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #E5E7EB;
    }

    .btn {
        padding: 10px 18px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: all 0.3s;
    }

    .btn-default {
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
    }

    .btn-default:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    }

    .btn-delete {
        background: #EF4444;
        color: white;
        box-shadow: 0 2px 8px rgba(239, 68, 68, 0.2);
    }

    .btn-delete:hover {
        background: #DC2626;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
    }

    .modal {
        display: none !important;
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(0,0,0,.7);
        backdrop-filter: blur(8px);
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        padding: 20px 0 40px;
    }
    .modal.open { display: block !important; }

    .modal-content {
        background: white;
        border-radius: 16px;
        max-width: 600px;
        width: 94%;
        margin: 24px auto;
        padding: 28px;
        box-shadow: 0 20px 60px rgba(0,0,0,.3);
        position: relative;
    }
    @media (max-width: 600px) {
        .modal-content { width: 96%; padding: 20px 16px; margin: 12px auto; border-radius: 12px; }
    }

    .modal h2 {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 8px;
        font-family: 'Playfair Display', serif;
        background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .modal-subtitle {
        color: #6B7280;
        margin-bottom: 32px;
        font-size: 15px;
    }

    .form-group {
        margin-bottom: 24px;
    }

    .form-group label {
        display: block;
        margin-bottom: 10px;
        font-weight: 600;
        color: #374151;
        font-size: 14px;
    }

    .form-group input, .form-group textarea {
        width: 100%;
        padding: 14px 18px;
        border: 2px solid #E5E7EB;
        border-radius: 12px;
        font-size: 15px;
        transition: all 0.3s;
        background: #F9FAFB;
    }

    .form-group input:focus, .form-group textarea:focus {
        outline: none;
        border-color: #667EEA;
        background: white;
        box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    textarea {
        min-height: 110px;
        resize: vertical;
        font-family: inherit;
    }

    #map {
        width: 100%;
        height: 450px;
        border-radius: 16px;
        border: 2px solid #E5E7EB;
        margin: 20px 0;
        box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    }

    .map-hint {
        font-size: 14px;
        color: #6B7280;
        padding: 16px 20px;
        background: #FEF3C7;
        border-radius: 12px;
        margin-bottom: 20px;
        border-left: 4px solid #F59E0B;
        line-height: 1.6;
    }

    .btn-submit {
        width: 100%;
        padding: 18px;
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: white;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s;
        box-shadow: 0 4px 16px rgba(16, 185, 129, 0.3);
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 24px rgba(16, 185, 129, 0.4);
    }

    .btn-cancel {
        background: #6B7280;
        box-shadow: 0 4px 16px rgba(107, 114, 128, 0.3);
    }

    .btn-cancel:hover {
        background: #4B5563;
    }

    .empty-state {
        grid-column: 1/-1;
        text-align: center;
        padding: 80px 40px;
        background: #F9FAFB;
        border-radius: 20px;
        border: 2px dashed #E5E7EB;
    }

    .empty-state-icon {
        font-size: 80px;
        margin-bottom: 20px;
        opacity: 0.5;
    }

    .empty-state h3 {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 12px;
        color: #1F2937;
    }

    .empty-state p {
        color: #6B7280;
    }

    @media (max-width: 968px) {
        .prof-wrapper {
            flex-direction: column;
            padding: 0 20px;
            margin: 80px auto 40px;
            gap: 24px;
        }

        .prof-sidebar {
            width: 100%;
            position: relative;
            top: 0;
        }

        .prof-nav {
            display: flex;
            overflow-x: auto;
            gap: 8px;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }

        .prof-nav::-webkit-scrollbar {
            display: none;
        }

        .prof-nav li {
            margin-bottom: 0;
            flex-shrink: 0;
        }

        .prof-nav a {
            white-space: nowrap;
            padding: 10px 16px;
            font-size: 13px;
        }

        .prof-nav .logout {
            border-top: none;
            margin-top: 0;
            padding-top: 0;
        }

        .prof-content {
            padding: 32px 24px;
        }

        .prof-content h1 {
            font-size: 28px;
        }

        .address-grid {
            grid-template-columns: 1fr;
        }

        .modal-content {
            padding: 28px 24px;
            width: 95%;
        }

        .modal h2 {
            font-size: 26px;
        }

        .form-row {
            grid-template-columns: 1fr;
        }

        #map {
            height: 350px;
        }

        .btn-add {
            width: 100%;
            justify-content: center;
        }

        .address-card {
            padding: 20px;
        }

        .address-actions {
            flex-direction: column;
        }

        .address-actions .btn {
            width: 100%;
        }
    }

    /* ── Mobile Responsive ─────────────────────────────────── */
    @media (max-width: 768px) {
        .member-layout { grid-template-columns: 1fr !important; gap: 16px !important; padding: 16px !important; }
        .member-sidebar { display: none !important; } /* Hidden on mobile - use bottom nav or back button */
        .member-content { padding: 16px !important; }
        .stats-grid, .quick-stats { grid-template-columns: repeat(2, 1fr) !important; gap: 12px !important; }
        .section-header { flex-direction: column !important; align-items: flex-start !important; gap: 10px !important; }
        table { font-size: 13px !important; }
        table th, table td { padding: 10px 8px !important; }
        .card, .section-card { padding: 16px !important; border-radius: 10px !important; }
        h1 { font-size: 22px !important; }
        h2 { font-size: 18px !important; }
        .modal-content { margin: 20px auto !important; padding: 20px !important; width: 95% !important; }
    }
    @media (max-width: 480px) {
        .stats-grid, .quick-stats { grid-template-columns: 1fr 1fr !important; }
        .tab-nav, .nav-tabs { overflow-x: auto !important; white-space: nowrap !important; }
    }
    </style>

<div class="prof-wrapper">
    <aside class="prof-sidebar">
        <div class="prof-sidebar-header">
            <h3>Welcome back!</h3>
            <p><?php echo htmlspecialchars($user['name'] ?? $user['email']); ?></p>
        </div>

        <ul class="prof-nav">
            <li><a href="/member/dashboard.php">🏠 Dashboard</a></li>
            <li><a href="/member/orders.php">📦 My Orders</a></li>
            <li><a href="/member/wallet.php">💰 My Wallet</a></li>
            <li><a href="/member/address-book.php" class="active">📍 Address Book</a></li>
            <li><a href="/member/referral.php">👥 My Referrals</a></li>
            <li><a href="/member/vouchers/index.php">🎟️ My Vouchers</a></li>
            <li><a href="/member/reviews.php">⭐ My Reviews</a></li>
            <li><a href="/member/profile.php">👤 Edit Profile</a></li>
            <li><a href="/member/password.php">🔐 Change Password</a></li>
            <li class="logout"><a href="/auth/logout.php">🚪 Logout</a></li>
        </ul>
    </aside>

    <main class="prof-content">
        <h1>📍 Address Book</h1>
        <p class="page-description">Manage your shipping addresses for fast checkout</p>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                ❌ <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <button onclick="openModal()" class="btn-add">
            <span style="font-size: 18px;">➕</span> Add New Address
        </button>

        <div class="address-grid">
            <?php if (empty($addresses)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📍</div>
                    <h3>No Addresses Yet</h3>
                    <p style="margin-top: 8px;">Add your first shipping address to speed up checkout</p>
                </div>
            <?php else: ?>
                <?php foreach ($addresses as $addr): ?>
                <div class="address-card <?= $addr['is_default'] ? 'default' : '' ?>">
                    <?php if ($addr['is_default']): ?>
                        <div class="default-badge">✓ DEFAULT</div>
                    <?php endif; ?>

                    <div class="address-label">
                        <span style="font-size: 20px;">🏠</span>
                        <?= htmlspecialchars($addr['label']) ?>
                    </div>

                    <div class="address-details">
                        <div>
                            <span>👤</span>
                            <strong><?= htmlspecialchars($addr['recipient_name']) ?></strong>
                        </div>
                        <div>
                            <span>📱</span>
                            <?= htmlspecialchars($addr['phone']) ?>
                        </div>
                        <div>
                            <span>📍</span>
                            <?= nl2br(htmlspecialchars($addr['address'])) ?>
                        </div>
                        <?php if ($addr['latitude'] && $addr['longitude']): ?>
                            <div style="font-size: 12px; color: #6B7280; margin-top: 8px;">
                                <span>📌</span>
                                Lat: <?= $addr['latitude'] ?>, Long: <?= $addr['longitude'] ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="address-actions">
                        <?php if (!$addr['is_default']): ?>
                        <form method="POST" style="flex: 1;">
            <?= csrfField() ?>
                            <input type="hidden" name="action" value="set_default">
                            <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                            <button type="submit" class="btn btn-default" style="width: 100%;">
                                Set as Default
                            </button>
                        </form>
                        <?php endif; ?>

                        <form method="POST" onsubmit="return confirm('Delete this address?')">
            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                            <button type="submit" class="btn btn-delete">
                                🗑️ Delete
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Add Address Modal -->
<div class="modal" id="addressModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.65);backdrop-filter:blur(6px);overflow-y:auto;padding:24px 0;">
    <div class="modal-content">
        <button onclick="closeModal()" aria-label="Close" style="position:absolute;top:16px;right:20px;width:32px;height:32px;border-radius:50%;border:none;background:#f0f0f0;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#1a1a1a;transition:background .15s;z-index:1;padding:0;">✕</button>
        <h2>📍 Add New Address</h2>
        <p class="modal-subtitle">Tambahkan alamat pengiriman baru</p>

        <form method="POST" id="addressForm">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="address_id" id="address_id_hidden">
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">

            <div class="form-group">
                <label>Address Label *</label>
                <input type="text" name="label" id="label" placeholder="Contoh: Rumah, Kantor, Kost" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Recipient Name *</label>
                    <input type="text" name="recipient_name" required>
                </div>

                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" placeholder="08123456789" required>
                </div>
            </div>

            <div class="form-group">
                <label>🔍 Search Location</label>
                <input type="text" id="autocomplete" placeholder="Type address to search..." autocomplete="off">
            </div>

            <div class="map-hint">
                📍 <strong>Search or click on the map</strong> to select your exact location. You can drag the marker to fine-tune the position.
            </div>

            <div id="map"></div>

            <div class="form-group">
                <label>Full Address *</label>
                <textarea name="address" id="addressField" placeholder="Street name, building number, area, postal code..." required></textarea>
            </div>

            <input type="hidden" name="postal_code" id="postalCodeField" value="">

            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="is_default" style="width: auto; cursor: pointer;">
                    <span>Set as default shipping address</span>
                </label>
            </div>

            <div style="display: flex; gap: 12px;">
                <button type="submit" class="btn-submit" style="flex: 2;">
                    ✓ Save Address
                </button>
                <button type="button" onclick="closeModal()" class="btn-submit btn-cancel" style="flex: 1;">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>






<script>
// ── Simple Modal: No external dependencies ──────────────────
function openModal(addressData) {
    var modal = document.getElementById('addressModal');
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    
    // If editing, pre-fill form
    if (addressData) {
        document.querySelector('[name="action"]').value = 'edit';
        document.getElementById('address_id_hidden').value = addressData.id || '';
        var lbl = document.querySelector('[name="label"]'); if(lbl) lbl.value = addressData.label || '';
        document.getElementById('recipient_name').value = addressData.recipient_name || '';
        document.getElementById('phone').value = addressData.phone || '';
        document.getElementById('full_address').value = addressData.full_address || '';
        document.getElementById('city').value = addressData.city || '';
        document.getElementById('province').value = addressData.province || '';
        document.getElementById('postal_code').value = addressData.postal_code || '';
    } else {
        document.querySelector('[name="action"]').value = 'add';
        document.querySelector('[name="address_id"]').value = '';
        document.getElementById('addressForm').reset();
    }
}

function closeModal() {
    var modal = document.getElementById('addressModal');
    modal.classList.remove('open');
    modal.style.cssText = ''; // clear any inline overrides
    document.body.style.overflow = '';
    document.getElementById('addressForm').reset();
}

// Close when clicking backdrop
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addressModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
    
    // ESC key closes modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
