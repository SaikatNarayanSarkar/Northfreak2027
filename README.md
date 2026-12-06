# NorthFreak — West Bengal Homestay & Tour Website

A premium, responsive PHP + MySQL website for a West Bengal homestay & tour business.

## 🎯 Features

### Public Website
- **Home** — Cinematic hero, about snippet, featured packages, testimonials, footer
- **Packages** — Grid of tour packages with prices & duration
- **Package Detail** — Day-by-day itinerary + sticky sidebar enquiry form
- **Blogs** — Masonry list + distraction-free reading page
- **Contact** — Contact form with business details + embedded map

### Admin Panel (`/admin/login.php`)
- **Dashboard** — Stats + occupancy metric + **flipped Gantt calendar** (dates as rows, rooms as columns) with booking codes and hover popovers
- **Enquiries** — Filterable table showing check-in/check-out + allocated room
- **Confirm Booking flow** — Dedicated page: pick dates, tick **multiple** available rooms (checkboxes). System auto-generates a unique **booking code** (e.g. `HN-A4C29F`) and **rejects double-booking** on ANY selected room
- **Packages CMS** — Add / Edit / Delete packages (with dynamic itinerary + highlights editor)
- **Rooms CMS** — Manage the homestay room inventory (7 rooms seeded)
- **Blogs CMS** — Add / Edit / Delete blog articles

---

## 🛠️ Tech Stack
- **PHP 7.4+ / 8.x** (PDO for MySQL)
- **MySQL 5.7+ / MariaDB 10+**
- **Tailwind CSS** (via CDN)
- **FontAwesome 6** (via CDN)
- **Google Fonts** — Playfair Display + Inter

---

## 🚀 Setup Instructions

### 1. Requirements
- Apache / Nginx with PHP 7.4+ (XAMPP, WAMP, MAMP, LAMP all work)
- MySQL 5.7+ or MariaDB 10+
- `mod_rewrite` (optional)

### 2. Copy Files
Copy the entire `php-homestay/` folder to your web server's document root
(e.g. `htdocs/` for XAMPP, `www/` for WAMP, `/var/www/html/` for LAMP).

### 3. Create Database
Open **phpMyAdmin** (or MySQL CLI) and run:
```sql
SOURCE database/schema.sql;
```
This creates the `himalayan_nest` database with all tables and seed data
(4 packages, 4 blogs, and an admin account).

Or from terminal:
```bash
mysql -u root -p < database/schema.sql
```

### 4. Configure DB Credentials
The local defaults in `includes/config.php` match the schema above. To override
them, set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the PHP
server environment. For XAMPP, add your password to Apache's configuration
(for example, `C:\xampp\apache\conf\httpd.conf`) and restart Apache:
```apache
SetEnv DB_PASS "your-local-MySQL-password"
```
Keep database passwords out of source control. If the local MySQL `root`
account has no password, leave `DB_PASS` unset.

### 5. Visit the Site
- **Public site**: `http://localhost/php-homestay/`
- **Admin panel**: `http://localhost/php-homestay/admin/login.php`

### 6. Default Admin Credentials
- **Username**: `saikatsarkar@northfreak.com`

For an existing database, run `database/migrations/20261206_password_reset.sql`
once to add the reset-token table and update the default admin credentials.
Change the initial password immediately after signing in.
Password reset emails use PHP's `mail()` function; configure mail delivery in
the PHP/web-host environment. Reset links expire after 10 minutes.

---

## 📁 Folder Structure

```
php-homestay/
├── README.md
├── index.php                  # Home page
├── packages.php               # All packages
├── package-detail.php         # Single package + enquiry form
├── submit-enquiry.php         # Enquiry POST handler
├── blogs.php                  # Blog list
├── blog-detail.php            # Single blog
├── contact.php                # Contact page
├── submit-contact.php         # Contact form handler
│
├── admin/
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php          # Stats + calendar
│   ├── enquiries.php          # Enquiries table + confirm
│   ├── confirm-booking.php    # Action handler
│   ├── rooms.php              # Rooms CMS (list + inline form)
│   ├── room-save.php          # Room save handler
│   ├── room-delete.php        # Room delete handler
│   ├── packages.php           # Packages CMS table
│   ├── package-form.php       # Create / edit package form
│   ├── package-save.php       # Save package handler
│   ├── package-delete.php     # Delete package handler
│   ├── blogs.php              # Blog CMS table
│   ├── blog-form.php          # Create / edit form
│   ├── blog-save.php          # Save handler
│   └── blog-delete.php        # Delete handler
│
├── includes/
│   ├── config.php             # DB credentials
│   ├── db.php                 # PDO connection
│   ├── auth.php               # Session helpers
│   ├── header.php             # Public site header
│   ├── footer.php             # Public site footer
│   ├── admin_header.php       # Admin panel header
│   └── admin_footer.php       # Admin panel footer
│
├── assets/
│   ├── css/custom.css         # Custom styles + Tailwind extensions
│   └── js/main.js             # Nav toggle, calendar interactions
│
└── database/
    └── schema.sql             # Full schema + seed data
```

---

## 🎨 Design Language

- **Palette**: Deep forest green `#1f3a2b`, warm earth `#6b4423`, gold `#c9a961`, mist cream `#faf7f2`
- **Typography**: Playfair Display (serif headings) + Inter (sans body)
- **Feel**: Serene, premium, Himalayan
- **Mobile-first**: Tested layouts from 360px → 1920px

---

## 🔐 Security Notes

- All DB queries use **prepared statements** (PDO)
- Passwords are hashed with `password_hash()` / verified with `password_verify()`
- Sessions guard all `/admin/*` routes
- CSRF tokens on all form POSTs
- Output escaped via `htmlspecialchars()`

---

## 📞 Support

For questions or customization, contact your developer.
