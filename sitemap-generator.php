<?php
/**
 * DORVE.ID — Dynamic Sitemap Generator
 * Clean canonical URLs only — no filter parameter duplicates
 * Run: visit /sitemap-generator.php (admin only) or via cron
 */

require_once __DIR__ . '/config.php';

// Output as XML
header('Content-Type: application/xml; charset=utf-8');

$base  = 'https://dorve.id';
$today = date('Y-m-d');

// Get all active products
try {
    $products = $pdo->query("
        SELECT p.slug, p.updated_at, p.created_at
        FROM products p
        WHERE p.is_active = 1
        ORDER BY p.updated_at DESC
    ")->fetchAll();
} catch(Exception $e) { $products = []; }

// Get all active categories
try {
    $categories = $pdo->query("
        SELECT c.slug, c.updated_at
        FROM categories c
        WHERE c.is_active = 1
        ORDER BY c.name
    ")->fetchAll();
} catch(Exception $e) { $categories = []; }

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">

  <!-- ═══ HOMEPAGE ═══════════════════════════════════════════ -->
  <url>
    <loc><?= $base ?>/</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>

  <!-- ═══ MAIN PAGES ══════════════════════════════════════════ -->
  <url>
    <loc><?= $base ?>/pages/all-products.php</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/new-collection.php</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/our-story.php</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.6</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/faq.php</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.6</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/terms.php</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>yearly</changefreq>
    <priority>0.4</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/privacy-policy.php</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>yearly</changefreq>
    <priority>0.4</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/shipping-policy.php</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>

  <!-- ═══ CATEGORY PAGES (canonical filter URLs only) ═════════ -->
  <!-- Gender pages — indexed, clean canonical -->
  <url>
    <loc><?= $base ?>/pages/all-products.php?gender=men</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>0.85</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/all-products.php?gender=women</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>0.85</priority>
  </url>
  <url>
    <loc><?= $base ?>/pages/all-products.php?gender=unisex</loc>
    <lastmod><?= $today ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>0.75</priority>
  </url>

<?php if (!empty($categories)): ?>
  <!-- Category pages — one per category slug -->
<?php foreach ($categories as $cat):
    $lastmod = !empty($cat['updated_at']) ? date('Y-m-d', strtotime($cat['updated_at'])) : $today;
?>
  <url>
    <loc><?= $base ?>/pages/all-products.php?category=<?= htmlspecialchars(rawurlencode($cat['slug'])) ?></loc>
    <lastmod><?= $lastmod ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.80</priority>
  </url>
<?php endforeach; ?>
<?php endif; ?>

  <!-- ═══ PRODUCT PAGES ════════════════════════════════════════ -->
<?php if (!empty($products)): ?>
<?php foreach ($products as $p):
    $lastmod = !empty($p['updated_at']) ? date('Y-m-d', strtotime($p['updated_at'])) : $today;
    $url = $base . '/pages/product-detail.php?slug=' . rawurlencode($p['slug']);
?>
  <url>
    <loc><?= htmlspecialchars($url) ?></loc>
    <lastmod><?= $lastmod ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.75</priority>
  </url>
<?php endforeach; ?>
<?php endif; ?>

</urlset>
