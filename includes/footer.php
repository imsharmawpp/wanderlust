<?php $footer_settings = settings(['site_name'=>SITE_NAME,'site_phone'=>'+91 98765 43210','site_email'=>'hello@wanderlust.in','site_address'=>'Connaught Place, New Delhi - 110001','gst_number'=>'','whatsapp_number'=>'919876543210']); ?>
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col brand-col">
        <div class="footer-logo">
          <svg width="26" height="26" viewBox="0 0 28 28" fill="none"><circle cx="14" cy="14" r="14" fill="#2563EB"/><path d="M7 14c0-3.866 3.134-7 7-7s7 3.134 7 7" stroke="#fff" stroke-width="2" stroke-linecap="round"/><circle cx="14" cy="19" r="1.5" fill="#fff"/></svg>
          <span><?= htmlspecialchars($footer_settings['site_name']) ?></span>
        </div>
        <p>IATA &amp; TAAI Certified Travel Company. Crafting extraordinary journeys since 2009.</p>
        <div class="footer-contact">
          <p>📞 <?= htmlspecialchars($footer_settings['site_phone']) ?></p>
          <p>✉️ <?= htmlspecialchars($footer_settings['site_email']) ?></p>
          <p>📍 <?= htmlspecialchars($footer_settings['site_address']) ?></p>
        </div>
        <div class="social-links">
          <a href="#" aria-label="Facebook">f</a>
          <a href="#" aria-label="Instagram">ig</a>
          <a href="#" aria-label="YouTube">▶</a>
          <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $footer_settings['whatsapp_number']) ?>" aria-label="WhatsApp">w</a>
        </div>
      </div>
      <div class="footer-col">
        <h4>Domestic Tours</h4>
        <ul>
          <li><a href="/packages.php?dest=kashmir">Kashmir Tours</a></li>
          <li><a href="/packages.php?dest=himachal">Himachal Tours</a></li>
          <li><a href="/packages.php?dest=goa">Goa Tours</a></li>
          <li><a href="/packages.php?dest=kerala">Kerala Tours</a></li>
          <li><a href="/packages.php?dest=rajasthan">Rajasthan Tours</a></li>
          <li><a href="/packages.php?dest=andaman">Andaman Tours</a></li>
          <li><a href="/packages.php?dest=uttarakhand">Uttarakhand Tours</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>International Tours</h4>
        <ul>
          <li><a href="/packages.php?dest=dubai">Dubai Tours</a></li>
          <li><a href="/packages.php?dest=thailand">Thailand Tours</a></li>
          <li><a href="/packages.php?dest=bali">Bali Tours</a></li>
          <li><a href="/packages.php?dest=maldives">Maldives Tours</a></li>
          <li><a href="/packages.php?dest=singapore">Singapore Tours</a></li>
          <li><a href="/packages.php?dest=europe">Europe Tours</a></li>
          <li><a href="/packages.php?dest=usa">USA Tours</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="/about.php">About Us</a></li>
          <li><a href="/hotels.php">Hotel Booking</a></li>
          <li><a href="/blog.php">Travel Blog</a></li>
          <li><a href="/contact.php">Contact Us</a></li>
          <li><a href="/login.php">My Account</a></li>
          <li><a href="/privacy.php">Privacy Policy</a></li>
          <li><a href="/terms.php">Terms &amp; Conditions</a></li>
          <li><a href="/cancellation.php">Cancellation Policy</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($footer_settings['site_name']) ?>. All rights reserved.<?php if (!empty($footer_settings['gst_number'])): ?> | GST: <?= htmlspecialchars($footer_settings['gst_number']) ?><?php endif; ?></p>
      <div class="payment-icons">
        <span>We Accept:</span>
        <span class="pay-icon">VISA</span>
        <span class="pay-icon">MC</span>
        <span class="pay-icon">RuPay</span>
        <span class="pay-icon">UPI</span>
        <span class="pay-icon">EMI</span>
        <span class="pay-icon">Net Banking</span>
      </div>
    </div>
  </div>
</footer>

<a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $footer_settings['whatsapp_number']) ?>?text=Hi,%20I%20want%20to%20enquire%20about%20a%20travel%20package" class="whatsapp-float" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
  <svg width="26" height="26" viewBox="0 0 28 28" fill="none">
    <path d="M14 2C7.373 2 2 7.373 2 14c0 2.136.558 4.14 1.535 5.876L2 26l6.336-1.511A11.94 11.94 0 0014 26c6.627 0 12-5.373 12-12S20.627 2 14 2z" fill="#25D366"/>
    <path d="M10.5 8.5c-.3-.6-1-.6-1.3 0L8 10.5c-.2.5 0 1.5.8 2.6.8 1.1 3 3.3 6 4.5 1.3.5 2 .3 2.5-.2l.9-1.3c.4-.5.3-1.3-.3-1.7l-1.7-1c-.5-.3-1.2-.2-1.6.3l-.4.5c-.2.2-.5.3-.8.2C12.3 14 11 12.7 10.5 11.5c-.1-.3 0-.6.2-.8l.5-.5c.4-.4.4-1.1 0-1.5l-1-1.2H10.5z" fill="#fff"/>
  </svg>
  <span>Chat with Us</span>
</a>
