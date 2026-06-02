<?php
require_once dirname(__DIR__) . '/config/db.php';

if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$admin_stmt = db()->prepare("SELECT * FROM admin_users WHERE id = ? AND status = 'active'");
$admin_stmt->execute([$_SESSION['admin_id']]);
$admin_row = $admin_stmt->fetch();
if (!$admin_row) { session_destroy(); redirect('/admin/login.php'); }
$_SESSION['admin_name'] = $admin_row['name'];
$_SESSION['admin_role'] = $admin_row['role'];

$pdo = db();
$stats = [];
$stats['total_bookings']   = $pdo->query("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$stats['pending_bookings'] = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending'")->fetchColumn();
$stats['revenue_today']    = $pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM bookings WHERE DATE(created_at) = CURDATE() AND payment_status IN ('partial','paid')")->fetchColumn();
$stats['revenue_month']    = $pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM bookings WHERE MONTH(created_at) = MONTH(NOW()) AND payment_status IN ('partial','paid')")->fetchColumn();
$stats['new_leads']        = $pdo->query("SELECT COUNT(*) FROM enquiries WHERE lead_status = 'new'")->fetchColumn();
$stats['total_users']      = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$monthly_stmt = $pdo->query("
  SELECT DATE_FORMAT(created_at, '%b') AS month_label, COALESCE(SUM(paid_amount),0) AS revenue
  FROM bookings
  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    AND payment_status IN ('partial','paid')
  GROUP BY YEAR(created_at), MONTH(created_at)
  ORDER BY YEAR(created_at), MONTH(created_at)
");
$monthly = $monthly_stmt->fetchAll();

$recent_bookings = $pdo->query("
  SELECT b.booking_ref, b.lead_name, b.lead_phone, b.total_amount, b.paid_amount,
         b.booking_status, b.payment_status, b.created_at,
         COALESCE(p.name, h.name) AS item_name
  FROM bookings b
  LEFT JOIN packages p ON b.package_id = p.id
  LEFT JOIN hotels h ON b.hotel_id = h.id
  ORDER BY b.created_at DESC LIMIT 8
")->fetchAll();

$recent_leads = $pdo->query("
  SELECT id, name, phone, destination, lead_status, source, created_at
  FROM enquiries ORDER BY created_at DESC LIMIT 8
")->fetchAll();

$page_title = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard | Wanderlust Travel</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
</head>
<body class="admin-body">

<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>

<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

    <!-- KPI CARDS -->
    <div class="kpi-grid">
      <div class="kpi-card"><div class="kpi-icon blue">📋</div><div class="kpi-body"><p class="kpi-label">Today's Bookings</p><h3 class="kpi-value"><?= $stats['total_bookings'] ?></h3><p class="kpi-sub">All types</p></div></div>
      <div class="kpi-card"><div class="kpi-icon green">💰</div><div class="kpi-body"><p class="kpi-label">Revenue Today</p><h3 class="kpi-value">₹<?= number_format($stats['revenue_today']) ?></h3><p class="kpi-sub">Confirmed payments</p></div></div>
      <div class="kpi-card"><div class="kpi-icon orange">📈</div><div class="kpi-body"><p class="kpi-label">Month Revenue</p><h3 class="kpi-value">₹<?= number_format($stats['revenue_month']) ?></h3><p class="kpi-sub"><?= date('F Y') ?></p></div></div>
      <div class="kpi-card"><div class="kpi-icon red">🔥</div><div class="kpi-body"><p class="kpi-label">New Enquiries</p><h3 class="kpi-value"><?= $stats['new_leads'] ?></h3><p class="kpi-sub">Awaiting contact</p></div></div>
      <div class="kpi-card"><div class="kpi-icon purple">⏳</div><div class="kpi-body"><p class="kpi-label">Pending Bookings</p><h3 class="kpi-value"><?= $stats['pending_bookings'] ?></h3><p class="kpi-sub">Needs confirmation</p></div></div>
      <div class="kpi-card"><div class="kpi-icon teal">👥</div><div class="kpi-body"><p class="kpi-label">Total Customers</p><h3 class="kpi-value"><?= number_format($stats['total_users']) ?></h3><p class="kpi-sub">Registered users</p></div></div>
    </div>

    <!-- CHARTS -->
    <div class="charts-row">
      <div class="chart-card wide">
        <div class="card-head"><h3>Revenue Trend (Last 6 Months)</h3><a href="/admin/reports.php" class="card-link">Full Report →</a></div>
        <canvas id="revenueChart" height="200"></canvas>
      </div>
      <div class="chart-card">
        <div class="card-head"><h3>Bookings by Type</h3></div>
        <canvas id="typeChart" height="200"></canvas>
      </div>
    </div>

    <!-- RECENT BOOKINGS -->
    <div class="table-card" style="margin-bottom:16px">
      <div class="card-head"><h3>Recent Bookings</h3><a href="/admin/bookings.php" class="card-link">View All →</a></div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Ref #</th><th>Customer</th><th>Package</th><th>Amount</th><th>Paid</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($recent_bookings as $b): ?>
            <tr>
              <td><strong><?= htmlspecialchars($b['booking_ref']) ?></strong></td>
              <td><strong><?= htmlspecialchars($b['lead_name']) ?></strong><small><?= htmlspecialchars($b['lead_phone']) ?></small></td>
              <td><?= htmlspecialchars($b['item_name'] ?? '-') ?></td>
              <td>₹<?= number_format($b['total_amount']) ?></td>
              <td>₹<?= number_format($b['paid_amount']) ?></td>
              <td><span class="status-pill <?= $b['payment_status'] ?>"><?= ucfirst($b['payment_status']) ?></span></td>
              <td><span class="status-pill <?= $b['booking_status'] ?>"><?= ucfirst($b['booking_status']) ?></span></td>
              <td><a href="/admin/bookings.php?ref=<?= urlencode($b['booking_ref']) ?>" class="btn-action">View</a></td>
            </tr>
            <?php endforeach; if (!$recent_bookings): ?>
            <tr><td colspan="8" style="text-align:center;color:#94A3B8;padding:2rem">No bookings yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- RECENT LEADS -->
    <div class="table-card">
      <div class="card-head"><h3>New Enquiries</h3><a href="/admin/leads.php" class="card-link">Manage →</a></div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Name</th><th>Phone</th><th>Destination</th><th>Source</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($recent_leads as $lead): ?>
            <tr>
              <td><strong><?= htmlspecialchars($lead['name']) ?></strong></td>
              <td><?= htmlspecialchars($lead['phone']) ?></td>
              <td><?= htmlspecialchars($lead['destination'] ?: '-') ?></td>
              <td><span class="source-pill"><?= htmlspecialchars($lead['source']) ?></span></td>
              <td><span class="lead-status <?= $lead['lead_status'] ?>"><?= ucfirst(str_replace('_',' ',$lead['lead_status'])) ?></span></td>
              <td>
                <a href="/admin/leads.php?id=<?= $lead['id'] ?>" class="btn-action">View</a>
                <a href="https://wa.me/91<?= preg_replace('/\D/','',$lead['phone']) ?>" target="_blank" class="btn-whatsapp">WA</a>
              </td>
            </tr>
            <?php endforeach; if (!$recent_leads): ?>
            <tr><td colspan="6" style="text-align:center;color:#94A3B8;padding:2rem">No enquiries yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const months  = <?= json_encode(array_column($monthly, 'month_label')) ?>;
const revenue = <?= json_encode(array_map('floatval', array_column($monthly, 'revenue'))) ?>;
new Chart(document.getElementById('revenueChart'), {
  type:'bar',
  data:{ labels: months.length ? months : ['Jan','Feb','Mar','Apr','May','Jun'],
         datasets:[{ label:'Revenue (₹)', data: revenue.length ? revenue : [0,0,0,0,0,0], backgroundColor:'#2563EB', borderRadius:6 }] },
  options:{ responsive:true, plugins:{legend:{display:false}}, scales:{ y:{ticks:{callback:v=>'₹'+(v/1000).toFixed(0)+'k'}} } }
});
new Chart(document.getElementById('typeChart'), {
  type:'doughnut',
  data:{ labels:['Package','Hotel'], datasets:[{ data:[75,25], backgroundColor:['#2563EB','#10B981'], borderWidth:0 }] },
  options:{ responsive:true, plugins:{legend:{position:'bottom'}}, cutout:'65%' }
});
</script>
</body>
</html>
