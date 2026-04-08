<?php
require_once __DIR__ . '/../includes/auth-check.php';

// Get sitemap stats
$sitemap_file = __DIR__ . '/../../sitemap.xml';
$sitemap_exists = file_exists($sitemap_file);
$sitemap_last_modified = $sitemap_exists ? date('Y-m-d H:i:s', filemtime($sitemap_file)) : 'Never';
$sitemap_size = $sitemap_exists ? round(filesize($sitemap_file) / 1024, 2) : 0;

// Count URLs in sitemap
$url_count = 0;
if ($sitemap_exists) {
    $xml_content = file_get_contents($sitemap_file);
    preg_match_all('/<url>/', $xml_content, $matches);
    $url_count = count($matches[0]);
}

// Get database stats
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
$active_products = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM categories WHERE is_active = 1");
$active_categories = $stmt->fetch()['total'];

// Calculate expected URLs
$static_pages = 10; // homepage + main pages + auth
$expected_urls = $static_pages + $active_products + $active_categories;

include __DIR__ . '/../includes/admin-header.php';
?>

<div class="ac-inner">
    <div class="content-header">
        <div>
            <h1>🚀 SEO Tools & Management</h1>
            <p>Professional tools untuk optimize website SEO & performance</p>
        </div>
    </div>

    <div class="seo-tools-grid">
        <!-- Sitemap Management Card -->
        <div class="seo-card">
            <div class="seo-card-header">
                <div>
                    <h2>📄 XML Sitemap Generator</h2>
                    <p>Generate & update sitemap.xml untuk Google indexing</p>
                </div>
                <div class="status-badge status-<?= $sitemap_exists ? 'active' : 'inactive' ?>">
                    <?= $sitemap_exists ? '✅ Active' : '❌ Not Generated' ?>
                </div>
            </div>

            <div class="seo-stats">
                <div class="stat-item">
                    <div class="stat-label">📊 Total URLs</div>
                    <div class="stat-value"><?= number_format($url_count) ?></div>
                    <div class="stat-sub">Expected: <?= number_format($expected_urls) ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">🛍️ Products</div>
                    <div class="stat-value"><?= number_format($active_products) ?></div>
                    <div class="stat-sub">Active products</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">📁 Categories</div>
                    <div class="stat-value"><?= number_format($active_categories) ?></div>
                    <div class="stat-sub">Active categories</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">📅 Last Updated</div>
                    <div class="stat-value small"><?= $sitemap_last_modified ?></div>
                    <div class="stat-sub">Size: <?= $sitemap_size ?> KB</div>
                </div>
            </div>

            <div class="seo-actions">
                <button type="button" class="btn-primary" id="generateSitemapBtn">
                    <span class="btn-icon">🔄</span>
                    <span class="btn-text">Generate Sitemap</span>
                </button>

                <?php if ($sitemap_exists): ?>
                <a href="/sitemap.xml" target="_blank" class="btn-secondary">
                    <span class="btn-icon">👁️</span>
                    <span class="btn-text">View Sitemap</span>
                </a>
                <?php endif; ?>

                <button type="button" class="btn-secondary" id="pingGoogleBtn">
                    <span class="btn-icon">📡</span>
                    <span class="btn-text">Ping Google</span>
                </button>
            </div>

            <div id="sitemapStatus" class="action-status"></div>

            <div class="info-box">
                <strong>ℹ️ Kapan harus update sitemap?</strong>
                <ul>
                    <li>✅ Setelah menambah produk baru</li>
                    <li>✅ Setelah edit/update produk existing</li>
                    <li>✅ Setelah menambah/edit kategori</li>
                    <li>✅ Minimal 1x seminggu untuk maintenance</li>
                </ul>
            </div>
        </div>

        <!-- Cache Management Card -->
        <div class="seo-card">
            <div class="seo-card-header">
                <div>
                    <h2>🗑️ Server Cache Management</h2>
                    <p>Clear server cache untuk update instant</p>
                </div>
            </div>

            <div class="cache-info">
                <div class="info-block">
                    <h3>💾 Cache Types</h3>
                    <ul>
                        <li><strong>OPcache:</strong> PHP compiled code cache</li>
                        <li><strong>Page Cache:</strong> Static HTML cache</li>
                        <li><strong>Object Cache:</strong> Database query cache</li>
                        <li><strong>Browser Cache:</strong> User browser cache headers</li>
                    </ul>
                </div>

                <div class="info-block warning">
                    <h3>⚠️ Kapan harus purge cache?</h3>
                    <ul>
                        <li>🔴 Setelah update code/theme</li>
                        <li>🔴 Website tidak update meskipun sudah edit</li>
                        <li>🔴 Setelah edit .htaccess atau config</li>
                        <li>🔴 Error 500 atau white screen</li>
                        <li>🟡 Setelah major content updates</li>
                    </ul>
                </div>
            </div>

            <div class="seo-actions">
                <button type="button" class="btn-danger" id="purgeCacheBtn">
                    <span class="btn-icon">🗑️</span>
                    <span class="btn-text">Purge All Cache</span>
                </button>

                <button type="button" class="btn-warning" id="purgeOpcacheBtn">
                    <span class="btn-icon">⚡</span>
                    <span class="btn-text">Clear OPcache Only</span>
                </button>
            </div>

            <div id="cacheStatus" class="action-status"></div>

            <div class="info-box warning">
                <strong>⚠️ Warning:</strong> Purging cache akan membuat website sedikit lambat selama 1-2 menit pertama karena cache di-rebuild. Ini normal!
            </div>
        </div>

        <!-- SEO Health Check Card -->
        <div class="seo-card">
            <div class="seo-card-header">
                <div>
                    <h2>🏥 SEO Health Check</h2>
                    <p>Quick check SEO status website</p>
                </div>
            </div>

            <div class="health-checks">
                <div class="health-item">
                    <span class="health-icon"><?= $sitemap_exists ? '✅' : '❌' ?></span>
                    <span class="health-label">Sitemap.xml exists</span>
                </div>
                <div class="health-item">
                    <span class="health-icon"><?= file_exists(__DIR__ . '/../../robots.txt') ? '✅' : '❌' ?></span>
                    <span class="health-label">Robots.txt exists</span>
                </div>
                <div class="health-item">
                    <span class="health-icon"><?= $url_count >= $expected_urls * 0.9 ? '✅' : '⚠️' ?></span>
                    <span class="health-label">Sitemap coverage (<?= $url_count ?>/<?= $expected_urls ?>)</span>
                </div>
                <div class="health-item">
                    <span class="health-icon"><?= $active_products > 0 ? '✅' : '❌' ?></span>
                    <span class="health-label">Has active products</span>
                </div>
                <div class="health-item">
                    <span class="health-icon"><?= file_exists(__DIR__ . '/../../.htaccess') ? '✅' : '❌' ?></span>
                    <span class="health-label">Apache .htaccess exists</span>
                </div>
            </div>

            <div class="quick-links">
                <h3>🔗 Quick Links</h3>
                <a href="https://search.google.com/search-console" target="_blank" class="quick-link">
                    Google Search Console →
                </a>
                <a href="https://www.google.com/webmasters/tools/submit-url" target="_blank" class="quick-link">
                    Submit URL to Google →
                </a>
                <a href="https://search.google.com/test/rich-results" target="_blank" class="quick-link">
                    Rich Results Test →
                </a>
                <a href="https://pagespeed.web.dev/" target="_blank" class="quick-link">
                    PageSpeed Insights →
                </a>
            </div>
        </div>

        <!-- Auto-Update Settings Card -->
        <div class="seo-card">
            <div class="seo-card-header">
                <div>
                    <h2>⚙️ Auto-Update Settings</h2>
                    <p>Automatic sitemap update configuration</p>
                </div>
            </div>

            <div class="settings-info">
                <div class="setting-item enabled">
                    <div class="setting-icon">✅</div>
                    <div class="setting-content">
                        <strong>Auto-update on Product Add</strong>
                        <p>Sitemap otomatis update saat tambah produk baru</p>
                    </div>
                </div>

                <div class="setting-item enabled">
                    <div class="setting-icon">✅</div>
                    <div class="setting-content">
                        <strong>Auto-update on Product Edit</strong>
                        <p>Sitemap otomatis update saat edit produk existing</p>
                    </div>
                </div>

                <div class="setting-item info">
                    <div class="setting-icon">ℹ️</div>
                    <div class="setting-content">
                        <strong>Manual Update Available</strong>
                        <p>Bisa juga update manual kapan saja via button di atas</p>
                    </div>
                </div>
            </div>

            <div class="info-box success">
                <strong>🎉 Benefit Auto-Update:</strong>
                <ul>
                    <li>✅ Google langsung tau produk baru dalam 24 jam</li>
                    <li>✅ Zero maintenance - all automatic!</li>
                    <li>✅ Always up-to-date sitemap</li>
                    <li>✅ Better SEO performance</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.seo-tools-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 500px), 1fr));
    gap: 24px;
    margin-top: 24px;
}

.seo-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 1px solid #e5e7eb;
}

.seo-card-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 2px solid #f3f4f6;
}

.seo-card-header h2 {
    margin: 0 0 8px 0;
    color: #111827;
    font-size: 20px;
}

.seo-card-header p {
    margin: 0;
    color: #6b7280;
    font-size: 14px;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.status-badge.status-active {
    background: #d1fae5;
    color: #065f46;
}

.status-badge.status-inactive {
    background: #fee2e2;
    color: #991b1b;
}

.seo-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 16px;
    margin: 20px 0;
    padding: 20px;
    background: #f9fafb;
    border-radius: 8px;
}

.stat-item {
    text-align: center;
}

.stat-label {
    font-size: 12px;
    color: #6b7280;
    margin-bottom: 8px;
}

.stat-value {
    font-size: 28px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 4px;
}

.stat-value.small {
    font-size: 14px;
}

.stat-sub {
    font-size: 11px;
    color: #9ca3af;
}

.seo-actions {
    display: flex;
    gap: 12px;
    margin: 20px 0;
    flex-wrap: wrap;
}

.seo-actions button,
.seo-actions a {
    flex: 1;
    min-width: 150px;
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s;
    text-decoration: none;
}

.btn-primary {
    background: #1a1a2e;
    color: white;
}

.btn-primary:hover {
    background: #2d3748;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,.2);
}

.btn-secondary {
    background: #f3f4f6;
    color: #374151;
}

.btn-secondary:hover {
    background: #e5e7eb;
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
}

.btn-danger:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
}

.btn-warning {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: white;
}

.btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);
}

.btn-icon {
    font-size: 18px;
}

.action-status {
    min-height: 40px;
    padding: 12px;
    border-radius: 8px;
    margin: 12px 0;
    display: none;
}

.action-status.show {
    display: block;
}

.action-status.success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}

.action-status.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.action-status.loading {
    background: #dbeafe;
    color: #1e40af;
    border: 1px solid #bfdbfe;
}

.info-box {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 16px;
    margin: 16px 0;
}

.info-box.warning {
    background: #fef3c7;
    border-color: #fde68a;
}

.info-box.success {
    background: #d1fae5;
    border-color: #a7f3d0;
}

.info-box strong {
    display: block;
    margin-bottom: 8px;
    color: #111827;
}

.info-box ul {
    margin: 8px 0 0 0;
    padding-left: 20px;
}

.info-box li {
    margin: 4px 0;
    font-size: 14px;
    color: #374151;
}

.cache-info {
    display: grid;
    gap: 16px;
    margin: 20px 0;
}

.info-block {
    padding: 16px;
    background: #f9fafb;
    border-radius: 8px;
    border-left: 4px solid #3b82f6;
}

.info-block.warning {
    border-left-color: #f59e0b;
}

.info-block h3 {
    margin: 0 0 12px 0;
    font-size: 16px;
    color: #111827;
}

.info-block ul {
    margin: 0;
    padding-left: 20px;
}

.info-block li {
    margin: 6px 0;
    font-size: 14px;
    color: #4b5563;
}

.health-checks {
    display: grid;
    gap: 12px;
    margin: 20px 0;
}

.health-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
}

.health-icon {
    font-size: 20px;
}

.health-label {
    font-size: 14px;
    color: #374151;
    font-weight: 500;
}

.quick-links {
    margin-top: 20px;
}

.quick-links h3 {
    margin: 0 0 12px 0;
    font-size: 16px;
    color: #111827;
}

.quick-link {
    display: block;
    padding: 10px 16px;
    background: #f9fafb;
    border-radius: 6px;
    margin: 8px 0;
    color: #3b82f6;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.2s;
}

.quick-link:hover {
    background: #eff6ff;
    transform: translateX(4px);
}

.settings-info {
    display: grid;
    gap: 12px;
    margin: 20px 0;
}

.setting-item {
    display: flex;
    gap: 16px;
    padding: 16px;
    border-radius: 8px;
    align-items: start;
}

.setting-item.enabled {
    background: #d1fae5;
    border: 1px solid #a7f3d0;
}

.setting-item.info {
    background: #dbeafe;
    border: 1px solid #bfdbfe;
}

.setting-icon {
    font-size: 24px;
    line-height: 1;
}

.setting-content strong {
    display: block;
    color: #111827;
    margin-bottom: 4px;
}

.setting-content p {
    margin: 0;
    font-size: 13px;
    color: #4b5563;
}

@media (max-width: 1200px) {
    .seo-tools-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .seo-card {
        padding: 16px;
    }

    .seo-stats {
        grid-template-columns: repeat(2, 1fr);
        padding: 12px;
        gap: 12px;
    }

    .stat-value {
        font-size: 22px;
    }

    .seo-actions {
        flex-direction: column;
    }

    .seo-actions button,
    .seo-actions a {
        width: 100%;
        min-width: 100%;
    }

    .seo-card-header {
        flex-direction: column;
        gap: 12px;
    }

    .status-badge {
        align-self: flex-start;
    }
}

@media (max-width: 480px) {
    .seo-stats {
        grid-template-columns: 1fr;
    }

    .stat-value {
        font-size: 20px;
    }
}
</style>

<script>
// Generate Sitemap
document.getElementById('generateSitemapBtn').addEventListener('click', async function() {
    const btn = this;
    const statusDiv = document.getElementById('sitemapStatus');

    btn.disabled = true;
    btn.innerHTML = '<span class="btn-icon">⏳</span><span class="btn-text">Generating...</span>';

    statusDiv.className = 'action-status show loading';
    statusDiv.textContent = '🔄 Generating sitemap from database...';

    try {
        const response = await fetch('/api/seo/generate-sitemap.php', {
            method: 'POST'
        });

        const result = await response.json();

        if (result.success) {
            statusDiv.className = 'action-status show success';
            statusDiv.innerHTML = `
                <strong>✅ Sitemap berhasil di-generate!</strong><br>
                <small>Total URLs: ${result.total_urls} | Products: ${result.products} | Categories: ${result.categories}</small><br>
                <small>File size: ${result.file_size} | Path: ${result.file_path}</small>
            `;

            // Reload page after 2 seconds to show new stats
            setTimeout(() => location.reload(), 2000);
        } else {
            throw new Error(result.message || 'Failed to generate sitemap');
        }
    } catch (error) {
        statusDiv.className = 'action-status show error';
        statusDiv.innerHTML = `<strong>❌ Error:</strong> ${error.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="btn-icon">🔄</span><span class="btn-text">Generate Sitemap</span>';
    }
});

// Ping Google
document.getElementById('pingGoogleBtn').addEventListener('click', async function() {
    const btn = this;
    const statusDiv = document.getElementById('sitemapStatus');

    btn.disabled = true;
    btn.innerHTML = '<span class="btn-icon">⏳</span><span class="btn-text">Pinging...</span>';

    statusDiv.className = 'action-status show loading';
    statusDiv.textContent = '📡 Sending ping to Google Search Console...';

    try {
        const response = await fetch('/api/seo/ping-google.php', {
            method: 'POST'
        });

        const result = await response.json();

        if (result.success) {
            statusDiv.className = 'action-status show success';
            statusDiv.innerHTML = `
                <strong>✅ Google berhasil di-ping!</strong><br>
                <small>${result.message}</small>
            `;
        } else {
            throw new Error(result.message || 'Failed to ping Google');
        }
    } catch (error) {
        statusDiv.className = 'action-status show error';
        statusDiv.innerHTML = `<strong>❌ Error:</strong> ${error.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="btn-icon">📡</span><span class="btn-text">Ping Google</span>';
    }
});

// Purge All Cache
document.getElementById('purgeCacheBtn').addEventListener('click', async function() {
    if (!confirm('⚠️ Yakin mau purge ALL cache? Website akan sedikit lambat selama 1-2 menit pertama.')) {
        return;
    }

    const btn = this;
    const statusDiv = document.getElementById('cacheStatus');

    btn.disabled = true;
    btn.innerHTML = '<span class="btn-icon">⏳</span><span class="btn-text">Purging...</span>';

    statusDiv.className = 'action-status show loading';
    statusDiv.textContent = '🗑️ Purging all cache layers...';

    try {
        const response = await fetch('/api/seo/purge-cache.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: 'all' })
        });

        const result = await response.json();

        if (result.success) {
            statusDiv.className = 'action-status show success';
            statusDiv.innerHTML = `
                <strong>✅ Cache berhasil di-purge!</strong><br>
                <small>${result.details.join('<br>')}</small>
            `;
        } else {
            throw new Error(result.message || 'Failed to purge cache');
        }
    } catch (error) {
        statusDiv.className = 'action-status show error';
        statusDiv.innerHTML = `<strong>❌ Error:</strong> ${error.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="btn-icon">🗑️</span><span class="btn-text">Purge All Cache</span>';
    }
});

// Purge OPcache Only
document.getElementById('purgeOpcacheBtn').addEventListener('click', async function() {
    const btn = this;
    const statusDiv = document.getElementById('cacheStatus');

    btn.disabled = true;
    btn.innerHTML = '<span class="btn-icon">⏳</span><span class="btn-text">Clearing...</span>';

    statusDiv.className = 'action-status show loading';
    statusDiv.textContent = '⚡ Clearing OPcache...';

    try {
        const response = await fetch('/api/seo/purge-cache.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ type: 'opcache' })
        });

        const result = await response.json();

        if (result.success) {
            statusDiv.className = 'action-status show success';
            statusDiv.innerHTML = `
                <strong>✅ OPcache berhasil di-clear!</strong><br>
                <small>${result.details.join('<br>')}</small>
            `;
        } else {
            throw new Error(result.message || 'Failed to clear OPcache');
        }
    } catch (error) {
        statusDiv.className = 'action-status show error';
        statusDiv.innerHTML = `<strong>❌ Error:</strong> ${error.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span class="btn-icon">⚡</span><span class="btn-text">Clear OPcache Only</span>';
    }
});
</script>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
