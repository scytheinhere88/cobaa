<?php
/**
 * SUBMIT FEEDBACK API
 * Handles customer feedback submission (complaints, suggestions, praise, questions)
 */

require_once __DIR__ . '/../../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $rating = !empty($_POST['rating']) ? intval($_POST['rating']) : null;

    // Validation
    $errors = [];

    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'Nama harus diisi minimal 2 karakter';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email tidak valid';
    }

    if (!in_array($category, ['complaint', 'suggestion', 'praise', 'question', 'other'])) {
        $errors[] = 'Kategori tidak valid';
    }

    if (empty($subject) || strlen($subject) < 5) {
        $errors[] = 'Judul harus diisi minimal 5 karakter';
    }

    if (empty($message) || strlen($message) < 10) {
        $errors[] = 'Pesan harus diisi minimal 10 karakter';
    }

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => implode(', ', $errors)
        ]);
        exit;
    }

    // Get user ID if logged in
    $user_id = null;
    if (isLoggedIn()) {
        $user_id = $_SESSION['user_id'];
    }

    // Get IP address and user agent
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    // Auto-set priority based on category
    $priority = 'normal';
    if ($category === 'complaint') {
        $priority = 'high';
    } elseif ($category === 'praise') {
        $priority = 'low';
    }

    // Insert feedback into database
    $stmt = $pdo->prepare("
        INSERT INTO feedback (
            user_id,
            name,
            email,
            phone,
            category,
            subject,
            message,
            rating,
            priority,
            ip_address,
            user_agent,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new')
    ");

    $stmt->execute([
        $user_id,
        $name,
        $email,
        $phone,
        $category,
        $subject,
        $message,
        $rating,
        $priority,
        $ip_address,
        $user_agent
    ]);

    $feedback_id = $pdo->lastInsertId();

    // Send email notification to admin (optional)
    if (defined('ADMIN_EMAIL') && ADMIN_EMAIL) {
        try {
            $category_labels = [
                'complaint' => '😔 Keluhan',
                'suggestion' => '💡 Saran',
                'praise' => '⭐ Pujian',
                'question' => '❓ Pertanyaan',
                'other' => '📝 Lainnya'
            ];

            $email_subject = "[Dorve.id] Feedback Baru: {$category_labels[$category]} - {$subject}";
            $email_body = "
                <h2>Feedback Baru dari Pelanggan</h2>
                <p><strong>ID:</strong> #{$feedback_id}</p>
                <p><strong>Kategori:</strong> {$category_labels[$category]}</p>
                <p><strong>Nama:</strong> {$name}</p>
                <p><strong>Email:</strong> {$email}</p>
                <p><strong>Phone:</strong> " . ($phone ?: '-') . "</p>
                <p><strong>Rating:</strong> " . ($rating ? str_repeat('⭐', $rating) : '-') . "</p>
                <hr>
                <p><strong>Judul:</strong> {$subject}</p>
                <p><strong>Pesan:</strong></p>
                <p>" . nl2br(htmlspecialchars($message)) . "</p>
                <hr>
                <p><a href='" . SITE_URL . "/admin/feedback/detail.php?id={$feedback_id}' style='background: #667EEA; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; display: inline-block;'>Lihat Detail & Balas</a></p>
            ";

            // Use email helper if available
            if (function_exists('sendEmail')) {
                sendEmail(ADMIN_EMAIL, $email_subject, $email_body);
            }
        } catch (Exception $e) {
            // Silent fail for email notification
            error_log("Failed to send feedback notification email: " . $e->getMessage());
        }
    }

    // Success response
    echo json_encode([
        'success' => true,
        'message' => 'Feedback berhasil dikirim. Terima kasih!',
        'feedback_id' => $feedback_id
    ]);

} catch (PDOException $e) {
    error_log("Database error in feedback submission: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan sistem. Silakan coba lagi nanti.'
    ]);
} catch (Exception $e) {
    error_log("Error in feedback submission: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan. Silakan coba lagi.'
    ]);
}
