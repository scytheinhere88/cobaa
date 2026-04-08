<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../includes/auth-check.php';

$page_title = 'Send Newsletter - Dorve.id';

// Get total active subscribers
try {
    $subscriberCount = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn();
} catch (PDOException $e) {
    $subscriberCount = 0;
    $error = "Newsletter table not found. <a href='/setup-newsletter-campaigns.php'>Setup now</a>";
}

include __DIR__ . '/../includes/admin-header.php';
?>

<style>
.compose-container {
    max-width: 1200px;
    margin: 0 auto;
}

.compose-header {
    background: white;
    padding: 24px;
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.compose-header h1 {
    margin: 0 0 8px 0;
    font-size: 28px;
    color: #1F2937;
}

.compose-header p {
    margin: 0;
    color: #6B7280;
}

.compose-grid {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 24px;
}

.compose-main {
    background: white;
    padding: 32px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.compose-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-group {
    margin-bottom: 24px;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
    color: #374151;
    font-size: 14px;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #E5E7EB;
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    transition: all 0.3s;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-group textarea {
    min-height: 120px;
    resize: vertical;
}

#emailContent {
    min-height: 400px;
    font-family: 'Courier New', monospace;
}

.sidebar-card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.sidebar-card h3 {
    margin: 0 0 16px 0;
    font-size: 16px;
    color: #1F2937;
}

.stat-box {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    margin-bottom: 16px;
}

.stat-box .number {
    font-size: 36px;
    font-weight: 700;
    margin-bottom: 4px;
}

.stat-box .label {
    font-size: 13px;
    opacity: 0.9;
}

.btn-group {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.btn {
    padding: 14px 24px;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    text-align: center;
    text-decoration: none;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
}

.btn-secondary {
    background: #F3F4F6;
    color: #374151;
    border: 2px solid #E5E7EB;
}

.btn-secondary:hover {
    background: #E5E7EB;
}

.btn-success {
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    color: white;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
}

.info-box {
    background: #EFF6FF;
    border: 2px solid #3B82F6;
    border-radius: 8px;
    padding: 16px;
    margin-bottom: 16px;
}

.info-box strong {
    color: #1E40AF;
    display: block;
    margin-bottom: 8px;
}

.info-box ul {
    margin: 8px 0 0 20px;
    color: #1E40AF;
    font-size: 13px;
    line-height: 1.6;
}

.template-tips {
    background: #FEF3C7;
    border: 2px solid #F59E0B;
    border-radius: 8px;
    padding: 16px;
    font-size: 13px;
    color: #92400E;
    line-height: 1.6;
}

.template-tips strong {
    display: block;
    margin-bottom: 8px;
    font-size: 14px;
}

.toolbar {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}

.toolbar button {
    padding: 8px 12px;
    background: #F3F4F6;
    border: 1px solid #D1D5DB;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    transition: all 0.2s;
}

.toolbar button:hover {
    background: #E5E7EB;
}

@media (max-width: 1024px) {
    .compose-grid {
        grid-template-columns: 1fr;
    }

    .compose-sidebar {
        order: -1;
    }
}

@media (max-width: 768px) {
    .compose-main {
        padding: 20px;
    }

    .compose-header {
        padding: 20px;
    }

    .stat-box .number {
        font-size: 28px;
    }
}

/* Loading overlay */
.loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    z-index: 9999;
    align-items: center;
    justify-content: center;
}

.loading-overlay.active {
    display: flex;
}

.loading-content {
    background: white;
    padding: 40px;
    border-radius: 16px;
    text-align: center;
    max-width: 400px;
}

.spinner {
    border: 4px solid #f3f3f3;
    border-top: 4px solid #000000;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<div class="compose-container">
    <div class="compose-header">
        <h1>📧 Send Newsletter Campaign</h1>
        <p>Compose and send email newsletter to all your active subscribers</p>
    </div>

    <?php if (isset($error)): ?>
        <div style="background: #FEE2E2; border: 2px solid #EF4444; color: #991B1B; padding: 16px; border-radius: 8px; margin-bottom: 24px;">
            ⚠️ <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="compose-grid">
        <!-- Main Compose Area -->
        <div class="compose-main">
            <form id="newsletterForm" method="POST">
                <div class="form-group">
                    <label for="emailSubject">📬 Email Subject *</label>
                    <input
                        type="text"
                        id="emailSubject"
                        name="subject"
                        placeholder="e.g., New Arrivals - Up to 50% Off This Week!"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="preheader">👁️ Preheader Text (Optional)</label>
                    <input
                        type="text"
                        id="preheader"
                        name="preheader"
                        placeholder="Preview text that appears in inbox (recommended 40-100 characters)"
                        maxlength="150"
                    >
                    <small style="color: #6B7280; font-size: 12px; display: block; margin-top: 4px;">
                        This appears next to the subject line in most email clients
                    </small>
                </div>

                <div class="form-group">
                    <label>✍️ Email Content *</label>
                    <div class="toolbar">
                        <button type="button" onclick="insertTemplate('welcome')">📧 Welcome Template</button>
                        <button type="button" onclick="insertTemplate('promo')">🎉 Promo Template</button>
                        <button type="button" onclick="insertTemplate('newproduct')">🆕 New Product</button>
                    </div>
                    <textarea
                        id="emailContent"
                        name="content"
                        placeholder="Write your email content here... You can use HTML for styling."
                        required
                    ></textarea>
                </div>

                <div class="template-tips">
                    <strong>💡 Email Writing Tips:</strong>
                    • Keep subject line under 50 characters for mobile<br>
                    • Use HTML for formatting (bold, images, links)<br>
                    • Include clear call-to-action buttons<br>
                    • Add unsubscribe link (automatically added)<br>
                    • Test on different devices before sending
                </div>
            </form>
        </div>

        <!-- Sidebar -->
        <div class="compose-sidebar">
            <div class="sidebar-card">
                <div class="stat-box">
                    <div class="number"><?= number_format($subscriberCount) ?></div>
                    <div class="label">Active Subscribers</div>
                </div>

                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="previewEmail()">
                        👁️ Preview Email
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="sendTestEmail()">
                        🧪 Send Test Email
                    </button>
                    <button type="button" class="btn btn-success" onclick="sendNewsletter()">
                        🚀 Send to All Subscribers
                    </button>
                    <a href="/admin/newsletter/index.php" class="btn btn-secondary">
                        ← Back to Dashboard
                    </a>
                </div>
            </div>

            <div class="sidebar-card">
                <h3>📊 Campaign Info</h3>
                <div class="info-box">
                    <strong>📤 Sending Method:</strong>
                    <ul>
                        <li>Batch processing (50 emails per batch)</li>
                        <li>5-second delay between batches</li>
                        <li>Prevents spam filtering</li>
                        <li>Real-time progress tracking</li>
                    </ul>
                </div>
            </div>

            <div class="sidebar-card">
                <h3>📧 Available Variables</h3>
                <div style="font-size: 13px; color: #6B7280; line-height: 1.8;">
                    <code style="background: #F3F4F6; padding: 2px 6px; border-radius: 4px; color: #1F2937;">{{email}}</code> - Subscriber email<br>
                    <code style="background: #F3F4F6; padding: 2px 6px; border-radius: 4px; color: #1F2937;">{{unsubscribe_url}}</code> - Unsubscribe link<br>
                    <code style="background: #F3F4F6; padding: 2px 6px; border-radius: 4px; color: #1F2937;">{{site_name}}</code> - Dorve<br>
                    <code style="background: #F3F4F6; padding: 2px 6px; border-radius: 4px; color: #1F2937;">{{site_url}}</code> - Website URL
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-content">
        <div class="spinner"></div>
        <h3 style="margin: 0 0 8px 0;">Sending Newsletter...</h3>
        <p style="color: #6B7280; margin: 0;" id="loadingText">Please wait...</p>
        <div style="margin-top: 20px;">
            <div style="background: #E5E7EB; height: 8px; border-radius: 4px; overflow: hidden;">
                <div id="progressBar" style="background: linear-gradient(90deg, #000000, #1F2937); height: 100%; width: 0%; transition: width 0.3s;"></div>
            </div>
            <p style="margin-top: 8px; font-size: 14px; color: #6B7280;">
                <span id="sentCount">0</span> / <span id="totalCount">0</span> sent
            </p>
        </div>
    </div>
</div>

<script>
// Premium Professional B&W Email Templates - SEO Optimized
const templates = {
    welcome: `<div style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; max-width: 600px; margin: 0 auto;">
    <!-- Elegant Header with Border -->
    <div style="background: #FFFFFF; padding: 50px 40px 40px; text-align: center; border-bottom: 3px solid #000000;">
        <h1 style="margin: 0 0 12px; font-size: 32px; font-weight: 700; color: #000000; letter-spacing: -0.5px; text-transform: uppercase;">WELCOME TO DORVE</h1>
        <div style="width: 60px; height: 2px; background: #000000; margin: 0 auto;"></div>
    </div>

    <!-- Premium Content -->
    <div style="background: #FFFFFF; padding: 50px 40px;">
        <p style="margin: 0 0 24px; font-size: 16px; line-height: 1.8; color: #1F1F1F;">Terima kasih telah bergabung dengan komunitas fashion premium Indonesia. Anda kini memiliki akses eksklusif ke:</p>

        <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
            <tr>
                <td style="padding: 16px 0; border-bottom: 1px solid #E5E5E5;">
                    <strong style="font-size: 14px; color: #000000; letter-spacing: 0.5px;">✓ KOLEKSI TERBARU</strong>
                    <p style="margin: 4px 0 0; font-size: 13px; color: #666666; line-height: 1.6;">Akses pertama ke peluncuran produk eksklusif kami</p>
                </td>
            </tr>
            <tr>
                <td style="padding: 16px 0; border-bottom: 1px solid #E5E5E5;">
                    <strong style="font-size: 14px; color: #000000; letter-spacing: 0.5px;">✓ PROMO SPESIAL</strong>
                    <p style="margin: 4px 0 0; font-size: 13px; color: #666666; line-height: 1.6;">Diskon eksklusif hingga 50% untuk subscriber</p>
                </td>
            </tr>
            <tr>
                <td style="padding: 16px 0;">
                    <strong style="font-size: 14px; color: #000000; letter-spacing: 0.5px;">✓ FASHION INSIGHTS</strong>
                    <p style="margin: 4px 0 0; font-size: 13px; color: #666666; line-height: 1.6;">Tips styling dan trend terkini dari para expert</p>
                </td>
            </tr>
        </table>

        <!-- CTA Button -->
        <div style="text-align: center; margin: 40px 0 0;">
            <a href="{{site_url}}" style="display: inline-block; padding: 16px 48px; background: #000000; color: #FFFFFF; text-decoration: none; font-weight: 600; font-size: 12px; letter-spacing: 2px; text-transform: uppercase; border: 2px solid #000000; transition: all 0.3s;">MULAI BELANJA</a>
        </div>
    </div>
</div>`,

    promo: `<div style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; max-width: 600px; margin: 0 auto;">
    <!-- Bold Promo Header -->
    <div style="background: #000000; color: #FFFFFF; padding: 50px 40px; text-align: center;">
        <p style="margin: 0 0 8px; font-size: 12px; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; opacity: 0.8;">LIMITED TIME OFFER</p>
        <h1 style="margin: 0 0 16px; font-size: 42px; font-weight: 800; letter-spacing: -1px;">FLASH SALE</h1>
        <p style="margin: 0; font-size: 20px; font-weight: 300; letter-spacing: 1px;">Diskon Hingga <strong style="font-weight: 700;">50%</strong></p>
    </div>

    <!-- Content -->
    <div style="background: #FFFFFF; padding: 50px 40px;">
        <p style="margin: 0 0 24px; font-size: 16px; line-height: 1.8; color: #1F1F1F;">Penawaran spesial untuk Anda! Koleksi pilihan kami kini tersedia dengan harga terbaik. Kesempatan terbatas—stok sangat terbatas.</p>

        <!-- Urgency Box -->
        <div style="background: #F9F9F9; border-left: 4px solid #000000; padding: 24px; margin: 30px 0;">
            <p style="margin: 0 0 8px; font-size: 11px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #000000;">BERAKHIR DALAM</p>
            <p style="margin: 0; font-size: 28px; font-weight: 800; color: #000000; letter-spacing: -0.5px;">48 JAM</p>
        </div>

        <p style="margin: 30px 0; font-size: 14px; line-height: 1.8; color: #666666; text-align: center;">
            <strong style="color: #000000;">Free Shipping</strong> untuk pembelian di atas Rp 500.000<br>
            <strong style="color: #000000;">Gratis Returns</strong> dalam 14 hari
        </p>

        <!-- CTA -->
        <div style="text-align: center; margin: 40px 0 0;">
            <a href="{{site_url}}/pages/all-products.php" style="display: inline-block; padding: 18px 56px; background: #000000; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 13px; letter-spacing: 2px; text-transform: uppercase;">BELANJA SEKARANG</a>
        </div>
    </div>
</div>`,

    newproduct: `<div style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; max-width: 600px; margin: 0 auto;">
    <!-- Minimalist Header -->
    <div style="background: #FAFAFA; padding: 50px 40px; text-align: center; border-bottom: 1px solid #E5E5E5;">
        <p style="margin: 0 0 12px; font-size: 11px; font-weight: 600; letter-spacing: 3px; text-transform: uppercase; color: #666666;">NEW ARRIVALS</p>
        <h1 style="margin: 0; font-size: 36px; font-weight: 700; color: #000000; letter-spacing: -0.5px;">KOLEKSI TERBARU</h1>
        <div style="width: 60px; height: 2px; background: #000000; margin: 20px auto 0;"></div>
    </div>

    <!-- Content -->
    <div style="background: #FFFFFF; padding: 50px 40px;">
        <p style="margin: 0 0 28px; font-size: 16px; line-height: 1.8; color: #1F1F1F; text-align: center;">Temukan gaya baru Anda dengan koleksi eksklusif yang baru saja diluncurkan. Desain premium, kualitas terjamin, dan style yang timeless.</p>

        <!-- Feature Grid -->
        <table width="100%" cellpadding="0" cellspacing="0" style="margin: 35px 0;">
            <tr>
                <td width="33%" style="padding: 20px 10px; text-align: center; border-right: 1px solid #E5E5E5;">
                    <p style="margin: 0 0 8px; font-size: 24px;">✓</p>
                    <p style="margin: 0; font-size: 11px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; color: #000000;">Premium Quality</p>
                </td>
                <td width="34%" style="padding: 20px 10px; text-align: center; border-right: 1px solid #E5E5E5;">
                    <p style="margin: 0 0 8px; font-size: 24px;">✓</p>
                    <p style="margin: 0; font-size: 11px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; color: #000000;">Limited Stock</p>
                </td>
                <td width="33%" style="padding: 20px 10px; text-align: center;">
                    <p style="margin: 0 0 8px; font-size: 24px;">✓</p>
                    <p style="margin: 0; font-size: 11px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase; color: #000000;">Free Shipping</p>
                </td>
            </tr>
        </table>

        <p style="margin: 35px 0 0; font-size: 13px; line-height: 1.8; color: #999999; text-align: center; font-style: italic;">Stock terbatas. First come, first served.</p>

        <!-- CTA -->
        <div style="text-align: center; margin: 40px 0 0;">
            <a href="{{site_url}}/pages/new-collection.php" style="display: inline-block; padding: 16px 48px; background: #FFFFFF; color: #000000; text-decoration: none; font-weight: 600; font-size: 12px; letter-spacing: 2px; text-transform: uppercase; border: 2px solid #000000;">LIHAT KOLEKSI</a>
        </div>
    </div>
</div>`
};

function insertTemplate(type) {
    document.getElementById('emailContent').value = templates[type];
}

function previewEmail() {
    const subject = document.getElementById('emailSubject').value;
    const content = document.getElementById('emailContent').value;

    if (!subject || !content) {
        alert('❌ Please fill in subject and content first!');
        return;
    }

    const previewWindow = window.open('', 'Preview', 'width=800,height=600');
    previewWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Preview: ${subject}</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
                .preview-header { background: white; padding: 20px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
                .preview-body { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
            </style>
        </head>
        <body>
            <div class="preview-header">
                <strong>Subject:</strong> ${subject}<br>
                <strong>From:</strong> Dorve &lt;${SITE_EMAIL}&gt;<br>
                <strong>To:</strong> Newsletter Subscribers
            </div>
            <div class="preview-body">
                ${content}
                <hr style="margin: 30px 0; border: none; border-top: 1px solid #e5e7eb;">
                <p style="font-size: 12px; color: #6b7280; text-align: center;">
                    You received this email because you subscribed to Dorve newsletter.<br>
                    <a href="#">Unsubscribe</a>
                </p>
            </div>
        </body>
        </html>
    `);
}

function sendTestEmail() {
    const subject = document.getElementById('emailSubject').value;
    const content = document.getElementById('emailContent').value;

    if (!subject || !content) {
        alert('❌ Please fill in subject and content first!');
        return;
    }

    const testEmail = prompt('Enter email address for test:');
    if (!testEmail) return;

    showLoading('Sending test email...');

    fetch('/admin/newsletter/send-test.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ subject, content, email: testEmail })
    })
    .then(res => res.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            alert('✅ Test email sent successfully!');
        } else {
            alert('❌ Failed to send test email: ' + data.message);
        }
    })
    .catch(err => {
        hideLoading();
        alert('❌ Error: ' + err.message);
    });
}

function sendNewsletter() {
    const subject = document.getElementById('emailSubject').value;
    const content = document.getElementById('emailContent').value;
    const preheader = document.getElementById('preheader').value;

    if (!subject || !content) {
        alert('❌ Please fill in subject and content first!');
        return;
    }

    if (!confirm(`🚀 Send newsletter to <?= $subscriberCount ?> subscribers?\n\nThis action cannot be undone!`)) {
        return;
    }

    showCampaignLoading('Preparing campaign...');

    // Create campaign
    fetch('/admin/newsletter/create-campaign.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ subject, content, preheader })
    })
    .then(res => {
        console.log('Response status:', res.status);
        if (!res.ok) {
            throw new Error(`HTTP error! status: ${res.status}`);
        }
        return res.json();
    })
    .then(data => {
        console.log('Campaign response:', data);
        if (data.success) {
            startSending(data.campaign_id);
        } else {
            hideCampaignLoading();
            alert('❌ Failed to create campaign: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(err => {
        hideCampaignLoading();
        console.error('Campaign error:', err);
        alert('❌ Error: ' + err.message + '\n\nCheck browser console for details.');
    });
}

function startSending(campaignId) {
    document.getElementById('loadingText').textContent = 'Sending emails in batches...';
    document.getElementById('totalCount').textContent = '<?= $subscriberCount ?>';

    const checkProgress = setInterval(() => {
        fetch(`/admin/newsletter/get-progress.php?campaign_id=${campaignId}`)
            .then(res => res.json())
            .then(data => {
                const progress = (data.sent / data.total * 100).toFixed(0);
                document.getElementById('progressBar').style.width = progress + '%';
                document.getElementById('sentCount').textContent = data.sent;

                if (data.status === 'completed' || data.status === 'failed') {
                    clearInterval(checkProgress);
                    hideCampaignLoading();

                    if (data.status === 'completed') {
                        alert(`✅ Campaign sent successfully!\n\n✉️ Sent: ${data.sent}\n❌ Failed: ${data.failed}`);
                        window.location.href = '/admin/newsletter/history.php';
                    } else {
                        alert('❌ Campaign failed! Check error logs.');
                    }
                }
            });
    }, 2000);
}

function showCampaignLoading(text) {
    document.getElementById('loadingText').textContent = text;
    document.getElementById('loadingOverlay').classList.add('active');
}

function hideCampaignLoading() {
    document.getElementById('loadingOverlay').classList.remove('active');
}

// Save draft to localStorage
setInterval(() => {
    const subject = document.getElementById('emailSubject').value;
    const content = document.getElementById('emailContent').value;
    if (subject || content) {
        localStorage.setItem('newsletter_draft', JSON.stringify({ subject, content, saved: new Date().toISOString() }));
    }
}, 30000); // Auto-save every 30 seconds

// Load draft on page load
window.addEventListener('DOMContentLoaded', () => {
    const draft = localStorage.getItem('newsletter_draft');
    if (draft) {
        const data = JSON.parse(draft);
        if (confirm('📝 Found unsaved draft. Load it?')) {
            document.getElementById('emailSubject').value = data.subject;
            document.getElementById('emailContent').value = data.content;
        }
    }
});
</script>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
