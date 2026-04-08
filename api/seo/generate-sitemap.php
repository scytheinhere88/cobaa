<?php
/**
 * API: Generate Sitemap
 * Generate sitemap.xml from database and save to file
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
    $today = date('Y-m-d');

    // Start building XML
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
    $xml .= '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"' . "\n";
    $xml .= '        xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n\n";

    // Homepage
    $xml .= "  <!-- Homepage -->\n";
    $xml .= "  <url>\n";
    $xml .= "    <loc>{$base_url}/</loc>\n";
    $xml .= "    <lastmod>{$today}</lastmod>\n";
    $xml .= "    <changefreq>daily</changefreq>\n";
    $xml .= "    <priority>1.0</priority>\n";
    $xml .= "  </url>\n\n";

    // Main Pages
    $main_pages = [
        ['url' => '/pages/all-products.php', 'changefreq' => 'daily', 'priority' => '0.9'],
        ['url' => '/pages/new-collection.php', 'changefreq' => 'weekly', 'priority' => '0.8'],
        ['url' => '/pages/our-story.php', 'changefreq' => 'monthly', 'priority' => '0.7'],
        ['url' => '/pages/faq.php', 'changefreq' => 'monthly', 'priority' => '0.6'],
        ['url' => '/pages/cart.php', 'changefreq' => 'always', 'priority' => '0.5'],
        ['url' => '/pages/terms.php', 'changefreq' => 'yearly', 'priority' => '0.4'],
        ['url' => '/pages/privacy-policy.php', 'changefreq' => 'yearly', 'priority' => '0.4'],
        ['url' => '/pages/shipping-policy.php', 'changefreq' => 'monthly', 'priority' => '0.4'],
    ];

    $xml .= "  <!-- Main Pages -->\n";
    foreach ($main_pages as $page) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}{$page['url']}</loc>\n";
        $xml .= "    <lastmod>{$today}</lastmod>\n";
        $xml .= "    <changefreq>{$page['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$page['priority']}</priority>\n";
        $xml .= "  </url>\n\n";
    }

    // Auth Pages
    $auth_pages = ['/auth/login.php', '/auth/register.php'];
    $xml .= "  <!-- Auth Pages -->\n";
    foreach ($auth_pages as $page) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}{$page}</loc>\n";
        $xml .= "    <lastmod>{$today}</lastmod>\n";
        $xml .= "    <changefreq>yearly</changefreq>\n";
        $xml .= "    <priority>0.5</priority>\n";
        $xml .= "  </url>\n\n";
    }

    // Categories
    $xml .= "  <!-- Categories -->\n";
    $stmt = $pdo->query("SELECT slug, updated_at FROM categories WHERE is_active = 1");
    $categories = $stmt->fetchAll();
    $category_count = 0;

    foreach ($categories as $cat) {
        $cat_lastmod = $cat['updated_at'] ? date('Y-m-d', strtotime($cat['updated_at'])) : $today;
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}/pages/all-products.php?category=" . urlencode($cat['slug']) . "</loc>\n";
        $xml .= "    <lastmod>{$cat_lastmod}</lastmod>\n";
        $xml .= "    <changefreq>weekly</changefreq>\n";
        $xml .= "    <priority>0.8</priority>\n";
        $xml .= "  </url>\n\n";
        $category_count++;
    }

    // Products
    $xml .= "  <!-- All Products (Dynamic) -->\n";
    $stmt = $pdo->query("SELECT slug, updated_at, image FROM products WHERE is_active = 1 ORDER BY created_at DESC");
    $products = $stmt->fetchAll();
    $product_count = 0;

    foreach ($products as $product) {
        $lastmod = $product['updated_at'] ? date('Y-m-d', strtotime($product['updated_at'])) : $today;
        $has_image = !empty($product['image']);

        $xml .= "  <url>\n";
        $xml .= "    <loc>{$base_url}/pages/product-detail.php?slug=" . urlencode($product['slug']) . "</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>weekly</changefreq>\n";
        $xml .= "    <priority>0.7</priority>\n";

        if ($has_image) {
            $xml .= "    <image:image>\n";
            $xml .= "      <image:loc>{$base_url}/uploads/products/" . htmlspecialchars($product['image']) . "</image:loc>\n";
            $xml .= "      <image:title>" . htmlspecialchars($product['slug']) . "</image:title>\n";
            $xml .= "    </image:image>\n";
        }

        $xml .= "  </url>\n\n";
        $product_count++;
    }

    $xml .= "</urlset>\n";

    // Save to file
    $sitemap_path = __DIR__ . '/../../sitemap.xml';
    $result = file_put_contents($sitemap_path, $xml);

    if ($result === false) {
        throw new Exception('Failed to write sitemap file');
    }

    // Get file stats
    $file_size = round(filesize($sitemap_path) / 1024, 2) . ' KB';
    $total_urls = 10 + count($main_pages) + $category_count + $product_count; // 10 = homepage + auth pages

    // Log the action
    $admin_user_id = $_SESSION['user_id'] ?? 0;
    if ($admin_user_id > 0) {
        try {
            $log_stmt = $pdo->prepare("
                INSERT INTO admin_logs (admin_id, action, details, created_at)
                VALUES (?, 'generate_sitemap', ?, NOW())
            ");
            $log_stmt->execute([
                $admin_user_id,
                json_encode([
                    'total_urls' => $total_urls,
                    'products' => $product_count,
                    'categories' => $category_count,
                    'file_size' => $file_size
                ])
            ]);
        } catch (Exception $log_error) {
            // Silently fail if admin_logs table doesn't exist
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Sitemap generated successfully',
        'total_urls' => $total_urls,
        'products' => $product_count,
        'categories' => $category_count,
        'file_size' => $file_size,
        'file_path' => 'sitemap.xml',
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
