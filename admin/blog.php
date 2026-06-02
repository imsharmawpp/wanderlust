<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }

$action = sanitize($_GET['action'] ?? 'list');
$id     = (int)($_GET['id'] ?? 0);

/* Delete */
if ($action === 'delete' && $id && isPost()) {
    db()->prepare("DELETE FROM blog_posts WHERE id=?")->execute([$id]);
    redirect('/admin/blog.php?msg=deleted');
}

/* Save */
if (isPost() && in_array($action, ['add','edit'])) {
    $title    = sanitize($_POST['title'] ?? '');
    $slug_raw = sanitize($_POST['slug'] ?? '') ?: slugify($title);
    $d = [
        'title'        => $title,
        'slug'         => $slug_raw,
        'excerpt'      => sanitize($_POST['excerpt'] ?? ''),
        'content'      => $_POST['content'] ?? '',
        'image'        => sanitize($_POST['image'] ?? ''),
        'category'     => sanitize($_POST['category'] ?? ''),
        'tags'         => sanitize($_POST['tags'] ?? ''),
        'seo_title'    => sanitize($_POST['seo_title'] ?? ''),
        'seo_desc'     => sanitize($_POST['seo_desc'] ?? ''),
        'status'       => sanitize($_POST['status'] ?? 'draft'),
        'published_at' => (sanitize($_POST['status']??'') === 'published') ? date('Y-m-d H:i:s') : null,
        'author_id'    => $_SESSION['admin_id'],
    ];
    if ($action === 'add') {
        $cols = implode(',', array_keys($d));
        $plch = implode(',', array_fill(0, count($d), '?'));
        db()->prepare("INSERT INTO blog_posts ($cols) VALUES ($plch)")->execute(array_values($d));
        $nid = db()->lastInsertId();
        redirect("/admin/blog.php?action=edit&id=$nid&msg=saved");
    } else {
        $sets = implode(',', array_map(fn($k)=>"$k=?", array_keys($d)));
        $vals = array_values($d); $vals[] = $id;
        db()->prepare("UPDATE blog_posts SET $sets WHERE id=?")->execute($vals);
        redirect("/admin/blog.php?action=edit&id=$id&msg=saved");
    }
}

/* Fetch post for edit */
$post = null;
if ($id) { $s=db()->prepare("SELECT * FROM blog_posts WHERE id=?"); $s->execute([$id]); $post=$s->fetch(); }

/* List */
$search = sanitize($_GET['q'] ?? '');
$pg = max(1,(int)($_GET['page']??1)); $per=20; $offset=($pg-1)*$per;
$w=['1=1']; $p=[];
if ($search) { $w[]='(title LIKE ? OR category LIKE ?)'; $p[]="%$search%"; $p[]="%$search%"; }
$where='WHERE '.implode(' AND ',$w);
$cnt=db()->prepare("SELECT COUNT(*) FROM blog_posts $where"); $cnt->execute($p); $total=(int)$cnt->fetchColumn(); $tp=ceil($total/$per);
$posts=[];
if ($action==='list') {
    $s=db()->prepare("SELECT * FROM blog_posts $where ORDER BY created_at DESC LIMIT $per OFFSET $offset");
    $s->execute($p); $posts=$s->fetchAll();
}

$page_title = 'Blog Posts';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Blog | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">

  <?php if (($_GET['msg']??'')==='saved'): ?><div class="alert-success">✅ Post saved!</div><?php endif; ?>
  <?php if (($_GET['msg']??'')==='deleted'): ?><div class="alert-warn">🗑️ Post deleted.</div><?php endif; ?>

  <?php if ($action === 'list'): ?>
  <div class="page-head">
    <h1>Blog Posts (<?= $total ?>)</h1>
    <a href="?action=add" class="btn-add">+ New Post</a>
  </div>
  <div class="search-toolbar">
    <form method="GET" class="stb-form">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search posts..." class="stb-input">
      <button type="submit" class="stb-btn">Search</button>
    </form>
  </div>
  <div class="table-card">
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Views</th><th>Published</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($posts as $p2): ?>
          <tr>
            <td>
              <strong><?= htmlspecialchars($p2['title']) ?></strong>
              <small><?= htmlspecialchars($p2['slug']) ?></small>
            </td>
            <td><?= htmlspecialchars($p2['category'] ?? '-') ?></td>
            <td>
              <span class="status-pill <?= $p2['status']==='published'?'confirmed':($p2['status']==='draft'?'pending':'cancelled') ?>">
                <?= ucfirst($p2['status']) ?>
              </span>
            </td>
            <td><?= number_format($p2['views']) ?></td>
            <td><?= $p2['published_at'] ? date('d M Y', strtotime($p2['published_at'])) : '-' ?></td>
            <td>
              <a href="?action=edit&id=<?= $p2['id'] ?>" class="btn-action">Edit</a>
              <a href="/blog.php" target="_blank" class="btn-action">View</a>
              <form method="POST" action="?action=delete&id=<?= $p2['id'] ?>" style="display:inline" onsubmit="return confirm('Delete this post?')">
                <button type="submit" class="btn-action danger">Delete</button>
              </form>
            </td>
          </tr>
          <?php endforeach; if (!$posts): ?>
          <tr><td colspan="6" style="text-align:center;color:#94A3B8;padding:2rem">No posts yet. Create your first post!</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($tp>1): ?>
    <div class="pagination" style="padding:1rem">
      <?php for($i=1;$i<=$tp;$i++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i===$pg?'active':'' ?>"><?= $i ?></a><?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>

  <?php else: ?>
  <!-- ADD / EDIT FORM -->
  <div class="page-head">
    <h1><?= $action==='edit'?'Edit Post':'New Blog Post' ?></h1>
    <a href="/admin/blog.php" class="btn-back">← Back to List</a>
  </div>
  <form method="POST" class="admin-form-grid">
    <div class="af-card full">
      <h3>Post Content</h3>
      <div class="af-grid">
        <div class="af-field full"><label>Title *</label>
          <input type="text" name="title" required value="<?= htmlspecialchars($post['title']??'') ?>"
            oninput="document.getElementById('slug_f').value=this.value.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')">
        </div>
        <div class="af-field"><label>Slug (URL)</label>
          <input type="text" name="slug" id="slug_f" value="<?= htmlspecialchars($post['slug']??'') ?>">
        </div>
        <div class="af-field"><label>Category</label>
          <select name="category">
            <option value="">-- Select --</option>
            <?php foreach (['Domestic','International','Honeymoon','Adventure','Family','Luxury','Budget','Tips & Tricks'] as $c): ?>
            <option value="<?= $c ?>" <?= ($post['category']??'')===$c?'selected':'' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="af-field full"><label>Excerpt (shown on listing page)</label>
          <textarea name="excerpt" rows="2" placeholder="Short description for the blog listing..."><?= htmlspecialchars($post['excerpt']??'') ?></textarea>
        </div>
        <div class="af-field full"><label>Full Content (HTML allowed)</label>
          <textarea name="content" rows="14" placeholder="Write your full blog post here... HTML tags are supported."><?= htmlspecialchars($post['content']??'') ?></textarea>
        </div>
        <div class="af-field full"><label>Featured Image URL</label>
          <input type="url" name="image" value="<?= htmlspecialchars($post['image']??'') ?>" placeholder="https://images.unsplash.com/...">
        </div>
        <?php if (!empty($post['image'])): ?>
        <div class="af-field full"><img src="<?= htmlspecialchars($post['image']) ?>" style="max-height:140px;border-radius:8px;object-fit:cover" alt=""></div>
        <?php endif; ?>
        <div class="af-field full"><label>Tags (comma separated)</label>
          <input type="text" name="tags" value="<?= htmlspecialchars($post['tags']??'') ?>" placeholder="kashmir, travel, himalaya">
        </div>
      </div>
    </div>
    <div class="af-card">
      <h3>SEO</h3>
      <div class="af-grid">
        <div class="af-field full"><label>SEO Title</label><input type="text" name="seo_title" value="<?= htmlspecialchars($post['seo_title']??'') ?>" maxlength="70"></div>
        <div class="af-field full"><label>SEO Description</label><textarea name="seo_desc" rows="2" maxlength="160"><?= htmlspecialchars($post['seo_desc']??'') ?></textarea></div>
      </div>
    </div>
    <div class="af-card">
      <h3>Publish Settings</h3>
      <div class="af-grid">
        <div class="af-field full"><label>Status</label>
          <select name="status">
            <option value="draft" <?= ($post['status']??'draft')==='draft'?'selected':'' ?>>Draft (not visible)</option>
            <option value="published" <?= ($post['status']??'')==='published'?'selected':'' ?>>Published (live)</option>
            <option value="archived" <?= ($post['status']??'')==='archived'?'selected':'' ?>>Archived</option>
          </select>
        </div>
      </div>
    </div>
    <div class="af-actions full">
      <button type="submit" class="btn-save-pkg">💾 Save Post</button>
      <a href="/admin/blog.php" class="btn-cancel-pkg">Cancel</a>
    </div>
  </form>
  <?php endif; ?>
  </div>
</div>
</body></html>
