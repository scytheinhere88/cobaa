<?php
require_once __DIR__ . '/../../config.php';
if (!isAdmin()) redirect('/admin/login.php');

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100), email VARCHAR(150),
        subject VARCHAR(200), message TEXT,
        is_read TINYINT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {}

if (isset($_GET['read_all'])) { $pdo->exec("UPDATE contact_messages SET is_read=1"); redirect('/admin/messages/index.php'); }
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) { $pdo->prepare("DELETE FROM contact_messages WHERE id=?")->execute([$_GET['delete']]); redirect('/admin/messages/index.php'); }

$view = null;
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $s = $pdo->prepare("SELECT * FROM contact_messages WHERE id=?"); $s->execute([$_GET['view']]); $view = $s->fetch();
    if ($view) $pdo->prepare("UPDATE contact_messages SET is_read=1 WHERE id=?")->execute([$view['id']]);
}

$total  = $pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
$unread = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read=0")->fetchColumn();
$msgs   = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 50")->fetchAll();

include __DIR__ . '/../includes/admin-header.php';
?>
<style>
.msgs-wrap{max-width:1100px;margin:0 auto;padding:32px 24px}
.stat-row{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px}
.stat-c{background:#fff;border:1px solid #eee;border-radius:10px;padding:16px 20px}
.stat-c .n{font-size:26px;font-weight:700;font-family:'Playfair Display',serif}
.stat-c .l{font-size:11px;color:#9c9088;text-transform:uppercase;letter-spacing:.06em;margin-top:2px}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.06)}
th{background:#f9f9f9;padding:11px 14px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#5c5650;text-align:left;border-bottom:1px solid #eee}
td{padding:12px 14px;font-size:13.5px;border-bottom:1px solid #f5f5f5;vertical-align:middle}
tr.unread td{background:#fffbf0}
tr:hover td{background:#faf7f4}
.btn{padding:5px 11px;border-radius:6px;font-size:12px;font-weight:600;border:none;cursor:pointer;text-decoration:none;display:inline-block}
.detail{background:#fff;border:1px solid #e5e5e5;border-radius:12px;padding:26px 28px;margin-bottom:22px}
.meta{display:flex;flex-wrap:wrap;gap:20px;padding:14px 0;border-bottom:1px solid #f0f0f0;margin-bottom:16px}
.meta-i span{display:block;font-size:10px;color:#9c9088;text-transform:uppercase;margin-bottom:3px}
.meta-i{font-size:13.5px}
.msgbody{background:#faf7f4;border-radius:8px;padding:14px 16px;font-size:14px;line-height:1.75;white-space:pre-wrap}
</style>
<div class="msgs-wrap">
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div>
        <h1 style="font-size:22px;font-weight:700">Pesan Kontak <?php if($unread>0): ?><span style="background:#ef4444;color:#fff;font-size:12px;padding:2px 9px;border-radius:20px;margin-left:6px"><?=$unread?> baru</span><?php endif; ?></h1>
        <p style="color:#9c9088;font-size:13px;margin-top:3px">Pesan masuk dari form kontak website</p>
    </div>
    <?php if($unread>0): ?><a href="?read_all=1" style="padding:8px 16px;background:#f5efe7;color:#1a1a1a;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none">✓ Tandai Semua Dibaca</a><?php endif; ?>
</div>

<div class="stat-row">
    <div class="stat-c"><div class="n"><?=$total?></div><div class="l">Total Pesan</div></div>
    <div class="stat-c"><div class="n" style="color:#ef4444"><?=$unread?></div><div class="l">Belum Dibaca</div></div>
    <div class="stat-c"><div class="n" style="color:#059669"><?=$total-$unread?></div><div class="l">Sudah Dibaca</div></div>
</div>

<?php if($view): ?>
<div class="detail">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;flex-wrap:wrap;gap:8px">
        <h3 style="font-size:17px;font-weight:700"><?=htmlspecialchars($view['subject']?:'-')?></h3>
        <div style="display:flex;gap:6px">
            <a href="mailto:<?=htmlspecialchars($view['email'])?>?subject=Re:+<?=urlencode($view['subject']?:'Pesan Kontak')?>" class="btn" style="background:#3b82f6;color:#fff">📧 Balas</a>
            <a href="?" class="btn" style="background:#f0f0f0;color:#1a1a1a">← Kembali</a>
        </div>
    </div>
    <div class="meta">
        <div class="meta-i"><span>Nama</span><?=htmlspecialchars($view['name'])?></div>
        <div class="meta-i"><span>Email</span><a href="mailto:<?=htmlspecialchars($view['email'])?>" style="color:#3b82f6"><?=htmlspecialchars($view['email'])?></a></div>
        <div class="meta-i"><span>Topik</span><?=htmlspecialchars($view['subject']?:'-')?></div>
        <div class="meta-i"><span>Waktu</span><?=date('d M Y, H:i',strtotime($view['created_at']))?> WIB</div>
    </div>
    <div class="msgbody"><?=htmlspecialchars($view['message'])?></div>
</div>
<?php endif; ?>

<?php if(empty($msgs)): ?>
<div style="text-align:center;padding:56px 20px;color:#9c9088"><div style="font-size:40px;margin-bottom:10px">📭</div><p>Belum ada pesan masuk.</p></div>
<?php else: ?>
<table>
    <thead><tr><th>#</th><th>Pengirim</th><th>Topik</th><th>Pesan</th><th>Waktu</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach($msgs as $m): ?>
    <tr class="<?=$m['is_read']?'':'unread'?>">
        <td style="color:#9c9088;font-size:12px"><?=$m['id']?></td>
        <td><div style="font-weight:600;font-size:13.5px"><?=htmlspecialchars($m['name'])?></div><div style="font-size:12px;color:#9c9088"><?=htmlspecialchars($m['email'])?></div></td>
        <td style="font-size:13px"><?=htmlspecialchars($m['subject']?:'-')?></td>
        <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;color:#5c5650"><?=htmlspecialchars(substr($m['message'],0,70))?><?=strlen($m['message'])>70?'...':''?></td>
        <td style="white-space:nowrap;font-size:12px;color:#9c9088"><?=date('d M Y',strtotime($m['created_at']))?><br><?=date('H:i',strtotime($m['created_at']))?></td>
        <td><?php if($m['is_read']): ?><span style="background:#e5e5e5;color:#6f6f6f;font-size:10px;padding:2px 8px;border-radius:20px">Dibaca</span><?php else: ?><span style="background:#ef4444;color:#fff;font-size:10px;padding:2px 8px;border-radius:20px">Baru</span><?php endif; ?></td>
        <td>
            <div style="display:flex;gap:4px;flex-wrap:nowrap">
                <a href="?view=<?=$m['id']?>" class="btn" style="background:#1a1a1a;color:#fff">Lihat</a>
                <a href="mailto:<?=htmlspecialchars($m['email'])?>?subject=Re:+<?=urlencode($m['subject']?:'Pesan')?>" class="btn" style="background:#3b82f6;color:#fff">Balas</a>
                <a href="?delete=<?=$m['id']?>" class="btn" style="background:#fef2f2;color:#ef4444" onclick="return confirm('Hapus?')">✕</a>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/admin-header.php'; ?>
</body></html>
