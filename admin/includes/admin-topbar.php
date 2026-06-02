<?php
$_topbar_title = $page_title ?? ucfirst(str_replace(['.php','-','_'],' ',basename($_SERVER['PHP_SELF'])));
$_new_leads    = db()->query("SELECT COUNT(*) FROM enquiries WHERE lead_status='new'")->fetchColumn();
$_admin_name   = $_SESSION['admin_name'] ?? 'Admin';
?>
<header class="admin-topbar">
  <button class="sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('collapsed')" aria-label="Toggle sidebar">☰</button>
  <div class="topbar-title"><?= htmlspecialchars($_topbar_title) ?></div>
  <div class="topbar-right">
    <a href="/" target="_blank" class="btn-view-site">🌐 View Site</a>
    <a href="/admin/leads.php?status=new" class="topbar-notif" title="<?= $_new_leads ?> new leads">
      🔔<?php if ($_new_leads > 0): ?><span class="notif-dot"><?= $_new_leads ?></span><?php endif; ?>
    </a>
    <div class="admin-user">
      <div class="admin-avatar"><?= strtoupper(substr($_admin_name, 0, 2)) ?></div>
      <span><?= htmlspecialchars(explode(' ', $_admin_name)[0]) ?></span>
    </div>
  </div>
</header>
