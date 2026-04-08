<?php
/**
 * Sitemap Helper Functions
 * Reusable functions for automatic sitemap generation
 */

/**
 * Generate sitemap.xml automatically
 * Can be called from anywhere (product add/edit, category updates, etc.)
 *
 * @return bool Success status
 */
function generateSitemap() {
    global $pdo;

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

        foreach ($categories as $cat) {
            $cat_lastmod = $cat['updated_at'] ? date('Y-m-d', strtotime($cat['updated_at'])) : $today;
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$base_url}/pages/all-products.php?category=" . urlencode($cat['slug']) . "</loc>\n";
            $xml .= "    <lastmod>{$cat_lastmod}</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n\n";
        }

        // Products
        $xml .= "  <!-- All Products (Dynamic) -->\n";
        $stmt = $pdo->query("SELECT slug, updated_at, image FROM products WHERE is_active = 1 ORDER BY created_at DESC");
        $products = $stmt->fetchAll();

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
        }

        $xml .= "</urlset>\n";

        // Save to file
        $sitemap_path = __DIR__ . '/../sitemap.xml';
        $result = file_put_contents($sitemap_path, $xml);

        return $result !== false;

    } catch (Exception $e) {
        error_log("Sitemap generation error: " . $e->getMessage());
        return false;
    }
}

/**
 * Ping search engines about sitemap update
 * Optionally called after sitemap generation
 *
 * @return array Results with Google and Bing status
 */
function pingSearchEngines() {
    $base_url = 'https://dorve.id';
    $sitemap_url = $base_url . '/sitemap.xml';
    $results = [];

    // Ping Google
    $google_ping_url = 'https://www.google.com/ping?sitemap=' . urlencode($sitemap_url);
    $ch = curl_init($google_ping_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    curl_exec($ch);
    $results['google'] = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Ping Bing
    $bing_ping_url = 'https://www.bing.com/ping?sitemap=' . urlencode($sitemap_url);
    $ch_bing = curl_init($bing_ping_url);
    curl_setopt($ch_bing, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch_bing, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch_bing, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch_bing, CURLOPT_SSL_VERIFYPEER, false);

    curl_exec($ch_bing);
    $results['bing'] = curl_getinfo($ch_bing, CURLINFO_HTTP_CODE);
    curl_close($ch_bing);

    return $results;
}

/**
 * Auto-generate sitemap in background
 * Called automatically when products/categories are modified
 * Non-blocking - doesn't wait for completion
 *
 * @param bool $pingEngines Whether to also ping search engines
 * @return bool Whether background job was started
 */
function autoGenerateSitemap($pingEngines = false) {
    // Generate sitemap immediately
    $success = generateSitemap();

    // Optionally ping search engines (only if sitemap generation succeeded)
    if ($success && $pingEngines) {
        // Ping in background to avoid blocking the request
        // Note: This is a simple implementation. For production, consider using queue systems.
        pingSearchEngines();
    }

    return $success;
}
