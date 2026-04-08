<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once __DIR__ . '/../config.php';

    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT ci.*, p.name, p.slug, p.price, p.discount_percent,
                               pi.image_path, pv.color, pv.size, pv.stock as variant_stock
                               FROM cart_items ci
                               JOIN products p ON ci.product_id = p.id
                               LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                               LEFT JOIN product_variants pv ON ci.variant_id = pv.id
                               WHERE ci.user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        $session_id = session_id();
        $stmt = $pdo->prepare("SELECT ci.*, p.name, p.slug, p.price, p.discount_percent,
                               pi.image_path, pv.color, pv.size, pv.stock as variant_stock
                               FROM cart_items ci
                               JOIN products p ON ci.product_id = p.id
                               LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
                               LEFT JOIN product_variants pv ON ci.variant_id = pv.id
                               WHERE ci.session_id = ?");
        $stmt->execute([$session_id]);
    }

    $cart_items = $stmt->fetchAll();

    // Fetch all variants for each product (for inline variant selector)
    $product_ids = array_unique(array_column($cart_items, 'product_id'));
    $product_variants_map = [];
    if (!empty($product_ids)) {
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id IN ($placeholders) AND is_active = 1 ORDER BY color, size");
        $stmt->execute($product_ids);
        foreach ($stmt->fetchAll() as $v) {
            $product_variants_map[$v['product_id']][] = $v;
        }
    }

    // Add available stock info for each item
    $has_stock_issues = false;
    foreach ($cart_items as &$item) {
        if ($item['variant_id']) {
            $item['available_stock'] = $item['variant_stock'] ?? 0;
        } else {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(stock), 0) as total_stock
                                   FROM product_variants
                                   WHERE product_id = ? AND is_active = 1");
            $stmt->execute([$item['product_id']]);
            $result = $stmt->fetch();
            $item['available_stock'] = $result['total_stock'] ?? 0;
        }

        // Check for stock issues - only block if qty exceeds available stock
        if ($item['qty'] > $item['available_stock']) {
            $has_stock_issues = true;
        }
    }

    $subtotal = 0;
    foreach ($cart_items as $item) {
        // Calculate price using discount only (extra_price column doesn't exist)
        $item_price = calculateDiscount($item['price'], $item['discount_percent']);
        $item_subtotal = $item_price * $item['qty'];
        $subtotal += $item_subtotal;

        // Debug logging
        error_log("Cart Item: " . $item['name'] . " | Price: " . $item['price'] . " | Discount: " . $item['discount_percent'] . "% | Final Price: " . $item_price . " | Qty: " . $item['qty'] . " | Subtotal: " . $item_subtotal);
    }

    error_log("Cart Total Subtotal: " . $subtotal);
} catch (PDOException $e) {
    die("<h1>Database Error - Cart.php</h1><pre>" . htmlspecialchars($e->getMessage()) . "\n\nStack trace:\n" . htmlspecialchars($e->getTraceAsString()) . "</pre>");
} catch (Exception $e) {
    die("<h1>Error - Cart.php</h1><pre>" . htmlspecialchars($e->getMessage()) . "\n\nStack trace:\n" . htmlspecialchars($e->getTraceAsString()) . "</pre>");
}

// Shipping will be calculated at checkout based on selected address
$total = $subtotal;

$page_title = 'Keranjang Belanja - Checkout Aman & Mudah | Dorve House';
$page_description = 'Lihat keranjang belanja Anda. Lanjutkan ke checkout untuk menyelesaikan pembelian baju wanita online. Gratis ongkir min Rp500.000, pembayaran aman, COD tersedia.';
$page_keywords = 'keranjang belanja, shopping cart, checkout, belanja online, beli baju online, pembayaran aman';
include __DIR__ . '/../includes/header.php';
?>

<style>
    .cart-container {
        max-width: 1200px;
        margin: 80px auto;
        padding: 0 40px;
    }

    .cart-title {
        font-family: 'Playfair Display', serif;
        font-size: 42px;
        margin-bottom: 60px;
        text-align: center;
    }

    .cart-layout {
        display: grid;
        grid-template-columns: 1fr 400px;
        gap: 60px;
    }

    .cart-items {
        border-top: 1px solid rgba(0,0,0,0.08);
    }

    .cart-item {
        display: grid;
        grid-template-columns: 120px 1fr auto;
        gap: 24px;
        padding: 30px 0;
        border-bottom: 1px solid rgba(0,0,0,0.08);
        align-items: start;
    }

    .cart-item-image {
        width: 100%;
        aspect-ratio: 3/4;
        object-fit: cover;
        background: var(--cream);
    }

    .cart-item-info h3 {
        font-family: 'Playfair Display', serif;
        font-size: 20px;
        margin-bottom: 8px;
    }

    .cart-item-variant {
        font-size: 13px;
        color: var(--grey);
        margin-bottom: 12px;
        line-height: 1.6;
    }
    .cart-item-variant a {
        color: #9c9088;
        font-size: 11px;
        text-decoration: underline;
    }
    .cart-item-variant a:hover { color: #1a1a1a; }

    .cart-item-qty {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .qty-btn {
        width: 32px;
        height: 32px;
        border: 1px solid rgba(0,0,0,0.2);
        background: var(--white);
        cursor: pointer;
        font-size: 14px;
    }

    .qty-input {
        width: 50px;
        height: 32px;
        text-align: center;
        border: 1px solid rgba(0,0,0,0.2);
        font-size: 14px;
    }

    .remove-btn {
        background: none;
        border: none;
        color: #C41E3A;
        cursor: pointer;
        font-size: 13px;
        text-decoration: underline;
        margin-left: 16px;
    }

    .cart-item-price {
        text-align: right;
    }

    .price {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .cart-summary {
        background: var(--cream);
        padding: 40px;
        height: fit-content;
        position: sticky;
        top: 120px;
    }

    .summary-title {
        font-family: 'Playfair Display', serif;
        font-size: 24px;
        margin-bottom: 30px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 16px;
        font-size: 14px;
    }

    .summary-total {
        display: flex;
        justify-content: space-between;
        margin-top: 24px;
        padding-top: 24px;
        border-top: 2px solid rgba(0,0,0,0.2);
        font-size: 20px;
        font-weight: 600;
    }

    .checkout-btn {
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
        margin-top: 30px;
        transition: background 0.3s;
        text-decoration: none;
        display: block;
        text-align: center;
    }

    .checkout-btn:hover {
        background: var(--latte);
        color: var(--charcoal);
    }

    .empty-cart {
        text-align: center;
        padding: 100px 20px;
    }

    .empty-cart h2 {
        font-family: 'Playfair Display', serif;
        font-size: 32px;
        margin-bottom: 20px;
    }

    .empty-cart p {
        color: var(--grey);
        margin-bottom: 40px;
    }

    @media (max-width: 968px) {
        .cart-container {
            margin: 40px auto;
            padding: 0 20px;
        }

        .cart-title {
            font-size: 32px;
            margin-bottom: 40px;
        }

        .cart-layout {
            grid-template-columns: 1fr;
            gap: 30px;
        }

        .cart-item {
            grid-template-columns: 100px 1fr;
            gap: 16px;
            padding: 20px 0;
        }

        .cart-item-image {
            width: 100px;
        }

        .cart-item-info h3 {
            font-size: 16px;
            margin-bottom: 6px;
        }

        .cart-item-variant {
            font-size: 12px;
            margin-bottom: 12px;
        }

        .cart-item-qty {
            flex-wrap: wrap;
            gap: 8px;
        }

        .qty-btn {
            width: 28px;
            height: 28px;
            font-size: 12px;
        }

        .qty-input {
            width: 40px;
            height: 28px;
            font-size: 13px;
        }

        .remove-btn {
            margin-left: 0;
            font-size: 12px;
        }

        .cart-item-price {
            grid-column: 2;
            text-align: left;
            margin-top: 12px;
        }

        .price {
            font-size: 16px;
            margin-bottom: 0;
        }

        .cart-summary {
            position: relative;
            top: 0;
            padding: 30px 20px;
        }

        .summary-title {
            font-size: 20px;
            margin-bottom: 20px;
        }

        .summary-row {
            font-size: 13px;
            margin-bottom: 12px;
        }

        .summary-total {
            font-size: 18px;
            margin-top: 20px;
            padding-top: 20px;
        }

        .checkout-btn {
            padding: 16px;
            font-size: 13px;
            margin-top: 24px;
        }

        .empty-cart {
            padding: 60px 20px;
        }

        .empty-cart h2 {
            font-size: 24px;
            margin-bottom: 16px;
        }

        .empty-cart p {
            font-size: 14px;
            margin-bottom: 30px;
        }
    }

    @media (max-width: 480px) {
        .cart-container {
            margin: 20px auto;
            padding: 0 15px;
        }

        .cart-title {
            font-size: 24px;
            margin-bottom: 30px;
        }

        .cart-item {
            grid-template-columns: 80px 1fr;
            gap: 12px;
            padding: 16px 0;
        }

        .cart-item-image {
            width: 80px;
        }

        .cart-item-info h3 {
            font-size: 14px;
        }

        .cart-item-info > div[style*="font-size: 16px"] {
            font-size: 14px !important;
        }

        .cart-summary {
            padding: 20px 16px;
        }

        .summary-title {
            font-size: 18px;
        }
    }
</style>

<div class="cart-container">
    <h1 class="cart-title">Shopping Cart</h1>

    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <h2>Your cart is empty</h2>
            <p>Looks like you haven't added anything to your cart yet.</p>
            <a href="/pages/all-products.php" class="checkout-btn" style="max-width: 300px; margin: 0 auto;">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach ($cart_items as $item): ?>
                    <?php
                    $item_price = calculateDiscount($item['price'], $item['discount_percent']);
                    $item_total = $item_price * $item['qty'];
                    ?>
                    <div class="cart-item">
                        <img src="<?php echo $item['image_path'] ? UPLOAD_URL . $item['image_path'] : 'https://images.pexels.com/photos/1926769/pexels-photo-1926769.jpeg?auto=compress&cs=tinysrgb&w=300'; ?>"
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             class="cart-item-image"
                             loading="lazy"
                             width="120"
                             height="160">

                        <div class="cart-item-info">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <?php if ($item['color'] || $item['size']): ?>
                                <div class="cart-item-variant" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                    <span>
                                    <?php if ($item['color']): ?><span style="color:#5c5650">Warna:</span> <?php echo htmlspecialchars($item['color']); ?><?php endif; ?>
                                    <?php if ($item['color'] && $item['size']): ?> &nbsp;·&nbsp; <?php endif; ?>
                                    <?php if ($item['size']): ?><span style="color:#5c5650">Ukuran:</span> <?php echo htmlspecialchars($item['size']); ?><?php endif; ?>
                                    </span>
                                    <button type="button" onclick="toggleVariantChanger(<?= $item['id'] ?>)" 
                                            style="font-size:11px;color:#9c9088;text-decoration:underline;background:none;border:none;cursor:pointer;padding:0;white-space:nowrap;">
                                        ✏️ Ganti varian
                                    </button>
                                </div>
                            <?php endif; ?>

                            <!-- Inline variant changer -->
                            <?php 
                            $prod_variants = $product_variants_map[$item['product_id']] ?? [];
                            $prod_colors = array_values(array_unique(array_filter(array_column($prod_variants, 'color'))));
                            $prod_sizes  = array_values(array_unique(array_filter(array_column($prod_variants, 'size'))));
                            ?>
                            <?php if (!empty($prod_variants)): ?>
                            <div id="vc_<?= $item['id'] ?>" style="display:none;margin:0 0 12px;padding:12px 14px;background:#faf7f4;border-radius:8px;border:1px solid rgba(0,0,0,.08);">
                                <form method="POST" action="/pages/update-cart.php">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                                    <input type="hidden" name="action" value="change_variant">
                                    <input type="hidden" name="new_variant_id" id="nv_<?= $item['id'] ?>" value="">
                                    <?php if (!empty($prod_colors)): ?>
                                    <div style="margin-bottom:8px">
                                        <div style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#9c9088;margin-bottom:5px">Warna</div>
                                        <div style="display:flex;flex-wrap:wrap;gap:5px">
                                        <?php foreach ($prod_colors as $vc): ?>
                                            <button type="button" 
                                                    onclick="cartVariantSelect(<?= $item['id'] ?>, 'color', '<?= htmlspecialchars($vc) ?>')"
                                                    id="vc_<?= $item['id'] ?>_c_<?= preg_replace('/\W/','_',$vc) ?>"
                                                    style="padding:5px 12px;border:1.5px solid rgba(0,0,0,.15);border-radius:5px;font-size:12px;cursor:pointer;transition:all .15s;<?= $vc === $item['color'] ? 'background:#1a1a1a;color:#fff;border-color:#1a1a1a' : 'background:#fff' ?>">
                                                <?= htmlspecialchars($vc) ?>
                                            </button>
                                        <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if (!empty($prod_sizes)): ?>
                                    <div style="margin-bottom:10px">
                                        <div style="font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#9c9088;margin-bottom:5px">Ukuran</div>
                                        <div id="vc_<?= $item['id'] ?>_sizes" style="display:flex;flex-wrap:wrap;gap:5px;transition:opacity .2s;">
                                        <?php foreach ($prod_sizes as $vs): 
                                            $vs_avail = !empty($prod_colors) 
                                                ? count(array_filter($prod_variants, fn($v) => $v['color'] === $item['color'] && $v['size'] === $vs)) > 0
                                                : true;
                                        ?>
                                            <button type="button"
                                                    onclick="cartVariantSelect(<?= $item['id'] ?>, 'size', '<?= htmlspecialchars($vs) ?>')"
                                                    id="vc_<?= $item['id'] ?>_s_<?= preg_replace('/\W/','_',$vs) ?>"
                                                    data-cart-item="<?= $item['id'] ?>"
                                                    data-cart-value="<?= htmlspecialchars($vs) ?>"
                                                    style="padding:5px 12px;border:1.5px solid rgba(0,0,0,.15);border-radius:5px;font-size:12px;cursor:pointer;transition:all .15s;opacity:<?= $vs_avail?'1':'0.3' ?>;<?= !$vs_avail?'cursor:not-allowed;':''; ?><?= $vs === $item['size'] ? 'background:#1a1a1a;color:#fff;border-color:#1a1a1a' : 'background:#fff' ?>">
                                                <?= htmlspecialchars($vs) ?>
                                            </button>
                                        <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <button type="submit" style="padding:8px 16px;background:#1a1a1a;color:#fff;border:none;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;width:100%">
                                        Simpan Perubahan
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>

                            <?php
                            $available_stock = $item['available_stock'];
                            $is_out_of_stock = $available_stock <= 0;
                            $is_low_stock = $available_stock > 0 && $available_stock < 3;
                            $insufficient_stock = $item['qty'] > $available_stock;
                            ?>

                            <?php if ($is_out_of_stock): ?>
                                <div style="background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); color: #991b1b; padding: 8px 12px; border-radius: 8px; margin: 8px 0; font-size: 13px; font-weight: 600; border: 2px solid #ef4444; display: inline-block;">
                                    ❌ Stock Habis!
                                </div>
                            <?php elseif ($insufficient_stock): ?>
                                <div style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); color: #92400e; padding: 8px 12px; border-radius: 8px; margin: 8px 0; font-size: 13px; font-weight: 600; border: 2px solid #f59e0b; display: inline-block;">
                                    ⚠️ Stock tidak mencukupi! Tersisa <?php echo $available_stock; ?> pcs
                                </div>
                            <?php elseif ($is_low_stock): ?>
                                <div style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); color: #92400e; padding: 8px 12px; border-radius: 8px; margin: 8px 0; font-size: 13px; font-weight: 500; border: 1px solid #f59e0b; display: inline-block;">
                                    ⏰ Tersisa <?php echo $available_stock; ?> stock
                                </div>
                            <?php endif; ?>

                            <div style="margin-bottom: 8px;">
                                <?php if ($item['discount_percent'] > 0): ?>
                                    <div style="font-size: 14px; color: #9CA3AF; text-decoration: line-through;">
                                        <?php echo formatPrice($item['price']); ?>
                                    </div>
                                    <div style="font-size: 16px; font-weight: 600; color: #10B981;">
                                        <?php echo formatPrice($item_price); ?> <span style="font-size: 12px; background: #FEE2E2; color: #DC2626; padding: 2px 6px; border-radius: 4px; font-weight: 700;">-<?php echo $item['discount_percent']; ?>%</span>
                                    </div>
                                <?php else: ?>
                                    <div style="font-size: 16px; font-weight: 600;">
                                        <?php echo formatPrice($item_price); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-qty">
                                <form method="POST" action="/pages/update-cart.php" style="display: flex; align-items: center; gap: 12px;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="action" value="decrease" class="qty-btn">-</button>
                                    <input type="text" value="<?php echo intval($item['qty']); ?>" class="qty-input" readonly>
                                    <button type="submit" name="action" value="increase" class="qty-btn">+</button>
                                    <button type="submit" name="action" value="remove" class="remove-btn">Remove</button>
                                </form>
                            </div>
                        </div>

                        <div class="cart-item-price">
                            <div class="price"><?php echo formatPrice($item_total); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <h3 class="summary-title">Order Summary</h3>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <span><?php echo formatPrice($subtotal); ?></span>
                </div>

                <!-- Note: Shipping will be calculated at checkout -->
                <div style="background: linear-gradient(135deg, #EEF2FF 0%, #E0E7FF 100%); padding: 14px 18px; border-radius: 12px; margin: 16px 0; border-left: 4px solid #667EEA;">
                    <p style="font-size: 13px; color: #4338CA; font-weight: 600; margin-bottom: 4px;">📦 Shipping Cost</p>
                    <p style="font-size: 12px; color: #4F46E5; line-height: 1.5;">Shipping cost will be calculated at checkout based on your delivery address</p>
                    <?php if ($subtotal >= 500000): ?>
                        <p style="font-size: 12px; color: #10B981; margin-top: 8px; font-weight: 700;">🎉 You qualify for FREE SHIPPING (up to Rp 35,000)!</p>
                    <?php else: ?>
                        <p style="font-size: 12px; color: #F59E0B; margin-top: 8px; font-weight: 700;">
                            💰 Add <?php echo formatPrice(500000 - $subtotal); ?> more for FREE SHIPPING!
                        </p>
                    <?php endif; ?>
                </div>

                <div class="summary-total">
                    <span>Total</span>
                    <span><?php echo formatPrice($total); ?></span>
                </div>

                <?php if ($has_stock_issues): ?>
                    <div style="background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); color: #991b1b; padding: 16px 20px; border-radius: 12px; margin: 20px 0; font-size: 14px; font-weight: 600; border: 2px solid #ef4444; text-align: center;">
                        ⚠️ Tidak dapat checkout! Harap periksa stock produk di keranjang Anda.
                    </div>
                    <button disabled class="checkout-btn" style="opacity: 0.5; cursor: not-allowed; background: #9ca3af;">
                        Checkout (Stock Tidak Tersedia)
                    </button>
                <?php else: ?>
                    <a href="/pages/checkout.php" class="checkout-btn">Proceed to Checkout</a>
                <?php endif; ?>

                <div style="text-align: center; margin-top: 24px;">
                    <a href="/pages/all-products.php" style="color: var(--grey); font-size: 13px; text-decoration: none;">← Continue Shopping</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Cart inline variant changer
var cartVariantState = {};

// Global variant data (pre-loaded from PHP)
var allVariants = <?php 
    $all_variants_json = [];
    foreach ($product_variants_map as $pid => $pvs) {
        foreach ($pvs as $pv) {
            $all_variants_json[] = ['id'=>$pv['id'],'product_id'=>(int)$pid,'color'=>$pv['color'],'size'=>$pv['size'],'stock'=>(int)$pv['stock']];
        }
    }
    echo json_encode($all_variants_json);
?>;

var allProductIds = <?php 
    $ci_pid_map = [];
    foreach ($cart_items as $ci) { $ci_pid_map[(int)$ci['id']] = (int)$ci['product_id']; }
    echo json_encode($ci_pid_map);
?>;

function toggleVariantChanger(itemId) {
    var panel = document.getElementById('vc_' + itemId);
    if (!panel) return;
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}

function cartVariantSelect(itemId, type, value) {
    if (!cartVariantState[itemId]) cartVariantState[itemId] = {};
    cartVariantState[itemId][type] = value;

    // Highlight selected color/size button
    var typePrefix = type === 'color' ? 'c' : 's';
    document.querySelectorAll('[id^="vc_' + itemId + '_' + typePrefix + '_"]').forEach(function(btn) {
        btn.style.background = '#fff';
        btn.style.color = '#1a1a1a';
        btn.style.borderColor = 'rgba(0,0,0,.15)';
    });
    var cleanVal = value.replace(/[^a-zA-Z0-9]/g, '_');
    var activeBtn = document.getElementById('vc_' + itemId + '_' + typePrefix + '_' + cleanVal);
    if (activeBtn) {
        activeBtn.style.background = '#1a1a1a';
        activeBtn.style.color = '#fff';
        activeBtn.style.borderColor = '#1a1a1a';
    }

    // If color changed: update size availability
    if (type === 'color') {
        var selectedColor = value;
        var sizeContainer = document.getElementById('vc_' + itemId + '_sizes');
        if (sizeContainer) {
            sizeContainer.querySelectorAll('button').forEach(function(sBtn) {
                var sz = sBtn.dataset.cartValue;
                var exists = allVariants.some(function(v) {
                    return v.product_id == allProductIds[itemId] &&
                           v.color === selectedColor &&
                           v.size  === sz;
                });
                sBtn.disabled = !exists;
                sBtn.style.opacity   = exists ? '1' : '0.3';
                sBtn.style.cursor    = exists ? 'pointer' : 'not-allowed';
                sBtn.style.textDecoration = exists ? 'none' : 'line-through';
                // Reset size highlight
                sBtn.style.background   = '#fff';
                sBtn.style.color        = '#1a1a1a';
                sBtn.style.borderColor  = 'rgba(0,0,0,.15)';
            });
            // Clear previously selected size if it's no longer available
            if (cartVariantState[itemId] && cartVariantState[itemId]['size']) {
                var prevSize = cartVariantState[itemId]['size'];
                var stillAvail = allVariants.some(function(v) {
                    return v.product_id == allProductIds[itemId] &&
                           v.color === selectedColor && v.size === prevSize;
                });
                if (!stillAvail) {
                    cartVariantState[itemId]['size'] = null;
                }
            }
        }
    }

    // Find matching variant ID
    var state = cartVariantState[itemId];
    var pid    = allProductIds[itemId];
    var match  = allVariants.find(function(v) {
        return v.product_id == pid &&
               (!state.color || v.color === state.color) &&
               (!state.size  || v.size  === state.size);
    });
    document.getElementById('nv_' + itemId).value = match ? match.id : '';
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
