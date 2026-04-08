<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../includes/auth-check.php';

$page_title = 'Newsletter Subscribers';

// Handle delete
if (isset($_POST['delete_id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
        $stmt->execute([$_POST['delete_id']]);
        $success = "Subscriber berhasil dihapus";
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    try {
        $stmt = $pdo->query("SELECT email, subscribed_at FROM newsletter_subscribers ORDER BY subscribed_at DESC");
        $subscribers = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=newsletter-subscribers-' . date('Y-m-d') . '.csv');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Email', 'Subscribed At']);

        foreach ($subscribers as $sub) {
            fputcsv($output, [$sub['email'], $sub['subscribed_at']]);
        }

        fclose($output);
        exit();
    } catch (PDOException $e) {
        $error = "Error exporting: " . $e->getMessage();
    }
}

// Get statistics
try {
    $totalStmt = $pdo->query("SELECT COUNT(*) as total FROM newsletter_subscribers");
    $total = $totalStmt->fetch()['total'];

    $todayStmt = $pdo->query("SELECT COUNT(*) as today FROM newsletter_subscribers WHERE DATE(subscribed_at) = CURDATE()");
    $today = $todayStmt->fetch()['today'];

    $weekStmt = $pdo->query("SELECT COUNT(*) as week FROM newsletter_subscribers WHERE subscribed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $week = $weekStmt->fetch()['week'];

    $monthStmt = $pdo->query("SELECT COUNT(*) as month FROM newsletter_subscribers WHERE subscribed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $month = $monthStmt->fetch()['month'];
} catch (PDOException $e) {
    $total = $today = $week = $month = 0;
    $error = "Table newsletter_subscribers belum dibuat. <a href='/setup-newsletter-table.php'>Setup sekarang</a>";
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchQuery = '';
$params = [];

if ($search) {
    $searchQuery = "WHERE email LIKE ?";
    $params[] = "%$search%";
}

try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM newsletter_subscribers $searchQuery");
    $countStmt->execute($params);
    $totalRecords = $countStmt->fetch()['total'];
    $totalPages = ceil($totalRecords / $perPage);

    $params[] = $offset;
    $params[] = $perPage;

    $stmt = $pdo->prepare("SELECT * FROM newsletter_subscribers $searchQuery ORDER BY subscribed_at DESC LIMIT ?, ?");
    $stmt->execute($params);
    $subscribers = $stmt->fetchAll();
} catch (PDOException $e) {
    $subscribers = [];
    $totalRecords = 0;
    $totalPages = 0;
}

include __DIR__ . '/../includes/admin-header.php';
?>

<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: #ffffff;
    color: #1a1a2e;
    padding: 18px 20px;
    border-radius: 10px;
    border: 1px solid #e8ecf0;
    box-shadow: 0 1px 3px rgba(0,0,0,.07);
    position: relative;
    overflow: hidden;
}
.stat-card::after {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #9a7a58, #b8966e);
    border-radius: 10px 10px 0 0;
}
.stat-card.green::after  { background: linear-gradient(90deg, #059669, #34d399); }
.stat-card.orange::after { background: linear-gradient(90deg, #d97706, #f59e0b); }
.stat-card.blue::after   { background: linear-gradient(90deg, #2563eb, #60a5fa); }

.stat-label {
    font-size: 11px;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: .08em;
    margin-bottom: 8px;
}

.stat-value {
    font-size: 28px;
    font-weight: 800;
    color: #1a1a2e;
}

.actions-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 16px;
    flex-wrap: wrap;
}

.search-box {
    display: flex;
    gap: 8px;
    flex: 1;
    max-width: 400px;
}

.search-box input {
    flex: 1;
    padding: 10px 16px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 14px;
}

.btn-group {
    display: flex;
    gap: 8px;
}

.btn {
    padding: 10px 20px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}

.btn-primary {
    background: #667eea;
    color: white;
}

.btn-primary:hover {
    background: #5a67d8;
}

.btn-success {
    background: #38ef7d;
    color: white;
}

.btn-success:hover {
    background: #11998e;
}

.subscribers-table {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.subscribers-table table {
    width: 100%;
    border-collapse: collapse;
}

.subscribers-table th {
    background: #f7fafc;
    padding: 16px;
    text-align: left;
    font-size: 13px;
    font-weight: 600;
    color: #4a5568;
    border-bottom: 2px solid #e2e8f0;
}

.subscribers-table td {
    padding: 16px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

.subscribers-table tr:hover {
    background: #f7fafc;
}

.badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
}

.badge-new {
    background: #d4edda;
    color: #155724;
}

.btn-delete {
    background: #f56565;
    color: white;
    padding: 6px 12px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    font-size: 12px;
}

.btn-delete:hover {
    background: #e53e3e;
}

.pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
}

.pagination a,
.pagination span {
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
}

.pagination a {
    background: white;
    color: #667eea;
    border: 1px solid #e2e8f0;
}

.pagination a:hover {
    background: #667eea;
    color: white;
}

.pagination .active {
    background: #667eea;
    color: white;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #718096;
}

.empty-state svg {
    width: 80px;
    height: 80px;
    margin-bottom: 16px;
    opacity: 0.3;
}

.alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.page-header h1 {
    margin: 0 0 8px 0;
}

.page-header p {
    color: #718096;
    margin: 0;
}

/* Responsive Design */
@media (max-width: 768px) {
    .page-header {
        margin-bottom: 20px;
    }

    .page-header h1 {
        font-size: 22px;
    }

    .page-header p {
        font-size: 13px;
    }
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .stat-card {
        padding: 16px;
    }

    .stat-label {
        font-size: 11px;
    }

    .stat-value {
        font-size: 24px;
    }

    .actions-bar {
        flex-direction: column;
        align-items: stretch;
    }

    .search-box {
        max-width: 100%;
        width: 100%;
    }

    .btn-group {
        width: 100%;
        justify-content: stretch;
    }

    .btn-group .btn {
        flex: 1;
        justify-content: center;
    }

    .subscribers-table {
        overflow-x: auto;
    }

    .subscribers-table table {
        min-width: 600px;
    }

    .subscribers-table th,
    .subscribers-table td {
        padding: 12px 8px;
        font-size: 13px;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }

    .stat-value {
        font-size: 28px;
    }

    .pagination {
        flex-wrap: wrap;
        gap: 4px;
    }

    .pagination a,
    .pagination span {
        padding: 6px 10px;
        font-size: 13px;
    }
}
</style>

<div class="ac-inner">
    <div class="page-header">
        <div>
            <h1>📧 Newsletter Subscribers</h1>
            <p>Manage your email subscribers</p>
        </div>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Subscribers</div>
            <div class="stat-value"><?= number_format($total) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-label">Today</div>
            <div class="stat-value"><?= number_format($today) ?></div>
        </div>
        <div class="stat-card orange">
            <div class="stat-label">This Week</div>
            <div class="stat-value"><?= number_format($week) ?></div>
        </div>
        <div class="stat-card blue">
            <div class="stat-label">This Month</div>
            <div class="stat-value"><?= number_format($month) ?></div>
        </div>
    </div>

    <div class="actions-bar">
        <form method="GET" class="search-box">
            <input type="text" name="search" placeholder="Search email..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <div class="btn-group">
            <a href="?export=csv" class="btn btn-success">
                📥 Export CSV
            </a>
        </div>
    </div>

    <div class="subscribers-table">
        <?php if (count($subscribers) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Email</th>
                        <th>Subscribed Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscribers as $index => $sub): ?>
                        <?php
                        $isNew = (strtotime($sub['subscribed_at']) > strtotime('-24 hours'));
                        $rowNum = $offset + $index + 1;
                        ?>
                        <tr>
                            <td><?= $rowNum ?></td>
                            <td><strong><?= htmlspecialchars($sub['email']) ?></strong></td>
                            <td><?= date('d M Y, H:i', strtotime($sub['subscribed_at'])) ?> WIB</td>
                            <td>
                                <?php if ($isNew): ?>
                                    <span class="badge badge-new">New</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin hapus subscriber ini?')">
                                    <input type="hidden" name="delete_id" value="<?= $sub['id'] ?>">
                                    <button type="submit" class="btn-delete">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>">← Previous</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
                <h3>No Subscribers Yet</h3>
                <p>Newsletter subscribers akan muncul di sini</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
