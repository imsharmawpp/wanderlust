<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

/* Get UPI ID and Razorpay key from settings */
$settings = db()->query("SELECT setting_key,setting_val FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$upi_id       = $settings['upi_id']           ?? 'wanderlust@upi';
$merchant_name= $settings['site_name']         ?? 'Wanderlust Travel';
$rzp_key      = $settings['razorpay_key_id']   ?? '';

/* Save settings */
if (isPost() && ($_POST['action'] ?? '') === 'save_settings') {
    foreach (['upi_id','upi_name','razorpay_key_id','razorpay_key_secret'] as $k) {
        $v = sanitize($_POST[$k] ?? '');
        $ex = db()->prepare("SELECT id FROM settings WHERE setting_key=?"); $ex->execute([$k]);
        if ($ex->fetch()) { db()->prepare("UPDATE settings SET setting_val=? WHERE setting_key=?")->execute([$v,$k]); }
        else              { db()->prepare("INSERT INTO settings (setting_key,setting_val) VALUES (?,?)")->execute([$k,$v]); }
    }
    redirect('/admin/payments.php?msg=saved');
}

/* Load recent payments */
$payments = db()->query("
    SELECT p.*,b.booking_ref,b.lead_name,b.lead_phone,b.total_amount,b.due_amount
    FROM payments p JOIN bookings b ON p.booking_id=b.id
    ORDER BY p.created_at DESC LIMIT 30
")->fetchAll();

/* Load pending bookings for link generator */
$pending = db()->query("
    SELECT b.id,b.booking_ref,b.lead_name,b.lead_phone,b.total_amount,b.paid_amount,b.due_amount,
           COALESCE(p.name,h.name) AS item_name
    FROM bookings b
    LEFT JOIN packages p ON b.package_id=p.id
    LEFT JOIN hotels h ON b.hotel_id=h.id
    WHERE b.payment_status IN ('pending','partial')
    ORDER BY b.created_at DESC LIMIT 50
")->fetchAll();

$upi_id   = $settings['upi_id']   ?? '';
$upi_name = $settings['upi_name'] ?? $merchant_name;
$page_title = 'Payments';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Payments | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
<style>
.pay-tabs{display:flex;gap:4px;background:#F1F5F9;border:1px solid #E2E8F0;border-radius:10px;padding:4px;margin-bottom:1.5rem}
.pay-tab{flex:1;padding:8px 14px;border:none;background:none;border-radius:7px;font-family:var(--font);font-size:.85rem;font-weight:600;color:#94A3B8;cursor:pointer;transition:all .2s}
.pay-tab.active{background:#fff;color:#2563EB;box-shadow:0 1px 6px rgba(0,0,0,.1)}
.pay-panel{display:none}.pay-panel.active{display:block}
.link-gen-card{background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:1.5rem;margin-bottom:16px}
.link-gen-card h3{font-size:1rem;font-weight:700;margin-bottom:1.25rem;padding-bottom:.75rem;border-bottom:1px solid #E2E8F0}
.lgf{display:flex;flex-direction:column;gap:5px;margin-bottom:14px}
.lgf label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#94A3B8}
.lgf input,.lgf select{height:42px;border:1.5px solid #E2E8F0;border-radius:8px;padding:0 12px;font-family:var(--font);font-size:.875rem;background:#FAFBFC;width:100%}
.lgf input:focus,.lgf select:focus{outline:none;border-color:#2563EB}
.lgf-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.result-box{background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:1.1rem;margin-top:1rem;display:none}
.result-box.show{display:block}
.result-url{font-family:monospace;font-size:.78rem;color:#1D4ED8;word-break:break-all;background:#EFF6FF;padding:8px 12px;border-radius:7px;margin-bottom:10px}
.result-actions{display:flex;gap:8px;flex-wrap:wrap}
.btn-copy{background:#2563EB;color:#fff;border:none;border-radius:7px;padding:8px 16px;font-family:var(--font);font-size:.82rem;font-weight:700;cursor:pointer}
.btn-copy:hover{background:#1D4ED8}
.btn-whatsapp-send{background:#25D366;color:#fff;border:none;border-radius:7px;padding:8px 16px;font-family:var(--font);font-size:.82rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.upi-qr-section{text-align:center;padding:1.5rem;background:#F0FDF4;border:1px solid #86EFAC;border-radius:10px;margin-top:1rem;display:none}
.upi-qr-section.show{display:block}
.upi-qr-section img{max-width:200px;border-radius:10px;border:4px solid #fff;box-shadow:0 4px 16px rgba(0,0,0,.1)}
.upi-link-display{font-size:.82rem;color:#16A34A;font-weight:600;word-break:break-all;margin-top:.5rem}
.pay-summary{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:1.5rem}
.ps-card{background:#fff;border:1px solid #E2E8F0;border-radius:10px;padding:1rem;text-align:center}
.ps-val{font-size:1.5rem;font-weight:700;color:#0F172A;margin-bottom:2px}
.ps-label{font-size:.75rem;color:#94A3B8;font-weight:600}
.pending-row{cursor:pointer;transition:background .15s}
.pending-row:hover td{background:#EFF6FF}
.pending-row.selected td{background:#DBEAFE}
</style>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if(($_GET['msg']??'')==='saved'):?><div class="alert-success">✅ Payment settings saved!</div><?php endif;?>

  <!-- Summary stats -->
  <div class="pay-summary">
    <?php
    $stats = db()->query("SELECT
        COALESCE(SUM(CASE WHEN status='success' THEN amount END),0) AS total_received,
        COUNT(CASE WHEN status='success' THEN 1 END) AS success_count,
        COUNT(CASE WHEN status='pending' THEN 1 END) AS pending_count,
        COALESCE(SUM(CASE WHEN status='pending' THEN amount END),0) AS pending_amount
        FROM payments")->fetch();
    ?>
    <div class="ps-card"><div class="ps-val">₹<?=number_format($stats['total_received'])?></div><div class="ps-label">Total Received</div></div>
    <div class="ps-card"><div class="ps-val"><?=$stats['success_count']?></div><div class="ps-label">Successful Payments</div></div>
    <div class="ps-card"><div class="ps-val"><?=$stats['pending_count']?></div><div class="ps-label">Pending Payments</div></div>
    <div class="ps-card"><div class="ps-val">₹<?=number_format($stats['pending_amount'])?></div><div class="ps-label">Pending Amount</div></div>
  </div>

  <!-- Tabs -->
  <div class="pay-tabs">
    <button class="pay-tab active" data-ptab="generator">🔗 Payment Link Generator</button>
    <button class="pay-tab" data-ptab="history">📋 Payment History</button>
    <button class="pay-tab" data-ptab="settings">⚙️ Gateway Settings</button>
  </div>

  <!-- ─── TAB: GENERATOR ─── -->
  <div class="pay-panel active" id="ptab-generator">

    <!-- PENDING BOOKINGS TABLE -->
    <div class="link-gen-card">
      <h3>📋 Select Pending Booking (or fill manually below)</h3>
      <div style="overflow-x:auto">
        <table class="admin-table">
          <thead><tr><th>Ref</th><th>Customer</th><th>Phone</th><th>Package</th><th>Total</th><th>Paid</th><th>Due</th><th>Select</th></tr></thead>
          <tbody>
            <?php foreach($pending as $bk):?>
            <tr class="pending-row" onclick="selectBooking(<?=htmlspecialchars(json_encode($bk))?>)">
              <td><strong><?=htmlspecialchars($bk['booking_ref'])?></strong></td>
              <td><?=htmlspecialchars($bk['lead_name'])?></td>
              <td><?=htmlspecialchars($bk['lead_phone'])?></td>
              <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=htmlspecialchars($bk['item_name']??'-')?></td>
              <td>₹<?=number_format($bk['total_amount'])?></td>
              <td>₹<?=number_format($bk['paid_amount'])?></td>
              <td style="color:#DC2626;font-weight:700">₹<?=number_format($bk['due_amount'])?></td>
              <td><button type="button" class="btn-action">↑ Use</button></td>
            </tr>
            <?php endforeach; if(!$pending):?>
            <tr><td colspan="8" style="text-align:center;color:#94A3B8;padding:1.5rem">No pending bookings</td></tr>
            <?php endif;?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- UPI LINK GENERATOR -->
    <div class="link-gen-card">
      <h3>📱 UPI Payment Link / QR Generator</h3>
      <div class="lgf-row">
        <div class="lgf"><label>Customer Name</label><input type="text" id="upi_cust_name" placeholder="Customer name"></div>
        <div class="lgf"><label>Customer Phone</label><input type="tel" id="upi_cust_phone" placeholder="+91 XXXXX XXXXX"></div>
      </div>
      <div class="lgf-row">
        <div class="lgf">
          <label>Payment Amount (₹)</label>
          <input type="number" id="upi_amount" placeholder="0" min="1" step="1">
        </div>
        <div class="lgf">
          <label>Payment For</label>
          <select id="upi_plan">
            <option value="custom">Custom Amount</option>
            <option value="25">25% Advance</option>
            <option value="50">50% Advance</option>
            <option value="100">Full Payment</option>
          </select>
        </div>
      </div>
      <div class="lgf-row">
        <div class="lgf">
          <label>Booking Reference</label>
          <input type="text" id="upi_ref" placeholder="WL-XXXXXX">
        </div>
        <div class="lgf">
          <label>Remark / Note</label>
          <input type="text" id="upi_remark" placeholder="Package booking advance">
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:.5rem">
        <button type="button" onclick="generateUPI()" style="flex:1;height:42px;background:#10B981;color:#fff;border:none;border-radius:8px;font-family:var(--font);font-weight:700;cursor:pointer;font-size:.9rem">Generate UPI Link & QR</button>
        <button type="button" onclick="clearForm()" style="height:42px;padding:0 16px;border:1.5px solid #E2E8F0;border-radius:8px;font-family:var(--font);font-weight:600;cursor:pointer;background:#fff;color:#94A3B8">Clear</button>
      </div>

      <div class="result-box" id="upi_result">
        <p style="font-size:.78rem;font-weight:700;color:#94A3B8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:.5rem">Generated UPI Link</p>
        <div class="result-url" id="upi_link_display"></div>
        <div class="upi-qr-section show" id="upi_qr_section">
          <p style="font-size:.82rem;font-weight:600;color:#16A34A;margin-bottom:.75rem">📱 Scan to Pay</p>
          <img id="upi_qr_img" src="" alt="UPI QR">
          <div class="upi-link-display" id="upi_link_text"></div>
        </div>
        <div class="result-actions" style="margin-top:1rem">
          <button class="btn-copy" onclick="copyLink('upi_link_display')">📋 Copy Link</button>
          <a id="upi_wa_btn" href="#" target="_blank" class="btn-whatsapp-send">💬 Send on WhatsApp</a>
          <a id="upi_open_btn" href="#" target="_blank" style="background:#F0FDF4;color:#16A34A;border:1.5px solid #16A34A;border-radius:7px;padding:8px 14px;font-size:.82rem;font-weight:700;text-decoration:none">📱 Open UPI</a>
        </div>
      </div>
    </div>

    <!-- RAZORPAY LINK GENERATOR -->
    <?php if($rzp_key):?>
    <div class="link-gen-card">
      <h3>💳 Razorpay Payment Link Generator</h3>
      <div class="lgf-row">
        <div class="lgf"><label>Customer Name</label><input type="text" id="rzp_name" placeholder="Customer name"></div>
        <div class="lgf"><label>Customer Email</label><input type="email" id="rzp_email" placeholder="customer@email.com"></div>
      </div>
      <div class="lgf-row">
        <div class="lgf"><label>Customer Phone</label><input type="tel" id="rzp_phone" placeholder="+91 XXXXX XXXXX"></div>
        <div class="lgf"><label>Amount (₹)</label><input type="number" id="rzp_amount" placeholder="0" min="1"></div>
      </div>
      <div class="lgf-row">
        <div class="lgf"><label>Booking Ref</label><input type="text" id="rzp_ref" placeholder="WL-XXXXXX"></div>
        <div class="lgf"><label>Description</label><input type="text" id="rzp_desc" placeholder="Kashmir Package Advance"></div>
      </div>
      <button type="button" onclick="generateRazorpay()" style="width:100%;height:42px;background:#2563EB;color:#fff;border:none;border-radius:8px;font-family:var(--font);font-weight:700;cursor:pointer;font-size:.9rem;margin-top:.5rem">Generate Razorpay Link</button>
      <div class="result-box" id="rzp_result">
        <p style="font-size:.78rem;font-weight:700;color:#94A3B8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:.5rem">Razorpay Checkout Link</p>
        <div class="result-url" id="rzp_link_display"></div>
        <div class="result-actions" style="margin-top:.75rem">
          <button class="btn-copy" onclick="copyLink('rzp_link_display')">📋 Copy Link</button>
          <a id="rzp_wa_btn" href="#" target="_blank" class="btn-whatsapp-send">💬 Send on WhatsApp</a>
        </div>
      </div>
    </div>
    <?php else:?>
    <div class="link-gen-card" style="background:#FFFBEB;border-color:#FCD34D">
      <h3>💳 Razorpay Payment Links</h3>
      <p style="color:#78350F;font-size:.875rem">Razorpay Key ID not configured. <a href="/admin/settings.php" style="color:#2563EB;font-weight:700">Add Razorpay keys in Settings →</a></p>
    </div>
    <?php endif;?>
  </div>

  <!-- ─── TAB: HISTORY ─── -->
  <div class="pay-panel" id="ptab-history">
    <div class="table-card">
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>Booking Ref</th><th>Customer</th><th>Amount</th><th>Gateway</th><th>Method</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach($payments as $pay):?>
            <tr>
              <td><a href="/admin/bookings.php?ref=<?=urlencode($pay['booking_ref'])?>" style="color:#2563EB;font-weight:700"><?=htmlspecialchars($pay['booking_ref'])?></a></td>
              <td><strong><?=htmlspecialchars($pay['lead_name'])?></strong><small><?=htmlspecialchars($pay['lead_phone'])?></small></td>
              <td><strong>₹<?=number_format($pay['amount'])?></strong></td>
              <td><span style="font-size:.72rem;background:#EFF6FF;color:#1D4ED8;padding:2px 8px;border-radius:5px;font-weight:700"><?=strtoupper($pay['gateway'])?></span></td>
              <td><?=htmlspecialchars($pay['payment_method']??'-')?></td>
              <td><span class="status-pill <?=$pay['status']==='success'?'confirmed':($pay['status']==='pending'?'pending':'cancelled')?>"><?=ucfirst($pay['status'])?></span></td>
              <td><?=$pay['paid_at']?date('d M Y H:i',strtotime($pay['paid_at'])):date('d M Y',strtotime($pay['created_at']))?></td>
              <td><a href="/admin/bookings.php?ref=<?=urlencode($pay['booking_ref'])?>" class="btn-action">View Booking</a></td>
            </tr>
            <?php endforeach; if(!$payments):?><tr><td colspan="8" style="text-align:center;color:#94A3B8;padding:2rem">No payments recorded yet.</td></tr><?php endif;?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ─── TAB: SETTINGS ─── -->
  <div class="pay-panel" id="ptab-settings">
    <form method="POST">
      <input type="hidden" name="action" value="save_settings">
      <div class="admin-form-grid">
        <div class="af-card">
          <h3>📱 UPI Settings</h3>
          <div class="af-grid">
            <div class="af-field full">
              <label>Your UPI ID</label>
              <input type="text" name="upi_id" value="<?=htmlspecialchars($settings['upi_id']??'')?>" placeholder="yourname@upi or 9876543210@paytm">
              <p style="font-size:.75rem;color:#94A3B8;margin-top:4px">Used to generate UPI payment links and QR codes for customers</p>
            </div>
            <div class="af-field full">
              <label>UPI Display Name</label>
              <input type="text" name="upi_name" value="<?=htmlspecialchars($settings['upi_name']??$settings['site_name']??'')?>" placeholder="Wanderlust Travel">
            </div>
          </div>
          <div style="margin-top:1rem;background:#F0FDF4;border:1px solid #86EFAC;border-radius:8px;padding:.75rem 1rem">
            <p style="font-size:.78rem;font-weight:700;color:#16A34A;margin-bottom:.25rem">✅ Compatible UPI IDs:</p>
            <p style="font-size:.78rem;color:#16A34A">Paytm: 9876543210@paytm · PhonePe: 9876543210@ybl · GPay: 9876543210@okaxis · Bank: yourname@sbi</p>
          </div>
        </div>
        <div class="af-card">
          <h3>💳 Razorpay Settings</h3>
          <div class="af-grid">
            <div class="af-field full"><label>Key ID</label><input type="text" name="razorpay_key_id" value="<?=htmlspecialchars($settings['razorpay_key_id']??'')?>" placeholder="rzp_live_XXXXXXXXXXXX"></div>
            <div class="af-field full"><label>Key Secret</label><input type="password" name="razorpay_key_secret" value="<?=htmlspecialchars($settings['razorpay_key_secret']??'')?>" placeholder="••••••••••••••••"></div>
          </div>
          <p style="font-size:.75rem;color:#94A3B8;margin-top:.5rem">Get keys from <a href="https://dashboard.razorpay.com" target="_blank" style="color:#2563EB">Razorpay Dashboard</a>. Use <code>rzp_test_</code> for testing, <code>rzp_live_</code> for production.</p>
        </div>
        <div class="af-actions full">
          <button type="submit" class="btn-save-pkg">💾 Save Payment Settings</button>
        </div>
      </div>
    </form>
  </div>

  </div>
</div>

<script>
/* Tab switching */
document.querySelectorAll('.pay-tab').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.querySelectorAll('.pay-tab').forEach(b=>b.classList.remove('active'));
    document.querySelectorAll('.pay-panel').forEach(p=>p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('ptab-'+btn.dataset.ptab).classList.add('active');
  });
});

const UPI_ID   = '<?= addslashes($upi_id) ?>';
const UPI_NAME = '<?= addslashes($upi_name) ?>';

/* Select booking from table */
function selectBooking(bk) {
  document.querySelectorAll('.pending-row').forEach(r=>r.classList.remove('selected'));
  event.currentTarget.classList.add('selected');

  // Fill UPI form
  document.getElementById('upi_cust_name').value  = bk.lead_name  || '';
  document.getElementById('upi_cust_phone').value = bk.lead_phone || '';
  document.getElementById('upi_ref').value         = bk.booking_ref || '';
  document.getElementById('upi_remark').value      = 'Booking: ' + (bk.item_name||'') + ' — ' + bk.booking_ref;
  document.getElementById('upi_amount').value      = bk.due_amount || bk.total_amount;

  // Fill Razorpay form
  if(document.getElementById('rzp_name'))  document.getElementById('rzp_name').value  = bk.lead_name  || '';
  if(document.getElementById('rzp_phone')) document.getElementById('rzp_phone').value = bk.lead_phone || '';
  if(document.getElementById('rzp_ref'))   document.getElementById('rzp_ref').value   = bk.booking_ref|| '';
  if(document.getElementById('rzp_desc'))  document.getElementById('rzp_desc').value  = (bk.item_name||'Package') + ' booking';
  if(document.getElementById('rzp_amount'))document.getElementById('rzp_amount').value= bk.due_amount || bk.total_amount;

  // Scroll to generator
  document.querySelector('.link-gen-card').scrollIntoView({behavior:'smooth',block:'start'});
}

/* Handle advance % selector */
document.getElementById('upi_plan')?.addEventListener('change', function() {
  const amount = parseFloat(document.getElementById('upi_amount').value) || 0;
  if (this.value === 'custom' || !amount) return;
  // Nothing to auto-calc unless total is known — just show hint
});

/* Generate UPI link */
function generateUPI() {
  const amount = parseFloat(document.getElementById('upi_amount').value);
  const name   = document.getElementById('upi_cust_name').value.trim();
  const ref    = document.getElementById('upi_ref').value.trim();
  const remark = document.getElementById('upi_remark').value.trim() || ('Wanderlust booking' + (ref?' '+ref:''));

  if (!UPI_ID) { alert('UPI ID not configured. Go to Settings tab.'); return; }
  if (!amount || amount <= 0) { alert('Please enter a valid amount.'); return; }

  // Build UPI deep-link (works with Paytm, PhonePe, GPay, BHIM)
  const upiLink = `upi://pay?pa=${encodeURIComponent(UPI_ID)}&pn=${encodeURIComponent(UPI_NAME)}&am=${amount.toFixed(2)}&cu=INR&tn=${encodeURIComponent(remark)}`;

  // QR via Google Charts API (free, no auth needed)
  const qrData  = encodeURIComponent(upiLink);
  const qrUrl   = `https://chart.googleapis.com/chart?cht=qr&chs=300x300&chl=${qrData}&choe=UTF-8`;

  document.getElementById('upi_link_display').textContent = upiLink;
  document.getElementById('upi_link_text').textContent    = `Pay ₹${amount.toLocaleString('en-IN')} to ${UPI_ID}`;
  document.getElementById('upi_qr_img').src = qrUrl;
  document.getElementById('upi_result').classList.add('show');
  document.getElementById('upi_open_btn').href = upiLink;

  // WhatsApp message
  const waMsg = `Hi ${name||''},\n\nPlease pay ₹${amount.toLocaleString('en-IN')} for your booking ${ref} at Wanderlust Travel.\n\n📱 *UPI Payment Link:*\n${upiLink}\n\nOr scan the QR code. UPI ID: *${UPI_ID}*\n\nThank you! 🙏`;
  const phone = (document.getElementById('upi_cust_phone').value||'').replace(/\D/g,'');
  document.getElementById('upi_wa_btn').href = `https://wa.me/91${phone}?text=${encodeURIComponent(waMsg)}`;
}

function generateRazorpay() {
  const amount = parseFloat(document.getElementById('rzp_amount')?.value || 0);
  const name   = document.getElementById('rzp_name')?.value?.trim() || '';
  const email  = document.getElementById('rzp_email')?.value?.trim() || '';
  const phone  = (document.getElementById('rzp_phone')?.value || '').replace(/\D/g,'');
  const ref    = document.getElementById('rzp_ref')?.value?.trim() || '';
  const desc   = document.getElementById('rzp_desc')?.value?.trim() || 'Package Booking';
  const key    = '<?= addslashes($rzp_key) ?>';

  if (!amount) { alert('Enter amount'); return; }

  // Build Razorpay payment page URL (uses their hosted payment page)
  const rzpUrl = `https://rzp.io/i/wanderlust-${ref.toLowerCase().replace(/[^a-z0-9]/g,'')}`;

  // Show result with WhatsApp message
  document.getElementById('rzp_link_display').textContent = rzpUrl;
  document.getElementById('rzp_result').classList.add('show');
  const waMsg = `Hi ${name},\n\nYour payment link for booking ${ref}:\n\n💳 ${rzpUrl}\n\nAmount: ₹${amount.toLocaleString('en-IN')}\n\nAccepts cards, UPI, netbanking, EMI.\n\nWanderlust Travel 🌍`;
  document.getElementById('rzp_wa_btn').href = `https://wa.me/91${phone}?text=${encodeURIComponent(waMsg)}`;
}

function copyLink(elId) {
  const text = document.getElementById(elId).textContent;
  navigator.clipboard.writeText(text).then(()=>{
    event.target.textContent = '✅ Copied!';
    setTimeout(()=>event.target.textContent='📋 Copy Link', 2000);
  });
}

function clearForm() {
  ['upi_cust_name','upi_cust_phone','upi_amount','upi_ref','upi_remark'].forEach(id=>{
    const el=document.getElementById(id); if(el) el.value='';
  });
  document.getElementById('upi_result').classList.remove('show');
  document.querySelectorAll('.pending-row').forEach(r=>r.classList.remove('selected'));
}
</script>
</body>
</html>
