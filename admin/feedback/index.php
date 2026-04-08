<?php
/**
 * ADMIN FEEDBACK MANAGEMENT
 * View and manage customer feedback, complaints, and suggestions
 */

require_once __DIR__ . '/../../config.php';
if (!isAdmin()) redirect('/admin/login.php');

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $feedback_id = intval($_POST['feedback_id']);
        $status = $_POST['status'];

        $stmt = $pdo->prepare("UPDATE feedback SET status = ? WHERE id = ?");
        $stmt->execute([$status, $feedback_id]);
    } elseif ($_POST['action'] === 'update_priority') {
        $feedback_id = intval($_POST['feedback_id']);
        $priority = $_POST['priority'];

        $stmt = $pdo->prepare("UPDATE feedback SET priority = ? WHERE id = ?");
        $stmt->execute([$priority, $feedback_id]);
    } elseif ($_POST['action'] === 'delete') {
        $feedback_id = intval($_POST['feedback_id']);

        $stmt = $pdo->prepare("DELETE FROM feedback WHERE id = ?");
        $stmt->execute([$feedback_id]);
    } elseif ($_POST['action'] === 'respond') {
        $feedback_id = intval($_POST['feedback_id']);
        $admin_response = trim($_POST['admin_response']);
        $admin_id = $_SESSION['user_id'];

        $stmt = $pdo->prepare("
            UPDATE feedback
            SET admin_response = ?,
                responded_by = ?,
                responded_at = NOW(),
                status = 'resolved'
            WHERE id = ?
        ");
        $stmt->execute([$admin_response, $admin_id, $feedback_id]);

        // TODO: Send email to customer with response
    }

    redirect('/admin/feedback/');
}

// Filters
$filter_status = $_GET['status'] ?? 'all';
$filter_category = $_GET['category'] ?? 'all';
$filter_priority = $_GET['priority'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$where = ["1=1"];
$params = [];

if ($filter_status !== 'all') {
    $where[] = "f.status = ?";
    $params[] = $filter_status;
}

if ($filter_category !== 'all') {
    $where[] = "f.category = ?";
    $params[] = $filter_category;
}

if ($filter_priority !== 'all') {
    $where[] = "f.priority = ?";
    $params[] = $filter_priority;
}

if (!empty($search)) {
    $where[] = "(f.name LIKE ? OR f.email LIKE ? OR f.subject LIKE ? OR f.message LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_clause = implode(" AND ", $where);

// Get feedback list
$stmt = $pdo->prepare("
    SELECT
        f.*,
        u.name as user_name
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
    WHERE {$where_clause}
    ORDER BY
        FIELD(f.priority, 'urgent', 'high', 'normal', 'low'),
        FIELD(f.status, 'new', 'read', 'in_progress', 'resolved', 'closed'),
        f.created_at DESC
");
$stmt->execute($params);
$feedbacks = $stmt->fetchAll();

// Get statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM feedback")->fetchColumn(),
    'new' => $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'new'")->fetchColumn(),
    'in_progress' => $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'in_progress'")->fetchColumn(),
    'resolved' => $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'resolved'")->fetchColumn(),
];

$page_title = 'Kritik & Saran - Admin';
include __DIR__ . '/../includes/admin-header.php';
?>

<div class="header">
    <h1>💬 Kritik & Saran Pelanggan</h1>
    <p style="margin-top: 8px; color: #6B7280;">Kelola feedback, keluhan, dan saran dari pelanggan</p>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon-wrap si-gold">💬</div>
        <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
        <div class="stat-label">Total Feedback</div>
    </div>
    <div class="stat-card sc-orange">
        <div class="stat-icon-wrap si-orange">🆕</div>
        <div class="stat-value"><?php echo number_format($stats['new']); ?></div>
        <div class="stat-label">Baru</div>
    </div>
    <div class="stat-card sc-blue">
        <div class="stat-icon-wrap si-blue">⚙️</div>
        <div class="stat-value"><?php echo number_format($stats['in_progress']); ?></div>
        <div class="stat-label">Dalam Proses</div>
    </div>
    <div class="stat-card sc-green">
        <div class="stat-icon-wrap si-green">✅</div>
        <div class="stat-value"><?php echo number_format($stats['resolved']); ?></div>
        <div class="stat-label">Terselesaikan</div>
    </div>
</div>

<!-- Filters -->
<div class="form-container" style="margin-bottom: 30px;">
    <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap;">
        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
               placeholder="Cari nama, email, atau pesan..."
               style="flex: 1; min-width: 250px; padding: 10px 16px; border: 2px solid #E5E7EB; border-radius: 8px;">

        <select name="status" style="padding: 10px 16px; border: 2px solid #E5E7EB; border-radius: 8px;">
            <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
            <option value="new" <?php echo $filter_status === 'new' ? 'selected' : ''; ?>>🆕 Baru</option>
            <option value="read" <?php echo $filter_status === 'read' ? 'selected' : ''; ?>>👀 Dibaca</option>
            <option value="in_progress" <?php echo $filter_status === 'in_progress' ? 'selected' : ''; ?>>⏳ Proses</option>
            <option value="resolved" <?php echo $filter_status === 'resolved' ? 'selected' : ''; ?>>✅ Selesai</option>
            <option value="closed" <?php echo $filter_status === 'closed' ? 'selected' : ''; ?>>🔒 Tutup</option>
        </select>

        <select name="category" style="padding: 10px 16px; border: 2px solid #E5E7EB; border-radius: 8px;">
            <option value="all" <?php echo $filter_category === 'all' ? 'selected' : ''; ?>>Semua Kategori</option>
            <option value="complaint" <?php echo $filter_category === 'complaint' ? 'selected' : ''; ?>>😔 Keluhan</option>
            <option value="suggestion" <?php echo $filter_category === 'suggestion' ? 'selected' : ''; ?>>💡 Saran</option>
            <option value="praise" <?php echo $filter_category === 'praise' ? 'selected' : ''; ?>>⭐ Pujian</option>
            <option value="question" <?php echo $filter_category === 'question' ? 'selected' : ''; ?>>❓ Pertanyaan</option>
        </select>

        <select name="priority" style="padding: 10px 16px; border: 2px solid #E5E7EB; border-radius: 8px;">
            <option value="all" <?php echo $filter_priority === 'all' ? 'selected' : ''; ?>>Semua Prioritas</option>
            <option value="urgent" <?php echo $filter_priority === 'urgent' ? 'selected' : ''; ?>>🚨 Urgent</option>
            <option value="high" <?php echo $filter_priority === 'high' ? 'selected' : ''; ?>>🔴 Tinggi</option>
            <option value="normal" <?php echo $filter_priority === 'normal' ? 'selected' : ''; ?>>🟡 Normal</option>
            <option value="low" <?php echo $filter_priority === 'low' ? 'selected' : ''; ?>>🟢 Rendah</option>
        </select>

        <button type="submit" class="btn btn-primary" style="white-space: nowrap;">
            🔍 Filter
        </button>

        <?php if ($filter_status !== 'all' || $filter_category !== 'all' || $filter_priority !== 'all' || !empty($search)): ?>
            <a href="/admin/feedback/" class="btn btn-secondary" style="white-space: nowrap;">
                ✖️ Reset
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Feedback List -->
<div class="content-container">
    <?php if (empty($feedbacks)): ?>
        <div style="text-align: center; padding: 60px 20px; color: #9CA3AF;">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin: 0 auto 16px;">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
            <p style="font-size: 18px; font-weight: 600; color: #6B7280;">Belum ada feedback</p>
        </div>
    <?php else: ?>
        <?php
        $category_icons = [
            'complaint' => '😔',
            'suggestion' => '💡',
            'praise' => '⭐',
            'question' => '❓',
            'other' => '📝'
        ];

        $category_labels = [
            'complaint' => 'Keluhan',
            'suggestion' => 'Saran',
            'praise' => 'Pujian',
            'question' => 'Pertanyaan',
            'other' => 'Lainnya'
        ];

        $status_colors = [
            'new' => '#F59E0B',
            'read' => '#3B82F6',
            'in_progress' => '#8B5CF6',
            'resolved' => '#10B981',
            'closed' => '#6B7280'
        ];

        $priority_colors = [
            'urgent' => '#EF4444',
            'high' => '#F97316',
            'normal' => '#EAB308',
            'low' => '#10B981'
        ];

        foreach ($feedbacks as $feedback):
            $bg_color = $feedback['status'] === 'new' ? '#FFF7ED' : 'white';
        ?>
            <div class="feedback-item" style="background: <?php echo $bg_color; ?>; border: 2px solid #E5E7EB; border-radius: 12px; padding: 24px; margin-bottom: 20px;">
                <!-- Header -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 16px;">
                    <div style="flex: 1;">
                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                            <span style="font-size: 24px;"><?php echo $category_icons[$feedback['category']]; ?></span>
                            <h3 style="font-size: 18px; font-weight: 700; color: #1F2937; margin: 0;">
                                <?php echo htmlspecialchars($feedback['subject']); ?>
                            </h3>
                        </div>
                        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <span style="background: <?php echo $status_colors[$feedback['status']]; ?>; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                                <?php echo ucfirst($feedback['status']); ?>
                            </span>
                            <span style="background: <?php echo $priority_colors[$feedback['priority']]; ?>; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                                <?php echo ucfirst($feedback['priority']); ?>
                            </span>
                            <span style="color: #6B7280; font-size: 13px;">
                                <?php echo $category_labels[$feedback['category']]; ?>
                            </span>
                            <?php if ($feedback['rating']): ?>
                                <span style="color: #F59E0B; font-size: 14px;">
                                    <?php echo str_repeat('⭐', $feedback['rating']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 12px; color: #6B7280;">
                            #<?php echo $feedback['id']; ?>
                        </div>
                        <div style="font-size: 12px; color: #6B7280;">
                            <?php echo date('d M Y, H:i', strtotime($feedback['created_at'])); ?>
                        </div>
                    </div>
                </div>

                <!-- Customer Info -->
                <div style="background: white; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
                        <div>
                            <div style="font-size: 12px; color: #6B7280; margin-bottom: 4px;">Nama</div>
                            <div style="font-size: 14px; font-weight: 600; color: #1F2937;">
                                <?php echo htmlspecialchars($feedback['name']); ?>
                                <?php if ($feedback['user_id']): ?>
                                    <span style="color: #667EEA; font-size: 12px;">(Member)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 12px; color: #6B7280; margin-bottom: 4px;">Email</div>
                            <div style="font-size: 14px; font-weight: 600; color: #1F2937;">
                                <?php echo htmlspecialchars($feedback['email']); ?>
                            </div>
                        </div>
                        <?php if ($feedback['phone']): ?>
                            <div>
                                <div style="font-size: 12px; color: #6B7280; margin-bottom: 4px;">WhatsApp</div>
                                <div style="font-size: 14px; font-weight: 600; color: #1F2937;">
                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $feedback['phone']); ?>"
                                       target="_blank"
                                       style="color: #25D366; text-decoration: none;">
                                        <?php echo htmlspecialchars($feedback['phone']); ?> 💬
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Message -->
                <div style="background: #F9FAFB; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                    <div style="font-size: 14px; line-height: 1.6; color: #374151; white-space: pre-wrap;">
                        <?php echo htmlspecialchars($feedback['message']); ?>
                    </div>
                </div>

                <!-- Admin Response (if exists) -->
                <?php if ($feedback['admin_response']): ?>
                    <div style="background: #ECFDF5; border: 2px solid #10B981; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                        <div style="font-size: 12px; color: #059669; font-weight: 600; margin-bottom: 8px;">
                            ✅ Respon Admin (<?php echo date('d M Y', strtotime($feedback['responded_at'])); ?>)
                        </div>
                        <div style="font-size: 14px; line-height: 1.6; color: #065F46; white-space: pre-wrap;">
                            <?php echo htmlspecialchars($feedback['admin_response']); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Actions -->
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button onclick="showResponseModal(<?php echo $feedback['id']; ?>, '<?php echo htmlspecialchars($feedback['name']); ?>')"
                            class="btn btn-primary btn-sm">
                        💬 Balas
                    </button>

                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                        <select name="status" onchange="this.form.submit()"
                                style="padding: 6px 12px; border: 2px solid #E5E7EB; border-radius: 6px; font-size: 13px;">
                            <option value="">Ubah Status</option>
                            <option value="read">Tandai Dibaca</option>
                            <option value="in_progress">Dalam Proses</option>
                            <option value="resolved">Selesai</option>
                            <option value="closed">Tutup</option>
                        </select>
                    </form>

                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="update_priority">
                        <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                        <select name="priority" onchange="this.form.submit()"
                                style="padding: 6px 12px; border: 2px solid #E5E7EB; border-radius: 6px; font-size: 13px;">
                            <option value="">Ubah Prioritas</option>
                            <option value="urgent">🚨 Urgent</option>
                            <option value="high">🔴 Tinggi</option>
                            <option value="normal">🟡 Normal</option>
                            <option value="low">🟢 Rendah</option>
                        </select>
                    </form>

                    <form method="POST" style="display: inline;" onsubmit="return confirm('Hapus feedback ini?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm">
                            🗑️ Hapus
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Response Modal -->
<div id="responseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: white; padding: 32px; border-radius: 16px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto;">
        <h2 style="margin: 0 0 16px 0; font-size: 24px;">💬 Balas Feedback</h2>
        <p style="color: #6B7280; margin: 0 0 24px 0;">Kepada: <strong id="customerName"></strong></p>

        <form method="POST">
            <input type="hidden" name="action" value="respond">
            <input type="hidden" name="feedback_id" id="responseFeedbackId">

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-weight: 600; margin-bottom: 8px;">Respon Anda</label>
                <textarea name="admin_response" required
                          style="width: 100%; min-height: 150px; padding: 12px; border: 2px solid #E5E7EB; border-radius: 8px; font-family: inherit; resize: vertical;"
                          placeholder="Tulis respon untuk pelanggan..."></textarea>
            </div>

            <div style="display: flex; gap: 12px;">
                <button type="button" onclick="closeResponseModal()" class="btn btn-secondary">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary">
                    ✅ Kirim Respon
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showResponseModal(feedbackId, customerName) {
    document.getElementById('responseFeedbackId').value = feedbackId;
    document.getElementById('customerName').textContent = customerName;
    document.getElementById('responseModal').style.display = 'flex';
}

function closeResponseModal() {
    document.getElementById('responseModal').style.display = 'none';
}
</script>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
