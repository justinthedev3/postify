# Postify

A content-sharing web platform where users can upload, discover, and interact with videos, images, and posts across categories like Gaming, Music, Movies, Education, and more.

Built as a final year project using PHP, MySQL, and vanilla JavaScript — running on a XAMPP stack.

---

## Live Demo

A hosted version of Postify is available at:

> **[https://postify.infinityfreeapp.com](https://postify.infinityfreeapp.com)**

> ⚠️ **Upload limit on the live demo is 10 MB** (free hosting restriction).
> If you set up the project locally with XAMPP, the upload limit is **300 MB** (configured in `.htaccess`) and can be adjusted to any size you need.

---

## Features

- **Three user roles** — Viewer, Creator, Administrator
- **Content upload** — Videos, Images, and text Posts
- **Category browsing** — Gaming, Music, Movies, Education, Technology, Lifestyle
- **Trending & Explore** pages
- **Playlists & Collections** — Creators can organise content into playlists
- **Likes & Dislikes** on content and comments
- **Threaded comments**
- **Follow system** — Follow creators and get notified of new uploads
- **Real-time notifications** — Likes, comments, follows, messages, new uploads
- **Direct messaging** between users
- **Search** — Live search with dropdown results
- **Creator Dashboard** — Analytics, manage uploads, manage playlists
- **Admin Panel** — Manage users, content, categories, and generate reports (PDF/Excel)
- **Dark / Light mode**
- **Responsive design**

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2 |
| Database | MySQL / MariaDB (via phpMyAdmin) |
| Frontend | HTML, CSS, Vanilla JavaScript |
| PDF Reports | TCPDF |
| Excel Reports | PhpSpreadsheet (via Composer) |
| Server | Apache (XAMPP) |

---

## Project Structure

```
postify/
├── admin/          # Admin panel pages
├── api/            # AJAX/API handlers
├── assets/         # CSS, JS, images
├── creator/        # Creator dashboard & upload pages
├── includes/       # Reusable PHP components (cards)
├── lib/            # Third-party libraries (tcpdf, vendor)
├── uploads/        # User-uploaded files (avatars, media, thumbnails, banners)
├── config.php      # Database config (NOT in repo — see config.example.php)
├── postify_db.sql  # Full database schema + seed data
└── ...             # Page files (index, login, register, watch, etc.)
```

---

## Local Setup (XAMPP)

### Requirements

- [XAMPP](https://www.apachefriends.org/) with Apache and MySQL running
- PHP 8.0+
- Composer (optional — `lib/vendor/` is included, but needed if you reinstall dependencies)

---

### Step 1 — Clone the repository

```bash
git clone https://github.com/justinthedev3/postify.git
```

Place the `postify` folder inside your XAMPP `htdocs` directory:

```
C:\xampp\htdocs\postify\
```

---

### Step 2 — Create the database

1. Open your browser and go to `http://localhost/phpmyadmin`
2. Click **New** and create a database named `postify_db`
3. Select `postify_db`, click the **Import** tab
4. Click **Choose File**, select `postify_db.sql` from the project root
5. Click **Go** — this will create all tables and import the seed data

---

### Step 3 — Configure the database connection

1. Copy `config.example.php` and rename the copy to `config.php`
2. Open `config.php` and update the credentials if needed:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // default XAMPP username
define('DB_PASS', '');       // default XAMPP password (empty)
define('DB_NAME', 'postify_db');
```

> Default XAMPP credentials are already set in the example — you likely won't need to change anything.

---

### Step 4 — Run the project

Open your browser and go to:

```
http://localhost/postify/
```

---

### Upload Size

The `.htaccess` file already sets the upload limit to **300 MB**:

```
php_value upload_max_filesize 300M
php_value post_max_size 300M
```

If Apache is not reading `.htaccess` overrides, open `C:\xampp\apache\conf\httpd.conf`, find the `<Directory "C:/xampp/htdocs">` block, and make sure `AllowOverride All` is set.

---

## Demo Accounts (from seed data)

These accounts are included in `postify_db.sql`:

| Role | Email | Password |
|---|---|---|
| Administrator | justinboakye1@gmail.com | `password123` |
| Administrator | justinboakye3@gmail.com | `password123` |
| Creator | TRAINING@IPMCGHANA.COM | `password123` |
| Viewer | justinboakye4@gmail.com | `password123` |

> Passwords are bcrypt-hashed in the database. The plaintext passwords above are for local testing only — change them after setup.

---

## Files NOT Included in This Repository

The following are excluded via `.gitignore` for security or size reasons:

| Path | Reason |
|---|---|
| `config.php` | Contains database credentials |
| `uploads/avatars/*` | User-uploaded private files |
| `uploads/banners/*` | User-uploaded private files |
| `uploads/media/*` | Large video/image files |
| `uploads/thumbnails/*` | Generated thumbnails |
| `lib/vendor/` | Composer dependencies (run `composer install` to restore) |
| `debug_db.php` | Development debug tool |
| `setup_db.php` | One-time setup script |
| `debug_follow.log` | Development log file |
| `api/follow_handler_debug.php` | Development debug handler |

> The `uploads/` folder structure is preserved via `.gitkeep` files so the app works immediately after cloning.

---

## Restoring Composer Dependencies

If `lib/vendor/` is missing, run from the project root:

```bash
composer install
```

This installs PhpSpreadsheet (used for Excel report exports in the admin panel).

---

## License

This project was developed as a final year academic project. Feel free to use it as a reference or learning resource.
