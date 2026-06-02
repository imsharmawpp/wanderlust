<?php
require_once __DIR__ . '/config/db.php';
$ref = sanitize($_GET['ref'] ?? '');
if (!$ref) { header('Location: /'); exit; }

$stmt = db()->prepare("SELECT b.*, p.name AS pkg_name, p.nights, p.days, h.name AS hotel_name, d.name AS dest_name
    FROM bookings b
    LEFT JOIN packages p ON b.package_id = p.id
    LEFT JOIN hotels h   ON b.hotel_id   = h.id
    LEFT JOIN destinations d ON p.destination_id = d.id
    WHERE b.booking_ref = ?");
$stmt->execute([$ref]); $b = $stmt->fetch();
if (!$b) { header('Location: /'); exit; }

$travellers = db()->prepare("SELECT * FROM booking_travellers WHERE booking_id=? ORDER BY type,id");
$travellers->execute([$b['id']]); $travellers = $travellers->fetchAll();

// Get or create GST invoice number
$inv = db()->prepare("SELECT invoice_no FROM gst_invoices WHERE booking_id=?");
$inv->execute([$b['id']]); $inv_row = $inv->fetch();
if (!$inv_row) {
    $inv_no = 'WL-INV-' . date('Y') . '-' . str_pad($b['id'], 5, '0', STR_PAD_LEFT);
    db()->prepare("INSERT IGNORE INTO gst_invoices (invoice_no,booking_id,invoice_date,customer_name,taxable_amount,cgst,sgst,igst,total_amount) VALUES (?,?,NOW(),?,?,?,?,?,?)")
       ->execute([$inv_no, $b['id'], $b['lead_name'], $b['base_amount'], round($b['gst_amount']/2), round($b['gst_amount']/2), 0, $b['total_amount']]);
    $inv_no_display = $inv_no;
} else {
    $inv_no_display = $inv_row['invoice_no'];
}

$settings = db()->query("SELECT setting_key,setting_val FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$g = fn($k) => $settings[$k] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Invoice <?= htmlspecialchars($inv_no_display) ?> | Wanderlust</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',sans-serif;background:#F8FAFC;color:#0F172A;padding:40px 24px}
.invoice-wrap{max-width:800px;margin:0 auto}
.print-btn{display:flex;justify-content:flex-end;gap:10px;margin-bottom:16px}
.print-btn button,.print-btn a{height:38px;padding:0 18px;border-radius:8px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.85rem;font-weight:600;cursor:pointer;border:none;text-decoration:none;display:flex;align-items:center}
.btn-print{background:#0F172A;color:#fff}
.btn-download{background:#2563EB;color:#fff}
.invoice-card{background:#fff;border:1px solid #E2E8F0;border-radius:16px;overflow:hidden}
.inv-header{background:#0F172A;padding:2rem;display:flex;justify-content:space-between;align-items:flex-start}
.inv-logo{display:flex;align-items:center;gap:10px}
.inv-logo span{font-size:1.3rem;font-weight:700;color:#fff}
.inv-logo small{display:block;font-size:.75rem;color:#64748B}
.inv-title{text-align:right}
.inv-title h1{font-size:2rem;font-weight:700;color:#fff;letter-spacing:.05em}
.inv-title p{font-size:.8rem;color:#64748B}
.inv-body{padding:2rem}
.inv-meta{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:2rem;padding-bottom:1.5rem;border-bottom:1px solid #E2E8F0}
.im-block h4{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#94A3B8;margin-bottom:.75rem}
.im-block p{font-size:.875rem;color:#0F172A;line-height:1.7}
.im-block strong{font-weight:700}
.inv-table{width:100%;border-collapse:collapse;margin-bottom:1.5rem}
.inv-table thead{background:#F8FAFC}
.inv-table th{padding:10px 14px;text-align:left;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#94A3B8;border-bottom:2px solid #E2E8F0}
.inv-table td{padding:12px 14px;border-bottom:1px solid #F1F5F9;font-size:.875rem}
.inv-total{display:flex;justify-content:flex-end}
.inv-total-box{width:300px}
.it-row{display:flex;justify-content:space-between;font-size:.875rem;padding:6px 0;border-bottom:1px solid #F8FAFC}
.it-row.final{font-size:1.05rem;font-weight:700;padding-top:12px;border-bottom:none;border-top:2px solid #0F172A;margin-top:6px}
.inv-footer{background:#F8FAFC;padding:1.5rem 2rem;border-top:1px solid #E2E8F0;display:grid;grid-template-columns:1fr 1fr;gap:24px}
.if-block{font-size:.8rem;color:#475569;line-height:1.7}
.if-block strong{color:#0F172A;display:block;margin-bottom:.25rem}
.inv-stamp{text-align:right}
.paid-stamp{display:inline-block;border:3px solid #16A34A;color:#16A34A;font-size:1.2rem;font-weight:900;padding:8px 20px;border-radius:8px;letter-spacing:.1em;transform:rotate(-8deg);margin-top:12px}
@media print{
  body{background:#fff;padding:0}
  .print-btn{display:none}
  .invoice-card{border:none;border-radius:0;box-shadow:none}
}
</style>
</head>
<body>
<div class="invoice-wrap">
  <div class="print-btn">
    <button class="btn-print" onclick="window.print()">🖨️ Print</button>
    <a href="#" class="btn-download" onclick="window.print();return false">⬇ Save PDF</a>
    <a href="/booking-confirm.php?ref=<?= urlencode($ref) ?>" style="background:#F8FAFC;color:#475569;border:1px solid #E2E8F0" class="btn-download">← Back to Booking</a>
  </div>

  <div class="invoice-card">
    <!-- Header -->
    <div class="inv-header">
      <div class="inv-logo">
        <svg width="36" height="36" viewBox="0 0 28 28" fill="none"><circle cx="14" cy="14" r="14" fill="#2563EB"/><path d="M7 14c0-3.866 3.134-7 7-7s7 3.134 7 7" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="14" cy="19" r="1.5" fill="#fff"/></svg>
        <div>
          <span><?= htmlspecialchars($g('site_name') ?: 'Wanderlust Travel') ?></span>
          <small>GST: <?= htmlspecialchars($g('gst_number') ?: '07AABCW1234A1Z5') ?></small>
        </div>
      </div>
      <div class="inv-title">
        <h1>TAX INVOICE</h1>
        <p style="color:#60A5FA;font-weight:700"><?= htmlspecialchars($inv_no_display) ?></p>
        <p>Date: <?= date('d M Y') ?></p>
      </div>
    </div>

    <div class="inv-body">
      <!-- Billed from / to -->
      <div class="inv-meta">
        <div class="im-block">
          <h4>From (Supplier)</h4>
          <p>
            <strong><?= htmlspecialchars($g('site_name') ?: 'Wanderlust Travel Pvt. Ltd.') ?></strong>
            <?= htmlspecialchars($g('site_address') ?: 'Connaught Place, New Delhi - 110001') ?><br>
            📞 <?= htmlspecialchars($g('site_phone') ?: '+91 98765 43210') ?><br>
            ✉ <?= htmlspecialchars($g('site_email') ?: 'hello@wanderlust.in') ?><br>
            GST: <?= htmlspecialchars($g('gst_number') ?: '07AABCW1234A1Z5') ?>
          </p>
        </div>
        <div class="im-block">
          <h4>Bill To (Customer)</h4>
          <p>
            <strong><?= htmlspecialchars($b['lead_name']) ?></strong>
            <?= htmlspecialchars($b['lead_address'] ?: '') ?><br>
            📞 <?= htmlspecialchars($b['lead_phone']) ?><br>
            ✉ <?= htmlspecialchars($b['lead_email']) ?>
          </p>
        </div>
        <div class="im-block">
          <h4>Booking Details</h4>
          <p>
            <strong>Ref: <?= htmlspecialchars($b['booking_ref']) ?></strong>
            <?= htmlspecialchars($b['pkg_name'] ?? $b['hotel_name'] ?? 'Package') ?><br>
            <?php if ($b['travel_date']): ?>Travel: <?= date('d M Y', strtotime($b['travel_date'])) ?><br><?php endif; ?>
            Pax: <?= $b['num_adults'] ?> adults<?= $b['num_children'] ? ', '.$b['num_children'].' children' : '' ?><br>
            Status: <strong><?= ucfirst($b['booking_status']) ?></strong>
          </p>
        </div>
        <div class="im-block inv-stamp">
          <h4>Payment Status</h4>
          <?php if ($b['payment_status'] === 'paid'): ?>
          <div class="paid-stamp">PAID</div>
          <?php elseif ($b['payment_status'] === 'partial'): ?>
          <div class="paid-stamp" style="color:#B45309;border-color:#B45309">PARTIAL</div>
          <?php else: ?>
          <div class="paid-stamp" style="color:#DC2626;border-color:#DC2626">PENDING</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Line items -->
      <table class="inv-table">
        <thead>
          <tr><th>#</th><th>Description</th><th>Rate</th><th>Qty</th><th>Amount</th></tr>
        </thead>
        <tbody>
          <tr>
            <td>1</td>
            <td>
              <?= htmlspecialchars($b['pkg_name'] ?? $b['hotel_name'] ?? 'Package') ?>
              <?php if ($b['nights']): ?>(<?= $b['nights'] ?>N/<?= $b['days'] ?>D)<?php endif; ?>
              <?php if ($b['dest_name']): ?> — <?= htmlspecialchars($b['dest_name']) ?><?php endif; ?>
            </td>
            <td>₹<?= number_format($b['base_amount'] / max(1,$b['num_adults'])) ?></td>
            <td><?= $b['num_adults'] ?> adults<?= $b['num_children'] ? ' + '.$b['num_children'].' child' : '' ?></td>
            <td>₹<?= number_format($b['base_amount']) ?></td>
          </tr>
          <?php if ($b['addon_amount'] > 0): ?>
          <tr>
            <td>2</td>
            <td>Add-on Services</td>
            <td>—</td><td>—</td>
            <td>₹<?= number_format($b['addon_amount']) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ($b['coupon_discount'] > 0): ?>
          <tr>
            <td>—</td>
            <td>Coupon Discount (<?= htmlspecialchars($b['coupon_code']) ?>)</td>
            <td>—</td><td>—</td>
            <td style="color:#16A34A">− ₹<?= number_format($b['coupon_discount']) ?></td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>

      <!-- Totals -->
      <div class="inv-total">
        <div class="inv-total-box">
          <div class="it-row"><span>Sub-total</span><span>₹<?= number_format($b['base_amount']) ?></span></div>
          <div class="it-row"><span>CGST (2.5%)</span><span>₹<?= number_format(round($b['gst_amount']/2)) ?></span></div>
          <div class="it-row"><span>SGST (2.5%)</span><span>₹<?= number_format(round($b['gst_amount']/2)) ?></span></div>
          <?php if ($b['discount_amount'] > 0): ?>
          <div class="it-row" style="color:#16A34A"><span>Discount</span><span>− ₹<?= number_format($b['discount_amount']) ?></span></div>
          <?php endif; ?>
          <div class="it-row final"><span>Total Amount</span><span>₹<?= number_format($b['total_amount']) ?></span></div>
          <div class="it-row" style="color:#16A34A"><span>Amount Paid</span><span>₹<?= number_format($b['paid_amount']) ?></span></div>
          <div class="it-row" style="color:<?= $b['due_amount']>0?'#DC2626':'#16A34A' ?>"><span>Balance Due</span><span>₹<?= number_format($b['due_amount']) ?></span></div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="inv-footer">
      <div class="if-block">
        <strong>Terms & Conditions</strong>
        · All prices inclusive of GST as applicable<br>
        · Balance payment due 7 days before travel date<br>
        · Cancellation policy as per booking terms<br>
        · This is a computer-generated invoice
      </div>
      <div class="if-block" style="text-align:right">
        <strong>For <?= htmlspecialchars($g('site_name') ?: 'Wanderlust Travel Pvt. Ltd.') ?></strong>
        <br><br><br>
        <div style="border-top:1px solid #E2E8F0;padding-top:.5rem;margin-top:.5rem">Authorised Signatory</div>
      </div>
    </div>
  </div>

  <?php if ($travellers): ?>
  <div style="background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:1.5rem;margin-top:16px">
    <h3 style="font-size:.9rem;font-weight:700;margin-bottom:1rem">Traveller Details</h3>
    <table class="inv-table">
      <thead><tr><th>#</th><th>Name</th><th>Type</th><th>Date of Birth</th></tr></thead>
      <tbody>
        <?php foreach ($travellers as $i => $t): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= htmlspecialchars("{$t['title']} {$t['first_name']} {$t['last_name']}") ?></td>
          <td><?= ucfirst($t['type']) ?></td>
          <td><?= $t['dob'] ? date('d M Y', strtotime($t['dob'])) : '-' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
</body></html>
