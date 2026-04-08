<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/email-helper.php';
require_once __DIR__ . '/../../includes/email-templates-bw.php';

header('Content-Type: application/json');

// Check admin authentication
if (!isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $subject = $input['subject'] ?? '';
    $content = $input['content'] ?? '';
    $testEmail = $input['email'] ?? '';

    if (empty($subject) || empty($content) || empty($testEmail)) {
        throw new Exception('Subject, content, and email are required');
    }

    // Validate email
    if (!filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email address');
    }

    // Format content dengan premium template
    $formattedContent = formatNewsletterContent($content);

    // Replace variables with test data
    $emailContent = str_replace(
        ['{{email}}', '{{site_name}}', '{{site_url}}', '{{unsubscribe_url}}'],
        [$testEmail, SITE_NAME, SITE_URL, SITE_URL . '/pages/newsletter.php?action=unsubscribe&email=test@example.com'],
        $formattedContent
    );

    // Use premium B&W newsletter template with TEST banner
    $preheader = $input['preheader'] ?? 'TEST EMAIL - Preview Newsletter Dorve House';
    $fullContent = getNewsletterCampaignEmailBW('[TEST] ' . $subject, $emailContent, $preheader);

    // Add test banner at the top
    $testBanner = '<div style="background: linear-gradient(135deg, #FEF3C7 0%, #FCD34D 100%); border-left: 4px solid #F59E0B; padding: 20px; margin: 0 0 30px; text-align: center; border-radius: 2px;">
        <p style="margin: 0; font-size: 13px; font-weight: 700; color: #92400E; text-transform: uppercase; letter-spacing: 1.5px;">
            ⚠️ TEST EMAIL - FOR PREVIEW ONLY
        </p>
    </div>';
    $fullContent = str_replace('<!-- Premium Content Area -->', '<!-- Premium Content Area -->' . $testBanner, $fullContent);

    // Replace unsubscribe URL
    $unsubscribeUrl = SITE_URL . '/pages/newsletter.php?action=unsubscribe&email=test@example.com';
    $fullContent = str_replace('{{unsubscribe_url}}', $unsubscribeUrl, $fullContent);

    // Send email
    $sent = sendEmail(
        $testEmail,
        '[TEST] ' . $subject,
        $fullContent
    );

    if ($sent) {
        echo json_encode([
            'success' => true,
            'message' => 'Test email sent successfully to ' . $testEmail
        ]);
    } else {
        throw new Exception('Failed to send email. Check email configuration.');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

// DEPRECATED: Old template removed - now using premium B&W template from email-templates-bw.php
