<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/email-helper.php';

header('Content-Type: application/json');

// Check admin authentication
if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $subject = $input['subject'] ?? '';
    $content = $input['content'] ?? '';
    $preheader = $input['preheader'] ?? '';

    if (empty($subject) || empty($content)) {
        throw new Exception('Subject and content are required');
    }

    // Get all active subscribers
    $stmt = $pdo->query("SELECT email FROM newsletter_subscribers WHERE status = 'active'");
    $subscribers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $totalRecipients = count($subscribers);

    if ($totalRecipients === 0) {
        throw new Exception('No active subscribers found');
    }

    // Create campaign
    $stmt = $pdo->prepare("
        INSERT INTO newsletter_campaigns
        (subject, content, total_recipients, sent_by, status)
        VALUES (?, ?, ?, ?, 'sending')
    ");
    $stmt->execute([$subject, $content, $totalRecipients, $_SESSION['user_id']]);
    $campaignId = $pdo->lastInsertId();

    // Create campaign logs for each subscriber
    $stmt = $pdo->prepare("
        INSERT INTO newsletter_campaign_logs
        (campaign_id, email, status)
        VALUES (?, ?, 'pending')
    ");

    foreach ($subscribers as $email) {
        $stmt->execute([$campaignId, $email]);
    }

    // Start sending in background (spawn async process)
    $scriptPath = __DIR__ . '/send-batch.php';
    $command = sprintf(
        'php %s %d > /dev/null 2>&1 &',
        escapeshellarg($scriptPath),
        $campaignId
    );
    exec($command);

    echo json_encode([
        'success' => true,
        'campaign_id' => $campaignId,
        'total_recipients' => $totalRecipients,
        'message' => 'Campaign created and sending started'
    ]);

} catch (Exception $e) {
    // Log error for debugging
    error_log("Newsletter Campaign Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error_type' => get_class($e),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
