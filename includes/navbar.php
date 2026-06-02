<?php $current = basename($_SERVER['PHP_SELF']); $site_phone = setting('site_phone', '+91 98765 43210'); ?>
<nav class="navbar" id="navbar">
  <div class="nav-inner">
    <a href="/" class="logo">
      <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
        <circle cx="14" cy="14" r="14" fill="#2563EB"/>
        <path d="M7 14c0-3.866 3.134-7 7-7s7 3.134 7 7" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
        <path d="M10 19l4-10 4 10" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="14" cy="19" r="1.5" fill="#fff"/>
      </svg>
      <span>Wanderlust</span>
    </a>
    <ul class="nav-links" id="navLinks">
      <li class="has-mega">
        <a href="/packages.php">Packages <svg width="12" height="12" viewBox="0 0 12 12"><path d="M3 4.5L6 7.5L9 4.5" stroke="currentColor" stroke-width="1.5" fill="none"/></svg></a>
        <div class="mega-menu">
          <div class="mega-col"><h4>Domestic</h4>
            <a href="/packages.php?dest=kashmir">Kashmir</a><a href="/packages.php?dest=himachal">Himachal</a>
            <a href="/packages.php?dest=goa">Goa</a><a href="/packages.php?dest=kerala">Kerala</a>
            <a href="/packages.php?dest=rajasthan">Rajasthan</a><a href="/packages.php?dest=andaman">Andaman</a>
            <a href="/packages.php?dest=uttarakhand">Uttarakhand</a>
          </div>
          <div class="mega-col"><h4>International</h4>
            <a href="/packages.php?dest=dubai">Dubai</a><a href="/packages.php?dest=thailand">Thailand</a>
            <a href="/packages.php?dest=bali">Bali</a><a href="/packages.php?dest=maldives">Maldives</a>
            <a href="/packages.php?dest=singapore">Singapore</a><a href="/packages.php?dest=europe">Europe</a>
            <a href="/packages.php?dest=usa">USA</a>
          </div>
          <div class="mega-col"><h4>By Type</h4>
            <a href="/packages.php?type=honeymoon">Honeymoon</a><a href="/packages.php?type=family">Family</a>
            <a href="/packages.php?type=group">Group Tours</a><a href="/packages.php?type=adventure">Adventure</a>
            <a href="/packages.php?type=luxury">Luxury</a><a href="/packages.php?type=budget">Budget</a>
          </div>
        </div>
      </li>
      <li><a href="/hotels.php">Hotels</a></li>
      <li><a href="/about.php">About</a></li>
      <li><a href="/blog.php">Blog</a></li>
      <li><a href="/contact.php">Contact</a></li>
    </ul>
    <div class="nav-actions">
      <a href="tel:<?= preg_replace('/[^+0-9]/', '', $site_phone) ?>" class="nav-phone">📞 <?= htmlspecialchars($site_phone) ?></a>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="/dashboard.php" class="btn-outline-sm">My Bookings</a>
        <a href="/logout.php" class="btn-primary-sm">Logout</a>
      <?php else: ?>
        <a href="/login.php" class="btn-outline-sm">Login</a>
        <a href="/contact.php" class="btn-primary-sm">Get Quote</a>
      <?php endif; ?>
    </div>
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="navLinks">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>
