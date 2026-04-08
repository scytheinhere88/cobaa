<?php
/**
 * HOMEPAGE LUXURY SECTIONS
 * Include this file in index.php for upgraded sections
 */

// This file contains 3 luxury sections:
// 1. Hero Slider (from banners table)
// 2. Category Marquee (auto-scrolling)
// 3. Enhanced Featured Products
?>

<!-- ========== HERO BANNER SLIDER (8-10 BANNERS FROM ADMIN) ========== -->
<style>
/* ── Banner: 2944x1440 (ratio 2.044:1) ──────────────────────── */

/* Container: natural aspect-ratio, capped on large desktop only */
.hero-slider-container {
    position: relative;
    width: 100%;
    overflow: hidden;
    background: #111;
    /* Natural height = width * 48.91% (1440/2944) */
    /* At 1360px = 665px → too tall, cap at 560px */
    height: 560px;
    max-height: 560px;
}

/* All slides invisible behind container */
.hero-slide {
    position: absolute !important;
    top: 0; left: 0;
    width: 100%; height: 100%;
    opacity: 0 !important;
    visibility: hidden !important;
    transition: opacity .9s ease !important;
}
.hero-slide.active {
    opacity: 1 !important;
    visibility: visible !important;
}

/* Image: fills container, center-top so logo/header area shows */
.hero-slide-image {
    position: absolute !important;
    top: 0; left: 0;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    object-position: center 15% !important;
    display: block !important;
}

/* Subtle gradient overlay */
.hero-slide-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(0,0,0,.38) 0%, rgba(0,0,0,.06) 100%);
    pointer-events: none;
    z-index: 1;
}

/* Content: centered */
.hero-slide-content {
    position: absolute !important;
    top: 50% !important;
    left: 50% !important;
    transform: translate(-50%, -50%) !important;
    text-align: center !important;
    width: 88%;
    max-width: 780px;
    color: #fff;
    z-index: 10;
    pointer-events: none;
}
.hero-slide-content a { pointer-events: auto; }

.hero-slide-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(18px, 3vw, 52px);
    font-weight: 600;
    color: #fff;
    line-height: 1.15;
    margin-bottom: 10px;
    text-shadow: 0 2px 16px rgba(0,0,0,.55);
}
.hero-slide-subtitle {
    font-size: clamp(13px, 1.4vw, 19px);
    color: rgba(255,255,255,.9);
    line-height: 1.5;
    margin-bottom: 20px;
    text-shadow: 0 1px 8px rgba(0,0,0,.45);
    max-width: 540px;
    margin-left: auto;
    margin-right: auto;
}
.hero-slide-cta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 26px;
    background: #fff;
    color: #1a1a1a;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .07em;
    text-transform: uppercase;
    border-radius: 5px;
    text-decoration: none;
    transition: background .2s, transform .2s, box-shadow .2s;
    white-space: nowrap;
}
.hero-slide-cta:hover { background: #f5efe7; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.22); }
.hero-slide-cta svg { width: 14px !important; height: 14px !important; }

/* ── Dots: tiny & soft — override index.php ::before approach ── */
.slider-nav {
    position: absolute !important;
    bottom: 14px !important;
    left: 50% !important;
    transform: translateX(-50%) !important;
    display: flex !important;
    gap: 2px !important;
    z-index: 20 !important;
    padding: 4px 8px !important;
    background: rgba(0,0,0,.2) !important;
    border-radius: 20px !important;
    backdrop-filter: blur(5px) !important;
    -webkit-backdrop-filter: blur(5px) !important;
}
/* Override the 48px touch-target button */
.slider-dot {
    min-width: 16px !important;
    min-height: 16px !important;
    width: 16px !important;
    height: 16px !important;
    background: transparent !important;
    border: none !important;
    padding: 0 !important;
    flex-shrink: 0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
}
/* The real dot visual is ::before */
.slider-dot::before {
    content: '' !important;
    width: 5px !important;
    height: 5px !important;
    border-radius: 50% !important;
    background: rgba(255,255,255,.4) !important;
    border: none !important;
    transition: all .32s cubic-bezier(.4,0,.2,1) !important;
    display: block !important;
    flex-shrink: 0 !important;
}
.slider-dot:hover::before {
    background: rgba(255,255,255,.75) !important;
}
.slider-dot.active::before {
    width: 18px !important;
    height: 5px !important;
    border-radius: 2.5px !important;
    background: rgba(255,255,255,.95) !important;
}

/* ── Arrows: glass minimal ──────────────────────────────────── */
.slider-arrows {
    position: absolute;
    top: 50%; left: 0; right: 0;
    transform: translateY(-50%);
    display: flex;
    justify-content: space-between;
    padding: 0 14px;
    pointer-events: none;
    z-index: 20;
}
.slider-arrow {
    pointer-events: auto;
    width: 36px; height: 36px;
    border-radius: 50%;
    border: 1px solid rgba(255,255,255,.25);
    background: rgba(0,0,0,.2);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    transition: background .2s, transform .2s;
    padding: 0;
}
.slider-arrow:hover { background: rgba(0,0,0,.38); transform: scale(1.08); }
.slider-arrow svg { width: 15px !important; height: 15px !important; stroke: #fff; stroke-width: 2.5; }
.slider-progress { display: none; }

/* ── Responsive ─────────────────────────────────────────────── */

/* Large desktop: proportional but capped */
@media (min-width: 1400px) {
    .hero-slider-container { height: 640px; max-height: 640px; }
}

/* Tablet */
@media (max-width: 1024px) {
    .hero-slider-container { height: 420px; max-height: 420px; }
    .hero-slide-image { object-position: center 20% !important; }
}

/* Mobile: natural ratio, NO fixed height — shows full image */
@media (max-width: 768px) {
    .hero-slider-container {
        height: auto !important;
        max-height: none !important;
        /* Aspect ratio 48.91% = full image, no crop on mobile */
        padding-top: 48.91%;
    }
    .hero-slide-image { object-position: center center !important; }
    .hero-slide-content { padding: 0 4%; }

    /* Title */
    .hero-slide-title {
        font-size: clamp(14px, 4.5vw, 22px) !important;
        margin-bottom: 6px !important;
        text-shadow: 0 1px 10px rgba(0,0,0,.6);
    }
    /* Subtitle */
    .hero-slide-subtitle {
        font-size: clamp(11px, 3vw, 14px) !important;
        margin-bottom: 12px !important;
        max-width: 85%;
    }
    /* Button */
    .hero-slide-cta {
        padding: 8px 16px !important;
        font-size: 10px !important;
        letter-spacing: .05em !important;
        gap: 5px !important;
    }
    .hero-slide-cta svg { width: 12px !important; height: 12px !important; }

    /* Dots mobile */
    .slider-nav { bottom: 8px !important; padding: 3px 7px !important; gap: 1px !important; }
    .slider-dot { min-width: 12px !important; min-height: 12px !important; width: 12px !important; height: 12px !important; }
    .slider-dot::before { width: 4px !important; height: 4px !important; }
    .slider-dot.active::before { width: 14px !important; height: 4px !important; }

    /* Arrows */
    .slider-arrow { width: 28px; height: 28px; }
    .slider-arrow svg { width: 12px !important; height: 12px !important; }
    .slider-arrows { padding: 0 8px; }
}

@media (max-width: 480px) {
    .hero-slide-subtitle { display: none !important; }
    .hero-slide-title { font-size: clamp(13px, 4vw, 18px) !important; }
    .hero-slide-cta { padding: 7px 14px !important; font-size: 10px !important; }
    .slider-nav { bottom: 5px; }
    .slider-dot { min-width: 10px !important; min-height: 10px !important; width: 10px !important; height: 10px !important; }
    .slider-dot::before { width: 3px !important; height: 3px !important; }
    .slider-dot.active::before { width: 10px !important; height: 3px !important; }
    .slider-arrow { width: 24px; height: 24px; }
}
</style>
<style>
/* ── Category Marquee Speed — Mobile ──────────────────────── */
/* Desktop: 40s (default) = ~px/s depends on content width    */
/* Mobile: faster so user sees all categories quickly          */
@media (max-width: 768px) {
    .category-marquee-track {
        animation-duration: 18s !important;
    }
}
@media (max-width: 480px) {
    .category-marquee-track {
        animation-duration: 14s !important;
    }
}
</style>
<?php if (!empty($slider_banners)): ?>
<section class="hero-slider-container">
    <?php foreach ($slider_banners as $index => $banner): ?>
        <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" data-slide="<?= $index ?>">
            <img src="<?= htmlspecialchars($banner['image_url']) ?>"
                 alt="<?= htmlspecialchars($banner['title'] ?? 'Banner Promosi Dorve.id') ?>"
                 class="hero-slide-image"
                 loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                 fetchpriority="<?= $index === 0 ? 'high' : 'low' ?>"
                 decoding="<?= $index === 0 ? 'sync' : 'async' ?>"
                 width="1920"
                 height="1080">
            <div class="hero-slide-overlay"></div>
            <div class="hero-slide-content">
                <?php if (!empty($banner['title'])): ?>
                    <h1 class="hero-slide-title"><?= htmlspecialchars($banner['title']) ?></h1>
                <?php endif; ?>
                <?php if (!empty($banner['subtitle'])): ?>
                    <p class="hero-slide-subtitle"><?= htmlspecialchars($banner['subtitle']) ?></p>
                <?php endif; ?>
                <?php if (!empty($banner['cta_text']) && !empty($banner['link_url'])): ?>
                    <a href="<?= htmlspecialchars($banner['link_url']) ?>" class="hero-slide-cta">
                        <?= htmlspecialchars($banner['cta_text']) ?>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 8px;">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Slider Navigation Dots -->
    <?php if (count($slider_banners) > 1): ?>
        <div class="slider-nav">
            <?php foreach ($slider_banners as $index => $banner): ?>
                <button type="button"
                        class="slider-dot <?= $index === 0 ? 'active' : '' ?>"
                        data-slide="<?= $index ?>"
                        onclick="goToSlide(<?= $index ?>)"
                        aria-label="Go to slide <?= $index + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
        
        <!-- Slider Arrows -->
        <div class="slider-arrows">
            <button class="slider-arrow slider-arrow-left" onclick="prevSlide()" aria-label="Previous slide">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </button>
            <button class="slider-arrow slider-arrow-right" onclick="nextSlide()" aria-label="Next slide">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 18 15 12 9 6"></polyline>
                </svg>
            </button>
        </div>
        
        <!-- Progress Bar -->
        <div class="slider-progress">
            <div class="slider-progress-bar"></div>
        </div>
    <?php endif; ?>
</section>

<script defer>
// Optimize slider initialization with DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
  let currentSlide = 0;
  const totalSlides = <?= count($slider_banners) ?>;
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.slider-dot');
  const progressBar = document.querySelector('.slider-progress-bar');
  let sliderInterval;
  const slideDuration = 6000; // 6 seconds per slide

  function showSlide(index) {
    slides.forEach(slide => slide.classList.remove('active'));
    dots.forEach(dot => dot.classList.remove('active'));

    slides[index].classList.add('active');
    if (dots[index]) dots[index].classList.add('active');
    currentSlide = index;

    // Reset progress bar
    if (progressBar) {
      progressBar.style.animation = 'none';
      requestAnimationFrame(() => {
        progressBar.style.animation = `slideProgress ${slideDuration}ms linear`;
      });
    }
  }

  window.nextSlide = function() {
    let next = (currentSlide + 1) % totalSlides;
    showSlide(next);
    resetInterval();
  }

  window.prevSlide = function() {
    let prev = (currentSlide - 1 + totalSlides) % totalSlides;
    showSlide(prev);
    resetInterval();
  }

  window.goToSlide = function(index) {
    showSlide(index);
    resetInterval();
  }

  function resetInterval() {
    if (sliderInterval) clearInterval(sliderInterval);
    if (totalSlides > 1) {
      sliderInterval = setInterval(window.nextSlide, slideDuration);
    }
  }

  // Auto-play slider with Intersection Observer
  if (totalSlides > 1) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          resetInterval();
        } else {
          if (sliderInterval) clearInterval(sliderInterval);
        }
      });
    });

    const sliderContainer = document.querySelector('.hero-slider-container');
    if (sliderContainer) observer.observe(sliderContainer);
  }

  // Keyboard navigation
  document.addEventListener('keydown', function(e) {
    if (e.key === 'ArrowLeft') window.prevSlide();
    if (e.key === 'ArrowRight') window.nextSlide();
  });
});
</script>

<style>
@keyframes slideProgress {
    0% { width: 0; }
    100% { width: 100%; }
}
</style>
<?php else: ?>
<!-- Default Hero Banner (if no banners in admin) -->
<section class="hero-slider-container">
    <div class="hero-slide active">
        <img src="/public/images/Dorve1.png"
             alt="Dorve.id - Fashion Online Terpercaya"
             class="hero-slide-image"
             loading="eager"
             fetchpriority="high"
             decoding="sync"
             width="1920"
             height="1080">
        <div class="hero-slide-overlay"></div>
        <div class="hero-slide-content">
            <h1 class="hero-slide-title">Dorve.id - Fashion Online Terpercaya</h1>
            <p class="hero-slide-subtitle">Koleksi Fashion Pria, Wanita & Couple Terlengkap di Indonesia</p>
            <a href="/pages/all-products.php" class="hero-slide-cta">
                Belanja Sekarang
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 8px;">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ========== JELAJAHI KATEGORI - CATEGORY MARQUEE ========== -->
<?php if (!empty($categories)): ?>
<section class="category-marquee-section">
    <div class="container">
        <div class="section-header">
            <div class="section-pretitle">Temukan Style Anda</div>
            <h2 class="section-title">Jelajahi Kategori</h2>
            <p class="section-description">Dari klasik abadi hingga tren kontemporer, temukan produk sempurna untuk setiap kesempatan</p>
        </div>
    </div>
    
    <div class="category-marquee-wrapper">
        <div class="category-marquee-track">
            <?php 
            // Duplicate categories for seamless loop
            $marquee_categories = array_merge($categories, $categories);
            foreach ($marquee_categories as $category): 
            ?>
                <a href="/pages/all-products.php?category=<?php echo $category['id']; ?>" class="category-marquee-item">
                    <div class="category-icon-wrapper">
                        <?php if (!empty($category['image'])): ?>
                            <!-- Icon uploaded dari admin panel -->
                            <img src="<?php echo htmlspecialchars($category['image']); ?>"
                                 alt="<?php echo htmlspecialchars($category['name']); ?>"
                                 class="category-icon"
                                 loading="lazy"
                                 width="80"
                                 height="80"
                                 style="width: 100%; height: 100%; object-fit: contain;">
                        <?php else: ?>
                            <!-- Default icon jika belum di-upload di admin -->
                            <span class="category-icon-emoji">🛍️</span>
                        <?php endif; ?>
                    </div>
                    <div class="category-marquee-name"><?php echo htmlspecialchars($category['name']); ?></div>
                    <div class="category-marquee-count">Belanja Sekarang →</div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ========== FEATURED PRODUCTS SECTION ========== -->
<?php if (!empty($featured_products)): ?>
<section class="featured-section" style="background: linear-gradient(135deg, #FAFAFA 0%, #FFFFFF 100%);">
    <div class="container">
        <div class="section-header">
            <div class="section-pretitle">Pilihan Spesial</div>
            <h2 class="section-title">Produk Unggulan</h2>
            <p class="section-description">Koleksi terbaik yang dipilih khusus untuk Anda</p>
        </div>

        <div class="products-grid">
            <?php foreach ($featured_products as $product): ?>
                <a href="/pages/product-detail.php?slug=<?= $product['slug'] ?>" class="product-card">
                    <div class="product-image">
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($product['image']) ?>"
                                 alt="<?= htmlspecialchars($product['name']) ?>"
                                 loading="lazy"
                                 width="400"
                                 height="533"
                                 onerror="this.onerror=null; this.src='https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=400';">
                        <?php else: ?>
                            <img src="https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=400"
                                 alt="<?= htmlspecialchars($product['name']) ?>"
                                 loading="lazy"
                                 width="400"
                                 height="533">
                        <?php endif; ?>

                        <?php if ($product['is_new'] == 1): ?>
                            <span class="product-badge" style="background: linear-gradient(135deg, #4C1D95 0%, #5B21B6 100%); font-weight: 700;">✨ NEW</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <?php if (!empty($product['category_name'])): ?>
                            <div class="product-category"><?= htmlspecialchars($product['category_name']) ?></div>
                        <?php endif; ?>
                        <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                        <div class="product-price">
                            <?php if (!empty($product['discount_percent']) && $product['discount_percent'] > 0): ?>
                                <?php $discount_price = calculateDiscount($product['price'], $product['discount_percent']); ?>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span style="font-size: 18px; font-weight: 700; color: #111827;"><?= formatPrice($discount_price) ?></span>
                                    <span class="product-price-discount" style="text-decoration: line-through; color: #9CA3AF; font-size: 14px;"><?= formatPrice($product['price']) ?></span>
                                    <span style="background: #EF4444; color: white; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;">-<?= $product['discount_percent'] ?>%</span>
                                </div>
                            <?php else: ?>
                                <?= formatPrice($product['price']) ?>
                            <?php endif; ?>
                        </div>
                        <?php if (isset($product['stock'])): ?>
                            <?php if ($product['stock'] > 0): ?>
                                <div class="product-stock in-stock">✓ In Stock</div>
                            <?php else: ?>
                                <div class="product-stock out-stock">⚠️ Out of Stock</div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <a href="/pages/all-products.php" class="view-all-btn">
            Lihat Semua Produk
        </a>
    </div>
</section>
<?php endif; ?>

<!-- ========== NEW ARRIVALS SECTION ========== -->
<?php if (!empty($new_arrivals)): ?>
<section class="featured-section" style="background: var(--white);">
    <div class="container">
        <div class="section-header">
            <div class="section-pretitle">Koleksi Terbaru</div>
            <h2 class="section-title">New Arrivals</h2>
            <p class="section-description">Produk terbaru yang baru saja tiba</p>
        </div>

        <div class="products-grid">
            <?php foreach ($new_arrivals as $product): ?>
                <a href="/pages/product-detail.php?slug=<?= $product['slug'] ?>" class="product-card">
                    <div class="product-image">
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($product['image']) ?>"
                                 alt="<?= htmlspecialchars($product['name']) ?>"
                                 loading="lazy"
                                 width="400"
                                 height="533"
                                 onerror="this.onerror=null; this.src='https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=400';">
                        <?php else: ?>
                            <img src="https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=400"
                                 alt="<?= htmlspecialchars($product['name']) ?>"
                                 loading="lazy"
                                 width="400"
                                 height="533">
                        <?php endif; ?>
                        <span class="product-badge" style="background: #047857; font-weight: 700;">🌟 NEW ARRIVAL</span>
                    </div>
                    <div class="product-info">
                        <?php if (!empty($product['category_name'])): ?>
                            <div class="product-category"><?= htmlspecialchars($product['category_name']) ?></div>
                        <?php endif; ?>
                        <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                        <div class="product-price">
                            <?php if (!empty($product['discount_percent']) && $product['discount_percent'] > 0): ?>
                                <?php $discount_price = calculateDiscount($product['price'], $product['discount_percent']); ?>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span style="font-size: 18px; font-weight: 700; color: #111827;"><?= formatPrice($discount_price) ?></span>
                                    <span class="product-price-discount" style="text-decoration: line-through; color: #9CA3AF; font-size: 14px;"><?= formatPrice($product['price']) ?></span>
                                    <span style="background: #EF4444; color: white; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;">-<?= $product['discount_percent'] ?>%</span>
                                </div>
                            <?php else: ?>
                                <?= formatPrice($product['price']) ?>
                            <?php endif; ?>
                        </div>
                        <?php if (isset($product['stock'])): ?>
                            <?php if ($product['stock'] > 0): ?>
                                <div class="product-stock in-stock">✓ In Stock</div>
                            <?php else: ?>
                                <div class="product-stock out-stock">⚠️ Out of Stock</div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <a href="/pages/all-products.php?filter=new" class="view-all-btn">
            Lihat Semua Produk Baru
        </a>
    </div>
</section>
<?php endif; ?>
