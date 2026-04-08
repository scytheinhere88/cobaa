<?php
// Set Timezone to WIB (UTC+7)
date_default_timezone_set('Asia/Jakarta');

// Production: suppress error display (log only)
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
error_reporting(0);

// Load Composer Dependencies (for Barcode, PHPMailer, etc)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Load .env file (simple parser, no library needed)
$_envFile = __DIR__ . '/.env';
if (file_exists($_envFile)) {
    foreach (file($_envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        $_line = trim($_line);
        if ($_line === '' || $_line[0] === '#') continue;
        if (strpos($_line, '=') !== false) {
            [$_k, $_v] = explode('=', $_line, 2);
            $_k = trim($_k);
            $_v = trim($_v);
            if (!isset($_ENV[$_k]) && !getenv($_k)) {
                putenv("$_k=$_v");
                $_ENV[$_k] = $_v;
            }
        }
    }
    unset($_envFile, $_line, $_k, $_v);
}

// Database Configuration (dari .env)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: '');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: '');

// Site Configuration (dari .env)
define('SITE_URL',   getenv('SITE_URL')   ?: 'https://dorve.id/');
define('SITE_NAME',  getenv('SITE_NAME')  ?: 'Dorve');
define('SITE_EMAIL', getenv('SITE_EMAIL') ?: 'info@dorve.id');

// Upload Configuration
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('UPLOAD_URL', rtrim(SITE_URL, '/') . '/uploads/');

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    // Fix session save path - Use custom directory with proper permissions
    $session_dir = __DIR__ . '/sessions';
    if (!file_exists($session_dir)) {
        mkdir($session_dir, 0755, true);
    }
    session_save_path($session_dir);

    // Set session configuration for better compatibility
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');

    // Start session with error handling
    try {
        if (!session_start()) {
            error_log("Failed to start session");
        }
    } catch (Exception $e) {
        error_log("Session start error: " . $e->getMessage());
    }
}

// Include Upload Handler Functions
require_once __DIR__ . '/includes/upload-handler.php';

// Include Voucher Helper Functions
require_once __DIR__ . '/includes/voucher-helper.php';

// Include General Helper Functions
require_once __DIR__ . '/includes/helpers.php';

// Include CSRF Protection Helper
require_once __DIR__ . '/includes/csrf-helper.php';

// Include SEO Helper Functions
require_once __DIR__ . '/includes/seo-helper.php';

// Language Configuration - DISABLED (Site is Indonesian only)
// Translation system removed for cleaner, more professional appearance
$current_lang = 'id';

// Simplified translation function - always returns Indonesian
function t($key) {
    $translations = [
        'home' => 'Beranda',
        'new_collection' => 'Koleksi Baru',
        'all_products' => 'Semua Produk',
        'our_story' => 'Tentang Kami',
        'faq' => 'FAQ',
        'cart' => 'Keranjang',
        'login' => 'Masuk',
        'register' => 'Daftar',
        'logout' => 'Keluar',
        'my_account' => 'Akun Saya',
        'search' => 'Cari produk...',
        'add_to_cart' => 'Tambah ke Keranjang',
        'buy_now' => 'Beli Sekarang',
        'view_details' => 'Lihat Detail',
        'price' => 'Harga',
        'stock' => 'Stok',
        'available' => 'Tersedia',
        'out_of_stock' => 'Stok Habis',
        'select_variant' => 'Pilih Varian',
        'size' => 'Ukuran',
        'color' => 'Warna',
        'qty' => 'Jumlah',
        'subtotal' => 'Subtotal',
        'total' => 'Total',
        'checkout' => 'Checkout',
        'continue_shopping' => 'Lanjut Belanja',
        'empty_cart' => 'Keranjang Kosong',
        'free_shipping' => 'Gratis Ongkir',
        'new' => 'Baru',
        'best_seller' => 'Terlaris',
        'sale' => 'Diskon',
    ];
    return $translations[$key] ?? $key;
}

// Database Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    // Set MySQL timezone to match PHP timezone (Asia/Jakarta = UTC+7)
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    error_log("DB Connection failed: " . $e->getMessage());
    http_response_code(503);
    die("Service temporarily unavailable. Please try again later.");
}

// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1);
}

function redirect($url) {
    if (!headers_sent()) {
        header("Location: " . $url);
        exit();
    } else {
        echo '<script>window.location.href="' . $url . '";</script>';
        exit();
    }
}

function getCurrentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function getCartCount() {
    global $pdo;

    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(qty), 0) as count FROM cart_items WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        $session_id = session_id();
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(qty), 0) as count FROM cart_items WHERE session_id = ?");
        $stmt->execute([$session_id]);
    }

    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}

function formatPrice($price) {
    return 'Rp ' . number_format($price, 0, ',', '.');
}

function calculateDiscount($price, $discount_percent) {
    return $price - ($price * $discount_percent / 100);
}

function generateOrderNumber() {
    return 'DRV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function getCanonicalUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'dorve.id';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return $protocol . '://' . $host . $uri;
}
