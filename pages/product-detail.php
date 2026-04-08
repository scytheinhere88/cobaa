<?php
require_once __DIR__ . '/../config.php';

// Language Setup
$current_lang = $_SESSION['lang'] ?? 'id';

// Translation Arrays
$translations = [
    'id' => [
        // Related Products Section
        'related_title' => 'Produk Serupa',
        'related_subtitle' => 'Rekomendasi produk dari kategori',
        'view_all' => 'Lihat Semua',

        // Best Sellers Section
        'bestseller_title' => 'Best Sellers',
        'bestseller_subtitle' => 'Produk favorit pelanggan kami',
        'bestseller_badge' => 'BEST SELLER',

        // New Arrivals Section
        'new_arrivals_title' => 'Koleksi Terbaru',
        'new_arrivals_subtitle' => 'Produk baru yang baru saja rilis',
        'view_collection' => 'Lihat Koleksi',
        'new_badge' => 'NEW',

        // Common
        'sale_badge' => 'SALE',
        'product' => 'Produk'
    ],
    'en' => [
        // Related Products Section
        'related_title' => 'Similar Products',
        'related_subtitle' => 'Recommendations from',
        'view_all' => 'View All',

        // Best Sellers Section
        'bestseller_title' => 'Best Sellers',
        'bestseller_subtitle' => 'Our customers\' favorite products',
        'bestseller_badge' => 'BEST SELLER',

        // New Arrivals Section
        'new_arrivals_title' => 'New Collection',
        'new_arrivals_subtitle' => 'Fresh products just launched',
        'view_collection' => 'View Collection',
        'new_badge' => 'NEW',

        // Common
        'sale_badge' => 'SALE',
        'product' => 'Product'
    ]
];

// Get translations for current language
$t = $translations[$current_lang];

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect('/pages/all-products.php');
}

$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug, c.size_guide
                       FROM products p
                       LEFT JOIN categories c ON p.category_id = c.id
                       WHERE p.slug = ? AND p.is_active = 1");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    redirect('/pages/all-products.php');
}

$stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC");
$stmt->execute([$product['id']]);
$images = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY size, color");
$stmt->execute([$product['id']]);
$variants = $stmt->fetchAll();

$colors = array_values(array_unique(array_filter(array_column($variants, 'color'))));
$sizes = array_values(array_unique(array_filter(array_column($variants, 'size'))));

// Get reviews from new system
require_once __DIR__ . '/../includes/review-helper.php';
$reviews = getProductReviews($product['id'], 20);
$reviewStats = getReviewStats($product['id']);

$avg_rating = $product['average_rating'] ?? 0;
$total_reviews = $product['total_reviews'] ?? 0;

// Get related products from same category (8 products)
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug,
                       COALESCE(pi.image_path, p.image) as image
                       FROM products p
                       LEFT JOIN categories c ON p.category_id = c.id
                       LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                       WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
                       ORDER BY RAND()
                       LIMIT 8");
$stmt->execute([$product['category_id'], $product['id']]);
$related_products = $stmt->fetchAll();

// Get best sellers (different from current product and related)
$related_ids = array_column($related_products, 'id');
$related_ids[] = $product['id'];
$placeholders = str_repeat('?,', count($related_ids) - 1) . '?';

$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug,
                       COALESCE(pi.image_path, p.image) as image
                       FROM products p
                       LEFT JOIN categories c ON p.category_id = c.id
                       LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                       WHERE p.id NOT IN ($placeholders) AND p.is_active = 1 AND p.is_best_seller = 1
                       ORDER BY RAND()
                       LIMIT 4");
$stmt->execute($related_ids);
$bestseller_products = $stmt->fetchAll();

// Get new arrivals (different from above)
$all_shown_ids = array_merge($related_ids, array_column($bestseller_products, 'id'));
$placeholders2 = str_repeat('?,', count($all_shown_ids) - 1) . '?';

$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug,
                       COALESCE(pi.image_path, p.image) as image
                       FROM products p
                       LEFT JOIN categories c ON p.category_id = c.id
                       LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                       WHERE p.id NOT IN ($placeholders2) AND p.is_active = 1 AND p.is_new = 1
                       ORDER BY p.created_at DESC
                       LIMIT 4");
$stmt->execute($all_shown_ids);
$new_arrivals = $stmt->fetchAll();

$final_price = calculateDiscount($product['price'], $product['discount_percent']);

// Load SEO helper
require_once __DIR__ . '/../includes/seo-helper.php';

// ============================================
// ADVANCED SEO OPTIMIZATION (2026 OPTIMIZED)
// ============================================
$page_title = generateProductSeoTitle($product);
$page_description = generateProductSeoDescription($product);
$page_keywords = generateProductSeoKeywords($product);
$og_type = 'product';
$og_image = $images[0]['image_path'] ?? $product['image_path'] ?? null;

include __DIR__ . '/../includes/header.php';

// ============================================
// JSON-LD STRUCTURED DATA
// ============================================
// Product Schema
generateProductSchema($product, $images);

// Breadcrumb Schema
generateBreadcrumbSchema([
    'Home' => '/',
    'Produk' => '/pages/all-products.php',
    $product['category_name'] ?? 'Kategori' => '/pages/all-products.php?category=' . ($product['category_slug'] ?? ''),
    $product['name'] => null  // Current page
]);
?>

<style>
    .product-detail-layout {
        max-width: 1400px;
        margin: 0 auto;
        padding: 80px 40px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 80px;
    }

    .product-gallery {
        position: sticky;
        top: 120px;
        height: fit-content;
    }

    .main-image {
        width: 100%;
        aspect-ratio: 3/4;
        object-fit: cover;
        margin-bottom: 20px;
        background: var(--cream);
    }

    .thumbnail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
        gap: 12px;
    }

    .thumbnail {
        width: 100%;
        aspect-ratio: 1;
        object-fit: cover;
        cursor: pointer;
        border: 2px solid transparent;
        transition: border-color 0.3s;
    }

    .thumbnail:hover,
    .thumbnail.active {
        border-color: var(--charcoal);
    }

    .product-info {
        padding-top: 20px;
    }

    .breadcrumb {
        font-size: 13px;
        color: var(--grey);
        margin-bottom: 20px;
    }

    .breadcrumb a {
        color: var(--grey);
        text-decoration: none;
    }

    .breadcrumb a:hover {
        color: var(--charcoal);
    }

    .product-title {
        font-family: 'Playfair Display', serif;
        font-size: 42px;
        margin-bottom: 16px;
        line-height: 1.2;
    }

    .product-rating {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
        font-size: 14px;
    }

    .stars {
        color: var(--latte);
    }

    .product-price-section {
        margin-bottom: 40px;
        padding-bottom: 40px;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }

    .current-price {
        font-size: 32px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .original-price {
        font-size: 20px;
        color: var(--grey);
        text-decoration: line-through;
        margin-right: 12px;
    }

    .discount-badge {
        display: inline-block;
        background: #C41E3A;
        color: var(--white);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
    }

    .variant-section {
        margin-bottom: 32px;
    }

    .variant-label {
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 16px;
        display: block;
    }

    .variant-options {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .variant-option {
        padding: 12px 24px;
        border: 1px solid rgba(0,0,0,0.2);
        background: var(--white);
        cursor: pointer;
        transition: all 0.3s;
        font-size: 14px;
    }

    .variant-option:hover {
        border-color: var(--charcoal);
    }

    .variant-option.selected {
        background: var(--charcoal);
        color: var(--white);
        border-color: var(--charcoal);
    }

    .variant-option.disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }

    .quantity-selector {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 32px;
    }

    .qty-btn {
        width: 40px;
        height: 40px;
        border: 1px solid rgba(0,0,0,0.2);
        background: var(--white);
        cursor: pointer;
        font-size: 18px;
        transition: background 0.3s;
    }

    .qty-btn:hover {
        background: var(--cream);
    }

    .qty-input {
        width: 60px;
        height: 40px;
        text-align: center;
        border: 1px solid rgba(0,0,0,0.2);
        font-size: 16px;
        font-weight: 600;
    }

    .add-to-cart-btn {
        width: 100%;
        padding: 18px;
        background: var(--charcoal);
        color: var(--white);
        border: none;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 1px;
        text-transform: uppercase;
        cursor: pointer;
        transition: all 0.3s;
        margin-bottom: 16px;
    }

    .add-to-cart-btn:hover {
        background: var(--latte);
        color: var(--charcoal);
    }

    .product-description {
        margin-top: 60px;
        padding-top: 60px;
        border-top: 1px solid rgba(0,0,0,0.08);
    }

    .description-tabs {
        display: flex;
        gap: 40px;
        margin-bottom: 40px;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }

    .tab-btn {
        padding: 16px 0;
        background: none;
        border: none;
        font-size: 16px;
        font-weight: 500;
        cursor: pointer;
        border-bottom: 2px solid transparent;
        transition: border-color 0.3s;
    }

    .tab-btn.active {
        border-bottom-color: var(--charcoal);
    }

    .tab-content {
        display: none;
        line-height: 1.8;
        color: var(--grey);
    }

    .tab-content.active {
        display: block;
    }

    .review-item {
        padding: 30px 0;
        border-bottom: 1px solid rgba(0,0,0,0.08);
    }

    .review-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .reviewer-name {
        font-weight: 600;
    }

    .review-date {
        font-size: 13px;
        color: var(--grey);
    }

    .review-body {
        color: var(--grey);
        line-height: 1.7;
    }

    .related-section {
        max-width: 1400px;
        margin: 80px auto;
        padding: 0 40px;
    }

    .section-title {
        font-family: 'Playfair Display', serif;
        font-size: 36px;
        text-align: center;
        margin-bottom: 60px;
    }

    .product-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 30px;
    }

    @media (max-width: 968px) {
        .product-detail-layout {
            grid-template-columns: 1fr;
            gap: 40px;
            padding: 40px 24px;
        }

        .product-gallery {
            position: static;
        }

        .product-title {
            font-size: 32px;
        }

        .product-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<div class="product-detail-layout">
    <div class="product-gallery">
        <?php
        // Determine main image source with proper fallback
        $main_image_src = 'https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=800';
        if (!empty($images)) {
            $main_image_src = UPLOAD_URL . $images[0]['image_path'];
        } elseif (!empty($product['image'])) {
            $main_image_src = UPLOAD_URL . $product['image'];
        }
        ?>
        <img src="<?php echo $main_image_src; ?>"
             alt="<?php echo htmlspecialchars($product['name']); ?>"
             class="main-image"
             id="mainImage"
             loading="eager"
             fetchpriority="high"
             decoding="sync"
             width="800"
             height="1067">

        <?php if (count($images) > 1): ?>
        <div class="thumbnail-grid">
            <?php foreach ($images as $index => $image): ?>
                <img src="<?php echo UPLOAD_URL . $image['image_path']; ?>"
                     alt="Thumbnail <?php echo $index + 1; ?>"
                     class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>"
                     onclick="changeMainImage(this, '<?php echo UPLOAD_URL . $image['image_path']; ?>')"
                     loading="lazy"
                     decoding="async"
                     width="100"
                     height="133">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="product-info">
        <div class="breadcrumb">
            <a href="/index.php">Home</a> /
            <a href="/pages/all-products.php">Products</a> /
            <a href="/pages/all-products.php?category=<?php echo $product['category_slug']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a>
        </div>

        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px; flex-wrap: wrap;">
            <h1 class="product-title" style="margin: 0;"><?php echo htmlspecialchars($product['name']); ?></h1>
            <?php if ($product['is_new']): ?>
                <span style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;">NEW</span>
            <?php endif; ?>
            <?php if ($product['discount_percent'] > 0): ?>
                <span style="background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;">SALE</span>
            <?php endif; ?>
            <?php if ($product['is_best_seller']): ?>
                <span style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;">★ BEST SELLER</span>
            <?php endif; ?>
        </div>

        <?php if (!empty($reviews)): ?>
        <div class="product-rating">
            <span class="stars">
                <?php
                $full_stars = floor($avg_rating);
                for ($i = 0; $i < $full_stars; $i++) echo '★';
                for ($i = $full_stars; $i < 5; $i++) echo '☆';
                ?>
            </span>
            <span><?php echo number_format($avg_rating, 1); ?> (<?php echo count($reviews); ?> reviews)</span>
        </div>
        <?php endif; ?>

        <div class="product-price-section">
            <?php if ($product['discount_percent'] > 0): ?>
                <div>
                    <span class="original-price"><?php echo formatPrice($product['price']); ?></span>
                    <span class="discount-badge">-<?php echo $product['discount_percent']; ?>%</span>
                </div>
                <div class="current-price"><?php echo formatPrice($final_price); ?></div>
            <?php else: ?>
                <div class="current-price"><?php echo formatPrice($product['price']); ?></div>
            <?php endif; ?>
        </div>

        <?php if ($product['short_description']): ?>
            <p style="margin-bottom: 32px; line-height: 1.7; color: var(--grey);">
                <?php echo nl2br(htmlspecialchars($product['short_description'])); ?>
            </p>
        <?php endif; ?>

        <form id="addToCartForm" onsubmit="return handleAddToCart(event)">
            <?= csrfField() ?>
            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
            <input type="hidden" name="variant_id" id="variantIdInput">

            <?php if (!empty($colors)): ?>
            <div class="variant-section">
                <label class="variant-label">Color</label>
                <div class="variant-options">
                    <?php foreach ($colors as $color): ?>
                        <button type="button" class="variant-option" data-variant="color" data-value="<?php echo htmlspecialchars($color); ?>">
                            <?php echo htmlspecialchars($color); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($sizes)): ?>
            <div class="variant-section">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label class="variant-label">Size</label>
                    <?php if (!empty($product['size_guide'])): ?>
                        <button type="button" onclick="openSizeGuide()" style="background: none; border: none; color: var(--charcoal); text-decoration: underline; cursor: pointer; font-size: 13px; padding: 0;">
                            📏 Size Guide
                        </button>
                    <?php endif; ?>
                </div>
                <div class="variant-options">
                    <?php foreach ($sizes as $size): ?>
                        <button type="button" class="variant-option" data-variant="size" data-value="<?php echo htmlspecialchars($size); ?>">
                            <?php echo htmlspecialchars($size); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="quantity-selector">
                <span class="variant-label">Quantity</span>
                <button type="button" class="qty-btn" onclick="changeQty(-1)">-</button>
                <input type="number" name="qty" id="qtyInput" class="qty-input" value="1" min="1" max="10" readonly>
                <button type="button" class="qty-btn" onclick="changeQty(1)">+</button>
            </div>

            <div id="stockDisplay" style="display:none;padding:6px 12px;background:#fef9c3;color:#92400e;font-size:12px;font-weight:600;border-radius:6px;margin-bottom:12px;"></div>
            <button type="submit" class="add-to-cart-btn" id="addToCartBtn">Add to Cart</button>
        </form>

        <div style="text-align: center; padding: 24px; background: var(--cream); border-radius: 8px; margin-top: 32px;">
            <p style="font-size: 14px; margin-bottom: 8px;">✓ Free shipping on orders over Rp 500.000</p>
            <p style="font-size: 14px; margin-bottom: 8px;">✓ Easy returns within 14 days</p>
            <p style="font-size: 14px;">✓ Authentic guarantee</p>
        </div>

        <div class="product-description">
            <div class="description-tabs">
                <button class="tab-btn active" onclick="switchTab('description')">Description</button>
                <button class="tab-btn" onclick="switchTab('reviews')">Reviews (<?php echo $total_reviews; ?>)</button>
            </div>

            <div id="description" class="tab-content active">
                <?php
                // Display description with fallback to short_description if empty
                $description = $product['description'] ?? $product['short_description'] ?? 'Tidak ada deskripsi tersedia.';
                echo nl2br(htmlspecialchars($description));
                ?>
            </div>

            <div id="reviews" class="tab-content">
                <!-- Review Stats Summary -->
                <?php if ($total_reviews > 0): ?>
                <div style="background: linear-gradient(135deg, #F9FAFB 0%, #FFFFFF 100%); padding: 32px; border-radius: 16px; margin-bottom: 32px; border: 1px solid #E5E7EB;">
                    <div style="display: grid; grid-template-columns: 200px 1fr; gap: 32px; align-items: center;">
                        <div style="text-align: center;">
                            <div style="font-size: 64px; font-weight: 700; color: #1F2937; margin-bottom: 8px;">
                                <?php echo number_format($avg_rating, 1); ?>
                            </div>
                            <div style="font-size: 28px; color: #FBBF24; margin-bottom: 8px;">
                                <?php 
                                for ($i = 0; $i < floor($avg_rating); $i++) echo '★';
                                if ($avg_rating - floor($avg_rating) >= 0.5) echo '★';
                                for ($i = ceil($avg_rating); $i < 5; $i++) echo '☆';
                                ?>
                            </div>
                            <div style="font-size: 14px; color: #6B7280;">
                                Based on <?php echo $total_reviews; ?> review<?php echo $total_reviews > 1 ? 's' : ''; ?>
                            </div>
                        </div>
                        
                        <div>
                            <?php
                            $ratingPercentages = [
                                5 => $reviewStats['total'] > 0 ? round(($reviewStats['five_star'] / $reviewStats['total']) * 100) : 0,
                                4 => $reviewStats['total'] > 0 ? round(($reviewStats['four_star'] / $reviewStats['total']) * 100) : 0,
                                3 => $reviewStats['total'] > 0 ? round(($reviewStats['three_star'] / $reviewStats['total']) * 100) : 0,
                                2 => $reviewStats['total'] > 0 ? round(($reviewStats['two_star'] / $reviewStats['total']) * 100) : 0,
                                1 => $reviewStats['total'] > 0 ? round(($reviewStats['one_star'] / $reviewStats['total']) * 100) : 0,
                            ];
                            
                            foreach ($ratingPercentages as $stars => $percentage):
                            ?>
                                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                                    <span style="font-size: 14px; font-weight: 600; width: 60px;"><?php echo $stars; ?> ★</span>
                                    <div style="flex: 1; height: 8px; background: #E5E7EB; border-radius: 4px; overflow: hidden;">
                                        <div style="height: 100%; background: linear-gradient(90deg, #FBBF24 0%, #F59E0B 100%); width: <?php echo $percentage; ?>%;"></div>
                                    </div>
                                    <span style="font-size: 13px; color: #6B7280; width: 40px; text-align: right;"><?php echo $percentage; ?>%</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Reviews List -->
                <?php if (empty($reviews)): ?>
                    <div style="text-align: center; padding: 60px 20px; background: #F9FAFB; border-radius: 12px;">
                        <div style="font-size: 64px; margin-bottom: 16px;">⭐</div>
                        <h3 style="font-size: 20px; margin-bottom: 8px;">Belum Ada Review</h3>
                        <p style="color: #6B7280; font-size: 15px;">Jadilah yang pertama memberikan review untuk produk ini!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div style="padding: 24px; border: 1px solid #E5E7EB; border-radius: 12px; margin-bottom: 16px; background: white;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                        <span style="font-weight: 600; font-size: 15px; color: #1F2937;">
                                            <?php echo htmlspecialchars($review['reviewer_name']); ?>
                                        </span>
                                        <?php if ($review['is_verified_purchase']): ?>
                                            <span style="background: #D1FAE5; color: #065F46; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                                ✓ Verified
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($review['created_by_admin']): ?>
                                            <span style="background: #DBEAFE; color: #1E40AF; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                                Admin
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div style="color: #FBBF24; font-size: 16px;">
                                            <?php 
                                            for ($i = 0; $i < $review['rating']; $i++) echo '★';
                                            for ($i = $review['rating']; $i < 5; $i++) echo '☆';
                                            ?>
                                        </div>
                                        <span style="font-size: 13px; color: #6B7280;">
                                            <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="color: #374151; line-height: 1.7; margin-bottom: 16px;">
                                <?php echo nl2br(htmlspecialchars($review['review_text'])); ?>
                            </div>
                            
                            <?php if (!empty($review['media'])): ?>
                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 12px; margin-top: 16px;">
                                    <?php foreach ($review['media'] as $media): ?>
                                        <?php if ($media['media_type'] === 'image'): ?>
                                            <img src="<?php echo htmlspecialchars($media['file_path']); ?>" 
                                                 alt="Review" 
                                                 onclick="openImageModal(this.src)"
                                                 style="width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 8px; cursor: pointer; transition: transform 0.2s;"
                                                 onmouseover="this.style.transform='scale(1.05)'"
                                                 onmouseout="this.style.transform='scale(1)'">
                                        <?php else: ?>
                                            <video src="<?php echo htmlspecialchars($media['file_path']); ?>" 
                                                   controls 
                                                   style="width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 8px;">
                                            </video>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($related_products)): ?>
<section class="related-section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 60px;">
        <div>
            <h2 class="section-title" style="margin-bottom: 8px;"><?php echo htmlspecialchars($t['related_title']); ?></h2>
            <p style="color: var(--grey); font-size: 14px; margin: 0;"><?php echo htmlspecialchars($t['related_subtitle']); ?> <?php echo htmlspecialchars($product['category_name']); ?></p>
        </div>
        <a href="/pages/all-products.php?category=<?php echo $product['category_slug']; ?>"
           style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; background: var(--charcoal); color: var(--white); text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; transition: all 0.3s;"
           onmouseover="this.style.background='var(--latte)'; this.style.color='var(--charcoal)';"
           onmouseout="this.style.background='var(--charcoal)'; this.style.color='var(--white)';">
            <?php echo htmlspecialchars($t['view_all']); ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>
    <div class="product-grid">
        <?php foreach ($related_products as $related):
            $related_final_price = calculateDiscount($related['price'], $related['discount_percent']);
        ?>
            <a href="/pages/product-detail.php?slug=<?php echo $related['slug']; ?>" style="text-decoration: none; color: inherit; transition: transform 0.3s;" onmouseover="this.style.transform='translateY(-8px)'" onmouseout="this.style.transform='translateY(0)'">
                <div style="position: relative;">
                    <img src="<?php echo $related['image'] ? UPLOAD_URL . $related['image'] : 'https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=400'; ?>"
                         alt="<?php echo htmlspecialchars($related['name']); ?>"
                         style="width: 100%; aspect-ratio: 3/4; object-fit: cover; margin-bottom: 16px; background: var(--cream); border-radius: 8px;">
                    <?php if ($related['is_new']): ?>
                        <span style="position: absolute; top: 12px; left: 12px; background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;"><?php echo htmlspecialchars($t['new_badge']); ?></span>
                    <?php elseif ($related['discount_percent'] > 0): ?>
                        <span style="position: absolute; top: 12px; left: 12px; background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;"><?php echo htmlspecialchars($t['sale_badge']); ?></span>
                    <?php endif; ?>
                </div>
                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--grey); margin-bottom: 8px;">
                    <?php echo htmlspecialchars($related['category_name'] ?? $t['product']); ?>
                </div>
                <h3 style="font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 12px; font-weight: 500; line-height: 1.3;">
                    <?php echo htmlspecialchars($related['name']); ?>
                </h3>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <?php if ($related['discount_percent'] > 0): ?>
                        <span style="font-size: 16px; font-weight: 600; color: var(--charcoal);"><?php echo formatPrice($related_final_price); ?></span>
                        <span style="font-size: 14px; color: var(--grey); text-decoration: line-through;"><?php echo formatPrice($related['price']); ?></span>
                        <span style="background: #EF4444; color: white; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: 700;">-<?php echo $related['discount_percent']; ?>%</span>
                    <?php else: ?>
                        <span style="font-size: 16px; font-weight: 600;"><?php echo formatPrice($related['price']); ?></span>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Best Sellers Section -->
<?php if (!empty($bestseller_products)): ?>
<section class="related-section" style="background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%); padding: 80px 0; margin: 80px 0;">
    <div style="max-width: 1400px; margin: 0 auto; padding: 0 40px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 60px;">
            <div>
                <h2 class="section-title" style="margin-bottom: 8px;">🔥 <?php echo htmlspecialchars($t['bestseller_title']); ?></h2>
                <p style="color: #92400E; font-size: 14px; margin: 0; font-weight: 500;"><?php echo htmlspecialchars($t['bestseller_subtitle']); ?></p>
            </div>
            <a href="/pages/all-products.php?sort=popular"
               style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; background: var(--charcoal); color: var(--white); text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; transition: all 0.3s;"
               onmouseover="this.style.background='#92400E'; this.style.transform='scale(1.05)';"
               onmouseout="this.style.background='var(--charcoal)'; this.style.transform='scale(1)';">
                <?php echo htmlspecialchars($t['view_all']); ?>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 32px;">
            <?php foreach ($bestseller_products as $product_item):
                $item_final_price = calculateDiscount($product_item['price'], $product_item['discount_percent']);
            ?>
                <a href="/pages/product-detail.php?slug=<?php echo $product_item['slug']; ?>"
                   style="text-decoration: none; color: inherit; transition: all 0.3s; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08);"
                   onmouseover="this.style.transform='translateY(-12px)'; this.style.boxShadow='0 12px 24px rgba(0,0,0,0.15)';"
                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.08)';">
                    <div style="position: relative;">
                        <img src="<?php echo $product_item['image'] ? UPLOAD_URL . $product_item['image'] : 'https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=400'; ?>"
                             alt="<?php echo htmlspecialchars($product_item['name']); ?>"
                             style="width: 100%; aspect-ratio: 3/4; object-fit: cover; background: var(--cream);">
                        <span style="position: absolute; top: 12px; left: 12px; background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; box-shadow: 0 4px 12px rgba(245,158,11,0.4);">⭐ <?php echo htmlspecialchars($t['bestseller_badge']); ?></span>
                        <?php if ($product_item['discount_percent'] > 0): ?>
                            <span style="position: absolute; top: 12px; right: 12px; background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); color: white; padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 700;">-<?php echo $product_item['discount_percent']; ?>%</span>
                        <?php endif; ?>
                    </div>
                    <div style="padding: 20px;">
                        <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--grey); margin-bottom: 8px;">
                            <?php echo htmlspecialchars($product_item['category_name'] ?? $t['product']); ?>
                        </div>
                        <h3 style="font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 12px; font-weight: 500; line-height: 1.3; color: var(--charcoal);">
                            <?php echo htmlspecialchars($product_item['name']); ?>
                        </h3>
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <?php if ($product_item['discount_percent'] > 0): ?>
                                <span style="font-size: 18px; font-weight: 700; color: #EF4444;"><?php echo formatPrice($item_final_price); ?></span>
                                <span style="font-size: 14px; color: var(--grey); text-decoration: line-through;"><?php echo formatPrice($product_item['price']); ?></span>
                            <?php else: ?>
                                <span style="font-size: 18px; font-weight: 700; color: var(--charcoal);"><?php echo formatPrice($product_item['price']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- New Arrivals Section -->
<?php if (!empty($new_arrivals)): ?>
<section class="related-section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 60px;">
        <div>
            <h2 class="section-title" style="margin-bottom: 8px;">✨ <?php echo htmlspecialchars($t['new_arrivals_title']); ?></h2>
            <p style="color: var(--grey); font-size: 14px; margin: 0;"><?php echo htmlspecialchars($t['new_arrivals_subtitle']); ?></p>
        </div>
        <a href="/pages/new-collection.php"
           style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: var(--white); text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; transition: all 0.3s; box-shadow: 0 4px 12px rgba(16,185,129,0.3);"
           onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 8px 20px rgba(16,185,129,0.4)';"
           onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='0 4px 12px rgba(16,185,129,0.3)';">
            <?php echo htmlspecialchars($t['view_collection']); ?>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 32px;">
        <?php foreach ($new_arrivals as $new_product):
            $new_final_price = calculateDiscount($new_product['price'], $new_product['discount_percent']);
        ?>
            <a href="/pages/product-detail.php?slug=<?php echo $new_product['slug']; ?>"
               style="text-decoration: none; color: inherit; transition: all 0.3s; position: relative;"
               onmouseover="this.style.transform='translateY(-8px)';"
               onmouseout="this.style.transform='translateY(0)';">
                <div style="position: relative; overflow: hidden; border-radius: 12px;">
                    <img src="<?php echo $new_product['image'] ? UPLOAD_URL . $new_product['image'] : 'https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=400'; ?>"
                         alt="<?php echo htmlspecialchars($new_product['name']); ?>"
                         style="width: 100%; aspect-ratio: 3/4; object-fit: cover; background: var(--cream); transition: transform 0.5s;"
                         onmouseover="this.style.transform='scale(1.1)';"
                         onmouseout="this.style.transform='scale(1)';">
                    <span style="position: absolute; top: 12px; left: 12px; background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; box-shadow: 0 4px 12px rgba(16,185,129,0.4);">✨ <?php echo htmlspecialchars($t['new_badge']); ?></span>
                    <?php if ($new_product['discount_percent'] > 0): ?>
                        <span style="position: absolute; top: 12px; right: 12px; background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); color: white; padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 700;">-<?php echo $new_product['discount_percent']; ?>%</span>
                    <?php endif; ?>
                </div>
                <div style="padding-top: 16px;">
                    <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--grey); margin-bottom: 8px;">
                        <?php echo htmlspecialchars($new_product['category_name'] ?? $t['product']); ?>
                    </div>
                    <h3 style="font-family: 'Playfair Display', serif; font-size: 18px; margin-bottom: 12px; font-weight: 500; line-height: 1.3;">
                        <?php echo htmlspecialchars($new_product['name']); ?>
                    </h3>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <?php if ($new_product['discount_percent'] > 0): ?>
                            <span style="font-size: 18px; font-weight: 700; color: var(--charcoal);"><?php echo formatPrice($new_final_price); ?></span>
                            <span style="font-size: 14px; color: var(--grey); text-decoration: line-through;"><?php echo formatPrice($new_product['price']); ?></span>
                        <?php else: ?>
                            <span style="font-size: 18px; font-weight: 700;"><?php echo formatPrice($new_product['price']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<script>
    const variants = <?php echo json_encode($variants); ?>;
    let selectedColor = null;
    let selectedSize = null;

    function changeMainImage(thumbnail, src) {
        document.getElementById('mainImage').src = src;
        document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
        thumbnail.classList.add('active');
    }

    function changeQty(delta) {
        const input = document.getElementById('qtyInput');
        const newValue = parseInt(input.value) + delta;
        if (newValue >= 1 && newValue <= 10) {
            input.value = newValue;
        }
    }

    function switchTab(tabId) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

        event.target.classList.add('active');
        document.getElementById(tabId).classList.add('active');
    }

    document.querySelectorAll('.variant-option').forEach(option => {
        option.addEventListener('click', function() {
            const variantType = this.dataset.variant;
            const value = this.dataset.value;

            this.parentElement.querySelectorAll('.variant-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            this.classList.add('selected');

            if (variantType === 'color') {
                selectedColor = value;
                updateAvailableSizes(); // update AFTER setting color
            } else if (variantType === 'size') {
                selectedSize = value;
            }

            // Reset size if not available for new color
            if (selectedSize && !variants.some(v => v.color === selectedColor && v.size === selectedSize)) {
                selectedSize = null;
                document.querySelectorAll('[data-variant="size"]').forEach(b => b.classList.remove('selected'));
            }
            updateVariantId();
        });
    });

    function updateAvailableSizes() {
        // Gray out sizes that don't have a variant for the selected color
        document.querySelectorAll('[data-variant="size"]').forEach(btn => {
            const sz = btn.dataset.value;
            const exists = variants.some(v =>
                (!selectedColor || v.color === selectedColor) && v.size === sz
            );
            btn.disabled = !exists;
            btn.style.opacity = exists ? '1' : '0.3';
            btn.style.cursor  = exists ? 'pointer' : 'not-allowed';
            btn.style.textDecoration = exists ? 'none' : 'line-through';
        });
    }

        function updateVariantId() {
        // Reset variant ID first
        document.getElementById('variantIdInput').value = '';
        
        if (!selectedColor && !selectedSize) return;

        const matchingVariant = variants.find(v => {
            const colorMatch = !selectedColor || v.color === selectedColor;
            const sizeMatch  = !selectedSize  || v.size  === selectedSize;
            return colorMatch && sizeMatch;
        });

        if (matchingVariant) {
            document.getElementById('variantIdInput').value = matchingVariant.id;
            // Show stock warning if low
            updateStockDisplay(matchingVariant);
        } else {
            // No exact match - clear variant so add-to-cart is blocked
            document.getElementById('variantIdInput').value = '';
        }
    }

    function updateStockDisplay(variant) {
        const stockEl = document.getElementById('stockDisplay');
        if (!stockEl) return;
        if (variant.stock > 0 && variant.stock <= 5) {
            stockEl.textContent = '⚠️ Sisa ' + variant.stock + ' stok';
            stockEl.style.display = 'inline-block';
        } else if (variant.stock === 0) {
            stockEl.textContent = '✗ Stok habis';
            stockEl.style.display = 'inline-block';
            stockEl.style.background = '#fee2e2';
            stockEl.style.color = '#dc2626';
        } else {
            stockEl.style.display = 'none';
        }
    }

    async function handleAddToCart(event) {
        event.preventDefault();

        <?php if (!empty($colors) || !empty($sizes)): ?>
        const hasColor = <?php echo !empty($colors) ? 'true' : 'false'; ?>;
        const hasSize  = <?php echo !empty($sizes)  ? 'true' : 'false'; ?>;
        const colorSelected = !hasColor || selectedColor;
        const sizeSelected  = !hasSize  || selectedSize;

        if (!colorSelected || !sizeSelected) {
            let msg = 'Pilih ';
            if (hasColor && !colorSelected) msg += 'warna';
            if (hasColor && !colorSelected && hasSize && !sizeSelected) msg += ' dan ';
            if (hasSize  && !sizeSelected)  msg += 'ukuran';
            msg += ' terlebih dahulu';
            showToast(msg, 'error');
            return false;
        }

        if (!document.getElementById('variantIdInput').value) {
            showToast('Kombinasi ' + (selectedColor || '') + ' ' + (selectedSize || '') + ' tidak tersedia / stok habis', 'error');
            return false;
        }
        <?php endif; ?>

        const form = document.getElementById('addToCartForm');
        const formData = new FormData(form);
        const button = form.querySelector('button[type="submit"]');
        const originalText = button.textContent;

        // Show loading state
        button.textContent = 'Adding...';
        button.disabled = true;
        button.style.opacity = '0.7';

        try {
            const response = await fetch('/pages/add-to-cart.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                // Show success state
                button.textContent = '✓ Added to Cart!';
                button.style.background = '#10B981';

                // Update floating cart
                if (typeof updateFloatingCart === 'function') {
                    updateFloatingCart(data.cart_count, data.cart_total || 0);
                }

                // Reset button after 2 seconds
                setTimeout(() => {
                    button.textContent = originalText;
                    button.style.background = '';
                    button.disabled = false;
                    button.style.opacity = '1';
                }, 2000);

                // Show success toast
                showToast(data.message, 'success');
            } else {
                throw new Error(data.message || 'Failed to add to cart');
            }
        } catch (error) {
            button.textContent = originalText;
            button.disabled = false;
            button.style.opacity = '1';
            showToast(error.message || 'Failed to add to cart', 'error');
        }

        return false;
    }

    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#10B981' : '#EF4444'};
            color: white;
            padding: 16px 24px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            animation: slideInRight 0.3s ease-out;
            max-width: 300px;
        `;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
    
    // Add toast animation styles
    const toastStyles = document.createElement('style');
    toastStyles.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(toastStyles);

    // Size Guide Modal
    function openSizeGuide() {
        document.getElementById('sizeGuideModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeSizeGuide() {
        document.getElementById('sizeGuideModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Close modal when clicking outside
    document.getElementById('sizeGuideModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeSizeGuide();
        }
    });
</script>

<!-- Size Guide Modal -->
<?php if (!empty($product['size_guide'])): ?>
<div id="sizeGuideModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
    <div style="position: relative; max-width: 90%; max-height: 90%; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <button onclick="closeSizeGuide()" style="position: absolute; top: 20px; right: 20px; background: rgba(0,0,0,0.7); color: white; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; font-size: 24px; line-height: 1; z-index: 10; transition: all 0.3s;" onmouseover="this.style.background='rgba(0,0,0,0.9)'" onmouseout="this.style.background='rgba(0,0,0,0.7)'">
            ×
        </button>
        <img src="<?php echo htmlspecialchars($product['size_guide']); ?>" 
             alt="Size Guide" 
             style="width: 100%; height: auto; display: block; max-height: 90vh; object-fit: contain;">
    </div>
</div>
<?php endif; ?>

<!-- Image Modal for Review Photos -->
<div id="imageModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.95); z-index: 10000; align-items: center; justify-content: center;">
    <button onclick="closeImageModal()" style="position: absolute; top: 20px; right: 20px; background: rgba(255,255,255,0.2); color: white; border: none; width: 50px; height: 50px; border-radius: 50%; cursor: pointer; font-size: 28px; line-height: 1; z-index: 10001; transition: all 0.3s;" onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'">
        ×
    </button>
    <img id="modalImage" src="" alt="Review" style="max-width: 90%; max-height: 90%; object-fit: contain;">
</div>

<script>
function openImageModal(src) {
    document.getElementById('imageModal').style.display = 'flex';
    document.getElementById('modalImage').src = src;
}

function closeImageModal() {
    document.getElementById('imageModal').style.display = 'none';
}

// Close on click outside
document.getElementById('imageModal')?.addEventListener('click', function(e) {
    if (e.target.id === 'imageModal') closeImageModal();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
