<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$action = sanitize($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);

if ($action === 'delete' && $id && isPost()) {
    db()->prepare("UPDATE destinations SET status='inactive' WHERE id=?")->execute([$id]);
    redirect('/admin/destinations.php?msg=deleted');
}

if (isPost() && in_array($action, ['add','edit'])) {
    $d = [
        'name'       => sanitize($_POST['name']        ?? ''),
        'slug'       => sanitize($_POST['slug'] ?: slugify($_POST['name'] ?? '')),
        'country'    => sanitize($_POST['country']     ?? 'India'),
        'state'      => sanitize($_POST['state']       ?? ''),
        'type'       => in_array($_POST['type']??'',['domestic','international']) ? $_POST['type'] : 'domestic',
        'image'      => sanitize($_POST['image']       ?? ''),
        'description'=> sanitize($_POST['description'] ?? ''),
        'is_featured'=> isset($_POST['is_featured']) ? 1 : 0,
        'sort_order' => (int)($_POST['sort_order']     ?? 0),
        'status'     => sanitize($_POST['status']      ?? 'active'),
    ];
    if ($action === 'add') {
        $cols = implode(',', array_keys($d));
        $plch = implode(',', array_fill(0, count($d), '?'));
        db()->prepare("INSERT INTO destinations ($cols) VALUES ($plch)")->execute(array_values($d));
        redirect('/admin/destinations.php?msg=saved');
    } else {
        $sets = implode(',', array_map(fn($k)=>"$k=?", array_keys($d)));
        $vals = array_values($d); $vals[] = $id;
        db()->prepare("UPDATE destinations SET $sets WHERE id=?")->execute($vals);
        redirect("/admin/destinations.php?action=edit&id=$id&msg=saved");
    }
}

$dest = null;
if ($id) { $s=db()->prepare("SELECT * FROM destinations WHERE id=?"); $s->execute([$id]); $dest=$s->fetch(); }

$search = sanitize($_GET['q'] ?? '');
$type_f = sanitize($_GET['type'] ?? '');
$w=['1=1']; $p=[];
if($search){$w[]='(name LIKE ? OR country LIKE ?)';$p[]="%$search%";$p[]="%$search%";}
if($type_f){$w[]='type=?';$p[]=$type_f;}
$where='WHERE '.implode(' AND ',$w);
$total = (int)db()->prepare("SELECT COUNT(*) FROM destinations $where")->execute($p) ? (function() use($where,$p){$s=db()->prepare("SELECT COUNT(*) FROM destinations $where");$s->execute($p);return (int)$s->fetchColumn();})() : 0;
$cnt=db()->prepare("SELECT COUNT(*) FROM destinations $where");$cnt->execute($p);$total=(int)$cnt->fetchColumn();
$dests=[];
if($action==='list'){
    $s=db()->prepare("SELECT d.*,(SELECT COUNT(*) FROM packages WHERE destination_id=d.id AND status='active') AS pkg_count FROM destinations d $where ORDER BY d.sort_order,d.type,d.name");
    $s->execute($p);$dests=$s->fetchAll();
}
$page_title='Destinations';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Destinations | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
<style>
.dest-img-thumb{width:48px;height:36px;object-fit:cover;border-radius:6px;vertical-align:middle}
.type-badge{font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:10px}
.type-badge.domestic{background:#F0FDF4;color:#16A34A}
.type-badge.international{background:#EFF6FF;color:#2563EB}
.img-preview{width:100%;max-height:180px;object-fit:cover;border-radius:10px;margin-top:.75rem}
</style>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if(($_GET['msg']??'')==='saved'):?><div class="alert-success">✅ Destination saved!</div><?php endif;?>
  <?php if(($_GET['msg']??'')==='deleted'):?><div class="alert-warn">🗑️ Destination deactivated.</div><?php endif;?>

  <?php if($action==='list'):?>
  <div class="page-head">
    <h1>Destinations <span style="font-size:1rem;font-weight:400;color:#94A3B8">(<?=$total?>)</span></h1>
    <a href="?action=add" class="btn-add">+ Add Destination</a>
  </div>
  <div class="search-toolbar">
    <form method="GET" class="stb-form">
      <input type="text" name="q" value="<?=htmlspecialchars($search)?>" placeholder="Search destinations..." class="stb-input">
      <select name="type" class="stb-select" onchange="this.form.submit()">
        <option value="">All Types</option>
        <option value="domestic" <?=$type_f==='domestic'?'selected':''?>>Domestic</option>
        <option value="international" <?=$type_f==='international'?'selected':''?>>International</option>
      </select>
      <button type="submit" class="stb-btn">Search</button>
    </form>
  </div>
  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Image</th><th>Name</th><th>Country/State</th><th>Type</th><th>Packages</th><th>Featured</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($dests as $d2):?>
          <tr>
            <td><?php if($d2['image']):?><img src="<?=htmlspecialchars($d2['image'])?>" class="dest-img-thumb" alt=""><?php else:?><span style="color:#94A3B8">No image</span><?php endif;?></td>
            <td><strong><?=htmlspecialchars($d2['name'])?></strong><small><?=htmlspecialchars($d2['slug'])?></small></td>
            <td><?=htmlspecialchars($d2['state']?$d2['country'].', '.$d2['state']:$d2['country'])?></td>
            <td><span class="type-badge <?=$d2['type']?>"><?=ucfirst($d2['type'])?></span></td>
            <td><strong><?=$d2['pkg_count']?></strong> active</td>
            <td><?=$d2['is_featured']?'⭐':'-'?></td>
            <td><span class="status-pill <?=$d2['status']==='active'?'confirmed':'cancelled'?>"><?=ucfirst($d2['status'])?></span></td>
            <td>
              <a href="?action=edit&id=<?=$d2['id']?>" class="btn-action">Edit</a>
              <a href="/packages.php?dest=<?=urlencode($d2['slug'])?>" target="_blank" class="btn-action">View</a>
              <form method="POST" action="?action=delete&id=<?=$d2['id']?>" style="display:inline" onsubmit="return confirm('Deactivate this destination?')"><button type="submit" class="btn-action danger">Del</button></form>
            </td>
          </tr>
          <?php endforeach; if(!$dests):?><tr><td colspan="8" style="text-align:center;color:#94A3B8;padding:2rem">No destinations found.</td></tr><?php endif;?>
        </tbody>
      </table>
    </div>
  </div>

  <?php else:?>
  <div class="page-head">
    <h1><?=$action==='edit'?'Edit Destination':'Add New Destination'?></h1>
    <a href="/admin/destinations.php" class="btn-back">← Back to List</a>
  </div>
  <form method="POST" class="admin-form-grid">
    <div class="af-card full">
      <h3>Destination Details</h3>
      <div class="af-grid">
        <div class="af-field full"><label>Destination Name *</label><input type="text" name="name" required value="<?=htmlspecialchars($dest['name']??'')?>" placeholder="e.g. Kashmir" oninput="document.getElementById('slug_f').value=this.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')"></div>
        <div class="af-field"><label>Slug (URL)</label><input type="text" name="slug" id="slug_f" value="<?=htmlspecialchars($dest['slug']??'')?>" placeholder="kashmir"></div>
        <div class="af-field"><label>Type</label><select name="type"><option value="domestic" <?=($dest['type']??'domestic')==='domestic'?'selected':''?>>🇮🇳 Domestic</option><option value="international" <?=($dest['type']??'')==='international'?'selected':''?>>✈️ International</option></select></div>
        <div class="af-field"><label>Country</label><input type="text" name="country" value="<?=htmlspecialchars($dest['country']??'India')?>" placeholder="India"></div>
        <div class="af-field"><label>State / Region</label><input type="text" name="state" value="<?=htmlspecialchars($dest['state']??'')?>" placeholder="Jammu & Kashmir"></div>
        <div class="af-field"><label>Sort Order</label><input type="number" name="sort_order" value="<?=$dest['sort_order']??0?>" min="0"></div>
        <div class="af-field full"><label>Description</label><textarea name="description" rows="3" placeholder="Short description of this destination..."><?=htmlspecialchars($dest['description']??'')?></textarea></div>
        <div class="af-field full">
          <label>Image URL</label>
          <input type="url" name="image" value="<?=htmlspecialchars($dest['image']??'')?>" placeholder="https://images.unsplash.com/..." oninput="prevImg(this.value)">
          <div id="img_prev" style="<?=empty($dest['image'])?'display:none':''?>">
            <?php if(!empty($dest['image'])):?><img src="<?=htmlspecialchars($dest['image'])?>" class="img-preview" alt=""><?php endif;?>
          </div>
        </div>
        <div class="af-field"><label>Status</label><select name="status"><option value="active" <?=($dest['status']??'active')==='active'?'selected':''?>>Active</option><option value="inactive" <?=($dest['status']??'')==='inactive'?'selected':''?>>Inactive</option></select></div>
        <div class="af-field" style="flex-direction:row;align-items:center;gap:10px;padding-top:18px">
          <input type="checkbox" name="is_featured" id="is_feat" <?=!empty($dest['is_featured'])?'checked':''?>>
          <label for="is_feat" style="font-size:.875rem;text-transform:none;letter-spacing:0;color:#0F172A;font-weight:500;margin:0">⭐ Featured on Homepage</label>
        </div>
      </div>
    </div>
    <div class="af-actions full">
      <button type="submit" class="btn-save-pkg">💾 Save Destination</button>
      <a href="/admin/destinations.php" class="btn-cancel-pkg">Cancel</a>
    </div>
  </form>
  <script>function prevImg(u){const b=document.getElementById('img_prev');if(!u){b.style.display='none';return;}b.style.display='block';b.innerHTML=`<img src="${u}" class="img-preview" alt="" onerror="this.parentElement.style.display='none'">`;}
  </script>
  <?php endif;?>
  </div>
</div>
</body></html>
