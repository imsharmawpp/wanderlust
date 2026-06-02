<?php
require_once __DIR__ . '/config/db.php';

$slug = sanitize($_GET['slug'] ?? '');
$id   = (int)($_GET['id'] ?? 0);

if (!$slug && !$id) { header('Location: /packages.php'); exit; }

$sql = $slug
    ? "SELECT p.*, d.name AS destination_name, d.type AS dest_type FROM packages p LEFT JOIN destinations d ON p.destination_id=d.id WHERE p.slug=? AND p.status='active' LIMIT 1"
    : "SELECT p.*, d.name AS destination_name, d.type AS dest_type FROM packages p LEFT JOIN destinations d ON p.destination_id=d.id WHERE p.id=? AND p.status='active' LIMIT 1";

$stmt = db()->prepare($sql);
$stmt->execute([$slug ?: $id]);
$pkg = $stmt->fetch();
if (!$pkg) { header('HTTP/1.0 404 Not Found'); include '404.php'; exit; }

/* Itinerary */
$itin = db()->prepare("SELECT * FROM package_itinerary WHERE package_id=? ORDER BY day_number");
$itin->execute([$pkg['id']]); $itinerary = $itin->fetchAll();

/* Departures */
$dep_stmt = db()->prepare("SELECT * FROM fixed_departures WHERE package_id=? AND departure_date >= CURDATE() AND status != 'cancelled' ORDER BY departure_date LIMIT 10");
$dep_stmt->execute([$pkg['id']]); $departures = $dep_stmt->fetchAll();

/* Reviews */
$rev_stmt = db()->prepare("SELECT r.*, u.name AS user_name FROM reviews r LEFT JOIN users u ON r.user_id=u.id WHERE r.ref_id=? AND r.type='package' AND r.status='approved' ORDER BY r.created_at DESC LIMIT 6");
$rev_stmt->execute([$pkg['id']]); $reviews = $rev_stmt->fetchAll();

/* Add-ons */
$addons_stmt = db()->prepare("SELECT * FROM package_addons WHERE package_id=? AND status='active'");
$addons_stmt->execute([$pkg['id']]); $addons = $addons_stmt->fetchAll();

/* Similar packages */
$sim = db()->prepare("SELECT id,name,slug,nights,days,offer_price,starting_price,main_image FROM packages WHERE destination_id=? AND id!=? AND status='active' LIMIT 3");
$sim->execute([$pkg['destination_id'], $pkg['id']]); $similar = $sim->fetchAll();

$inclusions = json_decode($pkg['inclusions'] ?? '[]', true) ?: [];
$exclusions = json_decode($pkg['exclusions'] ?? '[]', true) ?: [];
$gallery    = json_decode($pkg['gallery']    ?? '[]', true) ?: [];
$highlights = json_decode($pkg['highlights'] ?? '[]', true) ?: [];

$offer_price = $pkg['offer_price'] ?? $pkg['starting_price'];
$savings_pct = $pkg['starting_price'] > $offer_price
    ? round((($pkg['starting_price'] - $offer_price) / $pkg['starting_price']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pkg['seo_title'] ?: $pkg['name']) ?> | Wanderlust Travel</title>
<meta name="description" content="<?= htmlspecialchars($pkg['seo_desc'] ?: substr(strip_tags($pkg['description']),0,160)) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<link rel="stylesheet" href="/css/package-detail.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<!-- HERO BANNER -->
<div class="pkg-hero" style="background-image:url('<?= htmlspecialchars($pkg['main_image'] ?: 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1400&q=80') ?>')">
  <div class="pkg-hero-overlay">
    <div class="container">
      <div class="breadcrumb light">
        <a href="/">Home</a> › <a href="/packages.php">Packages</a> › <span><?= htmlspecialchars($pkg['name']) ?></span>
      </div>
      <h1><?= htmlspecialchars($pkg['name']) ?></h1>
      <div class="pkg-hero-meta">
        <span>📍 <?= htmlspecialchars($pkg['destination_name'] ?? $pkg['city'] ?? '') ?></span>
        <span>🕐 <?= $pkg['nights'] ?>N/<?= $pkg['days'] ?>D</span>
        <?php if ($pkg['rating']>0): ?>
        <span>⭐ <?= number_format($pkg['rating'],1) ?> (<?= $pkg['review_count'] ?> reviews)</span>
        <?php endif; ?>
        <span class="pkg-type-badge"><?= ucfirst(str_replace('_',' ',$pkg['package_type'])) ?></span>
      </div>
    </div>
  </div>
</div>

<!-- STICKY NAV -->
<div class="pkg-sticky-nav" id="pkgStickyNav">
  <div class="container psn-inner">
    <div class="psn-tabs">
      <a href="#overview" class="psn-tab active">Overview</a>
      <a href="#itinerary" class="psn-tab">Itinerary</a>
      <a href="#inclusions" class="psn-tab">Inclusions</a>
      <a href="#departures" class="psn-tab">Dates</a>
      <a href="#reviews" class="psn-tab">Reviews</a>
    </div>
    <div class="psn-price">
      <span>From <strong>₹<?= number_format($offer_price) ?></strong>/person</span>
      <a href="#booking-widget" class="btn-book-now">Book Now</a>
    </div>
  </div>
</div>

<div class="container pkg-detail-layout">
  <!-- LEFT: MAIN CONTENT -->
  <div class="pkg-main">

    <!-- OVERVIEW -->
    <section id="overview" class="detail-section">
      <h2>Package Overview</h2>
      <?php if ($highlights): ?>
      <div class="highlights-grid">
        <?php foreach ($highlights as $h): ?>
        <div class="highlight-item">✦ <?= htmlspecialchars($h) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="pkg-description"><?= $pkg['description'] ? nl2br(htmlspecialchars($pkg['description'])) : '<p>Contact us for detailed package information.</p>' ?></div>
    </section>

    <!-- GALLERY -->
    <?php if ($gallery): ?>
    <section class="detail-section" id="gallery">
      <h2>Photo Gallery</h2>
      <div class="gallery-grid">
        <?php foreach (array_slice($gallery,0,8) as $i => $img): ?>
        <div class="gallery-item <?= $i===0?'gallery-main':'' ?>" onclick="openLightbox('<?= htmlspecialchars($img) ?>')">
          <img src="<?= htmlspecialchars($img) ?>" alt="Gallery <?= $i+1 ?>" loading="lazy">
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- ITINERARY -->
    <section id="itinerary" class="detail-section">
      <h2>Day-wise Itinerary</h2>
      <?php if ($itinerary): ?>
      <div class="itin-list">
        <?php foreach ($itinerary as $day): ?>
        <div class="itin-item">
          <div class="itin-day" onclick="toggleItin(this)">
            <div class="itin-day-head">
              <span class="day-badge">Day <?= $day['day_number'] ?></span>
              <strong><?= htmlspecialchars($day['title']) ?></strong>
              <?php if ($day['meals']): ?>
              <span class="meal-tag">🍽️ <?= htmlspecialchars($day['meals']) ?></span>
              <?php endif; ?>
            </div>
            <span class="itin-toggle">▼</span>
          </div>
          <div class="itin-body">
            <?php if ($day['hotel']): ?>
            <p class="itin-hotel">🏨 Hotel: <?= htmlspecialchars($day['hotel']) ?></p>
            <?php endif; ?>
            <p><?= nl2br(htmlspecialchars($day['description'])) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <p class="no-content">Detailed itinerary available on request. Please <a href="/contact.php">contact us</a>.</p>
      <?php endif; ?>
    </section>

    <!-- INCLUSIONS / EXCLUSIONS -->
    <section id="inclusions" class="detail-section">
      <h2>Inclusions &amp; Exclusions</h2>
      <div class="inc-exc-grid">
        <div class="inc-col">
          <h3 class="inc-head">✅ What's Included</h3>
          <ul>
            <?php if ($inclusions): foreach ($inclusions as $inc): ?>
            <li><?= htmlspecialchars($inc) ?></li>
            <?php endforeach; else: ?>
            <li>Hotel accommodation as per itinerary</li>
            <li>Daily breakfast</li>
            <li>All transfers by AC vehicle</li>
            <li>Sightseeing as per itinerary</li>
            <li>Tour escort / local guide</li>
            <?php endif; ?>
          </ul>
        </div>
        <div class="exc-col">
          <h3 class="exc-head">❌ Not Included</h3>
          <ul>
            <?php if ($exclusions): foreach ($exclusions as $exc): ?>
            <li><?= htmlspecialchars($exc) ?></li>
            <?php endforeach; else: ?>
            <li>Airfare / train tickets</li>
            <li>Personal expenses &amp; laundry</li>
            <li>Tips &amp; gratuities</li>
            <li>Any meals not mentioned</li>
            <li>Travel insurance</li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </section>

    <!-- ADD-ONS -->
    <?php if ($addons): ?>
    <section class="detail-section" id="addons">
      <h2>Optional Add-ons</h2>
      <div class="addon-list">
        <?php foreach ($addons as $addon): ?>
        <div class="addon-item">
          <div>
            <strong><?= htmlspecialchars($addon['name']) ?></strong>
            <p><?= htmlspecialchars($addon['description'] ?? '') ?></p>
          </div>
          <div class="addon-price">
            +₹<?= number_format($addon['price']) ?>
            <small>/<?= $addon['per'] ?></small>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- FIXED DEPARTURES -->
    <section id="departures" class="detail-section">
      <h2>Fixed Departure Dates</h2>
      <?php if ($departures): ?>
      <div class="dep-list">
        <?php foreach ($departures as $dep):
          $avail = $dep['total_seats'] - $dep['booked_seats'];
          $pct   = round(($dep['booked_seats']/$dep['total_seats'])*100);
        ?>
        <div class="dep-item">
          <div class="dep-date">
            <strong><?= date('d M Y', strtotime($dep['departure_date'])) ?></strong>
            <small>Return: <?= $dep['return_date'] ? date('d M', strtotime($dep['return_date'])) : '' ?></small>
          </div>
          <div class="dep-seats">
            <div class="seat-bar"><div class="seat-fill" style="width:<?= $pct ?>%"></div></div>
            <span class="<?= $avail<=5?'seats-low':'seats-ok' ?>"><?= $avail ?> seats left</span>
          </div>
          <div class="dep-price">₹<?= number_format($dep['offer_price'] ?? $dep['price']) ?></div>
          <a href="/booking.php?pkg=<?= $pkg['id'] ?>&dep=<?= $dep['id'] ?>" class="<?= $avail>0?'btn-book':'btn-waitlist' ?>">
            <?= $avail>0 ? 'Book Now' : 'Waitlist' ?>
          </a>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <p class="no-content">This package runs on custom dates. Fill the form to request your preferred dates.</p>
      <?php endif; ?>
    </section>

    <!-- REVIEWS -->
    <section id="reviews" class="detail-section">
      <h2>Traveller Reviews <?php if ($pkg['rating']>0): ?><span class="rating-badge">⭐ <?= number_format($pkg['rating'],1) ?></span><?php endif; ?></h2>
      <?php if ($reviews): ?>
      <div class="review-list">
        <?php foreach ($reviews as $r): ?>
        <div class="review-item">
          <div class="reviewer-row">
            <div class="reviewer-avatar"><?= strtoupper(substr($r['user_name']??'A',0,2)) ?></div>
            <div>
              <strong><?= htmlspecialchars($r['user_name'] ?? 'Verified Traveller') ?></strong>
              <div class="stars-row"><?= str_repeat('★',$r['rating']) ?><?= str_repeat('☆',5-$r['rating']) ?></div>
            </div>
            <span class="review-date"><?= date('M Y', strtotime($r['created_at'])) ?></span>
          </div>
          <?php if ($r['title']): ?><h4 class="review-title"><?= htmlspecialchars($r['title']) ?></h4><?php endif; ?>
          <p><?= htmlspecialchars($r['review']) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <p class="no-content">No reviews yet. Be the first to share your experience!</p>
      <?php endif; ?>
    </section>

    <!-- SIMILAR PACKAGES -->
    <?php if ($similar): ?>
    <section class="detail-section">
      <h2>Similar Packages</h2>
      <div class="similar-grid">
        <?php foreach ($similar as $s): $sp=$s['offer_price']??$s['starting_price']; ?>
        <a href="/package-detail.php?slug=<?= urlencode($s['slug']) ?>" class="sim-card">
          <img src="<?= htmlspecialchars($s['main_image']?:'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=300&q=60') ?>" alt="<?= htmlspecialchars($s['name']) ?>" loading="lazy">
          <div class="sim-body">
            <h4><?= htmlspecialchars($s['name']) ?></h4>
            <p><?= $s['nights'] ?>N/<?= $s['days'] ?>D · From ₹<?= number_format($sp) ?></p>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

  </div><!-- /pkg-main -->

  <!-- RIGHT: BOOKING WIDGET -->
  <aside class="pkg-sidebar" id="booking-widget">
    <div class="booking-card">
      <div class="booking-card-head">
        <div class="price-display">
          <?php if ($savings_pct >= 5): ?>
          <del class="orig-price">₹<?= number_format($pkg['starting_price']) ?></del>
          <span class="save-badge"><?= $savings_pct ?>% off</span>
          <?php endif; ?>
          <div class="offer-price">₹<?= number_format($offer_price) ?></div>
          <small>per person (taxes extra)</small>
        </div>
        <div class="pkg-quick-info">
          <span>🕐 <?= $pkg['nights'] ?>N/<?= $pkg['days'] ?>D</span>
          <span>👥 Min <?= $pkg['min_pax']??2 ?> pax</span>
        </div>
      </div>

      <form action="/booking.php" method="GET" class="booking-form">
        <input type="hidden" name="pkg" value="<?= $pkg['id'] ?>">

        <div class="bf-group">
          <label>Travel Date</label>
          <input type="date" name="travel_date" id="bk_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
        </div>

        <div class="bf-row">
          <div class="bf-group">
            <label>Adults</label>
            <div class="counter-input">
              <button type="button" onclick="changeCount('adults',-1)">−</button>
              <input type="number" name="adults" id="bk_adults" value="2" min="1" max="20" readonly>
              <button type="button" onclick="changeCount('adults',1)">+</button>
            </div>
          </div>
          <div class="bf-group">
            <label>Children</label>
            <div class="counter-input">
              <button type="button" onclick="changeCount('children',-1)">−</button>
              <input type="number" name="children" id="bk_children" value="0" min="0" max="10" readonly>
              <button type="button" onclick="changeCount('children',1)">+</button>
            </div>
          </div>
        </div>

        <?php if ($departures): ?>
        <div class="bf-group">
          <label>Fixed Departure (optional)</label>
          <select name="dep">
            <option value="">-- Custom date above --</option>
            <?php foreach ($departures as $dep): $av=$dep['total_seats']-$dep['booked_seats']; ?>
            <option value="<?= $dep['id'] ?>" <?= $av<=0?'disabled':'' ?>>
              <?= date('d M Y', strtotime($dep['departure_date'])) ?> · ₹<?= number_format($dep['offer_price']??$dep['price']) ?> <?= $av<=5?"· Only {$av} left":'' ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="price-summary" id="priceSummary">
          <div class="ps-row"><span>Adult price (×<span id="a_cnt">2</span>)</span><span>₹<span id="a_total"><?= number_format($offer_price*2) ?></span></span></div>
          <div class="ps-row muted"><span>Child price (×<span id="c_cnt">0</span>)</span><span>₹<span id="c_total">0</span></span></div>
          <div class="ps-row muted"><span>GST (5%)</span><span>₹<span id="gst_amt"><?= number_format($offer_price*2*0.05) ?></span></span></div>
          <div class="ps-row total"><span>Estimated Total</span><span>₹<span id="grand_total"><?= number_format($offer_price*2*1.05) ?></span></span></div>
        </div>

        <button type="submit" class="btn-book-full">Proceed to Book</button>
        <p class="booking-note">💳 Pay just 25% now. Balance before departure.</p>
      </form>

      <div class="enquire-alt">
        <p>Not ready to book?</p>
        <a href="https://wa.me/919876543210?text=Hi,%20I%20want%20to%20enquire%20about%20<?= urlencode($pkg['name']) ?>" target="_blank" class="btn-whatsapp-lg">📲 WhatsApp Us</a>
        <a href="/contact.php?pkg=<?= $pkg['id'] ?>" class="btn-callback">📞 Request Callback</a>
      </div>
    </div>

    <!-- TRUST CARD -->
    <div class="trust-card">
      <div class="trust-item-sm">✅ Best Price Guarantee</div>
      <div class="trust-item-sm">🔒 Secure Payment</div>
      <div class="trust-item-sm">🔄 Free Cancellation*</div>
      <div class="trust-item-sm">24/7 Travel Support</div>
    </div>
  </aside>
</div>

<!-- LIGHTBOX -->
<div id="lightbox" class="lightbox" onclick="closeLightbox()">
  <img id="lb-img" src="" alt="Gallery">
  <button class="lb-close" onclick="closeLightbox()">✕</button>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<link rel="stylesheet" href="/css/package-detail.css">
<script src="/js/main.js"></script>
<script>
const adultPrice = <?= $offer_price ?>;
const childPrice = <?= $pkg['child_price'] ?? round($offer_price*0.6) ?>;

function changeCount(field, delta) {
  const el = document.getElementById('bk_' + field);
  const min = parseInt(el.min), max = parseInt(el.max);
  el.value = Math.max(min, Math.min(max, parseInt(el.value) + delta));
  updatePrice();
}
function updatePrice() {
  const a = parseInt(document.getElementById('bk_adults').value);
  const c = parseInt(document.getElementById('bk_children').value);
  const aT = a * adultPrice, cT = c * childPrice, sub = aT + cT, gst = Math.round(sub * 0.05);
  document.getElementById('a_cnt').textContent = a;
  document.getElementById('c_cnt').textContent = c;
  document.getElementById('a_total').textContent = aT.toLocaleString('en-IN');
  document.getElementById('c_total').textContent = cT.toLocaleString('en-IN');
  document.getElementById('gst_amt').textContent = gst.toLocaleString('en-IN');
  document.getElementById('grand_total').textContent = (sub + gst).toLocaleString('en-IN');
}
function toggleItin(el) {
  const body = el.closest('.itin-item').querySelector('.itin-body');
  body.classList.toggle('open');
  el.querySelector('.itin-toggle').textContent = body.classList.contains('open') ? '▲' : '▼';
}
function openLightbox(src) {
  document.getElementById('lb-img').src = src;
  document.getElementById('lightbox').classList.add('open');
}
function closeLightbox() { document.getElementById('lightbox').classList.remove('open'); }

// Sticky nav highlight
const sections = document.querySelectorAll('[id]');
window.addEventListener('scroll', () => {
  const pkgNav = document.getElementById('pkgStickyNav');
  pkgNav.classList.toggle('visible', window.scrollY > 350);
  let cur = '';
  sections.forEach(s => { if (window.scrollY >= s.offsetTop - 120) cur = s.id; });
  document.querySelectorAll('.psn-tab').forEach(t => {
    t.classList.toggle('active', t.getAttribute('href') === '#'+cur);
  });
});
</script>
</body>
</html>
