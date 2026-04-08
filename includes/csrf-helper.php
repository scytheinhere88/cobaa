<?php
/**
 * CSRF PROTECTION HELPER - DORVE.ID
 * ==========================================
 * Cara pakai:
 *
 * Di form HTML:
 *   <?= csrfField() ?>
 *
 * Di API endpoint / handler:
 *   csrfVerify();   // auto die() + 403 kalau invalid
 *
 * Manual check (kalau mau handle sendiri):
 *   if (!csrfCheck()) { ... }
 */

/**
 * Generate (atau ambil yang existing) CSRF token untuk session ini.
 */
function csrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Return hidden input field siap pakai di form.
 * Usage: <?= csrfField() ?>
 */
function csrfField(): string {
    $token = htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Check apakah CSRF token dari request valid.
 * Support POST body dan JSON body (X-CSRF-Token header).
 */
function csrfCheck(): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (empty($sessionToken)) {
        return false;
    }

    // Cek POST form
    $requestToken = $_POST['csrf_token'] ?? '';

    // Cek header (untuk AJAX / fetch JSON)
    if (empty($requestToken)) {
        $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }

    if (empty($requestToken)) {
        return false;
    }

    return hash_equals($sessionToken, $requestToken);
}

/**
 * Verify CSRF atau langsung kirim 403 dan stop eksekusi.
 * Cocok dipakai di awal handler POST.
 */
function csrfVerify(): void {
    if (!csrfCheck()) {
        http_response_code(403);
        // Kalau request AJAX / JSON
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || 
            strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token. Refresh halaman dan coba lagi.']);
        } else {
            echo 'Permintaan tidak valid. <a href="javascript:history.back()">Kembali</a>';
        }
        exit;
    }
}
