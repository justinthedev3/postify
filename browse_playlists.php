<?php
require_once 'config.php';

$sql = "SELECT p.playlist_id, p.title, p.type, u.fName, u.lName, COUNT(pi.item_id) as item_count,
        (SELECT c.thumbnail FROM playlist_items pli JOIN content c ON pli.content_id = c.content_id WHERE pli.playlist_id = p.playlist_id ORDER BY pli.order_index ASC LIMIT 1) as first_item_thumbnail
        FROM playlists p
        JOIN users u ON p.user_id = u.user_id
        LEFT JOIN playlist_items pi ON p.playlist_id = pi.playlist_id
        GROUP BY p.playlist_id
        ORDER BY p.created_at DESC";

$result = $conn->query($sql);
$playlists = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$unread_message_count = 0;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $count_result = $conn->query("SELECT COUNT(DISTINCT sender_id) FROM messages WHERE recipient_id = $user_id AND is_read = 0");
    if ($count_result) {
        $unread_message_count = $count_result->fetch_row()[0];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Playlists & Collections - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .playlist-card {
            background-color: var(--surface-color);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            text-decoration: none;
            color: var(--text-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .playlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        .playlist-thumbnail {
            position: relative;
            background-color: #000;
        }
        .playlist-thumbnail img {
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            opacity: 0.8;
        }
        .playlist-overlay {
            position: absolute;
            right: 10px;
            bottom: 10px;
            background-color: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 6px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
    </style>
</head>
<body data-theme="light">
<div class="page-overlay"></div>
    <div class="loader-wrapper" id="loader-wrapper">
        <div class="loader"></div>
    </div>

    <div class="main-wrapper">
        <aside class="sidebar">
            <div class="logo">
                <img src="assets/images/logo.png" alt="Postify Logo">
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <?php $currentPage = basename($_SERVER['SCRIPT_NAME']); ?>
                    <li class="nav-item"><a href="index.php" class="nav-link <?php echo ($currentPage == 'index.php') ? 'active' : ''; ?>"><i class="fas fa-home"></i> Home</a></li>
                    <li class="nav-item"><a href="trending.php" class="nav-link <?php echo ($currentPage == 'trending.php') ? 'active' : ''; ?>"><i class="fas fa-fire"></i> Trending</a></li>
                    <li class="nav-item"><a href="explore.php" class="nav-link <?php echo ($currentPage == 'explore.php') ? 'active' : ''; ?>"><i class="fas fa-compass"></i> Explore</a></li>
                    <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                        <li class="nav-item"><a href="profile.php" class="nav-link <?php echo ($currentPage == 'profile.php') ? 'active' : ''; ?>"><i class="fas fa-user"></i> My Profile</a></li>
                    <?php endif; ?>
                    <hr>
                    <li class="nav-item"><a href="gaming.php" class="nav-link <?php echo ($currentPage == 'gaming.php') ? 'active' : ''; ?>"><i class="fas fa-gamepad"></i> Gaming</a></li>
                    <li class="nav-item"><a href="music.php" class="nav-link <?php echo ($currentPage == 'music.php') ? 'active' : ''; ?>"><i class="fas fa-music"></i> Music</a></li>
                    <li class="nav-item"><a href="movies.php" class="nav-link <?php echo ($currentPage == 'movies.php') ? 'active' : ''; ?>"><i class="fas fa-film"></i> Movies</a></li>
                    <li class="nav-item">
                        <a href="browse_playlists.php" class="nav-link <?php echo ($currentPage == 'browse_playlists.php') ? 'active' : ''; ?>">
                            <i class="fas fa-layer-group"></i> Playlists
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <div class="main-content">
        <header class="header">
                <button class="hamburger-menu" id="hamburger-menu"><i class="fas fa-bars"></i></button>
                <div class="search-bar">
                    <form action="search.php" method="GET">
                        <i class="fas fa-search"></i>
                        <input type="text" name="query" id="live-search-input" class="search-input" placeholder="Search for content..." autocomplete="off" required>
                    </form>
                    <div class="search-results-dropdown" id="search-results-container"></div>
                </div>
                <div class="header-actions">
                <button class="theme-toggle mobile-search-btn" id="mobile-search-btn">
                    <i class="fas fa-search"></i>
                </button>
                <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                        <a href="creator/upload.php" class="upload-btn"><i class="fas fa-upload"></i> Upload</a>
                        <div class="notification-dropdown dropdown-container">
                            <button class="theme-toggle" id="notification-bell-btn">
                                <i class="fas fa-bell"></i>
                                <span class="notification-count" id="notification-count"></span>
                            </button>
                            <div class="dropdown-menu" id="notification-dropdown-menu">
                                <div class="dropdown-header">Notifications</div>
                                <div id="notification-list">
                                    <div class="notification-item">No new notifications.</div>
                                </div>
                            </div>
                        </div>
                        <button class="theme-toggle" id="theme-toggle"><i class="fas fa-moon"></i></button>
                        <div class="profile-dropdown dropdown-container">
                        <?php
                        $avatar_path = isset($_SESSION['profile_image']) ? 'uploads/avatars/' . htmlspecialchars($_SESSION['profile_image']) : 'uploads/avatars/default-avatar.png';
                        ?>
                        <img src="<?php echo $avatar_path; ?>" alt="Profile" class="profile-avatar" id="profile-avatar-btn">
                            <div class="dropdown-menu" id="dropdown-menu">
                                <div class="dropdown-header">Hello, <?php echo htmlspecialchars($_SESSION["fname"]); ?>!<small><?php echo htmlspecialchars($_SESSION["role"]); ?></small></div>
                                <a href="profile.php" class="dropdown-item"><i class="fas fa-user-circle"></i> My Profile</a>
                                 <a href="messages.php" class="dropdown-item" style="display: flex; justify-content: space-between; align-items: center;">
                                    <div><i class="fas fa-envelope"></i> Messages</div>
                                    <?php if ($unread_message_count > 0): ?>
                                        <span style="background-color: #28a745; color: white; border-radius: 10px; padding: 2px 8px; font-size: 0.7rem; font-weight: bold;">
                                            <?php echo $unread_message_count; ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                                <?php if ($_SESSION["role"] == 'Creator' || $_SESSION["role"] == 'Administrator'): ?>
                                    <a href="creator/dashboard.php" class="dropdown-item"><i class="fas fa-tachometer-alt"></i> Creator Dashboard</a>
                                <?php endif; ?>
                                <?php if ($_SESSION["role"] == 'Administrator'): ?>
                                    <a href="admin/dashboard.php" class="dropdown-item admin-link"><i class="fas fa-shield-alt"></i> Admin Panel</a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <a href="/postify/logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <button class="theme-toggle" id="theme-toggle" style="margin-right: 1rem;"><i class="fas fa-moon"></i></button>
                        <a href="login.php" class="btn">Login</a>
                        <a href="register.php" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </div>
            </header>
    <main class="content-container">
        <h2 class="section-title">Browse Playlists & Collections</h2>
        <div class="content-grid">
            <?php if (!empty($playlists)): ?>
               <?php foreach ($playlists as $playlist): ?>
                    <a href="playlist.php?id=<?php echo $playlist['playlist_id']; ?>" class="playlist-card">
                        <div class="playlist-thumbnail">
                            <img src="uploads/thumbnails/<?php echo htmlspecialchars($playlist['first_item_thumbnail'] ?? 'default-thumbnail.jpg'); ?>" alt="Playlist thumbnail">
                            <div class="playlist-overlay">
                                <i class="fas fa-list-ol"></i>
                                <span><?php echo $playlist['item_count']; ?> <?php echo ($playlist['type'] == 'Playlist') ? 'videos' : 'items'; ?></span>
                            </div>
                        </div>
                        <div class="card-body" style="align-items: center;">
                            <div>
                                <h3 class="card-title"><?php echo htmlspecialchars($playlist['title']); ?></h3>
                                <p class="card-creator-name"><?php echo htmlspecialchars($playlist['type']); ?> by <?php echo htmlspecialchars($playlist['fName'] . ' ' . $playlist['lName']); ?></p>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No playlists or collections have been created yet.</p>
            <?php endif; ?>
        </div>
    </main>
<!--Start of Tawk.to Script-->
<script type="text/javascript">
var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
(function(){
var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
s1.async=true;
s1.src='https://embed.tawk.to/696c6c080f26dd197d661121/1jf7oc16e';
s1.charset='UTF-8';
s1.setAttribute('crossorigin','*');
s0.parentNode.insertBefore(s1,s0);
})();
</script>
<!--End of Tawk.to Script-->
    <script src="assets/js/live_search.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            toggleLoader(true);
        });

        window.addEventListener('load', function() {
            setTimeout(function() {
                toggleLoader(false);
            }, 2000);
        });
    </script>
    <a href="#" class="back-to-top-btn" id="back-to-top-btn">
        <i class="fas fa-arrow-up"></i>
    </a>
</body>
</html>