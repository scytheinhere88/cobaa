<?php
/**
 * Ultra-Professional Black & White Email Templates
 * Premium Elegant Design - Minimalist Luxury
 * SEO-Optimized Professional Copywriting
 */

// Email configuration
// Use absolute URL for email compatibility across all email clients
if (!defined('EMAIL_LOGO_URL')) {
    define('EMAIL_LOGO_URL', 'https://dorve.id/public/images/logo.png');
}

/**
 * Ultra-Premium Base Email Template - Minimalist Luxury B&W Design
 */
function getEmailTemplateBW($title, $content) {
    return '
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            @import url("https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap");
        </style>
    </head>
    <body style="margin: 0; padding: 0; font-family: \'Inter\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', system-ui, sans-serif; background: linear-gradient(135deg, #FAFAFA 0%, #F0F0F0 100%); -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale;">
        <table width="100%" cellpadding="0" cellspacing="0" border="0" style="padding: 50px 20px; background: linear-gradient(135deg, #FAFAFA 0%, #F0F0F0 100%);">
            <tr>
                <td align="center">
                    <!-- Premium Shadow Container -->
                    <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #FFFFFF; box-shadow: 0 10px 40px rgba(0,0,0,0.08), 0 2px 8px rgba(0,0,0,0.04); border-radius: 2px; overflow: hidden;">

                        <!-- Elegant Header -->
                        <tr>
                            <td style="padding: 50px 50px 40px; text-align: center; background: linear-gradient(180deg, #FFFFFF 0%, #FAFAFA 100%); border-bottom: 1px solid #000000;">
                                <img src="' . EMAIL_LOGO_URL . '" alt="Dorve - Premium Indonesian Fashion" style="max-width: 180px; height: auto; display: block; margin: 0 auto;">
                                <div style="margin-top: 16px; height: 1px; width: 50px; background-color: #000000; margin-left: auto; margin-right: auto;"></div>
                            </td>
                        </tr>

                        <!-- Premium Content Area -->
                        <tr>
                            <td style="padding: 50px 50px;">
                                ' . $content . '
                            </td>
                        </tr>

                        <!-- Refined Footer -->
                        <tr>
                            <td style="padding: 40px 50px; background: linear-gradient(180deg, #FAFAFA 0%, #F5F5F5 100%); border-top: 1px solid #E5E5E5;">
                                <!-- Premium CTA Button -->
                                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom: 30px;">
                                    <tr>
                                        <td align="center">
                                            <a href="https://wa.me/6281377378859?text=Halo%20Dorve,%20saya%20ingin%20bertanya"
                                               style="display: inline-block;
                                                      padding: 14px 32px;
                                                      background-color: #000000;
                                                      color: #FFFFFF;
                                                      text-decoration: none;
                                                      font-weight: 600;
                                                      font-size: 11px;
                                                      text-transform: uppercase;
                                                      letter-spacing: 1.5px;
                                                      border-radius: 1px;
                                                      transition: all 0.3s ease;">
                                                CUSTOMER SERVICE
                                            </a>
                                        </td>
                                    </tr>
                                </table>

                                <!-- Minimal Divider -->
                                <div style="height: 1px; background: linear-gradient(90deg, transparent 0%, #D0D0D0 50%, transparent 100%); margin: 30px 0;"></div>

                                <!-- Premium Footer Info -->
                                <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                    <tr>
                                        <td align="center">
                                            <p style="margin: 0 0 10px; font-size: 14px; color: #000000; line-height: 1.5; font-weight: 700; letter-spacing: 2px;">
                                                DORVE
                                            </p>
                                            <p style="margin: 0 0 16px; font-size: 11px; color: #666666; line-height: 1.8; font-weight: 400; letter-spacing: 0.5px;">
                                                Premium Indonesian Fashion House<br>
                                                Curated Collections for Modern Lifestyle
                                            </p>
                                            <p style="margin: 0 0 16px; font-size: 10px; color: #999999; line-height: 1.6; font-weight: 300;">
                                                © 2025 Dorve House — All Rights Reserved
                                            </p>
                                            <p style="margin: 0; font-size: 9px; color: #AAAAAA; line-height: 1.5; font-style: italic; font-weight: 300;">
                                                This is an automated email. Please do not reply to this message.
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <!-- Professional Footer Links -->
                    <table width="600" cellpadding="0" cellspacing="0" border="0" style="margin-top: 30px;">
                        <tr>
                            <td align="center">
                                <p style="margin: 0 0 10px; font-size: 9px; color: #AAAAAA; letter-spacing: 0.5px;">
                                    <a href="' . SITE_URL . 'pages/privacy-policy.php" style="color: #888888; text-decoration: none; margin: 0 10px; font-weight: 500;">PRIVACY</a>
                                    <span style="color: #DDDDDD;">·</span>
                                    <a href="' . SITE_URL . 'pages/terms.php" style="color: #888888; text-decoration: none; margin: 0 10px; font-weight: 500;">TERMS</a>
                                    <span style="color: #DDDDDD;">·</span>
                                    <a href="https://wa.me/6281377378859" style="color: #888888; text-decoration: none; margin: 0 10px; font-weight: 500;">CONTACT</a>
                                </p>
                                <p style="margin: 0; font-size: 9px; color: #CCCCCC; font-weight: 300;">
                                    {{unsubscribe_url}}
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>
    ';
}

/**
 * Verification Email - B&W Professional
 */
function getVerificationEmailContentBW($name, $verification_link) {
    return '
    <!-- Main Heading -->
    <h1 style="margin: 0 0 12px; font-size: 28px; color: #000000; font-weight: 700; text-align: center; letter-spacing: -0.3px;">
        Selamat Datang!
    </h1>

    <p style="margin: 0 0 30px; font-size: 14px; color: #666666; text-align: center; line-height: 1.6;">
        Halo <strong style="color: #000000;">' . htmlspecialchars($name) . '</strong>, terima kasih telah bergabung dengan Dorve House
    </p>

    <!-- Divider -->
    <div style="height: 2px; background-color: #000000; margin: 30px auto 30px; max-width: 60px;"></div>

    <!-- Info Box -->
    <div style="background-color: #FAFAFA; padding: 25px; margin-bottom: 30px; border-left: 3px solid #000000;">
        <p style="margin: 0; font-size: 14px; color: #333333; line-height: 1.7; text-align: center;">
            Untuk mengaktifkan akun Anda dan mulai berbelanja koleksi fashion premium kami, silakan verifikasi alamat email Anda dengan klik tombol di bawah ini:
        </p>
    </div>

    <!-- CTA Button -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
        <tr>
            <td align="center">
                <a href="' . $verification_link . '" style="display: inline-block; padding: 16px 40px; background-color: #000000; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 13px; letter-spacing: 1px; text-transform: uppercase;">
                    VERIFIKASI EMAIL SAYA
                </a>
            </td>
        </tr>
    </table>

    <!-- Alternative Link -->
    <div style="margin: 30px 0; padding: 20px; background-color: #F5F5F5; border: 1px solid #E0E0E0;">
        <p style="margin: 0 0 10px; font-size: 11px; color: #000000; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
            Link Alternatif
        </p>
        <p style="margin: 0 0 10px; font-size: 12px; color: #666666; line-height: 1.6;">
            Jika tombol tidak bekerja, copy dan paste link berikut ke browser Anda:
        </p>
        <p style="margin: 0; font-size: 11px; word-break: break-all;">
            <a href="' . $verification_link . '" style="color: #000000; text-decoration: underline;">' . $verification_link . '</a>
        </p>
    </div>

    <!-- Important Notice -->
    <div style="margin-top: 30px; padding: 20px; background-color: #FAFAFA; border: 1px solid #000000;">
        <p style="margin: 0 0 8px; font-size: 12px; color: #000000; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">
            Penting untuk Diperhatikan
        </p>
        <p style="margin: 0; font-size: 12px; color: #333333; line-height: 1.6;">
            Link verifikasi ini berlaku selama <strong>24 jam</strong>. Jika Anda tidak melakukan pendaftaran di Dorve.id, abaikan email ini dan akun tidak akan diaktifkan.
        </p>
    </div>
    ';
}

/**
 * Order Confirmation Email - B&W Professional
 */
function getOrderConfirmationEmailContentBW($order_number, $items, $total, $shipping_address) {
    $items_html = '';
    foreach ($items as $item) {
        $items_html .= '
        <tr>
            <td style="padding: 12px; border-bottom: 1px solid #E0E0E0; color: #333333; font-size: 13px;">
                ' . htmlspecialchars($item['name']) . '
                <br><span style="color: #999999; font-size: 11px;">Qty: ' . $item['quantity'] . ' × Rp ' . number_format($item['price'], 0, ',', '.') . '</span>
            </td>
            <td style="padding: 12px; border-bottom: 1px solid #E0E0E0; text-align: right; color: #000000; font-weight: 600; font-size: 13px;">
                Rp ' . number_format($item['subtotal'], 0, ',', '.') . '
            </td>
        </tr>';
    }

    return '
    <!-- Heading -->
    <h1 style="margin: 0 0 12px; font-size: 28px; color: #000000; font-weight: 700; text-align: center; letter-spacing: -0.3px;">
        Pesanan Dikonfirmasi
    </h1>

    <p style="margin: 0 0 30px; font-size: 14px; color: #666666; text-align: center; line-height: 1.6;">
        Terima kasih atas pesanan Anda
    </p>

    <!-- Divider -->
    <div style="height: 2px; background-color: #000000; margin: 30px auto 30px; max-width: 60px;"></div>

    <!-- Order Number -->
    <div style="background-color: #000000; padding: 20px; margin-bottom: 30px; text-align: center;">
        <p style="margin: 0 0 5px; font-size: 11px; color: #FFFFFF; text-transform: uppercase; letter-spacing: 1px;">
            Nomor Pesanan
        </p>
        <p style="margin: 0; font-size: 20px; color: #FFFFFF; font-weight: 700; letter-spacing: 1px;">
            #' . htmlspecialchars($order_number) . '
        </p>
    </div>

    <!-- Order Items -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0; border: 1px solid #E0E0E0;">
        <thead>
            <tr style="background-color: #FAFAFA;">
                <th style="padding: 12px; text-align: left; font-size: 12px; color: #000000; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; border-bottom: 2px solid #000000;">
                    Produk
                </th>
                <th style="padding: 12px; text-align: right; font-size: 12px; color: #000000; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; border-bottom: 2px solid #000000;">
                    Subtotal
                </th>
            </tr>
        </thead>
        <tbody>
            ' . $items_html . '
        </tbody>
        <tfoot>
            <tr style="background-color: #000000;">
                <td style="padding: 15px; text-align: left; font-size: 14px; color: #FFFFFF; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                    Total
                </td>
                <td style="padding: 15px; text-align: right; font-size: 16px; color: #FFFFFF; font-weight: 700;">
                    Rp ' . number_format($total, 0, ',', '.') . '
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Shipping Address -->
    <div style="margin: 30px 0; padding: 20px; background-color: #FAFAFA; border-left: 3px solid #000000;">
        <p style="margin: 0 0 10px; font-size: 12px; color: #000000; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">
            Alamat Pengiriman
        </p>
        <p style="margin: 0; font-size: 13px; color: #333333; line-height: 1.7;">
            ' . nl2br(htmlspecialchars($shipping_address)) . '
        </p>
    </div>

    <!-- Next Steps -->
    <div style="margin-top: 30px; padding: 20px; background-color: #F5F5F5; border: 1px solid #E0E0E0;">
        <p style="margin: 0 0 8px; font-size: 12px; color: #000000; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">
            Langkah Selanjutnya
        </p>
        <p style="margin: 0; font-size: 12px; color: #333333; line-height: 1.6;">
            Pesanan Anda sedang diproses. Kami akan mengirimkan email notifikasi setelah pesanan dikirim. Anda dapat melacak status pesanan di dashboard akun Anda.
        </p>
    </div>
    ';
}

/**
 * Password Reset Email - B&W Professional
 */
function getPasswordResetEmailContentBW($name, $reset_link) {
    return '
    <!-- Heading -->
    <h1 style="margin: 0 0 12px; font-size: 28px; color: #000000; font-weight: 700; text-align: center; letter-spacing: -0.3px;">
        Reset Password
    </h1>

    <p style="margin: 0 0 30px; font-size: 14px; color: #666666; text-align: center; line-height: 1.6;">
        Halo <strong style="color: #000000;">' . htmlspecialchars($name) . '</strong>
    </p>

    <!-- Divider -->
    <div style="height: 2px; background-color: #000000; margin: 30px auto 30px; max-width: 60px;"></div>

    <!-- Info Box -->
    <div style="background-color: #FAFAFA; padding: 25px; margin-bottom: 30px; border-left: 3px solid #000000;">
        <p style="margin: 0; font-size: 14px; color: #333333; line-height: 1.7; text-align: center;">
            Kami menerima permintaan untuk mereset password akun Anda. Klik tombol di bawah ini untuk membuat password baru:
        </p>
    </div>

    <!-- CTA Button -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
        <tr>
            <td align="center">
                <a href="' . $reset_link . '" style="display: inline-block; padding: 16px 40px; background-color: #000000; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 13px; letter-spacing: 1px; text-transform: uppercase;">
                    RESET PASSWORD SAYA
                </a>
            </td>
        </tr>
    </table>

    <!-- Alternative Link -->
    <div style="margin: 30px 0; padding: 20px; background-color: #F5F5F5; border: 1px solid #E0E0E0;">
        <p style="margin: 0 0 10px; font-size: 11px; color: #000000; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
            Link Alternatif
        </p>
        <p style="margin: 0 0 10px; font-size: 12px; color: #666666; line-height: 1.6;">
            Jika tombol tidak bekerja, copy dan paste link berikut ke browser Anda:
        </p>
        <p style="margin: 0; font-size: 11px; word-break: break-all;">
            <a href="' . $reset_link . '" style="color: #000000; text-decoration: underline;">' . $reset_link . '</a>
        </p>
    </div>

    <!-- Important Notice -->
    <div style="margin-top: 30px; padding: 20px; background-color: #FAFAFA; border: 1px solid #000000;">
        <p style="margin: 0 0 8px; font-size: 12px; color: #000000; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">
            Penting untuk Diperhatikan
        </p>
        <p style="margin: 0; font-size: 12px; color: #333333; line-height: 1.6;">
            Link reset password ini berlaku selama <strong>1 jam</strong>. Jika Anda tidak melakukan permintaan ini, abaikan email ini dan password Anda tidak akan diubah.
        </p>
    </div>
    ';
}

/**
 * Wrapper Functions - Easy to Use
 */
function sendVerificationEmailBW($email, $name, $verification_link) {
    $subject = 'Verifikasi Akun Anda - Dorve House';
    $content = getVerificationEmailContentBW($name, $verification_link);
    $html = getEmailTemplateBW($subject, $content);

    return sendEmail($email, $subject, $html, FROM_NAME, FROM_EMAIL);
}

function sendOrderConfirmationEmailBW($email, $order_number, $items, $total, $shipping_address) {
    $subject = 'Konfirmasi Pesanan #' . $order_number . ' - Dorve House';
    $content = getOrderConfirmationEmailContentBW($order_number, $items, $total, $shipping_address);
    $html = getEmailTemplateBW($subject, $content);

    return sendEmail($email, $subject, $html, FROM_NAME, FROM_EMAIL);
}

function sendPasswordResetEmailBW($email, $name, $reset_link) {
    $subject = 'Reset Password Akun Anda - Dorve House';
    $content = getPasswordResetEmailContentBW($name, $reset_link);
    $html = getEmailTemplateBW($subject, $content);

    return sendEmail($email, $subject, $html, FROM_NAME, FROM_EMAIL);
}

/**
 * PREMIUM NEWSLETTER CAMPAIGN TEMPLATE
 * Ultra-Professional Design with SEO-Optimized Content
 */
function getNewsletterCampaignContentBW($custom_content, $preheader = '') {
    return '
    <!-- Premium Preheader (Hidden but SEO-friendly) -->
    <div style="display: none; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #FFFFFF; opacity: 0;">
        ' . htmlspecialchars($preheader ?: 'Temukan koleksi fashion premium terbaru dari Dorve House — Gaya Indonesia yang Mendunia') . '
    </div>

    <!-- Hero Section with Elegant Typography -->
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="height: 2px; width: 40px; background-color: #000000; margin: 0 auto 24px;"></div>
        <h1 style="margin: 0 0 16px;
                   font-size: 32px;
                   font-weight: 300;
                   color: #000000;
                   letter-spacing: -0.5px;
                   line-height: 1.2;
                   font-family: \'Inter\', sans-serif;">
            LATEST FROM<br><strong style="font-weight: 700; letter-spacing: 1px;">DORVE</strong>
        </h1>
        <p style="margin: 0;
                  font-size: 12px;
                  color: #666666;
                  text-transform: uppercase;
                  letter-spacing: 2px;
                  font-weight: 400;">
            Premium Indonesian Fashion
        </p>
    </div>

    <!-- Main Content with Professional Spacing -->
    <div style="margin: 40px 0; line-height: 1.8; color: #1A1A1A;">
        ' . $custom_content . '
    </div>

    <!-- Elegant CTA Section -->
    <div style="text-align: center; margin: 50px 0 40px; padding: 40px 30px; background: linear-gradient(135deg, #FAFAFA 0%, #F5F5F5 100%); border-top: 1px solid #000000; border-bottom: 1px solid #000000;">
        <p style="margin: 0 0 24px;
                  font-size: 11px;
                  color: #999999;
                  text-transform: uppercase;
                  letter-spacing: 2px;
                  font-weight: 600;">
            Discover Our Collection
        </p>
        <a href="' . SITE_URL . '"
           style="display: inline-block;
                  padding: 16px 48px;
                  background-color: #000000;
                  color: #FFFFFF;
                  text-decoration: none;
                  font-weight: 700;
                  font-size: 11px;
                  text-transform: uppercase;
                  letter-spacing: 2px;
                  border-radius: 1px;
                  transition: all 0.3s ease;">
            SHOP NOW
        </a>
        <p style="margin: 24px 0 0;
                  font-size: 10px;
                  color: #AAAAAA;
                  line-height: 1.6;
                  font-weight: 300;">
            Free shipping on orders over IDR 500K
        </p>
    </div>

    <!-- Social Proof Section -->
    <div style="text-align: center; margin: 40px 0; padding: 30px; background-color: #FAFAFA; border-left: 2px solid #000000;">
        <p style="margin: 0 0 12px;
                  font-size: 11px;
                  color: #000000;
                  font-weight: 600;
                  text-transform: uppercase;
                  letter-spacing: 1.5px;">
            Join Our Community
        </p>
        <p style="margin: 0;
                  font-size: 13px;
                  color: #666666;
                  line-height: 1.7;
                  font-weight: 400;">
            Bergabunglah dengan ribuan fashion enthusiast yang mempercayai Dorve untuk gaya premium mereka. Dapatkan akses eksklusif ke koleksi terbaru, promo spesial, dan fashion tips dari para expert.
        </p>
    </div>

    <!-- Trust Badges -->
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 40px 0;">
        <tr>
            <td width="33%" style="text-align: center; padding: 20px 10px;">
                <div style="margin-bottom: 8px; font-size: 24px; color: #000000;">✓</div>
                <p style="margin: 0; font-size: 10px; color: #666666; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">
                    Premium Quality
                </p>
            </td>
            <td width="33%" style="text-align: center; padding: 20px 10px; border-left: 1px solid #E5E5E5; border-right: 1px solid #E5E5E5;">
                <div style="margin-bottom: 8px; font-size: 24px; color: #000000;">✓</div>
                <p style="margin: 0; font-size: 10px; color: #666666; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">
                    Fast Shipping
                </p>
            </td>
            <td width="33%" style="text-align: center; padding: 20px 10px;">
                <div style="margin-bottom: 8px; font-size: 24px; color: #000000;">✓</div>
                <p style="margin: 0; font-size: 10px; color: #666666; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;">
                    Secure Payment
                </p>
            </td>
        </tr>
    </table>

    <!-- Unsubscribe Notice (Professional & Minimal) -->
    <div style="text-align: center; margin-top: 40px; padding-top: 30px; border-top: 1px solid #E5E5E5;">
        <p style="margin: 0; font-size: 10px; color: #AAAAAA; line-height: 1.6; font-weight: 300;">
            Anda menerima email ini karena terdaftar sebagai subscriber Dorve Newsletter.<br>
            Tidak ingin menerima email promosi? <a href="{{unsubscribe_url}}" style="color: #666666; text-decoration: underline; font-weight: 400;">Unsubscribe</a>
        </p>
    </div>
    ';
}

/**
 * Newsletter Campaign - Full Template Wrapper
 */
function getNewsletterCampaignEmailBW($subject, $content, $preheader = '') {
    $newsletter_content = getNewsletterCampaignContentBW($content, $preheader);
    return getEmailTemplateBW($subject, $newsletter_content);
}

/**
 * Professional Newsletter Content Formatter
 * Converts plain text to beautifully formatted HTML
 * SMART: Auto-detects if content is already HTML and returns it as-is
 */
function formatNewsletterContent($text) {
    // SMART DETECTION: Check if content is already HTML
    // If it contains HTML tags, return as-is without escaping
    if (preg_match('/<(div|p|h[1-6]|table|tr|td|a|img|span|br|strong|em|ul|li)[^>]*>/i', trim($text))) {
        // Content is already HTML - return as-is without modification
        return $text;
    }

    // Content is plain text - format it to HTML
    // Convert double line breaks to paragraphs
    $paragraphs = explode("\n\n", $text);
    $html = '';

    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if (empty($paragraph)) continue;

        // Check if it's a heading (starts with # or all caps)
        if (preg_match('/^#+\s+(.+)$/', $paragraph, $matches)) {
            // Markdown heading
            $html .= '<h2 style="margin: 30px 0 16px; font-size: 20px; font-weight: 600; color: #000000; letter-spacing: 0.3px; line-height: 1.3;">'
                   . htmlspecialchars($matches[1])
                   . '</h2>';
        } elseif (preg_match('/^[A-Z\s]{8,}$/', $paragraph)) {
            // All caps = heading
            $html .= '<h2 style="margin: 30px 0 16px; font-size: 18px; font-weight: 700; color: #000000; text-transform: uppercase; letter-spacing: 2px;">'
                   . htmlspecialchars($paragraph)
                   . '</h2>';
        } elseif (preg_match('/^[-•]\s+/', $paragraph)) {
            // Bullet point
            $text = preg_replace('/^[-•]\s+/', '', $paragraph);
            $html .= '<p style="margin: 12px 0; font-size: 14px; color: #333333; line-height: 1.8; padding-left: 20px; position: relative;">
                        <span style="position: absolute; left: 0; color: #000000; font-weight: 600;">•</span>
                        ' . nl2br(htmlspecialchars($text)) . '
                      </p>';
        } else {
            // Regular paragraph
            $html .= '<p style="margin: 16px 0; font-size: 14px; color: #333333; line-height: 1.8;">'
                   . nl2br(htmlspecialchars($paragraph))
                   . '</p>';
        }
    }

    return $html;
}
