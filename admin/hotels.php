<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$action = sanitize($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);
$msg    = '';

if (isPost() && in_array($action, ['add', 'edit'])) {
    $d = [
        'name'         => sanitize($_POST['name'] ?? ''),
        'slug'         => sanitize($_POST['slug'] ?: slugify($_POST['name'] ?? '')),
        'destination_id'=> (int)($_POST['destination_id'] ?? 0) ?: null,
        'country'      => sanitize($_POST['country'] ?? 'India'),
        'state'        => sanitize($_POST['state'] ?? ''),
        'city'         => sanitize($_POST['city'] ?? ''),
        'address'      => sanitize($_POST['address'] ?? ''),
        'star_rating'  => (int)($_POST['star_rating'] ?? 3),
        'category'     => sanitize($_POST['category'] ?? 'hotel'),
        'description'  => $_POST['description'] ?? '',
        'amenities'    => json_encode(array_filter(explode("\n", $_POST['amenities'] ?? ''))),
        'main_image'   => sanitize($_POST['main_image'] ?? ''),
        'check_in_time'=> sanitize($_POST['check_in_time'] ?? '14:00'),
        'check_out_time'=> sanitize($_POST['check_out_time'] ?? '11:00'),
        'cancellation_policy' => sanitize($_POST['cancellation_policy'] ?? ''),
        'status'       => sanitize($_POST['status'] ?? 'active'),
    ];
    if ($action === 'add') {
        $cols = implode(',', array_keys($d));
        $plch = implode(',', array_fill(0, count($d), '?'));
        db()->prepare("INSERT INTO hotels ($cols) VALUES ($plch)")->execute(array_values($d));
        $nid = db()->lastInsertId();
        redirect("/admin/hotels.php?action=edit&id=$nid&msg=saved");
    } else {
        $sets = implode(',', array_map(fn($k) => "$k=?", array_keys($d)));
        $vals = array_values($d); $vals[] = $id;
        db()->prepare("UPDATE hotels SET $sets WHERE id=?")->execute($vals);
        redirect("/admin/hotels.php?action=edit&id=$id&msg=saved");
    }
}

if ($action === 'delete' && $id && isPost()) {
    db()->prepare("UPDATE hotels SET status='inactive' WHERE id=?")->execute([$id]);
    redirect('/admin/hotels.php?msg=deleted');
}

$destinations = db()->query("SELECT id,name FROM destinations WHERE status='active' ORDER BY name")->fetchAll();
$hotel = null;
if ($id) { $s=db()->prepare("SELECT * FROM hotels WHERE id=?");$s->execute([$id]);$hotel=$s->fetch(); }

$search = sanitize($_GET['q'] ?? '');
$pg=max(1,(int)($_GET['page']??1));$per=20;$offset=($pg-1)*$per;
$w=['1=1'];$p=[];
if($search){$w[]='(name LIKE ? OR city LIKE ?)';$p[]="%$search%";$p[]="%$search%";}
$where='WHERE '.implode(' AND ',$w);
$cnt=db()->prepare("SELECT COUNT(*) FROM hotels h $where");$cnt->execute($p);$total=(int)$cnt->fetchColumn();$tp=ceil($total/$per);
$hotels=[];
if($action==='list'){
    $s=db()->prepare("SELECT h.*,d.name AS dest_name FROM hotels h LEFT JOIN destinations d ON h.destination_id=d.id $where ORDER BY h.created_at DESC LIMIT $per OFFSET $offset");
    $s->execute($p);$hotels=$s->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hotels | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php $page_title = 'Hotels'; require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if(($_GET['msg']??'')==='saved'): ?><div class="alert-success">✅ Hotel saved!</div><?php endif; ?>
  <?php if(($_GET['msg']??'')==='deleted'): ?><div class="alert-warn">🗑️ Hotel deactivated.</div><?php endif; ?>

  <?php if ($action === 'list'): ?>
  <div class="page-head">
    <h1>Hotels (<?= $total ?>)</h1>
    <a href="?action=add" class="btn-add">+ Add Hotel</a>
  </div>
  <div class="search-toolbar">
    <form method="GET" class="stb-form">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search hotels or city..." class="stb-input">
      <button type="submit" class="stb-btn">Search</button>
    </form>
  </div>
  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Hotel</th><th>Location</th><th>Stars</th><th>Category</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($hotels as $h): ?>
          <tr>
            <td><strong><?= htmlspecialchars($h['name']) ?></strong><small><?= htmlspecialchars($h['slug']) ?></small></td>
            <td><?= htmlspecialchars($h['city'].', '.($h['state']??'')) ?></td>
            <td><?= str_repeat('★', $h['star_rating']) ?></td>
            <td><?= ucfirst($h['category']) ?></td>
            <td><?= $h['rating'] > 0 ? '⭐ '.$h['rating'] : '-' ?></td>
            <td><span class="status-pill <?= $h['status'] === 'active' ? 'confirmed' : 'cancelled' ?>"><?= ucfirst($h['status']) ?></span></td>
            <td>
              <a href="?action=edit&id=<?= $h['id'] ?>" class="btn-action">Edit</a>
              <a href="/hotel-detail.php?slug=<?= urlencode($h['slug']) ?>" target="_blank" class="btn-action">View</a>
              <form method="POST" action="?action=delete&id=<?= $h['id'] ?>" style="display:inline" onsubmit="return confirm('Deactivate hotel?')">
                <button type="submit" class="btn-action danger">Del</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if($tp>1): ?><div class="pagination" style="padding:1rem">
      <?php for($i=1;$i<=$tp;$i++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i===$pg?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
    </div><?php endif; ?>
  </div>

  <?php else: ?>
  <div class="page-head">
    <h1><?= $action==='edit'?'Edit Hotel':'Add New Hotel' ?></h1>
    <a href="/admin/hotels.php" class="btn-back">← Back to List</a>
  </div>
  <form method="POST" class="admin-form-grid">
    <div class="af-card full"><h3>Basic Info</h3>
      <div class="af-grid">
        <div class="af-field full"><label>Hotel Name *</label><input type="text" name="name" required value="<?= htmlspecialchars($hotel['name']??'') ?>" oninput="document.getElementById('slug_f').value=this.value.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-')"></div>
        <div class="af-field"><label>Slug</label><input type="text" name="slug" id="slug_f" value="<?= htmlspecialchars($hotel['slug']??'') ?>"></div>
        <div class="af-field"><label>Destination</label><select name="destination_id">
          <option value="">-- Select --</option>
          <?php foreach($destinations as $d): ?><option value="<?= $d['id'] ?>" <?= ($hotel['destination_id']??0)==$d['id']?'selected':'' ?>><?= htmlspecialchars($d['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="af-field"><label>City *</label><input type="text" name="city" required value="<?= htmlspecialchars($hotel['city']??'') ?>"></div>
        <div class="af-field"><label>State</label><input type="text" name="state" value="<?= htmlspecialchars($hotel['state']??'') ?>"></div>
        <div class="af-field"><label>Country</label><input type="text" name="country" value="<?= htmlspecialchars($hotel['country']??'India') ?>"></div>
        <div class="af-field full"><label>Address</label><input type="text" name="address" value="<?= htmlspecialchars($hotel['address']??'') ?>"></div>
      </div>
    </div>
    <div class="af-card"><h3>Classification</h3>
      <div class="af-grid">
        <div class="af-field"><label>Star Rating</label><select name="star_rating">
          <?php foreach([5,4,3,2,1] as $s): ?><option value="<?= $s ?>" <?= ($hotel['star_rating']??3)===$s?'selected':'' ?>><?= $s ?> Star</option><?php endforeach; ?>
        </select></div>
        <div class="af-field"><label>Category</label><select name="category">
          <?php foreach(['hotel','resort','villa','apartment','hostel'] as $c): ?><option value="<?= $c ?>" <?= ($hotel['category']??'hotel')===$c?'selected':'' ?>><?= ucfirst($c) ?></option><?php endforeach; ?>
        </select></div>
        <div class="af-field"><label>Check-in Time</label><input type="time" name="check_in_time" value="<?= $hotel['check_in_time']??'14:00' ?>"></div>
        <div class="af-field"><label>Check-out Time</label><input type="time" name="check_out_time" value="<?= $hotel['check_out_time']??'11:00' ?>"></div>
      </div>
    </div>
    <div class="af-card"><h3>Media & Status</h3>
      <div class="af-grid">
        <div class="af-field full"><label>Main Image URL</label><input type="url" name="main_image" value="<?= htmlspecialchars($hotel['main_image']??'') ?>" placeholder="https://..."></div>
        <div class="af-field"><label>Status</label><select name="status">
          <option value="active" <?= ($hotel['status']??'active')==='active'?'selected':'' ?>>Active</option>
          <option value="inactive" <?= ($hotel['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
        </select></div>
      </div>
    </div>
    <div class="af-card full"><h3>Description</h3>
      <textarea name="description" rows="5" placeholder="Describe the hotel..."><?= htmlspecialchars($hotel['description']??'') ?></textarea>
    </div>
    <div class="af-card"><h3>Amenities <small style="font-weight:400;color:#94A3B8">(one per line)</small></h3>
      <textarea name="amenities" rows="7" placeholder="Free WiFi&#10;Swimming Pool&#10;Spa&#10;Restaurant&#10;Gym&#10;Airport Transfer&#10;Room Service"><?= htmlspecialchars(implode("\n", json_decode($hotel['amenities']??'[]', true))) ?></textarea>
    </div>
    <div class="af-card"><h3>Cancellation Policy</h3>
      <textarea name="cancellation_policy" rows="7" placeholder="Free cancellation up to 48 hours before check-in..."><?= htmlspecialchars($hotel['cancellation_policy']??'') ?></textarea>
    </div>
    <div class="af-actions full">
      <button type="submit" class="btn-save-pkg">💾 Save Hotel</button>
      <a href="/admin/hotels.php" class="btn-cancel-pkg">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
  </div>
</div>
</body></html>
