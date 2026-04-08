<?php
require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

// Check admin authentication
if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $campaignId = $_GET['campaign_id'] ?? null;

    if (!$campaignId) {
        throw new Exception('Campaign ID required');
    }

    // Get campaign details
    $stmt = $pdo->prepare("SELECT * FROM newsletter_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();

    if (!$campaign) {
        throw new Exception('Campaign not found');
    }

    // Get detailed counts
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
        FROM newsletter_campaign_logs
        WHERE campaign_id = ?
    ");
    $stmt->execute([$campaignId]);
    $stats = $stmt->fetch();

    echo json_encode([
        'success' => true,
        'status' => $campaign['status'],
        'total' => (int)$stats['total'],
        'sent' => (int)$stats['sent'],
        'failed' => (int)$stats['failed'],
        'pending' => (int)$stats['pending'],
        'progress' => $stats['total'] > 0 ? round(($stats['sent'] / $stats['total']) * 100, 1) : 0,
        'created_at' => $campaign['created_at'],
        'sent_at' => $campaign['sent_at'],
        'completed_at' => $campaign['completed_at']
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
