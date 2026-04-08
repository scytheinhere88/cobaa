<?php
/**
 * API: Get Shipping Rates from Biteship
 * GET/POST /api/shipping/get-rates.php
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/biteshipclient.php';

try {
    // Get request data
    $data = $_SERVER['REQUEST_METHOD'] === 'POST' 
        ? json_decode(file_get_contents('php://input'), true)
        : $_GET;
    
    // Validate required fields
    $requiredFields = ['destination_city', 'destination_postal_code', 'weight'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    // Get store origin from config
    $origin = [
        'postal_code' => (int)BiteshipConfig::getStore('postal_code')
    ];
    
    // Prepare destination
    $destination = [
        'postal_code' => (int)$data['destination_postal_code']
    ];
    
    // Prepare items (weight in grams)
    $weight = (int)($data['weight'] ?? 1000); // default 1kg
    $items = [[
        'name' => 'Package',
        'value' => (int)($data['declared_value'] ?? 100000),
        'quantity' => 1,
        'weight' => $weight // in grams
    ]];
    
    // Get courier codes filter
    $courierCodes = $data['couriers'] ?? 'jne,jnt,sicepat,anteraja,idexpress';
    
    // Call Biteship API
    $client = new BiteshipClient();
    $response = $client->getRates($origin, $destination, $items, $courierCodes);

    // If API key not configured, use fallback local rates
    if (!$response['success'] && $response['error'] === 'Biteship API key not configured') {
        // Fallback: Local shipping calculation
        $rates = generateLocalRates($weight);

        echo json_encode([
            'success' => true,
            'rates' => $rates,
            'origin' => [
                'city' => BiteshipConfig::getStore('city'),
                'postal_code' => BiteshipConfig::getStore('postal_code')
            ],
            'destination' => [
                'city' => $data['destination_city'],
                'postal_code' => $data['destination_postal_code']
            ],
            'warning' => 'Biteship API not configured. Using local rates. Please configure API key in admin panel.'
        ]);
        exit;
    }

    if (!$response['success']) {
        throw new Exception($response['error'] ?? 'Failed to get rates');
    }

    // Normalize response
    $rates = [];
    foreach ($response['data']['pricing'] ?? [] as $pricing) {
        $rates[] = [
            'rate_id' => $pricing['company'] . '_' . $pricing['type'] . '_' . time(),
            'courier_company' => strtolower($pricing['company'] ?? ''),
            'courier_name' => $pricing['courier_name'] ?? $pricing['company'],
            'courier_service_name' => $pricing['courier_service_name'] ?? $pricing['type'],
            'courier_service_code' => $pricing['type'] ?? '',
            'duration' => $pricing['duration'] ?? '',
            'price' => (int)($pricing['price'] ?? 0),
            'insurance_fee' => (int)($pricing['insurance_fee'] ?? 0),
            'must_use_insurance' => $pricing['must_use_insurance'] ?? false,
            'company_logo' => $pricing['logo_url'] ?? null
        ];
    }

    // Sort by price
    usort($rates, function($a, $b) {
        return $a['price'] <=> $b['price'];
    });
    
    echo json_encode([
        'success' => true,
        'rates' => $rates,
        'origin' => [
            'city' => BiteshipConfig::getStore('city'),
            'postal_code' => BiteshipConfig::getStore('postal_code')
        ],
        'destination' => [
            'city' => $data['destination_city'],
            'postal_code' => $data['destination_postal_code']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Generate local fallback shipping rates
 * Used when Biteship API is not configured
 */
function generateLocalRates($weight) {
    // Base rates per kg untuk berbagai courier
    $baseRates = [
        ['company' => 'JNE', 'service' => 'REG', 'duration' => '2-3 hari', 'rate_per_kg' => 12000],
        ['company' => 'JNE', 'service' => 'YES', 'duration' => '1-2 hari', 'rate_per_kg' => 18000],
        ['company' => 'J&T', 'service' => 'REG', 'duration' => '2-3 hari', 'rate_per_kg' => 11000],
        ['company' => 'SiCepat', 'service' => 'REG', 'duration' => '2-3 hari', 'rate_per_kg' => 11500],
        ['company' => 'AnterAja', 'service' => 'REG', 'duration' => '2-4 hari', 'rate_per_kg' => 10000],
    ];

    $rates = [];
    $weightKg = $weight / 1000; // convert grams to kg

    foreach ($baseRates as $base) {
        $calculatedPrice = ceil($weightKg) * $base['rate_per_kg'];

        $rates[] = [
            'rate_id' => strtolower($base['company']) . '_' . strtolower($base['service']) . '_' . time(),
            'courier_company' => strtolower($base['company']),
            'courier_name' => $base['company'],
            'courier_service_name' => $base['service'],
            'courier_service_code' => strtolower($base['service']),
            'duration' => $base['duration'],
            'price' => (int)$calculatedPrice,
            'insurance_fee' => 0,
            'must_use_insurance' => false,
            'company_logo' => null
        ];
    }

    // Sort by price
    usort($rates, function($a, $b) {
        return $a['price'] <=> $b['price'];
    });

    return $rates;
}
