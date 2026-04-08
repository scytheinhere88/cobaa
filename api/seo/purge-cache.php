<?php
/**
 * API: Purge Server Cache
 * Clear various server cache layers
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
    $input = json_decode(file_get_contents('php://input'), true);
    $type = $input['type'] ?? 'all';

    $details = [];
    $success_count = 0;
    $total_count = 0;

    // OPcache (PHP compiled code cache)
    if ($type === 'all' || $type === 'opcache') {
        $total_count++;
        if (function_exists('opcache_reset')) {
            if (opcache_reset()) {
                $details[] = '✅ OPcache cleared successfully';
                $success_count++;
            } else {
                $details[] = '⚠️ OPcache reset attempted but may have failed';
            }
        } else {
            $details[] = 'ℹ️ OPcache not available on this server';
        }
    }

    // APCu Cache (if available)
    if ($type === 'all') {
        $total_count++;
        if (function_exists('apcu_clear_cache')) {
            if (apcu_clear_cache()) {
                $details[] = '✅ APCu cache cleared successfully';
                $success_count++;
            } else {
                $details[] = '⚠️ APCu cache clear attempted';
            }
        } else {
            $details[] = 'ℹ️ APCu not available on this server';
        }
    }

    // Clear browser cache headers (set new timestamp)
    if ($type === 'all') {
        $total_count++;
        $cache_buster = time();

        // You can store this in a config file or database
        $config_file = __DIR__ . '/../../.cache_version';
        if (file_put_contents($config_file, $cache_buster)) {
            $details[] = '✅ Browser cache version updated (v' . $cache_buster . ')';
            $success_count++;
        } else {
            $details[] = '⚠️ Could not update cache version';
        }
    }

    // Clear session cache (optional)
    if ($type === 'all') {
        $total_count++;
        // Don't destroy current admin session, just clear other caches
        $details[] = 'ℹ️ Session cache maintained (admin session preserved)';
    }

    // Realpath cache
    if ($type === 'all') {
        $total_count++;
        clearstatcache(true);
        $details[] = '✅ Realpath cache cleared';
        $success_count++;
    }

    // Touch .htaccess to trigger Apache reload (if mod_rewrite)
    if ($type === 'all') {
        $total_count++;
        $htaccess = __DIR__ . '/../../.htaccess';
        if (file_exists($htaccess)) {
            touch($htaccess);
            $details[] = '✅ Apache configuration cache refreshed';
            $success_count++;
        } else {
            $details[] = 'ℹ️ .htaccess not found (Nginx server?)';
        }
    }

    // Log the action
    $admin_user_id = $_SESSION['user_id'] ?? 0;
    if ($admin_user_id > 0) {
        try {
            $log_stmt = $pdo->prepare("
                INSERT INTO admin_logs (admin_id, action, details, created_at)
                VALUES (?, 'purge_cache', ?, NOW())
            ");
            $log_stmt->execute([
                $admin_user_id,
                json_encode([
                    'type' => $type,
                    'success_count' => $success_count,
                    'total_count' => $total_count,
                    'details' => $details
                ])
            ]);
        } catch (Exception $log_error) {
            // Silently fail if admin_logs table doesn't exist
        }
    }

    echo json_encode([
        'success' => true,
        'message' => "Cache purged successfully ({$success_count}/{$total_count} operations)",
        'type' => $type,
        'details' => $details,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
