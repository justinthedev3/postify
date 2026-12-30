<?php
require_once 'config.php';

$playlist_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($playlist_id <= 0) {
    header("location: index.php");
    exit;
}

$playlist_sql = "SELECT p.*, u.fName, u.lName 
                 FROM playlists p 
                 JOIN users u ON p.user_id = u.user_id 
                 WHERE p.playlist_id = ?";
$stmt_playlist = $conn->prepare($playlist_sql);
$stmt_playlist->bind_param("i", $playlist_id);
$stmt_playlist->execute();
$playlist_info = $stmt_playlist->get_result()->fetch_assoc();
$stmt_playlist->close();

if (!$playlist_info) {
    header("location: index.php");
    exit;
}

$items_sql = "SELECT c.*, pi.order_index 
              FROM playlist_items pi 
              JOIN content c ON pi.content_id = c.content_id 
              WHERE pi.playlist_id = ? 
              ORDER BY pi.order_index ASC, c.upload_date ASC";
$stmt_items = $conn->prepare($items_sql);
$stmt_items->bind_param("i", $playlist_id);
$stmt_items->execute();
$playlist_items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_items->close();

if (empty($playlist_items)) {
    header("location: index.php");
    exit;
}

$current_item_id = isset($_GET['item']) ? intval($_GET['item']) : 0;
$current_item = null;
$current_item_index = -1;

if ($current_item_id > 0) {
    foreach ($playlist_items as $index => $item) {
        if ($item['content_id'] == $current_item_id) {
            $current_item = $item;
            $current_item_index = $index;
            break;
        }
    }
}

if ($current_item === null) {
    $current_item = $playlist_items[0];
    $current_item_index = 0;
}

$conn->query("UPDATE content SET views = views + 1 WHERE content_id = " . $current_item['content_id']);

$title = htmlspecialchars($current_item['title']);
$description = nl2br(htmlspecialchars($current_item['description']));
$creator_name = htmlspecialchars($playlist_info['fName'] . ' ' . $playlist_info['lName']);
$upload_date = date('M d, Y', strtotime($current_item['upload_date']));
$views = number_format($current_item['views'] + 1);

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
    <title><?php echo htmlspecialchars($playlist_info['title']); ?> - Postify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
    <style>
        :root { --plyr-color-main: #6a5af9; }
        .playlist-queue { background-color: var(--surface-color); border-radius: 12px; overflow: hidden; }
        .playlist-header { padding: 1rem; border-bottom: 1px solid var(--border-color); }
        .playlist-header h3 { margin: 0; font-size: 1.1rem; }
        .playlist-header p { margin: 5px 0 0; font-size: 0.8rem; color: var(--muted-text-color); }
        .playlist-items-list { 
            max-height: 500px; 
            overflow-y: auto; 
            padding: 10px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 10px;
        }
        .playlist-item { 
            display: block; 
            padding: 5px; 
            border-radius: 8px;
            text-decoration: none; 
            color: var(--text-color); 
            transition: background-color 0.2s;
        }
        .playlist-item.active, .playlist-item:hover { background-color: var(--bg-color); }
        .playlist-item.active { border: 2px solid var(--primary-color); }
        .playlist-item img { 
            width: 100%; 
            aspect-ratio: 16/9; 
            object-fit: cover; 
            border-radius: 6px; 
            display: block;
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

        <!-- Main Content -->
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
        <div class="watch-layout">
            <div class="watch-main">
                <?php if ($current_item['type'] === 'Video'): ?>
                    <div class="video-player-container">
                        <video id="player" playsinline controls autoplay muted style="width:100%; height:100%;">
                            <source src="uploads/media/<?php echo htmlspecialchars($current_item['file_path']); ?>" type="video/mp4">
                        </video>
                    </div>
                <?php elseif ($current_item['type'] === 'Image'): ?>
                    <div class="post-content-container" style="padding: 0; background: none;">
                         <img src="uploads/media/<?php echo htmlspecialchars($current_item['file_path']); ?>" alt="<?php echo $title; ?>" style="width: 100%; border-radius: 12px;">
                    </div>
                <?php else: // Post ?>
                    <div class="post-content-container">
                        <?php echo $description; ?>
                    </div>
                <?php endif; ?>

                <div class="content-details">
                    <h1 class="title"><?php echo $title; ?></h1>
                    <p class="stats"><?php echo $views; ?> views • <?php echo $upload_date; ?></p>
                </div>
                
                <?php if ($current_item['type'] !== 'Post'): ?>
                    <div class="content-description">
                        <h3>Description</h3>
                        <p><?php echo $description; ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="watch-sidebar">
                <div class="playlist-queue">
                    <div class="playlist-header">
                        <h3><?php echo htmlspecialchars($playlist_info['title']); ?></h3>
                        <p>By <?php echo $creator_name; ?> • <?php echo ($current_item_index + 1); ?> / <?php echo count($playlist_items); ?></p>
                    </div>
                    <div class="playlist-items-list">
                        <?php foreach ($playlist_items as $index => $item): ?>
                            <a href="playlist.php?id=<?php echo $playlist_id; ?>&item=<?php echo $item['content_id']; ?>" 
                               class="playlist-item <?php echo ($item['content_id'] == $current_item['content_id']) ? 'active' : ''; ?>"
                               title="<?php echo htmlspecialchars($item['title']); ?> (<?php echo htmlspecialchars($item['type']); ?>)">
                                <img src="uploads/thumbnails/<?php echo htmlspecialchars($item['thumbnail']); ?>" alt="Thumbnail">
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <script src="assets/js/live_search.js"></script>
    <script src="assets/js/main.js"></script>
    <script src="assets/js/notifications.js"></script>
    <script>
        const videoPlayer = document.getElementById('player');
            document.addEventListener('DOMContentLoaded', function() {
            toggleLoader(true);
            });

            window.addEventListener('load', function() {
                setTimeout(function() {
                toggleLoader(false);
                if (videoPlayer) {
                    videoPlayer.play().catch(error => {
                    console.log("Autoplay was prevented by the browser. User interaction may be required.");
                });
            }
            }, 2000);
        });
    </script>
   <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
<script>
    const playerElement = document.getElementById('player');
    if (playerElement) {
        const player = new Plyr(playerElement);
    }
</script>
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
<a href="#" class="back-to-top-btn" id="back-to-top-btn">
        <i class="fas fa-arrow-up"></i>
    </a>
</body>
</html>