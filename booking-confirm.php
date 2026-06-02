<?php
require_once __DIR__ . '/config/db.php';
$ref = sanitize($_GET['ref'] ?? '');
if (!$ref) { header('Location: /'); exit; }

$stmt = db()->prepare("SELECT b.*, p.name AS pkg_name, p.main_image, p.nights, p.days, h.name AS hotel_name FROM bookings b LEFT JOIN packages p ON b.package_id=p.id LEFT JOIN hotels h ON b.hotel_id=h.id WHERE b.booking_ref=?");
$stmt->execute([$ref]);
$booking = $stmt->fetch();
if (!$booking) { header('Location: /'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Booking Confirmed | Wanderlust Travel</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.confirm-page{padding:110px 0 60px;min-height:100vh;background:#F8FAFC;display:flex;align-items:center;justify-content:center}
.confirm-card{background:#fff;border:1px solid #E2E8F0;border-radius:20px;max-width:580px;width:100%;padding:3rem;text-align:center;box-shadow:0 8px 32px rgba(0,0,0,.08)}
.check-circle{width:80px;height:80px;border-radius:50%;background:#F0FDF4;border:2px solid #16A34A;margin:0 auto 1.5rem;display:flex;align-items:center;justify-content:center;font-size:2.2rem}
.confirm-card h1{font-family:'Clash Display',sans-serif;font-size:1.8rem;font-weight:700;color:#0F172A;margin-bottom:.5rem}
.confirm-card p{color:#475569;margin-bottom:1.5rem}
.ref-box{background:#EFF6FF;border-radius:10px;padding:.75rem 1.25rem;margin-bottom:1.5rem;font-size:1.1rem;font-weight:700;color:#2563EB;letter-spacing:.08em}
.confirm-details{text-align:left;border:1px solid #E2E8F0;border-radius:10px;padding:1.25rem;margin-bottom:1.5rem}
.cd-row{display:flex;justify-content:space-between;font-size:.875rem;padding:7px 0;border-bottom:1px solid #F1F5F9}
.cd-row:last-child{border-bottom:none;font-weight:700}
.confirm-actions{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:1rem}
.btn-download{background:#EFF6FF;color:#2563EB;border:1.5px solid #2563EB;border-radius:10px;padding:12px;font-weight:700;font-size:.9rem;text-decoration:none;display:block;transition:all .2s}
.btn-download:hover{background:#2563EB;color:#fff}
.btn-home{background:#2563EB;color:#fff;border-radius:10px;padding:12px;font-weight:700;font-size:.9rem;text-decoration:none;display:block}
.whatsapp-confirm{display:block;background:#F0FDF4;color:#16A34A;border:1.5px solid #16A34A;border-radius:10px;padding:10px;font-weight:700;font-size:.875rem;text-decoration:none}
.next-steps{background:#FFFBEB;border-radius:10px;padding:1rem;text-align:left;margin-bottom:1rem}
.next-steps h4{font-size:.875rem;font-weight:700;color:#B45309;margin-bottom:.5rem}
.next-steps li{font-size:.8rem;color:#78350F;margin-bottom:4px}
</style>
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>
<div class="confirm-page">
  <div class="container">
    <div class="confirm-card">
      <div class="check-circle">✅</div>
      <h1>Booking Confirmed!</h1>
      <p>Thank you <?= htmlspecialchars($booking['lead_name']) ?>! Your booking is confirmed. You'll receive a confirmation on <?= htmlspecialchars($booking['lead_email']) ?>.</p>
      <div class="ref-box">Booking Ref: <?= htmlspecialchars($booking['booking_ref']) ?></div>
      <div class="confirm-details">
        <div class="cd-row"><span>Package</span><span><?= htmlspecialchars($booking['pkg_name'] ?? $booking['hotel_name'] ?? '-') ?></span></div>
        <div class="cd-row"><span>Travel Date</span><span><?= $booking['travel_date'] ? date('d M Y', strtotime($booking['travel_date'])) : '-' ?></span></div>
        <div class="cd-row"><span>Travellers</span><span><?= $booking['num_adults'] ?> Adults<?= $booking['num_children'] ? ', '.$booking['num_children'].' Children' : '' ?></span></div>
        <div class="cd-row"><span>Total Amount</span><span>₹<?= number_format($booking['total_amount']) ?></span></div>
        <div class="cd-row"><span>Amount Due</span><span>₹<?= number_format($booking['due_amount']) ?></span></div>
        <div class="cd-row"><span>Status</span><span style="color:#B45309;font-weight:700"><?= ucfirst($booking['booking_status']) ?></span></div>
      </div>
      <div class="next-steps">
        <h4>📋 Next Steps</h4>
        <ul>
          <li>✅ Confirmation email sent to <?= htmlspecialchars($booking['lead_email']) ?></li>
          <li>📞 Our travel expert will call within 2 hours</li>
          <li>📄 Detailed itinerary shared within 24 hours</li>
          <li>💳 Balance payment due 7 days before departure</li>
        </ul>
      </div>
      <div class="confirm-actions">
        <a href="/booking-invoice.php?ref=<?= urlencode($ref) ?>" class="btn-download">📄 Download Invoice</a>
        <a href="/" class="btn-home">🏠 Back to Home</a>
      </div>
      <a href="https://wa.me/919876543210?text=My booking ref is <?= urlencode($ref) ?>" target="_blank" class="whatsapp-confirm">💬 Chat with your travel expert on WhatsApp</a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
