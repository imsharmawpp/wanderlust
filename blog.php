<?php
require_once __DIR__ . '/config/db.php';
$cat  = sanitize($_GET['cat']  ?? '');
$page = max(1,(int)($_GET['page']??1)); $per=9; $offset=($page-1)*$per;
$w=['status=\'published\'']; $p=[];
if($cat){$w[]='category=?';$p[]=$cat;}
$where='WHERE '.implode(' AND ',$w);
$cnt=db()->prepare("SELECT COUNT(*) FROM blog_posts $where");$cnt->execute($p);$total=(int)$cnt->fetchColumn();
$stmt=db()->prepare("SELECT * FROM blog_posts $where ORDER BY published_at DESC LIMIT $per OFFSET $offset");
$stmt->execute($p);$posts=$stmt->fetchAll();
$cats=db()->query("SELECT DISTINCT category FROM blog_posts WHERE status='published' AND category IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Travel Blog | Wanderlust</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.blog-page{padding:110px 0 60px;min-height:100vh}
.blog-header{background:#0F172A;padding:80px 0 40px;color:#fff;text-align:center;margin-bottom:0}
.blog-header h1{font-family:'Clash Display',sans-serif;font-size:2.2rem;font-weight:700;margin-bottom:.5rem}
.blog-header p{color:#94A3B8}
.blog-cats{display:flex;justify-content:center;flex-wrap:wrap;gap:8px;padding:28px 0;border-bottom:1px solid #E2E8F0}
.blog-cat-btn{font-size:.85rem;font-weight:600;color:#475569;border:1.5px solid #E2E8F0;border-radius:25px;padding:7px 18px;text-decoration:none;transition:all .2s}
.blog-cat-btn:hover,.blog-cat-btn.active{background:#2563EB;color:#fff;border-color:#2563EB}
.blog-container{padding:40px 0 60px}
.blog-grid-lg{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
.bc{text-decoration:none;color:inherit;border:1px solid #E2E8F0;border-radius:14px;overflow:hidden;transition:transform .2s,box-shadow .2s;background:#fff}
.bc:hover{transform:translateY(-4px);box-shadow:0 8px 28px rgba(0,0,0,.1)}
.bc-img{height:210px;overflow:hidden;position:relative}
.bc-img img{width:100%;height:100%;object-fit:cover;transition:transform .4s}
.bc:hover .bc-img img{transform:scale(1.05)}
.bc-cat{position:absolute;top:12px;left:12px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;background:#2563EB;color:#fff;padding:3px 10px;border-radius:20px}
.bc-body{padding:1.25rem}
.bc-date{font-size:.75rem;color:#94A3B8;margin-bottom:.5rem}
.bc-body h2{font-family:'Clash Display',sans-serif;font-size:1.05rem;font-weight:700;color:#0F172A;margin-bottom:.5rem;line-height:1.4}
.bc-body p{font-size:.85rem;color:#475569;line-height:1.65}
.bc-read{margin-top:.75rem;font-size:.82rem;font-weight:700;color:#2563EB}
.no-posts{text-align:center;padding:4rem;color:#94A3B8}
@media(max-width:768px){.blog-grid-lg{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<div class="blog-header">
  <div class="container">
    <p class="eyebrow" style="color:#60A5FA">Travel Inspiration</p>
    <h1>From Our Travel Blog</h1>
    <p>Tips, guides, and stories from 50+ destinations</p>
  </div>
</div>
<div class="container">
  <div class="blog-cats">
    <a href="/blog.php" class="blog-cat-btn <?= !$cat?'active':'' ?>">All Posts</a>
    <?php foreach($cats as $c): ?>
    <a href="/blog.php?cat=<?= urlencode($c) ?>" class="blog-cat-btn <?= $cat===$c?'active':'' ?>"><?= htmlspecialchars(ucfirst($c)) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="blog-container">
    <?php if($posts): ?>
    <div class="blog-grid-lg">
      <?php foreach($posts as $post): ?>
      <a href="/blog/<?= urlencode($post['slug']) ?>" class="bc">
        <div class="bc-img">
          <img src="<?= htmlspecialchars($post['image']?:'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&q=70') ?>" alt="<?= htmlspecialchars($post['title']) ?>" loading="lazy">
          <?php if($post['category']): ?><span class="bc-cat"><?= htmlspecialchars($post['category']) ?></span><?php endif; ?>
        </div>
        <div class="bc-body">
          <p class="bc-date"><?= $post['published_at']?date('d M Y',strtotime($post['published_at'])):'' ?></p>
          <h2><?= htmlspecialchars($post['title']) ?></h2>
          <p><?= htmlspecialchars($post['excerpt'] ?: substr(strip_tags($post['content']??''),0,120)) ?>...</p>
          <span class="bc-read">Read Article →</span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="no-posts">📝 No posts yet. Check back soon!</div>
    <?php endif; ?>

    <?php $tp=ceil($total/$per); if($tp>1): ?>
    <div class="pagination" style="margin-top:2.5rem">
      <?php for($i=1;$i<=$tp;$i++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body></html>
