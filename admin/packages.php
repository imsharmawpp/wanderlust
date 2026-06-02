<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$action = sanitize($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);

/* DELETE */
if ($action === 'delete' && $id && isPost()) {
    db()->prepare("UPDATE packages SET status='inactive' WHERE id=?")->execute([$id]);
    redirect('/admin/packages.php?msg=deleted');
}

/* SAVE ITINERARY via AJAX */
if ($action === 'save_itin' && isPost() && isAjax()) {
    $pkg_id = (int)($_POST['package_id'] ?? 0);
    if (!$pkg_id) jsonResponse(['success'=>false,'msg'=>'No package ID']);
    $days = $_POST['days'] ?? [];
    db()->prepare("DELETE FROM package_itinerary WHERE package_id=?")->execute([$pkg_id]);
    $ins = db()->prepare("INSERT INTO package_itinerary (package_id,day_number,title,description,meals,hotel,sort_order) VALUES (?,?,?,?,?,?,?)");
    foreach ($days as $i => $day) {
        if (empty(trim($day['title'] ?? ''))) continue;
        $ins->execute([$pkg_id,(int)($day['day']??($i+1)),sanitize($day['title']),$day['desc']??'',sanitize($day['meals']??''),sanitize($day['hotel']??''),$i]);
    }
    jsonResponse(['success'=>true,'msg'=>'Itinerary saved!']);
}

/* SAVE PACKAGE */
if (isPost() && in_array($action,['add','edit'])) {
    $d = [
        'name'           => sanitize($_POST['name']??''),
        'slug'           => sanitize($_POST['slug']?:slugify($_POST['name']??'')),
        'package_code'   => sanitize($_POST['package_code']??''),
        'destination_id' => (int)($_POST['destination_id']??0)?:null,
        'nights'         => (int)($_POST['nights']??0),
        'days'           => (int)($_POST['days']??1),
        'package_type'   => sanitize($_POST['package_type']??'custom_tour'),
        'category'       => sanitize($_POST['category']??''),
        'starting_price' => (float)($_POST['starting_price']??0),
        'offer_price'    => (float)($_POST['offer_price']??0)?:null,
        'child_price'    => (float)($_POST['child_price']??0)?:null,
        'description'    => $_POST['description']??'',
        'main_image'     => sanitize($_POST['main_image']??''),
        'inclusions'     => json_encode(array_values(array_filter(array_map('trim',explode("\n",$_POST['inclusions']??''))))),
        'exclusions'     => json_encode(array_values(array_filter(array_map('trim',explode("\n",$_POST['exclusions']??''))))),
        'highlights'     => json_encode(array_values(array_filter(array_map('trim',explode("\n",$_POST['highlights']??''))))),
        'is_featured'    => isset($_POST['is_featured'])?1:0,
        'is_visa_required'=> isset($_POST['is_visa_required'])?1:0,
        'min_pax'        => (int)($_POST['min_pax']??2),
        'max_pax'        => (int)($_POST['max_pax']??20),
        'seo_title'      => sanitize($_POST['seo_title']??''),
        'seo_desc'       => sanitize($_POST['seo_desc']??''),
        'status'         => sanitize($_POST['status']??'active'),
        'created_by'     => $_SESSION['admin_id'],
    ];
    if ($action==='add') {
        $cols=implode(',',array_keys($d));$plch=implode(',',array_fill(0,count($d),'?'));
        db()->prepare("INSERT INTO packages ($cols) VALUES ($plch)")->execute(array_values($d));
        $nid=db()->lastInsertId();
        redirect("/admin/packages.php?action=edit&id=$nid&msg=saved");
    } else {
        $sets=implode(',',array_map(fn($k)=>"$k=?",array_keys($d)));
        $vals=array_values($d);$vals[]=$id;
        db()->prepare("UPDATE packages SET $sets WHERE id=?")->execute($vals);
        redirect("/admin/packages.php?action=edit&id=$id&msg=saved");
    }
}

/* DATA */
$destinations = db()->query("SELECT id,name FROM destinations WHERE status='active' ORDER BY name")->fetchAll();
$pkg = null; $itinerary = [];
if ($id) {
    $s=db()->prepare("SELECT * FROM packages WHERE id=?");$s->execute([$id]);$pkg=$s->fetch();
    if ($pkg) {
        $si=db()->prepare("SELECT * FROM package_itinerary WHERE package_id=? ORDER BY day_number");
        $si->execute([$id]);$itinerary=$si->fetchAll();
    }
}

/* LIST DATA */
$search=sanitize($_GET['q']??'');$status_f=sanitize($_GET['status']??'');
$pg=max(1,(int)($_GET['page']??1));$per=20;$offset=($pg-1)*$per;
$w=['1=1'];$p=[];
if($search){$w[]='(p.name LIKE ? OR p.package_code LIKE ?)';$p[]="%$search%";$p[]="%$search%";}
if($status_f){$w[]='p.status=?';$p[]=$status_f;}
$where='WHERE '.implode(' AND ',$w);
$cnt=db()->prepare("SELECT COUNT(*) FROM packages p $where");$cnt->execute($p);$total=(int)$cnt->fetchColumn();$tp=ceil($total/$per);
$pkgs=[];
if($action==='list'){
    $stmt=db()->prepare("SELECT p.*,d.name AS dest_name FROM packages p LEFT JOIN destinations d ON p.destination_id=d.id $where ORDER BY p.created_at DESC LIMIT $per OFFSET $offset");
    $stmt->execute($p);$pkgs=$stmt->fetchAll();
}
$page_title = $action==='list'?'Packages':($action==='edit'?'Edit Package':'Add Package');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $page_title ?> | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
<style>
/* ====== PACKAGE EDITOR STYLES ====== */
.pe-wrap{max-width:100%}
.pe-header{display:flex;align-items:center;justify-content:space-between;padding:0 0 1.25rem;margin-bottom:1.25rem;border-bottom:2px solid #E2E8F0;gap:12px;flex-wrap:wrap}
.pe-header h1{font-size:1.2rem;font-weight:700;margin:0}
.pe-header-left{display:flex;align-items:center;gap:12px}
.pe-back{font-size:.82rem;font-weight:600;color:#64748B;text-decoration:none;padding:6px 14px;border:1.5px solid #E2E8F0;border-radius:8px;white-space:nowrap}
.pe-header-right{display:flex;gap:8px;align-items:center}
.pe-preview{font-size:.85rem;font-weight:600;color:#475569;text-decoration:none;padding:8px 16px;border:1.5px solid #E2E8F0;border-radius:8px}
.pe-save-btn{font-size:.9rem;font-weight:700;color:#fff;background:#2563EB;border:none;border-radius:8px;padding:9px 22px;cursor:pointer}

/* TAB NAV */
.pe-tabnav{display:flex;background:#F1F5F9;border-radius:10px;padding:4px;gap:3px;margin-bottom:1.5rem;flex-wrap:wrap;border:1px solid #E2E8F0}
.pe-tab-btn{flex:1;min-width:80px;padding:9px 10px;border:none;border-radius:7px;background:transparent;font-family:inherit;font-size:.8rem;font-weight:600;color:#64748B;cursor:pointer;transition:all .18s;text-align:center}
.pe-tab-btn:hover{background:rgba(255,255,255,.7);color:#0F172A}
.pe-tab-btn.on{background:#fff;color:#2563EB;box-shadow:0 1px 5px rgba(0,0,0,.1)}

/* TAB PANELS - the key rule */
.pe-panel{display:none}
.pe-panel.on{display:block}

/* TWO-COL LAYOUT */
.pe-layout{display:flex;gap:20px;align-items:flex-start}
.pe-main{flex:1;min-width:0;display:flex;flex-direction:column;gap:14px}
.pe-side{width:260px;flex-shrink:0;position:sticky;top:80px;display:flex;flex-direction:column;gap:12px}

/* CARDS */
.pe-card{background:#fff;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden}
.pe-card-head{display:flex;align-items:center;gap:8px;padding:.85rem 1.2rem;background:#F8FAFC;border-bottom:1px solid #E2E8F0;font-size:.9rem;font-weight:700;color:#0F172A}
.pe-card-body{padding:1.2rem}

/* FORM FIELDS */
.pe-row{display:flex;gap:12px;margin-bottom:14px;flex-wrap:wrap}
.pe-row:last-child{margin-bottom:0}
.pe-field{display:flex;flex-direction:column;gap:4px;flex:1;min-width:130px}
.pe-field.full{flex-basis:100%}
.pe-field label{font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#94A3B8}
.pe-field input,.pe-field select,.pe-field textarea{height:40px;border:1.5px solid #E2E8F0;border-radius:8px;padding:0 11px;font-family:inherit;font-size:.875rem;color:#0F172A;background:#F8FAFC;width:100%;box-sizing:border-box;transition:border-color .15s}
.pe-field textarea{height:auto;padding:9px 11px;resize:vertical}
.pe-field input:focus,.pe-field select:focus,.pe-field textarea:focus{outline:none;border-color:#2563EB;background:#fff}
.pe-field-lg input{font-size:1rem;height:46px;font-weight:600}
.pe-hint{font-size:.72rem;color:#94A3B8;margin-top:3px}
.req{color:#DC2626}

/* PREFIX INPUT */
.pe-prefix-box{display:flex;border:1.5px solid #E2E8F0;border-radius:8px;overflow:hidden;background:#F8FAFC}
.pe-prefix-box:focus-within{border-color:#2563EB}
.pe-prefix{padding:0 9px;font-size:.72rem;color:#94A3B8;background:#EAECEF;height:40px;display:flex;align-items:center;border-right:1px solid #E2E8F0;white-space:nowrap;flex-shrink:0}
.pe-prefix-box input{border:none;background:transparent;flex:1;height:40px;padding:0 10px;font-family:inherit;font-size:.875rem;outline:none}

/* STEPPER */
.pe-stepper{display:flex;border:1.5px solid #E2E8F0;border-radius:8px;overflow:hidden}
.pe-stepper button{width:36px;height:40px;border:none;background:#EAECEF;font-size:1.1rem;cursor:pointer;flex-shrink:0;color:#475569}
.pe-stepper button:hover{background:#DBEAFE;color:#2563EB}
.pe-stepper input{flex:1;border:none;text-align:center;font-weight:700;font-size:.9rem;background:#F8FAFC;outline:none;min-width:40px}

/* PRICING */
.pe-price-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.pe-price-card{border-radius:10px;padding:1rem;border:1.5px solid #E2E8F0}
.pe-price-card.mrp{border-color:#BFDBFE;background:#EFF6FF}
.pe-price-card.sale{border-color:#BBF7D0;background:#F0FDF4}
.pe-price-card.child{border-color:#FDE68A;background:#FFFBEB}
.pe-price-label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748B;margin-bottom:8px}
.pe-price-input{display:flex;border:1.5px solid #E2E8F0;border-radius:8px;overflow:hidden;background:#fff}
.pe-price-sym{padding:0 9px;font-size:.95rem;font-weight:700;color:#94A3B8;background:#F8FAFC;height:44px;display:flex;align-items:center;border-right:1px solid #E2E8F0}
.pe-price-input input{flex:1;border:none;background:transparent;font-size:1.1rem;font-weight:700;height:44px;padding:0 10px;outline:none}
.pe-price-hint{font-size:.71rem;color:#94A3B8;margin-top:5px}
.pe-disc-badge{display:none;margin-top:7px;background:#16A34A;color:#fff;font-size:.72rem;font-weight:800;padding:2px 10px;border-radius:20px}

/* LISTS (inc/exc/highlights) */
.pe-list-wrap{display:flex;flex-direction:column;gap:6px;margin-bottom:8px}
.pe-list-row{display:flex;align-items:center;gap:7px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;padding:6px 8px}
.pe-list-row input{flex:1;border:none;background:transparent;font-family:inherit;font-size:.875rem;outline:none;color:#0F172A}
.pe-list-row button{width:24px;height:24px;border-radius:50%;border:none;background:#FEE2E2;color:#DC2626;cursor:pointer;font-size:.85rem;flex-shrink:0;font-weight:700}
.pe-add-btn{width:100%;height:36px;background:#F8FAFC;border:1.5px dashed #CBD5E1;border-radius:8px;font-family:inherit;font-size:.8rem;font-weight:600;color:#94A3B8;cursor:pointer;margin-top:4px}
.pe-add-btn:hover{background:#EFF6FF;border-color:#2563EB;color:#2563EB}
.pe-three-cols{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px}

/* ITINERARY */
.pe-itin-list{display:flex;flex-direction:column;gap:8px}
.pe-day{border:1px solid #E2E8F0;border-radius:10px;overflow:hidden}
.pe-day-head{display:flex;align-items:center;gap:10px;padding:.8rem 1rem;background:#F8FAFC;cursor:pointer;user-select:none}
.pe-day-head:hover{background:#EFF6FF}
.pe-day-pill{background:#2563EB;color:#fff;font-size:.7rem;font-weight:800;padding:3px 12px;border-radius:20px;flex-shrink:0}
.pe-day-title{flex:1;border:none;background:transparent;font-family:inherit;font-size:.9rem;font-weight:600;outline:none;color:#0F172A}
.pe-day-arrow{color:#94A3B8;font-size:.8rem;flex-shrink:0}
.pe-day-body{padding:1rem;border-top:1px solid #E2E8F0;display:none}
.pe-day-body.open{display:block}
.pe-day-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.pe-day-field{display:flex;flex-direction:column;gap:4px}
.pe-day-field.full{grid-column:span 2}
.pe-day-field label{font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#94A3B8}
.pe-day-field input,.pe-day-field textarea{border:1.5px solid #E2E8F0;border-radius:7px;padding:0 10px;height:38px;font-family:inherit;font-size:.875rem;background:#F8FAFC;width:100%;box-sizing:border-box}
.pe-day-field textarea{height:80px;padding:8px 10px;resize:vertical}
.pe-day-field input:focus,.pe-day-field textarea:focus{outline:none;border-color:#2563EB}
.pe-meals{display:flex;gap:12px;flex-wrap:wrap}
.pe-meal-opt{display:flex;align-items:center;gap:5px;font-size:.82rem;cursor:pointer}
.pe-meal-opt input{accent-color:#2563EB}
.pe-itin-btns{display:flex;gap:8px;margin-top:10px}
.pe-itin-save{height:36px;padding:0 18px;background:#2563EB;color:#fff;border:none;border-radius:7px;font-family:inherit;font-size:.82rem;font-weight:700;cursor:pointer}
.pe-day-add{height:36px;padding:0 16px;background:#F0FDF4;color:#16A34A;border:1.5px solid #16A34A;border-radius:7px;font-family:inherit;font-size:.82rem;font-weight:600;cursor:pointer}
.pe-day-rem{height:36px;padding:0 16px;background:#FEF2F2;color:#DC2626;border:1.5px solid #DC2626;border-radius:7px;font-family:inherit;font-size:.82rem;font-weight:600;cursor:pointer}

/* IMAGE PREVIEW */
.pe-img-preview{width:100%;max-height:220px;object-fit:cover;border-radius:10px;margin-top:10px;display:none}

/* SEO */
.pe-seo-preview{background:#fff;border:1px solid #E2E8F0;border-radius:10px;padding:1rem;margin-bottom:1rem}
.pe-seo-url{font-size:.78rem;color:#16A34A;margin-bottom:3px}
.pe-seo-title{font-size:1.05rem;color:#1a0dab;font-weight:600;line-height:1.3;margin-bottom:3px}
.pe-seo-desc{font-size:.82rem;color:#4d5156;line-height:1.5}
.pe-char{font-size:.72rem;color:#94A3B8;text-align:right;margin-top:2px}

/* SIDEBAR */
.pe-side-card{background:#fff;border:1px solid #E2E8F0;border-radius:12px;overflow:hidden}
.pe-side-head{padding:.75rem 1rem;border-bottom:1px solid #E2E8F0;background:#F8FAFC;font-size:.82rem;font-weight:700}
.pe-side-body{padding:1rem}
.pe-side-foot{padding:.75rem 1rem;border-top:1px solid #E2E8F0}
.pe-publish-btn{width:100%;height:42px;background:#2563EB;color:#fff;border:none;border-radius:8px;font-family:inherit;font-size:.9rem;font-weight:700;cursor:pointer;margin-bottom:8px}
.pe-back-link{display:block;text-align:center;font-size:.8rem;color:#94A3B8;text-decoration:none;padding:4px}
.pe-toggle-row{display:flex;align-items:center;gap:8px;margin-bottom:10px;font-size:.85rem;cursor:pointer}
.pe-toggle-row input[type=checkbox]{width:16px;height:16px;accent-color:#2563EB}
.pe-stat-row{display:flex;justify-content:space-between;font-size:.82rem;padding:6px 0;border-bottom:1px solid #F8FAFC;color:#64748B}
.pe-stat-row strong{color:#0F172A}
.pe-status-sel{width:100%;height:38px;border:1.5px solid #E2E8F0;border-radius:8px;padding:0 10px;font-family:inherit;font-size:.875rem;margin-bottom:12px}
.pkg-type-tag{font-size:.72rem;font-weight:700;background:#EFF6FF;color:#1D4ED8;padding:3px 8px;border-radius:5px}
</style>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content pe-wrap">

  <?php if(($_GET['msg']??'')==='saved'):?><div class="alert-success">✅ Package saved!</div><?php endif;?>
  <?php if(($_GET['msg']??'')==='deleted'):?><div class="alert-warn">🗑️ Package deactivated.</div><?php endif;?>

  <?php if($action==='list'): ?>
  <!-- ===== LIST ===== -->
  <div class="page-head">
    <h1>Packages <span style="font-size:1rem;font-weight:400;color:#94A3B8">(<?=$total?>)</span></h1>
    <a href="?action=add" class="btn-add">+ Add Package</a>
  </div>
  <div class="search-toolbar">
    <form method="GET" class="stb-form">
      <input type="text" name="q" value="<?=htmlspecialchars($search)?>" placeholder="Search..." class="stb-input">
      <select name="status" class="stb-select" onchange="this.form.submit()">
        <option value="">All Status</option>
        <option value="active" <?=$status_f==='active'?'selected':''?>>Active</option>
        <option value="inactive" <?=$status_f==='inactive'?'selected':''?>>Inactive</option>
        <option value="draft" <?=$status_f==='draft'?'selected':''?>>Draft</option>
      </select>
      <button type="submit" class="stb-btn">Search</button>
    </form>
    <span class="total-count"><?=$total?> packages</span>
  </div>
  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Package</th><th>Destination</th><th>Duration</th><th>Price</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($pkgs as $p2): ?>
          <tr>
            <td><strong><?=htmlspecialchars($p2['name'])?></strong><?php if($p2['package_code']):?><small><?=htmlspecialchars($p2['package_code'])?></small><?php endif;?></td>
            <td><?=htmlspecialchars($p2['dest_name']??'-')?></td>
            <td><b><?=$p2['nights']?>N/<?=$p2['days']?>D</b></td>
            <td><?php if($p2['offer_price']):?><del style="color:#94A3B8;font-size:.78rem">₹<?=number_format($p2['starting_price'])?></del><br><?php endif;?><strong>₹<?=number_format($p2['offer_price']??$p2['starting_price'])?></strong></td>
            <td><span class="pkg-type-tag"><?=ucfirst(str_replace('_',' ',$p2['package_type']))?></span></td>
            <td><span class="status-pill <?=$p2['status']?>"><?=ucfirst($p2['status'])?></span></td>
            <td>
              <a href="?action=edit&id=<?=$p2['id']?>" class="btn-action">✏️ Edit</a>
              <a href="/package-detail.php?id=<?=$p2['id']?>" target="_blank" class="btn-action">👁 View</a>
              <form method="POST" action="?action=delete&id=<?=$p2['id']?>" style="display:inline" onsubmit="return confirm('Deactivate?')"><button type="submit" class="btn-action danger">🗑</button></form>
            </td>
          </tr>
          <?php endforeach; if(!$pkgs):?><tr><td colspan="7" style="text-align:center;color:#94A3B8;padding:2rem">No packages found</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if($tp>1):?><div class="pagination" style="padding:1rem"><?php for($i=1;$i<=$tp;$i++):?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$i]))?>" class="page-btn <?=$i===$pg?'active':''?>"><?=$i?></a><?php endfor;?></div><?php endif;?>
  </div>

  <?php else: /* EDITOR */ ?>
  <!-- ===== EDITOR ===== -->
  <div class="pe-header">
    <div class="pe-header-left">
      <a href="/admin/packages.php" class="pe-back">← Packages</a>
      <div>
        <h1><?=$action==='edit'?'Edit Package':'New Package'?></h1>
        <?php if($pkg):?><small style="color:#94A3B8">ID #<?=$pkg['id']?> · <?=htmlspecialchars($pkg['slug'])?></small><?php endif;?>
      </div>
    </div>
    <div class="pe-header-right">
      <?php if($pkg):?><a href="/package-detail.php?id=<?=$pkg['id']?>" target="_blank" class="pe-preview">👁 Preview</a><?php endif;?>
      <button type="button" onclick="document.getElementById('pkgForm').submit()" class="pe-save-btn">💾 Save Package</button>
    </div>
  </div>

  <!-- TAB BUTTONS -->
  <div class="pe-tabnav" id="pe-tabnav">
    <button type="button" class="pe-tab-btn on" onclick="peTab('basic',this)">📝 Basic Info</button>
    <button type="button" class="pe-tab-btn"   onclick="peTab('pricing',this)">💰 Pricing</button>
    <button type="button" class="pe-tab-btn"   onclick="peTab('content',this)">📄 Content</button>
    <button type="button" class="pe-tab-btn"   onclick="peTab('itinerary',this)">🗓️ Itinerary</button>
    <button type="button" class="pe-tab-btn"   onclick="peTab('media',this)">🖼️ Media</button>
    <button type="button" class="pe-tab-btn"   onclick="peTab('seo',this)">🔍 SEO</button>
  </div>

  <div class="pe-layout">

    <!-- MAIN CONTENT -->
    <div class="pe-main">
      <form method="POST" id="pkgForm">

        <!-- ── BASIC INFO ── -->
        <div class="pe-panel on" id="pe-basic">
          <div class="pe-card">
            <div class="pe-card-head">📝 Package Details</div>
            <div class="pe-card-body">
              <div class="pe-row">
                <div class="pe-field full pe-field-lg">
                  <label>Package Name <span class="req">*</span></label>
                  <input type="text" name="name" required value="<?=htmlspecialchars($pkg['name']??'')?>" placeholder="e.g. Kashmir Paradise Tour 6N/7D" oninput="peSlug(this.value)">
                </div>
              </div>
              <div class="pe-row">
                <div class="pe-field">
                  <label>URL Slug</label>
                  <div class="pe-prefix-box">
                    <span class="pe-prefix">…/package/</span>
                    <input type="text" name="slug" id="pe_slug" value="<?=htmlspecialchars($pkg['slug']??'')?>" placeholder="auto-generated">
                  </div>
                </div>
                <div class="pe-field">
                  <label>Package Code</label>
                  <input type="text" name="package_code" value="<?=htmlspecialchars($pkg['package_code']??'')?>" placeholder="KSM-001">
                </div>
              </div>
              <div class="pe-row">
                <div class="pe-field">
                  <label>Destination</label>
                  <select name="destination_id">
                    <option value="">Select</option>
                    <?php foreach($destinations as $dest):?><option value="<?=$dest['id']?>" <?=($pkg['destination_id']??0)==(int)$dest['id']?'selected':''?>><?=htmlspecialchars($dest['name'])?></option><?php endforeach;?>
                  </select>
                </div>
                <div class="pe-field">
                  <label>Package Type</label>
                  <select name="package_type">
                    <?php foreach(['group_tour'=>'Group Tour','fixed_departure'=>'Fixed Departure','custom_tour'=>'Custom Tour','private_tour'=>'Private Tour'] as $v=>$l):?>
                    <option value="<?=$v?>" <?=($pkg['package_type']??'custom_tour')===$v?'selected':''?>><?=$l?></option>
                    <?php endforeach;?>
                  </select>
                </div>
                <div class="pe-field">
                  <label>Category</label>
                  <select name="category">
                    <option value="">None</option>
                    <?php foreach(['honeymoon'=>'💑 Honeymoon','family'=>'👨‍👩‍👧 Family','adventure'=>'🏔️ Adventure','luxury'=>'✨ Luxury','budget'=>'💰 Budget','group'=>'👥 Group','pilgrimage'=>'🕌 Pilgrimage'] as $v=>$l):?>
                    <option value="<?=$v?>" <?=($pkg['category']??'')===$v?'selected':''?>><?=$l?></option>
                    <?php endforeach;?>
                  </select>
                </div>
              </div>
              <div class="pe-row">
                <div class="pe-field">
                  <label>Nights</label>
                  <div class="pe-stepper">
                    <button type="button" onclick="peAdj('pe_nights',-1)">−</button>
                    <input type="number" name="nights" id="pe_nights" min="0" max="30" value="<?=$pkg['nights']??0?>">
                    <button type="button" onclick="peAdj('pe_nights',1)">+</button>
                  </div>
                </div>
                <div class="pe-field">
                  <label>Days</label>
                  <div class="pe-stepper">
                    <button type="button" onclick="peAdj('pe_days',-1)">−</button>
                    <input type="number" name="days" id="pe_days" min="1" max="31" value="<?=$pkg['days']??1?>">
                    <button type="button" onclick="peAdj('pe_days',1)">+</button>
                  </div>
                </div>
                <div class="pe-field">
                  <label>Min Pax</label>
                  <input type="number" name="min_pax" min="1" max="50" value="<?=$pkg['min_pax']??2?>">
                </div>
                <div class="pe-field">
                  <label>Max Pax</label>
                  <input type="number" name="max_pax" min="1" max="100" value="<?=$pkg['max_pax']??20?>">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── PRICING ── -->
        <div class="pe-panel" id="pe-pricing">
          <div class="pe-card">
            <div class="pe-card-head">💰 Pricing</div>
            <div class="pe-card-body">
              <div class="pe-price-grid">
                <div class="pe-price-card mrp">
                  <div class="pe-price-label">Original Price (₹) <span class="req">*</span></div>
                  <div class="pe-price-input"><span class="pe-price-sym">₹</span><input type="number" name="starting_price" required min="0" step="1" value="<?=$pkg['starting_price']??''?>" placeholder="0" oninput="peDiscount()"></div>
                  <div class="pe-price-hint">Full MRP before discount</div>
                </div>
                <div class="pe-price-card sale">
                  <div class="pe-price-label">Offer Price (₹)</div>
                  <div class="pe-price-input"><span class="pe-price-sym">₹</span><input type="number" name="offer_price" min="0" step="1" value="<?=$pkg['offer_price']??''?>" placeholder="0" oninput="peDiscount()"></div>
                  <div class="pe-price-hint">Leave blank if no discount</div>
                  <div class="pe-disc-badge" id="pe_disc"></div>
                </div>
                <div class="pe-price-card child">
                  <div class="pe-price-label">Child Price (₹)</div>
                  <div class="pe-price-input"><span class="pe-price-sym">₹</span><input type="number" name="child_price" min="0" step="1" value="<?=$pkg['child_price']??''?>" placeholder="0"></div>
                  <div class="pe-price-hint">Ages 2–11 years</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── CONTENT ── -->
        <div class="pe-panel" id="pe-content">
          <div class="pe-card" style="margin-bottom:14px">
            <div class="pe-card-head">📄 Description</div>
            <div class="pe-card-body">
              <textarea name="description" rows="7" style="width:100%;border:1.5px solid #E2E8F0;border-radius:8px;padding:10px;font-family:inherit;font-size:.875rem;resize:vertical" placeholder="Write a compelling description..."><?=htmlspecialchars($pkg['description']??'')?></textarea>
            </div>
          </div>
          <div class="pe-three-cols">
            <?php
            $lists = [
                ['highlights','⭐','Highlights','Highlight item, e.g. Dal Lake Houseboat'],
                ['inclusions','✅','Inclusions','e.g. Daily breakfast included'],
                ['exclusions','❌','Exclusions','e.g. Airfare not included'],
            ];
            foreach($lists as [$fname,$icon,$title,$ph]):
                $items = json_decode($pkg[$fname]??'[]',true)?:[];
            ?>
            <div class="pe-card">
              <div class="pe-card-head"><?=$icon?> <?=$title?></div>
              <div class="pe-card-body">
                <div class="pe-list-wrap" id="pe_<?=$fname?>_list">
                  <?php foreach($items as $itm):?>
                  <div class="pe-list-row"><input type="text" value="<?=htmlspecialchars($itm)?>" placeholder="<?=$ph?>"><button type="button" onclick="this.closest('.pe-list-row').remove()">×</button></div>
                  <?php endforeach;?>
                </div>
                <button type="button" class="pe-add-btn" onclick="peAddRow('pe_<?=$fname?>_list','<?=$ph?>')">+ Add Item</button>
                <textarea name="<?=$fname?>" id="pe_<?=$fname?>_hidden" style="display:none"><?=htmlspecialchars(implode("\n",$items))?></textarea>
              </div>
            </div>
            <?php endforeach;?>
          </div>
        </div>

        <!-- ── ITINERARY ── -->
        <div class="pe-panel" id="pe-itinerary">
          <div class="pe-card">
            <div class="pe-card-head">
              🗓️ Day-wise Itinerary
              <span id="pe_itin_msg" style="margin-left:auto;font-size:.78rem;color:#16A34A;display:none">✅ Saved!</span>
            </div>
            <div class="pe-card-body">
              <?php if($pkg): ?>
              <div class="pe-itin-list" id="pe_itin">
                <?php
                $total_days = max((int)($pkg['days']??1), count($itinerary));
                for($d=1;$d<=$total_days;$d++):
                  $dd=null;
                  foreach($itinerary as $dt){if((int)$dt['day_number']===$d){$dd=$dt;break;}}
                  $meals_arr = $dd ? array_map('trim',explode(',',$dd['meals']??'')) : [];
                ?>
                <div class="pe-day" data-day="<?=$d?>">
                  <div class="pe-day-head" onclick="peToggleDay(this)">
                    <span class="pe-day-pill">Day <?=$d?></span>
                    <input type="text" class="pe-day-title" value="<?=htmlspecialchars($dd['title']??'')?>" placeholder="Day <?=$d?> title..." onclick="event.stopPropagation()">
                    <span class="pe-day-arrow">▼</span>
                  </div>
                  <div class="pe-day-body <?=$d===1?'open':''?>">
                    <div class="pe-day-grid">
                      <div class="pe-day-field">
                        <label>Meals</label>
                        <div class="pe-meals">
                          <?php $meal_options = array('Breakfast'=>'🌅','Lunch'=>'☀️','Dinner'=>'🌙'); foreach($meal_options as $ml=>$mi):?>
                          <label class="pe-meal-opt"><input type="checkbox" value="<?=$ml?>" <?=in_array($ml,$meals_arr)?'checked':''?>><?=$mi?> <?=$ml?></label>
                          <?php endforeach;?>
                        </div>
                      </div>
                      <div class="pe-day-field">
                        <label>Hotel / Stay</label>
                        <input type="text" class="pe-day-hotel" value="<?=htmlspecialchars($dd['hotel']??'')?>" placeholder="Hotel name or city">
                      </div>
                      <div class="pe-day-field full">
                        <label>Day Description</label>
                        <textarea class="pe-day-desc" rows="4" placeholder="Describe the day's activities..."><?=htmlspecialchars($dd['description']??'')?></textarea>
                      </div>
                    </div>
                  </div>
                </div>
                <?php endfor;?>
              </div>
              <div class="pe-itin-btns">
                <button type="button" class="pe-itin-save" onclick="peSaveItin()">💾 Save Itinerary</button>
                <button type="button" class="pe-day-add" onclick="peAddDay()">+ Add Day</button>
                <button type="button" class="pe-day-rem" onclick="peRemDay()">− Remove Last</button>
              </div>
              <?php else:?>
              <div style="text-align:center;padding:2.5rem;color:#94A3B8">
                <div style="font-size:3rem">📅</div>
                <p style="margin-top:.75rem">Save the package first, then add itinerary</p>
              </div>
              <?php endif;?>
            </div>
          </div>
        </div>

        <!-- ── MEDIA ── -->
        <div class="pe-panel" id="pe-media">
          <div class="pe-card">
            <div class="pe-card-head">🖼️ Cover Image</div>
            <div class="pe-card-body">
              <div class="pe-field full">
                <label>Main Image URL <span class="req">*</span></label>
                <input type="url" name="main_image" id="pe_img_url" value="<?=htmlspecialchars($pkg['main_image']??'')?>" placeholder="https://images.unsplash.com/..." oninput="pePrevImg(this.value)">
                <div class="pe-hint">Recommended: 1400×700px. Use Unsplash or your own server URL.</div>
              </div>
              <img id="pe_img_preview" class="pe-img-preview" src="<?=htmlspecialchars($pkg['main_image']??'')?>" alt="" style="<?=!empty($pkg['main_image'])?'display:block':'display:none'?>">
            </div>
          </div>
        </div>

        <!-- ── SEO ── -->
        <div class="pe-panel" id="pe-seo">
          <div class="pe-card">
            <div class="pe-card-head">🔍 SEO Settings</div>
            <div class="pe-card-body">
              <div class="pe-seo-preview">
                <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#94A3B8;margin-bottom:.5rem">Google Preview</div>
                <div class="pe-seo-url">yourdomain.com › package › <?=htmlspecialchars($pkg['slug']??'slug')?></div>
                <div class="pe-seo-title" id="pe_seo_t"><?=htmlspecialchars($pkg['seo_title']?:($pkg['name']??'Package Title'))?></div>
                <div class="pe-seo-desc" id="pe_seo_d"><?=htmlspecialchars($pkg['seo_desc']??'Add a meta description...')?></div>
              </div>
              <div class="pe-field full" style="margin-bottom:12px">
                <label>SEO Title <span style="font-size:.72rem;font-weight:400;color:#94A3B8">(50–60 chars)</span></label>
                <input type="text" name="seo_title" maxlength="70" value="<?=htmlspecialchars($pkg['seo_title']??'')?>" placeholder="<?=htmlspecialchars(($pkg['name']??'Package'))?> | Wanderlust Travel" oninput="document.getElementById('pe_seo_t').textContent=this.value||this.placeholder;document.getElementById('pe_tc1').textContent=this.value.length">
                <div class="pe-char"><span id="pe_tc1"><?=strlen($pkg['seo_title']??'')?></span>/70 chars</div>
              </div>
              <div class="pe-field full">
                <label>Meta Description <span style="font-size:.72rem;font-weight:400;color:#94A3B8">(150–160 chars)</span></label>
                <textarea name="seo_desc" maxlength="300" rows="3" oninput="document.getElementById('pe_seo_d').textContent=this.value;document.getElementById('pe_tc2').textContent=this.value.length"><?=htmlspecialchars($pkg['seo_desc']??'')?></textarea>
                <div class="pe-char"><span id="pe_tc2"><?=strlen($pkg['seo_desc']??'')?></span>/300 chars</div>
              </div>
            </div>
          </div>
        </div>

      </form>
    </div><!-- /pe-main -->

    <!-- SIDEBAR -->
    <div class="pe-side">
      <div class="pe-side-card">
        <div class="pe-side-head">🚦 Publish</div>
        <div class="pe-side-body">
          <select name="status" form="pkgForm" class="pe-status-sel">
            <option value="active"   <?=($pkg['status']??'active')==='active'?'selected':''?>>🟢 Active (Live)</option>
            <option value="draft"    <?=($pkg['status']??'')==='draft'?'selected':''?>>🟡 Draft (Hidden)</option>
            <option value="inactive" <?=($pkg['status']??'')==='inactive'?'selected':''?>>🔴 Inactive</option>
          </select>
          <label class="pe-toggle-row"><input type="checkbox" name="is_featured" form="pkgForm" <?=!empty($pkg['is_featured'])?'checked':''?>> ⭐ Featured on Homepage</label>
          <label class="pe-toggle-row"><input type="checkbox" name="is_visa_required" form="pkgForm" <?=!empty($pkg['is_visa_required'])?'checked':''?>> ✈️ Visa Required</label>
        </div>
        <div class="pe-side-foot">
          <button type="button" class="pe-publish-btn" onclick="document.getElementById('pkgForm').submit()">💾 Save Package</button>
          <a href="/admin/packages.php" class="pe-back-link">← Back to list</a>
        </div>
      </div>
      <?php if($pkg):?>
      <div class="pe-side-card">
        <div class="pe-side-head">📊 Stats</div>
        <div class="pe-side-body">
          <div class="pe-stat-row"><span>Bookings</span><strong><?=$pkg['booking_count']?></strong></div>
          <div class="pe-stat-row"><span>Rating</span><strong><?=$pkg['rating']>0?'⭐ '.$pkg['rating']:'-'?></strong></div>
          <div class="pe-stat-row"><span>Reviews</span><strong><?=$pkg['review_count']?></strong></div>
          <div class="pe-stat-row"><span>ID</span><strong>#<?=$pkg['id']?></strong></div>
        </div>
      </div>
      <?php endif;?>
    </div>

  </div><!-- /pe-layout -->
  <?php endif;?>
  </div>
</div>

<script>
/* ========== TAB SYSTEM ========== */
function peTab(name, btn) {
  /* Hide all panels */
  var panels = document.querySelectorAll('.pe-panel');
  for (var i = 0; i < panels.length; i++) {
    panels[i].style.display = 'none';
    panels[i].classList.remove('on');
  }
  /* Deactivate all tab buttons */
  var btns = document.querySelectorAll('.pe-tab-btn');
  for (var j = 0; j < btns.length; j++) {
    btns[j].classList.remove('on');
  }
  /* Show target panel */
  var panel = document.getElementById('pe-' + name);
  if (panel) { panel.style.display = 'block'; panel.classList.add('on'); }
  /* Activate clicked button */
  if (btn) btn.classList.add('on');
}

/* Init: show first panel, hide rest */
window.addEventListener('DOMContentLoaded', function() {
  var panels = document.querySelectorAll('.pe-panel');
  for (var i = 0; i < panels.length; i++) {
    if (panels[i].classList.contains('on')) {
      panels[i].style.display = 'block';
    } else {
      panels[i].style.display = 'none';
    }
  }
});

/* ========== HELPERS ========== */
function peSlug(v) {
  var el = document.getElementById('pe_slug');
  if (el) el.value = v.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
}
function peAdj(id, d) {
  var el = document.getElementById(id);
  if (el) el.value = Math.max(parseInt(el.min||0), parseInt(el.value||0) + d);
}
function peDiscount() {
  var o = parseFloat(document.querySelector('[name=starting_price]').value) || 0;
  var f = parseFloat(document.querySelector('[name=offer_price]').value) || 0;
  var b = document.getElementById('pe_disc');
  if (b) {
    if (o > 0 && f > 0 && f < o) { b.textContent = Math.round(((o-f)/o)*100) + '% OFF'; b.style.display = 'inline-block'; }
    else { b.style.display = 'none'; }
  }
}
function peAddRow(listId, ph) {
  var list = document.getElementById(listId);
  var row  = document.createElement('div');
  row.className = 'pe-list-row';
  row.innerHTML = '<input type="text" placeholder="' + ph + '"><button type="button" onclick="this.closest(\'.pe-list-row\').remove()">×</button>';
  list.appendChild(row);
  row.querySelector('input').focus();
}
function pePrevImg(url) {
  var img = document.getElementById('pe_img_preview');
  if (!img) return;
  img.src = url;
  img.style.display = url ? 'block' : 'none';
}
/* Sync list inputs to hidden textareas before submit */
document.getElementById('pkgForm') && document.getElementById('pkgForm').addEventListener('submit', function() {
  ['highlights','inclusions','exclusions'].forEach(function(fname) {
    var list   = document.getElementById('pe_' + fname + '_list');
    var hidden = document.getElementById('pe_' + fname + '_hidden');
    if (list && hidden) {
      var vals = [];
      list.querySelectorAll('input[type=text]').forEach(function(inp) {
        if (inp.value.trim()) vals.push(inp.value.trim());
      });
      hidden.value = vals.join('\n');
    }
  });
});

/* ========== ITINERARY ========== */
function peToggleDay(head) {
  var body  = head.nextElementSibling;
  var arrow = head.querySelector('.pe-day-arrow');
  var open  = body.classList.contains('open');
  body.classList.toggle('open', !open);
  body.style.display = open ? 'none' : 'block';
  if (arrow) arrow.textContent = open ? '▼' : '▲';
}
/* Init day bodies */
window.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.pe-day-body').forEach(function(b, i) {
    if (b.classList.contains('open')) { b.style.display = 'block'; }
    else { b.style.display = 'none'; }
  });
});

function peAddDay() {
  var list = document.getElementById('pe_itin');
  var n    = list.querySelectorAll('.pe-day').length + 1;
  var div  = document.createElement('div');
  div.className = 'pe-day'; div.dataset.day = n;
  div.innerHTML = '<div class="pe-day-head" onclick="peToggleDay(this)">'
    + '<span class="pe-day-pill">Day ' + n + '</span>'
    + '<input type="text" class="pe-day-title" placeholder="Day ' + n + ' title..." onclick="event.stopPropagation()">'
    + '<span class="pe-day-arrow">▲</span>'
    + '</div>'
    + '<div class="pe-day-body open" style="display:block">'
    + '<div class="pe-day-grid">'
    + '<div class="pe-day-field"><label>Meals</label><div class="pe-meals">'
    + '<label class="pe-meal-opt"><input type="checkbox" value="Breakfast">🌅 Breakfast</label>'
    + '<label class="pe-meal-opt"><input type="checkbox" value="Lunch">☀️ Lunch</label>'
    + '<label class="pe-meal-opt"><input type="checkbox" value="Dinner">🌙 Dinner</label>'
    + '</div></div>'
    + '<div class="pe-day-field"><label>Hotel / Stay</label><input type="text" class="pe-day-hotel" placeholder="Hotel name..."></div>'
    + '<div class="pe-day-field full"><label>Day Description</label><textarea class="pe-day-desc" rows="4" placeholder="Describe the day..."></textarea></div>'
    + '</div></div>';
  list.appendChild(div);
}
function peRemDay() {
  var cards = document.querySelectorAll('.pe-day');
  if (cards.length > 1) cards[cards.length-1].remove();
}
async function peSaveItin() {
  var pkgId = <?= $pkg ? (int)$pkg['id'] : 0 ?>;
  if (!pkgId) { alert('Save the package first!'); return; }
  var cards = document.querySelectorAll('.pe-day');
  var days  = [];
  cards.forEach(function(card, i) {
    var meals = [];
    card.querySelectorAll('.pe-meals input:checked').forEach(function(cb) { meals.push(cb.value); });
    days.push({
      day:   card.dataset.day || (i+1),
      title: (card.querySelector('.pe-day-title')||{}).value || '',
      desc:  (card.querySelector('.pe-day-desc')||{}).value  || '',
      meals: meals.join(','),
      hotel: (card.querySelector('.pe-day-hotel')||{}).value || ''
    });
  });
  var fd = new FormData();
  fd.append('package_id', pkgId);
  days.forEach(function(d, i) {
    Object.keys(d).forEach(function(k) { fd.append('days['+i+']['+k+']', d[k]); });
  });
  var btn = document.querySelector('.pe-itin-save');
  btn.textContent = 'Saving...'; btn.disabled = true;
  try {
    var res  = await fetch('/admin/packages.php?action=save_itin', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:fd});
    var data = await res.json();
    btn.textContent = '💾 Save Itinerary'; btn.disabled = false;
    if (data.success) {
      var msg = document.getElementById('pe_itin_msg');
      if (msg) { msg.style.display='inline'; setTimeout(function(){msg.style.display='none';},3000); }
    } else { alert('Error: ' + data.msg); }
  } catch(e) { btn.textContent='💾 Save Itinerary'; btn.disabled=false; alert('Error saving'); }
}
peDiscount();
</script>
</body>
</html>
