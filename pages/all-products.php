<?php
require_once __DIR__ . '/../config.php';

// Check if variant tables exist
$variant_tables_exist = false;
try {
    $pdo->query("SELECT 1 FROM product_variants LIMIT 1");
    $variant_tables_exist = true;
} catch (PDOException $e) {
    // Tables don't exist yet
}

$category_filter = $_GET['category'] ?? '';
$gender_filter = $_GET['gender'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$size_filter = $_GET['size'] ?? '';
$color_filter = $_GET['color'] ?? '';

$where_conditions = ["p.is_active = 1"];
$params = [];

if ($category_filter) {
    $where_conditions[] = "c.slug = ?";
    $params[] = $category_filter;
}

if ($gender_filter) {
    $where_conditions[] = "p.gender = ?";
    $params[] = $gender_filter;
}

if ($min_price) {
    $where_conditions[] = "p.price >= ?";
    $params[] = $min_price;
}

if ($max_price) {
    $where_conditions[] = "p.price <= ?";
    $params[] = $max_price;
}

if ($size_filter && $variant_tables_exist) {
    $where_conditions[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND pv.size = ?)";
    $params[] = $size_filter;
}

if ($color_filter && $variant_tables_exist) {
    $where_conditions[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND pv.color LIKE ?)";
    $params[] = "%{$color_filter}%";
}

$where_sql = implode(' AND ', $where_conditions);

if ($sort === 'price_low') {
    $order_by = 'p.price ASC';
} elseif ($sort === 'price_high') {
    $order_by = 'p.price DESC';
} elseif ($sort === 'bestseller') {
    $order_by = 'p.is_best_seller DESC, p.created_at DESC';
} else {
    $order_by = 'p.created_at DESC';
}

// Query with image field from products or product_images
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug,
        COALESCE(pi.image_path, p.image) as image
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
        WHERE {$where_sql}
        ORDER BY {$order_by}";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get available sizes and stock for each product (only if tables exist)
if ($variant_tables_exist) {
    foreach ($products as &$product) {
        // Get total stock from product_variants
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(pv.stock), 0) as total_stock
            FROM product_variants pv
            WHERE pv.product_id = ? AND pv.is_active = 1
        ");
        $stmt->execute([$product['id']]);
        $result = $stmt->fetch();
        $product['total_stock'] = $result['total_stock'] ?? $product['stock'] ?? 0;

        // Get available sizes
        $stmt = $pdo->prepare("
            SELECT DISTINCT pv.size
            FROM product_variants pv
            WHERE pv.product_id = ? AND pv.stock > 0 AND pv.is_active = 1
            ORDER BY FIELD(pv.size, 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', 'One Size')
        ");
        $stmt->execute([$product['id']]);
        $product['available_sizes'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
} else {
    // Tables don't exist, set defaults
    foreach ($products as &$product) {
        $product['total_stock'] = 1;
        $product['available_sizes'] = [];
    }
}

$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get available sizes only if tables exist
if ($variant_tables_exist) {
    $stmt = $pdo->query("SELECT DISTINCT size FROM product_variants WHERE size IS NOT NULL AND is_active = 1 ORDER BY FIELD(size, 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL')");
    $sizes = $stmt->fetchAll(PDO::FETCH_COLUMN);
} else {
    $sizes = [];
}

// Sizes already fetched above based on variant_tables_exist check

$category_data = null;
if ($category_filter) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$category_filter]);
    $category_data = $stmt->fetch();
}

// ============================================
// ADVANCED SEO OPTIMIZATION (2026 OPTIMIZED)
// ============================================
if ($category_data) {
    // Category page SEO
    $page_title = generateCategorySeoTitle($category_data);

    $year = date('Y');
    $cat_name = $category_data['name'] ?? 'produk';
    $page_description = "Koleksi $cat_name terbaru $year di Dorve.id! Belanja $cat_name kekinian, trendy & berkualitas dengan harga terjangkau. ✓ Gratis ongkir ✓ COD ✓ 100% original ✓ Fashion online terpercaya. Order sekarang!";

    $page_keywords = 'dorve.id, dorve, ' . strtolower($cat_name) . ', beli ' . strtolower($cat_name) . ', ' . strtolower($cat_name) . ' murah, ' . strtolower($cat_name) . ' kekinian, ' . strtolower($cat_name) . ' trendy, ' . strtolower($cat_name) . ' online, toko ' . strtolower($cat_name) . ', fashion ' . strtolower($cat_name) . ', model ' . strtolower($cat_name) . ' terbaru ' . $year . ', belanja ' . strtolower($cat_name) . ' online, fashion indonesia, toko baju online terpercaya';

    $og_image = $category_data['image'] ?? null;
} else {
    // All products page SEO
    $year = date('Y');
    $page_title = "Semua Produk Fashion Pria & Wanita Terbaru $year | Dorve.id - Belanja Baju Online Terlengkap";
    $page_description = "Jelajahi 1000+ koleksi fashion pria, wanita & unisex di Dorve.id! Baju kekinian, dress, kemeja, kaos, hoodie terbaru $year dengan harga terjangkau. ✓ Gratis ongkir ✓ COD ✓ Fashion online terpercaya sejak 2020. Belanja sekarang!";
    $page_keywords = 'dorve.id, dorve house, semua produk, fashion pria, fashion wanita, fashion unisex, baju kekinian, baju trendy, dress wanita, kemeja pria, kaos, hoodie, celana, outfit terbaru, model baju ' . $year . ', belanja baju online, toko fashion online, fashion indonesia terpercaya, baju online murah, fashion store';
}

include __DIR__ . '/../includes/header.php';

// ============================================
// JSON-LD STRUCTURED DATA
// ============================================

// Organization Schema (always)
generateOrganizationSchema();

// CollectionPage Schema untuk category
if ($category_data && !empty($products)) {
    generateCollectionPageSchema($category_data, $products);
}

// Breadcrumb Schema
if ($category_data) {
    generateBreadcrumbSchema([
        'Home' => '/',
        'Produk' => '/pages/all-products.php',
        $category_data['name'] => null  // Current page
    ]);
} else {
    generateBreadcrumbSchema([
        'Home' => '/',
        'Semua Produk' => null  // Current page
    ]);
}
?>

<style>
    .page-hero {
        background: var(--cream);
        padding: 80px 40px;
        text-align: center;
    }

    .page-hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: 48px;
        margin-bottom: 16px;
    }

    .page-hero p {
        color: var(--grey);
        font-size: 16px;
    }

    .products-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 60px;
        padding: 80px 40px;
        max-width: 1600px;
        margin: 0 auto;
    }

    .filters-sidebar {
        position: sticky;
        top: 120px;
        height: fit-content;
    }

    .filter-section {
        margin-bottom: 40px;
        padding-bottom: 40px;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }

    .filter-section:last-child {
        border-bottom: none;
    }

    .filter-title {
        font-family: 'Playfair Display', serif;
        font-size: 18px;
        margin-bottom: 20px;
    }

    .filter-option {
        margin-bottom: 12px;
    }

    .filter-option a {
        color: var(--grey);
        text-decoration: none;
        font-size: 14px;
        transition: color 0.3s;
    }

    .filter-option a:hover,
    .filter-option a.active {
        color: var(--charcoal);
        font-weight: 500;
    }

    .filter-input {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid rgba(0,0,0,0.15);
        border-radius: 4px;
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        margin-bottom: 8px;
    }

    .products-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 40px;
        padding-bottom: 20px;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }

    .products-count {
        color: var(--grey);
        font-size: 14px;
    }

    .sort-select {
        padding: 10px 16px;
        border: 1px solid rgba(0,0,0,0.15);
        border-radius: 4px;
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        cursor: pointer;
    }

    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 40px;
    }

    .product-card {
        text-decoration: none;
        color: inherit;
        display: block;
        transition: transform 0.3s;
    }

    .product-card:hover {
        transform: translateY(-8px);
    }

    .product-card.out-of-stock {
        opacity: 0.6;
    }

    .product-card.out-of-stock:hover {
        transform: none;
        cursor: not-allowed;
    }

    .product-image {
        width: 100%;
        aspect-ratio: 3/4;
        object-fit: cover;
        margin-bottom: 16px;
    }

    .product-card.out-of-stock .product-image {
        filter: grayscale(100%);
        opacity: 0.5;
        background: var(--cream);
    }

    .product-category {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--grey);
        margin-bottom: 8px;
    }

    .product-name {
        font-family: 'Playfair Display', serif;
        font-size: 18px;
        margin-bottom: 12px;
        font-weight: 500;
    }

    .product-price {
        font-size: 16px;
        font-weight: 600;
    }

    .product-price.discount {
        color: var(--grey);
        text-decoration: line-through;
        margin-right: 8px;
    }

    .product-sizes {
        display: flex;
        gap: 6px;
        margin-top: 12px;
        flex-wrap: wrap;
    }

    .size-badge {
        display: inline-block;
        padding: 4px 8px;
        font-size: 10px;
        border: 1px solid #DEE2E6;
        border-radius: 4px;
        color: #495057;
        background: white;
        font-weight: 500;
        text-transform: uppercase;
    }

    .product-card.out-of-stock .size-badge {
        opacity: 0.5;
    }

    .product-badge {
        position: absolute;
        top: 12px;
        left: 12px;
        background: var(--charcoal);
        color: var(--white);
        padding: 6px 12px;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 1px;
        z-index: 1;
    }

    .product-badge.out-of-stock {
        background: #6C757D;
        color: white;
        font-weight: 600;
    }

    .no-products {
        text-align: center;
        padding: 80px 20px;
        color: var(--grey);
    }

    .gender-toggle-center {
        background: var(--white);
        padding: 60px 40px;
        text-align: center;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }

    .gender-tabs-center {
        display: inline-flex;
        gap: 0;
        border: 2px solid var(--charcoal);
        overflow: hidden;
    }

    .gender-tab {
        padding: 14px 40px;
        background: var(--white);
        color: var(--charcoal);
        text-decoration: none;
        font-weight: 500;
        letter-spacing: 1px;
        text-transform: uppercase;
        font-size: 13px;
        transition: all 0.3s;
        border-right: 2px solid var(--charcoal);
    }

    .gender-tab:last-child {
        border-right: none;
    }

    .gender-tab.active {
        background: var(--charcoal);
        color: var(--white);
    }

    .gender-tab:hover:not(.active) {
        background: var(--cream);
    }

    /* ── Desktop: sidebar visible ── */
    .mobile-filter-bar    { display: none; }
    .mobile-filter-overlay{ display: none; }
    .mobile-filter-sheet  { display: none; }

    @media (max-width: 968px) {
        /* HIDE sidebar and gender tabs — filter moves to bottom sheet */
        .filters-sidebar        { display: none !important; }
        .gender-tabs-section    { display: none !important; }

        .products-layout {
            grid-template-columns: 1fr;
            gap: 16px;
            padding: 0 16px 48px;
        }

        .product-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        /* Mobile filter bar */
        .mobile-filter-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 0 14px;
            border-bottom: 1px solid rgba(0,0,0,.07);
            margin-bottom: 16px;
        }
        .mobile-filter-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #1A1A1A;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        .mobile-filter-btn svg { width:13px; height:13px; stroke:#fff; fill:none; stroke-width:2; flex-shrink:0; }
        .filter-active-badge {
            background: #d4b896; color: #1a1a1a;
            font-size: 9px; font-weight: 800;
            width: 15px; height: 15px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .mobile-sort-wrap { flex: 1; }
        .mobile-sort-select {
            width: 100%;
            padding: 8px 10px;
            border-radius: 8px;
            font-size: 12.5px;
            border: 1.5px solid rgba(0,0,0,.12);
            background: #faf7f4;
            outline: none;
            cursor: pointer;
        }
        .mobile-product-count { font-size: 11px; color: #9c9088; white-space: nowrap; }

        /* Overlay */
        .mobile-filter-overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 1400;
            backdrop-filter: blur(2px);
        }
        .mobile-filter-overlay.show { display: block; }

        /* Bottom sheet */
        .mobile-filter-sheet {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            background: #fff;
            border-radius: 20px 20px 0 0;
            z-index: 1500;
            max-height: 84vh;
            display: flex;
            flex-direction: column;
            transform: translateY(100%);
            transition: transform .3s cubic-bezier(.4,0,.2,1);
            box-shadow: 0 -6px 32px rgba(0,0,0,.14);
        }
        .mobile-filter-sheet.open { display: flex; transform: translateY(0); }
        .mobile-filter-sheet::before {
            content: ''; display: block;
            width: 36px; height: 4px;
            background: rgba(0,0,0,.13); border-radius: 2px;
            margin: 10px auto 0; flex-shrink: 0;
        }
        .filter-sheet-header {
            display: flex; align-items: center;
            padding: 12px 18px 10px;
            border-bottom: 1px solid rgba(0,0,0,.07);
            flex-shrink: 0;
        }
        .filter-sheet-title { font-size: 15px; font-weight: 700; color: #1a1a1a; flex: 1; }
        .filter-reset-btn {
            font-size: 12px; color: #9c9088;
            text-decoration: underline; margin-right: 12px; cursor: pointer;
        }
        .filter-sheet-close {
            width: 28px; height: 28px; border: none;
            background: #f5f5f5; border-radius: 50%;
            font-size: 14px; cursor: pointer; color: #1a1a1a;
        }
        .filter-sheet-body {
            overflow-y: auto; padding: 14px 18px 32px; flex: 1;
            -webkit-overflow-scrolling: touch;
        }
        .filter-sheet-section {
            margin-bottom: 22px; padding-bottom: 18px;
            border-bottom: 1px solid rgba(0,0,0,.06);
        }
        .filter-sheet-section:last-child { border-bottom: none; margin-bottom: 0; }
        .filter-sheet-label {
            font-size: 10px; font-weight: 700; letter-spacing: .1em;
            text-transform: uppercase; color: #9c9088; margin-bottom: 10px;
        }
        .filter-pill-group { display: flex; flex-wrap: wrap; gap: 7px; }
        .filter-pill {
            padding: 7px 15px;
            border: 1.5px solid rgba(0,0,0,.12); border-radius: 50px;
            font-size: 13.5px; font-weight: 500; color: #5c5650;
            text-decoration: none; transition: all .18s ease; white-space: nowrap;
        }
        .filter-pill:hover { border-color: #1a1a1a; color: #1a1a1a; }
        .filter-pill.active { background: #1a1a1a; border-color: #1a1a1a; color: #fff; }
        .filter-price-row { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
        .filter-price-row input {
            flex: 1; padding: 9px 12px; border-radius: 8px;
            font-size: 14px; border: 1.5px solid rgba(0,0,0,.12);
            background: #faf7f4; outline: none;
        }
        .filter-price-row span { color: #9c9088; font-weight: 500; }
        .filter-apply-btn {
            width: 100%; padding: 13px;
            background: #1a1a1a; color: #fff;
            border: none; border-radius: 8px;
            font-size: 14px; font-weight: 600; cursor: pointer;
        }
    }

    @media (max-width: 480px) {
        .product-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; }
        .products-layout { padding: 0 10px 40px; }
    }

    /* Badge fix - consistent top positioning */
    .product-badge {
        position: absolute;
        top: 10px;
        left: 10px;
        background: var(--charcoal);
        color: var(--white);
        padding: 4px 10px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        border-radius: 20px;
        z-index: 2;
    }

    .product-badge.out-of-stock {
        background: rgba(0,0,0,0.5);
    }

    /* Product card - add proper border, shadow, background for professional look */
    .product-card {
        text-decoration: none;
        color: inherit;
        display: block;
        background: #fff;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid rgba(0,0,0,0.06);
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.10);
    }

    .product-card.out-of-stock {
        opacity: 0.6;
    }

    .product-card.out-of-stock:hover {
        transform: none;
        cursor: not-allowed;
    }

    .product-image {
        width: 100%;
        aspect-ratio: 3/4;
        object-fit: cover;
        display: block;
        background: #f5efe7;
        transition: transform 0.4s ease;
    }
    .product-card:hover .product-image {
        transform: scale(1.04);
    }

    .product-card.out-of-stock .product-image {
        filter: grayscale(100%);
        opacity: 0.5;
    }

    /* Product info padding - consistent, slightly more right-weighted */
    .product-category {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        font-weight: 700;
        color: #9c9088;
        margin: 12px 14px 4px;
    }

    .product-name {
        font-family: 'Playfair Display', serif;
        font-size: 14.5px;
        font-weight: 500;
        margin: 0 14px 8px;
        line-height: 1.35;
        color: var(--charcoal);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .product-price {
        font-size: 15px;
        font-weight: 700;
        color: var(--charcoal);
    }

    .product-sizes {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        padding: 0 14px 8px;
    }

    .size-badge {
        padding: 2px 7px;
        border: 1px solid rgba(0,0,0,0.14);
        border-radius: 4px;
        font-size: 10px;
        color: var(--grey);
    }</style>

<div class="page-hero">
    <h1>All Products</h1>
    <p>Discover our complete collection of premium fashion</p>
</div>

<!-- Centered Gender Toggle -->
<div class="gender-toggle-center">
    <div class="gender-tabs-center">
        <a href="?<?php echo http_build_query(array_merge(array_diff_key($_GET, ['gender' => '']), [])); ?>"
           class="gender-tab <?php echo !$gender_filter ? 'active' : ''; ?>">
            All
        </a>
        <a href="?<?php echo http_build_query(array_merge(array_diff_key($_GET, ['gender' => '']), ['gender' => 'women'])); ?>"
           class="gender-tab <?php echo $gender_filter === 'women' ? 'active' : ''; ?>">
            Women
        </a>
        <a href="?<?php echo http_build_query(array_merge(array_diff_key($_GET, ['gender' => '']), ['gender' => 'men'])); ?>"
           class="gender-tab <?php echo $gender_filter === 'men' ? 'active' : ''; ?>">
            Men
        </a>
        <a href="?<?php echo http_build_query(array_merge(array_diff_key($_GET, ['gender' => '']), ['gender' => 'unisex'])); ?>"
           class="gender-tab <?php echo $gender_filter === 'unisex' ? 'active' : ''; ?>">
            Unisex
        </a>
    </div>
</div>

<?php
$_active = 0;
if ($gender_filter) $_active++;
if ($category_filter) $_active++;
if ($min_price || $max_price) $_active++;
?>
<!-- Mobile Filter Bar -->
<div class="mobile-filter-bar" id="mobileFilterBar">
    <button class="mobile-filter-btn" onclick="toggleMobileFilter()">
        <svg viewBox="0 0 24 24"><line x1="4" y1="6" x2="20" y2="6"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="11" y1="18" x2="13" y2="18"/></svg>
        Filter
        <?php if ($_active > 0): ?>
        <span class="filter-active-badge"><?= $_active ?></span>
        <?php endif; ?>
    </button>
    <div class="mobile-sort-wrap">
        <form method="GET" id="mobileSortForm">
            <?php foreach ($_GET as $k => $v): if ($k === 'sort') continue; ?>
            <input type="hidden" name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>">
            <?php endforeach; ?>
            <select name="sort" class="mobile-sort-select" onchange="document.getElementById('mobileSortForm').submit()">
                <option value="newest"     <?= (!$sort||$sort==='newest')?'selected':'' ?>>Terbaru</option>
                <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Harga ↑</option>
                <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Harga ↓</option>
                <option value="popular"    <?= $sort==='popular'?'selected':'' ?>>Populer</option>
            </select>
        </form>
    </div>
    <span class="mobile-product-count"><?= count($products) ?> produk</span>
</div>

<!-- Mobile Filter Overlay + Sheet -->
<div class="mobile-filter-overlay" id="mobileFilterOverlay" onclick="closeMobileFilter()"></div>
<div class="mobile-filter-sheet" id="mobileFilterSheet">
    <div class="filter-sheet-header">
        <span class="filter-sheet-title">Filter Produk</span>
        <?php if ($_active > 0): ?>
        <a href="/pages/all-products.php" class="filter-reset-btn">Reset</a>
        <?php endif; ?>
        <button class="filter-sheet-close" onclick="closeMobileFilter()">✕</button>
    </div>
    <div class="filter-sheet-body">
        <div class="filter-sheet-section">
            <div class="filter-sheet-label">Gender</div>
            <div class="filter-pill-group">
                <a href="?<?= http_build_query(array_diff_key($_GET,['gender'=>''])) ?>" class="filter-pill <?= !$gender_filter?'active':'' ?>">Semua</a>
                <a href="?gender=women&<?= http_build_query(array_diff_key($_GET,['gender'=>''])) ?>" class="filter-pill <?= $gender_filter==='women'?'active':'' ?>">Wanita</a>
                <a href="?gender=men&<?= http_build_query(array_diff_key($_GET,['gender'=>''])) ?>" class="filter-pill <?= $gender_filter==='men'?'active':'' ?>">Pria</a>
                <a href="?gender=unisex&<?= http_build_query(array_diff_key($_GET,['gender'=>''])) ?>" class="filter-pill <?= $gender_filter==='unisex'?'active':'' ?>">Unisex</a>
            </div>
        </div>
        <div class="filter-sheet-section">
            <div class="filter-sheet-label">Kategori</div>
            <div class="filter-pill-group">
                <a href="?<?= http_build_query(array_diff_key($_GET,['category'=>''])) ?>" class="filter-pill <?= !$category_filter?'active':'' ?>">Semua</a>
                <?php foreach ($categories as $cat): ?>
                <a href="?category=<?= $cat['slug'] ?>&<?= http_build_query(array_diff_key($_GET,['category'=>''])) ?>" class="filter-pill <?= $category_filter===$cat['slug']?'active':'' ?>"><?= htmlspecialchars($cat['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="filter-sheet-section">
            <div class="filter-sheet-label">Harga</div>
            <form method="GET">
                <?php foreach ($_GET as $k => $v): if (in_array($k,['min_price','max_price'])) continue; ?>
                <input type="hidden" name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>">
                <?php endforeach; ?>
                <div class="filter-price-row">
                    <input type="number" name="min_price" placeholder="Min" value="<?= htmlspecialchars($min_price) ?>">
                    <span>–</span>
                    <input type="number" name="max_price" placeholder="Max" value="<?= htmlspecialchars($max_price) ?>">
                </div>
                <button type="submit" class="filter-apply-btn">Terapkan</button>
            </form>
        </div>
    </div>
</div>

<div class="products-layout">
    <aside class="filters-sidebar">
        <div class="filter-section">
            <h3 class="filter-title">Gender</h3>
            <div class="filter-option">
                <a href="?<?php echo http_build_query(array_diff_key($_GET, ['gender' => ''])); ?>"
                   class="<?php echo empty($gender_filter) ? 'active' : ''; ?>">Semua Gender</a>
            </div>
            <div class="filter-option">
                <a href="?gender=women&<?php echo http_build_query(array_diff_key($_GET, ['gender' => ''])); ?>"
                   class="<?php echo $gender_filter === 'women' ? 'active' : ''; ?>">👗 Women (Wanita)</a>
            </div>
            <div class="filter-option">
                <a href="?gender=men&<?php echo http_build_query(array_diff_key($_GET, ['gender' => ''])); ?>"
                   class="<?php echo $gender_filter === 'men' ? 'active' : ''; ?>">👔 Men (Pria)</a>
            </div>
            <div class="filter-option">
                <a href="?gender=unisex&<?php echo http_build_query(array_diff_key($_GET, ['gender' => ''])); ?>"
                   class="<?php echo $gender_filter === 'unisex' ? 'active' : ''; ?>">👫 Unisex (Pria & Wanita)</a>
            </div>
        </div>

        <div class="filter-section">
            <h3 class="filter-title">Categories</h3>
            <div class="filter-option">
                <a href="?<?php echo http_build_query(array_diff_key($_GET, ['category' => ''])); ?>"
                   class="<?php echo empty($category_filter) ? 'active' : ''; ?>">All Categories</a>
            </div>
            <?php foreach ($categories as $category): ?>
                <div class="filter-option">
                    <a href="?category=<?php echo $category['slug']; ?>&<?php echo http_build_query(array_diff_key($_GET, ['category' => ''])); ?>"
                       class="<?php echo $category_filter === $category['slug'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($category['name']); ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="filter-section">
            <h3 class="filter-title">Price Range</h3>
            <form method="GET">
                <?php foreach ($_GET as $key => $value): ?>
                    <?php if ($key !== 'min_price' && $key !== 'max_price'): ?>
                        <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <input type="number" name="min_price" placeholder="Min" class="filter-input" value="<?php echo htmlspecialchars($min_price); ?>">
                <input type="number" name="max_price" placeholder="Max" class="filter-input" value="<?php echo htmlspecialchars($max_price); ?>">
                <button type="submit" style="width: 100%; padding: 10px; background: var(--charcoal); color: var(--white); border: none; border-radius: 4px; cursor: pointer; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Apply</button>
            </form>
        </div>

        <?php if (!empty($sizes)): ?>
        <div class="filter-section">
            <h3 class="filter-title">Size</h3>
            <div class="filter-option">
                <a href="?<?php echo http_build_query(array_diff_key($_GET, ['size' => ''])); ?>"
                   class="<?php echo empty($size_filter) ? 'active' : ''; ?>">All Sizes</a>
            </div>
            <?php foreach ($sizes as $size): ?>
                <div class="filter-option">
                    <a href="?size=<?php echo $size; ?>&<?php echo http_build_query(array_diff_key($_GET, ['size' => ''])); ?>"
                       class="<?php echo $size_filter === $size ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($size); ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </aside>

    <div>
        <div class="products-header">
            <div class="products-count">
                <?php echo count($products); ?> Products
            </div>

            <form method="GET" id="sortForm">
                <?php foreach ($_GET as $key => $value): ?>
                    <?php if ($key !== 'sort'): ?>
                        <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <select name="sort" class="sort-select" onchange="document.getElementById('sortForm').submit()">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="bestseller" <?php echo $sort === 'bestseller' ? 'selected' : ''; ?>>Best Sellers</option>
                </select>
            </form>
        </div>

        <?php if (empty($products)): ?>
            <div class="no-products">
                <p>No products found matching your criteria.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product):
                    $is_out_of_stock = ($product['total_stock'] <= 0);
                ?>
                    <a href="/pages/product-detail.php?slug=<?php echo $product['slug']; ?>"
                       class="product-card <?php echo $is_out_of_stock ? 'out-of-stock' : ''; ?>">
                        <div style="position: relative;">
                            <img src="<?php echo $product['image'] ? UPLOAD_URL . $product['image'] : 'https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=600'; ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="product-image"
                                 loading="lazy"
                                 width="400"
                                 height="533">
                            <?php if ($is_out_of_stock): ?>
                                <div class="product-badge out-of-stock">Out of Stock</div>
                            <?php elseif ($product['is_new_collection']): ?>
                                <div class="product-badge">New</div>
                            <?php elseif ($product['is_best_seller']): ?>
                                <div class="product-badge" style="background: var(--latte); color: var(--charcoal);">Bestseller</div>
                            <?php endif; ?>
                        </div>
                        <div class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></div>
                        <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>

                        <?php if (!empty($product['available_sizes'])): ?>
                            <div class="product-sizes">
                                <?php foreach ($product['available_sizes'] as $size): ?>
                                    <span class="size-badge"><?php echo htmlspecialchars($size); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div style="padding: 0 14px 14px; display: flex; flex-direction: column; gap: 4px;">
                            <?php if ($product['discount_percent'] > 0): ?>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span class="product-price"><?php echo formatPrice(calculateDiscount($product['price'], $product['discount_percent'])); ?></span>
                                        <span style="background: #EF4444; color: white; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: 700;">-<?php echo $product['discount_percent']; ?>%</span>
                                    </div>
                                    <span class="product-price discount" style="font-size: 13px;"><?php echo formatPrice($product['price']); ?></span>
                                </div>
                            <?php else: ?>
                                <span class="product-price"><?php echo formatPrice($product['price']); ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleMobileFilter() {
    var sheet = document.getElementById('mobileFilterSheet');
    var overlay = document.getElementById('mobileFilterOverlay');
    if (!sheet) return;
    if (sheet.classList.contains('open')) {
        closeMobileFilter();
    } else {
        sheet.classList.add('open');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}
function closeMobileFilter() {
    var sheet = document.getElementById('mobileFilterSheet');
    var overlay = document.getElementById('mobileFilterOverlay');
    if (!sheet) return;
    sheet.classList.remove('open');
    overlay.classList.remove('show');
    document.body.style.overflow = '';
}
document.addEventListener('DOMContentLoaded', function() {
    // Auto-close after selecting a filter pill
    document.querySelectorAll('.filter-pill').forEach(function(pill) {
        pill.addEventListener('click', function() {
            setTimeout(closeMobileFilter, 150);
        });
    });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeMobileFilter();
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
