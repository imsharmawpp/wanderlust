<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$view_ref = sanitize($_GET['ref'] ?? '');
$status_f = sanitize($_GET['status'] ?? '');
$search   = sanitize($_GET['q'] ?? '');
$type_f   = sanitize($_GET['type'] ?? '');
$pg = max(1,(int)($_GET['page']??1)); $per=20; $offset=($pg-1)*$per;

/* Update booking status */
if (isPost() && !empty($_POST['update_status'])) {
    $bid = (int)$_POST['booking_id'];
    $bs  = sanitize($_POST['booking_status'] ?? '');
    $ps  = sanitize($_POST['payment_status'] ?? '');
    $note= sanitize($_POST['note'] ?? '');
    if ($bid) {
        db()->prepare("UPDATE bookings SET booking_status=?, payment_status=? WHERE id=?")->execute([$bs, $ps, $bid]);
        if ($note) db()->prepare("UPDATE bookings SET notes=CONCAT(COALESCE(notes,''),'\n[".date('d/m/Y H:i')."] ',?) WHERE id=?")->execute([$note,$bid]);
    }
    redirect("/admin/bookings.php?ref={$_POST['ref']}&msg=updated");
}

/* Single booking view */
$booking = null;
if ($view_ref) {
    $s = db()->prepare("SELECT b.*, COALESCE(p.name,h.name) AS item_name, p.main_image AS pkg_img FROM bookings b LEFT JOIN packages p ON b.package_id=p.id LEFT JOIN hotels h ON b.hotel_id=h.id WHERE b.booking_ref=?");
    $s->execute([$view_ref]); $booking = $s->fetch();
    if ($booking) {
        $travellers = db()->prepare("SELECT * FROM booking_travellers WHERE booking_id=? ORDER BY type,id"); $travellers->execute([$booking['id']]); $travellers=$travellers->fetchAll();
        $payments   = db()->prepare("SELECT * FROM payments WHERE booking_id=? ORDER BY created_at DESC"); $payments->execute([$booking['id']]); $payments=$payments->fetchAll();
    }
}

/* List */
$w=['1=1'];$p=[];
if($search){$w[]='(b.booking_ref LIKE ? OR b.lead_name LIKE ? OR b.lead_phone LIKE ?)';$p[]="%$search%";$p[]="%$search%";$p[]="%$search%";}
if($status_f){$w[]='b.booking_status=?';$p[]=$status_f;}
if($type_f){$w[]='b.booking_type=?';$p[]=$type_f;}
$where='WHERE '.implode(' AND ',$w);
$cnt=db()->prepare("SELECT COUNT(*) FROM bookings b $where");$cnt->execute($p);$total=(int)$cnt->fetchColumn();$tp=ceil($total/$per);
$stmt=db()->prepare("SELECT b.*, COALESCE(p.name,h.name) AS item_name FROM bookings b LEFT JOIN packages p ON b.package_id=p.id LEFT JOIN hotels h ON b.hotel_id=h.id $where ORDER BY b.created_at DESC LIMIT $per OFFSET $offset");
$stmt->execute($p);$bookings=$stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Bookings | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if($booking): ?>
  <!-- BOOKING DETAIL VIEW -->
  <div class="page-head">
    <h1>Booking: <?= htmlspecialchars($booking['booking_ref']) ?></h1>
    <a href="/admin/bookings.php" class="btn-back">← All Bookings</a>
  </div>
  <?php if(($_GET['msg']??'')==='updated'): ?><div class="alert-success">✅ Status updated!</div><?php endif; ?>

  <div class="booking-detail-grid">
    <div>
      <!-- Summary card -->
      <div class="bd-card">
        <h3>Booking Summary</h3>
        <div class="bd-row"><span>Ref</span><strong><?= htmlspecialchars($booking['booking_ref']) ?></strong></div>
        <div class="bd-row"><span>Type</span><span><?= ucfirst($booking['booking_type']) ?></span></div>
        <div class="bd-row"><span>Package/Hotel</span><span><?= htmlspecialchars($booking['item_name']??'-') ?></span></div>
        <div class="bd-row"><span>Travel Date</span><span><?= $booking['travel_date']?date('d M Y',strtotime($booking['travel_date'])):'-' ?></span></div>
        <div class="bd-row"><span>Pax</span><span><?= $booking['num_adults'] ?> adults, <?= $booking['num_children'] ?> children</span></div>
        <div class="bd-row"><span>Base Amount</span><span>₹<?= number_format($booking['base_amount']) ?></span></div>
        <div class="bd-row"><span>GST</span><span>₹<?= number_format($booking['gst_amount']) ?></span></div>
        <div class="bd-row"><span>Total</span><strong>₹<?= number_format($booking['total_amount']) ?></strong></div>
        <div class="bd-row"><span>Paid</span><strong style="color:#16A34A">₹<?= number_format($booking['paid_amount']) ?></strong></div>
        <div class="bd-row"><span>Due</span><strong style="color:#DC2626">₹<?= number_format($booking['due_amount']) ?></strong></div>
        <div class="bd-row"><span>Booking Status</span><span class="status-pill <?= $booking['booking_status'] ?>"><?= ucfirst($booking['booking_status']) ?></span></div>
        <div class="bd-row"><span>Payment Status</span><span class="status-pill <?= $booking['payment_status'] ?>"><?= ucfirst($booking['payment_status']) ?></span></div>
        <div class="bd-row"><span>Source</span><span><?= htmlspecialchars($booking['source']) ?></span></div>
        <div class="bd-row"><span>Booked On</span><span><?= date('d M Y H:i',strtotime($booking['created_at'])) ?></span></div>
      </div>

      <!-- Lead info -->
      <div class="bd-card" style="margin-top:16px">
        <h3>Lead Contact</h3>
        <div class="bd-row"><span>Name</span><strong><?= htmlspecialchars($booking['lead_name']) ?></strong></div>
        <div class="bd-row"><span>Email</span><a href="mailto:<?= htmlspecialchars($booking['lead_email']) ?>"><?= htmlspecialchars($booking['lead_email']) ?></a></div>
        <div class="bd-row"><span>Phone</span>
          <span>
            <a href="tel:<?= htmlspecialchars($booking['lead_phone']) ?>"><?= htmlspecialchars($booking['lead_phone']) ?></a>
            &nbsp;<a href="https://wa.me/91<?= preg_replace('/\D/','',$booking['lead_phone']) ?>" target="_blank" class="btn-whatsapp" style="font-size:.75rem">WhatsApp</a>
          </span>
        </div>
        <?php if($booking['special_requests']): ?>
        <div class="bd-row"><span>Special Requests</span><span><?= htmlspecialchars($booking['special_requests']) ?></span></div>
        <?php endif; ?>
      </div>
    </div>

    <div>
      <!-- Update status -->
      <div class="bd-card">
        <h3>Update Status</h3>
        <form method="POST">
          <input type="hidden" name="update_status" value="1">
          <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
          <input type="hidden" name="ref" value="<?= htmlspecialchars($view_ref) ?>">
          <div class="af-field" style="margin-bottom:12px"><label>Booking Status</label>
            <select name="booking_status">
              <?php foreach(['pending','confirmed','cancelled','completed'] as $s): ?>
              <option value="<?= $s ?>" <?= $booking['booking_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="af-field" style="margin-bottom:12px"><label>Payment Status</label>
            <select name="payment_status">
              <?php foreach(['pending','partial','paid','refunded','failed'] as $s): ?>
              <option value="<?= $s ?>" <?= $booking['payment_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="af-field" style="margin-bottom:12px"><label>Add Internal Note</label>
            <textarea name="note" rows="2" placeholder="e.g. Called customer, payment confirmed..."></textarea>
          </div>
          <button type="submit" class="btn-save-pkg" style="width:100%">Update</button>
        </form>
      </div>

      <!-- Travellers -->
      <?php if($travellers): ?>
      <div class="bd-card" style="margin-top:16px">
        <h3>Travellers (<?= count($travellers) ?>)</h3>
        <?php foreach($travellers as $t): ?>
        <div class="bd-row">
          <span><span class="tr-badge <?= $t['type'] ?>"><?= ucfirst($t['type']) ?></span></span>
          <span><?= htmlspecialchars("{$t['title']} {$t['first_name']} {$t['last_name']}") ?><?= $t['dob']?" · DOB: ".date('d/m/Y',strtotime($t['dob'])):'' ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Payments -->
      <?php if($payments): ?>
      <div class="bd-card" style="margin-top:16px">
        <h3>Payment History</h3>
        <?php foreach($payments as $pay): ?>
        <div class="bd-row">
          <span><?= date('d M H:i',strtotime($pay['created_at'])) ?></span>
          <span>₹<?= number_format($pay['amount']) ?> via <?= $pay['gateway'] ?></span>
          <span class="status-pill <?= $pay['status'] ?>"><?= ucfirst($pay['status']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Notes -->
      <?php if($booking['notes']): ?>
      <div class="bd-card" style="margin-top:16px">
        <h3>Notes</h3>
        <pre style="font-size:.8rem;color:#475569;white-space:pre-wrap"><?= htmlspecialchars($booking['notes']) ?></pre>
      </div>
      <?php endif; ?>

      <!-- Quick Actions -->
      <div class="bd-card" style="margin-top:16px">
        <h3>Quick Actions</h3>
        <div style="display:flex;flex-direction:column;gap:8px">
          <a href="/booking-invoice.php?ref=<?= urlencode($view_ref) ?>" target="_blank" class="btn-action">📄 Download Invoice</a>
          <a href="mailto:<?= htmlspecialchars($booking['lead_email']) ?>?subject=Your Booking <?= urlencode($view_ref) ?>" class="btn-action">✉️ Email Customer</a>
          <a href="https://wa.me/91<?= preg_replace('/\D/','',$booking['lead_phone']) ?>?text=Hello+<?= urlencode($booking['lead_name']) ?>+regarding+your+booking+<?= urlencode($view_ref) ?>" target="_blank" class="btn-whatsapp">💬 WhatsApp</a>
        </div>
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- LIST -->
  <div class="page-head"><h1>All Bookings <span style="font-size:1rem;font-weight:400;color:#94A3B8">(<?= $total ?>)</span></h1></div>
  <div class="search-toolbar">
    <form method="GET" class="stb-form">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Ref, name, phone..." class="stb-input">
      <select name="status" class="stb-select" onchange="this.form.submit()">
        <option value="">All Status</option>
        <?php foreach(['pending','confirmed','cancelled','completed'] as $s): ?>
        <option value="<?= $s ?>" <?= $status_f===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="type" class="stb-select" onchange="this.form.submit()">
        <option value="">All Types</option>
        <option value="package" <?= $type_f==='package'?'selected':'' ?>>Package</option>
        <option value="hotel" <?= $type_f==='hotel'?'selected':'' ?>>Hotel</option>
      </select>
      <button type="submit" class="stb-btn">Filter</button>
    </form>
  </div>
  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Ref</th><th>Customer</th><th>Package/Hotel</th><th>Travel Date</th><th>Amount</th><th>Paid</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($bookings as $b): ?>
          <tr>
            <td><strong><?= htmlspecialchars($b['booking_ref']) ?></strong><small><?= date('d/m/Y',strtotime($b['created_at'])) ?></small></td>
            <td><strong><?= htmlspecialchars($b['lead_name']) ?></strong><small><?= htmlspecialchars($b['lead_phone']) ?></small></td>
            <td><?= htmlspecialchars($b['item_name']??'-') ?></td>
            <td><?= $b['travel_date']?date('d M Y',strtotime($b['travel_date'])):'-' ?></td>
            <td>₹<?= number_format($b['total_amount']) ?></td>
            <td>₹<?= number_format($b['paid_amount']) ?></td>
            <td><span class="status-pill <?= $b['payment_status'] ?>"><?= ucfirst($b['payment_status']) ?></span></td>
            <td><span class="status-pill <?= $b['booking_status'] ?>"><?= ucfirst($b['booking_status']) ?></span></td>
            <td><a href="?ref=<?= urlencode($b['booking_ref']) ?>" class="btn-action">View</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if($tp>1): ?>
    <div class="pagination" style="padding:1rem">
      <?php for($i=1;$i<=$tp;$i++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i===$pg?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  </div>
</div>
</body></html>
