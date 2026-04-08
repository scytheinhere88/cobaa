<?php
require_once __DIR__ . '/config.php';

// Get banners for homepage slider
try {
    $stmt = $pdo->query("SELECT * FROM banners WHERE banner_type = 'slider' AND is_active = 1 ORDER BY display_order ASC, created_at DESC LIMIT 10");
    $slider_banners = $stmt->fetchAll();
} catch (PDOException $e) {
    $slider_banners = [];
}

// Get popup banner (only one, highest priority)
try {
    $stmt = $pdo->query("SELECT * FROM banners WHERE banner_type = 'popup' AND is_active = 1 ORDER BY display_order ASC, created_at DESC LIMIT 1");
    $popup_banner = $stmt->fetch();
} catch (PDOException $e) {
    $popup_banner = null;
}

// Get marquee text banner (running text below navbar)
try {
    $stmt = $pdo->query("SELECT * FROM banners WHERE banner_type = 'marquee' AND is_active = 1 ORDER BY display_order ASC LIMIT 1");
    $marquee_banner = $stmt->fetch();
} catch (PDOException $e) {
    $marquee_banner = null;
}

// Get featured products (from "Featured Product" checkbox in admin)
try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name,
                          COALESCE(pi.image_path, p.image) as image
                          FROM products p
                          LEFT JOIN categories c ON p.category_id = c.id
                          LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                          WHERE (p.is_featured = 1 OR p.is_best_seller = 1) AND p.is_active = 1
                          ORDER BY p.created_at DESC
                          LIMIT 8");
    $stmt->execute();
    $featured_products = $stmt->fetchAll();
} catch (PDOException $e) {
    $featured_products = [];
}

// Get new arrivals
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name,
                      COALESCE(pi.image_path, p.image) as image
                      FROM products p
                      LEFT JOIN categories c ON p.category_id = c.id
                      LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                      WHERE p.is_new = 1 AND p.is_active = 1
                      ORDER BY p.created_at DESC
                      LIMIT 8");
$stmt->execute();
$new_arrivals = $stmt->fetchAll();

// Get all products for SEO
$stmt = $pdo->query("SELECT p.*, c.name as category_name,
                     COALESCE(pi.image_path, p.image) as image
                     FROM products p
                     LEFT JOIN categories c ON p.category_id = c.id
                     LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                     WHERE p.is_active = 1
                     ORDER BY p.created_at DESC
                     LIMIT 12");
$all_products = $stmt->fetchAll();

// Get all categories for homepage
try {
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    try {
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY sequence ASC");
        $categories = $stmt->fetchAll();
    } catch (PDOException $e2) {
        $categories = [];
    }
}

// ============================================
// ADVANCED SEO OPTIMIZATION (2026 OPTIMIZED)
// ============================================
$year = date('Y');
$page_title = "Dorve.id - Pusat Fashion Pria & Wanita Indonesia $year | Toko Baju Online Kekinian Terlengkap & Terpercaya";
$page_description = "Dorve.id adalah pusat fashion pria, wanita & unisex terlengkap di Indonesia sejak 2020. ✓ 10.000+ produk baju kekinian ✓ Harga mulai Rp 50.000 ✓ Gratis ongkir ✓ COD ✓ Rating 4.8/5 dari 50K+ pelanggan. Belanja dress, kemeja, kaos, hoodie & outfit terbaru $year dengan aman & terpercaya!";
$page_keywords = 'dorve.id, dorve, dorve house, dorve indonesia, toko baju online, toko baju online terpercaya, fashion indonesia, fashion pria, fashion wanita, fashion unisex, baju kekinian, baju trendy, baju online murah, dress wanita, kemeja pria, kaos, hoodie, celana, baju couple, outfit terbaru ' . $year . ', model baju kekinian, model baju terbaru ' . $year . ', fashion online indonesia, beli baju online, toko fashion terpercaya, fashion store indonesia, belanja fashion online, jual baju online';

include __DIR__ . '/includes/header.php';

// ============================================
// JSON-LD STRUCTURED DATA (ENHANCED)
// ============================================

// Website Search Schema - Using helper function
generateWebsiteSchema();

// Organization Schema - Using helper function
generateOrganizationSchema();
?>

<!-- Enhanced LocalBusiness Schema - National Coverage Indonesia -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "LocalBusiness",
  "@id": "https://dorve.id/#organization",
  "name": "Dorve.id",
  "alternateName": ["Dorve", "Dorve House", "Dorve Indonesia"],
  "description": "Toko fashion online terpercaya melayani seluruh Indonesia. Koleksi lengkap baju pria, wanita & unisex dengan pengiriman ke seluruh nusantara. Belanja aman, harga terjangkau, kualitas premium sejak 2020.",
  "image": [
    "https://dorve.id/public/images/logo.png",
    "https://dorve.id/public/images/logo-white.png"
  ],
  "logo": {
    "@type": "ImageObject",
    "url": "https://dorve.id/public/images/logo.png"
  },
  "url": "https://dorve.id",
  "telephone": "+62-813-7737-8859",
  "priceRange": "Rp 50.000 - Rp 500.000",
  "currenciesAccepted": "IDR",
  "paymentAccepted": "Cash, Credit Card, Debit Card, E-Wallet, Bank Transfer",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "Jl. Anggur No. 43C (Gang Hello Ponsel) Lk. VII, Kelurahan Bandar Senembah, Kecamatan Binjai Barat",
    "addressLocality": "Binjai",
    "addressRegion": "Sumatera Utara",
    "postalCode": "20719",
    "addressCountry": "ID"
  },
  "geo": {
    "@type": "GeoCoordinates",
    "latitude": 3.5952,
    "longitude": 98.4853
  },
  "areaServed": [
    {
      "@type": "Country",
      "name": "Indonesia"
    },
    {
      "@type": "State",
      "name": "DKI Jakarta"
    },
    {
      "@type": "State",
      "name": "Jawa Barat"
    },
    {
      "@type": "State",
      "name": "Jawa Tengah"
    },
    {
      "@type": "State",
      "name": "Jawa Timur"
    },
    {
      "@type": "State",
      "name": "Sumatera Utara"
    },
    {
      "@type": "State",
      "name": "Sumatera Barat"
    },
    {
      "@type": "State",
      "name": "Sumatera Selatan"
    },
    {
      "@type": "State",
      "name": "Banten"
    },
    {
      "@type": "State",
      "name": "Bali"
    },
    {
      "@type": "State",
      "name": "Kalimantan Timur"
    },
    {
      "@type": "State",
      "name": "Kalimantan Selatan"
    },
    {
      "@type": "State",
      "name": "Sulawesi Selatan"
    },
    {
      "@type": "State",
      "name": "Sulawesi Utara"
    },
    {
      "@type": "State",
      "name": "Papua"
    }
  ],
  "serviceArea": {
    "@type": "GeoCircle",
    "geoMidpoint": {
      "@type": "GeoCoordinates",
      "latitude": -2.5489,
      "longitude": 118.0149
    },
    "geoRadius": "2500000"
  },
  "aggregateRating": {
    "@type": "AggregateRating",
    "ratingValue": "4.8",
    "reviewCount": "1250",
    "bestRating": "5",
    "worstRating": "1"
  },
  "openingHoursSpecification": [
    {
      "@type": "OpeningHoursSpecification",
      "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
      "opens": "00:00",
      "closes": "23:59"
    }
  ],
  "hasOfferCatalog": {
    "@type": "OfferCatalog",
    "name": "Fashion Products",
    "itemListElement": [
      {
        "@type": "OfferCatalog",
        "name": "Pakaian Pria",
        "itemListElement": [
          {
            "@type": "Offer",
            "itemOffered": {
              "@type": "Product",
              "name": "Kemeja, Kaos, Celana Pria",
              "aggregateRating": {
                "@type": "AggregateRating",
                "ratingValue": "4.7",
                "reviewCount": "420"
              }
            },
            "price": "75000",
            "priceCurrency": "IDR",
            "availability": "https://schema.org/InStock",
            "url": "https://dorve.id/pages/all-products.php?category=pria"
          }
        ]
      },
      {
        "@type": "OfferCatalog",
        "name": "Pakaian Wanita",
        "itemListElement": [
          {
            "@type": "Offer",
            "itemOffered": {
              "@type": "Product",
              "name": "Blouse, Dress, Rok Wanita",
              "aggregateRating": {
                "@type": "AggregateRating",
                "ratingValue": "4.8",
                "reviewCount": "550"
              }
            },
            "price": "85000",
            "priceCurrency": "IDR",
            "availability": "https://schema.org/InStock",
            "url": "https://dorve.id/pages/all-products.php?category=wanita"
          }
        ]
      },
      {
        "@type": "OfferCatalog",
        "name": "Pakaian Unisex",
        "itemListElement": [
          {
            "@type": "Offer",
            "itemOffered": {
              "@type": "Product",
              "name": "Hoodie, Sweater, Jacket",
              "aggregateRating": {
                "@type": "AggregateRating",
                "ratingValue": "4.9",
                "reviewCount": "280"
              }
            },
            "price": "125000",
            "priceCurrency": "IDR",
            "availability": "https://schema.org/InStock",
            "url": "https://dorve.id/pages/all-products.php?category=unisex"
          }
        ]
      }
    ]
  },
  "sameAs": [
    "https://www.instagram.com/dorve.id",
    "https://www.tiktok.com/@dorve.id",
    "https://www.facebook.com/dorve.id",
    "https://shopee.co.id/dorve.id",
    "https://id.pinterest.com/dorveid"
  ],
  "potentialAction": [
    {
      "@type": "SearchAction",
      "target": {
        "@type": "EntryPoint",
        "urlTemplate": "https://dorve.id/pages/all-products.php?search={search_term_string}"
      },
      "query-input": "required name=search_term_string"
    },
    {
      "@type": "OrderAction",
      "target": {
        "@type": "EntryPoint",
        "urlTemplate": "https://dorve.id/pages/all-products.php"
      }
    }
  ]
}
</script>

<?php
// FAQ Schema untuk homepage - Common questions
$homepage_faqs = [
    [
        'question' => 'Apa itu Dorve.id?',
        'answer' => 'Dorve.id adalah toko fashion online terpercaya di Indonesia yang menyediakan koleksi lengkap baju pria, wanita, dan unisex. Kami menawarkan produk berkualitas dengan harga terjangkau sejak 2020.'
    ],
    [
        'question' => 'Apakah produk di Dorve.id original?',
        'answer' => 'Ya, semua produk di Dorve.id adalah 100% original dan berkualitas. Kami melakukan quality control ketat untuk memastikan setiap produk yang sampai ke tangan Anda adalah yang terbaik.'
    ],
    [
        'question' => 'Berapa lama waktu pengiriman Dorve.id?',
        'answer' => 'Waktu pengiriman bervariasi tergantung lokasi. Untuk area Jabodetabek biasanya 1-3 hari kerja, untuk luar Jabodetabek 3-7 hari kerja. Gratis ongkir untuk pembelian di atas Rp 500.000.'
    ],
    [
        'question' => 'Apakah Dorve.id menerima COD?',
        'answer' => 'Ya, kami menyediakan layanan COD (Cash on Delivery) untuk area tertentu. Anda bisa membayar langsung saat barang sampai di lokasi Anda.'
    ],
    [
        'question' => 'Bagaimana cara menghubungi customer service Dorve.id?',
        'answer' => 'Customer service kami siap melayani Anda 24/7 melalui WhatsApp di +62-813-7737-8859. Anda juga bisa menghubungi kami melalui social media Instagram @dorve.id atau TikTok @dorve.id.'
    ]
];

generateFAQSchema($homepage_faqs);
?>

<style>
    :root {
        --charcoal: #1A1A1A;
        --white: #FFFFFF;
        --off-white: #F8F8F8;
        --latte: #D4C5B9;
        --grey: #6B6B6B;
    }

    .hero-section {
        position: relative;
        height: 75vh;
        min-height: 500px;
        background: linear-gradient(135deg, #F5F5F5 0%, #E8E8E8 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 0 24px;
        margin-bottom: 100px;
    }

    .hero-content {
        max-width: 800px;
        animation: fadeInUp 1s ease;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .hero-title {
        font-family: 'Playfair Display', serif;
        font-size: 72px;
        font-weight: 700;
        margin-bottom: 24px;
        color: var(--charcoal);
        line-height: 1.1;
        letter-spacing: -1px;
    }

    .hero-subtitle {
        font-size: 20px;
        color: var(--grey);
        margin-bottom: 48px;
        line-height: 1.7;
        font-weight: 300;
    }

    .hero-cta {
        display: inline-block;
        padding: 20px 56px;
        background: var(--charcoal);
        color: var(--white);
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 3px;
        text-transform: uppercase;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 2px;
    }

    .hero-cta:hover {
        background: var(--latte);
        color: var(--charcoal);
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0,0,0,0.2);
    }

    /* ===== HERO SLIDER - PROFESSIONAL (8-10 BANNERS) ===== */
    .hero-slider-container {
        position: relative;
        width: 100%;
        overflow: hidden;
        margin-bottom: 0;
        background: #F8F9FA;
    }

    .hero-slide {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        visibility: hidden;
        transition: opacity 1.5s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .hero-slide.active {
        opacity: 1;
        visibility: visible;
        position: relative;
    }

    .hero-slide-image {
        width: 100%;
        height: auto;
        max-width: 100%;
        display: block;
        object-fit: contain;
        object-position: center;
    }

    /* Responsive: maintain aspect ratio */
    @media (max-width: 768px) {
        .hero-slide-image {
            object-fit: contain;
        }
    }

    .hero-slide-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, rgba(0,0,0,0.4) 0%, rgba(0,0,0,0.15) 100%);
        pointer-events: none;
    }

    .hero-slide-content {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        max-width: 900px;
        width: 90%;
        color: var(--white);
        z-index: 10;
        pointer-events: none;
    }
    
    .hero-slide-content a {
        pointer-events: all;
    }

    .hero-slide-title {
        font-family: 'Playfair Display', serif;
        font-size: clamp(42px, 6vw, 82px);
        font-weight: 700;
        margin-bottom: 24px;
        line-height: 1.1;
        letter-spacing: -1px;
        text-shadow: 0 6px 24px rgba(0,0,0,0.5);
    }

    .hero-slide-subtitle {
        font-size: clamp(18px, 2.5vw, 24px);
        margin-bottom: 40px;
        letter-spacing: 0.5px;
        line-height: 1.6;
        text-shadow: 0 4px 16px rgba(0,0,0,0.5);
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }

    .hero-slide-cta {
        display: inline-flex;
        align-items: center;
        padding: 20px 52px;
        background: var(--white);
        color: var(--charcoal);
        text-decoration: none;
        font-weight: 600;
        letter-spacing: 2px;
        text-transform: uppercase;
        font-size: 14px;
        border-radius: 4px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 8px 32px rgba(0,0,0,0.3);
    }

    .hero-slide-cta:hover {
        background: var(--latte);
        transform: translateY(-4px);
        box-shadow: 0 16px 48px rgba(0,0,0,0.4);
    }

    .hero-slide-cta svg {
        transition: transform 0.3s;
    }

    .hero-slide-cta:hover svg {
        transform: translateX(5px);
    }

    /* Slider Navigation */
    .slider-nav {
        position: absolute;
        bottom: 40px;
        left: 50%;
        transform: translateX(-50%);
        display: flex;
        gap: 12px;
        z-index: 20;
    }

    .slider-dot {
        position: relative;
        min-width: 48px;
        min-height: 48px;
        cursor: pointer;
        transition: all 0.4s;
        padding: 0;
        margin: 0;
        background: transparent;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .slider-dot::before {
        content: '';
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        border: 2px solid rgba(255, 255, 255, 0.5);
        transition: all 0.4s;
    }

    .slider-dot:focus {
        outline: 2px solid white;
        outline-offset: 2px;
    }

    .slider-dot:hover::before {
        background: rgba(255, 255, 255, 0.6);
    }

    .slider-dot.active::before {
        background: var(--white);
        width: 48px;
        border-radius: 8px;
    }

    /* Slider Arrows */
    .slider-arrows {
        position: absolute;
        top: 50%;
        width: 100%;
        transform: translateY(-50%);
        display: flex;
        justify-content: space-between;
        padding: 0 40px;
        z-index: 20;
        pointer-events: none;
    }

    .slider-arrow {
        width: 64px;
        height: 64px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s;
        pointer-events: all;
        color: var(--white);
    }

    .slider-arrow:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: scale(1.1);
        border-color: rgba(255, 255, 255, 0.4);
    }

    /* Progress Bar */
    .slider-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: rgba(255, 255, 255, 0.2);
        z-index: 20;
    }

    .slider-progress-bar {
        height: 100%;
        width: 0;
        background: var(--white);
    }

    /* ===== MOBILE RESPONSIVE FIXES ===== */
    @media (max-width: 768px) {
        /* Hide arrows on mobile - they're too big and distracting */
        .slider-arrows {
            display: none !important;
        }

        /* Add spacing below banner so it doesn't overlap marquee */
        .hero-slider-container {
            margin-bottom: 32px;
        }

        /* Adjust content positioning for mobile */
        .hero-slide-content {
            top: 45%;
            padding: 0 20px;
            max-width: 100%;
        }

        /* Make text more readable on mobile */
        .hero-slide-title {
            font-size: clamp(28px, 8vw, 48px) !important;
            margin-bottom: 16px;
            text-shadow: 0 4px 16px rgba(0,0,0,0.7);
        }

        .hero-slide-subtitle {
            font-size: clamp(14px, 4vw, 18px) !important;
            margin-bottom: 24px;
            line-height: 1.5;
            text-shadow: 0 2px 12px rgba(0,0,0,0.7);
        }

        /* Make CTA button more visible and accessible */
        .hero-slide-cta {
            padding: 16px 32px !important;
            font-size: 15px !important;
            box-shadow: 0 6px 24px rgba(0,0,0,0.5) !important;
            font-weight: 600;
        }

        /* Make dots larger and more tappable on mobile */
        .slider-nav {
            bottom: 16px;
        }

        .slider-dot {
            width: 10px;
            height: 10px;
        }

        .slider-dot.active {
            width: 32px;
        }

        /* Reduce overlay darkness on mobile for better text contrast */
        .hero-slide-overlay {
            background: linear-gradient(135deg, rgba(0,0,0,0.5) 0%, rgba(0,0,0,0.25) 100%);
        }
    }

    /* ===== EXTRA SMALL MOBILE (< 480px) ===== */
    @media (max-width: 480px) {
        .hero-slide-content {
            top: 40%;
        }

        .hero-slide-title {
            font-size: 24px !important;
            margin-bottom: 12px;
        }

        .hero-slide-subtitle {
            font-size: 13px !important;
            margin-bottom: 20px;
        }

        .hero-slide-cta {
            padding: 14px 28px !important;
            font-size: 14px !important;
        }
    }

    /* SEO Section 1 - Brand Story (Top) */
    .brand-story-section {
        padding: 100px 0;
        background: var(--white);
    }

    .story-content {
        max-width: 900px;
        margin: 0 auto;
        text-align: center;
    }

    .story-content h2 {
        font-family: 'Playfair Display', serif;
        font-size: 42px;
        color: var(--charcoal);
        margin-bottom: 24px;
        line-height: 1.3;
    }

    .story-content p {
        font-size: 17px;
        color: var(--grey);
        line-height: 1.9;
        margin-bottom: 20px;
    }

    .story-highlights {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 32px;
        margin-top: 64px;
    }

    .highlight-item {
        text-align: center;
        padding: 24px;
    }

    .highlight-number {
        font-family: 'Playfair Display', serif;
        font-size: 48px;
        font-weight: 700;
        color: var(--charcoal);
        margin-bottom: 8px;
    }

    .highlight-label {
        font-size: 13px;
        color: var(--grey);
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    /* ===== CATEGORY MARQUEE SECTION - LUXURY ===== */
    .category-marquee-section {
        padding: 100px 0;
        background: linear-gradient(135deg, #FAFAFA 0%, #FFFFFF 100%);
        overflow: hidden;
    }

    .category-marquee-header {
        text-align: center;
        margin-bottom: 60px;
    }

    .category-marquee-title {
        font-family: 'Playfair Display', serif;
        font-size: 48px;
        font-weight: 700;
        color: var(--charcoal);
        margin-bottom: 16px;
    }

    .category-marquee-subtitle {
        font-size: 16px;
        color: var(--grey);
        letter-spacing: 1px;
    }

    .category-marquee-wrapper {
        position: relative;
        width: 100%;
        overflow: hidden;
        padding: 20px 0;
    }

    .category-marquee-track {
        display: flex;
        gap: 32px;
        animation: marqueeScroll 40s linear infinite;
        width: max-content;
    }

    .category-marquee-wrapper:hover .category-marquee-track {
        animation-play-state: paused;
    }

    @keyframes marqueeScroll {
        0% {
            transform: translateX(0);
        }
        100% {
            transform: translateX(-50%);
        }
    }

    .category-marquee-item {
        flex-shrink: 0;
        width: 280px;
        text-align: center;
        text-decoration: none;
        padding: 40px 32px;
        background: white;
        border: 1px solid rgba(0,0,0,0.06);
        border-radius: 16px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }

    .category-marquee-item:hover {
        transform: translateY(-8px);
        box-shadow: 0 16px 48px rgba(0,0,0,0.08);
        border-color: var(--latte);
    }

    .category-icon-wrapper {
        width: 100px;
        height: 100px;
        margin: 0 auto 24px;
        background: linear-gradient(135deg, #F5F5F5 0%, #FFFFFF 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.4s;
        border: 3px solid transparent;
    }

    .category-marquee-item:hover .category-icon-wrapper {
        background: linear-gradient(135deg, var(--latte) 0%, #E8DFD8 100%);
        border-color: var(--latte);
        transform: scale(1.1);
    }

    .category-icon {
        width: 60px;
        height: 60px;
        object-fit: contain;
    }

    .category-icon-emoji {
        font-size: 48px;
    }

    .category-marquee-name {
        font-size: 18px;
        font-weight: 600;
        color: var(--charcoal);
        margin-bottom: 8px;
        transition: color 0.3s;
    }

    .category-marquee-item:hover .category-marquee-name {
        color: var(--latte);
    }

    .category-marquee-count {
        font-size: 13px;
        color: var(--grey);
        letter-spacing: 1px;
    }

    .categories-showcase {
        padding: 100px 0;
        background: var(--white);
    }

    .section-header {
        text-align: center;
        margin-bottom: 72px;
    }

    .section-pretitle {
        font-size: 13px;
        letter-spacing: 3px;
        text-transform: uppercase;
        color: var(--grey);
        margin-bottom: 16px;
        font-weight: 500;
    }

    .section-title {
        font-family: 'Playfair Display', serif;
        font-size: 48px;
        color: var(--charcoal);
        font-weight: 700;
        line-height: 1.2;
        margin-bottom: 16px;
    }

    .section-description {
        font-size: 16px;
        color: var(--grey);
        max-width: 600px;
        margin: 0 auto;
        line-height: 1.6;
    }

    .categories-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 32px;
        margin-bottom: 64px;
    }

    .category-card {
        position: relative;
        text-decoration: none;
        overflow: hidden;
        aspect-ratio: 1;
        background: var(--off-white);
        border-radius: 4px;
        transition: transform 0.4s ease;
    }

    .category-card:hover {
        transform: translateY(-12px);
    }

    .category-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }

    .category-card:hover .category-image {
        transform: scale(1.1);
    }

    .category-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
        padding: 40px 32px;
        color: var(--white);
    }

    .category-name {
        font-size: 28px;
        font-weight: 700;
        letter-spacing: 1px;
        margin-bottom: 8px;
        font-family: 'Playfair Display', serif;
    }

    .category-count {
        font-size: 13px;
        letter-spacing: 2px;
        text-transform: uppercase;
        opacity: 0.9;
    }

    /* SEO Section 2 - Product Categories Info (Middle) - IMPROVED */
    .category-info-section {
        padding: 100px 0;
        background: linear-gradient(135deg, #F8F9FA 0%, #FFFFFF 100%);
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 80px;
        align-items: center;
    }

    .info-image {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(0,0,0,0.12);
    }

    .info-image img {
        width: 100%;
        height: 550px;
        object-fit: cover;
        transition: transform 0.6s ease;
    }

    .info-image:hover img {
        transform: scale(1.05);
    }

    .info-content h3 {
        font-family: 'Playfair Display', serif;
        font-size: 36px;
        color: var(--charcoal);
        margin-bottom: 24px;
        line-height: 1.3;
        font-weight: 700;
    }

    .info-content p {
        font-size: 17px;
        color: #4B5563;
        line-height: 1.9;
        margin-bottom: 24px;
        text-align: justify;
    }

    .info-content p strong {
        color: var(--charcoal);
        font-weight: 600;
    }

    .info-features {
        margin-top: 40px;
    }

    .feature-item {
        display: flex;
        align-items: flex-start;
        margin-bottom: 20px;
        padding: 24px;
        background: var(--white);
        border-radius: 8px;
        transition: all 0.3s ease;
        border: 1px solid rgba(0,0,0,0.06);
    }

    .feature-item:hover {
        transform: translateX(8px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        border-color: var(--latte);
    }

    .feature-icon-box {
        width: 52px;
        height: 52px;
        background: linear-gradient(135deg, #1A1A1A 0%, #2D2D2D 100%);
        color: var(--white);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        margin-right: 20px;
        flex-shrink: 0;
    }

    .feature-text h4 {
        font-size: 17px;
        font-weight: 700;
        color: var(--charcoal);
        margin-bottom: 8px;
    }

    .feature-text p {
        font-size: 15px;
        color: #6B7280;
        margin: 0;
        line-height: 1.7;
    }

    .featured-section {
        padding: 120px 0;
        background: var(--off-white);
    }

    .products-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 40px;
        margin-bottom: 64px;
    }

    .product-card {
        text-decoration: none;
        color: inherit;
        display: block;
        transition: transform 0.4s ease;
        background: var(--white);
        border-radius: 4px;
        overflow: hidden;
    }

    .product-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }

    .product-image {
        position: relative;
        padding-bottom: 125%;
        background: var(--off-white);
        overflow: hidden;
    }

    .product-image img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }

    .product-card:hover .product-image img {
        transform: scale(1.08);
    }

    .product-badge {
        position: absolute;
        top: 16px;
        right: 16px;
        background: var(--charcoal);
        color: var(--white);
        padding: 8px 16px;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        z-index: 1;
    }

    .product-info {
        padding: 24px;
        text-align: left;
    }

    .product-category {
        font-size: 11px;
        color: var(--grey);
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 12px;
        font-weight: 600;
    }

    .product-name {
        font-size: 17px;
        font-weight: 600;
        margin-bottom: 16px;
        color: var(--charcoal);
        line-height: 1.4;
    }

    .product-price {
        font-size: 16px;
        color: var(--charcoal);
        font-weight: 700;
    }

    .product-price-discount {
        color: var(--grey);
        text-decoration: line-through;
        font-weight: 400;
        margin-right: 12px;
        font-size: 14px;
    }

    .product-stock {
        font-size: 12px;
        margin-top: 12px;
        font-weight: 600;
    }

    .product-stock.in-stock {
        color: #047857;
        font-weight: 700;
    }

    .product-stock.out-stock {
        color: #EF4444;
    }

    .view-all-btn {
        display: block;
        width: fit-content;
        margin: 0 auto;
        padding: 18px 48px;
        border: 2px solid var(--charcoal);
        color: var(--charcoal);
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        letter-spacing: 3px;
        text-transform: uppercase;
        transition: all 0.4s ease;
        border-radius: 2px;
    }

    .view-all-btn:hover {
        background: var(--charcoal);
        color: var(--white);
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0,0,0,0.2);
    }

    /* SEO Section 3 - Shopping Benefits (Middle-Bottom) - IMPROVED */
    .benefits-section {
        padding: 120px 0;
        background: linear-gradient(135deg, #1A1A1A 0%, #2D2D2D 100%);
        color: var(--white);
    }

    .benefits-header {
        text-align: center;
        margin-bottom: 72px;
    }

    .benefits-header .section-pretitle {
        color: var(--latte);
        font-weight: 600;
    }

    .benefits-header .section-title {
        color: var(--white);
        font-size: 44px;
    }

    .benefits-header .section-description {
        color: rgba(255,255,255,0.85);
        font-size: 17px;
    }

    .benefits-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 40px;
    }

    .benefit-card {
        background: rgba(255,255,255,0.05);
        padding: 48px 36px;
        border-radius: 12px;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.1);
        transition: all 0.4s ease;
    }

    .benefit-card:hover {
        background: rgba(255,255,255,0.1);
        transform: translateY(-10px);
        box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        border-color: var(--latte);
    }

    .benefit-icon {
        font-size: 48px;
        margin-bottom: 24px;
        display: block;
    }

    .benefit-title {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 16px;
        color: var(--white);
        font-family: 'Playfair Display', serif;
    }

    .benefit-description {
        font-size: 16px;
        line-height: 1.8;
        color: rgba(255,255,255,0.9);
        margin-bottom: 20px;
    }

    .benefit-description strong {
        color: var(--latte);
        font-weight: 600;
    }

    .benefit-list {
        list-style: none;
        padding: 0;
        margin-top: 24px;
    }

    .benefit-list li {
        padding: 10px 0 10px 32px;
        position: relative;
        font-size: 15px;
        color: rgba(255,255,255,0.85);
        line-height: 1.6;
    }

    .benefit-list li:before {
        content: "✓";
        position: absolute;
        left: 0;
        top: 10px;
        color: var(--latte);
        font-weight: 700;
        font-size: 16px;
    }

    .features-section {
        padding: 100px 0;
        background: var(--off-white);
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 48px;
        margin-top: 72px;
    }

    .feature-card {
        text-align: center;
    }

    .feature-icon {
        font-size: 48px;
        margin-bottom: 24px;
    }

    .feature-title {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 12px;
        color: var(--charcoal);
        letter-spacing: 0.5px;
    }

    .feature-description {
        font-size: 14px;
        color: var(--grey);
        line-height: 1.6;
    }

    /* SEO Section 4 - Final Content (Bottom) - IMPROVED */
    .final-content-section {
        padding: 120px 0;
        background: linear-gradient(135deg, #FFFFFF 0%, #F8F9FA 100%);
    }

    .final-content-wrapper {
        max-width: 1100px;
        margin: 0 auto;
    }

    .final-content-header {
        text-align: center;
        margin-bottom: 64px;
    }

    .final-content-header h2 {
        font-family: 'Playfair Display', serif;
        font-size: 42px;
        color: var(--charcoal);
        margin-bottom: 24px;
        line-height: 1.3;
        font-weight: 700;
    }

    .final-content-header p {
        font-size: 18px;
        color: #4B5563;
        line-height: 1.9;
        max-width: 900px;
        margin: 0 auto;
    }

    .content-columns {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 60px;
        margin-top: 56px;
        padding: 48px;
        background: var(--white);
        border-radius: 16px;
        box-shadow: 0 8px 32px rgba(0,0,0,0.06);
    }

    .content-col h3 {
        font-family: 'Playfair Display', serif;
        font-size: 28px;
        color: var(--charcoal);
        margin-bottom: 24px;
        line-height: 1.4;
        font-weight: 700;
    }

    .content-col p {
        font-size: 16px;
        color: #4B5563;
        line-height: 1.9;
        margin-bottom: 20px;
        text-align: justify;
    }

    .content-col p strong {
        color: var(--charcoal);
        font-weight: 600;
    }

    .keyword-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 56px;
        justify-content: center;
    }

    .keyword-tag {
        padding: 12px 24px;
        background: var(--white);
        color: var(--charcoal);
        font-size: 14px;
        font-weight: 500;
        border-radius: 30px;
        border: 2px solid #E5E7EB;
        transition: all 0.3s ease;
        text-decoration: none;
    }

    .keyword-tag:hover {
        background: var(--charcoal);
        color: var(--white);
        border-color: var(--charcoal);
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    }

    @media (max-width: 1024px) {
        .products-grid {
            grid-template-columns: repeat(3, 1fr);
            gap: 32px;
        }

        .categories-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .features-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .info-grid {
            grid-template-columns: 1fr;
            gap: 48px;
        }

        .benefits-grid {
            grid-template-columns: 1fr;
            gap: 32px;
        }

        .content-columns {
            grid-template-columns: 1fr;
            gap: 48px;
        }

        .story-highlights {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 768px) {
        .hero-title {
            font-size: 48px;
        }

        .hero-subtitle {
            font-size: 18px;
        }

        .section-title {
            font-size: 36px;
        }

        .products-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        .categories-grid {
            grid-template-columns: 1fr;
        }

        .features-grid {
            grid-template-columns: 1fr;
            gap: 32px;
        }

        .story-content h2 {
            font-size: 32px;
        }

        .info-content h3 {
            font-size: 28px;
        }
    }

    @media (max-width: 480px) {
        .hero-title {
            font-size: 36px;
        }

        .hero-subtitle {
            font-size: 16px;
        }

        .section-title {
            font-size: 28px;
        }

        .products-grid {
            grid-template-columns: 1fr;
        }

        .product-info {
            padding: 16px;
        }

        .story-highlights {
            grid-template-columns: 1fr;
        }

        .story-content h2 {
            font-size: 28px;
        }

        .final-content-header h2 {
            font-size: 32px;
        }
    }
</style>

<!-- Hero Slider: Now loaded from includes/homepage-sections.php to avoid duplication -->

<!-- Popup Banner Modal -->
<?php if ($popup_banner): ?>
<div id="bannerPopup" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 99999; align-items: center; justify-content: center; padding: 20px; animation: fadeIn 0.4s ease;">
    <div style="position: relative; max-width: 900px; width: 100%; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 25px 50px rgba(0,0,0,0.5); animation: slideUp 0.5s ease;">
        <button onclick="closePopup()" style="position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.7); color: white; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; font-size: 24px; line-height: 1; z-index: 10; transition: all 0.3s; font-weight: bold;" onmouseover="this.style.background='rgba(0,0,0,0.9)'; this.style.transform='rotate(90deg)'" onmouseout="this.style.background='rgba(0,0,0,0.7)'; this.style.transform='rotate(0deg)'">
            ×
        </button>
        <a href="<?php echo htmlspecialchars($popup_banner['link_url']); ?>" onclick="closePopup()">
            <img src="<?php echo htmlspecialchars($popup_banner['image_url']); ?>" 
                 alt="<?php echo htmlspecialchars($popup_banner['title']); ?>" 
                 style="width: 100%; height: auto; display: block; max-height: 80vh; object-fit: contain;">
        </a>
        <?php if ($popup_banner['cta_text']): ?>
            <div style="position: absolute; bottom: 30px; left: 50%; transform: translateX(-50%);">
                <a href="<?php echo htmlspecialchars($popup_banner['link_url']); ?>" 
                   onclick="closePopup()" 
                   style="display: inline-block; padding: 16px 48px; background: linear-gradient(135deg, #1A1A1A 0%, #2D2D2D 100%); color: white; text-decoration: none; font-size: 16px; font-weight: 600; border-radius: 50px; letter-spacing: 1px; text-transform: uppercase; box-shadow: 0 8px 24px rgba(0,0,0,0.3); transition: all 0.3s;"
                   onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 12px 32px rgba(0,0,0,0.4)'"
                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.3)'">
                    <?php echo htmlspecialchars($popup_banner['cta_text']); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes slideUp {
    from { transform: translateY(50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
</style>

<script>
// Auto show popup after 3 seconds
setTimeout(function() {
    if (!sessionStorage.getItem('popupShown')) {
        document.getElementById('bannerPopup').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        sessionStorage.setItem('popupShown', 'true');
    }
}, 3000);

function closePopup() {
    document.getElementById('bannerPopup').style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Close when clicking outside
document.getElementById('bannerPopup')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closePopup();
    }
});

// Close with ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePopup();
    }
});
</script>
<?php endif; ?>

<!-- ========== INCLUDE LUXURY HOMEPAGE SECTIONS ========== -->
<?php include __DIR__ . '/includes/homepage-sections.php'; ?>

<!-- SEO Section 1: Brand Story (Top Section) -->
<section class="brand-story-section">
    <div class="container">
        <div class="story-content">
            <h2>Dorve.id - Pusat Fashion Pria & Wanita Indonesia untuk Gaya Kekinian</h2>
            <p>
                Selamat datang di <strong>Dorve.id</strong>, pusat <strong>fashion pria</strong>, <strong>fashion wanita</strong>, dan <strong>fashion unisex</strong> terlengkap di Indonesia. Sebagai <strong>toko baju online terpercaya</strong>, kami menghadirkan koleksi <strong>baju kekinian</strong> yang modern, stylish, dan berkualitas tinggi untuk semua kalangan. Di Dorve.id, fashion bukan sekadar pakaian—ini adalah cara Anda mengekspresikan kepribadian dan kepercayaan diri.
            </p>
            <p>
                <strong>Dorve.id</strong> berkomitmen menjadi destinasi belanja <strong>outfit terbaru</strong> yang menawarkan <strong>baju trendy</strong> dengan harga terjangkau tanpa mengorbankan kualitas. Dari <strong>dress wanita</strong> elegan, <strong>kemeja pria</strong> formal, hingga <strong>hoodie</strong> dan <strong>kaos</strong> casual, setiap produk dipilih dengan cermat untuk memastikan Anda mendapatkan fashion berkualitas premium dengan harga bersahabat.
            </p>
        </div>

        <div class="story-highlights">
            <div class="highlight-item">
                <div class="highlight-number">10K+</div>
                <div class="highlight-label">Produk Tersedia</div>
            </div>
            <div class="highlight-item">
                <div class="highlight-number">50K+</div>
                <div class="highlight-label">Pelanggan Puas</div>
            </div>
            <div class="highlight-item">
                <div class="highlight-number">4.8/5</div>
                <div class="highlight-label">Rating Toko</div>
            </div>
            <div class="highlight-item">
                <div class="highlight-number">24/7</div>
                <div class="highlight-label">Customer Service</div>
            </div>
        </div>
    </div>
</section>

<!-- SECTION REMOVED: Duplicate "Jelajahi Koleksi Kami" - Already exist in homepage-sections.php after brand story -->

<!-- SEO Section 2: Product Categories Info (Middle Section) -->
<section class="category-info-section">
    <div class="container">
        <div class="info-grid">
            <div class="info-image">
                <img src="https://images.pexels.com/photos/972995/pexels-photo-972995.jpeg?auto=compress&cs=tinysrgb&w=800"
                     alt="Koleksi Baju Wanita Kekinian di Dorve House"
                     loading="lazy">
            </div>
            <div class="info-content">
                <h3>Koleksi Baju Wanita Lengkap untuk Setiap Gaya</h3>
                <p>
                    Temukan <strong>baju wanita</strong> terlengkap di Dorve House! Dari <strong>dress wanita</strong> elegan untuk acara formal, <strong>blouse wanita trendy</strong> untuk kantor, hingga <strong>celana wanita murah</strong> untuk aktivitas sehari-hari. Kami menghadirkan <strong>model baju terbaru</strong> yang selalu update mengikuti tren fashion terkini.
                </p>
                <p>
                    Koleksi <strong>baju wanita murah berkualitas</strong> kami tersedia dalam berbagai ukuran, termasuk <strong>baju wanita big size murah</strong> yang tetap stylish dan nyaman. Setiap produk dirancang untuk memberikan kenyamanan maksimal tanpa mengorbankan penampilan.
                </p>

                <div class="info-features">
                    <div class="feature-item">
                        <div class="feature-icon-box">👗</div>
                        <div class="feature-text">
                            <h4>Dress Wanita untuk Semua Acara</h4>
                            <p>Mini dress, midi dress, hingga maxi dress dengan desain terkini</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-box">👚</div>
                        <div class="feature-text">
                            <h4>Tops & Blouse Trendy</h4>
                            <p>Koleksi atasan wanita untuk mix and match outfit sempurna</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-box">👖</div>
                        <div class="feature-text">
                            <h4>Celana & Rok Kekinian</h4>
                            <p>Dari jeans hingga kulot, temukan bottom wear favorit Anda</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Old New Arrivals section - REPLACED by luxury version in homepage-sections.php -->
<?php /* COMMENTED OUT - Using new luxury sections
<?php if (count($new_arrivals) > 0): ?>
<section class="featured-section">
... OLD CODE ...
</section>
<?php endif; ?>
*/ ?>

<!-- SEO Section 3: Men's Fashion & Couple Collection (Middle Section) -->
<section class="category-info-section" style="background: var(--white);">
    <div class="container">
        <div class="info-grid">
            <div class="info-content">
                <h3>Fashion Pria Kekinian & Baju Couple Terlengkap</h3>
                <p>
                    Dorve House juga menawarkan koleksi <strong>baju pria</strong> lengkap untuk pria modern! Dari <strong>kemeja pria lengan panjang murah</strong> untuk acara formal, <strong>kaos pria keren</strong> untuk casual look, hingga <strong>hoodie pria keren</strong> untuk gaya streetwear yang nyaman. Setiap produk <strong>baju pria terbaru</strong> kami dirancang dengan memperhatikan detail dan kualitas material terbaik.
                </p>
                <p>
                    Tak lupa, kami menghadirkan koleksi <strong>baju couple</strong> eksklusif untuk Anda dan pasangan! Temukan <strong>kaos couple keren</strong>, <strong>hoodie couple matching</strong>, hingga <strong>jaket couple keren</strong> yang sempurna untuk menunjukkan chemistry Anda. Cocok juga untuk <strong>baju family gathering</strong> dan acara bersama keluarga.
                </p>

                <div class="info-features">
                    <div class="feature-item">
                        <div class="feature-icon-box">👔</div>
                        <div class="feature-text">
                            <h4>Kemeja & Formal Wear</h4>
                            <p>Koleksi kemeja pria untuk tampilan profesional dan elegan</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-box">👕</div>
                        <div class="feature-text">
                            <h4>Kaos & Casual Wear</h4>
                            <p>T-shirt pria dengan desain unik dan material premium</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-box">🧥</div>
                        <div class="feature-text">
                            <h4>Jaket & Hoodie</h4>
                            <p>Outerwear stylish untuk melengkapi penampilan Anda</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon-box">👫</div>
                        <div class="feature-text">
                            <h4>Koleksi Couple & Family</h4>
                            <p>Matching outfit untuk pasangan dan keluarga</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="info-image">
                <img src="https://images.pexels.com/photos/1040945/pexels-photo-1040945.jpeg?auto=compress&cs=tinysrgb&w=800"
                     alt="Koleksi Baju Pria dan Couple di Dorve House"
                     loading="lazy">
            </div>
        </div>
    </div>
</section>

<!-- SEO Section 4: Shopping Benefits (Dark Section) -->
<section class="benefits-section">
    <div class="container">
        <div class="benefits-header">
            <div class="section-pretitle">Keunggulan Dorve House</div>
            <h2 class="section-title">Kenapa Belanja Baju Online di Dorve House?</h2>
            <p class="section-description">Pengalaman berbelanja fashion online yang mudah, aman, dan menyenangkan</p>
        </div>

        <div class="benefits-grid">
            <div class="benefit-card">
                <div class="benefit-icon">🛒</div>
                <h3 class="benefit-title">Belanja Online Mudah & Cepat</h3>
                <p class="benefit-description">
                    <strong>Toko baju online terpercaya</strong> dengan sistem checkout yang simpel. Cukup 3 langkah untuk menyelesaikan pembelian Anda. Interface user-friendly membuat Anda mudah menemukan <strong>baju kekinian</strong> yang sesuai dengan gaya.
                </p>
                <ul class="benefit-list">
                    <li>Pencarian produk cepat dan akurat</li>
                    <li>Filter kategori lengkap</li>
                    <li>Checkout dalam 3 langkah mudah</li>
                    <li>Multiple payment options</li>
                </ul>
            </div>

            <div class="benefit-card">
                <div class="benefit-icon">💳</div>
                <h3 class="benefit-title">Pembayaran Aman & Fleksibel</h3>
                <p class="benefit-description">
                    Nikmati berbagai metode pembayaran yang aman di <strong>toko baju online</strong> kami. Dari transfer bank, e-wallet, hingga COD (Cash on Delivery) tersedia untuk kemudahan Anda <strong>beli baju online</strong>.
                </p>
                <ul class="benefit-list">
                    <li>Transfer bank semua bank major</li>
                    <li>E-wallet (GoPay, OVO, DANA, ShopeePay)</li>
                    <li>COD untuk area tertentu</li>
                    <li>Cicilan 0% tersedia</li>
                </ul>
            </div>

            <div class="benefit-card">
                <div class="benefit-icon">🎁</div>
                <h3 class="benefit-title">Promo & Diskon Setiap Hari</h3>
                <p class="benefit-description">
                    Dapatkan <strong>baju murah</strong> dengan promo menarik! Flash sale, voucher diskon, hingga program referral dengan komisi menguntungkan. <strong>Jual baju</strong> berkualitas dengan harga terjangkau adalah misi kami.
                </p>
                <ul class="benefit-list">
                    <li>Flash sale setiap minggu</li>
                    <li>Voucher diskon untuk member baru</li>
                    <li>Reward points setiap pembelian</li>
                    <li>Program referral komisi hingga 10%</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section">
    <div class="container">
        <div class="section-header">
            <div class="section-pretitle">Layanan Terbaik</div>
            <h2 class="section-title">Pengalaman Berbelanja Dorve House</h2>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🚚</div>
                <h3 class="feature-title">Gratis Ongkir</h3>
                <p class="feature-description">Nikmati gratis ongkir untuk pembelian di atas Rp 500.000 ke seluruh Indonesia</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3 class="feature-title">Pembayaran Aman</h3>
                <p class="feature-description">Belanja dengan tenang menggunakan payment gateway terenkripsi kami</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💎</div>
                <h3 class="feature-title">Kualitas Premium</h3>
                <p class="feature-description">Hanya material terbaik dan craftsmanship sempurna di setiap produk</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💬</div>
                <h3 class="feature-title">Customer Service 24/7</h3>
                <p class="feature-description">Tim support kami siap membantu Anda kapan saja via WhatsApp</p>
            </div>
        </div>
    </div>
</section>

<!-- Old Featured Products - REPLACED by luxury version in homepage-sections.php -->
<?php /* COMMENTED OUT - Using new luxury sections 
<?php if (count($featured_products) > 0): ?>
<section class="featured-section" style="background: var(--white);">
    <div class="container">
        <div class="section-header">
            <div class="section-pretitle">Pilihan Terbaik Kami</div>
            <h2 class="section-title">Koleksi Unggulan</h2>
            <p class="section-description">Produk favorit pilihan tim kami dari koleksi musim ini</p>
        </div>

        <div class="products-grid">
            <?php foreach ($featured_products as $product): ?>
                <a href="/pages/product-detail.php?id=<?php echo $product['id']; ?>" class="product-card">
                    <div class="product-image">
                        <?php if ($product['is_featured']): ?>
                            <div class="product-badge">Unggulan</div>
                        <?php endif; ?>
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <img src="/public/images/image.png" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <?php if ($product['category_name']): ?>
                            <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                        <?php endif; ?>
                        <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                        <div class="product-price">
                            <?php if ($product['discount_price']): ?>
                                <span class="product-price-discount"><?php echo formatPrice($product['price']); ?></span>
                                <?php echo formatPrice($product['discount_price']); ?>
                            <?php else: ?>
                                <?php echo formatPrice($product['price']); ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($product['stock'] > 0): ?>
                            <div class="product-stock in-stock">Tersedia</div>
                        <?php else: ?>
                            <div class="product-stock out-stock">Stok Habis</div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <a href="/pages/all-products.php" class="view-all-btn">Lihat Semua Produk</a>
    </div>
</section>
<?php endif; ?>
*/ ?>

<!-- SEO Section 5: Final Content (Bottom Section) -->
<section class="final-content-section">
    <div class="container">
        <div class="final-content-wrapper">
            <div class="final-content-header">
                <h2>Belanja Fashion Online Terlengkap di Indonesia</h2>
                <p>Dorve House hadir sebagai solusi lengkap untuk kebutuhan fashion Anda. Dari baju casual hingga formal, dari pria hingga wanita, semuanya ada di sini dengan harga terjangkau dan kualitas terjamin.</p>
            </div>

            <div class="content-columns">
                <div class="content-col">
                    <h3>Komitmen Kualitas & Kepuasan Pelanggan</h3>
                    <p>
                        Sebagai <strong>toko baju online terpercaya</strong>, kami memastikan setiap produk yang sampai ke tangan Anda adalah yang terbaik. Proses quality control ketat dilakukan untuk menjaga standar kualitas <strong>baju murah berkualitas</strong> kami.
                    </p>
                    <p>
                        Kepuasan pelanggan adalah prioritas utama. Oleh karena itu, kami menyediakan return policy yang customer-friendly dan customer service yang responsif 24/7 untuk menjawab semua pertanyaan Anda tentang produk <strong>fashion pria kekinian</strong> dan <strong>fashion wanita trendy</strong> kami.
                    </p>
                    <p>
                        Bergabunglah dengan ribuan pelanggan puas yang telah mempercayai Dorve House sebagai destinasi <strong>belanja baju online</strong> favorit mereka. Dapatkan update produk terbaru dan promo eksklusif dengan follow akun media sosial kami!
                    </p>
                </div>

                <div class="content-col">
                    <h3>Pengiriman Cepat & Aman ke Seluruh Indonesia</h3>
                    <p>
                        Kami bekerjasama dengan ekspedisi terpercaya untuk memastikan <strong>baju online</strong> pesanan Anda sampai dengan cepat dan aman. Gratis ongkir tersedia untuk pembelian di atas Rp 500.000 ke seluruh Indonesia, termasuk Jakarta, Surabaya, Bandung, Medan, dan kota-kota besar lainnya.
                    </p>
                    <p>
                        Sistem tracking real-time memungkinkan Anda memantau perjalanan paket dari gudang hingga ke rumah. Packaging premium kami memastikan produk <strong>baju kekinian</strong> Anda tiba dalam kondisi sempurna.
                    </p>
                    <p>
                        Untuk area tertentu, kami juga menyediakan layanan COD (Cash on Delivery) sehingga Anda bisa bayar langsung saat barang sampai. Keamanan dan kenyamanan berbelanja adalah jaminan kami untuk Anda.
                    </p>
                </div>
            </div>

            <div class="keyword-tags">
                <span class="keyword-tag">Dorve</span>
                <span class="keyword-tag">Dorve House</span>
                <span class="keyword-tag">Dorve House Official</span>
                <span class="keyword-tag">Baju Wanita</span>
                <span class="keyword-tag">Baju Pria</span>
                <span class="keyword-tag">Fashion Wanita</span>
                <span class="keyword-tag">Baju Online</span>
                <span class="keyword-tag">Toko Baju Online</span>
                <span class="keyword-tag">Baju Kekinian</span>
                <span class="keyword-tag">Baju Trendy</span>
                <span class="keyword-tag">Fashion Pria</span>
                <span class="keyword-tag">Dress Wanita</span>
                <span class="keyword-tag">Kemeja Pria</span>
                <span class="keyword-tag">Baju Couple</span>
                <span class="keyword-tag">Fashion Unisex</span>
                <span class="keyword-tag">Baju Murah</span>
                <span class="keyword-tag">Model Baju Terbaru</span>
                <span class="keyword-tag">Kaos Pria</span>
                <span class="keyword-tag">Blouse Wanita</span>
                <span class="keyword-tag">Hoodie Pria</span>
                <span class="keyword-tag">Celana Wanita</span>
            </div>
        </div>
    </div>
</section>

<!-- ========== POPUP BANNER (FROM ADMIN PANEL) ========== -->
<?php if ($popup_banner): ?>
<div id="popupBanner" class="popup-banner-overlay">
    <div class="popup-banner-container">
        <button onclick="closePopupBanner()" class="popup-banner-close" aria-label="Close popup">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
        
        <div class="popup-banner-content">
            <?php if (!empty($popup_banner['link_url'])): ?>
                <a href="<?= htmlspecialchars($popup_banner['link_url']) ?>" onclick="closePopupBanner()">
            <?php endif; ?>
            
            <img src="<?= htmlspecialchars($popup_banner['image_url']) ?>" 
                 alt="<?= htmlspecialchars($popup_banner['title'] ?? 'Promo Dorve.id') ?>" 
                 class="popup-banner-image">
            
            <?php if (!empty($popup_banner['link_url'])): ?>
                </a>
            <?php endif; ?>
            
            <?php if (!empty($popup_banner['cta_text']) && !empty($popup_banner['link_url'])): ?>
                <a href="<?= htmlspecialchars($popup_banner['link_url']) ?>" 
                   class="popup-banner-cta" 
                   onclick="closePopupBanner()">
                    <?= htmlspecialchars($popup_banner['cta_text']) ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 8px;">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.popup-banner-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(8px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    animation: fadeInPopup 0.4s ease;
}

.popup-banner-overlay.show {
    display: flex;
}

@keyframes fadeInPopup {
    from { opacity: 0; }
    to { opacity: 1; }
}

.popup-banner-container {
    position: relative;
    max-width: 700px;
    width: 100%;
    background: var(--white);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(0,0,0,0.5);
    animation: slideUpPopup 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes slideUpPopup {
    from {
        transform: translateY(50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.popup-banner-content {
    position: relative;
}

.popup-banner-image {
    width: 100%;
    height: auto;
    max-height: 80vh;
    object-fit: contain;
    display: block;
}

.popup-banner-close {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 44px;
    height: 44px;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(10px);
    border: none;
    border-radius: 50%;
    color: var(--white);
    cursor: pointer;
    transition: all 0.3s;
    z-index: 10;
    display: flex;
    align-items: center;
    justify-content: center;
}

.popup-banner-close:hover {
    background: rgba(0, 0, 0, 0.9);
    transform: rotate(90deg);
}

.popup-banner-cta {
    position: absolute;
    bottom: 32px;
    left: 50%;
    transform: translateX(-50%);
    padding: 18px 48px;
    background: var(--charcoal);
    color: var(--white);
    text-decoration: none;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    font-size: 14px;
    border-radius: 50px;
    display: inline-flex;
    align-items: center;
    transition: all 0.3s;
    box-shadow: 0 8px 24px rgba(0,0,0,0.3);
}

.popup-banner-cta:hover {
    background: var(--latte);
    color: var(--charcoal);
    transform: translateX(-50%) translateY(-3px);
    box-shadow: 0 12px 32px rgba(0,0,0,0.4);
}

.popup-banner-cta svg {
    transition: transform 0.3s;
}

.popup-banner-cta:hover svg {
    transform: translateX(5px);
}

@media (max-width: 768px) {
    .popup-banner-container {
        max-width: 95%;
        border-radius: 16px;
    }
    
    .popup-banner-close {
        width: 40px;
        height: 40px;
        top: 16px;
        right: 16px;
    }
    
    .popup-banner-cta {
        padding: 16px 36px;
        font-size: 13px;
        bottom: 24px;
    }
}
</style>

<script>
// Show popup after 3 seconds (only once per session)
setTimeout(function() {
    if (!sessionStorage.getItem('popupShown_<?= $popup_banner['id'] ?>')) {
        document.getElementById('popupBanner').classList.add('show');
        document.body.style.overflow = 'hidden';
        sessionStorage.setItem('popupShown_<?= $popup_banner['id'] ?>', 'true');
    }
}, 3000);

function closePopupBanner() {
    document.getElementById('popupBanner').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Close on outside click
document.getElementById('popupBanner')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closePopupBanner();
    }
});

// Close on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePopupBanner();
    }
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- Slider script moved to homepage-sections.php -->