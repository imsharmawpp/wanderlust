<?php
require_once __DIR__ . '/config/db.php';
if (empty($_SESSION['user_id'])) { redirect('/login.php?redirect=/dashboard.php'); }

$uid  = (int)$_SESSION['user_id'];
$user = db()->prepare("SELECT * FROM users WHERE id=?"); $user->execute([$uid]); $user = $user->fetch();

$tab = sanitize($_GET['tab'] ?? 'bookings');

$bookings = db()->prepare("SELECT b.*, COALESCE(p.name,h.name) AS item_name, COALESCE(p.main_image,'') AS img FROM bookings b LEFT JOIN packages p ON b.package_id=p.id LEFT JOIN hotels h ON b.hotel_id=h.id WHERE b.user_id=? ORDER BY b.created_at DESC");
$bookings->execute([$uid]); $bookings = $bookings->fetchAll();

$wishlist_q = db()->prepare("SELECT w.*, p.name,p.slug,p.offer_price,p.starting_price,p.nights,p.days,p.main_image FROM wishlist w LEFT JOIN packages p ON w.ref_id=p.id WHERE w.user_id=? AND w.type='package'");
$wishlist_q->execute([$uid]); $wishlist = $wishlist_q->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Dashboard | Wanderlust Travel</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.dash-page{padding:90px 0 60px;min-height:100vh;background:#F8FAFC}
.dash-layout{display:grid;grid-template-columns:240px 1fr;gap:28px;padding-top:2rem;align-items:start}
.dash-sidebar{background:#fff;border:1px solid #E2E8F0;border-radius:14px;overflow:hidden}
.dash-profile{padding:1.5rem;border-bottom:1px solid #E2E8F0;text-align:center}
.dash-avatar{width:64px;height:64px;border-radius:50%;background:#2563EB;color:#fff;font-size:1.3rem;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto .75rem}
.dash-profile strong{display:block;font-size:1rem;font-weight:700}
.dash-profile small{font-size:.8rem;color:#94A3B8}
.dash-nav a{display:flex;align-items:center;gap:10px;padding:12px 20px;font-size:.875rem;font-weight:600;color:#475569;text-decoration:none;transition:all .2s;border-left:3px solid transparent}
.dash-nav a:hover{color:#2563EB;background:#EFF6FF}
.dash-nav a.active{color:#2563EB;background:#EFF6FF;border-left-color:#2563EB}
.dash-nav a span{font-size:1rem}
.dash-main{}
.dash-card{background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:1.5rem;margin-bottom:20px}
.dash-card h2{font-family:'Clash Display',sans-serif;font-size:1.2rem;font-weight:700;margin-bottom:1.25rem}
.bk-row{display:grid;grid-template-columns:1fr auto;gap:16px;align-items:center;padding:16px 0;border-bottom:1px solid #F1F5F9}
.bk-row:last-child{border-bottom:none}
.bk-info strong{display:block;font-size:.9rem;font-weight:700;margin-bottom:4px}
.bk-meta{display:flex;flex-wrap:wrap;gap:10px;font-size:.78rem;color:#94A3B8}
.bk-meta span{display:flex;align-items:center;gap:4px}
.bk-status{font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:20px;margin-bottom:6px}
.bk-status.confirmed{background:#F0FDF4;color:#16A34A}
.bk-status.pending{background:#FFFBEB;color:#B45309}
.bk-status.cancelled{background:#FEF2F2;color:#DC2626}
.bk-amount strong{font-size:1.05rem;color:#0F172A}
.bk-amount small{display:block;font-size:.75rem;color:#94A3B8}
.btn-bk-view{font-size:.8rem;font-weight:700;color:#2563EB;border:1.5px solid #2563EB;border-radius:7px;padding:6px 14px;text-decoration:none;display:block;text-align:center;margin-top:6px;white-space:nowrap}
.wish-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}
.wish-card{border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;text-decoration:none;color:inherit;transition:transform .2s,box-shadow .2s}
.wish-card:hover{transform:translateY(-3px);box-shadow:0 6px 20px rgba(0,0,0,.08)}
.wish-card img{width:100%;height:130px;object-fit:cover}
.wish-body{padding:.75rem}
.wish-body strong{display:block;font-size:.875rem;font-weight:700;margin-bottom:4px}
.wish-body small{font-size:.78rem;color:#94A3B8}
.wish-body span{font-size:.95rem;font-weight:700;color:#2563EB}
.profile-form{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.pf-group label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94A3B8;margin-bottom:5px}
.pf-group input,.pf-group select{width:100%;height:42px;border:1.5px solid #E2E8F0;border-radius:8px;padding:0 12px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.875rem;color:#0F172A}
.pf-group input:focus{outline:none;border-color:#2563EB}
.btn-save{background:#2563EB;color:#fff;border:none;border-radius:9px;padding:11px 28px;font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;cursor:pointer;margin-top:.5rem}
.empty-state{text-align:center;padding:2.5rem;color:#94A3B8}
.empty-state div{font-size:2.5rem;margin-bottom:.75rem}
@media(max-width:768px){.dash-layout{grid-template-columns:1fr}.dash-sidebar{display:flex;overflow-x:auto}.dash-profile{display:none}.dash-nav{display:flex;padding:.5rem}.dash-nav a{white-space:nowrap;border-left:none;border-bottom:2px solid transparent;padding:8px 14px}.wish-grid{grid-template-columns:1fr}.profile-form{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<div class="dash-page">
  <div class="container">
    <div class="dash-layout">
      <!-- Sidebar -->
      <aside class="dash-sidebar">
        <div class="dash-profile">
          <div class="dash-avatar"><?= strtoupper(substr($user['name'],0,2)) ?></div>
          <strong><?= htmlspecialchars($user['name']) ?></strong>
          <small><?= htmlspecialchars($user['email']) ?></small>
        </div>
        <nav class="dash-nav">
          <a href="?tab=bookings" class="<?= $tab==='bookings'?'active':'' ?>"><span>📋</span> My Bookings</a>
          <a href="?tab=wishlist" class="<?= $tab==='wishlist'?'active':'' ?>"><span>❤️</span> Wishlist</a>
          <a href="?tab=profile" class="<?= $tab==='profile'?'active':'' ?>"><span>👤</span> My Profile</a>
          <a href="/logout.php"><span>🚪</span> Logout</a>
        </nav>
      </aside>

      <!-- Main -->
      <main class="dash-main">
        <?php if ($tab === 'bookings'): ?>
        <div class="dash-card">
          <h2>My Bookings (<?= count($bookings) ?>)</h2>
          <?php if ($bookings): foreach ($bookings as $b): ?>
          <div class="bk-row">
            <div class="bk-info">
              <div class="bk-status <?= $b['booking_status'] ?>"><?= ucfirst($b['booking_status']) ?></div>
              <strong><?= htmlspecialchars($b['item_name'] ?? 'Package') ?></strong>
              <div class="bk-meta">
                <span>🔖 <?= htmlspecialchars($b['booking_ref']) ?></span>
                <?php if ($b['travel_date']): ?><span>📅 <?= date('d M Y', strtotime($b['travel_date'])) ?></span><?php endif; ?>
                <span>👥 <?= $b['num_adults'] ?> Adults</span>
              </div>
            </div>
            <div style="text-align:right">
              <div class="bk-amount">
                <strong>₹<?= number_format($b['total_amount']) ?></strong>
                <small>Due: ₹<?= number_format($b['due_amount']) ?></small>
              </div>
              <a href="/booking-confirm.php?ref=<?= urlencode($b['booking_ref']) ?>" class="btn-bk-view">View Details</a>
            </div>
          </div>
          <?php endforeach; else: ?>
          <div class="empty-state"><div>🧳</div><p>No bookings yet.</p><a href="/packages.php" class="btn-primary-sm">Explore Packages</a></div>
          <?php endif; ?>
        </div>

        <?php elseif ($tab === 'wishlist'): ?>
        <div class="dash-card">
          <h2>Saved Packages (<?= count($wishlist) ?>)</h2>
          <?php if ($wishlist): ?>
          <div class="wish-grid">
            <?php foreach ($wishlist as $w): $wp=$w['offer_price']??$w['starting_price']; ?>
            <a href="/package-detail.php?slug=<?= urlencode($w['slug']) ?>" class="wish-card">
              <img src="<?= htmlspecialchars($w['main_image']?:'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=300&q=60') ?>" alt="<?= htmlspecialchars($w['name']) ?>">
              <div class="wish-body">
                <strong><?= htmlspecialchars($w['name']) ?></strong>
                <small><?= $w['nights'] ?>N/<?= $w['days'] ?>D</small><br>
                <span>₹<?= number_format($wp) ?></span>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="empty-state"><div>💙</div><p>No saved packages yet.</p><a href="/packages.php" class="btn-primary-sm">Browse Packages</a></div>
          <?php endif; ?>
        </div>

        <?php elseif ($tab === 'profile'): ?>
        <div class="dash-card">
          <h2>My Profile</h2>
          <?php
          if (isPost() && ($_POST['action']??'') === 'update_profile') {
              db()->prepare("UPDATE users SET name=?,phone=?,city=?,state=? WHERE id=?")->execute([sanitize($_POST['name']),sanitize($_POST['phone']),sanitize($_POST['city']??''),sanitize($_POST['state']??''),$uid]);
              $user['name']=$_POST['name'];$user['phone']=$_POST['phone'];
              echo '<div style="background:#F0FDF4;color:#16A34A;padding:10px 14px;border-radius:8px;margin-bottom:1rem;font-size:.875rem">✅ Profile updated successfully!</div>';
          }
          ?>
          <form method="POST">
            <input type="hidden" name="action" value="update_profile">
            <div class="profile-form">
              <div class="pf-group"><label>Full Name</label><input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required></div>
              <div class="pf-group"><label>Email (read-only)</label><input type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background:#F8FAFC;color:#94A3B8"></div>
              <div class="pf-group"><label>Mobile Number</label><input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']??'') ?>"></div>
              <div class="pf-group"><label>City</label><input type="text" name="city" value="<?= htmlspecialchars($user['city']??'') ?>"></div>
              <div class="pf-group"><label>State</label><input type="text" name="state" value="<?= htmlspecialchars($user['state']??'') ?>"></div>
            </div>
            <button type="submit" class="btn-save">Save Changes</button>
          </form>
        </div>
        <?php endif; ?>
      </main>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
