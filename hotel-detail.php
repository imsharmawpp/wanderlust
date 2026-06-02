<?php
require_once __DIR__ . '/config/db.php';

$slug     = sanitize($_GET['slug']    ?? '');
$id       = (int)($_GET['id']         ?? 0);
$checkin  = sanitize($_GET['checkin'] ?? date('Y-m-d', strtotime('+1 day')));
$checkout = sanitize($_GET['checkout']?? date('Y-m-d', strtotime('+2 day')));
$rooms    = max(1,(int)($_GET['rooms']  ?? 1));
$adults   = max(1,(int)($_GET['adults'] ?? 2));

$nights = max(1, (int)((strtotime($checkout) - strtotime($checkin)) / 86400));

$sql  = $slug
    ? "SELECT h.*,d.name AS dest_name FROM hotels h LEFT JOIN destinations d ON h.destination_id=d.id WHERE h.slug=? AND h.status='active'"
    : "SELECT h.*,d.name AS dest_name FROM hotels h LEFT JOIN destinations d ON h.destination_id=d.id WHERE h.id=? AND h.status='active'";
$stmt = db()->prepare($sql); $stmt->execute([$slug ?: $id]);
$hotel = $stmt->fetch();
if (!$hotel) { header('Location: /hotels.php'); exit; }

$room_types = db()->prepare("SELECT * FROM room_types WHERE hotel_id=? AND status='active' ORDER BY base_price");
$room_types->execute([$hotel['id']]); $room_types = $room_types->fetchAll();

$reviews = db()->prepare("SELECT r.*,u.name AS user_name FROM reviews r LEFT JOIN users u ON r.user_id=u.id WHERE r.ref_id=? AND r.type='hotel' AND r.status='approved' ORDER BY r.created_at DESC LIMIT 5");
$reviews->execute([$hotel['id']]); $reviews = $reviews->fetchAll();

$amenities = json_decode($hotel['amenities'] ?? '[]', true) ?: [];
$gallery   = json_decode($hotel['gallery']   ?? '[]', true) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($hotel['name']) ?> | Wanderlust Hotels</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.hotel-page{padding:68px 0 0}
.hotel-hero{height:420px;background:url('<?= htmlspecialchars($hotel['main_image']?:'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1400&q=80') ?>') center/cover no-repeat;position:relative}
.hotel-hero-overlay{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.75),rgba(0,0,0,.2) 60%,transparent);display:flex;align-items:flex-end;padding-bottom:2rem}
.hotel-hero h1{font-family:'Clash Display',sans-serif;font-size:clamp(1.8rem,4vw,2.8rem);font-weight:700;color:#fff;margin-bottom:.5rem}
.hotel-hero-meta{display:flex;flex-wrap:wrap;gap:14px;color:rgba(255,255,255,.85);font-size:.875rem}
.stars-lg{color:#FBBF24;font-size:1.1rem}
.hotel-detail-layout{display:grid;grid-template-columns:1fr 320px;gap:32px;padding:40px 0 60px;align-items:start}
.h-section{margin-bottom:2rem;padding-bottom:2rem;border-bottom:1px solid #E2E8F0}
.h-section:last-child{border-bottom:none}
.h-section h2{font-family:'Clash Display',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:1rem}
.amenities-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.amenity-tag{font-size:.82rem;color:#475569;background:#F8FAFC;border:1px solid #E2E8F0;padding:7px 12px;border-radius:8px;display:flex;align-items:center;gap:6px}
.gallery-row{display:grid;grid-template-columns:2fr 1fr 1fr;grid-template-rows:180px 180px;gap:8px}
.g-item{overflow:hidden;border-radius:8px}
.g-item img{width:100%;height:100%;object-fit:cover;transition:transform .4s;cursor:pointer}
.g-item:hover img{transform:scale(1.05)}
.g-item:first-child{grid-row:span 2}

/* Room cards */
.room-card{border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;margin-bottom:14px;display:grid;grid-template-columns:220px 1fr}
.rc-img{height:100%;overflow:hidden}
.rc-img img{width:100%;height:100%;object-fit:cover;min-height:160px}
.rc-body{padding:1.25rem;display:flex;flex-direction:column;justify-content:space-between}
.rc-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:10px}
.rc-name{font-family:'Clash Display',sans-serif;font-size:1.05rem;font-weight:700}
.rc-price strong{font-family:'Clash Display',sans-serif;font-size:1.4rem;font-weight:700;color:#0F172A}
.rc-price small{display:block;font-size:.72rem;color:#94A3B8}
.rc-price .total{font-size:.8rem;color:#2563EB;font-weight:600}
.rc-features{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
.rc-feat{font-size:.75rem;color:#475569;background:#F8FAFC;border:1px solid #E2E8F0;padding:3px 9px;border-radius:5px}
.rc-foot{display:flex;justify-content:flex-end}
.btn-book-room{background:#2563EB;color:#fff;font-size:.875rem;font-weight:700;padding:10px 22px;border-radius:9px;text-decoration:none;transition:background .2s;white-space:nowrap}
.btn-book-room:hover{background:#1D4ED8}

/* Booking sidebar */
.hotel-bk-card{background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:1.5rem;position:sticky;top:100px}
.hotel-bk-card h3{font-family:'Clash Display',sans-serif;font-size:1.1rem;font-weight:700;margin-bottom:1rem}
.hbk-field{margin-bottom:12px}
.hbk-field label{display:block;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#94A3B8;margin-bottom:4px}
.hbk-field input,.hbk-field select{width:100%;height:42px;border:1.5px solid #E2E8F0;border-radius:8px;padding:0 12px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.875rem;color:#0F172A}
.hbk-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.btn-check-avail{width:100%;height:44px;background:#2563EB;color:#fff;border:none;border-radius:9px;font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;font-size:.9rem;cursor:pointer;transition:background .2s;margin-top:4px}
.btn-check-avail:hover{background:#1D4ED8}
.policy-box{background:#FFFBEB;border-radius:9px;padding:.75rem 1rem;font-size:.78rem;color:#78350F;margin-top:.75rem;line-height:1.6}

@media(max-width:900px){.hotel-detail-layout{grid-template-columns:1fr}.hotel-bk-card{position:static}.room-card{grid-template-columns:1fr}.amenities-grid{grid-template-columns:repeat(2,1fr)}}
</style>
</head>
<body class="hotel-page">
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="hotel-hero">
  <div class="hotel-hero-overlay">
    <div class="container" style="width:100%">
      <div class="breadcrumb light"><a href="/">Home</a> › <a href="/hotels.php">Hotels</a> › <span><?= htmlspecialchars($hotel['name']) ?></span></div>
      <h1><?= htmlspecialchars($hotel['name']) ?></h1>
      <div class="hotel-hero-meta">
        <span class="stars-lg"><?= str_repeat('★', $hotel['star_rating']) ?></span>
        <span>📍 <?= htmlspecialchars($hotel['city'].', '.($hotel['state']??'').', '.$hotel['country']) ?></span>
        <?php if ($hotel['rating']>0): ?><span>⭐ <?= number_format($hotel['rating'],1) ?> · <?= $hotel['review_count'] ?> reviews</span><?php endif; ?>
        <span>🕐 Check-in: <?= date('g:i A',strtotime($hotel['check_in_time']??'14:00:00')) ?></span>
      </div>
    </div>
  </div>
</div>

<div class="container hotel-detail-layout">
  <div class="hotel-main">

    <!-- Gallery -->
    <?php if ($gallery): ?>
    <div class="h-section">
      <h2>Photos</h2>
      <div class="gallery-row">
        <?php foreach (array_slice($gallery,0,5) as $img): ?>
        <div class="g-item"><img src="<?= htmlspecialchars($img) ?>" alt="Hotel photo" loading="lazy"></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- About -->
    <div class="h-section">
      <h2>About <?= htmlspecialchars($hotel['name']) ?></h2>
      <p style="font-size:.95rem;color:#475569;line-height:1.8"><?= $hotel['description'] ? nl2br(htmlspecialchars($hotel['description'])) : 'Contact us for hotel details.' ?></p>
    </div>

    <!-- Amenities -->
    <?php if ($amenities): ?>
    <div class="h-section">
      <h2>Amenities</h2>
      <div class="amenities-grid">
        <?php foreach ($amenities as $a): ?>
        <div class="amenity-tag">✓ <?= htmlspecialchars($a) ?></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Room Types -->
    <div class="h-section" id="rooms">
      <h2>Available Rooms</h2>
      <?php if ($room_types): foreach ($room_types as $rt):
        $nightly  = $rt['base_price'];
        $subtotal = $nightly * $nights * $rooms;
        $gst      = round($subtotal * 0.12);
        $total    = $subtotal + $gst;
        $room_amenities = json_decode($rt['amenities']??'[]',true) ?: [];
      ?>
      <div class="room-card">
        <div class="rc-img">
          <?php $rimgs = json_decode($rt['images']??'[]',true); ?>
          <img src="<?= htmlspecialchars($rimgs[0] ?? $hotel['main_image'] ?? 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=300&q=70') ?>" alt="<?= htmlspecialchars($rt['name']) ?>">
        </div>
        <div class="rc-body">
          <div>
            <div class="rc-head">
              <div>
                <div class="rc-name"><?= htmlspecialchars($rt['name']) ?></div>
                <div style="font-size:.8rem;color:#94A3B8;margin-top:3px">Max <?= $rt['max_adults'] ?> adults<?= $rt['max_children']?' · '.$rt['max_children'].' children':'' ?><?= $rt['size_sqft']?' · '.$rt['size_sqft'].' sqft':'' ?></div>
              </div>
              <div class="rc-price">
                <strong>₹<?= number_format($nightly) ?></strong>
                <small>/night + tax</small>
                <?php if ($nights > 1): ?>
                <div class="total">₹<?= number_format($total) ?> total (<?= $nights ?>N)</div>
                <?php endif; ?>
              </div>
            </div>
            <div class="rc-features">
              <?php if ($rt['breakfast_included']): ?><span class="rc-feat">🍳 Breakfast included</span><?php endif; ?>
              <?php if ($rt['extra_bed_allowed']): ?><span class="rc-feat">🛏️ Extra bed ₹<?= number_format($rt['extra_bed_price']) ?></span><?php endif; ?>
              <?php foreach (array_slice($room_amenities,0,3) as $a): ?><span class="rc-feat"><?= htmlspecialchars($a) ?></span><?php endforeach; ?>
            </div>
          </div>
          <div class="rc-foot">
            <a href="/booking.php?hotel=<?= $hotel['id'] ?>&room=<?= $rt['id'] ?>&checkin=<?= urlencode($checkin) ?>&checkout=<?= urlencode($checkout) ?>&rooms=<?= $rooms ?>&adults=<?= $adults ?>" class="btn-book-room">Select Room →</a>
          </div>
        </div>
      </div>
      <?php endforeach; else: ?>
      <p style="color:#94A3B8">No rooms configured yet. Please <a href="/contact.php" style="color:#2563EB">contact us</a> to check availability.</p>
      <?php endif; ?>
    </div>

    <!-- Policies -->
    <div class="h-section">
      <h2>Hotel Policies</h2>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div class="policy-box"><strong>Check-in</strong><br><?= date('g:i A',strtotime($hotel['check_in_time']??'14:00:00')) ?> onwards</div>
        <div class="policy-box"><strong>Check-out</strong><br>Before <?= date('g:i A',strtotime($hotel['check_out_time']??'11:00:00')) ?></div>
        <?php if ($hotel['cancellation_policy']): ?>
        <div class="policy-box" style="grid-column:span 2"><strong>Cancellation</strong><br><?= nl2br(htmlspecialchars($hotel['cancellation_policy'])) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Reviews -->
    <?php if ($reviews): ?>
    <div class="h-section">
      <h2>Guest Reviews</h2>
      <div style="display:flex;flex-direction:column;gap:14px">
        <?php foreach ($reviews as $r): ?>
        <div style="border:1px solid #E2E8F0;border-radius:10px;padding:1rem">
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:.5rem">
            <div style="width:36px;height:36px;border-radius:50%;background:#EFF6FF;color:#2563EB;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700"><?= strtoupper(substr($r['user_name']??'G',0,2)) ?></div>
            <div><strong style="display:block;font-size:.875rem"><?= htmlspecialchars($r['user_name']??'Guest') ?></strong><span style="color:#FBBF24"><?= str_repeat('★',$r['rating']) ?></span></div>
            <span style="margin-left:auto;font-size:.75rem;color:#94A3B8"><?= date('M Y',strtotime($r['created_at'])) ?></span>
          </div>
          <p style="font-size:.875rem;color:#475569;line-height:1.7"><?= htmlspecialchars($r['review']) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /hotel-main -->

  <!-- SIDEBAR -->
  <aside>
    <div class="hotel-bk-card">
      <h3>Check Availability</h3>
      <form method="GET" action="/hotel-detail.php">
        <input type="hidden" name="slug" value="<?= htmlspecialchars($hotel['slug']) ?>">
        <div class="hbk-field"><label>Check-in</label><input type="date" name="checkin" value="<?= $checkin ?>" min="<?= date('Y-m-d') ?>"></div>
        <div class="hbk-field"><label>Check-out</label><input type="date" name="checkout" value="<?= $checkout ?>"></div>
        <div class="hbk-row">
          <div class="hbk-field"><label>Rooms</label><input type="number" name="rooms" min="1" max="10" value="<?= $rooms ?>"></div>
          <div class="hbk-field"><label>Adults</label><input type="number" name="adults" min="1" max="20" value="<?= $adults ?>"></div>
        </div>
        <button type="submit" class="btn-check-avail">Check Availability</button>
      </form>
      <div class="policy-box" style="margin-top:.75rem">
        📅 <?= $nights ?> night<?= $nights>1?'s':'' ?> · <?= date('d M',strtotime($checkin)) ?> → <?= date('d M',strtotime($checkout)) ?>
      </div>
      <div style="margin-top:1rem;display:flex;flex-direction:column;gap:8px">
        <div style="font-size:.78rem;color:#475569">🔒 Free cancellation on most rooms</div>
        <div style="font-size:.78rem;color:#475569">✅ No prepayment needed – pay at hotel</div>
        <div style="font-size:.78rem;color:#475569">📞 24/7 customer support</div>
      </div>
    </div>
    <div style="margin-top:14px;background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:1.25rem">
      <p style="font-size:.82rem;color:#94A3B8;margin-bottom:.75rem">Need help booking?</p>
      <a href="https://wa.me/919876543210?text=Hi,+I+want+to+book+<?= urlencode($hotel['name']) ?>" target="_blank" style="display:block;background:#F0FDF4;color:#16A34A;border:1.5px solid #16A34A;border-radius:9px;padding:10px;text-align:center;font-size:.875rem;font-weight:700;text-decoration:none;margin-bottom:8px">💬 WhatsApp Us</a>
      <a href="tel:+919876543210" style="display:block;background:#EFF6FF;color:#2563EB;border:1.5px solid #2563EB;border-radius:9px;padding:10px;text-align:center;font-size:.875rem;font-weight:700;text-decoration:none">📞 Call Now</a>
    </div>
  </aside>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/js/main.js"></script>
</body></html>
