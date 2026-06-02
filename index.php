<?php
require_once __DIR__ . '/config/db.php';

$defaults = [
    'site_name' => SITE_NAME,
    'site_phone' => '+91 98765 43210',
    'site_email' => 'hello@wanderlust.in',
    'site_address' => 'Connaught Place, New Delhi - 110001',
    'whatsapp_number' => '919876543210',
    'meta_title' => 'Wanderlust Travel - Book Tour Packages Online',
    'meta_desc' => 'Book handcrafted India and international tour packages with Wanderlust Travel.',
    'home_eyebrow' => '✦ Discover the World with Us',
    'home_title' => 'Your Dream Holiday Starts Here',
    'home_subtitle' => 'Handcrafted travel experiences across India & 50+ international destinations',
    'home_cta_title' => 'Plan Your Perfect Holiday',
    'home_cta_text' => 'Tell us your dream destination. Our travel experts will craft a personalised itinerary within 24 hours — free of charge.',
];
$cms = settings($defaults);

$featured_destinations = [];
$featured_packages = [];
$departures = [];
$reviews = [];
$blogs = [];

try {
    $featured_destinations = db()->query("SELECT d.*, ps.min_price, ps.min_nights, ps.min_days FROM destinations d LEFT JOIN (SELECT destination_id, MIN(COALESCE(offer_price, starting_price)) AS min_price, MIN(nights) AS min_nights, MIN(days) AS min_days FROM packages WHERE status='active' GROUP BY destination_id) ps ON ps.destination_id=d.id WHERE d.status='active' AND d.is_featured=1 ORDER BY d.sort_order, d.name LIMIT 6")->fetchAll();
    $featured_packages = db()->query("SELECT p.*, d.name AS destination_name, d.type AS dest_type FROM packages p LEFT JOIN destinations d ON p.destination_id=d.id WHERE p.status='active' AND p.is_featured=1 ORDER BY p.booking_count DESC, p.rating DESC, p.created_at DESC LIMIT 6")->fetchAll();
    $departures = db()->query("SELECT fd.*, p.name, p.slug, p.nights, p.days, p.offer_price, p.starting_price, d.name AS destination_name FROM fixed_departures fd INNER JOIN packages p ON p.id=fd.package_id LEFT JOIN destinations d ON d.id=p.destination_id WHERE fd.departure_date >= CURDATE() AND fd.status NOT IN ('cancelled','full') AND p.status='active' ORDER BY fd.departure_date ASC LIMIT 4")->fetchAll();
    $reviews = db()->query("SELECT r.*, u.name AS user_name FROM reviews r LEFT JOIN users u ON u.id=r.user_id WHERE r.status='approved' ORDER BY r.is_verified DESC, r.created_at DESC LIMIT 3")->fetchAll();
    $blogs = db()->query("SELECT * FROM blog_posts WHERE status='published' ORDER BY COALESCE(published_at, created_at) DESC LIMIT 3")->fetchAll();
} catch (Throwable $e) {
    // Keep the public homepage renderable during first install before the database is imported.
}

function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($value): string { return '₹' . number_format((float)$value, 0); }
function image_or(?string $value, string $fallback): string { return $value ?: $fallback; }
function initial(string $name): string { return strtoupper(substr(trim($name) ?: 'G', 0, 1)); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($cms['meta_title']) ?></title>
<meta name="description" content="<?= e($cms['meta_desc']) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar.php'; ?>

<section class="hero">
  <div class="hero-bg">
    <?php $hero_images = array_filter(array_map('trim', explode("\n", $cms['home_hero_images'] ?? ''))); if (!$hero_images) $hero_images = [
      'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1600&q=85',
      'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1600&q=85',
      'https://images.unsplash.com/photo-1539367628448-4bc5c9d171c8?w=1600&q=85'
    ]; foreach ($hero_images as $i => $img): ?>
      <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>" style="background-image:url('<?= e($img) ?>')"></div>
    <?php endforeach; ?>
    <div class="hero-overlay"></div>
  </div>
  <div class="hero-content">
    <p class="hero-eyebrow"><?= e($cms['home_eyebrow']) ?></p>
    <h1 class="hero-title"><?= e($cms['home_title']) ?></h1>
    <p class="hero-sub"><?= e($cms['home_subtitle']) ?></p>

    <div class="search-box">
      <div class="search-tabs">
        <button class="stab active" data-tab="packages">🧳 Packages</button>
        <button class="stab" data-tab="hotels">🏨 Hotels</button>
        <button class="stab" data-tab="custom">✨ Custom Tour</button>
      </div>
      <div class="search-panel active" id="tab-packages">
        <div class="search-fields">
          <div class="sf"><label>Destination</label><div class="sf-input"><input type="text" id="dest-pkg" placeholder="Where do you want to go?" autocomplete="off"><div class="suggest-box" id="dest-suggest"></div></div></div>
          <div class="sf"><label>Travel Month</label><div class="sf-input"><select id="travel-month"><option value="">Select Month</option><?php foreach(['January','February','March','April','May','June','July','August','September','October','November','December'] as $m): ?><option><?= $m ?></option><?php endforeach; ?></select></div></div>
          <div class="sf"><label>Travellers</label><div class="sf-input"><input type="number" id="travellers" min="1" max="20" value="2"></div></div>
          <button class="search-btn" onclick="searchPackages()">Search</button>
        </div>
        <div class="quick-tags"><span>Popular:</span><?php foreach (array_slice($featured_destinations, 0, 6) as $d): ?><a href="packages.php?dest=<?= e($d['slug']) ?>"><?= e($d['name']) ?></a><?php endforeach; ?></div>
      </div>
      <div class="search-panel" id="tab-hotels"><div class="search-fields"><div class="sf"><label>City / Hotel</label><div class="sf-input"><input type="text" id="hotel-city" placeholder="Enter city or hotel name"></div></div><div class="sf"><label>Check-in</label><div class="sf-input"><input type="date" id="checkin"></div></div><div class="sf"><label>Check-out</label><div class="sf-input"><input type="date" id="checkout"></div></div><button class="search-btn" onclick="window.location.href='hotels.php?city='+encodeURIComponent(document.getElementById('hotel-city').value)">Search</button></div></div>
      <div class="search-panel" id="tab-custom"><form class="custom-tour-form cta-form" action="enquiry.php" method="POST"><div class="sf"><label>Destinations</label><div class="sf-input"><input type="text" name="destination" placeholder="E.g. Goa + Kerala + Mumbai" required></div></div><div class="sf"><label>Name</label><div class="sf-input"><input type="text" name="name" placeholder="Your name" required></div></div><div class="sf"><label>Phone</label><div class="sf-input"><input type="tel" name="phone" placeholder="Mobile number" required></div></div><button type="submit" class="search-btn">Get Custom Plan</button></form></div>
    </div>

    <div class="hero-stats"><div class="hstat"><strong><?= count($featured_destinations) ?: '50+' ?></strong><span>Destinations</span></div><div class="hstat-divider"></div><div class="hstat"><strong><?= count($featured_packages) ?: '500+' ?></strong><span>Curated Trips</span></div><div class="hstat-divider"></div><div class="hstat"><strong>24/7</strong><span>Travel Support</span></div></div>
  </div>
</section>

<section class="trust-bar"><div class="container"><div class="trust-inner"><div class="trust-item">✅ Best Price Guarantee</div><div class="trust-sep"></div><div class="trust-item">🔒 Secure Payments</div><div class="trust-sep"></div><div class="trust-item">⭐ Verified Reviews</div><div class="trust-sep"></div><div class="trust-item">📞 Expert Support</div></div></div></section>

<section class="section">
  <div class="container">
    <div class="section-head"><div><p class="eyebrow">Explore Destinations</p><h2>Trending Places to Visit</h2></div><a href="packages.php" class="view-all">View All →</a></div>
    <div class="dest-grid">
      <?php foreach ($featured_destinations as $i => $d): ?>
      <a href="packages.php?dest=<?= e($d['slug']) ?>" class="dest-card <?= $i === 0 || $i === 5 ? 'dest-tall' : '' ?>">
        <img src="<?= e(image_or($d['image'] ?? '', 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=700&q=80')) ?>" alt="<?= e($d['name']) ?>">
        <div class="dest-overlay"><span class="dest-tag"><?= e(ucfirst($d['type'])) ?></span><h3><?= e($d['name']) ?></h3><p><?= $d['min_price'] ? 'From ' . money($d['min_price']) : 'Custom plans' ?> <?= $d['min_days'] ? '· ' . (int)$d['min_nights'] . 'N/' . (int)$d['min_days'] . 'D' : '' ?></p></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section bg-light">
  <div class="container">
    <div class="section-head"><div><p class="eyebrow">Handpicked for You</p><h2>Featured Tour Packages</h2></div><div class="pkg-filter-tabs"><button class="ftab active" data-filter="all">All</button><button class="ftab" data-filter="domestic">Domestic</button><button class="ftab" data-filter="international">International</button><button class="ftab" data-filter="honeymoon">Honeymoon</button></div></div>
    <div class="pkg-grid" id="pkg-grid">
      <?php foreach ($featured_packages as $i => $p): $price = $p['offer_price'] ?: $p['starting_price']; $cat = trim(($p['dest_type'] ?? '') . ' ' . ($p['category'] ?? '')); ?>
      <div class="pkg-card" data-cat="<?= e($cat) ?>"><div class="pkg-img"><img src="<?= e(image_or($p['main_image'], 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=600&q=80')) ?>" alt="<?= e($p['name']) ?>"><?php if($i < 3): ?><span class="pkg-badge <?= $i===0?'hot':($i===1?'sale':'new') ?>"><?= $i===0?'Hot Deal':($i===1?'Sale':'New') ?></span><?php endif; ?><button class="wishlist-btn" title="Save">♡</button></div><div class="pkg-body"><div class="pkg-meta"><span class="pkg-dest"><?= e($p['destination_name'] ?? 'Travel') ?></span><span class="pkg-dur"><?= (int)$p['nights'] ?>N/<?= (int)$p['days'] ?>D</span></div><h3 class="pkg-title"><?= e($p['name']) ?></h3><div class="pkg-inc"><span>🏨</span><span>🍽️</span><span>🚌</span><span>🗺️</span></div><div class="pkg-footer"><div class="pkg-price"><del><?= money($p['starting_price']) ?></del><strong><?= money($price) ?></strong><small>per person</small></div><a href="package-detail.php?slug=<?= e($p['slug']) ?>" class="btn-pkg">View Details</a></div></div></div>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center; margin-top:2.5rem;"><a href="packages.php" class="btn-load-more">Load More Packages</a></div>
  </div>
</section>

<section class="section why-us"><div class="container"><div class="why-inner"><div class="why-left"><p class="eyebrow">Why Wanderlust</p><h2>Your Travel, Our Passion</h2><p>Modern itineraries, transparent prices, secure booking, and a CMS-backed admin workflow keep every trip easy to manage.</p><div class="why-features"><div class="wf"><div class="wf-icon">✓</div><div><strong>Dynamic CMS Content</strong><p>Packages, blogs, departures, leads, and settings are managed from the PHP admin panel.</p></div></div><div class="wf"><div class="wf-icon">✓</div><div><strong>Mobile-first Experience</strong><p>Responsive cards, search, navigation, and enquiry forms adapt to phones and tablets.</p></div></div><div class="wf"><div class="wf-icon">✓</div><div><strong>Secure PHP Backend</strong><p>PDO queries, sanitized input, AJAX lead capture, and authenticated admin routes.</p></div></div><div class="wf"><div class="wf-icon">✓</div><div><strong>24/7 On-trip Support</strong><p>WhatsApp and phone support stay visible across the customer journey.</p></div></div></div><a href="about.php" class="btn-blue">Know More About Us</a></div><div class="why-right"><div class="why-img-grid"><img src="https://images.unsplash.com/photo-1539367628448-4bc5c9d171c8?w=400&q=80" alt="Travel"><img src="https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=400&q=80" alt="Travel"><div class="why-stat-card"><strong>15+</strong><span>Years of<br>Experience</span></div><img src="https://images.unsplash.com/photo-1501555088652-021faa106b9b?w=400&q=80" alt="Travel"></div></div></div></div></section>

<section class="section bg-light"><div class="container"><div class="section-head"><div><p class="eyebrow">Book Your Seat</p><h2>Upcoming Fixed Departures</h2></div><a href="packages.php?type=fixed_departure" class="view-all">View All Dates →</a></div><div class="dep-table-wrap"><table class="dep-table"><thead><tr><th>Destination</th><th>Departure</th><th>Duration</th><th>Price</th><th>Seats Left</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($departures as $d): $left=max(0,(int)$d['total_seats']-(int)$d['booked_seats']); ?><tr><td><strong><?= e($d['name']) ?></strong><small><?= e($d['destination_name'] ?? '') ?></small></td><td><?= date('d M Y', strtotime($d['departure_date'])) ?></td><td><?= (int)$d['nights'] ?>N/<?= (int)$d['days'] ?>D</td><td><?= money($d['offer_price'] ?: $d['price']) ?><small>/person</small></td><td><span class="seats <?= $left <= 5 ? 'low' : 'ok' ?>"><?= $left ?> left</span></td><td><span class="status-badge <?= $d['status']==='filling_fast'?'filling':'available' ?>"><?= e(ucwords(str_replace('_',' ',$d['status']))) ?></span></td><td><a href="booking.php?pkg=<?= (int)$d['package_id'] ?>&dep=<?= (int)$d['id'] ?>" class="btn-book">Book Now</a></td></tr><?php endforeach; ?></tbody></table></div></div></section>

<section class="section"><div class="container"><div class="section-head centered"><p class="eyebrow">Happy Travellers</p><h2>Real Stories from Real Trips</h2></div><div class="review-grid"><?php foreach ($reviews as $i => $r): $name=$r['user_name'] ?: 'Verified Traveller'; ?><div class="review-card <?= $i===1?'featured':'' ?>"><div class="review-stars"><?= str_repeat('★', (int)$r['rating']) ?></div><p>“<?= e($r['review'] ?: $r['title']) ?>”</p><div class="reviewer"><div class="reviewer-avatar"><?= e(initial($name)) ?></div><div><strong><?= e($name) ?></strong><small><?= e($r['title'] ?: 'Wanderlust Trip') ?></small></div></div></div><?php endforeach; ?></div></div></section>

<section class="cta-band"><div class="container"><div class="cta-inner"><div class="cta-text"><h2><?= e($cms['home_cta_title']) ?></h2><p><?= e($cms['home_cta_text']) ?></p></div><form class="cta-form" action="enquiry.php" method="POST"><input type="text" name="name" placeholder="Your Name" required><input type="tel" name="phone" placeholder="Mobile Number" required><select name="destination"><option value="">Select Destination</option><?php foreach($featured_destinations as $d): ?><option><?= e($d['name']) ?></option><?php endforeach; ?><option>Other</option></select><button type="submit" class="btn-white">Get Free Quote</button></form></div></div></section>

<section class="section"><div class="container"><div class="section-head"><div><p class="eyebrow">Travel Inspiration</p><h2>From Our Travel Blog</h2></div><a href="blog.php" class="view-all">All Articles →</a></div><div class="blog-grid"><?php foreach ($blogs as $b): ?><a href="blog.php?slug=<?= e($b['slug']) ?>" class="blog-card"><div class="blog-img"><img src="<?= e(image_or($b['image'], 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&q=80')) ?>" alt="<?= e($b['title']) ?>"><span class="blog-cat"><?= e($b['category'] ?: 'Travel') ?></span></div><div class="blog-body"><p class="blog-date"><?= $b['published_at'] ? date('M d, Y', strtotime($b['published_at'])) : '' ?></p><h3><?= e($b['title']) ?></h3><p><?= e($b['excerpt']) ?></p></div></a><?php endforeach; ?></div></div></section>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="js/main.js"></script>
</body>
</html>
