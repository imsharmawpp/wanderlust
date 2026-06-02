-- ================================================================
-- WANDERLUST TRAVEL PORTAL — COMPLETE DATABASE SCHEMA
-- Database: u770423744_travel
-- Run this in phpMyAdmin on Hostinger
-- ================================================================

SET NAMES utf8mb4;
SET time_zone = '+05:30';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

-- ----------------------------------------------------------------
-- SETTINGS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_val` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`setting_key`, `setting_val`) VALUES
('site_name','Wanderlust Travel'),
('site_phone','+91 98765 43210'),
('site_email','sharma.manish53@gmail.com'),
('site_address','Connaught Place, New Delhi - 110001'),
('gst_number','07AABCW1234A1Z5'),
('meta_title','Wanderlust Travel - Book Tour Packages Online'),
('meta_desc','Book handcrafted India and international tour packages with Wanderlust Travel.'),
('home_eyebrow','✦ Discover the World with Us'),
('home_title','Your Dream Holiday Starts Here'),
('home_subtitle','Handcrafted travel experiences across India & 50+ international destinations'),
('home_hero_images','https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1600&q=85
https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=1600&q=85
https://images.unsplash.com/photo-1539367628448-4bc5c9d171c8?w=1600&q=85'),
('home_cta_title','Plan Your Perfect Holiday'),
('home_cta_text','Tell us your dream destination. Our travel experts will craft a personalised itinerary within 24 hours — free of charge.'),
('razorpay_key_id',''),
('razorpay_key_secret',''),
('whatsapp_number','919876543210'),
('enquiry_email','sharma.manish53@gmail.com');

-- ----------------------------------------------------------------
-- ADMIN USERS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('superadmin','admin','manager','sales') NOT NULL DEFAULT 'sales',
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin: email = admin@wanderlust.in, password = Admin@123
INSERT IGNORE INTO `admin_users` (`name`,`email`,`password_hash`,`role`) VALUES
('Super Admin','admin@wanderlust.in','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','superadmin');

-- ----------------------------------------------------------------
-- USERS (Customers)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `google_id` varchar(100) DEFAULT NULL,
  `avatar` varchar(300) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `wallet_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','blocked') NOT NULL DEFAULT 'active',
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verify_token` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- DESTINATIONS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `destinations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `state` varchar(100) DEFAULT NULL,
  `type` enum('domestic','international') NOT NULL DEFAULT 'domestic',
  `image` varchar(300) DEFAULT NULL,
  `banner` varchar(300) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `seo_title` varchar(200) DEFAULT NULL,
  `seo_desc` varchar(300) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `destinations` (`name`,`slug`,`country`,`state`,`type`,`is_featured`,`status`) VALUES
('Kashmir','kashmir','India','Jammu & Kashmir','domestic',1,'active'),
('Goa','goa','India','Goa','domestic',1,'active'),
('Kerala','kerala','India','Kerala','domestic',1,'active'),
('Himachal Pradesh','himachal','India','Himachal Pradesh','domestic',1,'active'),
('Rajasthan','rajasthan','India','Rajasthan','domestic',0,'active'),
('Andaman Islands','andaman','India','Andaman & Nicobar','domestic',0,'active'),
('Uttarakhand','uttarakhand','India','Uttarakhand','domestic',0,'active'),
('Dubai','dubai','UAE',NULL,'international',1,'active'),
('Bali','bali','Indonesia',NULL,'international',1,'active'),
('Thailand','thailand','Thailand',NULL,'international',1,'active'),
('Maldives','maldives','Maldives',NULL,'international',1,'active'),
('Singapore','singapore','Singapore',NULL,'international',0,'active'),
('Europe','europe','Multiple',NULL,'international',0,'active'),
('USA','usa','USA',NULL,'international',0,'active');

-- ----------------------------------------------------------------
-- PACKAGES
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `package_code` varchar(50) DEFAULT NULL,
  `destination_id` int(11) DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `state` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `nights` tinyint(4) NOT NULL DEFAULT 0,
  `days` tinyint(4) NOT NULL DEFAULT 1,
  `package_type` enum('group_tour','fixed_departure','custom_tour','private_tour') NOT NULL DEFAULT 'custom_tour',
  `category` varchar(100) DEFAULT NULL,
  `starting_price` decimal(10,2) NOT NULL,
  `offer_price` decimal(10,2) DEFAULT NULL,
  `adult_price` decimal(10,2) DEFAULT NULL,
  `child_price` decimal(10,2) DEFAULT NULL,
  `infant_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `description` longtext DEFAULT NULL,
  `highlights` text DEFAULT NULL,
  `inclusions` text DEFAULT NULL,
  `exclusions` text DEFAULT NULL,
  `note` text DEFAULT NULL,
  `main_image` varchar(300) DEFAULT NULL,
  `gallery` text DEFAULT NULL,
  `youtube_url` varchar(300) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_visa_required` tinyint(1) NOT NULL DEFAULT 0,
  `visa_info` text DEFAULT NULL,
  `min_pax` tinyint(4) NOT NULL DEFAULT 2,
  `max_pax` tinyint(4) NOT NULL DEFAULT 20,
  `rating` decimal(3,1) NOT NULL DEFAULT 0.0,
  `review_count` smallint(6) NOT NULL DEFAULT 0,
  `booking_count` int(11) NOT NULL DEFAULT 0,
  `seo_title` varchar(200) DEFAULT NULL,
  `seo_desc` varchar(300) DEFAULT NULL,
  `seo_keywords` varchar(300) DEFAULT NULL,
  `status` enum('active','inactive','draft') NOT NULL DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `destination_id` (`destination_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample packages
INSERT INTO `packages` (`name`,`slug`,`package_code`,`destination_id`,`nights`,`days`,`package_type`,`category`,`starting_price`,`offer_price`,`child_price`,`description`,`highlights`,`inclusions`,`exclusions`,`main_image`,`is_featured`,`min_pax`,`max_pax`,`rating`,`review_count`,`status`) VALUES
('Kashmir Paradise Tour','kashmir-paradise-tour','KSM-001',1,6,7,'fixed_departure','honeymoon',32000.00,24999.00,14999.00,'Experience the breathtaking beauty of Kashmir — from the serene Dal Lake to the lush valleys of Pahalgam and the snow-clad peaks of Gulmarg. This 6-night package covers all the major highlights of Kashmir with comfortable accommodation and seamless travel.','["Dal Lake Houseboat Stay","Gulmarg Cable Car Ride","Pahalgam Valley Trek","Shikara Ride at Sunset","Mughal Gardens Visit","Snow Activities in Gulmarg"]','["6 Nights accommodation","Daily breakfast & dinner","AC vehicle for all transfers","All sightseeing as per itinerary","Houseboat stay in Dal Lake","Shikara ride","Tour manager assistance"]','["Airfare","Personal expenses","Tips & gratuities","Anything not in inclusions","Lunch","Travel insurance"]','https://images.unsplash.com/photo-1566837945700-30057527ade0?w=800&q=80',1,2,20,4.8,127,'active'),
('Bali Bliss Package','bali-bliss-package','BAL-001',9,5,6,'fixed_departure','',52000.00,39999.00,24999.00,'Discover the magic of Bali — the island of gods. From the terraced rice paddies of Ubud to the pristine beaches of Seminyak and the vibrant streets of Kuta, this package offers the perfect blend of culture, nature, and relaxation.','["Tanah Lot Temple Sunset","Ubud Rice Terraces Walk","Mount Batur Sunrise Trek","Kecak Dance Performance","Seminyak Beach Leisure","Bali Swing Experience"]','["5 Nights hotel accommodation","Daily breakfast","Airport transfers","Tanah Lot sunset tour","Kecak dance show","All sightseeing transfers"]','["International flights","Visa on arrival fee (approx ₹2500)","Travel insurance","Personal expenses","Lunch and dinner","Tips"]','https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=800&q=80',1,2,20,4.7,89,'active'),
('Dubai Luxury Experience','dubai-luxury-experience','DXB-001',8,4,5,'fixed_departure','luxury',65000.00,49999.00,29999.00,'Experience the ultimate luxury in Dubai — from the iconic Burj Khalifa to the thrilling desert safari, this 4-night package covers everything that makes Dubai one of the world''s most exciting destinations.','["Burj Khalifa At the Top (148th Floor)","Desert Safari with BBQ Dinner","Dubai Frame Visit","Dubai Creek Gold & Spice Souk","Palm Jumeirah Drive","Dubai Mall Shopping"]','["4 Nights 4-star hotel","Daily breakfast","Airport transfers","Burj Khalifa (124th floor)","Desert safari with BBQ","All sightseeing in AC vehicle"]','["International flights","UAE visa charges (approx ₹4000)","Travel insurance","Personal shopping","Lunch and dinner","Tips & gratuities"]','https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=800&q=80',1,2,20,4.9,203,'active'),
('Kerala Backwaters Honeymoon','kerala-backwaters-honeymoon','KRL-001',3,4,5,'custom_tour','honeymoon',28000.00,21999.00,12999.00,'Celebrate your love amidst the serene backwaters of Kerala. This carefully curated honeymoon package includes a romantic houseboat stay in Alleppey, hill station escape in Munnar, and the beautiful beaches of Kovalam.','["Alleppey Houseboat Stay","Munnar Tea Garden Walk","Kathakali Performance","Ayurvedic Couple Spa","Kovalam Beach Leisure","Kerala Cuisine Experience"]','["4 Nights accommodation (1N houseboat)","Daily breakfast","Private AC vehicle","Kathakali show tickets","Couple candle-light dinner","All transfers"]','["Flights","Personal expenses","Lunch","Tips","Travel insurance","Activities not mentioned"]','https://images.unsplash.com/photo-1602216056096-3b40cc0c9944?w=800&q=80',1,2,2,4.6,67,'active'),
('Maldives Water Villa Escape','maldives-water-villa-escape','MDV-001',11,4,5,'private_tour','luxury',95000.00,74999.00,44999.00,'Live the dream in an overwater villa in the Maldives. Crystal-clear lagoons, vibrant coral reefs, and unparalleled luxury await you. This exclusive package includes a water villa stay, snorkeling, and a private beach dinner.','["Overwater Water Villa Stay","Private Snorkeling Trip","Glass-Bottom Boat Excursion","Private Beach Dinner","Dolphin Watching Cruise","Underwater Spa Session"]','["4 Nights water villa","All meals (all-inclusive)","Speedboat airport transfers","Snorkeling equipment","Glass bottom boat trip","Dolphin cruise","Beach BBQ dinner"]','["International flights to Malé","Travel insurance","Personal expenses","Extra activities not listed","Alcohol","Underwater restaurant"]','https://images.unsplash.com/photo-1514282401047-d79a71a590e8?w=800&q=80',1,2,2,4.9,45,'active'),
('Himachal Adventure Trail','himachal-adventure-trail','HIM-001',4,5,6,'group_tour','adventure',22000.00,17499.00,10999.00,'Embark on an unforgettable adventure through the mountains of Himachal Pradesh. Trek through pine forests, camp under the stars in Manali, and experience the raw beauty of Rohtang Pass and Solang Valley.','["Rohtang Pass Excursion","Solang Valley Adventure Sports","Manali Old Town Walk","Hadimba Devi Temple Visit","River Rafting in Beas","Camping Under Stars"]','["5 Nights accommodation","Daily breakfast & dinner","AC Volvo bus from Delhi","All local sightseeing","River rafting (basic)","Tour escort"]','["Personal expenses","Tips","Airfare","Lunch","Adventure sports fees","Travel insurance"]','https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&q=80',0,4,20,4.5,34,'active');

-- ----------------------------------------------------------------
-- PACKAGE ITINERARY (for Kashmir package)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `package_itinerary` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `package_id` int(11) NOT NULL,
  `day_number` tinyint(4) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` longtext DEFAULT NULL,
  `meals` varchar(100) DEFAULT NULL,
  `hotel` varchar(200) DEFAULT NULL,
  `activities` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `package_id` (`package_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `package_itinerary` (`package_id`,`day_number`,`title`,`description`,`meals`,`hotel`) VALUES
(1,1,'Arrival in Srinagar','Arrive at Srinagar Airport. Our representative will receive you and transfer to the houseboat. Evening Shikara ride on the famous Dal Lake. Overnight stay in houseboat.','Dinner','Houseboat - Dal Lake'),
(1,2,'Srinagar - Gulmarg','After breakfast, drive to Gulmarg (56 km / 2 hrs). Enjoy the world''s highest gondola cable car ride. Snow activities in winter. Return to Srinagar by evening.','Breakfast,Dinner','Houseboat - Dal Lake'),
(1,3,'Srinagar Sightseeing','Visit the famous Mughal Gardens — Nishat Bagh, Shalimar Bagh, and Chashme Shahi. Explore Hazratbal Shrine and Dal Lake market. Evening free for shopping.','Breakfast,Dinner','Hotel Srinagar'),
(1,4,'Srinagar - Pahalgam','Drive to Pahalgam (96 km / 3 hrs) — the Valley of Shepherds. Visit Betaab Valley, Aru Valley, and Baisaran meadow. Overnight in Pahalgam.','Breakfast,Dinner','Hotel Pahalgam'),
(1,5,'Pahalgam Exploration','Full day at leisure in Pahalgam. Optional horse riding to Baisaran or trekking. Evening return to hotel.','Breakfast,Dinner','Hotel Pahalgam'),
(1,6,'Pahalgam - Srinagar','Drive back to Srinagar. Last evening at Dal Lake for Shikara ride and shopping. Farewell dinner.','Breakfast,Dinner','Houseboat - Dal Lake'),
(1,7,'Departure','Breakfast and check-out. Transfer to Srinagar Airport for your onward journey. Tour ends with beautiful memories!','Breakfast',NULL);

-- ----------------------------------------------------------------
-- FIXED DEPARTURES
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fixed_departures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `package_id` int(11) NOT NULL,
  `departure_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `total_seats` smallint(6) NOT NULL DEFAULT 20,
  `booked_seats` smallint(6) NOT NULL DEFAULT 0,
  `waitlist_seats` smallint(6) NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL,
  `offer_price` decimal(10,2) DEFAULT NULL,
  `status` enum('open','filling_fast','full','waitlist','cancelled') NOT NULL DEFAULT 'open',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `package_id` (`package_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fixed_departures` (`package_id`,`departure_date`,`return_date`,`total_seats`,`booked_seats`,`price`,`offer_price`,`status`) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 22 DAY), 20, 16, 32000.00, 24999.00, 'filling_fast'),
(1, DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 37 DAY), 20,  4, 32000.00, 24999.00, 'open'),
(2, DATE_ADD(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 26 DAY), 16,  8, 52000.00, 39999.00, 'open'),
(3, DATE_ADD(CURDATE(), INTERVAL 25 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 12,  2, 65000.00, 49999.00, 'filling_fast'),
(6, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 16 DAY), 24, 18, 22000.00, 17499.00, 'filling_fast');

-- ----------------------------------------------------------------
-- PACKAGE ADDONS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `package_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `package_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `per` enum('person','booking') NOT NULL DEFAULT 'person',
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `package_id` (`package_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `package_addons` (`package_id`,`name`,`description`,`price`,`per`) VALUES
(1,'Travel Insurance','Comprehensive travel insurance coverage',999.00,'person'),
(1,'Airport Pickup (Delhi)','AC vehicle pickup from Delhi airport or railway station',2500.00,'booking'),
(2,'Bali Spa Package','60-min Balinese massage for two',3500.00,'booking'),
(3,'Desert Safari Upgrade','Premium desert safari with unlimited BBQ',2000.00,'person');

-- ----------------------------------------------------------------
-- HOTELS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hotels` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `property_code` varchar(50) DEFAULT NULL,
  `destination_id` int(11) DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `state` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `google_map_url` varchar(500) DEFAULT NULL,
  `star_rating` tinyint(4) NOT NULL DEFAULT 3,
  `category` enum('hotel','resort','villa','apartment','hostel') NOT NULL DEFAULT 'hotel',
  `description` longtext DEFAULT NULL,
  `amenities` text DEFAULT NULL,
  `main_image` varchar(300) DEFAULT NULL,
  `gallery` text DEFAULT NULL,
  `check_in_time` time NOT NULL DEFAULT '14:00:00',
  `check_out_time` time NOT NULL DEFAULT '11:00:00',
  `cancellation_policy` text DEFAULT NULL,
  `rating` decimal(3,1) NOT NULL DEFAULT 0.0,
  `review_count` smallint(6) NOT NULL DEFAULT 0,
  `seo_title` varchar(200) DEFAULT NULL,
  `seo_desc` varchar(300) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `hotels` (`name`,`slug`,`destination_id`,`country`,`state`,`city`,`star_rating`,`category`,`description`,`amenities`,`main_image`,`rating`,`review_count`,`status`) VALUES
('The Grand Houseboat','the-grand-houseboat',1,'India','Jammu & Kashmir','Srinagar',4,'hotel','Iconic houseboat on Dal Lake offering an authentic Kashmiri experience with modern comforts.','["Free WiFi","Room Service","Restaurant","Shikara Ride","Heater","Lake View"]','https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&q=80',4.7,45,'active'),
('Goa Beach Resort','goa-beach-resort',2,'India','Goa','Calangute',4,'resort','Stunning beachfront resort on Calangute beach with private pool and water sports.','["Swimming Pool","Beachfront","Free WiFi","Spa","Restaurant","Bar","Water Sports"]','https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=80',4.5,88,'active'),
('Kumarakom Lake Resort','kumarakom-lake-resort',3,'India','Kerala','Kumarakom',5,'resort','A legendary heritage resort on the banks of Vembanad Lake in Gods Own Country.','["Infinity Pool","Ayurvedic Spa","Houseboats","Free WiFi","Restaurant","Yoga"]','https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600&q=80',4.9,132,'active');

-- ----------------------------------------------------------------
-- ROOM TYPES
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `room_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hotel_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `size_sqft` smallint(6) DEFAULT NULL,
  `max_adults` tinyint(4) NOT NULL DEFAULT 2,
  `max_children` tinyint(4) NOT NULL DEFAULT 1,
  `extra_bed_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `extra_bed_price` decimal(8,2) NOT NULL DEFAULT 0.00,
  `base_price` decimal(10,2) NOT NULL,
  `weekend_price` decimal(10,2) DEFAULT NULL,
  `breakfast_included` tinyint(1) NOT NULL DEFAULT 0,
  `amenities` text DEFAULT NULL,
  `images` text DEFAULT NULL,
  `total_rooms` smallint(6) NOT NULL DEFAULT 10,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `hotel_id` (`hotel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `room_types` (`hotel_id`,`name`,`description`,`size_sqft`,`max_adults`,`max_children`,`extra_bed_allowed`,`extra_bed_price`,`base_price`,`breakfast_included`,`amenities`,`total_rooms`) VALUES
(1,'Deluxe Lake View Room','Comfortable room with stunning Dal Lake views',350,2,1,1,800.00,3500.00,1,'["Lake View","AC","TV","WiFi","Hot Water"]',6),
(1,'Premium Houseboat Suite','Authentic wooden houseboat suite with private deck',500,2,0,0,0,5500.00,1,'["Private Deck","Lake View","WiFi","Room Service","Heater"]',2),
(2,'Superior Room','Modern room with garden or pool view',300,2,1,1,1000.00,5000.00,1,'["Pool View","AC","TV","WiFi","Minibar"]',15),
(2,'Deluxe Pool Villa','Private plunge pool villa steps from the beach',800,2,2,0,0,12000.00,1,'["Private Pool","Beach Access","Butler Service","AC","TV"]',5),
(3,'Garden Cottage','Traditional Kerala cottage amidst lush gardens',600,2,1,1,1200.00,8000.00,1,'["Garden View","AC","Heritage Decor","WiFi","Bathtub"]',8),
(3,'Lake View Villa','Luxury villa with private lawn and lake views',1200,2,2,0,0,18000.00,1,'["Lake View","Private Lawn","Butler","Plunge Pool","AC"]',4);

-- ----------------------------------------------------------------
-- HOTEL INVENTORY
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hotel_inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `room_type_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `total_rooms` smallint(6) NOT NULL DEFAULT 0,
  `booked_rooms` smallint(6) NOT NULL DEFAULT 0,
  `blocked_rooms` smallint(6) NOT NULL DEFAULT 0,
  `price` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_room_date` (`room_type_id`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- BOOKINGS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_ref` varchar(20) NOT NULL,
  `booking_type` enum('package','hotel') NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `package_id` int(11) DEFAULT NULL,
  `hotel_id` int(11) DEFAULT NULL,
  `departure_id` int(11) DEFAULT NULL,
  `travel_date` date DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `check_in` date DEFAULT NULL,
  `check_out` date DEFAULT NULL,
  `nights` tinyint(4) DEFAULT NULL,
  `num_adults` tinyint(4) NOT NULL DEFAULT 1,
  `num_children` tinyint(4) NOT NULL DEFAULT 0,
  `num_infants` tinyint(4) NOT NULL DEFAULT 0,
  `room_type_id` int(11) DEFAULT NULL,
  `num_rooms` tinyint(4) NOT NULL DEFAULT 1,
  `room_preference` varchar(100) DEFAULT NULL,
  `special_requests` text DEFAULT NULL,
  `lead_name` varchar(150) NOT NULL,
  `lead_email` varchar(191) NOT NULL,
  `lead_phone` varchar(20) NOT NULL,
  `lead_address` text DEFAULT NULL,
  `base_amount` decimal(10,2) NOT NULL,
  `addon_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `coupon_code` varchar(50) DEFAULT NULL,
  `coupon_discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gst_percent` decimal(5,2) NOT NULL DEFAULT 5.00,
  `gst_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_plan` enum('25_75','50_50','full') NOT NULL DEFAULT 'full',
  `payment_status` enum('pending','partial','paid','refunded','failed') NOT NULL DEFAULT 'pending',
  `booking_status` enum('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  `cancel_reason` text DEFAULT NULL,
  `refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `refund_date` date DEFAULT NULL,
  `source` varchar(50) NOT NULL DEFAULT 'website',
  `assigned_to` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_ref` (`booking_ref`),
  KEY `user_id` (`user_id`),
  KEY `package_id` (`package_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- BOOKING TRAVELLERS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking_travellers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `type` enum('adult','child','infant') NOT NULL DEFAULT 'adult',
  `title` enum('Mr','Mrs','Ms','Master','Miss') NOT NULL DEFAULT 'Mr',
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `passport_no` varchar(50) DEFAULT NULL,
  `passport_expiry` date DEFAULT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- BOOKING ADDONS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `addon_id` int(11) DEFAULT NULL,
  `addon_name` varchar(200) DEFAULT NULL,
  `qty` tinyint(4) NOT NULL DEFAULT 1,
  `price` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- PAYMENTS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `payment_ref` varchar(100) DEFAULT NULL,
  `gateway` enum('razorpay','payu','stripe','offline','wallet') NOT NULL DEFAULT 'razorpay',
  `gateway_order_id` varchar(200) DEFAULT NULL,
  `gateway_pay_id` varchar(200) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'INR',
  `status` enum('pending','success','failed','refunded') NOT NULL DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `emi_months` tinyint(4) NOT NULL DEFAULT 0,
  `gateway_response` text DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- COUPONS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `type` enum('percent','flat') NOT NULL DEFAULT 'percent',
  `value` decimal(10,2) NOT NULL,
  `min_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `usage_limit` smallint(6) NOT NULL DEFAULT 100,
  `used_count` smallint(6) NOT NULL DEFAULT 0,
  `user_limit` tinyint(4) NOT NULL DEFAULT 1,
  `valid_from` date DEFAULT NULL,
  `valid_till` date DEFAULT NULL,
  `applicable_on` enum('all','packages','hotels') NOT NULL DEFAULT 'all',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `coupons` (`code`,`description`,`type`,`value`,`min_amount`,`max_discount`,`usage_limit`,`valid_from`,`valid_till`,`status`) VALUES
('WELCOME10','10% off for first booking','percent',10.00,5000.00,3000.00,500,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY),'active'),
('FLAT2000','Flat ₹2000 off on bookings above ₹30,000','flat',2000.00,30000.00,2000.00,200,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 60 DAY),'active');

-- ----------------------------------------------------------------
-- ENQUIRIES / CRM LEADS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `enquiries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `destination` varchar(200) DEFAULT NULL,
  `travel_date` varchar(100) DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `budget` varchar(100) DEFAULT NULL,
  `adults` tinyint(4) NOT NULL DEFAULT 1,
  `children` tinyint(4) NOT NULL DEFAULT 0,
  `message` text DEFAULT NULL,
  `source` enum('website','whatsapp','phone','facebook','instagram','google_ads','referral','walk_in') NOT NULL DEFAULT 'website',
  `utm_source` varchar(100) DEFAULT NULL,
  `utm_medium` varchar(100) DEFAULT NULL,
  `utm_campaign` varchar(100) DEFAULT NULL,
  `lead_status` enum('new','contacted','quotation_sent','follow_up','won','lost') NOT NULL DEFAULT 'new',
  `assigned_to` int(11) DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `phone` (`phone`),
  KEY `lead_status` (`lead_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample leads for demo
INSERT INTO `enquiries` (`name`,`phone`,`email`,`destination`,`budget`,`adults`,`source`,`lead_status`) VALUES
('Rahul Sharma','9876543210','rahul@example.com','Kashmir','₹30k - ₹60k',2,'website','new'),
('Priya Verma','9812345678','priya@example.com','Bali','₹30k - ₹60k',2,'instagram','contacted'),
('Amit & Sneha','9998887776','amit@example.com','Maldives','₹1L+',2,'whatsapp','quotation_sent');

-- ----------------------------------------------------------------
-- REVIEWS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `type` enum('package','hotel') NOT NULL DEFAULT 'package',
  `ref_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `review` text DEFAULT NULL,
  `images` text DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reviews` (`type`,`ref_id`,`rating`,`title`,`review`,`is_verified`,`status`) VALUES
('package',1,5,'Magical Kashmir Experience!','Our Kashmir trip was absolutely magical. The team handled everything perfectly from houseboat to shikara rides. Highly recommend Wanderlust!',1,'approved'),
('package',2,5,'Perfect Bali Holiday','Best travel experience ever! Bali package was perfectly planned. Our travel manager was available 24/7.',1,'approved'),
('package',5,5,'Dream Maldives Honeymoon','The Maldives honeymoon package exceeded all expectations. Water villa, couple spa, private beach dinner — absolute perfection!',1,'approved');

-- ----------------------------------------------------------------
-- WISHLIST
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('package','hotel') NOT NULL DEFAULT 'package',
  `ref_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_wish` (`user_id`,`type`,`ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- BLOG POSTS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `blog_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `image` varchar(300) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `tags` varchar(300) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `views` int(11) NOT NULL DEFAULT 0,
  `seo_title` varchar(200) DEFAULT NULL,
  `seo_desc` varchar(300) DEFAULT NULL,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `blog_posts` (`title`,`slug`,`excerpt`,`image`,`category`,`status`,`published_at`) VALUES
('10 Reasons to Visit Kashmir This Summer','10-reasons-to-visit-kashmir','From the breathtaking Dal Lake to the lush Pahalgam valleys, here is why Kashmir tops every traveller bucket list.','https://images.unsplash.com/photo-1566837945700-30057527ade0?w=600&q=80','Domestic','published',NOW()),
('Bali on a Budget: Complete Travel Guide 2025','bali-budget-travel-guide-2025','Think Bali is expensive? Think again. Here is how to experience the island of gods without breaking the bank.','https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=600&q=80','International','published',DATE_SUB(NOW(),INTERVAL 7 DAY)),
('Maldives Honeymoon: Everything You Need to Know','maldives-honeymoon-guide','Water villas, private beaches, couple spa — planning the perfect Maldives honeymoon just got easier.','https://images.unsplash.com/photo-1514282401047-d79a71a590e8?w=600&q=80','Honeymoon','published',DATE_SUB(NOW(),INTERVAL 14 DAY));

-- ----------------------------------------------------------------
-- WALLET TRANSACTIONS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `wallet_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance` decimal(10,2) NOT NULL,
  `ref_type` varchar(50) DEFAULT NULL,
  `ref_id` int(11) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- NOTIFICATIONS
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `data` text DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- GST INVOICES
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gst_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(50) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `invoice_date` date NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `customer_gstin` varchar(20) DEFAULT NULL,
  `taxable_amount` decimal(10,2) DEFAULT NULL,
  `cgst` decimal(10,2) DEFAULT NULL,
  `sgst` decimal(10,2) DEFAULT NULL,
  `igst` decimal(10,2) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `pdf_path` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- VIEWS
-- ================================================================
CREATE OR REPLACE VIEW v_packages_list AS
SELECT p.id, p.name, p.slug, p.nights, p.days, p.package_type, p.category,
       p.starting_price, p.offer_price, p.main_image, p.is_featured,
       p.rating, p.review_count, p.booking_count, p.status,
       d.name AS destination_name, d.type AS dest_type
FROM packages p
LEFT JOIN destinations d ON p.destination_id = d.id
WHERE p.status = 'active';

CREATE OR REPLACE VIEW v_bookings_detail AS
SELECT b.id, b.booking_ref, b.booking_type, b.booking_status, b.payment_status,
       b.travel_date, b.total_amount, b.paid_amount, b.due_amount,
       b.lead_name, b.lead_email, b.lead_phone, b.created_at,
       p.name AS package_name, h.name AS hotel_name, u.name AS customer_name
FROM bookings b
LEFT JOIN packages p ON b.package_id = p.id
LEFT JOIN hotels h ON b.hotel_id = h.id
LEFT JOIN users u ON b.user_id = u.id;

SET foreign_key_checks = 1;
