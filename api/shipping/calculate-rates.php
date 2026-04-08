<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/biteshipclient.php';

// CRITICAL: Set proper headers and error handling
header('Content-Type: application/json');
ini_set('display_errors', 0); // Don't display errors in JSON response


// Enable error logging
error_log("=== Calculate Rates API Called at " . date('Y-m-d H:i:s') . " ===");

// Catch ANY error and return proper JSON
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        error_log("FATAL ERROR in calculate-rates.php: " . json_encode($error));
        if (!headers_sent()) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Internal server error: ' . $error['message'],
                'debug' => [
                    'file' => $error['file'],
                    'line' => $error['line']
                ]
            ]);
        }
        exit;
    }
});

try {
    $input = json_decode(file_get_contents('php://input'), true);
    error_log("Calculate Rates Input: " . json_encode($input));

    // Get destination from input
    $destination = [
        'postal_code' => $input['postal_code'] ?? null,
        'area_id' => $input['area_id'] ?? null,
        'latitude' => $input['latitude'] ?? null,
        'longitude' => $input['longitude'] ?? null
    ];

    // Remove null values
    $destination = array_filter($destination, function($v) { return $v !== null; });

    if (empty($destination)) {
        throw new Exception('No destination information provided (postal_code, area_id, or lat/lng required)');
    }

    // Get items
    $items = $input['items'] ?? [];

    if (empty($items)) {
        throw new Exception('No items provided');
    }

    // Format items for Biteship API (ULTRA CLEAN - no HTML, no special chars)
    $formatted_items = [];
    foreach ($items as $item) {
        // AGGRESSIVE cleaning: Strip ALL HTML tags AND entities
        $product_name = $item['name'] ?? 'Product';
        $product_name = strip_tags($product_name); // Remove HTML tags
        $product_name = html_entity_decode($product_name, ENT_QUOTES | ENT_HTML5, 'UTF-8'); // Decode entities
        $product_name = preg_replace('/[^\w\s\-]/u', '', $product_name); // Remove special chars except space, dash, underscore
        $product_name = trim($product_name); // Remove extra spaces

        // Fallback if name is empty after cleaning
        if (empty($product_name)) {
            $product_name = 'Fashion Item';
        }

        // Calculate price with discount
        $price = floatval($item['price'] ?? 0);
        $discount_percent = floatval($item['discount_percent'] ?? 0);

        if ($discount_percent > 0) {
            $price = $price * (1 - ($discount_percent / 100));
        }

        // Get weight in grams (default 500g if not set)
        // If weight is in kg (< 50), convert to grams
        $weight = floatval($item['weight'] ?? 0.5);
        if ($weight < 50) {
            // Assume it's in kg, convert to grams
            $weight = $weight * 1000;
        }
        $weight = intval($weight);

        // Get quantity
        $quantity = intval($item['qty'] ?? 1);

        $formatted_items[] = [
            'name' => $product_name,
            'value' => (int)$price,
            'weight' => $weight,
            'quantity' => $quantity
        ];
    }

    error_log("Formatted Items: " . json_encode($formatted_items));

    // Get store origin from system_settings (try multiple tables for compatibility)
    $storeSettings = [];

    // Try system_settings first
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'store_%'");
        while ($row = $stmt->fetch()) {
            $storeSettings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Exception $e) {
        error_log("Could not query system_settings: " . $e->getMessage());
    }

    // Try site_settings if system_settings is empty
    if (empty($storeSettings)) {
        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'store_%'");
            while ($row = $stmt->fetch()) {
                $storeSettings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            error_log("Could not query site_settings: " . $e->getMessage());
        }
    }

    // Set origin with fallback to Binjai postal code
    $origin = [
        'postal_code' => $storeSettings['store_postal_code'] ?? '20719'
    ];

    error_log("Origin: " . json_encode($origin));
    error_log("Destination: " . json_encode($destination));

    // Initialize Biteship client
    $client = new BiteshipClient();

    // Get courier codes from settings
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'biteship_default_couriers'");
        $stmt->execute();
        $courierCodes = $stmt->fetchColumn();
    } catch (Exception $e) {
        $courierCodes = null;
    }

    // EXPANDED COURIER LIST: Include ALL major Indonesian couriers
    // Supports both local (same-city) AND inter-city shipping
    if (!$courierCodes) {
        $courierCodes = 'jne,jnt,sicepat,anteraja,idexpress,ninja,rpx,paxel,lion,sap,wahana,jet,pos,tiki,spx,sentral,mrw,dakota,first';
    }

    error_log("🚚 Requesting Biteship with couriers: " . $courierCodes);

    // Get rates with formatted items (ULTRA CLEAN!)
    $result = $client->getRates($origin, $destination, $formatted_items, $courierCodes);

    error_log("📦 Biteship API Full Response: " . json_encode($result));
    error_log("📋 Request Items: " . json_encode($formatted_items));
    error_log("📍 Request Origin: " . json_encode($origin));
    error_log("📍 Request Destination: " . json_encode($destination));

    // Track if Biteship API worked
    $biteshipWorked = false;
    $rates = [];
    $unavailableCouriers = [];
    $biteshipError = null;

    if ($result['success']) {
        $pricing = $result['data']['pricing'] ?? [];

        error_log("✅ Biteship API Success! Total pricing options: " . count($pricing));

        foreach ($pricing as $rate) {
            $price = floatval($rate['price'] ?? 0);
            // FIX: Biteship uses 'company' not 'courier_company'!
            $courierCompany = $rate['company'] ?? $rate['courier_company'] ?? '';
            $courierName = $rate['courier_name'] ?? '';
            $courierService = $rate['courier_service_name'] ?? '';

            error_log("  → Courier: $courierCompany ($courierName) | Service: $courierService | Price: $price");

            // Only include couriers with valid price (available)
            if ($price > 0 && !empty($courierCompany)) {
                $rates[] = [
                    'courier_company' => $courierCompany,
                    'courier_name' => $courierName,
                    'courier_service_name' => $courierService,
                    'rate_id' => $rate['rate_id'] ?? $rate['courier_service_code'] ?? '',
                    'price' => $price,
                    'duration' => $rate['duration'] ?? '',
                    'description' => $rate['description'] ?? '',
                    'available' => true,
                    'source' => 'biteship' // Mark as real Biteship rate
                ];
            } else {
                // Track unavailable couriers for logging
                $unavailableCouriers[] = [
                    'courier' => "$courierCompany ($courierName) - $courierService",
                    'reason' => $price <= 0 ? 'price_zero' : 'invalid_courier'
                ];
            }
        }

        // Sort by price (cheapest first)
        usort($rates, function($a, $b) {
            return $a['price'] - $b['price'];
        });

        error_log("✅ Valid Biteship rates found: " . count($rates));
        $biteshipWorked = true;
    } else {
        // Biteship API returned error
        $biteshipError = $result['error'] ?? 'Failed to get shipping rates from Biteship';
        $errorCode = $result['curl_error_code'] ?? $result['http_code'] ?? 'N/A';
        error_log("❌ Biteship API Error: $biteshipError | Code: $errorCode");
        error_log("🔍 Full error response: " . json_encode($result));

        $biteshipWorked = false;
    }

    // === FALLBACK: LOCAL DELIVERY OPTIONS ===
    // ONLY use fallback if Biteship failed AND it's truly a local delivery
    if (count($rates) === 0 && !$biteshipWorked) {
        error_log("⚠️ Biteship API failed AND no rates found. Checking fallback options...");
        error_log("⚠️ Biteship error was: " . ($biteshipError ?? 'Unknown'));

        $originPostal = $storeSettings['store_postal_code'] ?? '20719';
        $destPostal = $destination['postal_code'] ?? '';

        // FIX: Binjai is NORTH of equator (+3.5952), not SOUTH (-3.5952)!
        $originLat = floatval($storeSettings['store_latitude'] ?? 3.5952);
        $originLng = floatval($storeSettings['store_longitude'] ?? 98.5006);
        $destLat = floatval($destination['latitude'] ?? 0);
        $destLng = floatval($destination['longitude'] ?? 0);

        // Calculate distance in km using Haversine formula
        $distance = 0;
        if ($destLat != 0 && $destLng != 0) {
            $earthRadius = 6371; // km
            $latDiff = deg2rad($destLat - $originLat);
            $lngDiff = deg2rad($destLng - $originLng);
            $a = sin($latDiff / 2) * sin($latDiff / 2) +
                 cos(deg2rad($originLat)) * cos(deg2rad($destLat)) *
                 sin($lngDiff / 2) * sin($lngDiff / 2);
            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $distance = $earthRadius * $c;
        }

        // Use minimum 3km if distance is 0 or very small (same location)
        $calcDistance = $distance > 0 ? $distance : 3;

        // Log distance calculation for debugging
        error_log("📏 Distance Calculation: Origin ({$originLat}, {$originLng}) -> Dest ({$destLat}, {$destLng}) = {$distance}km (calc: {$calcDistance}km)");

        // Check if same area (Sumut region - postal codes starting with 20, 21, 22)
        $isSameRegion = false;
        if (!empty($destPostal) && strlen($destPostal) >= 2) {
            $destPrefix = substr($destPostal, 0, 2);
            $isSameRegion = in_array($destPrefix, ['20', '21', '22']);
        }

        // Offer local delivery options ONLY for short distances or same region
        error_log("🔍 Fallback Check: Distance = {$distance}km, Calc = {$calcDistance}km, isSameRegion = " . ($isSameRegion ? 'true' : 'false') . ", Origin Postal: $originPostal, Dest Postal: $destPostal");

        if (($distance >= 0 && $distance <= 100) || $isSameRegion) {
                error_log("✅ Local delivery TRIGGERED!");

                // === SMART PRICING SYSTEM WITH MARKUP ===
                // Real cost calculation + markup untuk profit

                // OPTION 1: GOSEND EXPRESS (Fast but expensive)
                // Real GoSend: Base Rp 20,000 (8km) + Rp 2,500/km
                // Our Price: Real cost + 20% markup (competitive pricing!)
                if ($calcDistance <= 30) {
                    // Calculate REAL GoSend cost
                    $realGoSendCost = 20000; // Base 8km
                    if ($calcDistance > 8) {
                        $realGoSendCost += ($calcDistance - 8) * 2500; // Rp 2,500/km after 8km
                    }

                    // Add 20% markup for profit (lowered from 30% for competitive pricing)
                    $goSendPrice = $realGoSendCost * 1.20;

                    // Round to nearest 1000
                    $goSendPrice = ceil($goSendPrice / 1000) * 1000;

                    $rates[] = [
                        'courier_company' => 'gosend',
                        'courier_name' => '⚡ GoSend Express',
                        'courier_service_name' => 'Instant (1-2 Jam)',
                        'rate_id' => 'gosend-instant',
                        'price' => (int)$goSendPrice,
                        'duration' => 'Langsung sampai 1-2 jam',
                        'description' => 'Pengiriman super cepat via GoSend • Lacak real-time',
                        'available' => true,
                        'distance_km' => round($calcDistance, 1),
                        'icon' => '⚡',
                        'badge' => 'TERCEPAT',
                        'source' => 'fallback_local'
                    ];
                }

                // OPTION 2: GRAB EXPRESS (Cheaper but slower)
                // Real Grab: Base Rp 13,000 (6km) + Rp 1,500/km
                // Our Price: Real cost + 20% markup (competitive pricing!)
                if ($calcDistance <= 30) {
                    // Calculate REAL Grab cost
                    $realGrabCost = 13000; // Base 6km
                    if ($calcDistance > 6) {
                        $realGrabCost += ($calcDistance - 6) * 1500; // Rp 1,500/km after 6km (competitive rate)
                    }

                    // Add 20% markup for profit (lowered from 25% for competitive pricing)
                    $grabPrice = $realGrabCost * 1.20;

                    // Round to nearest 1000
                    $grabPrice = ceil($grabPrice / 1000) * 1000;

                    $rates[] = [
                        'courier_company' => 'grab',
                        'courier_name' => '🚗 Grab Express',
                        'courier_service_name' => 'Same Day (3-6 Jam)',
                        'rate_id' => 'grab-sameday',
                        'price' => (int)$grabPrice,
                        'duration' => 'Same day delivery (3-6 jam)',
                        'description' => 'Pengiriman hemat via Grab Express • Lacak real-time',
                        'available' => true,
                        'distance_km' => round($calcDistance, 1),
                        'icon' => '🚗',
                        'badge' => 'HEMAT',
                        'source' => 'fallback_local'
                    ];
                }

                // OPTION 3: JNT REGULAR (Cheapest option)
                // Untuk customer yang mau lebih murah tapi ga urgent
                if ($calcDistance <= 50) {
                    $jntPrice = 8000 + ($calcDistance * 400);
                    $jntPrice = ceil($jntPrice / 1000) * 1000;

                    $rates[] = [
                        'courier_company' => 'local-jnt',
                        'courier_name' => '📦 JNT Regular',
                        'courier_service_name' => 'Regular (1-2 Hari)',
                        'rate_id' => 'jnt-regular',
                        'price' => (int)$jntPrice,
                        'duration' => '1-2 hari kerja',
                        'description' => 'Pengiriman ekonomis via JNT lokal',
                        'available' => true,
                        'distance_km' => round($calcDistance, 1),
                        'icon' => '📦',
                        'badge' => 'EKONOMIS',
                        'source' => 'fallback_local'
                    ];
                }

                // OPTION 4: FALLBACK - Flat rate if no coordinates
                if (count($rates) === 0 && $isSameRegion) {
                    $rates[] = [
                        'courier_company' => 'local',
                        'courier_name' => 'Pengiriman Lokal',
                        'courier_service_name' => 'Regular Delivery',
                        'rate_id' => 'flat-rate-local',
                        'price' => 12000,
                        'duration' => '1-2 hari kerja',
                        'description' => 'Pengiriman lokal area Sumatera Utara',
                        'available' => true,
                        'source' => 'fallback_local'
                    ];
                }

                // Sort by price (cheapest first)
                usort($rates, function($a, $b) {
                    return $a['price'] - $b['price'];
                });
            } else {
                error_log("❌ Local delivery NOT triggered: Distance ({$distance}km) > 100km AND not same region (postal: $destPostal)");
            }
        }

    // Determine data source
    $dataSource = 'unknown';
    $usingFallback = false;
    if (count($rates) > 0) {
        $firstRate = $rates[0];
        if (isset($firstRate['source'])) {
            $dataSource = $firstRate['source'];
            $usingFallback = ($dataSource === 'fallback_local');
        }
    }

    // Return final response with comprehensive debug info
    echo json_encode([
        'success' => true,
        'rates' => $rates,
        'total_available' => count($rates),
        'unavailable_couriers' => $unavailableCouriers,
        'message' => count($rates) > 0 ? 'Rates available' : 'No couriers available for this area',
        'biteship_api_worked' => $biteshipWorked,
        'using_fallback' => $usingFallback,
        'data_source' => $dataSource,
        'debug' => [
            'origin' => $origin,
            'destination' => $destination,
            'requested_couriers' => $courierCodes,
            'biteship_error' => $biteshipError,
            'biteship_response_summary' => [
                'success' => $result['success'] ?? false,
                'http_code' => $result['http_code'] ?? null,
                'total_pricing_options' => isset($result['data']['pricing']) ? count($result['data']['pricing']) : 0
            ]
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Calculate Rates Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'rates' => [], // Always include empty rates array
        'debug' => [
            'file' => basename($e->getFile()),
            'line' => $e->getLine(),
            'trace' => explode("\n", $e->getTraceAsString())
        ]
    ]);
} catch (Throwable $e) {
    // Catch ANY error including PHP 7+ errors
    error_log("Calculate Rates Fatal Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Fatal error: ' . $e->getMessage(),
        'rates' => []
    ]);
}