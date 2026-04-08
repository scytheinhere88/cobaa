<?php
/**
 * Email Helper Functions with SMTP Support
 * Premium Email System for Dorve House - PHPMailer Implementation
 */

// ENABLE SMTP for reliable email delivery
define('USE_SMTP', true);

// Email configuration
// If using dorve.id email hosting, update these:
// SMTP_HOST: 'mail.dorve.id' or your hosting SMTP server
// SMTP_USERNAME: 'noreply@dorve.id'
// SMTP_PASSWORD: Your cPanel email password
define('SMTP_HOST', 'smtp.gmail.com');  // Change to 'mail.dorve.id' if using own email server
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'dorveofficial@gmail.com');  // Change to 'noreply@dorve.id' if setup
define('SMTP_PASSWORD', 'whpkdxhcilxstaao'); // Gmail App Password - change to email password
define('FROM_EMAIL', 'noreply@dorve.id');
define('FROM_NAME', 'Dorve.id - Pusat Fashion Indonesia');
define('SITE_URL', 'https://dorve.id/');

// Load PHPMailer - Manual loading due to case-sensitivity issues
$phpmailer_path = __DIR__ . '/../vendor/phpmailer/phpmailer/src/';
if (file_exists($phpmailer_path . 'exception.php')) {
    require_once $phpmailer_path . 'exception.php';
    require_once $phpmailer_path . 'phpmailer.php';
    require_once $phpmailer_path . 'smtp.php';
} else {
    // Try autoloader as fallback
    require_once __DIR__ . '/../vendor/autoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Load Professional Black & White Email Templates
require_once __DIR__ . '/email-templates-bw.php';

/**
 * Send Email - Main function with SMTP and fallback support
 */
function sendEmail($to, $subject, $html_body, $from_name = FROM_NAME, $from_email = FROM_EMAIL) {
    // Try SMTP first if enabled
    if (USE_SMTP && class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        $result = sendEmailViaSMTP($to, $subject, $html_body, $from_name, $from_email);
        if ($result) {
            return true;
        }
        // If SMTP fails, log and try fallback
        error_log("⚠️ SMTP failed, attempting fallback to mail()");
    }

    // Fallback to PHP mail() function
    return sendEmailViaMail($to, $subject, $html_body, $from_name, $from_email);
}

/**
 * Send Email via SMTP using PHPMailer
 */
function sendEmailViaSMTP($to, $subject, $html_body, $from_name, $from_email) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';

        // Disable debug output by default
        $mail->SMTPDebug = SMTP::DEBUG_OFF;

        // Timeout settings
        $mail->Timeout = 30;
        $mail->SMTPKeepAlive = false;

        // Recipients
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($to);
        $mail->addReplyTo($from_email, $from_name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html_body;
        $mail->AltBody = strip_tags($html_body);

        // Send email
        $result = $mail->send();

        if ($result) {
            error_log("✅ Email sent via SMTP to: $to");
            return true;
        } else {
            error_log("❌ Failed to send email via SMTP to: $to - Unknown error");
            return false;
        }

    } catch (Exception $e) {
        error_log("❌ PHPMailer Error to $to: {$mail->ErrorInfo}");
        error_log("❌ Exception: " . $e->getMessage());
        return false;
    }
}

/**
 * Fallback: Send email using PHP mail() function
 */
function sendEmailViaMail($to, $subject, $html_body, $from_name, $from_email) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . $from_name . " <" . $from_email . ">" . "\r\n";
    $headers .= "Reply-To: " . $from_email . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    $result = @mail($to, $subject, $html_body, $headers);

    if ($result) {
        error_log("✅ Email sent via mail() to: $to");
    } else {
        error_log("❌ Failed to send email via mail() to: $to");
    }

    return $result;
}

/**
 * Get Email Template Wrapper - Professional Black & White Design
 */
function getEmailTemplate($title, $content) {
    // Use absolute URL for better email client compatibility
    $logo_url = 'https://dorve.id/public/images/logoblackline.png';

    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            @import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap");
        </style>
    </head>
    <body style="margin: 0; padding: 0; font-family: \'Inter\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; background-color: #F5F5F5;">
        <table width="100%" cellpadding="0" cellspacing="0" style="padding: 40px 20px; background-color: #F5F5F5;">
            <tr>
                <td align="center">
                    <!-- Main Container -->
                    <table width="600" cellpadding="0" cellspacing="0" style="background-color: #FFFFFF; border: 1px solid #E0E0E0;">

                        <!-- Professional Header with Logo -->
                        <tr>
                            <td style="padding: 40px 40px 30px; text-align: center; background-color: #FFFFFF; border-bottom: 2px solid #000000;">
                                <img src="' . $logo_url . '" alt="Dorve Logo" style="max-width: 160px; height: auto; margin-bottom: 0;">
                            </td>
                        </tr>

                        <!-- Content Area -->
                        <tr>
                            <td style="padding: 40px;">
                                ' . $content . '
                            </td>
                        </tr>

                        <!-- Professional Footer -->
                        <tr>
                            <td style="padding: 30px 40px; background-color: #FAFAFA; border-top: 1px solid #E0E0E0;">
                                <!-- Contact Button -->
                                <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 20px;">
                                    <tr>
                                        <td align="center">
                                            <a href="https://wa.me/6281377378859" style="display: inline-block; padding: 12px 24px; background-color: #000000; color: #FFFFFF; text-decoration: none; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">
                                                HUBUNGI CUSTOMER SERVICE
                                            </a>
                                        </td>
                                    </tr>
                                </table>

                                <!-- Divider -->
                                <div style="height: 1px; background-color: #E0E0E0; margin: 20px 0;"></div>

                                <!-- Footer Info -->
                                <table width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td align="center">
                                            <p style="margin: 0 0 8px; font-size: 13px; color: #000000; line-height: 1.6; font-weight: 600; letter-spacing: 0.3px;">
                                                DORVE.ID
                                            </p>
                                            <p style="margin: 0 0 8px; font-size: 12px; color: #666666; line-height: 1.6;">
                                                Pusat Fashion Indonesia
                                            </p>
                                            <p style="margin: 0 0 12px; font-size: 11px; color: #999999; line-height: 1.6;">
                                                © 2025 Dorve House. All Rights Reserved.
                                            </p>
                                            <p style="margin: 0; font-size: 10px; color: #999999; line-height: 1.5; font-style: italic;">
                                                Email otomatis dari sistem. Mohon tidak membalas email ini.
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <!-- Privacy Links -->
                    <table width="600" cellpadding="0" cellspacing="0" style="margin-top: 20px;">
                        <tr>
                            <td align="center">
                                <p style="margin: 0; font-size: 10px; color: #999999;">
                                    <a href="' . SITE_URL . 'pages/privacy-policy.php" style="color: #666666; text-decoration: none; margin: 0 8px;">Privacy Policy</a>
                                    <span style="color: #CCCCCC;">|</span>
                                    <a href="' . SITE_URL . 'pages/terms.php" style="color: #666666; text-decoration: none; margin: 0 8px;">Terms of Service</a>
                                    <span style="color: #CCCCCC;">|</span>
                                    <a href="https://wa.me/6281377378859" style="color: #666666; text-decoration: none; margin: 0 8px;">Contact Us</a>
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
 * Send Verification Email - Premium Design
 */
function sendVerificationEmail($email, $name, $verification_link) {
    $subject = '✨ Verifikasi Akun Anda - Dorve House';

    $content = '
    <!-- Welcome Icon -->
    <div style="text-align: center; margin-bottom: 32px;">
        <div style="display: inline-block; width: 80px; height: 80px; background: linear-gradient(135deg, #DBEAFE 0%, #BFDBFE 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
            <span style="font-size: 40px; line-height: 80px;">✉️</span>
        </div>
    </div>

    <!-- Main Heading -->
    <h1 style="margin: 0 0 16px; font-size: 32px; color: #111827; font-weight: 800; text-align: center; letter-spacing: -0.5px;">
        Selamat Datang!
    </h1>
    
    <p style="margin: 0 0 32px; font-size: 16px; color: #6B7280; text-align: center; line-height: 1.6;">
        Halo <strong style="color: #1F2937;">' . htmlspecialchars($name) . '</strong>, terima kasih telah bergabung dengan Dorve House
    </p>

    <!-- Info Card -->
    <div style="background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%); border-radius: 16px; padding: 32px; margin-bottom: 32px; border: 1px solid #E5E7EB;">
        <p style="margin: 0 0 16px; font-size: 15px; color: #374151; line-height: 1.7; text-align: center;">
            Untuk mengaktifkan akun Anda dan mulai berbelanja koleksi fashion premium kami, silakan verifikasi alamat email Anda dengan klik tombol di bawah ini:
        </p>
    </div>

    <!-- CTA Button -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 40px 0;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="border-radius: 12px; background: linear-gradient(135deg, #111827 0%, #1F2937 100%); box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                            <a href="' . $verification_link . '" style="display: block; padding: 18px 48px; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 16px; letter-spacing: 0.5px; text-transform: uppercase;">
                                ✓ Verifikasi Email Saya
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Alternative Link -->
    <div style="margin: 32px 0; padding: 24px; background-color: #F9FAFB; border-radius: 12px; border-left: 4px solid #3B82F6;">
        <p style="margin: 0 0 12px; font-size: 13px; color: #6B7280; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
            Link Alternatif
        </p>
        <p style="margin: 0; font-size: 13px; color: #6B7280; line-height: 1.6;">
            Jika tombol tidak bekerja, copy dan paste link berikut ke browser Anda:
        </p>
        <p style="margin: 12px 0 0; font-size: 12px; word-break: break-all;">
            <a href="' . $verification_link . '" style="color: #3B82F6; text-decoration: none;">' . $verification_link . '</a>
        </p>
    </div>

    <!-- Important Notice -->
    <div style="margin-top: 40px; padding: 24px; background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%); border-radius: 12px; border-left: 4px solid #F59E0B;">
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="30" valign="top">
                    <span style="font-size: 24px;">⚡</span>
                </td>
                <td>
                    <p style="margin: 0 0 8px; font-size: 14px; color: #92400E; font-weight: 700;">
                        Penting untuk Diperhatikan
                    </p>
                    <p style="margin: 0; font-size: 13px; color: #92400E; line-height: 1.6;">
                        Link verifikasi ini berlaku selama <strong>24 jam</strong>. Jika Anda tidak melakukan pendaftaran di Dorve.id, abaikan email ini dan akun tidak akan diaktifkan.
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Features Preview -->
    <div style="margin-top: 48px; padding-top: 32px; border-top: 1px solid #E5E7EB;">
        <p style="margin: 0 0 24px; font-size: 14px; color: #6B7280; text-align: center; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
            Yang Menanti Anda
        </p>
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="33%" style="padding: 16px; text-align: center;">
                    <div style="font-size: 32px; margin-bottom: 8px;">🎯</div>
                    <p style="margin: 0; font-size: 13px; color: #374151; font-weight: 600;">Koleksi Eksklusif</p>
                </td>
                <td width="33%" style="padding: 16px; text-align: center;">
                    <div style="font-size: 32px; margin-bottom: 8px;">🚚</div>
                    <p style="margin: 0; font-size: 13px; color: #374151; font-weight: 600;">Gratis Ongkir</p>
                </td>
                <td width="33%" style="padding: 16px; text-align: center;">
                    <div style="font-size: 32px; margin-bottom: 8px;">💎</div>
                    <p style="margin: 0; font-size: 13px; color: #374151; font-weight: 600;">Member Rewards</p>
                </td>
            </tr>
        </table>
    </div>
    ';

    $html = getEmailTemplate('Verifikasi Email Anda', $content);
    return sendEmail($email, $subject, $html);
}

/**
 * Send Password Reset Email - Premium Design
 */
function sendPasswordResetEmail($email, $name, $reset_link) {
    $subject = '🔐 Reset Password Akun Anda - Dorve House';

    $content = '
    <!-- Security Icon -->
    <div style="text-align: center; margin-bottom: 32px;">
        <div style="display: inline-block; width: 80px; height: 80px; background: linear-gradient(135deg, #FEE2E2 0%, #FECACA 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
            <span style="font-size: 40px; line-height: 80px;">🔒</span>
        </div>
    </div>

    <!-- Main Heading -->
    <h1 style="margin: 0 0 16px; font-size: 32px; color: #111827; font-weight: 800; text-align: center; letter-spacing: -0.5px;">
        Reset Password
    </h1>
    
    <p style="margin: 0 0 32px; font-size: 16px; color: #6B7280; text-align: center; line-height: 1.6;">
        Halo <strong style="color: #1F2937;">' . htmlspecialchars($name) . '</strong>
    </p>

    <!-- Info Card -->
    <div style="background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%); border-radius: 16px; padding: 32px; margin-bottom: 32px; border: 1px solid #E5E7EB;">
        <p style="margin: 0 0 16px; font-size: 15px; color: #374151; line-height: 1.7; text-align: center;">
            Kami menerima permintaan untuk mengatur ulang password akun Dorve House Anda. Klik tombol di bawah ini untuk membuat password baru:
        </p>
    </div>

    <!-- CTA Button -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 40px 0;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="border-radius: 12px; background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%); box-shadow: 0 10px 25px rgba(220, 38, 38, 0.3);">
                            <a href="' . $reset_link . '" style="display: block; padding: 18px 48px; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 16px; letter-spacing: 0.5px; text-transform: uppercase;">
                                🔑 Reset Password Saya
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Alternative Link -->
    <div style="margin: 32px 0; padding: 24px; background-color: #F9FAFB; border-radius: 12px; border-left: 4px solid #3B82F6;">
        <p style="margin: 0 0 12px; font-size: 13px; color: #6B7280; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
            Link Alternatif
        </p>
        <p style="margin: 0; font-size: 13px; color: #6B7280; line-height: 1.6;">
            Jika tombol tidak bekerja, copy dan paste link berikut ke browser Anda:
        </p>
        <p style="margin: 12px 0 0; font-size: 12px; word-break: break-all;">
            <a href="' . $reset_link . '" style="color: #3B82F6; text-decoration: none;">' . $reset_link . '</a>
        </p>
    </div>

    <!-- Security Warning -->
    <div style="margin-top: 40px; padding: 24px; background: linear-gradient(135deg, #FEE2E2 0%, #FECACA 100%); border-radius: 12px; border-left: 4px solid #EF4444;">
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="30" valign="top">
                    <span style="font-size: 24px;">⚠️</span>
                </td>
                <td>
                    <p style="margin: 0 0 8px; font-size: 14px; color: #991B1B; font-weight: 700;">
                        Informasi Keamanan Penting
                    </p>
                    <p style="margin: 0; font-size: 13px; color: #991B1B; line-height: 1.6;">
                        Link reset password ini berlaku selama <strong>1 jam</strong>. Jika Anda tidak meminta reset password, <strong>segera hubungi customer service kami</strong> atau abaikan email ini. Password Anda tetap aman.
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <!-- Security Tips -->
    <div style="margin-top: 48px; padding-top: 32px; border-top: 1px solid #E5E7EB;">
        <p style="margin: 0 0 20px; font-size: 14px; color: #6B7280; text-align: center; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
            Tips Keamanan Password
        </p>
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td style="padding: 12px 0; border-bottom: 1px solid #F3F4F6;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">✓</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #6B7280; line-height: 1.5;">
                                    Gunakan kombinasi huruf besar, kecil, angka dan simbol
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="padding: 12px 0; border-bottom: 1px solid #F3F4F6;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">✓</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #6B7280; line-height: 1.5;">
                                    Minimal 8 karakter panjangnya
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="padding: 12px 0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">✓</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #6B7280; line-height: 1.5;">
                                    Jangan gunakan password yang sama untuk situs lain
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
    ';

    $html = getEmailTemplate('Reset Password Akun Anda', $content);
    return sendEmail($email, $subject, $html);
}

/**
 * Send Order Confirmation Email - Premium Design
 */
function sendOrderConfirmationEmail($email, $name, $order_number, $order_total, $order_items) {
    $subject = '🎉 Pesanan Dikonfirmasi #' . $order_number . ' - Dorve House';

    $items_html = '';
    foreach ($order_items as $item) {
        $items_html .= '
        <tr>
            <td style="padding: 16px 12px; border-bottom: 1px solid #F3F4F6;">
                <p style="margin: 0; font-size: 14px; color: #1F2937; font-weight: 600;">' . htmlspecialchars($item['name']) . '</p>
            </td>
            <td style="padding: 16px 12px; border-bottom: 1px solid #F3F4F6; text-align: center;">
                <span style="display: inline-block; padding: 4px 12px; background-color: #F3F4F6; border-radius: 6px; font-size: 13px; color: #374151; font-weight: 600;">×' . $item['quantity'] . '</span>
            </td>
            <td style="padding: 16px 12px; border-bottom: 1px solid #F3F4F6; text-align: right;">
                <p style="margin: 0; font-size: 14px; color: #1F2937; font-weight: 700;">Rp ' . number_format($item['price'], 0, ',', '.') . '</p>
            </td>
        </tr>
        ';
    }

    $content = '
    <!-- Success Icon -->
    <div style="text-align: center; margin-bottom: 32px;">
        <div style="display: inline-block; width: 80px; height: 80px; background: linear-gradient(135deg, #D1FAE5 0%, #A7F3D0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
            <span style="font-size: 40px; line-height: 80px;">✓</span>
        </div>
    </div>

    <!-- Main Heading -->
    <h1 style="margin: 0 0 16px; font-size: 32px; color: #111827; font-weight: 800; text-align: center; letter-spacing: -0.5px;">
        Terima Kasih!
    </h1>
    
    <p style="margin: 0 0 32px; font-size: 16px; color: #6B7280; text-align: center; line-height: 1.6;">
        Pesanan Anda telah kami terima, <strong style="color: #1F2937;">' . htmlspecialchars($name) . '</strong>
    </p>

    <!-- Order Number Card -->
    <div style="background: linear-gradient(135deg, #DBEAFE 0%, #BFDBFE 100%); border-radius: 16px; padding: 32px; margin-bottom: 40px; text-align: center; border: 2px solid #3B82F6;">
        <p style="margin: 0 0 8px; font-size: 13px; color: #1E40AF; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
            Order Number
        </p>
        <p style="margin: 0; font-size: 36px; color: #1E3A8A; font-weight: 800; letter-spacing: 1px;">
            #' . $order_number . '
        </p>
    </div>

    <!-- Order Items -->
    <div style="margin-bottom: 32px;">
        <p style="margin: 0 0 16px; font-size: 16px; color: #1F2937; font-weight: 700;">Detail Pesanan</p>
        <table width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #E5E7EB; border-radius: 12px; overflow: hidden;">
            <thead>
                <tr style="background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%);">
                    <th style="padding: 16px 12px; text-align: left; font-size: 13px; color: #6B7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Item</th>
                    <th style="padding: 16px 12px; text-align: center; font-size: 13px; color: #6B7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Qty</th>
                    <th style="padding: 16px 12px; text-align: right; font-size: 13px; color: #6B7280; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Harga</th>
                </tr>
            </thead>
            <tbody style="background-color: #FFFFFF;">
                ' . $items_html . '
            </tbody>
            <tfoot>
                <tr style="background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%);">
                    <td colspan="2" style="padding: 20px 12px; font-weight: 700; color: #1F2937; font-size: 15px; text-transform: uppercase; letter-spacing: 0.5px;">Total Pembayaran</td>
                    <td style="padding: 20px 12px; text-align: right; font-weight: 800; color: #111827; font-size: 20px;">Rp ' . number_format($order_total, 0, ',', '.') . '</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- CTA Button -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 40px 0;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="border-radius: 12px; background: linear-gradient(135deg, #111827 0%, #1F2937 100%); box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
                            <a href="' . SITE_URL . 'member/orders.php" style="display: block; padding: 18px 48px; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 16px; letter-spacing: 0.5px; text-transform: uppercase;">
                                📦 Lacak Pesanan Saya
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Next Steps -->
    <div style="margin-top: 48px; padding: 24px; background: linear-gradient(135deg, #F0FDF4 0%, #DCFCE7 100%); border-radius: 12px; border-left: 4px solid #10B981;">
        <p style="margin: 0 0 16px; font-size: 15px; color: #065F46; font-weight: 700;">
            📬 Langkah Selanjutnya
        </p>
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td style="padding: 8px 0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">1️⃣</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #065F46; line-height: 1.5;">
                                    Tim kami akan memproses pesanan Anda dalam 1-2 hari kerja
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="padding: 8px 0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">2️⃣</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #065F46; line-height: 1.5;">
                                    Anda akan menerima email notifikasi + nomor resi saat pesanan dikirim
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="padding: 8px 0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">3️⃣</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #065F46; line-height: 1.5;">
                                    Lacak status pengiriman realtime di dashboard member Anda
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- Thank You Note -->
    <div style="margin-top: 48px; padding-top: 32px; border-top: 1px solid #E5E7EB; text-align: center;">
        <p style="margin: 0 0 8px; font-size: 15px; color: #374151; font-weight: 600;">
            Terima kasih telah mempercayai Dorve House
        </p>
        <p style="margin: 0; font-size: 13px; color: #9CA3AF;">
            Kami senang bisa melayani Anda! 🙏
        </p>
    </div>
    ';

    $html = getEmailTemplate('Konfirmasi Pesanan', $content);
    return sendEmail($email, $subject, $html);
}

/**
 * Send Shipping Update Email - Premium Design
 */
function sendShippingUpdateEmail($email, $name, $order_number, $tracking_number, $courier) {
    $subject = '🚚 Pesanan Dalam Pengiriman #' . $order_number . ' - Dorve House';

    $content = '
    <!-- Shipping Icon -->
    <div style="text-align: center; margin-bottom: 32px;">
        <div style="display: inline-block; width: 80px; height: 80px; background: linear-gradient(135deg, #FEF3C7 0%, #FDE68A 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
            <span style="font-size: 40px; line-height: 80px;">📦</span>
        </div>
    </div>

    <!-- Main Heading -->
    <h1 style="margin: 0 0 16px; font-size: 32px; color: #111827; font-weight: 800; text-align: center; letter-spacing: -0.5px;">
        Dalam Perjalanan!
    </h1>
    
    <p style="margin: 0 0 32px; font-size: 16px; color: #6B7280; text-align: center; line-height: 1.6;">
        Pesanan Anda sedang menuju ke alamat <strong style="color: #1F2937;">' . htmlspecialchars($name) . '</strong>
    </p>

    <!-- Tracking Info Card -->
    <div style="background: linear-gradient(135deg, #DBEAFE 0%, #BFDBFE 100%); border-radius: 16px; padding: 32px; margin-bottom: 32px; border: 2px solid #3B82F6;">
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td style="padding-bottom: 24px; border-bottom: 2px dashed rgba(59, 130, 246, 0.3);">
                    <p style="margin: 0 0 8px; font-size: 13px; color: #1E40AF; font-weight: 600; text-transform: uppercase; letter-spacing: 1px;">
                        Order Number
                    </p>
                    <p style="margin: 0; font-size: 24px; color: #1E3A8A; font-weight: 800; letter-spacing: 1px;">
                        #' . $order_number . '
                    </p>
                </td>
            </tr>
            <tr>
                <td style="padding-top: 24px;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="50%" style="padding-right: 12px;">
                                <p style="margin: 0 0 8px; font-size: 12px; color: #1E40AF; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
                                    Kurir
                                </p>
                                <p style="margin: 0; font-size: 18px; color: #1E3A8A; font-weight: 700;">
                                    ' . htmlspecialchars($courier) . '
                                </p>
                            </td>
                            <td width="50%" style="padding-left: 12px; border-left: 2px solid rgba(59, 130, 246, 0.3);">
                                <p style="margin: 0 0 8px; font-size: 12px; color: #1E40AF; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">
                                    Nomor Resi
                                </p>
                                <p style="margin: 0; font-size: 16px; color: #1E3A8A; font-weight: 700; letter-spacing: 1px; word-break: break-all;">
                                    ' . htmlspecialchars($tracking_number) . '
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- CTA Button -->
    <table width="100%" cellpadding="0" cellspacing="0" style="margin: 40px 0;">
        <tr>
            <td align="center">
                <table cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="border-radius: 12px; background: linear-gradient(135deg, #10B981 0%, #059669 100%); box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);">
                            <a href="' . SITE_URL . 'member/orders.php" style="display: block; padding: 18px 48px; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 16px; letter-spacing: 0.5px; text-transform: uppercase;">
                                🔍 Lacak Paket Saya
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Delivery Info -->
    <div style="margin-top: 40px; padding: 24px; background: linear-gradient(135deg, #F0FDF4 0%, #DCFCE7 100%); border-radius: 12px; border-left: 4px solid #10B981;">
        <p style="margin: 0 0 16px; font-size: 15px; color: #065F46; font-weight: 700;">
            📋 Informasi Pengiriman
        </p>
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td style="padding: 8px 0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">✓</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #065F46; line-height: 1.5;">
                                    Paket sedang dalam perjalanan ke alamat Anda
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="padding: 8px 0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">✓</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #065F46; line-height: 1.5;">
                                    Estimasi pengiriman 2-4 hari kerja (tergantung lokasi)
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td style="padding: 8px 0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td width="30">
                                <span style="font-size: 16px;">✓</span>
                            </td>
                            <td>
                                <p style="margin: 0; font-size: 13px; color: #065F46; line-height: 1.5;">
                                    Pastikan ada yang menerima paket di alamat tujuan
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <!-- Help Section -->
    <div style="margin-top: 48px; padding-top: 32px; border-top: 1px solid #E5E7EB; text-align: center;">
        <p style="margin: 0 0 12px; font-size: 15px; color: #374151; font-weight: 600;">
            Ada pertanyaan tentang pengiriman?
        </p>
        <p style="margin: 0; font-size: 13px; color: #9CA3AF; line-height: 1.6;">
            Tim customer service kami siap membantu Anda 24/7<br>
            <a href="https://wa.me/6281377378859" style="color: #10B981; text-decoration: none; font-weight: 600;">📱 Chat WhatsApp</a>
        </p>
    </div>
    ';

    $html = getEmailTemplate('Update Pengiriman', $content);
    return sendEmail($email, $subject, $html);
}