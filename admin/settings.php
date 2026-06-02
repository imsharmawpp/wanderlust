<?php
require_once dirname(__DIR__) . '/config/db.php';
if (empty($_SESSION['admin_id'])) { redirect('/admin/login.php'); }
if (!in_array($_SESSION['admin_role'] ?? '', ['superadmin', 'admin'])) {
    die('<p style="padding:2rem;font-family:sans-serif">Access denied. Admins only.</p>');
}

$saved = false;
if (isPost()) {
    $allowed = ['site_name','site_phone','site_email','site_address','gst_number',
                'razorpay_key_id','razorpay_key_secret','whatsapp_number','enquiry_email',
                'smtp_host','smtp_user','smtp_pass','smtp_port','meta_title','meta_desc',
                'home_eyebrow','home_title','home_subtitle','home_hero_images','home_cta_title','home_cta_text'];
    foreach ($allowed as $k) {
        if (isset($_POST[$k])) {
            $val = sanitize($_POST[$k]);
            $exists = db()->prepare("SELECT id FROM settings WHERE setting_key=?"); $exists->execute([$k]);
            if ($exists->fetch()) {
                db()->prepare("UPDATE settings SET setting_val=? WHERE setting_key=?")->execute([$val, $k]);
            } else {
                db()->prepare("INSERT INTO settings (setting_key,setting_val) VALUES (?,?)")->execute([$k,$val]);
            }
        }
    }
    $saved = true;
}

$settings = db()->query("SELECT setting_key, setting_val FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$g = fn($k) => $settings[$k] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Settings | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/css/admin.css">
<link rel="stylesheet" href="/admin/css/admin-forms.css">
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/includes/admin-sidebar.php'; ?>
<div class="admin-main">
  <?php $page_title = 'Site Settings'; require_once __DIR__ . '/includes/admin-topbar.php'; ?>
  <div class="admin-content">
    <?php if ($saved): ?><div class="alert-success">✅ Settings saved successfully!</div><?php endif; ?>
    <form method="POST" class="admin-form-grid">

      <div class="af-card">
        <h3>🏢 Company Information</h3>
        <div class="af-grid">
          <div class="af-field full"><label>Company / Site Name</label><input type="text" name="site_name" value="<?= htmlspecialchars($g('site_name')) ?>"></div>
          <div class="af-field"><label>Phone Number</label><input type="tel" name="site_phone" value="<?= htmlspecialchars($g('site_phone')) ?>"></div>
          <div class="af-field"><label>Email Address</label><input type="email" name="site_email" value="<?= htmlspecialchars($g('site_email')) ?>"></div>
          <div class="af-field full"><label>Office Address</label><input type="text" name="site_address" value="<?= htmlspecialchars($g('site_address')) ?>"></div>
          <div class="af-field"><label>GST Number</label><input type="text" name="gst_number" value="<?= htmlspecialchars($g('gst_number')) ?>" placeholder="07AABCW1234A1Z5"></div>
          <div class="af-field"><label>WhatsApp Number (with country code)</label><input type="text" name="whatsapp_number" value="<?= htmlspecialchars($g('whatsapp_number')) ?>" placeholder="919876543210"></div>
          <div class="af-field full"><label>Enquiry Email (receives all lead notifications)</label><input type="email" name="enquiry_email" value="<?= htmlspecialchars($g('enquiry_email')) ?>"></div>
        </div>
      </div>

      <div class="af-card">
        <h3>💳 Razorpay Payment Gateway</h3>
        <div class="af-grid">
          <div class="af-field"><label>Razorpay Key ID</label><input type="text" name="razorpay_key_id" value="<?= htmlspecialchars($g('razorpay_key_id')) ?>" placeholder="rzp_live_..."></div>
          <div class="af-field"><label>Razorpay Key Secret</label><input type="password" name="razorpay_key_secret" value="<?= htmlspecialchars($g('razorpay_key_secret')) ?>" placeholder="••••••••"></div>
        </div>
        <p style="font-size:.78rem;color:#94A3B8;margin-top:.5rem">
          Get keys from <a href="https://dashboard.razorpay.com" target="_blank" style="color:#2563EB">Razorpay Dashboard</a>.
          Use <code>rzp_test_</code> keys for testing, <code>rzp_live_</code> for production.
        </p>
      </div>

      <div class="af-card">
        <h3>📧 SMTP Email Settings</h3>
        <div class="af-grid">
          <div class="af-field"><label>SMTP Host</label><input type="text" name="smtp_host" value="<?= htmlspecialchars($g('smtp_host')) ?>" placeholder="smtp.gmail.com"></div>
          <div class="af-field"><label>SMTP Port</label><input type="number" name="smtp_port" value="<?= htmlspecialchars($g('smtp_port') ?: '587') ?>"></div>
          <div class="af-field"><label>SMTP Username</label><input type="text" name="smtp_user" value="<?= htmlspecialchars($g('smtp_user')) ?>"></div>
          <div class="af-field"><label>SMTP Password</label><input type="password" name="smtp_pass" value="<?= htmlspecialchars($g('smtp_pass')) ?>" placeholder="App password"></div>
        </div>
        <p style="font-size:.78rem;color:#94A3B8;margin-top:.5rem">For Gmail: use an <strong>App Password</strong> (not your main password). Enable 2FA first.</p>
      </div>

      <div class="af-card">
        <h3>🔍 SEO & Meta</h3>
        <div class="af-grid">
          <div class="af-field full"><label>Default Meta Title</label><input type="text" name="meta_title" value="<?= htmlspecialchars($g('meta_title')) ?>" placeholder="Wanderlust Travel - Book Tour Packages Online" maxlength="70"></div>
          <div class="af-field full"><label>Default Meta Description</label><textarea name="meta_desc" rows="3" maxlength="160" placeholder="India's trusted travel company..."><?= htmlspecialchars($g('meta_desc')) ?></textarea></div>
        </div>
      </div>

      <div class="af-card">
        <h3>🧩 Homepage CMS</h3>
        <div class="af-grid">
          <div class="af-field"><label>Hero Eyebrow</label><input type="text" name="home_eyebrow" value="<?= htmlspecialchars($g('home_eyebrow')) ?>" placeholder="✦ Discover the World with Us"></div>
          <div class="af-field"><label>Hero Title</label><input type="text" name="home_title" value="<?= htmlspecialchars($g('home_title')) ?>" placeholder="Your Dream Holiday Starts Here"></div>
          <div class="af-field full"><label>Hero Subtitle</label><input type="text" name="home_subtitle" value="<?= htmlspecialchars($g('home_subtitle')) ?>" placeholder="Handcrafted travel experiences across India & 50+ destinations"></div>
          <div class="af-field full"><label>Hero Images (one URL per line)</label><textarea name="home_hero_images" rows="4" placeholder="https://images.unsplash.com/..."><?= htmlspecialchars($g('home_hero_images')) ?></textarea></div>
          <div class="af-field"><label>CTA Title</label><input type="text" name="home_cta_title" value="<?= htmlspecialchars($g('home_cta_title')) ?>" placeholder="Plan Your Perfect Holiday"></div>
          <div class="af-field full"><label>CTA Text</label><textarea name="home_cta_text" rows="3" placeholder="Tell us your dream destination..."><?= htmlspecialchars($g('home_cta_text')) ?></textarea></div>
        </div>
        <p style="font-size:.78rem;color:#94A3B8;margin-top:.5rem">Featured destinations, tour packages, fixed departures, reviews, and blog cards are pulled dynamically from their CMS modules.</p>
      </div>

      <div class="af-actions full">
        <button type="submit" class="btn-save-pkg">💾 Save All Settings</button>
      </div>
    </form>
  </div>
</div>
</body></html>
