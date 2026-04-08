<?php
/**
 * Biteship API Client
 * Handles all communication with Biteship API
 */

require_once __DIR__ . '/biteshipconfig.php';

class BiteshipClient {
    private $apiKey;
    private $baseUrl;
    private $isConfigured;

    public function __construct() {
        try {
            $config = BiteshipConfig::load();
            $this->apiKey = $config['api_key'];
            $this->baseUrl = $config['base_url'];
            $this->isConfigured = !empty($this->apiKey);
        } catch (Exception $e) {
            $this->isConfigured = false;
            $this->apiKey = '';
            $this->baseUrl = 'https://api.biteship.com/v1';
        }
    }

    private function checkConfiguration() {
        if (!$this->isConfigured) {
            return [
                'success' => false,
                'error' => 'Biteship API key not configured',
                'http_code' => 0
            ];
        }
        return null;
    }
    
    /**
     * Make HTTP request to Biteship API
     * Public to allow direct API testing
     */
    public function request($method, $path, $payload = null) {
        $url = $this->baseUrl . $path;

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($payload) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            }
        } elseif ($method === 'GET' && $payload) {
            $url .= '?' . http_build_query($payload);
            curl_setopt($ch, CURLOPT_URL, $url);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $errorCode = curl_errno($ch);
        curl_close($ch);

        if ($error) {
            // Better error messages for common issues
            $errorMsg = 'Connection failed: ' . $error;
            if ($errorCode === 6) { // CURLE_COULDNT_RESOLVE_HOST
                $errorMsg = 'Cannot connect to Biteship API. Please check your Biteship configuration or API key.';
            } elseif ($errorCode === 7) { // CURLE_COULDNT_CONNECT
                $errorMsg = 'Cannot reach Biteship servers. Please check your internet connection.';
            } elseif ($errorCode === 28) { // CURLE_OPERATION_TIMEDOUT
                $errorMsg = 'Request timeout. Biteship API is taking too long to respond.';
            }

            return [
                'success' => false,
                'error' => $errorMsg,
                'http_code' => $httpCode,
                'curl_error_code' => $errorCode
            ];
        }
        
        $data = json_decode($response, true);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success' => true,
                'data' => $data,
                'http_code' => $httpCode
            ];
        } else {
            return [
                'success' => false,
                'error' => $data['error'] ?? $data['message'] ?? 'API Error',
                'data' => $data,
                'http_code' => $httpCode
            ];
        }
    }
    
    /**
     * Get shipping rates
     * https://biteship.com/en/docs/api/rates
     */
    public function getRates($origin, $destination, $items, $courierCodes = null) {
        $configCheck = $this->checkConfiguration();
        if ($configCheck) return $configCheck;

        $payload = [
            'origin_area_id' => $origin['area_id'] ?? null,
            'origin_latitude' => $origin['latitude'] ?? null,
            'origin_longitude' => $origin['longitude'] ?? null,
            'origin_postal_code' => $origin['postal_code'] ?? null,
            
            'destination_area_id' => $destination['area_id'] ?? null,
            'destination_latitude' => $destination['latitude'] ?? null,
            'destination_longitude' => $destination['longitude'] ?? null,
            'destination_postal_code' => $destination['postal_code'] ?? null,
            
            'couriers' => $courierCodes ?? 'jne,jnt,sicepat,anteraja,idexpress',
            'items' => $items
        ];
        
        // Remove null values
        $payload = array_filter($payload, function($v) { return $v !== null; });
        
        return $this->request('POST', '/rates/couriers', $payload);
    }
    
    /**
     * Create order
     * https://biteship.com/en/docs/api/order
     */
    public function createOrder($orderData) {
        $configCheck = $this->checkConfiguration();
        if ($configCheck) return $configCheck;

        return $this->request('POST', '/orders', $orderData);
    }
    
    /**
     * Get order details
     */
    public function getOrder($biteshipOrderId) {
        $configCheck = $this->checkConfiguration();
        if ($configCheck) return $configCheck;

        return $this->request('GET', '/orders/' . $biteshipOrderId);
    }
    
    /**
     * Track order
     * https://biteship.com/en/docs/api/tracking
     */
    public function trackOrder($waybillId, $courierCode) {
        $configCheck = $this->checkConfiguration();
        if ($configCheck) return $configCheck;

        return $this->request('GET', '/trackings/' . $waybillId . '/couriers/' . $courierCode);
    }
    
    /**
     * Get area by name (for postal code lookup)
     */
    public function getAreas($searchQuery) {
        $configCheck = $this->checkConfiguration();
        if ($configCheck) return $configCheck;

        return $this->request('GET', '/maps/areas', ['countries' => 'ID', 'input' => $searchQuery, 'type' => 'single']);
    }

    /**
     * Request pickup for order
     * https://biteship.com/en/docs/api/pickup
     */
    public function requestPickup($pickupData) {
        $configCheck = $this->checkConfiguration();
        if ($configCheck) return $configCheck;

        return $this->request('POST', '/pickups', $pickupData);
    }

    /**
     * Get pickup details
     */
    public function getPickup($pickupId) {
        $configCheck = $this->checkConfiguration();
        if ($configCheck) return $configCheck;

        return $this->request('GET', '/pickups/' . $pickupId);
    }
}
