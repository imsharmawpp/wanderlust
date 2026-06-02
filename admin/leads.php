<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$view_id = (int)($_GET['id'] ?? 0);
$search  = sanitize($_GET['q'] ?? '');
$status_f= sanitize($_GET['status'] ?? '');
$pg = max(1,(int)($_GET['page']??1)); $per=25; $offset=($pg-1)*$per;

/* Update lead status */
if (isPost() && !empty($_POST['update_lead'])) {
    $lid   = (int)$_POST['lead_id'];
    $lstatus = sanitize($_POST['lead_status']??'new');
    $note  = sanitize($_POST['note']??'');
    $followup = sanitize($_POST['follow_up_date']??'') ?: null;
    $assigned = (int)($_POST['assigned_to']??0) ?: null;
    db()->prepare("UPDATE enquiries SET lead_status=?,follow_up_date=?,assigned_to=?,notes=CONCAT(COALESCE(notes,''),IF(?<>'',CONCAT('\n[".date('d/m/Y H:i')."] ',?),'')) WHERE id=?")
       ->execute([$lstatus,$followup,$assigned,$note,$note,$lid]);
    redirect("/admin/leads.php?id=$lid&msg=updated");
}

/* Single lead view */
$lead = null;
if ($view_id) {
    $s = db()->prepare("SELECT * FROM enquiries WHERE id=?"); $s->execute([$view_id]); $lead = $s->fetch();
}

/* Admin users for assignment */
$admins = db()->query("SELECT id,name FROM admin_users WHERE status='active' ORDER BY name")->fetchAll();

/* List */
$w=['1=1'];$p=[];
if($search){$w[]='(name LIKE ? OR phone LIKE ? OR email LIKE ? OR destination LIKE ?)';$p[]="%$search%";$p[]="%$search%";$p[]="%$search%";$p[]="%$search%";}
if($status_f){$w[]='lead_status=?';$p[]=$status_f;}
$where='WHERE '.implode(' AND ',$w);
$cnt=db()->prepare("SELECT COUNT(*) FROM enquiries $where");$cnt->execute($p);$total=(int)$cnt->fetchColumn();$tp=ceil($total/$per);
$stmt=db()->prepare("SELECT * FROM enquiries $where ORDER BY created_at DESC LIMIT $per OFFSET $offset");
$stmt->execute($p);$leads=$stmt->fetchAll();

$status_colors=['new'=>'red','contacted'=>'orange','quotation_sent'=>'blue','follow_up'=>'purple','won'=>'green','lost'=>'gray'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Leads / Enquiries | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if($lead): ?>
  <!-- SINGLE LEAD VIEW -->
  <div class="page-head">
    <h1>Lead #<?= $lead['id'] ?> — <?= htmlspecialchars($lead['name']) ?></h1>
    <a href="/admin/leads.php" class="btn-back">← All Leads</a>
  </div>
  <?php if(($_GET['msg']??'')==='updated'): ?><div class="alert-success">✅ Lead updated!</div><?php endif; ?>

  <div class="booking-detail-grid">
    <div>
      <div class="bd-card">
        <h3>Enquiry Details</h3>
        <div class="bd-row"><span>Name</span><strong><?= htmlspecialchars($lead['name']) ?></strong></div>
        <div class="bd-row"><span>Phone</span>
          <span>
            <a href="tel:<?= htmlspecialchars($lead['phone']) ?>" style="font-weight:700;color:#2563EB"><?= htmlspecialchars($lead['phone']) ?></a>
            &nbsp;<a href="https://wa.me/91<?= preg_replace('/\D/','',$lead['phone']) ?>?text=Hi+<?= urlencode($lead['name']) ?>+from+Wanderlust+Travel" target="_blank" class="btn-whatsapp">WhatsApp</a>
          </span>
        </div>
        <?php if($lead['email']): ?>
        <div class="bd-row"><span>Email</span><a href="mailto:<?= htmlspecialchars($lead['email']) ?>"><?= htmlspecialchars($lead['email']) ?></a></div>
        <?php endif; ?>
        <div class="bd-row"><span>Destination</span><strong><?= htmlspecialchars($lead['destination']??'-') ?></strong></div>
        <div class="bd-row"><span>Budget</span><span><?= htmlspecialchars($lead['budget']??'-') ?></span></div>
        <div class="bd-row"><span>Travel Date</span><span><?= htmlspecialchars($lead['travel_date']??'-') ?></span></div>
        <div class="bd-row"><span>Pax</span><span><?= $lead['adults'] ?> Adults, <?= $lead['children'] ?> Children</span></div>
        <div class="bd-row"><span>Source</span><span class="source-pill"><?= htmlspecialchars($lead['source']) ?></span></div>
        <?php if($lead['utm_campaign']): ?>
        <div class="bd-row"><span>Campaign</span><span><?= htmlspecialchars($lead['utm_campaign']) ?></span></div>
        <?php endif; ?>
        <div class="bd-row"><span>Received On</span><span><?= date('d M Y H:i',strtotime($lead['created_at'])) ?></span></div>
        <?php if($lead['message']): ?>
        <div style="padding:12px 0;border-top:1px solid #F1F5F9;margin-top:8px">
          <strong style="font-size:.8rem;color:#94A3B8;display:block;margin-bottom:5px">MESSAGE</strong>
          <p style="font-size:.875rem;color:#475569;line-height:1.7"><?= nl2br(htmlspecialchars($lead['message'])) ?></p>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <div>
      <div class="bd-card">
        <h3>Update Lead</h3>
        <form method="POST">
          <input type="hidden" name="update_lead" value="1">
          <input type="hidden" name="lead_id" value="<?= $lead['id'] ?>">
          <div class="af-field" style="margin-bottom:12px"><label>Lead Status</label>
            <select name="lead_status">
              <?php foreach(['new'=>'New','contacted'=>'Contacted','quotation_sent'=>'Quotation Sent','follow_up'=>'Follow Up','won'=>'Won','lost'=>'Lost'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= $lead['lead_status']===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="af-field" style="margin-bottom:12px"><label>Assign To</label>
            <select name="assigned_to">
              <option value="">-- Unassigned --</option>
              <?php foreach($admins as $a): ?>
              <option value="<?= $a['id'] ?>" <?= ($lead['assigned_to']??0)==$a['id']?'selected':'' ?>><?= htmlspecialchars($a['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="af-field" style="margin-bottom:12px"><label>Follow-up Date</label>
            <input type="date" name="follow_up_date" value="<?= htmlspecialchars($lead['follow_up_date']??'') ?>">
          </div>
          <div class="af-field" style="margin-bottom:12px"><label>Add Note</label>
            <textarea name="note" rows="3" placeholder="Call notes, follow-up details..."></textarea>
          </div>
          <button type="submit" class="btn-save-pkg" style="width:100%">Save Updates</button>
        </form>
      </div>

      <?php if($lead['notes']): ?>
      <div class="bd-card" style="margin-top:16px">
        <h3>Activity Notes</h3>
        <pre style="font-size:.8rem;color:#475569;white-space:pre-wrap;line-height:1.7"><?= htmlspecialchars($lead['notes']) ?></pre>
      </div>
      <?php endif; ?>

      <div class="bd-card" style="margin-top:16px">
        <h3>Quick Actions</h3>
        <div style="display:flex;flex-direction:column;gap:8px">
          <a href="https://wa.me/91<?= preg_replace('/\D/','',$lead['phone']) ?>?text=Hi+<?= urlencode($lead['name']) ?>%2C+I+am+calling+from+Wanderlust+Travel+regarding+your+enquiry+for+<?= urlencode($lead['destination']??'') ?>" target="_blank" class="btn-whatsapp">💬 WhatsApp</a>
          <?php if($lead['email']): ?>
          <a href="mailto:<?= htmlspecialchars($lead['email']) ?>?subject=Your Travel Enquiry - <?= urlencode($lead['destination']??'') ?>" class="btn-action">✉️ Send Email</a>
          <?php endif; ?>
          <a href="/packages.php?dest=<?= urlencode(strtolower($lead['destination']??'')) ?>" target="_blank" class="btn-action">🔍 Find Matching Packages</a>
        </div>
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- LEADS LIST -->
  <div class="page-head"><h1>Enquiries / Leads <span style="font-size:1rem;font-weight:400;color:#94A3B8">(<?= $total ?>)</span></h1></div>

  <!-- Status counts -->
  <div class="leads-stat-row">
    <?php
    $scounts=db()->query("SELECT lead_status,COUNT(*) AS cnt FROM enquiries GROUP BY lead_status")->fetchAll();
    $sc=[];foreach($scounts as $sc2)$sc[$sc2['lead_status']]=$sc2['cnt'];
    foreach(['new'=>'🔥 New','contacted'=>'📞 Contacted','quotation_sent'=>'📄 Quoted','follow_up'=>'🔄 Follow-up','won'=>'✅ Won','lost'=>'❌ Lost'] as $v=>$l):
    ?>
    <a href="?status=<?= $v ?>" class="lstat-chip <?= $status_f===$v?'active':'' ?> <?= $v ?>">
      <?= $l ?> <strong><?= $sc[$v]??0 ?></strong>
    </a>
    <?php endforeach; ?>
    <?php if($status_f): ?><a href="/admin/leads.php" class="lstat-chip">✕ Clear</a><?php endif; ?>
  </div>

  <div class="search-toolbar">
    <form method="GET" class="stb-form">
      <input type="hidden" name="status" value="<?= htmlspecialchars($status_f) ?>">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Name, phone, destination..." class="stb-input">
      <button type="submit" class="stb-btn">Search</button>
    </form>
  </div>

  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Destination</th><th>Source</th><th>Status</th><th>Follow-up</th><th>Received</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($leads as $lead): ?>
          <tr>
            <td><?= $lead['id'] ?></td>
            <td><strong><?= htmlspecialchars($lead['name']) ?></strong></td>
            <td><a href="tel:<?= htmlspecialchars($lead['phone']) ?>"><?= htmlspecialchars($lead['phone']) ?></a></td>
            <td><?= htmlspecialchars($lead['destination']??'-') ?></td>
            <td><span class="source-pill"><?= htmlspecialchars($lead['source']) ?></span></td>
            <td><span class="lead-status <?= $lead['lead_status'] ?>"><?= ucfirst(str_replace('_',' ',$lead['lead_status'])) ?></span></td>
            <td><?= $lead['follow_up_date']?'<span style="color:'.($lead['follow_up_date']<date('Y-m-d')?'#DC2626':'#16A34A').'">'.date('d M',strtotime($lead['follow_up_date'])).'</span>':'-' ?></td>
            <td><?= date('d M H:i',strtotime($lead['created_at'])) ?></td>
            <td>
              <a href="?id=<?= $lead['id'] ?>" class="btn-action">View</a>
              <a href="https://wa.me/91<?= preg_replace('/\D/','',$lead['phone']) ?>?text=Hi+<?= urlencode($lead['name']) ?>" target="_blank" class="btn-whatsapp">WA</a>
            </td>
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
