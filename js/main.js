/* ===== WANDERLUST TRAVEL PORTAL - MAIN JS ===== */

/* ----- Navbar scroll effect ----- */
const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
  navbar.classList.toggle('scrolled', window.scrollY > 30);
});

/* ----- Hero Slider ----- */
const slides = document.querySelectorAll('.hero-slide');
const dots   = document.querySelectorAll('.dot');
let current  = 0;
let sliderTimer;

function goToSlide(n) {
  slides[current].classList.remove('active');
  dots[current].classList.remove('active');
  current = (n + slides.length) % slides.length;
  slides[current].classList.add('active');
  dots[current].classList.add('active');
}

function startSlider() {
  sliderTimer = setInterval(() => goToSlide(current + 1), 5000);
}

document.getElementById('next-slide').addEventListener('click', () => {
  clearInterval(sliderTimer); goToSlide(current + 1); startSlider();
});
document.getElementById('prev-slide').addEventListener('click', () => {
  clearInterval(sliderTimer); goToSlide(current - 1); startSlider();
});
dots.forEach((dot, i) => {
  dot.addEventListener('click', () => { clearInterval(sliderTimer); goToSlide(i); startSlider(); });
});
startSlider();

/* ----- Search Tabs ----- */
document.querySelectorAll('.stab').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.stab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.search-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    const panel = document.getElementById('tab-' + btn.dataset.tab);
    if (panel) panel.classList.add('active');
  });
});

/* ----- Destination Autocomplete ----- */
const destinations = [
  { name: 'Kashmir', icon: '🏔️', type: 'Domestic' },
  { name: 'Goa', icon: '🏖️', type: 'Domestic' },
  { name: 'Kerala', icon: '🌴', type: 'Domestic' },
  { name: 'Himachal Pradesh', icon: '⛰️', type: 'Domestic' },
  { name: 'Rajasthan', icon: '🏰', type: 'Domestic' },
  { name: 'Andaman Islands', icon: '🌊', type: 'Domestic' },
  { name: 'Uttarakhand', icon: '🏔️', type: 'Domestic' },
  { name: 'Northeast India', icon: '🌿', type: 'Domestic' },
  { name: 'Dubai', icon: '🌆', type: 'International' },
  { name: 'Bali, Indonesia', icon: '🌺', type: 'International' },
  { name: 'Thailand', icon: '🐘', type: 'International' },
  { name: 'Maldives', icon: '🏝️', type: 'International' },
  { name: 'Singapore', icon: '🦁', type: 'International' },
  { name: 'Europe', icon: '🗼', type: 'International' },
  { name: 'Australia', icon: '🦘', type: 'International' },
  { name: 'USA', icon: '🗽', type: 'International' },
];

const destInput  = document.getElementById('dest-pkg');
const suggestBox = document.getElementById('dest-suggest');

if (destInput) {
  destInput.addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    if (!q) { suggestBox.classList.remove('open'); return; }
    const matches = destinations.filter(d => d.name.toLowerCase().includes(q));
    if (!matches.length) { suggestBox.classList.remove('open'); return; }
    suggestBox.innerHTML = matches.map(d =>
      `<div class="suggest-item" data-value="${d.name}">
        <span style="font-size:1.1rem">${d.icon}</span>
        <span>${d.name} <small style="color:#94A3B8;font-size:0.78rem">${d.type}</small></span>
      </div>`
    ).join('');
    suggestBox.classList.add('open');
    suggestBox.querySelectorAll('.suggest-item').forEach(item => {
      item.addEventListener('click', () => {
        destInput.value = item.dataset.value;
        suggestBox.classList.remove('open');
      });
    });
  });
  document.addEventListener('click', e => {
    if (!destInput.contains(e.target) && !suggestBox.contains(e.target)) {
      suggestBox.classList.remove('open');
    }
  });
}

/* ----- Package Search ----- */
function searchPackages() {
  const dest = document.getElementById('dest-pkg')?.value?.trim();
  const month = document.getElementById('travel-month')?.value;
  const travellers = document.getElementById('travellers')?.value;
  let url = 'packages.php?';
  if (dest) url += 'dest=' + encodeURIComponent(dest) + '&';
  if (month) url += 'month=' + encodeURIComponent(month) + '&';
  if (travellers) url += 'pax=' + travellers;
  window.location.href = url;
}

/* ----- Package Filter Tabs ----- */
document.querySelectorAll('.ftab').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.ftab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const filter = btn.dataset.filter;
    document.querySelectorAll('.pkg-card').forEach(card => {
      if (filter === 'all' || card.dataset.cat?.includes(filter)) {
        card.classList.remove('hidden');
      } else {
        card.classList.add('hidden');
      }
    });
  });
});

/* ----- Wishlist Toggle ----- */
document.querySelectorAll('.wishlist-btn').forEach(btn => {
  btn.addEventListener('click', function () {
    this.classList.toggle('active');
    this.textContent = this.classList.contains('active') ? '♥' : '♡';
  });
});

/* ----- Hotel Date Defaults ----- */
const checkin  = document.getElementById('checkin');
const checkout = document.getElementById('checkout');
if (checkin && checkout) {
  const today = new Date();
  const tomorrow = new Date(today); tomorrow.setDate(tomorrow.getDate() + 1);
  const dayAfter = new Date(today); dayAfter.setDate(dayAfter.getDate() + 2);
  checkin.min = tomorrow.toISOString().split('T')[0];
  checkin.value = tomorrow.toISOString().split('T')[0];
  checkout.min = dayAfter.toISOString().split('T')[0];
  checkout.value = dayAfter.toISOString().split('T')[0];
  checkin.addEventListener('change', () => {
    const ci = new Date(checkin.value);
    ci.setDate(ci.getDate() + 1);
    checkout.min = ci.toISOString().split('T')[0];
    if (new Date(checkout.value) <= new Date(checkin.value)) {
      checkout.value = ci.toISOString().split('T')[0];
    }
  });
}

/* ----- Scroll Animations (IntersectionObserver) ----- */
const observer = new IntersectionObserver(entries => {
  entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); } });
}, { threshold: 0.15 });

document.querySelectorAll('.pkg-card, .dest-card, .blog-card, .review-card, .wf, .dep-table-wrap').forEach(el => {
  el.classList.add('fade-up');
  observer.observe(el);
});

/* ----- Mobile Menu is handled once near the bottom to avoid double toggles. ----- */
/* ----- Smooth Scroll for anchor links ----- */
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  });
});

/* ----- AJAX Wishlist (replaces static toggle for PHP pages) ----- */
document.querySelectorAll('.wish-form').forEach(form => {
  form.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('.wishlist-btn');
    const fd  = new FormData(this);
    try {
      const res  = await fetch('/wishlist.php', { method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body: fd });
      const data = await res.json();
      if (data.login) { window.location.href = '/login.php'; return; }
      if (data.action === 'added')   { btn.textContent='♥'; btn.classList.add('active'); }
      if (data.action === 'removed') { btn.textContent='♡'; btn.classList.remove('active'); }
    } catch(err) { console.error('Wishlist error', err); }
  });
});

/* ----- AJAX Enquiry forms (CTA band + custom tour) ----- */
document.querySelectorAll('.cta-form').forEach(form => {
  form.addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = this.querySelector('button');
    const originalText = btn.textContent;
    btn.textContent = 'Sending...'; btn.disabled = true;
    const fd = new FormData(this);
    try {
      const res  = await fetch('/enquiry.php', { method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body: fd });
      const data = await res.json();
      if (data.success) {
        this.innerHTML = '<div style="color:#fff;font-size:1rem;font-weight:600;padding:1rem 0">✅ Thank you! We\'ll call you within 30 minutes.<br><small style="opacity:.8">Reference: '+data.ref+'</small></div>';
      } else {
        btn.textContent = originalText; btn.disabled = false;
        alert(data.errors ? data.errors.join(', ') : 'Something went wrong. Please try again.');
      }
    } catch(err) { btn.textContent = originalText; btn.disabled = false; }
  });
});

/* ----- Mobile nav open/close ----- */
const hamburger = document.getElementById('hamburger');
const navLinksEl = document.getElementById('navLinks');
if (hamburger && navLinksEl) {
  hamburger.addEventListener('click', () => {
    const open = navLinksEl.classList.toggle('mobile-open');
    hamburger.classList.toggle('open', open);
    hamburger.setAttribute('aria-expanded', String(open));
  });
  // Close on outside click
  document.addEventListener('click', e => {
    if (!navLinksEl.contains(e.target) && !hamburger.contains(e.target)) {
      navLinksEl.classList.remove('mobile-open');
      hamburger.classList.remove('open');
      hamburger.setAttribute('aria-expanded', 'false');
    }
  });
}
