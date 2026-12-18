<?php
/**
 * Rishav Portfolio Universe — database configuration
 *
 * Hostinger: hPanel → Databases → Management → MySQL Databases.
 * Replace the four DB_* values below with the credentials shown there.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'YOUR_DATABASE_NAME');
define('DB_USER', 'YOUR_DATABASE_USER');
define('DB_PASS', 'YOUR_DATABASE_PASSWORD');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME', 'Rishav Portfolio Universe');
define('SITE_EMAIL', 'rishavmishra2005@gmail.com');
define('SITE_TIMEZONE', 'Asia/Kolkata');

// Leave empty to auto-detect. Example: https://yourdomain.com
define('SITE_URL', '');

// Maximum uploaded blog image size in bytes (4 MB).
define('MAX_BLOG_IMAGE_SIZE', 4 * 1024 * 1024);

// Sends a best-effort PHP mail notification when a new comment arrives.
define('COMMENT_EMAIL_NOTIFICATIONS', true);
