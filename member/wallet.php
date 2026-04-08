<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn()) {
    redirect('/auth/login.php');
}

$user = getCurrentUser();

// Handle step parameter
$step = $_GET['step'] ?? 'list';
$txn_id = $_GET['txn_id'] ?? null;

// Check payment methods availability
$payment_enabled = [];
try {
    $stmt = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1");
    $payment_methods = $stmt->fetchAll();
    foreach ($payment_methods as $method) {
        $payment_enabled[$method['type']] = true;
    }
} catch (Exception $e) {
    $payment_enabled = [];
}

// Get Midtrans settings if enabled
if (isset($payment_enabled['midtrans']) && $payment_enabled['midtrans']) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM payment_gateway_settings WHERE gateway_name = 'midtrans' AND is_active = 1");
        $stmt->execute();
        $midtrans_settings = $stmt->fetch();

        if ($midtrans_settings) {
            define('MIDTRANS_CLIENT_KEY', $midtrans_settings['client_key']);
            define('MIDTRANS_SNAP_URL', $midtrans_settings['is_production'] ?
                'https://app.midtrans.com/snap/snap.js' :
                'https://app.sandbox.midtrans.com/snap/snap.js'
            );
        }
    } catch (Exception $e) {
        // Midtrans not configured
        $payment_enabled['midtrans'] = false;
    }
}

// Get bank accounts from database
try {
    $stmt = $pdo->query("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY display_order ASC");
    $all_banks = $stmt->fetchAll();
    if (empty($all_banks)) {
        // Fallback if no active banks
        $all_banks = [
            ['id' => 1, 'bank_name' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Dorve House', 'is_active' => 1],
            ['id' => 2, 'bank_name' => 'Mandiri', 'account_number' => '0987654321', 'account_name' => 'Dorve House', 'is_active' => 1],
        ];
    }
} catch (Exception $e) {
    // Fallback if table doesn't exist
    $all_banks = [
        ['id' => 1, 'bank_name' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Dorve House', 'is_active' => 1],
        ['id' => 2, 'bank_name' => 'Mandiri', 'account_number' => '0987654321', 'account_name' => 'Dorve House', 'is_active' => 1],
    ];
}

// Get wallet transactions
$stmt = $pdo->prepare("SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$_SESSION['user_id']]);
$transactions = $stmt->fetchAll();

// If step is 'confirm', get transaction details with bank info
$pending_txn = null;
if ($step === 'confirm' && $txn_id) {
    $stmt = $pdo->prepare("
        SELECT
            wt.*,
            ba.bank_name,
            ba.account_number,
            ba.account_name
        FROM wallet_transactions wt
        LEFT JOIN bank_accounts ba ON wt.bank_account_id = ba.id
        WHERE wt.id = ? AND wt.user_id = ?
    ");
    $stmt->execute([$txn_id, $_SESSION['user_id']]);
    $pending_txn = $stmt->fetch();
}

$page_title = 'My Wallet - Dorve';
$active_page = 'wallet';
$extra_css = ['/public/css/member.css'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/member-layout-horizontal.php';
?>

<style>
/* ── Bridge: map legacy wallet classes to member.css design system ── */
.wallet-balance-card { background:linear-gradient(135deg,#1a1a1a,#2d2d2d); color:#fff; padding:28px 24px; border-radius:var(--m-radius) var(--m-radius) 0 0; position:relative; overflow:hidden; }
.balance-label { font-size:11px; color:rgba(255,255,255,.5); text-transform:uppercase; letter-spacing:.1em; margin-bottom:8px; }
.balance-amount { font-family:'Playfair Display',serif; font-size:38px; font-weight:700; color:#fff; margin-bottom:18px; }
.wallet-actions { display:flex; gap:10px; }
.btn { display:inline-flex;align-items:center;gap:6px;padding:10px 20px;border-radius:var(--m-radius-sm);font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;transition:all .18s;border:none;font-family:inherit; }
.btn-topup { background:#fff; color:var(--m-text); }
.btn-topup:hover { background:#f5f0ea; }
.quick-topup { background:#fff; padding:24px; border-radius:0 0 var(--m-radius) var(--m-radius); border:1px solid var(--m-border); border-top:none; margin-bottom:18px; }
.quick-topup h3 { font-family:'Playfair Display',serif; font-size:18px; font-weight:700; color:var(--m-text); margin-bottom:18px; }
.topup-options { display:grid; grid-template-columns:repeat(auto-fill,minmax(120px,1fr)); gap:10px; margin-bottom:18px; }
.topup-option { padding:13px 10px; border:1.5px solid var(--m-border); border-radius:var(--m-radius-sm); text-align:center; cursor:pointer; transition:all .18s; background:#fff; }
.topup-option:hover { border-color:var(--m-gold); background:#faf7f2; }
.topup-option.selected { border-color:var(--m-text); background:var(--m-text); color:#fff; }
.topup-amount { font-size:14px; font-weight:700; }
.custom-amount label { display:block; margin-bottom:6px; font-size:13px; font-weight:600; color:var(--m-text-2); }
.custom-amount input { width:100%; padding:10px 14px; border:1.5px solid var(--m-border); border-radius:var(--m-radius-sm); font-size:14px; box-sizing:border-box; }
.custom-amount input:focus { outline:none; border-color:var(--m-gold); box-shadow:0 0 0 3px rgba(184,150,110,.12); }
.payment-section h4 { font-size:13px; font-weight:700; color:var(--m-text-2); margin-bottom:12px; }
.bank-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(210px,1fr)); gap:12px; margin-bottom:18px; }
.bank-card { padding:16px; border:1.5px solid var(--m-border); border-radius:var(--m-radius-sm); cursor:pointer; transition:all .18s; background:#fff; }
.bank-card:hover { border-color:var(--m-gold); background:#faf7f2; }
.bank-card.selected { border-color:var(--m-text); background:var(--m-text); color:#fff; }
.bank-card.disabled { opacity:.38; cursor:not-allowed; }
.bank-name { font-size:14px; font-weight:700; margin-bottom:3px; }
.bank-number { font-family:monospace; font-size:13px; opacity:.75; }
.confirmation-card { background:#fff; padding:28px; border-radius:var(--m-radius); border:1px solid var(--m-border); margin-bottom:18px; }
.amount-display { text-align:center; padding:28px; background:linear-gradient(135deg,#1a1a1a,#2d2d2d); border-radius:var(--m-radius-sm); margin-bottom:24px; }
.amount-label { color:rgba(255,255,255,.55); font-size:11px; text-transform:uppercase; letter-spacing:.1em; margin-bottom:8px; }
.amount-value { color:#fff; font-family:'Playfair Display',serif; font-size:38px; font-weight:700; }
.unique-code { color:#fcd34d; font-size:22px; margin-top:6px; font-weight:700; }
.transfer-details { background:#faf8f5; padding:18px; border-radius:var(--m-radius-sm); margin-bottom:18px; }
.transfer-details h4 { font-size:13px; font-weight:700; color:var(--m-text); margin-bottom:12px; }
.detail-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #f5f0ea; font-size:13px; }
.detail-row:last-child { border-bottom:none; }
.detail-label { color:var(--m-text-3); }
.detail-value { font-weight:600; color:var(--m-text); text-align:right; }
.instructions { background:#fffbeb; padding:16px; border-radius:0 var(--m-radius-sm) var(--m-radius-sm) 0; border-left:3px solid #f59e0b; margin-bottom:18px; }
.instructions h4 { font-size:13px; font-weight:700; color:#92400e; margin-bottom:8px; }
.instructions ol { padding-left:18px; color:#78350f; font-size:13px; }
.instructions li { margin-bottom:5px; }
.upload-section { margin-top:20px; }
.upload-box { border:2px dashed var(--m-border); padding:24px; border-radius:var(--m-radius-sm); text-align:center; cursor:pointer; transition:all .18s; }
.upload-box:hover { border-color:var(--m-gold); background:#faf7f2; }
.upload-box input { display:none; }
.upload-label { font-weight:600; margin-bottom:6px; font-size:13px; color:var(--m-text-2); }
.upload-hint { font-size:12px; color:var(--m-text-3); }
.transactions-card { background:#fff; padding:24px; border-radius:var(--m-radius); border:1px solid var(--m-border); }
.transactions-card h3 { font-family:'Playfair Display',serif; font-size:18px; font-weight:700; color:var(--m-text); margin-bottom:18px; }
.transaction-item { display:flex; justify-content:space-between; align-items:center; padding:14px 0; border-bottom:1px solid #f5f0ea; }
.transaction-item:last-child { border-bottom:none; }
.transaction-info { flex:1; margin-right:16px; }
.transaction-title { font-size:13.5px; font-weight:600; color:var(--m-text); margin-bottom:2px; }
.transaction-date { font-size:11.5px; color:var(--m-text-3); }
.transaction-amount { font-weight:700; font-size:15px; }
.transaction-amount.credit { color:#16a34a; }
.transaction-status { padding:4px 10px; border-radius:20px; font-size:10.5px; font-weight:700; text-transform:uppercase; margin-left:10px; }
.transaction-status.success { background:#d1fae5; color:#065f46; }
.transaction-status.pending { background:#fef9c3; color:#92400e; }
.transaction-status.rejected { background:#fef2f2; color:#991b1b; }
.alert { padding:12px 16px; border-radius:var(--m-radius-sm); margin-bottom:16px; font-size:13.5px; }
.alert-success { background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; }
.alert-error   { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
.alert-info    { background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; }
.empty-state { text-align:center; padding:40px 20px; color:var(--m-text-3); }
.modal { display:none !important; position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,.55); backdrop-filter:blur(4px); overflow-y:auto; padding:40px 16px; }
.modal.open { display:flex !important; align-items:flex-start; justify-content:center; }
.modal-content { background:#fff; border-radius:var(--m-radius); max-width:480px; width:100%; margin:auto; padding:28px; position:relative; box-shadow:0 20px 50px rgba(0,0,0,.22); }
.modal-header { font-family:'Playfair Display',serif; font-size:20px; font-weight:700; margin-bottom:14px; color:var(--m-text); }
.modal-body { margin-bottom:20px; line-height:1.6; font-size:13.5px; color:var(--m-text-2); }
.modal-buttons { display:flex; gap:10px; }
.modal-buttons button { flex:1; padding:11px; border-radius:var(--m-radius-sm); font-weight:700; cursor:pointer; font-size:13px; transition:all .18s; border:none; }
.btn-modal-primary { background:var(--m-text); color:#fff; }
.btn-modal-secondary { background:#f5f0ea; color:var(--m-text); }
@media(max-width:768px){
    .wallet-balance-card { padding:20px 16px; }
    .balance-amount { font-size:30px; }
    .topup-options { grid-template-columns:repeat(3,1fr); }
    .bank-grid { grid-template-columns:1fr; }
}
</style>

<h1>My Wallet</h1>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="wallet-balance-card">
            <div class="balance-label">Available Balance</div>
            <div class="balance-amount"><?php echo formatPrice($user['wallet_balance'] ?? 0); ?></div>
            <div class="wallet-actions">
                <button class="btn btn-topup" onclick="toggleTopup()">Top Up Wallet</button>
            </div>
        </div>

        <?php if ($step === 'list'): ?>
        <!-- STEP 1: Select Amount & Payment Method -->
        <div class="quick-topup" id="topupForm" style="display: none;">
            <h3>Top Up Your Wallet</h3>

            <form action="/member/process-topup.php" method="POST" id="topupFormElement">
            <?= csrfField() ?>
                <div class="topup-options">
                    <div class="topup-option" onclick="selectAmount(50000)">
                        <div class="topup-amount">Rp 50K</div>
                    </div>
                    <div class="topup-option" onclick="selectAmount(100000)">
                        <div class="topup-amount">Rp 100K</div>
                    </div>
                    <div class="topup-option" onclick="selectAmount(250000)">
                        <div class="topup-amount">Rp 250K</div>
                    </div>
                    <div class="topup-option" onclick="selectAmount(500000)">
                        <div class="topup-amount">Rp 500K</div>
                    </div>
                    <div class="topup-option" onclick="selectAmount(1000000)">
                        <div class="topup-amount">Rp 1M</div>
                    </div>
                </div>

                <div class="custom-amount">
                    <label>Or Enter Custom Amount</label>
                    <input type="number" name="amount" id="customAmount" placeholder="Minimum Rp 10,000" min="10000" required>
                </div>

                <div class="payment-section">
                    <h4>Select Payment Method</h4>

                    <!-- Payment Method Selection -->
                    <div class="bank-grid" style="margin-bottom: 24px;">
                        <div class="bank-card" id="midtrans-method" onclick="selectPaymentMethod('midtrans', this)" style="cursor: pointer;">
                            <div class="bank-name">💳 Midtrans Payment</div>
                            <div style="font-size: 12px; opacity: 0.7; margin-top: 8px;">
                                QRIS, GoPay, OVO, ShopeePay, Credit Card, dll
                            </div>
                        </div>
                        <div class="bank-card" id="bank-method" onclick="selectPaymentMethod('bank_transfer', this)" style="cursor: pointer;">
                            <div class="bank-name">🏦 Bank Transfer</div>
                            <div style="font-size: 12px; opacity: 0.7; margin-top: 8px;">
                                Transfer manual ke rekening bank kami
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="payment_method" id="selectedPaymentMethod" required>

                    <!-- Bank Selection (shown only for bank_transfer) -->
                    <div id="bank-selection-section" style="display: none;">
                        <h4>Select Destination Bank</h4>
                        <div class="bank-grid">
                            <?php foreach ($all_banks as $bank): ?>
                            <div class="bank-card <?php echo $bank['is_active'] ? '' : 'disabled'; ?>"
                                 data-bank-id="<?php echo $bank['id']; ?>"
                                 data-active="<?php echo $bank['is_active']; ?>"
                                 onclick="selectBank(this)">
                                <div class="bank-name"><?php echo htmlspecialchars($bank['bank_name']); ?></div>
                                <div class="bank-number"><?php echo htmlspecialchars($bank['account_number']); ?></div>
                                <div style="font-size: 12px; opacity: 0.7; margin-top: 4px;">
                                    a.n. <?php echo htmlspecialchars($bank['account_name']); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="bank_account_id" id="selectedBankId">
                    </div>
                </div>

                <button type="submit" class="btn" id="continueBtn" style="background: var(--charcoal); color: var(--white); width: 100%; opacity: 0.5; cursor: not-allowed;" disabled>
                    Select Payment Method First
                </button>
            </form>
        </div>

        <?php elseif ($step === 'confirm' && $pending_txn): ?>
        <!-- STEP 2: Show Transfer Details & Upload Proof -->
        <div class="confirmation-card">
            <div class="amount-display">
                <div class="amount-label">Transfer Amount</div>
                <div class="amount-value"><?php echo formatPrice($pending_txn['amount_original']); ?></div>
                <div class="unique-code">+ Kode Unik: Rp <?php echo number_format($pending_txn['unique_code'], 0, ',', '.'); ?></div>
                <div class="amount-value" style="font-size: 36px; margin-top: 12px;">
                    = <?php echo formatPrice($pending_txn['amount']); ?>
                </div>
            </div>

            <div class="instructions">
                <h4>⚠️ Instruksi Transfer</h4>
                <ol>
                    <li>Transfer <strong>TEPAT</strong> sejumlah <strong><?php echo formatPrice($pending_txn['amount']); ?></strong></li>
                    <li>Ke rekening bank yang tertera di bawah</li>
                    <li>Kode unik digunakan untuk verifikasi otomatis</li>
                    <li>Upload bukti transfer setelah melakukan pembayaran</li>
                    <li>Saldo akan ditambahkan setelah admin approve</li>
                </ol>
            </div>

            <div class="transfer-details">
                <h4>Detail Transfer</h4>
                <?php if (!empty($pending_txn['bank_name'])): ?>
                <div class="detail-row">
                    <span class="detail-label">Bank</span>
                    <span class="detail-value"><?php echo htmlspecialchars($pending_txn['bank_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Nomor Rekening</span>
                    <span class="detail-value"><?php echo htmlspecialchars($pending_txn['account_number']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Atas Nama</span>
                    <span class="detail-value"><?php echo htmlspecialchars($pending_txn['account_name']); ?></span>
                </div>
                <?php else: ?>
                <div style="padding: 20px; background: #FEF2F2; border-radius: 8px; color: #B91C1C; margin-bottom: 16px;">
                    ⚠️ <strong>Bank information not available.</strong><br>
                    Please contact admin or select a different bank account.
                </div>
                <?php endif; ?>
                <div class="detail-row">
                    <span class="detail-label">Jumlah Transfer</span>
                    <span class="detail-value" style="color: #EF4444; font-size: 18px;">
                        <?php echo formatPrice($pending_txn['amount']); ?>
                    </span>
                </div>
            </div>

            <form action="/member/process-topup.php" method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
                <input type="hidden" name="action" value="upload_proof">
                <input type="hidden" name="txn_id" value="<?php echo $pending_txn['id']; ?>">

                <div class="upload-section">
                    <label class="upload-label">Upload Bukti Transfer (Required)</label>
                    <div class="upload-box" onclick="document.getElementById('proofFile').click()">
                        <input type="file" id="proofFile" name="proof" accept="image/*" required onchange="showFileName(this)">
                        <div class="upload-label">📤 Klik untuk upload gambar</div>
                        <div class="upload-hint" id="fileNameDisplay">Format: JPG, PNG (Max 5MB)</div>
                    </div>
                </div>

                <button type="submit" class="btn" style="background: var(--charcoal); color: var(--white); width: 100%; margin-top: 24px;">
                    Sudah Bayar & Submit
                </button>
            </form>

            <div style="text-align: center; margin-top: 16px;">
                <a href="/member/wallet.php" style="color: var(--grey); text-decoration: underline;">
                    Batal & Kembali
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Transaction History -->
        <div class="transactions-card">
            <h3>Transaction History</h3>
            <?php if (empty($transactions)): ?>
                <div class="empty-state">
                    <p>No transactions yet</p>
                </div>
            <?php else: ?>
                <?php foreach ($transactions as $txn): ?>
                    <div class="transaction-item" style="display: block;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: <?php echo !empty($txn['proof_image']) ? '16px' : '0'; ?>;">
                            <div class="transaction-info">
                                <div class="transaction-title">Wallet Top Up</div>
                                <div class="transaction-date">
                                    <?php echo date('d M Y, H:i', strtotime($txn['created_at'])); ?>
                                    <?php if ($txn['description']): ?>
                                        - <?php echo htmlspecialchars($txn['description']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div class="transaction-amount credit">
                                    + <?php echo formatPrice($txn['amount_original'] ?? $txn['amount']); ?>
                                </div>
                                <span class="transaction-status <?php echo $txn['payment_status']; ?>">
                                    <?php echo strtoupper($txn['payment_status']); ?>
                                </span>
                            </div>
                        </div>

                        <?php if (!empty($txn['proof_image'])): ?>
                        <div style="margin-top: 12px; padding-top: 16px; border-top: 1px solid rgba(0,0,0,0.05);">
                            <div style="font-size: 13px; font-weight: 600; color: #6B7280; margin-bottom: 8px;">📸 Bukti Transfer:</div>
                            <a href="<?php echo htmlspecialchars($txn['proof_image']); ?>" target="_blank" style="display: inline-block; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.3s;">
                                <img src="<?php echo htmlspecialchars($txn['proof_image']); ?>" alt="Bukti Transfer" style="max-width: 200px; max-height: 200px; display: block; object-fit: cover; cursor: pointer;">
                            </a>
                            <div style="font-size: 12px; color: #6B7280; margin-top: 8px;">
                                <a href="<?php echo htmlspecialchars($txn['proof_image']); ?>" target="_blank" style="color: #2563EB; text-decoration: underline;">Lihat gambar full</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

<?php include __DIR__ . '/../includes/member-layout-horizontal-end.php'; ?>

<!-- Modal for Unavailable Banks -->
<div id="bankModal" style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.7);backdrop-filter:blur(8px);overflow-y:auto;padding:60px 16px;">
    <div class="modal-content" style="position:relative;max-width:460px;width:92%;margin:0 auto;background:#fff;border-radius:14px;padding:28px 28px 24px;box-shadow:0 20px 50px rgba(0,0,0,.3);">
        <button onclick="closeModal()" style="position:absolute;top:10px;right:10px;width:32px;height:32px;border-radius:50%;border:none;background:#f0f0f0;font-size:18px;cursor:pointer;padding:0;display:flex;align-items:center;justify-content:center;z-index:100;">✕</button>
        <div class="modal-header">⚠️ Bank Tidak Tersedia</div>
        <div class="modal-body">
            Bank yang Anda pilih saat ini tidak tersedia. Silakan gunakan metode pembayaran lain yang tersedia atau pilih bank yang aktif.
        </div>
        <div class="modal-buttons">
            <button class="btn-modal-primary" onclick="closeModal()">OK, Mengerti</button>
        </div>
    </div>
</div>

<script>
// Load Midtrans Snap if available
<?php if (isset($payment_enabled['midtrans']) && $payment_enabled['midtrans']): ?>
const midtransScriptUrl = '<?php echo MIDTRANS_SNAP_URL; ?>';
const script = document.createElement('script');
script.src = midtransScriptUrl;
script.setAttribute('data-client-key', '<?php echo MIDTRANS_CLIENT_KEY; ?>');
document.head.appendChild(script);
<?php endif; ?>

function toggleTopup() {
    const form = document.getElementById('topupForm');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}

function selectAmount(amount) {
    document.getElementById('customAmount').value = amount;
    document.querySelectorAll('.topup-option').forEach(opt => opt.classList.remove('selected'));
    event.target.closest('.topup-option').classList.add('selected');
}

function selectPaymentMethod(method, element) {
    // Update selection UI
    document.getElementById('midtrans-method').classList.remove('selected');
    document.getElementById('bank-method').classList.remove('selected');
    element.classList.add('selected');

    // Update hidden field
    document.getElementById('selectedPaymentMethod').value = method;

    // Show/hide bank selection
    const bankSection = document.getElementById('bank-selection-section');
    const continueBtn = document.getElementById('continueBtn');

    if (method === 'bank_transfer') {
        bankSection.style.display = 'block';
        continueBtn.textContent = 'Select Bank to Continue';
        continueBtn.disabled = true;
        continueBtn.style.opacity = '0.5';
        continueBtn.style.cursor = 'not-allowed';
    } else if (method === 'midtrans') {
        bankSection.style.display = 'none';
        continueBtn.textContent = 'Continue with Midtrans';
        continueBtn.disabled = false;
        continueBtn.style.opacity = '1';
        continueBtn.style.cursor = 'pointer';
    }
}

function selectBank(element) {
    const isActive = element.getAttribute('data-active') === '1';

    if (!isActive) {
        openBankModal();
        return;
    }

    // Update selection UI within bank section only
    document.querySelectorAll('#bank-selection-section .bank-card').forEach(card => card.classList.remove('selected'));
    element.classList.add('selected');
    document.getElementById('selectedBankId').value = element.getAttribute('data-bank-id');

    // Enable continue button
    const continueBtn = document.getElementById('continueBtn');
    continueBtn.textContent = 'Continue to Payment';
    continueBtn.disabled = false;
    continueBtn.style.opacity = '1';
    continueBtn.style.cursor = 'pointer';
}

function closeModal() {
    var m = document.getElementById('bankModal');
    if (m) { m.style.cssText = 'display:none!important'; }
}

function showFileName(input) {
    if (input.files && input.files[0]) {
        document.getElementById('fileNameDisplay').textContent = '✓ ' + input.files[0].name;
    }
}

// Close modal when clicking outside
// Handle form submission
document.getElementById('topupFormElement')?.addEventListener('submit', async function(e) {
    const paymentMethod = document.getElementById('selectedPaymentMethod').value;
    const amount = document.getElementById('customAmount').value;

    if (!amount || amount < 10000) {
        alert('Minimum topup amount is Rp 10,000');
        e.preventDefault();
        return;
    }

    // For Midtrans, use API and show Snap popup
    if (paymentMethod === 'midtrans') {
        e.preventDefault();

        const continueBtn = document.getElementById('continueBtn');
        continueBtn.disabled = true;
        continueBtn.textContent = 'Processing...';

        try {
            const formData = new FormData();
            formData.append('amount', amount);
            formData.append('payment_method', 'midtrans');

            const response = await fetch('/api/topup/create.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success && data.snap_token) {
                // Show Midtrans Snap popup
                if (typeof snap !== 'undefined') {
                    snap.pay(data.snap_token, {
                        onSuccess: function(result) {
                            window.location.href = '/member/wallet.php?success=1';
                        },
                        onPending: function(result) {
                            window.location.href = '/member/wallet.php?pending=1';
                        },
                        onError: function(result) {
                            alert('Payment failed. Please try again.');
                            continueBtn.disabled = false;
                            continueBtn.textContent = 'Continue with Midtrans';
                        },
                        onClose: function() {
                            continueBtn.disabled = false;
                            continueBtn.textContent = 'Continue with Midtrans';
                        }
                    });
                } else {
                    alert('Midtrans is not available. Please try again later.');
                    continueBtn.disabled = false;
                    continueBtn.textContent = 'Continue with Midtrans';
                }
            } else {
                alert('Error: ' + (data.error || 'Failed to create topup'));
                continueBtn.disabled = false;
                continueBtn.textContent = 'Continue with Midtrans';
            }
        } catch (error) {
            console.error('Topup error:', error);
            alert('An error occurred. Please try again.');
            continueBtn.disabled = false;
            continueBtn.textContent = 'Continue with Midtrans';
        }
    }
    // For bank_transfer, submit normally (will handle by process-topup.php)
    // form will submit normally, no preventDefault
});
</script>

<script>
// ── Modal: Clean implementation ─────────────────────────────
function closeModal() {
    document.getElementById('bankModal').style.display = 'none';
    document.body.style.overflow = '';
}

function openBankModal() {
    document.getElementById('bankModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

// Close on backdrop click
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('bankModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeModal();
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
    });
});
</script>

<!-- ── MOBILE BOTTOM NAV ─────────────────────────────────── -->
<nav class="mobile-bottom-nav">
    <a href="/" id="mnav-home">
        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        Beranda
    </a>
    <a href="/member/orders.php" id="mnav-orders">
        <div class="mb-dot-wrap">
            <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
        </div>
        Pesanan
    </a>
    <a href="/member/wallet.php" id="mnav-wallet">
        <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 3H8a2 2 0 00-2 2v2h12V5a2 2 0 00-2-2z"/></svg>
        Wallet
    </a>
    <a href="/member/dashboard.php" id="mnav-account">
        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Saya
    </a>
</nav>
<script>
(function(){
    var path = window.location.pathname;
    var map = {
        '/': 'mnav-home',
        '/member/orders.php': 'mnav-orders',
        '/member/wallet.php': 'mnav-wallet',
        '/member/dashboard.php': 'mnav-account',
        '/member/profile.php': 'mnav-account',
        '/member/address-book.php': 'mnav-account',
        '/member/referral.php': 'mnav-account',
        '/member/reviews.php': 'mnav-account',
        '/member/password.php': 'mnav-account',
        '/member/vouchers/': 'mnav-account',
    };
    var id = map[path];
    if (!id && path.startsWith('/member/')) id = 'mnav-account';
    if (id) { var el = document.getElementById(id); if (el) el.classList.add('active'); }
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
