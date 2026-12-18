RISHAV PORTFOLIO UNIVERSE — BLOG CMS + ADMIN UNIVERSE
======================================================

WHAT IS INCLUDED
----------------
1. Existing animated universe portfolio (index.php)
2. A separate Blog button and Blog Universe page (blog.php)
3. Individual blog detail pages (post.php)
4. Public comment form under every blog
5. Approved comments shown publicly
6. Secure Admin Universe at /admin/
7. Blog create, edit, draft, publish and delete controls
8. Featured image upload
9. Comment moderation: pending, approve, reject and delete
10. Dashboard counts and recent activity
11. MySQL database schema (database.sql)
12. One-time browser installer (install.php)
13. Optional email notification to rishavmishra2005@gmail.com for new comments

HOSTINGER INSTALLATION
----------------------
1. Upload the contents of this folder into public_html.
2. In Hostinger hPanel open:
   Databases -> Management -> MySQL Databases
3. Create a new MySQL database and database user.
4. Open includes/config.php and replace:
   YOUR_DATABASE_NAME
   YOUR_DATABASE_USER
   YOUR_DATABASE_PASSWORD
5. Visit https://YOUR-DOMAIN.com/install.php
6. Enter your admin name, email and a strong password.
7. Keep "Add two editable demo blog posts" checked if you want sample content.
8. Click the installation button.
9. Sign in at https://YOUR-DOMAIN.com/admin/
10. IMPORTANT: delete install.php from hosting after successful setup.

ALTERNATIVE DATABASE IMPORT
---------------------------
You can import database.sql manually from phpMyAdmin. The SQL creates all
required tables. After manual import, open install.php once to create the first
admin account, or insert an admin password hash yourself.

PUBLIC PAGES
------------
/                  Main portfolio universe
/blog.php          Public Blog Universe
/post.php?slug=... Individual blog and approved comments
/admin/            Admin Universe login

COMMENT FLOW
------------
1. A visitor writes a comment below a blog.
2. The comment is stored as Pending and is not public yet.
3. It appears immediately in Admin Universe -> Comments.
4. Admin can Approve, Reject or Delete it.
5. Approved comments appear under the relevant blog.
6. When supported by hosting, PHP also sends a best-effort email notification
   to rishavmishra2005@gmail.com. The admin panel remains the source of truth.

SECURITY INCLUDED
-----------------
- PDO prepared statements
- Password hashing using password_hash/password_verify
- Admin session protection
- CSRF tokens on admin and comment forms
- Comment moderation
- Honeypot + simple rate limiting for comments
- Restricted image types and 4 MB size limit
- Sanitised rich blog content
- PHP execution blocked inside uploads/blogs

REQUIREMENTS
------------
- PHP 8.1 or later
- MySQL 5.7+ or MySQL 8+
- PHP extensions: PDO MySQL, mbstring, fileinfo, DOM

EDITING DETAILS
---------------
Database details: includes/config.php
Notification email: SITE_EMAIL in includes/config.php
Blog images: uploads/blogs/
Main portfolio UI: index.php, styles.css, app.js
Blog UI: blog.php, post.php, blog.css, space-shell.js
Admin UI: admin/ and admin/assets/

TROUBLESHOOTING
---------------
- "Database credentials are not configured": edit includes/config.php.
- Database connection failure: verify DB name/user/password and user access.
- Image upload failure: make uploads/blogs writable (usually 755).
- Email notification not received: PHP mail delivery depends on hosting. The
  comment will still be safely stored in the Admin Universe.
- Old homepage cache: clear Hostinger cache/CDN and hard-refresh the browser.
