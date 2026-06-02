<?php
// Guard: must be included after session check in parent
$_admin_current = basename($_SERVER['PHP_SELF']);
$_admin_role    = $_SESSION['admin_role'] ?? 'sales';
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <svg width="26" height="26" viewBox="0 0 28 28" fill="none">
      <circle cx="14" cy="14" r="14" fill="#2563EB"/>
      <path d="M7 14c0-3.866 3.134-7 7-7s7 3.134 7 7" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
      <circle cx="14" cy="19" r="1.5" fill="#fff"/>
    </svg>
    <span>Wanderlust Admin</span>
  </div>

  <nav class="sidebar-nav">
    <a href="/admin/" class="nav-item <?= $_admin_current==='index.php'?'active':'' ?>">
      <span class="nav-icon">📊</span><span>Dashboard</span>
    </a>

    <div class="nav-section">Bookings</div>
    <a href="/admin/bookings.php" class="nav-item <?= $_admin_current==='bookings.php'?'active':'' ?>">
      <span class="nav-icon">📋</span><span>All Bookings</span>
    </a>
    <a href="/admin/bookings.php?status=pending" class="nav-item">
      <span class="nav-icon">⏳</span><span>Pending</span>
      <?php
      static $pending_cnt = null;
      if ($pending_cnt === null) {
          $pending_cnt = db()->query("SELECT COUNT(*) FROM bookings WHERE booking_status='pending'")->fetchColumn();
      }
      if ($pending_cnt > 0): ?>
      <span class="nav-badge"><?= $pending_cnt ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/departures.php" class="nav-item <?= $_admin_current==='departures.php'?'active':'' ?>">
      <span class="nav-icon">🗓️</span><span>Departures</span>
    </a>

    <div class="nav-section">Inventory</div>
    <a href="/admin/packages.php" class="nav-item <?= $_admin_current==='packages.php'?'active':'' ?>">
      <span class="nav-icon">🌍</span><span>Packages</span>
    </a>
    <a href="/admin/packages.php?action=add" class="nav-item">
      <span class="nav-icon">➕</span><span>Add Package</span>
    </a>
    <a href="/admin/hotels.php" class="nav-item <?= $_admin_current==='hotels.php'?'active':'' ?>">
      <span class="nav-icon">🏨</span><span>Hotels</span>
    </a>
    <a href="/admin/destinations.php" class="nav-item <?= $_admin_current==='destinations.php'?'active':'' ?>">
      <span class="nav-icon">📍</span><span>Destinations</span>
    </a>

    <div class="nav-section">CRM</div>
    <a href="/admin/leads.php" class="nav-item <?= $_admin_current==='leads.php'?'active':'' ?>">
      <span class="nav-icon">🔥</span><span>Enquiries</span>
      <?php
      static $new_leads = null;
      if ($new_leads === null) {
          $new_leads = db()->query("SELECT COUNT(*) FROM enquiries WHERE lead_status='new'")->fetchColumn();
      }
      if ($new_leads > 0): ?>
      <span class="nav-badge red"><?= $new_leads ?></span>
      <?php endif; ?>
    </a>
    <a href="/admin/customers.php" class="nav-item <?= $_admin_current==='customers.php'?'active':'' ?>">
      <span class="nav-icon">👤</span><span>Customers</span>
    </a>
    <a href="/admin/reviews.php" class="nav-item <?= $_admin_current==='reviews.php'?'active':'' ?>">
      <span class="nav-icon">⭐</span><span>Reviews</span>
    </a>

    <div class="nav-section">Content</div>
    <a href="/admin/blog.php" class="nav-item <?= $_admin_current==='blog.php'?'active':'' ?>">
      <span class="nav-icon">📝</span><span>Blog Posts</span>
    </a>
    <a href="/admin/coupons.php" class="nav-item <?= $_admin_current==='coupons.php'?'active':'' ?>">
      <span class="nav-icon">🏷️</span><span>Coupons</span>
    </a>

    <div class="nav-section">Finance</div>
    <a href="/admin/payments.php" class="nav-item <?= $_admin_current==='payments.php'?'active':'' ?>">
      <span class="nav-icon">💳</span><span>Payments</span>
    </a>
    <a href="/admin/reports.php" class="nav-item <?= $_admin_current==='reports.php'?'active':'' ?>">
      <span class="nav-icon">📈</span><span>Reports</span>
    </a>

    <?php if (in_array($_admin_role, ['superadmin','admin'])): ?>
    <div class="nav-section">Settings</div>
    <a href="/admin/settings.php" class="nav-item <?= $_admin_current==='settings.php'?'active':'' ?>">
      <span class="nav-icon">⚙️</span><span>Site Settings</span>
    </a>
    <a href="/admin/users.php" class="nav-item <?= $_admin_current==='users.php'?'active':'' ?>">
      <span class="nav-icon">👥</span><span>Admin Users</span>
    </a>
    <?php endif; ?>

    <div style="margin-top:auto;padding-top:1rem;border-top:1px solid rgba(255,255,255,.07);margin:1rem 0 0">
      <a href="/" target="_blank" class="nav-item">
        <span class="nav-icon">🌐</span><span>View Website</span>
      </a>
      <a href="/admin/logout.php" class="nav-item danger">
        <span class="nav-icon">🚪</span><span>Logout</span>
      </a>
    </div>
  </nav>
</aside>
