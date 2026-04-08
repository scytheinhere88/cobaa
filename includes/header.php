<?php
if (!isset($pdo)) {
require_once __DIR__ . '/../config.php';
}

// SEO Helper included but not called automatically to avoid errors
if (file_exists(__DIR__ . '/seo-helper.php')) {
require_once __DIR__ . '/seo-helper.php';
}

// Language system disabled - site is Indonesian only
$current_lang = 'id';
$cart_count = getCartCount();
// Fixed: Check if function exists before calling
$canonical_url = function_exists('getCanonicalUrl') ? getCanonicalUrl() : ($_SERVER['REQUEST_URI'] ?? '/');
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="theme-color" content="#000000">
<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
<meta name="googlebot" content="index, follow">
<meta name="author" content="Dorve.id - Pusat Fashion Indonesia">
<meta name="publisher" content="Dorve.id">
<meta name="format-detection" content="telephone=no">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://images.pexels.com">
<link rel="dns-prefetch" href="https://fonts.googleapis.com">
<link rel="dns-prefetch" href="https://images.pexels.com">
<meta property="og:site_name" content="Dorve.id | Pusat Fashion Pria & Wanita Indonesia">
<meta property="og:type" content="<?php echo $og_type ?? 'website'; ?>">
<meta property="og:title" content="<?php echo $page_title ?? 'Dorve.id | Pusat Fashion Pria & Wanita Indonesia – Toko Baju Online Kekinian & Terlengkap'; ?>">
<meta property="og:description" content="<?php echo $page_description ?? 'Dorve.id adalah pusat fashion pria, wanita & unisex di Indonesia. Koleksi lengkap baju kekinian, dress, kemeja, kaos, hoodie dan outfit terbaru dengan harga terjangkau. Belanja aman, cepat & terpercaya di toko resmi Dorve.id.'; ?>">
<meta property="og:url" content="<?php echo $canonical_url; ?>">
<meta property="og:image" content="<?php echo $og_image ?? 'https://dorve.id/public/images/logo.png'; ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@dorve.id">
<meta name="twitter:title" content="<?php echo $page_title ?? 'Dorve.id | Pusat Fashion Pria & Wanita Indonesia'; ?>">
<meta name="twitter:description" content="<?php echo $page_description ?? 'Dorve.id pusat fashion pria wanita & unisex Indonesia. Baju kekinian, dress, kemeja, kaos trendy dengan harga terjangkau.'; ?>">
<meta name="twitter:image" content="<?php echo $og_image ?? 'https://dorve.id/public/images/logo.png'; ?>">
<link rel="canonical" href="<?php echo $canonical_url; ?>">
<title><?php echo $page_title ?? 'Dorve.id | Pusat Fashion Pria & Wanita Indonesia – Toko Baju Online Kekinian & Terlengkap'; ?></title>
<meta name="description" content="<?php echo $page_description ?? 'Dorve.id adalah pusat fashion pria, wanita & unisex di Indonesia. Koleksi lengkap baju kekinian, dress, kemeja, kaos, hoodie dan outfit terbaru dengan harga terjangkau. Belanja aman, cepat & terpercaya di toko resmi Dorve.id.'; ?>">
<meta name="keywords" content="<?php echo $page_keywords ?? 'dorve.id, dorve id, toko baju online, fashion pria, fashion wanita, baju kekinian, baju trendy, dress wanita, kemeja pria, kaos, hoodie, baju online murah, fashion unisex, toko fashion indonesia, baju couple, outfit kekinian, model baju terbaru, fashion online indonesia'; ?>">
<link rel="icon" type="image/svg+xml" href="/public/images/favicon.svg">
<link rel="icon" type="image/x-icon" href="/public/images/fav.ico">
<link rel="shortcut icon" type="image/x-icon" href="/public/images/fav.ico">
<link rel="apple-touch-icon" href="/public/images/favicon.svg">
<link rel="manifest" href="/manifest.json">

    <!-- UX Enhancement Layer -->
    <link rel="stylesheet" href="/public/css/dorve-enhance.css">
    <link rel="stylesheet" href="/public/css/dorve-mobile.css">
    <link rel="stylesheet" href="/public/css/dorve-pro.css">

<!-- Structured Data -->
<script type="application/ld+json">
{
"@context": "https://schema.org",
"@type": "Organization",
"name": "Dorve.id",
"alternateName": "Dorve",
"url": "https://dorve.id",
"logo": "https://dorve.id/public/images/logo.png",
"description": "Pusat fashion pria, wanita & unisex terlengkap di Indonesia. Koleksi baju kekinian, dress, kemeja, kaos, hoodie dengan harga terjangkau.",
"address": {
"@type": "PostalAddress",
"streetAddress": "Jl. Anggur No. 43C (Gang Hello Ponsel) Lk. VII, Kelurahan Bandar Senembah, Kecamatan Binjai Barat",
"addressLocality": "Binjai",
"addressRegion": "Sumatera Utara",
"postalCode": "20719",
"addressCountry": "ID"
},
"contactPoint": {
"@type": "ContactPoint",
"contactType": "Customer Service",
"availableLanguage": "Indonesian"
},
"sameAs": [
"https://www.instagram.com/dorve.id",
"https://www.tiktok.com/@dorve.id",
"https://www.facebook.com/dorve.id",
"https://shopee.co.id/dorve.id",
"https://id.pinterest.com/dorveid"
]
}
</script>

<script type="application/ld+json">
{
"@context": "https://schema.org",
"@type": "WebSite",
"name": "Dorve.id - Toko Fashion Online Indonesia",
"alternateName": "Dorve.id",
"url": "https://dorve.id",
"potentialAction": {
"@type": "SearchAction",
"target": {
"@type": "EntryPoint",
"urlTemplate": "https://dorve.id/pages/all-products.php?search={search_term_string}"
},
"query-input": "required name=search_term_string"
}
}
</script>

<script type="application/ld+json">
{
"@context": "https://schema.org",
"@type": "LocalBusiness",
"@id": "https://dorve.id/#localbusiness",
"name": "Dorve.id",
"description": "Toko fashion online terpercaya di Indonesia dengan koleksi lengkap baju pria, wanita & unisex. Pengiriman ke seluruh Indonesia.",
"url": "https://dorve.id",
"telephone": "+62-813-7737-8859",
"image": "https://dorve.id/public/images/logo.png",
"logo": "https://dorve.id/public/images/logo.png",
"priceRange": "Rp 50.000 - Rp 500.000",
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
"latitude": "3.6007",
"longitude": "98.4853"
},
"openingHoursSpecification": [
{
"@type": "OpeningHoursSpecification",
"dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"],
"opens": "09:00",
"closes": "18:00"
}
],
"paymentAccepted": "Cash, Credit Card, Bank Transfer, E-Wallet",
"areaServed": {
"@type": "Country",
"name": "Indonesia"
}
}
</script>

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* Font loading optimization */
@font-face {
  font-family: 'Inter';
  font-display: swap;
}
@font-face {
  font-family: 'Playfair Display';
  font-display: swap;
}
</style>

<!-- Preload critical assets -->
<link rel="preload" href="/public/images/logo.png" as="image" type="image/png">

<?php
// Preload LCP image (first banner) for faster load
if (!empty($slider_banners) && isset($slider_banners[0])) {
    $lcpImage = $slider_banners[0]['image_url'];
    echo '<link rel="preload" as="image" href="' . htmlspecialchars($lcpImage) . '" fetchpriority="high">';
}
?>

<!-- All styles are included inline for optimal performance -->

<style>
/* ── Header Core (non-conflicting with external CSS) ─── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --cream: #F5EFE7; --blush: #FFEDE8; --latte: #E8C5A6;
    --charcoal: #1A1A1A; --grey: #6F6F6F; --white: #FFFFFF;
}
body { font-family: 'Inter', -apple-system, sans-serif; color: var(--charcoal); background: var(--white); line-height: 1.6; overflow-x: hidden; }
h1,h2,h3,h4,h5,h6 { font-family: 'Playfair Display', Georgia, serif; font-weight: 500; line-height: 1.2; }
img { max-width: 100%; height: auto; display: block; }
a { color: inherit; text-decoration: none; }
button { cursor: pointer; font-family: inherit; }

/* ── Topbar ─────────────────────────────────────────── */
.header-top {
    background: var(--charcoal); color: rgba(255,255,255,.85);
    padding: 8px 16px; font-size: 12px; text-align: center;
    position: sticky; top: 0; z-index: 1003;
    letter-spacing: .04em;
}
@media (max-width: 480px) { .header-top { font-size: 11px; padding: 7px 12px; } }

/* ── Main Header ────────────────────────────────────── */
.main-header {
    background: #fff;
    border-bottom: 1px solid rgba(0,0,0,.08);
    position: sticky;
    top: 34px;
    z-index: 1001;
    transition: box-shadow .3s ease;
}
.main-header.scrolled {
    box-shadow: 0 2px 16px rgba(0,0,0,.07);
    background: rgba(255,255,255,.97);
}

/* ── Global: mobile-only elements hidden on desktop ─────── */
.mobile-nav-drawer { display: none !important; }

/* ═══ DESKTOP HEADER ════════════════════════════════ */
.header-desktop { display: flex !important; }
.header-mobile  { display: none !important; }

.header-container {
    max-width: 1400px; margin: 0 auto;
    padding: 0 32px; height: 68px;
    display: flex; align-items: center;
    justify-content: space-between; gap: 32px;
}

/* Logo */
.logo { display: flex; align-items: center; flex-shrink: 0; }
.logo img { height: 52px !important; width: auto !important; object-fit: contain; }
.logo:hover img { opacity: .85; }

/* Nav links */
.main-nav {
    display: flex; align-items: center; gap: 4px;
    flex: 1; justify-content: center;
}
.main-nav > a {
    font-size: 12px; font-weight: 500; letter-spacing: .08em;
    text-transform: uppercase; color: #5c5650;
    padding: 8px 12px; border-radius: 6px;
    transition: color .2s, background .2s;
    position: relative;
}
.main-nav > a:hover, .main-nav > a.active { color: var(--charcoal); background: #f5efe7; }

/* Desktop actions */
.header-actions-desktop { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }

/* Inline search */
.search-bar-inline { position: relative; }
.search-bar-inline form { display: flex; align-items: center; position: relative; }
.search-bar-inline svg { position: absolute; left: 10px; width: 15px; height: 15px; stroke: #9c9088; pointer-events: none; flex-shrink: 0; }
.search-bar-inline input {
    width: 220px; padding: 8px 12px 8px 32px !important;
    border: 1.5px solid rgba(0,0,0,.1) !important; border-radius: 50px !important;
    font-size: 13px !important; background: #f5efe7 !important;
    min-height: auto !important; transition: all .2s ease !important;
    outline: none;
}
.search-bar-inline input:focus { background: #fff !important; border-color: #1a1a1a !important; width: 270px; }

/* Header icon buttons */
.hdr-icon-btn {
    position: relative; display: flex; align-items: center; gap: 5px;
    padding: 7px 9px; border-radius: 8px; color: #1a1a1a;
    transition: background .2s; cursor: pointer; min-height: auto !important; min-width: auto !important;
}
.hdr-icon-btn:hover { background: #f5efe7; }
.hdr-icon-btn svg { width: 20px !important; height: 20px !important; stroke: #1a1a1a; flex-shrink: 0; display: block; }
.hdr-account-label { font-size: 12.5px; font-weight: 500; }
.hdr-btn-login {
    padding: 8px 18px; background: #1a1a1a; color: #fff;
    border-radius: 8px; font-size: 13px; font-weight: 600;
    letter-spacing: .03em; transition: background .2s; white-space: nowrap;
}
.hdr-btn-login:hover { background: #333; }

/* Cart count badge */
.cart-count {
    position: absolute; top: 3px; right: 3px;
    width: 16px; height: 16px; background: #1a1a1a; color: #fff;
    font-size: 9px; font-weight: 700; border-radius: 50%;
    display: flex; align-items: center; justify-content: center; line-height: 1;
}

/* ═══ MOBILE HEADER ════════════════════════════════ */
@media (max-width: 968px) {
    .header-desktop { display: none !important; }
    .header-mobile  { display: block !important; }
    .main-header { top: 33px; }

    /* Row 1: hamburger | logo (center) | spacer */
    .header-mobile-row1 {
        display: flex; align-items: center;
        justify-content: space-between;
        padding: 10px 14px; min-height: 52px;
        position: relative;
    }
    .mobile-menu-toggle {
        display: flex !important; align-items: center; justify-content: center;
        width: 40px; height: 40px; background: none; border: none;
        border-radius: 8px; flex-shrink: 0; transition: background .2s;
        min-height: auto !important; min-width: auto !important;
        padding: 0; position: relative; z-index: 2;
    }
    .mobile-menu-toggle:hover { background: #f5efe7; }
    .mobile-menu-toggle svg { width: 22px !important; height: 22px !important; stroke: #1a1a1a; flex-shrink: 0; display: block; }

    .logo-mobile {
        position: absolute; left: 50%; top: 50%;
        transform: translate(-50%, -50%);
        display: flex; align-items: center;
    }
    .logo-mobile img { height: 42px !important; width: auto !important; object-fit: contain !important; }
    .mobile-row1-spacer { width: 40px; flex-shrink: 0; }

    /* Row 2: search + cart + account */
    .header-mobile-row2 {
        display: flex; align-items: center;
        gap: 8px; padding: 0 12px 10px;
    }
    .mobile-search-form {
        flex: 1; display: flex; align-items: center;
        background: #f5f5f5; border-radius: 10px;
        padding: 0 12px; gap: 8px; height: 42px;
        border: 1.5px solid transparent;
        transition: border-color .2s, background .2s;
    }
    .mobile-search-form:focus-within { background: #fff; border-color: #1a1a1a; }
    .mobile-search-form svg { width: 16px !important; height: 16px !important; stroke: #9c9088; flex-shrink: 0; display: block; }
    .mobile-search-form input {
        flex: 1; background: none !important; border: none !important;
        outline: none !important; font-size: 14px !important; color: #1a1a1a !important;
        padding: 0 !important; min-height: auto !important; box-shadow: none !important; width: 100%;
    }
    .mobile-search-form input::placeholder { color: #9c9088; font-size: 13.5px; }

    .mobile-icon-btn {
        position: relative; display: flex; align-items: center; justify-content: center;
        width: 42px; height: 42px; flex-shrink: 0; border-radius: 10px;
        background: #f5f5f5; transition: background .2s;
        min-height: auto !important; min-width: auto !important; border: none;
    }
    .mobile-icon-btn:hover, .mobile-icon-btn:active { background: #ebe5de; }
    .mobile-icon-btn svg { width: 20px !important; height: 20px !important; stroke: #1a1a1a; display: block; flex-shrink: 0; }
    .mobile-icon-btn .cart-count { top: 4px; right: 4px; width: 15px; height: 15px; font-size: 8px; }

    /* Mobile nav drawer */
    .mobile-nav-drawer {
        display: none; flex-direction: column;
        background: #fff; border-top: 1px solid rgba(0,0,0,.06);
        padding: 6px 0 12px; position: absolute;
        left: 0; right: 0; top: 100%;
        box-shadow: 0 6px 20px rgba(0,0,0,.1); z-index: 100;
        animation: navSlideDown .2s ease;
    }
    .mobile-nav-drawer.active { display: flex !important; }
    @keyframes navSlideDown { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
    .mobile-nav-drawer a {
        padding: 13px 20px; font-size: 14px; font-weight: 500;
        color: #1a1a1a; display: flex; align-items: center; gap: 10px;
        border-bottom: 1px solid rgba(0,0,0,.04); transition: background .15s;
    }
    .mobile-nav-drawer a:last-child { border-bottom: none; }
    .mobile-nav-drawer a:hover { background: #faf7f4; }
}
@media (max-width: 380px) {
    .header-mobile-row1 { padding: 8px 10px; }
    .header-mobile-row2 { padding: 0 10px 8px; gap: 6px; }
    .logo-mobile img { height: 30px !important; }
    .mobile-icon-btn { width: 38px; height: 38px; }
}

/* ── Announcement / Marquee ─────────────────────────── */
.announcement-bar {
    background: linear-gradient(90deg, #1a1a1a 0%, #333 100%);
    color: rgba(255,255,255,.85); padding: 10px 0;
    overflow: hidden; position: relative; z-index: 1002;
}
.announcement-content {
    display: inline-block; white-space: nowrap;
    animation: marquee 20s linear infinite; padding-left: 100%;
    font-size: 12px; letter-spacing: .04em;
}
@keyframes marquee { 0%{transform:translateX(0)} 100%{transform:translateX(-100%)} }
.announcement-bar:hover .announcement-content { animation-play-state: paused; }
@media (max-width: 768px) { .announcement-content { animation-duration: 12s !important; } }
@media (max-width: 480px) { .announcement-content { animation-duration: 9s !important; } }

/* ── Container ──────────────────────────────────────── */
.container { max-width: 1400px; margin: 0 auto; padding: 0 40px; }
@media (max-width: 768px) { .container { padding: 0 16px; } }

/* ── WhatsApp float ─────────────────────────────────── */
.whatsapp-float {
    position: fixed; bottom: 80px; right: 20px; z-index: 900;
    background: #25D366; width: 52px; height: 52px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 4px 12px rgba(37,211,102,.4); transition: all .3s;
}
.whatsapp-float:hover { transform: scale(1.1); }
.whatsapp-float svg { width: 26px !important; height: 26px !important; fill: white; }
@media (max-width: 768px) { .whatsapp-float { bottom: 90px; right: 16px; width: 48px; height: 48px; } }

/* ── Promo Modal ────────────────────────────────────── */
.promo-banner-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.7); z-index:9999; align-items:center; justify-content:center; }
.promo-banner-overlay.active { display:flex; }
.promo-banner-content { position:relative; max-width:600px; width:90%; background:#fff; border-radius:12px; overflow:hidden; animation:modalIn .3s ease; }
.promo-banner-close { position:absolute; top:12px; right:12px; width:34px; height:34px; background:rgba(0,0,0,.7); color:#fff; border:none; border-radius:50%; cursor:pointer; font-size:18px; display:flex; align-items:center; justify-content:center; transition:all .3s; }
.promo-banner-close:hover { background:#1a1a1a; transform:rotate(90deg); }
.promo-banner-image { width:100%; cursor:pointer; display:block; }
@keyframes modalIn { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
</style>

<?php
// Output JSON-LD structured data
// SEO JSON-LD DISABLED
// if (isset($json_schemas) && is_array($json_schemas)) {
//     outputSchemas($json_schemas);
// } else {
//     $default_schemas = [
//         generateOrganizationSchema(),
//         generateWebsiteSchema()
//     ];
//     outputSchemas($default_schemas);
// }
?>
<?php if (!empty($extra_css)): foreach($extra_css as $_css): ?>
<link rel="stylesheet" href="<?= htmlspecialchars($_css) ?>">
<?php endforeach; endif; ?>
</head>
<body>
<div class="header-top">
Free shipping on orders over Rp 500.000 | Express delivery available
</div>

<header class="main-header" id="mainHeader">

    <!-- ═══ DESKTOP ROW (single row) ════════════════════════════ -->
    <div class="header-container header-desktop">
        <a href="/" class="logo">
            <img src="https://dorve.id/public/images/logo.png" alt="Dorve Logo" loading="eager" fetchpriority="high" decoding="sync" width="200" height="100">
        </a>

        <nav class="main-nav" id="mainNav">
            <a href="/">BERANDA</a>
            <a href="/pages/new-collection.php">KOLEKSI BARU</a>
            <a href="/pages/all-products.php">SEMUA PRODUK</a>
            <a href="/pages/our-story.php">TENTANG KAMI</a>
            <a href="/pages/faq.php">FAQ</a>
            <a href="/pages/contact.php">KONTAK</a>
        </nav>

        <div class="header-actions header-actions-desktop">
            <div class="search-bar-inline">
                <form action="/pages/search.php" method="GET">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="q" placeholder="Cari produk...">
                </form>
            </div>

            <a href="/pages/cart.php" class="hdr-icon-btn cart-icon" aria-label="Keranjang">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <?php if ($cart_count > 0): ?>
                <span class="cart-count"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>

            <?php if (isLoggedIn()): ?>
            <a href="/member/dashboard.php" class="hdr-icon-btn" aria-label="Akun">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="hdr-account-label">Akun</span>
            </a>
            <?php else: ?>
            <a href="/auth/login.php" class="hdr-btn-login">Masuk</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══ MOBILE ROW 1: Hamburger + Logo ══════════════════════ -->
    <div class="header-mobile">
        <div class="header-mobile-row1">
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()" aria-label="Menu">
                <svg id="menuIconOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                <svg id="menuIconClose" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" style="display:none"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>

            <a href="/" class="logo logo-mobile">
                <img src="https://dorve.id/public/images/logo.png" alt="Dorve Logo" loading="eager" fetchpriority="high" decoding="sync" width="120" height="60">
            </a>

            <!-- Spacer to center logo -->
            <div class="mobile-row1-spacer" aria-hidden="true"></div>
        </div>

        <!-- ═══ MOBILE ROW 2: Search + Cart + Account ═══════════ -->
        <div class="header-mobile-row2">
            <form class="mobile-search-form" action="/pages/search.php" method="GET">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <input type="search" name="q" placeholder="Cari produk, merek, kategori...">
            </form>

            <a href="/pages/cart.php" class="mobile-icon-btn cart-icon" aria-label="Keranjang">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <?php if ($cart_count > 0): ?>
                <span class="cart-count"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>

            <?php if (isLoggedIn()): ?>
            <a href="/member/dashboard.php" class="mobile-icon-btn" aria-label="Akun saya">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </a>
            <?php else: ?>
            <a href="/auth/login.php" class="mobile-icon-btn" aria-label="Login">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mobile slide-down nav menu -->
    <nav class="main-nav mobile-nav-drawer" id="mobileNav">
        <a href="/">Beranda</a>
        <a href="/pages/new-collection.php">Koleksi Baru</a>
        <a href="/pages/all-products.php">Semua Produk</a>
        <a href="/pages/our-story.php">Tentang Kami</a>
        <a href="/pages/faq.php">FAQ</a>
        <a href="/pages/contact.php">Kontak</a>
        <?php if (isLoggedIn()): ?>
        <a href="/member/dashboard.php">Akun Saya</a>
        <?php else: ?>
        <a href="/auth/login.php">Masuk</a>
        <?php endif; ?>
    </nav>

</header>

<?php
// Get marquee text banner from database (from Promosi dan Banner admin page)
$marquee_text = "🎉 Welcome to Dorve.id! New Collection 2026 Available Now! FREE Shipping for orders above Rp 500.000 🎉";
try {
$stmt = $pdo->query("SELECT title, subtitle FROM banners WHERE banner_type = 'marquee' AND is_active = 1 ORDER BY display_order ASC LIMIT 1");
$result = $stmt->fetch();
if ($result) {
// Combine title and subtitle
$marquee_text = trim($result['title']);
if (!empty($result['subtitle'])) {
$marquee_text .= ' | ' . trim($result['subtitle']);
}
}
} catch (PDOException $e) {
// Use default if query fails
}

// Get promotion banner settings
$promo_enabled = false;
$promo_image = '';
$promo_link = '/pages/all-products.php';
try {
$stmt = $pdo->query("SELECT setting_key, value FROM settings WHERE setting_key IN ('promo_banner_enabled', 'promo_banner_image', 'promo_banner_link')");
while ($row = $stmt->fetch()) {
if ($row['setting_key'] === 'promo_banner_enabled') {
$promo_enabled = ($row['value'] === '1' || $row['value'] === 'on');
} elseif ($row['setting_key'] === 'promo_banner_image') {
$promo_image = $row['value'];
} elseif ($row['setting_key'] === 'promo_banner_link') {
$promo_link = $row['value'] ?: '/pages/all-products.php';
}
}
} catch (PDOException $e) {
// Use defaults if table doesn't exist
}
?>

<!-- Marquee Text Banner (Running Text from Admin Panel: Promosi dan Banner) -->
<div class="announcement-bar">
<div class="announcement-content">
<?php echo htmlspecialchars($marquee_text); ?> &nbsp;&nbsp;&nbsp;•&nbsp;&nbsp;&nbsp; <?php echo htmlspecialchars($marquee_text); ?> &nbsp;&nbsp;&nbsp;•&nbsp;&nbsp;&nbsp; <?php echo htmlspecialchars($marquee_text); ?>
</div>
</div>

<!-- Floating WhatsApp Button -->
<a href="https://wa.me/6281377378859" target="_blank" class="whatsapp-float" aria-label="Chat on WhatsApp">
<svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
<path d="M16 0c-8.837 0-16 7.163-16 16 0 2.825 0.737 5.607 2.137 8.048l-2.137 7.952 7.933-2.127c2.42 1.37 5.173 2.127 8.067 2.127 8.837 0 16-7.163 16-16s-7.163-16-16-16zM16 29.467c-2.482 0-4.908-0.646-7.07-1.87l-0.507-0.292-4.713 1.262 1.262-4.669-0.292-0.508c-1.207-2.100-1.847-4.507-1.847-6.923 0-7.435 6.049-13.483 13.483-13.483s13.483 6.049 13.483 13.483c0 7.435-6.049 13.483-13.483 13.483zM21.883 18.908c-0.305-0.152-1.807-0.892-2.087-0.994-0.28-0.102-0.483-0.152-0.686 0.152s-0.788 0.994-0.967 1.198c-0.178 0.203-0.356 0.229-0.661 0.076-0.305-0.152-1.288-0.475-2.454-1.514-0.908-0.809-1.521-1.809-1.699-2.114s-0.019-0.467 0.134-0.619c0.137-0.137 0.305-0.356 0.458-0.534 0.152-0.178 0.203-0.305 0.305-0.508 0.102-0.203 0.051-0.381-0.025-0.534-0.076-0.152-0.686-1.653-0.940-2.261-0.248-0.593-0.499-0.513-0.686-0.522-0.178-0.008-0.381-0.010-0.584-0.010s-0.534 0.076-0.813 0.381c-0.28 0.305-1.067 1.043-1.067 2.543s1.093 2.951 1.245 3.155c0.152 0.203 2.146 3.279 5.201 4.598 0.727 0.313 1.295 0.500 1.738 0.640 0.731 0.232 1.397 0.199 1.923 0.121 0.587-0.088 1.807-0.739 2.063-1.453 0.255-0.714 0.255-1.326 0.178-1.453-0.076-0.127-0.28-0.203-0.584-0.356z"/>
</svg>
</a>

<!-- Promotion Banner Modal -->
<?php if ($promo_enabled && $promo_image): ?>
<div class="promo-banner-overlay" id="promoBanner">
<div class="promo-banner-content">
<button class="promo-banner-close" onclick="closePromoBanner()">×</button>
<a href="<?php echo htmlspecialchars($promo_link); ?>">
<img src="<?php echo UPLOAD_URL . htmlspecialchars($promo_image); ?>"
alt="Promotion Banner"
class="promo-banner-image"
loading="lazy"
width="600"
height="800">
</a>
</div>
</div>

<script defer>
// Show promotion banner after 3 seconds
document.addEventListener('DOMContentLoaded', function() {
  setTimeout(function() {
    const promoBanner = document.getElementById('promoBanner');
    if (promoBanner && !sessionStorage.getItem('promoBannerShown')) {
      promoBanner.classList.add('active');
      sessionStorage.setItem('promoBannerShown', 'true');
    }
  }, 3000);

  // Close on overlay click
  const promoBanner = document.getElementById('promoBanner');
  if (promoBanner) {
    promoBanner.addEventListener('click', function(e) {
      if (e.target === this) {
        closePromoBanner();
      }
    });
  }
});

function closePromoBanner() {
  document.getElementById('promoBanner').classList.remove('active');
}
</script>
<?php endif; ?>

<script defer>
function toggleSearch() {
  document.getElementById('searchBar').classList.toggle('active');
}

function toggleMobileMenu() {
    var nav   = document.getElementById('mobileNav');
    var open  = document.getElementById('menuIconOpen');
    var close = document.getElementById('menuIconClose');
    var active = nav.classList.toggle('active');
    if (open && close) {
        open.style.display  = active ? 'none' : 'block';
        close.style.display = active ? 'block' : 'none';
    }
    // Close when clicking outside
    if (active) {
        document.addEventListener('click', function handler(e) {
            if (!e.target.closest('.main-header')) {
                nav.classList.remove('active');
                if (open)  open.style.display  = 'block';
                if (close) close.style.display = 'none';
            }
            document.removeEventListener('click', handler);
        });
    }
}

// Optimize scroll event with throttling
let scrollTimer;
window.addEventListener('scroll', function() {
  if (scrollTimer) return;
  scrollTimer = setTimeout(function() {
    const header = document.querySelector('.main-header');
    if (window.scrollY > 100) {
      header.style.boxShadow = '0 2px 20px rgba(0,0,0,0.08)';
    } else {
      header.style.boxShadow = 'none';
    }
    scrollTimer = null;
  }, 100);
}, {passive: true});
</script>

