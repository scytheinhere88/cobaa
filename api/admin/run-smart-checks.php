<?php
/**
 * AUTO-RUN SMART INTEGRITY CHECKS
 * Can be called via cron job or manually
 * URL: /api/admin/run-smart-checks.php?key=YOUR_SECRET_KEY
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/smart-integrity.php';

// Simple authentication via secret key
$secretKey = 'dorve_smart_check_2025'; // Change this!
$providedKey = $_GET['key'] ?? '';

if ($providedKey !== $secretKey && !isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $engine = new SmartIntegrityEngine($pdo);

    // Run all checks
    $engine->runAllChecks();

    // Get results
    $pending = $pdo->query("SELECT COUNT(*) as count FROM smart_order_checks WHERE status = 'pending'")->fetch();

    echo json_encode([
        'success' => true,
        'message' => 'Smart checks completed',
        'pending_issues' => $pending['count'],
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
