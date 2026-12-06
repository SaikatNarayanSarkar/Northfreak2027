-- ===============================================================
-- NorthFreak — West Bengal Homestay & Tour Website
-- Full MySQL schema + seed data
-- ===============================================================

DROP DATABASE IF EXISTS himalayan_nest;
CREATE DATABASE himalayan_nest CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE himalayan_nest;

-- ---------------------------------------------------------------
-- Admins
-- ---------------------------------------------------------------
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default admin: username=saikatsarkar@northfreak.com
INSERT INTO admins (username, password_hash) VALUES
('saikatsarkar@northfreak.com', '$2y$10$oVZT0VBAVPIYswK7g6ce/uc2ITbPFDqD.jzlEkMGmr/c/b.zoQlga');

CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    KEY idx_password_resets_user_id (user_id),
    KEY idx_password_resets_token_hash (token_hash)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Packages
-- ---------------------------------------------------------------
CREATE TABLE packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    image_url VARCHAR(500) NOT NULL,
    price INT NOT NULL,
    duration VARCHAR(50) NOT NULL,
    location VARCHAR(120) NOT NULL,
    short_description TEXT NOT NULL,
    description TEXT NOT NULL,
    itinerary JSON NOT NULL,
    highlights JSON NOT NULL,
    featured TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO packages
(title, slug, image_url, price, duration, location, short_description, description, itinerary, highlights, featured) VALUES

('7 Days North West Bengal Adventure',
 'north-West Bengal-adventure',
 'https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?w=1600&q=80',
 24500, '7 Days / 6 Nights', 'Gangtok → Lachung → Lachen',
 'Journey deep into the Himalayas — Yumthang Valley, Gurudongmar Lake, and starlit villages tucked between snow peaks.',
 'Our flagship expedition takes you through the wild, unspoiled north of West Bengal. From the sacred Gurudongmar Lake at 17,800 ft to the flower-carpeted Yumthang Valley, this journey blends adventure with soul-stirring silence. Stay with local families in traditional homestays and eat freshly cooked mountain meals under a sky full of stars.',
 '[
   {"day":1,"title":"Arrival at Gangtok","details":"Pickup from Bagdogra / NJP. Scenic drive to Gangtok (5,500 ft). Evening walk on MG Road. Welcome dinner at homestay."},
   {"day":2,"title":"Gangtok Local Sightseeing","details":"Rumtek Monastery, Ranka Monastery, Tashi Viewpoint, Ganesh Tok, Handicrafts Center."},
   {"day":3,"title":"Gangtok → Lachen","details":"Full-day drive (130 km) through waterfalls & rhododendron forests. Overnight in a cozy Lachen homestay."},
   {"day":4,"title":"Gurudongmar Lake Excursion","details":"Early morning drive to the sacred alpine lake at 17,800 ft. Return to Lachen. Drive to Lachung by afternoon."},
   {"day":5,"title":"Yumthang Valley & Zero Point","details":"Yumthang — the Valley of Flowers. Optional extension to Zero Point (subject to weather & permits)."},
   {"day":6,"title":"Lachung → Gangtok","details":"Descend back to Gangtok. Evening free for shopping & West Bengalese cuisine."},
   {"day":7,"title":"Departure","details":"Breakfast at homestay. Transfer to Bagdogra / NJP with warm farewells."}
 ]',
 '["17,800 ft — Gurudongmar Lake","Yumthang Valley of Flowers","Authentic mountain homestay experience","Local West Bengalese cuisine included","All permits & inner-line arrangements"]',
 1),

('Zuluk Silk Route Experience',
 'zuluk-silk-route',
 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?w=1600&q=80',
 18900, '5 Days / 4 Nights', 'Gangtok → Zuluk → Aritar',
 'Trace the old Silk Route through 32 hairpin bends, cloud-swept passes, and villages frozen in time.',
 'A rare journey along the historic Indo-China trade route. Zuluk sits at 10,000 ft where the mountains fold into 32 mesmerising hairpins. Wake up to a sky painted rose by the sunrise on Kanchenjunga, and end days by warm village hearths sharing stories with local Bhutia families.',
 '[
   {"day":1,"title":"Arrival — Gangtok","details":"Pickup and transfer to Gangtok. Rest & briefing."},
   {"day":2,"title":"Gangtok → Zuluk (via Rongli)","details":"Scenic 4-hour drive. Check-in to Zuluk homestay. Evening bonfire."},
   {"day":3,"title":"Silk Route Sightseeing","details":"Thambi Viewpoint (sunrise on Kanchenjunga), Lungthung, Nathang Valley, Kupup Elephant Lake."},
   {"day":4,"title":"Zuluk → Aritar Lake","details":"Descend to Aritar. Explore the emerald lake and Lampokhari boat ride."},
   {"day":5,"title":"Aritar → Departure","details":"Return drive to Bagdogra / NJP."}
 ]',
 '["32 hairpin bends of Zuluk","Sunrise on Kanchenjunga from Thambi","Nathang Valley — the Ladakh of the East","Traditional Bhutia homestay","Silk Route history walks"]',
 1),

('Gangtok & Pelling Cultural Escape',
 'gangtok-pelling-cultural',
 'https://images.unsplash.com/photo-1587922546307-776227941871?w=1600&q=80',
 16500, '6 Days / 5 Nights', 'Gangtok → Pelling → Ravangla',
 'A gentle cultural journey through monasteries, tea gardens, and West West Bengal heritage villages.',
 'Perfect for families and first-time visitors. Discover ancient monasteries, prayer-flag-draped viewpoints, and the majestic Kanchenjunga range from Pelling. Includes cultural evenings, monastery meditations, and organic West Bengalese meals.',
 '[
   {"day":1,"title":"Arrival — Gangtok","details":"Transfer to homestay. Evening at MG Road."},
   {"day":2,"title":"Gangtok Sightseeing","details":"Rumtek, Do Drul Chorten, Enchey Monastery, Flower Exhibition Centre."},
   {"day":3,"title":"Gangtok → Pelling","details":"Drive via Namchi. Visit Char Dham & Samdruptse. Check in at Pelling."},
   {"day":4,"title":"Pelling Sightseeing","details":"Pemayangtse Monastery, Rabdentse Ruins, Kanchenjunga Falls, Skywalk."},
   {"day":5,"title":"Pelling → Ravangla","details":"Buddha Park, Ralang Monastery, tea garden walk."},
   {"day":6,"title":"Departure","details":"Return drive to Bagdogra / NJP."}
 ]',
 '["Panoramic Kanchenjunga views","Char Dham + Samdruptse","Pemayangtse — 17th century monastery","Buddha Park at Ravangla","Cultural evenings with local artists"]',
 1),

('Yumthang & Katao Valley Retreat',
 'yumthang-katao-retreat',
 'https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?w=1600&q=80',
 21500, '5 Days / 4 Nights', 'Gangtok → Lachung → Katao',
 'A shorter high-altitude escape into North West Bengal''s valleys of flowers and glacial silence.',
 'Ideal for those short on time but craving the untouched valleys. Yumthang''s primrose meadows, Katao''s snow slopes (permit-based), and quiet Lachung evenings by the Lachung Chu river.',
 '[
   {"day":1,"title":"Arrival — Gangtok","details":"Airport pickup and rest at homestay."},
   {"day":2,"title":"Gangtok → Lachung","details":"7-hour scenic drive through Naga & Bhim Nala falls."},
   {"day":3,"title":"Yumthang Valley + Zero Point","details":"Early departure. Hot springs & Zero Point (weather permitting)."},
   {"day":4,"title":"Katao Valley (permit-based)","details":"Snow slopes, ridge walks, return to Lachung."},
   {"day":5,"title":"Lachung → Departure","details":"Return via Gangtok to Bagdogra."}
 ]',
 '["Yumthang Valley of Flowers","Zero Point (17,800 ft)","Katao — the Switzerland of India","Lachung riverside homestay","All North West Bengal permits included"]',
 1);

-- ---------------------------------------------------------------
-- Rooms  (7 seed rooms — editable via /admin/rooms.php)
-- ---------------------------------------------------------------
CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    capacity INT NOT NULL DEFAULT 2,
    description VARCHAR(400) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO rooms (room_number, name, capacity, description) VALUES
('R1', 'Kanchenjunga Suite',    3, 'Corner room with a full-height window and unobstructed Kanchenjunga view.'),
('R2', 'Rhododendron Room',     2, 'Cozy double with a wood-burning stove — favourite for honeymooners.'),
('R3', 'Cedar Family Room',     4, 'Two double beds, ideal for families or small groups.'),
('R4', 'Silk Route Room',       2, 'East-facing double, sunrise views over the ridge.'),
('R5', 'Yak Herder''s Loft',    2, 'Upstairs loft with a sloped ceiling and skylight — very quiet.'),
('R6', 'Monastery View',        2, 'Overlooks the small monastery down the valley.'),
('R7', 'Tea Garden Cottage',    3, 'Detached cottage with a small verandah opening to the garden.');

-- ---------------------------------------------------------------
-- Enquiries
-- ---------------------------------------------------------------
CREATE TABLE enquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(20) NULL UNIQUE,
    package_id INT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    check_in DATE NULL,
    check_out DATE NULL,
    guests INT NOT NULL DEFAULT 1,
    rooms_needed INT NOT NULL DEFAULT 1,
    plan ENUM('stay','meals','stay_meals') NULL,
    message TEXT NULL,
    status ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Junction table: one confirmed enquiry can occupy multiple rooms
CREATE TABLE booking_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enquiry_id INT NOT NULL,
    room_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_enq_room (enquiry_id, room_id),
    FOREIGN KEY (enquiry_id) REFERENCES enquiries(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id)    REFERENCES rooms(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- A few example enquiries so the calendar / dashboard has data on first load
INSERT INTO enquiries (id, booking_code, package_id, name, email, phone, check_in, check_out, guests, rooms_needed, plan, message, status) VALUES
(1, 'HN-A4C29F', 1, 'Aarav Sharma',   'aarav@example.com',   '+91 98230 12345', DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 17 DAY), 4, 2, 'stay_meals', 'Interested in North Sikkim for family of 4. Vegetarian meals please.', 'confirmed'),
(2, 'HN-B7F183', 2, 'Priya Nair',     'priya@example.com',   '+91 98450 66677', DATE_ADD(CURDATE(), INTERVAL 21 DAY), DATE_ADD(CURDATE(), INTERVAL 26 DAY), 2, 1, 'stay_meals', 'Honeymoon trip — need a private room with mountain view.', 'confirmed'),
(3, NULL,        3, 'Rohan Malhotra', 'rohan@example.com',   '+91 99100 55221', DATE_ADD(CURDATE(), INTERVAL 5 DAY),  DATE_ADD(CURDATE(), INTERVAL 9 DAY),  6, 3, 'stay',       'Group of 6 friends. Flexible on dates.', 'pending'),
(4, NULL,        4, 'Anjali Rao',     'anjali@example.com',  '+91 90080 77712', DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 34 DAY), 3, 2, 'meals',      'Photography-focused trip. Please advise best months.', 'pending');

-- Seed room allocations for confirmed enquiries
INSERT INTO booking_rooms (enquiry_id, room_id) VALUES
(1, 3), (1, 5),  -- Aarav: 2 rooms (Cedar Family + Yak Herder Loft)
(2, 2);          -- Priya: Rhododendron Room

-- ---------------------------------------------------------------
-- Blogs
-- ---------------------------------------------------------------
CREATE TABLE blogs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(240) NOT NULL,
    slug VARCHAR(240) NOT NULL UNIQUE,
    cover_image VARCHAR(500) NOT NULL,
    excerpt VARCHAR(500) NOT NULL,
    content LONGTEXT NOT NULL,
    author VARCHAR(120) DEFAULT 'NorthFreak',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO blogs (title, slug, cover_image, excerpt, content, author) VALUES
('Best Time to Visit Gurudongmar Lake',
 'best-time-to-visit-gurudongmar-lake',
 'https://images.unsplash.com/photo-1626621341517-bbf3d9990a23?w=1600&q=80',
 'The sacred alpine lake at 17,800 ft is breathtaking year-round — but the timing shapes the story.',
 'Gurudongmar Lake sits high in the northern reaches of West Bengal, cradled between snow-capped ridges of the Kanchenjunga complex. At 17,800 ft, it is one of the highest lakes in the world and considered sacred by Buddhists, Hindus and Sikhs alike.\n\n**When to go**\n\nThe lake is accessible roughly from mid-March to mid-June, and again from October to early December. In summer, the surrounding valleys explode with wildflowers and the water shimmers a cobalt blue against grey scree slopes. In late autumn, the crowds thin and the light turns golden across the peaks.\n\n**Avoid**: The monsoon months of July–September see landslides on the Lachen–Thangu road. Winter (Dec–Feb) closes the pass entirely.\n\n**What to expect**\n\nThe drive from Lachen begins pre-dawn. You climb steadily past yak pastures and army posts, air thinning noticeably above Thangu. By the time you reach the lake, most visitors feel a mild lightheadedness — carry water, walk slowly and sip warm tea at the small stall near the parking lot.\n\nOffer a silent prayer at the small shrine, watch the prayer flags snap in the wind, and take home an unforgettable memory of the Himalayas at their most raw.',
 'Saikat Sarkar'),

('What to Pack for a West Bengal Trip',
 'what-to-pack-for-West Bengal',
 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=1600&q=80',
 'A tested checklist from a local guide — layers, boots, batteries, and everything in between.',
 'West Bengal''s weather changes by the hour — sunshine at breakfast, snow flurries by tea. Here''s the packing list we give every guest before they arrive.\n\n**Clothing**\n\n- 3 thermal base layers (upper + lower)\n- 1 heavy down jacket\n- 1 fleece / mid-layer\n- 1 windproof shell\n- 2 pairs of trekking pants\n- 4 pairs of thick wool socks\n- Beanie, gloves, buff / neck warmer\n\n**Footwear**\n\nA sturdy pair of waterproof trekking boots is non-negotiable. Break them in before your trip.\n\n**Essentials**\n\n- Original photo ID (mandatory for permits)\n- 6 passport-size photos\n- Reusable water bottle + electrolytes\n- Basic first-aid, Diamox (consult doctor)\n- Sunscreen SPF 50+, lip balm, sunglasses\n- Power bank (10,000 mAh minimum)\n- Small torch / headlamp\n\n**Nice to have**\n\n- Camera with extra batteries (cold drains them fast)\n- A book for slow evenings in the homestay\n- Snacks for long drive days',
 'Pema Lepcha'),

('A Local''s Guide to Gangtok Food',
 'locals-guide-gangtok-food',
 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=1600&q=80',
 'Beyond the momos — the dishes that actually appear on West Bengalese family tables.',
 'Every visitor tries momos and thukpa. But real West Bengalese food is quieter, fermented, and deeply seasonal. Here''s what to seek out.\n\n**Phagshapa** — pork strips slow-cooked with radish and dried chillies. Look for it in Bhutia households and small local restaurants near Lal Bazaar.\n\n**Gundruk** — fermented leafy greens, served as a tangy soup or side. It sounds strange but tastes like a warm hug on a cold evening.\n\n**Sel Roti** — a ring-shaped rice-flour bread, deep-fried till golden. Best eaten fresh with butter tea at breakfast.\n\n**Kinema** — fermented soybean curry with a strong umami punch. Not for everyone, but a must-try.\n\n**Chhurpi soup** — soft yak-cheese soup, creamy and mildly sour. Ask any homestay to make it — it rarely appears on menus but almost every kitchen has it.\n\nSkip the tourist restaurants on MG Road and eat where the locals do — the small unnamed spots near Development Area or the older bylanes of Deorali.',
 'Karma Sherpa'),

('West Bengal Permits: What You Really Need to Know',
 'West Bengal-permits-guide',
 'https://images.unsplash.com/photo-1587922546307-776227941871?w=1600&q=80',
 'A clear, up-to-date guide to Protected Area Permits (PAP) and Inner Line Permits for West Bengal travelers.',
 'West Bengal shares sensitive borders with China, Nepal and Bhutan, so parts of it require special permits. Don''t worry — your homestay or tour operator handles most of it, but here''s what to know.\n\n**Inner Line Permit (ILP)**\n\nRequired for foreign nationals to enter West Bengal. Indian nationals do NOT need an ILP for regular tourist areas.\n\n**Protected Area Permit (PAP)**\n\nRequired by BOTH Indian and foreign travelers for restricted zones:\n- Tsomgo Lake & Baba Mandir\n- Nathula Pass (Indians only, closed for foreigners)\n- North West Bengal (Lachen, Lachung, Gurudongmar, Yumthang, Zero Point)\n- Zuluk & Old Silk Route\n\n**What you need to submit**\n\n- 2 passport-size photos per person\n- 2 copies of a government-issued photo ID (Aadhaar / Voter ID / Passport)\n- For foreigners: passport + valid Indian visa copies\n\n**Timing**\n\nPermits are processed same-day for most areas, but plan 24–48 hours for North West Bengal as they need to be arranged in Gangtok. Our team pre-arranges these before your arrival.\n\n**Restrictions**\n\n- Nathula is closed on Mondays & Tuesdays\n- Zero Point closes during heavy snowfall (Dec–March)\n- Solo foreign travelers may need to travel in a group of 2+ for certain zones',
 'NorthFreak Team');
