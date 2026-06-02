<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$view_id = (int)($_GET['id'] ?? 0);
$search  = sanitize($_GET['q'] ?? '');
$pg = max(1,(int)($_GET['page'] ?? 1)); $per = 25; $offset = ($pg-1)*$per;

/* Block/unblock customer */
if (isPost() && !empty($_POST['toggle_status'])) {
    $cid = (int)$_POST['customer_id'];
    $new = sanitize($_POST['new_status'] ?? 'active');
    db()->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new, $cid]);
    redirect("/admin/customers.php?id=$cid&msg=updated");
}

/* Single customer view */
$customer = null;
if ($view_id) {
    $s = db()->prepare("SELECT * FROM users WHERE id=?");
    $s->execute([$view_id]); $customer = $s->fetch();
    if ($customer) {
        $cbook = db()->prepare("SELECT b.*, COALESCE(p.name,h.name) AS item_name FROM bookings b LEFT JOIN packages p ON b.package_id=p.id LEFT JOIN hotels h ON b.hotel_id=h.id WHERE b.user_id=? ORDER BY b.created_at DESC LIMIT 10");
        $cbook->execute([$view_id]); $c_bookings = $cbook->fetchAll();
    }
}

/* List */
$w = ['1=1']; $p = [];
if ($search) { $w[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)'; $p[] = "%$search%"; $p[] = "%$search%"; $p[] = "%$search%"; }
$where = 'WHERE ' . implode(' AND ', $w);
$cnt = db()->prepare("SELECT COUNT(*) FROM users $where"); $cnt->execute($p); $total = (int)$cnt->fetchColumn(); $tp = ceil($total/$per);
$stmt = db()->prepare("SELECT * FROM users $where ORDER BY created_at DESC LIMIT $per OFFSET $offset");
$stmt->execute($p); $customers = $stmt->fetchAll();

$page_title = 'Customers';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customers | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if (($_GET['msg'] ?? '') === 'updated'): ?><div class="alert-success">✅ Customer status updated.</div><?php endif; ?>

  <?php if ($customer): ?>
  <!-- SINGLE CUSTOMER VIEW -->
  <div class="page-head">
    <h1>Customer: <?= htmlspecialchars($customer['name']) ?></h1>
    <a href="/admin/customers.php" class="btn-back">← All Customers</a>
  </div>
  <div class="booking-detail-grid">
    <div>
      <div class="bd-card">
        <h3>Profile</h3>
        <div class="bd-row"><span>Name</span><strong><?= htmlspecialchars($customer['name']) ?></strong></div>
        <div class="bd-row"><span>Email</span><a href="mailto:<?= htmlspecialchars($customer['email']) ?>"><?= htmlspecialchars($customer['email']) ?></a></div>
        <div class="bd-row"><span>Phone</span><span><?= htmlspecialchars($customer['phone'] ?? '-') ?></span></div>
        <div class="bd-row"><span>City</span><span><?= htmlspecialchars(($customer['city'] ?? '') . ($customer['state'] ? ', '.$customer['state'] : '')) ?: '-' ?></span></div>
        <div class="bd-row"><span>Gender</span><span><?= ucfirst($customer['gender'] ?? '-') ?></span></div>
        <div class="bd-row"><span>Wallet Balance</span><strong>₹<?= number_format($customer['wallet_balance']) ?></strong></div>
        <div class="bd-row"><span>Email Verified</span><span><?= $customer['email_verified'] ? '✅ Yes' : '❌ No' ?></span></div>
        <div class="bd-row"><span>Status</span><span class="status-pill <?= $customer['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= ucfirst($customer['status']) ?></span></div>
        <div class="bd-row"><span>Joined</span><span><?= date('d M Y', strtotime($customer['created_at'])) ?></span></div>
      </div>
      <div class="bd-card" style="margin-top:14px">
        <h3>Actions</h3>
        <form method="POST" style="display:flex;flex-direction:column;gap:8px">
          <input type="hidden" name="toggle_status" value="1">
          <input type="hidden" name="customer_id" value="<?= $customer['id'] ?>">
          <?php if ($customer['status'] === 'active'): ?>
          <input type="hidden" name="new_status" value="blocked">
          <button type="submit" class="btn-save-pkg" style="background:#DC2626" onclick="return confirm('Block this customer?')">🚫 Block Customer</button>
          <?php else: ?>
          <input type="hidden" name="new_status" value="active">
          <button type="submit" class="btn-save-pkg" style="background:#16A34A">✅ Unblock Customer</button>
          <?php endif; ?>
        </form>
        <div style="margin-top:10px;display:flex;flex-direction:column;gap:6px">
          <a href="mailto:<?= htmlspecialchars($customer['email']) ?>" class="btn-action">✉️ Send Email</a>
          <?php if ($customer['phone']): ?>
          <a href="https://wa.me/91<?= preg_replace('/\D/','',$customer['phone']) ?>" target="_blank" class="btn-whatsapp">💬 WhatsApp</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div>
      <div class="bd-card">
        <h3>Booking History (<?= count($c_bookings ?? []) ?>)</h3>
        <?php if (!empty($c_bookings)): foreach ($c_bookings as $b): ?>
        <div class="bd-row">
          <span><a href="/admin/bookings.php?ref=<?= urlencode($b['booking_ref']) ?>" style="color:#2563EB;font-weight:700"><?= htmlspecialchars($b['booking_ref']) ?></a></span>
          <span><?= htmlspecialchars($b['item_name'] ?? '-') ?></span>
          <span>₹<?= number_format($b['total_amount']) ?></span>
          <span class="status-pill <?= $b['booking_status'] ?>"><?= ucfirst($b['booking_status']) ?></span>
        </div>
        <?php endforeach; else: ?>
        <p style="color:#94A3B8;font-size:.875rem;padding:.5rem 0">No bookings yet.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- CUSTOMERS LIST -->
  <div class="page-head">
    <h1>Customers <span style="font-size:1rem;font-weight:400;color:#94A3B8">(<?= $total ?>)</span></h1>
  </div>
  <div class="search-toolbar">
    <form method="GET" class="stb-form">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, email, phone..." class="stb-input">
      <button type="submit" class="stb-btn">Search</button>
    </form>
    <span class="total-count"><?= $total ?> total customers</span>
  </div>
  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>City</th><th>Wallet</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
          <tr>
            <td><?= $c['id'] ?></td>
            <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
            <td><?= htmlspecialchars($c['email']) ?></td>
            <td><?= htmlspecialchars($c['phone'] ?? '-') ?></td>
            <td><?= htmlspecialchars($c['city'] ?? '-') ?></td>
            <td>₹<?= number_format($c['wallet_balance']) ?></td>
            <td><span class="status-pill <?= $c['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= ucfirst($c['status']) ?></span></td>
            <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
            <td><a href="?id=<?= $c['id'] ?>" class="btn-action">View</a></td>
          </tr>
          <?php endforeach; if (!$customers): ?>
          <tr><td colspan="9" style="text-align:center;color:#94A3B8;padding:2rem">No customers registered yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($tp > 1): ?>
    <div class="pagination" style="padding:1rem">
      <?php for ($i=1;$i<=$tp;$i++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i===$pg?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  </div>
</div>
</body></html>
