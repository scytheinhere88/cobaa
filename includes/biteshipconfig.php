<?php
/**
 * Biteship Configuration Helper
 * Loads settings from database
 */

class BiteshipConfig {
    private static $config = null;
    
    public static function load() {
        if (self::$config !== null) {
            return self::$config;
        }

        global $pdo;
        $settings = [];

        try {
            $stmt = $pdo->query("SELECT * FROM payment_gateway_settings WHERE gateway_name = 'biteship'");
            $biteship = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($biteship) {
                $settings['biteship_api_key'] = $biteship['server_key'] ?? '';
                $settings['biteship_environment'] = $biteship['is_production'] ? 'production' : 'sandbox';
            }
        } catch (Exception $e) {
            // Gateway settings not available
        }

        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'store_%' OR setting_key LIKE 'biteship_%'");
            $systemSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $settings = array_merge($settings, $systemSettings);
        } catch (Exception $e) {
            // System settings not available
        }

        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'store_%'");
            $siteSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $settings = array_merge($settings, $siteSettings);
        } catch (Exception $e) {
            // Site settings not available
        }

        // Determine environment and set appropriate base URL
        $environment = $settings['biteship_environment'] ?? 'production';
        $baseUrl = 'https://api.biteship.com/v1'; // Default production

        // Use sandbox URL if environment is sandbox
        if ($environment === 'sandbox') {
            $baseUrl = 'https://api.biteship.com/v1'; // Note: Biteship uses same URL for both, just different API keys
        }

        self::$config = [
            'api_key' => $settings['biteship_api_key'] ?? '',
            'environment' => $environment,
            'webhook_secret' => $settings['biteship_webhook_secret'] ?? '',
            'base_url' => $baseUrl,
            'store' => [
                'name' => $settings['store_name'] ?? 'Dorve.id Official Store',
                'phone' => $settings['store_phone'] ?? '+62-813-7737-8859',
                'address' => $settings['store_address'] ?? 'Gang Hello Ponsel, Jl. Anggur Lk. VII No.43C, Bandar Senembah',
                'city' => $settings['store_city'] ?? 'Binjai',
                'province' => $settings['store_province'] ?? 'Sumatera Utara',
                'postal_code' => $settings['store_postal_code'] ?? '20719',
                'country' => $settings['store_country'] ?? 'ID'
            ]
        ];

        return self::$config;
    }
    
    public static function get($key, $default = null) {
        $config = self::load();
        return $config[$key] ?? $default;
    }
    
    public static function getStore($key, $default = null) {
        $config = self::load();
        return $config['store'][$key] ?? $default;
    }
}
