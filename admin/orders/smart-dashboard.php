<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/smart-integrity.php';

if (!isAdmin()) {
    redirect('/admin/login.php');
}

// Check if tables exist
$tablesExist = false;
try {
    $pdo->query("SELECT 1 FROM smart_order_checks LIMIT 1");
    $tablesExist = true;
} catch (Exception $e) {
    $tablesExist = false;
}

// If tables don't exist, redirect to installer
if (!$tablesExist) {
    header('Location: /admin/install-smart-system.php');
    exit;
}

$engine = new SmartIntegrityEngine($pdo);
$success = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'run_checks') {
        // Run all integrity checks
        try {
            $engine->runAllChecks();
            $success = "✅ Smart checks completed! Issues detected and suggestions ready.";
        } catch (Exception $e) {
            $error = "❌ Error running checks: " . $e->getMessage();
        }
    }

    if ($action === 'execute_auto') {
        $checkId = (int)($_POST['check_id'] ?? 0);
        try {
            if ($engine->executeAutoAction($checkId)) {
                $success = "✅ Auto-action executed successfully!";
            } else {
                $error = "❌ Failed to execute auto-action";
            }
        } catch (Exception $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    }

    if ($action === 'mark_resolved') {
        $checkId = (int)($_POST['check_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("UPDATE smart_order_checks SET status = 'resolved', reviewed_by = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $checkId]);
            $success = "✅ Marked as resolved!";
        } catch (Exception $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    }

    if ($action === 'ignore') {
        $checkId = (int)($_POST['check_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("UPDATE smart_order_checks SET status = 'ignored', reviewed_by = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $checkId]);
            $success = "✅ Issue ignored!";
        } catch (Exception $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    }

    if ($action === 'flexible_refund') {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        $refundAmount = (float)($_POST['refund_amount'] ?? 0);
        $refundType = $_POST['refund_type'] ?? 'full';
        $reason = $_POST['reason'] ?? '';

        try {
            $result = processFlexibleRefund($pdo, $orderId, $userId, $refundAmount, $refundType, $reason, $_SESSION['user_id']);

            if ($result['success']) {
                $success = "✅ Refund processed! Amount: Rp " . number_format($refundAmount, 0, ',', '.') . " → Wallet";
            } else {
                $error = "❌ Refund failed: " . $result['error'];
            }
        } catch (Exception $e) {
            $error = "❌ Error: " . $e->getMessage();
        }
    }
}

// Get pending checks
try {
    $pendingChecks = $engine->getPendingChecks();
} catch (Exception $e) {
    $pendingChecks = [];
    $error = "❌ Error loading checks: " . $e->getMessage();
}

// Get statistics
try {
    $stats = $pdo->query("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical,
            SUM(CASE WHEN severity = 'high' THEN 1 ELSE 0 END) as high,
            SUM(CASE WHEN severity = 'medium' THEN 1 ELSE 0 END) as medium,
            SUM(CASE WHEN severity = 'low' THEN 1 ELSE 0 END) as low
        FROM smart_order_checks
        WHERE status = 'pending'
    ")->fetch();
} catch (Exception $e) {
    $stats = [
        'total' => 0,
        'critical' => 0,
        'high' => 0,
        'medium' => 0,
        'low' => 0
    ];
}

$page_title = 'Intelligence Check — Admin Dorve';
include __DIR__ . '/../../includes/admin-header.php';
?>
<style>
        .smart-header { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: white; padding: 40px; border-radius: 16px; margin-bottom: 32px; }
        .smart-header h1 { font-size: 32px; margin-bottom: 8px; display: flex; align-items: center; gap: 16px; }
        .smart-header p { opacity: 0.9; font-size: 16px; }

        .action-bar { display: flex; gap: 12px; margin-bottom: 32px; flex-wrap: wrap; }
        .btn-run-checks { background: #10B981; color: white; padding: 14px 28px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; }
        .btn-run-checks:hover { background: #059669; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .stat-card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-left: 4px solid #E5E7EB; transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .stat-card.critical { border-left-color: #EF4444; }
        .stat-card.high { border-left-color: #F59E0B; }
        .stat-card.medium { border-left-color: #b8966e; }
        .stat-card.low { border-left-color: #10B981; }
        .stat-label { font-size: 12px; color: #6B7280; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 8px; }
        .stat-value { font-size: 32px; font-weight: 700; color: #1F2937; }

        .check-card { background: white; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-left: 4px solid #E5E7EB; }
        .check-card.critical { border-left-color: #EF4444; background: #FEF2F2; }
        .check-card.high { border-left-color: #F59E0B; background: #FFFBEB; }
        .check-card.medium { border-left-color: #b8966e; background: #faf8f4; }
        .check-card.low { border-left-color: #10B981; background: #F0FDF4; }

        .check-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 16px; }
        .check-info { flex: 1; }
        .order-link { font-size: 18px; font-weight: 700; color: #1F2937; text-decoration: none; }
        .order-link:hover { color: #667EEA; }
        .customer-name { font-size: 14px; color: #6B7280; margin-top: 4px; }
        .severity-badge { padding: 6px 16px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; }
        .severity-badge.critical { background: #EF4444; color: white; }
        .severity-badge.high { background: #F59E0B; color: white; }
        .severity-badge.medium { background: #b8966e; color: white; }
        .severity-badge.low { background: #10B981; color: white; }

        .issue-box { background: white; padding: 16px; border-radius: 8px; margin-bottom: 16px; }
        .issue-label { font-size: 12px; color: #6B7280; text-transform: uppercase; font-weight: 600; margin-bottom: 8px; }
        .issue-text { font-size: 14px; color: #1F2937; font-weight: 600; }

        .suggestion-box { background: #E0E7FF; padding: 16px; border-radius: 8px; margin-bottom: 16px; border-left: 4px solid #667EEA; }
        .suggestion-label { font-size: 12px; color: #3730A3; text-transform: uppercase; font-weight: 600; margin-bottom: 8px; }
        .suggestion-text { font-size: 14px; color: #4338CA; }

        .action-buttons { display: flex; gap: 12px; flex-wrap: wrap; }
        .btn-auto { background: #10B981; color: white; padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-auto:hover { background: #059669; }
        .btn-resolve { background: #b8966e; color: white; padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-resolve:hover { background: #9a7a58; }
        .btn-ignore { background: #6B7280; color: white; padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-ignore:hover { background: #4B5563; }
        .btn-refund { background: #F59E0B; color: white; padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-refund:hover { background: #D97706; }

        .empty-state { text-align: center; padding: 80px 20px; }
        .empty-state-icon { font-size: 64px; margin-bottom: 16px; }
        .empty-state-title { font-size: 24px; font-weight: 700; margin-bottom: 8px; color: #1F2937; }
        .empty-state-text { font-size: 16px; color: #6B7280; }

        .refund-modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 9999; align-items: center; justify-content: center; }
        .refund-modal.active { display: flex; }
        .refund-content { background: white; border-radius: 16px; padding: 32px; max-width: 500px; width: 90%; }
        .refund-title { font-size: 24px; font-weight: 700; margin-bottom: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #E5E7EB; border-radius: 8px; font-size: 14px; }
        .form-actions { display: flex; gap: 12px; }
        .btn-submit { background: #10B981; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; flex: 1; }
        .btn-cancel { background: #6B7280; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
    </style>
<style>
.smart-header { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%) !important; }
</style>

            <div class="smart-header">
                <h1><span>🧠</span> Intelligence Check</h1>
                <p>AI-powered order management with auto-detection & smart suggestions</p>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Action Bar -->
            <div class="action-bar">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="run_checks">
                    <button type="submit" class="btn-run-checks">
                        <span>🔍</span> Run Smart Checks
                    </button>
                </form>
                <a href="/admin/orders/index.php" class="btn btn-secondary">← Back to Orders</a>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Issues</div>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                </div>
                <div class="stat-card critical">
                    <div class="stat-label">🔴 Critical</div>
                    <div class="stat-value"><?php echo $stats['critical']; ?></div>
                </div>
                <div class="stat-card high">
                    <div class="stat-label">🟠 High</div>
                    <div class="stat-value"><?php echo $stats['high']; ?></div>
                </div>
                <div class="stat-card medium">
                    <div class="stat-label">🔵 Medium</div>
                    <div class="stat-value"><?php echo $stats['medium']; ?></div>
                </div>
                <div class="stat-card low">
                    <div class="stat-label">🟢 Low</div>
                    <div class="stat-value"><?php echo $stats['low']; ?></div>
                </div>
            </div>

            <!-- Issues List -->
            <?php if (empty($pendingChecks)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">✨</div>
                    <div class="empty-state-title">All Clear!</div>
                    <div class="empty-state-text">No issues detected. Your orders are running smoothly.</div>
                </div>
            <?php else: ?>
                <?php foreach ($pendingChecks as $check): ?>
                <div class="check-card <?php echo $check['severity']; ?>">
                    <div class="check-header">
                        <div class="check-info">
                            <a href="/admin/orders/detail.php?id=<?php echo $check['order_id']; ?>" class="order-link" target="_blank">
                                Order #<?php echo htmlspecialchars($check['order_number']); ?>
                            </a>
                            <div class="customer-name">
                                👤 <?php echo htmlspecialchars($check['customer_name']); ?> |
                                💰 Rp <?php echo number_format($check['total_amount'], 0, ',', '.'); ?>
                            </div>
                        </div>
                        <span class="severity-badge <?php echo $check['severity']; ?>">
                            <?php echo strtoupper($check['severity']); ?>
                        </span>
                    </div>

                    <div class="issue-box">
                        <div class="issue-label">⚠️ Issue Detected:</div>
                        <div class="issue-text"><?php echo htmlspecialchars($check['issue']); ?></div>
                    </div>

                    <div class="suggestion-box">
                        <div class="suggestion-label">💡 Smart Suggestion:</div>
                        <div class="suggestion-text"><?php echo htmlspecialchars($check['suggestion']); ?></div>
                    </div>

                    <div class="action-buttons">
                        <?php if ($check['auto_action']): ?>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Execute auto-action?');">
                            <input type="hidden" name="action" value="execute_auto">
                            <input type="hidden" name="check_id" value="<?php echo $check['id']; ?>">
                            <button type="submit" class="btn-auto">⚡ Auto-Execute</button>
                        </form>
                        <?php endif; ?>

                        <button class="btn-refund" onclick="openRefundModal(<?php echo $check['order_id']; ?>, <?php echo htmlspecialchars(json_encode($check)); ?>)">
                            💰 Process Refund
                        </button>

                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="mark_resolved">
                            <input type="hidden" name="check_id" value="<?php echo $check['id']; ?>">
                            <button type="submit" class="btn-resolve">✅ Mark Resolved</button>
                        </form>

                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="ignore">
                            <input type="hidden" name="check_id" value="<?php echo $check['id']; ?>">
                            <button type="submit" class="btn-ignore">👁️ Ignore</button>
                        </form>

                        <a href="/admin/orders/detail.php?id=<?php echo $check['order_id']; ?>" target="_blank" class="btn btn-secondary">
                            🔗 View Order
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>

    <!-- Refund Modal -->
    <div id="refundModal" class="refund-modal">
        <div class="refund-content">
            <h2 class="refund-title">💰 Process Flexible Refund</h2>
            <form method="POST" id="refundForm">
                <input type="hidden" name="action" value="flexible_refund">
                <input type="hidden" name="order_id" id="refund_order_id">
                <input type="hidden" name="user_id" id="refund_user_id">

                <div class="form-group">
                    <label>Refund Type:</label>
                    <select name="refund_type" id="refund_type" onchange="updateRefundAmount()">
                        <option value="full">Full Refund (100%)</option>
                        <option value="partial">Partial Refund (Custom)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Refund Amount (Rp):</label>
                    <input type="number" name="refund_amount" id="refund_amount" required min="1" step="1">
                    <small id="max_amount_hint" style="color: #6B7280; display: block; margin-top: 4px;"></small>
                </div>

                <div class="form-group">
                    <label>Reason:</label>
                    <textarea name="reason" rows="3" placeholder="Alasan refund..." required></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">✅ Process Refund</button>
                    <button type="button" class="btn-cancel" onclick="closeRefundModal()">❌ Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    let currentOrderTotal = 0;

    function openRefundModal(orderId, checkData) {
        // Parse order data from orders table
        fetch('/admin/orders/detail.php?id=' + orderId)
            .then(() => {
                document.getElementById('refund_order_id').value = orderId;
                document.getElementById('refund_user_id').value = checkData.user_id || 0;
                currentOrderTotal = checkData.total_amount || 0;
                document.getElementById('refund_amount').value = currentOrderTotal;
                document.getElementById('max_amount_hint').textContent = 'Max: Rp ' + formatNumber(currentOrderTotal);
                document.getElementById('refundModal').classList.add('active');
            });
    }

    function closeRefundModal() {
        document.getElementById('refundModal').classList.remove('active');
        document.getElementById('refundForm').reset();
    }

    function updateRefundAmount() {
        const type = document.getElementById('refund_type').value;
        const amountInput = document.getElementById('refund_amount');

        if (type === 'full') {
            amountInput.value = currentOrderTotal;
            amountInput.readOnly = true;
        } else {
            amountInput.readOnly = false;
            amountInput.value = '';
        }
    }

    function formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }

    // Close modal when clicking outside
    document.getElementById('refundModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeRefundModal();
        }
    });
    </script>


<?php include __DIR__ . '/../../includes/admin-footer.php'; ?>
