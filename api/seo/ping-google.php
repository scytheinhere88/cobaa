<?php
/**
 * API: Ping Google
 * Notify Google about sitemap update
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';

// Check admin authentication (session already started in config.php)
if (!isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $base_url = 'https://dorve.id';
    $sitemap_url = $base_url . '/sitemap.xml';

    // Verify sitemap exists
    $sitemap_path = __DIR__ . '/../../sitemap.xml';
    if (!file_exists($sitemap_path)) {
        throw new Exception('Sitemap not found. Please generate sitemap first.');
    }

    // Ping Google
    $google_ping_url = 'https://www.google.com/ping?sitemap=' . urlencode($sitemap_url);

    // Use cURL to ping Google
    $ch = curl_init($google_ping_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200) {
        $message = 'Google successfully pinged! Your sitemap will be processed soon.';
        $success = true;
    } else {
        $message = "Google ping sent (HTTP {$http_code}). Note: Google may take time to process.";
        $success = true; // Still consider success as ping was sent
    }

    // Optionally ping Bing too
    $bing_ping_url = 'https://www.bing.com/ping?sitemap=' . urlencode($sitemap_url);
    $ch_bing = curl_init($bing_ping_url);
    curl_setopt($ch_bing, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch_bing, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch_bing, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch_bing, CURLOPT_SSL_VERIFYPEER, false);

    $response_bing = curl_exec($ch_bing);
    $http_code_bing = curl_getinfo($ch_bing, CURLINFO_HTTP_CODE);
    curl_close($ch_bing);

    $bing_status = ($http_code_bing === 200) ? 'also pinged successfully' : 'ping sent';

    // Log the action
    $admin_user_id = $_SESSION['user_id'] ?? 0;
    if ($admin_user_id > 0) {
        try {
            $log_stmt = $pdo->prepare("
                INSERT INTO admin_logs (admin_id, action, details, created_at)
                VALUES (?, 'ping_search_engines', ?, NOW())
            ");
            $log_stmt->execute([
                $admin_user_id,
                json_encode([
                    'google_status' => $http_code,
                    'bing_status' => $http_code_bing,
                    'sitemap_url' => $sitemap_url
                ])
            ]);
        } catch (Exception $log_error) {
            // Silently fail if admin_logs table doesn't exist
        }
    }

    echo json_encode([
        'success' => $success,
        'message' => $message . " Bing {$bing_status}.",
        'google_status' => $http_code,
        'bing_status' => $http_code_bing,
        'sitemap_url' => $sitemap_url,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
