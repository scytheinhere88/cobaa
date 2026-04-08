<?php
require_once __DIR__ . '/../../config.php';

if (!isAdmin()) {
    redirect('/admin/login.php');
}

$success = '';
$error = '';

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $requestId = (int)($_POST['request_id'] ?? 0);
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    try {
        $pdo->beginTransaction();

        // Get cancellation request
        $stmt = $pdo->prepare("
            SELECT cr.*, o.*, o.total_amount as order_amount
            FROM cancellation_requests cr
            JOIN orders o ON cr.order_id = o.id
            WHERE cr.id = ?
        ");
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();

        if (!$request) {
            throw new Exception('Request not found');
        }

        if ($request['status'] !== 'pending') {
            throw new Exception('Request sudah diproses sebelumnya');
        }

        if ($action === 'approve') {
            // APPROVE - Process refund
            $refundAmount = $request['order_amount'];
            $userId = $request['user_id'];

            // Get current balance
            $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            $currentBalance = $user['balance'];
            $newBalance = $currentBalance + $refundAmount;

            // Update user balance
            $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE id = ?");
            $stmt->execute([$newBalance, $userId]);

            // Create wallet transaction
            $stmt = $pdo->prepare("
                INSERT INTO wallet_transactions
                (user_id, type, amount, balance_before, balance_after, description, status, payment_status, reference_id, created_at)
                VALUES (?, 'refund', ?, ?, ?, ?, 'approved', 'completed', ?, NOW())
            ");
            $description = "Refund order #{$request['order_number']} - Pembatalan disetujui";
            $stmt->execute([
                $userId,
                $refundAmount,
                $currentBalance,
                $newBalance,
                $description,
                $request['order_id']
            ]);
            $transactionId = $pdo->lastInsertId();

            // Update order status
            $stmt = $pdo->prepare("
                UPDATE orders
                SET payment_status = 'refunded',
                    fulfillment_status = 'cancelled',
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$request['order_id']]);

            // Update cancellation request
            $stmt = $pdo->prepare("
                UPDATE cancellation_requests
                SET status = 'approved',
                    admin_notes = ?,
                    approved_by = ?,
                    refund_amount = ?,
                    refund_transaction_id = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $adminNotes,
                $_SESSION['user_id'],
                $refundAmount,
                $transactionId,
                $requestId
            ]);

            $pdo->commit();
            $success = "✅ Pembatalan disetujui! Refund Rp " . number_format($refundAmount, 0, ',', '.') . " telah dimasukkan ke wallet member.";

        } elseif ($action === 'reject') {
            // REJECT - Just update status
            $stmt = $pdo->prepare("
                UPDATE cancellation_requests
                SET status = 'rejected',
                    admin_notes = ?,
                    approved_by = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $adminNotes,
                $_SESSION['user_id'],
                $requestId
            ]);

            $pdo->commit();
            $success = "✅ Permintaan pembatalan ditolak. Order tetap diproses.";
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Get all cancellation requests
$filter = $_GET['filter'] ?? 'pending';
$whereClause = match($filter) {
    'approved' => "WHERE cr.status = 'approved'",
    'rejected' => "WHERE cr.status = 'rejected'",
    default => "WHERE cr.status = 'pending'"
};

$stmt = $pdo->query("
    SELECT
        cr.*,
        o.order_number,
        o.total_amount,
        o.payment_status,
        o.fulfillment_status,
        u.name as customer_name,
        u.email as customer_email,
        admin.name as admin_name
    FROM cancellation_requests cr
    JOIN orders o ON cr.order_id = o.id
    JOIN users u ON cr.user_id = u.id
    LEFT JOIN users admin ON cr.approved_by = admin.id
    $whereClause
    ORDER BY cr.created_at DESC
");
$requests = $stmt->fetchAll();

// Count stats
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM cancellation_requests GROUP BY status");
$stats = [];
while ($row = $stmt->fetch()) {
    $stats[$row['status']] = $row['count'];
}

$page_title = 'Permintaan Pembatalan Order - Admin';
require_once __DIR__ . '/../includes/admin-header.php';
?>
    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 32px; }
        .stat-card { background: white; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-left: 4px solid #E5E7EB; }
        .stat-card.pending { border-left-color: #F59E0B; }
        .stat-card.approved { border-left-color: #10B981; }
        .stat-card.rejected { border-left-color: #EF4444; }
        .stat-label { font-size: 12px; color: #6B7280; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 8px; }
        .stat-value { font-size: 32px; font-weight: 700; color: #1F2937; }

        .filter-tabs { display: flex; gap: 12px; margin-bottom: 24px; border-bottom: 2px solid #E5E7EB; }
        .filter-tab { padding: 12px 24px; background: none; border: none; cursor: pointer; font-weight: 600; color: #6B7280; transition: all 0.3s; border-bottom: 3px solid transparent; margin-bottom: -2px; }
        .filter-tab.active { color: #1F2937; border-bottom-color: #1F2937; }

        .request-card { background: white; border-radius: 12px; padding: 24px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .request-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid #E5E7EB; }
        .request-info { flex: 1; }
        .order-number { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
        .customer-name { font-size: 14px; color: #6B7280; }
        .request-date { font-size: 12px; color: #9CA3AF; }

        .reason-box { background: #FEF3C7; padding: 16px; border-radius: 8px; margin: 16px 0; border-left: 4px solid #F59E0B; }
        .reason-label { font-weight: 600; color: #92400E; margin-bottom: 8px; }
        .reason-text { color: #78350F; }

        .order-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin: 16px 0; }
        .detail-item { }
        .detail-label { font-size: 12px; color: #6B7280; margin-bottom: 4px; }
        .detail-value { font-weight: 600; }

        .action-form { display: flex; gap: 12px; align-items: start; margin-top: 16px; padding-top: 16px; border-top: 1px solid #E5E7EB; }
        .action-form textarea { flex: 1; padding: 12px; border: 1px solid #D1D5DB; border-radius: 8px; min-height: 80px; resize: vertical; }
        .action-buttons { display: flex; flex-direction: column; gap: 8px; }

        .btn-approve { background: #10B981; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-approve:hover { background: #059669; }
        .btn-reject { background: #EF4444; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-reject:hover { background: #DC2626; }

        .status-badge.refunded { background: #DBEAFE; color: #1E40AF; }
        .status-badge.cancelled { background: #FEE2E2; color: #991B1B; }

        .approved-info { background: #D4EDDA; padding: 16px; border-radius: 8px; margin-top: 16px; border-left: 4px solid #10B981; }
        .rejected-info { background: #F8D7DA; padding: 16px; border-radius: 8px; margin-top: 16px; border-left: 4px solid #EF4444; }
        .info-label { font-weight: 600; margin-bottom: 4px; }
        .info-text { font-size: 14px; }
    </style>

<div class="header">
    <div>
        <h1>📋 Permintaan Pembatalan Order</h1>
        <p style="color: #6B7280; font-size: 14px; margin-top: 4px;">Review dan approve/reject request pembatalan dari member</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card pending">
        <div class="stat-label">⏳ Pending</div>
        <div class="stat-value"><?php echo $stats['pending'] ?? 0; ?></div>
    </div>
    <div class="stat-card approved">
        <div class="stat-label">✅ Approved</div>
        <div class="stat-value"><?php echo $stats['approved'] ?? 0; ?></div>
    </div>
    <div class="stat-card rejected">
        <div class="stat-label">❌ Rejected</div>
        <div class="stat-value"><?php echo $stats['rejected'] ?? 0; ?></div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="filter-tabs">
    <a href="?filter=pending" class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">
        ⏳ Pending (<?php echo $stats['pending'] ?? 0; ?>)
    </a>
    <a href="?filter=approved" class="filter-tab <?php echo $filter === 'approved' ? 'active' : ''; ?>">
        ✅ Approved (<?php echo $stats['approved'] ?? 0; ?>)
    </a>
    <a href="?filter=rejected" class="filter-tab <?php echo $filter === 'rejected' ? 'active' : ''; ?>">
        ❌ Rejected (<?php echo $stats['rejected'] ?? 0; ?>)
    </a>
</div>

<!-- Requests List -->
<?php if (empty($requests)): ?>
    <div class="content-card" style="text-align: center; padding: 60px 20px;">
        <div style="font-size: 48px; margin-bottom: 16px;">📭</div>
        <h3 style="margin-bottom: 8px;">Tidak Ada Permintaan</h3>
        <p style="color: #6B7280;">Belum ada permintaan pembatalan untuk status ini.</p>
    </div>
<?php else: ?>
    <?php foreach ($requests as $req): ?>
    <div class="request-card">
        <div class="request-header">
            <div class="request-info">
                <div class="order-number">Order #<?php echo htmlspecialchars($req['order_number']); ?></div>
                <div class="customer-name">👤 <?php echo htmlspecialchars($req['customer_name']); ?> (<?php echo htmlspecialchars($req['customer_email']); ?>)</div>
                <div class="request-date">📅 <?php echo date('d M Y, H:i', strtotime($req['created_at'])); ?> WIB</div>
            </div>
            <div>
                <span class="status-badge status-<?php echo $req['status']; ?>">
                    <?php
                    $statusLabels = ['pending' => '⏳ Pending', 'approved' => '✅ Approved', 'rejected' => '❌ Rejected'];
                    echo $statusLabels[$req['status']];
                    ?>
                </span>
            </div>
        </div>

        <div class="order-details">
            <div class="detail-item">
                <div class="detail-label">Total Order</div>
                <div class="detail-value">Rp <?php echo number_format($req['total_amount'], 0, ',', '.'); ?></div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Payment Status</div>
                <div class="detail-value">
                    <span class="status-badge status-<?php echo $req['payment_status']; ?>">
                        <?php echo ucfirst($req['payment_status']); ?>
                    </span>
                </div>
            </div>
            <div class="detail-item">
                <div class="detail-label">Fulfillment Status</div>
                <div class="detail-value">
                    <span class="status-badge status-<?php echo $req['fulfillment_status']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $req['fulfillment_status'])); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="reason-box">
            <div class="reason-label">💬 Alasan Pembatalan dari Member:</div>
            <div class="reason-text">"<?php echo nl2br(htmlspecialchars($req['reason'])); ?>"</div>
        </div>

        <?php if ($req['status'] === 'pending'): ?>
        <!-- Action Form for Pending Requests -->
        <form method="POST" class="action-form" onsubmit="return confirm('Apakah Anda yakin dengan keputusan ini?');">
            <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
            <textarea name="admin_notes" placeholder="Catatan admin (opsional)..."></textarea>
            <div class="action-buttons">
                <button type="submit" name="action" value="approve" class="btn-approve">
                    ✅ Approve<br><small style="font-weight: 400;">Refund Rp <?php echo number_format($req['total_amount'], 0, ',', '.'); ?></small>
                </button>
                <button type="submit" name="action" value="reject" class="btn-reject">
                    ❌ Reject<br><small style="font-weight: 400;">Order jalan</small>
                </button>
            </div>
        </form>
        <?php else: ?>
        <!-- Show Admin Decision -->
        <?php if ($req['status'] === 'approved'): ?>
        <div class="approved-info">
            <div class="info-label">✅ Disetujui oleh: <?php echo htmlspecialchars($req['admin_name']); ?></div>
            <div class="info-text">Refund: Rp <?php echo number_format($req['refund_amount'], 0, ',', '.'); ?> telah masuk ke wallet member</div>
            <?php if ($req['admin_notes']): ?>
            <div class="info-text" style="margin-top: 8px;">Catatan: <?php echo htmlspecialchars($req['admin_notes']); ?></div>
            <?php endif; ?>
            <div class="info-text" style="margin-top: 8px; font-size: 12px; opacity: 0.8;">
                Diproses: <?php echo date('d M Y, H:i', strtotime($req['updated_at'])); ?> WIB
            </div>
        </div>
        <?php else: ?>
        <div class="rejected-info">
            <div class="info-label">❌ Ditolak oleh: <?php echo htmlspecialchars($req['admin_name']); ?></div>
            <div class="info-text">Order tetap diproses</div>
            <?php if ($req['admin_notes']): ?>
            <div class="info-text" style="margin-top: 8px;">Catatan: <?php echo htmlspecialchars($req['admin_notes']); ?></div>
            <?php endif; ?>
            <div class="info-text" style="margin-top: 8px; font-size: 12px; opacity: 0.8;">
                Diproses: <?php echo date('d M Y, H:i', strtotime($req['updated_at'])); ?> WIB
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
