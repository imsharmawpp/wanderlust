<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$period  = sanitize($_GET['period'] ?? 'month');
$from    = sanitize($_GET['from']   ?? date('Y-m-01'));
$to      = sanitize($_GET['to']     ?? date('Y-m-d'));

// Auto-set date range based on period
switch ($period) {
    case 'today':   $from = $to = date('Y-m-d'); break;
    case 'week':    $from = date('Y-m-d', strtotime('monday this week')); $to = date('Y-m-d'); break;
    case 'month':   $from = date('Y-m-01'); $to = date('Y-m-d'); break;
    case 'quarter': $from = date('Y-m-01', strtotime('-2 months')); $to = date('Y-m-d'); break;
    case 'year':    $from = date('Y-01-01'); $to = date('Y-m-d'); break;
}

// KPIs
$q = fn($sql, $p=[]) => db()->prepare($sql)->execute($p) ? db()->prepare($sql)->execute($p) : null;

$revenue = db()->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM bookings WHERE DATE(created_at) BETWEEN ? AND ? AND payment_status IN ('partial','paid')")->execute([$from,$to]) ? (function() use ($from,$to){ $s=db()->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM bookings WHERE DATE(created_at) BETWEEN ? AND ? AND payment_status IN ('partial','paid')");$s->execute([$from,$to]);return $s->fetchColumn(); })() : 0;
// Simpler approach:
$kpi = function($sql, $params=[]) {
    $s = db()->prepare($sql); $s->execute($params); return $s->fetchColumn();
};

$total_revenue   = $kpi("SELECT COALESCE(SUM(paid_amount),0) FROM bookings WHERE DATE(created_at) BETWEEN ? AND ? AND payment_status IN ('partial','paid')", [$from,$to]);
$total_bookings  = $kpi("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) BETWEEN ? AND ?", [$from,$to]);
$confirmed       = $kpi("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) BETWEEN ? AND ? AND booking_status='confirmed'", [$from,$to]);
$new_leads       = $kpi("SELECT COUNT(*) FROM enquiries WHERE DATE(created_at) BETWEEN ? AND ?", [$from,$to]);
$avg_booking_val = $total_bookings > 0 ? round($total_revenue / $total_bookings) : 0;
$conversion_rate = $new_leads > 0 ? round(($total_bookings / $new_leads) * 100, 1) : 0;

// Daily revenue chart data
$daily = db()->prepare("
    SELECT DATE(created_at) AS day, COALESCE(SUM(paid_amount),0) AS rev, COUNT(*) AS cnt
    FROM bookings WHERE DATE(created_at) BETWEEN ? AND ?
    AND payment_status IN ('partial','paid')
    GROUP BY DATE(created_at) ORDER BY day
");
$daily->execute([$from, $to]); $daily_data = $daily->fetchAll();

// Top destinations
$top_dest = db()->prepare("
    SELECT d.name, COUNT(b.id) AS cnt, COALESCE(SUM(b.paid_amount),0) AS rev
    FROM bookings b JOIN packages p ON b.package_id=p.id JOIN destinations d ON p.destination_id=d.id
    WHERE DATE(b.created_at) BETWEEN ? AND ?
    GROUP BY d.id ORDER BY rev DESC LIMIT 6
");
$top_dest->execute([$from, $to]); $top_dest = $top_dest->fetchAll();

// Lead sources
$sources = db()->prepare("SELECT source, COUNT(*) AS cnt FROM enquiries WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY source ORDER BY cnt DESC");
$sources->execute([$from, $to]); $sources = $sources->fetchAll();

// Recent transactions
$txns = db()->prepare("SELECT b.booking_ref, b.lead_name, b.paid_amount, b.payment_status, b.booking_status, b.created_at, COALESCE(p.name,h.name) AS item FROM bookings b LEFT JOIN packages p ON b.package_id=p.id LEFT JOIN hotels h ON b.hotel_id=h.id WHERE DATE(b.created_at) BETWEEN ? AND ? ORDER BY b.created_at DESC LIMIT 15");
$txns->execute([$from, $to]); $txns = $txns->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reports | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
<style>
.report-kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px}
.rk{background:#fff;border:1px solid var(--border);border-radius:12px;padding:1.25rem}
.rk-label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:6px}
.rk-val{font-size:1.8rem;font-weight:700;color:var(--text-primary);margin-bottom:2px}
.rk-sub{font-size:.78rem;color:var(--text-muted)}
.period-tabs{display:flex;gap:6px;margin-bottom:1.25rem;flex-wrap:wrap}
.ptab{font-size:.82rem;font-weight:600;padding:7px 16px;border:1.5px solid var(--border);border-radius:8px;text-decoration:none;color:var(--text-secondary);transition:all .2s;background:#fff}
.ptab.active,.ptab:hover{background:var(--blue);color:#fff;border-color:var(--blue)}
.custom-range{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:1.25rem}
.custom-range input{height:36px;border:1.5px solid var(--border);border-radius:8px;padding:0 10px;font-family:var(--font);font-size:.85rem}
.custom-range button{height:36px;padding:0 16px;background:var(--blue);color:#fff;border:none;border-radius:8px;font-family:var(--font);font-weight:600;cursor:pointer}
.report-grid{display:grid;grid-template-columns:2fr 1fr;gap:16px;margin-bottom:16px}
.rcard{background:#fff;border:1px solid var(--border);border-radius:12px;padding:1.25rem}
.rcard h3{font-size:.9rem;font-weight:700;margin-bottom:1rem;padding-bottom:.75rem;border-bottom:1px solid var(--border)}
.dest-bar{display:flex;flex-direction:column;gap:8px}
.db-row{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:center;font-size:.82rem}
.db-bar-wrap{height:6px;background:#E2E8F0;border-radius:4px;margin-top:3px}
.db-bar{height:100%;background:var(--blue);border-radius:4px}
.db-amt{font-weight:700;color:var(--text-primary);white-space:nowrap}
.source-list{display:flex;flex-direction:column;gap:6px}
.sl-row{display:flex;justify-content:space-between;font-size:.82rem;padding:5px 0;border-bottom:1px solid #F8FAFC}
.sl-row:last-child{border-bottom:none}
</style>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php $page_title = 'Reports & Analytics'; require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

    <!-- Period selector -->
    <div class="period-tabs">
      <?php foreach(['today'=>'Today','week'=>'This Week','month'=>'This Month','quarter'=>'Quarter','year'=>'Year','custom'=>'Custom'] as $k=>$l): ?>
      <a href="?period=<?= $k ?>" class="ptab <?= $period===$k?'active':'' ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($period === 'custom'): ?>
    <form method="GET" class="custom-range">
      <input type="hidden" name="period" value="custom">
      <label style="font-size:.8rem;font-weight:600">From</label>
      <input type="date" name="from" value="<?= $from ?>">
      <label style="font-size:.8rem;font-weight:600">To</label>
      <input type="date" name="to" value="<?= $to ?>">
      <button type="submit">Apply</button>
    </form>
    <?php endif; ?>
    <p style="font-size:.8rem;color:#94A3B8;margin-bottom:1.25rem">
      Showing data from <strong><?= date('d M Y', strtotime($from)) ?></strong> to <strong><?= date('d M Y', strtotime($to)) ?></strong>
    </p>

    <!-- KPIs -->
    <div class="report-kpis">
      <div class="rk"><div class="rk-label">Total Revenue</div><div class="rk-val">₹<?= number_format($total_revenue) ?></div><div class="rk-sub">Confirmed payments</div></div>
      <div class="rk"><div class="rk-label">Total Bookings</div><div class="rk-val"><?= $total_bookings ?></div><div class="rk-sub"><?= $confirmed ?> confirmed</div></div>
      <div class="rk"><div class="rk-label">Avg Booking Value</div><div class="rk-val">₹<?= number_format($avg_booking_val) ?></div><div class="rk-sub">Per booking</div></div>
      <div class="rk"><div class="rk-label">New Leads</div><div class="rk-val"><?= $new_leads ?></div><div class="rk-sub">Enquiries received</div></div>
      <div class="rk"><div class="rk-label">Lead → Booking</div><div class="rk-val"><?= $conversion_rate ?>%</div><div class="rk-sub">Conversion rate</div></div>
      <div class="rk"><div class="rk-label">Due Revenue</div><div class="rk-val">₹<?= number_format($kpi("SELECT COALESCE(SUM(due_amount),0) FROM bookings WHERE DATE(created_at) BETWEEN ? AND ?",[$from,$to])) ?></div><div class="rk-sub">Outstanding balance</div></div>
    </div>

    <!-- Charts -->
    <div class="report-grid">
      <div class="rcard">
        <h3>Daily Revenue</h3>
        <canvas id="dailyChart" height="220"></canvas>
      </div>
      <div class="rcard">
        <h3>Lead Sources</h3>
        <canvas id="sourceChart" height="220"></canvas>
      </div>
    </div>

    <!-- Top Destinations + Recent Txns -->
    <div class="report-grid">
      <div class="rcard">
        <h3>Recent Transactions</h3>
        <table class="admin-table">
          <thead><tr><th>Ref</th><th>Customer</th><th>Package</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($txns as $t): ?>
            <tr>
              <td><a href="/admin/bookings.php?ref=<?= urlencode($t['booking_ref']) ?>" style="color:#2563EB"><?= htmlspecialchars($t['booking_ref']) ?></a></td>
              <td><?= htmlspecialchars($t['lead_name']) ?></td>
              <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($t['item'] ?? '-') ?></td>
              <td>₹<?= number_format($t['paid_amount']) ?></td>
              <td><span class="status-pill <?= $t['booking_status'] ?>"><?= ucfirst($t['booking_status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="rcard">
        <h3>Top Destinations</h3>
        <?php if ($top_dest):
          $max_rev = max(array_column($top_dest, 'rev')) ?: 1; ?>
        <div class="dest-bar">
          <?php foreach ($top_dest as $d): $pct = round(($d['rev']/$max_rev)*100); ?>
          <div>
            <div class="db-row">
              <span><?= htmlspecialchars($d['name']) ?> <span style="color:#94A3B8">(<?= $d['cnt'] ?>)</span></span>
              <span class="db-amt">₹<?= number_format($d['rev']) ?></span>
            </div>
            <div class="db-bar-wrap"><div class="db-bar" style="width:<?= $pct ?>%"></div></div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><p style="color:#94A3B8;font-size:.85rem">No data for this period.</p><?php endif; ?>

        <h3 style="margin-top:1.5rem">Lead Sources</h3>
        <div class="source-list">
          <?php foreach ($sources as $src): ?>
          <div class="sl-row"><span><?= ucfirst($src['source']) ?></span><strong><?= $src['cnt'] ?></strong></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Export -->
    <div style="margin-top:1rem;display:flex;gap:10px">
      <a href="/admin/export.php?type=bookings&from=<?= $from ?>&to=<?= $to ?>" class="btn-add" style="background:#16A34A">⬇ Export Bookings CSV</a>
      <a href="/admin/export.php?type=leads&from=<?= $from ?>&to=<?= $to ?>" class="btn-add" style="background:#7C3AED">⬇ Export Leads CSV</a>
    </div>

  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const dailyLabels = <?= json_encode(array_column($daily_data, 'day')) ?>;
const dailyRevs   = <?= json_encode(array_map('floatval', array_column($daily_data, 'rev'))) ?>;
new Chart(document.getElementById('dailyChart'), {
  type: 'bar',
  data: { labels: dailyLabels, datasets: [{ label: 'Revenue', data: dailyRevs, backgroundColor: '#2563EB', borderRadius: 5 }] },
  options: { responsive:true, plugins:{legend:{display:false}}, scales:{ y:{ticks:{callback:v=>'₹'+(v/1000).toFixed(0)+'k'}}}}
});
const srcLabels = <?= json_encode(array_column($sources, 'source')) ?>;
const srcCounts = <?= json_encode(array_map('intval', array_column($sources, 'cnt'))) ?>;
new Chart(document.getElementById('sourceChart'), {
  type: 'doughnut',
  data: { labels: srcLabels, datasets: [{ data: srcCounts, backgroundColor: ['#2563EB','#16A34A','#F97316','#8B5CF6','#EC4899','#14B8A6'], borderWidth: 0 }] },
  options: { responsive:true, plugins:{legend:{position:'bottom'}}, cutout:'60%' }
});
</script>
</body></html>
