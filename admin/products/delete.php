<?php
/**
 * Delete Product API
 * Handles product deletion with all related data
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../config.php';

// Check admin authentication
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
    $input = json_decode(file_get_contents('php://input'), true);
    $product_id = $input['product_id'] ?? null;

    if (!$product_id) {
        throw new Exception('Product ID is required');
    }

    // Start transaction
    $pdo->beginTransaction();

    // Get product details first for logging
    $stmt = $pdo->prepare("SELECT name, slug, image FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        throw new Exception('Product not found');
    }

    // Get all product images
    $stmt = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $images = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Delete product images from database
    $stmt = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
    $stmt->execute([$product_id]);

    // Delete product variants
    $stmt = $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?");
    $stmt->execute([$product_id]);

    // Delete from cart items (if any users have this in cart)
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE product_id = ?");
    $stmt->execute([$product_id]);

    // Delete main product
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$product_id]);

    // Log the action (try to log, but don't fail if table doesn't exist)
    try {
        $log_stmt = $pdo->prepare("
            INSERT INTO admin_logs (admin_id, action, details, created_at)
            VALUES (?, 'delete_product', ?, NOW())
        ");
        $log_stmt->execute([
            $_SESSION['user_id'],
            json_encode([
                'product_id' => $product_id,
                'product_name' => $product['name'],
                'product_slug' => $product['slug']
            ])
        ]);
    } catch (Exception $log_error) {
        // Silently fail if admin_logs table doesn't exist
    }

    // Commit transaction
    $pdo->commit();

    // Delete physical image files (after successful database deletion)
    $upload_dir = __DIR__ . '/../../uploads/products/';

    // Delete main product image
    if (!empty($product['image'])) {
        $main_image_path = $upload_dir . $product['image'];
        if (file_exists($main_image_path)) {
            @unlink($main_image_path);
        }
    }

    // Delete additional images
    foreach ($images as $image_path) {
        $full_path = $upload_dir . $image_path;
        if (file_exists($full_path)) {
            @unlink($full_path);
        }
    }

    // Auto-regenerate sitemap after product deletion
    require_once __DIR__ . '/../../includes/sitemap-helper.php';
    autoGenerateSitemap(false);

    echo json_encode([
        'success' => true,
        'message' => 'Product deleted successfully'
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
