# Postify

Postify is a full-stack content-sharing web platform where users can upload, discover, and interact with videos, images, and posts across categories like Gaming, Music, Movies, Education, Technology, and Lifestyle. Built with **PHP, MySQL, HTML, CSS, and JavaScript**, it gives creators a space to share content, grow a following, and engage with their audience — while giving viewers a personalised feed, real-time notifications, and direct messaging.

> **Live Demo:** _(https://postify.infinityfreeapp.com)_
> ⚠️ Upload limit on the live demo is **10 MB** (free hosting restriction). Running locally with XAMPP raises this to **300 MB**.

---

## Features

- **Homepage & Discovery**
  - Responsive sidebar navigation (collapses to hamburger menu on mobile)
  - Latest content feed loaded dynamically from MySQL
  - Trending page ranked by views and engagement
  - Explore page for browsing all content
  - Live search with instant dropdown results
- **Content & Categories**
  - Browse by category — Gaming, Music, Movies, Education, Technology, Lifestyle
  - Watch videos, view images, and read text posts on a dedicated watch page
  - Like / Dislike toggle on content and comments
  - Threaded comments with nested replies
  - Report content for admin review
- **Playlists & Collections**
  - Creators can organise content into Playlists or Collections
  - Public playlist browsing page
  - Manage playlist items and order from the Creator Dashboard
- **User Accounts & Roles**
  - Three roles — **Viewer**, **Creator**, **Administrator**
  - Registration and login backed by PHP sessions and `password_hash()` / `password_verify()`
  - Profile customisation — avatar, banner image, and bio
  - Follow / Unfollow creators
- **Real-Time Notifications**
  - Bell icon with unread count, polling for new events
  - Notification types — likes, comments, follows, new uploads, and messages
  - Click-through redirect to the relevant content
- **Direct Messaging**
  - User-to-user messaging with unread message badge
  - Conversation view per user
- **Creator Dashboard**
  - Upload videos, images, and text posts with thumbnail support
  - Analytics overview — views, likes, followers
  - Manage and edit uploaded content
  - Create and manage playlists
- **Admin Panel**
  - Manage all users, content, and categories
  - Review and resolve reported content
  - Generate reports exported as **PDF** (TCPDF) or **Excel** (PhpSpreadsheet)
- **UI & Experience**
  - Dark / Light mode toggle (persisted via localStorage)
  - Page loader animation
  - Back-to-top button
  - Fully responsive design

---

## Tech Stack

- **Frontend:** HTML5, CSS3 (Flexbox & Grid, responsive breakpoints), Vanilla JavaScript (`fetch` API), Font Awesome, Chart.js
- **Backend:** PHP 8.2 (MySQLi, session management)
- **Database:** MySQL / MariaDB
- **PDF Reports:** TCPDF
- **Excel Reports:** PhpSpreadsheet (via Composer)
- **Local Server:** XAMPP (Apache + MySQL)

---

## Project Structure

```text
postify/
├── index.php
├── trending.php
├── explore.php
├── watch.php
├── search.php
├── login.php
├── register.php
├── logout.php
├── profile.php
├── creator_page.php
├── messages.php
├── notification_redirect.php
├── playlist.php
├── browse_playlists.php
├── gaming.php
├── music.php
├── movies.php
├── postify_db.sql
├── composer.json
├── config.example.php
├── .htaccess
├── admin/
│   ├── dashboard.php
│   ├── manage_users.php
│   ├── manage_content.php
│   ├── manage_categories.php
│   ├── generate_report.php
│   ├── login.php
│   ├── logout.php
│   ├── register.php
│   └── admin_auth.php
├── api/
│   ├── comment_handler.php
│   ├── creator_content_handler.php
│   ├── follow_handler.php
│   ├── like_handler.php
│   ├── messaging_handler.php
│   ├── notification_handler.php
│   ├── playlist_handler.php
│   ├── report_handler.php
│   └── search_handler.php
├── creator/
│   ├── dashboard.php
│   ├── upload.php
│   ├── edit_content.php
│   ├── manage_my_content.php
│   ├── create_playlist.php
│   ├── edit_playlist.php
│   ├── manage_playlists.php
│   └── manage_playlist_items.php
├── includes/
│   ├── content_card.php
│   └── playlist_card.php
├── assets/
│   ├── css/style.css
│   ├── js/
│   └── images/
├── lib/
│   ├── tcpdf/
│   └── vendor/
└── uploads/
    ├── avatars/
    ├── banners/
    ├── media/
    └── thumbnails/
```

---

## Local Installation (XAMPP)

1. **Clone the repository** into your XAMPP `htdocs` folder:
   ```bash
   cd C:/xampp/htdocs
   git clone https://github.com/justinthedev3/postify.git
   ```
2. **Start Apache and MySQL** in the XAMPP Control Panel.
3. **Import the database:**
   - Open `http://localhost/phpmyadmin`
   - Create a new database named **`postify_db`**
   - Select `postify_db`, click **Import**, choose `postify_db.sql`, and click **Go**
   - This creates all tables and imports seed data including demo accounts
4. **Configure database credentials:**
   - Copy `config.example.php` and rename the copy to `config.php`
   - Update the credentials if needed (default XAMPP values are already set):
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');   // default XAMPP username
     define('DB_PASS', '');       // default XAMPP password (empty)
     define('DB_NAME', 'postify_db');
     ```
5. **Check upload folder permissions:**
   - Ensure `uploads/` and its subfolders (`avatars/`, `banners/`, `media/`, `thumbnails/`) are writable by your web server
6. **Run the app:**
   - Visit `http://localhost/postify/` in your browser

> **Upload size:** The `.htaccess` file sets the limit to **300 MB**. If Apache isn't reading it, open `C:\xampp\apache\conf\httpd.conf`, find the `<Directory "C:/xampp/htdocs">` block, and set `AllowOverride All`.

---

## Demo Accounts

These accounts are included in `postify_db.sql`:

| Role | Email | Password |
|---|---|---|
| Administrator | justinboakye1@gmail.com | `password123` |
| Administrator | justinboakye3@gmail.com | `password123` |
| Creator | TRAINING@IPMCGHANA.COM | `password123` |
| Viewer | justinboakye4@gmail.com | `password123` |

> Passwords are bcrypt-hashed in the database. Change them after setup.

---

## Files Not Included in This Repository

| Path | Reason |
|---|---|
| `config.php` | Contains database credentials |
| `uploads/avatars/*` | User-uploaded private files |
| `uploads/banners/*` | User-uploaded private files |
| `uploads/media/*` | Large video/image files |
| `uploads/thumbnails/*` | Generated thumbnails |
| `lib/vendor/` | Composer dependencies — run `composer install` to restore |

> The `uploads/` folder structure is preserved via `.gitkeep` files so the app works immediately after cloning.

---

## License

This project was created for educational and portfolio purposes.
