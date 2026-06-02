<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$action = sanitize($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);

/* Delete */
if ($action === 'delete' && $id && isPost()) {
    db()->prepare("DELETE FROM coupons WHERE id=?")->execute([$id]);
    redirect('/admin/coupons.php?msg=deleted');
}

/* Toggle status */
if ($action === 'toggle' && $id && isPost()) {
    $cur = db()->prepare("SELECT status FROM coupons WHERE id=?"); $cur->execute([$id]); $cur = $cur->fetchColumn();
    $new = $cur === 'active' ? 'inactive' : 'active';
    db()->prepare("UPDATE coupons SET status=? WHERE id=?")->execute([$new, $id]);
    redirect('/admin/coupons.php?msg=updated');
}

/* Save */
if (isPost() && in_array($action, ['add','edit'])) {
    $d = [
        'code'          => strtoupper(sanitize($_POST['code'] ?? '')),
        'description'   => sanitize($_POST['description'] ?? ''),
        'type'          => in_array($_POST['type']??'', ['percent','flat']) ? $_POST['type'] : 'percent',
        'value'         => (float)($_POST['value'] ?? 0),
        'min_amount'    => (float)($_POST['min_amount'] ?? 0),
        'max_discount'  => (float)($_POST['max_discount'] ?? 0) ?: null,
        'usage_limit'   => (int)($_POST['usage_limit'] ?? 100),
        'user_limit'    => (int)($_POST['user_limit'] ?? 1),
        'valid_from'    => sanitize($_POST['valid_from'] ?? '') ?: null,
        'valid_till'    => sanitize($_POST['valid_till'] ?? '') ?: null,
        'applicable_on' => in_array($_POST['applicable_on']??'', ['all','packages','hotels']) ? $_POST['applicable_on'] : 'all',
        'status'        => sanitize($_POST['status'] ?? 'active'),
    ];
    if ($action === 'add') {
        $cols = implode(',', array_keys($d));
        $plch = implode(',', array_fill(0, count($d), '?'));
        db()->prepare("INSERT INTO coupons ($cols) VALUES ($plch)")->execute(array_values($d));
        redirect('/admin/coupons.php?msg=saved');
    } else {
        $sets = implode(',', array_map(fn($k)=>"$k=?", array_keys($d)));
        $vals = array_values($d); $vals[] = $id;
        db()->prepare("UPDATE coupons SET $sets WHERE id=?")->execute($vals);
        redirect("/admin/coupons.php?action=edit&id=$id&msg=saved");
    }
}

$coupon = null;
if ($id) { $s=db()->prepare("SELECT * FROM coupons WHERE id=?"); $s->execute([$id]); $coupon=$s->fetch(); }

/* List */
$pg = max(1,(int)($_GET['page']??1)); $per=25; $offset=($pg-1)*$per;
$cnt=db()->query("SELECT COUNT(*) FROM coupons")->fetchColumn(); $tp=ceil($cnt/$per);
$coupons=[];
if ($action==='list') {
    $coupons=db()->query("SELECT * FROM coupons ORDER BY created_at DESC LIMIT $per OFFSET $offset")->fetchAll();
}

$page_title = 'Coupons';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Coupons | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
<style>
.coupon-code{font-family:monospace;font-size:.95rem;font-weight:800;letter-spacing:.1em;background:#EFF6FF;color:#1D4ED8;padding:3px 10px;border-radius:6px}
.coupon-val{font-size:1.1rem;font-weight:700;color:#0F172A}
.progress-bar{height:6px;background:#E2E8F0;border-radius:4px;margin-top:4px}
.progress-fill{height:100%;background:#2563EB;border-radius:4px}
</style>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if (($_GET['msg']??'')==='saved'):   ?><div class="alert-success">✅ Coupon saved!</div><?php endif; ?>
  <?php if (($_GET['msg']??'')==='deleted'): ?><div class="alert-warn">🗑️ Coupon deleted.</div><?php endif; ?>
  <?php if (($_GET['msg']??'')==='updated'): ?><div class="alert-success">✅ Status updated.</div><?php endif; ?>

  <?php if ($action === 'list'): ?>
  <div class="page-head">
    <h1>Coupons &amp; Discounts</h1>
    <a href="?action=add" class="btn-add">+ Create Coupon</a>
  </div>
  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Code</th><th>Type &amp; Value</th><th>Min Order</th><th>Used / Limit</th><th>Valid Till</th><th>Applies To</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($coupons as $c): $pct = $c['usage_limit'] > 0 ? round(($c['used_count']/$c['usage_limit'])*100) : 0; ?>
          <tr>
            <td>
              <span class="coupon-code"><?= htmlspecialchars($c['code']) ?></span>
              <?php if ($c['description']): ?><small><?= htmlspecialchars($c['description']) ?></small><?php endif; ?>
            </td>
            <td><span class="coupon-val"><?= $c['type']==='percent' ? $c['value'].'%' : '₹'.number_format($c['value']) ?></span>
              <?php if ($c['max_discount']): ?><small>Max ₹<?= number_format($c['max_discount']) ?></small><?php endif; ?>
            </td>
            <td>₹<?= number_format($c['min_amount']) ?></td>
            <td>
              <?= $c['used_count'] ?> / <?= $c['usage_limit'] ?>
              <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
            </td>
            <td><?= $c['valid_till'] ? date('d M Y', strtotime($c['valid_till'])) : 'No expiry' ?>
              <?php if ($c['valid_till'] && strtotime($c['valid_till']) < time()): ?>
              <span style="color:#DC2626;font-size:.72rem;font-weight:700"> EXPIRED</span>
              <?php endif; ?>
            </td>
            <td><?= ucfirst($c['applicable_on']) ?></td>
            <td><span class="status-pill <?= $c['status']==='active'?'confirmed':'cancelled' ?>"><?= ucfirst($c['status']) ?></span></td>
            <td>
              <a href="?action=edit&id=<?= $c['id'] ?>" class="btn-action">Edit</a>
              <form method="POST" action="?action=toggle&id=<?= $c['id'] ?>" style="display:inline">
                <button type="submit" class="btn-action"><?= $c['status']==='active'?'Disable':'Enable' ?></button>
              </form>
              <form method="POST" action="?action=delete&id=<?= $c['id'] ?>" style="display:inline" onsubmit="return confirm('Delete coupon <?= htmlspecialchars($c['code']) ?>?')">
                <button type="submit" class="btn-action danger">Del</button>
              </form>
            </td>
          </tr>
          <?php endforeach; if (!$coupons): ?>
          <tr><td colspan="8" style="text-align:center;color:#94A3B8;padding:2rem">No coupons created yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php else: ?>
  <!-- ADD / EDIT FORM -->
  <div class="page-head">
    <h1><?= $action==='edit'?'Edit Coupon':'Create New Coupon' ?></h1>
    <a href="/admin/coupons.php" class="btn-back">← Back to List</a>
  </div>
  <form method="POST" class="admin-form-grid">
    <div class="af-card full">
      <h3>Coupon Details</h3>
      <div class="af-grid">
        <div class="af-field"><label>Coupon Code *</label>
          <input type="text" name="code" required value="<?= htmlspecialchars($coupon['code']??'') ?>" placeholder="e.g. SAVE20"
            style="text-transform:uppercase;font-weight:700;letter-spacing:.1em">
        </div>
        <div class="af-field"><label>Description</label>
          <input type="text" name="description" value="<?= htmlspecialchars($coupon['description']??'') ?>" placeholder="20% off on all packages">
        </div>
        <div class="af-field"><label>Discount Type</label>
          <select name="type" id="dtype" onchange="updateLabel()">
            <option value="percent" <?= ($coupon['type']??'percent')==='percent'?'selected':'' ?>>Percentage (%)</option>
            <option value="flat"    <?= ($coupon['type']??'')==='flat'?'selected':'' ?>>Flat Amount (₹)</option>
          </select>
        </div>
        <div class="af-field"><label id="val_label">Discount Value *</label>
          <input type="number" name="value" step="0.01" min="0" required value="<?= $coupon['value']??'' ?>" placeholder="e.g. 10 for 10%">
        </div>
        <div class="af-field"><label>Minimum Order Amount (₹)</label>
          <input type="number" name="min_amount" min="0" value="<?= $coupon['min_amount']??'0' ?>">
        </div>
        <div class="af-field"><label>Maximum Discount Cap (₹)</label>
          <input type="number" name="max_discount" min="0" value="<?= $coupon['max_discount']??'' ?>" placeholder="Leave blank for no cap">
        </div>
        <div class="af-field"><label>Total Usage Limit</label>
          <input type="number" name="usage_limit" min="1" value="<?= $coupon['usage_limit']??'100' ?>">
        </div>
        <div class="af-field"><label>Usage Per User</label>
          <input type="number" name="user_limit" min="1" value="<?= $coupon['user_limit']??'1' ?>">
        </div>
        <div class="af-field"><label>Valid From</label>
          <input type="date" name="valid_from" value="<?= htmlspecialchars($coupon['valid_from']??date('Y-m-d')) ?>">
        </div>
        <div class="af-field"><label>Valid Till</label>
          <input type="date" name="valid_till" value="<?= htmlspecialchars($coupon['valid_till']??'') ?>">
        </div>
        <div class="af-field"><label>Applicable On</label>
          <select name="applicable_on">
            <option value="all"      <?= ($coupon['applicable_on']??'all')==='all'?'selected':'' ?>>All Bookings</option>
            <option value="packages" <?= ($coupon['applicable_on']??'')==='packages'?'selected':'' ?>>Packages Only</option>
            <option value="hotels"   <?= ($coupon['applicable_on']??'')==='hotels'?'selected':'' ?>>Hotels Only</option>
          </select>
        </div>
        <div class="af-field"><label>Status</label>
          <select name="status">
            <option value="active"   <?= ($coupon['status']??'active')==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= ($coupon['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
          </select>
        </div>
      </div>
    </div>
    <div class="af-actions full">
      <button type="submit" class="btn-save-pkg">💾 Save Coupon</button>
      <a href="/admin/coupons.php" class="btn-cancel-pkg">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
  </div>
</div>
<script>
function updateLabel() {
  const t = document.getElementById('dtype').value;
  document.getElementById('val_label').textContent = t === 'percent' ? 'Discount Value (%)' : 'Discount Value (₹)';
}
updateLabel();
</script>
</body></html>
