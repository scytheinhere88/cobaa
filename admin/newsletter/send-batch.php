<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/email-helper.php';
require_once __DIR__ . '/../../includes/email-templates-bw.php';

// This script runs in background to send emails in batches
if (php_sapi_name() !== 'cli' && !isset($argv[1])) {
    // Can also be called via web request
    $campaignId = $_GET['campaign_id'] ?? null;
} else {
    $campaignId = $argv[1] ?? null;
}

if (!$campaignId) {
    die('Campaign ID required');
}

try {
    // Get campaign details
    $stmt = $pdo->prepare("SELECT * FROM newsletter_campaigns WHERE id = ?");
    $stmt->execute([$campaignId]);
    $campaign = $stmt->fetch();

    if (!$campaign) {
        throw new Exception('Campaign not found');
    }

    // Update campaign status to sending
    $pdo->prepare("UPDATE newsletter_campaigns SET status = 'sending', sent_at = NOW() WHERE id = ?")->execute([$campaignId]);

    // Get pending emails
    $stmt = $pdo->prepare("
        SELECT id, email
        FROM newsletter_campaign_logs
        WHERE campaign_id = ? AND status = 'pending'
        ORDER BY id ASC
        LIMIT 50
    ");

    $batchSize = 50;
    $delayBetweenBatches = 5; // seconds
    $totalSent = 0;
    $totalFailed = 0;

    while (true) {
        $stmt->execute([$campaignId]);
        $batch = $stmt->fetchAll();

        if (empty($batch)) {
            break; // No more emails to send
        }

        foreach ($batch as $log) {
            try {
                // Format content dengan premium template
                $formattedContent = formatNewsletterContent($campaign['content']);

                // Replace variables in content
                $emailContent = str_replace(
                    ['{{email}}', '{{site_name}}', '{{site_url}}', '{{unsubscribe_url}}'],
                    [$log['email'], SITE_NAME, SITE_URL, SITE_URL . '/pages/newsletter.php?action=unsubscribe&email=' . urlencode($log['email'])],
                    $formattedContent
                );

                // Use premium B&W newsletter template
                $preheader = $campaign['preheader'] ?? '';
                $fullContent = getNewsletterCampaignEmailBW($campaign['subject'], $emailContent, $preheader);

                // Replace unsubscribe URL in footer
                $unsubscribeUrl = SITE_URL . '/pages/newsletter.php?action=unsubscribe&email=' . urlencode($log['email']);
                $fullContent = str_replace('{{unsubscribe_url}}', $unsubscribeUrl, $fullContent);

                // Send email
                $sent = sendEmail(
                    $log['email'],
                    $campaign['subject'],
                    $fullContent
                );

                if ($sent) {
                    // Mark as sent
                    $pdo->prepare("
                        UPDATE newsletter_campaign_logs
                        SET status = 'sent', sent_at = NOW()
                        WHERE id = ?
                    ")->execute([$log['id']]);
                    $totalSent++;
                } else {
                    // Mark as failed
                    $pdo->prepare("
                        UPDATE newsletter_campaign_logs
                        SET status = 'failed', error_message = 'Failed to send email'
                        WHERE id = ?
                    ")->execute([$log['id']]);
                    $totalFailed++;
                }

                // Small delay between each email (0.1 second)
                usleep(100000);

            } catch (Exception $e) {
                // Mark as failed with error
                $pdo->prepare("
                    UPDATE newsletter_campaign_logs
                    SET status = 'failed', error_message = ?
                    WHERE id = ?
                ")->execute([$e->getMessage(), $log['id']]);
                $totalFailed++;
            }
        }

        // Update campaign progress
        $pdo->prepare("
            UPDATE newsletter_campaigns
            SET total_sent = ?, total_failed = ?
            WHERE id = ?
        ")->execute([$totalSent, $totalFailed, $campaignId]);

        // Delay between batches to avoid spam filters
        if (count($batch) === $batchSize) {
            sleep($delayBetweenBatches);
        }
    }

    // Mark campaign as completed
    $pdo->prepare("
        UPDATE newsletter_campaigns
        SET status = 'completed', completed_at = NOW(), total_sent = ?, total_failed = ?
        WHERE id = ?
    ")->execute([$totalSent, $totalFailed, $campaignId]);

    error_log("Newsletter campaign #$campaignId completed: $totalSent sent, $totalFailed failed");

} catch (Exception $e) {
    // Mark campaign as failed
    if (isset($campaignId)) {
        $pdo->prepare("
            UPDATE newsletter_campaigns
            SET status = 'failed'
            WHERE id = ?
        ")->execute([$campaignId]);
    }

    error_log("Newsletter campaign error: " . $e->getMessage());
}

// DEPRECATED: Old template function removed - now using premium B&W template from email-templates-bw.php
// wrapEmailTemplate() replaced with getNewsletterCampaignEmailBW()
/*
function wrapEmailTemplate($content, $subject) {
    return '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($subject) . '</title>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f5f5f5;">
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f5f5f5; padding: 20px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; max-width: 600px;">
                    <tr>
                        <td style="padding: 0;">
                            ' . $content . '
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 30px 20px; background-color: #f9fafb; border-top: 1px solid #e5e7eb;">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="text-align: center; font-size: 12px; color: #6b7280; line-height: 1.6;">
                                        <p style="margin: 0 0 8px 0;">You received this email because you subscribed to ' . SITE_NAME . ' newsletter.</p>
                                        <p style="margin: 0;">
                                            <a href="{{unsubscribe_url}}" style="color: #6b7280; text-decoration: underline;">Unsubscribe</a> |
                                            <a href="' . SITE_URL . '" style="color: #6b7280; text-decoration: underline;">Visit Website</a>
                                        </p>
                                        <p style="margin: 12px 0 0 0; color: #9ca3af;">
                                            © ' . date('Y') . ' ' . SITE_NAME . '. All rights reserved.
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
}
*/
