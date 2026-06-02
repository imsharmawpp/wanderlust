<?php
require_once __DIR__ . '/config/db.php';

/* ── Input sanitization ── */
$dest     = sanitize($_GET['dest']    ?? '');
$type     = sanitize($_GET['type']    ?? '');
$month    = sanitize($_GET['month']   ?? '');
$pax      = (int)($_GET['pax']        ?? 2);
$budget   = sanitize($_GET['budget']  ?? '');
$sort     = in_array($_GET['sort'] ?? '', ['price_asc','price_desc','rating','popular'])
            ? $_GET['sort'] : 'popular';
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;
$offset   = ($page - 1) * $per_page;

/* ── Build query ── */
$where  = ['p.status = :status'];
$params = [':status' => 'active'];

if ($dest) {
    $where[]           = '(d.slug = :dest OR d.name LIKE :dest_like)';
    $params[':dest']   = $dest;
    $params[':dest_like'] = '%' . $dest . '%';
}
if ($type) {
    $where[]           = 'p.category = :type';
    $params[':type']   = $type;
}
if ($budget) {
    switch ($budget) {
        case 'budget':  $where[] = 'p.offer_price <= 20000'; break;
        case 'mid':     $where[] = 'p.offer_price BETWEEN 20001 AND 50000'; break;
        case 'premium': $where[] = 'p.offer_price BETWEEN 50001 AND 100000'; break;
        case 'luxury':  $where[] = 'p.offer_price > 100000'; break;
    }
}

$order = match($sort) {
    'price_asc'  => 'p.offer_price ASC',
    'price_desc' => 'p.offer_price DESC',
    'rating'     => 'p.rating DESC',
    default      => 'p.booking_count DESC',
};

$sql_where = 'WHERE ' . implode(' AND ', $where);

/* ── Count total ── */
$count_sql = "SELECT COUNT(*) FROM packages p LEFT JOIN destinations d ON p.destination_id = d.id $sql_where";
$stmt      = db()->prepare($count_sql);
$stmt->execute($params);
$total     = (int)$stmt->fetchColumn();
$total_pages = (int)ceil($total / $per_page);

/* ── Fetch packages ── */
$sql = "
  SELECT p.*, d.name AS destination_name, d.type AS dest_type
  FROM packages p
  LEFT JOIN destinations d ON p.destination_id = d.id
  $sql_where
  ORDER BY $order
  LIMIT :limit OFFSET :offset
";
$stmt = db()->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$packages = $stmt->fetchAll();

/* ── Fetch destinations for filter sidebar ── */
$destinations = db()->query("SELECT id, name, slug, type FROM destinations WHERE status='active' ORDER BY type, name")->fetchAll();

$page_title = $dest ? ucfirst($dest) . ' Tour Packages' : 'All Tour Packages';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> | Wanderlust Travel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/packages.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="page-header">
  <div class="container">
    <div class="breadcrumb">
      <a href="index.php">Home</a> &rsaquo;
      <?php if ($dest): ?><a href="packages.php">Packages</a> &rsaquo; <span><?= htmlspecialchars(ucfirst($dest)) ?></span>
      <?php else: ?><span>All Packages</span><?php endif; ?>
    </div>
    <h1><?= htmlspecialchars($page_title) ?></h1>
    <p><?= $total ?> packages found</p>
  </div>
</div>

<div class="container pkg-page-layout">
  <!-- SIDEBAR FILTERS -->
  <aside class="filter-sidebar">
    <form method="GET" id="filter-form">
      <div class="filter-block">
        <h4>Destination</h4>
        <div class="filter-group">
          <h5>Domestic</h5>
          <?php foreach ($destinations as $d): if ($d['type'] !== 'domestic') continue; ?>
          <label class="check-label">
            <input type="radio" name="dest" value="<?= htmlspecialchars($d['slug']) ?>" <?= $dest === $d['slug'] ? 'checked' : '' ?>>
            <?= htmlspecialchars($d['name']) ?>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="filter-group">
          <h5>International</h5>
          <?php foreach ($destinations as $d): if ($d['type'] !== 'international') continue; ?>
          <label class="check-label">
            <input type="radio" name="dest" value="<?= htmlspecialchars($d['slug']) ?>" <?= $dest === $d['slug'] ? 'checked' : '' ?>>
            <?= htmlspecialchars($d['name']) ?>
          </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-block">
        <h4>Package Type</h4>
        <?php foreach (['honeymoon' => 'Honeymoon', 'family' => 'Family', 'adventure' => 'Adventure', 'group' => 'Group Tours', 'luxury' => 'Luxury', 'budget' => 'Budget'] as $val => $label): ?>
        <label class="check-label">
          <input type="radio" name="type" value="<?= $val ?>" <?= $type === $val ? 'checked' : '' ?>>
          <?= $label ?>
        </label>
        <?php endforeach; ?>
      </div>

      <div class="filter-block">
        <h4>Budget (per person)</h4>
        <?php foreach (['budget' => 'Under ₹20,000', 'mid' => '₹20k - ₹50k', 'premium' => '₹50k - ₹1L', 'luxury' => 'Above ₹1L'] as $val => $label): ?>
        <label class="check-label">
          <input type="radio" name="budget" value="<?= $val ?>" <?= $budget === $val ? 'checked' : '' ?>>
          <?= $label ?>
        </label>
        <?php endforeach; ?>
      </div>

      <div class="filter-block">
        <h4>Travel Month</h4>
        <select name="month" class="filter-select">
          <option value="">Any Month</option>
          <?php foreach (['January','February','March','April','May','June','July','August','September','October','November','December'] as $m): ?>
          <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= $m ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="filter-apply-btn">Apply Filters</button>
      <a href="packages.php" class="filter-clear">Clear All</a>
    </form>
  </aside>

  <!-- MAIN LISTING -->
  <main class="pkg-listing">
    <div class="sort-bar">
      <span><?= $total ?> packages</span>
      <div class="sort-options">
        <label>Sort by:</label>
        <select onchange="applySortFilter(this.value)">
          <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
          <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
        </select>
      </div>
    </div>

    <?php if (empty($packages)): ?>
    <div class="no-results">
      <p>🔍 No packages found for your search.</p>
      <a href="packages.php" class="btn-blue">View All Packages</a>
    </div>
    <?php else: ?>
    <div class="pkg-grid">
      <?php foreach ($packages as $pkg):
        $offer = $pkg['offer_price'] ?? $pkg['starting_price'];
        $savings = $pkg['starting_price'] > $offer ? round((($pkg['starting_price'] - $offer) / $pkg['starting_price']) * 100) : 0;
      ?>
      <div class="pkg-card">
        <div class="pkg-img">
          <img
            src="<?= htmlspecialchars($pkg['main_image'] ?: 'images/placeholder.jpg') ?>"
            alt="<?= htmlspecialchars($pkg['name']) ?>"
            loading="lazy">
          <?php if ($pkg['is_featured']): ?>
          <span class="pkg-badge hot">Featured</span>
          <?php elseif ($savings >= 15): ?>
          <span class="pkg-badge sale"><?= $savings ?>% Off</span>
          <?php endif; ?>
          <form method="POST" action="wishlist.php" class="wish-form">
            <input type="hidden" name="type" value="package">
            <input type="hidden" name="ref_id" value="<?= $pkg['id'] ?>">
            <button type="submit" class="wishlist-btn" title="Save to wishlist">♡</button>
          </form>
        </div>
        <div class="pkg-body">
          <div class="pkg-meta">
            <span class="pkg-dest"><?= htmlspecialchars($pkg['destination_name'] ?? 'India') ?></span>
            <span class="pkg-dur"><?= $pkg['nights'] ?>N/<?= $pkg['days'] ?>D</span>
          </div>
          <h3 class="pkg-title"><?= htmlspecialchars($pkg['name']) ?></h3>
          <?php if ($pkg['rating'] > 0): ?>
          <div class="pkg-rating">
            <span class="stars">★ <?= number_format($pkg['rating'], 1) ?></span>
            <small>(<?= $pkg['review_count'] ?> reviews)</small>
          </div>
          <?php endif; ?>
          <div class="pkg-footer">
            <div class="pkg-price">
              <?php if ($pkg['starting_price'] > $offer): ?>
              <del>₹<?= number_format($pkg['starting_price']) ?></del>
              <?php endif; ?>
              <strong>₹<?= number_format($offer) ?></strong>
              <small>per person</small>
            </div>
            <a href="package-detail.php?slug=<?= urlencode($pkg['slug']) ?>" class="btn-pkg">View Details</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- PAGINATION -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="page-btn">← Prev</a>
      <?php endif; ?>
      <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
         class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if ($page < $total_pages): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="page-btn">Next →</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="js/main.js"></script>
<script>
function applySortFilter(val) {
  const url = new URL(window.location.href);
  url.searchParams.set('sort', val);
  url.searchParams.set('page', '1');
  window.location.href = url.toString();
}
document.querySelectorAll('#filter-form input').forEach(input => {
  input.addEventListener('change', () => document.getElementById('filter-form').submit());
});
</script>
</body>
</html>
