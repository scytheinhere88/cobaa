<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/cart.php');
}

csrfVerify();

$cart_id = $_POST['cart_id'] ?? 0;
$action = $_POST['action'] ?? '';

if ($action === 'change_variant') {
    $new_variant_id = $_POST['new_variant_id'] ?? null;
    if ($new_variant_id) {
        $stmt = $pdo->prepare("UPDATE cart_items SET variant_id = ? WHERE id = ?");
        $stmt->execute([$new_variant_id, $cart_id]);
    }
} elseif ($action === 'remove') {
    // Verify ownership before modifying
    $owner_check = isLoggedIn()
        ? $pdo->prepare("SELECT id FROM cart_items WHERE id = ? AND user_id = ?")
        : $pdo->prepare("SELECT id FROM cart_items WHERE id = ? AND session_id = ?");
    $owner_check->execute(isLoggedIn() ? [$cart_id, $_SESSION['user_id']] : [$cart_id, session_id()]);
    if (!$owner_check->fetch()) {
        redirect('/pages/cart.php');
    }
    
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ?");
    $stmt->execute([$cart_id]);
} elseif ($action === 'increase') {
    $stmt = $pdo->prepare("UPDATE cart_items SET qty = LEAST(qty + 1, 10) WHERE id = ?");
    $stmt->execute([$cart_id]);
} elseif ($action === 'decrease') {
    $stmt = $pdo->prepare("UPDATE cart_items SET qty = GREATEST(qty - 1, 1) WHERE id = ?");
    $stmt->execute([$cart_id]);
}

redirect('/pages/cart.php');
