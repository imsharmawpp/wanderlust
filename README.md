# Wanderlust Travel Portal

**Full-stack Travel Booking Platform — HTML/CSS/JS Frontend + Pure PHP + MySQL**

---

## Project Structure

```
travel-portal/
├── index.html                  ← Customer homepage (hero + search + packages)
├── packages.php                ← Package listing with filters & pagination
├── package-detail.php          ← Single package page (build next)
├── hotels.php                  ← Hotel search & listing (build next)
├── booking.php                 ← Booking engine with pricing (build next)
├── enquiry.php                 ← Enquiry form handler (AJAX endpoint)
├── login.php                   ← Customer login/register (build next)
│
├── config/
│   └── db.php                  ← PDO connection + utility functions
│
├── includes/
│   ├── navbar.php              ← Shared navigation (build next)
│   └── footer.php              ← Shared footer (build next)
│
├── css/
│   └── style.css               ← Main stylesheet (Clash Display + Jakarta Sans)
│
├── js/
│   └── main.js                 ← Slider, search, filters, autocomplete
│
├── admin/
│   ├── index.php               ← Admin dashboard with KPIs + charts
│   ├── bookings.php            ← (build next)
│   ├── packages.php            ← Package CRUD (build next)
│   ├── leads.php               ← CRM enquiry management (build next)
│   ├── login.php               ← Admin login (build next)
│   └── css/
│       └── admin.css           ← Admin panel stylesheet
│
└── database/
    └── schema.sql              ← Complete MySQL schema (23 tables + views)
```

---

## Database Tables (23)

| Table                  | Purpose                          |
|------------------------|----------------------------------|
| `settings`             | Site-wide configuration          |
| `users`                | Customer accounts                |
| `admin_users`          | Admin/staff accounts             |
| `destinations`         | Destination master               |
| `packages`             | Tour packages                    |
| `package_itinerary`    | Day-wise itinerary               |
| `fixed_departures`     | Departure calendar               |
| `package_addons`       | Flight/hotel upgrades etc.       |
| `hotels`               | Hotel listings                   |
| `room_types`           | Room categories per hotel        |
| `hotel_inventory`      | Room availability calendar       |
| `bookings`             | Master booking records           |
| `booking_travellers`   | Passenger details                |
| `booking_addons`       | Selected add-ons per booking     |
| `payments`             | Payment transactions             |
| `coupons`              | Discount codes                   |
| `enquiries`            | CRM leads                        |
| `reviews`              | Package/hotel reviews            |
| `wishlist`             | Saved packages                   |
| `blog_posts`           | Travel blog                      |
| `wallet_transactions`  | Loyalty wallet                   |
| `notifications`        | User/admin notifications         |
| `gst_invoices`         | GST billing records              |

---

## Setup Instructions (Hostinger)

### 1. Upload Files
Upload all files to `public_html/` via File Manager or FTP.

### 2. Create Database
- Go to Hostinger → Hosting → MySQL Databases
- Create database: `wanderlust_db`
- Create user with ALL PRIVILEGES on that database
- Import `database/schema.sql` via phpMyAdmin

### 3. Configure
Edit `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'wanderlust_db');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('SITE_URL', 'https://yourdomain.com');
```

### 4. Payment Gateway (Razorpay)
```php
// In settings table:
UPDATE settings SET setting_val = 'rzp_live_KEY' WHERE setting_key = 'razorpay_key_id';
UPDATE settings SET setting_val = 'SECRET' WHERE setting_key = 'razorpay_key_secret';
```

### 5. Admin Login
- URL: `yourdomain.com/admin/`
- Default: `admin@wanderlust.in` / `Admin@123`
- **Change password immediately after first login!**

---

## Build Order (Recommended)

1. ✅ **Homepage** — `index.html` + `css/style.css` + `js/main.js`
2. ✅ **Database** — `database/schema.sql`
3. ✅ **Config** — `config/db.php`
4. ✅ **Package Listing** — `packages.php`
5. ✅ **Enquiry API** — `enquiry.php`
6. ✅ **Admin Dashboard** — `admin/index.php`
7. 🔲 `package-detail.php` — Full package page with itinerary + booking button
8. 🔲 `booking.php` — Booking engine with pricing calculator
9. 🔲 `admin/packages.php` — Add/edit packages CRUD
10. 🔲 `admin/leads.php` — CRM with lead status management
11. 🔲 `hotels.php` + `hotel-detail.php`
12. 🔲 `login.php` — Customer auth
13. 🔲 `payment.php` — Razorpay integration
14. 🔲 WhatsApp automation API

---

## Tech Stack

- **Frontend**: HTML5, CSS3, Vanilla JS (no jQuery dependency)
- **Fonts**: Clash Display (headings) + Plus Jakarta Sans (body)
- **Backend**: PHP 8.0+ (Hostinger shared hosting compatible)
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Charts**: Chart.js 4 (admin)
- **Payments**: Razorpay (Indian market)
- **Email**: PHP `mail()` → upgrade to SMTP/PHPMailer for production

---

## SEO Features Built-in

- Destination-based URL slugs (`packages.php?dest=kashmir`)
- Meta title/description per package
- Schema markup ready (add JSON-LD in package-detail.php)
- Sitemap-friendly URL structure
- Blog module for content marketing
