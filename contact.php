<?php
require_once __DIR__ . '/config/db.php';

$sent  = false;
$error = '';
$ref   = '';

if (isPost()) {
    $name        = sanitize($_POST['name']        ?? '');
    $phone       = preg_replace('/\D/', '', $_POST['phone'] ?? '');
    $email       = sanitize($_POST['email']       ?? '');
    $destination = sanitize($_POST['destination'] ?? '');
    $budget      = sanitize($_POST['budget']       ?? '');
    $month       = sanitize($_POST['travel_month'] ?? '');
    $message     = sanitize($_POST['message']     ?? '');

    if (strlen(trim($name)) < 2) {
        $error = 'Please enter your full name.';
    } elseif (strlen($phone) < 10) {
        $error = 'Please enter a valid 10-digit phone number.';
    } else {
        try {
            $stmt = db()->prepare("
                INSERT INTO enquiries (name, email, phone, destination, budget, message, source)
                VALUES (?, ?, ?, ?, ?, ?, 'website')
            ");
            $stmt->execute([$name, $email, $phone, $destination, $budget, $message]);
            $enquiry_id = db()->lastInsertId();
            $ref  = 'ENQ-' . str_pad($enquiry_id, 5, '0', STR_PAD_LEFT);
            $sent = true;

            /* Notify admin */
            $subj = "New Enquiry $ref – $destination";
            $body = "Name: $name\nPhone: $phone\nEmail: $email\nDestination: $destination\nBudget: $budget\nMessage: $message\n\nAdmin: " . SITE_URL . "/admin/leads.php?id=$enquiry_id";
            @mail(ENQUIRY_EMAIL, $subj, $body, "From: " . SITE_NAME . " <noreply@wanderlust.in>\r\nReply-To: $email");

            /* Auto-reply */
            if ($email) {
                $as = "We received your enquiry – " . SITE_NAME;
                $ab = "Dear $name,\n\nThank you! Your enquiry ref is $ref.\nOur expert will call $phone within 30 minutes.\n\nRegards,\n" . SITE_NAME;
                @mail($email, $as, $ab, "From: " . SITE_NAME . " <noreply@wanderlust.in>");
            }
        } catch (PDOException $e) {
            error_log('Contact form error: ' . $e->getMessage());
            $error = 'Something went wrong. Please try again or call us directly.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Contact Us | Wanderlust Travel</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.contact-hero{background:#0F172A;padding:80px 0 48px;text-align:center;color:#fff;margin-top:68px}
.contact-hero h1{font-family:'Clash Display',sans-serif;font-size:2.2rem;font-weight:700;margin-bottom:.5rem}
.contact-hero p{color:#94A3B8}
.contact-layout{display:grid;grid-template-columns:1fr 1.2fr;gap:48px;padding:60px 0}
.contact-info h2{font-family:'Clash Display',sans-serif;font-size:1.5rem;font-weight:700;margin-bottom:1rem}
.contact-info > p{color:#475569;margin-bottom:2rem;line-height:1.8}
.cinfo-cards{display:flex;flex-direction:column;gap:14px;margin-bottom:2rem}
.cinfo-card{display:flex;gap:16px;align-items:flex-start;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:1rem}
.cinfo-icon{width:44px;height:44px;border-radius:10px;background:#EFF6FF;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0}
.cinfo-card strong{display:block;font-size:.9rem;font-weight:700;margin-bottom:3px}
.cinfo-card span{font-size:.875rem;color:#475569}
.office-hours{background:#EFF6FF;border-radius:12px;padding:1rem 1.25rem}
.office-hours h4{font-size:.875rem;font-weight:700;color:#1D4ED8;margin-bottom:.5rem}
.office-hours p{font-size:.825rem;color:#2563EB;margin-bottom:2px}
.contact-form-card{background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:2rem;box-shadow:0 4px 24px rgba(0,0,0,.06)}
.contact-form-card h2{font-family:'Clash Display',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:1.25rem}
.cf-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px}
.cf-field{display:flex;flex-direction:column;gap:5px}
.cf-field.full{grid-column:span 2}
.cf-field label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94A3B8}
.cf-field input,.cf-field select,.cf-field textarea{border:1.5px solid #E2E8F0;border-radius:9px;padding:0 12px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.9rem;color:#0F172A;background:#F8FAFC;height:44px;width:100%}
.cf-field textarea{height:auto;padding:10px 12px;resize:vertical}
.cf-field input:focus,.cf-field select:focus,.cf-field textarea:focus{outline:none;border-color:#2563EB;background:#fff}
.btn-contact{width:100%;height:48px;background:#2563EB;color:#fff;border:none;border-radius:10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:.95rem;font-weight:700;cursor:pointer;transition:background .2s;margin-top:4px}
.btn-contact:hover{background:#1D4ED8}
.success-msg{background:#F0FDF4;border:1px solid #86EFAC;color:#16A34A;border-radius:10px;padding:14px 16px;margin-bottom:1.25rem;font-size:.9rem;font-weight:500}
.error-msg{background:#FEF2F2;border:1px solid #FCA5A5;color:#DC2626;border-radius:10px;padding:12px 16px;margin-bottom:1.25rem;font-size:.875rem}
.map-section{padding:0 0 60px}
.map-section h2{font-family:'Clash Display',sans-serif;font-size:1.5rem;font-weight:700;margin-bottom:1.5rem}
.map-placeholder{height:350px;background:#E2E8F0;border-radius:16px;display:flex;align-items:center;justify-content:center;color:#94A3B8;font-size:1rem;border:1px solid #E2E8F0}
@media(max-width:768px){.contact-layout{grid-template-columns:1fr}.cf-grid{grid-template-columns:1fr}.cf-field.full{grid-column:auto}}
</style>
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="contact-hero">
  <div class="container">
    <h1>Get In Touch</h1>
    <p>Our travel experts are ready to craft your perfect holiday</p>
  </div>
</div>

<div class="container">
  <div class="contact-layout">

    <!-- Left: Info -->
    <div class="contact-info">
      <h2>We're Here to Help</h2>
      <p>Whether you're planning your first trip or your fiftieth, our experienced team is here to make every journey seamless and unforgettable.</p>
      <div class="cinfo-cards">
        <div class="cinfo-card">
          <div class="cinfo-icon">📞</div>
          <div><strong>Call Us</strong><span>+91 98765 43210</span></div>
        </div>
        <div class="cinfo-card">
          <div class="cinfo-icon">✉️</div>
          <div><strong>Email Us</strong><span><?= ENQUIRY_EMAIL ?></span></div>
        </div>
        <div class="cinfo-card">
          <div class="cinfo-icon">💬</div>
          <div><strong>WhatsApp</strong><span><a href="https://wa.me/919876543210" target="_blank" style="color:#16A34A;font-weight:700">Chat Now →</a></span></div>
        </div>
        <div class="cinfo-card">
          <div class="cinfo-icon">📍</div>
          <div><strong>Visit Us</strong><span>Connaught Place, New Delhi – 110001</span></div>
        </div>
      </div>
      <div class="office-hours">
        <h4>🕐 Office Hours</h4>
        <p>Monday – Saturday: 9:00 AM – 7:00 PM</p>
        <p>Sunday: 10:00 AM – 4:00 PM</p>
        <p style="margin-top:6px;font-weight:700">📞 24/7 helpline for active travellers</p>
      </div>
    </div>

    <!-- Right: Form -->
    <div class="contact-form-card">
      <h2>Plan Your Holiday</h2>

      <?php if ($sent): ?>
      <div class="success-msg">
        ✅ Thank you, <?= htmlspecialchars($_POST['name'] ?? '') ?>! We'll call you within 30 minutes.<br>
        <small style="opacity:.8">Reference: <?= htmlspecialchars($ref) ?></small>
      </div>
      <?php endif; ?>

      <?php if ($error): ?>
      <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <?php if (!$sent): ?>
      <form method="POST" action="/contact.php">
        <div class="cf-grid">
          <div class="cf-field">
            <label>Your Name *</label>
            <input type="text" name="name" required placeholder="Full name"
              value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
          </div>
          <div class="cf-field">
            <label>Mobile Number *</label>
            <input type="tel" name="phone" required placeholder="+91 XXXXX XXXXX"
              value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
          </div>
          <div class="cf-field">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="Optional"
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
          <div class="cf-field">
            <label>Destination</label>
            <select name="destination">
              <option value="">Select destination</option>
              <?php foreach (['Kashmir','Goa','Kerala','Himachal','Rajasthan','Andaman','Dubai','Bali','Thailand','Maldives','Singapore','Europe','USA','Other'] as $dest): ?>
              <option value="<?= $dest ?>" <?= ($_POST['destination'] ?? '') === $dest ? 'selected' : '' ?>><?= $dest ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="cf-field">
            <label>Travel Month</label>
            <select name="travel_month">
              <option value="">Select month</option>
              <?php foreach (['January','February','March','April','May','June','July','August','September','October','November','December'] as $mo): ?>
              <option value="<?= $mo ?>" <?= ($_POST['travel_month'] ?? '') === $mo ? 'selected' : '' ?>><?= $mo ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="cf-field">
            <label>Budget (per person)</label>
            <select name="budget">
              <option value="">Select budget</option>
              <?php foreach (['Under ₹15,000','₹15k – ₹30k','₹30k – ₹60k','₹60k – ₹1L','₹1L+'] as $b): ?>
              <option value="<?= $b ?>" <?= ($_POST['budget'] ?? '') === $b ? 'selected' : '' ?>><?= $b ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="cf-field full">
            <label>Message</label>
            <textarea name="message" rows="3"
              placeholder="Tell us about your travel plans, group size, special requirements..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
          </div>
        </div>
        <button type="submit" class="btn-contact">Send Enquiry — We'll Call Within 30 Min</button>
      </form>
      <?php else: ?>
      <div style="text-align:center;padding:1.5rem 0">
        <a href="/contact.php" class="btn-contact" style="display:inline-block;text-decoration:none;line-height:48px;width:auto;padding:0 2rem">Send Another Enquiry</a>
      </div>
      <?php endif; ?>
    </div>

  </div>

  <div class="map-section">
    <h2>Find Us</h2>
    <div class="map-placeholder">
      📍 Connaught Place, New Delhi — 110001
      <!-- To embed Google Map, replace this div content with:
      <iframe src="https://www.google.com/maps/embed?pb=..." width="100%" height="350" frameborder="0" style="border:0;border-radius:16px" allowfullscreen></iframe>
      -->
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/js/main.js"></script>
</body>
</html>
