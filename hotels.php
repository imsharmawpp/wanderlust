<?php
require_once __DIR__ . '/config/db.php';

$city    = sanitize($_GET['city']    ?? '');
$stars   = (int)($_GET['stars']      ?? 0);
$checkin = sanitize($_GET['checkin'] ?? date('Y-m-d', strtotime('+1 day')));
$checkout= sanitize($_GET['checkout']?? date('Y-m-d', strtotime('+2 day')));
$rooms   = max(1,(int)($_GET['rooms']?? 1));
$adults  = max(1,(int)($_GET['adults']??2));
$sort    = in_array($_GET['sort']??'',['price_asc','price_desc','rating']) ? $_GET['sort'] : 'rating';
$page    = max(1,(int)($_GET['page']??1)); $per=12; $offset=($page-1)*$per;

$where=['h.status=\'active\''];$params=[];
if($city){$where[]='(h.city LIKE ? OR h.state LIKE ?)';$params[]="%$city%";$params[]="%$city%";}
if($stars>0){$where[]='h.star_rating=?';$params[]=$stars;}
$w='WHERE '.implode(' AND ',$where);
$order=match($sort){'price_asc'=>'r.base_price ASC','price_desc'=>'r.base_price DESC',default=>'h.rating DESC'};

$total=(int)db()->prepare("SELECT COUNT(DISTINCT h.id) FROM hotels h LEFT JOIN room_types r ON r.hotel_id=h.id $w")->execute($params) ? db()->prepare("SELECT COUNT(DISTINCT h.id) FROM hotels h LEFT JOIN room_types r ON r.hotel_id=h.id $w")->execute($params) : 0;
// Simple total count
$cnt=db()->prepare("SELECT COUNT(*) FROM hotels h $w");$cnt->execute($params);$total=(int)$cnt->fetchColumn();
$total_pages=ceil($total/$per);

$stmt=db()->prepare("SELECT h.*, MIN(r.base_price) AS min_price FROM hotels h LEFT JOIN room_types r ON r.hotel_id=h.id $w GROUP BY h.id ORDER BY $order LIMIT $per OFFSET $offset");
$stmt->execute($params);$hotels=$stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hotel Booking<?= $city?" - ".ucfirst($city):"" ?> | Wanderlust</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<link rel="stylesheet" href="/css/hotels.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="hotel-search-bar">
  <div class="container">
    <form method="GET" class="hsb-form">
      <div class="hsb-field"><label>City / Hotel</label><input type="text" name="city" value="<?= htmlspecialchars($city) ?>" placeholder="Delhi, Mumbai, Goa..."></div>
      <div class="hsb-field"><label>Check-in</label><input type="date" name="checkin" value="<?= htmlspecialchars($checkin) ?>"></div>
      <div class="hsb-field"><label>Check-out</label><input type="date" name="checkout" value="<?= htmlspecialchars($checkout) ?>"></div>
      <div class="hsb-field sm"><label>Rooms</label><input type="number" name="rooms" value="<?= $rooms ?>" min="1" max="10"></div>
      <div class="hsb-field sm"><label>Adults</label><input type="number" name="adults" value="<?= $adults ?>" min="1" max="20"></div>
      <button type="submit" class="hsb-btn">Search</button>
    </form>
  </div>
</div>

<div class="container hotel-page-layout">
  <aside class="filter-sidebar">
    <form method="GET" id="hf">
      <input type="hidden" name="city" value="<?= htmlspecialchars($city) ?>">
      <input type="hidden" name="checkin" value="<?= htmlspecialchars($checkin) ?>">
      <input type="hidden" name="checkout" value="<?= htmlspecialchars($checkout) ?>">
      <div class="filter-block">
        <h4>Star Rating</h4>
        <?php foreach([5,4,3,2,1] as $s): ?>
        <label class="check-label"><input type="radio" name="stars" value="<?= $s ?>" onchange="this.form.submit()" <?= $stars===$s?'checked':'' ?>> <?= str_repeat('★',$s) ?></label>
        <?php endforeach; ?>
        <label class="check-label"><input type="radio" name="stars" value="0" onchange="this.form.submit()" <?= $stars===0?'checked':'' ?>> All</label>
      </div>
      <div class="filter-block">
        <h4>Sort By</h4>
        <select name="sort" onchange="this.form.submit()" class="filter-select">
          <option value="rating" <?= $sort==='rating'?'selected':'' ?>>Highest Rated</option>
          <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: High to Low</option>
        </select>
      </div>
    </form>
  </aside>

  <main class="hotel-listing">
    <div class="sort-bar"><span><?= $total ?> hotels found<?= $city?" in ".ucfirst($city):"" ?></span></div>
    <?php if($hotels): foreach($hotels as $h): $price=$h['min_price']??0; $nights=max(1,(strtotime($checkout)-strtotime($checkin))/86400); ?>
    <div class="hotel-card">
      <div class="hc-img">
        <img src="<?= htmlspecialchars($h['main_image']?:'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=400&q=70') ?>" alt="<?= htmlspecialchars($h['name']) ?>" loading="lazy">
        <span class="stars-pill"><?= str_repeat('★',$h['star_rating']) ?></span>
      </div>
      <div class="hc-body">
        <div class="hc-top">
          <div>
            <h3><?= htmlspecialchars($h['name']) ?></h3>
            <p class="hc-loc">📍 <?= htmlspecialchars($h['city'].', '.($h['state']??'')) ?></p>
            <?php if($h['rating']>0): ?><span class="hc-rating">⭐ <?= number_format($h['rating'],1) ?> · <?= $h['review_count'] ?> reviews</span><?php endif; ?>
          </div>
          <div class="hc-price">
            <strong>₹<?= number_format($price) ?></strong>
            <small>/night</small>
            <?php if($nights>1): ?><p class="total-nights">₹<?= number_format($price*$nights) ?> total (<?= (int)$nights ?> nights)</p><?php endif; ?>
          </div>
        </div>
        <?php if($h['amenities']): $am=json_decode($h['amenities'],true)??[]; ?>
        <div class="hc-amenities">
          <?php foreach(array_slice($am,0,6) as $a): ?>
          <span>✓ <?= htmlspecialchars($a) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="hc-actions">
          <a href="/hotel-detail.php?slug=<?= urlencode($h['slug']) ?>&checkin=<?= urlencode($checkin) ?>&checkout=<?= urlencode($checkout) ?>&rooms=<?= $rooms ?>&adults=<?= $adults ?>" class="btn-view-hotel">View Rooms</a>
        </div>
      </div>
    </div>
    <?php endforeach; else: ?>
    <div class="no-results"><p>🔍 No hotels found. Try a different city or dates.</p></div>
    <?php endif; ?>

    <?php if($total_pages>1): ?>
    <div class="pagination">
      <?php for($i=1;$i<=$total_pages;$i++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/js/main.js"></script>
</body></html>
