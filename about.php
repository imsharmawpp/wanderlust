<?php require_once __DIR__ . '/config/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>About Us | Wanderlust Travel</title>
<link href="https://fonts.googleapis.com/css2?family=Clash+Display:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/style.css">
<style>
.about-page{padding:68px 0 0}
.about-hero{background:linear-gradient(135deg,#0F172A 0%,#1D4ED8 100%);padding:100px 0 80px;color:#fff;text-align:center}
.about-hero .eyebrow{color:#60A5FA}
.about-hero h1{font-family:'Clash Display',sans-serif;font-size:clamp(2rem,5vw,3.5rem);font-weight:700;margin-bottom:1rem}
.about-hero p{font-size:1.1rem;color:rgba(255,255,255,.8);max-width:600px;margin:0 auto;line-height:1.8}
.about-stats{background:#fff;padding:60px 0;border-bottom:1px solid #E2E8F0}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:32px;text-align:center}
.stat-item strong{font-family:'Clash Display',sans-serif;font-size:2.8rem;font-weight:700;color:#2563EB;display:block}
.stat-item span{font-size:.9rem;color:#475569;font-weight:500}
.story-section{padding:80px 0}
.story-grid{display:grid;grid-template-columns:1fr 1fr;gap:64px;align-items:center}
.story-text h2{font-family:'Clash Display',sans-serif;font-size:clamp(1.8rem,3vw,2.4rem);font-weight:700;margin-bottom:1.25rem}
.story-text p{color:#475569;line-height:1.85;margin-bottom:1rem;font-size:.95rem}
.story-imgs{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.story-imgs img{width:100%;height:200px;object-fit:cover;border-radius:12px}
.story-imgs img:first-child{height:250px;grid-column:span 2}
.values-section{background:#F8FAFC;padding:80px 0}
.values-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-top:2.5rem}
.value-card{background:#fff;border:1px solid #E2E8F0;border-radius:16px;padding:2rem;text-align:center}
.value-icon{font-size:2.5rem;margin-bottom:1rem}
.value-card h3{font-family:'Clash Display',sans-serif;font-size:1.15rem;font-weight:700;margin-bottom:.75rem;color:#0F172A}
.value-card p{font-size:.875rem;color:#475569;line-height:1.75}
.team-section{padding:80px 0}
.team-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:24px;margin-top:2.5rem}
.team-card{text-align:center}
.team-avatar{width:100%;height:200px;object-fit:cover;border-radius:16px;margin-bottom:1rem}
.team-card h4{font-family:'Clash Display',sans-serif;font-size:1rem;font-weight:700;margin-bottom:.25rem}
.team-card p{font-size:.825rem;color:#94A3B8}
.awards-section{background:#0F172A;padding:60px 0;text-align:center;color:#fff}
.awards-grid{display:flex;justify-content:center;flex-wrap:wrap;gap:32px;margin-top:2rem}
.award-item{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);border-radius:12px;padding:1.25rem 2rem;text-align:center}
.award-item strong{display:block;font-size:1rem;font-weight:700;color:#fff;margin-bottom:.25rem}
.award-item span{font-size:.8rem;color:#94A3B8}
.cta-about{background:linear-gradient(135deg,#2563EB,#0EA5E9);padding:80px 0;text-align:center;color:#fff}
.cta-about h2{font-family:'Clash Display',sans-serif;font-size:2rem;font-weight:700;margin-bottom:1rem}
.cta-about p{font-size:1rem;color:rgba(255,255,255,.85);margin-bottom:2rem}
.cta-about-btns{display:flex;gap:16px;justify-content:center;flex-wrap:wrap}
.btn-cta-w{background:#fff;color:#2563EB;font-weight:700;font-size:.95rem;padding:13px 28px;border-radius:10px;text-decoration:none}
.btn-cta-t{border:2px solid rgba(255,255,255,.6);color:#fff;font-weight:700;font-size:.95rem;padding:13px 28px;border-radius:10px;text-decoration:none}
@media(max-width:900px){.stats-grid{grid-template-columns:repeat(2,1fr)}.story-grid{grid-template-columns:1fr}.values-grid{grid-template-columns:1fr 1fr}.team-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){.values-grid,.team-grid{grid-template-columns:1fr}}
</style>
</head>
<body class="about-page">
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="about-hero">
  <div class="container">
    <p class="eyebrow">Our Story</p>
    <h1>Crafting Journeys Since 2009</h1>
    <p>From a two-person startup in Delhi to India's most trusted travel company — we've spent 15 years turning travel dreams into unforgettable memories.</p>
  </div>
</div>

<div class="about-stats">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-item"><strong>50,000+</strong><span>Happy Travellers</span></div>
      <div class="stat-item"><strong>500+</strong><span>Tour Packages</span></div>
      <div class="stat-item"><strong>50+</strong><span>Destinations</span></div>
      <div class="stat-item"><strong>15+</strong><span>Years of Trust</span></div>
    </div>
  </div>
</div>

<div class="story-section">
  <div class="container">
    <div class="story-grid">
      <div class="story-text">
        <p class="eyebrow">Who We Are</p>
        <h2>More Than Just Travel — We Create Memories</h2>
        <p>Wanderlust Travel was founded in 2009 by two travel enthusiasts who believed that every person deserves an extraordinary journey. What started as a small office in Connaught Place, New Delhi, has grown into a full-service travel company with a team of 80+ specialists.</p>
        <p>We are IATA and TAAI certified, and have earned the trust of over 50,000 travellers across India. Our approach is simple: personalise every journey, support every traveller, and deliver beyond expectations.</p>
        <p>From the snow-capped peaks of Kashmir to the turquoise waters of Maldives, we have handcrafted tours for honeymoon couples, adventure seekers, family groups, and corporate teams alike.</p>
        <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:1.5rem">
          <span style="background:#EFF6FF;color:#1D4ED8;font-size:.8rem;font-weight:700;padding:6px 14px;border-radius:20px">✅ IATA Certified</span>
          <span style="background:#F0FDF4;color:#16A34A;font-size:.8rem;font-weight:700;padding:6px 14px;border-radius:20px">✅ TAAI Member</span>
          <span style="background:#FFFBEB;color:#B45309;font-size:.8rem;font-weight:700;padding:6px 14px;border-radius:20px">⭐ 4.9 Google Rating</span>
        </div>
      </div>
      <div>
        <div class="story-imgs">
          <img src="https://images.unsplash.com/photo-1539367628448-4bc5c9d171c8?w=600&q=80" alt="Travel">
          <img src="https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?w=400&q=80" alt="Team">
          <img src="https://images.unsplash.com/photo-1501555088652-021faa106b9b?w=400&q=80" alt="Happy clients">
        </div>
      </div>
    </div>
  </div>
</div>

<div class="values-section">
  <div class="container">
    <div style="text-align:center">
      <p class="eyebrow">Our Values</p>
      <h2 style="font-family:'Clash Display',sans-serif;font-size:2rem;font-weight:700">What Sets Us Apart</h2>
    </div>
    <div class="values-grid">
      <div class="value-card"><div class="value-icon">🏆</div><h3>Best Price Guarantee</h3><p>We match any price you find. No hidden charges, no surprises. What you see is what you pay — guaranteed.</p></div>
      <div class="value-card"><div class="value-icon">🤝</div><h3>Personal Touch</h3><p>Every itinerary is handcrafted by a human expert, not a computer. We listen, we understand, we deliver.</p></div>
      <div class="value-card"><div class="value-icon">📞</div><h3>24/7 Support</h3><p>Our travel experts are on call around the clock. Whether you're at the airport or on a beach, we've got you covered.</p></div>
      <div class="value-card"><div class="value-icon">🔒</div><h3>Safe & Secure</h3><p>SSL-encrypted payments, transparent booking process, and full insurance guidance for worry-free travel.</p></div>
      <div class="value-card"><div class="value-icon">🌿</div><h3>Responsible Travel</h3><p>We partner with eco-friendly hotels and support local communities in every destination we operate in.</p></div>
      <div class="value-card"><div class="value-icon">⭐</div><h3>Expert Knowledge</h3><p>Our team has personally visited every destination we sell. Real experience means better recommendations.</p></div>
    </div>
  </div>
</div>

<div class="team-section">
  <div class="container">
    <div style="text-align:center">
      <p class="eyebrow">Meet the Team</p>
      <h2 style="font-family:'Clash Display',sans-serif;font-size:2rem;font-weight:700">The Experts Behind Your Journey</h2>
    </div>
    <div class="team-grid">
      <div class="team-card">
        <img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?w=300&q=80" alt="CEO" class="team-avatar">
        <h4>Rajesh Sharma</h4><p>Founder & CEO · 20 years in travel</p>
      </div>
      <div class="team-card">
        <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=300&q=80" alt="Operations" class="team-avatar">
        <h4>Priya Mehta</h4><p>Head of Operations · Kerala & South India specialist</p>
      </div>
      <div class="team-card">
        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=300&q=80" alt="International" class="team-avatar">
        <h4>Arjun Patel</h4><p>International Tours Lead · SE Asia &amp; Middle East</p>
      </div>
      <div class="team-card">
        <img src="https://images.unsplash.com/photo-1580489944761-15a19d654956?w=300&q=80" alt="Honeymoon" class="team-avatar">
        <h4>Sneha Gupta</h4><p>Honeymoon Specialist · Maldives &amp; Europe</p>
      </div>
    </div>
  </div>
</div>

<div class="awards-section">
  <div class="container">
    <p class="eyebrow" style="color:#60A5FA">Recognition</p>
    <h2 style="font-family:'Clash Display',sans-serif;font-size:1.8rem;font-weight:700;margin-bottom:.5rem">Awards & Certifications</h2>
    <div class="awards-grid">
      <div class="award-item"><strong>IATA Accredited</strong><span>International Air Transport Association</span></div>
      <div class="award-item"><strong>TAAI Member</strong><span>Travel Agents Association of India</span></div>
      <div class="award-item"><strong>Google 4.9★</strong><span>500+ verified reviews</span></div>
      <div class="award-item"><strong>Best Travel Agency 2023</strong><span>India Travel Awards</span></div>
    </div>
  </div>
</div>

<div class="cta-about">
  <div class="container">
    <h2>Ready to Start Your Journey?</h2>
    <p>Talk to our travel experts today. No obligation — just great holiday ideas.</p>
    <div class="cta-about-btns">
      <a href="/contact.php" class="btn-cta-w">Get a Free Quote</a>
      <a href="/packages.php" class="btn-cta-t">Browse Packages</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/js/main.js"></script>
</body></html>
