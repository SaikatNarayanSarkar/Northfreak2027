<?php
// ============================================================
// Database Configuration
// Edit these values to match your MySQL setup
// ============================================================
// Live
define('DB_HOST', 'localhost');
define('DB_NAME', 'north987_northfreak');
define('DB_USER', 'north987_admin');
define('DB_PASS', 'BQh7N7HP#RD4Tm7');
define('DB_CHARSET', 'utf8mb4');
//-------------------------------------------------------------
// Local
// define('DB_HOST', '127.0.0.1');
// define('DB_NAME', 'north987_northfreak');
// define('DB_USER', 'root');
// define('DB_PASS', '');
// define('DB_CHARSET', 'utf8mb4');
// define('DB_PORT', 3307);

// ============================================================
// Site Configuration
// ============================================================
// Live
define('SITE_NAME', 'NorthFreak');
define('SITE_TAGLINE', 'Homestays & Journeys of West Bengal');
define('SITE_URL', 'https://northfreak.com');

define('CONTACT_EMAIL', 'northfreakadventure@gmail.com');
define('CONTACT_PHONE', '+91 80137 00860');
define('CONTACT_ADDRESS', "Northfreak Tour & Travel, Gazole bus stand, Gazole, Malda, West Bengal, India, 732124");

//-------------------------------------------------------------
// Local
// define('SITE_NAME', 'NorthFreak');
// define('SITE_TAGLINE', 'Homestays & Journeys of West Bengal');
// define('SITE_URL', 'http://localhost/Northfreak2027-main');

// define('CONTACT_EMAIL', 'northfreakadventure@gmail.com');
// define('CONTACT_PHONE', '+91 80137 00860');
// define('CONTACT_ADDRESS', "Northfreak Tour & Travel, Gazole bus stand, Gazole, Malda, West Bengal, India, 732124");

// ============================================================
// Session & Timezone
// ============================================================

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
