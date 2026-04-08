<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../includes/auth-check.php';

$campaignId = $_GET['id'] ?? null;

if (!$campaignId) {
    redirect('/admin/newsletter/history.php');
}

try {
    // Get campaign details
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as sender_name, u.email as sender_email
        FROM newsletter_campaigns c
        LEFT JOIN users u ON c.sent_by = u.id
        WHERE c.id = ?
    ");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();

    if (!$campaign) {
        redirect('/admin/newsletter/history.php');
    }

    // Get logs statistics
    $stmt = $pdo->prepare("
        SELECT
            status,
            COUNT(*) as count
        FROM newsletter_campaign_logs
        WHERE campaign_id = ?
        GROUP BY status
    ");
    $stmt->execute([$campaignId]);
    $statusCounts = [];
    while ($row = $stmt->fetch()) {
        $statusCounts[$row['status']] = $row['count'];
    }

    // Get failed emails (if any)
    $stmt = $pdo->prepare("
        SELECT email, error_message, sent_at
        FROM newsletter_campaign_logs
        WHERE campaign_id = ? AND status = 'failed'
        ORDER BY id DESC
        LIMIT 50
    ");
    $stmt->execute([$campaignId]);
    $failedEmails = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = $e->getMessage();
}

$page_title = 'Campaign Details - ' . ($campaign['subject'] ?? 'Newsletter');
include __DIR__ . '/../includes/admin-header.php';
?>



<div class="campaign-detail">
    <div class="detail-header">
        <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 16px;">
            <div style="flex: 1;">
                <h1><?= htmlspecialchars($campaign['subject']) ?></h1>
                <p style="color: #6B7280; margin: 8px 0;">
                    Sent by <?= htmlspecialchars($campaign['sender_name']) ?> on
                    <?= $campaign['sent_at'] ? date('d M Y, H:i', strtotime($campaign['sent_at'])) . ' WIB' : 'Not sent yet' ?>
                </p>
                <span class="status-badge status-<?= $campaign['status'] ?>">
                    <?php
                    $statusEmoji = [
                        'draft' => '📝',
                        'sending' => '⏳',
                        'completed' => '✅',
                        'failed' => '❌'
                    ];
                    echo $statusEmoji[$campaign['status']] . ' ' . ucfirst($campaign['status']);
                    ?>
                </span>
            </div>
            <a href="/admin/newsletter/history.php" class="btn btn-secondary">
                ← Back to History
            </a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">Total Recipients</div>
            <div class="value"><?= number_format($campaign['total_recipients']) ?></div>
        </div>
        <div class="stat-card">
            <div class="label">✅ Successfully Sent</div>
            <div class="value" style="color: #10B981;"><?= number_format($campaign['total_sent']) ?></div>
        </div>
        <div class="stat-card">
            <div class="label">❌ Failed</div>
            <div class="value" style="color: #EF4444;"><?= number_format($campaign['total_failed']) ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Success Rate</div>
            <div class="value" style="color: #667eea;">
                <?php
                $successRate = $campaign['total_recipients'] > 0
                    ? round(($campaign['total_sent'] / $campaign['total_recipients']) * 100, 1)
                    : 0;
                echo $successRate . '%';
                ?>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>📧 Email Content</h2>
        <div class="email-preview">
            <?= $campaign['content'] ?>
        </div>
    </div>

    <?php if (!empty($failedEmails)): ?>
        <div class="card">
            <h2>❌ Failed Deliveries (<?= count($failedEmails) ?>)</h2>
            <ul class="failed-list">
                <?php foreach ($failedEmails as $failed): ?>
                    <li class="failed-item">
                        <div>
                            <div class="failed-email"><?= htmlspecialchars($failed['email']) ?></div>
                            <div class="failed-error"><?= htmlspecialchars($failed['error_message'] ?? 'Unknown error') ?></div>
                        </div>
                        <div style="font-size: 13px; color: #9CA3AF; white-space: nowrap;">
                            <?= date('d M Y, H:i', strtotime($failed['sent_at'])) ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div style="text-align: center; margin: 40px 0;">
        <a href="/admin/newsletter/compose.php" class="btn btn-primary">
            ✍️ Create New Campaign
        </a>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
