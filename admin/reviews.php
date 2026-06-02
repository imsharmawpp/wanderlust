<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

/* Approve / Reject / Delete */
if (isPost()) {
    $rid    = (int)($_POST['review_id'] ?? 0);
    $action = sanitize($_POST['review_action'] ?? '');
    if ($rid && in_array($action, ['approved','rejected'])) {
        db()->prepare("UPDATE reviews SET status=? WHERE id=?")->execute([$action, $rid]);
    }
    if ($rid && $action === 'delete') {
        db()->prepare("DELETE FROM reviews WHERE id=?")->execute([$rid]);
    }
    redirect('/admin/reviews.php?msg=' . ($action === 'approved' ? 'approved' : ($action === 'rejected' ? 'rejected' : 'deleted')));
}

$status_f = sanitize($_GET['status'] ?? 'pending');
$type_f   = sanitize($_GET['type']   ?? '');
$pg = max(1,(int)($_GET['page'] ?? 1)); $per = 20; $offset = ($pg-1)*$per;

$w = ['1=1']; $p = [];
if ($status_f) { $w[] = 'r.status=?'; $p[] = $status_f; }
if ($type_f)   { $w[] = 'r.type=?';   $p[] = $type_f; }
$where = 'WHERE ' . implode(' AND ', $w);

$cnt  = db()->prepare("SELECT COUNT(*) FROM reviews r $where"); $cnt->execute($p); $total = (int)$cnt->fetchColumn(); $tp = ceil($total/$per);
$stmt = db()->prepare("SELECT r.*, u.name AS user_name, u.email AS user_email,
    CASE WHEN r.type='package' THEN (SELECT name FROM packages WHERE id=r.ref_id)
         ELSE (SELECT name FROM hotels WHERE id=r.ref_id) END AS ref_name
    FROM reviews r LEFT JOIN users u ON r.user_id=u.id
    $where ORDER BY r.created_at DESC LIMIT $per OFFSET $offset");
$stmt->execute($p); $reviews = $stmt->fetchAll();

$counts = [];
foreach (['pending','approved','rejected'] as $s) {
    $counts[$s] = db()->query("SELECT COUNT(*) FROM reviews WHERE status='$s'")->fetchColumn();
}

$page_title = 'Reviews';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reviews | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
<style>
.review-row{background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:1.25rem;margin-bottom:12px}
.rr-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:.75rem}
.rr-stars{color:#FBBF24;font-size:1rem}
.rr-meta{font-size:.78rem;color:#94A3B8;margin-top:3px}
.rr-text{font-size:.875rem;color:#475569;line-height:1.7;margin-bottom:.75rem;padding:.75rem;background:#F8FAFC;border-radius:8px}
.rr-actions{display:flex;gap:8px}
.btn-approve{background:#F0FDF4;color:#16A34A;border:1.5px solid #16A34A;font-size:.8rem;font-weight:700;padding:6px 14px;border-radius:7px;cursor:pointer;font-family:inherit}
.btn-approve:hover{background:#16A34A;color:#fff}
.btn-reject{background:#FEF2F2;color:#DC2626;border:1.5px solid #DC2626;font-size:.8rem;font-weight:700;padding:6px 14px;border-radius:7px;cursor:pointer;font-family:inherit}
.btn-reject:hover{background:#DC2626;color:#fff}
.btn-del{background:#F8FAFC;color:#94A3B8;border:1.5px solid #E2E8F0;font-size:.8rem;font-weight:700;padding:6px 14px;border-radius:7px;cursor:pointer;font-family:inherit}
.verified-tag{font-size:.7rem;font-weight:700;background:#EFF6FF;color:#2563EB;padding:2px 8px;border-radius:10px}
</style>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php
  $msg = $_GET['msg'] ?? '';
  if ($msg === 'approved'): ?><div class="alert-success">✅ Review approved and published.</div><?php endif;
  if ($msg === 'rejected'): ?><div class="alert-warn">⚠️ Review rejected.</div><?php endif;
  if ($msg === 'deleted'):  ?><div class="alert-warn">🗑️ Review deleted.</div><?php endif;
  ?>

  <div class="page-head"><h1>Reviews <span style="font-size:1rem;font-weight:400;color:#94A3B8">(<?= $total ?>)</span></h1></div>

  <!-- Status tabs -->
  <div class="leads-stat-row" style="margin-bottom:1.25rem">
    <?php foreach (['pending'=>'⏳ Pending','approved'=>'✅ Approved','rejected'=>'❌ Rejected',''=>'All'] as $v=>$l): ?>
    <a href="?status=<?= $v ?>&type=<?= urlencode($type_f) ?>" class="lstat-chip <?= $status_f===$v?'active':'' ?>">
      <?= $l ?> <strong><?= $v ? ($counts[$v]??0) : array_sum($counts) ?></strong>
    </a>
    <?php endforeach; ?>
    <a href="?status=<?= urlencode($status_f) ?>&type=package" class="lstat-chip <?= $type_f==='package'?'active':'' ?>">📦 Packages</a>
    <a href="?status=<?= urlencode($status_f) ?>&type=hotel"   class="lstat-chip <?= $type_f==='hotel'?'active':'' ?>">🏨 Hotels</a>
  </div>

  <?php if ($reviews): foreach ($reviews as $r): ?>
  <div class="review-row">
    <div class="rr-head">
      <div>
        <div class="rr-stars"><?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5-$r['rating']) ?>
          <?php if ($r['is_verified']): ?><span class="verified-tag">Verified</span><?php endif; ?>
        </div>
        <?php if ($r['title']): ?><strong style="display:block;font-size:.95rem;margin-top:4px"><?= htmlspecialchars($r['title']) ?></strong><?php endif; ?>
        <div class="rr-meta">
          By <strong><?= htmlspecialchars($r['user_name'] ?? 'Anonymous') ?></strong>
          · <?= ucfirst($r['type']) ?>: <strong><?= htmlspecialchars($r['ref_name'] ?? '#'.$r['ref_id']) ?></strong>
          · <?= date('d M Y', strtotime($r['created_at'])) ?>
          · <span class="status-pill <?= $r['status'] === 'approved' ? 'confirmed' : ($r['status'] === 'rejected' ? 'cancelled' : 'pending') ?>"><?= ucfirst($r['status']) ?></span>
        </div>
      </div>
    </div>
    <div class="rr-text"><?= nl2br(htmlspecialchars($r['review'] ?? '')) ?></div>
    <div class="rr-actions">
      <?php if ($r['status'] !== 'approved'): ?>
      <form method="POST" style="display:inline">
        <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
        <input type="hidden" name="review_action" value="approved">
        <button type="submit" class="btn-approve">✅ Approve</button>
      </form>
      <?php endif; ?>
      <?php if ($r['status'] !== 'rejected'): ?>
      <form method="POST" style="display:inline">
        <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
        <input type="hidden" name="review_action" value="rejected">
        <button type="submit" class="btn-reject">❌ Reject</button>
      </form>
      <?php endif; ?>
      <form method="POST" style="display:inline" onsubmit="return confirm('Delete this review permanently?')">
        <input type="hidden" name="review_id" value="<?= $r['id'] ?>">
        <input type="hidden" name="review_action" value="delete">
        <button type="submit" class="btn-del">🗑 Delete</button>
      </form>
    </div>
  </div>
  <?php endforeach; else: ?>
  <div style="text-align:center;padding:3rem;color:#94A3B8;background:#fff;border:1px solid #E2E8F0;border-radius:12px">
    No <?= $status_f ?> reviews found.
  </div>
  <?php endif; ?>

  <?php if ($tp > 1): ?>
  <div class="pagination" style="margin-top:1.5rem">
    <?php for ($i=1;$i<=$tp;$i++): ?>
    <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i===$pg?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>

  </div>
</div>
</body></html>
