<?php
require_once __DIR__ . '/config/db.php';

$pkg_id = (int)($_GET['pkg'] ?? 0);
$dep_id = (int)($_GET['dep'] ?? 0);
$hotel_id = (int)($_GET['hotel'] ?? 0);
$room_id  = (int)($_GET['room'] ?? 0);
$booking_type = $pkg_id ? 'package' : 'hotel';

$pkg = $dep = $hotel = $room = null;

if ($pkg_id) {
    $s = db()->prepare("SELECT p.*, d.name AS dest_name FROM packages p LEFT JOIN destinations d ON p.destination_id=d.id WHERE p.id=? AND p.status='active'");
    $s->execute([$pkg_id]); $pkg = $s->fetch();
    if (!$pkg) { header('Location: /packages.php'); exit; }
}
if ($dep_id) {
    $s = db()->prepare("SELECT * FROM fixed_departures WHERE id=? AND package_id=?");
    $s->execute([$dep_id, $pkg_id]); $dep = $s->fetch();
}
if ($hotel_id) {
    $s = db()->prepare("SELECT * FROM hotels WHERE id=? AND status='active'");
    $s->execute([$hotel_id]); $hotel = $s->fetch();
}
if ($room_id) {
    $s = db()->prepare("SELECT * FROM room_types WHERE id=? AND hotel_id=?");
    $s->execute([$room_id, $hotel_id]); $room = $s->fetch();
}

$adults   = max(1, (int)($_GET['adults']   ?? 2));
$children = max(0, (int)($_GET['children'] ?? 0));
$travel_date = $_GET['travel_date'] ?? '';

$adult_price  = $dep ? ($dep['offer_price'] ?? $dep['price']) : ($pkg ? ($pkg['offer_price'] ?? $pkg['starting_price']) : ($room['base_price'] ?? 0));
$child_price  = $pkg ? ($pkg['child_price'] ?? round($adult_price * 0.6)) : round($adult_price * 0.6);
$base_amount  = ($adults * $adult_price) + ($children * $child_price);
$gst_amount   = round($base_amount * 0.05);
$total_amount = $base_amount + $gst_amount;
$advance_25   = round($total_amount * 0.25);
$advance_50   = round($total_amount * 0.50);

/* Handle POST — save booking */
if (isPost()) {
    $errors = [];
    $n = $_POST;
    if (empty($n['lead_name'])) $errors[] = 'Name required';
    if (empty($n['lead_email']) || !filter_var($n['lead_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
    if (empty($n['lead_phone']) || strlen(preg_replace('/\D/', '', $n['lead_phone'])) < 10) $errors[] = 'Valid phone required';
    if (empty($n['travel_date'])) $errors[] = 'Travel date required';
    if (empty($n['payment_plan'])) $errors[] = 'Select payment plan';

    if (!empty($errors)) {
        $error_msg = implode(', ', $errors);
    } else {
        $ref = 'WL' . strtoupper(substr(md5(uniqid()), 0, 8));
        $paid = (int)$n['payment_plan'] === 25 ? $advance_25 : ($n['payment_plan'] === '50' ? $advance_50 : $total_amount);
        try {
            db()->prepare("
              INSERT INTO bookings
                (booking_ref,booking_type,user_id,package_id,hotel_id,departure_id,
                 travel_date,num_adults,num_children,lead_name,lead_email,lead_phone,
                 lead_address,base_amount,gst_amount,total_amount,paid_amount,due_amount,
                 payment_plan,booking_status,payment_status,source)
              VALUES
                (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ")->execute([
                $ref, $booking_type,
                $_SESSION['user_id'] ?? null,
                $pkg_id ?: null, $hotel_id ?: null, $dep_id ?: null,
                sanitize($n['travel_date']),
                $adults, $children,
                sanitize($n['lead_name']), sanitize($n['lead_email']), sanitize($n['lead_phone']),
                sanitize($n['lead_address'] ?? ''),
                $base_amount, $gst_amount, $total_amount,
                0, $total_amount,
                $n['payment_plan'] === '100' ? 'full' : ($n['payment_plan'] === '50' ? '50_50' : '25_75'),
                'pending', 'pending', 'website'
            ]);
            $booking_id = db()->lastInsertId();

            /* Save travellers */
            if (!empty($n['travellers']) && is_array($n['travellers'])) {
                $ts = db()->prepare("INSERT INTO booking_travellers (booking_id,type,title,first_name,last_name,dob) VALUES (?,?,?,?,?,?)");
                foreach ($n['travellers'] as $t) {
                    if (empty($t['first_name'])) continue;
                    $ts->execute([$booking_id, $t['type']??'adult', $t['title']??'Mr', sanitize($t['first_name']), sanitize($t['last_name']??''), $t['dob']??null]);
                }
            }

            /* Update departure seats */
            if ($dep_id) {
                db()->prepare("UPDATE fixed_departures SET booked_seats=booked_seats+? WHERE id=?")->execute([$adults+$children, $dep_id]);
            }

            header("Location: /booking-confirm.php?ref={$ref}");
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error_msg = 'Booking failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book <?= htmlspecialchars($pkg['name'] ?? $hotel['name'] ?? 'Package') ?> | Wanderlust</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<link rel="stylesheet" href="/css/booking.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="booking-page">
  <div class="container">
    <!-- STEPS -->
    <div class="booking-steps">
      <div class="step active"><span>1</span> Traveller Details</div>
      <div class="step-line"></div>
      <div class="step"><span>2</span> Review &amp; Pay</div>
      <div class="step-line"></div>
      <div class="step"><span>3</span> Confirmation</div>
    </div>

    <?php if (!empty($error_msg)): ?>
    <div class="alert-error">⚠️ <?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <div class="booking-layout">
      <!-- FORM -->
      <div class="booking-form-wrap">
        <form method="POST" id="bookingForm">

          <!-- Lead details -->
          <div class="bk-card">
            <h2>Contact Information</h2>
            <div class="form-grid">
              <div class="fg">
                <label>Full Name *</label>
                <input type="text" name="lead_name" value="<?= htmlspecialchars($_POST['lead_name']??'') ?>" required placeholder="As per ID proof">
              </div>
              <div class="fg">
                <label>Email Address *</label>
                <input type="email" name="lead_email" value="<?= htmlspecialchars($_POST['lead_email']??'') ?>" required placeholder="booking@email.com">
              </div>
              <div class="fg">
                <label>Mobile Number *</label>
                <input type="tel" name="lead_phone" value="<?= htmlspecialchars($_POST['lead_phone']??'') ?>" required placeholder="+91 XXXXX XXXXX">
              </div>
              <div class="fg">
                <label>Travel Date *</label>
                <input type="date" name="travel_date" value="<?= htmlspecialchars($travel_date ?: ($_POST['travel_date']??'')) ?>" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
              </div>
              <div class="fg full">
                <label>Address</label>
                <textarea name="lead_address" rows="2" placeholder="City, State"><?= htmlspecialchars($_POST['lead_address']??'') ?></textarea>
              </div>
            </div>
          </div>

          <!-- Traveller details -->
          <div class="bk-card" id="travellers-section">
            <h2>Traveller Details</h2>
            <p class="bk-note">Enter details for all <?= $adults+$children ?> travellers</p>
            <div id="traveller-list">
              <?php
              $t_count = 0;
              for ($i = 0; $i < $adults; $i++, $t_count++):
              ?>
              <div class="traveller-row">
                <div class="tr-head"><span class="tr-badge">Adult <?= $i+1 ?></span></div>
                <div class="form-grid">
                  <div class="fg" style="max-width:100px">
                    <label>Title</label>
                    <select name="travellers[<?=$t_count?>][title]">
                      <option>Mr</option><option>Mrs</option><option>Ms</option><option>Master</option><option>Miss</option>
                    </select>
                  </div>
                  <div class="fg"><label>First Name *</label><input type="text" name="travellers[<?=$t_count?>][first_name]" required></div>
                  <div class="fg"><label>Last Name</label><input type="text" name="travellers[<?=$t_count?>][last_name]"></div>
                  <div class="fg"><label>Date of Birth</label><input type="date" name="travellers[<?=$t_count?>][dob]"></div>
                  <input type="hidden" name="travellers[<?=$t_count?>][type]" value="adult">
                </div>
              </div>
              <?php endfor; for ($i = 0; $i < $children; $i++, $t_count++): ?>
              <div class="traveller-row">
                <div class="tr-head"><span class="tr-badge child">Child <?= $i+1 ?></span></div>
                <div class="form-grid">
                  <div class="fg" style="max-width:100px">
                    <label>Title</label>
                    <select name="travellers[<?=$t_count?>][title]"><option>Master</option><option>Miss</option></select>
                  </div>
                  <div class="fg"><label>First Name *</label><input type="text" name="travellers[<?=$t_count?>][first_name]" required></div>
                  <div class="fg"><label>Last Name</label><input type="text" name="travellers[<?=$t_count?>][last_name]"></div>
                  <div class="fg"><label>Date of Birth *</label><input type="date" name="travellers[<?=$t_count?>][dob]" required></div>
                  <input type="hidden" name="travellers[<?=$t_count?>][type]" value="child">
                </div>
              </div>
              <?php endfor; ?>
            </div>
          </div>

          <!-- Special Requests -->
          <div class="bk-card">
            <h2>Special Requests</h2>
            <textarea name="special_requests" rows="3" placeholder="Dietary requirements, room preferences, anniversary/birthday, etc."><?= htmlspecialchars($_POST['special_requests']??'') ?></textarea>
          </div>

          <!-- Payment Plan -->
          <div class="bk-card">
            <h2>Choose Payment Plan</h2>
            <div class="pay-plans">
              <label class="pay-plan-opt">
                <input type="radio" name="payment_plan" value="25" checked>
                <div class="ppo-body">
                  <strong>Pay 25% Now</strong>
                  <span class="ppo-amount">₹<?= number_format($advance_25) ?></span>
                  <p>Rest ₹<?= number_format($total_amount - $advance_25) ?> before departure</p>
                  <span class="ppo-tag recommended">Recommended</span>
                </div>
              </label>
              <label class="pay-plan-opt">
                <input type="radio" name="payment_plan" value="50">
                <div class="ppo-body">
                  <strong>Pay 50% Now</strong>
                  <span class="ppo-amount">₹<?= number_format($advance_50) ?></span>
                  <p>Rest ₹<?= number_format($total_amount - $advance_50) ?> before departure</p>
                </div>
              </label>
              <label class="pay-plan-opt">
                <input type="radio" name="payment_plan" value="100">
                <div class="ppo-body">
                  <strong>Pay Full Amount</strong>
                  <span class="ppo-amount">₹<?= number_format($total_amount) ?></span>
                  <p>Complete payment, no follow-ups</p>
                  <span class="ppo-tag">5% Extra Discount</span>
                </div>
              </label>
            </div>
          </div>

          <!-- Terms -->
          <div class="bk-card">
            <label class="check-terms">
              <input type="checkbox" required>
              I agree to the <a href="/terms.php" target="_blank">Terms &amp; Conditions</a> and <a href="/cancellation.php" target="_blank">Cancellation Policy</a>
            </label>
          </div>

          <button type="submit" class="btn-submit-booking">
            Confirm &amp; Proceed to Payment →
          </button>
        </form>
      </div>

      <!-- SUMMARY SIDEBAR -->
      <div class="booking-summary">
        <div class="summary-card">
          <h3>Booking Summary</h3>
          <?php if ($pkg): ?>
          <img src="<?= htmlspecialchars($pkg['main_image']?:'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400&q=70') ?>" alt="<?= htmlspecialchars($pkg['name']) ?>">
          <h4><?= htmlspecialchars($pkg['name']) ?></h4>
          <div class="sum-meta">
            <span>📍 <?= htmlspecialchars($pkg['dest_name']??'') ?></span>
            <span>🕐 <?= $pkg['nights'] ?>N/<?= $pkg['days'] ?>D</span>
          </div>
          <?php if ($dep): ?>
          <div class="sum-dep">✈️ Departure: <?= date('d M Y', strtotime($dep['departure_date'])) ?></div>
          <?php endif; ?>
          <?php endif; ?>

          <div class="sum-breakdown">
            <div class="sb-row"><span>Adults (<?= $adults ?> × ₹<?= number_format($adult_price) ?>)</span><span>₹<?= number_format($adults * $adult_price) ?></span></div>
            <?php if ($children): ?>
            <div class="sb-row"><span>Children (<?= $children ?> × ₹<?= number_format($child_price) ?>)</span><span>₹<?= number_format($children * $child_price) ?></span></div>
            <?php endif; ?>
            <div class="sb-row muted"><span>GST (5%)</span><span>₹<?= number_format($gst_amount) ?></span></div>
            <div class="sb-row total"><span>Total</span><span>₹<?= number_format($total_amount) ?></span></div>
          </div>

          <div class="sum-trust">
            <div>🔒 SSL Secured Payment</div>
            <div>✅ Free Cancellation within 24h</div>
            <div>📞 24/7 Support</div>
          </div>
        </div>

        <div class="need-help">
          <p>Need help booking?</p>
          <a href="tel:+919876543210" class="help-call">📞 Call +91 98765 43210</a>
          <a href="https://wa.me/919876543210" target="_blank" class="help-wa">💬 WhatsApp Us</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/js/main.js"></script>
</body>
</html>
