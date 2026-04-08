<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../includes/auth-check.php';

$page_title = 'Campaign History - Newsletter';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

try {
    // Get total campaigns
    $totalStmt = $pdo->query("SELECT COUNT(*) FROM newsletter_campaigns");
    $totalRecords = $totalStmt->fetchColumn();
    $totalPages = ceil($totalRecords / $perPage);

    // Get campaigns
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as sender_name
        FROM newsletter_campaigns c
        LEFT JOIN users u ON c.sent_by = u.id
        ORDER BY c.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$perPage, $offset]);
    $campaigns = $stmt->fetchAll();

} catch (PDOException $e) {
    $campaigns = [];
    $totalRecords = 0;
    $totalPages = 0;
    $error = "Newsletter campaigns table not found. <a href='/setup-newsletter-campaigns.php'>Setup now</a>";
}

include __DIR__ . '/../includes/admin-header.php';
?>

<style>
.history-container {
    max-width: 1400px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 16px;
}

.page-header h1 {
    margin: 0;
    font-size: 28px;
    color: #1F2937;
}

.btn {
    padding: 12px 24px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
}

.campaigns-table {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.campaigns-table table {
    width: 100%;
    border-collapse: collapse;
}

.campaigns-table th {
    background: #F9FAFB;
    padding: 16px;
    text-align: left;
    font-size: 13px;
    font-weight: 600;
    color: #6B7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.campaigns-table td {
    padding: 16px;
    border-top: 1px solid #F3F4F6;
    font-size: 14px;
    color: #374151;
}

.campaigns-table tr:hover {
    background: #F9FAFB;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.status-draft { background: #F3F4F6; color: #6B7280; }
.status-sending { background: #FEF3C7; color: #92400E; }
.status-completed { background: #D1FAE5; color: #065F46; }
.status-failed { background: #FEE2E2; color: #991B1B; }

.stats-inline {
    display: flex;
    gap: 16px;
    font-size: 13px;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 4px;
}

.empty-state {
    text-align: center;
    padding: 80px 20px;
    color: #6B7280;
}

.empty-state svg {
    width: 80px;
    height: 80px;
    margin-bottom: 16px;
    opacity: 0.3;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
    padding: 24px;
}

.pagination a,
.pagination span {
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
}

.pagination a {
    background: white;
    color: #667eea;
    border: 1px solid #E5E7EB;
}

.pagination a:hover {
    background: #667eea;
    color: white;
}

.pagination .active {
    background: #667eea;
    color: white;
}

@media (max-width: 768px) {
    .campaigns-table {
        overflow-x: auto;
    }

    .stats-inline {
        flex-direction: column;
        gap: 8px;
    }
}
</style>

<div class="history-container">
    <div class="page-header">
        <div>
            <h1>📊 Campaign History</h1>
            <p style="color: #6B7280; margin: 8px 0 0 0;">View all sent newsletter campaigns</p>
        </div>
        <a href="/admin/newsletter/compose.php" class="btn btn-primary">
            ✍️ New Campaign
        </a>
    </div>

    <?php if (isset($error)): ?>
        <div style="background: #FEE2E2; border: 2px solid #EF4444; color: #991B1B; padding: 16px; border-radius: 8px; margin-bottom: 24px;">
            ⚠️ <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="campaigns-table">
        <?php if (count($campaigns) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Statistics</th>
                        <th>Sent By</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($campaigns as $campaign): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($campaign['subject']) ?></strong>
                            </td>
                            <td>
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
                            </td>
                            <td>
                                <div class="stats-inline">
                                    <div class="stat-item">
                                        <span>📧</span>
                                        <strong><?= number_format($campaign['total_recipients']) ?></strong>
                                        <span style="color: #9CA3AF;">recipients</span>
                                    </div>
                                    <?php if ($campaign['status'] !== 'draft'): ?>
                                        <div class="stat-item">
                                            <span>✅</span>
                                            <strong><?= number_format($campaign['total_sent']) ?></strong>
                                            <span style="color: #9CA3AF;">sent</span>
                                        </div>
                                        <?php if ($campaign['total_failed'] > 0): ?>
                                            <div class="stat-item">
                                                <span>❌</span>
                                                <strong><?= number_format($campaign['total_failed']) ?></strong>
                                                <span style="color: #9CA3AF;">failed</span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?= htmlspecialchars($campaign['sender_name'] ?? 'Unknown') ?>
                            </td>
                            <td>
                                <?php
                                if ($campaign['completed_at']) {
                                    echo date('d M Y, H:i', strtotime($campaign['completed_at']));
                                } elseif ($campaign['sent_at']) {
                                    echo date('d M Y, H:i', strtotime($campaign['sent_at']));
                                } else {
                                    echo date('d M Y, H:i', strtotime($campaign['created_at']));
                                }
                                ?> WIB
                            </td>
                            <td>
                                <a href="/admin/newsletter/view-campaign.php?id=<?= $campaign['id'] ?>"
                                   style="color: #667eea; text-decoration: none; font-weight: 600;">
                                    View Details →
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>">← Previous</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
                <h3 style="margin: 0 0 8px 0;">No Campaigns Yet</h3>
                <p style="margin: 0 0 24px 0;">Start by creating your first newsletter campaign</p>
                <a href="/admin/newsletter/compose.php" class="btn btn-primary">
                    ✍️ Create Campaign
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
