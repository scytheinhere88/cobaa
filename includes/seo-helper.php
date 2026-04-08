<?php
/**
 * SEO HELPER PRO - DORVE.ID (2026 OPTIMIZED)
 * Advanced SEO optimization dengan keyword targeting & JSON-LD structured data
 * Optimized untuk ranking Google 2026 dengan semantic search
 */

// ============================================
// 1. ADVANCED TITLE GENERATORS
// ============================================

/**
 * Generate SEO-optimized product title dengan keyword variations
 */
function generateProductSeoTitle($product) {
    $year = date('Y');
    $name = $product['name'] ?? 'Produk Fashion';
    $category = $product['category_name'] ?? 'Fashion';
    $gender = $product['gender'] ?? '';
    $price = $product['price'] ?? 0;

    // Gender mapping untuk SEO
    $gender_map = [
        'women' => 'Wanita',
        'men' => 'Pria',
        'unisex' => 'Unisex'
    ];
    $gender_label = $gender_map[$gender] ?? '';

    // Format price untuk title
    $price_formatted = $price > 0 ? number_format($price, 0, ',', '.') : '';

    // Pattern: [Product] | [Category] [Gender] Kekinian [Year] | Harga Rp [Price] | Dorve.id
    $title_parts = [
        $name,
        $category . ($gender_label ? ' ' . $gender_label : '') . ' Kekinian ' . $year,
        $price_formatted ? 'Harga Mulai Rp ' . $price_formatted : '',
        'Dorve.id - Fashion Indonesia Terpercaya'
    ];

    $title = implode(' | ', array_filter($title_parts));

    // Max 60 chars untuk optimal
    if (strlen($title) > 60) {
        $title = $name . ' | ' . $category . ' ' . $gender_label . ' | Dorve.id';
    }

    return $title;
}

/**
 * Generate SEO-optimized category title
 */
function generateCategorySeoTitle($category) {
    $year = date('Y');
    $name = $category['name'] ?? 'Fashion';
    $gender = $category['gender'] ?? '';

    $gender_map = [
        'women' => 'Wanita',
        'men' => 'Pria',
        'unisex' => 'Pria & Wanita'
    ];
    $gender_label = $gender_map[$gender] ?? '';

    // Pattern: [Category] [Gender] Terbaru [Year] | Koleksi Kekinian & Trendy | Dorve.id
    return $name . ($gender_label ? ' ' . $gender_label : '') . ' Terbaru ' . $year . ' | Koleksi Kekinian & Trendy | Dorve.id - Fashion Indonesia';
}

/**
 * Generate SEO-optimized product description dengan long-tail keywords
 */
function generateProductSeoDescription($product) {
    $year = date('Y');
    $name = $product['name'] ?? 'Produk fashion';
    $category = strtolower($product['category_name'] ?? 'fashion');
    $gender = $product['gender'] ?? '';
    $price = $product['price'] ?? 0;
    $discount = $product['discount_percent'] ?? 0;

    $gender_map = [
        'women' => 'wanita',
        'men' => 'pria',
        'unisex' => 'pria wanita unisex'
    ];
    $gender_text = $gender_map[$gender] ?? '';

    $price_text = $price > 0 ? 'Harga mulai Rp ' . number_format($price, 0, ',', '.') : '';
    $discount_text = $discount > 0 ? 'DISKON ' . $discount . '%!' : '';

    // Long-tail keyword rich description
    return "Beli $name original $year di Dorve.id. $category $gender_text kekinian & trendy dengan kualitas premium. $price_text. $discount_text ✓ Gratis ongkir ✓ COD ✓ Garansi original ✓ Belanja aman di toko fashion online terpercaya. Order sekarang!";
}

/**
 * Generate SEO keywords dengan keyword variations
 */
function generateProductSeoKeywords($product) {
    $name = strtolower($product['name'] ?? '');
    $category = strtolower($product['category_name'] ?? '');
    $gender = $product['gender'] ?? '';

    $keywords_base = [
        'dorve.id',
        'dorve',
        'dorve house',
        $name,
        $category,
        'beli ' . $name,
        $name . ' original',
        $name . ' murah',
        $name . ' kekinian',
        $category . ' ' . $gender,
        $category . ' online',
        'toko ' . $category,
        'jual ' . $category,
        'fashion ' . $gender,
        'baju ' . $gender,
        'outfit ' . $gender,
        'model ' . $category . ' terbaru ' . date('Y'),
        $category . ' trendy',
        $category . ' branded',
        'belanja ' . $category . ' online',
        'fashion indonesia',
        'toko baju online terpercaya'
    ];

    return implode(', ', array_filter(array_unique($keywords_base)));
}

// ============================================
// 2. JSON-LD STRUCTURED DATA GENERATORS
// ============================================

/**
 * Generate enhanced Product Schema dengan rating & availability
 */
function generateProductSchema($product, $images = []) {
    if (empty($product)) return;

    $site_url = 'https://dorve.id';
    $year = date('Y');

    // Get first image or primary image
    $product_image = '';
    if (!empty($images)) {
        $product_image = $site_url . '/uploads/products/' . $images[0]['image_path'];
    } elseif (!empty($product['image'])) {
        $product_image = $site_url . '/uploads/products/' . $product['image'];
    } else {
        $product_image = $site_url . '/public/images/logo.png';
    }

    // Build image array for multiple images
    $image_array = [];
    if (!empty($images)) {
        foreach ($images as $img) {
            $image_array[] = $site_url . '/uploads/products/' . $img['image_path'];
        }
    }

    $final_price = $product['discount_percent'] > 0
        ? calculateDiscount($product['price'], $product['discount_percent'])
        : $product['price'];

    $stock = $product['stock'] ?? 0;
    $availability = $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product['name'],
        'description' => strip_tags($product['description'] ?? $product['short_description'] ?? ''),
        'image' => !empty($image_array) ? $image_array : $product_image,
        'sku' => $product['sku'] ?? 'DRV-' . $product['id'],
        'mpn' => 'DORVE-' . $product['id'],
        'brand' => [
            '@type' => 'Brand',
            'name' => 'Dorve.id',
            'logo' => $site_url . '/public/images/logo.png'
        ],
        'offers' => [
            '@type' => 'Offer',
            'url' => $site_url . '/pages/product-detail.php?slug=' . $product['slug'],
            'priceCurrency' => 'IDR',
            'price' => $final_price,
            'priceValidUntil' => date('Y-12-31'),
            'availability' => $availability,
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => [
                '@type' => 'Organization',
                'name' => 'Dorve.id'
            ],
            'shippingDetails' => [
                '@type' => 'OfferShippingDetails',
                'shippingRate' => [
                    '@type' => 'MonetaryAmount',
                    'value' => 0,
                    'currency' => 'IDR'
                ],
                'shippingDestination' => [
                    '@type' => 'DefinedRegion',
                    'addressCountry' => 'ID'
                ],
                'deliveryTime' => [
                    '@type' => 'ShippingDeliveryTime',
                    'businessDays' => [
                        '@type' => 'OpeningHoursSpecification',
                        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                        'opens' => '09:00',
                        'closes' => '18:00'
                    ]
                ]
            ]
        ],
        'category' => $product['category_name'] ?? 'Fashion',
        'audience' => [
            '@type' => 'PeopleAudience',
            'suggestedGender' => ucfirst($product['gender'] ?? 'unisex')
        ]
    ];

    // Add aggregate rating if exists
    if (isset($product['average_rating']) && $product['average_rating'] > 0) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $product['average_rating'],
            'reviewCount' => $product['total_reviews'] ?? 1,
            'bestRating' => 5,
            'worstRating' => 1
        ];
    }

    echo "\n<!-- Enhanced Product Schema JSON-LD -->\n";
    echo "<script type='application/ld+json'>\n";
    echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo "\n</script>\n";
}

/**
 * Generate Breadcrumb Schema
 */
function generateBreadcrumbSchema($items = []) {
    if (empty($items)) return;

    $site_url = 'https://dorve.id';

    $breadcrumb_list = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => []
    ];

    $position = 1;
    foreach ($items as $name => $url) {
        $breadcrumb_list['itemListElement'][] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => $name,
            'item' => is_null($url) ? null : $site_url . $url
        ];
    }

    echo "\n<!-- Breadcrumb Schema JSON-LD -->\n";
    echo "<script type='application/ld+json'>\n";
    echo json_encode($breadcrumb_list, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo "\n</script>\n";
}

/**
 * Generate Organization Schema (Enhanced)
 */
function generateOrganizationSchema() {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'Dorve.id',
        'alternateName' => ['Dorve', 'Dorve House', 'Dorve Indonesia'],
        'url' => 'https://dorve.id',
        'logo' => 'https://dorve.id/public/images/logo.png',
        'description' => 'Toko fashion online terpercaya melayani seluruh Indonesia. Pusat belanja baju pria, wanita, dan unisex dengan pengiriman ke seluruh nusantara. Koleksi lengkap, harga terjangkau, kualitas premium.',
        'foundingDate' => '2020',
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Jl. Anggur No. 43C (Gang Hello Ponsel) Lk. VII, Kelurahan Bandar Senembah, Kecamatan Binjai Barat',
            'addressLocality' => 'Binjai',
            'addressRegion' => 'Sumatera Utara',
            'postalCode' => '20719',
            'addressCountry' => 'ID'
        ],
        'areaServed' => [
            [
                '@type' => 'Country',
                'name' => 'Indonesia',
                '@id' => 'https://en.wikipedia.org/wiki/Indonesia'
            ],
            ['@type' => 'State', 'name' => 'DKI Jakarta'],
            ['@type' => 'State', 'name' => 'Jawa Barat'],
            ['@type' => 'State', 'name' => 'Jawa Tengah'],
            ['@type' => 'State', 'name' => 'Jawa Timur'],
            ['@type' => 'State', 'name' => 'Sumatera Utara'],
            ['@type' => 'State', 'name' => 'Sumatera Barat'],
            ['@type' => 'State', 'name' => 'Sumatera Selatan'],
            ['@type' => 'State', 'name' => 'Banten'],
            ['@type' => 'State', 'name' => 'Bali'],
            ['@type' => 'State', 'name' => 'Kalimantan Timur'],
            ['@type' => 'State', 'name' => 'Kalimantan Selatan'],
            ['@type' => 'State', 'name' => 'Sulawesi Selatan'],
            ['@type' => 'State', 'name' => 'Sulawesi Utara'],
            ['@type' => 'State', 'name' => 'Papua']
        ],
        'contactPoint' => [
            '@type' => 'ContactPoint',
            'contactType' => 'Customer Service',
            'telephone' => '+62-813-7737-8859',
            'availableLanguage' => ['Indonesian', 'English'],
            'areaServed' => 'ID'
        ],
        'sameAs' => [
            'https://www.instagram.com/dorve.id',
            'https://www.tiktok.com/@dorve.id',
            'https://www.facebook.com/dorve.id',
            'https://shopee.co.id/dorve.id',
            'https://id.pinterest.com/dorveid'
        ]
    ];

    echo "\n<!-- Organization Schema JSON-LD -->\n";
    echo "<script type='application/ld+json'>\n";
    echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo "\n</script>\n";
}

/**
 * Generate Website Search Schema
 */
function generateWebsiteSchema() {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'Dorve.id - Toko Fashion Online Indonesia',
        'alternateName' => 'Dorve',
        'url' => 'https://dorve.id',
        'description' => 'Pusat Fashion Pria & Wanita Indonesia – Toko Baju Online Kekinian & Terlengkap',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => 'https://dorve.id/pages/all-products.php?search={search_term_string}'
            ],
            'query-input' => 'required name=search_term_string'
        ]
    ];

    echo "\n<!-- Website Search Schema JSON-LD -->\n";
    echo "<script type='application/ld+json'>\n";
    echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo "\n</script>\n";
}

/**
 * Generate CollectionPage Schema for category pages
 */
function generateCollectionPageSchema($category, $products = []) {
    if (empty($category)) return;

    $site_url = 'https://dorve.id';
    $year = date('Y');

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $category['name'] . ' Terbaru ' . $year,
        'description' => 'Koleksi ' . $category['name'] . ' terlengkap di Dorve.id. Fashion berkualitas dengan harga terjangkau.',
        'url' => $site_url . '/pages/all-products.php?category=' . $category['slug'],
        'isPartOf' => [
            '@type' => 'WebSite',
            'name' => 'Dorve.id - Toko Fashion Online Indonesia',
            'alternateName' => 'Dorve.id',
            'url' => 'https://dorve.id'
        ],
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => count($products),
            'itemListElement' => []
        ]
    ];

    // Add first few products to ItemList
    $position = 1;
    foreach (array_slice($products, 0, 10) as $product) {
        $final_price = $product['discount_percent'] > 0
            ? calculateDiscount($product['price'], $product['discount_percent'])
            : $product['price'];

        $schema['mainEntity']['itemListElement'][] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'url' => $site_url . '/pages/product-detail.php?slug=' . $product['slug'],
            'name' => $product['name'],
            'image' => !empty($product['image']) ? $site_url . '/uploads/products/' . $product['image'] : $site_url . '/public/images/logo.png'
        ];
    }

    echo "\n<!-- CollectionPage Schema JSON-LD -->\n";
    echo "<script type='application/ld+json'>\n";
    echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo "\n</script>\n";
}

/**
 * Generate FAQ Schema
 */
function generateFAQSchema($faqs = []) {
    if (empty($faqs)) return;

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => []
    ];

    foreach ($faqs as $faq) {
        $schema['mainEntity'][] = [
            '@type' => 'Question',
            'name' => $faq['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faq['answer']
            ]
        ];
    }

    echo "\n<!-- FAQ Schema JSON-LD -->\n";
    echo "<script type='application/ld+json'>\n";
    echo json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    echo "\n</script>\n";
}

// ============================================
// 3. LEGACY FUNCTION (KEPT FOR COMPATIBILITY)
// ============================================

function generateSEO($page_type = 'page', $data = []) {
    // Default meta
    $site_name = 'Dorve.id';
    $site_url = 'https://dorve.id';
    $default_image = $site_url . '/public/images/logo.png';

    // Extract data
    $title = $data['title'] ?? 'Dorve.id - Fashion Online Terpercaya';
    $description = $data['description'] ?? 'Belanja fashion online terlengkap di Indonesia. Koleksi baju pria, wanita, dan unisex dengan harga terjangkau dan kualitas terjamin.';
    $image = $data['image'] ?? $default_image;
    $keywords = $data['keywords'] ?? 'baju online, fashion pria, fashion wanita, baju murah, toko baju online, dorve house';
    $canonical = $data['canonical'] ?? $_SERVER['REQUEST_URI'];

    // Generate full title
    $full_title = $title;
    // PHP 7.x compatible check
    if (strpos($title, 'Dorve') === false) {
        $full_title .= ' | Dorve.id';
    }

    // Output meta tags
    echo "\n<!-- SEO Meta Tags -->\n";
    echo "<title>" . htmlspecialchars($full_title) . "</title>\n";
    echo "<meta name='description' content='" . htmlspecialchars($description) . "'>\n";
    echo "<meta name='keywords' content='" . htmlspecialchars($keywords) . "'>\n";
    echo "<link rel='canonical' href='" . $site_url . $canonical . "'>\n";

    // Open Graph
    echo "\n<!-- Open Graph Meta Tags -->\n";
    echo "<meta property='og:site_name' content='" . $site_name . "'>\n";
    echo "<meta property='og:title' content='" . htmlspecialchars($full_title) . "'>\n";
    echo "<meta property='og:description' content='" . htmlspecialchars($description) . "'>\n";
    echo "<meta property='og:image' content='" . $image . "'>\n";
    echo "<meta property='og:url' content='" . $site_url . $canonical . "'>\n";
    echo "<meta property='og:type' content='website'>\n";

    // Twitter Card
    echo "\n<!-- Twitter Card Meta Tags -->\n";
    echo "<meta name='twitter:card' content='summary_large_image'>\n";
    echo "<meta name='twitter:title' content='" . htmlspecialchars($full_title) . "'>\n";
    echo "<meta name='twitter:description' content='" . htmlspecialchars($description) . "'>\n";
    echo "<meta name='twitter:image' content='" . $image . "'>\n";

    // Viewport
    echo "\n<!-- Responsive Meta -->\n";
    echo "<meta name='viewport' content='width=device-width, initial-scale=1.0, maximum-scale=5.0'>\n";
    echo "<meta name='format-detection' content='telephone=no'>\n";
}
