<?php
require_once 'config.php';

$creator_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($creator_id <= 0) {
    header("location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT user_id, fName, lName, profile_image, banner_image, bio FROM users WHERE user_id = ? AND role IN ('Creator', 'Administrator')");
$stmt->bind_param("i", $creator_id);
$stmt->execute();
$result = $stmt->get_result();
$creator = $result->fetch_assoc();
$stmt->close();

if (!$creator) {
    header("location: index.php");
    exit;
}

$content_stmt = $conn->prepare("SELECT c.*, u.fName, u.lName, u.profile_image 
                                FROM content c
                                JOIN users u ON c.user_id = u.user_id
                                WHERE c.user_id = ? 
                                ORDER BY c.upload_date DESC");
$content_stmt->bind_param("i", $creator_id);
$content_stmt->execute();
$creator_content = $content_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$content_stmt->close();

$is_following = false;
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    $check_follow_stmt = $conn->prepare("SELECT 1 FROM followers WHERE user_id = ? AND creator_id = ?");
    $check_follow_stmt->bind_param("ii", $_SESSION['user_id'], $creator_id);
    $check_follow_stmt->execute();
    if ($check_follow_stmt->get_result()->num_rows > 0) {
        $is_following = true;
    }
}
$count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM followers WHERE creator_id = ?");
$count_stmt->bind_param("i", $creator_id);
$count_stmt->execute();
$follower_count = $count_stmt->get_result()->fetch_assoc()['count'];

$creator_name = htmlspecialchars($creator['fName'] . ' ' . $creator['lName']);
$creator_bio = nl2br(htmlspecialchars($creator['bio']));
$creator_avatar = 'uploads/avatars/' . htmlspecialchars($creator['profile_image']);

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
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <title><?php echo $creator_name; ?> - Postify</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .creator-page-banner {
            width: 100%;
            height: 200px;
            background-color: var(--primary-color); /* Fallback color */
            background-size: cover;
            background-position: center;
            border-radius: 12px;
            margin-bottom: -75px; /* Pull the content below up */
        }
        .creator-page-header {
            display: flex;
            align-items: flex-end; /* Align to bottom */
            gap: 1.5rem;
            padding: 0 2rem;
            margin-bottom: 2rem;
        }
        .creator-page-header img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--surface-color);
        }
        .creator-page-details { padding-bottom: 1rem; }
        .creator-page-details h1 { margin: 0; }
        .creator-page-details .stats { color: var(--muted-text-color); }
        .creator-page-details .bio { margin-top: 0.5rem; font-size: 0.9rem; }

        .creator-nav {
            display: flex;
            gap: 1.5rem;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }
        .creator-nav-tab {
            padding: 1rem 0;
            cursor: pointer;
            font-weight: 600;
            color: var(--muted-text-color);
            border-bottom: 3px solid transparent;
        }
        .creator-nav-tab.active {
            color: var(--text-color);
            border-bottom-color: var(--primary-color);
        }
        
        #content-display-area .content-grid {
            /* Styles for the grid are already in style.css */
        }
        
        /* Loading Spinner for AJAX */
        #content-loader {
            display: none; /* Hidden by default */
            text-align: center;
            padding: 4rem;
        }
        .loader { /* You already have this style */
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--primary-color);
            border-radius: 50%;
            width: 50px; height: 50px;
            animation: spin 1s linear infinite;
            margin: auto;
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
                                <a href="logout.php" class="dropdown-item logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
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
        <div class="creator-page-banner" style="<?php echo !empty($creator['banner_image']) ? "background-image: url('uploads/banners/" . htmlspecialchars($creator['banner_image']) . "');" : ""; ?>"></div>
       <div class="creator-page-header">
            <img src="<?php echo $creator_avatar; ?>" alt="Profile Picture">
            <div class="creator-page-details">
                <h1><?php echo $creator_name; ?></h1>
                <p class="stats" id="follower-count"><?php echo number_format($follower_count); ?> followers</p>
                <p class="bio"><?php echo $creator_bio ? $creator_bio : 'No bio provided.'; ?></p>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $creator_id): ?>
                   <button class="btn <?php echo $is_following ? 'btn-secondary' : 'btn-primary'; ?> follow-btn-js" 
                            data-creator-id="<?php echo $creator_id; ?>"
                            data-action="<?php echo $is_following ? 'unfollow' : 'follow'; ?>">
                        <?php echo $is_following ? 'Unfollow' : 'Follow'; ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tab Navigation -->
        <nav class="creator-nav">
            <div class="creator-nav-tab active" data-tab="home">Home</div>
            <div class="creator-nav-tab" data-tab="videos">Videos</div>
            <div class="creator-nav-tab" data-tab="posts">Posts</div>
            <div class="creator-nav-tab" data-tab="playlists">Playlists</div>
        </nav>

        <!-- Content Display Area -->
        <div id="content-display-area">
            <div id="content-loader"><div class="loader"></div></div>
            <div class="content-grid" id="content-grid-container">
                <!-- Content will be loaded here by AJAX -->
            </div>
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
     <script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabs = document.querySelectorAll('.creator-nav-tab');
        const contentGrid = document.getElementById('content-grid-container');
        const loader = document.getElementById('content-loader');
        const creatorId = <?php echo $creator_id; ?>;
        
        const loadContent = (tabName) => {
            // Show loader and hide content
            loader.style.display = 'block';
            contentGrid.style.display = 'none';

            fetch(`api/creator_content_handler.php?id=${creatorId}&tab=${tabName}`)
                .then(response => response.text()) // We expect HTML back, not JSON
                .then(html => {
                    contentGrid.innerHTML = html;
                    // Hide loader and show content
                    loader.style.display = 'none';
                    contentGrid.style.display = 'grid'; // Re-apply grid display
                })
                .catch(error => {
                    console.error('Error loading tab content:', error);
                    loader.style.display = 'none';
                    contentGrid.innerHTML = '<p>Failed to load content. Please try again.</p>';
                });
        };

        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                // Update active tab style
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // Load content for the clicked tab
                const tabName = this.dataset.tab;
                loadContent(tabName);
            });
        });
        
        // Initial load for the 'Home' tab
        loadContent('home');
    });
    </script>
    <script src="assets/js/follow.js"></script>
    <script src="assets/js/interactions.js"></script>
    <a href="#" class="back-to-top-btn" id="back-to-top-btn">
        <i class="fas fa-arrow-up"></i>
    </a>
    
</body>
</html>