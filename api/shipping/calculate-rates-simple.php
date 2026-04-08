<?php
/**
 * Simplified Shipping Calculator - NO BITESHIP DEPENDENCY
 * Returns local rates only for testing
 */

header('Content-Type: application/json');
ini_set('display_errors', 0);


// Log request
error_log("=== Simple Calculate Rates Called ===");

// Catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("FATAL: " . json_encode($error));
        if (!headers_sent()) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Fatal error: ' . $error['message'],
                'debug' => $error
            ]);
        }
        exit;
    }
});

try {
    // Load config
    require_once __DIR__ . '/../../config.php';

    // Get input
    $input = json_decode(file_get_contents('php://input'), true);
    error_log("Input: " . json_encode($input));

    if (!$input) {
        throw new Exception('Invalid JSON input');
    }

    // Get destination
    $postalCode = $input['postal_code'] ?? null;
    $latitude = floatval($input['latitude'] ?? 0);
    $longitude = floatval($input['longitude'] ?? 0);

    if (!$postalCode && !($latitude && $longitude)) {
        throw new Exception('Postal code or GPS coordinates required');
    }

    // Get items
    $items = $input['items'] ?? [];
    if (empty($items)) {
        throw new Exception('No items provided');
    }

    // Calculate total weight
    $totalWeight = 0;
    $totalValue = 0;
    foreach ($items as $item) {
        $qty = intval($item['qty'] ?? 1);
        $weight = floatval($item['weight'] ?? 500);
        $price = floatval($item['price'] ?? 0);

        $totalWeight += ($weight * $qty);
        $totalValue += ($price * $qty);
    }

    error_log("Total weight: {$totalWeight}g, Total value: Rp{$totalValue}");

    // Store origin (default Binjai)
    $originLat = 3.5952;
    $originLng = 98.5006;

    // Calculate distance if GPS provided
    $distance = 0;
    if ($latitude != 0 && $longitude != 0) {
        $earthRadius = 6371; // km
        $latDiff = deg2rad($latitude - $originLat);
        $lngDiff = deg2rad($longitude - $originLng);
        $a = sin($latDiff / 2) * sin($latDiff / 2) +
             cos(deg2rad($originLat)) * cos(deg2rad($latitude)) *
             sin($lngDiff / 2) * sin($lngDiff / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadius * $c;
    }

    $calcDistance = max($distance, 3); // Minimum 3km
    error_log("Distance: {$distance}km (calc: {$calcDistance}km)");

    // Generate local rates based on distance
    $rates = [];

    // Option 1: GoSend Express (up to 30km)
    if ($calcDistance <= 30) {
        $goSendCost = 20000;
        if ($calcDistance > 8) {
            $goSendCost += ($calcDistance - 8) * 2500;
        }
        $goSendPrice = ceil(($goSendCost * 1.20) / 1000) * 1000;

        $rates[] = [
            'courier_company' => 'gosend',
            'courier_name' => 'GoSend Express',
            'courier_service_name' => 'Instant (1-2 Jam)',
            'rate_id' => 'gosend-instant',
            'price' => $goSendPrice,
            'duration' => '1-2 jam',
            'description' => 'Pengiriman super cepat',
            'available' => true,
            'distance_km' => round($calcDistance, 1)
        ];
    }

    // Option 2: Grab Express (up to 30km)
    if ($calcDistance <= 30) {
        $grabCost = 13000;
        if ($calcDistance > 6) {
            $grabCost += ($calcDistance - 6) * 1500;
        }
        $grabPrice = ceil(($grabCost * 1.20) / 1000) * 1000;

        $rates[] = [
            'courier_company' => 'grab',
            'courier_name' => 'Grab Express',
            'courier_service_name' => 'Same Day (3-6 Jam)',
            'rate_id' => 'grab-sameday',
            'price' => $grabPrice,
            'duration' => '3-6 jam',
            'description' => 'Pengiriman hemat',
            'available' => true,
            'distance_km' => round($calcDistance, 1)
        ];
    }

    // Option 3: JNT Regular (up to 50km)
    if ($calcDistance <= 50) {
        $jntPrice = 8000 + ($calcDistance * 400);
        $jntPrice = ceil($jntPrice / 1000) * 1000;

        $rates[] = [
            'courier_company' => 'jnt',
            'courier_name' => 'J&T Regular',
            'courier_service_name' => 'Regular (1-2 Hari)',
            'rate_id' => 'jnt-regular',
            'price' => $jntPrice,
            'duration' => '1-2 hari',
            'description' => 'Pengiriman ekonomis',
            'available' => true,
            'distance_km' => round($calcDistance, 1)
        ];
    }

    // Check postal code for Sumut region
    if ($postalCode) {
        $prefix = substr($postalCode, 0, 2);
        $isSumut = in_array($prefix, ['20', '21', '22']);

        if ($isSumut && empty($rates)) {
            // Flat rate for same region
            $rates[] = [
                'courier_company' => 'local',
                'courier_name' => 'Pengiriman Lokal',
                'courier_service_name' => 'Regular',
                'rate_id' => 'flat-local',
                'price' => 12000,
                'duration' => '1-2 hari',
                'description' => 'Pengiriman lokal Sumatera Utara',
                'available' => true
            ];
        }
    }

    // Fallback: Always offer at least one option
    if (empty($rates)) {
        $rates[] = [
            'courier_company' => 'regular',
            'courier_name' => 'Pengiriman Regular',
            'courier_service_name' => 'Standard',
            'rate_id' => 'standard',
            'price' => 15000,
            'duration' => '2-3 hari',
            'description' => 'Pengiriman standar',
            'available' => true
        ];
    }

    // Sort by price
    usort($rates, function($a, $b) {
        return $a['price'] - $b['price'];
    });

    // Return response
    echo json_encode([
        'success' => true,
        'rates' => $rates,
        'total_available' => count($rates),
        'message' => count($rates) > 0 ? 'Rates available' : 'No rates found',
        'source' => 'local_calculation',
        'debug' => [
            'distance_km' => round($distance, 2),
            'postal_code' => $postalCode,
            'gps_provided' => ($latitude != 0 && $longitude != 0),
            'total_weight_g' => $totalWeight,
            'total_value' => $totalValue
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("Exception: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'rates' => [],
        'debug' => [
            'file' => basename($e->getFile()),
            'line' => $e->getLine()
        ]
    ], JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    error_log("Fatal: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Fatal error: ' . $e->getMessage(),
        'rates' => []
    ], JSON_PRETTY_PRINT);
}
